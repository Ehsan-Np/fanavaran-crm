@extends('layouts.app')
@section('title', 'پروفایل و تغییر رمز عبور')
@section('content')

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">تغییر رمز عبور</div>
    <div class="card-b">
      <form method="POST" action="{{ route('profile.password') }}">
        @csrf
        <div style="display:grid;gap:12px">
          <div><label>رمز عبور جدید (حداقل ۶ کاراکتر) *</label><input name="password" type="password" required style="direction:ltr"></div>
          <div><label>تکرار رمز عبور *</label><input name="password_confirmation" type="password" required style="direction:ltr"></div>
          <button class="btn btn-gold">ذخیره رمز جدید</button>
        </div>
      </form>
      <div style="margin-top:12px;padding:10px;background:#f8fafc;border-radius:6px;font-size:12.5px;color:var(--muted)">
        💡 با تعیین رمز، «ورود با رمز عبور» برای حساب شما فعال می‌شود. روش کد پیامکی همچنان فعال می‌ماند مگر مدیر آن را غیرفعال کند.
      </div>
    </div>
  </div>

  <div class="card" style="align-self:flex-start">
    <div class="card-h">اطلاعات حساب</div>
    <div class="card-b">
      <table>
        <tr><td style="color:var(--muted)">نام</td><td><strong>{{ $user->name }}</strong></td></tr>
        <tr><td style="color:var(--muted)">موبایل</td><td>{{ $user->mobile }}</td></tr>
        <tr><td style="color:var(--muted)">نقش</td><td>{{ $user->roleRef->name ?? '—' }}</td></tr>
        <tr><td style="color:var(--muted)">پرونده پرسنلی</td><td>{{ $user->personnel->full_name ?? '—' }} ({{ $user->personnel->code ?? '' }})</td></tr>
        <tr><td style="color:var(--muted)">ورود با رمز عبور</td><td><span class="badge {{ $user->password_enabled?'b-green':'b-gray' }}">{{ $user->password_enabled ? 'فعال' : 'غیرفعال' }}</span></td></tr>
        <tr><td style="color:var(--muted)">ورود با کد پیامکی</td><td><span class="badge {{ $user->otp_enabled?'b-green':'b-gray' }}">{{ $user->otp_enabled ? 'فعال' : 'غیرفعال' }}</span></td></tr>
      </table>
    </div>
  </div>
</div>
@endsection
