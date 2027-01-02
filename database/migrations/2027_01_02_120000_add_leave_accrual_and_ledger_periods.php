<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('leave_types', 'accrual_mode')) {
            Schema::table('leave_types', function (Blueprint $table): void {
                $table->string('accrual_mode', 20)->default('yearly')->after('annual_days');
            });
        }

        if (! Schema::hasColumn('leave_balance_transactions', 'period_key')) {
            Schema::table('leave_balance_transactions', function (Blueprint $table): void {
                $table->string('period_key', 60)->nullable()->after('reason');
                $table->unique(
                    ['employee_id', 'leave_type_id', 'type', 'period_key'],
                    'leave_tx_period_unique',
                );
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('leave_balance_transactions', 'period_key')) {
            Schema::table('leave_balance_transactions', function (Blueprint $table): void {
                $table->dropUnique('leave_tx_period_unique');
                $table->dropColumn('period_key');
            });
        }

        if (Schema::hasColumn('leave_types', 'accrual_mode')) {
            Schema::table('leave_types', function (Blueprint $table): void {
                $table->dropColumn('accrual_mode');
            });
        }
    }
};
