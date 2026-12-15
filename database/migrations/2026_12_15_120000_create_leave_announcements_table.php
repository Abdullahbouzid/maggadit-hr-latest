<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('leave_announcements')) {
            Schema::create('leave_announcements', function (Blueprint $table): void {
                $table->id();
                $table->string('title_ar');
                $table->string('title_en')->nullable();
                $table->text('body_ar')->nullable();
                $table->text('body_en')->nullable();
                $table->foreignId('leave_type_id')->nullable()->constrained('leave_types')->nullOnDelete();
                $table->date('start_date');
                $table->date('end_date');
                $table->string('target_type', 20)->default('all');
                $table->boolean('marks_attendance')->default(true);
                $table->boolean('as_holiday')->default(false);
                $table->boolean('deducts_balance')->default(false);
                $table->boolean('notify_employees')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('applied_at')->nullable();
                $table->unsignedInteger('records_count')->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['start_date', 'end_date']);
            });
        }

        if (! Schema::hasTable('leave_announcement_department')) {
            Schema::create('leave_announcement_department', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('leave_announcement_id')->constrained()->cascadeOnDelete();
                $table->foreignId('department_id')->constrained()->cascadeOnDelete();
                $table->unique(['leave_announcement_id', 'department_id'], 'announcement_department_unique');
            });
        }

        if (! Schema::hasTable('leave_announcement_employee')) {
            Schema::create('leave_announcement_employee', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('leave_announcement_id')->constrained()->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
                $table->unique(['leave_announcement_id', 'employee_id'], 'announcement_employee_unique');
            });
        }

        if (! Schema::hasColumn('attendance_records', 'leave_announcement_id')) {
            Schema::table('attendance_records', function (Blueprint $table): void {
                $table->foreignId('leave_announcement_id')
                    ->nullable()
                    ->after('work_location_id')
                    ->constrained('leave_announcements')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('attendance_records', 'leave_announcement_id')) {
            Schema::table('attendance_records', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('leave_announcement_id');
            });
        }

        Schema::dropIfExists('leave_announcement_employee');
        Schema::dropIfExists('leave_announcement_department');
        Schema::dropIfExists('leave_announcements');
    }
};
