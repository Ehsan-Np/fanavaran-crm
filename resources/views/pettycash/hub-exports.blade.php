@extends('layouts.app')
@section('title', 'خروجی PDF / Excel تنخواه')
@section('content')

{{-- (v5.35) مرکز خروجی‌ها: همه خروجی‌های PDF/Excel بخش تنخواه در یک صفحه --}}

<div class="card" style="background:#fffdf5;border:2px solid var(--accent)">
  <div class="card-b" style="font-size:12.5px;line-height:2.2">
    📤 <strong>مرکز خروجی تنخواه:</strong> از همه بخش‌ها خروجی رسمی بگیرید —
    فهرست تنخواه‌ها، دفتر هزینه‌ها و شارژها، صورتحساب‌های بانکی (با تفکیک نوع تراکنش)، ریز اقلام هزینه‌های سرجمع و گزارش‌های دوره‌ای.
    Excel با قالب راست‌چین و ستون‌های عددی هزارگان | PDF با فونت فارسی XB Riyaz آماده چاپ و بایگانی.
  </div>
</div>

@if($isFinance)
<div class="card">
  <div class="card-h">🗂 فهرست همه تنخواه‌ها (اطلاعات کلان: سقف/مانده/شارژ/هزینه)</div>
  <div class="card-b" style="display:flex;gap:8px">
    <a class="btn btn-outline" href="{{ route('pettycash.export.funds', 'xlsx') }}">📊 خروجی Excel</a>
    <a class="btn btn-outline" href="{{ route('pettycash.export.funds', 'pdf') }}">📄 خروجی PDF</a>
  </div>
</div>
@endif

<div class="card">
  <div class="card-h">📒 دفتر تنخواه‌ها (هزینه‌ها + شارژها + صورت وضعیت چاپی)</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12.5px">
      <tr><th style="text-align:right">تنخواه</th><th>مانده (ریال)</th><th>Excel</th><th>PDF</th><th>فرم رسمی چاپی</th></tr>
      @forelse($funds as $f)
      <tr>
        <td style="text-align:right">{{ $f->name }} <span style="font-size:10.5px;color:var(--muted)">— {{ $f->holder->full_name ?? '' }}</span></td>
        <td>{{ number_format((float)$f->balance) }}</td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.fund', [$f, 'xlsx']) }}">📊 Excel</a></td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.fund', [$f, 'pdf']) }}">📄 PDF</a></td>
        <td style="white-space:nowrap">
          <a class="btn btn-sm btn-outline" href="{{ route('pettycash.print', $f) }}" target="_blank">🖨 صورت وضعیت</a>
          {{-- (v5.46) خروجی استاندارد حسابداری --}}
          <a class="btn btn-sm btn-gold" href="{{ route('pettycash.export-accounting', $f) }}" title="اکسل سند دوبل (کد حساب/بدهکار/بستانکار) قابل ورود به نرم‌افزار حسابداری">📒 حسابداری</a>
        </td>
      </tr>
      @empty
      <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px">تنخواهی ثبت نشده</td></tr>
      @endforelse
    </table>
  </div>
</div>

<div class="card">
  <div class="card-h">🏦 صورتحساب‌های بانکی درون‌ریزی‌شده ({{ $statements->count() }})</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12.5px">
      <tr><th style="text-align:right">صورتحساب</th><th>تنخواه</th><th>تراکنش</th><th>Excel</th><th>PDF</th></tr>
      @forelse($statements as $st)
      <tr>
        <td style="text-align:right">{{ $st->bank_name }} — <span style="direction:ltr">{{ $st->account_no }}</span>
          <br><span style="font-size:10.5px;color:var(--muted)">{{ $st->original_name }} | {{ $st->from_jdate ?: '—' }} تا {{ $st->to_jdate ?: '—' }}</span></td>
        <td>{{ $st->fund->name ?? '—' }}</td>
        <td>{{ number_format($st->rows_count) }}</td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.statement', [$st->fund_id, $st, 'xlsx']) }}">📊 Excel</a></td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.statement', [$st->fund_id, $st, 'pdf']) }}">📄 PDF</a></td>
      </tr>
      @empty
      <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px">صورتحسابی درون‌ریزی نشده</td></tr>
      @endforelse
    </table>
  </div>
</div>

<div class="card">
  <div class="card-h">🧾 ریز اقلام هزینه‌های سرجمع ({{ $groupedExpenses->count() }})</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12.5px">
      <tr><th style="text-align:right">هزینه سرجمع</th><th>تنخواه</th><th>اقلام</th><th>مبلغ (ریال)</th><th>Excel</th><th>PDF</th><th>چاپ</th></tr>
      @forelse($groupedExpenses as $e)
      <tr>
        <td style="text-align:right">{{ $e->title }} <span style="font-size:10.5px;color:var(--muted)">— {{ $e->jdate }}</span></td>
        <td>{{ $e->fund->name ?? '—' }}</td>
        <td>{{ $e->items_count }}</td>
        <td>{{ number_format((float)$e->amount) }}</td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('pettycash.expenses.items-export', [$e, 'xlsx']) }}">📊 Excel</a></td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('pettycash.expenses.items-export', [$e, 'pdf']) }}">📄 PDF</a></td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('pettycash.expenses.items-print', $e) }}" target="_blank">🖨</a></td>
      </tr>
      @empty
      <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:24px">هزینه سرجمعی ثبت نشده</td></tr>
      @endforelse
    </table>
  </div>
</div>

<div class="card">
  <div class="card-h">📆 گزارش‌های دوره‌ای (ماهانه / فصلی / سالانه)</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12.5px">
      <tr><th style="text-align:right">تنخواه</th><th>ماهانه</th><th>فصلی</th><th>سالانه</th></tr>
      @foreach($funds as $f)
      <tr>
        <td style="text-align:right">{{ $f->name }}</td>
        @foreach(['month','quarter','year'] as $mode)
        <td style="white-space:nowrap">
          <a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.report', [$f, 'xlsx', 'mode' => $mode]) }}">Excel</a>
          <a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.report', [$f, 'pdf', 'mode' => $mode]) }}">PDF</a>
        </td>
        @endforeach
      </tr>
      @endforeach
    </table>
  </div>
</div>
@endsection
