@extends('layouts.app')
@section('title', 'تنظیمات کارگزاری سامانه جامع تجارت')
@section('content')

<div style="margin-bottom:14px"><a href="{{ route('ntsw.index') }}" class="btn btn-sm btn-outline">→ سامانه جامع تجارت</a></div>

<div style="background:#fffbeb;border:1px solid #fcd34d;border-radius:10px;padding:12px 16px;font-size:12.5px;line-height:2.2;margin-bottom:16px">
  🔌 <strong>کارگزاری NTSW:</strong> پس از عقد تفاهم‌نامه کارگزاری با «مرکز توسعه تجارت الکترونیکی وزارت صمت»، آدرس سرویس و کلید دریافتی را
  اینجا وارد و حالت را «real» کنید — دکمه «همگام‌سازی» داخل هر پرونده تجاری، وضعیت را مستقیم از NTSW می‌گیرد.
  تا آن زمان، حالت شبیه‌سازی برای تست گردش کار فعال است و همه تماس‌ها لاگ می‌شوند.
</div>

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">🔐 تنظیمات اتصال</div>
    <div class="card-b">
      <form method="POST" action="{{ route('ntsw.api-settings.save') }}">
        @csrf
        <div style="display:grid;gap:10px">
          @foreach($keys as $k => $label)
          <div>
            <label>{{ $label }}</label>
            @if($k === 'ntsw_api_mode')
              <select name="{{ $k }}">
                <option value="simulate" @selected(($vals[$k] ?: 'simulate') === 'simulate')>simulate — شبیه‌سازی (پیش‌فرض)</option>
                <option value="real" @selected($vals[$k] === 'real')>real — اتصال واقعی</option>
              </select>
            @else
              <input name="{{ $k }}" value="{{ $vals[$k] }}" style="direction:ltr" @if(str_contains($k, 'key')) type="password" @endif>
            @endif
          </div>
          @endforeach
          <button class="btn btn-gold">💾 ذخیره تنظیمات</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card" style="align-self:flex-start">
    <div class="card-h">📡 لاگ تماس‌های اخیر ({{ $logs->count() }})</div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th>عملیات</th><th>وضعیت</th><th>HTTP</th><th>زمان</th></tr>
        @forelse($logs as $l)
        <tr>
          <td style="direction:ltr;text-align:right">{{ $l->action }}</td>
          <td>{!! $l->ok ? '<span class="badge b-green">✓</span>' : '<span class="badge b-red">✗</span>' !!}</td>
          <td class="money">{{ $l->http_status }}</td>
          <td style="font-size:11px;color:var(--muted)">{{ \Morilog\Jalali\Jalalian::fromDateTime($l->created_at)->format('Y/m/d H:i') }}</td>
        </tr>
        @empty
        <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:20px">تماسی ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
@endsection
