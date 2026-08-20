@extends('layouts.app')
@section('title', 'سیاست‌نامه حریم خصوصی')
@section('content')

{{-- (v5.22) حذف محدودیت عرض ۹۰۰px — عرض دقیقاً متناسب با صفحه --}}
<div class="card" style="width:100%">
  <div class="card-h">🔐 سیاست‌نامه حریم خصوصی و حفاظت از داده‌های شخصی</div>
  <div class="card-b">
    @include('settings.privacy-policy-text')

    @php $u = auth()->user(); @endphp
    @if($u && $u->privacy_accepted_at)
    <div style="margin-top:14px;background:#f0fdf4;border:1px solid #86efac;border-radius:8px;padding:12px;font-size:12.5px">
      ✅ شما این سیاست‌نامه را در تاریخ <strong>{{ \Morilog\Jalali\Jalalian::fromDateTime($u->privacy_accepted_at)->format('Y/m/d ساعت H:i') }}</strong> با امضای پیامکی پذیرفته‌اید (IP: {{ $u->privacy_accept_ip }}).
    </div>
    @endif
  </div>
</div>

@endsection
