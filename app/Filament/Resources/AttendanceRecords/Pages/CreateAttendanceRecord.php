<?php

namespace App\Filament\Resources\AttendanceRecords\Pages;

use App\Filament\Resources\AttendanceRecords\AttendanceRecordResource;
use App\Models\Employee;
use App\Services\Attendance\AttendanceService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateAttendanceRecord extends CreateRecord
{
    protected static string $resource = AttendanceRecordResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $employee = Employee::query()->findOrFail($data['employee_id']);

        return app(AttendanceService::class)->recordManual($employee, [
            'work_date' => $data['work_date'],
            'check_in_at' => $data['check_in_at'] ?? null,
            'check_out_at' => $data['check_out_at'] ?? null,
            'work_location_id' => $data['work_location_id'] ?? null,
            'status' => $data['status'] ?? null,
            'notes' => $data['notes'],
        ], auth()->user());
    }
}
