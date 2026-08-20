<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>فرم خام چک‌لیست هفتگی — {{ $machine->name }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; font-size:12px; color:#111; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:13mm 14mm; }
  .head { display:flex; justify-content:space-between; align-items:center; border-bottom:3px double #1e3a5f; padding-bottom:4mm; margin-bottom:5mm; }
  .head img { width:16mm; height:16mm; object-fit:contain; }
  h1 { font-size:14px; color:#1e3a5f; }
  h2.title { text-align:center; font-size:14.5px; color:#1e3a5f; border:2px solid #1e3a5f; border-radius:8px; padding:2mm 10mm; display:table; margin:0 auto 5mm; background:#f8fafc; }
  table { width:100%; border-collapse:collapse; font-size:11.5px; }
  td, th { border:1px solid #64748b; padding:2.5mm 3mm; text-align:right; }
  th { background:#eef4fb; color:#1e3a5f; text-align:center; }
  .chk { width:8mm; height:8mm; border:1.5px solid #334155; border-radius:2px; display:inline-block; }
  .sign-row { display:flex; gap:5mm; margin-top:8mm; }
  .sign { flex:1; border:1.2px dashed #94a3b8; border-radius:7px; height:22mm; padding:2mm; font-size:11px; font-weight:700; color:#334155; text-align:center; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body{background:#fff} .toolbar{display:none} .sheet{margin:0} }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ فرم خام چک‌لیست هفتگی</button></div>
<div class="sheet">
  <div class="head">
    <div style="display:flex;gap:4mm;align-items:center">
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="لوگو">
      <h1>{{ \App\Services\Branding::get('company_name') }}</h1>
    </div>
    <div style="font-size:11px;line-height:2;text-align:left">
      <div>دستگاه: <strong>{{ $machine->name }}</strong> {{ $machine->code ? '('.$machine->code.')' : '' }}</div>
      <div>هفته منتهی به تاریخ: ..... / ..... / ۱۴.....</div>
    </div>
  </div>

  <h2 class="title">📋 فرم چک‌لیست هفتگی دستگاه (نسخه کاغذی — پس از تکمیل، در سامانه ثبت شود)</h2>

  <table>
    <tr>
      <th style="width:6%">#</th>
      <th>شرح کنترل</th>
      <th style="width:8%">شنبه</th><th style="width:8%">۱شنبه</th><th style="width:8%">۲شنبه</th>
      <th style="width:8%">۳شنبه</th><th style="width:8%">۴شنبه</th><th style="width:8%">۵شنبه</th><th style="width:8%">جمعه</th>
      <th style="width:14%">توضیح</th>
    </tr>
    @forelse($machine->checklistItems->where('active', true) as $i => $ci)
    <tr>
      <td style="text-align:center">{{ $i+1 }}</td>
      <td>{{ $ci->title }}</td>
      @for($d=0;$d<7;$d++)<td style="text-align:center"><span class="chk"></span></td>@endfor
      <td></td>
    </tr>
    @empty
    @for($row=1;$row<=12;$row++)
    <tr>
      <td style="text-align:center">{{ $row }}</td>
      <td style="height:9mm"></td>
      @for($d=0;$d<7;$d++)<td style="text-align:center"><span class="chk"></span></td>@endfor
      <td></td>
    </tr>
    @endfor
    @endforelse
  </table>

  <div style="font-size:10.5px;color:#64748b;border:1px dashed #94a3b8;border-radius:6px;padding:2.5mm 3.5mm;margin-top:4mm;line-height:2">
    راهنما: ✓ = سالم/انجام شد | ✗ = ایراد دارد (در ستون توضیح شرح دهید) | در پایان هفته فرم را امضا و تحویل واحد فنی دهید تا اطلاعات به‌صورت سیستمی در سامانه ثبت شود.
  </div>

  <div class="sign-row">
    <div class="sign">پرسنل کنترل‌کننده<br><small style="font-weight:400">نام و امضا</small></div>
    <div class="sign">سرپرست فنی</div>
    <div class="sign">ثبت‌کننده در سامانه<br><small style="font-weight:400">تاریخ ثبت سیستمی: ............</small></div>
  </div>
</div>
</body>
</html>
