<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ورود | CRM {{ \App\Services\Branding::get('company_name') }}</title>
<link rel="icon" type="image/png" href="{{ \App\Services\Branding::faviconUrl() }}">
{{-- 🎨 (v5.50) استایل واحد Tailwind — بدون style داخلی تکراری --}}
<style>:root{--navy:{{ \App\Services\Branding::get('color_primary') }};--navy-dark:{{ \App\Services\Branding::get('color_primary_dark') }};--navy-light:#2c5282;--accent:{{ \App\Services\Branding::get('color_accent') }};--border:#e2e8f0;--muted:#718096;--red:#c53030;--green:#276749;--bg:#f1f5f9;--text:#1a202c}</style>
<link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v={{ \App\Services\Version::current() }}">
</head>
<body class="auth-body">
<div class="auth-box">
  <div class="auth-head">
    @if(\App\Services\Branding::get('login_show_logo') === '1')
    <img src="{{ \App\Services\Branding::logoUrl('full') }}" alt="لوگو" class="max-w-[230px] max-h-[86px] object-contain mb-2.5 mx-auto">
    @endif
    <h1 class="text-[17px]">{{ \App\Services\Branding::get('company_name') }} {{ \App\Services\Branding::get('company_type') }}</h1>
    <p>سامانه مدیریت یکپارچه — ورود به حساب</p>
  </div>
  <div class="auth-tabs">
    <button type="button" id="tabPass" class="on" onclick="switchTab('pass')">🔑 رمز عبور</button>
    <button type="button" id="tabOtp" onclick="switchTab('otp')">📲 کد پیامکی</button>
  </div>
  <div class="auth-form">
    @if(session('ok'))<div class="alert ok">✓ {{ session('ok') }}</div>@endif
    @if($errors->any())<div class="alert err">@foreach($errors->all() as $e)✗ {{ $e }}<br>@endforeach</div>@endif

    {{-- ورود با رمز عبور --}}
    <form method="POST" action="{{ route('login.password') }}" id="formPass">
      @csrf
      <label>شماره موبایل</label>
      <input name="mobile" value="{{ old('mobile') }}" placeholder="0917 000 0000" inputmode="tel" dir="ltr" class="text-center tracking-[2px]" required>
      <label>رمز عبور</label>
      <input name="password" type="password" placeholder="••••••" dir="ltr" class="text-center" required>
      <button class="auth-btn">ورود با رمز عبور</button>
    </form>

    {{-- ورود با OTP --}}
    <form method="POST" action="{{ route('login.otp') }}" id="formOtp" class="hidden">
      @csrf
      <label>شماره موبایل</label>
      <input name="mobile" placeholder="0917 000 0000" inputmode="tel" dir="ltr" class="text-center tracking-[2px]" required>
      <button class="auth-btn">دریافت کد ورود پیامکی</button>
    </form>

    {{-- 📝 ثبت‌نام پرسنل جدید --}}
    <a href="{{ route('register') }}" class="block text-center mt-3.5 py-[11px] px-3 rounded-lg border-[1.5px] border-dashed font-bold text-[13.5px] no-underline"
       style="border-color:var(--accent);color:var(--navy)">
      📝 پرسنل جدید هستید؟ ثبت‌نام کنید (با تعیین رمز دلخواه)
    </a>

    <div class="auth-note">فقط شماره‌های ثبت‌شده در پرونده پرسنلی امکان ورود دارند.<br>روش ورود هر کاربر (رمز / کد پیامکی / هر دو) توسط مدیر قابل تنظیم است.</div>
    <div class="text-center mt-3 text-[11px] text-slate-400">{{ \App\Services\Version::label() }} — {{ \App\Services\Version::fa(\App\Services\Version::date()) }}</div>
  </div>
</div>
<script>
function switchTab(t) {
  document.getElementById('formPass').classList.toggle('hidden', t !== 'pass');
  document.getElementById('formOtp').classList.toggle('hidden', t !== 'otp');
  document.getElementById('tabPass').classList.toggle('on', t === 'pass');
  document.getElementById('tabOtp').classList.toggle('on', t === 'otp');
}
@if($errors->has('mobile') && !$errors->has('password')) switchTab('otp'); @endif
</script>
</body>
</html>
