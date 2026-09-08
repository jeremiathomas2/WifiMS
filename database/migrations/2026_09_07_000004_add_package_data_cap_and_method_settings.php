<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->unsignedBigInteger('data_cap_mb')->nullable()->after('speed_limit_mbps');
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->json('settings')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn('data_cap_mb');
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropColumn('settings');
        });
    }
};