@extends('layouts.app')
@section('title', '🏛 داشبورد مدیرعامل')
@section('content')

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:14px">
  <div style="color:var(--muted);font-size:13px">وضعیت امروز شرکت — {{ $now->format('%A، %d %B %Y') }} | همه مبالغ به <b>ریال</b></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    {{-- ⚡ (v5.55) آمار با کش کوتاه — این دکمه محاسبه تازه می‌گیرد --}}
    <a href="{{ route('executive.index', ['fresh' => 1]) }}" class="btn btn-sm btn-outline">🔄 بروزرسانی آمار</a>
    {{-- ☀️ (v5.55) خلاصه صبحگاهی --}}
    <form method="POST" action="{{ route('executive.digest') }}" style="display:inline"
          onsubmit="return confirm('خلاصه صبحگاهی همین حالا به گیرندگان اطلاع‌رسانی مدیریت (پیامک/ربات) ارسال شود؟')">
      @csrf<button class="btn btn-sm btn-primary" title="{{ $digestEnabled ? 'ارسال خودکار روزانه ۷ صبح فعال است' : 'ارسال خودکار خاموش است — از تنظیمات ← پیشرفته فعال کنید' }}">☀️ ارسال خلاصه صبحگاهی {{ $digestEnabled ? '' : '(خودکار: خاموش)' }}</button>
    </form>
    <button class="btn btn-sm btn-outline" onclick="window.print()">🖨 چاپ</button>
  </div>
</div>
@if(session('ok'))<div class="alert alert-ok">{{ session('ok') }}</div>@endif

