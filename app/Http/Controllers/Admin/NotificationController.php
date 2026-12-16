<?php

namespace App\Http\Controllers\Admin;

use App\Models\LeaveAnnouncement;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $query = DatabaseNotification::query()->latest();

        if ($request->filled('unread')) {
            $query->whereNull('read_at');
        }

        return view('admin.notifications.index', [
            'notifications' => $query->paginate(25)->withQueryString(),
            'unread' => DatabaseNotification::query()->whereNull('read_at')->count(),
            'announcements' => LeaveAnnouncement::query()
                ->visible()
                ->orderByDesc('start_date')
                ->limit(6)
                ->get(),
        ]);
    }

    public function destroy(Request $request, string $notification): RedirectResponse
    {
        abort_unless($request->user()->can('notifications.delete'), 403);

        DatabaseNotification::query()->whereKey($notification)->delete();

        return back()->with('status', __('تم حذف الإشعار.'));
    }

    public function clear(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('notifications.delete'), 403);

        $query = DatabaseNotification::query();

        if (! $request->boolean('all')) {
            $query->whereNotNull('read_at');
        }

        $deleted = $query->delete();

        AuditLogger::log('notifications.cleared', __('حذف الإشعارات: ').$deleted, null, ['count' => $deleted]);

        return back()->with('status', __('تم حذف :count إشعاراً.', ['count' => $deleted]));
    }
}
