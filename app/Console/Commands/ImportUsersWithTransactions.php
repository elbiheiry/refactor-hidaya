<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ImportUsersWithTransactions extends Command
{
    protected $signature = 'users:import-with-transactions
                            {path=storage/app/users_with_transactions.json : Input JSON file path}
                            {--exclude=1,2,351 : Comma-separated user IDs to skip during import}';

    protected $description = 'Import users and user transactions from JSON export';

    public function handle(): int
    {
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

        $excludeIds = collect(explode(',', (string) $this->option('exclude')))
            ->map(static fn($id) => (int) trim($id))
            ->filter(static fn($id) => $id > 0)
            ->values();

        $users = collect($decoded['users'] ?? [])
            ->filter(static fn($row) => is_array($row) && isset($row['id']))
            ->reject(function ($row) use ($excludeIds) {
                return $excludeIds->contains((int) $row['id']);
            })
            ->values();

        $transactions = collect($decoded['user_transactions'] ?? [])
            ->filter(static fn($row) => is_array($row) && isset($row['user_id']))
            ->reject(function ($row) use ($excludeIds) {
                return $excludeIds->contains((int) $row['user_id']);
            })
            ->values();

        if (!Schema::hasTable('users')) {
            $this->error('Table `users` does not exist in the current database.');
            return self::FAILURE;
        }

        $hasUserTransactionsTable = Schema::hasTable('user_transactions');
        if (!$hasUserTransactionsTable) {
            $this->warn('Table `user_transactions` does not exist. Users will be imported, transactions will be skipped.');
        }

        $userColumns = Schema::getColumnListing('users');
        $userTransactionColumns = $hasUserTransactionsTable
            ? Schema::getColumnListing('user_transactions')
            : [];

        $usersToImport = $users->map(function ($row) use ($userColumns) {
            return array_intersect_key($row, array_flip($userColumns));
        })->filter(static fn($row) => !empty($row['id']))->values();

        $userIdMap = [];

        DB::transaction(function () use ($usersToImport, $transactions, $userColumns, $userTransactionColumns, &$userIdMap) {
            foreach ($usersToImport as $row) {
                $oldUserId = (int) $row['id'];
                unset($row['id']);

                $newUserRow = array_intersect_key($row, array_flip(array_values(array_diff($userColumns, ['id']))));
                $newUserId = DB::table('users')->insertGetId($newUserRow);
                $userIdMap[$oldUserId] = $newUserId;
            }

            if (!empty($userTransactionColumns)) {
                $transactionsToInsert = $transactions
                    ->filter(function ($row) use ($userIdMap) {
                        $sourceUserId = (int) ($row['user_id'] ?? 0);
                        return $sourceUserId > 0 && isset($userIdMap[$sourceUserId]);
                    })
                    ->map(function ($row) use ($userIdMap, $userTransactionColumns) {
                        $sourceUserId = (int) ($row['user_id'] ?? 0);
                        if ($sourceUserId <= 0 || !isset($userIdMap[$sourceUserId])) {
                            return null;
                        }

                        $row = array_intersect_key($row, array_flip($userTransactionColumns));
                        $row['user_id'] = $userIdMap[$sourceUserId];

                        if (in_array('id', $userTransactionColumns, true)) {
                            $row['id'] = (string) Str::uuid();
                        }

                        return $row;
                    })
                    ->filter(static fn($row) => is_array($row) && isset($row['user_id']))
                    ->values();

                if ($transactionsToInsert->isNotEmpty()) {
                    foreach ($transactionsToInsert->chunk(500) as $chunk) {
                        DB::table('user_transactions')->insert($chunk->all());
                    }
                }
            }
        });

        $this->info('Import completed successfully.');
        $this->info('Users inserted: ' . count($userIdMap));
        $insertedTransactions = $hasUserTransactionsTable
            ? $transactions->filter(function ($row) use ($userIdMap) {
                $sourceUserId = (int) ($row['user_id'] ?? 0);
                return $sourceUserId > 0 && isset($userIdMap[$sourceUserId]);
            })->count()
            : 0;

        $this->info('Transactions inserted: ' . $insertedTransactions);

        return self::SUCCESS;
    }
}
