@extends('layouts.app')
@section('title', 'یادداشت‌ها و کارهای من')
@section('content')

<div class="grid g4" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ $stats['open'] }}</div><div class="lbl">کار باز</div></div>
  <div class="stat"><div class="num">{{ $stats['today'] }}</div><div class="lbl">امروز</div></div>
  <div class="stat"><div class="num" style="color:{{ $stats['overdue'] ? 'var(--red)' : 'var(--green)' }}">{{ $stats['overdue'] }}</div><div class="lbl">گذشته از مهلت</div></div>
  <div class="stat"><div class="num" style="color:var(--green)">{{ $stats['done_week'] }}</div><div class="lbl">انجام‌شده این هفته</div></div>
</div>

<div class="grid g2" style="grid-template-columns: 1fr 1fr">
  {{-- ═══════════ ToDoList ═══════════ --}}
  <div>
    <div class="card">
      <div class="card-h">✅ کار جدید</div>
      <div class="card-b">
        <form method="POST" action="{{ route('notes.todos.store') }}">
          @csrf
          <div style="display:grid;gap:9px">
            <input name="title" placeholder="عنوان کار *" required>
            <textarea name="description" rows="2" placeholder="توضیحات (اختیاری)"></textarea>
            <div style="display:flex;gap:6px">
              <select name="priority" style="flex:1"><option value="normal">عادی</option><option value="high">مهم</option><option value="urgent">فوری</option><option value="low">کم</option></select>
              <select name="category" style="flex:1"><option value="">— دسته —</option>@foreach($categories as $c)<option>{{ $c }}</option>@endforeach</select>
              <select name="repeat" style="flex:1"><option value="none">بدون تکرار</option><option value="daily">روزانه</option><option value="weekly">هفتگی</option><option value="monthly">ماهانه</option></select>
            </div>
            <div style="display:flex;gap:6px">
              <input name="due_jdate" placeholder="مهلت شمسی {{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}" style="flex:1">
              <input name="due_time" placeholder="ساعت 14:00" style="flex:1;direction:ltr;text-align:center">
            </div>
            <textarea name="checklist" rows="2" placeholder="چک‌لیست زیرمجموعه — هر خط یک مورد (اختیاری)"></textarea>
            <div style="background:#f8fafc;border-radius:6px;padding:9px">
              <label style="display:flex;gap:7px;align-items:center;margin:0;font-weight:700;cursor:pointer">
                <input type="checkbox" name="remind" value="1" style="width:auto" onchange="document.getElementById('remindBox').style.display=this.checked?'':'none'"> ⏰ یادآوری از طریق ربات‌ها/پیامک
              </label>
              <div id="remindBox" style="display:none;margin-top:8px">
                <div style="display:flex;gap:6px;margin-bottom:6px">
                  <input name="remind_jdate" placeholder="تاریخ یادآوری" style="flex:1">
                  <input name="remind_time" value="08:00" style="flex:1;direction:ltr;text-align:center">
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;font-size:12px">
                  <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="remind_channels[]" value="kavenegar" checked style="width:auto">پیامک</label>
                  <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="remind_channels[]" value="bale" style="width:auto">بله</label>
                  <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="remind_channels[]" value="telegram" style="width:auto">تلگرام</label>
                  <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="remind_channels[]" value="rubika" style="width:auto">روبیکا</label>
                </div>
              </div>
            </div>
            <button class="btn btn-gold">ثبت کار</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-h">کارهای من
        <span style="font-weight:400;font-size:12px">
          <a href="?filter=open">باز</a> · <a href="?filter=today">امروز</a> · <a href="?filter=overdue">عقب‌افتاده</a> · <a href="?filter=done">انجام‌شده</a>
        </span>
      </div>
      <div class="card-b" style="max-height:560px;overflow-y:auto">
        @forelse($todos as $todo)
        @php $pr = $todo->progress(); $overdue = $todo->due_date && $todo->due_date->isPast() && !$todo->is_done; @endphp
        <div style="border:1px solid var(--border);border-right:4px solid {{ $todo->priority=='urgent'?'var(--red)':($todo->priority=='high'?'var(--accent)':'var(--border)') }};border-radius:8px;padding:11px 14px;margin-bottom:9px;{{ $overdue ? 'background:#fff5f5' : '' }}">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
            <div style="flex:1">
              <form method="POST" action="{{ route('notes.todos.toggle', $todo) }}" style="display:inline">
                @csrf<button style="background:none;border:none;cursor:pointer;font-size:16px">{{ $todo->is_done ? '☑' : '☐' }}</button>
              </form>
              <strong style="{{ $todo->is_done ? 'text-decoration:line-through;color:var(--muted)' : '' }}">{{ $todo->title }}</strong>
              @if($todo->category)<span class="badge b-blue">{{ $todo->category }}</span>@endif
              @if($todo->repeat !== 'none')<span class="badge b-gray">🔁 {{ ['daily'=>'روزانه','weekly'=>'هفتگی','monthly'=>'ماهانه'][$todo->repeat] }}</span>@endif
              @if($todo->remind)<span class="badge {{ $todo->reminded_at ? 'b-green' : 'b-gold' }}">⏰ {{ $todo->reminded_at ? 'یادآوری شد' : $todo->remind_jdate . ' ' . $todo->remind_time }}</span>@endif
              @if($todo->description)<div style="font-size:12px;color:var(--muted);margin-top:3px">{{ Str::limit($todo->description, 110) }}</div>@endif
              @if($todo->due_jdate)<div style="font-size:11.5px;color:{{ $overdue ? 'var(--red)' : 'var(--muted)' }};margin-top:2px">📅 {{ $todo->due_jdate }} {{ $todo->due_time }} {{ $overdue ? '⚠ گذشته' : '' }}</div>@endif
              @if($pr['total'])
                <div style="margin-top:6px">
                  @foreach($todo->items as $item)
                  <form method="POST" action="{{ route('notes.items.toggle', $item) }}" style="display:block">
                    @csrf<button style="background:none;border:none;cursor:pointer;font-size:12.5px;padding:1px 0;color:{{ $item->is_done ? 'var(--muted)' : 'var(--text)' }};{{ $item->is_done ? 'text-decoration:line-through' : '' }}">{{ $item->is_done ? '☑' : '☐' }} {{ $item->title }}</button>
                  </form>
                  @endforeach
                  <div style="background:#eef2f7;border-radius:6px;height:6px;margin-top:5px"><div style="background:var(--green);height:6px;border-radius:6px;width:{{ $pr['pct'] }}%"></div></div>
                </div>
              @endif
            </div>
            <form method="POST" action="{{ route('notes.todos.destroy', $todo) }}" onsubmit="return confirm('حذف کار؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">✕</button>
            </form>
          </div>
        </div>
        @empty
        <div style="text-align:center;color:var(--muted);padding:26px">کاری نیست 🎉</div>
        @endforelse
      </div>
    </div>
  </div>

  {{-- ═══════════ یادداشت‌ها ═══════════ --}}
  <div>
    <div class="card">
      <div class="card-h">📝 یادداشت جدید</div>
      <div class="card-b">
        <form method="POST" action="{{ route('notes.store') }}">
          @csrf
          <div style="display:grid;gap:9px">
            <input name="title" placeholder="عنوان یادداشت *" required>
            <textarea name="body" rows="3" placeholder="متن یادداشت..."></textarea>
            <div style="display:flex;gap:8px;align-items:center">
              <span style="font-size:12px;color:var(--muted)">رنگ:</span>
              @foreach(\App\Models\Note::colors() as $key => $hex)
              <label style="cursor:pointer;margin:0"><input type="radio" name="color" value="{{ $key }}" {{ $key=='yellow'?'checked':'' }} style="display:none"><span style="display:inline-block;width:26px;height:26px;border-radius:50%;background:{{ $hex }};border:2px solid var(--border)" onclick="this.previousElementSibling.checked=true"></span></label>
              @endforeach
              <button class="btn btn-gold" style="margin-right:auto">ثبت یادداشت</button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-h">یادداشت‌های من ({{ $notes->count() }})
        <a href="?archived={{ request()->boolean('archived') ? 0 : 1 }}" style="font-size:12px;font-weight:400">{{ request()->boolean('archived') ? '← فعال‌ها' : '🗄️ بایگانی' }}</a>
      </div>
      <div class="card-b" style="max-height:620px;overflow-y:auto">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
          @forelse($notes as $note)
          <div style="background:{{ \App\Models\Note::colors()[$note->color] ?? '#fff3cd' }};border-radius:10px;padding:13px;position:relative">
            <div style="display:flex;justify-content:space-between;gap:6px">
              <strong style="font-size:13.5px">{{ $note->is_pinned ? '📌 ' : '' }}{{ $note->title }}</strong>
              <div style="white-space:nowrap">
                <form method="POST" action="{{ route('notes.pin', $note) }}" style="display:inline">@csrf<button style="background:none;border:none;cursor:pointer" title="سنجاق">📌</button></form>
                <form method="POST" action="{{ route('notes.archive', $note) }}" style="display:inline">@csrf<button style="background:none;border:none;cursor:pointer" title="بایگانی">🗄️</button></form>
                <form method="POST" action="{{ route('notes.destroy', $note) }}" style="display:inline" onsubmit="return confirm('حذف؟')">@csrf @method('DELETE')<button style="background:none;border:none;cursor:pointer" title="حذف">🗑️</button></form>
              </div>
            </div>
            @if($note->body)<div style="font-size:12.5px;margin-top:6px;white-space:pre-wrap;line-height:1.9">{{ Str::limit($note->body, 220) }}</div>@endif
            <div style="font-size:10.5px;color:rgba(0,0,0,.45);margin-top:8px">{{ \Morilog\Jalali\Jalalian::fromDateTime($note->updated_at)->format('Y/m/d H:i') }}</div>
          </div>
          @empty
          <div style="grid-column:span 2;text-align:center;color:var(--muted);padding:26px">یادداشتی نیست</div>
          @endforelse
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
