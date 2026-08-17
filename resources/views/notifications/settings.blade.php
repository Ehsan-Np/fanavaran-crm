@extends('layouts.app')
@section('title', 'تنظیمات درگاه‌های اطلاع‌رسانی')
@section('content')

<form method="POST" action="{{ route('notifications.settings.save') }}">
  @csrf
  <div class="grid g2">
    <div class="card">
      <div class="card-h">🌐 وب‌سایت شرکت</div>
      <div class="card-b" style="display:grid;gap:12px">
        <div><label>آدرس وب‌سایت (در پیامک دعوت مراجعین نمایشگاه — متغیر <code>{website}</code>)</label>
          <input name="company_website" value="{{ $settings['company_website'] ?? '' }}" style="direction:ltr" placeholder="https://www.fanavarandarya.ir"></div>
      </div>
    </div>

    <div class="card">
      <div class="card-h">📱 پیامک — کاوه‌نگار</div>
      <div class="card-b" style="display:grid;gap:12px">
        <div><label>کلید API</label><input name="kavenegar_api_key" value="{{ $settings['kavenegar_api_key'] }}" style="direction:ltr" placeholder="از پنل kavenegar.com دریافت کنید"></div>
        <div><label>شماره خط ارسال</label><input name="kavenegar_sender" value="{{ $settings['kavenegar_sender'] }}" style="direction:ltr" placeholder="10004346...">
          <small style="color:var(--muted);font-size:11px">⚖ الزام رگولاتوری: پیامک‌های اداری/حقوقی سامانه باید از <strong>خط خدماتی</strong> ارسال شوند (نه خط تبلیغاتی) تا به مشترکین دارای «مسدودی تبلیغات» هم برسد — از پنل کاوه‌نگار خط خدماتی دریافت و اینجا ثبت کنید.</small></div>
      </div>
    </div>

    <div class="card">
      <div class="card-h">📱 پیامک — ملی پیامک</div>
      <div class="card-b" style="display:grid;gap:12px">
        <div><label>نام کاربری</label><input name="mellipayamak_username" value="{{ $settings['mellipayamak_username'] }}" style="direction:ltr"></div>
        <div><label>رمز عبور</label><input name="mellipayamak_password" value="{{ $settings['mellipayamak_password'] }}" type="password" style="direction:ltr"></div>
        <div><label>شماره خط ارسال</label><input name="mellipayamak_sender" value="{{ $settings['mellipayamak_sender'] }}" style="direction:ltr"></div>
      </div>
    </div>

    <div class="card">
      <div class="card-h">🟢 ربات بله</div>
      <div class="card-b" style="display:grid;gap:12px">
        <div><label>توکن ربات</label><input name="bale_bot_token" value="{{ $settings['bale_bot_token'] }}" style="direction:ltr" placeholder="از BotFather بله"></div>
        <div><label>لینک عضویت ربات (برای پیامک دعوت)</label><input name="bale_bot_link" value="{{ $settings['bale_bot_link'] }}" style="direction:ltr" placeholder="https://ble.ir/YourBot"></div>
      </div>
    </div>

    <div class="card">
      <div class="card-h">🔵 ربات تلگرام</div>
      <div class="card-b" style="display:grid;gap:12px">
        <div><label>توکن ربات</label><input name="telegram_bot_token" value="{{ $settings['telegram_bot_token'] }}" style="direction:ltr" placeholder="123456:ABC-DEF..."></div>
        <div><label>لینک عضویت ربات</label><input name="telegram_bot_link" value="{{ $settings['telegram_bot_link'] }}" style="direction:ltr" placeholder="https://t.me/YourBot"></div>
      </div>
    </div>

    <div class="card">
      <div class="card-h">🟣 ربات روبیکا</div>
      <div class="card-b" style="display:grid;gap:12px">
        <div><label>توکن ربات</label><input name="rubika_bot_token" value="{{ $settings['rubika_bot_token'] }}" style="direction:ltr"></div>
        <div><label>لینک عضویت ربات</label><input name="rubika_bot_link" value="{{ $settings['rubika_bot_link'] }}" style="direction:ltr" placeholder="https://rubika.ir/YourBot"></div>
      </div>
    </div>

    <div class="card" style="align-self:flex-start">
      <div class="card-h">ℹ️ راهنما</div>
      <div class="card-b" style="font-size:13px;color:var(--muted);line-height:2">
        • تا زمانی که کلید API ثبت نشود، ارسال‌ها در حالت <strong>شبیه‌سازی</strong> ثبت می‌شوند تا جریان کاری را کامل تست کنید.<br>
        • با ثبت کلیدها، ارسال واقعی فعال می‌شود و گزارش وضعیت در «گزارش ارسال‌ها» ثبت خواهد شد.<br>
        • برای ربات‌ها، پرسنل باید ابتدا از طریق پیامک دعوت (بخش «عضویت ربات‌ها») عضو ربات شوند.
      </div>
    </div>
  </div>
  <button class="btn btn-gold" style="font-size:15px;padding:11px 34px">ذخیره تنظیمات</button>
