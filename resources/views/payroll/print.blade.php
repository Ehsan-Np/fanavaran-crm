<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>فیش حقوقی {{ $slip->personnel->full_name }} — {{ \App\Models\Payslip::monthName($slip->month) }} {{ $slip->year }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; }
  /* ابعاد دقیق ISO A4 (210×297mm) — فیش «همیشه» تک‌صفحه:
     height ثابت + overflow:hidden؛ اسکریپت پایین در صورت سرریز محتوا،
     مقیاس داخلی را خودکار کوچک می‌کند تا همه‌چیز در یک برگ جا شود. */
  .sheet { width:210mm; height:297mm; background:#fff; margin:8px auto; padding:7mm 8mm; display:flex; flex-direction:column; font-size:10px; overflow:hidden; page-break-inside:avoid; }
  .sheet-inner { flex:1; display:flex; flex-direction:column; transform-origin:top right; }
  /* جداول از وسط نشکنند؛ در صورت طولانی‌شدن، تمیز به صفحه بعد بروند */
  table { page-break-inside:auto; }
  tr { page-break-inside:avoid; }
  .sec-title { page-break-after:avoid; }
  .head { display:flex; justify-content:space-between; align-items:center; border-bottom:2.5px solid #1e3a5f; padding-bottom:2.5mm; margin-bottom:2.5mm; }
  .head h1 { font-size:13px; color:#1e3a5f; }
  .head .co { font-size:9px; color:#475569; margin-top:1px; }
  h2 { text-align:center; font-size:12px; color:#1e3a5f; margin-bottom:2mm; }
  table { width:100%; border-collapse:collapse; }
  td, th { border:1px solid #94a3b8; padding:1mm 1.8mm; text-align:right; font-size:9px; }
  th { background:#eef4fb; color:#1e3a5f; white-space:nowrap; }
  /* اعداد: راست‌چین با ارقام جدول‌بندی‌شده — direction:rtl تا ترکیب «عدد + واژه فارسی»
     (مثل «۰ ساعت» یا «۵ روز») به‌درستی راست‌چین بماند و جابجا نشود */
  .num { direction:rtl; text-align:left; font-variant-numeric:tabular-nums; unicode-bidi:plaintext; }
  .sec-title { background:#1e3a5f; color:#fff; font-weight:800; font-size:10px; padding:1.6mm 2.5mm; margin-top:2.5mm; }
  .att-grid td, .att-grid th { padding:.8mm .5mm; text-align:center; font-size:7.6px; }
  .sign-row { display:flex; gap:5mm; margin-top:auto; padding-top:3mm; }
  .sign { flex:1; border:1px dashed #94a3b8; border-radius:4px; height:14mm; padding:1.5mm 2.5mm; font-size:8.5px; color:#475569; }
  .toolbar { text-align:center; padding:10px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body { background:#fff; } .toolbar { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
<div class="toolbar">
  <button onclick="window.print()">🖨 چاپ فیش حقوقی</button>
  <span style="font-size:12px;color:#475569"> — A4 عمودی، Margins = None، Scale = 100%</span>
  @auth
    @if(auth()->user()->hasPermission('payroll.manage'))
      @if(!($canEdit ?? false))
        <a href="{{ route('payroll.print', $slip) }}?edit=1" style="margin-right:10px;padding:8px 18px;background:#1e3a5f;color:#fff;border-radius:8px;text-decoration:none;font-size:13px">✏ ویرایش فیش در همین نما</a>
      @endif
      <a href="{{ route('payroll.show', $slip) }}" style="margin-right:6px;padding:8px 18px;background:#475569;color:#fff;border-radius:8px;text-decoration:none;font-size:13px">صفحه کامل فیش ←</a>
    @endif
  @endauth
</div>

@if($canEdit ?? false)
{{-- ═══ نوار ویرایش سریع فیش (مخصوص مسئول حسابداری) — تغییرات با محاسبه مجدد و ثبت تاریخچه اعمال می‌شود ═══ --}}
<div style="max-width:210mm;margin:0 auto 8px;background:#fffbeb;border:2px solid #c9a227;border-radius:10px;padding:12px 16px;font-family:Vazirmatn,Tahoma,sans-serif">
  <form method="POST" action="{{ route('payroll.update', $slip) }}">
    @csrf @method('PUT')
    <input type="hidden" name="back_to_print" value="1">
    <strong style="font-size:13px;color:#1e3a5f">✏ ویرایش سریع فیش {{ \App\Models\Payslip::monthName($slip->month) }} {{ $slip->year }} — {{ $slip->personnel->full_name }}</strong>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;margin-top:8px;font-size:11.5px">
      <label>پاداش تولید<input name="production_bonus" type="number" value="{{ (int)$slip->production_bonus }}" style="width:100%;padding:5px;border:1px solid #cbd5e1;border-radius:5px"></label>
      <label>پاداش<input name="reward" type="number" value="{{ (int)$slip->reward }}" style="width:100%;padding:5px;border:1px solid #cbd5e1;border-radius:5px"></label>
      <label>حق جذب<input name="attraction_allowance" type="number" value="{{ (int)$slip->attraction_allowance }}" style="width:100%;padding:5px;border:1px solid #cbd5e1;border-radius:5px"></label>
      <label>کمک‌هزینه غذا (مزایا)<input name="food_allowance" type="number" value="{{ (int)($slip->food_allowance ?? 0) }}" style="width:100%;padding:5px;border:1px solid #cbd5e1;border-radius:5px"></label>
      <label>کسر هزینه غذا<input name="food_cost" type="number" value="{{ (int)$slip->food_cost }}" style="width:100%;padding:5px;border:1px solid #cbd5e1;border-radius:5px"></label>
      <label>اجاره خوابگاه<input name="dorm_rent" type="number" value="{{ (int)$slip->dorm_rent }}" style="width:100%;padding:5px;border:1px solid #cbd5e1;border-radius:5px"></label>
      <label>بیمه تکمیلی<input name="supplementary_insurance" type="number" value="{{ (int)$slip->supplementary_insurance }}" style="width:100%;padding:5px;border:1px solid #cbd5e1;border-radius:5px"></label>
      <label>کسورات متفرقه<input name="misc_deduction" type="number" value="{{ (int)$slip->misc_deduction }}" style="width:100%;padding:5px;border:1px solid #cbd5e1;border-radius:5px"></label>
      <label>کسری کار<input name="absence_deduction" type="number" value="{{ (int)$slip->absence_deduction }}" style="width:100%;padding:5px;border:1px solid #cbd5e1;border-radius:5px"></label>
    </div>
    <div style="display:flex;gap:8px;align-items:flex-end;margin-top:8px">
      <label style="flex:1;font-size:11.5px">توضیحات فیش<input name="notes" value="{{ $slip->notes }}" style="width:100%;padding:5px;border:1px solid #cbd5e1;border-radius:5px"></label>
      <button style="padding:8px 22px;background:#c9a227;border:none;border-radius:8px;font-weight:700;font-family:inherit;cursor:pointer">💾 ذخیره و محاسبه مجدد</button>
      <a href="{{ route('payroll.print', $slip) }}" style="padding:8px 14px;background:#e2e8f0;border-radius:8px;text-decoration:none;color:#334155;font-size:12px">بستن ویرایش</a>
    </div>
    <div style="font-size:10.5px;color:#92400e;margin-top:6px">⚖ وام/مساعده از «دفتر بدهی» و پاداش گروهی از لیست حقوق مدیریت می‌شود — همه تغییرات در «🕐 تاریخچه فیش» ثبت و بلافاصله در پنل پرسنل («فیش‌های حقوقی من») نمایش داده می‌شود.</div>
  </form>
</div>
@endif

<div class="sheet">
<div class="sheet-inner" id="sheetInner">
  {{-- سربرگ --}}
  <div class="head">
    <div style="display:flex;gap:4mm;align-items:center">
      @if(\App\Services\Branding::get('print_show_logo') === '1')
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="" style="width:13mm;height:13mm;object-fit:contain">
      @endif
      <div>
        <h1>{{ \App\Services\Branding::get('company_name') }} {{ \App\Services\Branding::get('company_type') }}</h1>
        <div class="co">{{ \App\Services\Branding::get('company_slogan') }} — {{ \App\Services\Branding::get('company_address_factory') }}</div>
      </div>
    </div>
    <div style="text-align:left;font-size:9px">
      <div>فیش حقوق و دستمزد <strong>{{ \App\Models\Payslip::monthName($slip->month) }} {{ $slip->year }}</strong></div>
      <div>تاریخ صدور: {{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</div>
    </div>
  </div>

  {{-- مشخصات کامل --}}
  @php
    $hourlyRate = ((float)$slip->daily_wage + (float)$slip->seniority_base) / (44/6);
    $legalHours = \App\Services\PayrollEngine::legalMonthlyHours($slip->year, $slip->month);
  @endphp
  <table>
    <tr>
      <th>کد پرسنلی</th><td>{{ $slip->personnel->code }}</td>
      <th>نام و نام خانوادگی</th><td><strong>{{ $slip->personnel->full_name }}</strong></td>
      <th>سمت</th><td>{{ $slip->personnel->jobTitle->name ?? '—' }}</td>
      <th>واحد</th><td>{{ $slip->personnel->department->name ?? '—' }}</td>
    </tr>
    <tr>
      <th>کد ملی</th><td>{{ $slip->personnel->national_code }}</td>
      <th>شماره بیمه</th><td>{{ $slip->personnel->insurance_number ?? '—' }}</td>
      <th>وضعیت تاهل</th><td>{{ \App\Models\Personnel::maritalLabel($slip->personnel->marital_status) }}</td>
      <th>تعداد فرزند مشمول</th><td>{{ $slip->child_count }}</td>
    </tr>
    <tr>
      <th>تاریخ استخدام</th><td>{{ $slip->personnel->jdate('hire_date') ?? '—' }}</td>
      <th>بانک / شماره حساب</th><td>{{ $slip->personnel->bank_name ?? '—' }} {{ $slip->personnel->bank_account ? '— ' . $slip->personnel->bank_account : '' }}</td>
      <th>شماره شبا</th><td class="num">{{ $slip->personnel->iban ?? '—' }}</td>
      <th>نوع نوبت‌کاری</th><td>{{ $slip->shift_type ? \App\Services\PayrollEngine::shiftTypeLabel($slip->shift_type) : 'عادی (غیرنوبتی)' }}</td>
    </tr>
    <tr>
      <th>دستمزد روزانه پایه</th><td class="num">{{ number_format($slip->daily_wage) }}</td>
      <th>پایه سنوات روزانه</th><td class="num">{{ number_format($slip->seniority_base) }}</td>
      <th>نرخ هر ساعت (مزد+سنوات ÷ ۷:۲۰)</th><td class="num">{{ number_format(round($hourlyRate)) }}</td>
      <th>ساعت موظفی قانونی ماه</th><td class="num">{{ $legalHours }} ساعت</td>
    </tr>
    <tr>
      <th>کارکرد (روز)</th><td>{{ $slip->work_days }}</td>
      <th>ساعات عادی کارکرد</th><td class="num">{{ $slip->normal_hours ?: '۰' }} ساعت</td>
      <th>مبنای محاسبه مزد</th><td>{{ ($slip->wage_basis ?? 'hours') === 'hours' ? 'ساعات واقعی ورود/خروج' : 'ماهانه (روزهای ماه)' }}</td>
      <th>وضعیت فیش</th><td>{{ ['draft' => 'پیش‌نویس', 'final' => 'نهایی', 'paid' => 'پرداخت‌شده'][$slip->status] ?? $slip->status }}{{ $slip->physical_signed ? ' — امضا شده ' . $slip->physical_signed_at : '' }}</td>
    </tr>
  </table>

  {{-- حقوق و مزایا / کسورات --}}
  <div style="display:flex;gap:3mm;margin-top:2.5mm">
    <div style="flex:1">
      <div class="sec-title" style="margin-top:0">حقوق و مزایا (ریال) — همه اقلام</div>
      <table>
        <tr><th style="width:44%">شرح</th><th style="width:24%">تعداد / مبنا</th><th>مبلغ (ریال)</th></tr>
        @foreach([
          ['دستمزد ماهیانه', ($slip->wage_basis ?? 'hours') === 'hours' ? ($slip->normal_hours . ' ساعت + تعطیلات/مرخصی با مزد') : ($slip->work_days . ' روز × ' . number_format((float)$slip->daily_wage + (float)$slip->seniority_base)), $slip->monthly_wage],
          ['حق مسکن (مصوبه شورای‌عالی کار)', 'ماهانه ثابت', $slip->housing_allowance],
          ['بن کارگری (خواروبار)', 'ماهانه ثابت', $slip->grocery_allowance],
          ['حق تاهل', $slip->personnel->marital_status === 'married' ? 'متاهل' : 'مجرد — تعلق نمی‌گیرد', $slip->marriage_allowance],
          ['حق اولاد (ماده ۸۶ تامین اجتماعی)', $slip->child_count . ' فرزند مشمول × ۳ برابر حداقل مزد روزانه', $slip->child_allowance],
          ['اضافه‌کاری ×۱۴۰٪ (ماده ۵۹)', $slip->overtime_hours . ' ساعت × ' . number_format(round($hourlyRate * 1.4)), $slip->overtime_amount],
          ['شب‌کاری +۳۵٪ (ماده ۵۸ — فقط غیرنوبتی)', $slip->night_hours . ' ساعت', $slip->night_amount],
          ['جمعه‌کاری +۴۰٪ (ماده ۶۲)', $slip->friday_hours . ' ساعت', $slip->friday_amount],
          ['تعطیل‌کاری ×۱۴۰٪', $slip->holiday_hours . ' ساعت', $slip->holiday_amount],
          ['فوق‌العاده نوبت‌کاری (ماده ۵۶)', $slip->shift_type ? \App\Services\PayrollEngine::shiftTypeLabel($slip->shift_type) : 'نوبت‌کار نیست', $slip->shift_amount],
          ['بازخرید مرخصی' . ((float)$slip->unused_leave_days > 0 ? '' : ' (در کارت مرخصی ذخیره می‌شود)'), (float)$slip->unused_leave_days > 0 ? $slip->unused_leave_days . ' روز' : 'ذخیره‌شده', $slip->unused_leave_amount],
          ['پاداش افزایش تولید', '—', $slip->production_bonus],
          ['پاداش', '—', $slip->reward],
          ['حق جذب (توافقی)', '—', $slip->attraction_allowance],
          ['کمک‌هزینه غذا (پرداختی کارخانه)', 'عرف کارگاه', $slip->food_allowance ?? 0],
          ['کمک‌هزینه استعلاجی (تکمیلی کارفرما)', ((float)($slip->sick_paid_days ?? 0) > 0 ? ($slip->sick_paid_days . ' روز — غرامت اصلی با تامین اجتماعی (م۶۲ ق.ت.ا)') : 'غرامت با تامین اجتماعی'), $slip->sick_pay_amount ?? 0],
          ['عیدی (علی‌الحساب در فیش)', '—', $slip->eydi_amount],
          ['حق سنوات (علی‌الحساب در فیش)', '—', $slip->severance_amount],
        ] as [$label, $basis, $val])
          <tr @if(!((float)$val > 0)) style="color:#94a3b8" @endif>
            <td>{{ $label }}</td>
            <td style="font-size:8px">{{ $basis }}</td>
            <td class="num">{{ (float)$val > 0 ? number_format($val) : '۰' }}</td>
          </tr>
        @endforeach
        {{-- (v5.23) سایر سطوح مزدی اختصاصی این پرسنل — ریز ردیف‌ها با ماهیت مالیاتی --}}
        @php $extraRows = $slip->extra_allowances_json ? (json_decode($slip->extra_allowances_json, true) ?: []) : []; @endphp
        @foreach($extraRows as $er)
          <tr style="background:#fdfaf1">
            <td>💰 {{ $er['title'] }}</td>
            <td style="font-size:8px">{{ ($er['nature'] ?? '') === 'welfare' ? 'رفاهی — معاف مالیات (آرای دیوان)' : 'شغلی — مشمول م۸۳' }}</td>
            <td class="num">{{ number_format($er['amount'] ?? 0) }}</td>
          </tr>
        @endforeach
        <tr style="background:#e6f4ea"><th colspan="2">جمع حقوق و مزایا</th><th class="num">{{ number_format($slip->total_earnings) }}</th></tr>
        @if((int)($slip->tax_exempt_welfare ?? 0) > 0)
        <tr><td colspan="3" style="font-size:7.5px;color:#166534;background:#f0fdf4">
          ⚖ رفاهیات معاف مالیات: {{ number_format($slip->tax_exempt_welfare) }} ریال | مشمول مالیات: {{ number_format($slip->taxable_income ?? 0) }} ریال — آرای هیات عمومی دیوان عدالت اداری (۶۰۱-۸۹، ۷۳-۹۸، ۱۰۶۵۴۱۱-۱۴۰۳، ۸۷۶۵۴۶-۱۴۰۵) + بخشنامه ۲۰۰/۱۴۰۳/۳۹
        </td></tr>
        @endif
      </table>
    </div>
    <div style="flex:1">
      <div class="sec-title" style="margin-top:0">کسورات (ریال) — همه اقلام</div>
      <table>
        <tr><th style="width:52%">شرح</th><th style="width:20%">مبنا</th><th>مبلغ (ریال)</th></tr>
        @foreach([
          ['حق بیمه سهم کارگر (ماده ۲۸ ق.ت.ا)', '۷٪ حقوق مشمول', $slip->insurance_deduction],
          ['مالیات حقوق (ماده ۸۵ ق.م.م)', 'پلکانی سالانه', $slip->tax_deduction],
          ['بیمه تکمیلی', '—', $slip->supplementary_insurance],
          ['هزینه غذای پرسنلی', '—', $slip->food_cost],
          ['اجاره خوابگاه/پانسیون', '—', $slip->dorm_rent],
          ['کسر غیبت / کسری کار', '—', $slip->absence_deduction],
          ['مرخصی مازاد بر سهمیه (بدون حقوق)', (float)$slip->excess_leave_days > 0 ? $slip->excess_leave_days . ' روز' : 'ندارد', $slip->excess_leave_deduction],
          ['قسط وام (جمع از دفتر بدهی)', 'ریز در جدول پایین', $slip->loan_installment],
          ['مساعده (جمع از دفتر بدهی)', 'ریز در جدول پایین', $slip->advance],
          ['کسورات دستی (جمع)', 'ریز در ادامه', $slip->manual_deductions],
          ['سایر کسورات متفرقه', '—', $slip->misc_deduction],
        ] as [$label, $basis, $val])
          <tr @if(!((float)$val > 0)) style="color:#94a3b8" @endif>
            <td>{{ $label }}</td>
            <td style="font-size:8px">{{ $basis }}</td>
            <td class="num">{{ (float)$val > 0 ? number_format($val) : '۰' }}</td>
          </tr>
        @endforeach
        {{-- ریز اقساط وام/مساعده — هر ردیف با تاریخ دریافت، شفاف و مجزا --}}
        @foreach($slipInstallments as $inst)
          @if((int)$inst->amount > 0)
          <tr>
            <td style="padding-right:4mm">↳ قسط {{ $inst->debt->kind_label ?? '' }}</td>
            <td style="font-size:8px">دریافتی {{ $inst->debt->received_jdate ?? '—' }}</td>
            <td class="num">{{ number_format($inst->amount) }}</td>
          </tr>
          @endif
        @endforeach
        @foreach($deductions as $d)
          <tr><td style="padding-right:4mm">↳ {{ $d->title }}</td><td style="font-size:8px">{{ $d->note ?? 'کسر دستی' }}</td><td class="num">{{ number_format($d->amount) }}</td></tr>
        @endforeach
        <tr style="background:#fde8e8"><th colspan="2">جمع کسورات</th><th class="num">{{ number_format($slip->total_deductions) }}</th></tr>
        <tr style="background:#1e3a5f;color:#fff">
          <th colspan="2" style="background:#1e3a5f;color:#fff">خالص پرداختی</th>
          <th class="num" style="background:#1e3a5f;color:#fff;font-size:11px">
            {{ \App\Services\Money::rial($slip->net_pay) }} ریال
          </th>
        </tr>
      </table>
      {{-- سرجمع نهایی — تمام‌ریالی --}}
      <div style="font-size:8.5px;color:#334155;margin-top:1mm;border:1px dashed #94a3b8;border-radius:3px;padding:1.5mm 2mm;line-height:2">
        <strong>حقوق خالص شما {{ \App\Services\Money::rialWords($slip->net_pay) }} می‌باشد</strong>
        ({{ \App\Services\Money::rial($slip->net_pay) }} ریال)<br>
        واریز به حساب <strong>{{ $slip->personnel->bank_account ?? '—' }}</strong>{{ $slip->personnel->bank_name ? ' ' . $slip->personnel->bank_name : '' }} بنام <strong>{{ $slip->personnel->full_name }}</strong>
      </div>
    </div>
  </div>

  {{-- ═══ ریز قانونی حق اولاد (ماده ۸۶ تامین اجتماعی) ═══ --}}
  @php $cad = $slip->childAllowanceDetails(); @endphp
  @if($cad && count($cad['children'] ?? []))
  <div class="sec-title">ریز حق اولاد — ماده ۸۶ قانون تامین اجتماعی</div>
  <table>
    <tr><th>فرزند</th><th>جنسیت</th><th>تولد</th><th>وضعیت شمول (مبنای قانونی)</th><th>مبلغ (ریال)</th></tr>
    @foreach($cad['children'] as $c)
    <tr>
      <td>{{ $c['name'] }}</td>
      <td>{{ $c['gender_label'] }}</td>
      <td class="num">{{ $c['birth_jdate'] ?? '—' }}</td>
      <td style="font-size:8px">{{ $c['eligible'] ? '✓' : '✗' }} {{ $c['reason'] }}</td>
      <td class="num">{{ number_format($c['amount']) }}@if(($c['fraction'] ?? 1) > 0 && ($c['fraction'] ?? 1) < 1) ({{ round($c['fraction']*100) }}٪ ماه)@endif</td>
    </tr>
    @endforeach
    <tr style="background:#e6f4ea"><th colspan="4">جمع حق اولاد ({{ $slip->child_count }} فرزند مشمول — هر فرزند {{ number_format($cad['per_child'] ?? 0) }} ریال کامل)</th><th class="num">{{ number_format($slip->child_allowance) }}</th></tr>
  </table>
  <div style="font-size:7.6px;color:#64748b;margin-top:.6mm">
    مبنا: ماده ۸۶ ق. تامین اجتماعی (۳ برابر حداقل مزد روزانه برای هر فرزند) — زیر ۱۸ سال مشمول؛ پسر از روز ۱۸سالگی قطع (مگر اشتغال منحصر به تحصیل یا ازکارافتادگی ماده ۹۱)؛ دختر پس از ازدواج قطع؛ بدون سقف تعداد فرزند (قانون حمایت از خانواده و جوانی جمعیت ۱۴۰۰).
  </div>
  @endif

  {{-- ═══ صورت شفاف وام و مساعده ═══ --}}
  @if($slipInstallments->count() || $otherOpenDebts->count())
  <div class="sec-title">صورت وضعیت وام و مساعده — ریز دریافتی‌ها، کسر این ماه و مانده بدهی</div>
  <table>
    <tr>
      <th>نوع</th>
      <th>تاریخ دریافت</th>
      <th>مبلغ دریافتی (ریال)</th>
      <th>کسرشده تا ماه قبل</th>
      <th>کسر این ماه</th>
      <th>مانده بدهی (ریال)</th>
      <th>توضیح</th>
    </tr>
    @php $totRemain = 0; @endphp
    @foreach($slipInstallments as $inst)
      @php
        $d = $inst->debt;
        $paidBefore = $d ? (int)$d->principal - (int)$inst->remaining_after - (int)$inst->amount : 0;
        $totRemain += (int)$inst->remaining_after;
      @endphp
      <tr>
        <td><strong>{{ $d->kind_label ?? '' }}</strong></td>
        <td class="num">{{ $d->received_jdate ?? '—' }}</td>
        <td class="num">{{ number_format($d->principal ?? 0) }}</td>
        <td class="num">{{ number_format(max($paidBefore, 0)) }}</td>
        <td class="num" style="font-weight:800">
          @if((int)$inst->amount === 0) کسر نشد (تعویق) @else {{ number_format($inst->amount) }} @endif
        </td>
        <td class="num" style="font-weight:800;{{ (int)$inst->remaining_after > 0 ? 'color:#b91c1c' : 'color:#166534' }}">
          {{ (int)$inst->remaining_after > 0 ? number_format($inst->remaining_after) : 'تسویه شد ✓' }}
        </td>
        <td style="font-size:8px">{{ $inst->note ?? '—' }}</td>
      </tr>
    @endforeach
    @foreach($otherOpenDebts as $d)
      @php $totRemain += (int)$d->remaining; @endphp
      <tr>
        <td><strong>{{ $d->kind_label }}</strong></td>
        <td class="num">{{ $d->received_jdate }}</td>
        <td class="num">{{ number_format($d->principal) }}</td>
        <td class="num">{{ number_format((int)$d->principal - (int)$d->remaining) }}</td>
        <td class="num">—</td>
        <td class="num" style="font-weight:800;color:#b91c1c">{{ number_format($d->remaining) }}</td>
        <td style="font-size:8px">در این ماه کسری بابت این بدهی انجام نشد</td>
      </tr>
    @endforeach
    <tr style="background:#fff7ed">
      <th colspan="5">جمع مانده بدهی پرسنل به شرکت پس از این فیش</th>
      <th class="num" style="font-size:10.5px">{{ number_format($totRemain) }}</th>
      <th></th>
    </tr>
  </table>
  <div style="font-size:8px;color:#64748b;margin-top:1mm">
    مبالغ فوق مطابق دفتر بدهی پرسنل است؛ تاریخ‌های ستون «تاریخ دریافت» تاریخ واریز وام/مساعده به پرسنل می‌باشد و مانده بدهی در ماه‌های آینده طبق روال کسر خواهد شد.
  </div>
  @endif

  {{-- کارکرد روزانه ماه --}}
  <div class="sec-title">حضور و غیاب {{ \App\Models\Payslip::monthName($slip->month) }} {{ $slip->year }}</div>
  <table class="att-grid">
    <tr>
      <th>روز</th>
      @for($d=1;$d<=$daysInMonth;$d++)<th>{{ $d }}</th>@endfor
    </tr>
    <tr>
      <th>ورود</th>
      @for($d=1;$d<=$daysInMonth;$d++)
        @php($rec = $attendance[$d] ?? null)
        <td>{{ $rec && $rec->check_in ? substr($rec->check_in,0,5) : '—' }}</td>
      @endfor
    </tr>
    <tr>
      <th>خروج</th>
      @for($d=1;$d<=$daysInMonth;$d++)
        @php($rec = $attendance[$d] ?? null)
        <td>{{ $rec && $rec->check_out ? substr($rec->check_out,0,5) : '—' }}</td>
      @endfor
    </tr>
    <tr>
      <th>وضعیت</th>
      @for($d=1;$d<=$daysInMonth;$d++)
        @php($rec = $attendance[$d] ?? null)
        <td style="{{ $rec?->day_type === 'absence' ? 'background:#fecaca' : ($rec?->day_type === 'work' ? 'background:#dcfce7' : '') }}">
          {{ $rec ? match($rec->day_type){ 'work' => '✓', 'absence' => 'غ', 'daily_leave' => 'م', 'hourly_leave' => 'م‌س', 'mission' => 'مأ', 'rest' => 'ا', default => '—' } : '—' }}
        </td>
      @endfor
    </tr>
  </table>
  <div style="font-size:8px;color:#64748b;margin-top:1mm">✓ = حاضر | غ = غیبت | م = مرخصی روزانه | م‌س = مرخصی ساعتی | مأ = ماموریت | ا = استراحت شیفت | — = بدون رکورد</div>

  {{-- جمع کارکرد کامل --}}
  <table style="margin-top:2mm">
    <tr>
      <th>روزهای حاضر</th><td class="num">{{ $attendance->where('worked_minutes','>',0)->count() }} روز</td>
      <th>کارکرد کل</th><td class="num">{{ round($attendance->sum('worked_minutes')/60,1) }} ساعت</td>
      <th>شب‌کاری</th><td class="num">{{ round($attendance->sum('night_minutes')/60,1) }} ساعت</td>
      <th>اضافه‌کاری (رکوردها)</th><td class="num">{{ round($attendance->sum('overtime_minutes')/60,1) }} ساعت</td>
      <th>جمعه/تعطیل‌کاری</th><td class="num">{{ round(($attendance->sum('friday_minutes')+$attendance->sum('holiday_minutes'))/60,1) }} ساعت</td>
    </tr>
    <tr>
      <th>مرخصی روزانه</th><td class="num">{{ $attendance->where('day_type','daily_leave')->count() }} روز</td>
      <th>مرخصی ساعتی</th><td class="num">{{ round($attendance->sum('hourly_leave_minutes')/60,1) }} ساعت</td>
      <th>استعلاجی</th><td class="num">{{ $attendance->where('day_type','sick_leave')->count() }} روز</td>
      <th>ماموریت</th><td class="num">{{ $attendance->where('day_type','mission')->count() }} روز</td>
      <th>غیبت</th><td class="num" style="{{ $attendance->where('day_type','absence')->count() > 0 ? 'color:#b91c1c;font-weight:800' : '' }}">{{ $attendance->where('day_type','absence')->count() }} روز</td>
    </tr>
  </table>

  {{-- کارت مرخصی سال + جمع سال تا این ماه —
       ساختار عمودی (شرح|مبلغ) تا اعداد بزرگ ۱۲رقمی از عرض A4 بیرون نزنند --}}
  <div style="display:flex;gap:3mm;margin-top:2mm;max-width:100%;overflow:hidden">
    <div style="flex:1;min-width:0">
      <div class="sec-title" style="margin-top:0">کارت مرخصی استحقاقی سال {{ $slip->year }} (مواد ۶۴ و ۶۶ ق.کار)</div>
      <table style="table-layout:fixed">
        <tr><th style="width:58%">استحقاق سالانه</th><td class="num">{{ $leaveCard->entitled_days }} روز</td></tr>
        <tr><th>ذخیره سال قبل</th><td class="num">{{ $leaveCard->carried_days }} روز</td></tr>
        <tr><th>مصرف این ماه (با مزد)</th><td class="num">{{ $slip->paid_leave_days ?: '۰' }} روز</td></tr>
        <tr><th>مصرف کل سال</th><td class="num">{{ $leaveCard->used_days }} روز</td></tr>
        <tr><th>مازاد بدون حقوق</th><td class="num">{{ $slip->excess_leave_days ?: '۰' }} روز</td></tr>
        <tr style="background:#e6f4ea"><th>مانده</th><td class="num" style="font-weight:800">{{ $leaveCard->remaining }} روز</td></tr>
      </table>
    </div>
    <div style="flex:1.25;min-width:0">
      <div class="sec-title" style="margin-top:0">جمع سال {{ $slip->year }} تا پایان {{ \App\Models\Payslip::monthName($slip->month) }} ({{ $ytd->c }} فیش)</div>
      <table style="table-layout:fixed">
        <tr><th style="width:44%">جمع مزایا</th><td class="num">{{ number_format((int)$ytd->e) }} ریال</td></tr>
        <tr><th>جمع کسورات</th><td class="num">{{ number_format((int)$ytd->d) }} ریال</td></tr>
        <tr><th>جمع بیمه کارگر</th><td class="num">{{ number_format((int)$ytd->i) }} ریال</td></tr>
        <tr><th>جمع مالیات</th><td class="num">{{ number_format((int)$ytd->t) }} ریال</td></tr>
        <tr style="background:#e6f4ea"><th>جمع خالص دریافتی</th>
          <td class="num" style="font-weight:800">{{ number_format((int)$ytd->n) }} ریال<br>
            <span style="font-weight:400;color:#0f766e;font-size:7.6px">({{ \App\Services\Money::rialWords($ytd->n) }})</span>
          </td></tr>
      </table>
    </div>
  </div>

  @if($slip->notes)<div style="margin-top:2mm;font-size:9px;color:#475569">📝 {{ $slip->notes }}</div>@endif

  {{-- هشدار تبصره ماده ۵۹ — روزهای اضافه‌کار بیش از ۴ ساعت --}}
  @if((int)($slip->ot_over4_days ?? 0) > 0)
  <div style="margin-top:1.5mm;font-size:8.5px;color:#b45309;border:1px dashed #f59e0b;border-radius:3px;padding:1.5mm 2mm">
    🚩 هشدار بازرسی داخلی (تبصره ماده ۵۹ ق.کار): در {{ $slip->ot_over4_days }} روز از این ماه، اضافه‌کار از سقف ۴ ساعت در روز فراتر رفته است — اضافه‌کار بیش از ۴ ساعت فقط در موارد استثنایی با توافق طرفین مجاز است؛ مستند توافق را بایگانی کنید.
  </div>
  @endif

  {{-- پی‌نوشت مبانی قانونی --}}
  <div style="font-size:7.4px;color:#64748b;margin-top:1.5mm;line-height:1.8">
    ⚖ مبانی محاسبه: ساعت کار قانونی ۴۴ ساعت/هفته (م۵۱) | اضافه‌کاری ۱۴۰٪ (م۵۹) | شب‌کاری +۳۵٪ فقط غیرنوبتی (م۵۸) | نوبت‌کاری ۱۰/۱۵/۲۲.۵٪ (م۵۶) | سقف نوبتی ۱۷۶ ساعت/۴هفته (م۵۷) | جمعه‌کاری +۴۰٪ (م۶۲) | حق اولاد ۳×حداقل مزد روزانه هر فرزند (م۸۶ ق.ت.ا) | بیمه سهم کارگر ۷٪ (م۲۸ ق.ت.ا) | مالیات پلکانی (م۸۵ ق.م.م) | کسر بدهی حداکثر ¼ مزد (م۴۴) | مرخصی ۲.۵ روز/ماه، ذخیره تا ۹ روز (م۶۴ و ۶۶).
    این فیش {{ ($slip->wage_basis ?? 'hours') === 'hours' ? 'بر مبنای ساعات واقعی ورود و خروج ثبت‌شده' : 'بر مبنای روزهای ماه' }} محاسبه شده است.
  </div>

  <div class="sign-row">
    <div class="sign">امضای کارگر (دریافت‌کننده)</div>
    <div class="sign">حسابداری</div>
    <div class="sign">مدیریت</div>
  </div>
</div>{{-- /sheet-inner --}}
</div>

<script>
/* ═══ تضمین تک‌صفحه A4 ═══
 * اگر ارتفاع محتوا از فضای مفید برگ (297mm − padding) بیشتر شد،
 * کل محتوا با transform:scale خودکار کوچک می‌شود (فونت‌ها نسبتاً ریزتر)
 * تا فیش دقیقاً در یک برگ ISO A4 چاپ شود — بدون تغییر ابعاد کاغذ. */
(function fitOnePage() {
  const inner = document.getElementById('sheetInner');
  const sheet = inner.parentElement;
  const avail = sheet.clientHeight - parseFloat(getComputedStyle(sheet).paddingTop) - parseFloat(getComputedStyle(sheet).paddingBottom);
  const need = inner.scrollHeight;
  if (need > avail) {
    const scale = Math.max(0.55, avail / need); // حداکثر ۴۵٪ کوچک‌سازی
    inner.style.transform = 'scale(' + scale.toFixed(4) + ')';
    inner.style.width = (100 / scale).toFixed(2) + '%';
  }
})();
window.addEventListener('beforeprint', () => {
  const inner = document.getElementById('sheetInner');
  const sheet = inner.parentElement;
  inner.style.transform = ''; inner.style.width = '';
  const avail = sheet.clientHeight - parseFloat(getComputedStyle(sheet).paddingTop) - parseFloat(getComputedStyle(sheet).paddingBottom);
  const need = inner.scrollHeight;
  if (need > avail) {
    const scale = Math.max(0.55, avail / need);
    inner.style.transform = 'scale(' + scale.toFixed(4) + ')';
    inner.style.width = (100 / scale).toFixed(2) + '%';
  }
});
</script>
</body>
</html>
