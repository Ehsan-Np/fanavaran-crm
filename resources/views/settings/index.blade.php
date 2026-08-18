@extends('layouts.app')
@section('title', 'تنظیمات و شخصی‌سازی')
@section('content')

<div class="card">
  <div class="card-h">🏷 نسخه سامانه — {{ \App\Services\Version::label() }}</div>
  <div class="card-b" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
    <span style="background:var(--navy);color:#fff;border-radius:8px;padding:8px 18px;font-weight:800;font-size:16px">{{ \App\Services\Version::fa(\App\Services\Version::current()) }}</span>
    <a class="btn btn-gold" href="{{ route('settings.changelog') }}">📋 مشاهده تغییرات این نسخه و نسخه‌های قبلی</a>
    <a class="btn btn-outline" href="{{ route('updates.index') }}">⬆ بروزرسانی به نسخه جدید</a>
    <span style="font-size:12px;color:var(--muted)">تاریخ انتشار: {{ \App\Services\Version::fa(\App\Services\Version::date()) }}</span>
  </div>
</div>

<div class="card">
  <div class="card-h">🛡 حریم خصوصی و محرمانگی</div>
  <div class="card-b" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
    <a class="btn btn-outline" href="{{ route('settings.privacy') }}" target="_blank">🖨 سیاست‌نامه حریم خصوصی + تعهدنامه محرمانگی (چاپی)</a>
    <span style="font-size:12px;color:var(--muted)">برای کاربران دارای دسترسی (نیروی انسانی/مالی/مدیران) امضا بگیرید و بایگانی کنید — مستند ماده ۱۷ ق.جرایم رایانه‌ای و حفاظت داده‌های پرسنلی.</span>
  </div>
</div>

