<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Models\Employee;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    use BulkDeletes;

    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()->with(['roles', 'employee'])->orderBy('name')->paginate(15),
            'roles' => Role::query()->withCount('users', 'permissions')->orderBy('name')->get(),
            'roleLabels' => PermissionCatalog::roleLabels(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => Role::query()->withCount('permissions')->orderBy('name')->get(),
            'roleLabels' => PermissionCatalog::roleLabels(),
            'employees' => Employee::query()->whereNull('user_id')->orderBy('full_name_ar')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('users.create'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $user->syncRoles($data['roles']);

        if (! empty($data['employee_id'])) {
            Employee::query()->whereKey($data['employee_id'])->update(['user_id' => $user->id]);
        }

        AuditLogger::log('user.created', __('إضافة مستخدم: ').$user->name, $user);

        return redirect()->route('admin.users.show', $user)->with('status', __('تم إنشاء المستخدم وإسناد الأدوار.'));
    }

    public function show(User $user): View
    {
        return view('admin.users.show', [
            'user' => $user->load(['roles', 'employee']),
            'permissions' => $user->getAllPermissions()->pluck('name')->sort()->values(),
            'groups' => PermissionCatalog::groups(),
            'roleLabels' => PermissionCatalog::roleLabels(),
        ]);
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user->load('roles'),
            'roles' => Role::query()->withCount('permissions')->orderBy('name')->get(),
            'roleLabels' => PermissionCatalog::roleLabels(),
            'employees' => Employee::query()
                ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user->id))
                ->orderBy('full_name_ar')
                ->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->can('users.update'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'password' => ['nullable', 'string', 'min:6'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'is_active' => $request->boolean('is_active', true),
            ...($request->filled('password') ? ['password' => Hash::make($data['password'])] : []),
        ]);

        $user->syncRoles($data['roles']);

        Employee::query()->where('user_id', $user->id)->update(['user_id' => null]);
        if (! empty($data['employee_id'])) {
            Employee::query()->whereKey($data['employee_id'])->update(['user_id' => $user->id]);
        }

        AuditLogger::log('user.updated', __('تعديل مستخدم: ').$user->name, $user);

        return redirect()->route('admin.users.show', $user)->with('status', __('تم تحديث المستخدم والأدوار.'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('users.delete'), 403);
        $deleted = 0;
        $skipped = 0;

        foreach ($this->bulkIds($request) as $id) {
            $user = User::query()->find($id);
            if ($user === null || $user->id === $request->user()->id || ($user->hasRole('super_admin') && User::query()->role('super_admin')->count() <= 1)) {
                $skipped++;
                continue;
            }
            DB::transaction(function () use ($user): void {
                $user->tokens()->delete();
                $user->employee?->update(['user_id' => null]);
                $user->syncRoles([]);
                $user->delete();
            });
            AuditLogger::log('user.deleted', __('حذف مستخدم: ').$user->name, null, ['user_id' => $user->id, 'email' => $user->email]);
            $deleted++;
        }

        return redirect()->route('admin.users.index')->with('status', $this->bulkSummary($deleted, $skipped));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->can('users.delete'), 403);

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => __('لا يمكنك حذف حسابك الحالي.')]);
        }

        if ($user->hasRole('super_admin') && User::query()->role('super_admin')->count() <= 1) {
            return back()->withErrors(['user' => __('لا يمكن حذف آخر حساب مدير نظام.')]);
        }

        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();
            $user->employee?->update(['user_id' => null]);
            $user->syncRoles([]);
            $user->delete();
        });

        AuditLogger::log('user.deleted', __('حذف مستخدم: ').$user->name, null, ['user_id' => $user->id, 'email' => $user->email]);

        return redirect()->route('admin.users.index')->with('status', __('تم حذف المستخدم.'));
    }
}
