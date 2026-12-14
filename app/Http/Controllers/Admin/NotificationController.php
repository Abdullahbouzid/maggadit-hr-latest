<?php

namespace App\Http\Controllers\Admin;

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
        ]);
    }
}
