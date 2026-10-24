@extends('layouts.app')
@section('title', 'درون‌ریزی صورتحساب بانکی تنخواه')
@section('content')

{{-- (v5.37) هاب درون‌ریزی: فرم آپلود «همیشه فعال» — حتی بدون تنخواه ساخته‌شده.
     گردش کار: ۱) آپلود صورتحساب ← ۲) تعیین ماهیت تراکنش‌ها (عنوان هزینه‌کرد) ← ۳) ثبت هزینه سرجمع --}}

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="font-size:12.5px;line-height:2.2">
    <strong>گردش کار تنخواه:</strong>
    <span class="badge b-blue">۱</span> صورتحساب بانکی خود را همین‌جا آپلود کنید
    <span style="color:var(--muted)">←</span>
    <span class="badge b-blue">۲</span> در صفحه صورتحساب، برای هر تراکنش مشخص کنید مربوط به چه کاری است (عنوان هزینه‌کرد)
    <span style="color:var(--muted)">←</span>
    <span class="badge b-blue">۳</span> پرداخت‌های هم‌موضوع را انتخاب و به‌عنوان «هزینه سرجمع» با ریز اقلام ثبت کنید.
    <br>✅ هر سه قالب گزارش بانک پشتیبانی می‌شود | ضدتکرار دولایه (هش دقیق + مغایرت‌گیری تاریخ+مبلغ+سند/رهگیری) |
    نوع هر تراکنش (پوز/اینترنتی/کارت‌به‌کارت/انتقال/قبض/سود/کارمزد و…) خودکار از شرح استخراج می‌شود
    | 💡 اگر هنوز تنخواهی برایتان ساخته نشده، با اولین آپلود «تنخواه شخصی» شما به‌طور خودکار ساخته می‌شود.
  </div>
</div>

{{-- ═══ فرم آپلود اصلی — همیشه فعال ═══ --}}
<div class="card" style="border:2px solid #2c5282;background:#f8fbff">
  <div class="card-h">📥 آپلود صورتحساب بانکی (CSV / Excel / PDF)</div>
  <div class="card-b">
    <form method="POST" action="{{ route('pettycash.hub.import.store') }}" enctype="multipart/form-data"
          style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
      @csrf
      <div style="flex:2;min-width:220px">
        <label>فایل صورتحساب بانک *</label>
        <input type="file" name="file" accept=".csv,.xls,.xlsx,.pdf,.txt" required>
      </div>
      <div style="flex:1;min-width:180px">
        <label>تنخواه مقصد</label>
        <select name="fund_id">
          @if($funds->count())
            @foreach($funds as $f)
            <option value="{{ $f->id }}">{{ $f->name }} — {{ $f->holder->full_name ?? '' }}</option>
            @endforeach
          @else
            <option value="">— تنخواه شخصی من (ساخت خودکار) —</option>
          @endif
        </select>
        @if(!$funds->count())
        <div style="font-size:10.5px;color:var(--green);margin-top:3px">✓ با اولین آپلود، تنخواه شخصی شما ساخته می‌شود</div>
        @endif
      </div>
      <div style="flex:1;min-width:160px">
        <label>شماره حساب <span style="font-size:10.5px;color:var(--muted)">(اگر فایل نداشت)</span></label>
        <input name="account_no" value="{{ old('account_no') }}" placeholder="مثلاً 354746224" style="direction:ltr;text-align:center">
      </div>
      <button class="btn btn-primary" style="font-size:14px">📥 آپلود و ادامه ←</button>
    </form>
    <div style="font-size:11.5px;color:var(--muted);line-height:2;margin-top:8px">
      پس از آپلود، مستقیم به صفحه «تعیین ماهیت تراکنش‌ها» می‌روید تا مشخص کنید هر پرداخت مربوط به چه کاری بوده است.
    </div>
  </div>
</div>

{{-- دفتر حساب‌های تنخواه‌های موجود (میان‌بر) --}}
@if($funds->count())
<div class="card">
  <div class="card-h">💼 تنخواه‌های شما ({{ $funds->count() }})</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12px">
      <tr><th style="text-align:right">تنخواه</th><th>مانده (ریال)</th><th>حساب‌های تعریف‌شده</th><th></th></tr>
      @foreach($funds as $fund)
      <tr>
        <td style="text-align:right">{{ $fund->name }}<br><span style="font-size:10.5px;color:var(--muted)">{{ $fund->holder->full_name ?? '' }}</span></td>
        <td>{{ number_format((float)$fund->balance) }}</td>
        <td>
          @forelse($accounts->get($fund->id, collect()) as $acc)
          <span class="badge b-blue">{{ $acc->bank_name }} — <span style="direction:ltr">{{ $acc->account_no }}</span></span>
          @empty <span style="color:var(--muted)">—</span>
          @endforelse
        </td>
        <td style="white-space:nowrap">
          <a class="btn btn-sm btn-outline" href="{{ route('pettycash.show', $fund) }}">دفتر تنخواه</a>
          <a class="btn btn-sm btn-outline" href="{{ route('pettycash.report', $fund) }}">📊 گزارش</a>
        </td>
      </tr>
      @endforeach
    </table>
  </div>
</div>
@endif

{{-- درون‌ریزی‌های اخیر — گام بعدی گردش کار برای هرکدام --}}
@if($recent->count())
<div class="card">
  <div class="card-h">🕐 درون‌ریزی‌های اخیر ({{ $recent->count() }}) — روی «تعیین ماهیت تراکنش‌ها» بزنید و ادامه دهید</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12px">
      <tr><th>تنخواه</th><th>فایل</th><th>حساب</th><th>بازه</th><th>تراکنش</th><th>تکراری حذف‌شده</th><th>گام بعدی</th></tr>
      @foreach($recent as $st)
      <tr>
        <td>{{ $st->fund->name ?? '—' }}</td>
        <td style="text-align:right">{{ $st->original_name }}</td>
        <td style="direction:ltr">{{ $st->account_no }}</td>
        <td>{{ $st->from_jdate ?: '—' }} تا {{ $st->to_jdate ?: '—' }}</td>
        <td>{{ number_format($st->rows_count) }}</td>
        <td>{{ (int)$st->dupes_count > 0 ? number_format((int)$st->dupes_count) : '—' }}</td>
        <td style="white-space:nowrap">
          <a class="btn btn-sm btn-primary" href="{{ route('pettycash.statement', [$st->fund_id, $st]) }}">✏️ تعیین ماهیت تراکنش‌ها</a>
          <a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.statement', [$st->fund_id, $st, 'xlsx']) }}">Excel</a>
          <a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.statement', [$st->fund_id, $st, 'pdf']) }}">PDF</a>
        </td>
      </tr>
      @endforeach
    </table>
  </div>
</div>
@endif
@endsection
