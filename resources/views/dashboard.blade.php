@extends('layouts.app')
@section('title', 'داشبورد مدیریتی')
@section('content')

{{-- ═══════════ شخصی‌سازی ویجت‌های داشبورد ═══════════ --}}
<details style="margin-bottom:14px">
  <summary class="btn btn-sm btn-outline" style="cursor:pointer;list-style:none">⚙️ شخصی‌سازی داشبورد من</summary>
  <div class="card" style="margin-top:8px">
    <div class="card-b">
      <form method="POST" action="{{ route('dashboard.prefs') }}">
        @csrf
        <div style="display:flex;gap:14px;flex-wrap:wrap;margin-bottom:10px">
          @foreach($widgetList as $wKey => $wLabel)
          <label style="display:flex;align-items:center;gap:6px;margin:0;font-weight:400;cursor:pointer">
            <input type="checkbox" name="w_{{ $wKey }}" value="1" @checked($widgetPrefs[$wKey]) style="width:auto"> {{ $wLabel }}
          </label>
          @endforeach
        </div>
        <button class="btn btn-sm btn-gold">💾 ذخیره چیدمان</button>
        <small style="color:var(--muted);margin-inline-start:8px">فقط ویجت‌های تیک‌خورده در داشبورد شما نمایش داده می‌شوند.</small>
      </form>
    </div>
  </div>
</details>

{{-- ═══════════ هشدارهای انطباق قانونی (گزارش انطباق — نمایش شفاف برای مدیر) ═══════════ --}}
@if(!empty($legalAlerts) && ($widgetPrefs['legal'] ?? true))
<div class="card" style="margin-bottom:20px;border-right:4px solid var(--red)">
  <div class="card-h">⚖ هشدارهای انطباق قانونی ({{ count($legalAlerts) }})</div>
  <div class="card-b" style="display:grid;gap:10px">
    @foreach($legalAlerts as $a)
    <div style="display:flex;gap:10px;align-items:flex-start;background:{{ $a['level'] === 'red' ? '#fef2f2' : '#fffbeb' }};border:1px solid {{ $a['level'] === 'red' ? '#fca5a5' : '#fde68a' }};border-radius:8px;padding:10px 12px">
      <span style="font-size:20px">{{ $a['icon'] }}</span>
      <div style="flex:1;font-size:12.5px;line-height:1.9">
        <strong>{{ $a['title'] }}</strong>
        <div style="color:#64748b;font-size:11.5px">⚖ {{ $a['law'] }}</div>
        @if($a['detail'])<div style="font-size:11.5px">{{ $a['detail'] }}</div>@endif
      </div>
      <a href="{{ $a['link'] }}" class="btn btn-sm btn-outline" style="white-space:nowrap">بررسی ←</a>
    </div>
    @endforeach
  </div>
</div>
@endif

