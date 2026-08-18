<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>توافق‌نامه کسر اقساط — {{ $debt->personnel->full_name }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:20mm 18mm; font-size:13.5px; line-height:2.3; }
  .head { display:flex; justify-content:space-between; align-items:center; border-bottom:2.5px solid #1e3a5f; padding-bottom:4mm; margin-bottom:6mm; }
  .head h1 { font-size:15px; color:#1e3a5f; }
  h2 { text-align:center; font-size:16px; color:#1e3a5f; margin:5mm 0 7mm; }
  table { width:100%; border-collapse:collapse; margin:5mm 0; }
  td, th { border:1px solid #94a3b8; padding:2.5mm 3.5mm; text-align:right; font-size:12.5px; }
  th { background:#eef4fb; color:#1e3a5f; width:30%; }
  .toolbar { text-align:center; padding:10px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  .sign { margin-top:14mm; display:flex; justify-content:space-between; }
  .sign div { text-align:center; font-size:12.5px; color:#334155; }
  .law { font-size:10.5px; color:#64748b; margin-top:8mm; border-top:1px dashed #cbd5e1; padding-top:3mm; }
  @media print { body { background:#fff; } .toolbar { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ توافق‌نامه</button></div>
<div class="sheet">
  <div class="head">
    <div style="display:flex;gap:5mm;align-items:center">
      @if(\App\Services\Branding::get('print_show_logo') === '1')
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="" style="width:15mm;height:15mm;object-fit:contain">
      @endif
      <div><h1>{{ \App\Services\Branding::get('company_name') }} {{ \App\Services\Branding::get('company_type') }}</h1></div>
    </div>
    <div style="text-align:left;font-size:12px">
      <div>شماره بدهی: {{ $debt->id }}</div>
      <div>تاریخ: {{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</div>
    </div>
  </div>

  <h2>توافق‌نامه و درخواست کتبی کسر اقساط از مزد<br><span style="font-size:12px">(موضوع بند «ج» ماده ۴۵ قانون کار)</span></h2>

  <p>اینجانب <strong>{{ $debt->personnel->full_name }}</strong> فرزند {{ $debt->personnel->father_name ?: '—' }}
    به شماره ملی <strong>{{ $debt->personnel->national_code }}</strong>، شاغل در سمت
    {{ $debt->personnel->jobTitle->name ?? '—' }}، بدینوسیله <strong>اقرار و درخواست می‌نمایم</strong>:</p>

  <table>
    <tr><th>نوع دریافتی</th><td>{{ $debt->kind_label }}</td></tr>
    <tr><th>مبلغ دریافتی</th><td>{{ number_format($debt->principal) }} ریال ({{ $debt->received_jdate }})</td></tr>
    <tr><th>قسط ماهانه توافقی</th><td>{{ $debt->monthly_installment > 0 ? number_format($debt->monthly_installment) . ' ریال' : 'طبق توافق ماهانه با حسابداری' }}</td></tr>
    <tr><th>مانده فعلی</th><td>{{ number_format($debt->remaining) }} ریال</td></tr>
  </table>

  <p>۱) مبلغ فوق را از کارفرما دریافت نموده‌ام و <strong>درخواست می‌نمایم اقساط آن ماهانه از مزد اینجانب کسر گردد</strong>.</p>
  <p>۲) از حکم ماده ۴۴ قانون کار (سقف کسر بابت دیون: حداکثر یک‌چهارم کل مزد) مطلع هستم؛ چنانچه شخصاً درخواست کسر بیش از این میزان را داشته باشم، مراتب را جداگانه و کتباً اعلام می‌نمایم.</p>
  <p>۳) در صورت قطع رابطه کاری به هر دلیل، موافقت می‌نمایم مانده بدهی از مطالبات پایان کار اینجانب (در حدود مقررات) تسویه گردد.</p>

  <div class="sign">
    <div>امضا و اثر انگشت کارگر<br><span style="font-size:10.5px">{{ $debt->personnel->full_name }}</span><br><br><br>____________________</div>
    <div>مهر و امضای کارفرما<br><br><br><br>____________________</div>
    <div>امضای شاهد / حسابداری<br><br><br><br>____________________</div>
  </div>

  <div class="law">⚖ مستند قانونی: ماده ۴۵ قانون کار — «کارفرما فقط در موارد ذیل می‌تواند از مزد کارگر برداشت نماید: ... ج) اقساط وام‌هایی که کارفرما به کارگر داده است طبق ضوابط مربوطه...» و ماده ۴۴ — سقف برداشت بابت دیون: یک‌چهارم کل مزد. نسخه اسکن‌شده این توافق‌نامه در پرونده بدهی سامانه بایگانی می‌شود.</div>
</div>
</body>
</html>
