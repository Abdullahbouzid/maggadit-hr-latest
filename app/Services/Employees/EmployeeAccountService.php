<?php

namespace App\Services\Employees;

use App\Enums\EmployeeStatus;
use App\Models\Employee;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EmployeeAccountService
{
    /**
     * Create the login the employee uses in the mobile app and link it to the
     * employee file in one step, so HR never has to visit the users screen.
     */
    public function createFor(Employee $employee, string $email, string $password, ?string $role = null): User
    {
        return DB::transaction(function () use ($employee, $email, $password, $role): User {
            $user = User::query()->create([
                'name' => $employee->full_name_ar,
                'email' => $email,
                'phone' => $employee->phone,
                'password' => $password,
                'locale' => app()->getLocale() === 'en' ? 'en' : 'ar',
                'is_active' => $employee->status === EmployeeStatus::Active,
            ]);

            if ($role !== null && $role !== '') {
                $user->syncRoles([$role]);
            }

            $employee->forceFill(['user_id' => $user->id])->save();

            AuditLogger::log(
                'employee.account_created',
                __('إنشاء حساب دخول للموظف: :name', ['name' => $employee->full_name_ar]),
                $employee,
                ['email' => $email, 'role' => $role],
            );

            return $user;
        });
    }

    public function resetPassword(User $user, string $password): void
    {
        $user->forceFill(['password' => $password])->save();
        $user->tokens()->delete();

        AuditLogger::log(
            'employee.password_reset',
            __('إعادة تعيين كلمة مرور الدخول للموظف: :name', ['name' => $user->name]),
            $user->employee,
        );
    }

    /**
     * Keep the login usable when the employee is suspended, resigned or terminated.
     */
    public function syncStatus(Employee $employee): void
    {
        $user = $employee->user;

        if ($user === null) {
            return;
        }

        $active = $employee->status === EmployeeStatus::Active;

        if ($user->is_active === $active) {
            return;
        }

        $user->forceFill(['is_active' => $active])->save();

        if (! $active) {
            $user->tokens()->delete();
        }
    }

    /**
     * Readable password for the "generate" button: no ambiguous characters, so
     * it can be read over the phone without spelling mistakes.
     */
    public static function suggestPassword(): string
    {
        return Str::password(10, symbols: false, spaces: false);
    }
}
