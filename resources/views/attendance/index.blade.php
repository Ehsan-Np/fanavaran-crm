@extends('layouts.app')
@section('title', 'حضور و غیاب پرسنل')
@section('content')

<div class="card">
  <div class="card-b toolbar">
    <form method="GET" class="toolbar">
      <div><label>سال شمسی</label><input name="year" value="{{ $year }}" style="width:100px"></div>
      <div><label>ماه</label>
        <select name="month" style="width:130px">
          @for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($month==$m)>{{ \App\Models\Payslip::monthName($m) }}</option>@endfor
        </select>
      </div>
      <div style="min-width:200px"><label>پرسنل</label>
        <select name="personnel_id"><option value="">همه</option>
          @foreach($personnel as $p)<option value="{{ $p->id }}" @selected(request('personnel_id')==$p->id)>{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
        </select>
      </div>
      <div><label>گروه شیفت</label>
        <select name="team" style="width:120px">
          <option value="">همه گروه‌ها</option>
          <option value="الف" @selected(request('team')=='الف')>گروه الف</option>
          <option value="ب" @selected(request('team')=='ب')>گروه ب</option>
          <option value="پ" @selected(request('team')=='پ')>گروه پ</option>
        </select>
      </div>
      <button class="btn btn-primary">نمایش</button>
    </form>
    <form method="POST" action="{{ route('attendance.import-company') }}" enctype="multipart/form-data" class="toolbar">
      @csrf
      <div><label>📥 درون‌ریزی فایل فرمت شرکت (شناسایی خودکار پرسنل/ماه از هدر)</label><input type="file" name="file" accept=".xlsx,.xls,.csv" required style="max-width:240px"></div>
      <button class="btn btn-gold">درون‌ریزی</button>
    </form>
    <a class="btn btn-outline" href="{{ route('attendance.template') }}">⬇ دانلود قالب اکسل با نمونه شیفت‌ها</a>
    <form method="POST" action="{{ route('attendance.import') }}" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:flex-end">
      @csrf
      <div><label>ایمپورت اکسل حضور</label><input type="file" name="file" accept=".xlsx,.xls,.csv" required style="max-width:220px"></div>
      <button class="btn btn-gold">آپلود و پردازش</button>
    </form>
  </div>
</div>

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت دستی رکورد</div>
    <div class="card-b">
      <form method="POST" action="{{ route('attendance.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>پرسنل *</label>
            <select name="personnel_id" required>@foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach</select>
          </div>
          <div><label>تاریخ شمسی *</label><input name="jdate" placeholder="{{ $year }}/{{ str_pad($month,2,'0',STR_PAD_LEFT) }}/01" required></div>
          <div><label>نوع روز *</label>
            <select name="day_type">
              @foreach(['work'=>'کارکرد','absence'=>'غیبت (بدون برگه مرخصی)','daily_leave'=>'مرخصی روزانه','hourly_leave'=>'مرخصی ساعتی','mission'=>'ماموریت','holiday'=>'تعطیل','rest'=>'استراحت شیفت','sick_leave'=>'استعلاجی','paid_legal_leave'=>'مرخصی قانونی با مزد (م۷۳ — ازدواج/فوت/تولد)','unpaid_leave'=>'مرخصی بدون حقوق (م۷۲)'] as $k=>$v)
                <option value="{{ $k }}">{{ $v }}</option>
              @endforeach
            </select>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>ساعت ورود</label><input name="check_in" placeholder="07:00"></div>
            <div style="flex:1"><label>ساعت خروج</label><input name="check_out" placeholder="19:00"></div>
          </div>
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:400">
            <input type="checkbox" name="check_out_next_day" value="1" style="width:auto"> خروج در روز بعد (شیفت شب)
          </label>
          {{-- 🛡 (v5.54) ماده ۵۳ — استراحت پس از شیفت شب --}}
          <label style="display:flex;gap:6px;align-items:center;font-weight:400;font-size:12px;color:#b9770e">
            <input type="checkbox" name="override_rest" value="1" style="width:auto"> ثبت با وجود استراحت قانونی م۵۳ (اضطراری — در نوت ثبت می‌شود)
          </label>
          <div><label>مرخصی ساعتی (دقیقه)</label><input name="hourly_leave_minutes" type="number" value="0"></div>
          <div><label>توضیحات</label><textarea name="note" rows="2"></textarea></div>
          <button class="btn btn-primary">ثبت رکورد</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">رکوردهای {{ \App\Models\Payslip::monthName($month) }} {{ $year }} ({{ $records->total() }}) — گروه‌بندی بر اساس شیفت
      <span style="font-size:11px;font-weight:400;display:inline-flex;gap:6px">
        @foreach(['الف','ب','پ'] as $t)
        <span style="background:{{ $teamColors[$t] }};padding:2px 10px;border-radius:4px;font-weight:700">گروه {{ $t }}</span>
        @endforeach
      </span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>تاریخ</th><th>کد</th><th>پرسنل</th><th>نوع</th><th>ورود</th><th>خروج</th><th>کارکرد</th><th>شب‌کاری</th><th>اضافه‌کار</th><th>جمعه/تعطیل</th><th></th></tr>
        @forelse($grouped as $team => $teamRecords)
        <tr>
          <td colspan="11" style="background:{{ $teamColors[$team] ?? '#f1f5f9' }};font-weight:800;font-size:12.5px;padding:8px 14px;border-top:2px solid var(--navy)">
            👥 {{ $team === 'بدون گروه' ? 'بدون گروه (شیفت ثابت/اداری)' : 'گروه ' . $team }}
            <span style="font-weight:400;font-size:11px;color:var(--muted)">— {{ $teamRecords->count() }} رکورد | کارکرد کل: {{ round($teamRecords->sum('worked_minutes')/60) }} ساعت</span>
          </td>
        </tr>
        @foreach($teamRecords->sortBy([['personnel.code', 'asc'], ['date', 'asc']]) as $rec)
        <tr style="background:{{ ($teamColors[$team] ?? '#fff') }}22">
          <td>{{ $rec->jdate }}</td>
          <td><strong>{{ $rec->personnel->code ?? '' }}</strong></td>
          <td style="border-right:3px solid {{ $teamColors[$team] ?? 'transparent' }}">
            <a href="{{ route('attendance.monthly', ['person' => $rec->personnel_id, 'year' => $year, 'month' => $month]) }}">{{ $rec->personnel->full_name ?? '' }}</a>
          </td>
          <td><span class="badge {{ $rec->day_type=='work'?'b-green':($rec->day_type=='absence'?'b-red':'b-blue') }}">{{ \App\Models\AttendanceRecord::dayTypeLabel($rec->day_type) }}</span></td>
          <td>{{ $rec->check_in ? substr($rec->check_in,0,5) : '—' }}</td>
          <td>{{ $rec->check_out ? substr($rec->check_out,0,5) : '—' }}{{ $rec->check_out_next_day ? ' (+۱)' : '' }}</td>
          <td>{{ $rec->worked_minutes ? round($rec->worked_minutes/60,1) . ' س' : '—' }}</td>
          <td>{{ $rec->night_minutes ? round($rec->night_minutes/60,1) . ' س' : '—' }}</td>
          <td>{{ $rec->overtime_minutes ? round($rec->overtime_minutes/60,1) . ' س' : '—' }}</td>
          <td>{{ ($rec->friday_minutes + $rec->holiday_minutes) ? round(($rec->friday_minutes + $rec->holiday_minutes)/60,1) . ' س' : '—' }}</td>
          <td>
            <form method="POST" action="{{ route('attendance.destroy', $rec) }}" onsubmit="return confirm('حذف رکورد؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @endforeach
        @empty
        <tr><td colspan="11" style="text-align:center;color:var(--muted);padding:26px">رکوردی یافت نشد — از فرم کنار یا ایمپورت اکسل استفاده کنید</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $records->links() }}
@endsection
