<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>اعلام خاتمه همکاری (بیمه بیکاری) — {{ $settlement->personnel->full_name }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:22mm 20mm; font-size:14px; line-height:2.4; }
  .head { display:flex; justify-content:space-between; align-items:center; border-bottom:2.5px solid #1e3a5f; padding-bottom:4mm; margin-bottom:8mm; }
  .head h1 { font-size:16px; color:#1e3a5f; }
  h2 { text-align:center; font-size:16px; color:#1e3a5f; margin:6mm 0 8mm; }
  table { width:100%; border-collapse:collapse; margin:6mm 0; }
  td, th { border:1px solid #94a3b8; padding:3mm 4mm; text-align:right; font-size:13px; }
  th { background:#eef4fb; color:#1e3a5f; width:32%; }
  .toolbar { text-align:center; padding:10px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  .warnbox { background:#fff7ed; border:1.5px solid #fdba74; border-radius:8px; padding:4mm; font-size:12.5px; margin:6mm 0; }
  .sign { margin-top:16mm; display:flex; justify-content:space-between; }
  .sign div { text-align:center; font-size:13px; color:#334155; }
  .law { font-size:11px; color:#64748b; margin-top:8mm; border-top:1px dashed #cbd5e1; padding-top:3mm; }
  @media print { body { background:#fff; } .toolbar { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ اعلام خاتمه همکاری</button></div>
<div class="sheet">
  <div class="head">
    <div style="display:flex;gap:5mm;align-items:center">
      @if(\App\Services\Branding::get('print_show_logo') === '1')
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="" style="width:16mm;height:16mm;object-fit:contain">
      @endif
      <div>
        <h1>{{ \App\Services\Branding::get('company_name') }} {{ \App\Services\Branding::get('company_type') }}</h1>
        <div style="font-size:11px;color:#475569">{{ \App\Services\Branding::get('company_address_factory') }}</div>
      </div>
    </div>
    <div style="text-align:left;font-size:12px">
      <div>شماره: ب/{{ $settlement->number }}</div>
      <div>تاریخ: {{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</div>
    </div>
  </div>

  <h2>اعلام خاتمه همکاری — جهت ارائه به اداره تعاون، کار و رفاه اجتماعی<br>(درخواست برقراری مقرری بیمه بیکاری)</h2>

  <p><strong>اداره محترم تعاون، کار و رفاه اجتماعی شهرستان .......................</strong></p>

  <p>با سلام، بدینوسیله اعلام می‌گردد همکاری {{ $settlement->personnel->gender === 'female' ? 'خانم' : 'آقای' }}
    <strong>{{ $settlement->personnel->full_name }}</strong> به شماره ملی <strong>{{ $settlement->personnel->national_code }}</strong>
    و شماره بیمه <strong>{{ $settlement->personnel->insurance_number ?: '—' }}</strong>
    با این شرکت از تاریخ <strong>{{ $settlement->period_end }}</strong> خاتمه یافته است.</p>

  <table>
    <tr><th>سمت</th><td>{{ $settlement->personnel->jobTitle->name ?? '—' }}</td></tr>
    <tr><th>دوره اشتغال</th><td>{{ $settlement->period_start }} لغایت {{ $settlement->period_end }}</td></tr>
    <tr><th>نوع خاتمه همکاری</th><td>
      {{ ['resigned' => 'استعفا / ترک کار (ارادی)', 'fired' => 'خاتمه از سوی کارفرما (غیرارادی)', 'retired' => 'بازنشستگی', 'contract_end' => 'پایان مدت قرارداد (غیرارادی)'][$settlement->personnel->termination_type] ?? '.......................... (توسط کارفرما تکمیل شود)' }}
    </td></tr>
    <tr><th>علت خاتمه</th><td>{{ $settlement->personnel->termination_reason ?: '—' }}</td></tr>
  </table>

  <div class="warnbox">
    ⏰ <strong>اطلاعیه مهم برای همکار سابق:</strong> طبق قانون بیمه بیکاری (مصوب ۱۳۶۹)، در صورت بیکاری <strong>غیرارادی</strong>
    (خاتمه قرارداد یا اخراج غیرارادی)، حداکثر ظرف <strong>۳۰ روز از تاریخ بیکاری</strong> با در دست داشتن این معرفی‌نامه و مدارک شناسایی به
    اداره تعاون، کار و رفاه اجتماعی محل مراجعه نمایید تا در صورت احراز شرایط (حداقل ۶ ماه سابقه پرداخت حق بیمه)، مقرری بیمه بیکاری شما برقرار شود.
    مراجعه پس از ۳۰ روز فقط با عذر موجه قابل بررسی است. استعفا و ترک کار ارادی مشمول بیمه بیکاری نیست.
  </div>

  <div class="sign">
    <div>مهر و امضای کارفرما<br><br><br>____________________</div>
    <div>امضای کارگر (رویت اطلاعیه)<br><br><br>____________________</div>
  </div>

  <div class="law">⚖ مستند قانونی: قانون بیمه بیکاری مصوب ۱۳۶۹ (مواد ۲، ۴ و ۶) و آیین‌نامه اجرایی آن.</div>
</div>
</body>
</html>
