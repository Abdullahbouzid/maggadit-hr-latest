<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\LoginRequest;
use App\Models\DeviceToken;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $employee = Employee::query()
            ->where('employee_number', $data['employee_number'])
            ->with('user')
            ->first();

        $user = $employee?->user;

        if (! $user instanceof User || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => __('الرقم الوظيفي أو كلمة المرور غير صحيحة.'),
            ], 401);
        }

        if (! $employee->isActive() || ! $user->is_active) {
            return response()->json([
                'message' => __('حساب الموظف غير نشط. راجع إدارة الموارد البشرية.'),
            ], 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        if (! empty($data['fcm_token'])) {
            DeviceToken::query()->updateOrCreate(
                ['token' => $data['fcm_token']],
                [
                    'user_id' => $user->id,
                    'platform' => $data['platform'] ?? 'android',
                    'device_name' => $data['device_name'] ?? null,
                    'last_seen_at' => now(),
                ],
            );
        }

        $token = $user->createToken($data['device_name'] ?? 'mobile-app')->plainTextToken;

        return response()->json([
            'token' => $token,
            'employee' => $this->employeePayload($employee),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => __('تم تسجيل الخروج.')]);
    }

    public function me(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        abort_if($employee === null, 404, 'لا يوجد ملف موظف مرتبط بهذا الحساب.');

        return response()->json(['data' => $this->employeePayload($employee)]);
    }

    private function employeePayload(Employee $employee): array
    {
        $employee->loadMissing(['workLocation', 'department', 'jobPosition', 'workSchedule']);

        return [
            'id' => $employee->id,
            'employee_number' => $employee->employee_number,
            'name' => $employee->full_name,
            'name_en' => $employee->full_name_en,
            'email' => $employee->email,
            'phone' => $employee->phone,
            'photo_url' => $employee->avatar_path ? asset('storage/'.$employee->avatar_path) : null,
            'department' => $employee->department?->display_name,
            'job_position' => $employee->jobPosition?->display_name,
            'work_location' => $employee->workLocation ? [
                'id' => $employee->workLocation->id,
                'name' => $employee->workLocation->display_name,
                ...$employee->workLocation->geofencePayload(),
            ] : null,
            'daily_hours' => (float) $employee->daily_hours,
            'schedule' => $employee->workSchedule ? [
                'start_time' => $employee->workSchedule->start_time,
                'end_time' => $employee->workSchedule->end_time,
                'working_days' => $employee->workSchedule->working_days,
            ] : null,
        ];
    }
}
