<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('api_token_hash', 64)->unique();
            $table->string('status', 20)->default('active');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        if (config('database.default') === 'mysql') {
            DB::statement("ALTER TABLE agents ADD CONSTRAINT agents_status_check CHECK (status IN ('active', 'disabled'))");
        }
    }

    public function down(): void
    {
        if (config('database.default') === 'mysql') {
            DB::statement('ALTER TABLE agents DROP CHECK agents_status_check');
        }

        Schema::dropIfExists('agents');
    }
};