<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Deletes every primary target (type = 'primary') from user, dealer/distributor and branch targets.
 * The deleted rows are first copied to a backup table (<table>_primary_backup) so that a rollback
 * puts them back.
 */
return new class extends Migration
{
    private array $tables = ['salestargetusers', 'salestargetcustomers', 'branchwise_targets'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'type')) {
                continue;
            }

            $backup = $table . '_primary_backup';

            // CREATE TABLE commits implicitly in MySQL, so it stays outside the transaction
            if (!Schema::hasTable($backup)) {
                DB::statement("CREATE TABLE `{$backup}` LIKE `{$table}`");
            }

            DB::transaction(function () use ($table, $backup) {
                DB::statement("INSERT IGNORE INTO `{$backup}` SELECT * FROM `{$table}` WHERE LOWER(TRIM(`type`)) = 'primary'");
                DB::statement("DELETE FROM `{$table}` WHERE LOWER(TRIM(`type`)) = 'primary'");
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            $backup = $table . '_primary_backup';
            if (!Schema::hasTable($table) || !Schema::hasTable($backup)) {
                continue;
            }

            DB::statement("INSERT IGNORE INTO `{$table}` SELECT * FROM `{$backup}`");
            Schema::drop($backup);
        }
    }
};
