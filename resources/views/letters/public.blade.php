<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>مشاهده نامه {{ $letter->letter_no }} | فن آوران دریا</title>
<style>
  :root { --navy:#1e3a5f; --accent:#c9a227; --border:#e2e8f0; --muted:#718096; --green:#276749; --red:#c53030; }
  * { margin:0; padding:0; box-sizing:border-box; font-family: Vazirmatn, Tahoma, sans-serif; }
  body { background:#f4f6f9; padding:20px; }
  .wrap { max-width:680px; margin:0 auto; }
  .head { background:var(--navy); color:#fff; border-radius:10px 10px 0 0; padding:20px; text-align:center; }
  .verify { padding:14px 20px; font-size:14px; font-weight:700; text-align:center; }
  .v-ok { background:#e6f4ea; color:var(--green); border:1px solid #b7dfc2; }
  .v-bad { background:#fde8e8; color:var(--red); border:1px solid #f5b5b5; }
  .card { background:#fff; border:1px solid var(--border); padding:24px; }
  .card:last-child { border-radius:0 0 10px 10px; }
  .meta { display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px; font-size:13px; color:var(--muted); border-bottom:1px dashed var(--border); padding-bottom:12px; margin-bottom:14px; }
  .body-text { font-size:14.5px; line-height:2.3; white-space:pre-wrap; text-align:justify; }
  .sig { text-align:left; margin-top:20px; }
  .sig img { height:64px; }
  @media (max-width:600px) {
    body { padding:10px 6px !important; }
    img { max-width:150px !important; }
  }
</style>
</head>
<body>
<div class="wrap">
  <div class="head">
    <img src="{{ \App\Services\Branding::logoUrl('full') }}" alt="لوگو" style="max-width:200px;max-height:64px;object-fit:contain;margin-bottom:6px"><h1 style="font-size:18px">{{ \App\Services\Branding::get('company_name') }} {{ \App\Services\Branding::get('company_type') }}</h1>
    <p style="font-size:12px;color:#a7bcd6;margin-top:5px">سامانه صحت‌سنجی مکاتبات اداری</p>
  </div>

  @if($letter->status === 'approved' && $valid)
    <div class="verify v-ok">✅ این نامه معتبر است — تاییدشده توسط {{ $letter->approver->full_name ?? 'مدیرعامل' }} در {{ $letter->approved_at ? \Morilog\Jalali\Jalalian::fromDateTime($letter->approved_at)->format('Y/m/d ساعت H:i') : '' }}</div>
  @elseif($letter->status === 'approved' && !$valid)
    <div class="verify v-bad">⚠ هشدار: محتوای این نامه پس از تایید تغییر کرده است — اصالت تایید نمی‌شود!</div>
  @else
    <div class="verify v-bad">⚠ این نامه هنوز به تایید نهایی مدیرعامل نرسیده است ({{ \App\Models\Letter::statusLabel($letter->status) }})</div>
  @endif

  <div class="card">
    <div class="meta">
      <span>شماره: <strong>{{ $letter->letter_no }}</strong></span>
      <span>تاریخ: <strong>{{ $letter->jdate }}</strong></span>
      <span>پیوست: {{ $letter->attachment_note ?? 'ندارد' }}</span>
      <span>سایز: {{ $letter->letterhead->paper_size ?? '' }}</span>
    </div>
    <div class="body-text"><strong>{{ $letter->recipient }}</strong>
<strong>موضوع: {{ $letter->subject }}</strong>

{{ $letter->body }}</div>
    @if($letter->signature && $letter->status === 'approved')
    <div class="sig">
      <div style="font-size:13.5px">{{ $letter->signature->title }} — {{ $letter->signature->personnel->full_name ?? '' }}</div>
      <img src="{{ asset('storage/' . $letter->signature->image_path) }}" alt="امضا">
    </div>
    @endif
  </div>
</div>
</body>
</html>
