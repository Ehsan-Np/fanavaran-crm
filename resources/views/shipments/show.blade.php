@extends('layouts.app')
@section('title', 'صورتجلسه حمل ' . $shipment->number)
@section('content')

<div class="grid g2" style="grid-template-columns: 1fr 400px">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">🚚 صورتجلسه حمل <span style="direction:ltr;display:inline-block">{{ $shipment->number }}</span>
      <span>
        <a class="btn btn-sm btn-primary" href="{{ route('shipments.print', $shipment) }}" target="_blank">🖨 چاپ هر ۳ نسخه</a>
        <a class="btn btn-sm btn-outline" href="{{ route('shipments.index') }}">← فهرست</a>
      </span>
    </div>
    <div class="card-b">
      <table>
        <tr><td style="width:180px;color:var(--muted)">مشتری (خریدار)</td><td><strong>{{ $shipment->customer->name }}</strong>{{ $shipment->customer->city ? ' — '.$shipment->customer->city : '' }}</td></tr>
        <tr><td style="color:var(--muted)">تاریخ حمل</td><td>{{ $shipment->ship_date_jalali }}</td></tr>
        <tr><td style="color:var(--muted)">محصول</td><td>{{ $shipment->product_name }}</td></tr>
        <tr><td style="color:var(--muted)">وزن خالص</td><td>{{ $shipment->weight_kg ? number_format($shipment->weight_kg) . ' کیلوگرم' : '—' }}</td></tr>
        <tr><td style="color:var(--muted)">تعداد کیسه</td><td>{{ $shipment->bags_count ?? '—' }}</td></tr>
        <tr><td style="color:var(--muted)">فی (ریال)</td><td class="money">{{ $shipment->unit_price ? number_format($shipment->unit_price) : '—' }}</td></tr>
        <tr><td style="color:var(--muted)">مبلغ کل (ریال)</td><td class="money"><strong>{{ $shipment->total_price ? number_format($shipment->total_price) : '—' }}</strong></td></tr>
        <tr><td style="color:var(--muted)">راننده</td><td>{{ $shipment->driver_name ?? '—' }} {{ $shipment->driver_phone ? '('.$shipment->driver_phone.')' : '' }}</td></tr>
        <tr><td style="color:var(--muted)">پلاک</td><td>{{ $shipment->vehicle_plate ?? '—' }}</td></tr>
        <tr><td style="color:var(--muted)">مبدأ</td><td>{{ $shipment->origin }}</td></tr>
        <tr><td style="color:var(--muted)">مقصد</td><td>{{ $shipment->destination ?? '—' }}</td></tr>
        <tr><td style="color:var(--muted)">تحویل‌گیرنده</td><td>{{ $shipment->receiver_name ?? '—' }}</td></tr>
        <tr><td style="color:var(--muted)">توضیحات</td><td>{{ $shipment->description ?? '—' }}</td></tr>
        <tr><td style="color:var(--muted)">لینک نسخه آنلاین (QR)</td><td><input readonly value="{{ route('shipments.public', $shipment->token) }}" style="font-size:11px;direction:ltr" onclick="this.select()"></td></tr>
      </table>

      <div style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap">
        @foreach($copies as $key => $label)
          <a class="btn btn-sm btn-outline" href="{{ route('shipments.print', [$shipment, 'copy' => $key]) }}" target="_blank">🖨 {{ $label }}</a>
        @endforeach
      </div>
    </div>
  </div>

  <div class="card" style="align-self:flex-start">
    <div class="card-h">✏ ویرایش صورتجلسه</div>
    <div class="card-b">
      <form method="POST" action="{{ route('shipments.update', $shipment) }}">
        @csrf @method('PUT')
        <div style="display:grid;gap:10px">
          <input type="hidden" name="customer_id" value="{{ $shipment->customer_id }}">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>تاریخ حمل (شمسی) *</label><input name="ship_date" value="{{ $shipment->ship_date_jalali }}" style="direction:ltr;text-align:center" required></div>
            <div><label>محصول *</label><input name="product_name" value="{{ $shipment->product_name }}" required></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>وزن (kg)</label><input name="weight_kg" type="number" step="0.01" value="{{ $shipment->weight_kg }}"></div>
            <div><label>کیسه</label><input name="bags_count" type="number" value="{{ $shipment->bags_count }}"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>فی (ریال)</label><input name="unit_price" type="number" value="{{ $shipment->unit_price }}"></div>
            <div><label>مبلغ کل (ریال)</label><input name="total_price" type="number" value="{{ $shipment->total_price }}"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>نام راننده</label><input name="driver_name" value="{{ $shipment->driver_name }}"></div>
            <div><label>تلفن راننده</label><input name="driver_phone" value="{{ $shipment->driver_phone }}"></div>
          </div>
          <div><label>پلاک</label><input name="vehicle_plate" value="{{ $shipment->vehicle_plate }}"></div>
          <div><label>مقصد</label><input name="destination" value="{{ $shipment->destination }}"></div>
          <div><label>تحویل‌گیرنده</label><input name="receiver_name" value="{{ $shipment->receiver_name }}"></div>
          <div><label>توضیحات</label><textarea name="description" rows="2">{{ $shipment->description }}</textarea></div>
          <button class="btn btn-gold">ذخیره تغییرات</button>
        </div>
      </form>
      <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" onsubmit="return confirm('حذف صورتجلسه {{ $shipment->number }}؟')" style="margin-top:10px">
        @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف صورتجلسه</button>
      </form>
    </div>
  </div>
</div>
@endsection
