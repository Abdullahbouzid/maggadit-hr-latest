<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    public function up(): void
    {
        // Sites that were drawn as polygons keep working as circles: the stored
        // radius already covers the whole shape, so no site is left without a
        // geofence once the polygon columns disappear.
        DB::table('work_locations')
            ->whereNotNull('geofence_polygon')
            ->update(['geofence_type' => 'circle']);

        Schema::table('work_locations', function (Blueprint $table) {
            $table->dropColumn(['geofence_type', 'geofence_polygon', 'geofence_inset_m']);
        });
    }

    public function down(): void
    {
        Schema::table('work_locations', function (Blueprint $table) {
            $table->string('geofence_type', 10)->default('circle')->after('geofence_radius_m');
            $table->json('geofence_polygon')->nullable()->after('geofence_type');
            $table->unsignedSmallInteger('geofence_inset_m')->nullable()->after('geofence_polygon');
        });
    }
};
