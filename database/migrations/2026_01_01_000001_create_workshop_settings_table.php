<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workshop_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('tagline')->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('npwp', 50)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('default_currency', 10)->default('IDR');
            $table->decimal('default_tax_percent', 5, 2)->default(11.00);
            $table->string('default_terms', 50)->default('1/30 n/30');
            $table->string('default_prepared_by', 100)->nullable();
            $table->string('default_approved_by', 100)->nullable();
            $table->text('pdf_footer_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workshop_settings');
    }
};
