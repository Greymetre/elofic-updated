<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Undoes 2026_12_08_000001_restore_distributor_primary_targets: deletes again the dealer / distributor
 * targets that were put back from salestargetcustomers_primary_backup (matched by id, so targets uploaded
 * after the restore are kept). The backup table stays, so a rollback puts them back once more.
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

        DB::statement("DELETE t FROM `{$this->table}` t INNER JOIN `{$this->backup}` b ON b.id = t.id");
    }

    public function down(): void
    {
        if (!Schema::hasTable($this->table) || !Schema::hasTable($this->backup)) {
            return;
        }

        DB::statement("INSERT IGNORE INTO `{$this->table}` SELECT * FROM `{$this->backup}`");
    }
};
