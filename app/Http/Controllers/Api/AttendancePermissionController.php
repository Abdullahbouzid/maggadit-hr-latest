<?php

namespace App\Http\Controllers\Api;

use App\Enums\PermissionStatus;
use App\Http\Requests\Api\StoreAttendancePermissionRequest;
use App\Models\AttendancePermission;
use App\Models\AttendancePermissionType;
use App\Services\Attendance\AttendancePermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttendancePermissionController extends Controller
{
    public function __construct(private readonly AttendancePermissionService $permissions) {}

    public function types(): JsonResponse
    {
        $types = AttendancePermissionType::query()
            ->active()
            ->orderBy('sort_order')
            ->get()
            ->map(fn (AttendancePermissionType $type): array => $this->typePayload($type));

        return response()->json(['data' => $types]);
    }

    public function index(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        $permissions = AttendancePermission::query()
            ->with('type')
            ->where('employee_id', $employee->id)
            ->when($request->filled('from'), fn ($q) => $q->whereDate('work_date', '>=', $request->date('from')->toDateString()))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('work_date', '<=', $request->date('to')->toDateString()))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->orderByDesc('work_date')
            ->orderByDesc('id')
            ->paginate(min(50, (int) $request->integer('per_page', 20)));

        return response()->json([
            'data' => collect($permissions->items())->map(fn (AttendancePermission $permission): array => $this->payload($permission)),
            'meta' => [
                'current_page' => $permissions->currentPage(),
                'last_page' => $permissions->lastPage(),
                'total' => $permissions->total(),
            ],
        ]);
    }

    public function store(StoreAttendancePermissionRequest $request): JsonResponse
    {
        $employee = $request->user()->employee;
        $data = $request->validated();

        $type = AttendancePermissionType::query()->findOrFail($data['attendance_permission_type_id']);

        if ($type->requires_document && ! $request->hasFile('attachment')) {
            return response()->json([
                'message' => __('هذا النوع من الأذونات يتطلب إرفاق مستند.'),
                'errors' => ['attachment' => [__('المرفق مطلوب لهذا النوع.')]],
            ], 422);
        }

        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('permission-attachments', 'local');
        }

        $permission = $this->permissions->create($employee, $data, $request->user());

        return response()->json([
            'message' => $permission->isPending()
                ? __('تم إرسال طلب الإذن للموافقة.')
                : __('تم تسجيل الإذن واعتماده.'),
            'data' => $this->payload($permission->load('type')),
        ], 201);
    }

    public function cancel(Request $request, AttendancePermission $permission): JsonResponse
    {
        $employee = $request->user()->employee;

        abort_unless($permission->employee_id === $employee->id, 403, __('لا يمكنك إلغاء إذن موظف آخر.'));

        if (in_array($permission->status, [PermissionStatus::Rejected, PermissionStatus::Cancelled], true)) {
            return response()->json(['message' => __('لا يمكن إلغاء هذا الطلب.')], 422);
        }

        $this->permissions->cancel($permission, $request->user());

        return response()->json([
            'message' => __('تم إلغاء الإذن.'),
            'data' => $this->payload($permission->refresh()->load('type')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(AttendancePermission $permission): array
    {
        return [
            'id' => $permission->id,
            'type' => $permission->type ? $this->typePayload($permission->type) : null,
            'work_date' => $permission->work_date->toDateString(),
            'from_time' => substr((string) $permission->from_time, 0, 5),
            'to_time' => substr((string) $permission->to_time, 0, 5),
            'minutes' => $permission->minutes,
            'reason' => $permission->reason,
            'status' => $permission->status->value,
            'status_label' => $permission->status->getLabel(),
            'decision_note' => $permission->decision_note,
            'has_attachment' => $permission->attachment_path !== null,
            'created_at' => $permission->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function typePayload(AttendancePermissionType $type): array
    {
        return [
            'id' => $type->id,
            'code' => $type->code,
            'name' => $type->display_name, 'name_ar' => $type->name_ar,
            'name_en' => $type->name_en,
            'category' => $type->category,
            'requires_approval' => $type->requires_approval,
            'requires_document' => $type->requires_document,
            'max_minutes_per_request' => $type->max_minutes_per_request,
            'max_per_month' => $type->max_per_month,
        ];
    }
}
