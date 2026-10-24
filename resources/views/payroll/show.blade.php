@extends('layouts.app')
@section('title', 'فیش حقوقی — ' . $slip->personnel->full_name . ' — ' . \App\Models\Payslip::monthName($slip->month) . ' ' . $slip->year)
@section('content')

@php
  $slipDispatch = \App\Models\MoadianDispatch::where('source_type', \App\Models\Payslip::class)->where('source_id', $slip->id)->with('moadian')->first();
  $canMoadian = auth()->user()->hasPermission('moadian.manage');
@endphp

@if($slipDispatch && $slipDispatch->status !== 'none')
<div class="card" style="margin-bottom:14px;border-right:4px solid {{ $slipDispatch->status=='sent' ? 'var(--green)' : 'var(--red)' }}">
  <div class="card-b" style="display:flex;gap:18px;flex-wrap:wrap;align-items:center;font-size:12.5px">
    <strong>📡 سامانه مودیان:</strong>
    @if($slipDispatch->status === 'sent')<span class="badge b-green">✓ ثبت‌شده در سازمان</span>
    @elseif($slipDispatch->status === 'modified')<span class="badge b-red">⚠ ویرایش پس از ارسال — نیازمند اصلاحیه</span>
    @else<span class="badge b-red">ابطال‌شده</span>@endif
    <span>شناسه اختصاصی (ثابت): <code style="direction:ltr;font-size:11px">{{ $slipDispatch->dispatch_key }}</code></span>
    @if($slipDispatch->moadian?->taxid)<span>شماره مالیاتی: <a href="{{ route('moadian.show', $slipDispatch->moadian) }}" style="font-family:monospace;direction:ltr;display:inline-block">{{ $slipDispatch->moadian->taxid }}</a></span>@endif
  </div>
</div>
@endif

