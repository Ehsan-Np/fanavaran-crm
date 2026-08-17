<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<title>چاپ صورتجلسه حمل {{ $shipment->number }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A5 landscape; margin:0; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; height:148mm; background:#fff; margin:8px auto; padding:9mm 10mm; position:relative; page-break-after:always; display:flex; flex-direction:column; }
  .copy-tag { position:absolute; top:7mm; left:10mm; border:1.6px solid #1e3a5f; color:#1e3a5f; border-radius:6px; padding:2px 10px; font-size:11px; font-weight:800; }
  .head { display:flex; justify-content:space-between; align-items:center; border-bottom:2.5px solid #1e3a5f; padding-bottom:4mm; }
  .head h1 { font-size:15px; color:#1e3a5f; }
  .head .co { font-size:11px; color:#475569; margin-top:2px; }
  .meta { font-size:11px; text-align:left; }
  h2 { text-align:center; font-size:14px; margin:4mm 0 3mm; color:#1e3a5f; }
  table { width:100%; border-collapse:collapse; font-size:11.5px; }
  td, th { border:1px solid #94a3b8; padding:2.4mm 3mm; text-align:right; }
  th { background:#eef4fb; color:#1e3a5f; white-space:nowrap; }
  .sign-row { display:flex; gap:6mm; margin-top:auto; padding-top:4mm; }
  .sign { flex:1; border:1px dashed #94a3b8; border-radius:6px; height:19mm; padding:2mm 3mm; font-size:10.5px; color:#475569; }
  .qr-box { position:absolute; bottom:8mm; left:10mm; text-align:center; font-size:8.5px; color:#64748b; }
  .qr-box img { width:19mm; height:19mm; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body { background:#fff; } .toolbar { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
<div class="toolbar">
  <button onclick="window.print()">🖨 چاپ ({{ count($copies) }} نسخه)</button>
  <span style="font-size:12px;color:#475569"> — تنظیم چاپ: کاغذ A5 افقی، Margins = None، Scale = 100%</span>
</div>

@foreach($copies as $key => $label)
<div class="sheet">
  <span class="copy-tag">{{ $label }}</span>
  <div class="head">
    <div style="display:flex;gap:5mm;align-items:center">
      @if(\App\Services\Branding::get('print_show_logo') === '1')
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="" style="width:15mm;height:15mm;object-fit:contain">
      @endif
      <div>
        <h1>{{ \App\Services\Branding::get('company_name') }} {{ \App\Services\Branding::get('company_type') }}</h1>
        <div class="co">{{ \App\Services\Branding::get('company_slogan') }} — {{ \App\Services\Branding::get('company_address_factory') }} | {{ \App\Services\Branding::get('company_address_office') }}</div>
      </div>
    </div>
    <div class="meta">
      <div>شماره: <strong style="direction:ltr;display:inline-block">{{ $shipment->number }}</strong></div>
      <div>تاریخ حمل: <strong>{{ $shipment->ship_date_jalali }}</strong></div>
    </div>
  </div>

  <h2>صورتجلسه حمل محصول</h2>

  <table>
    <tr>
      <th>خریدار</th><td>{{ $shipment->customer->name }}</td>
      <th>تحویل‌گیرنده بار</th><td>{{ $shipment->receiver_name ?? '—' }}</td>
    </tr>
    <tr>
      <th>محصول</th><td>{{ $shipment->product_name }}</td>
      <th>تعداد کیسه</th><td>{{ $shipment->bags_count ?? '—' }}</td>
    </tr>
    <tr>
      <th>وزن خالص</th><td><strong>{{ $shipment->weight_kg ? number_format($shipment->weight_kg) . ' kg' : '—' }}</strong></td>
      <th>فی هر کیلو (ریال)</th><td>{{ $shipment->unit_price ? number_format($shipment->unit_price) : '—' }}</td>
    </tr>
    <tr>
      <th>مبلغ کل (ریال)</th><td><strong>{{ $shipment->total_price ? number_format($shipment->total_price) : '—' }}</strong></td>
      <th>راننده / تلفن</th><td>{{ $shipment->driver_name ?? '—' }} {{ $shipment->driver_phone ? '— ' . $shipment->driver_phone : '' }}</td>
    </tr>
    <tr>
      <th>شماره پلاک</th><td>{{ $shipment->vehicle_plate ?? '—' }}</td>
      <th>مبدأ ← مقصد</th><td>{{ $shipment->origin }} ← {{ $shipment->destination ?? '—' }}</td>
    </tr>
    @if($shipment->description)
    <tr><th>توضیحات</th><td colspan="3">{{ $shipment->description }}</td></tr>
    @endif
  </table>

  <div class="sign-row">
    <div class="sign">مهر و امضای کارخانه (تحویل‌دهنده)</div>
    <div class="sign">امضای راننده</div>
    <div class="sign">مهر و امضای خریدار (تحویل‌گیرنده)</div>
  </div>

  <div class="qr-box">
    <img src="{{ $qr }}" alt="QR">
    <div>اسکن = نسخه آنلاین و اصالت‌سنجی</div>
  </div>
</div>
@endforeach
</body>
</html>
