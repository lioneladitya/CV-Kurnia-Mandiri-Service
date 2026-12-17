<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('pkb_number', 50)->unique();
            $table->date('job_date');
            $table->foreignId('sales_order_id')->nullable()->constrained('sales_orders')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('service_advisor_id')->nullable()->constrained('service_advisors')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('po_wo_number', 100)->nullable()->index();
            $table->text('bill_to')->nullable();
            $table->text('ship_to')->nullable();
            $table->string('ship_via', 100)->nullable();
            $table->string('vehicle_plate_snapshot', 25)->index();
            $table->string('vehicle_description_snapshot')->nullable();
            $table->integer('odometer')->default(0);
            $table->text('mechanic_notes')->nullable();
            $table->string('prepared_by', 100)->nullable();
            $table->string('approved_by', 100)->nullable();
            $table->string('shipped_by', 100)->nullable();
            $table->string('received_by', 100)->nullable();
            $table->string('status', 30)->default('open')->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['customer_id', 'job_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_orders');
    }
};
