<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تایید کد | CRM {{ \App\Services\Branding::get('company_name') }}</title>
<link rel="icon" type="image/png" href="{{ \App\Services\Branding::faviconUrl() }}">
<style>:root{--navy:{{ \App\Services\Branding::get('color_primary') }};--navy-dark:{{ \App\Services\Branding::get('color_primary_dark') }};--navy-light:#2c5282;--accent:{{ \App\Services\Branding::get('color_accent') }};--border:#e2e8f0;--muted:#718096;--red:#c53030;--green:#276749;--bg:#f1f5f9;--text:#1a202c}</style>
<link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v={{ \App\Services\Version::current() }}">
</head>
<body class="auth-body">
<div class="auth-box !w-[400px]">
  <div class="auth-head">
    <h1>🔐 تایید کد پیامکی</h1>
    <p>کد ارسال‌شده به {{ $mobile }}</p>
  </div>
  <div class="auth-form">
    @if(session('ok'))<div class="alert ok">✓ {{ session('ok') }}</div>@endif
    @if($errors->any())<div class="alert err">@foreach($errors->all() as $e)✗ {{ $e }}<br>@endforeach</div>@endif
    <form method="POST" action="{{ route('login.verify.post') }}">
      @csrf
      <input name="otp" maxlength="6" inputmode="numeric" placeholder="——————" autofocus required
             dir="ltr" class="!text-[26px] text-center !tracking-[12px] !py-3.5">
      <button class="auth-btn">ورود به سامانه</button>
    </form>
    <a href="{{ route('login') }}" class="block text-center mt-3.5 text-[13px] no-underline" style="color:var(--muted)">← تغییر شماره / درخواست کد جدید</a>
  </div>
</div>
</body>
</html>
