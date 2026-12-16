<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('official_holidays')) {
            Schema::create('official_holidays', function (Blueprint $table) {
                $table->id();
                $table->string('name_ar');
                $table->string('name_en')->nullable();
                $table->date('start_date');
                $table->date('end_date');
                $table->string('type', 30)->default('public');
                $table->boolean('applies_to_all_locations')->default(true);
                $table->boolean('repeats_annually')->default(false);
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();

                $table->index(['start_date', 'end_date']);
            });
        }

        if (! Schema::hasTable('official_holiday_work_location')) {
            Schema::create('official_holiday_work_location', function (Blueprint $table) {
                $table->id();
                $table->foreignId('official_holiday_id')->constrained()->cascadeOnDelete();
                $table->foreignId('work_location_id')->constrained()->cascadeOnDelete();
                $table->unique(['official_holiday_id', 'work_location_id'], 'holiday_location_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('official_holiday_work_location');
        Schema::dropIfExists('official_holidays');
    }
};
