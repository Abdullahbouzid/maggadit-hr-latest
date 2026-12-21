<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Employee identity is keyed on `employee_number`; the optional national ID is
 * no longer collected anywhere in the panel, the API or the import template.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('employees', 'national_id')) {
            return;
        }

        Schema::table('employees', function (Blueprint $table): void {
            $table->dropUnique(['national_id']);
            $table->dropColumn('national_id');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('employees', 'national_id')) {
            return;
        }

        Schema::table('employees', function (Blueprint $table): void {
            $table->string('national_id', 30)->nullable()->unique()->after('email');
        });
    }
};
