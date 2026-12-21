<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_locations', function (Blueprint $table) {
            $table->string('geofence_type', 10)->default('circle')->after('geofence_radius_m');
            $table->json('geofence_polygon')->nullable()->after('geofence_type');
        });
    }

    public function down(): void
    {
        Schema::table('work_locations', function (Blueprint $table) {
            $table->dropColumn(['geofence_type', 'geofence_polygon']);
        });
    }
};