{{-- ═══════════ گفتگوی آنلاین + کارهای روزانه (دسترسی سریع) ═══════════ --}}
@if(($widgetPrefs['chat'] ?? true) || ($widgetPrefs['todos'] ?? true))
<div class="grid g2" style="margin-bottom:20px">

  {{-- ─── ویجت گفتگوی آنلاین ─── --}}
  @if($widgetPrefs['chat'] ?? true)
  <div class="card" style="margin:0">
    <div class="card-h" style="display:flex;align-items:center;gap:8px">
      💬 گفتگوی آنلاین
      @php $totalUnread = $chatRooms->sum('unread_count'); @endphp
      @if($totalUnread > 0)
        <span class="badge b-red" style="font-size:11px">{{ $totalUnread }} پیام جدید</span>
      @endif
      <a class="btn btn-sm btn-gold" href="{{ route('chat.index') }}" style="margin-right:auto">ورود به چت ←</a>
    </div>
    <div class="card-b" style="padding:0">
      @if($chatRooms->count())
      <table>
        <tr><th>گفتگو</th><th>آخرین پیام</th><th style="width:70px">جدید</th></tr>
        @foreach($chatRooms->take(6) as $room)
        <tr style="{{ $room->unread_count > 0 ? 'background:#fffbeb' : '' }}">
          <td>
            <a href="{{ route('chat.show', $room) }}" style="color:var(--navy);font-weight:700;text-decoration:none">
              {{ $room->type === 'group' ? '👥 ' . $room->name : '💬 ' . $room->displayName(auth()->user()->personnel_id ?? 0) }}
            </a>
          </td>
          <td style="font-size:12px;color:var(--muted);max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
            @if($room->last_message)
              <strong>{{ $room->last_message->sender->first_name ?? '' }}:</strong>
              {{ \Illuminate\Support\Str::limit($room->last_message->body ?: '📎 پیوست', 40) }}
              <span style="font-size:10px">— {{ \Morilog\Jalali\Jalalian::fromDateTime($room->last_message->created_at)->ago() }}</span>
            @else — @endif
          </td>
          <td>
            @if($room->unread_count > 0)
              <span class="badge b-red">{{ $room->unread_count }}</span>
            @else
              <span style="color:#16a34a;font-size:11px">✓</span>
            @endif
          </td>
        </tr>
        @endforeach
      </table>
      @else
      <div style="padding:22px;text-align:center;color:var(--muted);font-size:13px">
        هنوز در گفتگویی عضو نیستید — <a href="{{ route('chat.index') }}">اولین گفتگو را شروع کنید</a>
      </div>
      @endif
    </div>
  </div>

  @endif

  {{-- ─── ویجت کارهای روزانه ─── --}}
  @if($widgetPrefs['todos'] ?? true)
  <div class="card" style="margin:0">
    <div class="card-h" style="display:flex;align-items:center;gap:8px">
      📝 کارهای روزانه من
      @if($todoStats['overdue'] > 0)
        <span class="badge b-red" style="font-size:11px">{{ $todoStats['overdue'] }} عقب‌افتاده</span>
      @endif
      @if($todoStats['today'] > 0)
        <span class="badge b-gold" style="font-size:11px">{{ $todoStats['today'] }} امروز</span>
      @endif
      <a class="btn btn-sm btn-gold" href="{{ route('notes.index') }}" style="margin-right:auto">همه کارها ←</a>
    </div>
    <div class="card-b" style="padding:0">
      {{-- آمار سریع --}}
      <div style="display:flex;border-bottom:1px solid var(--border);font-size:11.5px;text-align:center">
        <div style="flex:1;padding:8px;border-left:1px solid var(--border)"><strong style="color:#b91c1c">{{ $todoStats['overdue'] }}</strong><br>عقب‌افتاده</div>
        <div style="flex:1;padding:8px;border-left:1px solid var(--border)"><strong style="color:#b45309">{{ $todoStats['today'] }}</strong><br>امروز</div>
        <div style="flex:1;padding:8px;border-left:1px solid var(--border)"><strong style="color:#1d4ed8">{{ $todoStats['upcoming'] }}</strong><br>پیش‌رو</div>
        <div style="flex:1;padding:8px"><strong style="color:#166534">{{ $todoStats['done_today'] }}</strong><br>انجام‌شده امروز</div>
      </div>
      @if($todos->count())
      <table>
        @foreach($todos as $t)
        @php
          $isOverdue = $t->due_date && $t->due_date->isPast() && !$t->due_date->isToday();
          $isToday = $t->due_jdate === $now->format('Y/m/d');
        @endphp
        <tr style="{{ $isOverdue ? 'background:#fef2f2' : ($isToday ? 'background:#fffbeb' : '') }}">
          <td style="width:34px;text-align:center">
            <form method="POST" action="{{ route('notes.todos.toggle', $t) }}">
              @csrf<button style="background:none;border:2px solid {{ $isOverdue ? '#dc2626' : '#94a3b8' }};border-radius:50%;width:20px;height:20px;cursor:pointer" title="انجام شد"></button>
            </form>
          </td>
          <td>
            <strong style="font-size:12.5px">{{ $t->title }}</strong>
            @if($t->items->count())
              <span style="font-size:10px;color:var(--muted)">({{ $t->items->where('is_done',true)->count() }}/{{ $t->items->count() }} زیرکار)</span>
            @endif
            @if($t->priority === 'high')<span class="badge b-red" style="font-size:9px">فوری</span>@endif
          </td>
          <td style="font-size:11px;color:{{ $isOverdue ? '#b91c1c' : 'var(--muted)' }};white-space:nowrap">
            {{ $t->due_jdate ? ($isToday ? 'امروز' : $t->due_jdate) : '—' }}{{ $t->due_time ? ' ' . substr($t->due_time,0,5) : '' }}
            @if($isOverdue) ⚠@endif
          </td>
        </tr>
        @endforeach
      </table>
      @else
      <div style="padding:18px;text-align:center;color:var(--muted);font-size:13px">
        🎉 کار باز و انجام‌نشده‌ای ندارید — <a href="{{ route('notes.index') }}">کار جدید ثبت کنید</a>
      </div>
      @endif

      {{-- تسک‌های سازمانی محول‌شده --}}
      @if($myTasks->count())
      <div style="padding:8px 12px;background:#f8fafc;border-top:1px solid var(--border);font-size:11px;color:var(--navy);font-weight:700">✅ تسک‌های سازمانی محول به من:</div>
      @foreach($myTasks as $task)
      <div style="padding:6px 12px;border-top:1px dashed var(--border);font-size:12px;display:flex;gap:8px;align-items:center">
        <span class="badge {{ $task->priority === 'high' ? 'b-red' : 'b-blue' }}" style="font-size:9px">{{ \App\Models\Task::statusLabel($task->status) }}</span>
        <a href="{{ route('tasks.index') }}" style="color:inherit;text-decoration:none">{{ \Illuminate\Support\Str::limit($task->title, 50) }}</a>
        <span style="margin-right:auto;font-size:10.5px;color:var(--muted)">{{ $task->due_jdate ?? '' }}</span>
      </div>
      @endforeach
      @endif
    </div>
  </div>
  @endif
