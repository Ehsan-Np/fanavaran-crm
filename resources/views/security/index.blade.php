@extends('layouts.app')
@section('title', 'امنیت حساب — ورود دومرحله‌ای')
@section('content')

<div class="grid g2" style="max-width:900px">
  <div class="card">
    <div class="card-h">🔐 ورود دومرحله‌ای (TOTP)</div>
    <div class="card-b">
      @if($user->totp_enabled)
        <div class="alert alert-ok">✓ ورود دومرحله‌ای <strong>فعال</strong> است — هنگام ورود، کد اپ Authenticator خواسته می‌شود.</div>
        <form method="POST" action="{{ route('security.disable') }}">
          @csrf
          <div style="display:flex;gap:8px">
            <input type="password" name="password" placeholder="رمز عبور برای غیرفعال‌سازی" required style="flex:1">
            <button class="btn btn-danger">غیرفعال‌سازی</button>
          </div>
        </form>
      @else
        <ol style="font-size:13px;line-height:2.4;margin:0 18px 12px 0">
          <li>اپ <strong>Google Authenticator</strong> یا <strong>Aegis</strong> را نصب کنید.</li>
          <li>QR زیر را اسکن کنید (یا کلید را دستی وارد کنید).</li>
          <li>کد ۶ رقمی اپ را وارد و تایید کنید.</li>
        </ol>
        <div style="text-align:center;margin-bottom:12px">
          <img src="{{ $qr }}" style="width:180px;height:180px;border:1px solid var(--border);border-radius:10px">
          <div style="font-family:monospace;font-size:12px;direction:ltr;margin-top:6px;color:var(--muted)">{{ $secret }}</div>
        </div>
        <form method="POST" action="{{ route('security.enable') }}">
          @csrf
          <div style="display:flex;gap:8px">
            <input name="code" placeholder="کد ۶ رقمی اپ" required inputmode="numeric" style="flex:1;text-align:center;letter-spacing:4px;font-size:16px">
            <button class="btn btn-gold">✓ فعال‌سازی</button>
          </div>
        </form>
      @endif
    </div>
  </div>

  <div class="card" style="align-self:flex-start">
    <div class="card-h">📱 نشست‌های فعال</div>
    <div class="card-b">
      <p style="font-size:13px;line-height:2.2;color:var(--muted);margin-bottom:12px">
        اگر در دستگاه دیگری (کافی‌نت، گوشی قدیمی...) وارد شده‌اید و نگران هستید، با یک کلیک همه نشست‌های دیگر بسته می‌شوند — فقط همین مرورگر می‌ماند.
      </p>
      <form method="POST" action="{{ route('security.logout-all') }}" onsubmit="return confirm('همه دستگاه‌های دیگر خارج شوند؟')">
        @csrf
        <button class="btn btn-danger" style="width:100%">🚪 خروج از همه دستگاه‌های دیگر</button>
      </form>
      <div style="font-size:11.5px;color:var(--muted);margin-top:10px">آخرین ورود: {{ $user->last_login_at ? \Morilog\Jalali\Jalalian::fromDateTime($user->last_login_at)->format('Y/m/d H:i') : '—' }} از IP {{ $user->last_login_ip ?: '—' }}</div>

      {{-- 🖥 (v5.57) نشست‌های من — قطع تکی هر دستگاه --}}
      @if(($mySessions ?? collect())->count())
      <hr style="margin:14px 0;border:none;border-top:1px dashed #cbd5e0">
      <div style="font-weight:700;font-size:13px;margin-bottom:8px">🖥 دستگاه‌های واردشده با حساب شما</div>
      @foreach($mySessions as $s)
        @php $isMe = $s->sid === ($currentSid ?? ''); @endphp
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;border:1px solid #e2e8f0;border-radius:8px;padding:8px 10px;margin-bottom:6px;{{ $isMe ? 'background:#eef6ff' : '' }}">
          <div style="font-size:12px;min-width:0">
            <b>{{ $s->device_label }}</b> {{ $isMe ? '— همین دستگاه' : '' }}<br>
            <span style="color:var(--muted);direction:ltr;display:inline-block">{{ $s->ip }}</span>
            <span style="color:var(--muted)"> | آخرین فعالیت: {{ $s->last_seen ? \Morilog\Jalali\Jalalian::fromDateTime($s->last_seen)->format('m/d H:i') : '—' }}</span>
          </div>
          @unless($isMe)
          <form method="POST" action="{{ route('security.kill-session', $s) }}" onsubmit="return confirm('این دستگاه قطع شود؟')">@csrf
            <button class="btn btn-sm btn-danger">🔌 قطع</button>
          </form>
          @endunless
        </div>
      @endforeach
      @endif
    </div>
  </div>
</div>
@endsection
