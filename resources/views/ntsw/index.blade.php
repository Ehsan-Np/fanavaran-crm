@extends('layouts.app')
@section('title', 'سامانه جامع تجارت (NTSW)')
@section('content')

<div style="margin-bottom:12px;display:flex;gap:8px;flex-wrap:wrap">
  <a href="{{ route('ntsw.domestic.index') }}" class="btn btn-sm btn-outline">🏪 اسناد تجارت داخلی NTSW</a>
</div>

<div class="grid g4" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ $stats['open'] }}</div><div class="lbl">پرونده‌های باز</div></div>
  <div class="stat"><div class="num">{{ $stats['import'] }}</div><div class="lbl">پرونده واردات (ثبت سفارش)</div></div>
  <div class="stat"><div class="num">{{ $stats['export'] }}</div><div class="lbl">پرونده صادرات</div></div>
  <div class="stat"><div class="num">{{ $stats['currency_pending'] }}</div><div class="lbl">عملیات ارزی در جریان</div></div>
</div>

{{-- هشدار انقضای ثبت سفارش --}}
@if($expiring->count())
<div class="alert" style="background:#fef2f2;border:1px solid #fca5a5;color:#b91c1c;margin-bottom:16px">
  ⏰ <strong>هشدار انقضای اعتبار ثبت سفارش:</strong>
  @foreach($expiring as $o)
    <a href="{{ route('ntsw.show', $o) }}" style="color:#b91c1c;text-decoration:underline">
      {{ $o->file_no }}{{ $o->order_no ? ' (' . $o->order_no . ')' : '' }} — {{ $o->daysToExpire() < 0 ? 'منقضی شده!' : $o->daysToExpire() . ' روز مانده' }}
    </a>@if(!$loop->last) | @endif
  @endforeach
  — پیش از انقضا از سامانه جامع تجارت تمدید بگیرید و در پرونده ثبت کنید.
</div>
@endif

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  {{-- فرم پرونده جدید --}}
  <div class="card" style="align-self:flex-start">
    <div class="card-h">🌐 پرونده تجاری جدید <span style="font-size:11px;color:var(--muted)">({{ $nextNo }})</span></div>
    <div class="card-b">
      <form method="POST" action="{{ route('ntsw.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>نوع پرونده *</label>
            <select name="kind" required>
              @foreach(\App\Models\NtswOrder::KINDS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
            </select>
          </div>
          <div><label>شرح کلی کالا *</label><input name="goods_summary" value="{{ old('goods_summary') }}" placeholder="پودر ماهی ۶۵٪ پروتئین — ۱۰۰ تن" required></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div><label>کد تعرفه (HS)</label><input name="hs_code" value="{{ old('hs_code') }}" placeholder="23012000" style="direction:ltr;text-align:center"></div>
            <div><label>کشور مبدا/مقصد</label><input name="origin_country" value="{{ old('origin_country') }}" placeholder="امارات / عمان / چین"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div><label>ارز *</label>
              <select name="currency"><option>EUR</option><option>USD</option><option>AED</option><option>CNY</option><option>TRY</option></select>
            </div>
            <div><label>ارزش کل (ارزی)</label><input name="total_value" type="number" step="0.01" min="0" value="{{ old('total_value') }}" style="direction:ltr;text-align:center"></div>
          </div>
          <div><label>محل تامین ارز</label>
            <select name="currency_source"><option value="">— انتخاب —</option>
              @foreach(\App\Models\NtswOrder::CURRENCY_SOURCES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
            </select>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div><label>بانک عامل</label><input name="operating_bank" value="{{ old('operating_bank') }}"></div>
            <div><label>گمرک هدف</label><input name="target_customs" value="{{ old('target_customs') }}" placeholder="شهید رجایی / بندرعباس"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div><label>شماره ثبت سفارش (۸ رقمی NTSW)</label><input name="order_no" value="{{ old('order_no') }}" style="direction:ltr;text-align:center" placeholder="پس از تایید"></div>
            <div><label>انقضای اعتبار (شمسی)</label><input name="expire_jdate" value="{{ old('expire_jdate') }}" style="direction:ltr;text-align:center" placeholder="1405/08/01"></div>
          </div>
          <div><label>یادداشت</label><textarea name="notes" rows="2">{{ old('notes') }}</textarea></div>
          <button class="btn btn-gold">🌐 ایجاد پرونده تجاری</button>
        </div>
      </form>
    </div>
  </div>

  {{-- فهرست پرونده‌ها --}}
  <div class="card" style="align-self:flex-start">
    <div class="card-h">📑 پرونده‌های تجاری ({{ $orders->total() }})
      <form method="GET" style="display:flex;gap:6px;align-items:center">
        <input name="search" value="{{ request('search') }}" placeholder="شماره پرونده/سفارش/کالا" style="width:170px">
        <select name="kind" style="width:110px"><option value="">همه</option>
          @foreach(\App\Models\NtswOrder::KINDS as $k => $l)<option value="{{ $k }}" @selected(request('kind')==$k)>{{ $k === 'import' ? 'واردات' : 'صادرات' }}</option>@endforeach
        </select>
        <select name="status" style="width:150px"><option value="">همه مراحل</option>
          @foreach(\App\Models\NtswOrder::FLOW as $k => $l)<option value="{{ $k }}" @selected(request('status')==$k)>{{ $l }}</option>@endforeach
          <option value="canceled" @selected(request('status')=='canceled')>ابطال‌شده</option>
        </select>
        <button class="btn btn-sm btn-primary">فیلتر</button>
      </form>
    </div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th>پرونده</th><th>ثبت سفارش</th><th>نوع</th><th>کالا</th><th>ارزش</th><th>مرحله</th><th>پیشرفت</th><th></th></tr>
        @forelse($orders as $o)
        <tr>
          <td><strong style="direction:ltr;display:inline-block">{{ $o->file_no }}</strong></td>
          <td class="money">{{ $o->order_no ?: '—' }}</td>
          <td><span class="badge {{ $o->kind === 'import' ? 'b-blue' : 'b-green' }}">{{ $o->kind === 'import' ? 'واردات' : 'صادرات' }}</span></td>
          <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $o->goods_summary }}</td>
          <td class="money">{{ \App\Services\Money::smart($o->total_value) }} {{ $o->currency }}</td>
          <td><span class="badge b-gold" style="font-size:10.5px">{{ $o->statusLabel() }}</span></td>
          <td style="min-width:80px">
            <div style="background:#e2e8f0;border-radius:99px;height:8px;overflow:hidden">
              <div style="width:{{ $o->progressPercent() }}%;height:100%;background:{{ $o->status === 'canceled' ? '#ef4444' : 'linear-gradient(90deg,#1e3a5f,#c9a227)' }}"></div>
            </div>
            <div style="font-size:10px;color:var(--muted);text-align:center;margin-top:2px">{{ $o->progressPercent() }}٪</div>
          </td>
          <td><a class="btn btn-sm btn-primary" href="{{ route('ntsw.show', $o) }}">پرونده</a></td>
        </tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:28px">هنوز پرونده‌ای ثبت نشده — اولین پرونده واردات/صادرات را از فرم روبه‌رو بسازید.</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $orders->links() }}

