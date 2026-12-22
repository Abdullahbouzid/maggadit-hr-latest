<?php

namespace App\Http\Controllers\Admin;

use App\Services\Audit\AuditLogger;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->can('roles.view'), 403);

        $roles = Role::query()->with('permissions:id,name')->withCount('users')->orderBy('name')->get();

        return view('admin.roles.index', [
            'roles' => $roles,
            'groups' => PermissionCatalog::groups(),
            'roleLabels' => PermissionCatalog::roleLabels(),
        ]);
    }

    public function edit(Request $request, Role $role): View
    {
        abort_unless($request->user()->can('roles.update'), 403);

        return view('admin.roles.edit', [
            'role' => $role->load('permissions:id,name'),
            'groups' => PermissionCatalog::groups(),
            'roleLabels' => PermissionCatalog::roleLabels(),
            'assigned' => $role->permissions->pluck('name')->all(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_unless($request->user()->can('roles.update'), 403);

        if ($role->name === 'super_admin') {
            return back()->withErrors(['permissions' => __('لا يمكن تعديل صلاحيات مدير النظام لحماية النظام من فقدان الوصول.')]);
        }

        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $before = $role->permissions->pluck('name')->sort()->values()->all();

        DB::transaction(function () use ($role, $data): void {
            foreach ($data['permissions'] ?? [] as $permission) {
                Permission::findOrCreate($permission, 'web');
            }

            $role->syncPermissions($data['permissions'] ?? []);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        AuditLogger::log(
            'role.permissions.updated',
            __('تعديل صلاحيات الدور: ').($role->name),
            $role,
            ['before' => $before, 'after' => $data['permissions'] ?? []],
        );

        return redirect()
            ->route('admin.roles.index')
            ->with('status', __('تم تحديث صلاحيات الدور :role.', ['role' => $role->name]));
    }
}
