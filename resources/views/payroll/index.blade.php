@extends('layouts.app')
@section('title', 'حقوق و دستمزد')
@section('content')

<div class="card">
  <div class="card-b toolbar">
    <form method="GET" class="toolbar">
      <div><label>سال شمسی</label><input name="year" value="{{ $year }}" style="width:100px"></div>
      <div><label>ماه</label>
        <select name="month" style="width:130px">
          @for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($month==$m)>{{ \App\Models\Payslip::monthName($m) }}</option>@endfor
        </select>
      </div>
      <button class="btn btn-primary">نمایش</button>
    </form>
    <form method="POST" action="{{ route('payroll.calculate') }}" class="toolbar">
      @csrf
      <input type="hidden" name="year" value="{{ $year }}"><input type="hidden" name="month" value="{{ $month }}">
      <div style="min-width:200px"><label>پرسنل (خالی = همه)</label>
        <select name="personnel_id"><option value="">— همه پرسنل فعال —</option>
          @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
        </select>
      </div>
      <button class="btn btn-gold">🧮 محاسبه حقوق {{ \App\Models\Payslip::monthName($month) }}</button>
    </form>
    <a class="btn btn-outline" href="{{ route('payroll.export', ['year'=>$year,'month'=>$month]) }}">⬇ خروجی اکسل لیست حقوق</a>
  </div>
  @unless($settings)
  <div class="card-b" style="border-top:1px solid var(--border)">
    <div class="alert alert-err" style="margin:0">⚠ تنظیمات حقوق سال {{ $year }} (حداقل دستمزد، حق مسکن، بن و...) هنوز ثبت نشده است. <a href="{{ route('payroll.settings', ['year'=>$year]) }}">ثبت تنظیمات سال</a></div>
@php $ps = \App\Models\PayrollSetting::where('year', $year)->first(); @endphp
@if($ps && !$ps->tax_table_confirmed)
    <div class="alert" style="margin:8px 0 0;background:#fffbeb;border:1px solid #fcd34d;color:#92400e">
      ⚖ <strong>یادآور مالیاتی:</strong> جدول مالیات حقوق سال {{ $year }} هنوز با بخشنامه رسمی بودجه تطبیق و تایید نشده است (معافیت ماده ۸۴ و پلکان‌ها ممکن است علی‌الحساب باشند).
      <a href="{{ route('payroll.settings', ['year'=>$year]) }}">بررسی و تایید در تنظیمات حقوق</a>
    </div>
@endif
  </div>
  @endunless
</div>

@if(session('moadian_bulk'))
<div class="card" style="margin-bottom:14px">
  <div class="card-h">📡 نتیجه ارسال گروهی فیش‌ها به سامانه مودیان</div>
  <div class="card-b" style="padding:0;max-height:280px;overflow-y:auto">
    <table>
      <tr><th>فیش</th><th>نتیجه</th><th>پیام</th></tr>
      @foreach(session('moadian_bulk')['details'] as $row)
      <tr><td>{{ $row['label'] }}</td><td>{{ $row['ok'] ? '✅' : (str_contains($row['message'], 'بدون تغییر') ? '⏭' : '❌') }}</td><td style="font-size:12px">{{ $row['message'] }}</td></tr>
      @endforeach
    </table>
  </div>
</div>
@endif

