@extends('layouts.app')
@section('title', 'بستن دوره تنخواه — ' . $fund->name)
@section('content')

{{-- 🔒 (v5.46) بستن دوره (تسویه ماهانه/فصلی/سالانه):
     پیش‌نمایش ارقام ← تایید بستن ← قفل رکوردهای دوره + مانده انتقالی --}}

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;font-size:12.5px">
    <span style="font-weight:800;color:var(--navy)">🔒 بستن دوره تنخواه «{{ $fund->name }}»</span>
    <span>تنخواه‌دار: {{ $fund->holder->full_name ?? '' }}</span>
    <span style="margin-right:auto"></span>
    <a class="btn btn-sm btn-outline" href="{{ route('pettycash.show', $fund) }}">↩ دفتر تنخواه</a>
    <a class="btn btn-sm btn-outline" href="{{ route('pettycash.export-accounting', $fund) }}" title="اکسل استاندارد قابل ورود به نرم‌افزار حسابداری">📤 خروجی حسابداری</a>
  </div>
</div>

{{-- انتخاب دوره + پیش‌نمایش --}}
<div class="card" style="border:2px solid var(--accent);background:#fffdf5">
  <div class="card-h">۱) انتخاب دوره و پیش‌نمایش ارقام</div>
  <div class="card-b">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
      <div><label>نوع دوره</label>
        <select name="mode" onchange="pcPeriodMode(this.value)">
          <option value="month" @selected(request('mode', 'month') === 'month')>ماهانه</option>
          <option value="quarter" @selected(request('mode') === 'quarter')>فصلی</option>
          <option value="year" @selected(request('mode') === 'year')>سالانه</option>
        </select>
      </div>
      <div><label>سال شمسی</label>
        <select name="jyear">
          @for($y = $currentJYear + 1; $y >= $currentJYear - 5; $y--)
          <option value="{{ $y }}" @selected((int)request('jyear', $currentJYear) === $y)>{{ $y }}</option>
          @endfor
        </select>
      </div>
      <div id="pcPartMonth" style="{{ request('mode', 'month') === 'month' ? '' : 'display:none' }}"><label>ماه</label>
        <select name="part" {{ request('mode', 'month') === 'month' ? '' : 'disabled' }}>
          @foreach($months as $no => $name)<option value="{{ $no }}" @selected((int)request('part') === $no)>{{ $name }}</option>@endforeach
        </select>
      </div>
      <div id="pcPartQuarter" style="{{ request('mode') === 'quarter' ? '' : 'display:none' }}"><label>فصل</label>
        <select name="part" {{ request('mode') === 'quarter' ? '' : 'disabled' }}>
          @foreach($quarters as $no => $name)<option value="{{ $no }}" @selected((int)request('part') === $no)>{{ $name }}</option>@endforeach
        </select>
      </div>
      <input type="hidden" name="part" value="1" id="pcPartYear" {{ request('mode') === 'year' ? '' : 'disabled' }}>
      <button class="btn btn-primary">👁 پیش‌نمایش دوره</button>
    </form>

    @if($preview)
    <div style="margin-top:14px;border:1px solid var(--border);border-radius:10px;padding:14px;background:#fff">
      <div style="font-weight:800;color:var(--navy);margin-bottom:10px">صورت وضعیت دوره «{{ $preview['label'] }}» ({{ $preview['from'] }} تا {{ $preview['to'] }})</div>
      <div class="grid g4">
        <div class="stat"><div class="num" style="font-size:14px">{{ number_format($preview['opening']) }}</div><div class="lbl">مانده ابتدای دوره (انتقالی)</div></div>
        <div class="stat"><div class="num" style="font-size:14px;color:var(--green)">{{ number_format($preview['charges']) }}</div><div class="lbl">شارژهای دوره ({{ $preview['charges_count'] }})</div></div>
        <div class="stat"><div class="num" style="font-size:14px;color:var(--red)">{{ number_format($preview['expenses']) }}</div><div class="lbl">هزینه‌های معتبر دوره ({{ $preview['expenses_count'] }})</div></div>
        <div class="stat gold"><div class="num" style="font-size:14px">{{ number_format($preview['closing']) }}</div><div class="lbl">مانده انتقالی به دوره بعد</div></div>
      </div>
      @if($preview['already_closed'])
      <div style="color:var(--red);font-size:12.5px;margin-top:8px">⚠ این دوره قبلاً بسته شده است.</div>
      @elseif($preview['pending_count'] > 0)
      <div style="color:#b45309;font-size:12.5px;margin-top:8px">⏳ {{ $preview['pending_count'] }} هزینه این دوره هنوز «در انتظار بررسی» است — پیش از بستن، همه را تایید/رد کنید (صورت وضعیت باید قطعی باشد).</div>
      @elseif($isFinance)
      <form method="POST" action="{{ route('pettycash.periods.close', $fund) }}" style="margin-top:10px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end"
            onsubmit="return confirm('دوره «{{ $preview['label'] }}» بسته شود؟ {{ $preview['expenses_count'] }} هزینه و {{ $preview['charges_count'] }} شارژ قفل می‌شوند و دیگر قابل ویرایش/حذف نیستند (تا بازگشایی).')">
        @csrf
        <input type="hidden" name="mode" value="{{ $preview['mode'] }}">
        <input type="hidden" name="jyear" value="{{ $preview['jyear'] }}">
        <input type="hidden" name="part" value="{{ $preview['part'] }}">
        <div style="flex:1;min-width:220px"><label>یادداشت تسویه (اختیاری)</label><input name="notes" placeholder="مثلاً: تسویه با حسابداری در جلسه ماهانه"></div>
        <button class="btn btn-danger">🔒 بستن قطعی دوره و قفل رکوردها</button>
      </form>
      @else
      <div style="color:var(--muted);font-size:12px;margin-top:8px">بستن دوره فقط توسط حسابداری انجام می‌شود.</div>
      @endif
    </div>
    @endif
  </div>
