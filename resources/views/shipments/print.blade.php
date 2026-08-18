<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>صورتجلسه حمل کالا {{ $shipment->number }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:12mm 13mm 10mm; position:relative; page-break-after:always; display:flex; flex-direction:column; }
  .copy-bar { display:flex; justify-content:space-between; align-items:center; margin-bottom:3mm; }
  .copy-tag { border:1.8px solid #1e3a5f; color:#1e3a5f; border-radius:7px; padding:2px 12px; font-size:11.5px; font-weight:800; background:#f0f6ff; }
  .copy-note { font-size:9.5px; color:#94a3b8; }

  /* ── سربرگ ── */
  .head { display:flex; justify-content:space-between; align-items:center; border-bottom:3px double #1e3a5f; padding-bottom:4mm; }
  .head .brand { display:flex; gap:5mm; align-items:center; }
  .head h1 { font-size:17px; color:#1e3a5f; }
  .head .co { font-size:10.5px; color:#475569; margin-top:1.5mm; }
  .head .meta { text-align:left; font-size:12px; line-height:2.1; }
  .head .meta strong { color:#1e3a5f; }
  .doc-title { text-align:center; margin:4mm 0 3mm; }
  .doc-title h2 { display:inline-block; font-size:16.5px; color:#1e3a5f; border:2px solid #1e3a5f; border-radius:9px; padding:2mm 12mm; background:#f8fafc; }

  /* ── بخش‌ها ── */
  .sec { margin-top:3.2mm; }
  .sec-h { background:#1e3a5f; color:#fff; font-size:12.5px; font-weight:800; padding:2mm 4mm; border-radius:5px 5px 0 0; letter-spacing:.3px; }
  table { width:100%; border-collapse:collapse; font-size:11.8px; }
  td, th { border:1px solid #8ea3bd; padding:2.5mm 3.2mm; text-align:right; vertical-align:middle; }
  th { background:#eef4fb; color:#1e3a5f; font-weight:800; white-space:nowrap; width:15%; }
  td { width:35%; }
  .money-cell small { display:block; color:#0f766e; font-size:9.5px; margin-top:.6mm; }

  /* ── تعهدات ── */
  .terms { border:1px solid #8ea3bd; border-top:none; padding:2.6mm 4mm; font-size:10.3px; line-height:2.05; color:#334155; text-align:justify; white-space:pre-line; }

  /* ── امضاها ── */
  .sign-row { display:flex; gap:3.5mm; margin-top:auto; padding-top:5mm; }
  .sign { flex:1; border:1px solid #94a3b8; border-radius:7px; height:24mm; padding:2mm 3mm; font-size:11px; font-weight:700; color:#334155; text-align:center; }
  /* بارکد: بدون هیچ قاب و خط‌چین — فقط خود بارکد */
  .qr-box { position:absolute; bottom:9mm; left:13mm; text-align:center; font-size:8.5px; color:#64748b; border:none; }
  .qr-box img { width:20mm; height:20mm; border:none; }

  .validity { border:1px solid #b45309; background:#fffbeb; color:#92400e; border-radius:6px;
              padding:1.8mm 4mm; font-size:10.5px; font-weight:700; text-align:center; margin-top:2.5mm; line-height:1.9; }

  .pub-status { max-width:210mm; margin:8px auto 0; padding:10px 16px; border-radius:10px; text-align:center; font-weight:800; font-size:14px; }
  .pub-valid { background:#e6f4ea; color:#276749; border:1px solid #86efac; }
  .pub-invalid { background:#fde8e8; color:#c53030; border:1px solid #fca5a5; }

  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body { background:#fff; } .toolbar, .pub-status { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
@if(!empty($public))
{{-- نوار اصالت‌سنجی نسخه آنلاین (اسکن بارکد) — خود سند دقیقاً عین نسخه چاپی گیرنده است --}}
<div class="pub-status {{ $valid ? 'pub-valid' : 'pub-invalid' }}">
  {{ $valid ? '✓ اصالت‌سنجی SHA-256: این صورتجلسه معتبر و اصل است — نسخه نمایش‌داده‌شده عیناً نسخه مخصوص گیرنده است' : '✗ هشدار: اطلاعات این صورتجلسه با نسخه ثبت‌شده در سامانه مطابقت ندارد (احتمال جعل)' }}
</div>
@endif
<div class="toolbar">
  <button onclick="window.print()">🖨 چاپ ({{ count($copies) }} نسخه)</button>
  <span style="font-size:12px;color:#475569"> — تنظیم چاپ: کاغذ A4 عمودی، Margins = None، Scale = 100%</span>
</div>

@foreach($copies as $key => $label)
<div class="sheet">
  {{-- نوار نسخه — جدا از سربرگ تا با تاریخ/شماره تداخل نکند --}}
  <div class="copy-bar">
    <span class="copy-tag">نسخه مخصوص {{ $label }}</span>
    <span class="copy-note">{{ \App\Services\Branding::get('company_name') }}</span>
  </div>

  {{-- ═══ سربرگ با لوگو ═══ --}}
  <div class="head">
    <div class="brand">
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="" style="width:20mm;height:20mm;object-fit:contain">
      <div>
        <h1>{{ $cfg['shipment_company_name'] }}</h1>
        <div class="co">{{ \App\Services\Branding::get('company_slogan') }}</div>
      </div>
    </div>
    <div class="meta">
      <div>تاریخ: <strong>{{ $shipment->ship_date_jalali }}</strong></div>
      <div>شماره: <strong style="direction:ltr;display:inline-block">{{ $shipment->number }}</strong></div>
    </div>
  </div>

  <div class="doc-title"><h2>{{ $cfg['shipment_doc_title'] ?: 'صورتجلسه حمل کالا' }}</h2></div>

  {{-- ═══ تاکید اعتبار نسخه‌ها (قابل شخصی‌سازی از تنظیمات صورتجلسه) ═══ --}}
  @if(trim($cfg['shipment_validity_note'] ?? ''))
  <div class="validity">⚠ {{ $cfg['shipment_validity_note'] }}</div>
  @endif

  {{-- ═══ ۱) اطلاعات فرستنده (از تنظیمات اختصاصی + fallback پروژه) ═══ --}}
  <div class="sec">
    <div class="sec-h">اطلاعات فرستنده</div>
    <table>
      <tr>
        <th>آدرس مبدا</th>
        <td colspan="3">{{ $shipment->origin ?: $cfg['shipment_origin_address'] }}</td>
      </tr>
      <tr>
        <th>تلفن کارخانه</th><td style="direction:ltr;text-align:right">{{ $cfg['shipment_factory_phone'] ?: '—' }}</td>
        <th>فاکس دفتر کارخانه</th><td style="direction:ltr;text-align:right">{{ $cfg['shipment_factory_fax'] ?: '—' }}</td>
      </tr>
      <tr>
        <th>تلفن دفتر</th><td style="direction:ltr;text-align:right">{{ $cfg['shipment_office_phone'] ?: '—' }}</td>
        <th>تلفن مدیرعامل</th><td style="direction:ltr;text-align:right">{{ $cfg['shipment_ceo_phone'] ?: '—' }}</td>
      </tr>
      <tr>
        <th>ایمیل</th><td style="direction:ltr;text-align:right">{{ $cfg['shipment_email'] ?: '—' }}</td>
        <th>وب‌سایت شرکت</th><td style="direction:ltr;text-align:right">{{ $cfg['shipment_website'] ?: '—' }}</td>
      </tr>
    </table>
  </div>

  {{-- ═══ ۲) اطلاعات کالا ═══ --}}
  <div class="sec">
    <div class="sec-h">اطلاعات کالا</div>
    <table>
      <tr>
        <th>نوع کالا</th><td><strong>{{ $shipment->product_name }}</strong></td>
        <th>مقدار</th><td>{{ $shipment->bags_count ? 'حدوداً ' . number_format($shipment->bags_count) . ' گونی' : '—' }}</td>
      </tr>
      <tr>
        <th>وزن کالا</th><td><strong>{{ $shipment->weight_kg ? number_format($shipment->weight_kg) . ' کیلوگرم' : '—' }}</strong></td>
        <th>قبض باسکول</th>
        <td>{{ $shipment->weighbridge_no ? 'طی قبض باسکول شماره ' . $shipment->weighbridge_no : '—' }}</td>
      </tr>
      <tr>
        <th>فی هر کیلو</th>
        <td class="money-cell">{{ $shipment->unit_price ? number_format($shipment->unit_price) . ' ریال' : '—' }}
          @if($shipment->unit_price)<small>{{ \App\Services\Money::toman($shipment->unit_price) }} تومان</small>@endif
        </td>
        <th>مبلغ کل</th>
        <td class="money-cell"><strong>{{ $shipment->total_price ? number_format($shipment->total_price) . ' ریال' : '—' }}</strong>
          @if($shipment->total_price)<small>{{ \App\Services\Money::toman($shipment->total_price) }} تومان — {{ \App\Services\Money::tomanWords($shipment->total_price) }}</small>@endif
        </td>
      </tr>
    </table>
  </div>

  {{-- ═══ ۳) اطلاعات حمل‌کننده ═══ --}}
  <div class="sec">
    <div class="sec-h">اطلاعات حمل‌کننده</div>
    <table>
      <tr>
        <th>نام و نام خانوادگی</th><td>{{ $shipment->driver_name ?: '—' }}</td>
        <th>تلفن راننده</th><td style="direction:ltr;text-align:right">{{ $shipment->driver_phone ?: '—' }}</td>
      </tr>
      <tr>
        <th>نوع خودرو</th><td>{{ $shipment->vehicle_type ?: '—' }}</td>
        <th>شماره پلاک انتظامی</th><td style="direction:ltr;text-align:right">{{ $shipment->vehicle_plate ?: '—' }}</td>
      </tr>
      <tr>
        <th>تاریخ بارگیری</th><td>{{ $shipment->ship_date_jalali }}</td>
        <th>زمان بارگیری</th><td style="direction:ltr;text-align:right">{{ $shipment->load_time ?: '—' }}</td>
      </tr>
      <tr>
        <th>ارزش کالا</th>
        <td class="money-cell">{{ $shipment->goods_value ? number_format($shipment->goods_value) . ' ریال' : '—' }}
          @if($shipment->goods_value)<small>{{ \App\Services\Money::toman($shipment->goods_value) }} تومان</small>@endif
        </td>
        <th>شماره بارنامه</th><td>{{ $shipment->waybill_no ?: '—' }}</td>
      </tr>
      <tr>
        <th>کرایه قابل پرداخت</th>
        <td class="money-cell" colspan="3">{{ $shipment->freight_cost ? number_format($shipment->freight_cost) . ' ریال' : '—' }}
          @if($shipment->freight_cost)<small>{{ \App\Services\Money::toman($shipment->freight_cost) }} تومان</small>@endif
        </td>
      </tr>
    </table>
  </div>

  {{-- ═══ ۴) اطلاعات گیرنده (از دفتر مشتریان) ═══ --}}
  <div class="sec">
    <div class="sec-h">اطلاعات گیرنده</div>
    <table>
      <tr>
        <th>آدرس مقصد</th>
        <td colspan="3">{{ $shipment->destination ?: ($shipment->customer->address ?? '—') }}</td>
      </tr>
      <tr>
        <th>نام شرکت</th><td><strong>{{ $shipment->customer->company_name ?: $shipment->customer->name }}</strong></td>
        <th>تحویل‌گیرنده</th><td>{{ $shipment->receiver_name ?: '—' }}</td>
      </tr>
      <tr>
        <th>طی سفارش</th><td>{{ $shipment->order_by ?: '—' }}</td>
        <th>تلفن</th><td style="direction:ltr;text-align:right">{{ $shipment->order_phone ?: ($shipment->customer->mobile ?: $shipment->customer->phone) ?: '—' }}</td>
      </tr>
      @if($shipment->description)
      <tr><th>توضیحات</th><td colspan="3">{{ $shipment->description }}</td></tr>
      @endif
    </table>
    <div class="terms">{{ $cfg['shipment_terms'] }}</div>
  </div>

  {{-- ═══ امضاها (۵ ستون مطابق فرم نمونه) ═══ --}}
  <div class="sign-row">
    <div class="sign">مسئول بارگیری</div>
    <div class="sign">ناظر بارگیری</div>
    <div class="sign">حمل‌کننده (راننده)</div>
    <div class="sign">انتظامات</div>
    <div class="sign">گیرنده</div>
  </div>

  <div class="qr-box">
    <img src="{{ $qr }}" alt="QR">
    <div>اسکن بارکد = نمایش عین نسخه گیرنده + اصالت‌سنجی</div>
  </div>
</div>
@endforeach
</body>
</html>
