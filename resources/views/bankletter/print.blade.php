<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>نامه بانکی واریز حقوق {{ $letter->letter_no }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  @page { size: A4 portrait; margin: 0; }
  html, body { font-family: Tahoma, 'Vazirmatn', sans-serif; font-size: 12px; color:#111; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:15mm;
           display:flex; flex-direction:column; page-break-after:always; }
  .sheet:last-of-type { page-break-after:auto; }

  .head { display:flex; justify-content:space-between; align-items:flex-start; border-bottom:2.5px double #123; padding-bottom:4mm; margin-bottom:5mm; }
  .head img { width:22mm; height:22mm; object-fit:contain; }
  .head .meta { text-align:left; font-size:12px; line-height:2.2; }
  .head .meta strong { color:#1e3a5f; }

  .salute { font-size:14px; font-weight:800; color:#1e3a5f; margin-bottom:3mm; }
  .body-text { font-size:12.5px; line-height:2.4; text-align:justify; margin-bottom:5mm; }
  .body-text strong { color:#1e3a5f; }

  table { width:100%; border-collapse:collapse; }
  th, td { border:1px solid #555; padding:2mm 2.5mm; font-size:11px; text-align:center; }
  th { background:#dbe7f5; font-weight:800; }
  td.r { text-align:right; }
  .money { direction:ltr; white-space:nowrap; }
  tr.total td { background:#eef2f7; font-weight:800; font-size:12px; }

  .words { font-size:11.5px; margin:3mm 0; }
  .validity { border:1px solid #b45309; background:#fffbeb; color:#92400e; border-radius:6px;
              padding:2mm 4mm; font-size:11px; font-weight:700; text-align:center; margin-top:3mm; line-height:2; }
  .sig-row { display:flex; gap:4mm; margin-top:auto; padding-top:6mm; }
  .sig { flex:1; border:1px solid #94a3b8; border-radius:7px; height:26mm; padding:2mm 3mm; font-size:11.5px; font-weight:700; color:#334155; text-align:center; }
  .qr-wrap { display:flex; justify-content:space-between; align-items:flex-end; margin-top:3mm; }
  .qr-box { text-align:center; font-size:8.5px; color:#64748b; }
  .qr-box img { width:20mm; height:20mm; }
  .page-no { font-size:10px; color:#64748b; }

  .pub-status { max-width:210mm; margin:8px auto 0; padding:10px 16px; border-radius:10px; text-align:center; font-weight:800; font-size:14px; background:#e6f4ea; color:#276749; border:1px solid #86efac; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body { background:#fff; } .toolbar, .pub-status { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
@php
  $monthName = \App\Models\Payslip::monthName($letter->month);
  $items = $letter->items->values();
  /* صفحه‌بندی: برگ اول با متن نامه حداکثر ۱۸ ردیف؛ برگ‌های بعدی ۲۸ ردیف؛ جمع/امضا برگ آخر */
  $perFirst = 18; $perNext = 28;
  if ($items->count() <= $perFirst) { $pages = [$items]; }
  else {
      $pages = [$items->slice(0, $perFirst)->values()];
      foreach ($items->slice($perFirst)->chunk($perNext) as $c) $pages[] = $c->values();
  }
  $totalPages = count($pages);
  $off = 0;
  $total = $letter->totalAmount();
  $company = \App\Services\Branding::get('company_name');
@endphp

@if($public)
<div class="pub-status">✓ نسخه آنلاین رسمی نامه بانکی واریز {{ $letter->pay_title }} — {{ $company }} (بارکد اختصاصی {{ $monthName }} {{ $letter->year }})</div>
@endif
<div class="toolbar">
  <button onclick="window.print()">🖨 چاپ نامه بانکی ({{ $totalPages }} برگ A4)</button>
  <span style="font-size:12px;color:#475569"> — تنظیم چاپ: کاغذ A4 عمودی، Margins = None، Scale = 100%</span>
</div>

@foreach($pages as $pi => $pageRows)
<div class="sheet">
  {{-- ═══ سربرگ: لوگو یک طرف — تاریخ و شماره نامه طرف دیگر (همه برگ‌ها) ═══ --}}
  <div class="head">
    <div style="display:flex;gap:5mm;align-items:center">
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="لوگوی شرکت">
      <div>
        <div style="font-size:15px;font-weight:800;color:#1e3a5f">{{ $company }}</div>
        <div style="font-size:10.5px;color:#475569;margin-top:1.5mm">{{ \App\Services\Branding::get('company_slogan') }}</div>
      </div>
    </div>
    <div class="meta">
      <div>شماره نامه: <strong style="direction:ltr;display:inline-block">{{ $letter->letter_no }}</strong></div>
      <div>تاریخ: <strong>{{ $letter->jdate }}</strong></div>
      @if($totalPages > 1)<div>برگ {{ $pi + 1 }} از {{ $totalPages }}</div>@endif
    </div>
  </div>

  @if($pi === 0)
  {{-- ═══ متن رسمی نامه (فقط برگ اول) ═══ --}}
  <div class="salute">ریاست محترم بانک {{ $letter->bank_name }}{{ $letter->bank_branch ? ' — شعبه ' . $letter->bank_branch : '' }}</div>
  <div class="body-text">
    با سلام و احترام؛<br>
    خواهشمند است مبلغ حقوق پرسنل مجموعه <strong>{{ $company }}</strong> را از حساب شماره
    <strong class="money" style="direction:ltr;display:inline-block">{{ $letter->account_no }}</strong>
    متعلق به <strong>{{ $letter->requester_name }}</strong>
    در تاریخ روز <strong>{{ $letter->pay_jdate }}</strong> برداشت نموده و به شرح جدول ذیل،
    مبالغ حقوق پرسنل را به حساب ایشان واریز نمایید.
  </div>
  @else
  <div class="body-text" style="background:#fffbeb;border:1px solid #fcd34d;border-radius:6px;padding:2mm 4mm;font-size:11px">
    ⬅ ادامه جدول پرسنل نامه شماره <strong>{{ $letter->letter_no }}</strong> — برداشت از حساب
    <strong class="money" style="direction:ltr;display:inline-block">{{ $letter->account_no }}</strong> بانک {{ $letter->bank_name }} — {{ $letter->pay_title }}
  </div>
  @endif

  {{-- ═══ جدول ۶ ستونه ═══ --}}
  <table>
    <tr>
      <th style="width:10mm">ردیف</th>
      <th>نام و نام خانوادگی</th>
      <th>نام پدر</th>
      <th>کد ملی</th>
      <th>شماره حساب بانک</th>
      <th>مبلغ (ریال)</th>
      <th>عنوان پرداخت</th>
    </tr>
    @foreach($pageRows as $k => $it)
    <tr>
      <td>{{ $off + $k + 1 }}</td>
      <td class="r"><strong>{{ $it->full_name }}</strong></td>
      <td class="r">{{ $it->father_name ?: '—' }}</td>
      <td class="money">{{ $it->national_code ?: '—' }}</td>
      <td class="money">{{ $it->bank_account ?: '—' }}</td>
      <td class="money"><strong>{{ number_format($it->amount) }}</strong></td>
      <td>{{ $letter->pay_title }}</td>
    </tr>
    @endforeach
    @php $off += $pageRows->count(); @endphp

    @if($pi === $totalPages - 1)
    <tr class="total">
      <td colspan="5">جمع کل مبلغ قابل پرداخت — {{ $items->count() }} نفر</td>
      <td class="money">{{ number_format($total) }}</td>
      <td>ریال</td>
    </tr>
    @endif
  </table>

  @if($pi === $totalPages - 1)
  <div class="words">
    <strong>جمع کل به حروف:</strong> {{ \App\Services\NumberToWords::toWords($total) }} ریال
    <span style="color:#0f766e">(معادل {{ \App\Services\Money::tomanWords($total) }} تومان)</span>
  </div>

  {{-- ═══ تاکید اعتبار ═══ --}}
  <div class="validity">⚠ این نامه بدون مهر و امضای شرکت فاقد اعتبار است و صرفاً با مهر شرکت و امضای مدیرعامل قابل استناد و اجرا می‌باشد.</div>
  @endif

  {{-- ═══ امضاها (قابل فعال/غیرفعال) — همه برگ‌ها ═══ --}}
  <div class="sig-row">
    @if($letter->show_sign_hr)<div class="sig">واحد منابع انسانی</div>@endif
    @if($letter->show_sign_accounting)<div class="sig">واحد حسابداری</div>@endif
    @if($letter->show_sign_ceo)<div class="sig" style="border-width:1.5px;border-color:#1e3a5f">مهر شرکت و امضای مدیرعامل</div>@endif
  </div>

  <div class="qr-wrap">
    <div class="page-no">{{ $letter->pay_title }} — نامه {{ $letter->letter_no }}@if($totalPages > 1) — برگ {{ $pi + 1 }} از {{ $totalPages }}@endif</div>
    <div class="qr-box">
      <img src="{{ $qr }}" alt="QR">
      <div>بارکد اختصاصی {{ $monthName }} {{ $letter->year }} — نسخه آنلاین</div>
    </div>
  </div>
</div>
@endforeach
</body>
</html>
