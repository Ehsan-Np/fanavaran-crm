@extends('layouts.app')
@section('title', 'حضورغیاب ماهانه — ' . $person->full_name)
@section('content')

@php
  /* (v5.14) فرم ماهانه ساده — دقیقاً به سبک فرم اکسل رسمی شرکت:
     هر روز یک ردیف: تاریخ | روز هفته | وضعیت | ورود | خروج | مرخصی ساعتی | کارکرد | توضیح
     ویرایش با کلیک روی ردیف — بدون پیچیدگی. چند بازه ورود/خروج در پنل ویرایش. */
  $workDays = $records->where('day_type', 'work');
  $absents = $records->where('day_type', 'absence');
  $leaves = $records->whereIn('day_type', ['daily_leave', 'paid_legal_leave', 'unpaid_leave']);
  $sickDays = $records->where('day_type', 'sick');
  $totalWorked = (int) $records->sum('worked_minutes');
  $totalOt = (int) $records->sum('overtime_minutes');
  $totalNight = (int) $records->sum('night_minutes');
  $totalHourlyLeave = (int) $records->sum('hourly_leave_minutes');
  $fmt = fn ($m) => floor($m / 60) . ':' . str_pad($m % 60, 2, '0', STR_PAD_LEFT);
@endphp

<div style="margin-bottom:14px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
  <a href="{{ route('attendance.index') }}" class="btn btn-sm btn-outline">→ حضور و غیاب</a>
  <a href="{{ route('personnel.show', $person) }}" class="btn btn-sm btn-outline">🗃 پرونده جامع</a>
  <form method="GET" style="display:flex;gap:6px;align-items:center">
    <input name="year" type="number" value="{{ $year }}" style="width:90px">
    <select name="month" style="width:120px">
      @for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($month==$m)>{{ \App\Models\Payslip::monthName($m) }}</option>@endfor
    </select>
    <button class="btn btn-sm btn-primary">نمایش</button>
  </form>
</div>

{{-- سربرگ مثل فرم اکسل شرکت --}}
<div class="card" style="margin-bottom:14px">
  <div class="card-b" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:8px;font-size:12.5px;line-height:2">
    <div><strong>{{ $person->full_name }}</strong>{{ $person->father_name ? ' — نام پدر: ' . $person->father_name : '' }}<br>
      <span style="color:var(--muted)">{{ $person->jobTitle->name ?? '' }} — {{ $person->department->name ?? '' }}</span></div>
    <div>ماه: <strong>{{ \App\Models\Payslip::monthName($month) }} {{ $year }}</strong><br>
      <span style="color:var(--muted)">شروع به کار: {{ $person->hire_date ? \Morilog\Jalali\Jalalian::fromDateTime($person->hire_date)->format('Y/m/d') : '—' }}</span></div>
    <div>شیفت: {{ $person->shiftAssignments->first()?->pattern?->name ?? 'عادی' }}<br>
      <span style="color:var(--muted)">{{ $person->is_local ? 'بومی' : 'غیربومی' }} — کد {{ $person->code }}</span></div>
  </div>
</div>

{{-- خلاصه ماه --}}
<div class="grid g4" style="margin-bottom:14px">
  <div class="stat gold"><div class="num">{{ $fmt($totalWorked) }}</div><div class="lbl">کارکرد ({{ $workDays->count() }} روز)</div></div>
  <div class="stat"><div class="num">{{ $fmt($totalOt) }}</div><div class="lbl">اضافه‌کار</div></div>
  <div class="stat"><div class="num">{{ $leaves->count() }} روز + {{ $fmt($totalHourlyLeave) }}</div><div class="lbl">مرخصی (روزانه + ساعتی)</div></div>
  <div class="stat"><div class="num" style="color:{{ $absents->count() ? 'var(--red)' : 'inherit' }}">{{ $absents->count() }}</div><div class="lbl">غیبت</div></div>
</div>

