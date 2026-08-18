@extends('layouts.app')
@section('title', 'پیام‌رسان‌ها — نسخه وب و پروکسی')
@section('content')

<div style="background:#eef4fb;border:1px solid #bfdbfe;border-radius:10px;padding:12px 16px;font-size:13px;line-height:2.2;margin-bottom:16px">
  💡 در این صفحه با <strong>حساب کاربری شخصی خودتان</strong> وارد نسخه وب رسمی هر پیام‌رسان می‌شوید و همان‌جا پیام ارسال و دریافت می‌کنید؛
  هیچ اطلاعات ورودی در سامانه ذخیره نمی‌شود.
  <br>⚠ نکته فنی: پیام‌رسان‌ها به دلایل امنیتی (X-Frame-Options) داخل صفحه سامانه باز نمی‌شوند و در <strong>پنجره جدید مرورگر</strong> باز می‌شوند —
  یک بار لاگین کنید، مرورگر نشست شما را نگه می‌دارد و دفعات بعد مستقیم وارد می‌شوید.
</div>

{{-- ═══ کارت پیام‌رسان‌ها ═══ --}}
<div class="grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px;margin-bottom:20px">
  @foreach($messengers as $key => $m)
  <div class="card" style="margin:0">
    <div class="card-b" style="display:flex;flex-direction:column;gap:10px">
      <div style="display:flex;align-items:center;gap:10px">
        <span style="font-size:30px">{{ $m['icon'] }}</span>
        <div style="flex:1">
          <div style="font-weight:800;font-size:15px">{{ $m['name'] }}</div>
          <div style="font-size:11px;color:var(--muted);direction:ltr;text-align:right">{{ parse_url($m['web'], PHP_URL_HOST) }}</div>
        </div>
        @if($m['needs_proxy'])
          <span class="badge b-gold" title="در ایران به پروکسی نیاز دارد">🔐 نیاز به پروکسی</span>
        @else
          <span class="badge b-green">بدون پروکسی</span>
        @endif
      </div>
      <div style="font-size:12px;color:var(--muted);line-height:2">{{ $m['note'] }}</div>
      <a class="btn btn-primary" style="background:{{ $m['color'] }};border-color:{{ $m['color'] }}" href="{{ $m['web'] }}" target="_blank" rel="noopener">
        🌐 باز کردن نسخه وب {{ $m['name'] }}
      </a>
    </div>
  </div>
  @endforeach
</div>

