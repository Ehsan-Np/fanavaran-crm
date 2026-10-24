@extends('layouts.app')
@section('title', '🩺 سلامت سامانه')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px">
  <h2 style="margin:0">🩺 سلامت سامانه
    <span style="background:{{ $okCount === count($checks) ? '#eafaf1;color:#1e8449' : '#fdf3e3;color:#b7791f' }};border-radius:12px;padding:2px 12px;font-size:13px">
      {{ $okCount }}/{{ count($checks) }} بررسی سالم
    </span>
  </h2>
  <a href="{{ route('health.index') }}" class="btn btn-outline">🔄 بررسی مجدد</a>
</div>

@if(session('ok'))<div class="alert alert-ok">{{ session('ok') }}</div>@endif
@if(session('err'))<div class="alert alert-err">{{ session('err') }}</div>@endif

{{-- ═══ کارت‌های بررسی ═══ --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:12px;margin-bottom:16px">
  @foreach($checks as $c)
  <div class="card" style="border-right:4px solid {{ $c['ok'] ? '#27ae60' : '#e67e22' }}">
    <div class="card-b">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
        <b style="font-size:13.5px">{{ $c['label'] }}</b>
        <span style="font-size:18px">{{ $c['ok'] ? '✅' : '⚠️' }}</span>
      </div>
      <div style="font-size:13px;margin-top:6px">{{ $c['value'] }}</div>
      <div style="font-size:11.5px;color:var(--muted);margin-top:6px;line-height:1.9">{{ $c['hint'] }}</div>
    </div>
  </div>
  @endforeach
</div>

{{-- ═══ نشست‌های فعال ═══ --}}
<div class="card" style="margin-bottom:16px">
  <div class="card-h">🖥 نشست‌های فعال کاربران
    <small style="color:var(--muted)">({{ $onlineCount }} نشست با فعالیت ۳۰ دقیقه اخیر — قطع تکی = آن دستگاه باید دوباره وارد شود)</small>
  </div>
  <div class="card-b" style="overflow-x:auto">
    <table class="table">
      <thead><tr><th>کاربر</th><th>دستگاه</th><th>IP</th><th>ورود</th><th>آخرین فعالیت</th><th></th></tr></thead>
      <tbody>
      @forelse($sessions as $s)
        @php $isMe = $s->sid === $currentSid; $online = $s->last_seen && $s->last_seen->gte(now()->subMinutes(30)); @endphp
        <tr style="{{ $isMe ? 'background:#eef6ff' : '' }}">
          <td><b>{{ $s->user?->name ?? ('کاربر #' . $s->user_id) }}</b> {{ $isMe ? '(نشست جاری شما)' : '' }}
            <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:{{ $online ? '#27ae60' : '#cbd5e0' }}" title="{{ $online ? 'آنلاین' : 'غیرفعال' }}"></span>
          </td>
          <td style="font-size:12.5px">{{ $s->device_label }}</td>
          <td style="direction:ltr;text-align:center;font-size:12px">{{ $s->ip }}</td>
          <td style="font-size:12px">{{ $s->login_at ? \Morilog\Jalali\Jalalian::fromDateTime($s->login_at)->format('Y/m/d H:i') : '—' }}</td>
          <td style="font-size:12px">{{ $s->last_seen ? \Morilog\Jalali\Jalalian::fromDateTime($s->last_seen)->format('Y/m/d H:i') : '—' }}</td>
          <td>
            @unless($isMe)
            <form method="POST" action="{{ route('health.kill-session', $s) }}" style="display:inline"
                  onsubmit="return confirm('نشست {{ $s->user?->name }} از {{ $s->ip }} قطع شود؟ آن دستگاه باید دوباره وارد شود.')">
              @csrf
              <button class="btn btn-sm btn-danger">🔌 قطع</button>
            </form>
            @endunless
          </td>
        </tr>
      @empty
        <tr><td colspan="6" style="text-align:center;color:#7f8c9b">نشستی ثبت نشده — با اولین ورود کاربران پر می‌شود.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>

{{-- ═══ آخرین خطاهای لاگ ═══ --}}
<div class="card">
  <div class="card-h">🧾 آخرین خطاهای ثبت‌شده (storage/logs/laravel.log)</div>
  <div class="card-b">
    @forelse($recentErrors as $e)
      <div style="direction:ltr;text-align:left;font-family:monospace;font-size:11px;background:#fdf2f2;border:1px solid #f5c6cb;border-radius:6px;padding:6px 10px;margin-bottom:6px;overflow-x:auto;white-space:nowrap">{{ \Illuminate\Support\Str::limit($e, 300) }}</div>
    @empty
      <div style="color:#1e8449">✅ در بخش انتهایی لاگ، هیچ خطایی (ERROR) ثبت نشده است.</div>
    @endforelse
  </div>
</div>
@endsection
