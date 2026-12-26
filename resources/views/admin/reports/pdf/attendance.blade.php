<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<style>
  body { font-family: tajawal, sans-serif; color: #2B2438; font-size: 9pt; }
  h1 { font-size: 15pt; margin: 0 0 2mm; color: #4B1E86; }
  .meta { font-size: 8pt; color: #6B6379; margin-bottom: 4mm; }
  .summary { width: 100%; border-collapse: collapse; margin-bottom: 4mm; }
  .summary td { border: 1px solid #D8D3E4; padding: 2mm; text-align: center; width: 16.6%; }
  .summary .v { font-size: 12pt; font-weight: bold; color: #4B1E86; display: block; }
  .summary .l { font-size: 7.5pt; color: #6B6379; }
  table.data { width: 100%; border-collapse: collapse; }
  table.data th { background: #F1EDF8; border: 1px solid #D8D3E4; padding: 1.6mm; font-size: 7.8pt; }
  table.data td { border: 1px solid #E4E0EC; padding: 1.4mm; font-size: 7.6pt; text-align: center; }
  table.data td.name { text-align: right; }
  .badge { padding: 0.4mm 1.6mm; border-radius: 2mm; font-size: 7pt; }
  .late { background: #FDF3E2; color: #8A5A05; }
  .absent { background: #FDEDEE; color: #A32B35; }
  .ok { background: #E8F7F1; color: #12724F; }
  .foot { font-size: 7pt; color: #8A8398; margin-top: 3mm; text-align: center; }
  h2 { font-size: 10.5pt; color: #4B1E86; margin: 5mm 0 2mm; }
</style>
</head>
<body>
  <h1>تقرير الحضور والانصراف</h1>
  <div class="meta">
    Maggadit Attendance — ماغاديت للصناعات الغذائية ·
    الفترة {{ $filters['from'] }} → {{ $filters['to'] }} ·
    تاريخ الإصدار {{ $generatedAt->format('Y-m-d H:i') }}
  </div>

  <table class="summary">
    <tr>
      <td><span class="v">{{ $summary['records'] }}</span><span class="l">السجلات</span></td>
      <td><span class="v">{{ $summary['employees'] }}</span><span class="l">الموظفون</span></td>
      <td><span class="v">{{ $summary['worked_hours'] }}</span><span class="l">ساعات العمل</span></td>
      <td><span class="v">{{ $summary['late_minutes'] }}</span><span class="l">دقائق التأخير</span></td>
      <td><span class="v">{{ $summary['overtime_minutes'] }}</span><span class="l">دقائق إضافي</span></td>
      <td><span class="v">{{ $summary['missing_checkout'] }}</span><span class="l">بدون انصراف</span></td>
    </tr>
  </table>

  <h2>تفصيل السجلات</h2>
  <table class="data">
    <thead>
      <tr>
        <th>الرقم الوظيفي</th>
        <th>الموظف</th>
        <th>القسم</th>
        <th>الموقع</th>
        <th>التاريخ</th>
        <th>الحضور</th>
        <th>الانصراف</th>
        <th>ساعات</th>
        <th>تأخير</th>
        <th>مبرَّر</th>
        <th>أذونات</th>
        <th>إضافي</th>
        <th>الحالة</th>
        <th>التسجيل</th>
        <th>المبرر</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($records as $record)
        <tr>
          <td>{{ $record->employee?->employee_number }}</td>
          <td class="name">{{ $record->employee?->full_name_ar }}</td>
          <td>{{ $record->employee?->department?->name_ar ?? '—' }}</td>
          <td>{{ $record->workLocation?->name_ar ?? '—' }}</td>
          <td>{{ $record->work_date?->format('Y-m-d') }}</td>
          <td>{{ $record->check_in_at?->format('H:i') ?? '—' }}</td>
          <td>{{ $record->check_out_at?->format('H:i') ?? '—' }}</td>
          <td>{{ round(((int) $record->worked_minutes) / 60, 1) }}</td>
          <td>{{ (int) $record->late_minutes }}</td>
          <td>{{ (int) $record->justified_minutes }}</td>
          <td>{{ (int) $record->permission_minutes }}</td>
          <td>{{ (int) $record->overtime_minutes }}</td>
          <td><span class="badge {{ $record->late_minutes > 0 ? 'late' : ($record->status->value === 'absent' ? 'absent' : 'ok') }}">{{ $record->status->getLabel() }}</span></td>
          <td>{{ $record->is_manual ? 'يدوي' : 'آلي' }}</td>
          <td class="name">{{ \Illuminate\Support\Str::limit($record->justificationReason(), 60) ?: '—' }}</td>
        </tr>
      @empty
        <tr><td colspan="15">لا توجد سجلات مطابقة للفلاتر المحددة.</td></tr>
      @endforelse
    </tbody>
  </table>

  <h2>ملخص حسب الموظف</h2>
  <table class="data">
    <thead>
      <tr><th>الموظف</th><th>أيام مسجّلة</th><th>ساعات العمل</th><th>تأخير (د)</th><th>إضافي (د)</th><th>غياب</th></tr>
    </thead>
    <tbody>
      @foreach ($byEmployee as $row)
        <tr>
          <td class="name">{{ $row['employee']?->full_name_ar }} ({{ $row['employee']?->employee_number }})</td>
          <td>{{ $row['days'] }}</td>
          <td>{{ $row['worked'] }}</td>
          <td>{{ $row['late'] }}</td>
          <td>{{ $row['overtime'] }}</td>
          <td>{{ $row['absent'] }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <div class="foot">أُنشئ آلياً بواسطة Maggadit Attendance — جميع الأوقات محسوبة بتوقيت الخادم.</div>
</body>
</html>