{{-- ═══ مرکز زیرسامانه‌های رسمی ═══ --}}
<div class="card" style="margin-top:16px">
  <div class="card-h">🔗 زیرسامانه‌های رسمی سامانه جامع تجارت — دسترسی مستقیم</div>
  <div class="card-b">
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px">
      @foreach($subsystems as $s)
      <a href="{{ $s['url'] }}" target="_blank" rel="noopener" style="display:flex;gap:10px;align-items:flex-start;border:1px solid var(--border);border-radius:10px;padding:12px;text-decoration:none;color:var(--text)">
        <span style="font-size:24px">{{ $s['icon'] }}</span>
        <span>
          <strong style="display:block;font-size:13px;color:var(--navy)">{{ $s['name'] }}</strong>
          <span style="font-size:11.5px;color:var(--muted);line-height:1.9">{{ $s['desc'] }}</span>
          <span style="display:block;font-size:10.5px;color:#2563eb;direction:ltr;text-align:right">{{ parse_url($s['url'], PHP_URL_HOST) }}</span>
        </span>
      </a>
      @endforeach
    </div>
    <div style="margin-top:12px;background:#fffbeb;border:1px solid #fcd34d;border-radius:8px;padding:10px 12px;font-size:12px;line-height:2.1">
      💡 <strong>وضعیت API سامانه جامع تجارت (نتیجه بررسی رسمی):</strong>
      سامانه جامع تجارت <strong>API عمومی برای اشخاص ارائه نمی‌دهد</strong> — ارتباطات ماشینی آن فقط «سرویس‌های دولت‌به‌دولت (G2G)» بین
      NTSW و گمرک (EPL)، بانک مرکزی (نیما)، سازمان امور مالیاتی (شناسه کالا/مودیان)، بهین‌یاب و سامانه انبارهاست و برای شرکت‌های خصوصی
      فقط از مسیر «تفاهم‌نامه کارگزاری با مرکز توسعه تجارت الکترونیکی وزارت صمت» قابل دریافت است.
      دو استثنای عمومی که همین حالا در CRM متصل‌اند: <strong>بانک شناسه کالای ۱۳ رقمی (stuffid)</strong> با بروزرسانی آنلاین و
      <strong>ارسال صورتحساب الکترونیکی مودیان</strong>. سایر عملیات: این ماژول «پرونده دوقلوی داخلی» است — هر اقدام NTSW را اینجا ثبت کنید
      تا وضعیت، مهلت‌ها (هشدار خودکار انقضا)، تعهد ارزی و اسناد همیشه در CRM رصد شوند.
      در صورت دریافت دسترسی کارگزاری از وزارت صمت، ساختار داده این ماژول آماده اتصال مستقیم است.
    </div>
  </div>
</div>
@endsection
