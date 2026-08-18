<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>کالیبراسیون سربرگ: {{ $lh->name }}</title>
<style>
  @page { size: {{ $lh->paper_size === 'A5' ? '148mm 210mm' : '210mm 297mm' }}; margin: 0; }
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: Tahoma, sans-serif; }
  .sheet { position:relative; width:{{ $lh->paperDims()['w'] }}mm; height:{{ $lh->paperDims()['h'] }}mm; overflow:hidden; }
  .guide-img { position:absolute; inset:0; width:100%; height:100%; opacity:.35; z-index:0; }
  @media print { .toolbar { display:none !important; } .guide-img { display:none !important; } }
  .toolbar { position:fixed; top:10px; left:10px; z-index:99; background:#1e3a5f; color:#fff; padding:10px 16px; border-radius:8px; font-size:13px; }
  .toolbar button { background:#c9a227; border:none; padding:7px 14px; border-radius:6px; cursor:pointer; font-weight:bold; }

  /* شبکه میلی‌متری: هر 10mm یک خط با شماره */
  .grid-line-h { position:absolute; right:0; left:0; height:0; border-top:.2mm dashed #b33; z-index:1; }
  .grid-line-v { position:absolute; top:0; bottom:0; width:0; border-right:.2mm dashed #36b; z-index:1; }
  .lbl { position:absolute; font-size:6pt; color:#b33; z-index:2; }
  .lbl-v { color:#36b; }
  .marker { position:absolute; z-index:3; font-size:9pt; color:#080; border:.3mm solid #080; padding:.5mm 1mm; background:rgba(230,255,230,.75); white-space:nowrap; }
</style>
</head>
<body>
<div class="toolbar">
  <strong>کالیبراسیون: {{ $lh->name }} ({{ $lh->paper_size }})</strong>
  — این صفحه را با Scale=100% و Margins=None روی یک سربرگ آزمایشی چاپ کنید؛
  سپس مختصات را با خط‌کش میلی‌متری اصلاح کنید.
  <button onclick="window.print()">🖨 چاپ شبکه</button>
</div>

<div class="sheet">
  @if($lh->image_path)<img class="guide-img" src="{{ asset('storage/' . $lh->image_path) }}">@endif

  {{-- شبکه هر ۱۰ میلی‌متر --}}
  @for($y = 10; $y < $lh->paperDims()['h']; $y += 10)
    <div class="grid-line-h" style="top:{{ $y }}mm"></div>
    <div class="lbl" style="top:{{ $y }}mm; right:1mm">{{ $y }}</div>
  @endfor
  @for($x = 10; $x < $lh->paperDims()['w']; $x += 10)
    <div class="grid-line-v" style="right:{{ $x }}mm"></div>
    <div class="lbl lbl-v" style="right:{{ $x }}mm; top:1mm">{{ $x }}</div>
  @endfor

  {{-- نشانگرهای مختصات فعلی --}}
  <div class="marker" style="right:{{ $lh->number_x }}mm; top:{{ $lh->number_y }}mm">شماره: 1405/001</div>
  <div class="marker" style="right:{{ $lh->date_x }}mm; top:{{ $lh->date_y }}mm">تاریخ: 1405/06/01</div>
  <div class="marker" style="right:{{ $lh->attachment_x }}mm; top:{{ $lh->attachment_y }}mm">پیوست: ندارد</div>
  <div class="marker" style="right:{{ $lh->body_right }}mm; top:{{ $lh->body_top }}mm; left:{{ $lh->body_left }}mm; bottom:{{ $lh->body_bottom }}mm; background:rgba(230,240,255,.4); border-color:#36b; color:#36b">ناحیه متن نامه</div>
  <div class="marker" style="right:{{ $lh->qr_x }}mm; top:{{ $lh->qr_y }}mm; width:{{ $lh->qr_size }}mm; height:{{ $lh->qr_size }}mm; text-align:center">QR</div>
</div>
</body>
</html>
