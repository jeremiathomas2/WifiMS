<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->string('gateway_ref')->nullable()->after('approved_at');
            $table->timestamp('refunded_at')->nullable()->after('gateway_ref');
            $table->unique(['payment_id', 'status'], 'refunds_payment_status_unique');
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropUnique('refunds_payment_status_unique');
            $table->dropColumn(['gateway_ref', 'refunded_at']);
        });
    }
};