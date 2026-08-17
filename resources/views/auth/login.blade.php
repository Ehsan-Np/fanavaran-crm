<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ورود | CRM {{ \App\Services\Branding::get('company_name') }}</title>
<link rel="icon" type="image/png" href="{{ \App\Services\Branding::faviconUrl() }}">
<style>
  :root { --navy:#1e3a5f; --accent:#c9a227; --border:#e2e8f0; --muted:#718096; --red:#c53030; --green:#276749; }
  * { margin:0; padding:0; box-sizing:border-box; font-family: Vazirmatn, Tahoma, sans-serif; }
  body { background: linear-gradient(135deg, #16283f 0%, #1e3a5f 60%, #2c5282 100%); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
  .box { background:#fff; border-radius:14px; width:410px; max-width:94vw; overflow:hidden; box-shadow:0 24px 60px rgba(0,0,0,.35); }
  .head { background:var(--navy); color:#fff; padding:26px; text-align:center; }
  .head h1 { font-size:19px; } .head p { font-size:12px; color:#a7bcd6; margin-top:6px; }
  .tabs { display:flex; border-bottom:1px solid var(--border); }
  .tabs button { flex:1; padding:13px; border:none; background:#f8fafc; cursor:pointer; font-family:inherit; font-size:13.5px; font-weight:700; color:var(--muted); border-bottom:3px solid transparent; }
  .tabs button.on { background:#fff; color:var(--navy); border-bottom-color:var(--accent); }
  .body { padding:26px; }
  label { display:block; font-size:13px; color:var(--muted); margin:12px 0 7px; font-weight:600; }
  input { width:100%; padding:13px 15px; border:1px solid var(--border); border-radius:8px; font-family:inherit; font-size:16px; }
  input:focus { outline:2px solid rgba(30,58,95,.3); }
  .btn { width:100%; margin-top:18px; padding:13px; border:none; border-radius:8px; background:var(--accent); color:#1a202c; font-weight:800; font-size:15px; cursor:pointer; font-family:inherit; }
  .btn:hover { filter:brightness(1.05); }
  .alert { padding:11px 14px; border-radius:7px; margin-bottom:14px; font-size:13px; }
  .err { background:#fde8e8; color:var(--red); } .ok { background:#e6f4ea; color:var(--green); }
  .note { margin-top:14px; font-size:11.5px; color:var(--muted); text-align:center; line-height:1.9; }
</style>
</head>
<body>
<div class="box">
  <div class="head">
    @if(\App\Services\Branding::get('login_show_logo') === '1')
    <img src="{{ \App\Services\Branding::logoUrl('full') }}" alt="لوگو" style="max-width:230px;max-height:86px;object-fit:contain;margin-bottom:10px">
    @endif
    <h1 style="font-size:17px">{{ \App\Services\Branding::get('company_name') }} {{ \App\Services\Branding::get('company_type') }}</h1>
    <p>سامانه مدیریت یکپارچه — ورود به حساب</p>
  </div>
  <div class="tabs">
    <button type="button" id="tabPass" class="on" onclick="switchTab('pass')">🔑 رمز عبور</button>
    <button type="button" id="tabOtp" onclick="switchTab('otp')">📲 کد پیامکی</button>
  </div>
  <div class="body">
    @if(session('ok'))<div class="alert ok">✓ {{ session('ok') }}</div>@endif
    @if($errors->any())<div class="alert err">@foreach($errors->all() as $e)✗ {{ $e }}<br>@endforeach</div>@endif

    {{-- ورود با رمز عبور --}}
    <form method="POST" action="{{ route('login.password') }}" id="formPass">
      @csrf
      <label>شماره موبایل</label>
      <input name="mobile" value="{{ old('mobile') }}" placeholder="0917 000 0000" inputmode="tel" style="direction:ltr;text-align:center;letter-spacing:2px" required>
      <label>رمز عبور</label>
      <input name="password" type="password" placeholder="••••••" style="direction:ltr;text-align:center" required>
      <button class="btn">ورود با رمز عبور</button>
    </form>

    {{-- ورود با OTP --}}
    <form method="POST" action="{{ route('login.otp') }}" id="formOtp" style="display:none">
      @csrf
      <label>شماره موبایل</label>
      <input name="mobile" placeholder="0917 000 0000" inputmode="tel" style="direction:ltr;text-align:center;letter-spacing:2px" required>
      <button class="btn">دریافت کد ورود پیامکی</button>
    </form>

    <div class="note">فقط شماره‌های ثبت‌شده در پرونده پرسنلی امکان ورود دارند.<br>روش ورود هر کاربر (رمز / کد پیامکی / هر دو) توسط مدیر قابل تنظیم است.</div>
    <div style="text-align:center;margin-top:12px;font-size:11px;color:#94a3b8">{{ \App\Services\Version::label() }} — {{ \App\Services\Version::fa(\App\Services\Version::date()) }}</div>
  </div>
</div>
<script>
function switchTab(t) {
  document.getElementById('formPass').style.display = t === 'pass' ? '' : 'none';
  document.getElementById('formOtp').style.display = t === 'otp' ? '' : 'none';
  document.getElementById('tabPass').classList.toggle('on', t === 'pass');
  document.getElementById('tabOtp').classList.toggle('on', t === 'otp');
}
@if($errors->has('mobile') && !$errors->has('password')) switchTab('otp'); @endif
</script>
</body>
</html>
