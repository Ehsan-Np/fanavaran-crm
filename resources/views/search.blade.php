@extends('layouts.app')
@section('title', 'جستجوی سراسری')
@section('content')

<div class="card" style="max-width:760px;margin:0 auto 18px">
  <div class="card-b">
    <form method="GET" action="{{ route('global.search') }}" style="display:flex;gap:8px">
      <input name="q" value="{{ $q }}" placeholder="🔍 جستجو در کل سامانه: پرسنل، مشتری، فاکتور، نامه، تسک، انبار، دستگاه، باسکول، صیاد..." autofocus style="flex:1;font-size:14px;padding:12px 14px">
      <button class="btn btn-gold">جستجو</button>
    </form>
    <small style="color:var(--muted)">حداقل ۲ حرف بنویسید — نتایج فقط از بخش‌هایی که به آن‌ها دسترسی دارید نمایش داده می‌شود.</small>
  </div>
</div>

@if(mb_strlen($q) >= 2)
  @forelse($groups as $groupTitle => $items)
  <div class="card" style="max-width:760px;margin:0 auto 14px">
    <div class="card-h">{{ $groupTitle }} <span class="badge b-gold">{{ $items->count() }}</span></div>
    <div class="card-b" style="padding:0">
      @foreach($items as $item)
      <a href="{{ $item['url'] }}" style="display:block;padding:11px 16px;border-bottom:1px solid #f1f5f9;text-decoration:none;color:inherit">
        <strong style="color:var(--navy)">{{ $item['title'] }}</strong>
        @if($item['sub'])<div style="font-size:11.5px;color:var(--muted)">{{ $item['sub'] }}</div>@endif
      </a>
      @endforeach
    </div>
  </div>
  @empty
  <div class="alert" style="max-width:760px;margin:0 auto;background:#fffbeb;border:1px solid #fcd34d;color:#92400e">نتیجه‌ای برای «{{ $q }}» یافت نشد.</div>
  @endforelse
@endif

@endsection
