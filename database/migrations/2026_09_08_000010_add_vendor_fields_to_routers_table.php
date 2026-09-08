<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->string('vendor')->default('mikrotik')->index()->after('name');
            $table->string('base_url')->nullable()->after('api_cert_fingerprint');
            $table->string('site_id')->nullable()->after('base_url');
            $table->string('model_name')->nullable()->after('site_id');
            $table->string('serial_number')->nullable()->after('model_name');
        });
    }

    public function down(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->dropColumn(['vendor', 'base_url', 'site_id', 'model_name', 'serial_number']);
        });
    }
};