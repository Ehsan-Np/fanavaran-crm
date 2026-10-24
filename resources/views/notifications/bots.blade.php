@extends('layouts.app')
@section('title', 'وضعیت عضویت پرسنل در ربات‌ها')
@section('content')

{{-- (v5.40) وضعیت درگاه پیامک — شفافیت کامل قبل از ارسال دعوت --}}
@if(!$smsConfigured)
<div class="card" style="border:2px solid #b45309;background:#fffbeb">
  <div class="card-b" style="font-size:12.5px;line-height:2">
    ⚠ <b>هیچ درگاه پیامکی پیکربندی نشده است</b> — پیامک دعوت «واقعی» ارسال نمی‌شود و فقط در حالت شبیه‌سازی ثبت می‌گردد.<br>
    برای ارسال واقعی: <a href="{{ route('notifications.settings') }}" style="font-weight:700">تنظیمات اطلاع‌رسانی</a> ← کلید API کاوه‌نگار <b>یا</b> نام کاربری/رمز ملی‌پیامک را ذخیره کنید، سپس با دکمه «📨 ارسال پیامک آزمایشی» صحت آن را تست کنید.
    <br>ℹ️ توکن ربات (بله/تلگرام/روبیکا) فقط برای ارسال «پیام داخل ربات» است؛ <b>پیامکِ دعوت</b> از درگاه پیامک (کاوه‌نگار/ملی‌پیامک) ارسال می‌شود — این دو جدا هستند.
  </div>
</div>
@else
<div class="card" style="border-color:#86efac;background:#f0fdf4">
  <div class="card-b" style="font-size:12.5px">✅ درگاه پیامک فعال: <b>{{ $smsChannel === 'kavenegar' ? 'کاوه‌نگار' : 'ملی پیامک' }}</b> — پیامک‌های دعوت واقعی ارسال می‌شوند.</div>
</div>
@endif

<form method="POST" action="{{ route('notifications.bots.invite') }}">
  @csrf
  <div class="card">
    <div class="card-b toolbar">
      <div>
        <label>ارسال پیامک دعوت با لینک فعال‌سازی ربات‌های:</label>
        <div style="display:flex;gap:14px;padding:8px;background:#f8fafc;border-radius:6px">
          <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="bale" checked style="width:auto"> بله {{ $botLinks['bale'] ? '✓' : '(لینک ثبت نشده)' }}</label>
          <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="telegram" style="width:auto"> تلگرام {{ $botLinks['telegram'] ? '✓' : '(لینک ثبت نشده)' }}</label>
          <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="rubika" style="width:auto"> روبیکا {{ $botLinks['rubika'] ? '✓' : '(لینک ثبت نشده)' }}</label>
        </div>
      </div>
      <button class="btn btn-gold">📨 ارسال دعوت به انتخاب‌شده‌ها</button>
      {{-- 🔑 (v5.48) پیامک فعال‌سازی خودکار: لینک deep-link — پرسنل Start می‌زند و chat_id خودکار ثبت می‌شود --}}
      <button class="btn btn-primary" formaction="{{ route('notifications.bots.activation-sms') }}"
              title="پیامک لینک فعال‌سازی هوشمند: با زدن لینک و Start، عضویت خودکار «ثبت‌نام‌شده» می‌شود — بدون ثبت دستی chat_id">🔑 پیامک فعال‌سازی خودکار</button>
      <label style="font-weight:400;display:flex;gap:6px;align-items:center;margin:0"><input type="checkbox" onchange="document.querySelectorAll('.rcpt').forEach(c=>c.checked=this.checked)" style="width:auto"> انتخاب همه</label>
    </div>
  </div>

  <div class="card">
    <div class="card-h">وضعیت ثبت‌نام پرسنل در ربات‌ها</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th></th><th>پرسنل</th><th>موبایل</th><th>بله</th><th>تلگرام</th><th>روبیکا</th></tr>
        @foreach($personnel as $p)
        <tr>
          <td><input type="checkbox" class="rcpt" name="personnel_ids[]" value="{{ $p->id }}" style="width:auto"></td>
          <td><strong>{{ $p->full_name }}</strong></td>
          <td>{{ $p->phone ?? '— بدون شماره!' }}</td>
          @foreach(['bale', 'telegram', 'rubika'] as $ch)
          @php $reg = $p->botRegistrations->firstWhere('channel', $ch); @endphp
          <td>
            @if(!$reg)
              <span class="badge b-gray">دعوت نشده</span>
            @elseif($reg->status === 'registered')
              <span class="badge b-green">✓ ثبت‌نام شده</span>
            @elseif($reg->status === 'blocked')
              <span class="badge b-red">مسدود کرده</span>
            @else
              <span class="badge b-gold">دعوت شده</span>
              <button type="button" class="btn btn-sm btn-outline" onclick="confirmReg({{ $reg->id }})">تایید عضویت</button>
            @endif
          </td>
          @endforeach
        </tr>
        @endforeach
      </table>
    </div>
  </div>
</form>

{{-- فرم مخفی تایید عضویت --}}
<form method="POST" id="regForm" style="display:none">
  @csrf @method('PUT')
  <input type="hidden" name="status" value="registered">
  <input type="hidden" name="chat_id" id="regChatId">
</form>

<script>
function confirmReg(id) {
  const chatId = prompt('شناسه چت (chat_id) کاربر در ربات را وارد کنید (اختیاری — از پیام /start ربات):', '');
  if (chatId === null) return;
  const f = document.getElementById('regForm');
  f.action = '{{ url("notifications/bots") }}/' + id;
  document.getElementById('regChatId').value = chatId;
  f.submit();
}
</script>
@endsection