<div class="card">
  <div class="card-h">لیست حقوق {{ \App\Models\Payslip::monthName($month) }} {{ $year }} ({{ $slips->count() }} فیش) — جمع خالص پرداختی: <span class="money">{{ number_format($slips->sum('net_pay')) }} ریال</span></div>

  @php
    $dispatched = \App\Models\MoadianDispatch::where('source_type', \App\Models\Payslip::class)
        ->whereIn('source_id', $slips->pluck('id'))->with('moadian')->get()->keyBy('source_id');
  @endphp

  {{-- ═══ ارسال گروهی فیش‌ها به سامانه مودیان ═══ --}}
  @if(auth()->user()->hasPermission('moadian.manage') && $slips->count())
  <form method="POST" action="{{ route('payroll.moadian.bulk') }}"
        onsubmit="return confirm('فیش‌های {{ \App\Models\Payslip::monthName($month) }} {{ $year }} به سامانه مودیان ارسال شوند؟\n• هر فیش یک شناسه اختصاصی ثابت دارد و فقط یک‌بار ثبت می‌شود.\n• فیش‌های بدون تغییر خودبه‌خود رد می‌شوند.\n• فیش‌های ویرایش‌شده پس از ارسال، «اصلاحیه» می‌روند.')">
    @csrf
    <input type="hidden" name="year" value="{{ $year }}"><input type="hidden" name="month" value="{{ $month }}">
    <div style="padding:8px 14px;background:#f0f9ff;border-bottom:1px solid #bae6fd;display:flex;gap:10px;align-items:center;flex-wrap:wrap;font-size:12.5px">
      <strong>📡 سامانه مودیان:</strong>
      <button class="btn btn-sm btn-gold">ارسال گروهی همه فیش‌های این ماه</button>
      @php
        $sentCount = $dispatched->where('status', 'sent')->count();
        $modCount = $dispatched->where('status', 'modified')->count();
      @endphp
      <span style="color:var(--muted)">وضعیت این ماه: {{ $sentCount }} ارسال‌شده · {{ $modCount }} نیازمند اصلاحیه · {{ $slips->count() - $dispatched->count() }} ارسال‌نشده</span>
    </div>
  </form>
  @endif

  {{-- پاداش گروهی/فردی: ساده‌ترین حالت --}}
  <form method="POST" action="{{ route('payroll.bulk-bonus') }}" id="bonusForm">
    @csrf
    <input type="hidden" name="year" value="{{ $year }}">
    <input type="hidden" name="month" value="{{ $month }}">
    <div style="padding:10px 14px;background:#fffbeb;border-bottom:1px solid #fde68a;display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap">
      <strong style="font-size:12.5px">🎁 پاداش دستی/گروهی:</strong>
      <div><label style="font-size:11px">هدف</label>
        <select name="scope" id="bonusScope" style="width:170px;padding:6px" onchange="document.getElementById('bonusDept').style.display=this.value==='department'?'':'none';document.getElementById('bonusTeam').style.display=this.value==='team'?'':'none'">
          <option value="selected">پرسنل تیک‌خورده</option>
          <option value="all">همه پرسنل فعال</option>
          <option value="department">یک واحد سازمانی</option>
          <option value="team">یک تیم شیفت (الف/ب/پ)</option>
        </select>
      </div>
      <div id="bonusDept" style="display:none"><label style="font-size:11px">واحد</label>
        <select name="department_id" style="width:150px;padding:6px">
          @foreach(\App\Models\Department::orderBy('name')->get() as $dept)<option value="{{ $dept->id }}">{{ $dept->name }}</option>@endforeach
        </select>
      </div>
      <div id="bonusTeam" style="display:none"><label style="font-size:11px">تیم</label>
        <select name="team" style="width:90px;padding:6px"><option value="الف">الف</option><option value="ب">ب</option><option value="پ">پ</option></select>
      </div>
      <div><label style="font-size:11px">عنوان</label><input name="title" value="پاداش" style="width:120px;padding:6px"></div>
      <div><label style="font-size:11px">مبلغ (ریال)</label><input name="amount" type="number" min="1" required style="width:140px;padding:6px"></div>
      <button class="btn btn-sm btn-gold" onclick="var sc=document.getElementById('bonusScope').value; if(sc==='selected' && !document.querySelectorAll('.slipSel:checked').length){alert('ابتدا پرسنل را تیک بزنید یا هدف دیگری انتخاب کنید.');return false;} return confirm('پاداش اعمال شود؟ (در تاریخچه فیش‌ها ثبت می‌شود)')">💰 اعمال پاداش</button>
      <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400;font-size:12px"><input type="checkbox" onclick="document.querySelectorAll('.slipSel').forEach(x => x.checked = this.checked)" style="width:16px;height:16px"> انتخاب همه</label>
    </div>
  </form>
  @if(auth()->user()->hasPermission('payroll.manage') && $slips->count())
  <div class="card-b" style="border-top:1px dashed var(--border);display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    <form method="POST" action="{{ route('payroll.bulk-finalize') }}" style="display:inline" onsubmit="return confirm('همه فیش‌های پیش‌نویس {{ \App\Models\Payslip::monthName($month) }} {{ $year }} نهایی شوند؟ (لازمه صدور نامه بانکی و لیست بیمه)')">
      @csrf
      <input type="hidden" name="year" value="{{ $year }}"><input type="hidden" name="month" value="{{ $month }}">
      <button class="btn btn-sm btn-gold">✔✔ نهایی‌سازی گروهی همه فیش‌های این ماه ({{ $slips->where('status','draft')->count() }} پیش‌نویس)</button>
    </form>
    <form method="POST" action="{{ route('payroll.bulk-unfinalize') }}" style="display:inline" onsubmit="return confirm('همه فیش‌های نهایی این ماه به پیش‌نویس برگردند؟')">
      @csrf
      <input type="hidden" name="year" value="{{ $year }}"><input type="hidden" name="month" value="{{ $month }}">
      <button class="btn btn-sm btn-outline">↩ بازگشت گروهی به پیش‌نویس</button>
    </form>
    {{-- 🤖💵 (v5.55) ارسال فیش‌های نهایی ماه به ربات پیام‌رسان پرسنل --}}
    <form method="POST" action="{{ route('payroll.send-bot-bulk') }}" style="display:inline-flex;gap:6px;align-items:center"
          onsubmit="return confirm('فیش‌های نهایی/پرداخت‌شده این ماه به ربات (تلگرام/بله/روبیکا) هر پرسنل ارسال شود؟ فقط پرسنلی که ربات را فعال کرده‌اند دریافت می‌کنند.')">
      @csrf
      <input type="hidden" name="year" value="{{ $year }}"><input type="hidden" name="month" value="{{ $month }}">
      <button class="btn btn-sm btn-primary">🤖 ارسال فیش‌ها به ربات پرسنل ({{ $slips->whereIn('status', ['final','paid'])->whereNull('bot_sent_at')->count() }} ارسال‌نشده)</button>
      <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400;font-size:11.5px"><input type="checkbox" name="resend" value="1" style="width:14px;height:14px"> ارسال مجدد به همه</label>
    </form>
    {{-- 💰 (v5.54) معوقات حقوقی — بدون بازکردن ماه‌های بسته --}}
    @if(auth()->user()->hasPermission('payroll.manage'))
    <form method="POST" action="{{ route('payroll.retro') }}" style="display:inline-flex;gap:6px;align-items:flex-end;flex-wrap:wrap;border:1px dashed var(--border);border-radius:8px;padding:6px 10px"
          onsubmit="return confirm('تفاوت مزد فعلی با فیش‌های نهایی بازه محاسبه و به‌عنوان «معوقات حقوقی» در فیش این ماه درج شود؟')">
      @csrf
      <input type="hidden" name="year" value="{{ $year }}"><input type="hidden" name="target_month" value="{{ $month }}">
      <div><label style="font-size:11px">معوقات اصلاح حکم برای</label>
        <select name="personnel_id" style="width:170px" required>
          <option value="">— پرسنل —</option>
          @foreach($personnel as $pp)<option value="{{ $pp->id }}">{{ $pp->code }} — {{ $pp->full_name }}</option>@endforeach
        </select></div>
      <div><label style="font-size:11px">از ماه</label>
        <select name="from_month" style="width:100px">@for($m=1;$m<$month;$m++)<option value="{{ $m }}">{{ \App\Models\Payslip::monthName($m) }}</option>@endfor<option value="1" @selected($month==1)>فروردین</option></select></div>
      <button class="btn btn-sm btn-outline">💰 محاسبه و درج معوقات</button>
    </form>
    @endif
    <span style="font-size:11.5px;color:var(--muted)">فیش نهایی‌شده در «نامه بانکی واریز حقوق»، «لیست بیمه» و «سند حسابداری» استفاده می‌شود.</span>
  </div>
  @endif
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th style="width:34px"></th><th>کد</th><th>نام</th><th>کارکرد</th><th>دستمزد ماهیانه</th><th>اضافه‌کار</th><th>شب‌کاری</th><th>نوبت‌کاری</th><th>جمع مزایا</th><th>بیمه</th><th>جمع کسورات</th><th>خالص پرداختی</th><th>امضای فیزیکی</th><th>مودیان</th><th>وضعیت</th><th></th></tr>
      @forelse($slips->sortBy(fn ($x) => (int) $x->personnel->code)->values() as $s)
      <tr>
        <td><input type="checkbox" name="ids[]" value="{{ $s->personnel_id }}" class="slipSel" form="bonusForm" style="width:18px;height:18px"></td>
        <td><strong>{{ $s->personnel->code }}</strong></td>
        <td>{{ $s->personnel->full_name }}</td>
        <td>{{ $s->work_days }}</td>
        <td class="money">{{ number_format($s->monthly_wage) }}</td>
        <td class="money">{{ number_format($s->overtime_amount) }} <span style="color:var(--muted)">({{ $s->overtime_hours }}س)</span></td>
        <td class="money">{{ number_format($s->night_amount) }} <span style="color:var(--muted)">({{ $s->night_hours }}س)</span></td>
        <td class="money">{{ number_format($s->shift_amount) }}</td>
        <td class="money">{{ number_format($s->total_earnings) }}</td>
        <td class="money">{{ number_format($s->insurance_deduction) }}</td>
        <td class="money">{{ number_format($s->total_deductions) }}</td>
        <td class="money"><strong>{{ number_format($s->net_pay) }}</strong></td>
        <td style="white-space:nowrap;font-size:11px">
          {!! $s->physical_signed ? '<span title="فیش امضا شده">🧾✓</span>' : '<span style="color:#cbd5e1" title="فیش امضا نشده">🧾—</span>' !!}
          {!! $s->attendance_signed ? '<span title="حضورغیاب امضا شده">📋✓</span>' : '<span style="color:#cbd5e1" title="حضورغیاب امضا نشده">📋—</span>' !!}
        </td>
        <td style="white-space:nowrap;font-size:11px">
          @php $sd = $dispatched[$s->id] ?? null; @endphp
          @if(!$sd || $sd->status === 'none') <span style="color:#cbd5e1" title="ارسال‌نشده به مودیان">📡—</span>
          @elseif($sd->status === 'sent') <span title="ثبت‌شده در سازمان — {{ $sd->moadian->taxid ?? '' }}" style="color:var(--green)">📡✓</span>
          @elseif($sd->status === 'modified') <span title="ویرایش پس از ارسال — نیازمند اصلاحیه" style="color:var(--red)">📡⚠</span>
          @else <span title="ابطال‌شده" style="color:var(--red)">📡🚫</span>
          @endif
          @if(auth()->user()->hasPermission('moadian.manage') && (!$sd || in_array($sd->status, ['none', 'modified'])))
          <form method="POST" action="{{ route('payroll.moadian.send', $s) }}" style="display:inline">@csrf
            <button class="btn btn-sm btn-outline" style="padding:2px 6px;font-size:10px" title="{{ $sd && $sd->status === 'modified' ? 'ارسال اصلاحیه' : 'ارسال به مودیان' }}">{{ $sd && $sd->status === 'modified' ? '📤 اصلاحیه' : '📤' }}</button>
          </form>
          @endif
        </td>
        <td style="white-space:nowrap">
          @php $stLabels = ['draft' => ['پیش‌نویس', 'b-gray'], 'final' => ['نهایی', 'b-blue'], 'paid' => ['پرداخت‌شده', 'b-green']]; @endphp
          <span class="badge {{ $stLabels[$s->status][1] ?? 'b-gray' }}" style="font-size:10px">{{ $stLabels[$s->status][0] ?? $s->status }}</span>
        </td>
        <td style="white-space:nowrap"><a class="btn btn-sm btn-outline" href="{{ route('payroll.show', $s) }}">فیش</a>
          <a class="btn btn-sm btn-primary" href="{{ route('payroll.print', $s) }}" target="_blank">🖨</a>
          @if(auth()->user()->hasPermission('payroll.manage'))
            @if($s->status === 'draft')
            <form method="POST" action="{{ route('payroll.slip-status', $s) }}" style="display:inline">@csrf
              <input type="hidden" name="status" value="final">
              <button class="btn btn-sm btn-gold" title="نهایی‌سازی این فیش">✔ نهایی</button>
            </form>
            @elseif($s->status === 'final')
            <form method="POST" action="{{ route('payroll.slip-status', $s) }}" style="display:inline">@csrf
              <input type="hidden" name="status" value="draft">
              <button class="btn btn-sm btn-outline" title="بازگشت به پیش‌نویس برای اصلاح">↩</button>
            </form>
            @endif
            @if(auth()->user()->canDelete('payroll'))
            <form method="POST" action="{{ route('payroll.slip-destroy', $s) }}" style="display:inline" onsubmit="return confirm('فیش {{ $s->personnel->full_name }} حذف شود؟ اقساط متصل آزاد می‌شوند.')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger" title="حذف فیش">🗑</button>
            </form>
            @endif
          @endif
        </td>
      </tr>
      @empty
      <tr><td colspan="15" style="text-align:center;color:var(--muted);padding:26px">فیشی محاسبه نشده — دکمه «محاسبه حقوق» را بزنید</td></tr>
      @endforelse
    </table>
  </div>
