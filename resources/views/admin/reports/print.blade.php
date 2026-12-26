<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ __('تقرير الحضور') }} {{ $from }} — {{ $to }}</title>
  <style>
    * { box-sizing: border-box; }
    body { font-family: "Tajawal", "Segoe UI", Tahoma, sans-serif; margin: 0; padding: 24px; color: #1F1B24; background: #fff; }
    h1 { font-size: 20px; margin: 0 0 4px; }
    .meta { color: #6B6478; font-size: 12px; margin-bottom: 16px; }
    .banner { border: 1px solid #F3D9A4; background: #FFF8E8; color: #7A5A11; padding: 10px 14px; border-radius: 10px; font-size: 12.5px; margin-bottom: 16px; }
    .banner code { background: #fff; padding: 1px 6px; border-radius: 6px; border: 1px solid #F3D9A4; }
    table { width: 100%; border-collapse: collapse; font-size: 11.5px; }
    th, td { border: 1px solid #E6E2EC; padding: 6px 8px; text-align: start; }
    th { background: #F6F2FA; font-weight: 700; }
    tr:nth-child(even) td { background: #FCFBFD; }
    .num { font-variant-numeric: tabular-nums; }
    .toolbar { margin-bottom: 18px; display: flex; gap: 8px; }
    .btn { border: 1px solid #6B1FBF; background: #6B1FBF; color: #fff; border-radius: 9px; padding: 8px 14px; font-size: 13px; cursor: pointer; text-decoration: none; }
    .btn-ghost { background: #fff; color: #6B1FBF; }
    @media print {
      .toolbar, .banner { display: none; }
      body { padding: 0; }
      table { font-size: 10px; }
      tr { page-break-inside: avoid; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <button class="btn" type="button" onclick="window.print()">{{ __('طباعة / حفظ كملف PDF') }}</button>
    <a class="btn btn-ghost" href="{{ route('admin.reports.index', $filters) }}">{{ __('رجوع للتقارير') }}</a>
  </div>

  <div class="banner">
    {{ __('مكتبة mPDF غير مثبّتة على الخادم، لذلك يُعرض التقرير بصيغة قابلة للطباعة. شغّل') }}
    <code>composer require mpdf/mpdf</code>
    {{ __('لتفعيل تنزيل ملف PDF مباشرة.') }}
  </div>

  <h1>{{ __('تقرير الحضور والانصراف') }}</h1>
  <div class="meta">
    {{ $from }} — {{ $to }} · {{ $summary['records'] }} {{ __('سجل') }} · {{ $summary['employees'] }} {{ __('موظف') }}
    · {{ __('ساعات العمل') }}: {{ $summary['worked_hours'] }}
    · {{ __('دقائق التأخير') }}: {{ $summary['late_minutes'] }}
    · {{ __('دقائق إضافي') }}: {{ $summary['overtime_minutes'] }}
    · {{ __('بدون انصراف') }}: {{ $summary['missing_checkout'] }}
  </div>

  <table>
    <thead>
      <tr>
        <th>{{ __('الرقم الوظيفي') }}</th>
        <th>{{ __('الموظف') }}</th>
        <th>{{ __('القسم') }}</th>
        <th>{{ __('الموقع') }}</th>
        <th>{{ __('التاريخ') }}</th>
        <th>{{ __('الحضور') }}</th>
        <th>{{ __('الانصراف') }}</th>
        <th>{{ __('ساعات') }}</th>
        <th>{{ __('تأخير') }}</th>
        <th>{{ __('إضافي') }}</th>
        <th>{{ __('الحالة') }}</th>
        <th>{{ __('المبرر') }}</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($records as $record)
        <tr>
          <td class="num">{{ $record->employee?->employee_number }}</td>
          <td>{{ $record->employee?->full_name_ar }}</td>
          <td>{{ $record->employee?->department?->name_ar }}</td>
          <td>{{ $record->workLocation?->name_ar }}</td>
          <td class="num">{{ $record->work_date?->format('Y-m-d') }}</td>
          <td class="num">{{ $record->check_in_at?->format('H:i') ?? '—' }}</td>
          <td class="num">{{ $record->check_out_at?->format('H:i') ?? '—' }}</td>
          <td class="num">{{ round(((int) $record->worked_minutes) / 60, 1) }}</td>
          <td class="num">{{ (int) $record->late_minutes }}</td>
          <td class="num">{{ (int) $record->overtime_minutes }}</td>
          <td>{{ $record->status->getLabel() }}</td>
          <td class="small">{{ \Illuminate\Support\Str::limit($record->justificationReason(), 60) ?: '—' }}</td>
        </tr>
      @empty
        <tr><td colspan="12">{{ __('لا توجد بيانات مطابقة للفلاتر.') }}</td></tr>
      @endforelse
    </tbody>
  </table>

  <script>
    if (new URLSearchParams(window.location.search).get('autoprint') === '1') {
      window.print();
    }
  </script>
</body>
</html>
