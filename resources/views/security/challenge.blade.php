<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تایید دومرحله‌ای</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:Tahoma,'Vazirmatn',sans-serif; background:#f1f5f9; display:flex; align-items:center; justify-content:center; min-height:100vh; }
  .box { background:#fff; border-radius:16px; box-shadow:0 8px 30px rgba(0,0,0,.1); padding:36px; max-width:380px; width:100%; text-align:center; }
  h1 { font-size:17px; color:#1e3a5f; margin-bottom:8px; }
  p { font-size:13px; color:#64748b; margin-bottom:18px; line-height:2; }
  input { width:100%; padding:14px; border:1px solid #e2e8f0; border-radius:10px; text-align:center; font-size:22px; letter-spacing:8px; font-family:inherit; }
  button { width:100%; margin-top:12px; padding:13px; border:none; border-radius:10px; background:#c9a227; font-family:inherit; font-size:15px; font-weight:700; cursor:pointer; }
  .err { background:#fde8e8; color:#c53030; border-radius:8px; padding:10px; font-size:12.5px; margin-bottom:12px; }
</style>
</head>
<body>
<div class="box">
  <div style="font-size:40px;margin-bottom:8px">🔐</div>
  <h1>تایید دومرحله‌ای</h1>
  <p>کد ۶ رقمی اپ Authenticator خود را وارد کنید</p>
  @if(session('err'))<div class="err">{{ session('err') }}</div>@endif
  <form method="POST" action="{{ route('security.challenge.verify') }}">
    @csrf
    <input name="code" inputmode="numeric" maxlength="6" autofocus required placeholder="——————">
    <button>ورود</button>
  </form>
</div>
</body>
</html>
