<?php

namespace App\Services\Employees;

use App\Enums\EmployeeStatus;
use App\Models\Department;
use App\Models\Employee;
use App\Models\JobPosition;
use App\Models\WorkLocation;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Throwable;

class EmployeeImporter
{
    public const MAX_ROWS = 5000;

    /**
     * Column aliases accepted in the uploaded file (Arabic and English).
     *
     * @var array<string, array<int, string>>
     */
    private const COLUMNS = [
        'employee_number' => ['employee_number', 'employee number', 'رقم الموظف', 'الرقم الوظيفي'],
        'full_name_ar' => ['full_name_ar', 'name_ar', 'الاسم', 'الاسم الكامل', 'الاسم بالعربية'],
        'full_name_en' => ['full_name_en', 'name_en', 'الاسم بالإنجليزية'],
        'phone' => ['phone', 'mobile', 'الهاتف', 'الجوال', 'رقم الهاتف'],
        'email' => ['email', 'البريد الإلكتروني', 'البريد'],
        'gender' => ['gender', 'الجنس'],
        'hire_date' => ['hire_date', 'تاريخ التوظيف', 'تاريخ التعيين'],
        'department' => ['department', 'القسم', 'الإدارة'],
        'job_position' => ['job_position', 'position', 'المسمى الوظيفي', 'الوظيفة'],
        'work_location' => ['work_location', 'location', 'موقع العمل', 'الفرع'],
        'manager' => ['manager', 'manager_employee_number', 'المدير المباشر'],
        'employment_type' => ['employment_type', 'نوع الدوام'],
        'status' => ['status', 'الحالة', 'حالة الموظف'],
        'notes' => ['notes', 'ملاحظات'],
    ];

    private const EMPLOYMENT_TYPES = [
        'full_time' => 'full_time', 'دوام كامل' => 'full_time', 'كامل' => 'full_time',
        'part_time' => 'part_time', 'دوام جزئي' => 'part_time', 'جزئي' => 'part_time',
        'contract' => 'contract', 'عقد' => 'contract',
        'remote' => 'remote', 'عن بعد' => 'remote', 'عن بُعد' => 'remote',
    ];

    /**
     * @param  array<string, mixed>  $defaults
     * @return array{rows: int, created: int, updated: int, skipped: int, errors: array<int, array<string, mixed>>}
     */
    public function import(string $path, array $defaults = [], ?string $extension = null): array
    {
        $rows = $this->readRows($path, $extension);

        $report = ['rows' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];

        foreach ($rows as $index => $row) {
            if ($report['rows'] >= self::MAX_ROWS) {
                $report['errors'][] = [
                    'row' => $index + 2,
                    'column' => '-',
                    'message' => __('تم إيقاف الاسترداد عند الحد الأقصى :max صف.', ['max' => self::MAX_ROWS]),
                ];
                break;
            }

            $data = $this->mapRow($row);

            if ($data === []) {
                continue;
            }

            $report['rows']++;

            try {
                $result = DB::transaction(fn (): string => $this->persist($data, $defaults));
                $report[$result]++;
            } catch (Throwable $exception) {
                $report['skipped']++;
                $report['errors'][] = [
                    'row' => $index + 2,
                    'column' => $exception instanceof ImportRowException ? $exception->column : '-',
                    'message' => $exception->getMessage(),
                ];
            }
        }

        return $report;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function readRows(string $path, ?string $extension = null): array
    {
        $format = $this->detectFormat($path, $extension);

        if ($format === 'xls') {
            throw new ImportRowException(__('صيغة xls القديمة غير مدعومة — احفظ الملف بصيغة xlsx أو csv.'), 'file');
        }

        $reader = $format === 'xlsx'
            ? new XlsxReader()
            : new CsvReader($this->csvOptions($path));

        $rows = [];
        $reader->open($path);

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            break;
        }

        $reader->close();

        $header = array_shift($rows) ?? [];
        $map = $this->mapHeader($header);

        if (! isset($map['employee_number'])) {
            throw new ImportRowException(__('الملف لا يحتوي على عمود «الرقم الوظيفي». نزّل قالب الاسترداد واستخدمه.'), 'employee_number');
        }

        $mapped = [];
        foreach ($rows as $row) {
            $values = [];
            foreach ($map as $field => $columnIndex) {
                $values[$field] = $row[$columnIndex] ?? null;
            }
            $mapped[] = $values;
        }

        return $mapped;
    }

