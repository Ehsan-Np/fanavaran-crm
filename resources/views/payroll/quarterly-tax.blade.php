@extends('layouts.app')
@section('title', 'گزارش‌های مالیاتی فصلی — ماده ۱۶۹ و ارزش افزوده')
@section('content')

<div class="card">
  <div class="card-b toolbar">
    <form method="GET" class="toolbar" style="flex:1">
      <div><label>سال</label><input name="year" type="number" value="{{ $year }}" style="width:110px"></div>
      <div><label>فصل</label>
        <select name="quarter" style="width:150px">
          <option value="1" @selected($quarter==1)>بهار (۱-۳)</option>
          <option value="2" @selected($quarter==2)>تابستان (۴-۶)</option>
          <option value="3" @selected($quarter==3)>پاییز (۷-۹)</option>
          <option value="4" @selected($quarter==4)>زمستان (۱۰-۱۲)</option>
        </select>
      </div>
      <button class="btn btn-primary">نمایش</button>
    </form>
    <a class="btn btn-gold" href="{{ route('payroll.legal.quarterly-excel', ['year' => $year, 'quarter' => $quarter]) }}">⬇ اکسل صورت معاملات فصلی (م۱۶۹)</a>
  </div>
</div>

<div style="background:#eef4fb;border:1px solid #bfdbfe;border-radius:10px;padding:12px 16px;font-size:12.5px;line-height:2.2;margin-bottom:16px">
  ⚖ <strong>ماده ۱۶۹ ق.م.م:</strong> اشخاص حقوقی مکلف‌اند فهرست معاملات (خرید/فروش) هر فصل را حداکثر تا ۴۵ روز پس از پایان فصل در سامانه صورت معاملات فصلی ارسال کنند.
  خروجی اکسل این صفحه با ستون‌های قالب رسمی «فروش» تولید می‌شود.
  <strong>ارزش افزوده:</strong> جمع‌بندی پایین صفحه، مبنای تکمیل اظهارنامه فصلی مالیات بر ارزش افزوده است.
</div>

{{-- ═══ تجمیع VAT فصل ═══ --}}
<div class="grid g4" style="margin-bottom:16px">
  <div class="stat gold"><div class="num" style="font-size:15px">{{ \App\Services\Money::rial($vat['taxable_sales']) }}</div><div class="lbl">فروش مشمول ارزش افزوده (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:15px">{{ \App\Services\Money::rial($vat['exempt_sales']) }}</div><div class="lbl">فروش معاف (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:15px">{{ \App\Services\Money::rial($vat['output_vat']) }}</div><div class="lbl">مالیات و عوارض دریافتی (ریال)</div></div>
  <div class="stat"><div class="num">{{ $vat['invoice_count'] }}</div><div class="lbl">تعداد فاکتور فصل</div></div>
</div>

{{-- ═══ تفکیک طرف حساب (م۱۶۹) ═══ --}}
<div class="card">
  <div class="card-h">📋 معاملات فروش به تفکیک طرف حساب — فصل {{ $quarter }} سال {{ $year }} ({{ $byBuyer->count() }} طرف حساب)</div>
  <div class="card-b" style="padding:0">
    <table>
      <tr><th>#</th><th>خریدار</th><th>نوع</th><th>کد/شناسه ملی</th><th>شماره اقتصادی</th><th>تعداد فاکتور</th><th>مبلغ پس از تخفیف</th><th>ارزش افزوده</th><th>جمع کل (ریال)</th></tr>
      @forelse($byBuyer as $i => $b)
      <tr>
        <td>{{ $i + 1 }}</td>
        <td><strong>{{ $b['buyer_name'] }}</strong></td>
        <td><span class="badge {{ $b['buyer_tob'] == 2 ? 'b-blue' : 'b-gray' }}">{{ $b['buyer_tob'] == 2 ? 'حقوقی' : 'حقیقی' }}</span></td>
        <td class="money">{{ $b['buyer_id'] ?: '—' }}</td>
        <td class="money">{{ $b['economic_code'] ?: '—' }}</td>
        <td>{{ $b['count'] }}</td>
        <td class="money">{{ \App\Services\Money::rial($b['sum_after_discount']) }}</td>
        <td class="money">{{ \App\Services\Money::rial($b['sum_vat']) }}</td>
        <td class="money"><strong>{{ \App\Services\Money::rial($b['sum_total']) }}</strong></td>
      </tr>
      @empty
      <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:28px">در این فصل فاکتوری ثبت نشده است.</td></tr>
      @endforelse
      @if($byBuyer->count())
      <tr style="background:#eef2f7;font-weight:800">
        <td colspan="5">جمع کل فصل</td>
        <td>{{ $byBuyer->sum('count') }}</td>
        <td class="money">{{ \App\Services\Money::rial($byBuyer->sum('sum_after_discount')) }}</td>
        <td class="money">{{ \App\Services\Money::rial($byBuyer->sum('sum_vat')) }}</td>
        <td class="money">{{ \App\Services\Money::rial($byBuyer->sum('sum_total')) }}</td>
      </tr>
      @endif
    </table>
  </div>
</div>
@endsection
