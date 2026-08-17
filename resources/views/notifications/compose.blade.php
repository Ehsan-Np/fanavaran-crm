@extends('layouts.app')
@section('title', 'ارسال پیام و اطلاعیه')
@section('content')

<form method="POST" action="{{ route('notifications.send') }}">
  @csrf
  <div class="grid g2" style="grid-template-columns: 1fr 380px">
    <div class="card">
      <div class="card-h">متن پیام</div>
      <div class="card-b">
        <div style="margin-bottom:12px">
          <label>استفاده از قالب آماده</label>
          <select onchange="if(this.value) document.getElementById('msgBody').value = this.value">
            <option value="">— انتخاب قالب —</option>
            @foreach($templates as $t)<option value="{{ $t->body }}">{{ $t->title }}</option>@endforeach
          </select>
        </div>
        <label>متن پیام * <span style="font-weight:400;color:var(--muted)">(متغیرها: {name} نام پرسنل — {code} کد پرسنلی)</span></label>
        <textarea name="message" id="msgBody" rows="6" required placeholder="همکار گرامی {name}، حقوق فروردین ماه شما واریز شد. شرکت فن آوران دریا"></textarea>

        <div style="margin-top:16px">
          <label>کانال‌های ارسال * (یک یا چند مورد)</label>
          <div style="display:flex;gap:16px;flex-wrap:wrap;padding:12px;background:#f8fafc;border-radius:8px">
            <label style="display:flex;gap:7px;align-items:center;margin:0;font-weight:400;cursor:pointer"><input type="checkbox" name="channels[]" value="kavenegar" checked style="width:auto"> 📱 پیامک — کاوه‌نگار</label>
            <label style="display:flex;gap:7px;align-items:center;margin:0;font-weight:400;cursor:pointer"><input type="checkbox" name="channels[]" value="mellipayamak" style="width:auto"> 📱 پیامک — ملی پیامک</label>
            <label style="display:flex;gap:7px;align-items:center;margin:0;font-weight:400;cursor:pointer"><input type="checkbox" name="channels[]" value="bale" style="width:auto"> 🟢 ربات بله</label>
            <label style="display:flex;gap:7px;align-items:center;margin:0;font-weight:400;cursor:pointer"><input type="checkbox" name="channels[]" value="telegram" style="width:auto"> 🔵 ربات تلگرام</label>
            <label style="display:flex;gap:7px;align-items:center;margin:0;font-weight:400;cursor:pointer"><input type="checkbox" name="channels[]" value="rubika" style="width:auto"> 🟣 ربات روبیکا</label>
          </div>
        </div>
        <button class="btn btn-gold" style="margin-top:16px;font-size:15px;padding:11px 30px">📨 ارسال پیام</button>
      </div>
    </div>

    <div class="card" style="align-self:flex-start">
      <div class="card-h">گیرندگان
        <label style="font-weight:400;font-size:12px;display:flex;gap:6px;align-items:center;margin:0"><input type="checkbox" onchange="document.querySelectorAll('.rcpt').forEach(c=>c.checked=this.checked)" style="width:auto"> همه</label>
      </div>
      <div class="card-b" style="max-height:480px;overflow-y:auto">
        @foreach($personnel as $p)
        <label style="display:flex;gap:8px;align-items:center;padding:7px 4px;border-bottom:1px dashed var(--border);margin:0;font-weight:400;cursor:pointer">
          <input type="checkbox" class="rcpt" name="personnel_ids[]" value="{{ $p->id }}" style="width:auto">
          <span style="flex:1">{{ $p->full_name }}</span>
          <span style="color:var(--muted);font-size:11.5px">{{ $p->phone ?? 'بدون شماره!' }}</span>
        </label>
        @endforeach
      </div>
    </div>
  </div>
</form>
@endsection