<div class="grid g2" style="grid-template-columns:1fr 1fr;gap:14px;align-items:start">

  {{-- ================= هویت شرکت ================= --}}
  <div class="card" style="margin:0">
    <div class="card-h">🏷 هویت شرکت</div>
    <div class="card-b">
      <form method="POST" action="{{ route('settings.identity') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div style="display:grid;grid-template-columns:2fr 1fr;gap:8px">
            <div><label>نام شرکت *</label><input name="company_name" value="{{ $brand['company_name'] }}" required></div>
            <div><label>نوع شرکت</label><input name="company_type" value="{{ $brand['company_type'] }}" placeholder="(سهامی خاص)"></div>
          </div>
          <div><label>شعار / زیرعنوان</label><input name="company_slogan" value="{{ $brand['company_slogan'] }}"></div>
          <div><label>عنوان سامانه (زیر لوگو در سایدبار)</label><input name="system_title" value="{{ $brand['system_title'] }}"></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>آدرس کارخانه (در چاپ‌ها)</label><input name="company_address_factory" value="{{ $brand['company_address_factory'] }}"></div>
            <div><label>آدرس دفتر (در چاپ‌ها)</label><input name="company_address_office" value="{{ $brand['company_address_office'] }}"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>تلفن شرکت</label><input name="company_phone" value="{{ $brand['company_phone'] }}"></div>
            <div><label>وب‌سایت</label><input name="company_website" value="{{ $brand['company_website'] }}" style="direction:ltr"></div>
          </div>
          <div><label>امضای انتهای پیامک‌ها</label><input name="sms_footer" value="{{ $brand['sms_footer'] }}"></div>
          <button class="btn btn-gold">ذخیره هویت</button>
        </div>
      </form>
    </div>
  </div>

  {{-- ================= لوگوها ================= --}}
  <div class="card" style="margin:0">
    <div class="card-h">🖼 لوگوها و فاوآیکن</div>
    <div class="card-b">
      <form method="POST" action="{{ route('settings.logos') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:14px">
          @foreach([
            'logo_icon' => ['علامت لوگو (مربعی)', 'سایدبار و هدرها — PNG شفاف'],
            'logo_full' => ['لوگوی کامل (علامت + نام)', 'صفحه ورود و صفحات عمومی'],
            'logo_print' => ['لوگوی چاپ', 'صورتجلسه حمل، نامه‌ها و فیش‌ها'],
            'favicon' => ['فاوآیکن', 'آیکن تب مرورگر — مربع کوچک'],
          ] as $key => [$label, $hint])
          <div style="display:flex;gap:12px;align-items:center;border:1px solid var(--border);border-radius:8px;padding:10px">
            <div style="width:74px;height:74px;flex-shrink:0;background:repeating-conic-gradient(#f1f5f9 0% 25%, #fff 0% 50%) 50%/16px 16px;border-radius:8px;display:flex;align-items:center;justify-content:center;overflow:hidden">
              <img src="{{ \App\Services\Branding::logoUrl(str_replace('logo_','',$key) === 'favicon' ? 'favicon' : str_replace('logo_','',$key)) }}?v={{ time() }}" style="max-width:68px;max-height:68px" alt="{{ $label }}">
            </div>
            <div style="flex:1">
              <strong style="font-size:13px">{{ $label }}</strong>
              <span style="font-size:11px;color:var(--muted)"> — {{ $hint }}</span>
              @if($isCustom[$key])<span style="font-size:10px;background:#eff6ff;color:#1d4ed8;border-radius:4px;padding:1px 6px">سفارشی</span>
              @else <span style="font-size:10px;background:#f0fdf4;color:#166534;border-radius:4px;padding:1px 6px">پیش‌فرض شرکت</span>@endif
              <div style="margin-top:6px;display:flex;gap:6px;align-items:center">
                <input type="file" name="{{ $key }}" accept=".png,.jpg,.jpeg,.webp{{ $key === 'favicon' ? ',.ico' : '' }}" style="font-size:11px">
                @if($isCustom[$key])
                <button formaction="{{ route('settings.logo.reset') }}" name="which" value="{{ $key }}" class="btn btn-sm btn-outline" onclick="return confirm('بازگشت به لوگوی پیش‌فرض؟')">↩ پیش‌فرض</button>
                @endif
              </div>
            </div>
          </div>
          @endforeach
          <button class="btn btn-gold">آپلود و ذخیره لوگوها</button>
          <div style="font-size:11px;color:var(--muted)">فرمت پیشنهادی: PNG با پس‌زمینه شفاف. تصاویر بزرگ به‌صورت خودکار بهینه می‌شوند.</div>
        </div>
      </form>
    </div>
  </div>

  {{-- ================= رنگ‌بندی ================= --}}
  <div class="card" style="margin:0">
    <div class="card-h">🎨 رنگ‌بندی رابط کاربری</div>
    <div class="card-b">
      <form method="POST" action="{{ route('settings.colors') }}">
        @csrf
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
          @foreach([
            'color_primary' => 'رنگ اصلی (سایدبار و هدر)',
            'color_primary_dark' => 'رنگ اصلی تیره',
            'color_accent' => 'رنگ تاکیدی (دکمه‌های طلایی)',
            'color_bg' => 'رنگ پس‌زمینه صفحات',
          ] as $key => $label)
          <div>
            <label>{{ $label }}</label>
            <div style="display:flex;gap:6px;align-items:center">
              <input type="color" name="{{ $key }}" value="{{ $brand[$key] }}" style="width:52px;height:38px;padding:2px;cursor:pointer">
              <input value="{{ $brand[$key] }}" readonly style="direction:ltr;font-size:12px" onclick="this.previousElementSibling.click()">
            </div>
          </div>
          @endforeach
        </div>
        <div style="display:flex;gap:8px;margin-top:14px">
          <button class="btn btn-gold">ذخیره رنگ‌ها</button>
          <button formaction="{{ route('settings.colors.reset') }}" class="btn btn-outline" onclick="return confirm('بازگشت رنگ‌ها به پیش‌فرض؟')">↩ پیش‌فرض</button>
        </div>
        <div style="font-size:11px;color:var(--muted);margin-top:8px">رنگ‌ها بلافاصله در کل سامانه (سایدبار، دکمه‌ها، هدر جدول‌ها و خروجی‌های اکسل جدید) اعمال می‌شود.</div>
      </form>
      <script>
        document.querySelectorAll('input[type=color]').forEach(c => c.addEventListener('input', e => e.target.nextElementSibling.value = e.target.value));
      </script>
    </div>
  </div>

  {{-- ================= تنظیمات سیستمی ================= --}}
  <div class="card" style="margin:0">
    <div class="card-h">⚙ تنظیمات سیستمی و نمایش</div>
    <div class="card-b">
      <form method="POST" action="{{ route('settings.system') }}">
        @csrf
        <div style="display:grid;gap:12px">
          <label style="display:flex;gap:8px;align-items:center;font-weight:400"><input type="checkbox" name="sidebar_show_logo" value="1" @checked($brand['sidebar_show_logo']==='1') style="width:auto"> نمایش لوگو در سایدبار</label>
          <label style="display:flex;gap:8px;align-items:center;font-weight:400"><input type="checkbox" name="login_show_logo" value="1" @checked($brand['login_show_logo']==='1') style="width:auto"> نمایش لوگو در صفحه ورود</label>
          <label style="display:flex;gap:8px;align-items:center;font-weight:400"><input type="checkbox" name="print_show_logo" value="1" @checked($brand['print_show_logo']==='1') style="width:auto"> نمایش لوگو در چاپ‌ها (صورتجلسه حمل و ...)</label>
          <label style="display:flex;gap:8px;align-items:center;font-weight:400"><input type="checkbox" name="date_show_gregorian" value="1" @checked($brand['date_show_gregorian']==='1') style="width:auto"> نمایش تاریخ میلادی کنار تاریخ شمسی (فوتر)</label>
          <div style="max-width:220px"><label>تعداد ردیف در هر صفحه جدول‌ها</label>
            <input type="number" name="pagination_per_page" value="{{ $brand['pagination_per_page'] }}" min="10" max="200"></div>
          <button class="btn btn-gold">ذخیره تنظیمات</button>
        </div>
      </form>

      <hr style="margin:16px 0;border:none;border-top:1px dashed var(--border)">
      <div style="font-size:12px;color:var(--muted);line-height:2.2">
        <strong style="color:var(--text)">🔗 سایر پنل‌های تنظیمات:</strong><br>
        <a href="{{ route('notifications.settings') }}">🔌 درگاه‌های پیامک و ربات‌ها</a> ·
        <a href="{{ route('notifications.templates') }}">📄 قالب‌های پیام</a> ·
        <a href="{{ route('payroll.settings') }}">💰 تنظیمات حقوق و دستمزد</a> ·
        <a href="{{ route('chat.settings') }}">🎛 تنظیمات آپلود چت</a> ·
        <a href="{{ route('letters.letterheads') }}">📄 سربرگ‌ها و مختصات چاپ</a> ·
        <a href="{{ route('backups.index') }}">🗄️ زمان‌بندی بک‌آپ</a> ·
        <a href="{{ route('updates.index') }}">⬆ بروزرسانی سامانه</a> ·
        <a href="{{ route('users.index') }}">🔐 کاربران و نقش‌ها</a> ·
        <a href="{{ route('requests.flows') }}">🔀 گردش‌های تایید</a> ·
        <a href="{{ route('gps.sites') }}">🗺 سایت‌های کاری GPS</a> ·
        <a href="{{ route('chat.settings') }}">💬 گروه‌های چت</a>
      </div>
    </div>
  </div>
</div>
@endsection
