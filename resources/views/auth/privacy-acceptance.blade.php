<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>پذیرش سیاست‌نامه حریم خصوصی</title>
<link rel="icon" href="{{ \App\Services\Branding::faviconUrl() }}">
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  :root { --navy:#1e3a5f; --gold:#c9a227; --muted:#64748b; --red:#b91c1c; --green:#166534; }
  body { background:linear-gradient(135deg,#16283f,#1e3a5f 60%,#2c5282); min-height:100vh; padding:24px 12px; }
  /* (v5.22) بدون محدودیت عرض — دقیقاً متناسب با صفحه */
  .wrap { width:100%; margin:0 auto; background:#fff; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px rgba(0,0,0,.35); }
  .head { background:var(--navy); color:#fff; padding:20px; text-align:center; }
  .head h1 { font-size:17px; }
  .head p { font-size:12px; color:#a7bcd6; margin-top:5px; }
  .policy { max-height:52vh; overflow-y:auto; padding:20px 24px; border-bottom:2px solid #e2e8f0; background:#fcfcfd; }
  .actions { padding:20px 24px; }
  .alert-ok { background:#f0fdf4; border:1px solid #86efac; color:var(--green); border-radius:8px; padding:10px 14px; font-size:13px; margin-bottom:12px; }
  .alert-err { background:#fef2f2; border:1px solid #fca5a5; color:var(--red); border-radius:8px; padding:10px 14px; font-size:13px; margin-bottom:12px; }
  label.chk { display:flex; gap:10px; align-items:flex-start; font-size:13px; line-height:2; background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:12px; cursor:pointer; }
  input[type=text] { width:180px; padding:11px; border:1px solid #cbd5e1; border-radius:8px; font-family:inherit; font-size:16px; text-align:center; direction:ltr; letter-spacing:4px; }
  .btn { padding:11px 26px; border:none; border-radius:8px; font-family:inherit; font-weight:800; font-size:14px; cursor:pointer; }
  .btn-gold { background:var(--gold); color:#1a202c; }
  .btn-outline { background:#fff; border:1.5px solid var(--navy); color:var(--navy); }
  .row { display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-top:14px; }
</style>
</head>
<body>
<div class="wrap">
  <div class="head">
    <img src="{{ \App\Services\Branding::logoUrl('full') }}" alt="" style="max-width:190px;max-height:56px;object-fit:contain;margin-bottom:8px">
    <h1>🔐 پذیرش سیاست‌نامه حریم خصوصی — الزامی پیش از اولین ورود</h1>
    <p>{{ $user->name }} عزیز؛ به دلیل سطح دسترسی شما به داده‌های شخصی و مالی، مطالعه و امضای پیامکی این سیاست‌نامه الزامی است.</p>
  </div>

  <div class="policy" id="policyBox">
    @include('settings.privacy-policy-text')
  </div>

  <div class="actions">
    @if(session('ok'))<div class="alert-ok">{{ session('ok') }}</div>@endif
    @if(session('err'))<div class="alert-err">{{ session('err') }}</div>@endif
    @if($errors->any())<div class="alert-err">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ route('privacy.acceptance.verify') }}">
      @csrf
      <label class="chk">
        <input type="checkbox" name="confirm_read" value="1" style="width:20px;height:20px;flex-shrink:0;margin-top:4px" {{ session('otp_sent') ? '' : '' }}>
        <span>تایید می‌کنم که <strong>متن کامل سیاست‌نامه حریم خصوصی</strong> را مطالعه کرده‌ام، تعهدات بند ۴ (عدم افشا، استفاده در حدود وظایف، محرمانگی رمز عبور) را می‌پذیرم و می‌دانم پذیرش با کد پیامکی، طبق ماده ۷ قانون تجارت الکترونیکی در حکم <strong>امضای الکترونیکی معتبر</strong> من است.</span>
      </label>

      <div class="row">
        <button type="submit" form="sendOtpForm" class="btn btn-outline">📱 ارسال کد امضا به {{ $user->mobile }}</button>
        <input type="text" name="otp" maxlength="6" placeholder="——————" inputmode="numeric" autocomplete="one-time-code">
        <button class="btn btn-gold">✍️ امضا و ورود به سامانه</button>
        <a href="#" onclick="event.preventDefault();document.getElementById('lg').submit()" style="font-size:12px;color:var(--muted)">خروج</a>
      </div>
    </form>
    <form id="sendOtpForm" method="POST" action="{{ route('privacy.acceptance.otp') }}">@csrf</form>
    <form id="lg" method="POST" action="{{ url('logout') }}">@csrf</form>
  </div>
</div>
</body>
</html>
