@extends('layouts.app')
@section('title', 'وضعیت ربات‌های اطلاع‌رسانی — همه مخاطبین')
@section('content')

{{-- آمار --}}
<div class="grid g3" style="grid-template-columns:repeat(3,1fr);gap:12px">
  @foreach($stats as $ch => $st)
  <div class="card"><div class="card-b" style="text-align:center">
    <div style="font-weight:800;color:var(--navy);margin-bottom:6px">{{ $st['label'] }}</div>
    <span style="color:#15803d;font-weight:700">{{ $st['active'] }} فعال</span> ·
    <span style="color:#a16207">{{ $st['invited'] }} دعوت‌شده</span> ·
    <span style="color:#b91c1c">{{ $st['stopped'] }} متوقف</span>
  </div></div>
  @endforeach
</div>

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  {{-- ثبت / تغییر وضعیت --}}
  <div class="card" style="align-self:flex-start">
    <div class="card-h">✍ ثبت / تغییر وضعیت ربات</div>
    <div class="card-b">
      <form method="POST" action="{{ route('bot-status.set') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>نوع مخاطب</label>
            <select name="subject_type" id="subType" onchange="fillSubjects()" required>
              @foreach($types as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select>
          </div>
          <div><label>مخاطب</label>
            <select name="subject_id" id="subId" required></select>
          </div>
          <div><label>شبکه اجتماعی</label>
            <select name="channel" required>
              @foreach($channels as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select>
          </div>
          <div><label>وضعیت جدید</label>
            <select name="status" id="newStatus" onchange="document.getElementById('stopBox').style.display = this.value==='stopped' ? '' : 'none'" required>
              <option value="invited">دعوت‌شده (پیامک لینک ارسال شد)</option>
              <option value="active">فعال (ربات را استارت کرده)</option>
              <option value="stopped">متوقف (ربات را غیرفعال کرده)</option>
            </select>
          </div>
          <div><label>شناسه چت (chat_id) — اختیاری</label><input name="chat_id" style="direction:ltr"></div>
          <div id="stopBox" style="display:none;background:#fefce8;border-radius:6px;padding:8px">
            <label style="display:flex;gap:6px;align-items:center;font-weight:400;margin:0">
              <input type="checkbox" name="notify_sms" value="1" checked style="width:auto">
              📲 پیامک هشدار «لطفاً ربات را دوباره فعال کنید» ارسال شود
            </label>
          </div>
          <button class="btn btn-gold">ثبت وضعیت</button>
          <div style="font-size:11px;color:var(--muted);line-height:1.9">
            💡 هنگام ثبت وضعیت «متوقف» برای مخاطبی که فعال بوده، به‌صورت خودکار پیامک هشدار فعال‌سازی مجدد (قالب <code>bot_stopped</code>) برایش ارسال می‌شود.
          </div>
        </div>
      </form>
    </div>
  </div>

  {{-- فهرست وضعیت‌ها --}}
  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:8px">
        <select name="type" style="width:150px">
          <option value="">همه مخاطبین</option>
          @foreach($types as $k => $v)<option value="{{ $k }}" @selected(request('type')==$k)>{{ $v }}</option>@endforeach
        </select>
        <select name="channel" style="width:110px">
          <option value="">همه ربات‌ها</option>
          @foreach($channels as $k => $v)<option value="{{ $k }}" @selected(request('channel')==$k)>{{ $v }}</option>@endforeach
        </select>
        <select name="status" style="width:120px">
          <option value="">همه وضعیت‌ها</option>
          @foreach($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status')==$k)>{{ $v }}</option>@endforeach
        </select>
        <button class="btn btn-sm btn-primary">فیلتر</button>
      </form>
      <span>{{ $rows->total() }} رکورد</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>مخاطب</th><th>نوع</th><th>ربات</th><th>وضعیت</th><th>تلفن</th><th>فعال‌سازی</th><th>توقف</th><th>پیامک هشدار</th><th></th></tr>
        @forelse($rows as $row)
        @php($info = $row->subjectInfo())
        <tr>
          <td><strong>{{ $info['name'] }}</strong></td>
          <td>{{ $row->subject_type_label }}</td>
          <td>{{ $row->channel_label }}</td>
          <td>
            @if($row->status === 'active')<span style="color:#15803d;font-weight:700">● فعال</span>
            @elseif($row->status === 'stopped')<span style="color:#b91c1c;font-weight:700">● متوقف</span>
            @else <span style="color:#a16207">● دعوت‌شده</span>@endif
          </td>
          <td style="direction:ltr;text-align:right;font-size:12px">{{ $info['phone'] ?? '—' }}</td>
          <td style="font-size:11px">{{ $row->activated_at ? \Morilog\Jalali\Jalalian::fromCarbon($row->activated_at)->format('Y/m/d H:i') : '—' }}</td>
          <td style="font-size:11px">{{ $row->stopped_at ? \Morilog\Jalali\Jalalian::fromCarbon($row->stopped_at)->format('Y/m/d H:i') : '—' }}</td>
          <td style="font-size:11px">{{ $row->stop_notified_at ? '✓ ' . \Morilog\Jalali\Jalalian::fromCarbon($row->stop_notified_at)->format('Y/m/d H:i') : '—' }}</td>
          <td>
            <form method="POST" action="{{ route('bot-status.destroy', $row) }}" style="display:inline" onsubmit="return confirm('حذف رکورد؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:26px">رکوردی ثبت نشده — با ارسال پیامک دعوت (پرسنل/نمایشگاه) یا از فرم کنار، وضعیت‌ها اینجا ثبت می‌شوند.</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $rows->links() }}

<script>
const SUBJECTS = @json($subjects);
function fillSubjects() {
  const type = document.getElementById('subType').value;
  const sel = document.getElementById('subId');
  sel.innerHTML = '';
  (SUBJECTS[type] || []).forEach(s => {
    const o = document.createElement('option');
    o.value = s.id; o.textContent = s.name;
    sel.appendChild(o);
  });
}
fillSubjects();
</script>
@endsection
