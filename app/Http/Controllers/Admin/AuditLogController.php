<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::query()->with('user')->latest();

        if ($request->filled('action')) {
            $query->where('action', $request->string('action'));
        }
        if ($request->filled('q')) {
            $query->where('description', 'like', '%'.$request->string('q').'%');
        }
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date('date'));
        }

        return view('admin.audit.index', [
            'logs' => $query->paginate(25)->withQueryString(),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
