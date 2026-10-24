@extends('layouts.app')
@section('title', '👤 پروفایل کاربری من')
@section('content')

{{-- 👤 (v5.50) پروفایل جامع: هویت + پرونده + امنیت + ربات‌ها + فعالیت‌های اخیر --}}
<div class="grid gap-3.5 lg:grid-cols-3">

  {{-- ═══ ستون ۱: هویت + پرونده ═══ --}}
  <div class="space-y-3.5">
    <div class="card !mb-0">
      <div class="card-b text-center">
        @if($person?->photo_path)
          <img src="{{ \App\Services\Media::url($person->photo_path) }}" alt="عکس پرسنلی"
               class="w-24 h-28 object-cover rounded-xl mx-auto mb-3 border-2" style="border-color:var(--accent)">
        @else
          <div class="w-24 h-28 rounded-xl mx-auto mb-3 flex items-center justify-center text-4xl"
               style="background:#eef2f7">👤</div>
        @endif
        <div class="text-[17px] font-extrabold" style="color:var(--navy)">{{ $user->name }}</div>
        <div class="text-[12.5px] mt-1" style="color:var(--muted)">{{ $user->roleRef->name ?? 'بدون نقش' }}</div>
        <div class="flex justify-center gap-1.5 mt-2 flex-wrap">
          <span class="badge {{ $user->is_active ? 'b-green' : 'b-red' }}">{{ $user->is_active ? 'فعال' : 'غیرفعال' }}</span>
          <span class="badge {{ $user->approval_status === 'approved' ? 'b-green' : 'b-gold' }}">
            {{ ['approved' => 'تاییدشده', 'pending' => 'در انتظار تایید', 'blocked' => 'مسدود'][$user->approval_status] ?? $user->approval_status }}</span>
          @if($user->totp_enabled)<span class="badge b-blue">2FA فعال 🔐</span>@endif
        </div>
      </div>
    </div>

    <div class="card !mb-0">
      <div class="card-h">🪪 اطلاعات حساب</div>
      <div class="card-b !p-0">
        <table>
          <tr><td style="color:var(--muted)">موبایل (نام کاربری)</td><td class="money">{{ $user->mobile }}</td></tr>
          <tr><td style="color:var(--muted)">ایمیل</td><td class="money">{{ str_contains((string)$user->email, '.local') ? '—' : ($user->email ?: '—') }}</td></tr>
          <tr><td style="color:var(--muted)">پرونده پرسنلی</td>
            <td>@if($person)<a href="{{ auth()->user()->hasPermission('personnel.view') ? route('personnel.show', $person) : '#' }}" class="font-bold no-underline" style="color:var(--navy)">{{ $person->full_name }} ({{ $person->code }})</a>@else — @endif</td></tr>
          @if($person)
          <tr><td style="color:var(--muted)">واحد / سمت</td><td>{{ $person->department->name ?? '—' }} / {{ $person->jobTitle->name ?? '—' }}</td></tr>
          <tr><td style="color:var(--muted)">تاریخ استخدام</td><td>{{ $person->hire_date ? \Morilog\Jalali\Jalalian::fromDateTime($person->hire_date)->format('Y/m/d') : '—' }}</td></tr>
          @endif
          <tr><td style="color:var(--muted)">آخرین ورود</td>
            <td class="text-[12px]">{{ $user->last_login_at ? \Morilog\Jalali\Jalalian::fromDateTime($user->last_login_at)->format('Y/m/d H:i') : '—' }}
              @if($user->last_login_ip)<span class="money text-[11px]" style="color:var(--muted)">({{ $user->last_login_ip }})</span>@endif</td></tr>
          <tr><td style="color:var(--muted)">عضویت از</td><td>{{ \Morilog\Jalali\Jalalian::fromDateTime($user->created_at)->format('Y/m/d') }}
            <span class="badge b-gray text-[10px]">{{ $user->registered_via === 'self' ? 'ثبت‌نام خودکار' : 'ساخت مدیر' }}</span></td></tr>
        </table>
      </div>
    </div>

    <div class="card !mb-0">
      <div class="card-h">🔒 امنیت و ورود</div>
      <div class="card-b space-y-3">
        <div class="flex flex-wrap gap-1.5">
          <span class="badge {{ $user->password_enabled ? 'b-green' : 'b-gray' }}">🔑 رمز عبور: {{ $user->password_enabled ? 'فعال' : 'غیرفعال' }}</span>
          <span class="badge {{ $user->otp_enabled ? 'b-green' : 'b-gray' }}">📲 کد پیامکی: {{ $user->otp_enabled ? 'فعال' : 'غیرفعال' }}</span>
        </div>
        <form method="POST" action="{{ route('profile.password') }}" class="space-y-2.5">
          @csrf
          <div><label>رمز عبور جدید (حداقل {{ \App\Http\Controllers\SettingsController::adv('sec_min_password_len') }} کاراکتر)</label>
            <input name="password" type="password" required dir="ltr"></div>
          <div><label>تکرار رمز عبور</label><input name="password_confirmation" type="password" required dir="ltr"></div>
          <button class="btn btn-gold w-full">💾 ذخیره رمز جدید</button>
        </form>
        <div class="flex gap-2">
          <a href="{{ route('security.index') }}" class="btn btn-outline btn-sm flex-1">🔐 ورود دومرحله‌ای (2FA)</a>
        </div>
      </div>
    </div>
  </div>

  {{-- ═══ ستون ۲: ربات‌ها + اعلان‌ها ═══ --}}
  <div class="space-y-3.5">
    <div class="card !mb-0">
      <div class="card-h">🤖 ربات‌های اطلاع‌رسانی من</div>
      <div class="card-b space-y-2.5">
        @if($person)
          @foreach($botChannels as $ch => $info)
          <div class="flex items-center justify-between gap-2 rounded-lg border p-3" style="border-color:var(--border)">
            <div>
              <b class="text-[13px]">{{ ['bale' => '🟢', 'telegram' => '🔵', 'rubika' => '🟣'][$ch] }} {{ $info['label'] }}</b>
              <div class="text-[11.5px] mt-0.5" style="color:var(--muted)">
                {{ $info['registered'] ? 'فعال — پیام‌های سامانه به شما می‌رسد' : 'هنوز فعال نشده' }}
              </div>
            </div>
            @if($info['registered'])
              <span class="badge b-green">✓ فعال</span>
            @elseif($info['link'])
              <a href="{{ $info['link'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-gold">🔗 فعال‌سازی</a>
            @else
              <span class="badge b-gray">پیکربندی نشده</span>
            @endif
          </div>
          @endforeach
          <div class="text-[11.5px] leading-6" style="color:var(--muted)">
            💡 روی «فعال‌سازی» بزنید، ربات باز می‌شود؛ دکمه Start را بزنید تا اطلاعیه‌ها، فیش حقوقی و پیام‌های سامانه در همان پیام‌رسان برای شما ارسال شود.
          </div>
        @else
          <div class="text-[12.5px]" style="color:var(--muted)">حساب شما به پرونده پرسنلی متصل نیست — از مدیر بخواهید اتصال را برقرار کند تا ربات‌ها فعال شوند.</div>
        @endif
      </div>
    </div>

    {{-- 📅 (v5.55) تقویم iCal شیفت‌های من --}}
    @if(!empty($icalUrl))
    <div class="card">
      <div class="card-h">📅 شیفت‌های من در تقویم گوشی (iCal)</div>
      <div class="card-b">
        <div class="text-[12.5px] leading-7" style="color:var(--muted)">
          این لینک را در تقویم گوشی/کامپیوتر «Subscribe» کنید (Google Calendar ← Add other calendars ← From URL،
          یا iOS ← Add Subscribed Calendar) تا برنامه شیفت شما (۷ روز گذشته تا ۴۵ روز آینده) همیشه خودکار همگام بماند.
        </div>
        <input class="input" readonly value="{{ $icalUrl }}" onclick="this.select();document.execCommand('copy');this.nextElementSibling.style.display='block'"
               style="direction:ltr;text-align:left;font-size:11px;margin-top:8px">
        <div style="display:none;color:#1e8449;font-size:12px;margin-top:4px">✓ کپی شد</div>
        <div style="display:flex;gap:8px;margin-top:8px">
          <a href="{{ $icalUrl }}" class="btn btn-sm btn-outline">⬇️ دانلود فایل ics</a>
          <form method="POST" action="{{ route('profile.ical-reset') }}" onsubmit="return confirm('لینک قبلی باطل و لینک نو ساخته شود؟ (اگر لینک را اشتباهی برای کسی فرستاده‌اید)')">
            @csrf
            <button class="btn btn-sm btn-outline">🔄 لینک نو (ابطال قبلی)</button>
          </form>
        </div>
        <div class="text-[11px]" style="color:var(--muted);margin-top:6px">🔒 لینک شخصی شماست — فقط برنامه شیفت را نشان می‌دهد و هیچ داده مالی ندارد.</div>
      </div>
    </div>
    @endif

    <div class="card !mb-0">
      <div class="card-h">🔔 آخرین اعلان‌های من
        <a href="{{ route('alerts.index') }}" class="btn btn-sm btn-outline">همه ({{ $unreadAlerts }} نخوانده)</a>
      </div>
      <div class="card-b space-y-2">
        @forelse($myAlerts as $a)
          <div class="flex items-start gap-2 text-[12.5px] rounded-lg p-2.5 {{ $a->read_at ? '' : 'font-bold' }}"
               style="background:{{ $a->read_at ? '#f8fafc' : '#eef6ff' }}">
            <span>{{ $a->icon() }}</span>
            <div class="flex-1 min-w-0">
              <div>{{ $a->title }}</div>
              <div class="text-[10.5px] font-normal" style="color:var(--muted)">{{ $a->jdt }}</div>
            </div>
          </div>
        @empty
          <div class="text-[12.5px]" style="color:var(--muted)">اعلانی ندارید.</div>
        @endforelse
      </div>
    </div>

    <div class="card !mb-0">
      <div class="card-h">📊 آمار فعالیت من</div>
      <div class="card-b">
        <div class="grid grid-cols-3 gap-2 text-center">
          <div class="rounded-lg p-2.5" style="background:#eafaf1">
            <div class="text-[20px] font-extrabold" style="color:var(--green)">{{ $activityStats['created'] ?? 0 }}</div>
            <div class="text-[11px]" style="color:var(--muted)">ثبت جدید</div>
          </div>
          <div class="rounded-lg p-2.5" style="background:#e8f0fb">
            <div class="text-[20px] font-extrabold" style="color:var(--navy-light)">{{ $activityStats['updated'] ?? 0 }}</div>
            <div class="text-[11px]" style="color:var(--muted)">ویرایش</div>
          </div>
          <div class="rounded-lg p-2.5" style="background:#fde8e8">
            <div class="text-[20px] font-extrabold" style="color:var(--red)">{{ $activityStats['deleted'] ?? 0 }}</div>
            <div class="text-[11px]" style="color:var(--muted)">حذف</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- ═══ ستون ۳: فعالیت‌های اخیر ═══ --}}
  <div class="card !mb-0 self-start">
    <div class="card-h">📋 فعالیت‌های اخیر من ({{ $activities->count() }})</div>
    <div class="card-b !p-0 max-h-[640px] overflow-y-auto">
      <table>
        <tr><th>اقدام</th><th>رکورد</th><th>زمان</th></tr>
        @forelse($activities as $log)
        <tr>
          <td><span class="badge {{ ['created' => 'b-green', 'updated' => 'b-blue', 'deleted' => 'b-red'][$log->action] ?? 'b-gray' }}">
            {{ ['created' => 'ثبت', 'updated' => 'ویرایش', 'deleted' => 'حذف'][$log->action] ?? $log->action }}</span></td>
          <td class="text-[12px]">{{ class_basename($log->model_type) }} #{{ $log->model_id }}
            @if($log->via && $log->via !== 'web')<span class="badge b-gold text-[10px]">{{ \App\Services\AuditLogger::viaLabel($log->via) }}</span>@endif</td>
          <td class="text-[11.5px] whitespace-nowrap" style="color:var(--muted)">
            {{ \Morilog\Jalali\Jalalian::fromDateTime($log->created_at)->format('m/d H:i') }}</td>
        </tr>
        @empty
        <tr><td colspan="3" class="text-center py-7" style="color:var(--muted)">هنوز فعالیتی ثبت نشده است.</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
@endsection