{{-- ═══ ردیف ۱: نقدینگی ═══ --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;margin-bottom:12px">
  <a href="{{ route('pettycash.index') }}" style="text-decoration:none;color:inherit">
    <div class="card" style="border-right:4px solid #1e8449">
      <div class="card-b">
        <div style="color:var(--muted);font-size:12px">💰 مانده کل تنخواه‌ها ({{ $funds->count() }} صندوق فعال)</div>
        <div style="font-size:22px;font-weight:800;color:#1e8449">{{ number_format($pettyTotal) }}</div>
        @foreach($funds->take(3) as $f)
          <div style="font-size:11.5px;color:var(--muted)">{{ $f->name }}: {{ number_format((float) $f->balance) }}</div>
        @endforeach
      </div>
    </div>
  </a>
  <a href="{{ route('gl.trial') }}" style="text-decoration:none;color:inherit">
    <div class="card" style="border-right:4px solid #2e86c1">
      <div class="card-b">
        <div style="color:var(--muted);font-size:12px">🏦 حساب‌های نقد دفتر کل (گروه ۱۱)</div>
        <div style="font-size:22px;font-weight:800;color:#2e86c1">{{ number_format($glCash) }}</div>
        @foreach($cashRows->take(3) as $c)
          <div style="font-size:11.5px;color:var(--muted)">{{ $c['name'] }}: {{ number_format($c['balance']) }}</div>
        @endforeach
        @if(!$cashRows->count())<div style="font-size:11.5px;color:var(--muted)">هنوز سندی ثبت نشده</div>@endif
      </div>
    </div>
  </a>
  <a href="{{ route('cheques.index') }}" style="text-decoration:none;color:inherit">
    <div class="card" style="border-right:4px solid {{ $dueCheques->count() ? '#c0392b' : '#7f8c9b' }}">
      <div class="card-b">
        <div style="color:var(--muted);font-size:12px">🧾 چک‌های سررسید ۷ روز آینده</div>
        <div style="font-size:22px;font-weight:800;color:{{ $dueCheques->count() ? '#c0392b' : '#1e8449' }}">
          {{ $dueCheques->count() }} فقره — {{ number_format((float) $dueCheques->sum('amount')) }}</div>
        @foreach($dueCheques->take(3) as $ch)
          <div style="font-size:11.5px;color:var(--muted)">{{ $ch->due_jdate }} | {{ $ch->party_name }} | {{ number_format((float) $ch->amount) }}</div>
        @endforeach
      </div>
    </div>
  </a>
</div>

{{-- ═══ ردیف ۲: عملیات ═══ --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;margin-bottom:12px">
  <a href="{{ route('production.index') }}" style="text-decoration:none;color:inherit">
    <div class="card" style="border-right:4px solid #7d3c98">
      <div class="card-b">
        <div style="color:var(--muted);font-size:12px">🏭 تولید ۷ روز اخیر</div>
        <div style="font-size:17px;font-weight:800">پودر: {{ number_format((float) ($prod->powder ?? 0)) }} kg</div>
        <div style="font-size:17px;font-weight:800">روغن: {{ number_format((float) ($prod->oil ?? 0)) }} kg</div>
        <div style="font-size:11.5px;color:var(--muted)">{{ $openBatches }} بچ در جریان</div>
      </div>
    </div>
  </a>
  <a href="{{ route('weighbridge.index') }}" style="text-decoration:none;color:inherit">
    <div class="card" style="border-right:4px solid #b9770e">
      <div class="card-b">
        <div style="color:var(--muted);font-size:12px">⚖️ باسکول امروز</div>
        <div style="font-size:22px;font-weight:800">{{ (int) ($weighToday->n ?? 0) }} قبض</div>
        <div style="font-size:13px;color:var(--muted)">وزن خالص: {{ number_format((float) ($weighToday->net ?? 0)) }} kg</div>
      </div>
    </div>
  </a>
  <a href="{{ route('attendance.index') }}" style="text-decoration:none;color:inherit">
    <div class="card" style="border-right:4px solid #148f77">
      <div class="card-b">
        <div style="color:var(--muted);font-size:12px">👥 حضور امروز</div>
        <div style="font-size:22px;font-weight:800">{{ $presentToday }} <small style="font-size:13px;color:var(--muted)">از {{ $activePersonnel }} پرسنل فعال</small></div>
      </div>
    </div>
  </a>
  <a href="{{ route('payroll.index', ['year' => $py, 'month' => $pm]) }}" style="text-decoration:none;color:inherit">
    <div class="card" style="border-right:4px solid #34495e">
      <div class="card-b">
        <div style="color:var(--muted);font-size:12px">💵 حقوق {{ \App\Models\Payslip::monthName($pm) }} {{ $py }}</div>
        <div style="font-size:17px;font-weight:800">{{ number_format((float) ($slips->total ?? 0)) }}</div>
        <div style="font-size:11.5px;color:var(--muted)">{{ (int) ($slips->finals ?? 0) }} نهایی | {{ (int) ($slips->drafts ?? 0) }} پیش‌نویس</div>
      </div>
    </div>
  </a>
</div>

{{-- ═══ ردیف ۳: در انتظار اقدام ═══ --}}
<div class="card">
  <div class="card-h">⏳ در انتظار اقدام</div>
  <div class="card-b" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px">
    <a href="{{ route('requests.advances') }}" class="btn btn-outline" style="justify-content:space-between;display:flex">
      📥 درخواست مالی معطل <b style="color:{{ $pendingMoney ? '#c0392b' : '#1e8449' }}">{{ $pendingMoney }}</b></a>
    <a href="{{ route('requests.leaves') }}" class="btn btn-outline" style="justify-content:space-between;display:flex">
      🌴 مرخصی معطل <b style="color:{{ $pendingLeaves ? '#c0392b' : '#1e8449' }}">{{ $pendingLeaves }}</b></a>
    <a href="{{ route('pettycash.index') }}" class="btn btn-outline" style="justify-content:space-between;display:flex">
      💵 هزینه تنخواه در انتظار بازبینی <b style="color:{{ $pendingExpenses ? '#c0392b' : '#1e8449' }}">{{ $pendingExpenses }}</b></a>
    <a href="{{ route('users.index') }}" class="btn btn-outline" style="justify-content:space-between;display:flex">
      👤 کاربر در انتظار تایید <b style="color:{{ $pendingUsers ? '#c0392b' : '#1e8449' }}">{{ $pendingUsers }}</b></a>
  </div>
</div>

<div style="margin-top:10px;font-size:11.5px;color:var(--muted)">
  ℹ این صفحه فقط «نمایشی» است — با کلیک روی هر کارت به ماژول مربوط می‌روید. برای نمودارهای روند ۱۲ ماهه به
  <a href="{{ route('bi.index') }}">📊 هوش تجاری (BI)</a> مراجعه کنید.
</div>
@endsection
