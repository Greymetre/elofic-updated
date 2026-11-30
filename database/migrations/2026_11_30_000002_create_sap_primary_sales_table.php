<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Primary sales lines exactly as they come from the SAP billing export
 * (Sales Management → Primary Sales). One row per invoice line.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sap_primary_sales', function (Blueprint $table) {
            $table->id();
            $table->string('commercial_invoice_no', 50)->index();
            $table->string('gst_invoice_no', 50)->nullable();
            $table->date('posting_date')->nullable()->index();
            $table->date('due_date')->nullable();
            $table->string('customer_po_no', 100)->nullable();
            $table->date('customer_po_date')->nullable();
            $table->string('bill_to_code', 50)->nullable()->index();
            $table->string('bill_to_name')->nullable();
            $table->decimal('quantity', 15, 3)->default(0);
            $table->string('item_code', 100)->nullable()->index();
            $table->string('item_description')->nullable();
            $table->string('material_group_1', 150)->nullable();
            $table->string('plant', 50)->nullable();
            $table->string('material_group_desc', 150)->nullable();
            $table->decimal('basic_value', 19, 2)->default(0);
            $table->decimal('trade_dis_value', 19, 2)->default(0);
            $table->decimal('trade_dis_manual', 19, 2)->default(0);
            $table->decimal('net_value', 19, 2)->default(0);
            $table->decimal('total_amount', 19, 2)->default(0);
            $table->string('customer_state', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->decimal('cash_discount_rate', 8, 2)->default(0);
            $table->decimal('cash_discount_value', 19, 2)->default(0);
            $table->string('cancelled', 50)->nullable();
            $table->string('cancelled_document', 100)->nullable();
            $table->string('billing_type', 50)->nullable();
            $table->string('inco_terms', 50)->nullable();
            // Basic Value − Trade Dis value − Trade Dis Manual (discounts taken as positive amounts)
            $table->decimal('value_after_discount', 19, 2)->default(0);
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
        });

        // Permission for the new list page (upload/download/template already exist).
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::firstOrCreate(['name' => 'primary_sales_access', 'guard_name' => 'users']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('sap_primary_sales');
    }
};
