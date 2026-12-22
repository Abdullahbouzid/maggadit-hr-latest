<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_permission_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->string('category', 30)->default('other');
            $table->boolean('requires_approval')->default(true);
            $table->boolean('requires_document')->default(false);
            $table->boolean('counts_as_work')->default(true);
            $table->unsignedSmallInteger('max_minutes_per_request')->nullable();
            $table->unsignedSmallInteger('max_per_month')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('attendance_permissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attendance_permission_type_id')->constrained('attendance_permission_types')->restrictOnDelete();
            $table->date('work_date');
            $table->time('from_time');
            $table->time('to_time');
            $table->unsignedSmallInteger('minutes');
            $table->text('reason')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->foreignId('attendance_record_id')->nullable()->constrained('attendance_records')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['employee_id', 'work_date']);
            $table->index('status');
        });

        Schema::table('attendance_records', function (Blueprint $table): void {
            $table->unsignedSmallInteger('raw_early_leave_minutes')->nullable()->after('early_leave_minutes');
            $table->unsignedSmallInteger('permission_minutes')->default(0)->after('raw_early_leave_minutes');
            $table->unsignedSmallInteger('permission_justified_minutes')->default(0)->after('permission_minutes');
            $table->unsignedSmallInteger('excused_early_minutes')->default(0)->after('permission_justified_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('attendance_records', function (Blueprint $table): void {
            $table->dropColumn([
                'raw_early_leave_minutes',
                'permission_minutes',
                'permission_justified_minutes',
                'excused_early_minutes',
            ]);
        });

        Schema::dropIfExists('attendance_permissions');
        Schema::dropIfExists('attendance_permission_types');
    }
};
