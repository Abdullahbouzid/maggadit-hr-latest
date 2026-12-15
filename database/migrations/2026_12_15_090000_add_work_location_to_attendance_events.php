<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_events', function (Blueprint $table) {
            $table->foreignId('work_location_id')
                ->nullable()
                ->after('employee_id')
                ->constrained('work_locations')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attendance_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('work_location_id');
        });
    }
};