</form>

{{-- ═══ ربات ثبت هزینه تنخواه (تلگرام/بله/روبیکا) ═══ --}}
<div class="card">
  <div class="card-h">🤖 ربات ثبت هزینه تنخواه — مخصوص نقش «تنخواه‌دار»</div>
  <div class="card-b">
    <div style="background:#eef4fb;border-radius:8px;padding:10px 14px;font-size:12.5px;line-height:2.1;margin-bottom:12px">
      تنخواه‌دار می‌تواند از داخل تلگرام/بله/روبیکا هزینه ثبت کند: مبلغ ← علت هزینه ← تاریخ و ساعت ← عکس رسید ← تایید.
      هزینه با وضعیت «در انتظار بررسی» در سامانه ثبت و به حسابداری اطلاع داده می‌شود.<br>
      <strong>کنترل دسترسی:</strong> فقط کسانی که (۱) در «عضویت ربات‌ها» ثبت شده‌اند، (۲) صندوق تنخواه فعال به نامشان هست و (۳) نقش دارای مجوز تنخواه دارند — بقیه پیام «دسترسی ندارید» می‌گیرند.
    </div>
    <form method="POST" action="{{ route('notifications.settings.save') }}">
      @csrf
      <div class="frm">
        <div class="full"><label>کلید امنیتی وبهوک ربات تنخواه *</label>
          <div style="display:flex;gap:8px">
            <input name="petty_bot_webhook_token" id="pbToken" value="{{ $settings['petty_bot_webhook_token'] ?? '' }}" style="direction:ltr;flex:1" placeholder="یک رشته تصادفی طولانی">
            <button type="button" class="btn btn-outline" onclick="document.getElementById('pbToken').value = Array.from(crypto.getRandomValues(new Uint8Array(24))).map(b=>b.toString(16).padStart(2,'0')).join('')">🎲 تولید</button>
          </div>
        </div>
      </div>
      <button class="btn btn-gold" style="margin-top:10px">💾 ذخیره</button>
    </form>
    @php $tok = $settings['petty_bot_webhook_token'] ?? ''; @endphp
    @if($tok)
    <div style="margin-top:14px;font-size:12px">
      <strong>آدرس وبهوک برای تنظیم روی هر ربات:</strong>
      <table style="margin-top:6px">
        <tr><th>تلگرام</th><td style="direction:ltr;font-size:11px">{{ url('api/petty-bot/telegram/' . $tok) }}</td></tr>
        <tr><th>بله</th><td style="direction:ltr;font-size:11px">{{ url('api/petty-bot/bale/' . $tok) }}</td></tr>
        <tr><th>روبیکا</th><td style="direction:ltr;font-size:11px">{{ url('api/petty-bot/rubika/' . $tok) }}</td></tr>
      </table>
      <div style="color:var(--muted);margin-top:6px">تنظیم وبهوک تلگرام: <code style="direction:ltr;display:inline-block">https://api.telegram.org/bot&lt;TOKEN&gt;/setWebhook?url=&lt;آدرس بالا&gt;</code> (بله مشابه با tapi.bale.ai)</div>
    </div>
    @endif
  </div>
</div>
@endsection