@extends('layouts.app')
@section('title', 'مراجعین نمایشگاه')
@section('content')

{{-- آمار کوتاه --}}
<div class="grid g3" style="grid-template-columns:repeat(3,1fr);gap:12px">
  <div class="card"><div class="card-b" style="text-align:center"><div style="font-size:26px;font-weight:700">{{ $stats['total'] }}</div><div style="color:var(--muted);font-size:12px">کل مراجعین ثبت‌شده</div></div></div>
  <div class="card"><div class="card-b" style="text-align:center"><div style="font-size:26px;font-weight:700;color:#1e3a5f">{{ $stats['sms_sent'] }}</div><div style="color:var(--muted);font-size:12px">پیامک دعوت ارسال‌شده</div></div></div>
  <div class="card"><div class="card-b" style="text-align:center"><div style="font-size:26px;font-weight:700;color:#15803d">{{ $stats['joined'] }}</div><div style="color:var(--muted);font-size:12px">عضو ربات‌های اطلاع‌رسانی</div></div></div>
</div>

{{-- نوار اکسل --}}
<div class="card">
  <div class="card-b toolbar" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
    <a class="btn btn-outline" href="{{ route('expo.template') }}">⬇ دانلود قالب اکسل</a>
    <a class="btn btn-outline" href="{{ route('expo.export') }}">📤 برون‌بری اکسل مراجعین</a>
    <form method="POST" action="{{ route('expo.import') }}" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:flex-end">
      @csrf
      <div><label>درون‌ریزی اکسل مراجعین</label><input type="file" name="file" accept=".xlsx,.xls,.csv" required style="max-width:230px"></div>
      <button class="btn btn-primary">آپلود</button>
    </form>
    <span style="font-size:11px;color:var(--muted)">تشخیص تکراری خودکار: موبایل ← (نام کامل + شرکت)</span>
  </div>
</div>
@if(session('import_errors') && count(session('import_errors')))
<div class="card"><div class="card-b" style="color:#b91c1c;font-size:12px">
  @foreach(session('import_errors') as $e)<div>• {{ $e }}</div>@endforeach
