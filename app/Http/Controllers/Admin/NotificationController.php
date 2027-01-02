<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Models\DeviceToken;
use App\Models\LeaveAnnouncement;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\PushSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NotificationController extends Controller
{
    use BulkDeletes;

    public function index(Request $request, PushSender $push): View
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
            'fcmConfigured' => $push->configured(),
            'deviceTokensCount' => DeviceToken::query()->count(),
            'deviceTokens' => DeviceToken::query()
                ->with('user')
                ->latest('last_seen_at')
                ->limit(5)
                ->get(),
        ]);
    }

    public function updateFcm(Request $request, PushSender $push): RedirectResponse
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $request->validate([
            'service_account' => ['required', 'string'],
        ], [
            'service_account.required' => __('الصق محتوى ملف مفتاح الخدمة بصيغة JSON.'),
        ]);

        $decoded = json_decode(trim((string) $request->input('service_account')), true);

        if (! is_array($decoded)
            || empty($decoded['client_email'])
            || empty($decoded['private_key'])
            || empty($decoded['project_id'])) {
            throw ValidationException::withMessages([
                'service_account' => __('مفتاح الخدمة غير صالح. يجب أن يكون JSON ويحتوي client_email و private_key و project_id.'),
            ]);
        }

        $path = $push->credentialPath();
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        @chmod($path, 0600);
        Cache::forget('fcm.access_token');

        AuditLogger::log('settings.fcm.updated', __('تحديث بيانات اعتماد إشعارات FCM'), null, [
            'project_id' => $decoded['project_id'],
        ]);

        return back()->with('status', __('تم حفظ بيانات اعتماد FCM. ستُرسل الإشعارات الخارجية الآن.'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('notifications.delete'), 403);
        $ids = $this->bulkIds($request);
        $deleted = DatabaseNotification::query()->whereKey($ids)->delete();

        return back()->with('status', __('تم حذف :count إشعاراً.', ['count' => $deleted]));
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
