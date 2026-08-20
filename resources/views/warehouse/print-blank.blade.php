<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>فرم خام موجودی انبار</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; font-size:11.5px; color:#111; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:12mm 13mm; }
  .head { display:flex; justify-content:space-between; align-items:center; border-bottom:3px double #1e3a5f; padding-bottom:3mm; margin-bottom:4mm; }
  .head img { width:15mm; height:15mm; object-fit:contain; }
  h1 { font-size:13.5px; color:#1e3a5f; }
  h2.title { text-align:center; font-size:13.5px; color:#1e3a5f; border:2px solid #1e3a5f; border-radius:8px; padding:2mm 8mm; display:table; margin:0 auto 4mm; background:#f8fafc; }
  table { width:100%; border-collapse:collapse; font-size:10.8px; }
  td, th { border:1px solid #64748b; padding:2mm 2.5mm; text-align:right; }
  th { background:#eef4fb; color:#1e3a5f; text-align:center; }
  .sign-row { display:flex; gap:5mm; margin-top:6mm; }
  .sign { flex:1; border:1.2px dashed #94a3b8; border-radius:7px; height:20mm; padding:2mm; font-size:10.5px; font-weight:700; color:#334155; text-align:center; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body{background:#fff} .toolbar{display:none} .sheet{margin:0} }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ فرم خام موجودی انبار</button></div>
<div class="sheet">
  <div class="head">
    <div style="display:flex;gap:4mm;align-items:center">
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="لوگو">
      <h1>{{ \App\Services\Branding::get('company_name') }}</h1>
    </div>
    <div style="font-size:10.5px;line-height:2;text-align:left">
      <div>انبار: <strong>{{ $warehouse->name ?? 'همه انبارها' }}</strong></div>
      <div>تاریخ شمارش: ..... / ..... / ۱۴..... &nbsp; شمارنده: ................</div>
    </div>
  </div>

  <h2 class="title">📦 فرم خام شمارش/کنترل موجودی انبار (نسخه کاغذی — پس از تکمیل، در سامانه ثبت شود)</h2>

  <table>
    <tr>
      <th style="width:5%">#</th>
      <th>نام کالا</th>
      <th style="width:10%">کد</th>
      <th style="width:9%">واحد</th>
      <th style="width:11%">موجودی سیستم</th>
      <th style="width:11%">شمارش واقعی</th>
      <th style="width:10%">مغایرت</th>
      <th style="width:18%">دستگاه(های) مصرف‌کننده</th>
    </tr>
    @forelse($items as $i => $it)
    <tr>
      <td style="text-align:center">{{ $i+1 }}</td>
      <td>{{ $it->name }}</td>
      <td style="text-align:center">{{ $it->code ?: '—' }}</td>
      <td style="text-align:center">{{ $it->unit ?: '—' }}</td>
      <td style="text-align:center;direction:ltr">{{ number_format((float)$it->stock) }}</td>
      <td></td>
      <td></td>
      <td style="font-size:9.5px">{{ $it->machineLinks->map(fn($l) => $l->machine?->name)->filter()->implode('، ') ?: '—' }}</td>
    </tr>
    @empty
    @for($row=1;$row<=25;$row++)
    <tr><td style="text-align:center">{{ $row }}</td><td style="height:7mm"></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
    @endfor
    @endforelse
  </table>

  <div class="sign-row">
    <div class="sign">شمارنده / انباردار</div>
    <div class="sign">ناظر شمارش</div>
    <div class="sign">ثبت‌کننده در سامانه</div>
  </div>
</div>
</body>
</html>
