<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>فرم استعفا / اعلام ترک کار — {{ $person->full_name }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:20mm 18mm; font-size:13.5px; line-height:2.4; }
  .head { display:flex; justify-content:space-between; align-items:center; border-bottom:2.5px solid #1e3a5f; padding-bottom:4mm; margin-bottom:7mm; }
  .head h1 { font-size:15px; color:#1e3a5f; }
  h2 { text-align:center; font-size:16px; color:#1e3a5f; margin:5mm 0 8mm; }
  table { width:100%; border-collapse:collapse; margin:5mm 0; }
  td, th { border:1px solid #94a3b8; padding:2.5mm 3.5mm; text-align:right; font-size:12.5px; }
  th { background:#eef4fb; color:#1e3a5f; width:28%; }
  .toolbar { text-align:center; padding:10px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  .dots { border-bottom:1px dotted #94a3b8; display:inline-block; min-width:120px; }
  .sign { margin-top:12mm; display:flex; justify-content:space-between; }
  .sign div { text-align:center; font-size:12.5px; color:#334155; }
  .law { font-size:10.5px; color:#64748b; margin-top:8mm; border-top:1px dashed #cbd5e1; padding-top:3mm; }
  .warnbox { background:#fff7ed; border:1.5px solid #fdba74; border-radius:8px; padding:3.5mm; font-size:11.5px; margin:5mm 0; }
  @media print { body { background:#fff; } .toolbar { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ فرم استعفا / ترک کار</button></div>
<div class="sheet">
  <div class="head">
    <div style="display:flex;gap:5mm;align-items:center">
      @if(\App\Services\Branding::get('print_show_logo') === '1')
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="" style="width:15mm;height:15mm;object-fit:contain">
      @endif
      <div><h1>{{ \App\Services\Branding::get('company_name') }} {{ \App\Services\Branding::get('company_type') }}</h1>
      <div style="font-size:10.5px;color:#475569">{{ \App\Services\Branding::get('company_address_factory') }}</div></div>
    </div>
    <div style="text-align:left;font-size:12px">
      <div>شماره: ا/{{ $person->code }}/{{ \Morilog\Jalali\Jalalian::now()->getYear() }}</div>
      <div>تاریخ: {{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</div>
    </div>
  </div>

  <h2>فرم استعفا / اعلام خاتمه همکاری</h2>

  <table>
    <tr><th>نام و نام خانوادگی</th><td>{{ $person->full_name }}</td></tr>
    <tr><th>کد پرسنلی / کد ملی</th><td>{{ $person->code }} / {{ $person->national_code }}</td></tr>
    <tr><th>سمت / واحد</th><td>{{ $person->jobTitle->name ?? '—' }} — {{ $person->department->name ?? '—' }}</td></tr>
    <tr><th>تاریخ استخدام</th><td>{{ $person->jdate('hire_date') ?? '—' }}</td></tr>
    <tr><th>نوع خاتمه</th><td>{{ ['resigned' => 'استعفا / ترک کار', 'fired' => 'خاتمه از سوی کارفرما', 'retired' => 'بازنشستگی', 'contract_end' => 'پایان مدت قرارداد'][$person->termination_type] ?? 'استعفا' }}</td></tr>
    <tr><th>تاریخ خاتمه همکاری</th><td>{{ $person->jdate('termination_date') ?? '..................' }}</td></tr>
    <tr><th>علت (به شرح پرسنل)</th><td>{{ $person->termination_reason ?: '.................................................................' }}</td></tr>
  </table>

  <p><strong>مدیریت محترم {{ \App\Services\Branding::get('company_name') }}</strong></p>
  <p>با سلام و احترام؛ اینجانب <strong>{{ $person->full_name }}</strong> بدینوسیله
    {{ $person->termination_type === 'resigned' || !$person->termination_type ? 'استعفای خود از سمت فوق را اعلام می‌دارم' : 'خاتمه همکاری خود را اعلام می‌دارم' }}
    و متعهد می‌شوم کلیه اموال، اسناد، ابزار کار و اطلاعات شرکت را که در اختیار دارم، حداکثر تا تاریخ خاتمه به نماینده کارفرما تحویل دهم.</p>

  <div class="warnbox">
    ⚖ <strong>یادآوری ماده ۲۱ قانون کار (تبصره استعفا):</strong> کارگری که استعفا می‌کند موظف است <strong>یک ماه</strong> به کار خود ادامه داده و بدواً استعفای خود را کتباً به کارفرما اطلاع دهد؛ و در صورتی که حداکثر ظرف مدت ۱۵ روز انصراف خود را کتباً اعلام نماید، استعفای وی منتفی تلقی می‌شود.
    تاریخ اعلام کتبی استعفا: <span class="dots"></span>
  </div>

  <p style="font-size:12px">وضعیت تحویل: اموال و ابزار <span class="dots" style="min-width:60px"></span> | کارت/تجهیزات <span class="dots" style="min-width:60px"></span> | تسویه انبار <span class="dots" style="min-width:60px"></span></p>

  <div class="sign">
    <div>امضا و اثر انگشت پرسنل<br><span style="font-size:10.5px">{{ $person->full_name }}</span><br><br><br>____________________</div>
    <div>سرپرست مستقیم<br><br><br><br>____________________</div>
    <div>نیروی انسانی<br><br><br><br>____________________</div>
    <div>مدیریت<br><br><br><br>____________________</div>
  </div>

  <div class="law">پیوست‌های خاتمه همکاری: فیش تسویه حساب + گواهی کار (ماده ۱۸۷ ق.کار) + معرفی‌نامه بیمه بیکاری (در خاتمه غیرارادی — مهلت ۳۰ روز مراجعه به اداره کار). این فرم در پرونده پرسنلی بایگانی می‌شود.</div>
</div>
</body>
</html>
