<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('leave_announcements', 'notified_at')) {
            Schema::table('leave_announcements', function (Blueprint $table): void {
                $table->timestamp('notified_at')->nullable()->after('applied_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('leave_announcements', 'notified_at')) {
            Schema::table('leave_announcements', function (Blueprint $table): void {
                $table->dropColumn('notified_at');
            });
        }
    }
};
