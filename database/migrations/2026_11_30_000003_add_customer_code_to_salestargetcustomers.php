<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dealer / distributor targets are imported by code. A distributor (SAP Bill to code, master
 * distributor) is not always a row in `customers`, so the code and name are stored on the target.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('salestargetcustomers', function (Blueprint $table) {
            if (!Schema::hasColumn('salestargetcustomers', 'customer_code')) {
                $table->string('customer_code', 100)->nullable()->index()->after('customer_id');
            }
            if (!Schema::hasColumn('salestargetcustomers', 'dealer')) {
                $table->string('dealer')->nullable()->after('customer_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('salestargetcustomers', function (Blueprint $table) {
            if (Schema::hasColumn('salestargetcustomers', 'customer_code')) {
                $table->dropColumn('customer_code');
            }
        });
    }
};
