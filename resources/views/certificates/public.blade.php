<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>استعلام گواهی اشتغال {{ $cert->cert_no }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  body { background:linear-gradient(135deg,#16283f,#1e3a5f 60%,#2c5282); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
  .box { background:#fff; border-radius:14px; padding:32px; max-width:520px; width:100%; box-shadow:0 24px 60px rgba(0,0,0,.35); }
  h1 { font-size:17px; color:#1e3a5f; text-align:center; margin-bottom:6px; }
  table { width:100%; border-collapse:collapse; font-size:13px; margin-top:14px; }
  td, th { border:1px solid #cbd5e1; padding:8px 10px; text-align:right; }
  th { background:#eef4fb; color:#1e3a5f; white-space:nowrap; }
  .ok { background:#f0fdf4; border:1px solid #86efac; color:#166534; border-radius:8px; padding:10px; text-align:center; font-weight:700; margin-top:12px; }
  .warn { background:#fef2f2; border:1px solid #fca5a5; color:#b91c1c; border-radius:8px; padding:10px; text-align:center; font-weight:700; margin-top:12px; }
</style>
</head>
<body>
<div class="box">
  <div style="text-align:center"><img src="{{ \App\Services\Branding::logoUrl('icon') }}" style="width:64px;height:64px;object-fit:contain"></div>
  <h1>استعلام اصالت گواهی اشتغال به کار</h1>
  <div style="text-align:center;font-size:12px;color:#64748b">{{ \App\Services\Branding::get('company_name') }}</div>

  @if($cert->status === 'issued')
  <div class="ok">✅ این گواهی معتبر و صادرشده توسط شرکت است.</div>
  <table>
    <tr><th>شماره گواهی</th><td>{{ $cert->cert_no }}</td></tr>
    <tr><th>نام</th><td>{{ $cert->personnel->full_name ?? '—' }}</td></tr>
    <tr><th>سمت</th><td>{{ $cert->personnel->jobTitle->name ?? '—' }}</td></tr>
    <tr><th>تاریخ صدور</th><td>{{ $cert->issue_jdate }}</td></tr>
    <tr><th>مدت اعتبار</th><td>{{ $cert->validity_months }} ماه از تاریخ صدور</td></tr>
    <tr><th>هدف صدور</th><td>{{ $cert->purposeLabel() }}</td></tr>
    <tr><th>خطاب به</th><td>{{ $cert->addressed_to }}</td></tr>
  </table>
  <div style="font-size:11px;color:#64748b;margin-top:10px;line-height:2">⚖ صادرشده بر اساس ماده ۱۸۷ قانون کار جمهوری اسلامی ایران — این گواهی صرفاً برای هدف درج‌شده معتبر است.</div>
  @else
  <div class="warn">⚠ این گواهی هنوز صادر نشده یا فاقد اعتبار است (وضعیت: {{ $cert->statusLabel() }}).</div>
  @endif
</div>
</body>
</html>
