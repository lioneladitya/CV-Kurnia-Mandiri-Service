<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('form_number', 50)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('received_from', 200);
            $table->foreignId('bank_account_id')->constrained('bank_accounts')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('payment_date')->index();
            $table->date('cheque_date')->nullable();
            $table->string('cheque_number', 100)->nullable();
            $table->decimal('cheque_amount', 15, 2)->default(0);
            $table->string('currency', 10)->default('IDR');
            $table->decimal('rate', 15, 4)->default(1);
            $table->decimal('total_owing', 15, 2)->default(0);
            $table->decimal('total_discount', 15, 2)->default(0);
            $table->decimal('total_payment', 15, 2)->default(0);
            $table->decimal('overpay', 15, 2)->default(0);
            $table->text('terbilang')->nullable();
            $table->text('memo')->nullable();
            $table->string('regards_name', 150)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['customer_id', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_receipts');
    }
};
