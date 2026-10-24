<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>توافق‌نامه عدم ادعا — {{ $s->number }} — {{ $s->personnel->full_name }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:18mm 16mm; font-size:13px; line-height:2.4; }
  h1 { font-size:17px; text-align:center; color:#1e3a5f; border-bottom:2px solid #c9a227; padding-bottom:6mm; margin-bottom:8mm; }
  .meta { display:flex; justify-content:space-between; font-size:12px; color:#475569; margin-bottom:6mm; }
  .body-text { text-align:justify; }
  .amount-box { background:#f8fafc; border:1.5px solid #1e3a5f; border-radius:8px; padding:5mm; margin:6mm 0; text-align:center; font-weight:800; font-size:14px; }
  .sig { display:flex; justify-content:space-between; margin-top:18mm; text-align:center; font-size:12px; }
  .sig > div { width:44%; border-top:1px dashed #94a3b8; padding-top:4mm; }
  .toolbar { text-align:center; padding:10px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  .note { font-size:11px; color:#64748b; margin-top:6mm; border-top:1px solid #e2e8f0; padding-top:3mm; }
  @media print { body { background:#fff; } .toolbar { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
<div class="toolbar">
  <button onclick="window.print()">🖨 چاپ توافق‌نامه عدم ادعا</button>
  <a href="{{ route('settlements.print', $s) }}" style="margin-inline-start:10px;font-size:13px">← رسید تسویه حساب (برگه اول)</a>
</div>

<div class="sheet">
  <h1>📜 توافق‌نامه تسویه حساب و اقرار به عدم ادعا (ماده ۲۴ قانون کار)</h1>
  <div class="meta">
    <span>شماره تسویه: <b>{{ $s->number }}</b></span>
    <span>تاریخ: <b>{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</b></span>
  </div>

  <div class="body-text">
    اینجانب <b>{{ $s->personnel->full_name }}</b>
    فرزند {{ $s->personnel->father_name ?: '—' }}،
    به شماره ملی <b>{{ $s->personnel->national_code }}</b>،
    شاغل در سمت «{{ $s->personnel->jobTitle->name ?? '—' }}»
    واحد «{{ $s->personnel->department->name ?? '—' }}»
    که از تاریخ <b>{{ $s->period_start }}</b> تا <b>{{ $s->period_end }}</b>
    در خدمت کارفرمای محترم ({{ $s->employer_name }} — شرکت فن آوران دریا) بوده‌ام، با امضای این توافق‌نامه اقرار می‌نمایم:
  </div>

  <div class="amount-box">
    خالص دریافتی تسویه: {{ number_format((float) $s->net_amount) }} ریال
    <div style="font-weight:400;font-size:11.5px;color:#475569;margin-top:2mm">
      (مطالبات {{ number_format((float) $s->total_claims) }} ریال − کسورات {{ number_format((float) $s->total_deductions) }} ریال —
      شامل عیدی، حق سنوات پایان کار، بازخرید مانده مرخصی ماده ۷۱ و تسویه وام/مساعده طبق ریز پیوست)
    </div>
  </div>

  <div class="body-text">{{ $s->statement }}</div>

  <div class="body-text" style="margin-top:4mm">
    ریز کامل اقلام در «رسید تسویه حساب» شماره {{ $s->number }} (برگه اول این مجموعه) درج و به رویت و تایید اینجانب رسیده است.
    این توافق‌نامه در دو نسخه واحد‌الاعتبار تنظیم و یک نسخه به اینجانب تحویل گردید.
  </div>

  <div class="sig">
    <div>
      امضا و اثر انگشت کارگر<br>
      <b>{{ $s->personnel->full_name }}</b><br>
      تاریخ: ______ / ______ / ۱۴____
    </div>
    <div>
      امضا و مهر کارفرما<br>
      <b>{{ $s->employer_name }}</b><br>
      تاریخ: ______ / ______ / ۱۴____
    </div>
  </div>

  <div class="note">
    ⚖ یادآوری قانونی: این توافق‌نامه صرفاً ناظر به اقلام مندرج در رسید تسویه است و به موجب آرای وحدت رویه، نافی حقوق غیرقابل اسقاط کارگر
    (از جمله حق بیمه معوقه تامین اجتماعی) نیست. سقف بازخرید مرخصی در حالت اشتغال ۹ روز (م۶۶) و در قطع همکاری، کل مانده (م۷۱) است.
  </div>
</div>
</body>
</html>
