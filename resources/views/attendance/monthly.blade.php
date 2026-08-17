@extends('layouts.app')
@section('title', 'حضورغیاب ماهانه — ' . $person->full_name)
@section('content')

@php
  $totalNormal = round(($records->sum('worked_minutes') - $records->sum('night_minutes')) / 60, 1);
  $totalNight = round($records->sum('night_minutes') / 60, 1);
  $absents = $records->where('day_type', 'absence');
  $leaves = $records->where('day_type', 'daily_leave');
@endphp

<div class="card">
  <div class="card-h">📋 گزارش حضور کارکنان — {{ $person->full_name }} ({{ \App\Models\Payslip::monthName($month) }} {{ $year }})
    <span>
      <button class="btn btn-sm btn-primary" onclick="window.print()">🖨 چاپ گزارش</button>
      <a class="btn btn-sm btn-outline" href="{{ route('attendance.index', ['year' => $year, 'month' => $month]) }}">← حضورغیاب</a>
    </span>
  </div>
  <div class="card-b">
    {{-- هدر مطابق فرم شرکت --}}
    <div style="background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:12px;font-size:12.5px;line-height:2.2;display:grid;grid-template-columns:1fr 1fr 1fr;gap:4px">
      <div><strong>{{ $person->gender === 'female' ? 'خانم' : 'آقای' }} {{ $person->full_name }}</strong>{{ $person->father_name ? ' — نام پدر: ' . $person->father_name : '' }}</div>
      <div>ماه: <strong>{{ \App\Models\Payslip::monthName($month) }}</strong></div>
      <div>سال: <strong>{{ $year }}</strong></div>
      <div>شماره تماس: {{ $person->phone ?? '—' }}</div>
      <div>{{ \App\Models\Personnel::maritalLabel($person->marital_status) }}{{ $person->children()->count() ? ' — ' . $person->children()->count() . ' فرزند' : '' }} / {{ $person->jobTitle->name ?? '' }}</div>
      <div>شروع به کار: {{ $person->jdate('hire_date') ?? '—' }}</div>
      <div>شماره ملی: {{ $person->national_code }}</div>
      <div>تاریخ تولد: {{ $person->jdate('birth_date') ?? '—' }}</div>
      <div>شماره حساب رفاه: {{ $person->bank_account ?? '—' }}</div>
      <div style="grid-column:1/-1">پرسنل {{ $person->is_local ? 'بومی' : 'غیربومی' }} می‌باشد.
        @if($person->shiftAssignments->last())/ شیفت کاری: {{ $person->shiftAssignments->last()->pattern->name ?? '' }}{{ $person->shiftAssignments->last()->team ? ' — گروه ' . $person->shiftAssignments->last()->team : '' }}@endif
      </div>
    </div>

    {{-- انتخاب ماه + درون‌ریزی فایل فرمت شرکت --}}
    <div class="toolbar" style="margin-top:12px">
      <form method="GET" class="toolbar">
        <div><label>سال</label><input name="year" value="{{ $year }}" style="width:90px"></div>
        <div><label>ماه</label>
          <select name="month" style="width:120px">
            @for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($month==$m)>{{ \App\Models\Payslip::monthName($m) }}</option>@endfor
          </select>
        </div>
        <button class="btn btn-primary">نمایش</button>
      </form>
      <form method="POST" action="{{ route('attendance.import-company') }}" enctype="multipart/form-data" class="toolbar">
        @csrf
        <input type="hidden" name="personnel_id" value="{{ $person->id }}">
        <div><label>درون‌ریزی فایل فرمت شرکت (گزارش حضور کارکنان)</label><input type="file" name="file" accept=".xlsx,.xls,.csv" required style="max-width:240px"></div>
        <button class="btn btn-gold">📥 درون‌ریزی</button>
      </form>
    </div>
  </div>
</div>

{{-- جدول روزانه مطابق فرم --}}
<div class="card">
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12px">
      <tr>
        <th>تاریخ</th><th>روز هفته</th><th>علت تعطیلی</th><th>ساعت ورود</th><th>ساعت خروج</th>
        <th>کارکرد عادی (س)</th><th>شب‌کاری (س)</th><th>جمع (س)</th><th>وضعیت</th><th>توضیحات</th>
      </tr>
      @for($d=1;$d<=$daysInMonth;$d++)
      @php
        $rec = $records[$d] ?? null;
        $hol = $holidays[$d] ?? null;
        $isFriday = $weekdays[$d] === 'جمعه';
        $rowBg = $isFriday || $hol ? '#fef2f2' : ($rec?->day_type === 'absence' ? '#fecaca' : ($rec && in_array($rec->day_type, ['daily_leave','hourly_leave']) ? '#e9d5ff' : ''));
      @endphp
      <tr style="{{ $rowBg ? 'background:' . $rowBg : '' }}">
        <td><strong>{{ $d }}</strong></td>
        <td>{{ $weekdays[$d] }}</td>
        <td style="font-size:11px;color:#b91c1c">{{ $hol->title ?? ($isFriday ? 'جمعه' : '') }}</td>
        <td>{{ $rec?->check_in ? substr($rec->check_in, 0, 5) : ($rec?->day_type === 'rest' ? 'تعطیل' : '—') }}</td>
        <td>{{ $rec?->check_out ? substr($rec->check_out, 0, 5) . ($rec->check_out_next_day ? ' (+۱)' : '') : '—' }}</td>
        <td>{{ $rec ? round(($rec->worked_minutes - $rec->night_minutes) / 60, 1) : '—' }}</td>
        <td>{{ $rec && $rec->night_minutes ? round($rec->night_minutes / 60, 1) : '—' }}</td>
        <td><strong>{{ $rec ? round($rec->worked_minutes / 60, 1) : '—' }}</strong></td>
        <td>
          @if($rec)
            <span class="badge {{ $rec->day_type == 'work' ? 'b-green' : ($rec->day_type == 'absence' ? 'b-red' : 'b-blue') }}">{{ \App\Models\AttendanceRecord::dayTypeLabel($rec->day_type) }}</span>
          @else <span style="color:var(--muted)">—</span> @endif
        </td>
        <td style="font-size:11px;max-width:260px">{{ \Illuminate\Support\Str::limit($rec->note ?? '', 80) }}</td>
      </tr>
      @endfor
    </table>
  </div>
</div>

{{-- جمع‌بندی مطابق فرم --}}
<div class="card">
  <div class="card-b" style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;font-size:13px">
    <div style="background:#f0fdf4;border-radius:8px;padding:12px;text-align:center"><strong style="font-size:18px">{{ $totalNormal }}</strong><br>جمع کارکرد عادی (ساعت)</div>
    <div style="background:#eff6ff;border-radius:8px;padding:12px;text-align:center"><strong style="font-size:18px">{{ $totalNight }}</strong><br>جمع شب‌کاری (ساعت)</div>
    <div style="background:#faf5ff;border-radius:8px;padding:12px;text-align:center"><strong style="font-size:18px">{{ $leaves->count() }}</strong><br>مرخصی استفاده‌شده (روز){{ $leaves->count() ? ': روزهای ' . $leaves->keys()->implode('، ') : '' }}</div>
    <div style="background:#fef2f2;border-radius:8px;padding:12px;text-align:center"><strong style="font-size:18px">{{ $absents->count() }}</strong><br>عدم حضور (غیبت){{ $absents->count() ? ': روزهای ' . $absents->keys()->implode('، ') : '' }}</div>
  </div>
</div>
@endsection