    /**
     * Uploaded files land in a temp path without an extension, so the format is
     * taken from the client extension first and from the file signature second.
     */
    private function detectFormat(string $path, ?string $extension): string
    {
        $extension = strtolower(trim((string) ($extension ?? pathinfo($path, PATHINFO_EXTENSION))));

        if (in_array($extension, ['xlsx', 'xls', 'csv', 'txt'], true)) {
            return $extension;
        }

        $handle = @fopen($path, 'rb');
        $magic = $handle === false ? '' : (string) fread($handle, 4);

        if ($handle !== false) {
            fclose($handle);
        }

        if (str_starts_with($magic, "PK\x03\x04")) {
            return 'xlsx';
        }

        if (str_starts_with($magic, "\xD0\xCF\x11\xE0")) {
            return 'xls';
        }

        return 'csv';
    }

    private function csvOptions(string $path): CsvOptions
    {
        $options = new CsvOptions();
        $sample = (string) @file_get_contents($path, false, null, 0, 65536);

        if ($sample === '') {
            return $options;
        }

        if (! mb_check_encoding($sample, 'UTF-8')) {
            $options->ENCODING = 'Windows-1256';
        }

        $firstLine = strtok($sample, "\n") ?: '';
        $delimiters = [',' => substr_count($firstLine, ','), ';' => substr_count($firstLine, ';'), "\t" => substr_count($firstLine, "\t")];
        arsort($delimiters);
        $options->FIELD_DELIMITER = (string) array_key_first($delimiters);

        return $options;
    }

    /**
     * @param  array<int, mixed>  $header
     * @return array<string, int>
     */
    private function mapHeader(array $header): array
    {
        $map = [];

        foreach ($header as $index => $label) {
            $normalized = $this->normalizeHeader($label);
            if ($normalized === '') {
                continue;
            }

            foreach (self::COLUMNS as $field => $aliases) {
                foreach ($aliases as $alias) {
                    if ($normalized === $this->normalizeHeader($alias)) {
                        $map[$field] = $index;
                        continue 3;
                    }
                }
            }
        }

        return $map;
    }

