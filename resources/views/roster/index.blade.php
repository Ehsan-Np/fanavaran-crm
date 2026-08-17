@extends('layouts.app')
@section('title', 'جدول شیفت‌بندی ماهانه — ' . \App\Models\Payslip::monthName($month) . ' ' . $year)
@section('content')

<div class="card">
  <div class="card-b toolbar">
    <form method="GET" class="toolbar">
      <div><label>سال</label><input name="year" value="{{ $year }}" style="width:90px"></div>
      <div><label>ماه</label>
        <select name="month" style="width:120px">
          @for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($month==$m)>{{ \App\Models\Payslip::monthName($m) }}</option>@endfor
        </select>
      </div>
      <div style="min-width:180px"><label>الگوی شیفت</label>
        <select name="pattern_id"><option value="">همه</option>
          @foreach($patterns as $pt)<option value="{{ $pt->id }}" @selected(request('pattern_id')==$pt->id)>{{ $pt->name }}</option>@endforeach
        </select>
      </div>
      <div><label>تیم</label><input name="team" value="{{ request('team') }}" placeholder="الف" style="width:70px"></div>
      <button class="btn btn-primary">نمایش</button>
    </form>
    <button class="btn btn-gold" onclick="document.getElementById('assignBox').style.display=''">⚙ تخصیص شیفت گروهی</button>
  </div>
</div>

{{-- فرم تخصیص شیفت --}}
<div class="card" id="assignBox" style="display:none">
  <div class="card-h">تخصیص شیفت — تعیین وضعیت تیم در تاریخ مبدا (برنامه تا پایان ماه خودکار ساخته می‌شود)</div>
  <div class="card-b">
    <form method="POST" action="{{ route('roster.assign') }}">
      @csrf
      <div class="frm" style="grid-template-columns:repeat(4,1fr)">
        <div><label>الگوی شیفت *</label>
          <select name="shift_pattern_id" id="asgPattern" onchange="updateSlotOptions()" required>
            @foreach($patterns as $pt)<option value="{{ $pt->id }}" data-type="{{ $pt->type }}">{{ $pt->name }}</option>@endforeach
          </select>
        </div>
        <div><label>تاریخ مبدا (شمسی) *</label><input name="anchor_jdate" placeholder="{{ $year }}/{{ str_pad($month,2,'0',STR_PAD_LEFT) }}/01" required></div>
        <div><label>وضعیت در تاریخ مبدا *</label>
          <select name="start_slot" id="asgSlot" required></select>
        </div>
        <div><label>نام تیم (اختیاری)</label><input name="team" placeholder="الف / ب / پ"></div>
      </div>
      <div style="margin-top:10px"><label>پرسنل * (چند نفر با هم)</label>
        <div style="max-height:150px;overflow-y:auto;border:1px solid var(--border);border-radius:6px;padding:8px;display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:2px">
          @foreach($allPersonnel as $p)
          <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400;font-size:12.5px;cursor:pointer">
            <input type="checkbox" name="personnel_ids[]" value="{{ $p->id }}" style="width:auto"> {{ $p->code }} — {{ $p->full_name }}
          </label>
          @endforeach
        </div>
      </div>
      <button class="btn btn-gold" style="margin-top:12px">ثبت تخصیص و ساخت برنامه</button>
      <button type="button" class="btn btn-outline" onclick="document.getElementById('assignBox').style.display='none'">بستن</button>
    </form>
    <div style="margin-top:10px;padding:10px;background:#f0f7ff;border-radius:6px;font-size:12.5px;line-height:2">
      💡 <strong>مثال چرخش ۱۲/۲۴:</strong> اگر گروه الف روز ۱ ماه «صبح» باشد → همان روز شب: گروه ب → روز ۲ صبح: گروه پ → روز ۲ شب: گروه الف → روز ۳ صبح: گروه ب و... .
      کافیست برای هر گروه فقط وضعیتش در تاریخ مبدا را انتخاب کنید: الف=«صبحِ مبدا»، ب=«شبِ مبدا»، پ=«استراحت (صبح روز بعد)».
    </div>
  </div>
</div>

