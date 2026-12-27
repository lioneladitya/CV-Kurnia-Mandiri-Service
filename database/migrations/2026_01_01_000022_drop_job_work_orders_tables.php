<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('sales_invoice_items', 'job_work_order_item_id')) {
            Schema::table('sales_invoice_items', function (Blueprint $table) {
                $table->dropConstrainedForeignId('job_work_order_item_id');
            });
        }

        if (Schema::hasColumn('sales_invoices', 'job_work_order_id')) {
            Schema::table('sales_invoices', function (Blueprint $table) {
                $table->dropConstrainedForeignId('job_work_order_id');
            });
        }

        if (Schema::hasColumn('work_order_items', 'job_work_order_item_id')) {
            Schema::table('work_order_items', function (Blueprint $table) {
                $table->dropConstrainedForeignId('job_work_order_item_id');
            });
        }

        if (Schema::hasColumn('work_orders', 'job_work_order_id')) {
            Schema::table('work_orders', function (Blueprint $table) {
                $table->dropConstrainedForeignId('job_work_order_id');
            });
        }

        Schema::dropIfExists('job_work_order_items');
        Schema::dropIfExists('job_work_orders');
    }

    public function down(): void
    {
        // Intentionally irreversible removal of unused JobWorkOrder module.
    }
};
