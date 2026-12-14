<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_schedules', function (Blueprint $table) {
            $table->string('code', 30)->nullable()->unique()->after('id');
            $table->string('name_en', 100)->nullable()->after('name');
            $table->time('punch_in_from')->nullable()->after('break_minutes');
            $table->time('punch_in_to')->nullable()->after('punch_in_from');
            $table->time('punch_out_from')->nullable()->after('punch_in_to');
            $table->time('punch_out_to')->nullable()->after('punch_out_from');
            $table->unsignedSmallInteger('early_leave_grace_minutes')->default(0)->after('punch_out_to');
            $table->unsignedSmallInteger('overtime_minimum_minutes')->default(0)->after('early_leave_grace_minutes');
            $table->boolean('crosses_midnight')->default(false)->after('overtime_minimum_minutes');
            $table->text('notes')->nullable()->after('crosses_midnight');
        });

        Schema::create('work_schedule_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_schedule_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->boolean('is_working_day')->default(true);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedSmallInteger('grace_minutes')->nullable();
            $table->unsignedSmallInteger('break_minutes')->nullable();
            $table->boolean('crosses_midnight')->default(false);
            $table->time('punch_in_from')->nullable();
            $table->time('punch_in_to')->nullable();
            $table->time('punch_out_from')->nullable();
            $table->time('punch_out_to')->nullable();
            $table->timestamps();

            $table->unique(['work_schedule_id', 'weekday']);
        });

        Schema::create('employee_schedule_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_schedule_id')->constrained()->cascadeOnDelete();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('reason')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['employee_id', 'effective_from']);
        });

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dateTime('scheduled_start_at')->nullable()->after('check_out_at');
            $table->dateTime('scheduled_end_at')->nullable()->after('scheduled_start_at');
            $table->unsignedInteger('raw_late_minutes')->nullable()->after('late_minutes');
            $table->unsignedInteger('justified_minutes')->default(0)->after('raw_late_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropColumn(['scheduled_start_at', 'scheduled_end_at', 'raw_late_minutes', 'justified_minutes']);
        });

        Schema::dropIfExists('employee_schedule_assignments');
        Schema::dropIfExists('work_schedule_days');

        Schema::table('work_schedules', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn([
                'code', 'name_en', 'punch_in_from', 'punch_in_to', 'punch_out_from', 'punch_out_to',
                'early_leave_grace_minutes', 'overtime_minimum_minutes', 'crosses_midnight', 'notes',
            ]);
        });
    }
};
