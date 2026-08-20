<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>شرح وظایف: {{ $doc->title }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:Tahoma,'Vazirmatn',sans-serif; background:#f1f5f9; color:#1a202c; font-size:14px; }
  .wrap { max-width:720px; margin:20px auto; padding:0 14px; }
  .card { background:#fff; border-radius:14px; box-shadow:0 4px 18px rgba(0,0,0,.07); padding:26px; margin-bottom:16px; }
  h1 { font-size:18px; color:#1e3a5f; margin-bottom:4px; }
  .meta { font-size:12px; color:#64748b; line-height:2; margin-bottom:12px; }
  .badge { display:inline-block; padding:3px 12px; border-radius:20px; font-size:11.5px; font-weight:700; }
  .b-gold { background:#faf3d9; color:#8a6d0b; } .b-green { background:#e6f4ea; color:#276749; } .b-red { background:#fde8e8; color:#c53030; }
  ol { margin:10px 20px 0 0; }
  ol li { padding:9px 0; border-bottom:1px dashed #e2e8f0; line-height:2; }
  .cat { display:inline-block; background:#e8f0fb; color:#2c5282; border-radius:12px; padding:1px 10px; font-size:11px; margin-left:6px; }
  .ok { background:#e6f4ea; color:#276749; border:1px solid #b7dfc2; border-radius:8px; padding:12px 16px; margin-bottom:14px; font-size:13px; }
  button { width:100%; padding:14px; border:none; border-radius:10px; background:#c9a227; font-family:inherit; font-size:15px; font-weight:700; cursor:pointer; }
  .done { text-align:center; background:#e6f4ea; color:#276749; border-radius:10px; padding:14px; font-weight:700; }
</style>
</head>
<body>
<div class="wrap">
  @if(session('ok'))<div class="ok">✓ {{ session('ok') }}</div>@endif

  <div class="card">
    <h1>📋 شرح وظایف: {{ $doc->title }}</h1>
    <div class="meta">
      همکار گرامی: <strong>{{ $as->personnel->full_name ?? '' }}</strong><br>
      <span class="badge b-gold">نسخه {{ $doc->version }}</span>
      تدوین: {{ $doc->jdate }}@if($doc->updated_jdate) | آخرین بروزرسانی: <strong style="color:#b45309">{{ $doc->updated_jdate }}</strong>@endif<br>
      {{ \App\Models\AppSetting::get('company_name', 'شرکت فن آوران دریا') }}
    </div>
    @if($doc->summary)<p style="background:#f8fafc;border-radius:8px;padding:12px;font-size:13px;line-height:2.1">{{ $doc->summary }}</p>@endif

    <ol>
      @foreach($doc->items as $it)
      <li>@if($it->category)<span class="cat">{{ $it->category }}</span>@endif{{ $it->body }}</li>
      @endforeach
    </ol>
  </div>

  <div class="card">
    @if($as->isAckedLatest())
      <div class="done">✓ شما نسخه {{ $as->acked_version }} این سند را در {{ $as->acked_at ? \Morilog\Jalali\Jalalian::fromDateTime($as->acked_at)->format('Y/m/d ساعت H:i') : '' }} رویت و تایید کرده‌اید.</div>
    @else
      @if($as->acked_version > 0)
      <div style="background:#fffbeb;border:1px solid #fcd34d;color:#92400e;border-radius:8px;padding:10px 14px;font-size:12.5px;margin-bottom:12px">
        ⚠ این سند از زمان آخرین تایید شما (نسخه {{ $as->acked_version }}) <strong>بروزرسانی شده</strong> — لطفاً نسخه جدید را مطالعه و مجدداً تایید کنید.
      </div>
      @endif
      <form method="POST" action="{{ route('jobdesc.ack', $as->ack_token) }}">
        @csrf
        <button>✍ مطالعه کردم و رویت نسخه {{ $doc->version }} را تایید می‌کنم</button>
      </form>
      <div style="font-size:11px;color:#64748b;text-align:center;margin-top:8px">با ثبت تایید، نام شما به همراه تاریخ و ساعت دقیق در سامانه ثبت می‌شود.</div>
    @endif
  </div>
</div>
</body>
</html>
