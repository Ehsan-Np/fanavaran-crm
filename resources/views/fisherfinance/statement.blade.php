@extends('layouts.app')
@section('title', 'صورتحساب معلق صیاد' . ($fisherman ? ' — ' . $fisherman->name : ''))
@section('content')

<div class="card">
  <div class="card-b toolbar">
    <form method="GET" class="toolbar">
      <div style="min-width:220px"><label>صیاد *</label>
        <select name="fisherman_id" required>
          <option value="">— انتخاب صیاد —</option>
          @foreach($fishermen as $f)<option value="{{ $f->id }}" @selected(request('fisherman_id')==$f->id)>{{ $f->name }}</option>@endforeach
        </select>
      </div>
      <div><label>سال شمسی (خالی = کل)</label><input name="year" value="{{ request('year') }}" style="width:100px" placeholder="1404"></div>
      <button class="btn btn-primary">نمایش صورتحساب</button>
    </form>
    <form method="POST" action="{{ route('fisherfinance.scan-duplicates') }}">
      @csrf<button class="btn btn-outline">🔍 اسکن واریزی‌های تکراری</button>
    </form>
  </div>
</div>

@if($fisherman && $statement)
<div class="grid g4" style="margin-bottom:20px">
  <div class="stat"><div class="num" style="font-size:18px">{{ number_format($statement['total_weight']) }}</div><div class="lbl">وزن بار تحویلی (کیلوگرم)</div></div>
  <div class="stat"><div class="num" style="font-size:18px">{{ number_format($statement['total_value']) }}</div><div class="lbl">ارزش کل بار (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:18px">{{ number_format($statement['total_paid']) }}</div><div class="lbl">جمع واریزی‌ها (ریال)</div></div>
  <div class="stat gold"><div class="num" style="font-size:18px;color:{{ $statement['balance'] > 0 ? 'var(--red)' : 'var(--green)' }}">{{ number_format(abs($statement['balance'])) }}</div>
    <div class="lbl">{{ $statement['balance'] > 0 ? '⚠ بستانکاری صیاد (بدهی ما)' : ($statement['balance'] < 0 ? 'پیش‌پرداخت اضافه' : 'تسویه کامل ✓') }}</div></div>
</div>

<div class="card">
  <div class="card-b toolbar">
    <form method="POST" action="{{ route('fisherfinance.rate.update', $fisherman) }}" class="toolbar">
      @csrf @method('PUT')
      <div><label>نرخ پیش‌فرض هر کیلو ماهی این صیاد (ریال) — وقتی قیمت در باسکول ثبت نشده</label>
        <input name="default_price_per_kg" type="number" value="{{ (int)$fisherman->default_price_per_kg }}" style="width:200px"></div>
      <button class="btn btn-primary">ذخیره نرخ</button>
    </form>
    @unless($statement['has_prices'])
      <span class="badge b-gold">قیمت در قبض‌های باسکول صفر است — ارزش بار با نرخ پیش‌فرض ({{ number_format($statement['rate_used']) }} ریال/کیلو) محاسبه شد</span>
    @endunless
  </div>
</div>

<div class="grid g2">
  <div class="card">
    <div class="card-h">بارهای تحویلی ({{ count($statement['loads']) }})</div>
    <div class="card-b" style="padding:0;overflow-x:auto;max-height:420px;overflow-y:auto">
      <table>
        <tr><th>قبض</th><th>تاریخ</th><th>کالا</th><th>وزن خالص</th><th>ارزش (ریال)</th></tr>
        @foreach($statement['loads'] as $row)
        <tr>
          <td>{{ $row['record']->ticket_no }}</td>
          <td>{{ $row['record']->jdate }}</td>
          <td>{{ $row['record']->product_name }}</td>
          <td class="money">{{ number_format((float)$row['record']->net_weight) }}</td>
          <td class="money">{{ number_format($row['value']) }}</td>
        </tr>
        @endforeach
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-h">واریزی‌ها ({{ $statement['payments']->count() }})</div>
    <div class="card-b" style="padding:0;overflow-x:auto;max-height:420px;overflow-y:auto">
      <table>
        <tr><th>تاریخ</th><th>مبلغ (ریال)</th><th>بانک</th><th>پیگیری</th><th>منبع</th></tr>
        @foreach($statement['payments'] as $pay)
        <tr>
          <td>{{ $pay->jdate }}</td>
          <td class="money">{{ number_format((float)$pay->amount) }}</td>
          <td>{{ $pay->bank_name ?? '—' }}</td>
          <td>{{ $pay->reference_no ?? '—' }}</td>
          <td><span class="badge {{ $pay->source=='sms_auto'?'b-green':'b-gray' }}">{{ \App\Models\FishermanPayment::sourceLabel($pay->source) }}</span></td>
        </tr>
        @endforeach
      </table>
    </div>
  </div>
</div>
@elseif(request('fisherman_id'))
<div class="alert alert-err">صیاد یافت نشد.</div>
@else
<div class="card"><div class="card-b" style="text-align:center;color:var(--muted);padding:40px">یک صیاد انتخاب کنید تا صورتحساب معلق او (ارزش بار تحویلی − واریزی‌ها) نمایش داده شود</div></div>
@endif
@endsection
