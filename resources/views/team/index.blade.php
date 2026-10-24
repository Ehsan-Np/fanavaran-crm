@extends('layouts.app')
@section('title', '👥 تیم من — داشبورد سرپرست')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px">
  <h2 style="margin:0">👥 تیم من <small style="color:var(--muted);font-size:13px">زیرمجموعه‌های مستقیم شما در چارت سازمانی — امروز {{ $todayJ }}</small></h2>
</div>

@if(session('ok'))<div class="alert alert-ok">{{ session('ok') }}</div>@endif

@if(!$rows->count())
  <div style="background:#fff;border:1px dashed #cbd5e0;border-radius:10px;padding:40px;text-align:center;color:#7f8c9b">
    هنوز کسی در چارت سازمانی به‌عنوان زیرمجموعه مستقیم شما ثبت نشده است.<br>
    <small>مدیر منابع انسانی می‌تواند از صفحه «🗂 چارت سازمانی»، «سرپرست مستقیم» هر پرسنل را تعیین کند.</small>
  </div>
@else

{{-- کارت‌های خلاصه --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;margin-bottom:14px">
  <div class="card"><div class="card-b" style="text-align:center"><div style="font-size:26px;font-weight:800">{{ $rows->count() }}</div><div style="color:var(--muted);font-size:12.5px">نفرات تیم</div></div></div>
  <div class="card"><div class="card-b" style="text-align:center"><div style="font-size:26px;font-weight:800;color:#1e8449">{{ $presentCount }}</div><div style="color:var(--muted);font-size:12.5px">حاضر امروز</div></div></div>
  <div class="card"><div class="card-b" style="text-align:center"><div style="font-size:26px;font-weight:800;color:#b7791f">{{ $rows->sum('open_requests') }}</div><div style="color:var(--muted);font-size:12.5px">درخواست باز تیم</div></div></div>
  <div class="card"><div class="card-b" style="text-align:center"><div style="font-size:26px;font-weight:800;color:{{ $awaitingMe ? '#c0392b' : '#1e8449' }}">{{ $awaitingMe }}</div><div style="color:var(--muted);font-size:12.5px">منتظر تایید من</div></div></div>
</div>

@if($awaitingMe)
<div class="alert" style="background:#fdf3e3;border:1px solid #e9c46a">
  ⏳ {{ $awaitingMe }} درخواست در گردش، مرحله فعلی‌اش منتظر تایید شماست —
  <a href="{{ route('requests.leaves') }}">مرخصی‌ها</a> | <a href="{{ route('requests.advances') }}">مساعده‌ها</a> | <a href="{{ route('requests.loans') }}">وام‌ها</a>
</div>
@endif

<div class="card">
  <div class="card-h">📋 وضعیت امروز و کارنامه ماه جاری تیم <small style="color:var(--muted)">(بدون هیچ داده مزدی — حریم حقوق محفوظ است)</small></div>
  <div class="card-b" style="overflow-x:auto">
    <table class="table">
      <thead><tr>
        <th>کد</th><th>نام</th><th>واحد / سمت</th><th>وضعیت امروز</th><th>شیفت امروز</th>
        <th>مانده مرخصی (روز)</th><th>تاخیر ماه (دقیقه)</th><th>کسرکار ماه (دقیقه)</th>
        <th>کارکرد ماه (ساعت)</th><th>اضافه‌کار (ساعت)</th><th>درخواست باز</th><th>تسک باز</th>
      </tr></thead>
      <tbody>
      @foreach($rows as $row)
        <tr>
          <td>{{ $row->p->code }}</td>
          <td><b>{{ $row->p->full_name }}</b></td>
          <td style="font-size:12px;color:var(--muted)">{{ $row->p->department?->name }} {{ $row->p->jobTitle ? '— ' . $row->p->jobTitle->name : '' }}</td>
          <td>{{ $row->status }}</td>
          <td style="direction:ltr;text-align:center">{{ $row->shift }}</td>
          <td style="text-align:center;font-weight:700;color:{{ $row->leave_remaining < 3 ? '#c0392b' : '#1e8449' }}">{{ $row->leave_remaining }}</td>
          <td style="text-align:center">{{ number_format($row->late) }}</td>
          <td style="text-align:center;color:{{ $row->penalty ? '#c0392b' : 'inherit' }}">{{ number_format($row->penalty) }}</td>
          <td style="text-align:center">{{ number_format($row->worked_h) }}</td>
          <td style="text-align:center">{{ $row->ot_h }}</td>
          <td style="text-align:center">@if($row->open_requests)<span style="background:#fdf3e3;border-radius:10px;padding:1px 8px">{{ $row->open_requests }}</span>@else — @endif</td>
          <td style="text-align:center">@if($row->open_tasks)<span style="background:#eef6ff;border-radius:10px;padding:1px 8px">{{ $row->open_tasks }}</span>@else — @endif</td>
        </tr>
      @endforeach
      </tbody>
    </table>
    <div style="font-size:11.5px;color:var(--muted);margin-top:8px">
      🧮 «مانده مرخصی» = استحقاقی سال {{ $now->getYear() }} با همان موتور فیش حقوقی | «تاخیر» = خام کاردکس؛ «کسرکار» = فقط مازاد بر ارفاق واحد (ماده ۵۱)
    </div>
  </div>
</div>
@endif
@endsection
