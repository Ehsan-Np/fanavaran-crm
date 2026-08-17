@extends('layouts.app')
@section('title', 'فیش‌های حقوقی من')
@section('content')

<div class="card">
  <div class="card-h">💰 فیش‌های حقوقی من</div>
  <div class="card-b" style="padding:0">
    <table>
      <tr><th>دوره</th><th>کارکرد</th><th>جمع مزایا</th><th>جمع کسورات</th><th>خالص پرداختی</th><th>وضعیت</th><th></th></tr>
      @forelse($slips as $s)
      <tr>
        <td><strong>{{ \App\Models\Payslip::monthName($s->month) }} {{ $s->year }}</strong></td>
        <td>{{ $s->work_days }} روز</td>
        <td class="money">{{ number_format($s->total_earnings) }}</td>
        <td class="money">{{ number_format($s->total_deductions) }}</td>
        <td class="money"><strong>{{ number_format($s->net_pay) }}</strong></td>
        <td>{!! $s->physical_signed ? '<span class="badge b-green">امضا شده</span>' : '<span class="badge b-gray">—</span>' !!}</td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('my.payslips.print', $s) }}" target="_blank">🖨 فیش کامل</a></td>
      </tr>
      @empty
      <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:26px">فیشی برای شما صادر نشده است.</td></tr>
      @endforelse
    </table>
  </div>
</div>
@endsection
