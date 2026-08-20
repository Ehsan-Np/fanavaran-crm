@extends('layouts.app')
@section('title', 'تنظیمات حقوق و دستمزد سال ' . $year)
@section('content')

{{-- (v5.22) فرم «تغییر سال» جدا از فرم اصلی — فرم تودرتو در HTML نامعتبر است و باعث
     بسته‌شدن زودهنگام فرم POST و از کار افتادن دکمه «ذخیره تنظیمات سال» می‌شد --}}
<form method="GET" id="yearSwitchForm" action="{{ route('payroll.settings') }}"></form>

<form method="POST" action="{{ route('payroll.settings.save') }}">
  @csrf
  <div class="card">
    <div class="card-h">پارامترهای قانونی سال شمسی
      <span style="display:inline-flex;gap:6px;align-items:center">
        <input form="yearSwitchForm" name="year" value="{{ $year }}" style="width:90px;display:inline-block">
        <button form="yearSwitchForm" class="btn btn-sm btn-outline">تغییر سال</button>
      </span>
    </div>
    <div class="card-b frm">
      <div><label>سال شمسی *</label><input name="year" value="{{ old('year', $setting->year ?? $year) }}" required></div>
      <div><label>حداقل دستمزد روزانه (ریال) *</label><input type="number" name="min_daily_wage" value="{{ (int)old('min_daily_wage', $setting->min_daily_wage ?? 0) }}" required></div>
      <div><label>حق مسکن ماهانه (ریال) *</label><input type="number" name="housing_allowance" value="{{ (int)old('housing_allowance', $setting->housing_allowance ?? 0) }}" required></div>
      <div><label>بن کارگری ماهانه (ریال) *</label><input type="number" name="grocery_allowance" value="{{ (int)old('grocery_allowance', $setting->grocery_allowance ?? 0) }}" required></div>
      <div><label>حق اولاد هر فرزند (۰ = محاسبه خودکار ۳×حداقل روزانه)</label><input type="number" name="child_allowance_per_child" value="{{ (int)old('child_allowance_per_child', $setting->child_allowance_per_child ?? 0) }}"></div>
      <div><label>حق تاهل ماهانه (ریال — توافقی)</label><input type="number" name="marriage_allowance" value="{{ (int)old('marriage_allowance', $setting->marriage_allowance ?? 0) }}"></div>
      <div><label>پایه سنوات روزانه پیش‌فرض (ریال)</label><input type="number" name="seniority_daily_default" value="{{ (int)old('seniority_daily_default', $setting->seniority_daily_default ?? 0) }}"></div>
      <div><label>عدد اطلاعاتی ساعت ماهانه (⚖ توجه: موتور حقوق نرخ ساعتی را قانوناً از «مزد روزانه ÷ ۷.۳۳» ماده ۵۱ می‌گیرد؛ این عدد در محاسبه استفاده نمی‌شود) *</label><input type="number" step="0.01" name="monthly_legal_hours" value="{{ old('monthly_legal_hours', $setting->monthly_legal_hours ?? 220) }}" required>
      <div style="font-size:11px;color:var(--muted);margin-top:3px">⚖ «ساعت موظفی» هر ماه جداگانه و خودکار محاسبه می‌شود: (روزهای ماه − جمعه‌ها − تعطیلات رسمی) × ۷:۲۰ — طبق ماده ۵۱ قانون کار (۴۴ ساعت در هفته). این عدد در فیش هر ماه نمایش داده می‌شود.</div></div>
      <div><label>سقف روزانه دستمزد مشمول بیمه (ریال — معمولاً ۷ برابر حداقل روزانه؛ ۰ = بدون سقف)</label><input type="number" name="insurance_daily_cap" value="{{ (int)old('insurance_daily_cap', $setting->insurance_daily_cap ?? 0) }}">
      <div style="font-size:11px;color:var(--muted);margin-top:3px">⚖ مصوبه سالانه شورای‌عالی تامین اجتماعی — کسر حق بیمه از مازاد بر سقف، از کارگر مجاز نیست.</div></div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">⚖ قواعد قانونی کارگاه (گزارش انطباق)</div>
    <div class="card-b">
      <label style="display:flex;gap:8px;align-items:flex-start;margin-bottom:12px;font-weight:400">
        <input type="checkbox" name="pay_night_for_shift_workers" value="1" style="width:18px;height:18px;margin-top:3px" @checked(old('pay_night_for_shift_workers', $setting->pay_night_for_shift_workers ?? false))>
        <span><strong>پرداخت ۳۵٪ شب‌کاری به کارگران نوبت‌کار علاوه بر فوق‌العاده نوبت‌کاری</strong><br>
        <span style="font-size:11.5px;color:var(--muted)">ماده ۵۸ قانون کار: ۳۵٪ شب‌کاری فقط برای کارگران «غیرنوبتی» است. پیش‌فرض (تیک نخورده) = منطبق با قانون. تیک بزنید فقط اگر می‌خواهید رویه مساعدتر قبلی کارگاه (پرداخت هر دو) ادامه یابد — توجه: قطع یک‌طرفه عرف مساعدتر جاری نیز طبق ماده ۸ ریسک دارد؛ با مشاور حقوقی هماهنگ کنید.</span></span>
      </label>
      <label style="display:flex;gap:8px;align-items:flex-start;margin:0 0 12px;font-weight:400">
        <input type="checkbox" name="monthly_leave_payout" value="1" style="width:18px;height:18px;margin-top:3px" @checked(old('monthly_leave_payout', $setting->monthly_leave_payout ?? false))>
        <span><strong>پرداخت نقدی ماهانه مرخصی استفاده‌نشده در فیش</strong><br>
        <span style="font-size:11.5px;color:var(--muted)">مواد ۶۶ و ۷۱ قانون کار: بازخرید مرخصی فقط هنگام خاتمه قرارداد مجاز است و ذخیره سالانه حداکثر ۹ روز. پیش‌فرض (تیک نخورده) = مانده مرخصی در «کارت مرخصی سالانه» ذخیره و در تسویه پرداخت می‌شود.</span></span>
      </label>

      {{-- ═══ رویه اضافه‌کار شیفت ۱۲/۲۴ — تحلیل حقوقی کامل ═══ --}}
      <div style="border-top:1px dashed var(--border);padding-top:12px;margin-bottom:12px">
        <label style="font-weight:700;display:block;margin-bottom:6px">رویه اضافه‌کار شیفت ۱۲ ساعت کار / ۲۴ ساعت استراحت (نوبت‌کاری ماده ۵۵) {!! \App\Services\LegalGuide::icon('wage.shift') !!}</label>
        <label style="display:flex;gap:8px;align-items:flex-start;margin:0 0 8px;font-weight:400">
          <input type="radio" name="shift1224_ot_policy" value="legal" style="width:16px;height:16px;margin-top:3px" @checked(old('shift1224_ot_policy', $setting->shift1224_ot_policy ?? 'legal') === 'legal')>
          <span><strong>قرائت دقیق ماده ۵۷ (پیش‌فرض قانونی):</strong> در کار نوبتی، ساعات کار می‌تواند از ۸ ساعت شبانه‌روز تجاوز کند؛ فقط <u>مازادِ جمع کارکرد ماه بر موظفی قانونی ماه</u> (سقف ۱۷۶ ساعت / ۴ هفته) اضافه‌کار است. یعنی روزِ ۱۲ساعته به‌خودی‌خود ۴ ساعت اضافه‌کار ندارد.</span>
        </label>
        <label style="display:flex;gap:8px;align-items:flex-start;margin:0;font-weight:400">
          <input type="radio" name="shift1224_ot_policy" value="agreed4" style="width:16px;height:16px;margin-top:3px" @checked(old('shift1224_ot_policy', $setting->shift1224_ot_policy ?? 'legal') === 'agreed4')>
          <span><strong>رویه مرسوم کارگاه — هر شیفت ۱۲ساعته = ۸ ساعت عادی + ۴ ساعت اضافه‌کار توافقی:</strong> این رویه از قانون <u>مساعدتر</u> است و طبق ماده ۸ ق.کار پس از استقرار، عرف لازم‌الاجرای کارگاه می‌شود (قطع یک‌طرفه ممنوع). شرایط اعتبار: (۱) درج بند «شیفت ۱۲/۲۴ با ۴ ساعت اضافه‌کار توافقی روزانه» در قرارداد کار — تبصره م۵۹ توافق کارگر را الزامی می‌کند و اینجا دقیقاً در سقف ۴ ساعت است؛ (۲) ماده ۶۱ ارجاع اضافه‌کار به کارگران «کار شبانه» را ممنوع کرده — برای نوبت‌های شبِ ۱۲ساعته این رویه محل ایراد بازرسی است؛ (۳) سامانه هرگز کمتر از حق قانونی م۵۷ نمی‌پردازد (حداکثرِ دو روش ملاک است).</span>
        </label>
      </div>

      {{-- ═══ سیاست پرداخت ایام استعلاجی ═══ --}}
      <div style="border-top:1px dashed var(--border);padding-top:12px;margin-bottom:12px">
        <label style="font-weight:700;display:block;margin-bottom:6px">سیاست پرداخت ایام مرخصی استعلاجی (ماده ۷۴ ق.کار + مواد ۵۹ و ۶۲ ق.تامین اجتماعی) {!! \App\Services\LegalGuide::icon('wage.sick') !!}</label>
        <div style="font-size:11.5px;color:var(--muted);margin-bottom:8px">قاعده قانونی: «غرامت دستمزد» ایام بیماری با تامین اجتماعی است (بستری از روز اول؛ سرپایی از روز چهارم). پرداخت کارفرما اختیاری/تکمیلی است و با برچسب شفاف «کمک‌هزینه استعلاجی (تکمیلی کارفرما)» در فیش می‌آید تا با غرامت سازمان خلط نشود.</div>

      {{-- ═══ (v5.12 — اصلاح کامل ساختار در v5.22) انطباق تکمیلی ═══ --}}
      <div style="border:2px solid var(--accent);border-radius:10px;padding:12px 14px;background:#fffdf5;margin-bottom:14px">
        <strong style="display:block;margin-bottom:8px;color:var(--navy)">⚖ انطباق تکمیلی (ممیزی ۵.۱۱)</strong>
        <label style="display:flex;gap:8px;align-items:flex-start;font-weight:400;font-size:12.5px;margin-bottom:8px">
          <input type="checkbox" name="food_allowance_insurable" value="1" style="width:17px;height:17px;margin-top:4px" @checked(old('food_allowance_insurable', $setting->food_allowance_insurable ?? false))>
          <span><strong>کمک‌هزینه غذای نقدی مشمول کسر حق بیمه باشد</strong><br>
          <span style="color:var(--muted);font-size:11.5px">ماده ۳۰ ق.تامین اجتماعی: مزایای «نقدی مستمر» مشمول بیمه است؛ اگر غذا غیرنقدی (سلف/ژتون) می‌دهید خاموش بماند (معاف).</span></span>
        </label>
        <label style="display:flex;gap:8px;align-items:flex-start;font-weight:400;font-size:12.5px;margin-bottom:8px">
          <input type="checkbox" name="tax_table_confirmed" value="1" style="width:17px;height:17px;margin-top:4px" @checked(old('tax_table_confirmed', $setting->tax_table_confirmed ?? false))>
          <span><strong>جدول مالیات این سال را با بخشنامه رسمی بودجه تطبیق داده‌ام</strong><br>
          <span style="color:var(--muted);font-size:11.5px">تا وقتی تایید نشود، بالای صفحه حقوق یادآور بروزرسانی معافیت ماده ۸۴ و پلکان‌ها نمایش داده می‌شود.</span></span>
        </label>
        {{-- (v5.23) معافیت مالیاتی مزایای رفاهی — آرای هیات عمومی دیوان عدالت اداری --}}
        <label style="display:flex;gap:8px;align-items:flex-start;font-weight:400;font-size:12.5px">
          <input type="checkbox" name="welfare_tax_exempt" value="1" style="width:17px;height:17px;margin-top:4px" @checked(old('welfare_tax_exempt', $setting->welfare_tax_exempt ?? true))>
          <span><strong>معافیت مالیاتی مزایای رفاهی و انگیزشی (آرای هیات عمومی دیوان عدالت اداری) — پیش‌فرض قانونی: روشن</strong><br>
          <span style="color:var(--muted);font-size:11.5px">مزایای «به تبع شاغل» (حق مسکن، بن، اولاد، تاهل، یارانه غذا، پاداش افزایش تولید، ایاب‌وذهاب و ردیف‌های «رفاهی» سطوح مزدی) از درآمد مشمول مالیات حقوق خارج می‌شوند.
          مستندات: دادنامه‌های ۶۰۱ (۸۹/۱۲/۹)، اصلاحی ۷۳ (۹۸/۱/۲۷)، ۱۹۵۶-۱۹۵۷ (۹۹/۱۲/۱۹)، ۱۱۸۵ (۱۴۰۱/۶/۲۹)، ۱۰۶۵۴۱۱ (۱۴۰۳/۵/۹)، ۷۰۸۱۸۹ (۱۴۰۴/۳/۲۰) و ۸۷۶۵۴۶ (۱۴۰۵/۴/۹ — ابلاغی ۱۴۰۵/۵/۲۸) + بخشنامه ۲۰۰/۱۴۰۳/۳۹ رئیس سازمان امور مالیاتی.
          حق بیمه سهم کارگر نیز طبق م۱۳۷ ق.م.م و رای ۱۴۱۵ از مشمول کسر می‌شود. «پاداش موردی» طبق قوانین بودجه اخیر مشمول می‌ماند (متمایز از «پاداش افزایش تولید» که رفاهی/انگیزه‌ای تبصره ۳ م۳۶ ق.کار است).
          خاموش‌کردن = رویه محافظه‌کارانه (فقط حق اولاد و بیمه معاف — مالیات بیشتر کسر می‌شود).</span></span>
        </label>
      </div>

      <label style="display:flex;gap:8px;align-items:center;margin:0 0 6px;font-weight:400">
          <input type="radio" name="sick_pay_policy" value="none" style="width:16px;height:16px" @checked(old('sick_pay_policy', $setting->sick_pay_policy ?? 'none') === 'none')>
          <span><strong>عدم پرداخت کارفرما</strong> (منطبق با قانون — غرامت را تامین اجتماعی می‌پردازد)</span>
        </label>
        <label style="display:flex;gap:8px;align-items:center;margin:0 0 6px;font-weight:400">
          <input type="radio" name="sick_pay_policy" value="first3" style="width:16px;height:16px" @checked(old('sick_pay_policy', $setting->sick_pay_policy ?? 'none') === 'first3')>
          <span><strong>پرداخت ۳ روز اول</strong> (پوشش خلأ غرامت سرپایی تامین اجتماعی — مساعدتر)</span>
        </label>
        <label style="display:flex;gap:8px;align-items:center;margin:0;font-weight:400">
          <input type="radio" name="sick_pay_policy" value="full" style="width:16px;height:16px" @checked(old('sick_pay_policy', $setting->sick_pay_policy ?? 'none') === 'full')>
          <span><strong>پرداخت کامل ایام استعلاجی</strong> (مساعدتر از قانون — توجه: طبق ماده ۸ پس از استقرار، عرف کارگاه می‌شود)</span>
        </label>
      </div>

      {{-- ═══ هشدار تبصره ماده ۵۹ ═══ --}}
      <label style="display:flex;gap:8px;align-items:flex-start;margin:0;font-weight:400;border-top:1px dashed var(--border);padding-top:12px">
        <input type="checkbox" name="daily_ot_warning" value="1" style="width:18px;height:18px;margin-top:3px" @checked(old('daily_ot_warning', $setting->daily_ot_warning ?? true))>
        <span><strong>پرچم‌گذاری روزهای دارای اضافه‌کار بیش از ۴ ساعت (تبصره ماده ۵۹)</strong><br>
        <span style="font-size:11.5px;color:var(--muted)">اضافه‌کار بیش از ۴ ساعت در روز فقط در موارد استثنایی با توافق طرفین مجاز است. سامانه روزهای متخلف را در حضورغیاب پرچم 🚩 می‌زند و تعدادشان را در فیش نشان می‌دهد (هشدار نرم برای بازرسی داخلی — مانع پرداخت نمی‌شود).</span></span>
      </label>
    </div>
  </div>

  <div class="card">
    <div class="card-h">ضرایب قانونی (قانون کار)</div>
    <div class="card-b frm">
      <div><label>ضریب اضافه‌کاری (ماده ۵۹) *</label><input type="number" step="0.01" name="overtime_factor" value="{{ old('overtime_factor', $setting->overtime_factor ?? 1.40) }}" required></div>
      <div><label>ضریب شب‌کاری (ماده ۵۸) *</label><input type="number" step="0.01" name="night_factor" value="{{ old('night_factor', $setting->night_factor ?? 0.35) }}" required></div>
      <div><label>ضریب جمعه‌کاری (ماده ۶۲) *</label><input type="number" step="0.01" name="friday_factor" value="{{ old('friday_factor', $setting->friday_factor ?? 0.40) }}" required></div>
      <div><label>ضریب تعطیل‌کاری *</label><input type="number" step="0.01" name="holiday_factor" value="{{ old('holiday_factor', $setting->holiday_factor ?? 1.40) }}" required></div>
      <div><label>نوبت‌کاری صبح و عصر (ماده ۵۶) *</label><input type="number" step="0.001" name="shift_morning_evening" value="{{ old('shift_morning_evening', $setting->shift_morning_evening ?? 0.10) }}" required></div>
      <div><label>نوبت‌کاری صبح، عصر و شب *</label><input type="number" step="0.001" name="shift_three_rotation" value="{{ old('shift_three_rotation', $setting->shift_three_rotation ?? 0.15) }}" required></div>
      <div><label>نوبت‌کاری صبح‌وشب / عصروشب *</label><input type="number" step="0.001" name="shift_night_included" value="{{ old('shift_night_included', $setting->shift_night_included ?? 0.225) }}" required></div>
      <div><label>نرخ بیمه سهم کارگر *</label><input type="number" step="0.001" name="insurance_worker_rate" value="{{ old('insurance_worker_rate', $setting->insurance_worker_rate ?? 0.07) }}" required></div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">پلکان مالیات ماهانه حقوق (مبالغ به ریال — نرخ به درصد)</div>
    <div class="card-b">
      @php $brackets = old('tax_brackets', $setting->tax_brackets ?? [['up_to'=>'','rate'=>0]]); @endphp
      <table id="taxTable">
        <tr><th>تا سقف مبلغ ماهانه (خالی = بالاتر از آخرین سقف)</th><th>نرخ (٪)</th></tr>
        @foreach($brackets as $i => $b)
        <tr>
          <td><input name="tax_up_to[{{ $i }}]" type="number" value="{{ $b['up_to'] ?? '' }}" placeholder="مثلاً 120000000"></td>
          <td><input name="tax_rate[{{ $i }}]" type="number" step="0.1" value="{{ isset($b['rate']) ? $b['rate'] * 100 : '' }}" placeholder="مثلاً 10"></td>
        </tr>
        @endforeach
      </table>
      <button type="button" class="btn btn-outline btn-sm" style="margin-top:10px" onclick="addBracket()">+ افزودن پله</button>
      <div style="margin-top:10px;font-size:12px;color:var(--muted)">پله اول معمولاً معافیت است (نرخ ۰). مبالغ سقف هر پله را به ریالِ ماهانه وارد کنید.</div>
    </div>
  </div>

  <button class="btn btn-gold" style="font-size:15px;padding:11px 34px">ذخیره تنظیمات سال</button>
</form>

<script>
let bIdx = {{ count($brackets) }};
function addBracket() {
  const t = document.getElementById('taxTable');
  const r = t.insertRow(-1);
  r.innerHTML = `<td><input name="tax_up_to[${bIdx}]" type="number"></td><td><input name="tax_rate[${bIdx}]" type="number" step="0.1"></td>`;
  bIdx++;
}
</script>
@endsection
