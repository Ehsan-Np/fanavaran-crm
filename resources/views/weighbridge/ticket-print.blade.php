<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>قبض باسکول {{ $rec->ticket_no }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  @page { size: A5 landscape; margin: 0; }
  html, body { font-family: Tahoma, 'Vazirmatn', sans-serif; font-size: 12px; color:#111; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:148mm; background:#fff; margin:8px auto; padding:10mm; }
  .frame { border:2px solid #123; border-radius:8px; padding:5mm; min-height:126mm; display:flex; flex-direction:column; }
  .head { display:flex; justify-content:space-between; align-items:center; border-bottom:2.5px double #123; padding-bottom:3mm; margin-bottom:4mm; }
  .head img.logo { width:16mm; height:16mm; object-fit:contain; }
  h1 { font-size:15px; color:#1e3a5f; }
  table { width:100%; border-collapse:collapse; margin-bottom:3mm; }
  th, td { border:1px solid #8ea3bd; padding:2mm 3mm; text-align:right; font-size:11.5px; }
  th { background:#eef4fb; color:#1e3a5f; white-space:nowrap; width:17%; }
  .money { direction:ltr; text-align:left; white-space:nowrap; }
  .sign { display:flex; gap:6mm; margin-top:auto; padding-top:5mm; }
  .sign div { flex:1; border:1px dashed #94a3b8; border-radius:6px; min-height:16mm; padding:2mm; font-size:10.5px; color:#555; text-align:center; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body{background:#fff} .toolbar{display:none} .sheet{margin:0} }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ قبض باسکول (A5 افقی)</button></div>
<div class="sheet"><div class="frame">
  <div class="head">
    <div style="display:flex;gap:4mm;align-items:center">
      <img class="logo" src="{{ \App\Services\Branding::logoUrl('print') }}" alt="لوگو">
      <div>
        <h1>{{ \App\Services\Branding::get('company_name') }}</h1>
        <div style="font-size:9.5px;color:#475569;margin-top:1mm">قبض توزین باسکول — {{ $rec->direction === 'in' ? 'ماهی ورودی' : 'محصول خروجی' }}</div>
      </div>
    </div>
    <div style="text-align:left;font-size:11.5px;line-height:2">
      <div>شماره قبض: <strong>{{ $rec->ticket_no }}</strong></div>
      <div>تاریخ: <strong>{{ $rec->jdate }}</strong>{{ $rec->time ? ' — ' . $rec->time : '' }}</div>
    </div>
  </div>

  <table>
    <tr>
      <th>{{ $rec->direction === 'in' ? 'فروشنده / صیاد' : 'فروشنده' }}</th><td><strong>{{ $rec->fisherman->name ?? $rec->seller_name ?? '—' }}</strong>{!! $rec->fisherman_id ? ' <span style="font-size:9.5px;color:#0f766e">(متصل به پروفایل ✓)</span>' : '' !!}</td>
      <th>راننده</th><td>{{ $rec->driver->name ?? $rec->driver_name ?? '—' }}{!! $rec->driver_id ? ' <span style="font-size:9.5px;color:#0f766e">(متصل به پروفایل ✓)</span>' : '' !!}</td>
    </tr>
    <tr>
      <th>شماره کامیون</th><td class="money">{{ $rec->truck_no ?: '—' }}</td>
      <th>خریدار / مقصد</th><td>{{ $rec->buyer ?: ($rec->destination ?: '—') }}</td>
    </tr>
    <tr><th>کالا</th><td colspan="3"><strong>{{ $rec->product_name ?: '—' }}</strong></td></tr>
  </table>

  <table>
    <tr>
      <th>وزن کل</th><td class="money">{{ number_format((float)$rec->gross_weight) }} کیلوگرم</td>
      <th>وزن کامیون</th><td class="money">{{ number_format((float)$rec->truck_weight) }} کیلوگرم</td>
      <th>وزن خالص</th><td class="money"><strong>{{ number_format((float)$rec->net_weight) }} کیلوگرم</strong></td>
    </tr>
    <tr>
      <th>نحوه پرداخت</th><td>{{ $rec->payment_method ?: '—' }}</td>
      <th>فی هر تن</th><td class="money">{{ $rec->price_per_ton ? number_format((float)$rec->price_per_ton) . ' ریال' : '—' }}</td>
      <th>قابل پرداخت</th><td class="money"><strong>{{ $rec->payable ? number_format((float)$rec->payable) . ' ریال' : '—' }}</strong></td>
    </tr>
    <tr><th>متصدی باسکول</th><td>{{ $rec->operator ?: '—' }}</td><th>توضیحات</th><td colspan="3">{{ $rec->notes ?? '—' }}</td></tr>
  </table>

  <div class="sign">
    <div>امضای {{ $rec->direction === 'in' ? 'صیاد / فروشنده' : 'خریدار' }}</div>
    <div>امضای راننده</div>
    <div>امضای متصدی باسکول</div>
    <div>مهر و امضای شرکت</div>
  </div>
</div></div>
</body>
</html>
