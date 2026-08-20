<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<title>پیش‌فاکتور {{ $pf->pf_no }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  @page { size: A4 portrait; margin: 0; }
  html, body { font-family:Tahoma,'Vazirmatn',sans-serif; font-size:12.5px; color:#111; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:15mm; }
  .frame { border:2px solid #123; border-radius:8px; padding:6mm; }
  h1 { font-size:16px; text-align:center; margin-bottom:2mm; }
  .sub { text-align:center; font-size:11px; color:#555; margin-bottom:5mm; }
  table { width:100%; border-collapse:collapse; margin-bottom:4mm; }
  th, td { border:1px solid #999; padding:2mm 2.5mm; text-align:right; }
  th { background:#eef2f7; }
  .money { text-align:left; direction:ltr; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body{background:#fff} .toolbar{display:none} .sheet{margin:0} }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ پیش‌فاکتور</button></div>
<div class="sheet"><div class="frame">
  <h1>پیش‌فاکتور (Proforma Invoice)</h1>
  <div class="sub">{{ \App\Models\AppSetting::get('company_name', 'شرکت فن آوران دریا') }} — شماره: {{ $pf->pf_no }} | تاریخ: {{ $pf->jdate }} | اعتبار پیشنهاد: {{ $pf->validity_days }} روز</div>
  <table>
    <tr><td>خریدار: <strong>{{ $pf->buyer_name }}</strong></td><td>تاریخ چاپ: {{ $today }}</td></tr>
  </table>
  <table>
    <tr><th>#</th><th>شرح کالا</th><th>مقدار</th><th>واحد</th><th>فی (ریال)</th><th>جمع (ریال)</th></tr>
    @foreach($pf->items as $i => $it)
    <tr>
      <td>{{ $i + 1 }}</td><td>{{ $it->title }}</td>
      <td class="money">{{ $it->qty + 0 }}</td><td>{{ $it->unit }}</td>
      <td class="money">{{ number_format((float)$it->fee) }}</td>
      <td class="money">{{ number_format((float)$it->total) }}</td>
    </tr>
    @endforeach
    <tr style="background:#eef2f7;font-weight:700"><td colspan="5">جمع کل</td><td class="money">{{ number_format((float)$pf->total) }} ریال</td></tr>
  </table>
  <div style="font-size:11.5px;margin-bottom:4mm"><strong>مبلغ به حروف:</strong> {{ \App\Services\NumberToWords::toWords((int)$pf->total) }} ریال</div>
  @if($pf->terms)<div style="border:1px dashed #999;border-radius:6px;padding:3mm;font-size:11.5px;margin-bottom:4mm"><strong>شرایط:</strong> {{ $pf->terms }}</div>@endif
  <div style="font-size:10.5px;color:#666">این برگه پیش‌فاکتور است و سند مالی محسوب نمی‌شود؛ صدور فاکتور رسمی پس از تایید خریدار.</div>
  <div style="display:flex;gap:10mm;margin-top:10mm">
    <div style="flex:1;border:1px solid #bbb;border-radius:6px;min-height:20mm;padding:2mm;font-size:11px;color:#555;text-align:center">مهر و امضای فروشنده</div>
    <div style="flex:1;border:1px solid #bbb;border-radius:6px;min-height:20mm;padding:2mm;font-size:11px;color:#555;text-align:center">تایید خریدار</div>
  </div>
</div></div>
</body>
</html>
