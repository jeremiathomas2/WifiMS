<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained('routers')->cascadeOnDelete();
            $table->string('vendor_ap_id')->nullable()->comment('Vendor-native AP identifier');
            $table->string('name');
            $table->string('mac')->nullable();
            $table->string('model')->nullable();
            $table->string('firmware')->nullable();
            $table->string('status', 20)->default('unknown')->index();
            $table->string('channel')->nullable();
            $table->decimal('signal', 6, 2)->nullable()->comment('dBm');
            $table->decimal('tx_rate', 10, 2)->nullable()->comment('Mbps');
            $table->decimal('rx_rate', 10, 2)->nullable()->comment('Mbps');
            $table->unsignedSmallInteger('clients_count')->default(0);
            $table->dateTime('last_seen_at')->nullable();
            $table->timestamps();

            $table->index(['router_id', 'mac']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_points');
    }
};