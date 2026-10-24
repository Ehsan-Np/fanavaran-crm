<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ثبت‌نام پرسنل | CRM {{ \App\Services\Branding::get('company_name') }}</title>
<link rel="icon" type="image/png" href="{{ \App\Services\Branding::faviconUrl() }}">
<style>:root{--navy:{{ \App\Services\Branding::get('color_primary') }};--navy-dark:{{ \App\Services\Branding::get('color_primary_dark') }};--navy-light:#2c5282;--accent:{{ \App\Services\Branding::get('color_accent') }};--border:#e2e8f0;--muted:#718096;--red:#c53030;--green:#276749;--bg:#f1f5f9;--text:#1a202c}</style>
<link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v={{ \App\Services\Version::current() }}">
</head>
<body class="auth-body">
<div class="auth-box !w-[450px]">
  <div class="auth-head">
    <h1>📝 ثبت‌نام پرسنل — {{ \App\Services\Branding::get('company_name') }}</h1>
    <p>ویژه پرسنل دارای پرونده در واحد اداری</p>
  </div>
  <div class="auth-form">
    @if(session('ok'))<div class="alert ok">✓ {{ session('ok') }}</div>@endif
    @if($errors->any())<div class="alert err">@foreach($errors->all() as $e)✗ {{ $e }}<br>@endforeach</div>@endif

    <div class="auth-steps">
      <b>مراحل فعال‌سازی حساب:</b><br>
      ۱) شماره موبایل و کد ملی ثبت‌شده در پرونده پرسنلی + رمز دلخواه را وارد کنید<br>
      ۲) مدیر سامانه حساب شما را تایید می‌کند<br>
      ۳) پیامک تایید + لینک‌های فعال‌سازی ربات (بله/تلگرام/روبیکا) دریافت می‌کنید
    </div>

    <form method="POST" action="{{ route('register.post') }}">
      @csrf
      <label>شماره موبایل (ثبت‌شده در پرونده پرسنلی) *</label>
      <input name="mobile" value="{{ old('mobile') }}" placeholder="0917 000 0000" inputmode="tel" dir="ltr" class="text-center tracking-[2px]" required>
      <label>کد ملی (برای احراز هویت) *</label>
      <input name="national_code" value="{{ old('national_code') }}" placeholder="کد ملی ۱۰ رقمی" inputmode="numeric" dir="ltr" class="text-center tracking-[2px]" required>
      <label>رمز عبور دلخواه (حداقل ۸ کاراکتر) *</label>
      <input name="password" type="password" placeholder="••••••••" dir="ltr" class="text-center" required minlength="8">
      <label>تکرار رمز عبور *</label>
      <input name="password_confirmation" type="password" placeholder="••••••••" dir="ltr" class="text-center" required minlength="8">
      <button class="auth-btn">📝 ثبت‌نام و ارسال برای تایید مدیر</button>
    </form>

    <a href="{{ route('login') }}" class="block text-center mt-3.5 text-[13px] no-underline" style="color:var(--navy)">← بازگشت به صفحه ورود</a>
  </div>
</div>
</body>
</html>
