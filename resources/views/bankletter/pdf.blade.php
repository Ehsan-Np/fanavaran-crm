{{-- (v5.26) قالب PDF نامه بانکی — جدول‌محور برای mPDF (بدون flexbox) --}}
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<style>
  body { font-size: 12px; color:#111; }
  .head-t { width:100%; border-collapse:collapse; border-bottom:2.5px double #123; }
  .head-t td { padding: 2mm 1mm; vertical-align: middle; }
  .salute { font-size:14px; font-weight:bold; color:#1e3a5f; margin:4mm 0 2mm; }
  .body-text { font-size:12.5px; line-height:2.2; text-align:justify; margin-bottom:4mm; }
  table.items { width:100%; border-collapse:collapse; }
  table.items th, table.items td { border:1px solid #555; padding:1.8mm 2.4mm; font-size:11px; text-align:center; }
  table.items th { background:#dbe7f5; font-weight:bold; }
  td.r { text-align:right; }
  .money { direction:ltr; white-space:nowrap; }
  tr.total td { background:#eef2f7; font-weight:bold; font-size:12px; }
  .words { font-size:11.5px; margin:3mm 0; }
  .validity { border:1px solid #b45309; background:#fffbeb; color:#92400e; padding:2mm 4mm; font-size:11px; font-weight:bold; text-align:center; margin:3mm 0; }
  table.sig-t { width:100%; border-collapse:separate; border-spacing:2mm 0; margin-top:6mm; }
  table.sig-t td { border:1px solid #94a3b8; height:24mm; font-size:11.5px; font-weight:bold; color:#334155; text-align:center; vertical-align:top; padding-top:2mm; }
  .qr-box { text-align:center; font-size:8.5px; color:#64748b; }
</style>
</head>
<body>
@php
  $monthName = \App\Models\Payslip::monthName($letter->month);
  $items = $letter->items->values();
  $total = $letter->totalAmount();
  $company = \App\Services\Branding::get('company_name');
  // مسیر فایل لوگو برای mPDF (لوکال)
  $logoWeb = \App\Services\Branding::get('logo_print');
  $logoFile = str_starts_with($logoWeb, 'branding/') ? storage_path('app/public/' . $logoWeb) : public_path($logoWeb);
@endphp

<table class="head-t">
  <tr>
    <td style="width:24mm">@if(is_file($logoFile))<img src="{{ $logoFile }}" style="width:20mm;height:20mm">@endif</td>
    <td>
      <div style="font-size:15px;font-weight:bold;color:#1e3a5f">{{ $company }}</div>
      <div style="font-size:10.5px;color:#475569">{{ \App\Services\Branding::get('company_slogan') }}</div>
    </td>
    <td style="text-align:left;font-size:12px;width:48mm">
      شماره نامه: <b>{{ $letter->letter_no }}</b><br>
      تاریخ: <b>{{ $letter->jdate }}</b>
    </td>
  </tr>
</table>

<div class="salute">ریاست محترم بانک {{ $letter->bank_name }}{{ $letter->bank_branch ? ' — شعبه ' . $letter->bank_branch : '' }}</div>
<div class="body-text">
  با سلام و احترام؛<br>
  خواهشمند است مبلغ حقوق پرسنل مجموعه <b>{{ $company }}</b> را از حساب شماره
  <b class="money">{{ $letter->account_no }}</b>
  متعلق به <b>{{ $letter->requester_name }}</b>
  در تاریخ روز <b>{{ $letter->pay_jdate }}</b> برداشت نموده و به شرح جدول ذیل،
  مبالغ حقوق پرسنل را به حساب ایشان واریز نمایید.
</div>

<table class="items">
  <thead>
    <tr>
      <th style="width:9mm">ردیف</th>
      <th>نام و نام خانوادگی</th>
      <th>نام پدر</th>
      <th>کد ملی</th>
      <th>شماره حساب بانک</th>
      <th>مبلغ (ریال)</th>
      <th>عنوان پرداخت</th>
    </tr>
  </thead>
  <tbody>
    @foreach($items as $k => $it)
    <tr>
      <td>{{ $k + 1 }}</td>
      <td class="r"><b>{{ $it->full_name }}</b></td>
      <td class="r">{{ $it->father_name ?: '—' }}</td>
      <td class="money">{{ $it->national_code ?: '—' }}</td>
      <td class="money">{{ $it->bank_account ?: '—' }}</td>
      <td class="money"><b>{{ number_format($it->amount) }}</b></td>
      <td>{{ $letter->pay_title }}</td>
    </tr>
    @endforeach
    <tr class="total">
      <td colspan="5">جمع کل مبلغ قابل پرداخت — {{ $items->count() }} نفر</td>
      <td class="money">{{ number_format($total) }}</td>
      <td>ریال</td>
    </tr>
  </tbody>
</table>

<div class="words"><b>جمع کل به حروف:</b> {{ \App\Services\NumberToWords::toWords($total) }} ریال</div>
<div class="validity">⚠ این نامه بدون مهر و امضای شرکت فاقد اعتبار است و صرفاً با مهر شرکت و امضای مدیرعامل قابل استناد و اجرا می‌باشد.</div>

<table class="sig-t">
  <tr>
    @if($letter->show_sign_hr)<td>واحد منابع انسانی</td>@endif
    @if($letter->show_sign_accounting)<td>واحد حسابداری</td>@endif
    @if($letter->show_sign_ceo)<td style="border-width:1.5px;border-color:#1e3a5f">مهر شرکت و امضای مدیرعامل</td>@endif
  </tr>
</table>

<table style="width:100%;margin-top:3mm">
  <tr>
    <td style="font-size:10px;color:#64748b">{{ $letter->pay_title }} — نامه {{ $letter->letter_no }}</td>
    <td style="text-align:left;width:26mm">
      <div class="qr-box">
        <img src="{{ $qr }}" style="width:20mm;height:20mm"><br>
        بارکد اختصاصی {{ $monthName }} {{ $letter->year }}
      </div>
    </td>
  </tr>
</table>
</body>
</html>
