@extends('layouts.app')
@section('title', 'عیدی و پاداش + حق سنوات — سال ' . $year)
@section('content')

<div class="card">
  <div class="card-b toolbar">
    <form method="GET" class="toolbar">
      <div><label>سال شمسی</label><input name="year" value="{{ $year }}" style="width:100px"></div>
      <button class="btn btn-primary">محاسبه</button>
    </form>
    <a class="btn btn-outline" href="{{ route('eydi.export', ['year' => $year]) }}">⬇ خروجی اکسل</a>
  </div>
  @unless($settings)
  <div class="card-b" style="border-top:1px solid var(--border)">
    <div class="alert alert-err" style="margin:0">⚠ تنظیمات حقوق سال {{ $year }} (حداقل دستمزد) ثبت نشده — <a href="{{ route('payroll.settings', ['year' => $year]) }}">ثبت کنید</a> تا سقف و کف قانونی دقیق شود.</div>
  </div>
  @endunless
</div>

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="font-size:13px;line-height:2.1">
    <strong>📖 مبنای قانونی محاسبه:</strong><br>
    • <strong>عیدی و پاداش</strong> (مصوبه ۱۳۷۰ مجلس): معادل <strong>۶۰ روز مزد</strong> (۲ برابر پایه حقوق ماهانه) با سقف <strong>۹۰ روز حداقل مزد قانونی</strong> (۳ برابر حداقل حقوق ماهانه) — کارکرد کمتر از یک سال به نسبت روزهای کارکرد ÷ ۳۶۵.<br>
    • <strong>حق سنوات</strong> (ماده ۲۴ قانون کار): به ازای هر سال سابقه، <strong>۳۰ روز آخرین مزد</strong> — کارکرد ناقص به نسبت.<br>
    • مبنای مزد: دستمزد روزانه + پایه سنوات ثبت‌شده در پرونده هر پرسنل | روزهای کارکرد: رکوردهای حضور (شامل مرخصی استحقاقی/استعلاجی/ماموریت/استراحت شیفت) و در نبود رکورد کافی، بازه استخدام تا ترک کار.
  </div>
</div>

@php
  $totalEydi = collect($rows)->sum(fn($r) => $r['eydi']['eydi']);
  $totalSev = collect($rows)->sum(fn($r) => $r['severance']['severance']);
@endphp
<div class="grid g3" style="margin-bottom:20px">
  <div class="stat gold"><div class="num" style="font-size:17px">{{ number_format($totalEydi) }}</div><div class="lbl">جمع عیدی قابل پرداخت (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:17px">{{ number_format($totalSev) }}</div><div class="lbl">جمع حق سنوات (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:17px">{{ number_format($totalEydi + $totalSev) }}</div><div class="lbl">جمع کل ({{ count($rows) }} نفر)</div></div>
</div>

<div class="card">
  <div class="card-h">جزئیات محاسبه — سال {{ $year }}</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>پرسنل</th><th>مزد روزانه</th><th>پایه ماهانه</th><th>روز کارکرد</th><th>٪ سال</th><th>عیدی سال کامل</th><th>سقف قانونی</th><th>عیدی قابل پرداخت</th><th>مالیات عیدی (م۹۱)</th><th>خالص عیدی</th><th>حق سنوات</th><th>جمع خالص</th></tr>
      @forelse($rows as $row)
      <tr @if($row['personnel']->status !== 'active') style="background:#fff8f0" @endif>
        <td><strong>{{ $row['personnel']->full_name }}</strong>
          @if($row['personnel']->status !== 'active')<span class="badge b-red">{{ \App\Models\EmploymentRecord::endTypeLabel($row['personnel']->termination_type) }}</span>@endif
        </td>
        <td class="money">{{ number_format($row['eydi']['daily_wage']) }}</td>
        <td class="money">{{ number_format($row['eydi']['monthly_base']) }}</td>
        <td>{{ $row['eydi']['worked_days'] }}</td>
        <td>{{ $row['eydi']['ratio'] }}٪</td>
        <td class="money">{{ number_format($row['eydi']['full_eydi']) }}</td>
        <td class="money" style="color:var(--muted)">{{ number_format($row['eydi']['cap']) }}</td>
        <td class="money"><strong>{{ number_format($row['eydi']['eydi']) }}</strong></td>
        <td class="money" style="color:var(--red)">{{ number_format($row['eydi']['tax'] ?? 0) }}</td>
        <td class="money">{{ number_format($row['eydi']['net_eydi'] ?? $row['eydi']['eydi']) }}</td>
        <td class="money">{{ number_format($row['severance']['severance']) }}</td>
        <td class="money"><strong style="color:var(--navy)">{{ number_format(($row['eydi']['net_eydi'] ?? $row['eydi']['eydi']) + $row['severance']['severance']) }}</strong></td>
      </tr>
      @empty
      <tr><td colspan="10" style="text-align:center;color:var(--muted);padding:30px">پرسنلی یافت نشد</td></tr>
      @endforelse
    </table>
  </div>
</div>
@endsection