<div class="card">
  <div class="card-h">فیش حقوقی {{ \App\Models\Payslip::monthName($slip->month) }} {{ $slip->year }}
    <span style="font-size:11px;font-weight:400;color:var(--muted)">ساعت موظفی قانونی این ماه (ماده ۵۱): {{ \App\Services\PayrollEngine::legalMonthlyHours($slip->year, $slip->month) }} ساعت</span>
    <a class="btn btn-sm btn-gold" href="{{ route('payroll.print', $slip) }}" target="_blank">🖨 چاپ فیش (تک‌صفحه + کارکرد ماه)</a>
    {{-- 🤖 (v5.55) ارسال این فیش به ربات پیام‌رسان خود پرسنل --}}
    @if(auth()->user()->hasPermission('payroll.manage') && in_array($slip->status, ['final', 'paid']))
    <form method="POST" action="{{ route('payroll.send-bot', $slip) }}" style="display:inline"
          onsubmit="return confirm('خلاصه این فیش به ربات فعال {{ $slip->personnel->full_name }} ارسال شود؟')">
      @csrf<button class="btn btn-sm btn-primary">🤖 ارسال به ربات پرسنل{{ $slip->bot_sent_at ? ' (ارسال مجدد)' : '' }}</button>
    </form>
    @endif
    @if($canMoadian && (!$slipDispatch || in_array($slipDispatch->status, ['none', 'modified'])))
    <form method="POST" action="{{ route('payroll.moadian.send', $slip) }}" style="display:inline"
          onsubmit="return confirm('{{ $slipDispatch && $slipDispatch->status === 'modified' ? 'فیش پس از ارسال ویرایش شده — صورتحساب اصلاحی با شناسه ثابت ارسال می‌شود. ادامه؟' : 'این فیش به سامانه مودیان ارسال شود؟' }}')">
      @csrf<button class="btn btn-sm btn-primary">📡 {{ $slipDispatch && $slipDispatch->status === 'modified' ? 'ارسال اصلاحیه به مودیان' : 'ارسال به سامانه مودیان' }}</button>
    </form>
    @endif
    @if($canMoadian && $slipDispatch && $slipDispatch->status === 'sent')
    <form method="POST" action="{{ route('payroll.moadian.cancel', $slip) }}" style="display:inline" onsubmit="return confirm('صورتحساب ابطالی این فیش در سازمان ثبت شود؟')">
      @csrf<button class="btn btn-sm btn-outline" style="color:var(--red)">🚫 ابطال در مودیان</button>
    </form>
    @endif
  </div>
  <div class="card-b">
    <table style="margin-bottom:16px">
      <tr>
        <td style="color:var(--muted)">کد پرسنلی</td><td><strong>{{ $slip->personnel->code }}</strong></td>
        <td style="color:var(--muted)">نام و نام خانوادگی</td><td><strong>{{ $slip->personnel->full_name }}</strong></td>
        <td style="color:var(--muted)">کد ملی</td><td>{{ $slip->personnel->national_code }}</td>
        <td style="color:var(--muted)">سمت</td><td>{{ $slip->personnel->jobTitle->name ?? '—' }}</td>
      </tr>
    </table>

    <div class="grid g2">
      <div>
        <h4 style="color:var(--green);margin-bottom:8px">حقوق و مزایا</h4>
        <table>
          <tr><th>شرح</th><th>تعداد/ساعت</th><th>مبلغ (ریال)</th></tr>
          <tr><td>کارکرد</td><td>{{ $slip->work_days }} روز</td><td class="money">—</td></tr>
          <tr><td>دستمزد روزانه</td><td>—</td><td class="money">{{ number_format($slip->daily_wage) }}</td></tr>
          <tr><td>پایه سنوات (روزانه)</td><td>—</td><td class="money">{{ number_format($slip->seniority_base) }}</td></tr>
          <tr><td>دستمزد ماهیانه</td><td>—</td><td class="money">{{ number_format($slip->monthly_wage) }}</td></tr>
          <tr><td>حق تاهل</td><td>—</td><td class="money">{{ number_format($slip->marriage_allowance) }}</td></tr>
          <tr><td>حق اولاد <a href="{{ route('payroll.child-allowance', ['year'=>$slip->year,'month'=>$slip->month]) }}" style="font-size:10px">(کنترل ماده ۸۶)</a></td><td>{{ $slip->child_count }} فرزند مشمول</td><td class="money">{{ number_format($slip->child_allowance) }}</td></tr>
          @php $cad = $slip->childAllowanceDetails(); @endphp
          @if($cad && count($cad['children'] ?? []))
          <tr><td colspan="3" style="padding:0">
            <div style="font-size:11px;padding:6px 10px;background:#f8fafc;color:var(--muted);line-height:1.9">
              @foreach($cad['children'] as $c)
                <div>{{ $c['eligible'] ? '✓' : '✗' }} {{ $c['name'] }} ({{ $c['gender_label'] }}{{ $c['age_years'] !== null ? '، '.$c['age_years'].' سال' : '' }}) — {{ $c['reason'] }} — <strong>{{ number_format($c['amount']) }} ریال</strong>@if(!empty($c['warning'])) <span style="color:#b45309">⚠ {{ $c['warning'] }}</span>@endif</div>
              @endforeach
            </div>
          </td></tr>
          @endif
          <tr><td>حق مسکن</td><td>—</td><td class="money">{{ number_format($slip->housing_allowance) }}</td></tr>
          <tr><td>بن کارگری</td><td>—</td><td class="money">{{ number_format($slip->grocery_allowance) }}</td></tr>
          <tr><td>اضافه‌کاری</td><td>{{ $slip->overtime_hours }} ساعت</td><td class="money">{{ number_format($slip->overtime_amount) }}</td></tr>
          <tr><td>جمعه‌کاری</td><td>{{ $slip->friday_hours }} ساعت</td><td class="money">{{ number_format($slip->friday_amount) }}</td></tr>
          <tr><td>شب‌کاری</td><td>{{ $slip->night_hours }} ساعت</td><td class="money">{{ number_format($slip->night_amount) }}</td></tr>
          <tr><td>تعطیل‌کاری</td><td>{{ $slip->holiday_hours }} ساعت</td><td class="money">{{ number_format($slip->holiday_amount) }}</td></tr>
          <tr><td>{{ \App\Services\PayrollEngine::shiftTypeLabel($slip->shift_type) }}</td><td>{{ $slip->work_days }} روز</td><td class="money">{{ number_format($slip->shift_amount) }}</td></tr>
          <tr><td>مرخصی استفاده‌نشده</td><td>{{ $slip->unused_leave_days }} روز</td><td class="money">{{ number_format($slip->unused_leave_amount) }}</td></tr>
          <tr><td>پاداش افزایش تولید
            @if($slip->kpi_factor !== null)<span class="badge b-blue" title="ضریب ارزیابی عملکرد (KPI) اعمال شده">📊 ×{{ $slip->kpi_factor }}</span>@endif
          </td><td>—</td><td class="money">{{ number_format($slip->production_bonus) }}</td></tr>
          <tr><td>پاداش</td><td>—</td><td class="money">{{ number_format($slip->reward) }}</td></tr>
          @if((float) $slip->retro_pay != 0)
          <tr style="background:#fef9e7"><td>💰 معوقات حقوقی (اصلاح حکم ماه‌های قبل)
            @if($slip->retro_note)<div style="font-size:10.5px;color:var(--muted);white-space:pre-line">{{ $slip->retro_note }}</div>@endif
          </td><td>—</td><td class="money">{{ number_format($slip->retro_pay) }}</td></tr>
          @endif
          <tr><td>حق جذب</td><td>—</td><td class="money">{{ number_format($slip->attraction_allowance) }}</td></tr>
          <tr><td>کمک‌هزینه غذا {!! \App\Services\LegalGuide::icon('wage.food') !!}</td><td>پرداختی کارخانه</td><td class="money">{{ number_format($slip->food_allowance ?? 0) }}</td></tr>
          <tr><td>کمک‌هزینه استعلاجی (تکمیلی) {!! \App\Services\LegalGuide::icon('wage.sick') !!}</td><td>{{ (float)($slip->sick_paid_days ?? 0) > 0 ? $slip->sick_paid_days . ' روز' : '—' }}</td><td class="money">{{ number_format($slip->sick_pay_amount ?? 0) }}</td></tr>
          {{-- (v5.23) سایر سطوح مزدی — ریز ردیف‌های اختصاصی این پرسنل با ماهیت مالیاتی --}}
          @php $extraRows = $slip->extra_allowances_json ? json_decode($slip->extra_allowances_json, true) : []; @endphp
          @foreach($extraRows ?: [] as $er)
          <tr style="background:#fdfaf1">
            <td>💰 {{ $er['title'] }} <span class="badge {{ ($er['nature'] ?? '') === 'welfare' ? 'b-green' : 'b-blue' }}" style="font-size:9.5px">{{ ($er['nature'] ?? '') === 'welfare' ? 'رفاهی — معاف مالیات' : 'شغلی — مشمول' }}</span></td>
            <td>سطح مزدی اختصاصی</td>
            <td class="money">{{ number_format($er['amount'] ?? 0) }}</td>
          </tr>
          @endforeach
          <tr style="background:#e6f4ea"><td><strong>جمع حقوق و مزایا</strong></td><td>—</td><td class="money"><strong>{{ number_format($slip->total_earnings) }}</strong></td></tr>
          @if((int)($slip->tax_exempt_welfare ?? 0) > 0)
          <tr><td colspan="3" style="font-size:10.5px;color:#166534;background:#f0fdf4">
            ⚖ مزایای رفاهی معاف از مالیات این فیش: <strong>{{ number_format($slip->tax_exempt_welfare) }} ریال</strong> — درآمد مشمول مالیات: <strong>{{ number_format($slip->taxable_income ?? 0) }} ریال</strong> (آرای هیات عمومی دیوان عدالت اداری + بخشنامه ۲۰۰/۱۴۰۳/۳۹)
          </td></tr>
          @endif
        </table>
      </div>
      <div>
        <h4 style="color:var(--red);margin-bottom:8px">کسورات</h4>
        <table>
          <tr><th>شرح</th><th>مبلغ (ریال)</th></tr>
          <tr><td>حق بیمه سهم کارگر (۷٪)</td><td class="money">{{ number_format($slip->insurance_deduction) }}</td></tr>
          <tr><td>مالیات بر حقوق</td><td class="money">{{ number_format($slip->tax_deduction) }}</td></tr>
          <tr><td>کسری کار</td><td class="money">{{ number_format($slip->absence_deduction) }}</td></tr>
          <tr><td>قسط وام</td><td class="money">{{ number_format($slip->loan_installment) }}</td></tr>
          <tr><td>مساعده</td><td class="money">{{ number_format($slip->advance) }}</td></tr>
          <tr><td>هزینه غذای پرسنلی</td><td class="money">{{ number_format($slip->food_cost) }}</td></tr>
          <tr><td>اجاره پانسیون</td><td class="money">{{ number_format($slip->dorm_rent) }}</td></tr>
          <tr><td>بیمه تکمیلی</td><td class="money">{{ number_format($slip->supplementary_insurance) }}</td></tr>
          <tr><td>متفرقه</td><td class="money">{{ number_format($slip->misc_deduction) }}</td></tr>
          <tr style="background:#fde8e8"><td><strong>جمع کسورات</strong></td><td class="money"><strong>{{ number_format($slip->total_deductions) }}</strong></td></tr>
        </table>
        <div style="margin-top:16px;padding:16px;background:var(--navy);color:#fff;border-radius:8px">
          <div style="display:flex;justify-content:space-between;align-items:center">
            <strong>خالص پرداختی:</strong>
            <span class="money" style="font-size:20px;font-weight:800">{{ number_format($slip->net_pay) }} ریال</span>
          </div>
          <div style="text-align:left;font-size:13px;color:#a7f3d0;margin-top:6px">
            حقوق خالص شما {{ \App\Services\Money::rialWords($slip->net_pay) }} می‌باشد
          </div>
        </div>
        <div style="margin-top:10px;font-size:12px;color:var(--muted)">
          مبلغ مذکور به حساب شماره <strong>{{ $slip->personnel->bank_account ?? '—' }}</strong> بنام <strong>{{ $slip->personnel->full_name }}</strong> واریز می‌گردد.
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-h">آیتم‌های دستی (پاداش، وام، مساعده و...) — با ذخیره، فیش مجدداً محاسبه می‌شود</div>
  <div class="card-b">
    <form method="POST" action="{{ route('payroll.update', $slip) }}">
      @csrf @method('PUT')
      <div class="frm">
        <div><label>پاداش افزایش تولید (ریال)</label><input type="number" name="production_bonus" value="{{ (int)$slip->production_bonus }}"></div>
        <div><label>پاداش (ریال)</label><input type="number" name="reward" value="{{ (int)$slip->reward }}"></div>
        <div><label>حق جذب (ریال)</label><input type="number" name="attraction_allowance" value="{{ (int)$slip->attraction_allowance }}"></div>
        <div><label>قسط وام (خودکار از دفتر بدهی)</label><input type="number" value="{{ (int)$slip->loan_installment }}" readonly style="background:#f1f5f9" title="از بخش «بدهی‌های باز پرسنل» پایین صفحه مدیریت می‌شود"></div>
        <div><label>مساعده (خودکار از دفتر بدهی)</label><input type="number" value="{{ (int)$slip->advance }}" readonly style="background:#f1f5f9" title="از بخش «بدهی‌های باز پرسنل» پایین صفحه مدیریت می‌شود"></div>
        <div><label>کمک‌هزینه غذا — مزایا (ریال) {!! \App\Services\LegalGuide::icon('wage.food') !!}</label><input type="number" name="food_allowance" value="{{ (int)($slip->food_allowance ?? 0) }}"></div>
        <div><label>کسر هزینه غذای مصرفی (ریال)</label><input type="number" name="food_cost" value="{{ (int)$slip->food_cost }}"></div>
        <div><label>اجاره پانسیون (ریال)</label><input type="number" name="dorm_rent" value="{{ (int)$slip->dorm_rent }}"></div>
        <div><label>بیمه تکمیلی (ریال)</label><input type="number" name="supplementary_insurance" value="{{ (int)$slip->supplementary_insurance }}"></div>
        <div><label>کسورات متفرقه (ریال)</label><input type="number" name="misc_deduction" value="{{ (int)$slip->misc_deduction }}"></div>
        <div><label>کسری کار (ریال)</label><input type="number" name="absence_deduction" value="{{ (int)$slip->absence_deduction }}"></div>
        <div class="full"><label>توضیحات</label><textarea name="notes" rows="2">{{ $slip->notes }}</textarea></div>
      </div>
      <button class="btn btn-gold" style="margin-top:12px">ذخیره و محاسبه مجدد</button>
      <a class="btn btn-outline" href="{{ route('payroll.index', ['year'=>$slip->year,'month'=>$slip->month]) }}">بازگشت به لیست</a>
    </form>
  </div>
