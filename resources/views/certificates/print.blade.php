<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>گواهی اشتغال به کار — {{ $cert->cert_no }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:18mm 20mm; position:relative; display:flex; flex-direction:column; }
  .head { display:flex; justify-content:space-between; align-items:center; border-bottom:3px double #1e3a5f; padding-bottom:5mm; }
  .head h1 { font-size:16px; color:#1e3a5f; }
  .head .co { font-size:10.5px; color:#475569; margin-top:1.5mm; }
  .meta { text-align:left; font-size:11.5px; line-height:2.1; }
  h2 { text-align:center; font-size:17px; color:#1e3a5f; margin:8mm 0 6mm; }
  .body-text { font-size:13.5px; line-height:2.6; text-align:justify; color:#1e293b; }
  .body-text strong { color:#1e3a5f; }
  table { width:100%; border-collapse:collapse; font-size:12px; margin:5mm 0; }
  td, th { border:1px solid #8ea3bd; padding:2.6mm 3.5mm; text-align:right; }
  th { background:#eef4fb; color:#1e3a5f; white-space:nowrap; }
  .note { font-size:10.5px; color:#64748b; border:1px dashed #94a3b8; border-radius:7px; padding:3mm 4mm; margin-top:5mm; line-height:2; }
  .sign-row { display:flex; gap:8mm; margin-top:auto; padding-top:10mm; }
  .sign { flex:1; text-align:center; font-size:12px; font-weight:700; color:#334155; }
  .sign .line { border-top:1px solid #94a3b8; margin-top:18mm; padding-top:2mm; }
  .qr-box { position:absolute; bottom:14mm; left:20mm; text-align:center; font-size:8.5px; color:#64748b; }
  .qr-box img { width:22mm; height:22mm; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body { background:#fff; } .toolbar { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ گواهی</button></div>

<div class="sheet">
  <div class="head">
    <div style="display:flex;gap:5mm;align-items:center">
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="" style="width:19mm;height:19mm;object-fit:contain">
      <div>
        <h1>{{ \App\Services\Branding::get('company_name') }} {{ \App\Services\Branding::get('company_type') }}</h1>
        <div class="co">{{ \App\Services\Branding::get('company_slogan') }}</div>
      </div>
    </div>
    <div class="meta">
      <div>شماره: <strong>{{ $cert->cert_no }}</strong></div>
      <div>تاریخ صدور: <strong>{{ $cert->issue_jdate }}</strong></div>
      <div>اعتبار: <strong>{{ $cert->validity_months }} ماه از تاریخ صدور</strong></div>
    </div>
  </div>

  <h2>گواهی اشتغال به کار</h2>

  <div class="body-text">
    <p style="margin-bottom:4mm"><strong>{{ $cert->addressed_to }}</strong></p>
    <p>با سلام و احترام؛</p>
    <p>
      بدین‌وسیله گواهی می‌شود {{ ($p->gender ?? '') === 'female' ? 'سرکار خانم' : 'جناب آقای' }}
      <strong>{{ $p->full_name }}</strong>
      فرزند <strong>{{ $p->father_name ?: '—' }}</strong>
      به شماره ملی <strong>{{ $p->national_code }}</strong>،
      از تاریخ <strong>{{ $p->hire_date ? \Morilog\Jalali\Jalalian::fromDateTime($p->hire_date)->format('Y/m/d') : '—' }}</strong>
      تاکنون در این شرکت با سمت <strong>{{ $p->jobTitle->name ?? '—' }}</strong>
      در واحد <strong>{{ $p->department->name ?? '—' }}</strong>
      به‌صورت تمام‌وقت مشغول به کار {{ ($p->gender ?? '') === 'female' ? 'می‌باشند' : 'می‌باشند' }}
      و تحت پوشش بیمه تامین اجتماعی این کارگاه قرار دارند.
    </p>
  </div>

  <table>
    <tr>
      <th>کد پرسنلی</th><td>{{ $p->code }}</td>
      <th>شماره بیمه</th><td>{{ $p->insurance_number ?: '—' }}</td>
    </tr>
    @if($insuranceDays > 0)
    <tr>
      <th>سابقه بیمه نزد سازمان</th><td>{{ number_format($insuranceDays) }} روز ({{ round($insuranceDays / 365, 1) }} سال)</td>
      <th>وضعیت اشتغال</th><td>شاغل — قرارداد معتبر</td>
    </tr>
    @endif
    @if($cert->include_salary && $lastSlip)
    <tr>
      <th>حقوق و مزایای ماهانه (ناخالص)</th>
      <td>{{ number_format((float) $lastSlip->total_earnings) }} ریال<br><small style="color:#0f766e">{{ \App\Services\Money::toman($lastSlip->total_earnings) }} تومان — {{ \App\Services\Money::tomanWords($lastSlip->total_earnings) }}</small></td>
      <th>خالص پرداختی آخرین ماه</th>
      <td>{{ number_format((float) $lastSlip->net_pay) }} ریال<br><small style="color:#0f766e">{{ \App\Services\Money::toman($lastSlip->net_pay) }} تومان — {{ \App\Services\Money::tomanWords($lastSlip->net_pay) }}</small></td>
    </tr>
    @endif
  </table>

  <div class="body-text">
    <p>
      این گواهی بنا به درخواست نامبرده صرفاً جهت
      <strong>«{{ $cert->purposeLabel() }}{{ $cert->purpose_note ? ' — ' . $cert->purpose_note : '' }}»</strong>
      صادر گردیده و فاقد هرگونه ارزش و اعتبار دیگری است.
      {{ $cert->purpose === 'bank_loan' || $cert->purpose === 'guarantee' ? 'این شرکت صرفاً اشتغال نامبرده را گواهی می‌کند و هرگونه تعهد بازپرداخت تسهیلات بر عهده شخص وام‌گیرنده/ضامن است؛ کسر اقساط از حقوق تابع سقف قانونی ماده ۴۴ قانون کار خواهد بود.' : '' }}
    </p>
  </div>

  <div class="note">
    ⚖ مبنای قانونی صدور: ماده ۱۸۷ قانون کار جمهوری اسلامی ایران — اصالت این گواهی از طریق اسکن QR یا مراجعه به نشانی درج‌شده قابل استعلام آنلاین است. شماره گواهی: {{ $cert->cert_no }}
  </div>

  <div class="sign-row">
    <div class="sign">مدیر منابع انسانی<div class="line">مهر و امضا</div></div>
    <div class="sign">مدیرعامل<div class="line">مهر و امضا</div></div>
  </div>

  <div class="qr-box">
    <img src="{{ $qr }}" alt="QR">
    <div>اصالت‌سنجی آنلاین</div>
  </div>
</div>
</body>
</html>
