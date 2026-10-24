@extends('layouts.app')
@section('title', 'ربات ثبت هزینه تنخواه — تنظیمات و مدیریت')
@section('content')

{{-- 🤖 (v5.45) مدیریت کامل «ثبت هزینه از طریق پیام‌رسان» در بخش تنخواه:
     تنظیمات وبهوک/توکن‌ها + سوییچ فعال/غیرفعال + وضعیت عضویت تنخواه‌داران + آخرین ثبت‌های رباتی --}}

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="font-size:12.5px;line-height:2">
    🤖 <b>ربات ثبت هزینه تنخواه</b> — تنخواه‌دار از داخل تلگرام/بله/روبیکا هزینه ثبت می‌کند:
    «ثبت هزینه» ← مبلغ ← شرح ← تاریخ ← عکس رسید ← تایید — هزینه با وضعیت «در انتظار بررسی» در دفتر هزینه‌ها می‌نشیند،
    مانده کسر و در تاریخچه ممیزی با نشان کانال ثبت می‌شود.
    @if(($settings['petty_bot_enabled'] ?? '1') !== '1')<span class="badge b-red">⛔ ربات غیرفعال است</span>
    @else<span class="badge b-green">✅ ربات فعال است</span>@endif
  </div>
</div>

<div class="grid g2" style="align-items:start">
  {{-- تنظیمات کامل --}}
  <div class="card">
    <div class="card-h">⚙ تنظیمات ربات (مدیریت کامل)</div>
    <div class="card-b">
      <form method="POST" action="{{ route('pettycash.bot-settings.save') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <label style="display:flex;gap:8px;align-items:center;background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:10px">
            <input type="checkbox" name="petty_bot_enabled" value="1" @checked(($settings['petty_bot_enabled'] ?? '1') === '1') style="width:17px;height:17px">
            <b>ربات ثبت هزینه فعال باشد</b> <span style="font-size:11px;color:var(--muted)">(خاموش = وبهوک‌ها بی‌پاسخ؛ برای توقف موقت بدون پاک‌کردن تنظیمات)</span>
          </label>
          <div><label>🔑 کلید امنیتی وبهوک *</label>
            <div style="display:flex;gap:6px">
              <input name="petty_bot_webhook_token" id="pbTok" value="{{ $settings['petty_bot_webhook_token'] }}" style="direction:ltr;flex:1" placeholder="رشته تصادفی طولانی">
              <button type="button" class="btn btn-sm btn-outline" onclick="document.getElementById('pbTok').value = Array.from(crypto.getRandomValues(new Uint8Array(24))).map(b=>b.toString(16).padStart(2,'0')).join('')">🎲 تولید</button>
            </div>
          </div>
          <div><label>توکن ربات تلگرام</label><input name="telegram_bot_token" value="{{ $settings['telegram_bot_token'] }}" style="direction:ltr" placeholder="از BotFather"></div>
          <div><label>توکن ربات بله</label><input name="bale_bot_token" value="{{ $settings['bale_bot_token'] }}" style="direction:ltr" placeholder="از botfather بله"></div>
          <div><label>توکن ربات روبیکا</label><input name="rubika_bot_token" value="{{ $settings['rubika_bot_token'] }}" style="direction:ltr"></div>
          <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px">
            <div><label style="font-size:11px">لینک عضویت تلگرام</label><input name="telegram_bot_link" value="{{ $settings['telegram_bot_link'] }}" style="direction:ltr;font-size:11px"></div>
            <div><label style="font-size:11px">لینک عضویت بله</label><input name="bale_bot_link" value="{{ $settings['bale_bot_link'] }}" style="direction:ltr;font-size:11px"></div>
            <div><label style="font-size:11px">لینک عضویت روبیکا</label><input name="rubika_bot_link" value="{{ $settings['rubika_bot_link'] }}" style="direction:ltr;font-size:11px"></div>
          </div>
          <button class="btn btn-gold">💾 ذخیره تنظیمات ربات</button>
        </div>
      </form>

      @if($settings['petty_bot_webhook_token'])
      <div style="margin-top:14px;font-size:12px;background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:10px">
        <strong>آدرس وبهوک هر کانال (روی ربات تنظیم کنید):</strong>
        <table style="margin-top:6px;font-size:11px">
          <tr><th>تلگرام</th><td style="direction:ltr">{{ url('api/petty-bot/telegram/' . $settings['petty_bot_webhook_token']) }}</td></tr>
          <tr><th>بله</th><td style="direction:ltr">{{ url('api/petty-bot/bale/' . $settings['petty_bot_webhook_token']) }}</td></tr>
          <tr><th>روبیکا</th><td style="direction:ltr">{{ url('api/petty-bot/rubika/' . $settings['petty_bot_webhook_token']) }}</td></tr>
        </table>
        <div style="color:var(--muted);margin-top:6px">تلگرام: <code style="direction:ltr;display:inline-block">https://api.telegram.org/bot&lt;TOKEN&gt;/setWebhook?url=&lt;آدرس بالا&gt;</code> — بله مشابه با tapi.bale.ai</div>
      </div>
      @endif
      <div style="margin-top:10px;font-size:11.5px;color:var(--muted);line-height:2">
        🔐 کنترل دسترسی: فقط پرسنلی که ① در «عضویت ربات‌ها» وضعیت «ثبت‌نام شده» با chat_id دارد و ② تنخواه فعال به نامش است می‌تواند ثبت کند — بقیه پیام «شما تنخواه‌دار نیستید» می‌گیرند.
        | 📨 پیامک دعوت عضویت از <a href="{{ route('notifications.bots') }}">عضویت ربات‌ها</a> ارسال می‌شود{{ $smsConfigured ? '' : ' (⚠ درگاه پیامک هنوز تنظیم نشده)' }}.
      </div>
    </div>
  </div>

  <div>
    {{-- وضعیت عضویت تنخواه‌داران --}}
    <div class="card">
      <div class="card-h">👥 وضعیت عضویت تنخواه‌داران فعال ({{ $holders->count() }})</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table style="font-size:12px">
          <tr><th>تنخواه‌دار</th><th>موبایل</th><th>تلگرام</th><th>بله</th><th>روبیکا</th></tr>
          @forelse($holders as $h)
          <tr>
            <td><strong>{{ $h->full_name }}</strong></td>
            <td style="direction:ltr">{{ $h->phone ?: '—' }}</td>
            @foreach(['telegram', 'bale', 'rubika'] as $ch)
            @php $reg = $h->botRegistrations->firstWhere('channel', $ch); @endphp
            <td>
              @if($reg && $reg->status === 'registered')<span class="badge b-green">✓ آماده ثبت</span>
              @elseif($reg && $reg->status === 'invited')<span class="badge b-gold">دعوت‌شده</span>
              @elseif($reg && $reg->status === 'blocked')<span class="badge b-red">مسدود</span>
              @else<span class="badge b-gray">—</span>@endif
            </td>
            @endforeach
          </tr>
          @empty
          <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:22px">تنخواه فعالی تعریف نشده</td></tr>
          @endforelse
        </table>
      </div>
      <div class="card-b" style="font-size:11px;color:var(--muted)">مدیریت عضویت (ثبت chat_id / تغییر وضعیت): <a href="{{ route('notifications.bots') }}">اطلاع‌رسانی ← عضویت ربات‌ها</a></div>
    </div>

    {{-- آخرین ثبت‌های رباتی --}}
    <div class="card">
      <div class="card-h">📥 آخرین هزینه‌های ثبت‌شده از ربات ({{ $recentBotExpenses->count() }})</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table style="font-size:11.5px">
          <tr><th>#</th><th>تاریخ</th><th>تنخواه‌دار</th><th>شرح</th><th>مبلغ (ریال)</th><th>کانال</th><th>وضعیت</th></tr>
          @forelse($recentBotExpenses as $e)
          <tr>
            <td>{{ $e->id }}</td>
            <td style="white-space:nowrap">{{ $e->jdate }}</td>
            <td>{{ $e->fund->holder->full_name ?? '—' }}</td>
            <td style="text-align:right;max-width:160px">{{ $e->title }}</td>
            <td style="font-weight:700">{{ number_format((float)$e->amount) }}</td>
            <td><span class="badge b-blue">{{ ['telegram' => 'تلگرام', 'bale' => 'بله', 'rubika' => 'روبیکا'][$e->via] ?? $e->via }}</span></td>
            <td><span class="badge {{ $e->review_status=='approved'?'b-green':($e->review_status=='rejected'?'b-red':'b-gold') }}">{{ \App\Models\PettyCashExpense::statusLabel($e->review_status) }}</span></td>
          </tr>
          @empty
          <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:22px">هنوز هزینه‌ای از ربات ثبت نشده</td></tr>
          @endforelse
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