</div>

{{-- کسر قسط وام/مساعده از دفتر بدهی --}}
<div class="card">
  <div class="card-h">💳 بدهی‌های باز پرسنل (وام / مساعده) — کسر از این فیش</div>
  <div class="card-b">
    @if($openDebts->count())
    <table>
      <tr><th>نوع</th><th>تاریخ دریافت</th><th>مبلغ دریافتی</th><th>کسرشده تاکنون</th><th>مانده بدهی</th><th>قسط پیشنهادی</th><th>کسر از این فیش</th></tr>
      @foreach($openDebts as $debt)
      <tr>
        <td>
          <span class="badge {{ $debt->kind === 'loan' ? 'b-blue' : 'b-gold' }}">{{ $debt->kind_label }}</span>
          <div style="margin-top:4px;font-size:10.5px">
            <a href="{{ route('payroll.debt.agreement', $debt) }}" target="_blank">📄 توافق‌نامه م۴۵</a>
            @if($debt->agreement_path)
              <span style="color:#166534">✓ بایگانی شد</span>
            @else
              <span style="color:#b45309">⚠ بایگانی نشده</span>
              <form method="POST" action="{{ route('payroll.debt.agreement.upload', $debt) }}" enctype="multipart/form-data" style="display:flex;gap:4px;margin-top:3px">
                @csrf
                <input type="file" name="agreement" accept=".pdf,.jpg,.jpeg,.png" required style="font-size:10px;width:130px">
                <button class="btn btn-sm btn-outline" style="font-size:10px;padding:2px 8px">آپلود</button>
              </form>
            @endif
          </div>
        </td>
        <td>{{ $debt->received_jdate }}</td>
        <td class="money">{{ number_format($debt->principal) }}</td>
        <td class="money">{{ number_format($debt->principal - $debt->remaining) }}</td>
        <td class="money" style="font-weight:800;color:#b91c1c">{{ number_format($debt->remaining) }}</td>
        <td class="money">{{ number_format($debt->monthly_installment) }}</td>
        <td>
          <form method="POST" action="{{ route('payroll.deduct-debt', $slip) }}" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
            @csrf
            <input type="hidden" name="debt_id" value="{{ $debt->id }}">
            <select name="mode" style="width:190px;padding:6px" onchange="this.closest('form').querySelector('.amt').style.display = this.value === 'custom' ? '' : 'none'">
              @if($debt->monthly_installment > 0)
              <option value="installment">قسط تعیین‌شده ({{ number_format(min($debt->monthly_installment, $debt->remaining)) }})</option>
              @endif
              <option value="custom" {{ $debt->monthly_installment > 0 ? '' : 'selected' }}>مبلغ دلخواه این ماه (کمتر/بیشتر از قسط)</option>
              <option value="full">کل مانده ({{ number_format($debt->remaining) }})</option>
              <option value="skip">⏸ این ماه کسر نشود (تعویق قسط)</option>
            </select>
            <input name="amount" type="number" class="amt" value="{{ min($debt->monthly_installment ?: $debt->remaining, $debt->remaining) }}" style="width:130px;padding:6px;{{ $debt->monthly_installment > 0 ? 'display:none' : '' }}" min="1" max="{{ $debt->remaining }}" placeholder="مبلغ دلخواه (ریال)">
            <input name="note" style="width:170px;padding:6px" placeholder="توضیح (اختیاری) — مثلاً: کسر کمتر به درخواست پرسنل">
            <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400;font-size:11px"><input type="checkbox" name="notify" value="1" checked style="width:16px;height:16px"> پیامک اطلاع‌رسانی</label>
            <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400;font-size:11px" title="ماده ۴۴ قانون کار: کسر بابت دیون حداکثر ¼ کل مزد — عبور فقط با درخواست/توافق کتبی پرسنل"><input type="checkbox" name="override_quarter" value="1" style="width:16px;height:16px"> کسر بیش از ¼ با درخواست کتبی (ماده ۴۴)</label>
            <button class="btn btn-sm btn-primary">ثبت</button>
          </form>
        </td>
      </tr>
      @endforeach
    </table>
    @else
    <div style="color:var(--muted);font-size:13px">بدهی باز (وام/مساعده) برای این پرسنل ثبت نشده — با واریز از «صف واریز حسابداری» خودکار اینجا ظاهر می‌شود.</div>
    @endif

    @if($slipInstallments->count())
    <h4 style="margin:14px 0 8px;font-size:13px;color:var(--navy)">اقساط کسرشده / تعویق‌شده در این فیش:</h4>
    <table>
      <tr><th>نوع</th><th>تاریخ دریافت</th><th>مبلغ کسرشده</th><th>مانده پس از کسر</th><th>توضیح</th><th></th></tr>
      @foreach($slipInstallments as $inst)
      <tr @if((int)$inst->amount === 0) style="background:#fffbeb" @endif>
        <td>{{ $inst->debt->kind_label ?? '' }}</td>
        <td>{{ $inst->debt->received_jdate ?? '' }}</td>
        <td class="money">
          @if((int)$inst->amount === 0)
            <span class="badge b-gold">⏸ تعویق — کسر نشد</span>
          @else
            {{ number_format($inst->amount) }}
          @endif
        </td>
        <td class="money">{{ number_format($inst->remaining_after) }}</td>
        <td style="font-size:11px;color:var(--muted)">{{ $inst->note ?? '—' }}</td>
        <td>
          <form method="POST" action="{{ route('payroll.installment.remove', $inst) }}" onsubmit="return confirm('حذف این ردیف و برگشت مبلغ به مانده بدهی؟')">
            @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
          </form>
        </td>
      </tr>
      @endforeach
    </table>
    @endif
  </div>
