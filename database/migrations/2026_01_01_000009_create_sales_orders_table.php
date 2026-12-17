<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            $table->string('so_number', 50)->unique();
            $table->date('so_date');
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('service_advisor_id')->nullable()->constrained('service_advisors')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('po_wo_number', 100)->nullable()->index();
            $table->string('terms', 50)->nullable();
            $table->string('fob', 100)->nullable();
            $table->string('ship_via', 100)->nullable();
            $table->date('ship_date')->nullable();
            $table->string('order_by', 150)->nullable();
            $table->text('ship_to')->nullable();
            $table->string('currency', 10)->default('IDR');
            $table->string('vehicle_plate_snapshot', 25)->index();
            $table->string('vehicle_description_snapshot')->nullable();
            $table->integer('odometer')->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->string('discount_type', 15)->default('nominal');
            $table->decimal('discount_rate', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_total', 15, 2)->default(0);
            $table->decimal('estimated_freight', 15, 2)->default(0);
            $table->decimal('total_order', 15, 2)->default(0);
            $table->text('terbilang')->nullable();
            $table->text('notes')->nullable();
            $table->string('prepared_by', 100)->nullable();
            $table->string('approved_by', 100)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['customer_id', 'so_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_orders');
    }
};
