@extends('layouts.app')
@section('title', 'کارها — نمای کانبان')
@section('content')

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:flex-end">
  <a href="{{ route('tasks.index') }}" class="btn btn-sm btn-outline">📋 نمای فهرست</a>
  <span class="btn btn-sm btn-gold">🗂 نمای کانبان</span>
  <form method="GET" style="display:inline-flex;gap:8px;margin-inline-start:auto">
    <select name="assigned_to" style="min-width:160px"><option value="">همه پرسنل</option>
      @foreach($personnel as $p)<option value="{{ $p->id }}" @selected(request('assigned_to')==$p->id)>{{ $p->full_name }}</option>@endforeach
    </select>
    <button class="btn btn-sm btn-primary">فیلتر</button>
  </form>
</div>

<style>
  .kanban { display:grid; grid-template-columns:repeat(4, 1fr); gap:12px; align-items:start; }
  @media (max-width:1100px){ .kanban { grid-template-columns:repeat(2, 1fr);} }
  @media (max-width:640px){ .kanban { grid-template-columns:1fr; } }
  .kcol { background:#f1f5f9; border-radius:10px; padding:10px; }
  .kcol h3 { font-size:13.5px; margin-bottom:10px; display:flex; justify-content:space-between; align-items:center; color:var(--navy); }
  .kcard { background:#fff; border:1px solid var(--border); border-radius:8px; padding:10px 12px; margin-bottom:8px; font-size:12.5px; display:block; text-decoration:none; color:inherit; }
  .kcard:hover { box-shadow:0 3px 10px rgba(0,0,0,.09); }
  .kcard .t { font-weight:700; color:var(--navy); margin-bottom:4px; }
  .kcard .m { font-size:11px; color:var(--muted); display:flex; gap:8px; flex-wrap:wrap; }
  .kprg { height:5px; background:#e2e8f0; border-radius:3px; margin-top:6px; overflow:hidden; }
  .kprg span { display:block; height:100%; background:var(--accent); }
</style>

<div class="kanban">
  @foreach($cols as $key => $col)
  <div class="kcol">
    <h3>{{ $col['label'] }} <span class="badge b-gray">{{ $col['tasks']->count() }}</span></h3>
    @forelse($col['tasks'] as $t)
    @php
      $done = $t->checklist->where('is_done', true)->count(); $tot = $t->checklist->count();
      $overdue = $t->due_date && $t->status !== 'done' && $t->due_date < now()->toDateString();
    @endphp
    <a class="kcard" href="{{ route('tasks.show', $t) }}">
      <div class="t">{{ $t->title }} @if($t->repeat_interval)<span title="تکرارشونده">🔁</span>@endif</div>
      <div class="m">
        <span>👤 {{ $t->assignee->full_name ?? '—' }}</span>
        @if($t->due_jdate)<span style="{{ $overdue ? 'color:var(--red);font-weight:700' : '' }}">⏰ {{ $t->due_jdate }}</span>@endif
        @if($t->priority === 'urgent')<span class="badge b-red">فوری</span>@elseif($t->priority === 'high')<span class="badge b-gold">مهم</span>@endif
      </div>
      @if($tot)
      <div class="m" style="margin-top:4px">☑ {{ $done }}/{{ $tot }}</div>
      <div class="kprg"><span style="width:{{ $tot ? round($done / $tot * 100) : 0 }}%"></span></div>
      @endif
    </a>
    @empty
    <div style="text-align:center;color:var(--muted);font-size:12px;padding:14px">خالی</div>
    @endforelse
  </div>
  @endforeach
</div>

@endsection