</div>

{{-- کسورات دستی فیش --}}
<div class="card">
  <div class="card-h">➖ کسورات دستی فیش ({{ $deductions->count() }}) — جریمه، بدهی، کسر غذا و ...</div>
  <div class="card-b">
    <form method="POST" action="{{ route('payroll.deduction.add', $slip) }}" style="display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap">
      @csrf
      <div style="flex:1;min-width:160px"><label>عنوان کسر *</label><input name="title" required placeholder="مثلاً: جریمه تاخیر"></div>
      <div style="min-width:140px"><label>مبلغ (ریال) *</label><input name="amount" type="number" min="1" required></div>
      <div style="flex:1;min-width:140px"><label>توضیح</label><input name="note"></div>
      <button class="btn btn-primary">افزودن کسر</button>
    </form>
    @if($deductions->count())
    <table style="margin-top:12px">
      <tr><th>عنوان</th><th>مبلغ (ریال)</th><th>توضیح</th><th></th></tr>
      @foreach($deductions as $d)
      <tr>
        <td>{{ $d->title }}</td>
        <td class="money">{{ number_format($d->amount) }}</td>
        <td>{{ $d->note ?? '—' }}</td>
        <td>
          <form method="POST" action="{{ route('payroll.deduction.remove', $d) }}" onsubmit="return confirm('حذف کسر {{ $d->title }}؟')">
            @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
          </form>
        </td>
      </tr>
      @endforeach
      <tr style="background:#fde8e8"><th>جمع کسورات دستی</th><th class="money">{{ number_format($deductions->sum('amount')) }}</th><th colspan="2">در «جمع کسورات» و «خالص پرداختی» فیش لحاظ شده است</th></tr>
    </table>
    @endif
  </div>
