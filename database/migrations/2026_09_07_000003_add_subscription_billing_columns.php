<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->boolean('auto_renew')->default(false)->after('amount');
            $table->string('provision_status')->default('pending')->after('auto_renew'); // pending, synced, failed
            $table->timestamp('last_provision_attempt_at')->nullable()->after('provision_status');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn(['auto_renew', 'provision_status', 'last_provision_attempt_at']);
        });
    }
};