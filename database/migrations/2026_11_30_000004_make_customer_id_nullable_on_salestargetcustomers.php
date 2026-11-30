<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Distributor targets imported by code (master distributor / SAP Bill to code) have no row in
 * `customers`, so customer_id must allow NULL (the live table was NOT NULL).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE salestargetcustomers MODIFY customer_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        // only possible when no code-based target is left
        DB::statement('DELETE FROM salestargetcustomers WHERE customer_id IS NULL');
        DB::statement('ALTER TABLE salestargetcustomers MODIFY customer_id BIGINT UNSIGNED NOT NULL');
    }
};
