<?php

namespace App\Http\Controllers\Api;

use App\Models\LeaveAnnouncement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        if ($employee === null) {
            return response()->json(['data' => []]);
        }

        $announcements = LeaveAnnouncement::query()
            ->visible()
            ->with(['departments:id', 'employees:id', 'leaveType'])
            ->orderByDesc('start_date')
            ->limit(30)
            ->get()
            ->filter(fn (LeaveAnnouncement $announcement): bool => $announcement->targetsEmployee($employee))
            ->values()
            ->map(fn (LeaveAnnouncement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'body' => $announcement->body,
                'type' => $announcement->as_holiday ? 'holiday' : 'leave',
                'leave_type' => $announcement->leaveType?->display_name,
                'start_date' => $announcement->start_date->toDateString(),
                'end_date' => $announcement->end_date->toDateString(),
                'days' => $announcement->daysCount(),
                'applied' => $announcement->applied_at !== null,
            ]);

        return response()->json(['data' => $announcements]);
    }
}
