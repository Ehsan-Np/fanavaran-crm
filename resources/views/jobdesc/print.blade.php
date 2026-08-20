<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<title>شرح وظایف: {{ $doc->title }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  @page { size: A4 portrait; margin: 0; }
  html, body { font-family:Tahoma,'Vazirmatn',sans-serif; font-size:12.5px; color:#111; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:15mm; }
  .frame { border:2px solid #123; border-radius:8px; padding:7mm; }
  h1 { font-size:16px; text-align:center; margin-bottom:2mm; }
  .sub { text-align:center; font-size:11px; color:#555; margin-bottom:5mm; }
  ol { margin:4mm 6mm 0 0; }
  ol li { padding:2.2mm 0; border-bottom:1px dashed #ccc; line-height:2; }
  .cat { display:inline-block; background:#eef2f7; border:1px solid #cbd5e1; border-radius:10px; padding:0 8px; font-size:10px; margin-left:4px; }
  table { width:100%; border-collapse:collapse; margin-top:5mm; }
  th, td { border:1px solid #999; padding:1.8mm 2.5mm; text-align:right; font-size:11px; }
  th { background:#eef2f7; }
  .sign { display:flex; gap:10mm; margin-top:8mm; }
  .sign div { flex:1; border:1px solid #bbb; border-radius:6px; min-height:20mm; padding:2mm; font-size:11px; color:#555; text-align:center; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body{background:#fff} .toolbar{display:none} .sheet{margin:0} }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ</button></div>
<div class="sheet"><div class="frame">
  <h1>📋 شرح وظایف: {{ $doc->title }}</h1>
  <div class="sub">{{ \App\Models\AppSetting::get('company_name', 'شرکت فن آوران دریا') }} — نسخه {{ $doc->version }} | تدوین: {{ $doc->jdate }}@if($doc->updated_jdate) | آخرین بروزرسانی: {{ $doc->updated_jdate }}@endif | چاپ: {{ $today }}</div>
  @if($doc->summary)<p style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:3mm;line-height:2">{{ $doc->summary }}</p>@endif
  <ol>
    @foreach($doc->items as $it)
    <li>@if($it->category)<span class="cat">{{ $it->category }}</span>@endif{{ $it->body }}</li>
    @endforeach
  </ol>

  <table>
    <tr><th>افراد تخصیص‌یافته</th><th>وضعیت ابلاغ</th><th>وضعیت رویت</th><th>امضا</th></tr>
    @foreach($doc->assignments as $as)
    <tr>
      <td>{{ $as->personnel->full_name ?? '—' }}</td>
      <td>{{ $as->isNotifiedLatest() ? '✓ نسخه ' . $as->notified_version : ($as->notified_version > 0 ? 'نسخه قدیم ' . $as->notified_version : '—') }}</td>
      <td>{{ $as->isAckedLatest() ? '✓ ' . ($as->acked_at ? \Morilog\Jalali\Jalalian::fromDateTime($as->acked_at)->format('Y/m/d') : '') : '—' }}</td>
      <td style="min-width:28mm"></td>
    </tr>
    @endforeach
  </table>

  <div class="sign">
    <div>تدوین‌کننده<br><small>{{ $doc->creator->full_name ?? '' }}</small></div>
    <div>تایید مدیر منابع انسانی</div>
    <div>تایید مدیرعامل</div>
  </div>
</div></div>
</body>
</html>
