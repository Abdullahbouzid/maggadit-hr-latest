<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_schedules', function (Blueprint $table): void {
            $table->unsignedSmallInteger('overtime_minimum_minutes')->default(30)->change();
        });

        // Schedules created before the 30-minute rule stored 0, which counted every extra minute as overtime.
        DB::table('work_schedules')->where('overtime_minimum_minutes', 0)->update(['overtime_minimum_minutes' => 30]);
    }

    public function down(): void
    {
        Schema::table('work_schedules', function (Blueprint $table): void {
            $table->unsignedSmallInteger('overtime_minimum_minutes')->default(0)->change();
        });
    }
};
