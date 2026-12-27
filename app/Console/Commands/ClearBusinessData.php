<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Empties every business table (products, stock, invoices, payments, customers, suppliers, returns, lists).
 * Keeps user accounts, settings and migration history, so sign-in still works afterwards.
 * Does nothing unless --confirm=CLEAR is given. Run --dry-run first to see the row counts.
 */
class ClearBusinessData extends Command
{
    protected $signature = 'kt:clear-business-data {--dry-run : Show the row counts without deleting} {--confirm= : Type CLEAR to delete}';

    protected $description = 'Delete all business data but keep user accounts, settings and migration history.';

    private const KEEP = [
        'users', 'settings', 'migrations', 'sessions', 'cache', 'cache_locks',
        'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens', 'personal_access_tokens',
    ];

    public function handle(): int
    {
        $connection = DB::connection();
        $tables = array_values(array_diff($connection->getSchemaBuilder()->getTableListing(), self::KEEP));
        sort($tables);

        $this->line('Database: ' . $connection->getDatabaseName() . ' (' . $connection->getDriverName() . ')');
        $total = 0;
        foreach ($tables as $table) {
            $count = (int) DB::table($table)->count();
            $total += $count;
            $this->line(sprintf('  %-32s %d row(s)', $table, $count));
        }
        $this->info("Total rows in these tables: {$total}. Kept: " . implode(', ', self::KEEP) . '.');

        if ($this->option('dry-run')) {
            $this->info('Dry run: nothing was deleted.');

            return self::SUCCESS;
        }

        if ($this->option('confirm') !== 'CLEAR') {
            $this->error('Nothing was deleted. Run again with --confirm=CLEAR to delete these rows.');

            return self::FAILURE;
        }

        $driver = $connection->getDriverName();
        $this->setForeignKeys($driver, false);
        try {
            $connection->beginTransaction();
            foreach ($tables as $table) {
                DB::table($table)->delete();
            }
            $connection->commit();
        } catch (Throwable $e) {
            $connection->rollBack();
            $this->setForeignKeys($driver, true);
            $this->error('Failed, nothing was deleted: ' . $e->getMessage());

            return self::FAILURE;
        }
        $this->setForeignKeys($driver, true);

        $this->info("Cleared {$total} row(s) from " . count($tables) . ' table(s). User accounts were kept.');

        return self::SUCCESS;
    }

    private function setForeignKeys(string $driver, bool $on): void
    {
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ' . ($on ? 'ON' : 'OFF'));
        } elseif ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('SET FOREIGN_KEY_CHECKS = ' . ($on ? '1' : '0'));
        }
    }
}
