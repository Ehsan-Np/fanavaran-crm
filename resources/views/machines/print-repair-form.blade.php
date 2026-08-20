<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>فرم خام گزارش تعمیرات — {{ $machine->name }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; font-size:12px; color:#111; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:13mm 14mm; }
  .head { display:flex; justify-content:space-between; align-items:center; border-bottom:3px double #1e3a5f; padding-bottom:4mm; margin-bottom:5mm; }
  .head img { width:16mm; height:16mm; object-fit:contain; }
  h1 { font-size:14px; color:#1e3a5f; }
  h2.title { text-align:center; font-size:14.5px; color:#1e3a5f; border:2px solid #1e3a5f; border-radius:8px; padding:2mm 10mm; display:table; margin:0 auto 5mm; background:#f8fafc; }
  table { width:100%; border-collapse:collapse; font-size:11.5px; margin-bottom:4mm; }
  td, th { border:1px solid #64748b; padding:2.6mm 3mm; text-align:right; vertical-align:top; }
  th { background:#eef4fb; color:#1e3a5f; white-space:nowrap; width:20%; }
  .lines { height:26mm; }
  .chk { width:5mm; height:5mm; border:1.5px solid #334155; border-radius:2px; display:inline-block; vertical-align:middle; margin-left:2mm; }
  .sign-row { display:flex; gap:5mm; margin-top:6mm; }
  .sign { flex:1; border:1.2px dashed #94a3b8; border-radius:7px; height:22mm; padding:2mm; font-size:11px; font-weight:700; color:#334155; text-align:center; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body{background:#fff} .toolbar{display:none} .sheet{margin:0} }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ فرم خام گزارش تعمیرات</button></div>
<div class="sheet">
  <div class="head">
    <div style="display:flex;gap:4mm;align-items:center">
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="لوگو">
      <h1>{{ \App\Services\Branding::get('company_name') }}</h1>
    </div>
    <div style="font-size:11px;line-height:2;text-align:left">
      <div>دستگاه: <strong>{{ $machine->name }}</strong> {{ $machine->code ? '('.$machine->code.')' : '' }}</div>
      <div>محل: {{ $machine->location ?: '—' }}</div>
    </div>
  </div>

  <h2 class="title">🔧 فرم گزارش تعمیرات (نسخه کاغذی — پس از تکمیل، در سامانه ثبت شود)</h2>

  <table>
    <tr><th>تاریخ خرابی/تعمیر</th><td style="width:30%">..... / ..... / ۱۴.....</td><th>ساعت شروع / پایان</th><td>................</td></tr>
    <tr><th>گزارش‌دهنده خرابی</th><td></td><th>تکنسین / تعمیرکار</th><td></td></tr>
    <tr><th>نوع اقدام</th><td colspan="3">
      <span class="chk"></span> تعمیر اضطراری &nbsp;&nbsp; <span class="chk"></span> سرویس دوره‌ای &nbsp;&nbsp;
      <span class="chk"></span> تعویض قطعه &nbsp;&nbsp; <span class="chk"></span> بازرسی / تنظیم &nbsp;&nbsp; <span class="chk"></span> سایر: ................
    </td></tr>
  </table>

  <table>
    <tr><th>شرح خرابی / علت</th><td class="lines"></td></tr>
    <tr><th>شرح اقدامات انجام‌شده</th><td class="lines"></td></tr>
  </table>

  <table>
    <tr><th style="width:8%">#</th><th>قطعات مصرفی از انبار</th><th style="width:14%">کد قلم</th><th style="width:12%">تعداد</th><th style="width:20%">توضیح</th></tr>
    @for($i=1;$i<=5;$i++)<tr><td style="text-align:center">{{ $i }}</td><td style="height:7mm"></td><td></td><td></td><td></td></tr>@endfor
  </table>

  <table>
    <tr>
      <th>مدت توقف دستگاه</th><td>.............. دقیقه</td>
      <th>هزینه تقریبی (ریال)</th><td></td>
    </tr>
    <tr>
      <th>کیفیت نتیجه</th>
      <td colspan="3">
        <span class="chk"></span> عالی &nbsp;&nbsp; <span class="chk"></span> خوب &nbsp;&nbsp; <span class="chk"></span> متوسط &nbsp;&nbsp; <span class="chk"></span> نیاز به پیگیری مجدد
      </td>
    </tr>
  </table>

  <div style="font-size:10.5px;color:#64748b;border:1px dashed #94a3b8;border-radius:6px;padding:2.5mm 3.5mm;line-height:2">
    این فرم پس از تکمیل و امضا، توسط مسئول مربوطه در بخش «دستگاه‌ها ← سوابق تعمیرات» سامانه به‌صورت سیستمی ثبت و بایگانی می‌شود.
  </div>

  <div class="sign-row">
    <div class="sign">تکنسین / تعمیرکار</div>
    <div class="sign">سرپرست فنی</div>
    <div class="sign">ثبت‌کننده در سامانه</div>
  </div>
</div>
</body>
</html>