</div>
@endif

@if($widgetPrefs['stats'] ?? true)
<div class="grid g4" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ $stats['personnel_total'] }}</div><div class="lbl">پرسنل فعال</div></div>
  <div class="stat"><div class="num">{{ $stats['present_today'] }}</div><div class="lbl">حاضر امروز</div></div>
  <div class="stat"><div class="num">{{ $stats['absent_today'] }}</div><div class="lbl">غایب امروز</div></div>
  <div class="stat"><div class="num">{{ $stats['on_leave_today'] }}</div><div class="lbl">مرخصی امروز</div></div>
</div>
<div class="grid g4" style="margin-bottom:20px">
  <div class="stat"><div class="num">{{ number_format($stats['month_worked_hours']) }}</div><div class="lbl">ساعت کارکرد این ماه</div></div>
  <div class="stat"><div class="num">{{ number_format($stats['month_overtime_hours']) }}</div><div class="lbl">ساعت اضافه‌کاری این ماه</div></div>
  <div class="stat"><div class="num">{{ $stats['payslips_this_month'] }}</div><div class="lbl">فیش حقوقی صادر شده ({{ \App\Models\Payslip::monthName($now->getMonth()) }})</div></div>
  <div class="stat"><div class="num">{{ $stats['holidays_this_month'] }}</div><div class="lbl">تعطیلات رسمی این ماه</div></div>
</div>
@endif

<div class="grid g2">
  @if($widgetPrefs['attendance'] ?? true)
  <div class="card">
    <div class="card-h">وضعیت حضور امروز</div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th>پرسنل</th><th>وضعیت</th><th>ورود</th><th>خروج</th><th>کارکرد</th></tr>
        @forelse($todayRecords as $rec)
        <tr>
          <td>{{ $rec->personnel->full_name ?? '-' }}</td>
          <td><span class="badge {{ $rec->day_type === 'work' ? 'b-green' : ($rec->day_type === 'absence' ? 'b-red' : 'b-blue') }}">{{ \App\Models\AttendanceRecord::dayTypeLabel($rec->day_type) }}</span></td>
          <td>{{ $rec->check_in ? substr($rec->check_in,0,5) : '—' }}</td>
          <td>{{ $rec->check_out ? substr($rec->check_out,0,5) : '—' }}</td>
          <td>{{ $rec->worked_minutes ? intdiv($rec->worked_minutes,60) . ':' . str_pad($rec->worked_minutes%60,2,'0',STR_PAD_RIGHT) : '—' }}</td>
        </tr>
        @empty
        <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:26px">هنوز رکوردی برای امروز ثبت نشده است</td></tr>
        @endforelse
      </table>
    </div>
  </div>
  @endif

  @if($widgetPrefs['recent'] ?? true)
  <div class="card">
    <div class="card-h">آخرین پرسنل ثبت‌شده <a class="btn btn-sm btn-outline" href="{{ route('personnel.create') }}">+ پرسنل جدید</a></div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th>کد</th><th>نام</th><th>واحد</th><th>وضعیت</th></tr>
        @forelse($recentPersonnel as $p)
        <tr>
          <td>{{ $p->code }}</td>
          <td><a href="{{ route('personnel.show', $p) }}" style="color:var(--navy)">{{ $p->full_name }}</a></td>
          <td>{{ $p->department->name ?? '—' }}</td>
          <td><span class="badge {{ $p->status === 'active' ? 'b-green' : 'b-gray' }}">{{ $p->status === 'active' ? 'فعال' : 'غیرفعال' }}</span></td>
        </tr>
        @empty
        <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:26px">پرسنلی ثبت نشده — از دکمه بالا یا ایمپورت اکسل استفاده کنید</td></tr>
        @endforelse
      </table>
    </div>
  </div>
  @endif
</div>
@endsection
