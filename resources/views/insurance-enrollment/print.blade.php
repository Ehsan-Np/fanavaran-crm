<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>پرسشنامه شناسائی و نامنویسی متمرکز — {{ $p->full_name }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; font-size:10.5px; color:#111; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:8mm 10mm; page-break-after:always; }
  .sheet:last-of-type { page-break-after:auto; }
  .outer { border:2.2px solid #111; padding:3mm; min-height:279mm; position:relative; }
  .inner { border:.5mm solid #111; min-height:273mm; display:flex; flex-direction:column; }

  /* سربرگ صفحه اول */
  .fh { display:flex; align-items:flex-start; gap:3mm; padding:3mm 3mm 2mm; }
  .fh .logo { width:20mm; text-align:center; font-size:8px; }
  .fh .logo img { width:16mm; height:16mm; object-fit:contain; }
  .fh .titlebox { flex:1; text-align:center; }
  .fh .titlebox .t { display:inline-block; border:1.2px solid #111; border-radius:2mm; padding:1.6mm 8mm; font-size:12.5px; font-weight:800; }
  .photo { width:24mm; height:30mm; border:1.1px solid #111; display:flex; align-items:center; justify-content:center; font-size:8.5px; color:#555; overflow:hidden; flex-shrink:0; }
  .photo img { width:100%; height:100%; object-fit:cover; }

  .who { display:flex; align-items:center; gap:5mm; border:1.1px solid #111; margin:0 3mm 2mm; padding:1.6mm 3mm; font-size:10.5px; font-weight:700; }
  .cb { display:inline-block; width:3.6mm; height:3.6mm; border:1.1px solid #111; vertical-align:middle; margin-left:1.2mm; text-align:center; line-height:3.3mm; font-size:9px; font-weight:900; }

  .sec { background:#e7efdc; border-top:1.1px solid #111; border-bottom:1.1px solid #111; text-align:center; font-weight:800; font-size:11px; padding:1.2mm 0; }
  table.g { width:100%; border-collapse:collapse; }
  table.g td { border:.35mm solid #444; padding:1.4mm 2mm; font-size:10px; vertical-align:middle; }
  table.g td.lb { font-weight:700; white-space:nowrap; background:#fbfbf7; }

  /* خانه‌های حرف‌به‌حرف */
  .bxrow { display:inline-flex; flex-direction:row; gap:.6mm; direction:rtl; }
  .bxrow.ltr { direction:ltr; }
  .bx { display:inline-flex; align-items:center; justify-content:center; width:5.6mm; height:6.4mm; border:.35mm solid #111; font-size:10.5px; font-weight:700; background:#fff; }
  .bx i { font-style:normal; color:#111; font-weight:400; }

  .sig-cell { height:24mm; vertical-align:top !important; font-weight:700; text-align:center; position:relative; }
  .sig-cell img.sig { max-width:32mm; max-height:15mm; object-fit:contain; display:block; margin:1.5mm auto 0; }
  .sig-cell img.stamp { max-width:26mm; max-height:17mm; object-fit:contain; display:block; margin:1mm auto 0; opacity:.92; }
  .side-label { position:absolute; left:-3mm; top:0; bottom:0; width:6mm; writing-mode:vertical-rl; transform:rotate(180deg); text-align:center; font-size:9px; font-weight:800; border-right:.35mm solid #444; background:#fbfbf7; }

  .pageno { text-align:right; font-size:9px; padding:1mm 3mm; }
  .warn { background:#fff5f5; border:2px solid #dc2626; color:#991b1b; border-radius:8px; padding:10px 14px; max-width:210mm; margin:8px auto; font-size:12.5px; line-height:2; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body{background:#fff} .toolbar,.warn{display:none} .sheet{margin:0} }
</style>
</head>
<body>
@php
  use App\Http\Controllers\InsuranceEnrollmentController as IE;
  $digital = $mode === 'digital';
  $j = fn($f) => $p->jdate($f) ?: '';
  $bd = $j('birth_date'); // Y/m/d
  [$bY, $bM, $bD] = $bd ? array_pad(explode('/', $bd), 3, '') : ['', '', ''];
  $c1 = $p->contact1_json ? (json_decode($p->contact1_json, true) ?: []) : [];
  $c2 = $p->contact2_json ? (json_decode($p->contact2_json, true) ?: []) : [];
  $past = $p->past_insurance_json ? (json_decode($p->past_insurance_json, true) ?: []) : [];
  $chk = fn($cond) => '<span class="cb">' . ($cond ? '✗' : '') . '</span>';
  $dis = $p->special_disease ?: 'none';
@endphp

@if($digital && count($missing))
<div class="warn">
  ⚠ <strong>برای چاپ دیجیتالِ کامل، این ارکان هنوز ثبت نشده‌اند:</strong>
  <ul style="padding-right:20px">@foreach($missing as $m)<li>{{ $m }}</li>@endforeach</ul>
</div>
@endif

<div class="toolbar">
  <button onclick="window.print()">🖨 چاپ فرم نامنویسی — {{ $digital ? 'دیجیتال (عکس/امضا/اثرانگشت/مهر)' : 'خام (تکمیل و امضای دستی)' }}</button>
  <span style="font-size:12px;color:#475569"> — ۲ برگ A4 عمودی، Margins = None، Scale = 100%</span>
</div>

{{-- ═══════════════════════ صفحه اول ═══════════════════════ --}}
<div class="sheet"><div class="outer">
  <div style="text-align:right;font-size:10px;font-weight:700;margin-bottom:1mm">« پیوست شماره یک»</div>
  <div class="inner">

    <div class="fh">
      <div class="photo">
        @if($digital && $p->photo_path)<img src="{{ \App\Services\Media::url($p->photo_path) }}" alt="عکس">@else عکس @endif
      </div>
      <div class="titlebox">
        <div class="t">پرسشنامه شناسائی و نامنویسی متمرکز مخاطبان</div>
      </div>
      <div class="logo">
        <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="">
      </div>
    </div>

    <div class="who">
      <span>نوع مخاطب :</span>
      <span>{!! $chk(true) !!} بیمه شده اصلی</span>
      <span>{!! $chk(false) !!} بیمه شده تبعی</span>
      <span>{!! $chk(false) !!} کارفرمای حقیقی</span>
    </div>

    {{-- ═══ اطلاعات هویتی ═══ --}}
    <div class="sec">اطلاعات هویتی</div>
    <table class="g">
      <tr>
        <td class="lb" style="width:12%">نام :</td>
        <td style="width:38%">{!! IE::boxes($p->first_name, 8) !!}</td>
        <td class="lb" style="width:14%">نام خانوادگی :</td>
        <td>{!! IE::boxes($p->last_name, 12) !!}</td>
      </tr>
      <tr>
        <td class="lb">نام پدر :</td>
        <td>{!! IE::boxes($p->father_name, 8) !!}</td>
        <td class="lb">ملیت :</td>
        <td>
          {!! $chk(true) !!} ایرانی &nbsp; {!! $chk(false) !!} غیر ایرانی
          &nbsp;&nbsp; <strong>دین :</strong> {{ $p->religion ?: 'اسلام' }}
          &nbsp;&nbsp; <strong>مذهب :</strong> {{ $p->religion_branch ?: '—' }}
        </td>
      </tr>
      <tr>
        <td class="lb">جنسیت :</td>
        <td>{!! $chk($p->gender === 'male') !!} مرد &nbsp; {!! $chk($p->gender === 'female') !!} زن</td>
        <td class="lb">نسبت :</td>
        <td>— &nbsp;&nbsp; <strong>وضعیت تاهل :</strong> {{ \App\Models\Personnel::maritalLabel($p->marital_status) }}</td>
      </tr>
      <tr>
        <td class="lb">شماره ملی :</td>
        <td>{!! IE::boxes($p->national_code, 10, true) !!}</td>
        <td class="lb">شماره شناسنامه / گذرنامه :</td>
        <td>{!! IE::boxes($p->id_number, 10, true) !!}</td>
      </tr>
      <tr>
        <td class="lb">تاریخ تولد :</td>
        <td>
          <span style="font-size:9px">روز</span> {!! IE::boxes($bD, 2, true) !!}
          &nbsp;<span style="font-size:9px">مـاه</span> {!! IE::boxes($bM, 2, true) !!}
          &nbsp;<span style="font-size:9px">سال</span> {!! IE::boxes($bY, 4, true) !!}
        </td>
        <td class="lb">سری و سریال شناسنامه :</td>
        <td>
          {!! IE::boxes($p->id_serial, 8, true) !!}
          &nbsp;&nbsp;<strong style="font-size:9.5px">وضعیت نظام وظیفه :</strong>
          {!! $chk(in_array($p->military_status, ['پایان خدمت','انجام خدمت'])) !!} انجام خدمت
          {!! $chk($p->military_status === 'معاف' || str_contains((string)$p->military_status, 'معاف')) !!} معاف
          {!! $chk($p->military_status && !in_array($p->military_status, ['پایان خدمت','انجام خدمت']) && !str_contains((string)$p->military_status, 'معاف')) !!} عدم انجام خدمت
        </td>
      </tr>
      <tr>
        <td class="lb">کشور محل تولد :</td>
        <td>{{ $p->birth_country ?: 'ایران' }}</td>
        <td class="lb">شهر محل تولد :</td>
        <td>
          {{ $p->birth_place ?: '—' }}
          &nbsp;&nbsp;<strong>محل صدور :</strong> {{ $p->issue_place ?: '—' }}
          &nbsp;&nbsp;<strong>بخش صدور :</strong> {{ $p->issue_district ?: '—' }}
          &nbsp;&nbsp;<strong>گروه خونی :</strong> {{ $p->blood_type ?: '—' }}
        </td>
      </tr>
    </table>

    {{-- ═══ نشانی محل سکونت ═══ --}}
    <div class="sec">نشانی محل سکونت مخاطب</div>
    <table class="g">
      <tr>
        <td class="lb" style="width:10%">استان :</td>
        <td style="width:18%">{{ $p->province ?: '—' }}</td>
        <td class="lb" style="width:8%">شهر :</td>
        <td style="width:18%">{{ $p->city ?: '—' }}</td>
        <td class="lb" style="width:11%">کد پستی :</td>
        <td style="width:22%">{!! IE::boxes($p->postal_code, 10, true) !!}</td>
        <td class="lb">تاریخ شروع سکونت :</td>
        <td style="direction:ltr;text-align:center">{{ $p->residence_since ?: '__ / __ / ____' }}</td>
      </tr>
      <tr>
        <td class="lb">نشانی :</td>
        <td colspan="7">{{ $p->address ?: '—' }}</td>
      </tr>
      <tr>
        <td class="lb">کد شهر :</td>
        <td style="direction:ltr;text-align:center">{{ $p->city_code ?: '—' }}</td>
        <td class="lb" colspan="1" style="white-space:normal">تلفن ثابت :</td>
        <td style="direction:ltr;text-align:center">{{ $p->landline ?: '—' }}</td>
        <td class="lb">تلفن همراه :</td>
        <td style="direction:ltr;text-align:center">{{ $p->phone ?: '—' }}</td>
        <td class="lb">نشانی الکترونیکی :</td>
        <td style="direction:ltr;text-align:center">{{ $p->email ?: '—' }}</td>
      </tr>
    </table>

    {{-- ═══ اطلاعات تحصیلی ═══ --}}
    <div class="sec">اطلاعات تحصیلی</div>
    <table class="g">
      <tr>
        <td class="lb" style="width:18%">آخرین مقطع تحصیلی :</td>
        <td style="width:30%">{{ $p->education ?: '—' }}</td>
        <td class="lb" style="width:15%">سال اخذ مدرک :</td>
        <td style="width:15%;direction:ltr;text-align:center">{{ $p->education_year ?: '—' }}</td>
        <td class="lb" style="width:12%">رشته تحصیلی :</td>
        <td>{{ $p->education_field ?: '—' }}</td>
      </tr>
    </table>

    {{-- ═══ آشنایان ═══ --}}
    <div class="sec">اطلاعات آشنایان مخاطب</div>
    <table class="g">
      <tr>
        <td class="lb" rowspan="2" style="width:7%;text-align:center">آشنای<br>اول</td>
        <td class="lb" style="width:7%">نام :</td><td style="width:16%">{{ $c1['name'] ?? '—' }}</td>
        <td class="lb" style="width:12%">نام خانوادگی :</td><td style="width:18%">{{ $c1['family'] ?? '—' }}</td>
        <td class="lb" style="width:10%">شماره ملی :</td><td style="width:15%;direction:ltr;text-align:center">{{ $c1['national'] ?? '—' }}</td>
        <td class="lb" style="width:9%">تلفن ثابت :</td><td style="direction:ltr;text-align:center">{{ $c1['phone'] ?? '—' }}</td>
      </tr>
      <tr>
        <td class="lb">تلفن همراه :</td><td style="direction:ltr;text-align:center">{{ $c1['mobile'] ?? '—' }}</td>
        <td class="lb">شماره بیمه :</td><td style="direction:ltr;text-align:center">{{ $c1['ins_no'] ?? '—' }}</td>
        <td class="lb">نشانی :</td><td colspan="3">{{ $c1['address'] ?? '—' }}</td>
      </tr>
      <tr>
        <td class="lb" rowspan="2" style="text-align:center">آشنای<br>دوم</td>
        <td class="lb">نام :</td><td>{{ $c2['name'] ?? '—' }}</td>
        <td class="lb">نام خانوادگی :</td><td>{{ $c2['family'] ?? '—' }}</td>
        <td class="lb">شماره ملی :</td><td style="direction:ltr;text-align:center">{{ $c2['national'] ?? '—' }}</td>
        <td class="lb">تلفن ثابت :</td><td style="direction:ltr;text-align:center">{{ $c2['phone'] ?? '—' }}</td>
      </tr>
      <tr>
        <td class="lb">تلفن همراه :</td><td style="direction:ltr;text-align:center">{{ $c2['mobile'] ?? '—' }}</td>
        <td class="lb">شماره بیمه :</td><td style="direction:ltr;text-align:center">{{ $c2['ins_no'] ?? '—' }}</td>
        <td class="lb">نشانی :</td><td colspan="3">{{ $c2['address'] ?? '—' }}</td>
      </tr>
    </table>

    {{-- ═══ اطلاعات بانکی ═══ --}}
    <div class="sec">اطلاعات بانکی مخاطب</div>
    <table class="g">
      <tr>
        <td class="lb" style="width:19%">تاریخ افتتاح حساب :</td>
        <td style="width:16%;direction:ltr;text-align:center">{{ $p->bank_open_jdate ?: '__ / __ / ____' }}</td>
        <td class="lb" style="width:13%">شماره حساب :</td>
        <td style="width:34%">{!! IE::boxes($p->bank_account, 13, true) !!}</td>
        <td class="lb" style="width:10%">نوع حساب :</td>
        <td>{{ $p->bank_account_type ?: '—' }}</td>
      </tr>
      <tr>
        <td class="lb">نام بانک :</td>
        <td>{{ $p->bank_name ?: '—' }}</td>
        <td class="lb">نام شعبه :</td>
        <td>{{ $p->bank_branch_name ?: '—' }}</td>
        <td class="lb">کد شعبه :</td>
        <td style="direction:ltr;text-align:center">{{ $p->bank_branch_code ?: '—' }}</td>
      </tr>
    </table>

    <div style="margin-top:auto" class="pageno">صفحه اول</div>
  </div>
</div></div>

{{-- ═══════════════════════ صفحه دوم ═══════════════════════ --}}
<div class="sheet"><div class="outer">
  <div class="inner">

    {{-- ═══ تاییدیه کارفرما ═══ --}}
    <div class="sec" style="border-top:none">تائیدیه کارفرما <span style="font-weight:400;font-size:9px">(این قسمت توسط کارفرما تکمیل شود)</span></div>
    <table class="g">
      <tr>
        <td class="lb" style="width:20%">تاریخ استخدام بیمه شده :</td>
        <td style="width:16%;direction:ltr;text-align:center">{{ $j('hire_date') ?: '__ / __ / ____' }}</td>
        <td class="lb" style="width:8%">شغل :</td>
        <td style="width:26%">{{ $p->jobTitle->name ?? '—' }}</td>
        <td class="lb" style="width:19%">معاینات قبل از استخدام :</td>
        <td>{!! $chk($p->pre_employment_exam === true || $p->pre_employment_exam === 1) !!} دارد &nbsp; {!! $chk($p->pre_employment_exam === false || $p->pre_employment_exam === 0) !!} ندارد</td>
      </tr>
      <tr>
        <td class="lb">نام کارفرما :</td>
        <td>{{ $ws['ins_employer_name'] }}</td>
        <td class="lb" colspan="1">شماره ملی کارفرما :</td>
        <td style="direction:ltr;text-align:center">{{ $ws['ins_employer_national'] ?? '—' }}</td>
        <td class="lb">شناسه حقوقی کارگاه :</td>
        <td style="direction:ltr;text-align:center">{{ $ws['ins_workshop_legal_id'] ?? '—' }}</td>
      </tr>
      <tr>
        <td class="lb">نام کارگاه :</td>
        <td colspan="2">{{ $ws['ins_workshop_name'] }}</td>
        <td class="lb" style="width:12%">شماره کارگاه :</td>
        <td style="direction:ltr;text-align:center">{{ $ws['ins_workshop_code'] }}</td>
        <td><strong>تلفن کارگاه :</strong> <span style="direction:ltr;display:inline-block">{{ $ws['ins_workshop_phone'] }}</span></td>
      </tr>
      <tr>
        <td class="lb">نشانی کارگاه :</td>
        <td colspan="5">{{ $ws['ins_workshop_address'] }}</td>
      </tr>
      <tr>
        <td colspan="3" class="sig-cell">
          محل امضاء کارفرما
          @if($digital && ($ws['stamp_path'] ?? ''))
            <div style="font-size:8.5px;font-weight:400;color:#555;margin-top:1mm">{{ $ws['ins_employer_name'] }} — {{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</div>
          @endif
        </td>
        <td colspan="3" class="sig-cell">
          محل درج مهر کارگاه
          @if($digital && ($ws['stamp_path'] ?? ''))
            <img class="stamp" src="{{ \App\Services\Media::url($ws['stamp_path']) }}" alt="مهر">
          @endif
        </td>
      </tr>
    </table>

    {{-- ═══ پروانه اشتغال خارجی ═══ --}}
    <div class="sec">اطلاعات پروانه اشتغال مخاطب اصلی خارجی</div>
    <table class="g">
      <tr>
        <td class="lb" style="width:14%">شماره مجوز :</td><td style="width:22%">—</td>
        <td class="lb" style="width:12%">تاریخ مجوز :</td><td style="width:16%">—</td>
        <td class="lb" style="width:12%">شروع دوره :</td><td style="width:12%">—</td>
        <td class="lb" style="width:12%">خاتمه دوره :</td><td>—</td>
      </tr>
    </table>

    {{-- ═══ بیماری خاص ═══ --}}
    <div class="sec">اطلاعات بیماری خاص</div>
    <table class="g">
      <tr>
        <td class="lb" style="width:16%">نوع بیماری خاص :</td>
        <td>
          {!! $chk($dis === 'thalassemia') !!} تالاسمی &nbsp;&nbsp;
          {!! $chk($dis === 'hemophilia') !!} هموفیلی &nbsp;&nbsp;
          {!! $chk($dis === 'renal') !!} کلیوی
          @if($dis === 'none')&nbsp;&nbsp;<span style="font-size:9px">(ندارد)</span>@endif
        </td>
        <td class="lb" style="width:22%">تاریخ شروع بیماری خاص :</td>
        <td style="width:18%;direction:ltr;text-align:center">{{ $p->special_disease_since ?: '__ / __ / ____' }}</td>
      </tr>
    </table>

    {{-- ═══ اظهارات سابقه بیمه‌ای ═══ --}}
    <div class="sec">اظهارات مخاطب درخصوص اطلاعات بیمه ای گذشته خود</div>
    <table class="g" style="text-align:center">
      <tr style="background:#fbfbf7;font-weight:700">
        <td style="width:6%">ردیف</td><td style="width:11%">نوع مخاطب<br>(اصلی/تبعی)</td>
        <td style="width:13%">شماره بیمه<br>مخاطب اصلی</td><td style="width:17%">نام کارگاه</td>
        <td style="width:11%">کد کارگاه</td><td style="width:11%">از تاریخ</td><td style="width:11%">لغایت تاریخ</td>
        <td style="width:10%">شغل</td><td style="width:10%">شعبه</td><td>استان</td>
      </tr>
      @for($i = 0; $i < 4; $i++)
      @php $row = $past[$i] ?? null; @endphp
      <tr style="height:6.5mm">
        <td>{{ $i + 1 }}</td>
        <td>{{ $row['type'] ?? '' }}</td>
        <td style="direction:ltr">{{ $row['ins_no'] ?? '' }}</td>
        <td>{{ $row['workshop'] ?? '' }}</td>
        <td style="direction:ltr">{{ $row['code'] ?? '' }}</td>
        <td style="direction:ltr">{{ $row['from'] ?? '' }}</td>
        <td style="direction:ltr">{{ $row['to'] ?? '' }}</td>
        <td>{{ $row['job'] ?? '' }}</td>
        <td>{{ $row['branch'] ?? '' }}</td>
        <td>{{ $row['province'] ?? '' }}</td>
      </tr>
      @endfor
    </table>

    {{-- ═══ تاییدیه مخاطب ═══ --}}
    <div class="sec">تائیدیه مخاطب</div>
    <table class="g">
      <tr>
        <td style="width:44%;line-height:2.2;vertical-align:top">
          اینجانب <strong>{{ $p->full_name }}</strong> در تاریخ
          <strong style="direction:ltr;display:inline-block">{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</strong>
          به شعبه <strong>{{ $ws['ins_branch_name'] ?: '.....................' }}</strong> مراجعه نموده
          و ضمن درخواست نامنویسی و دریافت شماره تامین اجتماعی، صحت اطلاعات فوق را تائید می نمایم.
        </td>
        <td class="sig-cell" style="width:28%">
          محل امضاء
          @if($digital && $p->signature_image)
            <img class="sig" src="{{ \App\Services\Media::url($p->signature_image) }}" alt="امضا">
            <div style="font-size:8px;font-weight:400;color:#555">{{ $p->full_name }}</div>
          @endif
        </td>
        <td class="sig-cell">
          محل درج اثر انگشت
          @if($digital && $p->fingerprint_image)
            <img class="sig" src="{{ \App\Services\Media::url($p->fingerprint_image) }}" alt="اثر انگشت" style="max-height:17mm">
          @endif
        </td>
      </tr>
    </table>

    {{-- ═══ بخش شعبه ═══ --}}
    <div class="sec">اطلاعات بیمه ای مخاطب و تائیدیه مسئول نامنویسی و حسابهای انفرادی <span style="font-weight:400;font-size:9px">(این قسمت توسط شعبه تکمیل شود)</span></div>
    <table class="g">
      <tr>
        <td class="lb" style="width:14%">نحوه شناسائی :</td>
        <td colspan="3">{!! $chk(true) !!} کارفرما &nbsp;&nbsp; {!! $chk(false) !!} بازرسی &nbsp;&nbsp; {!! $chk(false) !!} عقد قرارداد</td>
      </tr>
      <tr>
        <td class="lb">نوع ارتباط :</td>
        <td colspan="3">{!! $chk(true) !!} بیمه پرداز &nbsp; {!! $chk(false) !!} دریافت کننده خدمت &nbsp; {!! $chk(false) !!} تحت پوشش بیمه شده اصلی &nbsp; {!! $chk(false) !!} بازمانده</td>
      </tr>
      <tr>
        <td class="lb">نوع بیمه :</td><td style="width:30%"></td>
        <td class="lb" style="width:14%">نوع خدمت :</td><td></td>
      </tr>
      <tr>
        <td style="line-height:2.2" colspan="3">
          درخواست نامنویسی آقای / خانم <strong>{{ $p->full_name }}</strong> با توجه به اطلاعات مندرج در این پرسشنامه
          بررسی و در تاریخ ....... / ....... / .......۱ <strong>شماره تامین اجتماعی</strong> زیر به نامبرده تخصیص داده شد.
          <div style="margin-top:2mm">{!! IE::boxes($p->insurance_number, 10, true) !!}</div>
        </td>
        <td class="sig-cell" style="width:26%">مهر و امضاء<br><span style="font-size:9px;font-weight:400">مسئول نامنویسی و حسابهای انفرادی</span></td>
      </tr>
    </table>

    <div style="margin-top:auto" class="pageno">صفحه دوم</div>
  </div>
</div></div>
</body>
</html>