{{-- ═══ جدول ساده ماهانه — هر روز یک ردیف، کلیک = ویرایش ═══ --}}
<div class="card">
  <div class="card-h">📋 فرم حضور و غیاب {{ \App\Models\Payslip::monthName($month) }} {{ $year }}
    <span style="font-size:11px;color:var(--muted)">روی هر ردیف کلیک کنید تا همان روز را ثبت/ویرایش کنید</span>
  </div>
  <div class="card-b" style="padding:0">
    <table>
      <tr>
        <th style="width:44px">روز</th><th>روز هفته</th><th>وضعیت</th>
        <th>ورود</th><th>خروج</th><th>مرخصی ساعتی</th><th>کارکرد</th><th>اضافه‌کار</th><th>توضیح</th><th style="width:56px"></th>
      </tr>
      @for($d = 1; $d <= $daysInMonth; $d++)
      @php
        $rec = $records[$d] ?? null;
        $hol = $holidays[$d] ?? null;
        $isFriday = ($weekdays[$d] ?? '') === 'جمعه';
        $rowBg = $isFriday || $hol ? '#fef2f2' : ($rec?->day_type === 'absence' ? '#fee2e2' : ($rec && in_array($rec->day_type, ['daily_leave','hourly_leave','paid_legal_leave','unpaid_leave','sick']) ? '#f3e8ff' : ''));
        $sessions = $rec?->sessions ?? collect();
      @endphp
      <tr style="{{ $rowBg ? 'background:' . $rowBg : '' }};cursor:pointer" onclick="editDay({{ $d }})" id="dayRow{{ $d }}">
        <td><strong>{{ $d }}</strong></td>
        <td>{{ $weekdays[$d] }}{!! $hol ? '<div style="font-size:10px;color:var(--red)">' . $hol->title . '</div>' : '' !!}</td>
        <td>
          @if($rec)
            <span class="badge {{ $rec->day_type == 'work' ? 'b-green' : ($rec->day_type == 'absence' ? 'b-red' : 'b-blue') }}" style="font-size:10.5px">{{ \App\Models\AttendanceRecord::dayTypeLabel($rec->day_type) }}</span>
          @elseif($isFriday || $hol)
            <span style="color:var(--muted);font-size:11px">تعطیل</span>
          @else
            <span style="color:#cbd5e1">—</span>
          @endif
        </td>
        <td class="money">{{ $rec?->check_in ? substr($rec->check_in, 0, 5) : '—' }}
          @if($sessions->count() > 1)<div style="font-size:9.5px;color:var(--muted)">{{ $sessions->count() }} بازه</div>@endif
        </td>
        <td class="money">{{ $rec?->check_out ? substr($rec->check_out, 0, 5) : '—' }}{{ $rec?->check_out_next_day ? ' (+۱)' : '' }}</td>
        <td class="money">{{ $rec?->hourly_leave_minutes ? $fmt($rec->hourly_leave_minutes) : '—' }}</td>
        <td class="money">{{ $rec?->worked_minutes ? $fmt($rec->worked_minutes) : '—' }}</td>
        <td class="money" style="color:{{ ($rec?->overtime_minutes ?? 0) > 240 ? 'var(--red)' : 'inherit' }}">{{ $rec?->overtime_minutes ? $fmt($rec->overtime_minutes) : '—' }}</td>
        <td style="font-size:11px;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $rec?->note ?? '' }}</td>
        <td onclick="event.stopPropagation()">
          <button type="button" class="btn btn-sm btn-outline" onclick="editDay({{ $d }})">✏</button>
          @if($rec)
          <form method="POST" action="{{ route('attendance.destroy', $rec) }}" style="display:inline" onsubmit="return confirm('رکورد روز {{ $d }} حذف شود؟')">
            @csrf @method('DELETE')<button class="btn btn-sm btn-danger">✕</button>
          </form>
          @endif
        </td>
      </tr>
      @endfor
    </table>
  </div>
</div>

{{-- ═══ پنل ویرایش ساده روز (مودال) — با بازه‌های چندگانه ═══ --}}
<div id="dayModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:999;align-items:flex-start;justify-content:center;overflow-y:auto;padding:20px 0">
  <div class="card" style="width:560px;max-width:94vw;margin:0" onclick="event.stopPropagation()">
    <div class="card-h">📝 ثبت حضور روز <span id="mDayLabel"></span></div>
    <div class="card-b">
      <form method="POST" action="{{ route('attendance.store') }}" id="dayForm">
        @csrf
        <input type="hidden" name="personnel_id" value="{{ $person->id }}">
        <input type="hidden" name="jdate" id="mJdate">
        <div style="display:grid;gap:10px">
          <div><label>وضعیت روز *</label>
            <select name="day_type" id="mDayType" onchange="document.getElementById('timesBox').style.display = this.value === 'work' ? '' : 'none'">
              <option value="work">🟢 کارکرد عادی</option>
              <option value="absence">🔴 غیبت</option>
              <option value="daily_leave">🟣 مرخصی روزانه (استحقاقی)</option>
              <option value="paid_legal_leave">🟣 مرخصی با مزد قانونی (م۷۳)</option>
              <option value="unpaid_leave">⚪ مرخصی بدون حقوق (م۷۲)</option>
              <option value="sick">🏥 استعلاجی</option>
              <option value="rest">⚫ استراحت شیفت / تعطیل</option>
              <option value="mission">🚗 ماموریت</option>
            </select>
          </div>

          <div id="timesBox">
            <label style="font-weight:700">بازه‌های ورود و خروج (برای مرخصی ساعتی وسط شیفت، بازه دوم اضافه کنید)</label>
            <div id="sessionRows"></div>
            <button type="button" class="btn btn-sm btn-outline" onclick="addSession()" style="margin-top:6px">＋ ورود/خروج دوم (بعد از مرخصی ساعتی)</button>
            <div style="font-size:11px;color:var(--muted);margin-top:4px">
              💡 اگر فرد وسط شیفت با مرخصی ساعتی خارج و دوباره وارد شد: بازه ۱ = ورود تا خروجِ موقت، بازه ۲ = بازگشت تا خروج نهایی.
              فاصله بین دو بازه با علت «مرخصی ساعتی» خودکار محاسبه و در فیش لحاظ می‌شود.
            </div>
            <label style="display:flex;gap:6px;align-items:center;margin-top:8px;font-weight:400;font-size:12.5px">
              <input type="checkbox" name="check_out_next_day" value="1" id="mNextDay" style="width:17px;height:17px"> خروج آخر، فردای آن روز است (شیفت شب)
            </label>
          </div>

          <div><label>توضیح</label><input name="note" id="mNote" placeholder="کلاس برق / تعمیرات خط ۲ / ..."></div>
          <div style="display:flex;gap:8px">
            <button class="btn btn-gold" style="flex:1">💾 ثبت روز</button>
            <button type="button" class="btn btn-outline" onclick="document.getElementById('dayModal').style.display='none'">بستن</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
