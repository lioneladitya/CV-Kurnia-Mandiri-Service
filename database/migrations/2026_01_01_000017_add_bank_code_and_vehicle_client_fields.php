<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->string('account_code', 50)->nullable()->after('id');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('end_user_client', 150)->nullable()->after('customer_id');
            $table->string('driver_name', 120)->nullable()->after('last_odometer');
            $table->string('driver_phone', 50)->nullable()->after('driver_name');
        });
    }

    public function down(): void
    {
        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->dropColumn('account_code');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['end_user_client', 'driver_name', 'driver_phone']);
        });
    }
};
