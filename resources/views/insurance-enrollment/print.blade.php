<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>پرسشنامه نامنویسی بیمه — {{ $p->full_name }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; font-size:11px; color:#111; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:10mm 12mm; }
  .frame { border:1.6px solid #111; padding:4mm; min-height:275mm; display:flex; flex-direction:column; }

  .fhead { display:flex; justify-content:space-between; align-items:flex-start; border-bottom:1.6px solid #111; padding-bottom:2.5mm; margin-bottom:3mm; }
  .fhead .org { text-align:center; flex:1; }
  .fhead .org h1 { font-size:12.5px; }
  .fhead .org h2 { font-size:13.5px; margin-top:1mm; }
  .fhead .org .sub { font-size:10px; margin-top:1mm; }
  .photo-box { width:25mm; height:33mm; border:1.2px solid #111; display:flex; align-items:center; justify-content:center; font-size:8.5px; color:#555; text-align:center; overflow:hidden; flex-shrink:0; }
  .photo-box img { width:100%; height:100%; object-fit:cover; }
  .formno { font-size:9.5px; text-align:left; width:25mm; flex-shrink:0; }

  .sec { border:1.2px solid #111; margin-bottom:2.5mm; }
  .sec-title { background:#e8eef5; border-bottom:1.2px solid #111; font-weight:800; font-size:10.5px; padding:1.4mm 3mm; }
  .sec-body { padding:2mm 3mm; }
  table.grid { width:100%; border-collapse:collapse; }
  table.grid td { border:.4mm dotted #999; padding:1.6mm 2mm; font-size:10.5px; vertical-align:bottom; }
  table.grid td .lbl { color:#333; font-weight:700; font-size:9.5px; }
  .val { font-weight:400; }
  .digits { direction:ltr; display:inline-block; letter-spacing:.5mm; font-variant-numeric:tabular-nums; }
  .chk { display:inline-block; width:3.4mm; height:3.4mm; border:1.1px solid #111; border-radius:.6mm; vertical-align:middle; margin-left:1mm; text-align:center; line-height:3.2mm; font-size:8.5px; }

  .sig-table { width:100%; border-collapse:collapse; }
  .sig-table td { border:1.2px solid #111; height:26mm; width:33%; vertical-align:top; padding:1.6mm 2.5mm; font-size:10px; font-weight:700; text-align:center; position:relative; }
  .sig-table img.sig { max-width:34mm; max-height:16mm; object-fit:contain; display:block; margin:1mm auto 0; }
  .sig-table img.stamp { max-width:26mm; max-height:18mm; object-fit:contain; display:block; margin:1mm auto 0; opacity:.92; }

  .note { font-size:8.8px; color:#333; line-height:1.9; border:1px dashed #666; padding:1.6mm 2.5mm; margin-top:auto; }
  .warn { background:#fff5f5; border:2px solid #dc2626; color:#991b1b; border-radius:8px; padding:10px 14px; max-width:210mm; margin:8px auto; font-size:12.5px; line-height:2; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body{background:#fff} .toolbar,.warn{display:none} .sheet{margin:0} }
</style>
</head>
<body>
@php
  $j = fn($f) => $p->jdate($f) ?: '';
  $digital = $mode === 'digital';
@endphp

@if($digital && count($missing))
<div class="warn">
  ⚠ <strong>برای چاپ دیجیتالِ مورد قبول تامین اجتماعی، این موارد هنوز ثبت نشده‌اند:</strong>
  <ul style="padding-right:20px">@foreach($missing as $m)<li>{{ $m }}</li>@endforeach</ul>
  فرم فعلاً با جای خالی این ارکان چاپ می‌شود — طبق الزام سازمان، فرم بدون امضا، اثر انگشت بیمه‌شده و مهر و امضای کارفرما رسیدگی نمی‌شود.
</div>
@endif

<div class="toolbar">
  <button onclick="window.print()">🖨 چاپ فرم نامنویسی ({{ $digital ? 'دیجیتال — با عکس، امضا، اثر انگشت و مهر' : 'خام — تکمیل و امضای دستی' }})</button>
  <span style="font-size:12px;color:#475569"> — A4 عمودی، Margins = None، Scale = 100%</span>
</div>

<div class="sheet"><div class="frame">

  {{-- ═══ سربرگ رسمی ═══ --}}
  <div class="fhead">
    <div class="formno">
      فرم شماره: <strong>۱</strong><br><br>
      تاریخ تنظیم:<br><strong class="digits">{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</strong>
    </div>
    <div class="org">
      <h1>سازمان تامین اجتماعی</h1>
      <h2>پرسشنامه اولیه نامنویسی</h2>
      <div class="sub">(فرم جمع‌آوری اطلاعات کلی بیمه‌شده)</div>
      <div class="sub">شعبه: {{ $ws['ins_branch_name'] ?: '.....................' }} — کد شعبه: <span class="digits">{{ $ws['ins_branch_code'] ?: '.......' }}</span></div>
    </div>
    <div class="photo-box">
      @if($digital && $p->photo_path)
        <img src="{{ \App\Services\Media::url($p->photo_path) }}" alt="عکس ۳×۴">
      @else
        محل الصاق<br>عکس ۳×۴
      @endif
    </div>
  </div>

  {{-- ═══ الف) نوع بیمه‌شده ═══ --}}
  <div class="sec">
    <div class="sec-title">الف — نوع بیمه‌شده</div>
    <div class="sec-body" style="display:flex;gap:10mm;font-size:10.5px">
      <span><span class="chk">✔</span> اصلی</span>
      <span><span class="chk"></span> تبعی — نسبت: ......................</span>
      <span>شماره بیمهٔ بیمه‌شده اصلی: <span class="digits">........................</span></span>
    </div>
  </div>

  {{-- ═══ ب) مشخصات هویتی ═══ --}}
  <div class="sec">
    <div class="sec-title">ب — مشخصات هویتی بیمه‌شده</div>
    <table class="grid">
      <tr>
        <td style="width:25%"><span class="lbl">۱. نام:</span> <span class="val">{{ $p->first_name }}</span></td>
        <td style="width:25%"><span class="lbl">۲. نام خانوادگی:</span> <span class="val">{{ $p->last_name }}</span></td>
        <td style="width:25%"><span class="lbl">۳. نام پدر:</span> <span class="val">{{ $p->father_name ?: '' }}</span></td>
        <td style="width:25%"><span class="lbl">۴. ملیت:</span> <span class="val">ایرانی</span></td>
      </tr>
      <tr>
        <td><span class="lbl">۵. تاریخ تولد:</span> <span class="val digits">{{ $j('birth_date') }}</span></td>
        <td><span class="lbl">۶. شماره شناسنامه:</span> <span class="val digits">{{ $p->id_number ?: '' }}</span></td>
        <td><span class="lbl">۷. جنسیت:</span>
          <span class="chk">{{ $p->gender === 'male' ? '✔' : '' }}</span> مرد
          <span class="chk">{{ $p->gender === 'female' ? '✔' : '' }}</span> زن
        </td>
        <td><span class="lbl">۸. شماره ملی:</span> <span class="val digits">{{ $p->national_code }}</span></td>
      </tr>
      <tr>
        <td><span class="lbl">۹. سریال شناسنامه:</span> <span class="val digits">{{ $p->id_serial ?: '' }}</span></td>
        <td><span class="lbl">۱۰. محل صدور:</span> <span class="val">{{ $p->issue_place ?: '' }}</span></td>
        <td><span class="lbl">۱۱. وضعیت تاهل:</span> <span class="val">{{ \App\Models\Personnel::maritalLabel($p->marital_status) }}</span></td>
        <td><span class="lbl">۱۲. محل تولد:</span> <span class="val">{{ $p->birth_place ?: '' }}</span></td>
      </tr>
      <tr>
        <td colspan="2"><span class="lbl">۱۳. کشور محل تولد:</span> <span class="val">ایران</span></td>
        <td colspan="2"><span class="lbl">وضعیت نظام وظیفه:</span> <span class="val">{{ $p->military_status ?: '—' }}</span></td>
      </tr>
    </table>
  </div>

  {{-- ═══ ج) اطلاعات تکمیلی ═══ --}}
  <div class="sec">
    <div class="sec-title">ج — اطلاعات تکمیلی</div>
    <table class="grid">
      <tr>
        <td style="width:33%"><span class="lbl">۱۴. تحصیلات:</span> <span class="val">{{ $p->education ?: '' }}</span></td>
        <td style="width:34%"><span class="lbl">۱۵. رشته تحصیلی:</span> <span class="val"></span></td>
        <td style="width:33%"><span class="lbl">۱۹. تلفن همراه:</span> <span class="val digits">{{ $p->phone ?: '' }}</span></td>
      </tr>
      <tr>
        <td colspan="3"><span class="lbl">۱۶. نشانی محل سکونت:</span> <span class="val">{{ $p->address ?: '' }}</span></td>
      </tr>
      <tr>
        <td><span class="lbl">۱۷. کد پستی ۱۰ رقمی:</span> <span class="val digits"></span></td>
        <td><span class="lbl">۲۱. شماره حساب بانکی:</span> <span class="val digits">{{ $p->bank_account ?: '' }}</span></td>
        <td><span class="lbl">۲۲. نام بانک:</span> <span class="val">{{ $p->bank_name ?: '' }}</span></td>
      </tr>
    </table>
  </div>

  {{-- ═══ ز) مشخصات کارگاه محل اشتغال ═══ --}}
  <div class="sec">
    <div class="sec-title">ز — مشخصات کارگاه محل اشتغال (بیمه‌شدگان عادی) — تکمیل توسط کارفرما</div>
    <table class="grid">
      <tr>
        <td style="width:33%"><span class="lbl">۳۰. شماره کارگاه:</span> <span class="val digits">{{ $ws['ins_workshop_code'] }}</span></td>
        <td style="width:34%"><span class="lbl">۳۱. نام کارگاه:</span> <span class="val">{{ $ws['ins_workshop_name'] }}</span></td>
        <td style="width:33%"><span class="lbl">۳۲. نام کارفرما:</span> <span class="val">{{ $ws['ins_employer_name'] }}</span></td>
      </tr>
      <tr>
        <td colspan="2"><span class="lbl">۳۳. نشانی کارگاه:</span> <span class="val">{{ $ws['ins_workshop_address'] }}</span></td>
        <td><span class="lbl">۳۴. تلفن:</span> <span class="val digits">{{ $ws['ins_workshop_phone'] }}</span></td>
      </tr>
      <tr>
        <td><span class="lbl">۳۵. تاریخ استخدام:</span> <span class="val digits">{{ $j('hire_date') }}</span></td>
        <td><span class="lbl">۳۶. عنوان شغل:</span> <span class="val">{{ $p->jobTitle->name ?? '' }}</span></td>
        <td><span class="lbl">واحد سازمانی:</span> <span class="val">{{ $p->department->name ?? '' }}</span></td>
      </tr>
    </table>
  </div>

  {{-- ═══ و) درخواست نامنویسی — امضاها ═══ --}}
  <div class="sec" style="border:none;margin-bottom:2mm">
    <div class="sec-title" style="border:1.2px solid #111">و — درخواست نامنویسی (بیمه‌شده اصلی)</div>
    <div style="font-size:10px;padding:1.8mm 1mm;line-height:1.9">
      اینجانب <strong>{{ $p->full_name }}</strong> با شماره ملی <strong class="digits">{{ $p->national_code }}</strong>
      صحت اطلاعات مندرج در این پرسشنامه را تایید و درخواست نامنویسی و اختصاص شماره بیمه تامین اجتماعی را دارم.
    </div>
    <table class="sig-table">
      <tr>
        <td>
          امضای بیمه‌شده
          @if($digital && $p->signature_image)
            <img class="sig" src="{{ \App\Services\Media::url($p->signature_image) }}" alt="امضا">
            <div style="font-size:8px;font-weight:400;color:#555;position:absolute;bottom:1.5mm;right:0;left:0">{{ $p->full_name }} — {{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</div>
          @endif
        </td>
        <td>
          اثر انگشت بیمه‌شده
          @if($digital && $p->fingerprint_image)
            <img class="sig" src="{{ \App\Services\Media::url($p->fingerprint_image) }}" alt="اثر انگشت" style="max-height:18mm">
          @endif
        </td>
        <td>
          مهر و امضای کارفرما
          @if($digital && $ws['stamp_path'])
            <img class="stamp" src="{{ \App\Services\Media::url($ws['stamp_path']) }}" alt="مهر کارفرما">
            <div style="font-size:8px;font-weight:400;color:#555;position:absolute;bottom:1.5mm;right:0;left:0">{{ $ws['ins_employer_name'] }} — {{ $ws['ins_workshop_name'] }}</div>
          @endif
        </td>
      </tr>
    </table>
  </div>

  <div class="note">
    ⚖ <strong>توجه (الزام سازمان تامین اجتماعی):</strong> این فرم باید خوانا و بدون قلم‌خوردگی تکمیل و حاوی <strong>امضاء و اثر انگشت بیمه‌شده</strong> باشد و کارفرما ضمن تکمیل بخش «ز»، آن را <strong>امضاء و ممهور به مهر</strong> نماید؛ در غیر این صورت درخواست رسیدگی نمی‌شود.
    مدارک پیوست: تصویر صفحات شناسنامه + کارت ملی (پشت و رو) + عکس پرسنلی ۳×۴.
    {{ $digital ? 'این نسخه به‌صورت دیجیتال با عکس، امضا، اثر انگشت و مهر ثبت‌شده در سامانه CRM تولید شده و برای بارگذاری در سامانه نامنویسی غیرحضوری کارفرما (eservices.tamin.ir) آماده است.' : 'این نسخه «خام» است — پس از چاپ، توسط بیمه‌شده و کارفرما به‌صورت دستی تکمیل، امضا و ممهور شود.' }}
  </div>
</div></div>
</body>
</html>
