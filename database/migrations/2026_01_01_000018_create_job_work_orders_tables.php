<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('wo_number', 100)->unique();
            $table->string('wo_category', 50)->default('NORMAL');
            $table->date('request_date');
            $table->date('estimated_completion_date')->nullable();
            $table->foreignId('sales_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('service_advisor_id')->nullable()->constrained('service_advisors')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('vehicle_plate_snapshot', 25)->index();
            $table->string('vehicle_description_snapshot')->nullable();
            $table->integer('settled_km')->default(0);
            $table->text('remark')->nullable();
            $table->text('revised_remark')->nullable();
            $table->string('approved_by_client', 150)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('executed_by_client', 150)->nullable();
            $table->string('executed_by_phone', 50)->nullable();
            $table->string('vendor_name', 200)->nullable();
            $table->string('vendor_cp_name', 150)->nullable();
            $table->string('vendor_cp_phone', 50)->nullable();
            $table->text('vendor_address')->nullable();
            $table->decimal('service_total', 15, 2)->default(0);
            $table->decimal('sparepart_total', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->text('terbilang')->nullable();
            $table->text('notes')->nullable();
            $table->string('wo_original_file_path', 255)->nullable();
            $table->string('wo_stamped_file_path', 255)->nullable();
            $table->string('service_receipt_file_path', 255)->nullable();
            $table->boolean('checklist_wo_stamped')->default(false);
            $table->boolean('checklist_bank_statement')->default(false);
            $table->boolean('checklist_service_receipt')->default(false);
            $table->boolean('checklist_serial_numbers')->default(false);
            $table->boolean('checklist_billing_name')->default(false);
            $table->string('status', 30)->default('draft')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['customer_id', 'request_date']);
        });

        Schema::create('job_work_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_work_order_id')->constrained('job_work_orders')->cascadeOnDelete();
            $table->foreignId('sales_order_item_id')->nullable()->constrained('sales_order_items')->nullOnDelete();
            $table->foreignId('catalog_item_id')->nullable()->constrained('catalog_items')->nullOnDelete();
            $table->string('item_type', 20)->default('sparepart');
            $table->string('supplied_by', 50)->default('WORKSHOP');
            $table->integer('sort_order')->default(0);
            $table->string('item_code', 50);
            $table->string('item_description', 255);
            $table->decimal('qty', 10, 2)->default(1);
            $table->string('unit', 30)->default('PCS');
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::table('sales_order_items', function (Blueprint $table) {
            $table->string('item_type', 20)->default('sparepart')->after('catalog_item_id');
            $table->string('supplied_by', 50)->default('WORKSHOP')->after('item_type');
        });

        Schema::table('work_orders', function (Blueprint $table) {
            $table->foreignId('job_work_order_id')->nullable()->after('sales_order_id')->constrained('job_work_orders')->nullOnDelete();
        });

        Schema::table('work_order_items', function (Blueprint $table) {
            $table->foreignId('job_work_order_item_id')->nullable()->after('sales_order_item_id')->constrained('job_work_order_items')->nullOnDelete();
        });

        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->foreignId('job_work_order_id')->nullable()->after('sales_order_id')->constrained('job_work_orders')->nullOnDelete();
        });

        Schema::table('sales_invoice_items', function (Blueprint $table) {
            $table->foreignId('job_work_order_item_id')->nullable()->after('sales_order_item_id')->constrained('job_work_order_items')->nullOnDelete();
            $table->string('item_type', 20)->default('sparepart')->after('catalog_item_id');
            $table->string('supplied_by', 50)->default('WORKSHOP')->after('item_type');
        });
    }

    public function down(): void
    {
        Schema::table('sales_invoice_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('job_work_order_item_id');
            $table->dropColumn(['item_type', 'supplied_by']);
        });

        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('job_work_order_id');
        });

        Schema::table('work_order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('job_work_order_item_id');
        });

        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('job_work_order_id');
        });

        Schema::table('sales_order_items', function (Blueprint $table) {
            $table->dropColumn(['item_type', 'supplied_by']);
        });

        Schema::dropIfExists('job_work_order_items');
        Schema::dropIfExists('job_work_orders');
    }
};