</div>

{{-- ثبت امضای نسخه فیزیکی فیش و فرم حضورغیاب (جایگزین امضای آنلاین) --}}
<div class="card">
  <div class="card-h">🖊 امضای نسخه فیزیکی — فیش حقوقی و فرم حضور و غیاب {{ \App\Models\Payslip::monthName($slip->month) }} {{ $slip->year }}</div>
  <div class="card-b">
    <div style="font-size:12px;color:var(--muted);margin-bottom:10px">نسخه چاپی را از دکمه «چاپ فیش» تهیه کنید؛ پس از امضای پرسنل روی کاغذ، وضعیت را اینجا علامت بزنید. نسخه کاغذی امضاشده سند اصلی و قابل استناد است.</div>
    <div style="display:flex;gap:14px;flex-wrap:wrap">
      <form method="POST" action="{{ route('payroll.physical-sign', $slip) }}">
        @csrf
        <input type="hidden" name="payslip_signed" value="{{ $slip->physical_signed ? 0 : 1 }}">
        <button class="btn {{ $slip->physical_signed ? 'btn-outline' : 'btn-primary' }}">
          {{ $slip->physical_signed ? '✓ فیش حقوقی امضا شده (' . $slip->physical_signed_at . ') — برداشتن علامت' : '☑ پرسنل فیش حقوقی را امضا کرد' }}
        </button>
      </form>
      <form method="POST" action="{{ route('payroll.physical-sign', $slip) }}">
        @csrf
        <input type="hidden" name="attendance_signed" value="{{ $slip->attendance_signed ? 0 : 1 }}">
        <button class="btn {{ $slip->attendance_signed ? 'btn-outline' : 'btn-primary' }}">
          {{ $slip->attendance_signed ? '✓ فرم حضورغیاب امضا شده (' . $slip->attendance_signed_at . ') — برداشتن علامت' : '☑ پرسنل فرم حضور و غیاب را امضا کرد' }}
        </button>
      </form>
    </div>
  </div>
</div>
@endsection
