<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>اصالت‌سنجی امضای مطمئن</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  body { background:linear-gradient(135deg,#16283f,#1e3a5f 60%,#2c5282); min-height:100vh; padding:24px 12px; }
  .wrap { max-width:560px; margin:0 auto; background:#fff; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px rgba(0,0,0,.35); }
  .head { background:#1e3a5f; color:#fff; padding:20px; text-align:center; }
  .head h1 { font-size:16px; }
  .status { padding:14px 16px; text-align:center; font-weight:800; font-size:15px; }
  .valid { background:#e6f4ea; color:#276749; }
  .invalid { background:#fde8e8; color:#c53030; }
  .body { padding:20px; }
  table { width:100%; border-collapse:collapse; font-size:13px; }
  td { padding:8px 10px; border-bottom:1px solid #edf2f7; }
  td:first-child { color:#718096; width:42%; }
  .chk { font-weight:700; }
</style>
</head>
<body>
<div class="wrap">
  <div class="head">
    <h1>🔏 اصالت‌سنجی امضای مطمئن — {{ \App\Services\Branding::get('company_name') }}</h1>
  </div>
  <div class="status {{ $result['overall'] ? 'valid' : 'invalid' }}">
    {{ $result['overall'] ? '✓ امضا معتبر است و سند از لحظه امضا تغییری نکرده است' : '✗ امضا نامعتبر است' }}
  </div>
  <div class="body">
    <table>
      <tr><td>سند</td><td>{{ class_basename($sig->signable_type) }} #{{ $sig->signable_id }} {{ $docExists ? '' : '(سند حذف شده!)' }}</td></tr>
      <tr><td>امضاکننده</td><td><strong>{{ $sig->signer_name }}</strong></td></tr>
      <tr><td>تاریخ و ساعت امضا</td><td style="direction:ltr;text-align:right">{{ $sig->jdatetime }}</td></tr>
      <tr><td>الگوریتم</td><td style="direction:ltr;text-align:right">{{ $sig->algorithm }} (RSA-2048)</td></tr>
      <tr><td>سلامت سند (عدم تغییر)</td><td class="chk" style="color:{{ $result['doc_intact'] ? '#276749' : '#c53030' }}">{{ $result['doc_intact'] ? '✓ دست‌نخورده' : '✗ سند پس از امضا تغییر کرده' }}</td></tr>
      <tr><td>اعتبار رمزنگاری امضا</td><td class="chk" style="color:{{ $result['sig_valid'] ? '#276749' : '#c53030' }}">{{ $result['sig_valid'] ? '✓ معتبر' : '✗ نامعتبر' }}</td></tr>
      <tr><td>وضعیت ابطال</td><td class="chk" style="color:{{ $result['revoked'] ? '#c53030' : '#276749' }}">{{ $result['revoked'] ? '✗ ابطال‌شده' : '✓ فعال' }}</td></tr>
      <tr><td>هش سند (SHA-256)</td><td style="font-family:monospace;font-size:10px;direction:ltr;text-align:right;word-break:break-all">{{ $sig->doc_hash }}</td></tr>
    </table>
  </div>
</div>
</body>
</html>
