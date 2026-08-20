@extends('layouts.app')
@section('title', 'گزارش ماهانه بستانکاری صیادان')
@section('content')

<div class="card">
  <div class="card-b toolbar">
    <form method="GET" class="toolbar">
      <div><label>سال شمسی</label><input name="year" value="{{ $year }}" style="width:100px"></div>
      <div><label>ماه</label>
        <select name="month" style="width:130px">
          @for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($month==$m)>{{ \App\Models\Payslip::monthName($m) }}</option>@endfor
        </select>
      </div>
      <button class="btn btn-primary">نمایش گزارش</button>
    </form>
  </div>
</div>

@php $totalBalance = collect($report)->sum('balance'); @endphp
<div class="grid g3" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ count($report) }}</div><div class="lbl">صیاد دارای گردش مالی</div></div>
  <div class="stat"><div class="num" style="font-size:18px">{{ number_format(collect($report)->sum('month_paid')) }}</div><div class="lbl">واریزی {{ \App\Models\Payslip::monthName($month) }} (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:18px;color:{{ $totalBalance > 0 ? 'var(--red)' : 'var(--green)' }}">{{ number_format(abs($totalBalance)) }}</div><div class="lbl">جمع مانده بستانکاری کل (ریال)</div></div>
</div>

<div class="grid g2" style="grid-template-columns: 1fr 360px">
  <div class="card">
    <div class="card-h">بستانکاری صیادان — {{ \App\Models\Payslip::monthName($month) }} {{ $year }}</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>صیاد</th><th>بار این ماه (کیلوگرم)</th><th>واریزی این ماه</th><th>ارزش کل بار</th><th>جمع واریزی کل</th><th>مانده بستانکاری</th></tr>
        @forelse($report as $row)
        <tr @if($row['balance'] > 0) style="background:#fffbf0" @endif>
          <td><a href="{{ route('fisherfinance.statement', ['fisherman_id' => $row['fisherman']->id]) }}" style="color:var(--navy);font-weight:700">{{ $row['fisherman']->name }}</a></td>
          <td class="money">{{ number_format($row['month_weight']) }}</td>
          <td class="money">{{ number_format($row['month_paid']) }}</td>
          <td class="money">{{ number_format($row['total_value']) }}</td>
          <td class="money">{{ number_format($row['total_paid']) }}</td>
          <td class="money">
            <strong style="color:{{ $row['balance'] > 0 ? 'var(--red)' : 'var(--green)' }}">{{ number_format(abs($row['balance'])) }}</strong>
            {{ $row['balance'] > 0 ? '(بستانکار)' : ($row['balance'] < 0 ? '(پیش‌پرداخت)' : '✓') }}
          </td>
        </tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:30px">گردش مالی برای این ماه ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>

  <div class="card" style="align-self:flex-start">
    <div class="card-h">📨 ارسال گزارش به مدیران</div>
    <div class="card-b">
      <form method="POST" action="{{ route('fisherfinance.monthly.send') }}">
        @csrf
        <input type="hidden" name="year" value="{{ $year }}"><input type="hidden" name="month" value="{{ $month }}">
        <div style="display:grid;gap:10px">
          <div><label>گیرندگان گزارش</label>
            <div style="max-height:190px;overflow-y:auto;border:1px solid var(--border);border-radius:6px;padding:8px">
              @foreach($personnel as $p)
              <label style="display:flex;gap:7px;align-items:center;padding:3px;margin:0;font-weight:400;cursor:pointer;font-size:13px">
                <input type="checkbox" name="personnel_ids[]" value="{{ $p->id }}" style="width:auto"> {{ $p->full_name }}
              </label>
              @endforeach
            </div>
          </div>
          <div><label>کانال‌ها</label>
            <div style="display:flex;gap:10px;flex-wrap:wrap;padding:8px;background:#f8fafc;border-radius:6px;font-size:12px">
              <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="kavenegar" checked style="width:auto">پیامک</label>
              <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="bale" style="width:auto">بله</label>
              <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="telegram" style="width:auto">تلگرام</label>
              <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="rubika" style="width:auto">روبیکا</label>
            </div>
          </div>
          <button class="btn btn-gold">ارسال گزارش بستانکاری</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
