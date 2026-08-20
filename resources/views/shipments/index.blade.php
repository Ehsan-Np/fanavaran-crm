@extends('layouts.app')
@section('title', 'صورتجلسات حمل')
@section('content')

<div class="grid g2" style="grid-template-columns: 400px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">🚚 صدور صورتجلسه حمل جدید <span style="font-size:11px;color:var(--muted)">(شماره بعدی: {{ $nextNumber }})</span></div>
    <div class="card-b">
      <form method="POST" action="{{ route('shipments.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>مشتری (خریدار) *</label>
            <select name="customer_id" required>
              <option value="">انتخاب کنید...</option>
              @foreach($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id')==$c->id)>{{ $c->name }}{{ $c->city ? ' — '.$c->city : '' }}</option>@endforeach
            </select>
            <div style="font-size:11px;color:var(--muted);margin-top:2px">مشتری جدید را از بخش <a href="{{ route('customers.index') }}">مشتریان</a> ثبت کنید.</div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>تاریخ حمل (شمسی) *</label><input name="ship_date" value="{{ old('ship_date', \Morilog\Jalali\Jalalian::now()->format('Y/m/d')) }}" style="direction:ltr;text-align:center" required></div>
            <div><label>نام محصول *</label><input name="product_name" value="{{ old('product_name', 'پودر ماهی') }}" required></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>وزن خالص (کیلوگرم)</label><input name="weight_kg" type="number" step="0.01" min="0" value="{{ old('weight_kg') }}"></div>
            <div><label>تعداد کیسه</label><input name="bags_count" type="number" min="0" value="{{ old('bags_count') }}"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>فی هر کیلو (ریال)</label><input name="unit_price" type="number" min="0" value="{{ old('unit_price') }}"></div>
            <div><label>مبلغ کل (ریال) — خالی = محاسبه خودکار</label><input name="total_price" type="number" min="0" value="{{ old('total_price') }}"></div>
          </div>
          <div><label>راننده (از لیست)</label>
            <select name="driver_id" onchange="fillDriver(this)">
              <option value="">— انتخاب دستی —</option>
              @foreach($drivers as $d)<option value="{{ $d->id }}" data-name="{{ $d->name }}" data-phone="{{ $d->phone }}" data-plate="{{ $d->plate }}">{{ $d->name }} ({{ $d->plate ?? 'بدون پلاک' }})</option>@endforeach
            </select>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>نام راننده</label><input name="driver_name" id="drvName" value="{{ old('driver_name') }}"></div>
            <div><label>تلفن راننده</label><input name="driver_phone" id="drvPhone" value="{{ old('driver_phone') }}"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>شماره پلاک</label><input name="vehicle_plate" id="drvPlate" value="{{ old('vehicle_plate') }}"></div>
            <div><label>نوع خودرو</label><input name="vehicle_type" value="{{ old('vehicle_type') }}" placeholder="تریلی لبه‌دار"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>زمان بارگیری</label><input name="load_time" value="{{ old('load_time') }}" placeholder="16:58" style="direction:ltr;text-align:center"></div>
            <div><label>شماره قبض باسکول</label><input name="weighbridge_no" value="{{ old('weighbridge_no') }}"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>شماره بارنامه</label><input name="waybill_no" value="{{ old('waybill_no') }}"></div>
            <div><label>کرایه قابل پرداخت (ریال)</label><input name="freight_cost" type="number" min="0" value="{{ old('freight_cost') }}"></div>
          </div>
          <div><label>ارزش کالا (ریال)</label><input name="goods_value" type="number" min="0" value="{{ old('goods_value') }}"></div>
          <div><label>مقصد</label><input name="destination" value="{{ old('destination') }}" placeholder="شهر / آدرس تخلیه — خالی = آدرس مشتری"></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>تحویل‌گیرنده بار</label><input name="receiver_name" value="{{ old('receiver_name') }}"></div>
            <div><label>طی سفارش (سفارش‌دهنده)</label><input name="order_by" value="{{ old('order_by') }}" placeholder="آقای دکتر ..."></div>
          </div>
          <div><label>تلفن سفارش‌دهنده</label><input name="order_phone" value="{{ old('order_phone') }}" style="direction:ltr;text-align:center"></div>
          <div><label>توضیحات</label><textarea name="description" rows="2">{{ old('description') }}</textarea></div>
          <button class="btn btn-gold">صدور صورتجلسه (۳ نسخه A4) ←</button>
          <a href="{{ route('shipments.settings') }}" class="btn btn-sm btn-outline" style="text-align:center">⚙️ تنظیمات اختصاصی سربرگ صورتجلسه</a>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:8px">
        <input name="search" value="{{ request('search') }}" placeholder="شماره، محصول، راننده، پلاک..." style="width:200px">
        <select name="customer_id" style="width:170px">
          <option value="">همه مشتریان</option>
          @foreach($customers as $c)<option value="{{ $c->id }}" @selected(request('customer_id')==$c->id)>{{ $c->name }}</option>@endforeach
        </select>
        <button class="btn btn-sm btn-primary">جستجو</button>
      </form>
      <span>{{ $shipments->total() }} صورتجلسه</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>شماره</th><th>مشتری</th><th>محصول</th><th>وزن (کیلوگرم)</th><th>مبلغ کل (ریال)</th><th>راننده</th><th>تاریخ حمل</th><th>عملیات</th></tr>
        @forelse($shipments as $s)
        <tr>
          <td><a href="{{ route('shipments.show', $s) }}" style="font-weight:700;direction:ltr;display:inline-block">{{ $s->number }}</a></td>
          <td>{{ $s->customer->name ?? '—' }}</td>
          <td>{{ $s->product_name }}</td>
          <td class="money">{{ $s->weight_kg ? number_format($s->weight_kg) : '—' }}</td>
          <td class="money">{{ $s->total_price ? number_format($s->total_price) : '—' }}</td>
          <td>{{ $s->driver_name ?? '—' }}@if($s->vehicle_plate)<div style="font-size:11px;color:var(--muted)">{{ $s->vehicle_plate }}</div>@endif</td>
          <td>{{ $s->ship_date_jalali }}</td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-outline" href="{{ route('shipments.show', $s) }}">جزئیات</a>
            <a class="btn btn-sm btn-primary" href="{{ route('shipments.print', $s) }}" target="_blank">🖨 چاپ ۳ نسخه</a>
          </td>
        </tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px">صورتجلسه‌ای صادر نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $shipments->links() }}

<script>
function fillDriver(sel) {
  const o = sel.options[sel.selectedIndex];
  if (!o.value) return;
  document.getElementById('drvName').value = o.dataset.name || '';
  document.getElementById('drvPhone').value = o.dataset.phone || '';
  document.getElementById('drvPlate').value = o.dataset.plate || '';
}
</script>
@endsection
