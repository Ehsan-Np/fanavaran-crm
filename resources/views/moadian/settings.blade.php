@extends('layouts.app')
@section('title', 'تنظیمات سامانه مودیان')
@section('content')

<div style="margin-bottom:16px"><a href="{{ route('moadian.index') }}" class="btn btn-sm btn-outline">→ صورتحساب‌ها</a></div>

@if(session('moadian_test'))
<div class="card" style="margin-bottom:16px">
  <div class="card-h">🔬 نتیجه آزمون اتصال گام‌به‌گام</div>
  <div class="card-b" style="padding:0">
    <table>
      <tr><th>گام</th><th>نتیجه</th><th>توضیح</th></tr>
      @foreach(session('moadian_test') as $step)
      <tr>
        <td>{{ $step['name'] }}</td>
        <td>{{ $step['ok'] ? '✅ موفق' : '❌ ناموفق' }}</td>
        <td style="font-size:12px">{{ $step['msg'] }}</td>
      </tr>
      @endforeach
    </table>
  </div>
</div>
@endif

<div class="grid g2" style="grid-template-columns: 1fr 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">🔐 پیکربندی اتصال (دستورالعمل فنی intamedia.ir)</div>
    <div class="card-b">
      <form method="POST" action="{{ route('moadian.settings.save') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:12px">
          <div>
            <label>حالت کارکرد *</label>
            <select name="moadian_mode">
              <option value="simulate" @selected($settings['mode']=='simulate')>🧪 شبیه‌سازی (بدون ارسال واقعی — برای آموزش و آزمایش)</option>
              <option value="real" @selected($settings['mode']=='real')>📡 واقعی (ارسال به سرور سازمان امور مالیاتی)</option>
            </select>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>شناسه یکتای حافظه مالیاتی *</label>
              <input name="moadian_fiscal_id" value="{{ $settings['fiscal_id'] }}" placeholder="مثلاً A123BC" style="direction:ltr;text-transform:uppercase" maxlength="10">
              <small style="color:var(--muted)">از کارپوشه مودیان (my.tax.gov.ir) — بخش عضویت و ثبت‌نام</small>
            </div>
            <div style="flex:1"><label>شماره اقتصادی فروشنده (tins)</label>
              <input name="moadian_economic_code" value="{{ $settings['economic_code'] }}" placeholder="14003778990" style="direction:ltr"></div>
          </div>
          <div>
            <label>کلید خصوصی (PEM) — فایل یا متن *</label>
            <input type="file" name="private_key_file" accept=".pem,.key,.txt">
            <textarea name="moadian_private_key" rows="4" placeholder="-----BEGIN PRIVATE KEY-----&#10;{{ $settings['private_key'] ? '••• کلید ثبت شده است — برای تغییر، کلید جدید را وارد کنید •••' : '' }}" style="direction:ltr;font-family:monospace;font-size:11px"></textarea>
            <small style="color:var(--muted)">RSA حداقل ۲۰۴۸ بیت — زوج کلید عمومی آن باید در کارپوشه بارگذاری شده باشد. کلید خصوصی فقط روی همین سرور می‌ماند و هرگز ارسال نمی‌شود.</small>
            @if($settings['private_key'])<div class="badge b-green" style="margin-top:4px">✓ کلید خصوصی ثبت شده است</div>@endif
          </div>
          <div>
            <label>گواهی امضا (Certificate — اختیاری)</label>
            <input type="file" name="certificate_file" accept=".crt,.cer,.pem,.txt">
            <textarea name="moadian_certificate" rows="3" placeholder="-----BEGIN CERTIFICATE----- (در روش مستقیم با CSR مرکز میانی)" style="direction:ltr;font-family:monospace;font-size:11px"></textarea>
            @if($settings['certificate'])<div class="badge b-green" style="margin-top:4px">✓ گواهی ثبت شده است</div>@endif
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:2"><label>آدرس API سازمان</label>
              <input name="moadian_base_url" value="{{ $settings['base_url'] }}" style="direction:ltr;font-size:12px"></div>
            <div style="flex:1"><label>نرخ پیش‌فرض ارزش افزوده ٪</label>
              <input name="moadian_default_vat" type="number" step="0.01" min="0" max="100" value="{{ $settings['default_vat'] }}"></div>
          </div>
          <div><label>شناسه خدمت ۱۳ رقمی «حقوق و دستمزد» (برای ارسال فیش‌های حقوقی)</label>
            <input name="moadian_payroll_sstid" value="{{ \App\Models\AppSetting::get('moadian_payroll_sstid', '1000000000019') }}" maxlength="13" style="direction:ltr">
            <small style="color:var(--muted)">شناسه خدمت مربوطه را از stuffid.tax.gov.ir استخراج و اینجا ثبت کنید.</small>
          </div>
          <button class="btn btn-gold">💾 ذخیره تنظیمات</button>
        </div>
      </form>
      <form method="POST" action="{{ route('moadian.test') }}" style="margin-top:10px">
        @csrf<button class="btn btn-outline" style="width:100%">🔬 آزمون اتصال گام‌به‌گام (nonce ← توکن ← کلید سازمان ← رمزنگاری ← حافظه مالیاتی)</button>
      </form>
      <div style="margin-top:14px;padding:12px;background:#f8fafc;border-radius:6px;font-size:12px;line-height:2.2;color:var(--muted)">
        <strong>مراحل راه‌اندازی (یک‌بار):</strong><br>
        ۱) در کارپوشه مودیان (my.tax.gov.ir) شناسه یکتای حافظه مالیاتی با روش «ارسال مستقیم توسط مودی» بگیرید.<br>
        ۲) زوج کلید RSA ۲۰۴۸ بیتی بسازید و کلید عمومی را در کارپوشه بارگذاری کنید.<br>
        ۳) کلید خصوصی و شناسه را اینجا ثبت کنید و «آزمون اتصال» را بزنید.<br>
        ۴) حالت را به «واقعی» تغییر دهید — از این پس هر صورتحساب با یک کلیک به سازمان می‌رود.<br>
        سریال داخلی حافظه تاکنون: <strong>{{ number_format($lastSerial) }}</strong>
      </div>
    </div>
  </div>

  <div class="card" style="align-self:flex-start">
    <div class="card-h">🕐 آخرین تبادل‌ها با سازمان</div>
    <div class="card-b" style="padding:0;max-height:640px;overflow-y:auto">
      <table>
        <tr><th>عملیات</th><th>نتیجه</th><th>کاربر</th><th>زمان</th></tr>
        @forelse($logs as $log)
        <tr>
          <td>{{ $log->actionLabel() }} @if($log->simulated)<span class="badge b-gray">🧪</span>@endif</td>
          <td>{{ $log->success ? '✅' : '❌' }}</td>
          <td style="font-size:12px">{{ $log->user_name }}</td>
          <td style="font-size:11px">{{ \Morilog\Jalali\Jalalian::fromDateTime($log->created_at)->format('m/d H:i') }}</td>
        </tr>
        @empty
        <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:20px">تبادلی ثبت نشده.</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>

@endsection
