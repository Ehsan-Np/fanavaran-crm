<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>رزومه ثبت شد | فن آوران دریا</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  body { background:linear-gradient(135deg,#16283f,#1e3a5f 60%,#2c5282); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
  .box { background:#fff; border-radius:14px; padding:40px; text-align:center; max-width:480px; box-shadow:0 24px 60px rgba(0,0,0,.35); }
  .icon { font-size:64px; }
  h1 { font-size:19px; color:#1e3a5f; margin:14px 0 8px; }
  p { font-size:13.5px; color:#64748b; line-height:2; }
</style>
</head>
<body>
<div class="box">
  <img src="{{ \App\Services\Branding::logoUrl('icon') }}" alt="لوگو" style="width:80px;height:80px;object-fit:contain">
  <div class="icon" style="font-size:40px">✅</div>
  <h1>{{ $msg }}</h1>
  <p>از علاقه شما به همکاری با <strong>{{ \App\Services\Branding::get('company_name') }}</strong> در موقعیت شغلی «{{ $position->title }}» سپاسگزاریم.<br>
  رزومه شما در بانک اطلاعاتی ما ثبت شد و در صورت نیاز، از طریق پیامک با شما تماس خواهیم گرفت.</p>
</div>
</body>
</html>
