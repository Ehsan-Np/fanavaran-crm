@extends('layouts.app')
@section('title', 'گزارش‌های قانونی ماهانه — بیمه، مالیات، مرخصی')
@section('content')

<div class="card">
  <div class="card-h">🏛 گزارش‌های قانونی ماهانه — لیست بیمه (ماده ۳۹ ق.ت.ا) + فهرست مالیات (ماده ۸۶ ق.م.م)</div>
  <div class="card-b">
    <div style="background:#fff7ed;border:1px solid #fdba74;border-radius:8px;padding:10px 14px;font-size:12.5px;margin-bottom:12px">
      ⏰ <strong>مهلت قانونی:</strong> هر دو فهرست باید حداکثر تا <strong>پایان ماه بعد</strong> ارسال شوند — لیست بیمه به شعبه تامین اجتماعی (جریمه تاخیر: ۲٪ حق بیمه در ماه) و فهرست مالیات به سامانه <code>salary.tax.gov.ir</code>.
    </div>
    <form method="GET" style="display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap">
      <div><label>سال</label><input name="year" value="{{ $year }}" style="width:90px"></div>
      <div><label>ماه</label>
        <select name="month" style="width:130px">
          @for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($m==$month)>{{ \App\Models\Payslip::monthName($m) }}</option>@endfor
        </select>
      </div>
      <button class="btn btn-outline">نمایش</button>
    </form>
    <form method="POST" action="{{ route('payroll.legal.workshop-code') }}" style="display:flex;gap:8px;align-items:flex-end;margin-top:10px;flex-wrap:wrap">
      @csrf
      <div><label>کد کارگاه بیمه (۱۰ رقمی شعبه)</label><input name="workshop_code" value="{{ $workshopCode }}" style="width:170px" placeholder="مثلاً 7633400001"></div>
      <button class="btn btn-sm btn-outline">ذخیره</button>
    </form>
  </div>
</div>

@if($noInsurance->count())
<div class="card">
  <div class="card-h" style="background:#b91c1c">⚠ پرسنل فعال بدون شماره بیمه — ماده ۱۴۸ قانون کار ({{ $noInsurance->count() }} نفر)</div>
  <div class="card-b">
    <div style="font-size:12.5px;margin-bottom:8px">بیمه‌کردن کارگر از <strong>روز اول اشتغال</strong> الزامی است؛ خودداری از آن مشمول جریمه ماده ۱۸۳ است. شماره بیمه این افراد را از شعبه دریافت و در پرونده ثبت کنید:</div>
    <table>
      <tr><th>کد</th><th>نام</th><th>کد ملی</th><th>تاریخ استخدام</th><th></th></tr>
      @foreach($noInsurance as $p)
      <tr>
        <td>{{ $p->code }}</td><td>{{ $p->full_name }}</td><td>{{ $p->national_code }}</td>
        <td>{{ $p->hire_date ? \Morilog\Jalali\Jalalian::fromDateTime($p->hire_date)->format('Y/m/d') : '—' }}</td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('personnel.edit', $p) }}">تکمیل پرونده</a></td>
      </tr>
      @endforeach
    </table>
  </div>
</div>
@endif

