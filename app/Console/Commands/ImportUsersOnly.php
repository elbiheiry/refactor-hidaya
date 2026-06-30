<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ImportUsersOnly extends Command
{
    protected $signature = 'users:import-only
                            {path=storage/app/users_only.json : Input JSON file path}
                            {--exclude=1,2,351 : Comma-separated user IDs to skip during import}
                            {--tenant=3 : Tenant ID to apply for all imported users}
                            {--memory=512M : PHP memory limit to use during import}';

    protected $description = 'Import users only from JSON export as new rows with new IDs';

    public function handle(): int
    {
        $memoryLimit = (string) $this->option('memory');
        if (!empty($memoryLimit)) {
            ini_set('memory_limit', $memoryLimit);
        }

        $inputPath = (string) $this->argument('path');
        $absolutePath = str_starts_with($inputPath, DIRECTORY_SEPARATOR)
            || preg_match('/^[A-Za-z]:\\\\/', $inputPath)
            ? $inputPath
            : base_path($inputPath);

        if (!is_file($absolutePath)) {
            $this->error("File not found: {$absolutePath}");
            return self::FAILURE;
        }

        $decoded = json_decode((string) file_get_contents($absolutePath), true);
        if (!is_array($decoded)) {
            $this->error('Invalid JSON payload.');
            return self::FAILURE;
        }

        if (!Schema::hasTable('users')) {
            $this->error('Table `users` does not exist in the current database.');
            return self::FAILURE;
        }

        $excludeIds = collect(explode(',', (string) $this->option('exclude')))
            ->map(static fn($id) => (int) trim($id))
            ->filter(static fn($id) => $id > 0)
            ->values();

        $tenantId = (int) $this->option('tenant');

        $users = collect($decoded['users'] ?? [])
            ->filter(static fn($row) => is_array($row) && isset($row['id']))
            ->reject(function ($row) use ($excludeIds) {
                return $excludeIds->contains((int) $row['id']);
            })
            ->values();

        $userColumns = Schema::getColumnListing('users');
        $insertableColumns = array_values(array_diff($userColumns, ['id']));

        $usersToInsert = $users
            ->map(function ($row) use ($insertableColumns, $tenantId) {
                $row = array_intersect_key($row, array_flip($insertableColumns));

                if (in_array('tenant_id', $insertableColumns, true)) {
                    $row['tenant_id'] = $tenantId;
                }

                return $row;
            })
            ->filter(static fn($row) => is_array($row) && !empty($row))
            ->values();

        $inserted = 0;
        DB::transaction(function () use ($usersToInsert, &$inserted) {
            foreach ($usersToInsert->chunk(500) as $chunk) {
                DB::table('users')->insert($chunk->all());
                $inserted += $chunk->count();
            }
        });

        $this->info('Users-only import completed successfully.');
        $this->info('Users inserted: ' . $inserted);

        return self::SUCCESS;
    }
}
