{{-- قالب مشترک فرم‌های چاپی A4 — سربرگ با لوگو + عنوان + بخش‌ها + امضاها
     متغیرها: $printTitle, $printNo, $printDate + اسلات $slot از طریق @include با section --}}
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $printTitle }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:14mm 15mm; display:flex; flex-direction:column; }
  .head { display:flex; justify-content:space-between; align-items:center; border-bottom:3px double #1e3a5f; padding-bottom:4mm; }
  .head h1 { font-size:15px; color:#1e3a5f; }
  .head .co { font-size:10px; color:#475569; margin-top:1.5mm; }
  .head .meta { text-align:left; font-size:11.5px; line-height:2; }
  .doc-title { text-align:center; margin:5mm 0 4mm; }
  .doc-title h2 { display:inline-block; font-size:15.5px; color:#1e3a5f; border:2px solid #1e3a5f; border-radius:8px; padding:2mm 11mm; background:#f8fafc; }
  .sec-h { background:#1e3a5f; color:#fff; font-size:12px; font-weight:800; padding:2mm 4mm; border-radius:5px 5px 0 0; margin-top:3.5mm; }
  table { width:100%; border-collapse:collapse; font-size:11.8px; }
  td, th { border:1px solid #8ea3bd; padding:2.4mm 3.2mm; text-align:right; vertical-align:middle; }
  th { background:#eef4fb; color:#1e3a5f; font-weight:800; white-space:nowrap; width:16%; }
  .box { border:1px solid #8ea3bd; border-top:none; padding:3mm 4mm; font-size:11.5px; line-height:2.2; text-align:justify; white-space:pre-line; }
  .money-cell small { display:block; color:#0f766e; font-size:9.5px; margin-top:.5mm; }
  .sign-row { display:flex; gap:4mm; margin-top:auto; padding-top:6mm; }
  .sign { flex:1; border:1.2px dashed #94a3b8; border-radius:7px; height:24mm; padding:2mm 3mm; font-size:11px; font-weight:700; color:#334155; text-align:center; }
  .note { font-size:10px; color:#64748b; border:1px dashed #94a3b8; border-radius:6px; padding:2.5mm 3.5mm; margin-top:4mm; line-height:2; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body { background:#fff; } .toolbar { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
<div class="toolbar">
  <button onclick="window.print()">🖨 چاپ فرم</button>
  <span style="font-size:12px;color:#475569"> — کاغذ A4 عمودی، Margins = None</span>
</div>
<div class="sheet">
  <div class="head">
    <div style="display:flex;gap:5mm;align-items:center">
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="" style="width:17mm;height:17mm;object-fit:contain">
      <div>
        <h1>{{ \App\Services\Branding::get('company_name') }} {{ \App\Services\Branding::get('company_type') }}</h1>
        <div class="co">{{ \App\Services\Branding::get('company_slogan') }}</div>
      </div>
    </div>
    <div class="meta" style="display:flex;gap:4mm;align-items:center">
      <div>
        <div>شماره: <strong>{{ $printNo }}</strong></div>
        <div>تاریخ: <strong>{{ $printDate }}</strong></div>
      </div>
      @isset($printQr)
      {{-- (v5.22) بارکد اختصاصی فرم — لینک انحصاری نسخه آنلاین؛ در سربرگ تا با محتوا تداخل نکند --}}
      <div style="text-align:center">
        <img src="{{ $printQr }}" alt="QR" style="width:17mm;height:17mm;display:block">
        <div style="font-size:7.5px;color:#64748b;margin-top:.5mm">نسخه آنلاین — اسکن کنید</div>
      </div>
      @endisset
    </div>
  </div>
  <div class="doc-title"><h2>{{ $printTitle }}</h2></div>
  @yield('form-body')
</div>
</body>
</html>