{{-- لیست بیمه --}}
<div class="card">
  <div class="card-h">📋 لیست بیمه {{ \App\Models\Payslip::monthName($month) }} {{ $year }} — {{ $insurance['totals']['count'] }} نفر</div>
  <div class="card-b">
    @if(count($insurance['rows']))
    <div class="table-wrap">
    <table>
      <tr><th>#</th><th>شماره بیمه</th><th>نام</th><th>شغل</th><th>کارکرد</th><th>دستمزد روزانه</th><th>دستمزد ماهانه</th><th>مزایای مشمول</th><th>جمع مشمول بیمه</th><th>سهم کارگر (۷٪)</th></tr>
      @foreach($insurance['rows'] as $i => $row)
      <tr @if($row['missing_insurance_no']) style="background:#fee2e2" @elseif($row['terminated'] ?? false) style="background:#fff7ed" @endif>
        <td>{{ $i+1 }}</td>
        <td>{{ $row['insurance_no'] ?: '⚠ ندارد' }}</td>
        <td>{{ $row['first_name'] }} {{ $row['last_name'] }}
          @if($row['terminated'] ?? false)<span class="badge b-red" style="font-size:10px">🚪 {{ $row['termination_label'] }} — {{ $row['termination_jdate'] }}</span>@endif
        </td>
        <td>{{ $row['job'] }}</td>
        <td>{{ $row['work_days'] }}</td>
        <td class="money">{{ number_format($row['daily_wage']) }}</td>
        <td class="money">{{ number_format($row['monthly_wage']) }}</td>
        <td class="money">{{ number_format($row['benefits']) }}</td>
        <td class="money">{{ number_format($row['insurable']) }}</td>
        <td class="money">{{ number_format($row['worker_share']) }}</td>
      </tr>
      @endforeach
      <tr style="background:#eef4fb;font-weight:800">
        <td colspan="4">جمع</td>
        <td>{{ number_format($insurance['totals']['work_days']) }}</td><td></td>
        <td class="money">{{ number_format($insurance['totals']['monthly_wage']) }}</td>
        <td class="money">{{ number_format($insurance['totals']['benefits']) }}</td>
        <td class="money">{{ number_format($insurance['totals']['insurable']) }}</td>
        <td class="money">{{ number_format($insurance['totals']['worker_share']) }}</td>
      </tr>
    </table>
    </div>
    <table style="margin-top:10px;max-width:560px">
      <tr><th>سهم کارگر (۷٪)</th><td class="money">{{ number_format($insurance['totals']['worker_share']) }}</td></tr>
      <tr><th>سهم کارفرما (۲۰٪)</th><td class="money">{{ number_format($insurance['totals']['employer_share']) }}</td></tr>
      <tr><th>بیمه بیکاری (۳٪)</th><td class="money">{{ number_format($insurance['totals']['unemployment_share']) }}</td></tr>
      <tr style="background:#eef4fb;font-weight:800"><th>جمع حق بیمه قابل پرداخت (۳۰٪)</th><td class="money">{{ number_format($insurance['totals']['total_premium']) }}</td></tr>
    </table>
    <div style="display:flex;gap:8px;margin-top:12px;flex-wrap:wrap">
      <a class="btn btn-gold" href="{{ route('payroll.legal.insurance-disk', ['year'=>$year,'month'=>$month]) }}">⬇ دانلود فایل دیسکت لیست بیمه (DSKKAR + DSKWOR)</a>
      <a class="btn btn-primary" href="{{ route('payroll.legal.insurance-print', ['year'=>$year,'month'=>$month]) }}" target="_blank">🖨 چاپ فرم رسمی لیست بیمه (ماده ۳۹ ق.ت.ا)</a>
      <a class="btn btn-outline" href="{{ route('payroll.legal.tax-excel', ['year'=>$year,'month'=>$month]) }}">⬇ دانلود اکسل فهرست مالیات حقوق</a>
    </div>
    @else
    <div style="color:var(--muted);font-size:13px">برای این ماه فیش حقوقی صادر نشده — ابتدا از بخش «حقوق و دستمزد» فیش‌ها را محاسبه کنید.</div>
    @endif
  </div>
</div>

{{-- فهرست مالیات --}}
@if(count($tax['rows']))
<div class="card">
  <div class="card-h">💵 فهرست مالیات حقوق {{ \App\Models\Payslip::monthName($month) }} {{ $year }} — جمع مالیات: {{ number_format($tax['totals']['tax']) }} ریال</div>
  <div class="card-b">
    {{-- (v5.23) مبنای قانونی معافیت رفاهیات --}}
    <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:8px 12px;font-size:11.5px;line-height:2;margin-bottom:10px">
      ⚖ <strong>مبنای معافیت «مزایای رفاهی»:</strong> {{ $tax['legal_basis'] ?? \App\Services\TaxEngine::legalBasis() }} — مزایای رفاهی/انگیزشی به تبع شاغل (مسکن، بن، اولاد، تاهل، یارانه غذا، پاداش افزایش تولید و…) از شمول مواد ۸۲ و ۸۳ ق.م.م خارج است.
    </div>
    <div class="table-wrap">
    <table>
      <tr><th>#</th><th>کد ملی</th><th>نام</th><th>کارکرد</th><th>کل حقوق و مزایا</th><th>معاف: مزایای رفاهی (آرای دیوان)</th><th>معاف: بیمه کارگر</th><th>مشمول مالیات</th><th>مالیات</th></tr>
      @foreach($tax['rows'] as $i => $row)
      <tr>
        <td>{{ $i+1 }}</td><td>{{ $row['national_code'] }}</td><td>{{ $row['name'] }}</td>
        <td>{{ $row['work_days'] }}</td>
        <td class="money">{{ number_format($row['total_earnings']) }}</td>
        <td class="money" style="color:var(--green)">{{ number_format($row['welfare_exempt']) }}</td>
        <td class="money">{{ number_format($row['insurance_exempt']) }}</td>
        <td class="money">{{ number_format($row['taxable']) }}</td>
        <td class="money" style="font-weight:700">{{ number_format($row['tax']) }}</td>
      </tr>
      @endforeach
      <tr style="background:#eef2f7;font-weight:800">
        <td colspan="4">جمع کل</td>
        <td class="money">{{ number_format($tax['totals']['total_earnings']) }}</td>
        <td class="money" style="color:var(--green)">{{ number_format($tax['totals']['welfare_exempt'] ?? 0) }}</td>
        <td></td>
        <td class="money">{{ number_format($tax['totals']['taxable']) }}</td>
        <td class="money">{{ number_format($tax['totals']['tax']) }}</td>
      </tr>
    </table>
    </div>
  </div>
