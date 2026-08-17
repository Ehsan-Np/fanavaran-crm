<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>صورتجلسه حمل {{ $shipment->number }} | فن آوران دریا</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  body { background:linear-gradient(135deg,#16283f,#1e3a5f 60%,#2c5282); min-height:100vh; padding:24px 12px; }
  .wrap { max-width:560px; margin:0 auto; background:#fff; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px rgba(0,0,0,.35); }
  .head { background:#1e3a5f; color:#fff; padding:20px; text-align:center; }
  .head h1 { font-size:16px; }
  .head p { font-size:11.5px; color:#a7bcd6; margin-top:4px; }
  .status { padding:12px 16px; text-align:center; font-weight:800; font-size:14px; }
  .valid { background:#e6f4ea; color:#276749; }
  .invalid { background:#fde8e8; color:#c53030; }
  .body { padding:20px; }
  table { width:100%; border-collapse:collapse; font-size:13px; }
  td { padding:8px 10px; border-bottom:1px solid #edf2f7; }
  td:first-child { color:#718096; width:40%; }
  @media (max-width:600px) {
    body { padding:10px 6px; }
    .body { padding:14px 10px; }
    td { padding:7px 6px; font-size:12.5px; }
    .head img { max-width:160px !important; }
  }
</style>
</head>
<body>
<div class="wrap">
  <div class="head">
    <img src="{{ \App\Services\Branding::logoUrl('full') }}" alt="لوگو" style="max-width:210px;max-height:70px;object-fit:contain;margin-bottom:8px">
    <h1>{{ \App\Services\Branding::get('company_name') }} — صورتجلسه حمل</h1>
    <p>نسخه آنلاین — اصالت‌سنجی با کد امنیتی SHA-256</p>
  </div>
  <div class="status {{ $valid ? 'valid' : 'invalid' }}">
    {{ $valid ? '✓ این صورتجلسه معتبر و اصل است' : '✗ هشدار: اطلاعات این صورتجلسه با نسخه ثبت‌شده مطابقت ندارد (احتمال جعل)' }}
  </div>
  <div class="body">
    <table>
      <tr><td>شماره صورتجلسه</td><td style="direction:ltr;text-align:right"><strong>{{ $shipment->number }}</strong></td></tr>
      <tr><td>تاریخ حمل</td><td>{{ $shipment->ship_date_jalali }}</td></tr>
      <tr><td>خریدار</td><td>{{ $shipment->customer->name }}</td></tr>
      <tr><td>محصول</td><td>{{ $shipment->product_name }}</td></tr>
      <tr><td>وزن خالص</td><td>{{ $shipment->weight_kg ? number_format($shipment->weight_kg) . ' کیلوگرم' : '—' }}</td></tr>
      <tr><td>تعداد کیسه</td><td>{{ $shipment->bags_count ?? '—' }}</td></tr>
      <tr><td>مبلغ کل</td><td>{{ $shipment->total_price ? number_format($shipment->total_price) . ' ریال' : '—' }}</td></tr>
      <tr><td>راننده</td><td>{{ $shipment->driver_name ?? '—' }}</td></tr>
      <tr><td>پلاک خودرو</td><td>{{ $shipment->vehicle_plate ?? '—' }}</td></tr>
      <tr><td>مبدأ</td><td>{{ $shipment->origin }}</td></tr>
      <tr><td>مقصد</td><td>{{ $shipment->destination ?? '—' }}</td></tr>
      <tr><td>تحویل‌گیرنده</td><td>{{ $shipment->receiver_name ?? '—' }}</td></tr>
    </table>
  </div>
</div>
</body>
</html>
