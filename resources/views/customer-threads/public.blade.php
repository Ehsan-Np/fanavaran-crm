<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>گفتگو با {{ \App\Services\Branding::get('company_name') }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  body { background:linear-gradient(135deg,#16283f,#1e3a5f 60%,#2c5282); min-height:100vh; padding:16px 8px; }
  .wrap { max-width:640px; margin:0 auto; background:#fff; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px rgba(0,0,0,.35); display:flex; flex-direction:column; min-height:calc(100vh - 32px); }
  .head { background:#1e3a5f; color:#fff; padding:16px 20px; }
  .head h1 { font-size:15px; }
  .head p { font-size:11.5px; color:#a7bcd6; margin-top:3px; }
  .msgs { flex:1; padding:16px; background:#f4f6f9; display:flex; flex-direction:column; gap:10px; overflow-y:auto; }
  .m { max-width:80%; border-radius:10px; padding:9px 13px; font-size:13.5px; border:1px solid #e2e8f0; }
  .m.staff { background:#1e3a5f; color:#fff; align-self:flex-start; }
  .m.customer { background:#fff; align-self:flex-end; }
  .m .who { font-size:10.5px; font-weight:700; margin-bottom:3px; opacity:.8; }
  .m .when { font-size:9.5px; opacity:.6; margin-top:3px; direction:ltr; text-align:left; }
  .compose { padding:12px 14px; border-top:1px solid #e2e8f0; display:flex; gap:8px; }
  .compose textarea { flex:1; border:1.5px solid #cbd5e1; border-radius:9px; padding:10px 12px; font-family:inherit; font-size:14px; min-height:48px; resize:vertical; }
  .compose button { background:#c9a227; border:none; border-radius:9px; padding:10px 22px; font-family:inherit; font-weight:800; font-size:14px; cursor:pointer; }
  .closed { background:#fee2e2; color:#b91c1c; text-align:center; padding:12px; font-weight:700; font-size:13px; }
  .ok { background:#e6f4ea; color:#276749; text-align:center; padding:9px; font-size:12.5px; }
</style>
</head>
<body>
<div class="wrap">
  <div class="head">
    <h1>💬 {{ $thread->subject }}</h1>
    <p>گفتگوی پشتیبانی — {{ \App\Services\Branding::get('company_name') }} | این صفحه را نگه دارید؛ پاسخ‌ها همین‌جا می‌آیند.</p>
  </div>

  @if(session('ok'))<div class="ok">✓ {{ session('ok') }}</div>@endif

  <div class="msgs" id="msgs">
    @forelse($thread->messages as $msg)
    <div class="m {{ $msg->sender_type }}">
      <div class="who">{{ $msg->sender_type === 'staff' ? 'تیم پشتیبانی' : 'شما' }}</div>
      <div style="white-space:pre-wrap">{{ $msg->body }}</div>
      <div class="when">{{ \Morilog\Jalali\Jalalian::fromDateTime($msg->created_at)->format('Y/m/d H:i') }}</div>
    </div>
    @empty
    <div style="text-align:center;color:#94a3b8;padding:24px;font-size:13px">هنوز پیامی نیست — اولین پیام را بنویسید.</div>
    @endforelse
  </div>

  @if($thread->status === 'closed')
    <div class="closed">این گفتگو بسته شده است — برای ادامه با شرکت تماس بگیرید.</div>
  @else
  <form class="compose" method="POST" action="{{ route('cthreads.public-reply', $thread->token) }}">
    @csrf
    <textarea name="body" required placeholder="پیام خود را بنویسید..."></textarea>
    <button>ارسال</button>
  </form>
  @endif
</div>
<script>
  var m = document.getElementById('msgs'); if (m) m.scrollTop = m.scrollHeight;
  // بروزرسانی خودکار هر ۲۰ ثانیه برای دیدن پاسخ‌های جدید
  setTimeout(function(){ location.reload(); }, 20000);
</script>
</body>
</html>
