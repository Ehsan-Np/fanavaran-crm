<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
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

{{-- ═══ امضاهای الکترونیک نامه ═══ --}}
@if(($signs ?? collect())->count())
<div class="box">
  <div class="meta" style="font-weight:700;margin-bottom:6px">🖋 امضاهای الکترونیک ثبت‌شده</div>
  <table style="width:100%;border-collapse:collapse;font-size:11.5px">
    <tr>
      <th style="border:1px solid #bbb;padding:5px 8px;background:#f1f5f9">امضاکننده</th>
      <th style="border:1px solid #bbb;padding:5px 8px;background:#f1f5f9">تاریخ و ساعت امضا</th>
      <th style="border:1px solid #bbb;padding:5px 8px;background:#f1f5f9">کد رهگیری امضا (SHA-256)</th>
    </tr>
    @foreach($signs as $s)
    <tr>
      <td style="border:1px solid #bbb;padding:5px 8px"><strong>{{ $s->personnel->full_name ?? '—' }}</strong></td>
      <td style="border:1px solid #bbb;padding:5px 8px;direction:ltr;text-align:right">{{ $s->jdatetime }}</td>
      <td style="border:1px solid #bbb;padding:5px 8px;font-family:monospace;font-size:9.5px;direction:ltr;text-align:right">{{ substr($s->sign_hash, 0, 24) }}…</td>
    </tr>
    @endforeach
  </table>
</div>
@endif

{{-- ═══ گزارش کامل بازدیدکنندگان نامه ═══ --}}
@if(($views ?? collect())->count())
<div class="box">
  <div class="meta" style="font-weight:700;margin-bottom:6px">👁 گزارش بازدید نامه — دقیقاً چه کسانی، چه زمانی</div>
  <table style="width:100%;border-collapse:collapse;font-size:11.5px">
    <tr>
      <th style="border:1px solid #bbb;padding:5px 8px;background:#f1f5f9">نام کامل بازدیدکننده</th>
      <th style="border:1px solid #bbb;padding:5px 8px;background:#f1f5f9">اولین بازدید (تاریخ و ساعت)</th>
      <th style="border:1px solid #bbb;padding:5px 8px;background:#f1f5f9">آخرین بازدید</th>
      <th style="border:1px solid #bbb;padding:5px 8px;background:#f1f5f9">دفعات</th>
    </tr>
    @foreach($views as $v)
    <tr>
      <td style="border:1px solid #bbb;padding:5px 8px">{{ $v->personnel->full_name ?? '—' }}</td>
      <td style="border:1px solid #bbb;padding:5px 8px;direction:ltr;text-align:right">{{ $v->first_viewed_jdt }}</td>
      <td style="border:1px solid #bbb;padding:5px 8px;direction:ltr;text-align:right">{{ $v->last_viewed_jdt }}</td>
      <td style="border:1px solid #bbb;padding:5px 8px;text-align:center">{{ $v->views_count }}</td>
    </tr>
    @endforeach
  </table>
</div>
@endif

</body>
</html>
