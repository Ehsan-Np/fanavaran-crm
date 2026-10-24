@extends('layouts.app')
@section('title', 'داشبورد تنخواه')
@section('content')

{{-- 📊 (v5.46) داشبورد تنخواه: روند ماهانه + سهم دسته‌ها + مقایسه تنخواه‌ها + مخاطبین پرمراوده --}}

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;font-size:12.5px">
    <span style="font-weight:800;color:var(--navy);font-size:15px">📊 داشبورد تنخواه — دید مدیریتی یک‌نگاهی</span>
    <span class="badge b-blue">{{ $periodsCount }} دوره بسته‌شده</span>
    <span style="margin-right:auto"></span>
    @if($isFinance)
    <form method="POST" action="{{ route('pettycash.run-alerts') }}" style="display:inline">
      @csrf<button class="btn btn-sm btn-gold" title="بررسی مانده کم و هزینه‌های معطل همه تنخواه‌ها + پیامک هشدار">🔔 اجرای هشدارها</button>
    </form>
    @endif
    <a class="btn btn-sm btn-outline" href="{{ route('pettycash.index') }}">💼 تنخواه‌ها</a>
  </div>
</div>

{{-- روند ۱۲ ماه اخیر (نمودار میله‌ای CSS خالص — بدون CDN) --}}
<div class="card">
  <div class="card-h">📈 روند ماهانه: هزینه (قرمز) و شارژ (سبز) — ۱۲ ماه اخیر</div>
  <div class="card-b">
    @php $maxV = max(1, $trend->max(fn ($t) => max($t['expenses'], $t['charges']))); @endphp
    @if($trend->count())
    <div style="display:flex;gap:10px;align-items:flex-end;height:190px;padding:10px 4px;overflow-x:auto">
      @foreach($trend as $t)
      <div style="flex:1;min-width:64px;display:flex;flex-direction:column;align-items:center;gap:4px">
        <div style="display:flex;gap:3px;align-items:flex-end;height:140px">
          <div title="هزینه: {{ number_format($t['expenses']) }} ریال ({{ $t['count'] }} مورد)"
               style="width:20px;background:#dc2626;border-radius:3px 3px 0 0;height:{{ max(2, round($t['expenses'] / $maxV * 135)) }}px"></div>
          <div title="شارژ: {{ number_format($t['charges']) }} ریال"
               style="width:20px;background:#16a34a;border-radius:3px 3px 0 0;height:{{ max(2, round($t['charges'] / $maxV * 135)) }}px"></div>
        </div>
        <div style="font-size:10px;color:var(--muted);white-space:nowrap">{{ $t['label'] }}</div>
        <div style="font-size:9.5px;color:var(--red)">{{ $t['expenses'] ? number_format($t['expenses'] / 1000000, 1) . 'م' : '—' }}</div>
      </div>
      @endforeach
    </div>
    @else
    <div style="color:var(--muted);text-align:center;padding:26px">هنوز داده‌ای ثبت نشده</div>
    @endif
  </div>
</div>

<div class="grid g2" style="align-items:start">
  {{-- سهم دسته‌ها --}}
  <div class="card">
    <div class="card-h">🏷 سهم دسته‌های هزینه (کل معتبرها)</div>
    <div class="card-b">
      @php $catMax = max(1, (int) $byCategory->max('total')); $catSum = max(1, (int) $byCategory->sum('total')); @endphp
      @forelse($byCategory as $c)
      <div style="margin-bottom:8px">
        <div style="display:flex;justify-content:space-between;font-size:12px">
          <span>{{ $c->cat }} <span style="color:var(--muted)">({{ $c->cnt }} مورد)</span></span>
          <b>{{ number_format((float)$c->total) }} ریال — {{ round($c->total / $catSum * 100) }}٪</b>
        </div>
        <div style="background:#eef2f7;border-radius:5px;height:10px;overflow:hidden">
          <div style="background:linear-gradient(90deg,#1e3a5f,#c9a227);height:100%;width:{{ max(2, round($c->total / $catMax * 100)) }}%"></div>
        </div>
      </div>
      @empty
      <div style="color:var(--muted);text-align:center;padding:20px">هزینه‌ای ثبت نشده</div>
      @endforelse
    </div>
  </div>

  {{-- مقایسه تنخواه‌ها --}}
  <div class="card">
    <div class="card-h">💼 مقایسه تنخواه‌ها</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table style="font-size:12px">
        <tr><th>تنخواه</th><th>تنخواه‌دار</th><th>مانده (ریال)</th><th>جمع هزینه</th><th>در انتظار</th></tr>
        @foreach($funds as $f)
        <tr>
          <td><strong>{{ $f['name'] }}</strong></td>
          <td>{{ $f['holder'] }}</td>
          <td style="color:{{ $f['balance'] < 0 ? 'var(--red)' : 'var(--green)' }};font-weight:700">{{ number_format($f['balance']) }}</td>
          <td>{{ number_format($f['expenses']) }}</td>
          <td>@if($f['pending'])<span class="badge b-gold">{{ $f['pending'] }}</span>@else —@endif</td>
        </tr>
        @endforeach
      </table>
    </div>
  </div>
</div>

{{-- مخاطبین پرمراوده --}}
<div class="card">
  <div class="card-h">👥 ۵ مخاطب پرمراوده</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12px">
      <tr><th>مخاطب</th><th>تراکنش مشترک</th><th>واریز او (ریال)</th><th>پرداخت من (ریال)</th><th></th></tr>
      @forelse($topContacts as $tc)
      <tr>
        <td><strong>👤 {{ $tc['name'] }}</strong></td>
        <td>{{ number_format($tc['count']) }}</td>
        <td style="color:var(--green)">{{ number_format($tc['deposit']) }}</td>
        <td style="color:var(--red)">{{ number_format($tc['withdrawal']) }}</td>
        <td>@if($tc['fund_id'])<a class="btn btn-sm btn-outline" href="{{ route('pettycash.contacts.show', [$tc['fund_id'], $tc['id']]) }}">پروفایل</a>@endif</td>
      </tr>
      @empty
      <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:22px">مخاطبی به تراکنش‌ها متصل نشده — از «دفترچه مخاطبین ← همگام‌سازی خودکار» شروع کنید</td></tr>
      @endforelse
    </table>
  </div>
</div>
@endsection