{{-- ═══ بانک پروکسی تلگرام/واتساپ ═══ --}}
<div class="card">
  <div class="card-h">🔐 بانک پروکسی تلگرام و واتساپ (دریافت خودکار از مخازن گیت‌هاب)
    <span style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      @if($bank['fetched_jdt'])
        <span style="font-size:11.5px;color:var(--muted)">آخرین بروزرسانی: {{ $bank['fetched_jdt'] }}</span>
      @endif
      <form method="POST" action="{{ route('messengers.refresh-proxies') }}" style="display:inline">
        @csrf
        <button class="btn btn-sm btn-gold" onclick="this.innerHTML='⏳ در حال دریافت موازی از مخازن...';this.disabled=false">
          ⟳ بروزرسانی بانک پروکسی
        </button>
      </form>
    </span>
  </div>
  <div class="card-b">
    @if(!$bank['fetched_at'])
      <div style="text-align:center;padding:24px;color:var(--muted)">
        هنوز پروکسی دریافت نشده — دکمه «⟳ بروزرسانی بانک پروکسی» را بزنید تا از {{ count($sources) }} مخزن گیت‌هاب به‌صورت موازی دریافت شود (حدود ۱۰ ثانیه).
      </div>
    @else
      <div class="grid g2" style="grid-template-columns: 1fr 1fr; gap:14px">
        {{-- MTProto تلگرام --}}
        <div>
          <div style="font-weight:800;margin-bottom:8px">✈️ پروکسی MTProto تلگرام ({{ count($bank['mtproto']) }})
            <span style="font-size:11px;color:var(--muted)">— کلیک = اتصال مستقیم در تلگرام</span>
          </div>
          <div style="max-height:420px;overflow-y:auto;display:flex;flex-direction:column;gap:6px">
            @foreach(array_slice($bank['mtproto'], 0, 60) as $p)
            <div style="display:flex;align-items:center;gap:8px;border:1px solid var(--border);border-radius:8px;padding:8px 10px;font-size:12px">
              @if(isset($p['alive']))
                <span style="width:9px;height:9px;border-radius:50%;background:{{ $p['alive'] ? '#22c55e' : '#f87171' }};flex-shrink:0" title="{{ $p['alive'] ? 'تست سلامت: متصل شد' : 'تست سلامت: پاسخ نداد' }}"></span>
              @else
                <span style="width:9px;height:9px;border-radius:50%;background:#cbd5e1;flex-shrink:0" title="تست‌نشده"></span>
              @endif
              <span style="flex:1;direction:ltr;text-align:right;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $p['server'] }}:{{ $p['port'] }}</span>
              <a class="btn btn-sm btn-primary" href="{{ $p['tg_link'] }}" target="_blank" rel="noopener">اتصال</a>
              <button type="button" class="btn btn-sm btn-outline" onclick="navigator.clipboard.writeText('{{ $p['tg_link'] }}');this.textContent='✓'">کپی</button>
            </div>
            @endforeach
          </div>
        </div>

        {{-- SOCKS5 --}}
        <div>
          <div style="font-weight:800;margin-bottom:8px">🧦 پروکسی SOCKS5 ({{ count($bank['socks']) }})
            <span style="font-size:11px;color:var(--muted)">— تلگرام یا تنظیمات Proxy واتساپ/سیستم</span>
          </div>
          <div style="max-height:420px;overflow-y:auto;display:flex;flex-direction:column;gap:6px">
            @foreach(array_slice($bank['socks'], 0, 40) as $p)
            <div style="display:flex;align-items:center;gap:8px;border:1px solid var(--border);border-radius:8px;padding:8px 10px;font-size:12px">
              @if(isset($p['alive']))
                <span style="width:9px;height:9px;border-radius:50%;background:{{ $p['alive'] ? '#22c55e' : '#f87171' }};flex-shrink:0"></span>
              @else
                <span style="width:9px;height:9px;border-radius:50%;background:#cbd5e1;flex-shrink:0"></span>
              @endif
              <span style="flex:1;direction:ltr;text-align:right;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $p['server'] }}:{{ $p['port'] }}</span>
              <a class="btn btn-sm btn-primary" href="{{ $p['tg_link'] }}" target="_blank" rel="noopener">تلگرام</a>
              <button type="button" class="btn btn-sm btn-outline" onclick="navigator.clipboard.writeText('{{ $p['uri'] ?? ($p['server'].':'.$p['port']) }}');this.textContent='✓'">کپی</button>
            </div>
            @endforeach
          </div>
        </div>
      </div>

      {{-- وضعیت مخازن --}}
      <div style="margin-top:14px;border-top:1px solid var(--border);padding-top:10px">
        <div style="font-weight:700;font-size:12.5px;margin-bottom:6px">📦 وضعیت مخازن گیت‌هاب (آخرین دریافت):</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          @foreach($bank['sources'] as $s)
            <span class="badge {{ $s['ok'] ? 'b-green' : 'b-gray' }}" style="direction:ltr">{{ $s['label'] }} — {{ $s['ok'] ? $s['count'] . ' ✓' : '✗' }}</span>
          @endforeach
        </div>
      </div>
    @endif

    {{-- راهنمای استفاده --}}
    <div style="margin-top:14px;background:#f8fafc;border-radius:8px;padding:12px 14px;font-size:12px;line-height:2.1">
      <strong>راهنمای استفاده:</strong><br>
      ✈️ <strong>تلگرام:</strong> روی «اتصال» بزنید تا پروکسی مستقیم در تلگرام (وب/دسکتاپ/موبایل) اضافه شود؛ یا لینک را کپی و در تلگرام باز کنید. برای نسخه وب: Settings ← Advanced ← Connection type ← Use custom proxy.<br>
      💬 <strong>واتساپ:</strong> آدرس SOCKS را کپی کنید و در اپ موبایل: Settings ← Storage and Data ← Proxy وارد کنید؛ سپس WhatsApp Web از طریق موبایل متصل می‌شود.<br>
      🕊 <strong>بله / ایتا / روبیکا:</strong> داخلی هستند و بدون پروکسی مستقیم باز می‌شوند.
    </div>
  </div>
</div>

{{-- ═══ مخازن سفارشی ═══ --}}
@if(auth()->user()->hasPermission('system.manage'))
<div class="card">
  <div class="card-h">⚙️ مخازن سفارشی پروکسی (اختیاری)</div>
  <div class="card-b">
    <form method="POST" action="{{ route('messengers.save-sources') }}">
      @csrf
      <label>هر خط یک آدرس فایل خام (raw) گیت‌هاب — به منابع پیش‌فرض ({{ count(\App\Services\ProxyFetchService::SOURCES) }} مخزن) اضافه می‌شود:</label>
      <textarea name="proxy_custom_sources" rows="4" style="direction:ltr;font-family:monospace;font-size:12px" placeholder="https://raw.githubusercontent.com/USER/REPO/main/proxies.txt">{{ $customSources }}</textarea>
      <button class="btn btn-primary" style="margin-top:10px">💾 ذخیره مخازن</button>
    </form>
  </div>
</div>
@endif

@endsection
