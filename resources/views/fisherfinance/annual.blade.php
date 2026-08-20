@extends('layouts.app')
@section('title', 'گزارش سالانه صیاد')
@section('content')

<div class="card" style="margin-bottom:16px">
  <div class="card-b">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
      <div style="min-width:200px"><label>صیاد *</label>
        <select name="fisherman_id" required>
          <option value="">— انتخاب —</option>
          @foreach($fishermen as $f)<option value="{{ $f->id }}" @selected(($fisherman?->id) == $f->id)>{{ $f->code }} — {{ $f->name }}</option>@endforeach
        </select>
      </div>
      <div style="min-width:100px"><label>سال شمسی</label><input name="year" value="{{ $year }}"></div>
      <button class="btn btn-primary">📊 نمایش گزارش</button>
      @if($fisherman)
        <a class="btn btn-gold" target="_blank" href="{{ route('fisherfinance.settlement.print', ['fisherman' => $fisherman, 'year' => $year]) }}">🖨 تسویه‌حساب چاپی {{ $year }}</a>
        <a class="btn btn-outline" target="_blank" href="{{ route('fisherfinance.settlement.print', $fisherman) }}">🖨 تسویه کل دوره</a>
      @endif
    </form>
  </div>
</div>

@if($fisherman)
@php
  $tW = collect($months)->sum('weight'); $tV = collect($months)->sum('value'); $tP = collect($months)->sum('paid');
  $mNames = [1=>'فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'];
@endphp
<div class="grid g4" style="margin-bottom:16px">
  <div class="stat"><div class="num">{{ number_format($tW) }} کیلوگرم</div><div class="lbl">تناژ سال {{ $year }}</div></div>
  <div class="stat"><div class="num money" style="font-size:17px">{{ \App\Services\Money::rial($tV) }}</div><div class="lbl">ارزش کل (ریال)</div></div>
  <div class="stat"><div class="num money" style="font-size:17px">{{ \App\Services\Money::rial($tP) }}</div><div class="lbl">واریزی‌ها (ریال)</div></div>
  <div class="stat gold"><div class="num money" style="font-size:17px;color:{{ $tV - $tP > 0 ? 'var(--red)' : 'var(--green)' }}">{{ \App\Services\Money::rial($tV - $tP) }}</div><div class="lbl">مانده (بستانکاری صیاد)</div></div>
</div>

<div class="card">
  <div class="card-h">📅 ریز ماهانه {{ $fisherman->name }} — سال {{ $year }}</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>ماه</th><th>تعداد بار</th><th>وزن خالص (کیلوگرم)</th><th>ارزش (ریال)</th><th>واریزی (ریال)</th><th>مانده ماه (ریال)</th></tr>
      @foreach($months as $m => $row)
      <tr @if($row['loads'] == 0 && $row['paid'] == 0) style="color:var(--muted)" @endif>
        <td><strong>{{ $mNames[$m] }}</strong></td>
        <td>{{ $row['loads'] }}</td>
        <td class="money">{{ number_format($row['weight']) }}</td>
        <td class="money">{{ \App\Services\Money::rial($row['value']) }}</td>
        <td class="money">{{ \App\Services\Money::rial($row['paid']) }}</td>
        <td class="money" style="color:{{ $row['value'] - $row['paid'] > 0 ? 'var(--red)' : 'var(--green)' }}">{{ \App\Services\Money::rial($row['value'] - $row['paid']) }}</td>
      </tr>
      @endforeach
      <tr style="background:#eef2f7;font-weight:700">
        <td>جمع سال</td>
        <td>{{ collect($months)->sum('loads') }}</td>
        <td class="money">{{ number_format($tW) }}</td>
        <td class="money">{{ \App\Services\Money::rial($tV) }}</td>
        <td class="money">{{ \App\Services\Money::rial($tP) }}</td>
        <td class="money">{{ \App\Services\Money::rial($tV - $tP) }}</td>
      </tr>
    </table>
  </div>
</div>
@else
<div class="alert" style="background:#eef4ff;border:1px solid #bcd0f7;color:#1e3a5f">یک صیاد را انتخاب کنید تا گزارش تجمیعی سالانه (تناژ، ارزش، واریزی و مانده به تفکیک ۱۲ ماه) نمایش داده شود.</div>
@endif

@endsection
