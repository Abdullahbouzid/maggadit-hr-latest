<?php

namespace App\Http\Controllers\Api;

use App\Models\OfficialHoliday;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class HolidayController extends Controller
{
    public function index(): JsonResponse
    {
        $holidays = OfficialHoliday::query()
            ->active()
            ->whereDate('end_date', '>=', Carbon::today())
            ->orderBy('start_date')
            ->get()
            ->map(fn (OfficialHoliday $h) => [
                'id' => $h->id,
                'name' => $h->display_name,
                'name_en' => $h->name_en,
                'start_date' => $h->start_date->toDateString(),
                'end_date' => $h->end_date->toDateString(),
                'type' => $h->type,
            ]);

        return response()->json(['data' => $holidays]);
    }
}
