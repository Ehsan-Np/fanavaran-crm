<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تایید کد | CRM فن آوران دریا</title>
<style>
  :root { --navy:#1e3a5f; --accent:#c9a227; --border:#e2e8f0; --muted:#718096; --red:#c53030; --green:#276749; }
  * { margin:0; padding:0; box-sizing:border-box; font-family: Vazirmatn, Tahoma, sans-serif; }
  body { background: linear-gradient(135deg, #16283f 0%, #1e3a5f 60%, #2c5282 100%); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
  .box { background:#fff; border-radius:14px; width:400px; max-width:94vw; overflow:hidden; box-shadow:0 24px 60px rgba(0,0,0,.35); }
  .head { background:var(--navy); color:#fff; padding:28px; text-align:center; }
  .head h1 { font-size:19px; } .head p { font-size:12px; color:#a7bcd6; margin-top:6px; }
  .body { padding:28px; }
  input { width:100%; padding:14px; border:1px solid var(--border); border-radius:8px; font-size:26px; text-align:center; letter-spacing:12px; direction:ltr; font-family:inherit; }
  .btn { width:100%; margin-top:16px; padding:13px; border:none; border-radius:8px; background:var(--accent); color:#1a202c; font-weight:800; font-size:15px; cursor:pointer; font-family:inherit; }
  .alert { padding:11px 14px; border-radius:7px; margin-bottom:14px; font-size:13px; }
  .err { background:#fde8e8; color:var(--red); } .ok { background:#e6f4ea; color:var(--green); }
  .back { display:block; text-align:center; margin-top:14px; font-size:13px; color:var(--muted); }
</style>
</head>
<body>
<div class="box">
  <div class="head">
    <h1>🔐 تایید کد پیامکی</h1>
    <p>کد ارسال‌شده به {{ $mobile }}</p>
  </div>
  <div class="body">
    @if(session('ok'))<div class="alert ok">✓ {{ session('ok') }}</div>@endif
    @if($errors->any())<div class="alert err">@foreach($errors->all() as $e)✗ {{ $e }}<br>@endforeach</div>@endif
    <form method="POST" action="{{ route('login.verify.post') }}">
      @csrf
      <input name="otp" maxlength="6" inputmode="numeric" placeholder="——————" autofocus required>
      <button class="btn">ورود به سامانه</button>
    </form>
    <a class="back" href="{{ route('login') }}">← تغییر شماره / درخواست کد جدید</a>
  </div>
</div>
</body>
</html>
