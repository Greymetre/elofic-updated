<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Puts the dealer / distributor targets (salestargetcustomers) back.
 * 2026_12_07_000001_delete_primary_targets removed every type = 'primary' row from
 * salestargetusers, salestargetcustomers and branchwise_targets, keeping a copy in
 * <table>_primary_backup. Distributor targets are all primary, so the dealer target page
 * went empty. Only the distributor rows are restored here; employee and branch primary
 * targets stay deleted (their backups are untouched).
 */
return new class extends Migration
{
    private string $table = 'salestargetcustomers';
    private string $backup = 'salestargetcustomers_primary_backup';

    public function up(): void
    {
        if (!Schema::hasTable($this->table) || !Schema::hasTable($this->backup)) {
            return;
        }

        // same ids as before; rows already present are skipped
        DB::statement("INSERT IGNORE INTO `{$this->table}` SELECT * FROM `{$this->backup}`");
    }

    public function down(): void
    {
        if (!Schema::hasTable($this->table) || !Schema::hasTable($this->backup)) {
            return;
        }

        // remove again only the rows this migration put back
        DB::statement("DELETE t FROM `{$this->table}` t INNER JOIN `{$this->backup}` b ON b.id = t.id");
    }
};
