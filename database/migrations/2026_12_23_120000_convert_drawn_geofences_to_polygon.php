<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // The freehand "drawn" mode was removed: those locations are regular polygons.
        DB::table('work_locations')
            ->where('geofence_type', 'drawn')
            ->update(['geofence_type' => 'polygon']);
    }

    public function down(): void
    {
        // Irreversible by design: the two shapes are stored identically.
    }
};
