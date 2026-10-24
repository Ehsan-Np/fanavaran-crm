@extends('layouts.app')
@section('title', 'گزارش‌های دوره‌ای تنخواه')
@section('content')

{{-- (v5.35) هاب گزارش‌ها: انتخاب تنخواه و دوره + خروجی مستقیم --}}

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="font-size:12.5px;line-height:2.2">
    📊 <strong>گزارش‌های دوره‌ای تنخواه:</strong> تراکنش‌های بانکی هر تنخواه به تفکیک «ماه شمسی دقیق» دسته‌بندی می‌شوند
    (ماهانه / سه‌ماهه / سالانه) با تفکیک کامل انواع تراکنش و سهم هر نوع — قابل مشاهده آنلاین، چاپ، و خروجی PDF/Excel.
  </div>
</div>

@forelse($funds as $fund)
<div class="card">
  <div class="card-h">💼 {{ $fund->name }}
    <span style="font-weight:400;font-size:11.5px;color:var(--muted)">— {{ $fund->holder->full_name ?? '—' }}</span>
  </div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12.5px">
      <tr><th style="text-align:right">دوره گزارش</th><th>مشاهده آنلاین</th><th>خروجی Excel</th><th>خروجی PDF</th></tr>
      @foreach(['month' => '📅 ماهانه', 'quarter' => '🍂 سه‌ماهه (فصلی)', 'year' => '🗓 سالانه'] as $mode => $label)
      <tr>
        <td style="text-align:right">{{ $label }}</td>
        <td><a class="btn btn-sm btn-primary" href="{{ route('pettycash.report', [$fund, 'mode' => $mode]) }}">📊 مشاهده</a></td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.report', [$fund, 'xlsx', 'mode' => $mode]) }}">📊 Excel</a></td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.report', [$fund, 'pdf', 'mode' => $mode]) }}">📄 PDF</a></td>
      </tr>
      @endforeach
    </table>
  </div>
</div>
@empty
<div class="card"><div class="card-b" style="text-align:center;color:var(--muted);padding:30px">تنخواهی برای شما ثبت نشده است.</div></div>
@endforelse
@endsection
