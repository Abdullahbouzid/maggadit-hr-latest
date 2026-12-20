<?php

namespace App\Http\Requests;

use App\Models\LeaveAnnouncement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeaveAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can($this->route('announcement') ? 'announcements.update' : 'announcements.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->input('target_type');

        return [
            'title_ar' => ['required', 'string', 'max:150'],
            'title_en' => ['nullable', 'string', 'max:150'],
            'body_ar' => ['nullable', 'string', 'max:1000'],
            'body_en' => ['nullable', 'string', 'max:1000'],
            'leave_type_id' => ['nullable', 'exists:leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'target_type' => ['required', Rule::in([
                LeaveAnnouncement::TARGET_ALL,
                LeaveAnnouncement::TARGET_DEPARTMENTS,
                LeaveAnnouncement::TARGET_EMPLOYEES,
            ])],
            'departments' => [Rule::requiredIf($target === LeaveAnnouncement::TARGET_DEPARTMENTS), 'array'],
            'departments.*' => ['integer', 'exists:departments,id'],
            'employees' => [Rule::requiredIf($target === LeaveAnnouncement::TARGET_EMPLOYEES), 'array'],
            'employees.*' => ['integer', 'exists:employees,id'],
            'marks_attendance' => ['boolean'],
            'as_holiday' => ['boolean'],
            'deducts_balance' => ['boolean'],
            'notify_employees' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'marks_attendance' => $this->boolean('marks_attendance'),
            'as_holiday' => $this->boolean('as_holiday'),
            'deducts_balance' => $this->boolean('deducts_balance'),
            'notify_employees' => $this->boolean('notify_employees'),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title_ar.required' => __('عنوان الإعلان مطلوب.'),
            'end_date.after_or_equal' => __('تاريخ النهاية يجب أن يكون بعد تاريخ البداية أو مساوياً له.'),
            'departments.required' => __('اختر قسماً واحداً على الأقل.'),
            'employees.required' => __('اختر موظفاً واحداً على الأقل.'),
        ];
    }
}
