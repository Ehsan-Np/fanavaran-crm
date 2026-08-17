@extends('layouts.app')
@section('title', 'تغییرات نسخه — ' . \App\Services\Version::label())
@section('content')

<div class="card">
  <div class="card-h">🏷 نسخه فعلی سامانه</div>
  <div class="card-b" style="display:flex;gap:16px;align-items:center;flex-wrap:wrap">
    <div style="background:var(--navy);color:#fff;border-radius:12px;padding:16px 28px;text-align:center">
      <div style="font-size:26px;font-weight:800">{{ \App\Services\Version::fa(\App\Services\Version::current()) }}</div>
      <div style="font-size:11px;color:#a7bcd6;margin-top:4px">تاریخ انتشار: {{ \App\Services\Version::fa(\App\Services\Version::date()) }}</div>
    </div>
    <div style="flex:1;min-width:240px;font-size:13px;line-height:2">
      این شماره نسخه در همه بخش‌ها یکسان است: سایدبار، صفحه ورود، ویزارد نصب، بروزرسانی آنلاین و نام فایل ZIP.
      <br><a class="btn btn-sm btn-outline" href="{{ route('updates.index') }}" style="margin-top:6px">⬆ بررسی و نصب نسخه جدید</a>
    </div>
  </div>
</div>

@foreach(\App\Services\Version::changelog() as $ver => $info)
<div class="card">
  <div class="card-h" style="{{ $ver === \App\Services\Version::current() ? '' : 'background:#475569' }}">
    {{ $ver === \App\Services\Version::current() ? '⭐' : '📦' }}
    نسخه {{ \App\Services\Version::fa($ver) }}
    — {{ $info['title'] ?? '' }}
    <span style="font-weight:400;font-size:11.5px;opacity:.8">({{ \App\Services\Version::fa($info['date'] ?? '') }})</span>
    {!! $ver === \App\Services\Version::current() ? '<span class="badge b-gold" style="margin-right:6px">نسخه فعلی</span>' : '' !!}
  </div>
  <div class="card-b">
    <ul style="padding-right:20px;line-height:2.2;font-size:13px;margin:0">
      @foreach($info['changes'] ?? [] as $c)
      <li>{{ $c }}</li>
      @endforeach
    </ul>
  </div>
</div>
@endforeach

@endsection
