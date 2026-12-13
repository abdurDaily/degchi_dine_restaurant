<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-time conversion of timestamps that were written while the app ran on
 * UTC (APP_TIMEZONE=UTC) so they keep showing the same instant after the
 * switch to Asia/Dhaka (UTC+06:00, no daylight saving).
 *
 * Only columns that Laravel fills with now() are moved — created_at,
 * updated_at, viewed_at, approved_at, read_at, payment_date, … Admin-entered
 * wall-clock values (offers.valid_from / offers.valid_until) and pure date
 * columns (dob, expires_at, popup_expires_at, booking_date) are left alone,
 * as are infrastructure tables (sessions, cache, jobs, …).
 *
 * IMPORTANT: run `php artisan migrate` together with this code change,
 * before the application starts accepting new orders — every timestamp in
 * the database is shifted, so rows written in Asia/Dhaka after the switch
 * must not exist yet.
 */
return new class extends Migration
{
    /** Asia/Dhaka is UTC+06:00 all year (Bangladesh has no DST). */
    private const SHIFT_HOURS = 6;

    /** Timestamp columns Laravel fills with now(). */
    private const COLUMNS = [
        'created_at',
        'updated_at',
        'deleted_at',
        'viewed_at',
        'approved_at',
        'read_at',
        'email_verified_at',
        'payment_date',
    ];

    /** Tables whose timestamps are framework/queue data, not business data. */
    private const SKIP_TABLES = [
        'cache',
        'cache_locks',
        'sessions',
        'jobs',
        'job_batches',
        'failed_jobs',
        'password_reset_tokens',
    ];

    public function up(): void
    {
        $this->shift(self::SHIFT_HOURS);
    }

    public function down(): void
    {
        $this->shift(-self::SHIFT_HOURS);
    }

    private function shift(int $hours): void
    {
        $connection = Schema::getConnection();

        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            return; // Non-MySQL drivers are unaffected by this conversion.
        }

        $columns = DB::select(
            'SELECT table_name AS tbl, column_name AS col
               FROM information_schema.columns
              WHERE table_schema = ?
                AND data_type IN (\'datetime\', \'timestamp\')',
            [$connection->getDatabaseName()]
        );

        foreach ($columns as $column) {
            $table = strtolower((string) $column->tbl);
            $col   = strtolower((string) $column->col);

            if (in_array($table, self::SKIP_TABLES, true)) {
                continue;
            }

            if (! in_array($col, self::COLUMNS, true)) {
                continue;
            }

            if (! Schema::hasTable($column->tbl)) {
                continue;
            }

            DB::statement(
                "UPDATE `{$column->tbl}` SET `{$column->col}` = `{$column->col}` + INTERVAL {$hours} HOUR WHERE `{$column->col}` IS NOT NULL"
            );
        }
    }
};
