<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('price', 12, 2);
            $table->string('duration_unit')->default('day'); // hour, day, week, month
            $table->integer('duration_value')->default(1);
            $table->decimal('speed_limit_mbps', 8, 2)->nullable();
            $table->integer('device_limit')->default(1);
            $table->string('hotspot_profile')->nullable();
            $table->string('description')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
