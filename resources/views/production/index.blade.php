@extends('layouts.app')
@section('title', 'تولید کارخانه — بچ‌ها و راندمان')
@section('content')

<div class="grid g4" style="margin-bottom:12px">
  <div class="stat gold"><div class="num">{{ $stats['open'] }}</div><div class="lbl">بچ در جریان</div></div>
  <div class="stat"><div class="num">{{ number_format($stats['total_fish'] / 1000, 1) }} تن</div><div class="lbl">ماهی مصرفی (بچ‌های بسته)</div></div>
  <div class="stat"><div class="num">{{ number_format($stats['total_meal'] / 1000, 1) }} تن</div><div class="lbl">پودر تولیدی</div></div>
  <div class="stat"><div class="num" style="color:var(--green)">{{ $stats['avg_yield'] }}٪</div><div class="lbl">راندمان میانگین پودر (Yield)</div></div>
</div>
<div class="grid g2" style="margin-bottom:16px">
  <div class="stat"><div class="num">{{ number_format($stats['total_oil'] / 1000, 1) }} تن</div><div class="lbl">روغن تولیدی</div></div>
  <div class="stat"><div class="num money" style="font-size:17px">{{ $stats['avg_cost'] ? \App\Services\Money::rial($stats['avg_cost']) : '—' }}</div><div class="lbl">بهای تمام‌شده میانگین هر کیلو پودر (ریال)</div></div>
</div>

<div class="card">
  <div class="card-h" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    <form method="POST" action="{{ route('production.store') }}" style="display:inline">@csrf
      <button class="btn btn-gold">🏭 شروع بچ تولید جدید</button>
    </form>
    <form method="GET" style="display:inline-flex;gap:6px;margin-inline-start:auto">
      <input name="search" value="{{ request('search') }}" placeholder="شماره بچ..." style="width:140px">
      <select name="status" style="width:120px"><option value="">همه</option>
        <option value="open" @selected(request('status')=='open')>در جریان</option>
        <option value="closed" @selected(request('status')=='closed')>بسته</option>
      </select>
      <button class="btn btn-sm btn-primary">فیلتر</button>
    </form>
  </div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>شماره بچ</th><th>تاریخ</th><th>ماهی ورودی (کیلوگرم)</th><th>پودر (کیلوگرم)</th><th>روغن (کیلوگرم)</th><th>راندمان</th><th>بهای تمام‌شده</th><th>QC</th><th>وضعیت</th><th></th></tr>
      @forelse($batches as $b)
      <tr>
        <td><a href="{{ route('production.show', $b) }}" style="color:var(--navy);font-weight:700">{{ $b->batch_no }}</a></td>
        <td>{{ $b->jdate }}</td>
        <td class="money">{{ number_format((float)$b->fish_input_kg) }}</td>
        <td class="money">{{ number_format($b->mealKg()) }}</td>
        <td class="money">{{ number_format($b->oilKg()) }}</td>
        <td>@if($b->mealYield() !== null)<span class="badge {{ $b->mealYield() >= 20 ? 'b-green' : 'b-gold' }}">{{ $b->mealYield() }}٪</span>@else — @endif</td>
        <td class="money">{{ $b->totalCost() > 0 ? \App\Services\Money::rial($b->totalCost()) : '—' }}</td>
        <td>@php $qc = $b->latestQc(); @endphp @if($qc && $qc->grade)<span class="badge {{ $qc->grade=='A'?'b-green':($qc->grade=='B'?'b-gold':'b-red') }}">درجه {{ $qc->grade }}@if($qc->protein_pct) — پ{{ $qc->protein_pct+0 }}٪@endif</span>@else<span class="badge b-gray">بدون آزمایش</span>@endif</td>
        <td><span class="badge {{ $b->status=='open'?'b-gold':'b-green' }}">{{ $b->statusLabel() }}</span></td>
        <td style="white-space:nowrap">
          <a class="btn btn-sm btn-gold" href="{{ route('production.show', $b) }}">پرونده</a>
          <a class="btn btn-sm btn-outline" href="{{ route('production.label', $b) }}" target="_blank" title="برچسب QR کیسه">🏷</a>
        </td>
      </tr>
      @empty
      <tr><td colspan="10" style="text-align:center;color:var(--muted);padding:30px">هنوز بچی ثبت نشده — با دکمه بالا اولین بچ را شروع کنید.</td></tr>
      @endforelse
    </table>
  </div>
  <div style="padding:10px">{{ $batches->links() }}</div>
</div>
@endsection
