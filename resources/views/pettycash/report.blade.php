@extends('layouts.app')
@section('title', 'گزارش دوره‌ای تنخواه — ' . $fund->name)
@section('content')

{{-- (v5.31) گزارش دوره‌ای تنخواه: ماهانه / فصلی / سالانه
     ماه شمسی هر تراکنش مستقیم از jdate استخراج می‌شود (بدون خطای تبدیل تقویم) --}}

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;font-size:13px">
    <b>📊 گزارش مالی تنخواه «{{ $fund->name }}»</b>
    <span>تنخواه‌دار: {{ $fund->holder->full_name ?? '—' }}</span>
    <div style="display:flex;gap:6px;margin-right:auto">
      <a href="{{ route('pettycash.report', [$fund, 'mode' => 'month']) }}" class="btn btn-sm {{ $mode === 'month' ? 'btn-primary' : 'btn-outline' }}">📅 ماهانه</a>
      <a href="{{ route('pettycash.report', [$fund, 'mode' => 'quarter']) }}" class="btn btn-sm {{ $mode === 'quarter' ? 'btn-primary' : 'btn-outline' }}">🍂 سه‌ماهه (فصلی)</a>
      <a href="{{ route('pettycash.report', [$fund, 'mode' => 'year']) }}" class="btn btn-sm {{ $mode === 'year' ? 'btn-primary' : 'btn-outline' }}">🗓 سالانه</a>
      <a href="{{ route('pettycash.show', $fund) }}" class="btn btn-sm btn-outline">↩ بازگشت</a>
      <button class="btn btn-sm btn-gold" onclick="window.print()">🖨 چاپ گزارش</button>
      <a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.report', [$fund, 'xlsx', 'mode' => $mode]) }}">📊 Excel</a>
      <a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.report', [$fund, 'pdf', 'mode' => $mode]) }}">📄 PDF</a>
    </div>
  </div>
</div>

@forelse($buckets as $key => $b)
<div class="card">
  <div class="card-h" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
    📆 {{ $b['label'] }}
    <span class="badge b-blue">{{ number_format($b['count']) }} تراکنش</span>
    <span style="font-weight:400;font-size:12px;margin-right:auto">
      📥 واریز: <b style="color:var(--green)">{{ number_format($b['deposit']) }}</b> |
      📤 برداشت: <b style="color:var(--red)">{{ number_format($b['withdrawal']) }}</b> ریال
      @if(isset($expBuckets[$key])) | 🧾 هزینه ثبت‌شده دفتر تنخواه: <b>{{ number_format($expBuckets[$key]) }}</b> ریال @endif
    </span>
  </div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12px">
      <tr><th style="text-align:right">نوع تراکنش</th><th>تعداد</th><th>واریز (ریال)</th><th>برداشت (ریال)</th><th>سهم از برداشت‌ها</th></tr>
      @foreach(collect($b['kinds'])->sortByDesc('withdrawal') as $kind => $s)
      <tr>
        <td style="text-align:right">{{ \App\Services\BankTxnClassifier::label($kind) }}</td>
        <td>{{ number_format($s['count']) }}</td>
        <td style="color:var(--green)">{{ $s['deposit'] ? number_format($s['deposit']) : '—' }}</td>
        <td style="color:var(--red)">{{ $s['withdrawal'] ? number_format($s['withdrawal']) : '—' }}</td>
        <td>
          @php $pct = $b['withdrawal'] > 0 ? round($s['withdrawal'] * 100 / $b['withdrawal']) : 0; @endphp
          @if($s['withdrawal'] > 0)
          <div style="display:flex;align-items:center;gap:6px">
            <div style="flex:1;background:#eef2f7;border-radius:4px;height:10px;overflow:hidden"><div style="width:{{ $pct }}%;background:var(--navy);height:100%"></div></div>
            <span style="font-size:11px;width:34px">{{ $pct }}٪</span>
          </div>
          @else — @endif
        </td>
      </tr>
      @endforeach
    </table>
  </div>
</div>
@empty
<div class="card"><div class="card-b" style="text-align:center;color:var(--muted);padding:40px">
  هنوز صورتحساب بانکی برای این تنخواه درون‌ریزی نشده است.<br>
  از صفحه تنخواه، فایل اکسل/CSV بانک را با دکمه «📥 درون‌ریزی صورتحساب بانکی» بارگذاری کنید.
</div></div>
@endforelse

@endsection
