@extends('layouts.app')
@section('title', 'پرونده مشتری: ' . $customer->name)
@section('content')

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:center">
  <a href="{{ route('customers.index') }}" class="btn btn-sm btn-outline">→ فهرست مشتریان</a>
  <span class="badge b-gold" style="font-size:13px">👤 {{ $customer->name }}</span>
  @if($customer->company_name)<span class="badge b-blue">{{ $customer->company_name }}</span>@endif
  @if($customer->mobile)<span class="badge b-gray" style="direction:ltr">{{ $customer->mobile }}</span>@endif
  @if($customer->city)<span class="badge b-gray">{{ $customer->city }}</span>@endif
</div>

{{-- ═══ خلاصه مالی ═══ --}}
<div class="grid g4" style="margin-bottom:18px">
  <div class="stat"><div class="num">{{ $invoices->count() }}</div><div class="lbl">فاکتور</div></div>
  <div class="stat"><div class="num money" style="font-size:18px">{{ \App\Services\Money::rial($totalAmount) }}</div><div class="lbl">جمع فاکتورها (ریال)</div></div>
  <div class="stat"><div class="num money" style="font-size:18px">{{ \App\Services\Money::rial($totalPaid) }}</div><div class="lbl">پیش‌پرداخت‌ها (ریال)</div></div>
  <div class="stat gold"><div class="num money" style="font-size:18px;color:{{ $balance > 0 ? 'var(--red)' : 'var(--green)' }}">{{ \App\Services\Money::rial($balance) }}</div><div class="lbl">مانده حساب (ریال)</div></div>
</div>

{{-- ═══ فاکتورها ═══ --}}
<details class="card" open>
  <summary class="card-h" style="cursor:pointer">🧾 فاکتورها ({{ $invoices->count() }})</summary>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>شماره</th><th>تاریخ</th><th>نوع</th><th>مبلغ نهایی</th><th>پیش‌پرداخت</th><th>مانده</th><th>وضعیت</th><th></th></tr>
      @forelse($invoices as $inv)
      <tr>
        <td><strong>{{ $inv->invoice_no }}</strong></td>
        <td>{{ $inv->jdate }}</td>
        <td>{{ $inv->kind === 'official' ? 'رسمی' : 'معمولی' }}</td>
        <td class="money">{{ \App\Services\Money::rial($inv->grand_total) }}</td>
        <td class="money">{{ \App\Services\Money::rial($inv->prepaid) }}</td>
        <td class="money">{{ \App\Services\Money::rial($inv->balanceDue()) }}</td>
        <td>@if($inv->status === 'void')<span class="badge b-red">باطل</span>@else<span class="badge b-green">معتبر</span>@endif</td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('invoices.show', $inv) }}">مشاهده</a></td>
      </tr>
      @empty
      <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:20px">فاکتوری ندارد</td></tr>
      @endforelse
    </table>
  </div>
</details>

{{-- ═══ صورتجلسه‌های حمل ═══ --}}
<details class="card">
  <summary class="card-h" style="cursor:pointer">🚚 صورتجلسه‌های حمل ({{ $shipments->count() }})</summary>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>شماره</th><th>تاریخ حمل</th><th>کالا</th><th>وزن خالص</th><th></th></tr>
      @forelse($shipments as $sh)
      <tr>
        <td><strong>{{ $sh->number }}</strong></td>
        <td>{{ $sh->ship_date ? \Morilog\Jalali\Jalalian::fromDateTime($sh->ship_date)->format('Y/m/d') : '—' }}</td>
        <td>{{ $sh->product_name ?: '—' }}</td>
        <td class="money">{{ $sh->weight_kg ? number_format((float)$sh->weight_kg) . ' kg' : '—' }}</td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('shipments.show', $sh) }}">مشاهده</a></td>
      </tr>
      @empty
      <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:20px">صورتجلسه‌ای ندارد</td></tr>
      @endforelse
    </table>
  </div>
</details>

{{-- ═══ گفتگوها ═══ --}}
<details class="card">
  <summary class="card-h" style="cursor:pointer">💬 صندوق گفتگو ({{ $threads->count() }})</summary>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>موضوع</th><th>وضعیت</th><th>پیام‌ها</th><th>آخرین پیام</th><th></th></tr>
      @forelse($threads as $th)
      <tr>
        <td>{{ $th->subject }}</td>
        <td><span class="badge {{ $th->status=='open'?'b-green':'b-gray' }}">{{ $th->status=='open'?'باز':'بسته' }}</span></td>
        <td>{{ $th->messages->count() }}</td>
        <td>{{ $th->last_message_at ? \Morilog\Jalali\Jalalian::fromDateTime($th->last_message_at)->format('Y/m/d H:i') : '—' }}</td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('cthreads.show', $th) }}">مشاهده</a></td>
      </tr>
      @empty
      <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:20px">گفتگویی ندارد</td></tr>
      @endforelse
    </table>
  </div>
</details>

{{-- ═══ اطلاعات تماس ═══ --}}
<div class="card">
  <div class="card-h">📇 اطلاعات کامل</div>
  <div class="card-b" style="font-size:13px;line-height:2.4">
    نام: <strong>{{ $customer->name }}</strong> | شرکت: {{ $customer->company_name ?: '—' }} | موبایل: <span style="direction:ltr;display:inline-block">{{ $customer->mobile ?: '—' }}</span> | تلفن: {{ $customer->phone ?: '—' }}<br>
    شهر: {{ $customer->city ?: '—' }} | نشانی: {{ $customer->address ?: '—' }}<br>
    @if($customer->notes)یادداشت: {{ $customer->notes }}@endif
  </div>
</div>

@endsection
