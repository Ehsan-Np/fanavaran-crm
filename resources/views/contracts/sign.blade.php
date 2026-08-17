<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>امضای الکترونیک | فن آوران دریا</title>
<style>
  :root { --navy:#1e3a5f; --accent:#c9a227; --border:#e2e8f0; --muted:#718096; --green:#276749; --red:#c53030; }
  * { margin:0; padding:0; box-sizing:border-box; font-family: Vazirmatn, Tahoma, sans-serif; }
  body { background:#f4f6f9; padding:20px; }
  .wrap { max-width:640px; margin:0 auto; }
  .head { background:var(--navy); color:#fff; border-radius:10px 10px 0 0; padding:22px; text-align:center; }
  .head h1 { font-size:17px; } .head p { font-size:12px; color:#a7bcd6; margin-top:5px; }
  .card { background:#fff; border:1px solid var(--border); border-top:none; padding:22px; }
  .card:last-child { border-radius:0 0 10px 10px; }
  .doc { background:#fafbfd; border:1px solid var(--border); border-radius:8px; padding:18px; font-size:13.5px; line-height:2.1; white-space:pre-wrap; max-height:340px; overflow-y:auto; }
  .btn { display:inline-block; padding:11px 26px; border-radius:7px; border:none; cursor:pointer; font-size:14px; font-family:inherit; }
  .btn-gold { background:var(--accent); color:#1a202c; font-weight:700; }
  .btn-outline { background:#fff; border:1px solid var(--border); color:var(--navy); }
  .btn-danger { background:#fff; border:1px solid #feb2b2; color:var(--red); }
  input { padding:11px 14px; border:1px solid var(--border); border-radius:7px; font-family:inherit; font-size:16px; text-align:center; letter-spacing:6px; direction:ltr; width:190px; }
  .alert { padding:12px 16px; border-radius:7px; margin-bottom:14px; font-size:13.5px; }
  .ok { background:#e6f4ea; color:var(--green); border:1px solid #b7dfc2; }
  .err { background:#fde8e8; color:var(--red); border:1px solid #f5b5b5; }
  .meta { font-size:12.5px; color:var(--muted); display:flex; justify-content:space-between; flex-wrap:wrap; gap:6px; margin-bottom:14px; }
  .signed { text-align:center; padding:26px; }
  .signed .icon { font-size:52px; }
</style>
</head>
<body>
<div class="wrap">
  <div class="head">
    <h1>⚓ شرکت فن آوران دریا</h1>
    <p>سامانه امضای الکترونیک اسناد</p>
  </div>

  <div class="card">
    @if(session('ok'))<div class="alert ok">✓ {{ session('ok') }}</div>@endif
    @if(session('err'))<div class="alert err">✗ {{ session('err') }}</div>@endif
    @if($errors->any())<div class="alert err">@foreach($errors->all() as $e) ✗ {{ $e }} @endforeach</div>@endif

    <div class="meta">
      <span>گیرنده: <strong>{{ $personnel->full_name }}</strong></span>
      <span>نوع سند: <strong>{{ \App\Models\SignatureRequest::typeLabel($sig->signable_type) }}</strong></span>
      <span>تاریخ: {{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</span>
    </div>

    @if($sig->signable_type === 'contract' && $doc)
      <h3 style="color:var(--navy);margin-bottom:10px">{{ $doc->title }} {{ $doc->contract_no ? '— شماره ' . $doc->contract_no : '' }}</h3>
      <div class="doc">{{ $doc->body }}</div>
      @if($doc->monthly_wage > 0)
        <p style="margin-top:10px;font-size:13px">حقوق ماهانه: <strong>{{ number_format($doc->monthly_wage) }} ریال</strong></p>
      @endif
    @elseif($sig->signable_type === 'payslip' && $doc)
      <h3 style="color:var(--navy);margin-bottom:10px">فیش حقوقی {{ \App\Models\Payslip::monthName($doc->month) }} {{ $doc->year }}</h3>
      <div class="doc">جمع حقوق و مزایا: {{ number_format($doc->total_earnings) }} ریال
جمع کسورات: {{ number_format($doc->total_deductions) }} ریال
خالص پرداختی: {{ number_format($doc->net_pay) }} ریال
کارکرد: {{ $doc->work_days }} روز | اضافه‌کاری: {{ $doc->overtime_hours }} ساعت | شب‌کاری: {{ $doc->night_hours }} ساعت</div>
    @elseif($sig->signable_type === 'leave_request' && $doc)
      <h3 style="color:var(--navy);margin-bottom:10px">فرم درخواست مرخصی</h3>
      <div class="doc">نوع: {{ ['daily'=>'روزانه','hourly'=>'ساعتی','sick'=>'استعلاجی'][$doc->type] ?? $doc->type }}
از تاریخ: {{ \Morilog\Jalali\Jalalian::fromDateTime($doc->from_date)->format('Y/m/d') }}
{{ $doc->to_date ? 'تا تاریخ: ' . \Morilog\Jalali\Jalalian::fromDateTime($doc->to_date)->format('Y/m/d') : '' }}
علت: {{ $doc->reason ?? '—' }}</div>
    @else
      <div class="alert err">سند مورد نظر یافت نشد.</div>
    @endif
  </div>

  <div class="card">
    @if($sig->status === 'signed')
      <div class="signed">
        <div class="icon">✅</div>
        <h3 style="color:var(--green);margin:10px 0">این سند امضا شده است</h3>
        <p style="font-size:13px;color:var(--muted)">
          زمان امضا: {{ \Morilog\Jalali\Jalalian::fromDateTime($sig->signed_at)->format('Y/m/d ساعت H:i') }}<br>
          شماره تایید شده: {{ $sig->signed_phone }}
        </p>
      </div>
    @elseif($sig->status === 'rejected')
      <div class="signed">
        <div class="icon">❌</div>
        <h3 style="color:var(--red);margin:10px 0">این سند رد شده است</h3>
      </div>
    @else
      <h3 style="color:var(--navy);margin-bottom:14px">امضای الکترونیک با کد پیامکی</h3>
      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        <form method="POST" action="{{ route('sign.otp', $sig->token) }}">
          @csrf
          <button class="btn btn-outline">📲 ارسال کد تایید به موبایل</button>
        </form>
        <form method="POST" action="{{ route('sign.verify', $sig->token) }}" style="display:flex;gap:10px;align-items:center">
          @csrf
          <input name="otp" placeholder="——————" maxlength="6" inputmode="numeric" required>
          <button class="btn btn-gold">✍ تایید و امضا</button>
        </form>
        <form method="POST" action="{{ route('sign.reject', $sig->token) }}" onsubmit="return confirm('آیا از رد این سند مطمئن هستید؟')">
          @csrf
          <button class="btn btn-danger">رد سند</button>
        </form>
      </div>
      <p style="margin-top:14px;font-size:12px;color:var(--muted)">
        با وارد کردن کد ۶ رقمی پیامک‌شده و زدن دکمه «تایید و امضا»، این سند به منزله امضای رسمی شما ثبت می‌شود (زمان، شماره موبایل و IP ذخیره می‌گردد).
      </p>
    @endif
  </div>
</div>
</body>
</html>
