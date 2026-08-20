@extends('layouts.app')
@section('title', 'صورت‌های مالی — سود و زیان + ترازنامه')
@section('content')

<div class="card" style="margin-bottom:14px">
  <div class="card-b">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
      <div><label>سال شمسی</label><input name="year" value="{{ $year }}" style="width:100px"></div>
      <div><label>از ماه</label><select name="from" style="width:110px">@for($i=1;$i<=12;$i++)<option value="{{ $i }}" @selected($from==$i)>{{ \App\Models\Payslip::monthName($i) }}</option>@endfor</select></div>
      <div><label>تا ماه</label><select name="to" style="width:110px">@for($i=1;$i<=12;$i++)<option value="{{ $i }}" @selected($to==$i)>{{ \App\Models\Payslip::monthName($i) }}</option>@endfor</select></div>
      <button class="btn btn-primary">📊 نمایش</button>
      <button class="btn btn-outline" onclick="window.print();return false">🖨 چاپ</button>
    </form>
  </div>
</div>

<div class="grid g2">
  {{-- ═══ سود و زیان ═══ --}}
  <div class="card">
    <div class="card-h">📈 صورت سود و زیان — {{ \App\Models\Payslip::monthName($from) }} تا {{ \App\Models\Payslip::monthName($to) }} {{ $year }}</div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th colspan="2" style="background:#e6f4ea">درآمدها</th></tr>
        @forelse($income as $a)
        <tr><td>{{ $a->code }} — {{ $a->name }}</td><td class="money">{{ \App\Services\Money::rial($a->net_credit) }}</td></tr>
        @empty
        <tr><td colspan="2" style="color:var(--muted);text-align:center">درآمدی ثبت نشده</td></tr>
        @endforelse
        <tr style="background:#f0fdf4;font-weight:700"><td>جمع درآمد</td><td class="money">{{ \App\Services\Money::rial($totalIncome) }}</td></tr>

        <tr><th colspan="2" style="background:#fde8e8">هزینه‌ها</th></tr>
        @forelse($expense as $a)
        <tr><td>{{ $a->code }} — {{ $a->name }}</td><td class="money">{{ \App\Services\Money::rial($a->net_debit) }}</td></tr>
        @empty
        <tr><td colspan="2" style="color:var(--muted);text-align:center">هزینه‌ای ثبت نشده</td></tr>
        @endforelse
        <tr style="background:#fff5f5;font-weight:700"><td>جمع هزینه</td><td class="money">{{ \App\Services\Money::rial($totalExpense) }}</td></tr>

        <tr style="background:{{ $netProfit >= 0 ? '#e6f4ea' : '#fde8e8' }};font-weight:800;font-size:14px">
          <td>{{ $netProfit >= 0 ? '✅ سود خالص دوره' : '⚠ زیان خالص دوره' }}</td>
          <td class="money">{{ \App\Services\Money::rial(abs($netProfit)) }} ریال</td>
        </tr>
      </table>
    </div>
  </div>

  {{-- ═══ ترازنامه ═══ --}}
  <div class="card">
    <div class="card-h">⚖ ترازنامه — تجمعی تا پایان {{ \App\Models\Payslip::monthName($to) }} {{ $year }}</div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th colspan="2" style="background:#e8f0fb">دارایی‌ها</th></tr>
        @foreach($assets as $a)
        <tr><td>{{ $a->code }} — {{ $a->name }}</td><td class="money">{{ \App\Services\Money::rial($a->net_debit) }}</td></tr>
        @endforeach
        <tr style="background:#eef4ff;font-weight:700"><td>جمع دارایی‌ها</td><td class="money">{{ \App\Services\Money::rial($totalAssets) }}</td></tr>

        <tr><th colspan="2" style="background:#fde8e8">بدهی‌ها</th></tr>
        @foreach($liabilities as $a)
        <tr><td>{{ $a->code }} — {{ $a->name }}</td><td class="money">{{ \App\Services\Money::rial($a->net_credit) }}</td></tr>
        @endforeach
        <tr style="font-weight:700"><td>جمع بدهی‌ها</td><td class="money">{{ \App\Services\Money::rial($totalLiab) }}</td></tr>

        <tr><th colspan="2" style="background:#faf3d9">حقوق صاحبان سهام</th></tr>
        @foreach($equity as $a)
        <tr><td>{{ $a->code }} — {{ $a->name }}</td><td class="money">{{ \App\Services\Money::rial($a->net_credit) }}</td></tr>
        @endforeach
        <tr><td>سود (زیان) انباشته دوره</td><td class="money">{{ \App\Services\Money::rial($retained) }}</td></tr>
        <tr style="font-weight:700"><td>جمع حقوق صاحبان سهام</td><td class="money">{{ \App\Services\Money::rial($totalEquity) }}</td></tr>

        @php $diff = round($totalAssets - ($totalLiab + $totalEquity)); @endphp
        <tr style="background:{{ abs($diff) < 2 ? '#e6f4ea' : '#fde8e8' }};font-weight:800">
          <td>{{ abs($diff) < 2 ? '✅ تراز است (دارایی = بدهی + سرمایه)' : '⚠ اختلاف تراز: ' . \App\Services\Money::rial(abs($diff)) }}</td>
          <td class="money">{{ \App\Services\Money::rial($totalLiab + $totalEquity) }}</td>
        </tr>
      </table>
    </div>
  </div>
</div>
@endsection
