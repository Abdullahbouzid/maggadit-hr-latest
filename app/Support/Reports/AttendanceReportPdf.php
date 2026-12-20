<?php

namespace App\Support\Reports;

use App\Services\Reports\AttendanceReportService;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class AttendanceReportPdf
{
    public function __construct(private readonly AttendanceReportService $reports) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function render(array $filters): string
    {
        $records = $this->reports->records($filters);

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'directionality' => 'rtl',
            'default_font' => 'tajawal',
            'default_font_size' => 9,
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 12,
            'margin_bottom' => 14,
            'tempDir' => storage_path('app/mpdf'),
            'fontdata' => [
                'tajawal' => [
                    'R' => 'Tajawal-Regular.ttf',
                    'B' => 'Tajawal-Bold.ttf',
                    'I' => 'Tajawal-Regular.ttf',
                    'BI' => 'Tajawal-Bold.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
            ],
            'fontDir' => [storage_path('fonts')],
        ]);

        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont = true;
        $mpdf->SetDirectionality('rtl');
        $mpdf->SetTitle('تقرير الحضور والانصراف');

        $html = view('admin.reports.pdf.attendance', [
            'records' => $records,
            'summary' => $this->reports->summary($records),
            'byEmployee' => $this->reports->byEmployee($records),
            'filters' => $filters,
            'generatedAt' => now(),
        ])->render();

        $mpdf->WriteHTML($html);

        return $mpdf->Output('', Destination::STRING_RETURN);
    }
}
