<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_settings', function (Blueprint $table) {
            $table->id();
            $table->string('workshop_name', 180);
            $table->string('tagline', 255)->nullable();
            $table->string('about_title', 200)->nullable();
            $table->text('about_description');
            $table->string('about_image_path', 255)->nullable();
            $table->text('address');
            $table->string('whatsapp_number', 40);
            $table->string('operating_hours', 200);
            $table->text('google_maps_url')->nullable();
            $table->text('footer_text')->nullable();
            $table->timestamps();
        });

        Schema::create('landing_sliders', function (Blueprint $table) {
            $table->id();
            $table->string('badge_text', 100)->nullable();
            $table->string('title', 200);
            $table->text('subtitle')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->string('cta_text', 80)->nullable();
            $table->string('cta_url', 255)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('landing_services', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->text('description');
            $table->string('icon_or_image', 255)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('landing_testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('client_name', 150);
            $table->string('company_name', 180)->nullable();
            $table->text('content');
            $table->unsignedSmallInteger('rating')->default(5);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('landing_galleries', function (Blueprint $table) {
            $table->id();
            $table->string('title', 180);
            $table->string('category', 80)->default('Armada');
            $table->string('image_path', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_galleries');
        Schema::dropIfExists('landing_testimonials');
        Schema::dropIfExists('landing_services');
        Schema::dropIfExists('landing_sliders');
        Schema::dropIfExists('landing_settings');
    }
};