</div>

{{-- دوره‌های بسته‌شده --}}
<div class="card">
  <div class="card-h">۲) دوره‌های بسته‌شده ({{ $periods->count() }})</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12px">
      <tr><th>دوره</th><th>بازه</th><th>مانده ابتدا</th><th>شارژها</th><th>هزینه‌ها</th><th>مانده انتقالی</th><th>بسته توسط</th><th>اقدام</th></tr>
      @forelse($periods as $p)
      <tr>
        <td><strong>🔒 {{ $p->period_label }}</strong></td>
        <td style="white-space:nowrap">{{ $p->from_jdate }} تا {{ $p->to_jdate }}</td>
        <td>{{ number_format((float)$p->opening_balance) }}</td>
        <td style="color:var(--green)">{{ number_format((float)$p->total_charges) }} <span style="color:var(--muted)">({{ $p->charges_count }})</span></td>
        <td style="color:var(--red)">{{ number_format((float)$p->total_expenses) }} <span style="color:var(--muted)">({{ $p->expenses_count }})</span></td>
        <td style="font-weight:800">{{ number_format((float)$p->closing_balance) }}</td>
        <td>{{ $p->closedBy->name ?? '—' }}<br><span style="font-size:10px;color:var(--muted)">{{ $p->closed_at ? \Morilog\Jalali\Jalalian::fromDateTime($p->closed_at)->format('Y/m/d H:i') : '' }}</span></td>
        <td style="white-space:nowrap">
          <a class="btn btn-sm btn-gold" href="{{ route('pettycash.periods.print', [$fund, $p]) }}" target="_blank">🖨 صورت وضعیت</a>
          @if($isFinance)
          <form method="POST" action="{{ route('pettycash.periods.reopen', [$fund, $p]) }}" style="display:inline"
                onsubmit="return confirm('دوره «{{ $p->period_label }}» بازگشایی شود؟ رکوردها از قفل خارج و دوباره قابل ویرایش می‌شوند.')">
            @csrf<button class="btn btn-sm btn-outline" style="color:var(--red)">🔓 بازگشایی</button>
          </form>
          @endif
        </td>
      </tr>
      @empty
      <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px">هنوز دوره‌ای بسته نشده — با پیش‌نمایش بالا شروع کنید</td></tr>
      @endforelse
    </table>
  </div>
</div>

<script>
function pcPeriodMode(mode) {
  document.getElementById('pcPartMonth').style.display = mode === 'month' ? '' : 'none';
  document.querySelector('#pcPartMonth select').disabled = mode !== 'month';
  document.getElementById('pcPartQuarter').style.display = mode === 'quarter' ? '' : 'none';
  document.querySelector('#pcPartQuarter select').disabled = mode !== 'quarter';
  document.getElementById('pcPartYear').disabled = mode !== 'year';
}
</script>
@endsection
