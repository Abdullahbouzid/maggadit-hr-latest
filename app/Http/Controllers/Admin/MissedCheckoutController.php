<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Enums\MissedCheckoutStatus;
use App\Models\Department;
use App\Models\MissedCheckoutRequest;
use App\Models\WorkLocation;
use App\Services\Attendance\MissedCheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MissedCheckoutController extends Controller
{
    use BulkDeletes;

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('attendance.approve-checkout'), 403);

        $status = $request->string('status')->toString() ?: 'pending';
        if (! in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $status = 'pending';
        }

        $query = MissedCheckoutRequest::query()
            ->with(['employee.department', 'employee.workLocation', 'record', 'decidedBy'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($request->filled('location'), fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('work_location_id', $request->integer('location'))))
            ->when($request->filled('department'), fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $request->integer('department'))))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('work_date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('work_date', '<=', $request->date('to')))
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = $request->string('q');
                $q->whereHas('employee', fn ($e) => $e->search($term));
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('work_date')
            ->orderByDesc('id');

        return view('admin.attendance.missed', [
            'claims' => $query->paginate(20)->withQueryString(),
            'status' => $status,
            'counts' => [
                'pending' => MissedCheckoutRequest::query()->pending()->count(),
                'approved' => MissedCheckoutRequest::query()->where('status', MissedCheckoutStatus::Approved->value)->count(),
                'rejected' => MissedCheckoutRequest::query()->where('status', MissedCheckoutStatus::Rejected->value)->count(),
            ],
            'locations' => WorkLocation::query()->orderBy('name_ar')->get(),
            'departments' => Department::query()->orderBy('name_ar')->get(),
        ]);
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('attendance.approve-checkout'), 403);
        $deleted = 0;
        $skipped = 0;

        foreach ($this->bulkIds($request) as $id) {
            $claim = MissedCheckoutRequest::query()->find($id);
            if ($claim === null) {
                $skipped++;
                continue;
            }
            $claim->delete();
            $deleted++;
        }

        return redirect()->route('admin.attendance.missed.index')->with('status', $this->bulkSummary($deleted, $skipped));
    }

    public function approve(Request $request, MissedCheckoutRequest $missedCheckout, MissedCheckoutService $service): RedirectResponse
    {
        abort_unless($request->user()->can('attendance.approve-checkout'), 403);

        $data = $request->validate([
            'check_out_time' => ['nullable', 'date_format:H:i'],
            'decision_note' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'decision_note.required' => __('سبب الاعتماد مطلوب لتوثيق العملية.'),
            'decision_note.min' => __('اكتب سبباً واضحاً (3 أحرف على الأقل).'),
            'check_out_time.date_format' => __('صيغة الوقت يجب أن تكون HH:MM.'),
        ]);

        try {
            $service->approve($missedCheckout, $request->user(), $data['decision_note'], $data['check_out_time'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['decision_note' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.attendance.missed.index')
            ->with('status', __('تم اعتماد وقت الانصراف وتسوية سجل الحضور.'));
    }

    public function reject(Request $request, MissedCheckoutRequest $missedCheckout, MissedCheckoutService $service): RedirectResponse
    {
        abort_unless($request->user()->can('attendance.approve-checkout'), 403);

        $data = $request->validate([
            'decision_note' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'decision_note.required' => __('سبب الرفض مطلوب.'),
            'decision_note.min' => __('اكتب سبباً واضحاً (3 أحرف على الأقل).'),
        ]);

        try {
            $service->reject($missedCheckout, $request->user(), $data['decision_note']);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['decision_note' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.attendance.missed.index')
            ->with('status', __('تم رفض طلب تصحيح الانصراف.'));
    }
}
