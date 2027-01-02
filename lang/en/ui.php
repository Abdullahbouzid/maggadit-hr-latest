<?php

return [
    'roles' => [
        'super_admin' => 'System administrator',
        'admin' => 'HR director',
        'hr_manager' => 'HR manager',
        'branch_manager' => 'Branch manager',
        'supervisor' => 'Supervisor',
        'employee' => 'Employee',
    ],
    'theme' => [
        'light' => 'Light mode',
        'dark' => 'Dark mode',
        'toggle' => 'Toggle theme',
    ],
    'language' => [
        'switch' => 'العربية',
        'title' => 'Switch language',
    ],
    'enums' => [
        'attendanceStatus' => [
            'present' => 'Present',
            'late' => 'Late',
            'absent' => 'Absent',
            'leave' => 'On leave',
            'holiday' => 'Official holiday',
            'half_day' => 'Half day',
            'incomplete' => 'Incomplete',
            'overtime' => 'Overtime',
        ],
        'employeeStatus' => [
            'active' => 'Active',
            'suspended' => 'Suspended',
            'resigned' => 'Resigned',
            'terminated' => 'Terminated',
        ],
        'employmentType' => [
            'full_time' => 'Full-time',
            'part_time' => 'Part-time',
            'contract' => 'Contract',
            'shift' => 'Shift',
        ],
        'gender' => [
            'male' => 'Male',
            'female' => 'Female',
        ],
        'leaveRequestStatus' => [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
        ],
        'missedCheckoutStatus' => [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
        ],
        'permissionStatus' => [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
        ],
        'leaveTransactionType' => [
            'add' => 'Add',
            'deduct' => 'Deduct',
            'accrual' => 'Accrual',
            'carry_over' => 'Carry over',
            'correction' => 'Correction',
            'accrual' => 'Accrual',
            'carry_over' => 'Carry over',
        ],
        'leaveAccrualMode' => [
            'yearly' => 'Yearly',
            'monthly' => 'Monthly',
        ],
        'leaveUnit' => [
            'days' => 'Days',
            'hours' => 'Hours',
            'half_day' => 'Half day',
        ],
        'workScheduleType' => [
            'fixed' => 'Fixed',
            'shift' => 'Shifts',
            'flexible' => 'Flexible',
        ],
    ],
];
