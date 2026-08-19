@extends('layouts.app')
@section('title', 'پیگیری کار: ' . $task->title)
@section('content')

<div class="grid g2" style="grid-template-columns: 1fr 400px">
  <div>
    <div class="card">
      <div class="card-h">مشخصات کار
        <span class="badge {{ $task->status=='done'?'b-green':($task->status=='in_progress'?'b-blue':'b-gold') }}">{{ \App\Models\Task::statusLabel($task->status) }}</span>
      </div>
      <div class="card-b">
        <form method="POST" action="{{ route('tasks.update', $task) }}">
          @csrf @method('PUT')
          <div class="frm" style="grid-template-columns:1fr 1fr">
            <div class="full"><label>عنوان *</label><input name="title" value="{{ $task->title }}" required></div>
            <div class="full"><label>شرح</label><textarea name="description" rows="3">{{ $task->description }}</textarea></div>
            <div><label>مسئول انجام</label>
              <select name="assigned_to">
                @foreach($personnel as $p)<option value="{{ $p->id }}" @selected($task->assigned_to == $p->id)>{{ $p->full_name }}</option>@endforeach
              </select>
            </div>
            <div><label>اولویت *</label>
              <select name="priority">
                @foreach(['low'=>'کم','normal'=>'عادی','high'=>'مهم','urgent'=>'فوری'] as $k=>$v)
                  <option value="{{ $k }}" @selected($task->priority == $k)>{{ $v }}</option>
                @endforeach
              </select>
            </div>
            <div><label>مهلت (شمسی)</label><input name="due_jdate" value="{{ $task->due_jdate }}"></div>
            <div style="display:flex;align-items:flex-end"><button class="btn btn-primary">ذخیره تغییرات</button></div>
          </div>
        </form>
        <div style="margin-top:12px;font-size:12.5px;color:var(--muted)">
          تفویض‌کننده: <strong>{{ $task->assigner->full_name ?? 'کار شخصی' }}</strong>
          | ایجاد: {{ \Morilog\Jalali\Jalalian::fromDateTime($task->created_at)->format('Y/m/d H:i') }}
          @if($task->completed_at) | تکمیل: {{ \Morilog\Jalali\Jalalian::fromDateTime($task->completed_at)->format('Y/m/d H:i') }} @endif
          @if($task->repeat_interval) | 🔁 تکرارشونده {{ $task->repeatLabel() }} @endif
        </div>
      </div>
    </div>

    {{-- ═══ چک‌لیست زیرکارها ═══ --}}
    <div class="card">
      @php $doneCnt = $task->checklist->where('is_done', true)->count(); $totCnt = $task->checklist->count(); @endphp
      <div class="card-h">☑ چک‌لیست زیرکارها ({{ $doneCnt }}/{{ $totCnt }})
        @if($totCnt)<span class="badge {{ $doneCnt == $totCnt ? 'b-green' : 'b-gold' }}">{{ $totCnt ? round($doneCnt / $totCnt * 100) : 0 }}٪</span>@endif
      </div>
      <div class="card-b">
        @foreach($task->checklist as $item)
        <div style="display:flex;align-items:center;gap:8px;padding:6px 0;border-bottom:1px solid #f1f5f9">
          <form method="POST" action="{{ route('tasks.checklist.toggle', $item) }}" style="display:inline">@csrf
            <button class="btn btn-sm {{ $item->is_done ? 'btn-gold' : 'btn-outline' }}" style="min-width:36px">{{ $item->is_done ? '✓' : '○' }}</button>
          </form>
          <span style="flex:1;{{ $item->is_done ? 'text-decoration:line-through;color:var(--muted)' : '' }}">{{ $item->title }}</span>
          <form method="POST" action="{{ route('tasks.checklist.destroy', $item) }}" style="display:inline">@csrf @method('DELETE')
            <button class="btn btn-sm btn-danger" style="padding:2px 8px">✖</button>
          </form>
        </div>
        @endforeach
        <form method="POST" action="{{ route('tasks.checklist.store', $task) }}" style="display:flex;gap:8px;margin-top:10px">@csrf
          <input name="title" placeholder="زیرکار جدید..." required style="flex:1">
          <button class="btn btn-sm btn-primary">➕ افزودن</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-h">تاریخچه پیگیری ({{ $task->updates->count() }})</div>
      <div class="card-b">
        @forelse($task->updates as $u)
        <div style="border-right:3px solid {{ $u->kind=='reminder' ? 'var(--accent)' : ($u->kind=='status_change' ? 'var(--navy)' : 'var(--border)') }};padding:8px 12px;margin-bottom:10px;background:#fafbfd;border-radius:5px">
          <div style="font-size:12px;color:var(--muted);display:flex;justify-content:space-between">
            <span>
              {{ $u->personnel->full_name ?? 'سیستم' }}
              @if($u->kind === 'reminder') — 🔔 یادآوری @elseif($u->kind === 'status_change') — تغییر وضعیت @endif
            </span>
            <span>{{ \Morilog\Jalali\Jalalian::fromDateTime($u->created_at)->format('Y/m/d H:i') }}</span>
          </div>
          @if($u->old_status || $u->new_status)
            <div style="font-size:12.5px;margin-top:4px">
              وضعیت: <span class="badge b-gray">{{ \App\Models\Task::statusLabel($u->old_status) }}</span> ← <span class="badge b-blue">{{ \App\Models\Task::statusLabel($u->new_status) }}</span>
            </div>
          @endif
          @if($u->body)<div style="margin-top:5px;font-size:13.5px;white-space:pre-wrap">{{ $u->body }}</div>@endif
        </div>
        @empty
        <div style="text-align:center;color:var(--muted);padding:16px">پیگیری ثبت نشده</div>
        @endforelse
      </div>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-h">ثبت گزارش پیگیری / تغییر وضعیت</div>
      <div class="card-b">
        <form method="POST" action="{{ route('tasks.updates.store', $task) }}">
          @csrf
          <div style="display:grid;gap:10px">
            <div><label>ثبت‌کننده</label>
              <select name="personnel_id"><option value="">—</option>
                @foreach($personnel as $p)<option value="{{ $p->id }}" @selected($task->assigned_to == $p->id)>{{ $p->full_name }}</option>@endforeach
              </select>
            </div>
            <div><label>گزارش وضعیت (جواب دقیق)</label><textarea name="body" rows="4" placeholder="مثلاً: با فروشنده تماس گرفتم، پیش‌فاکتور دریافت شد و..."></textarea></div>
            <div><label>تغییر وضعیت به</label>
              <select name="new_status"><option value="">— بدون تغییر —</option>
                @foreach(['todo','in_progress','waiting','done','canceled'] as $s)
                  <option value="{{ $s }}">{{ \App\Models\Task::statusLabel($s) }}</option>
                @endforeach
              </select>
            </div>
            <button class="btn btn-gold">ثبت پیگیری</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-h">🔔 ارسال یادآوری به مسئول</div>
      <div class="card-b">
        <form method="POST" action="{{ route('tasks.remind', $task) }}">
          @csrf
          <div style="display:grid;gap:10px">
            <div><label>متن پیام (خالی = متن پیش‌فرض)</label>
              <textarea name="message" rows="3" placeholder="همکار گرامی {{ $task->assignee->full_name ?? '' }}، لطفاً وضعیت کار «{{ Str::limit($task->title, 40) }}» را اعلام کنید."></textarea>
            </div>
            <div><label>کانال‌ها</label>
              <div style="display:flex;gap:12px;flex-wrap:wrap;padding:8px;background:#f8fafc;border-radius:6px">
                <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:12px"><input type="checkbox" name="channels[]" value="kavenegar" checked style="width:auto"> پیامک</label>
                <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:12px"><input type="checkbox" name="channels[]" value="bale" style="width:auto"> بله</label>
                <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:12px"><input type="checkbox" name="channels[]" value="telegram" style="width:auto"> تلگرام</label>
                <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:12px"><input type="checkbox" name="channels[]" value="rubika" style="width:auto"> روبیکا</label>
              </div>
            </div>
            <button class="btn btn-primary">🔔 ارسال یادآوری</button>
          </div>
        </form>
        <p style="font-size:11.5px;color:var(--muted);margin-top:8px">یادآوری در تاریخچه پیگیری کار هم ثبت می‌شود.</p>
      </div>
    </div>

    <a class="btn btn-outline" href="{{ route('tasks.index') }}" style="width:100%;text-align:center">← بازگشت به فهرست کارها</a>
  </div>
</div>
@endsection
