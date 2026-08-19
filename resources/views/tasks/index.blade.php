@extends('layouts.app')
@section('title', 'مدیریت تسک‌ها و پیگیری امور')
@section('content')

<div style="margin-bottom:12px">
  <span class="btn btn-sm btn-gold">📋 نمای فهرست</span>
  <a href="{{ route('tasks.kanban') }}" class="btn btn-sm btn-outline">🗂 نمای کانبان</a>
</div>

<div class="grid g4" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ $stats['open'] }}</div><div class="lbl">کارهای باز</div></div>
  <div class="stat"><div class="num" style="color:var(--red)">{{ $stats['overdue'] }}</div><div class="lbl">گذشته از مهلت</div></div>
  <div class="stat"><div class="num" style="color:var(--green)">{{ $stats['done'] }}</div><div class="lbl">انجام شده</div></div>
  <div class="stat"><div class="num">{{ $stats['open'] + $stats['done'] }}</div><div class="lbl">کل کارها</div></div>
</div>

<div class="grid g2" style="grid-template-columns: 400px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">تعریف کار جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('tasks.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>عنوان کار *</label><input name="title" placeholder="مثلاً: پیگیری خرید بلبرینگ خشک‌کن ۲" required></div>
          <div><label>شرح</label><textarea name="description" rows="3"></textarea></div>
          <div><label>مسئول انجام *</label>
            <select name="assigned_to" required>
              @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
            </select>
          </div>
          <div><label>تفویض‌کننده (مدیرعامل/مدیر)</label>
            <select name="assigned_by"><option value="">— خود شخص (کار شخصی) —</option>
              @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endforeach
            </select>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>اولویت *</label>
              <select name="priority"><option value="normal">عادی</option><option value="high">مهم</option><option value="urgent">فوری</option><option value="low">کم</option></select>
            </div>
            <div style="flex:1"><label>مهلت (شمسی)</label><input name="due_jdate" placeholder="{{ \Morilog\Jalali\Jalalian::now()->addDays(7)->format('Y/m/d') }}"></div>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>🔁 تکرار خودکار</label>
              <select name="repeat_interval">
                <option value="">— بدون تکرار —</option>
                <option value="daily">روزانه</option>
                <option value="weekly">هفتگی</option>
                <option value="monthly">ماهانه</option>
              </select>
              <small style="color:var(--muted)">با «انجام شدن»، نسخه دوره بعد خودکار ساخته می‌شود.</small>
            </div>
          </div>
          <div><label>☑ چک‌لیست زیرکارها (هر خط یک مورد — اختیاری)</label>
            <textarea name="checklist" rows="3" placeholder="خرید قطعه&#10;هماهنگی با پیمانکار&#10;تست نهایی"></textarea>
          </div>
          <div style="background:#f8fafc;border-radius:6px;padding:10px">
            <label style="display:flex;gap:8px;align-items:center;margin:0;font-weight:400;cursor:pointer">
              <input type="checkbox" name="notify" value="1" checked style="width:auto"> اطلاع‌رسانی به مسئول از طریق:
            </label>
            <div style="display:flex;gap:12px;margin-top:6px;flex-wrap:wrap">
              <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:12px"><input type="checkbox" name="channels[]" value="kavenegar" checked style="width:auto"> پیامک</label>
              <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:12px"><input type="checkbox" name="channels[]" value="bale" style="width:auto"> بله</label>
              <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:12px"><input type="checkbox" name="channels[]" value="telegram" style="width:auto"> تلگرام</label>
              <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:12px"><input type="checkbox" name="channels[]" value="rubika" style="width:auto"> روبیکا</label>
            </div>
          </div>
          <button class="btn btn-gold">ثبت و تخصیص کار</button>
        </div>
      </form>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-b toolbar">
        <form method="GET" class="toolbar">
          <div style="min-width:150px"><label>جستجو</label><input name="search" value="{{ request('search') }}"></div>
          <div><label>وضعیت</label>
            <select name="status"><option value="">همه</option>
              @foreach(['todo','in_progress','waiting','done','canceled'] as $s)
                <option value="{{ $s }}" @selected(request('status')==$s)>{{ \App\Models\Task::statusLabel($s) }}</option>
              @endforeach
            </select>
          </div>
          <div style="min-width:150px"><label>مسئول</label>
            <select name="assigned_to"><option value="">همه</option>
              @foreach($personnel as $p)<option value="{{ $p->id }}" @selected(request('assigned_to')==$p->id)>{{ $p->full_name }}</option>@endforeach
            </select>
          </div>
          <button class="btn btn-primary">فیلتر</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-h">فهرست کارها ({{ $tasks->total() }})</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>عنوان</th><th>مسئول</th><th>تفویض‌کننده</th><th>اولویت</th><th>مهلت</th><th>وضعیت</th><th></th></tr>
          @forelse($tasks as $t)
          @php $overdue = $t->due_date && $t->due_date->isPast() && !in_array($t->status, ['done','canceled']); @endphp
          <tr @if($overdue) style="background:#fff5f5" @endif>
            <td><a href="{{ route('tasks.show', $t) }}" style="color:var(--navy);font-weight:700">{{ $t->title }}</a></td>
            <td>{{ $t->assignee->full_name ?? '' }}</td>
            <td>{{ $t->assigner->full_name ?? '— شخصی' }}</td>
            <td><span class="badge {{ $t->priority=='urgent'?'b-red':($t->priority=='high'?'b-gold':'b-gray') }}">{{ \App\Models\Task::priorityLabel($t->priority) }}</span></td>
            <td>{{ $t->due_jdate ?? '—' }} @if($overdue) ⚠ @endif</td>
            <td><span class="badge {{ $t->status=='done'?'b-green':($t->status=='in_progress'?'b-blue':($t->status=='canceled'?'b-gray':'b-gold')) }}">{{ \App\Models\Task::statusLabel($t->status) }}</span></td>
            <td style="white-space:nowrap">
              <a class="btn btn-sm btn-outline" href="{{ route('tasks.show', $t) }}">پیگیری</a>
              <form method="POST" action="{{ route('tasks.destroy', $t) }}" style="display:inline" onsubmit="return confirm('حذف کار؟')">
                @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
              </form>
            </td>
          </tr>
          @empty
          <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">کاری ثبت نشده</td></tr>
          @endforelse
        </table>
      </div>
    </div>
    {{ $tasks->links() }}
  </div>
</div>
@endsection