</div>

{{-- ═══ (v5.14) آرشیو آکاردئونی فیش‌های ماه‌های گذشته ═══ --}}
@if(count($archiveMonths ?? []))
<div class="card" style="margin-top:16px">
  <div class="card-h">🗂 آرشیو فیش‌های حقوقی ({{ count($archiveMonths) }} ماه)</div>
  <div class="card-b">
    @foreach($archiveMonths as $am)
    <details style="border:1px solid var(--border);border-radius:10px;margin-bottom:8px" @if($am->year == $year && $am->month == $month) open @endif>
      <summary style="padding:11px 14px;cursor:pointer;font-weight:700;display:flex;gap:10px;align-items:center;flex-wrap:wrap;list-style:none">
        <span>📅 {{ \App\Models\Payslip::monthName($am->month) }} {{ $am->year }}</span>
        <span class="badge b-gray">{{ $am->n }} فیش</span>
        @if($am->drafts)<span class="badge b-gray" style="background:#fef3c7;color:#92400e">{{ $am->drafts }} پیش‌نویس</span>@endif
        @if($am->finals)<span class="badge b-blue">{{ $am->finals }} نهایی</span>@endif
        @if($am->paids)<span class="badge b-green">{{ $am->paids }} پرداخت‌شده</span>@endif
        <span style="margin-right:auto;font-size:12px;color:var(--muted)">جمع خالص: <strong class="money">{{ number_format($am->total_net) }}</strong> ریال</span>
      </summary>
      <div style="padding:0 14px 12px">
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <a class="btn btn-sm btn-primary" href="{{ route('payroll.index', ['year' => $am->year, 'month' => $am->month]) }}">📂 باز کردن فیش‌های این ماه</a>
          <a class="btn btn-sm btn-outline" href="{{ route('payroll.export', ['year' => $am->year, 'month' => $am->month]) }}">⬇ اکسل</a>
          @if(auth()->user()->hasPermission('payroll.manage') && $am->drafts > 0)
          <form method="POST" action="{{ route('payroll.bulk-finalize') }}" style="display:inline">@csrf
            <input type="hidden" name="year" value="{{ $am->year }}"><input type="hidden" name="month" value="{{ $am->month }}">
            <button class="btn btn-sm btn-gold">✔✔ نهایی‌سازی {{ $am->drafts }} پیش‌نویس</button>
          </form>
          @endif
        </div>
      </div>
    </details>
    @endforeach
  </div>
</div>
@endif
@endsection
