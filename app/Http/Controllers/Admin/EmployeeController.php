<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Enums\EmployeeStatus;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\JobPosition;
use App\Models\WorkLocation;
use App\Services\Attendance\AttendanceService;
use App\Services\Audit\AuditLogger;
use App\Services\Employees\EmployeeAccountService;
use App\Services\Employees\EmployeeLocationAssigner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class EmployeeController extends Controller
{
    use BulkDeletes;

    public function index(Request $request): View
    {
        $query = Employee::query()->with(['department', 'jobPosition', 'workLocation']);

        if ($request->filled('q')) {
            $query->search($request->string('q'));
        }
        if ($request->filled('department')) {
            $query->where('department_id', $request->integer('department'));
        }
        if ($request->filled('location')) {
            $query->where('work_location_id', $request->integer('location'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return view('admin.employees.index', [
            'employees' => $query->orderBy('employee_number')->paginate(15)->withQueryString(),
            'departments' => Department::query()->orderBy('name_ar')->get(),
            'positions' => JobPosition::query()->orderBy('title_ar')->get(),
            'locations' => WorkLocation::query()->orderBy('name_ar')->get(),
            'statuses' => EmployeeStatus::cases(),
            'counts' => [
                'total' => Employee::query()->count(),
                'active' => Employee::query()->where('status', EmployeeStatus::Active)->count(),
                'suspended' => Employee::query()->where('status', EmployeeStatus::Suspended)->count(),
                'terminated' => Employee::query()->where('status', EmployeeStatus::Terminated)->count(),
            ],
        ]);
    }

    public function bulkUpdate(Request $request, EmployeeLocationAssigner $locations): RedirectResponse
    {
        abort_unless($request->user()->can('employees.update'), 403);

        $data = $request->validate([
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => ['integer', 'exists:employees,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'job_position_id' => ['nullable', 'integer', 'exists:job_positions,id'],
            'work_locations' => ['nullable', 'array'],
            'work_locations.*' => ['integer', 'exists:work_locations,id'],
            'location_mode' => ['nullable', 'in:append,replace'],
            'make_primary' => ['nullable', 'boolean'],
        ], [
            'employee_ids.required' => __('اختر موظفاً واحداً على الأقل من الجدول.'),
        ]);

        $employeeIds = collect($data['employee_ids'])->map(fn ($id) => (int) $id)->unique()->values();

        $attributes = array_filter([
            'department_id' => $data['department_id'] ?? null,
            'job_position_id' => $data['job_position_id'] ?? null,
        ], fn ($value): bool => $value !== null && $value !== '');

        $locationIds = collect($data['work_locations'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $mode = $data['location_mode'] ?? 'append';
        $makePrimary = (bool) ($data['make_primary'] ?? false);

        if ($attributes === [] && $locationIds === []) {
            return back()->withErrors(['employee_ids' => __('اختر قسماً أو مسمى وظيفياً أو موقع عمل واحداً على الأقل.')]);
        }

        if ($mode === 'replace' && $locationIds === []) {
            return back()->withErrors(['work_locations' => __('اختر موقعاً واحداً على الأقل عند اختيار «استبدال المواقع الحالية».')]);
        }

        $updated = 0;

        DB::transaction(function () use ($employeeIds, $attributes, $locationIds, $mode, $makePrimary, $locations, &$updated): void {
            $employees = Employee::query()->whereKey($employeeIds)->get();

            foreach ($employees as $employee) {
                if ($attributes !== []) {
                    $employee->update($attributes);
                }

                if ($locationIds !== []) {
                    $current = $employee->locations()
                        ->pluck('work_locations.id')
                        ->map(fn ($id) => (int) $id)
                        ->all();

                    $target = $mode === 'replace'
                        ? $locationIds
                        : array_values(array_unique([...$current, ...$locationIds]));

                    $locations->sync($employee, $target, $makePrimary ? $locationIds[0] : null);
                }

                $updated++;
            }
        });

        AuditLogger::log(
            'employee.bulk_updated',
            __('تعديل جماعي لبيانات :count موظف.', ['count' => $updated]),
            null,
            [
                'employees' => $employeeIds->all(),
                'attributes' => $attributes,
                'locations' => $locationIds,
                'location_mode' => $mode,
                'make_primary' => $makePrimary,
            ],
        );

        return back()->with('status', __('تم تحديث بيانات :count موظف.', ['count' => $updated]));
    }

    public function create(): View
    {
        return view('admin.employees.create', [
            'departments' => Department::query()->orderBy('name_ar')->get(),
            'positions' => JobPosition::query()->orderBy('title_ar')->get(),
            'locations' => WorkLocation::query()->where('is_active', true)->orderBy('name_ar')->get(),
            'managers' => Employee::query()->orderBy('full_name_ar')->get(),
            'statuses' => EmployeeStatus::cases(),
            'assignedLocationIds' => [],
            'primaryLocationId' => null,
            'roles' => $this->assignableRoles(),
            'suggestedPassword' => EmployeeAccountService::suggestPassword(),
            'suggestedNumber' => $this->suggestedEmployeeNumber(),
        ]);
    }

    public function store(
        Request $request,
        EmployeeLocationAssigner $locations,
        EmployeeAccountService $accounts,
    ): RedirectResponse {
        abort_unless($request->user()->can('employees.create'), 403);

        $data = $this->validated($request);
        $account = $this->accountData($request, $data);

        $employee = DB::transaction(function () use ($request, $locations, $accounts, $data, $account): Employee {
            $employee = Employee::query()->create($data);

            $this->assignLocations($request, $employee, $locations);

            if ($account !== null) {
                $accounts->createFor($employee, $account['email'], $account['password'], $account['role']);
            }

            return $employee;
        });

        AuditLogger::log('employee.created', __('إضافة موظف: ').$employee->full_name_ar, $employee);

        $message = $account !== null
            ? __('تمت إضافة الموظف :name وإنشاء حساب الدخول للتطبيق.', ['name' => $employee->full_name_ar])
            : __('تمت إضافة الموظف ').$employee->full_name_ar.'.';

        return redirect()
            ->route('admin.employees.show', $employee)
            ->with('status', $message)
            ->with('account_email', $account['email'] ?? null);
    }

    public function show(Employee $employee, AttendanceService $attendance): View
    {
        $employee->load(['department', 'jobPosition', 'workLocation', 'workSchedule', 'manager', 'locations', 'user']);

        $checkInLocations = $attendance->locationsFor($employee);

        $assignedLocations = $employee->locations->map(fn (WorkLocation $location): array => [
            'location' => $location,
            'is_primary' => (bool) $location->pivot->is_primary,
            'valid_from' => $location->pivot->valid_from,
            'valid_to' => $location->pivot->valid_to,
        ]);

        if ($employee->workLocation !== null && ! $assignedLocations->contains(fn (array $row): bool => $row['location']->id === $employee->workLocation->id)) {
            $assignedLocations->prepend([
                'location' => $employee->workLocation,
                'is_primary' => true,
                'valid_from' => null,
                'valid_to' => null,
            ]);
        }

        $assignedLocations = $assignedLocations->sortByDesc('is_primary')->values();

        return view('admin.employees.show', [
            'checkInLocations' => $checkInLocations,
            'assignedLocations' => $assignedLocations,
            'employee' => $employee,
            'records' => AttendanceRecord::query()
                ->where('employee_id', $employee->id)
                ->orderByDesc('work_date')
                ->limit(10)
                ->get(),
            'balances' => EmployeeLeaveBalance::query()
                ->with('leaveType')
                ->where('employee_id', $employee->id)
                ->orderByDesc('year')
                ->get(),
            'transfers' => $employee->transfers()->with(['fromLocation', 'toLocation'])->latest('transferred_at')->limit(10)->get(),
        ]);
    }

    public function edit(Employee $employee): View
    {
        return view('admin.employees.edit', [
            'employee' => $employee->load(['department', 'jobPosition', 'workLocation', 'manager']),
            'departments' => Department::query()->orderBy('name_ar')->get(),
            'positions' => JobPosition::query()->orderBy('title_ar')->get(),
            'locations' => WorkLocation::query()->orderBy('name_ar')->get(),
            'managers' => Employee::query()->whereKeyNot($employee->id)->orderBy('full_name_ar')->get(),
            'statuses' => EmployeeStatus::cases(),
            'assignedLocationIds' => $this->assignedLocationIds($employee),
            'primaryLocationId' => $employee->work_location_id,
            'roles' => $this->assignableRoles(),
            'account' => $employee->user?->load('roles'),
        ]);
    }

    public function update(
        Request $request,
        Employee $employee,
        EmployeeLocationAssigner $locations,
        EmployeeAccountService $accounts,
    ): RedirectResponse {
        abort_unless($request->user()->can('employees.update'), 403);

        $data = $request->validate([
            'reset_password' => ['nullable', 'string', 'min:8', 'max:72'],
        ]);

        DB::transaction(function () use ($request, $employee, $locations, $accounts, $data): void {
            $employee->update($this->validated($request, $employee));

            $this->assignLocations($request, $employee, $locations);

            $accounts->syncStatus($employee);

            if ($employee->user !== null && ! empty($data['reset_password'])) {
                $accounts->resetPassword($employee->user, $data['reset_password']);
            }
        });

        AuditLogger::log('employee.updated', __('تعديل بيانات الموظف: ').$employee->full_name_ar, $employee);

        return redirect()
            ->route('admin.employees.show', $employee)
            ->with('status', __('تم تحديث بيانات الموظف ').$employee->full_name_ar.'.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('employees.delete'), 403);
        $deleted = 0;
        $skipped = 0;

        foreach ($this->bulkIds($request) as $id) {
            $employee = Employee::query()->find($id);
            if ($employee === null || $employee->subordinates()->exists() || Department::query()->where('manager_id', $employee->id)->exists()) {
                $skipped++;
                continue;
            }
            DB::transaction(function () use ($employee): void {
                $user = $employee->user;
                if ($user) {
                    $user->tokens()->delete();
                    $user->forceFill(['is_active' => false])->save();
                }
                $employee->delete();
            });
            AuditLogger::log('employee.deleted', __('حذف موظف: ').$employee->full_name_ar, $employee);
            $deleted++;
        }

        return redirect()->route('admin.employees.index')->with('status', $this->bulkSummary($deleted, $skipped));
    }

    public function destroy(Request $request, Employee $employee): RedirectResponse
    {
        abort_unless($request->user()->can('employees.delete'), 403);

        if ($employee->subordinates()->exists() || Department::query()->where('manager_id', $employee->id)->exists()) {
            return back()->withErrors(['employee' => __('لا يمكن حذف موظف مرتبط بأقسام أو موظفين كمدير مباشر. أعد إسناد المسؤوليات أولاً.')]);
        }

        DB::transaction(function () use ($employee): void {
            $user = $employee->user;

            if ($user) {
                $user->tokens()->delete();
                $user->forceFill(['is_active' => false])->save();
            }

            $employee->delete();
        });

        AuditLogger::log('employee.deleted', __('حذف موظف: ').$employee->full_name_ar, $employee);

        return redirect()
            ->route('admin.employees.index')
            ->with('status', __('تم حذف الموظف ').$employee->full_name_ar.'.');
    }

    private function validated(Request $request, ?Employee $employee = null): array
    {
        $data = $request->validate([
            'employee_number' => ['required', 'string', 'max:20', 'unique:employees,employee_number,'.($employee?->id ?? 'NULL')],
            'full_name_ar' => ['required', 'string', 'max:255'],
            'full_name_en' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['nullable', 'in:male,female'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'job_position_id' => ['nullable', 'exists:job_positions,id'],
            'work_locations' => ['nullable', 'array'],
            'work_locations.*' => ['integer', 'exists:work_locations,id'],
            'primary_location_id' => ['nullable', 'integer', 'exists:work_locations,id'],
            'manager_id' => ['nullable', 'exists:employees,id', 'not_in:'.($employee?->id ?? 0)],
            'employment_type' => ['required', 'in:full_time,part_time,contract,remote'],
            'status' => ['required', 'in:active,suspended,resigned,terminated'],
            'hire_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['department_id'] ??= Department::query()->orderBy('name_ar')->value('id');
        $data['job_position_id'] ??= JobPosition::query()->orderBy('title_ar')->value('id');

        return $data;
    }

    /**
     * Account fields are only validated when HR ticks "إنشاء حساب دخول",
     * so an employee can still be created without app access.
     *
     * @param  array<string, mixed>  $employeeData
     * @return array{email: string, password: string, role: string|null}|null
     */
    private function accountData(Request $request, array &$employeeData): ?array
    {
        if (! $request->boolean('create_account')) {
            return null;
        }

        $data = $request->validate([
            'account_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'account_password' => ['required', 'string', 'min:8', 'max:72'],
            'account_role' => ['nullable', 'string', 'exists:roles,name'],
        ], [
            'account_email.required' => __('أدخل البريد الإلكتروني لحساب الدخول.'),
            'account_email.unique' => __('هذا البريد مستخدم لحساب آخر.'),
            'account_password.required' => __('أدخل كلمة مرور لحساب الدخول.'),
            'account_password.min' => __('كلمة المرور يجب أن تكون ٨ أحرف على الأقل.'),
        ]);

        if (empty($employeeData['email'])) {
            $employeeData['email'] = $data['account_email'];
        }

        return [
            'email' => $data['account_email'],
            'password' => $data['account_password'],
            'role' => $data['account_role'] ?? 'employee',
        ];
    }

    /**
     * Next free employee number so HR does not have to look it up.
     */
    private function suggestedEmployeeNumber(): string
    {
        $last = Employee::query()->withTrashed()->orderByDesc('id')->value('employee_number');

        if (is_string($last) && preg_match('/(\d+)$/', $last, $matches) === 1) {
            return 'EMP-'.str_pad((string) (((int) $matches[1]) + 1), 4, '0', STR_PAD_LEFT);
        }

        return 'EMP-0001';
    }

    /**
     * @return \Illuminate\Support\Collection<int, array{name: string, label: string}>
     */
    private function assignableRoles()
    {
        $labels = \App\Support\PermissionCatalog::roleLabels();

        return Role::query()
            ->where('name', '!=', 'super_admin')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role): array => [
                'name' => $role->name,
                'label' => $labels[$role->name] ?? $role->name,
            ]);
    }

    /**
     * Location input is optional so callers that only send `work_location_id`
     * (API, imports, tests) keep working unchanged.
     */
    private function assignLocations(Request $request, Employee $employee, EmployeeLocationAssigner $locations): void
    {
        if (! $request->boolean('locations_submitted')) {
            return;
        }

        $ids = collect($request->input('work_locations', []))
            ->map(fn ($id) => (int) $id)
            ->all();

        $result = $locations->sync($employee, $ids, $request->integer('primary_location_id') ?: null);

        if ($result['ids'] !== []) {
            AuditLogger::log(
                'employee.locations.assigned',
                __('إسناد مواقع عمل للموظف ').$employee->full_name_ar,
                $employee,
                ['locations' => $result['ids'], 'primary' => $result['primary']],
            );
        }
    }

    /**
     * @return array<int, int>
     */
    private function assignedLocationIds(Employee $employee): array
    {
        $ids = $employee->locations()->pluck('work_locations.id')->map(fn ($id) => (int) $id)->all();

        if ($employee->work_location_id !== null && ! in_array((int) $employee->work_location_id, $ids, true)) {
            $ids[] = (int) $employee->work_location_id;
        }

        return $ids;
    }
}