/* داده روزهای ماه برای پر کردن مودال */
const dayData = {
  @for($d = 1; $d <= $daysInMonth; $d++)
  @php $rec = $records[$d] ?? null; $ss = $rec?->sessions ?? collect(); @endphp
  {{ $d }}: {
    jdate: '{{ sprintf('%d/%02d/%02d', $year, $month, $d) }}',
    weekday: '{{ $weekdays[$d] }}',
    day_type: '{{ $rec->day_type ?? 'work' }}',
    next_day: {{ $rec?->check_out_next_day ? 'true' : 'false' }},
    note: {{ \Illuminate\Support\Js::from($rec->note ?? '') }},
    sessions: [
      @if($ss->count())
        @foreach($ss as $s){ in: '{{ substr($s->in_time ?? '', 0, 5) }}', out: '{{ substr($s->out_time ?? '', 0, 5) }}', gap: '{{ $s->gap_reason ?? '' }}' },@endforeach
      @elseif($rec && ($rec->check_in || $rec->check_out))
        { in: '{{ substr($rec->check_in ?? '', 0, 5) }}', out: '{{ substr($rec->check_out ?? '', 0, 5) }}', gap: '' },
      @endif
    ],
  },
  @endfor
};

let sesIdx = 0;
function addSession(data) {
  data = data || { in: '', out: '', gap: 'hourly_leave' };
  const wrap = document.getElementById('sessionRows');
  const i = sesIdx++;
  const div = document.createElement('div');
  div.style.cssText = 'display:grid;grid-template-columns:1fr 1fr 1.3fr auto;gap:6px;margin-top:6px;align-items:center';
  div.innerHTML = `
    <input name="sessions[${i}][in]" value="${data.in || ''}" placeholder="ورود 07:00" style="direction:ltr;text-align:center">
    <input name="sessions[${i}][out]" value="${data.out || ''}" placeholder="خروج 14:00" style="direction:ltr;text-align:center">
    <select name="sessions[${i}][gap_reason]" title="علت فاصله تا بازه بعد">
      <option value="hourly_leave" ${data.gap === 'hourly_leave' || !data.gap ? 'selected' : ''}>↓ مرخصی ساعتی</option>
      <option value="mission" ${data.gap === 'mission' ? 'selected' : ''}>↓ ماموریت ساعتی</option>
      <option value="break" ${data.gap === 'break' ? 'selected' : ''}>↓ استراحت/غذا</option>
      <option value="other" ${data.gap === 'other' ? 'selected' : ''}>↓ سایر</option>
    </select>
    <button type="button" class="btn btn-sm btn-danger" onclick="this.parentElement.remove()">✕</button>`;
  wrap.appendChild(div);
}

function editDay(d) {
  const info = dayData[d];
  document.getElementById('mDayLabel').textContent = d + ' ' + '{{ \App\Models\Payslip::monthName($month) }}' + ' (' + info.weekday + ')';
  document.getElementById('mJdate').value = info.jdate;
  document.getElementById('mDayType').value = info.day_type;
  document.getElementById('mNote').value = info.note;
  document.getElementById('mNextDay').checked = info.next_day;
  document.getElementById('timesBox').style.display = info.day_type === 'work' ? '' : 'none';
  const wrap = document.getElementById('sessionRows');
  wrap.innerHTML = ''; sesIdx = 0;
  if (info.sessions.length) info.sessions.forEach(s => addSession(s));
  else addSession({ in: '', out: '', gap: '' });
  document.getElementById('dayModal').style.display = 'flex';
}
document.getElementById('dayModal').addEventListener('click', function(e) { if (e.target === this) this.style.display = 'none'; });
</script>
@endsection
