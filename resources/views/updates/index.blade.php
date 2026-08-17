@extends('layouts.app')
@section('title', 'بروزرسانی سامانه')
@section('content')

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  {{-- فرم لینک ZIP --}}
  <div style="display:grid;gap:14px;align-self:flex-start">
    <div class="card" style="margin:0">
      <div class="card-h">⬆ بروزرسانی آنلاین با لینک ZIP</div>
      <div class="card-b">
        <div style="background:#f0f6ff;border-radius:8px;padding:10px 12px;font-size:12px;line-height:2;margin-bottom:12px">
          نسخه فعلی سامانه: <strong>{{ \App\Services\Version::fa($currentVersion) }}</strong>
          <a href="{{ route('settings.changelog') }}" style="font-size:11px">(تغییرات نسخه‌ها)</a><br>
          لینک مستقیم فایل ZIP نسخه جدید را وارد کنید. سامانه خودش:
          <br>۱) فایل را دانلود و اعتبارسنجی می‌کند
          <br>۲) بک‌آپ کامل خودکار می‌گیرد
          <br>۳) فایل‌ها را جایگزین می‌کند (<strong style="color:#15803d">دیتابیس، تنظیمات و فایل‌های شما حفظ می‌شود</strong>)
          <br>۴) جداول جدید را اضافه و کش را پاک می‌کند
        </div>
        <form method="POST" action="{{ route('updates.download') }}" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='⏳ در حال دانلود... (بسته به حجم ممکن است چند دقیقه طول بکشد)'">
          @csrf
          <label>لینک مستقیم فایل ZIP نسخه جدید *</label>
          <input name="url" value="{{ old('url') }}" required style="direction:ltr" placeholder="https://example.ir/fanavaran-crm-v2.1.zip">
          <div style="font-size:11px;color:var(--muted);margin-top:4px">حداکثر حجم: {{ $maxSizeMb }} مگابایت — لینک باید مستقیم به فایل .zip باشد (نه صفحه دانلود).</div>
          <button class="btn btn-gold" style="margin-top:10px;width:100%">📥 دانلود و بررسی نسخه جدید</button>
        </form>
      </div>
    </div>

    {{-- اعمال بروزرسانی آماده --}}
    @if($pending)
    <div class="card" style="margin:0;border:2px solid #c9a227">
      <div class="card-h" style="background:#fffbeb">✅ نسخه جدید آماده اعمال است</div>
      <div class="card-b">
        <table style="font-size:12.5px">
          <tr><td style="color:var(--muted)">فایل</td><td style="direction:ltr;text-align:right">{{ $pending->filename }}</td></tr>
          <tr><td style="color:var(--muted)">حجم</td><td>{{ number_format(($pending->size_bytes ?? 0) / 1024) }} KB</td></tr>
          <tr><td style="color:var(--muted)">SHA-256</td><td style="direction:ltr;text-align:right;font-size:10px">{{ mb_substr($pending->sha256 ?? '', 0, 32) }}…</td></tr>
          <tr><td style="color:var(--muted)">دانلود در</td><td>{{ \Morilog\Jalali\Jalalian::fromCarbon($pending->created_at)->format('Y/m/d H:i') }}</td></tr>
        </table>
        <form method="POST" action="{{ route('updates.apply', $pending) }}" style="margin-top:10px"
              onsubmit="if(!confirm('بروزرسانی اعمال شود؟\nبک‌آپ خودکار گرفته می‌شود و داده‌های شما حفظ خواهد شد.')) return false; this.querySelector('button').disabled=true; this.querySelector('button').textContent='⏳ در حال اعمال بروزرسانی...';">
          @csrf
          <label style="display:flex;gap:8px;align-items:flex-start;font-weight:400;background:#fefce8;padding:10px;border-radius:8px;font-size:12px;cursor:pointer">
            <input type="checkbox" name="confirm" value="1" required style="width:auto;margin-top:3px">
            تایید می‌کنم: پیش از اعمال، بک‌آپ خودکار گرفته شود و فایل‌های برنامه به نسخه جدید ارتقا یابند. (دیتابیس و تنظیمات دست‌نخورده می‌ماند)
          </label>
          <button class="btn btn-gold" style="margin-top:8px;width:100%">🚀 اعمال بروزرسانی</button>
        </form>
        <form method="POST" action="{{ route('updates.destroy', $pending) }}" style="margin-top:6px" onsubmit="return confirm('حذف فایل دانلودشده؟')">
          @csrf @method('DELETE')
          <button class="btn btn-sm btn-outline" style="width:100%">انصراف و حذف فایل</button>
        </form>
      </div>
    </div>
    @endif

    <div class="card" style="margin:0">
      <div class="card-b" style="font-size:11.5px;color:var(--muted);line-height:2">
        🔒 <strong>مسیرهای محافظت‌شده</strong> (هرگز بازنویسی نمی‌شوند): <code>.env</code>، <code>storage/</code> (فایل‌ها، مدارک، بک‌آپ‌ها)، <code>database.sqlite</code><br>
        🛟 اگر بروزرسانی ناموفق شد، بک‌آپ خودکارِ پیش از بروزرسانی در بخش «بک‌آپ‌گیری» موجود است.<br>
        💡 راه جایگزین: آپلود دستی ZIP روی هاست و اجرای <code>install.php</code> ← گزینه «بروزرسانی نسخه».
      </div>
    </div>
  </div>

  {{-- سابقه بروزرسانی‌ها --}}
  <div class="card" style="align-self:flex-start">
    <div class="card-h">📜 سابقه بروزرسانی‌ها</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>#</th><th>تاریخ</th><th>وضعیت</th><th>حجم</th><th>نسخه</th><th>گزارش</th><th></th></tr>
        @forelse($updates as $u)
        <tr>
          <td>{{ $u->id }}</td>
          <td style="font-size:11px">{{ \Morilog\Jalali\Jalalian::fromCarbon($u->created_at)->format('Y/m/d H:i') }}</td>
          <td>
            @if($u->status === 'completed')<span style="color:#15803d;font-weight:700">✓ {{ $u->status_label }}</span>
            @elseif($u->status === 'failed')<span style="color:#b91c1c;font-weight:700">✗ {{ $u->status_label }}</span>
            @elseif($u->status === 'downloaded')<span style="color:#a16207;font-weight:700">● {{ $u->status_label }}</span>
            @else <span style="color:var(--muted)">{{ $u->status_label }}</span>@endif
          </td>
          <td>{{ $u->size_bytes ? number_format($u->size_bytes / 1024) . ' KB' : '—' }}</td>
          <td style="font-size:11px">{{ $u->version_before ?? '—' }} @if($u->version_after) ← {{ $u->version_after }} @endif</td>
          <td>
            <details>
              <summary style="cursor:pointer;font-size:11px;color:#1d4ed8">مشاهده گزارش</summary>
              <pre style="font-size:10.5px;background:#f8fafc;border-radius:6px;padding:8px;margin-top:4px;white-space:pre-wrap;direction:rtl;text-align:right;max-width:420px;max-height:220px;overflow:auto">{{ $u->log }}</pre>
            </details>
          </td>
          <td>
            <form method="POST" action="{{ route('updates.destroy', $u) }}" style="display:inline" onsubmit="return confirm('حذف رکورد؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:26px">بروزرسانی‌ای انجام نشده — لینک ZIP نسخه جدید را در فرم کنار وارد کنید.</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
@endsection
