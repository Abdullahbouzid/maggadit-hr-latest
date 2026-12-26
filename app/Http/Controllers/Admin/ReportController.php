<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Exports\AttendanceReportWorkbook;
use App\Services\Reports\AttendanceReportService;
use App\Support\Reports\AttendanceReportPdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly AttendanceReportService $reports) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('reports.view'), 403);

        $filters = $this->reports->filters($request);
        $records = $this->reports->records($filters);

        return view('admin.reports.index', [
            'filters' => $filters,
            'from' => $filters['from'],
            'to' => $filters['to'],
            'records' => $records,
            'byEmployee' => $this->reports->byEmployee($records),
            'summary' => $this->reports->summary($records),
            'statuses' => AttendanceStatus::cases(),
            ...$this->reports->filterOptions(),
        ]);
    }

    public function export(Request $request, AttendanceReportWorkbook $workbook, AttendanceReportPdf $pdf): Response|StreamedResponse
    {
        abort_unless($request->user()->can('reports.export'), 403);

        $format = $request->string('format', 'xlsx')->toString();
        $filters = $this->reports->filters($request);
        $base = 'attendance-'.$filters['from'].'-'.$filters['to'];

        if ($format === 'pdf') {
            // mPDF is an optional runtime dependency: degrade to a print-ready page
            // instead of failing with "Class Mpdf\Mpdf not found" when vendor is stale.
            if (! class_exists(\Mpdf\Mpdf::class)) {
                return response()->view('admin.reports.print', [
                    'filters' => $filters,
                    'from' => $filters['from'],
                    'to' => $filters['to'],
                    'records' => $this->reports->records($filters),
                    'summary' => $this->reports->summary($this->reports->records($filters)),
                ]);
            }

            return response($pdf->render($filters), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$base.'.pdf"',
            ]);
        }

        if ($format === 'xlsx') {
            $path = tempnam(sys_get_temp_dir(), 'attendance-').'.xlsx';
            $workbook->build($filters, $path);

            return response()->download($path, $base.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        }

        $records = $this->reports->records($filters);

        return response()->streamDownload(function () use ($records): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['الرقم الوظيفي', 'الموظف', 'القسم', 'الموقع', 'التاريخ', 'الحضور', 'الانصراف', 'ساعات العمل', 'تأخير (د)', 'مبرَّر (د)', 'انصراف مبكر (د)', 'أذونات (د)', 'مبرَّر بإذن (د)', 'إضافي (د)', 'الحالة', 'الأذونات', 'التسجيل', 'المبرر']);

            foreach ($records as $r) {
                fputcsv($out, [
                    $r->employee?->employee_number,
                    $r->employee?->full_name_ar,
                    $r->employee?->department?->name_ar,
                    $r->workLocation?->name_ar,
                    $r->work_date->toDateString(),
                    $r->check_in_at?->format('H:i'),
                    $r->check_out_at?->format('H:i'),
                    number_format($r->worked_minutes / 60, 2),
                    $r->late_minutes,
                    $r->justified_minutes,
                    $r->early_leave_minutes,
                    (int) $r->permission_minutes,
                    (int) $r->permission_justified_minutes,
                    $r->overtime_minutes,
                    $r->status->getLabel(),
                    $r->permissions->map(fn ($p) => ($p->type?->name_ar ?? '').' '.$p->windowLabel())->implode(' | '),
                    $r->is_manual ? 'يدوي' : 'آلي',
                    $r->justificationReason(),
                ]);
            }

            fclose($out);
        }, $base.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