{{-- جدول شیفت ماهانه --}}
<div class="card">
  <div class="card-h">
    برنامه {{ \App\Models\Payslip::monthName($month) }} {{ $year }} ({{ count($roster) }} نفر — گروه‌بندی الف/ب/پ)
    <span style="font-size:11px;font-weight:400;display:flex;gap:6px;align-items:center;flex-wrap:wrap">
      <span style="background:{{ $teamColors['الف'] }};padding:2px 10px;border-radius:4px;font-weight:700">گروه الف</span>
      <span style="background:{{ $teamColors['ب'] }};padding:2px 10px;border-radius:4px;font-weight:700">گروه ب</span>
      <span style="background:{{ $teamColors['پ'] }};padding:2px 10px;border-radius:4px;font-weight:700">گروه پ</span>
      <span style="background:#fff3cd;padding:2px 8px;border-radius:4px">صبح</span>
      <span style="background:#d6e4f7;padding:2px 8px;border-radius:4px">شب</span>
      <span style="background:#e2e8f0;padding:2px 8px;border-radius:4px">🛌 آف ۲۴س</span>
      <form method="POST" action="{{ route('roster.team-colors') }}" style="display:inline-flex;gap:4px;align-items:center">
        @csrf
        <input type="color" name="team_color_alef" value="{{ $teamColors['الف'] }}" title="رنگ گروه الف" style="width:28px;height:24px;padding:1px;cursor:pointer">
        <input type="color" name="team_color_be" value="{{ $teamColors['ب'] }}" title="رنگ گروه ب" style="width:28px;height:24px;padding:1px;cursor:pointer">
        <input type="color" name="team_color_pe" value="{{ $teamColors['پ'] }}" title="رنگ گروه پ" style="width:28px;height:24px;padding:1px;cursor:pointer">
        <button class="btn btn-sm btn-outline" style="padding:3px 8px;font-size:10px">🎨 ذخیره رنگ</button>
      </form>
    </span>
  </div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:11px">
      <tr>
        <th style="position:sticky;right:0;background:#f8fafc;z-index:2;min-width:150px">پرسنل</th>
        <th>شیفت / تیم</th>
        @for($d=1;$d<=$daysInMonth;$d++)
          <th style="min-width:34px;text-align:center;{{ [$year,$month,$d]==$today ? 'background:var(--gold);color:#1a202c' : '' }}">{{ $d }}</th>
        @endfor
      </tr>
      @php $prevTeam = 'SENTINEL_START'; @endphp
      @forelse($roster as $pid => $row)
      @php $rowTeam = $row['assignment']->team ?? null; @endphp
      @php $teamBg = $teamColors[$rowTeam] ?? '#f8fafc'; @endphp
      @if($rowTeam !== $prevTeam)
        <tr><td colspan="{{ $daysInMonth + 2 }}" style="background:{{ $teamBg }};font-weight:800;font-size:12px;padding:7px 12px;border-top:2px solid var(--navy)">
          {{ $rowTeam ? '👥 گروه ' . $rowTeam : '👤 بدون گروه (شیفت ثابت)' }}
        </td></tr>
        @php $prevTeam = $rowTeam; @endphp
      @endif
      <tr>
        <td style="position:sticky;right:0;background:{{ $teamBg }};z-index:1;font-weight:700;white-space:nowrap;border-right:4px solid {{ $rowTeam ? 'var(--navy)' : 'transparent' }}">
          {{ $row['personnel']->full_name }}
          <span style="font-size:9px;color:var(--muted);display:block">کد {{ $row['personnel']->code }}</span>
        </td>
        <td style="white-space:nowrap;font-size:10px;color:var(--muted);background:{{ $teamBg }}">{{ $row['assignment']->pattern->name ?? '' }}{{ $rowTeam ? ' — '.$rowTeam : '' }}</td>
        @for($d=1;$d<=$daysInMonth;$d++)
          @php
            $shift = $row['days'][$d] ?? null;
            $rec = ($attendance[$pid.'-'.$d] ?? collect())->first();
            $bg = $shift === null ? '#e2e8f0' : (in_array($shift['label'], ['شب','عصر']) || ($shift['crosses_midnight'] ?? false) ? '#d6e4f7' : '#fff3cd');
            if ($rec && $rec->day_type === 'absence') $bg = '#fecaca';
            if ($rec && in_array($rec->day_type, ['daily_leave','hourly_leave'])) $bg = '#e9d5ff';
            $cellJson = json_encode([
                'name' => $row['personnel']->full_name,
                'shift' => $shift,
                'rec' => $rec ? ['type' => $rec->day_type,
                                 'in' => $rec->check_in ? substr($rec->check_in, 0, 5) : null,
                                 'out' => $rec->check_out ? substr($rec->check_out, 0, 5) : null,
                                 'hl' => $rec->hourly_leave_minutes] : null,
            ], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT);
          @endphp
          <td style="text-align:center;background:{{ $bg }};cursor:pointer;padding:4px 2px"
              onclick='openCell({{ $pid }}, {{ $d }}, {{ $cellJson }})'>
            @if($shift)
              <div style="font-weight:700">{{ $shift['label'] }}@if(!empty($shift['override']))<span title="ویرایش دستی" style="color:#b45309"> ✏</span>@php $ovr = \App\Models\ShiftOverride::where('personnel_id', $row['personnel']->id)->where('jdate', sprintf('%d/%02d/%02d', $year, $month, $d))->first(); @endphp @if($ovr)<a href="{{ route('audit.history', ['shift-override', $ovr->id]) }}" title="تاریخچه تغییرات این شیفت" style="text-decoration:none;font-size:9px">🕐</a>@endif @endif</div>
              <div style="font-size:9px;direction:ltr">{{ $shift['start'] }}-{{ $shift['end'] === '24:00' ? '24' : $shift['end'] }}{{ ($shift['crosses_midnight'] ?? false) ? '⁺¹' : '' }}</div>
            @else
              <div style="color:#64748b;font-size:9px;line-height:1.3">🛌<br>آف<br>۲۴س</div>
            @endif
            @if($rec)
              <div style="font-size:10px;color:{{ $rec->day_type=='work'?'var(--green)':'var(--red)' }}">
                {{ $rec->day_type=='work' ? '✓'.($rec->check_in ? ' '.substr($rec->check_in,0,5) : '') : \App\Models\AttendanceRecord::dayTypeLabel($rec->day_type) }}
              </div>
            @endif
          </td>
        @endfor
      </tr>
      @empty
      <tr><td colspan="{{ $daysInMonth + 2 }}" style="text-align:center;color:var(--muted);padding:30px">پرسنلی با تخصیص شیفت یافت نشد — از «تخصیص شیفت گروهی» شروع کنید</td></tr>
      @endforelse
    </table>
  </div>
