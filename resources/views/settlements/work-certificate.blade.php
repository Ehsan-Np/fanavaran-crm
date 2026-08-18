<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>گواهی کار — {{ $settlement->personnel->full_name }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:22mm 20mm; font-size:14px; line-height:2.4; }
  .head { display:flex; justify-content:space-between; align-items:center; border-bottom:2.5px solid #1e3a5f; padding-bottom:4mm; margin-bottom:8mm; }
  .head h1 { font-size:16px; color:#1e3a5f; }
  h2 { text-align:center; font-size:17px; color:#1e3a5f; margin:6mm 0 8mm; }
  table { width:100%; border-collapse:collapse; margin:6mm 0; }
  td, th { border:1px solid #94a3b8; padding:3mm 4mm; text-align:right; font-size:13px; }
  th { background:#eef4fb; color:#1e3a5f; width:32%; }
  .toolbar { text-align:center; padding:10px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  .sign { margin-top:18mm; display:flex; justify-content:space-between; }
  .sign div { text-align:center; font-size:13px; color:#334155; }
  .law { font-size:11px; color:#64748b; margin-top:10mm; border-top:1px dashed #cbd5e1; padding-top:3mm; }
  @media print { body { background:#fff; } .toolbar { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ گواهی کار</button></div>
<div class="sheet">
  <div class="head">
    <div style="display:flex;gap:5mm;align-items:center">
      @if(\App\Services\Branding::get('print_show_logo') === '1')
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="" style="width:16mm;height:16mm;object-fit:contain">
      @endif
      <div>
        <h1>{{ \App\Services\Branding::get('company_name') }} {{ \App\Services\Branding::get('company_type') }}</h1>
        <div style="font-size:11px;color:#475569">{{ \App\Services\Branding::get('company_address_factory') }}</div>
      </div>
    </div>
    <div style="text-align:left;font-size:12px">
      <div>شماره: گ/{{ $settlement->number }}</div>
      <div>تاریخ: {{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</div>
    </div>
  </div>

  <h2>گــواهــی انــجــام کــار</h2>

  <p>بدینوسیله گواهی می‌شود {{ $settlement->personnel->gender === 'female' ? 'خانم' : 'آقای' }} <strong>{{ $settlement->personnel->full_name }}</strong>
    فرزند {{ $settlement->personnel->father_name ?: '—' }} به شماره ملی <strong>{{ $settlement->personnel->national_code }}</strong>
    از تاریخ <strong>{{ $settlement->period_start }}</strong> لغایت <strong>{{ $settlement->period_end }}</strong>
    در این شرکت مشغول به کار بوده است.</p>

  <table>
    <tr><th>نوع کار / سمت</th><td>{{ $settlement->personnel->jobTitle->name ?? '—' }}</td></tr>
    <tr><th>واحد / محل خدمت</th><td>{{ $settlement->personnel->department->name ?? '—' }} — {{ \App\Services\Branding::get('company_address_factory') }}</td></tr>
    <tr><th>نوع قرارداد</th><td>{{ $settlement->contract_type ?: 'قرارداد کار مدت معین' }}</td></tr>
    <tr><th>مدت اشتغال (کارکرد دوره)</th><td>{{ number_format($settlement->worked_days) }} روز</td></tr>
    <tr><th>شماره بیمه تامین اجتماعی</th><td>{{ $settlement->personnel->insurance_number ?: '—' }}</td></tr>
  </table>

  <p>این گواهی بنا به درخواست نامبرده و صرفاً جهت ارائه به مراجع ذی‌ربط صادر گردیده و فاقد هرگونه ارزش استخدامی یا تعهد مالی دیگری است.</p>

  <div class="sign">
    <div>مهر و امضای کارفرما<br><br><br>____________________</div>
    <div>مدیریت منابع انسانی<br><br><br>____________________</div>
  </div>

  <div class="law">⚖ مستند قانونی: ماده ۱۸۷ قانون کار — «کارفرمایان مکلفند پس از پایان قرارداد کار بنا به درخواست کارگر، گواهی انجام کار با قید مدت، زمان شروع و پایان و نوع کار انجام‌شده را به وی تسلیم نمایند.»</div>
</div>
</body>
</html>