</div></div>
@endif

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  {{-- فرم ثبت سریع در غرفه --}}
  <div style="align-self:flex-start;display:grid;gap:14px">
    <div class="card" style="margin:0">
      <div class="card-h">🎪 ثبت سریع مراجع غرفه</div>
      <div class="card-b">
        <form method="POST" action="{{ route('expo.store') }}">
          @csrf
          <div style="display:grid;gap:10px">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
              <div><label>نام *</label><input name="first_name" value="{{ old('first_name') }}" required></div>
              <div><label>نام خانوادگی *</label><input name="last_name" value="{{ old('last_name') }}" required></div>
            </div>
            <div><label>سمت</label><input name="position" value="{{ old('position') }}" placeholder="مثلاً: مدیر خرید"></div>
            <div><label>نام شرکت</label><input name="company_name" value="{{ old('company_name') }}"></div>
            <div><label>حوزه فعالیت</label><input name="business_field" value="{{ old('business_field') }}" placeholder="مثلاً: خوراک آبزیان / مرغداری"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
              <div><label>موبایل</label><input name="phone" value="{{ old('phone') }}" placeholder="0917..."></div>
              <div><label>شهر</label><input name="city" value="{{ old('city') }}"></div>
            </div>
            <div><label>ایمیل</label><input name="email" value="{{ old('email') }}" style="direction:ltr"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
              <div><label>نام نمایشگاه</label><input name="expo_name" value="{{ old('expo_name', request('expo')) }}" placeholder="نمایشگاه شیلات تهران ۱۴۰۵"></div>
              <div><label>تاریخ مراجعه (شمسی)</label><input name="visit_date" value="{{ old('visit_date', \Morilog\Jalali\Jalalian::now()->format('Y/m/d')) }}" style="direction:ltr"></div>
            </div>
            <div><label>توضیحات / علاقه‌مندی</label><textarea name="notes" rows="2">{{ old('notes') }}</textarea></div>
            <label style="display:flex;gap:6px;align-items:center;font-weight:400;background:#fefce8;padding:8px;border-radius:6px">
              <input type="checkbox" name="send_sms" value="1" checked style="width:auto">
              📲 همان لحظه پیامک دعوت (وب‌سایت + لینک ربات‌ها) ارسال شود
            </label>
            <button class="btn btn-gold">ثبت مراجع + ارسال پیامک</button>
          </div>
        </form>
      </div>
    </div>

    {{-- پیش‌نمایش قالب پیام‌ها --}}
    <div class="card" style="margin:0">
      <div class="card-h">📄 قالب پیام‌ها (قابل شخصی‌سازی)</div>
      <div class="card-b" style="font-size:12px">
        <div style="margin-bottom:8px"><strong>۱) پیامک دعوت پس از ثبت</strong> — کلید <code>expo_invite</code></div>
        <div style="background:#f8fafc;border-radius:6px;padding:8px;white-space:pre-wrap;margin-bottom:10px">{{ $inviteTemplate->body ?? \App\Http\Controllers\ExpoVisitorController::renderTemplate('expo_invite', new \App\Models\ExpoVisitor(['first_name'=>'{name}','last_name'=>''])) }}</div>
        <div style="margin-bottom:8px"><strong>۲) خوش‌آمد پس از عضویت در ربات</strong> — کلید <code>expo_welcome</code></div>
        <div style="background:#f8fafc;border-radius:6px;padding:8px;white-space:pre-wrap;margin-bottom:10px">{{ $welcomeTemplate->body ?? '' }}</div>
        <div style="color:var(--muted)">متغیرها: <code>{name}</code> <code>{first_name}</code> <code>{last_name}</code> <code>{position}</code> <code>{company}</code> <code>{field}</code> <code>{expo}</code> <code>{website}</code> <code>{bots}</code></div>
        <a class="btn btn-sm btn-outline" style="margin-top:8px" href="{{ route('notifications.templates') }}">ویرایش قالب‌ها در «قالب‌های پیام» ←</a>
        <div style="margin-top:6px;color:var(--muted)">آدرس وب‌سایت و لینک ربات‌ها در <a href="{{ route('notifications.settings') }}">درگاه‌های ارسال</a> تنظیم می‌شود.</div>
      </div>
    </div>
  </div>

  {{-- فهرست مراجعین --}}
  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:8px">
        <input name="search" value="{{ request('search') }}" placeholder="جستجوی نام، شرکت، موبایل..." style="width:200px">
        <select name="expo" style="width:180px">
          <option value="">همه نمایشگاه‌ها</option>
          @foreach($expos as $ex)<option value="{{ $ex }}" @selected(request('expo')==$ex)>{{ $ex }}</option>@endforeach
        </select>
        <button class="btn btn-sm btn-primary">جستجو</button>
      </form>
      <span>{{ $visitors->total() }} مراجع</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>نام و نام خانوادگی</th><th>سمت</th><th>شرکت</th><th>حوزه فعالیت</th><th>موبایل</th><th>نمایشگاه</th><th>تاریخ</th><th>پیامک</th><th>ربات‌ها</th><th>عملیات</th></tr>
        @forelse($visitors as $v)
        <tr>
          <td><strong>{{ $v->full_name }}</strong></td>
          <td>{{ $v->position ?? '—' }}</td>
          <td>{{ $v->company_name ?? '—' }}</td>
          <td>{{ $v->business_field ?? '—' }}</td>
          <td style="direction:ltr;text-align:right">{{ $v->phone ?? '—' }}</td>
          <td style="font-size:11px">{{ $v->expo_name ?? '—' }}</td>
          <td>{{ $v->visit_date_jalali ?? '—' }}</td>
          <td>
            @if($v->welcome_sms_status === 'sent')<span style="color:#15803d">✓ ارسال شد</span>
            @elseif($v->welcome_sms_status === 'simulated')<span style="color:#a16207">~ شبیه‌سازی</span>
            @elseif($v->welcome_sms_status === 'failed')<span style="color:#b91c1c">✗ ناموفق</span>
            @else <span style="color:var(--muted)">—</span>@endif
          </td>
          <td style="white-space:nowrap;font-size:11px">
            <span title="بله" style="{{ $v->bale_joined ? 'color:#15803d' : 'color:#cbd5e1' }}">● بله</span>
            <span title="تلگرام" style="{{ $v->telegram_joined ? 'color:#15803d' : 'color:#cbd5e1' }}">● تلگرام</span>
            <span title="روبیکا" style="{{ $v->rubika_joined ? 'color:#15803d' : 'color:#cbd5e1' }}">● روبیکا</span>
          </td>
          <td style="white-space:nowrap">
            <button class="btn btn-sm btn-outline" onclick="editRow({{ $v->id }}, {{ json_encode([$v->first_name,$v->last_name,$v->position,$v->company_name,$v->business_field,$v->phone,$v->email,$v->city,$v->expo_name,$v->visit_date_jalali,$v->notes], JSON_HEX_APOS|JSON_HEX_QUOT) }})">ویرایش</button>
            <button class="btn btn-sm btn-primary" onclick="joinRow({{ $v->id }}, '{{ $v->full_name }}')">عضویت ربات</button>
            <form method="POST" action="{{ route('expo.resend-sms', $v) }}" style="display:inline">
              @csrf<button class="btn btn-sm btn-outline" title="ارسال مجدد پیامک دعوت">📲</button>
            </form>
            <button class="btn btn-sm btn-outline" onclick="smsRow({{ $v->id }}, '{{ $v->full_name }}')">پیام</button>
            <form method="POST" action="{{ route('expo.destroy', $v) }}" style="display:inline" onsubmit="return confirm('حذف {{ $v->full_name }}؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="10" style="text-align:center;color:var(--muted);padding:26px">مراجعی ثبت نشده — اولین مراجع غرفه را از فرم کنار ثبت کنید.</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $visitors->links() }}