</div>

{{-- مودال ثبت حضور --}}
<div id="cellModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:60;align-items:center;justify-content:center">
  <div class="card" style="width:430px;max-width:94vw;margin:0">
    <div class="card-h"><span id="cmTitle"></span> <button class="btn btn-sm btn-outline" onclick="document.getElementById('cellModal').style.display='none'">✕</button></div>
    <div class="card-b">
      <div id="cmPlan" style="background:#f8fafc;border-radius:6px;padding:8px 12px;font-size:12.5px;margin-bottom:12px"></div>
      <form method="POST" action="{{ route('roster.attendance') }}">
        @csrf
        <input type="hidden" name="personnel_id" id="cmPid">
        <input type="hidden" name="year" value="{{ $year }}">
        <input type="hidden" name="month" value="{{ $month }}">
        <input type="hidden" name="day" id="cmDay">
        <div style="display:grid;gap:10px">
          <div><label>وضعیت روز *</label>
            <select name="action" id="cmAction" onchange="toggleTimes()">
              <option value="present">✓ حاضر (ساعت شیفت خودکار)</option>
              <option value="custom">حاضر — ساعت دستی</option>
              <option value="absent">غیبت (بدون برگه)</option>
              <option value="daily_leave">مرخصی روزانه</option>
              <option value="rest">استراحت شیفت</option>
            </select>
          </div>
          <div id="cmTimes" style="display:flex;gap:8px">
            <div style="flex:1"><label>ورود</label><input name="check_in" id="cmIn" placeholder="07:00" style="direction:ltr;text-align:center"></div>
            <div style="flex:1"><label>خروج</label><input name="check_out" id="cmOut" placeholder="19:00" style="direction:ltr;text-align:center"></div>
            <div style="flex:1"><label>مرخصی ساعتی (دقیقه)</label><input name="hourly_leave_minutes" id="cmHl" type="number" value="0"></div>
          </div>
          <label id="cmNextWrap" style="display:flex;gap:8px;align-items:center;margin:0;font-weight:400;cursor:pointer">
            <input type="checkbox" name="check_out_next_day" id="cmNext" value="1" style="width:auto"> خروج در روز بعد (شیفت شب)
          </label>
          <div><label>توضیح</label><input name="note"></div>
          <button class="btn btn-gold">ثبت حضور و غیاب</button>
        </div>
      </form>

      {{-- ویرایش دستی شیفت این روز (override برنامه چرخشی) --}}
      <hr style="margin:14px 0;border:none;border-top:1px dashed var(--border)">
      <form method="POST" action="{{ route('roster.override') }}">
        @csrf
        <input type="hidden" name="personnel_id" id="ovPid">
        <input type="hidden" name="year" value="{{ $year }}">
        <input type="hidden" name="month" value="{{ $month }}">
        <input type="hidden" name="day" id="ovDay">
        <strong style="font-size:12.5px">✏ ویرایش شیفت این روز (جایگزین برنامه خودکار)</strong>
        <div style="display:flex;gap:6px;margin-top:8px;align-items:flex-end;flex-wrap:wrap">
          <div><label style="font-size:11px">نوع شیفت</label>
            <select name="label" style="width:110px">
              <option value="صبح">صبح</option>
              <option value="عصر">عصر</option>
              <option value="شب">شب</option>
              <option value="استراحت">🛌 آف ۲۴س</option>
              <option value="حذف">↩ حذف ویرایش (برگشت خودکار)</option>
            </select>
          </div>
          <div><label style="font-size:11px">ورود</label><input name="start_time" placeholder="07:00" style="width:70px;direction:ltr;text-align:center"></div>
          <div><label style="font-size:11px">خروج</label><input name="end_time" placeholder="19:00" style="width:70px;direction:ltr;text-align:center"></div>
          <button class="btn btn-sm btn-primary">ذخیره شیفت</button>
        </div>
        <div style="font-size:10.5px;color:var(--muted);margin-top:4px">خانه‌های ویرایش‌شده با علامت ✏ مشخص می‌شوند — هر تغییر شیفت با نام تغییردهنده در «تاریخچه» ثبت می‌شود (دکمه 🕐 روی سلول‌های ✏).</div>
      </form>
    </div>
  </div>