</div>
@endif

{{-- پایش سقف اضافه‌کاری --}}
<div class="card">
  <div class="card-h {{ $otViolations->count() ? '' : '' }}">⏱ پایش سقف اضافه‌کاری — تبصره ماده ۵۹ قانون کار (حداکثر ۴ ساعت در روز)</div>
  <div class="card-b">
    @if($otViolations->count())
    <div style="font-size:12.5px;margin-bottom:8px;color:#b45309">⚠ در {{ \App\Models\Payslip::monthName($month) }} {{ $year }} موارد زیر از سقف ۴ ساعت عبور کرده‌اند — ارجاع اضافه‌کار بیش از ۴ ساعت فقط در موارد استثنایی با توافق طرفین مجاز است؛ مستندات توافق را نگهداری کنید:</div>
    <table>
      <tr><th>پرسنل</th><th>تعداد روزهای بیش از ۴ ساعت</th><th>بیشترین اضافه‌کار روزانه</th></tr>
      @foreach($otViolations as $v)
      <tr>
        <td>{{ $v['personnel']->full_name }} (کد {{ $v['personnel']->code }})</td>
        <td>{{ $v['days'] }} روز</td>
        <td>{{ $v['max_hours'] }} ساعت</td>
      </tr>
      @endforeach
    </table>
    @else
    <div style="color:#166534;font-size:13px">✓ در این ماه هیچ رکوردی از سقف ۴ ساعت اضافه‌کار روزانه عبور نکرده است.</div>
    @endif
  </div>
</div>

{{-- کارت مرخصی سالانه --}}
<div class="card">
  <div class="card-h">🗓 کارت مرخصی سالانه {{ $year }} — مواد ۶۴، ۶۶ و ۷۱ قانون کار</div>
  <div class="card-b">
    <div style="font-size:12px;color:var(--muted);margin-bottom:8px">استحقاق سالانه ۳۰ روز (۲.۵ روز/ماه) | مرخصی مازاد بر سهمیه: بدون حقوق | ذخیره به سال بعد حداکثر ۹ روز (ماده ۶۶) | بازخرید نقدی: تسویه نهایی (م۷۱) یا تسویه پایان سال ↓</div>
    <form method="POST" action="{{ route('payroll.legal.year-end-leave') }}" style="margin-bottom:10px" onsubmit="return confirm('مانده مرخصی همه پرسنل فعال به فیش اسفند {{ $year }} اضافه شود؟ (ابتدا فیش اسفند را صادر کنید)')">
      @csrf
      <input type="hidden" name="year" value="{{ $year }}">
      <button class="btn btn-gold">💰 تسویه مرخصی پایان سال {{ $year }} — واریز مانده به فیش اسفند</button>
      <span style="font-size:11.5px;color:var(--muted)">مانده هر نفر × (مزد روزانه + پایه سنوات) — ضد پرداخت دوباره</span>
    </form>
    <div class="table-wrap">
    <table>
      <tr><th>کد</th><th>پرسنل</th><th>استحقاق سال</th><th>ذخیره از سال قبل</th><th>استفاده‌شده</th><th>بازخریدشده</th><th>مانده</th><th>وضعیت</th></tr>
      @foreach($leaveCards as $lc)
      @php $c = $lc['card']; $rem = $c->remaining; @endphp
      <tr>
        <td>{{ $lc['personnel']->code }}</td>
        <td>{{ $lc['personnel']->full_name }}</td>
        <td>{{ $c->entitled_days }}</td>
        <td>{{ $c->carried_days }}</td>
        <td>{{ $c->used_days }}</td>
        <td>{{ $c->payout_days }}</td>
        <td style="font-weight:800;{{ $rem > 9 ? 'color:#b45309' : 'color:#166534' }}">{{ $rem }}</td>
        <td style="font-size:11px">
          @if($rem > 9)⚠ مازاد بر ۹ روز در انتقال به سال بعد سوخت می‌شود — برنامه‌ریزی مرخصی توصیه می‌شود @else ✓ @endif
        </td>
      </tr>
      @endforeach
    </table>
    </div>
  </div>
</div>
@endsection
