<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<title>برچسب بچ {{ $batch->batch_no }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  @page { size: 100mm 70mm; margin: 0; }
  body { font-family:Tahoma,sans-serif; background:#e2e8f0; }
  .lbl { width:100mm; height:70mm; background:#fff; margin:8px auto; padding:5mm; border:1.5px solid #123; border-radius:3mm; display:flex; gap:4mm; page-break-after:always; }
  .info { flex:1; font-size:10.5px; line-height:1.9; }
  .info h1 { font-size:13px; margin-bottom:1mm; }
  .qr { width:26mm; display:flex; flex-direction:column; align-items:center; gap:1mm; }
  .qr img { width:24mm; height:24mm; }
  .qr small { font-size:7px; color:#555; text-align:center; }
  .grade { display:inline-block; border:1.5px solid #123; border-radius:2mm; padding:0 3mm; font-weight:800; font-size:14px; }
  .toolbar { text-align:center; padding:10px; }
  .toolbar button { padding:9px 22px; font-family:inherit; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body{background:#fff} .toolbar{display:none} .lbl{margin:0} }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ برچسب (۱۰۰×۷۰ میلی‌متر)</button> <span style="font-size:12px;color:#555">برای چند کیسه، چندبار چاپ کنید</span></div>
@php $qcTest = $batch->qcTests->first(); @endphp
<div class="lbl">
  <div class="info">
    <h1>{{ \App\Models\AppSetting::get('company_name', 'شرکت فن آوران دریا') }}</h1>
    <div>محصول: <strong>پودر ماهی{{ $qcTest && $qcTest->protein_pct ? ' — پروتئین ' . ($qcTest->protein_pct + 0) . '٪' : '' }}</strong></div>
    <div>شماره بچ / Lot: <strong style="font-family:monospace">{{ $batch->batch_no }}</strong></div>
    <div>تاریخ تولید: {{ $batch->jdate }}</div>
    @if($qcTest && $qcTest->grade)<div>درجه کیفی: <span class="grade">{{ $qcTest->grade }}</span>
      @if($qcTest->moisture_pct !== null) | رطوبت {{ $qcTest->moisture_pct + 0 }}٪ @endif
      @if($qcTest->tvn !== null) | TVN {{ $qcTest->tvn + 0 }} @endif
    </div>@endif
    <div style="margin-top:1mm;font-size:8.5px;color:#555">وزن خالص کیسه: ................ کیلوگرم<br>در جای خشک و خنک نگهداری شود.</div>
  </div>
  <div class="qr">
    <img src="{{ $qr }}" alt="QR">
    <small>اسکن = ردیابی کامل بچ<br>شناسنامه کیفیت آنلاین</small>
  </div>
</div>
</body>
</html>
