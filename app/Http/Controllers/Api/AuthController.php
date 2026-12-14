<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\LoginRequest;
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
                'message' => 'الرقم الوظيفي أو كلمة المرور غير صحيحة.',
            ], 401);
        }

        if (! $employee->isActive()) {
            return response()->json([
                'message' => 'حساب الموظف غير نشط. راجع إدارة الموارد البشرية.',
            ], 403);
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

        return response()->json(['message' => 'تم تسجيل الخروج.']);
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
            'name' => $employee->full_name_ar,
            'name_en' => $employee->full_name_en,
            'email' => $employee->email,
            'phone' => $employee->phone,
            'photo_url' => $employee->avatar_path ? asset('storage/'.$employee->avatar_path) : null,
            'department' => $employee->department?->name_ar,
            'job_position' => $employee->jobPosition?->name_ar,
            'work_location' => $employee->workLocation ? [
                'id' => $employee->workLocation->id,
                'name' => $employee->workLocation->name_ar,
                'latitude' => (float) $employee->workLocation->latitude,
                'longitude' => (float) $employee->workLocation->longitude,
                'radius_m' => (int) $employee->workLocation->geofence_radius_m,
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
