<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<title>نامه داخلی {{ $letter->indicator_no }}</title>
<style>
  @page { size: A4; margin: 20mm; }
  body { font-family: Tahoma, sans-serif; font-size: 13px; line-height: 2.2; color: #111; }
  .head { display: flex; justify-content: space-between; border-bottom: 2px solid #123; padding-bottom: 8px; margin-bottom: 14px; }
  .meta { font-size: 11px; color: #444; }
  .box { border: 1px solid #ccc; border-radius: 6px; padding: 12px 16px; margin-bottom: 12px; }
  h1 { font-size: 16px; margin: 0 0 4px; }
  .reply { border-right: 4px solid #c9a227; }
  @media print { .noprint { display: none; } }
</style>
</head>
<body onload="window.print()">
<div class="head">
  <div>
    <h1>نامه داخلی سازمانی</h1>
    <div class="meta">موضوع: <strong>{{ $letter->subject }}</strong></div>
  </div>
  <div class="meta" style="text-align:left">
    شماره اندیکاتور: <strong>{{ $letter->indicator_no }}</strong><br>
    تاریخ: {{ $letter->jdate }}<br>
    فوریت: {{ $letter->priorityLabel() }} | نوع: {{ $letter->categoryLabel() }}
  </div>
</div>

<div class="meta" style="margin-bottom:10px">
  فرستنده: <strong>{{ $letter->sender->full_name ?? '—' }}</strong> ({{ $letter->sender->jobTitle->name ?? '' }})
  &nbsp;|&nbsp; گیرندگان: {{ $letter->recipients->where('kind','to')->map(fn($rc) => $rc->personnel->full_name ?? '')->implode('، ') }}
  @php $ccs = $letter->recipients->where('kind','cc'); @endphp
  @if($ccs->count()) &nbsp;|&nbsp; رونوشت: {{ $ccs->map(fn($rc) => $rc->personnel->full_name ?? '')->implode('، ') }} @endif
</div>

<div class="box" style="white-space:pre-wrap">{{ $letter->body }}</div>

@foreach($letter->replies as $rep)
<div class="box reply">
  <div class="meta">پاسخ — {{ $rep->indicator_no }} — {{ $rep->sender->full_name ?? '' }} — {{ $rep->jdate }}</div>
  <div style="white-space:pre-wrap">{{ $rep->body }}</div>
</div>
@endforeach

</body>
</html>
