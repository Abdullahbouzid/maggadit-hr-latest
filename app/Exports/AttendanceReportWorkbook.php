<?php

namespace App\Exports;

use App\Models\AttendanceRecord;
use App\Services\Reports\AttendanceReportService;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

class AttendanceReportWorkbook
{
    public function __construct(private readonly AttendanceReportService $reports) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function build(array $filters, string $path): void
    {
        $records = $this->reports->records($filters);
        $summary = $this->reports->summary($records);

        $writer = new Writer();
        $writer->openToFile($path);

        $title = (new Style())->setFontBold()->setFontSize(14);
        $header = (new Style())
            ->setFontBold()
            ->setFontSize(11)
            ->setBackgroundColor('F1EDF8')
            ->setBorder($this->border());
        $cell = (new Style())->setFontSize(10)->setBorder($this->border());

        $writer->addRow(Row::fromValues(['تقرير الحضور والانصراف — Maggadit Attendance'], $title));
        $writer->addRow(Row::fromValues(['الفترة', $filters['from'].' → '.$filters['to']]));
        $writer->addRow(Row::fromValues([
            'السجلات', $summary['records'],
            'الموظفون', $summary['employees'],
            'ساعات العمل', $summary['worked_hours'],
            'دقائق التأخير', $summary['late_minutes'],
            'دقائق إضافي', $summary['overtime_minutes'],
            'دقائق الأذونات', $summary['permission_minutes'],
        ]));
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValues([
            'الرقم الوظيفي',
            'الموظف',
            'القسم',
            'الموقع',
            'التاريخ',
            'الحضور',
            'الانصراف',
            'ساعات العمل',
            'تأخير (د)',
            'مبرَّر (د)',
            'انصراف مبكر (د)',
            'أذونات (د)',
            'مبرَّر بإذن (د)',
            'إضافي (د)',
            'الحالة',
            'الأذونات',
            'التسجيل',
            'المبرر',
        ], $header));

        foreach ($records as $record) {
            $writer->addRow(Row::fromValues($this->row($record), $cell));
        }

        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues(['ملخص حسب الموظف'], $header));
        $writer->addRow(Row::fromValues(['الموظف', 'أيام', 'ساعات العمل', 'تأخير (د)', 'أذونات (د)', 'إضافي (د)', 'غياب'], $header));

        foreach ($this->reports->byEmployee($records) as $row) {
            $writer->addRow(Row::fromValues([
                $row['employee']?->full_name_ar,
                $row['days'],
                $row['worked'],
                $row['late'],
                $row['permission_minutes'],
                $row['overtime'],
                $row['absent'],
            ], $cell));
        }

        $writer->close();
    }

    /**
     * @param  Collection<int, AttendanceRecord>  $records
     * @return array<int, array<int, string|int|float|null>>
     */
    public function rows(Collection $records): array
    {
        return $records->map(fn (AttendanceRecord $record): array => $this->row($record))->all();
    }

    /**
     * @return array<int, string|int|float|null>
     */
    public function row(AttendanceRecord $record): array
    {
        return [
            $record->employee?->employee_number,
            $record->employee?->full_name_ar,
            $record->employee?->department?->name_ar,
            $record->workLocation?->name_ar,
            $record->work_date?->format('Y-m-d'),
            $record->check_in_at?->format('H:i'),
            $record->check_out_at?->format('H:i'),
            round(((int) $record->worked_minutes) / 60, 2),
            (int) $record->late_minutes,
            (int) $record->justified_minutes,
            (int) $record->early_leave_minutes,
            (int) $record->permission_minutes,
            (int) $record->permission_justified_minutes,
            (int) $record->overtime_minutes,
            $record->status->getLabel(),
            $record->permissions->map(fn ($p) => ($p->type?->name_ar ?? '').' '.$p->windowLabel())->implode(' | '),
            $record->is_manual ? 'يدوي' : 'آلي',
            $record->justificationReason(),
        ];
    }

    public function headings(): array
    {
        return [
            'الرقم الوظيفي',
            'الموظف',
            'القسم',
            'الموقع',
            'التاريخ',
            'الحضور',
            'الانصراف',
            'ساعات العمل',
            'تأخير (د)',
            'مبرَّر (د)',
            'انصراف مبكر (د)',
            'أذونات (د)',
            'مبرَّر بإذن (د)',
            'إضافي (د)',
            'الحالة',
            'الأذونات',
            'التسجيل',
            'المبرر',
        ];
    }

    private function border(): Border
    {
        $parts = [];

        foreach ([Border::LEFT, Border::RIGHT, Border::TOP, Border::BOTTOM] as $side) {
            $parts[] = new BorderPart($side, 'D8D3E4', Border::WIDTH_THIN, Border::STYLE_SOLID);
        }

        return new Border(...$parts);
    }
}
