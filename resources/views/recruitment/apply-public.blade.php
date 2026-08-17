{{-- فرم عمومی درخواست همکاری — کاملاً مستقل از پنل (بدون layouts.app، بدون سایدبار) --}}
@php($isPublic = true)
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>درخواست همکاری — {{ $position->title }} | {{ \App\Services\Branding::get('company_name') }}</title>
<link rel="icon" href="{{ \App\Services\Branding::faviconUrl() }}">
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  body { background:linear-gradient(135deg,#16283f,#1e3a5f 60%,#2c5282); min-height:100vh; padding:24px 12px; }
  .wrap { max-width:720px; margin:0 auto; background:#fff; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px rgba(0,0,0,.35); }
  .head { background:#1e3a5f; color:#fff; padding:22px; text-align:center; }
  .head h1 { font-size:18px; } .head p { font-size:12px; color:#a7bcd6; margin-top:5px; }
  .body { padding:24px; }
  label { display:block; font-size:12.5px; color:#4a5568; margin:12px 0 5px; font-weight:600; }
  input, select, textarea { width:100%; padding:10px 12px; border:1px solid #e2e8f0; border-radius:8px; font-family:inherit; font-size:13.5px; }
  .btn { margin-top:18px; padding:12px 30px; border:none; border-radius:8px; background:#c9a227; color:#1a202c; font-weight:800; font-size:14px; cursor:pointer; font-family:inherit; }
  .sec { margin-top:20px; padding:8px 12px; background:#f0f6ff; border-radius:8px; color:#1e3a5f; font-weight:800; font-size:13px; }
  .alert { padding:11px 14px; border-radius:8px; margin-bottom:12px; font-size:13px; background:#fde8e8; color:#c53030; }
  .radio-row label, .check-row label { display:inline-flex; gap:5px; align-items:center; margin:4px 12px 4px 0; font-weight:400; }
  .radio-row input, .check-row input { width:auto; }
  @media (max-width:600px) {
    .body { padding:16px 14px; }
    div[style*="1fr 1fr"] { grid-template-columns:1fr !important; }
    input, select, textarea { font-size:16px; min-height:44px; }
    .btn { width:100%; min-height:48px; }
    .head img { max-width:170px !important; }
  }
</style>
</head>
<body>
<div class="wrap">
  <div class="head">
    <img src="{{ \App\Services\Branding::logoUrl('full') }}" alt="لوگو" style="max-width:220px;max-height:70px;object-fit:contain;margin-bottom:8px">
    <h1>درخواست همکاری — {{ $position->title }}</h1>
    <p>{{ \App\Services\Branding::get('company_name') }} — {{ \App\Services\Branding::get('company_slogan') }}</p>
  </div>
  <div class="body">
    @if(session('err'))<div class="alert">{{ session('err') }}</div>@endif
    @include('recruitment._apply-form')
  </div>
</div>
<p style="text-align:center;color:#7d93af;font-size:11px;margin-top:12px">{{ \App\Services\Branding::get('company_name') }}</p>
</body>
</html>