    private function normalizeHeader(mixed $value): string
    {
        $text = (string) ($value ?? '');
        // BOM, zero-width and bidi marks break exact comparison with the aliases.
        $text = preg_replace('/^[\x{FEFF}\x{200B}\x{200E}\x{200F}\x{202A}-\x{202E}]+/u', '', $text) ?? $text;
        $text = str_replace(["\u{00A0}", "\u{2007}", '\u{0640}'], ' ', $text);
        $text = preg_replace('/[\x{064B}-\x{0652}]/u', '', $text) ?? $text;
        $text = str_replace(['_', '-', "\u{2013}", "\u{2014}"], ' ', $text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return Str::lower(trim($text));
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function mapRow(array $row): array
    {
        $data = [];

        foreach ($row as $field => $value) {
            $value = $this->clean($value);

            if ($value === null) {
                continue;
            }

            $data[$field] = $value;
        }

        return $data;
    }

    private function clean(mixed $value): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_string($value)) {
            $value = trim($value);

            return $value === '' ? null : $value;
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $defaults
     */
    private function persist(array $data, array $defaults): string
    {
        $number = (string) ($data['employee_number'] ?? '');
        $name = (string) ($data['full_name_ar'] ?? '');

        if ($number === '') {
            throw new ImportRowException(__('الرقم الوظيفي مطلوب.'), 'employee_number');
        }

        if ($name === '') {
            throw new ImportRowException(__('الاسم بالعربية مطلوب.'), 'full_name_ar');
        }

        $attributes = [
            'full_name_ar' => $name,
            'full_name_en' => $data['full_name_en'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'gender' => $this->gender($data['gender'] ?? null),
            'hire_date' => $this->date($data['hire_date'] ?? null) ?? ($defaults['hire_date'] ?? now()->toDateString()),
            'department_id' => $this->departmentId($data['department'] ?? null, $defaults),
            'job_position_id' => $this->positionId($data['job_position'] ?? null, $defaults),
            'work_location_id' => $this->locationId($data['work_location'] ?? null, $defaults),
            'manager_id' => $this->managerId($data['manager'] ?? null),
            'employment_type' => $this->employmentType($data['employment_type'] ?? null) ?? ($defaults['employment_type'] ?? 'full_time'),
            'status' => $this->status($data['status'] ?? null) ?? ($defaults['status'] ?? EmployeeStatus::Active->value),
            'notes' => $data['notes'] ?? null,
        ];

        $employee = Employee::query()->where('employee_number', $number)->first();

        if ($employee === null) {
            $employee = Employee::query()->create(['employee_number' => $number] + $attributes);

            return 'created';
        }

        $employee->update(array_filter($attributes, fn ($value): bool => $value !== null));

        return 'updated';
    }

    private function gender(mixed $value): ?string
    {
        $value = $value === null ? null : Str::lower(trim((string) $value));

        return match ($value) {
            'male', 'm', 'ذكر' => 'male',
            'female', 'f', 'أنثى', 'انثى' => 'female',
            default => null,
        };
    }

    private function date(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $format) {
            $parsed = \DateTimeImmutable::createFromFormat($format, (string) $value);
            if ($parsed !== false) {
                return $parsed->format('Y-m-d');
            }
        }

        $timestamp = strtotime((string) $value);

        return $timestamp === false ? null : date('Y-m-d', $timestamp);
    }

    /**
     * @param  array<string, mixed>  $defaults
     */
    private function departmentId(mixed $value, array $defaults): ?int
    {
        if ($value !== null) {
            $id = Department::query()
                ->where('code', (string) $value)
                ->orWhere('name_ar', (string) $value)
                ->orWhere('name_en', (string) $value)
                ->value('id');

            if ($id !== null) {
                return (int) $id;
            }
        }

        return isset($defaults['department_id']) ? (int) $defaults['department_id'] : null;
    }

    /**
     * @param  array<string, mixed>  $defaults
     */
    private function positionId(mixed $value, array $defaults): ?int
    {
        if ($value !== null) {
            $id = JobPosition::query()
                ->where('code', (string) $value)
                ->orWhere('title_ar', (string) $value)
                ->orWhere('title_en', (string) $value)
                ->value('id');

            if ($id !== null) {
                return (int) $id;
            }
        }

        return isset($defaults['job_position_id']) ? (int) $defaults['job_position_id'] : null;
    }

    /**
     * @param  array<string, mixed>  $defaults
     */
    private function locationId(mixed $value, array $defaults): ?int
    {
        if ($value !== null) {
            $id = WorkLocation::query()
                ->where('code', (string) $value)
                ->orWhere('name_ar', (string) $value)
                ->orWhere('name_en', (string) $value)
                ->value('id');

            if ($id !== null) {
                return (int) $id;
            }
        }

        return isset($defaults['work_location_id']) ? (int) $defaults['work_location_id'] : null;
    }

    private function managerId(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        return Employee::query()->where('employee_number', (string) $value)->value('id');
    }

    private function employmentType(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $key = Str::lower(trim((string) $value));

        return self::EMPLOYMENT_TYPES[$key] ?? self::EMPLOYMENT_TYPES[(string) $value] ?? null;
    }

    private function status(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $key = trim((string) $value);
        $lower = Str::lower($key);

        foreach (EmployeeStatus::cases() as $status) {
            if ($lower === $status->value || $key === $status->getLabel()) {
                return $status->value;
            }
        }

        return null;
    }
}
