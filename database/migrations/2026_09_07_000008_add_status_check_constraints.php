<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Enforce valid status enums at the database level. Constraint names are
     * versioned so migrations can drop them explicitly. Only applied on MySQL
     * (the production target); SQLite (tests/dev) enforces these invariants at
     * the application layer instead.
     */
    public function up(): void
    {
        if (config('database.default') !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_status_check CHECK (status IN ('pending','success','failed','refunded'))");
        DB::statement("ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_status_check CHECK (status IN ('active','expired','void'))");
        DB::statement("ALTER TABLE vouchers ADD CONSTRAINT vouchers_status_check CHECK (status IN ('unused','used','revoked'))");
        DB::statement("ALTER TABLE refunds ADD CONSTRAINT refunds_status_check CHECK (status IN ('pending','approved','rejected'))");
    }

    public function down(): void
    {
        if (config('database.default') !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE payments DROP CHECK payments_status_check');
        DB::statement('ALTER TABLE subscriptions DROP CHECK subscriptions_status_check');
        DB::statement('ALTER TABLE vouchers DROP CHECK vouchers_status_check');
        DB::statement('ALTER TABLE refunds DROP CHECK refunds_status_check');
    }
};