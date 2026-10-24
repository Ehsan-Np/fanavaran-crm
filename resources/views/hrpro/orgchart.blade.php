@extends('layouts.app')
@section('title', 'چارت سازمانی')
@section('content')

<style>
  .org { text-align:center; }
  .org .ceo { display:inline-block; background:var(--navy); color:#fff; border-radius:12px; padding:14px 30px; margin-bottom:24px; }
  .org .ceo small { color:#a7bcd6; }
  .depts { display:grid; grid-template-columns:repeat(auto-fill, minmax(230px, 1fr)); gap:14px; }
  .dept { background:#fff; border:1px solid var(--border); border-radius:10px; overflow:hidden; }
  .dept h3 { background:#eef2f7; color:var(--navy); font-size:13.5px; padding:10px 14px; border-bottom:2px solid var(--accent); }
  .person { display:flex; align-items:center; gap:8px; padding:8px 12px; border-bottom:1px dashed #f1f5f9; font-size:12.5px; }
  .person:hover { background:#fafbfd; }
  .person .avatar { width:30px; height:30px; border-radius:50%; background:var(--accent); color:#1a202c; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:12px; flex-shrink:0; }
  .person small { color:var(--muted); display:block; font-size:10.5px; }
</style>

<div class="org">
  @if($ceo)
  <div class="ceo">
    <div style="font-size:15px;font-weight:800">{{ $ceo->full_name }}</div>
    <small>مدیرعامل</small>
  </div>
  @endif

  <div class="depts">
    @foreach($departments as $dept)
    @php $people = $byDept[$dept->id] ?? collect(); @endphp
    @if($people->count())
    <div class="dept">
      <h3>{{ $dept->name }} <span class="badge b-gold" style="font-size:10px">{{ $people->count() }} نفر</span></h3>
      @foreach($people as $p)
      <div class="person">
        <a href="{{ route('personnel.show', $p) }}" style="text-decoration:none;color:inherit;display:flex;align-items:center;gap:8px;flex:1;min-width:0">
          <span class="avatar">{{ mb_substr($p->first_name, 0, 1) }}</span>
          <span>{{ $p->full_name }}<small>{{ $p->jobTitle->name ?? '' }} — کد {{ $p->code }}
            @if($p->supervisor_id)<br>🌳 سرپرست: {{ $allPeople->firstWhere('id', $p->supervisor_id)?->full_name ?? '—' }}@endif
          </small></span>
        </a>
        {{-- 🌳 (v5.54) تعیین سرپرست مستقیم — زنجیره تایید «سرپرست چارت» همان لحظه به‌روز می‌شود --}}
        @if(auth()->user()->hasPermission('personnel.manage'))
        <form method="POST" action="{{ route('hrpro.orgchart.supervisor', $p) }}" style="display:flex;gap:3px;align-items:center">
          @csrf
          <select name="supervisor_id" style="width:120px;min-height:30px;font-size:11px;padding:3px 6px" onchange="this.form.submit()" title="سرپرست مستقیم">
            <option value="">— سرپرست —</option>
            @foreach($allPeople as $sup)
              @if($sup->id !== $p->id)<option value="{{ $sup->id }}" @selected($p->supervisor_id == $sup->id)>{{ $sup->full_name }}</option>@endif
            @endforeach
          </select>
        </form>
        @endif
      </div>
      @endforeach
    </div>
    @endif
    @endforeach
  </div>
</div>
@endsection
