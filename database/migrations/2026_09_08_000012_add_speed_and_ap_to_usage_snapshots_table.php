<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usage_snapshots', function (Blueprint $table) {
            $table->decimal('speed_mbps_up', 8, 2)->nullable()->after('bytes_total');
            $table->decimal('speed_mbps_down', 8, 2)->nullable()->after('speed_mbps_up');
            $table->foreignId('ap_id')->nullable()->after('router_id')->constrained('access_points')->nullOnDelete();
            $table->string('mac')->nullable()->after('hotspot_username');
        });
    }

    public function down(): void
    {
        Schema::table('usage_snapshots', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ap_id');
            $table->dropColumn(['speed_mbps_up', 'speed_mbps_down', 'mac']);
        });
    }
};