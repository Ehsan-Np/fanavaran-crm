@extends('layouts.app')
@section('title', 'دفترچه مخاطبین تنخواه')
@section('content')

{{-- (v5.40) هاب دفترچه مخاطبین: انتخاب تنخواه (وقتی کاربر به چند تنخواه دسترسی دارد) --}}

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="font-size:12.5px;line-height:2">
    👥 <b>دفترچه مخاطبین تنخواه</b> — هر تنخواه دفترچه مستقل دارد:
    «📥 واریزکنندگان به حساب من» + «📤 دریافت‌کنندگان پول از من» + استعلام نام صاحب شماره کارت/شبا با زحل
    @if(!$zohalReady)<span class="badge b-gold">⚠ توکن زحل در تنظیمات ثبت نشده — استعلام غیرفعال</span>@endif
  </div>
</div>

<div class="card">
  <div class="card-h">انتخاب تنخواه ({{ $funds->count() }})</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12.5px">
      <tr><th>تنخواه</th><th>تنخواه‌دار</th><th>مخاطبین ثبت‌شده</th><th>شماره‌های بدون نام</th><th></th></tr>
      @forelse($funds as $f)
      <tr>
        <td><strong>{{ $f->name }}</strong></td>
        <td>{{ $f->holder->full_name ?? '—' }}</td>
        <td>{{ number_format($contactCounts[$f->id] ?? 0) }}</td>
        <td>
          @if(($unknownCounts[$f->id] ?? 0) > 0)
            <span class="badge b-gold">{{ number_format($unknownCounts[$f->id]) }} شماره در انتظار استعلام</span>
          @else — @endif
        </td>
        <td><a class="btn btn-sm btn-primary" href="{{ route('pettycash.contacts', $f) }}">👥 دفترچه مخاطبین</a></td>
      </tr>
      @empty
      <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:30px">
        تنخواهی برای شما ثبت نشده — ابتدا از «📥 درون‌ریزی صورتحساب بانکی» شروع کنید (تنخواه شخصی خودکار ساخته می‌شود).
      </td></tr>
      @endforelse
    </table>
  </div>
</div>
@endsection