{{-- مودال ویرایش --}}
<div id="editModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:50;align-items:center;justify-content:center;overflow:auto">
  <div class="card" style="width:500px;max-width:92vw;margin:20px auto">
    <div class="card-h">ویرایش مراجع <button class="btn btn-sm btn-outline" onclick="closeModals()">✕</button></div>
    <div class="card-b">
      <form method="POST" id="editForm">
        @csrf @method('PUT')
        <div style="display:grid;gap:10px">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>نام *</label><input name="first_name" id="e_first" required></div>
            <div><label>نام خانوادگی *</label><input name="last_name" id="e_last" required></div>
          </div>
          <div><label>سمت</label><input name="position" id="e_position"></div>
          <div><label>نام شرکت</label><input name="company_name" id="e_company"></div>
          <div><label>حوزه فعالیت</label><input name="business_field" id="e_field"></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>موبایل</label><input name="phone" id="e_phone"></div>
            <div><label>شهر</label><input name="city" id="e_city"></div>
          </div>
          <div><label>ایمیل</label><input name="email" id="e_email" style="direction:ltr"></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>نام نمایشگاه</label><input name="expo_name" id="e_expo"></div>
            <div><label>تاریخ مراجعه (شمسی)</label><input name="visit_date" id="e_date" style="direction:ltr"></div>
          </div>
          <div><label>توضیحات</label><textarea name="notes" id="e_notes" rows="2"></textarea></div>
          <button class="btn btn-gold">ذخیره</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- مودال عضویت ربات --}}
<div id="joinModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:50;align-items:center;justify-content:center">
  <div class="card" style="width:440px;max-width:92vw;margin:0">
    <div class="card-h">ثبت عضویت ربات — <span id="j_name"></span> <button class="btn btn-sm btn-outline" onclick="closeModals()">✕</button></div>
    <div class="card-b">
      <form method="POST" id="joinForm">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>شبکه اجتماعی</label>
            <select name="channel" required>
              <option value="bale">بله</option>
              <option value="telegram">تلگرام</option>
              <option value="rubika">روبیکا</option>
            </select>
          </div>
          <div><label>شناسه چت (chat_id) — اختیاری</label><input name="chat_id" style="direction:ltr" placeholder="123456789"></div>
          <div style="background:#f0fdf4;border-radius:6px;padding:8px;font-size:12px;color:#166534">
            ✓ با ثبت عضویت، پیام خوش‌آمد شخصی‌سازی‌شده به‌صورت خودکار در همان شبکه اجتماعی برای مراجع ارسال می‌شود.
          </div>
          <button class="btn btn-gold">ثبت عضویت + ارسال خوش‌آمد</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- مودال پیام دلخواه --}}
<div id="smsModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:50;align-items:center;justify-content:center">
  <div class="card" style="width:440px;max-width:92vw;margin:0">
    <div class="card-h">ارسال پیام به <span id="s_name"></span> <button class="btn btn-sm btn-outline" onclick="closeModals()">✕</button></div>
    <div class="card-b">
      <form method="POST" id="smsForm">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>کانال‌های ارسال</label>
            <div style="display:flex;gap:12px;flex-wrap:wrap;padding:8px;background:#f8fafc;border-radius:6px">
              <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="kavenegar" checked style="width:auto"> پیامک</label>
              <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="bale" style="width:auto"> بله</label>
              <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="telegram" style="width:auto"> تلگرام</label>
              <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="rubika" style="width:auto"> روبیکا</label>
            </div>
          </div>
          <div><label>متن پیام</label><textarea name="message" rows="4" required placeholder="مثلاً: اطلاعیه تولید محموله جدید پودر ماهی..."></textarea></div>
          <button class="btn btn-gold">ارسال</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function editRow(id, d) {
  document.getElementById('editForm').action = '{{ url("expo") }}/' + id;
  const map = ['e_first','e_last','e_position','e_company','e_field','e_phone','e_email','e_city','e_expo','e_date','e_notes'];
  map.forEach((f,i) => document.getElementById(f).value = d[i] || '');
  document.getElementById('editModal').style.display = 'flex';
}
function joinRow(id, name) {
  document.getElementById('joinForm').action = '{{ url("expo") }}/' + id + '/joined';
  document.getElementById('j_name').textContent = name;
  document.getElementById('joinModal').style.display = 'flex';
}
function smsRow(id, name) {
  document.getElementById('smsForm').action = '{{ url("expo") }}/' + id + '/sms';
  document.getElementById('s_name').textContent = name;
  document.getElementById('smsModal').style.display = 'flex';
}
function closeModals() {
  ['editModal','joinModal','smsModal'].forEach(m => document.getElementById(m).style.display = 'none');
}
</script>
@endsection
