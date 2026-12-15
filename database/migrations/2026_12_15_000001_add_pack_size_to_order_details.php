<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pieces per box at the time of the order, for lines ordered in boxes (distributor's primary order).
 * Kept on the line because the product's pack size can change in SAP later. Null = ordered in pieces.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_details', function (Blueprint $table) {
            if (!Schema::hasColumn('order_details', 'pack_size')) {
                $table->unsignedInteger('pack_size')->nullable()->after('quantity');
            }
        });
    }

    public function down(): void
    {
        Schema::table('order_details', function (Blueprint $table) {
            if (Schema::hasColumn('order_details', 'pack_size')) {
                $table->dropColumn('pack_size');
            }
        });
    }
};