</div>

<script>
function openCell(pid, day, data) {
  const name = data.name, shift = data.shift, rec = data.rec;
  document.getElementById('cmPid').value = pid;
  document.getElementById('cmDay').value = day;
  document.getElementById('ovPid').value = pid;
  document.getElementById('ovDay').value = day;
  document.getElementById('cmTitle').textContent = name + ' — روز ' + day;
  const plan = document.getElementById('cmPlan');
  if (shift) {
    plan.innerHTML = '📋 شیفت برنامه: <strong>' + shift.label + '</strong> از <b dir="ltr">' + shift.start + '</b> تا <b dir="ltr">' + shift.end + '</b>' + (shift.crosses_midnight ? ' (روز بعد)' : '');
    document.getElementById('cmIn').value = shift.start;
    document.getElementById('cmOut').value = shift.end === '24:00' ? '00:00' : shift.end;
    document.getElementById('cmNext').checked = !!shift.crosses_midnight;
  } else {
    plan.innerHTML = '📋 طبق برنامه: <strong>استراحت</strong> — در صورت حضور، ساعت را دستی وارد کنید (تعطیل‌کاری/اضافه‌کاری خودکار محاسبه می‌شود)';
    document.getElementById('cmIn').value = ''; document.getElementById('cmOut').value = '';
    document.getElementById('cmNext').checked = false;
  }
  if (rec) {
    plan.innerHTML += '<br>📌 ثبت فعلی: ' + (rec.type === 'work' ? ('حاضر ' + (rec.in||'') + ' تا ' + (rec.out||'')) : rec.type) + (rec.hl > 0 ? ' | مرخصی ساعتی: ' + rec.hl + ' دقیقه' : '');
    if (rec.in) document.getElementById('cmIn').value = rec.in;
    if (rec.out) document.getElementById('cmOut').value = rec.out;
    if (rec.hl) document.getElementById('cmHl').value = rec.hl;
  }
  document.getElementById('cmAction').value = 'present';
  toggleTimes();
  document.getElementById('cellModal').style.display = 'flex';
}
function toggleTimes() {
  const a = document.getElementById('cmAction').value;
  const show = a === 'present' || a === 'custom';
  document.getElementById('cmTimes').style.display = show ? 'flex' : 'none';
  document.getElementById('cmNextWrap').style.display = show ? 'flex' : 'none';
}
function updateSlotOptions() {
  const sel = document.getElementById('asgPattern');
  const type = sel.options[sel.selectedIndex].dataset.type;
  const slot = document.getElementById('asgSlot');
  let opts = '';
  if (type === 'cycle_12_24') {
    opts = '<option value="morning">صبحِ تاریخ مبدا (۰۷-۱۹)</option><option value="night">شبِ تاریخ مبدا (۱۹-۰۷)</option><option value="rest">استراحت در مبدا (صبحِ روز بعد)</option>';
  } else if (type === 'rotating_8h') {
    opts = '<option value="0">هفته صبح (۸-۱۶)</option><option value="1">هفته عصر (۱۶-۲۴)</option><option value="2">هفته شب (۲۴-۸)</option>';
  } else if (type === 'offshore_20_10') {
    opts = '<option value="0">روز اولِ دوره ۲۰ روزه کار</option><option value="20">روز اولِ دوره ۱۰ روزه مرخصی</option>';
  } else if (type === 'cycle_48_48') {
    opts = '<option value="0">شروع ۴۸ ساعت کار (از ساعت ۱۶ مبدا)</option><option value="2">شروع ۴۸ ساعت استراحت</option>';
  } else {
    opts = '<option value="0">شروع عادی</option>';
  }
  slot.innerHTML = opts;
}
updateSlotOptions();
</script>
@endsection
