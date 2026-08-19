<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>لیست بیمه {{ \App\Models\Payslip::monthName($month) }} {{ $year }}</title>
<style>
  /* ═══ فرم رسمی «صورت دستمزد و حقوق و مزایای کارکنان» — ماده ۳۹ ق.ت.ا ═══
     A4 افقی (landscape) مطابق فرم چاپی سازمان تامین اجتماعی */
  * { margin:0; padding:0; box-sizing:border-box; }
  @page { size: A4 landscape; margin: 0; }
  html, body { font-family: Tahoma, 'Vazirmatn', sans-serif; font-size: 10.5px; color:#111; }
  body { background:#e2e8f0; }
  .sheet { width:297mm; min-height:210mm; background:#fff; margin:8px auto; padding:10mm 9mm;
           display:flex; flex-direction:column; page-break-after:always; }
  .sheet:last-of-type { page-break-after:auto; }

  .head { display:flex; justify-content:space-between; align-items:center; border:1.5px solid #123; border-radius:6px; padding:2.5mm 4mm; margin-bottom:2.5mm; }
  .head .c { text-align:center; }
  .head h1 { font-size:13px; }
  .head h2 { font-size:11px; font-weight:700; color:#333; margin-top:1mm; }
  .meta { font-size:10px; line-height:1.9; }

  table.ws { width:100%; border-collapse:collapse; margin-bottom:2.5mm; }
  table.ws td, table.ws th { border:1px solid #555; padding:1.4mm 2mm; font-size:10px; text-align:right; }
  table.ws th { background:#eef2f7; white-space:nowrap; }

  table.lst { width:100%; border-collapse:collapse; }
  table.lst th, table.lst td { border:1px solid #555; padding:1.2mm 1.4mm; font-size:9.3px; text-align:center; }
  table.lst th { background:#dbe7f5; font-weight:700; }
  table.lst td.r { text-align:right; }
  .money { direction:ltr; white-space:nowrap; }
  tr.total td { background:#eef2f7; font-weight:700; }

  .foot { margin-top:auto; }
  .sums { display:flex; gap:4mm; margin-top:3mm; }
  .sums div { flex:1; border:1px solid #555; border-radius:5px; padding:2mm 3mm; font-size:10px; line-height:2; }
  .sig-row { display:flex; gap:4mm; margin-top:4mm; }
  .sig { flex:1; border:1px solid #94a3b8; border-radius:6px; height:20mm; padding:2mm; font-size:10.5px; font-weight:700; text-align:center; color:#334155; }
  .legal { font-size:9px; color:#475569; margin-top:2.5mm; line-height:1.9; text-align:justify; }
  .page-no { text-align:center; font-size:9.5px; color:#64748b; margin-top:1.5mm; }

  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body { background:#fff; } .toolbar { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
@php
  /* صفحه‌بندی: هر برگ A4 افقی حداکثر ۲۲ ردیف؛ سربرگ کارگاه در همه برگ‌ها؛ جمع‌ها و امضا در برگ آخر */
  $rows = collect($insurance['rows']);
  $pages = $rows->count() ? $rows->chunk(22)->map->values()->values()->all() : [collect()];
  $totalPages = count($pages);
  $off = 0;
  $t = $insurance['totals']; $w = $insurance['workshop'];
  $monthName = \App\Models\Payslip::monthName($month);
@endphp

<div class="toolbar">
  <button onclick="window.print()">🖨 چاپ لیست بیمه ({{ $totalPages }} برگ A4 افقی)</button>
  <span style="font-size:12px;color:#475569"> — تنظیم چاپ: کاغذ A4 افقی (Landscape)، Margins = None، Scale = 100%</span>
</div>

@foreach($pages as $pi => $pageRows)
<div class="sheet">
  {{-- ═══ سربرگ فرم (همه برگ‌ها) ═══ --}}
  <div class="head">
    <div class="meta">
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="" style="width:15mm;height:15mm;object-fit:contain">
    </div>
    <div class="c">
      <h1>صورت دستمزد و حقوق و مزایای کارکنان مشمول قانون تامین اجتماعی</h1>
      <h2>(لیست بیمه ماهانه — موضوع ماده ۳۹ قانون تامین اجتماعی و آیین‌نامه اجرایی آن)</h2>
    </div>
    <div class="meta" style="text-align:left">
      دوره: <strong>{{ $monthName }} {{ $year }}</strong><br>
      تعداد روز ماه: {{ $w['days_in_month'] }}<br>
      @if($totalPages > 1)برگ {{ $pi + 1 }} از {{ $totalPages }}@endif
    </div>
  </div>

  {{-- ═══ مشخصات کارگاه (همه برگ‌ها) ═══ --}}
  <table class="ws">
    <tr>
      <th>کد کارگاه</th><td style="direction:ltr;text-align:right"><strong>{{ $w['code'] ?: '—' }}</strong></td>
      <th>نام کارگاه</th><td>{{ $w['name'] }}</td>
      <th>نام کارفرما</th><td>{{ $w['employer'] ?: '—' }}</td>
      <th>شماره لیست</th><td>01</td>
    </tr>
    <tr>
      <th>نشانی کارگاه</th><td colspan="5">{{ $w['address'] ?: '—' }}</td>
      <th>نرخ حق بیمه</th><td>۳۰٪ (۷٪ کارگر + ۲۰٪ کارفرما + ۳٪ بیکاری)</td>
    </tr>
  </table>

  {{-- ═══ جدول کارکنان ═══ --}}
  <table class="lst">
    <tr>
      <th style="width:7mm">ردیف</th>
      <th>شماره بیمه</th>
      <th>نام</th>
      <th>نام خانوادگی</th>
      <th>نام پدر</th>
      <th>شماره شناسنامه</th>
      <th>کد ملی</th>
      <th>تاریخ تولد</th>
      <th>جنسیت</th>
      <th>شغل</th>
      <th>کارکرد (روز)</th>
      <th>دستمزد روزانه</th>
      <th>دستمزد ماهانه</th>
      <th>مزایای مشمول</th>
      <th>جمع مشمول بیمه</th>
      <th>حق بیمه سهم بیمه‌شده (۷٪)</th>
      <th>ترک کار</th>
    </tr>
    @forelse($pageRows as $k => $r)
    <tr @if($r['missing_insurance_no']) style="background:#fee2e2" @elseif(!empty($r['hard_job'])) style="background:#fef3c7" @elseif($r['terminated']) style="background:#fff7ed" @endif>
      <td>{{ $off + $k + 1 }}</td>
      <td class="money">{{ $r['insurance_no'] ?: '⚠' }}</td>
      <td class="r">{{ $r['first_name'] }}</td>
      <td class="r">{{ $r['last_name'] }}</td>
      <td class="r">{{ $r['father_name'] ?: '—' }}</td>
      <td class="money">{{ $r['id_number'] ?: '—' }}</td>
      <td class="money">{{ $r['national_code'] }}</td>
      <td class="money">{{ $r['birth_jdate'] ?: '—' }}</td>
      <td>{{ $r['gender'] }}</td>
      <td class="r">{{ $r['job'] ?: '—' }}</td>
      <td>{{ $r['work_days'] }}</td>
      <td class="money">{{ number_format($r['daily_wage']) }}</td>
      <td class="money">{{ number_format($r['monthly_wage']) }}</td>
      <td class="money">{{ number_format($r['benefits']) }}</td>
      <td class="money"><strong>{{ number_format($r['insurable']) }}</strong></td>
      <td class="money">{{ number_format($r['worker_share']) }}</td>
      <td style="font-size:8.5px">{{ $r['terminated'] ? ($r['termination_label'] . ' ' . $r['termination_jdate']) : '—' }}</td>
    </tr>
    @empty
    <tr><td colspan="17" style="padding:8mm;color:#64748b">برای این ماه فیش حقوقی صادر نشده است — ابتدا از بخش «حقوق و دستمزد» فیش‌های ماه را محاسبه کنید.</td></tr>
    @endforelse

    @if($pi === $totalPages - 1 && $rows->count())
    <tr class="total">
      <td colspan="10">جمع کل — {{ $t['count'] }} نفر</td>
      <td>{{ number_format($t['work_days']) }}</td>
      <td></td>
      <td class="money">{{ number_format($t['monthly_wage']) }}</td>
      <td class="money">{{ number_format($t['benefits']) }}</td>
      <td class="money">{{ number_format($t['insurable']) }}</td>
      <td class="money">{{ number_format($t['worker_share']) }}</td>
      <td></td>
    </tr>
    @endif
  </table>

  <div class="foot">
    @if($pi === $totalPages - 1 && $rows->count())
    {{-- ═══ خلاصه حق بیمه (برگ آخر) ═══ --}}
    <div class="sums">
      <div>حق بیمه سهم بیمه‌شده (۷٪):<br><strong class="money">{{ number_format($t['worker_share']) }} ریال</strong></div>
      <div>حق بیمه سهم کارفرما (۲۰٪):<br><strong class="money">{{ number_format($t['employer_share']) }} ریال</strong></div>
      <div>بیمه بیکاری — سهم کارفرما (۳٪):<br><strong class="money">{{ number_format($t['unemployment_share']) }} ریال</strong></div>
      <div style="background:#eef2f7">جمع کل حق بیمه قابل پرداخت:<br><strong class="money">{{ number_format($t['total_premium']) }} ریال</strong><br>
        <span style="font-size:9px">({{ \App\Services\Money::rialWords($t['total_premium']) }})</span></div>
    </div>
    @endif

    <div class="sig-row">
      <div class="sig">تهیه‌کننده لیست (واحد حقوق و دستمزد)</div>
      <div class="sig">مسئول امور اداری / منابع انسانی</div>
      <div class="sig">مهر و امضای کارفرما</div>
    </div>

    <div class="legal">
      ⚖ ماده ۳۹ ق.ت.ا: کارفرما مکلف است حق بیمه هر ماه را حداکثر تا آخرین روز ماه بعد به همراه صورت مزد و حقوق بیمه‌شدگان به سازمان پرداخت و ارسال نماید.
      تاخیر در ارسال لیست مشمول جریمه ماده ۱۰۰ (معادل ۱۰٪ حق بیمه همان ماه) و تاخیر در پرداخت مشمول جریمه ۲٪ ماهانه است.
      مبنای محاسبه مزایای مشمول، بخشنامه دستمزد مصوب شورای عالی کار سال {{ $year }} و ماده ۳۰ ق.ت.ا (مزد و مزایای مستمر مشمول کسر حق بیمه) می‌باشد.
      ردیف‌های قرمز: فاقد شماره بیمه (م۱۴۸ ق.کار). ردیف‌های زرد: مشاغل سخت و زیان‌آور (م۷۶ ق.ت.ا — ۴٪ حق بیمه مازاد کارفرما، در لیست جداگانه مشاغل سخت اظهار شود).
    </div>
    <div class="page-no">لیست بیمه {{ $monthName }} {{ $year }} — کارگاه {{ $w['code'] ?: '' }} {{ $w['name'] }}@if($totalPages > 1) — برگ {{ $pi + 1 }} از {{ $totalPages }}@endif</div>
  </div>
</div>
@php $off += $pageRows->count(); @endphp
@endforeach
</body>
</html>
