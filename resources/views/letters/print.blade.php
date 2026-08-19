<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>چاپ نامه {{ $letter->letter_no }}</title>
<style>
  /*
   * چاپ دقیق روی سربرگ از پیش چاپ‌شده
   * تمام مختصات به میلی‌متر — مرورگر هنگام چاپ mm را دقیق تبدیل می‌کند.
   * نکته حیاتی: در تنظیمات چاپ مرورگر حتماً:
   *   - Scale = 100% (بدون Fit to page)
   *   - Margins = None
   *   - Paper = {{ $lh->paper_size }}
   */
  @page {
    size: {{ $lh->paper_size === 'A5' ? '148mm 210mm' : '210mm 297mm' }};
    margin: 0;
  }
  * { margin:0; padding:0; box-sizing:border-box; }
  html, body { width: {{ $lh->paperDims()['w'] }}mm; }
  body { font-family: 'Vazirmatn', 'B Nazanin', Tahoma, sans-serif; }

  .sheet {
    position: relative;
    width: {{ $lh->paperDims()['w'] }}mm;
    height: {{ $lh->paperDims()['h'] }}mm;
    overflow: hidden;
    page-break-after: always;
  }

  /* تصویر سربرگ — فقط در حالت پیش‌نمایش روی صفحه؛ هرگز چاپ نمی‌شود */
  .guide-img {
    position:absolute; inset:0; width:100%; height:100%;
    opacity:.4; z-index:0;
  }
  @media print { .guide-img, .toolbar { display:none !important; } }

  .abs { position:absolute; z-index:2; }

  .meta { font-size: 11pt; white-space: nowrap; }

  .body-text {
    position:absolute; z-index:2;
    top: {{ $lh->body_top }}mm;
    right: {{ $lh->body_right }}mm;
    left: {{ $lh->body_left }}mm;
    bottom: {{ $lh->body_bottom }}mm;
    font-size: {{ $lh->font_size }}pt;
    line-height: {{ $lh->line_height }};
    text-align: justify;
    white-space: pre-wrap;
    overflow: hidden;
  }

  .sig-block { text-align:center; font-size:{{ $lh->font_size }}pt; }
  .sig-block img { height: 20mm; display:block; margin: 2mm auto 0; }

  .toolbar {
    position:fixed; top:10px; left:10px; z-index:99; background:#1e3a5f; color:#fff;
    padding:10px 16px; border-radius:8px; font-size:13px; display:flex; gap:10px; align-items:center;
    font-family: Tahoma, sans-serif;
  }
  .toolbar a, .toolbar button { background:#c9a227; border:none; color:#1a202c; padding:7px 14px; border-radius:6px; cursor:pointer; text-decoration:none; font-family:inherit; font-size:13px; font-weight:bold; }
</style>
</head>
<body>
<div class="toolbar">
  <button onclick="window.print()">🖨 چاپ</button>
  @if($showGuide)
    <a href="{{ route('letters.print', $letter) }}">حالت چاپ واقعی (بدون سربرگ)</a>
  @else
    <a href="{{ route('letters.print', ['letter' => $letter, 'guide' => 1]) }}">پیش‌نمایش با سربرگ</a>
  @endif
  <span>Scale=100% | Margins=None | {{ $lh->paper_size }}</span>
</div>

<div class="sheet">
  @if($showGuide && $lh->image_path)
    <img class="guide-img" src="{{ asset('storage/' . $lh->image_path) }}" alt="">
  @endif

  {{-- شماره نامه — X = فاصله از لبه راست کاغذ (میلی‌متر) --}}
  <div class="abs meta" style="right:{{ $lh->number_x }}mm; top:{{ $lh->number_y }}mm;">
    {{ $letter->letter_no }}
  </div>

  {{-- تاریخ --}}
  <div class="abs meta" style="right:{{ $lh->date_x }}mm; top:{{ $lh->date_y }}mm;">
    {{ $letter->jdate }}
  </div>

  {{-- پیوست --}}
  <div class="abs meta" style="right:{{ $lh->attachment_x }}mm; top:{{ $lh->attachment_y }}mm;">
    {{ $letter->attachment_note ?? 'ندارد' }}
  </div>

  {{-- متن نامه --}}
  <div class="body-text">
<strong>{{ $letter->recipient }}</strong>
<strong>موضوع: {{ $letter->subject }}</strong>

{{ $letter->body }}
@if($letter->signature)

<div class="sig-block" style="float:left; margin-left:6mm; {{ $lh->signature_y > 0 ? 'position:absolute; left:6mm; top:' . ($lh->signature_y - $lh->body_top) . 'mm;' : '' }}">
  {{ $letter->signature->title }}<br>{{ $letter->signature->personnel->full_name ?? '' }}
  @if($letter->status === 'approved')<img src="{{ asset('storage/' . $letter->signature->image_path) }}" alt="امضا">@endif
</div>
@endif
@if($letter->signature2)

<div class="sig-block" style="float:right; margin-right:6mm; {{ $lh->signature_y > 0 ? 'position:absolute; right:6mm; top:' . ($lh->signature_y - $lh->body_top) . 'mm;' : '' }}">
  {{ $letter->signature2->title }}<br>{{ $letter->signature2->personnel->full_name ?? '' }}
  @if($letter->status === 'approved')<img src="{{ asset('storage/' . $letter->signature2->image_path) }}" alt="امضای دوم">@endif
</div>
@endif
@if($letter->cc_names)

<div style="margin-top:8mm; font-size:0.85em; color:#333">رونوشت:
@foreach(preg_split('/\r\n|\r|\n/', $letter->cc_names) as $cc)@if(trim($cc))
— {{ trim($cc) }}@endif @endforeach
</div>
@endif
  </div>

  {{-- بارکد QR — فقط پس از تایید نهایی چاپ می‌شود (X = فاصله از لبه راست) --}}
  @if($letter->status === 'approved')
  <img class="abs" src="{{ $qrDataUri }}"
       style="right:{{ $lh->qr_x }}mm; top:{{ $lh->qr_y }}mm; width:{{ $lh->qr_size }}mm; height:{{ $lh->qr_size }}mm;">
  @endif
</div>
</body>
</html>
