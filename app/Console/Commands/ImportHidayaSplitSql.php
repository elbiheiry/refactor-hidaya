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
                            {--chunk=50 : Rows per bulk insert}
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
        'channels',
        'playlists',
        'time_slots',
        'videos',
    ];

    private const TENANT_DEPENDENT_TABLES = [
        'playlist_audio',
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
        'playlist_audio' => ['playlist_id' => 'playlists'],
        'channels' => ['playlist_id' => 'playlists'],
    ];

    private const PLAYLIST_AUDIO_TYPES = [
        'App\\Models\\DuaSubcategory' => 'dua_subcategories',
        'App\\Models\\Song' => 'songs',
    ];

    private const IMPORT_ORDER = [
        'methods',
        'modules',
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
        'chapters',
        'verses',
        'reciter_chapters',
        'reciter_verses',
        'plans',
        'time_slots',
        'playlists',
        'playlist_audio',
        'channels',
        'videos',
        'video_durations',
        'banners',
        'cms',
        'faqs',
        'contacts',
        'bookmarks',
        'api_log',
        'guest_logins',
        'job_batches',
    ];

    private const LOCALES = ['ar', 'en', 'fr', 'ur', 'hi', 'id', 'ms', 'tr'];

    private array $idMaps = [];

    private array $reportedOrphans = [];

    private array $importedTables = [];

    private array $tableExistsCache = [];

    private array $columnKeyCache = [];

    public function handle(SqlInsertFileReader $reader): int
    {
        $directory = $this->absolutePath((string) $this->argument('path'));

        if (!is_dir($directory)) {
            $this->error("Import directory not found: {$directory}");
            return self::FAILURE;
        }

        $tables = $this->selectedTables($this->presentTables($directory));
        if ($tables === []) {
            $this->error('No matching table files were selected.');
            return self::FAILURE;
        }

        if (!$this->validateSqlFiles($directory, $tables)) {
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
        $perTenantTables = array_merge(self::TENANT_TABLES, self::TENANT_DEPENDENT_TABLES);
        if ($tenantIds === [] && array_intersect($tables, $perTenantTables) !== []) {
            $this->error('No tenants exist; tenant-scoped files cannot be imported.');
            return self::FAILURE;
        }

        $this->line('Resolved tenant IDs: ' . ($tenantIds === [] ? 'none required' : implode(', ', $tenantIds)));
        $chunkSize = max(1, (int) $this->option('chunk'));

        foreach ($tables as $index => $table) {
            $path = $directory . DIRECTORY_SEPARATOR . $table . '.sql';
            if (!is_file($path)) {
                throw new RuntimeException("Missing SQL file: {$path}");
            }

            // Intentionally do not wrap a whole table in one transaction. Large SQL
            // imports can keep transactions open for a long time and make a lost
            // MySQL connection fail again while Laravel is trying to roll back.
            $inserted = $this->importTable($reader, $path, $table, $tenantIds, $chunkSize);
            $this->importedTables[$table] = true;

            $this->info("{$table}: {$inserted} base rows inserted");

            $remainingTables = array_slice($tables, $index + 1);
            $this->releaseUnusedIdMaps($remainingTables);
            gc_collect_cycles();

            // Give long-running imports a fresh PDO connection between tables.
            DB::disconnect();
            DB::reconnect();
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
        if (!$this->tableExists($table)) {
            throw new RuntimeException("Target table does not exist: {$table}");
        }

        $targetColumnKeys = $this->columnKeys($table);
        $isTenantTable = in_array($table, self::TENANT_TABLES, true);
        $isTenantDependent = in_array($table, self::TENANT_DEPENDENT_TABLES, true);
        $baseBuffer = [];
        $translationBuffer = [];
        $inserted = 0;

        foreach ($reader->rows($path) as $sourceRow) {
            $sourceId = isset($sourceRow['id']) ? (int) $sourceRow['id'] : null;
            $destinations = ($isTenantTable || $isTenantDependent) ? $tenantIds : [null];

            foreach ($destinations as $tenantId) {
                $row = array_intersect_key($sourceRow, $targetColumnKeys);

                if ($isTenantTable || $isTenantDependent) {
                    unset($row['id']);
                    if ($isTenantTable) {
                        $row['tenant_id'] = $tenantId;
                    }
                    $row = $this->remapForeignKeys($table, $row, $tenantId);
                    $row = $this->remapPolymorphicForeignKeys($table, $row, $tenantId);

                    if ($this->option('resume')) {
                        $existingId = $this->findExistingTenantRowId($table, $row);
                        if ($existingId !== null) {
                            if ($sourceId !== null) {
                                $this->idMaps[$tenantId][$table][$sourceId] = $existingId;
                            }
                            $this->appendTranslations($table, $sourceRow, $existingId, $translationBuffer);
                            $this->flushTranslations($translationBuffer, $chunkSize);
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
                    $this->appendTranslations($table, $sourceRow, $sourceId, $translationBuffer);
                    $this->flushTranslations($translationBuffer, $chunkSize);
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
                // If the parent table has not been imported in this run, we cannot
                // safely distinguish a missing mapping from a skipped dependency.
                if (!isset($this->importedTables[$parentTable])) {
                    throw new RuntimeException(
                        "Cannot map {$table}.{$column}={$sourceId} for tenant {$tenantId}; import {$parentTable} first."
                    );
                }

                // Parent table was imported, so a missing mapping means the source
                // row is genuinely orphaned (or absent from the selected source).
                $orphanKey = $table . '.' . $column . ':' . $sourceId;
                if (!isset($this->reportedOrphans[$orphanKey])) {
                    $this->warn(
                        "Source orphan: {$table}.{$column}={$sourceId} has no mapped {$parentTable} row; using 0."
                    );
                    $this->reportedOrphans[$orphanKey] = true;
                }

                $row[$column] = 0;
                continue;
            }

            $row[$column] = $this->idMaps[$tenantId][$parentTable][$sourceId];
        }

        return $row;
    }

    private function remapPolymorphicForeignKeys(string $table, array $row, int $tenantId): array
    {
        if ($table !== 'playlist_audio' || !isset($row['audio_type'], $row['audio_id'])) {
            return $row;
        }

        $row['audio_type'] = trim($row['audio_type']);
        $parentTable = self::PLAYLIST_AUDIO_TYPES[$row['audio_type']] ?? null;
        if ($parentTable === null) {
            return $row;
        }

        $sourceId = (int) $row['audio_id'];
        if (!isset($this->idMaps[$tenantId][$parentTable][$sourceId])) {
            throw new RuntimeException(
                "Cannot map playlist_audio.audio_id={$sourceId} ({$row['audio_type']}) for tenant {$tenantId}; import {$parentTable} first."
            );
        }

        $row['audio_id'] = $this->idMaps[$tenantId][$parentTable][$sourceId];

        return $row;
    }

    private function findExistingTenantRowId(string $table, array $row): ?int
    {
        $id = $this->queryExistingTenantRowId($table, $row);
        if ($id !== null || !$this->option('resume')) {
            return $id;
        }

        return $this->queryExistingTenantRowId($table, $row, true);
    }

    private function queryExistingTenantRowId(string $table, array $row, bool $trimValues = false): ?int
    {
        $query = DB::table($table);

        foreach ($row as $column => $value) {
            if ($value === null) {
                $query->whereNull($column);
            } elseif ($trimValues && is_string($value)) {
                $escapedColumn = str_replace('`', '``', $column);
                $query->whereRaw("TRIM(`{$escapedColumn}`) = ?", [trim($value)]);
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
        if ($config === null || $targetId === null || !$this->tableExists($config['table'])) {
            return;
        }

        $translationColumnKeys = $this->columnKeys($config['table']);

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
                if (isset($translationColumnKeys[$timestamp]) && array_key_exists($timestamp, $sourceRow)) {
                    $translation[$timestamp] = $sourceRow[$timestamp];
                }
            }

            if ($hasValue) {
                $buffers[$config['table']][] = array_intersect_key($translation, $translationColumnKeys);
            }
        }
    }

    private function flushTranslations(array &$buffers, int $chunkSize, bool $flushAll = false): void
    {
        foreach ($buffers as $table => &$rows) {
            while ($rows !== [] && ($flushAll || count($rows) >= $chunkSize)) {
                $batchSize = min($chunkSize, count($rows));
                $batch = array_splice($rows, 0, $batchSize);

                [$foreignKey, $updateColumns] = $this->translationUpsertColumns($table, $batch[0]);
                DB::table($table)->upsert($batch, [$foreignKey, 'locale'], $updateColumns);
                unset($batch);

                if (!$flushAll && count($rows) < $chunkSize) {
                    break;
                }
            }
        }
        unset($rows);
    }

    private function translationUpsertColumns(string $translationTable, array $row): array
    {
        foreach (self::TRANSLATIONS as $config) {
            if ($config['table'] === $translationTable) {
                $foreignKey = $config['foreign_key'];
                $updateColumns = array_values(array_diff(array_keys($row), [$foreignKey, 'locale']));

                return [$foreignKey, $updateColumns];
            }
        }

        throw new RuntimeException("Missing translation configuration for {$translationTable}.");
    }

    private function releaseUnusedIdMaps(array $remainingTables): void
    {
        $neededParentTables = [];

        foreach ($remainingTables as $table) {
            foreach (self::FOREIGN_KEYS[$table] ?? [] as $parentTable) {
                $neededParentTables[$parentTable] = true;
            }

            if ($table === 'playlist_audio') {
                foreach (self::PLAYLIST_AUDIO_TYPES as $parentTable) {
                    $neededParentTables[$parentTable] = true;
                }
            }
        }

        foreach (array_keys($this->idMaps) as $tenantId) {
            foreach (array_keys($this->idMaps[$tenantId]) as $mappedTable) {
                if (!isset($neededParentTables[$mappedTable])) {
                    unset($this->idMaps[$tenantId][$mappedTable]);
                }
            }

            if ($this->idMaps[$tenantId] === []) {
                unset($this->idMaps[$tenantId]);
            }
        }
    }

    private function tableExists(string $table): bool
    {
        return $this->tableExistsCache[$table] ??= Schema::hasTable($table);
    }

    private function columnKeys(string $table): array
    {
        if (!isset($this->columnKeyCache[$table])) {
            $this->columnKeyCache[$table] = array_fill_keys(Schema::getColumnListing($table), true);
        }

        return $this->columnKeyCache[$table];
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

    private function presentTables(string $directory): array
    {
        $files = glob($directory . DIRECTORY_SEPARATOR . '*.sql') ?: [];

        return array_values(array_map(
            static fn(string $path) => pathinfo($path, PATHINFO_FILENAME),
            $files
        ));
    }

    private function validateSqlFiles(string $directory, array $tables): bool
    {
        $invalidFiles = [];
        $lfsPointers = [];

        foreach ($tables as $table) {
            $path = $directory . DIRECTORY_SEPARATOR . $table . '.sql';
            $handle = fopen($path, 'rb');
            if ($handle === false) {
                $invalidFiles[] = $table . '.sql';
                continue;
            }

            $header = (string) fread($handle, 4096);
            fclose($handle);

            if (str_starts_with($header, 'version https://git-lfs.github.com/spec/v1')) {
                $lfsPointers[] = $table . '.sql';
            } elseif (!str_contains($header, 'INSERT INTO `')) {
                $invalidFiles[] = $table . '.sql';
            }
        }

        if ($lfsPointers !== []) {
            $this->error(count($lfsPointers) . ' SQL files are unresolved Git LFS pointers.');
            $this->line('Install Git LFS on the server, then run: git lfs install && git lfs pull');
            return false;
        }

        if ($invalidFiles !== []) {
            $this->error('SQL files missing readable INSERT statements: ' . implode(', ', $invalidFiles));
            return false;
        }

        return true;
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
                    in_array($table, array_merge(self::TENANT_TABLES, self::TENANT_DEPENDENT_TABLES), true)
                        ? 'every tenant'
                        : 'global',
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
