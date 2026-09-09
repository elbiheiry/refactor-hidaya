<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Support\SqlInsertFileReader;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class ImportHidayaSplitSql extends Command
{
    protected $signature = 'hidaya:import-split
                            {path=database/imports/hidaya_app : Directory containing split SQL files}
                            {--table=* : Import only these source tables}
                            {--chunk=500 : Rows per bulk insert}
                            {--resume : Reuse matching rows from a previous partial import}
                            {--execute : Perform inserts; without this flag the command only shows the plan}';

    protected $description = 'Import split Hidaya SQL data into the current schema for every tenant';

    private const TENANT_TABLES = [
        'dua_categories',
        'dua_subcategories',
        'athkar_categories',
        'athkar_subcategories',
        'music_album',
        'album_banners',
        'songs',
        'song_durations',
        'banners',
        'users',
        'channels',
        'playlists',
        'time_slots',
        'videos',
    ];

    private const TRANSLATIONS = [
        'dua_categories' => ['table' => 'dua_category_translations', 'foreign_key' => 'dua_category_id', 'fields' => ['title']],
        'dua_subcategories' => ['table' => 'dua_subcategory_translations', 'foreign_key' => 'dua_subcategory_id', 'fields' => ['title', 'description']],
        'athkar_categories' => ['table' => 'athkar_category_translations', 'foreign_key' => 'athkar_category_id', 'fields' => ['title']],
        'athkar_subcategories' => ['table' => 'athkar_subcategory_translations', 'foreign_key' => 'athkar_subcategory_id', 'fields' => ['title', 'description']],
        'music_album' => ['table' => 'music_album_translations', 'foreign_key' => 'music_album_id', 'fields' => ['title']],
        'songs' => ['table' => 'song_translations', 'foreign_key' => 'song_id', 'fields' => ['title']],
        'chapters' => ['table' => 'chapter_translations', 'foreign_key' => 'chapter_id', 'fields' => ['title']],
        'verses' => ['table' => 'verse_translations', 'foreign_key' => 'verse_id', 'fields' => ['title']],
        'reciters' => ['table' => 'reciter_translations', 'foreign_key' => 'reciter_id', 'fields' => ['title']],
        'playlists' => ['table' => 'playlist_translations', 'foreign_key' => 'playlist_id', 'fields' => ['title']],
        'time_slots' => ['table' => 'time_slot_translations', 'foreign_key' => 'time_slot_id', 'fields' => ['title']],
        'channels' => ['table' => 'channel_translations', 'foreign_key' => 'channel_id', 'fields' => ['name']],
        'plans' => ['table' => 'plan_translations', 'foreign_key' => 'plan_id', 'fields' => ['title', 'description']],
        'videos' => ['table' => 'video_translations', 'foreign_key' => 'video_id', 'fields' => ['title']],
        'cms' => ['table' => 'cms_translations', 'foreign_key' => 'cms_id', 'fields' => ['title', 'description' => 'content']],
    ];

    private const FOREIGN_KEYS = [
        'dua_subcategories' => ['dua_category_id' => 'dua_categories'],
        'athkar_subcategories' => ['athkar_category_id' => 'athkar_categories'],
        'album_banners' => ['music_album_id' => 'music_album'],
        'songs' => ['music_album_id' => 'music_album'],
        'song_durations' => ['song_id' => 'songs'],
        'videos' => ['music_album_id' => 'music_album'],
        'playlists' => ['time_slot_id' => 'time_slots', 'song_id' => 'songs'],
        'channels' => ['playlist_id' => 'playlists'],
    ];

    private const IMPORT_ORDER = [
        'countries',
        'regions',
        'cities',
        'methods',
        'modules',
        'roles',
        'mobile_screens',
        'dua_categories',
        'dua_subcategories',
        'athkar_categories',
        'athkar_subcategories',
        'music_album',
        'album_banners',
        'reciters',
        'songs',
        'song_durations',
        'song_favourites',
        'chapters',
        'verses',
        'reciter_chapters',
        'reciter_chapter_durations',
        'reciter_chapter_favourites',
        'reciter_verse_favourites',
        'reciter_verses',
        'reciter_followers',
        'plans',
        'plan_purchases',
        'time_slots',
        'playlists',
        'playlist_audio',
        'channels',
        'streams',
        'videos',
        'video_durations',
        'banners',
        'cms',
        'faqs',
        'contacts',
        'oauth_clients',
        'oauth_personal_access_clients',
        'oauth_access_tokens',
        'password_resets',
        'reels',
        'reel_comments',
        'reel_likes',
        'reel_views',
        'bookmarks',
        'dua_subcategory_favourites',
        'athkar_subcategory_favourites',
        'api_log',
        'guest_logins',
        'job_batches',
        'migrations',
        'transactions',
        'user_block',
        'user_devices',
        'user_otps',
    ];

    private const LOCALES = ['ar', 'en', 'fr', 'ur', 'hi', 'id', 'ms', 'tr'];

    private array $idMaps = [];

    private array $sourceIds = [];

    private array $reportedOrphans = [];

    public function handle(SqlInsertFileReader $reader): int
    {
        $directory = $this->absolutePath((string) $this->argument('path'));
        $manifestPath = $directory . DIRECTORY_SEPARATOR . 'manifest.json';

        if (!is_file($manifestPath)) {
            $this->error("Manifest not found: {$manifestPath}");
            return self::FAILURE;
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (!is_array($manifest) || !isset($manifest['tables']) || !is_array($manifest['tables'])) {
            $this->error('The split SQL manifest is invalid.');
            return self::FAILURE;
        }

        $tables = $this->selectedTables(array_keys($manifest['tables']));
        if ($tables === []) {
            $this->error('No matching table files were selected.');
            return self::FAILURE;
        }

        $this->displayPlan($directory, $tables, null);
        if (!$this->option('execute')) {
            $this->warn('Preview only. No database rows were inserted. Add --execute after reviewing the plan.');
            return self::SUCCESS;
        }

        if (!Schema::hasTable('tenants')) {
            $this->error('The `tenants` table does not exist in the current database.');
            return self::FAILURE;
        }

        $tenantIds = Tenant::query()->orderBy('id')->pluck('id')->map(static fn($id) => (int) $id)->all();
        if ($tenantIds === [] && array_intersect($tables, self::TENANT_TABLES) !== []) {
            $this->error('No tenants exist; tenant-scoped files cannot be imported.');
            return self::FAILURE;
        }

        $this->line('Resolved tenant IDs: ' . ($tenantIds === [] ? 'none required' : implode(', ', $tenantIds)));
        $chunkSize = max(1, (int) $this->option('chunk'));
        $this->loadSourceIds($reader, $directory);

        foreach ($tables as $table) {
            $path = $directory . DIRECTORY_SEPARATOR . $table . '.sql';
            if (!is_file($path)) {
                throw new RuntimeException("Missing SQL file: {$path}");
            }

            $inserted = DB::transaction(function () use ($reader, $path, $table, $tenantIds, $chunkSize) {
                return $this->importTable($reader, $path, $table, $tenantIds, $chunkSize);
            });

            $this->info("{$table}: {$inserted} base rows inserted");
        }

        $this->info('Split SQL import completed.');
        return self::SUCCESS;
    }

    private function importTable(
        SqlInsertFileReader $reader,
        string $path,
        string $table,
        array $tenantIds,
        int $chunkSize
    ): int {
        if (!Schema::hasTable($table)) {
            throw new RuntimeException("Target table does not exist: {$table}");
        }

        $targetColumns = Schema::getColumnListing($table);
        $isTenantTable = in_array($table, self::TENANT_TABLES, true);
        $baseBuffer = [];
        $translationBuffer = [];
        $inserted = 0;

        foreach ($reader->rows($path) as $sourceRow) {
            $sourceId = isset($sourceRow['id']) ? (int) $sourceRow['id'] : null;
            $destinations = $isTenantTable ? $tenantIds : [null];

            foreach ($destinations as $tenantId) {
                $row = array_intersect_key($sourceRow, array_flip($targetColumns));

                if ($isTenantTable) {
                    unset($row['id']);
                    $row['tenant_id'] = $tenantId;
                    $row = $this->remapForeignKeys($table, $row, $tenantId);

                    if ($this->option('resume')) {
                        $existingId = $this->findExistingTenantRowId($table, $row);
                        if ($existingId !== null) {
                            if ($sourceId !== null) {
                                $this->idMaps[$tenantId][$table][$sourceId] = $existingId;
                            }
                            continue;
                        }
                    }

                    $newId = DB::table($table)->insertGetId($row);
                    $inserted++;

                    if ($sourceId !== null) {
                        $this->idMaps[$tenantId][$table][$sourceId] = $newId;
                    }

                    $this->appendTranslations($table, $sourceRow, $newId, $translationBuffer);
                    $this->flushTranslations($translationBuffer, $chunkSize);
                    continue;
                }

                if ($this->option('resume') && $sourceId !== null && DB::table($table)->where('id', $sourceId)->exists()) {
                    continue;
                }

                $baseBuffer[] = $row;
                $inserted++;
                $this->appendTranslations($table, $sourceRow, $sourceId, $translationBuffer);

                if (count($baseBuffer) >= $chunkSize) {
                    DB::table($table)->insert($baseBuffer);
                    $baseBuffer = [];
                    $this->flushTranslations($translationBuffer, $chunkSize, true);
                }
            }
        }

        if ($baseBuffer !== []) {
            DB::table($table)->insert($baseBuffer);
        }
        $this->flushTranslations($translationBuffer, 1, true);

        return $inserted;
    }

    private function remapForeignKeys(string $table, array $row, int $tenantId): array
    {
        foreach (self::FOREIGN_KEYS[$table] ?? [] as $column => $parentTable) {
            if (!isset($row[$column]) || (int) $row[$column] === 0) {
                continue;
            }

            $sourceId = (int) $row[$column];
            if (!isset($this->idMaps[$tenantId][$parentTable][$sourceId])) {
                if (!isset($this->sourceIds[$parentTable][$sourceId])) {
                    $orphanKey = $table . '.' . $column . ':' . $sourceId;
                    if (!isset($this->reportedOrphans[$orphanKey])) {
                        $this->warn(
                            "Source orphan: {$table}.{$column}={$sourceId} has no {$parentTable} row; using 0."
                        );
                        $this->reportedOrphans[$orphanKey] = true;
                    }
                    $row[$column] = 0;
                    continue;
                }

                throw new RuntimeException(
                    "Cannot map {$table}.{$column}={$sourceId} for tenant {$tenantId}; import {$parentTable} first."
                );
            }

            $row[$column] = $this->idMaps[$tenantId][$parentTable][$sourceId];
        }

        return $row;
    }

    private function loadSourceIds(SqlInsertFileReader $reader, string $directory): void
    {
        $parentTables = [];
        foreach (self::FOREIGN_KEYS as $foreignKeys) {
            $parentTables = array_merge($parentTables, array_values($foreignKeys));
        }
        $parentTables = array_values(array_unique($parentTables));

        foreach ($parentTables as $table) {
            $path = $directory . DIRECTORY_SEPARATOR . $table . '.sql';
            if (!is_file($path)) {
                continue;
            }

            foreach ($reader->rows($path) as $row) {
                if (isset($row['id'])) {
                    $this->sourceIds[$table][(int) $row['id']] = true;
                }
            }
        }
    }

    private function findExistingTenantRowId(string $table, array $row): ?int
    {
        $query = DB::table($table);

        foreach ($row as $column => $value) {
            if ($value === null) {
                $query->whereNull($column);
            } else {
                $query->where($column, $value);
            }
        }

        $id = $query->value('id');
        return $id === null ? null : (int) $id;
    }

    private function appendTranslations(string $table, array $sourceRow, ?int $targetId, array &$buffers): void
    {
        $config = self::TRANSLATIONS[$table] ?? null;
        if ($config === null || $targetId === null || !Schema::hasTable($config['table'])) {
            return;
        }

        $translationColumns = Schema::getColumnListing($config['table']);

        foreach (self::LOCALES as $locale) {
            $translation = [
                $config['foreign_key'] => $targetId,
                'locale' => $locale,
            ];
            $hasValue = false;

            foreach ($config['fields'] as $targetField => $sourceField) {
                if (is_int($targetField)) {
                    $targetField = $sourceField;
                }

                $sourceColumn = $locale . '_' . $sourceField;
                if (array_key_exists($sourceColumn, $sourceRow)) {
                    $translation[$targetField] = $sourceRow[$sourceColumn];
                    $hasValue = $hasValue || $sourceRow[$sourceColumn] !== null;
                }
            }

            foreach (['created_at', 'updated_at'] as $timestamp) {
                if (in_array($timestamp, $translationColumns, true) && array_key_exists($timestamp, $sourceRow)) {
                    $translation[$timestamp] = $sourceRow[$timestamp];
                }
            }

            if ($hasValue) {
                $buffers[$config['table']][] = array_intersect_key($translation, array_flip($translationColumns));
            }
        }
    }

    private function flushTranslations(array &$buffers, int $chunkSize, bool $flushAll = false): void
    {
        foreach ($buffers as $table => &$rows) {
            if ($rows === [] || (!$flushAll && count($rows) < $chunkSize)) {
                continue;
            }

            DB::table($table)->insert($rows);
            $rows = [];
        }
        unset($rows);
    }

    private function selectedTables(array $available): array
    {
        $requested = array_values(array_filter((array) $this->option('table')));
        $selected = $requested === [] ? $available : array_values(array_intersect($available, $requested));

        $order = array_flip(self::IMPORT_ORDER);
        usort($selected, static function (string $left, string $right) use ($order) {
            return ($order[$left] ?? PHP_INT_MAX) <=> ($order[$right] ?? PHP_INT_MAX)
                ?: strcmp($left, $right);
        });

        return $selected;
    }

    private function displayPlan(string $directory, array $tables, ?array $tenantIds): void
    {
        $this->line("Source directory: {$directory}");
        $this->line('Tenants: ' . ($tenantIds === null ? 'all tenants (resolved only with --execute)' : implode(', ', $tenantIds)));
        $this->table(
            ['Source file', 'Target tables', 'Scope'],
            array_map(function (string $table) {
                $targets = [$table];
                if (isset(self::TRANSLATIONS[$table])) {
                    $targets[] = self::TRANSLATIONS[$table]['table'];
                }

                return [
                    $table . '.sql',
                    implode(', ', $targets),
                    in_array($table, self::TENANT_TABLES, true) ? 'every tenant' : 'global',
                ];
            }, $tables)
        );
    }

    private function absolutePath(string $path): string
    {
        if (str_starts_with($path, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:\\\\/', $path) === 1) {
            return rtrim($path, DIRECTORY_SEPARATOR);
        }

        return base_path(rtrim($path, DIRECTORY_SEPARATOR));
    }
}
