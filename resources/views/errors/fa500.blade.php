<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>خطای داخلی سامانه</title>
<style>
  body { font-family:Vazirmatn,Tahoma,Arial,sans-serif; background:#f4f6fb; margin:0; padding:40px 16px; }
  .box { max-width:560px; margin:0 auto; background:#fff; border:1px solid #dbe3ef; border-radius:14px; padding:30px 34px; line-height:2.2; text-align:right; }
  h2 { color:#b91c1c; margin-top:0; }
  .ref { background:#f1f5f9; border:1px dashed #94a3b8; border-radius:8px; padding:8px 14px; font-family:monospace; direction:ltr; display:inline-block; font-weight:700; }
  a.btn { display:inline-block; background:#1e3a5f; color:#fff; padding:9px 26px; border-radius:8px; text-decoration:none; font-weight:700; margin-top:10px; }
</style>
</head>
<body>
<div class="box">
  <h2>⚠ خطای داخلی سامانه</h2>
  <p>متاسفانه در پردازش این درخواست خطایی رخ داد. جزئیات فنی برای بررسی مدیر سامانه در «گزارش خطاها» ثبت شد.</p>
  <p>کد پیگیری: <span class="ref">{{ $ref }}</span></p>
  <p style="font-size:13px;color:#475569">این کد را به مدیر سامانه اطلاع دهید تا خطا از فایل <code>storage/logs/laravel.log</code> ردیابی شود.</p>
  <a class="btn" href="{{ url('/') }}">← بازگشت به داشبورد</a>
</div>
</body>
</html>
