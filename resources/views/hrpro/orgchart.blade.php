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
      <a class="person" href="{{ route('personnel.show', $p) }}" style="text-decoration:none;color:inherit">
        <span class="avatar">{{ mb_substr($p->first_name, 0, 1) }}</span>
        <span>{{ $p->full_name }}<small>{{ $p->jobTitle->name ?? '' }} — کد {{ $p->code }}</small></span>
      </a>
      @endforeach
    </div>
    @endif
    @endforeach
  </div>
</div>
@endsection
