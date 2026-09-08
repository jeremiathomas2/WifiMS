<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscribers', function (Blueprint $table) {
            $table->boolean('auto_renew_consent')->default(false)->after('device_limit');
            $table->text('payment_token')->nullable()->after('auto_renew_consent');
            $table->foreignId('router_id')->nullable()->after('branch_id')->constrained('routers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('subscribers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('router_id');
        });

        Schema::table('subscribers', function (Blueprint $table) {
            $table->dropColumn(['auto_renew_consent', 'payment_token']);
        });
    }
};