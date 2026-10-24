@extends('layouts.app')
@section('title', 'ریز اقلام هزینه — ' . $expense->title)
@section('content')

{{-- 🧾 (v5.44) مشاهده و ویرایش دقیق ریز اقلام هزینه:
     ویرایش درجای شرح/مبلغ/تاریخ هر قلم + افزودن قلم دستی + حذف قلم (با آزادسازی تراکنش بانکی)
     — هر تغییر، جمع هزینه را بازمحاسبه و هزینه تاییدشده را به صف بازبینی برمی‌گرداند --}}

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;font-size:12.5px">
    <span style="font-size:15px;font-weight:800;color:var(--navy)">🧾 ریز اقلام هزینه #{{ $expense->id }} — {{ $expense->title }}</span>
    <span class="badge {{ $expense->review_status=='approved'?'b-green':($expense->review_status=='rejected'?'b-red':'b-gold') }}">{{ \App\Models\PettyCashExpense::statusLabel($expense->review_status) }}</span>
    @if($expense->category)<span>🏷 {{ $expense->category }}</span>@endif
    <span>💼 {{ $fund->name }} — {{ $fund->holder->full_name ?? '' }}</span>
    <span style="margin-right:auto"></span>
    <a class="btn btn-sm btn-outline" href="{{ route('pettycash.show', $fund) }}">↩ دفتر هزینه‌ها</a>
    <a class="btn btn-sm btn-gold" href="{{ route('pettycash.expenses.items-print', $expense) }}" target="_blank">🖨 چاپ ریز اقلام</a>
    <a class="btn btn-sm btn-outline" href="{{ route('pettycash.expenses.items-export', [$expense, 'xlsx']) }}">📊 Excel</a>
    <a class="btn btn-sm btn-outline" href="{{ route('pettycash.expenses.items-export', [$expense, 'pdf']) }}">📄 PDF</a>
  </div>
</div>

<div class="grid g3" style="margin-bottom:14px">
  <div class="stat gold"><div class="num" style="font-size:16px">{{ number_format((float)$expense->amount) }}</div><div class="lbl">جمع هزینه (ریال) — {{ \App\Services\Money::rialWords($expense->amount) }}</div></div>
  <div class="stat"><div class="num">{{ number_format($expense->items->count()) }}</div><div class="lbl">تعداد اقلام ({{ $expense->items->whereNotNull('txn_id')->count() }} بانکی + {{ $expense->items->whereNull('txn_id')->count() }} دستی)</div></div>
  <div class="stat"><div class="num" style="font-size:16px;color:{{ $itemsSum === (int)$expense->amount ? 'var(--green)' : 'var(--red)' }}">{{ $itemsSum === (int)$expense->amount ? '✓ تراز' : number_format(abs($itemsSum - (int)$expense->amount)) }}</div><div class="lbl">{{ $itemsSum === (int)$expense->amount ? 'جمع اقلام = مبلغ هزینه' : '⚠ اختلاف جمع اقلام با مبلغ هزینه' }}</div></div>
</div>

@if(!$canEdit)
<div class="card" style="border-color:#b45309;background:#fffbeb">
  <div class="card-b" style="font-size:12.5px">
    @if($expense->period_id)
      🔒 این هزینه عضو <b>دوره بسته‌شده «{{ $expense->period->period_label ?? '' }}»</b> است — برای هرگونه تغییر، ابتدا دوره را از «بستن دوره» بازگشایی کنید (فقط حسابداری).
    @else
      🔒 این هزینه {{ $expense->review_status === 'approved' ? 'تایید شده' : 'بررسی شده' }} است — ویرایش اقلام فقط توسط حسابداری ممکن است (ویرایش حسابداری، هزینه را به صف بازبینی مجدد برمی‌گرداند).
    @endif
  </div>
</div>
@endif

{{-- جدول اقلام با ویرایش درجا --}}
<div class="card">
  <div class="card-h">اقلام ({{ $expense->items->count() }}) {{ $canEdit ? '— شرح/مبلغ/تاریخ هر قلم را ویرایش و 💾 بزنید' : '' }}</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12px">
      <tr><th>#</th><th>تاریخ شمسی</th><th>زمان</th><th>شرح قلم</th><th>مبلغ (ریال)</th><th>منبع</th>@if($canEdit)<th>اقدام</th>@endif</tr>
      @forelse($expense->items as $i => $item)
      <tr>
        <td>{{ $i + 1 }}</td>
        <td style="min-width:110px">
          @if($canEdit)
            <input name="jdate" value="{{ $item->jdate }}" form="itF{{ $item->id }}" required style="direction:ltr;text-align:center;font-size:11.5px;width:100px">
          @else {{ $item->jdate }} @endif
        </td>
        <td style="direction:ltr">{{ $item->time ?: '—' }}</td>
        <td style="min-width:240px;text-align:right">
          @if($canEdit)
            <input name="description" value="{{ $item->description }}" form="itF{{ $item->id }}" required style="font-size:11.5px;width:100%">
          @else {{ $item->description }} @endif
        </td>
        <td style="min-width:130px">
          @if($canEdit)
            <input name="amount" type="number" min="1" value="{{ (int)$item->amount }}" form="itF{{ $item->id }}" required style="direction:ltr;text-align:center;font-size:11.5px;width:120px;font-weight:700">
          @else <b>{{ number_format((float)$item->amount) }}</b> @endif
        </td>
        <td style="white-space:nowrap">
          @if($item->txn_id)
            <span class="badge b-blue" title="{{ $item->txn?->statement ? 'حساب ' . $item->txn->statement->account_no . ($item->txn->statement->bank_name ? ' — ' . $item->txn->statement->bank_name : '') : '' }}">🏦 تراکنش بانکی #{{ $item->txn_id }}</span>
            @if($item->txn?->serial)<br><span style="font-size:10px;color:var(--muted)">رهگیری: {{ $item->txn->serial }}</span>@endif
          @else
            <span class="badge b-gold">✋ قلم دستی</span>
          @endif
        </td>
        @if($canEdit)
        <td style="white-space:nowrap">
          <button class="btn btn-sm btn-gold" form="itF{{ $item->id }}" title="ذخیره ویرایش این قلم — جمع هزینه بازمحاسبه می‌شود">💾</button>
          <button class="btn btn-sm btn-danger" form="delItF{{ $item->id }}"
                  onclick="return confirm('این قلم «{{ mb_substr($item->description, 0, 40) }}» حذف شود؟{{ $item->txn_id ? ' تراکنش بانکی متصل آزاد و دوباره قابل تخصیص می‌شود.' : '' }} جمع هزینه بازمحاسبه می‌گردد.')"
                  title="حذف قلم{{ $item->txn_id ? ' + آزادسازی تراکنش بانکی' : '' }}">🗑</button>
        </td>
        @endif
      </tr>
      @empty
      <tr><td colspan="{{ $canEdit ? 7 : 6 }}" style="text-align:center;color:var(--muted);padding:26px">قلمی ثبت نشده</td></tr>
      @endforelse
      <tr style="background:#fffbe8;font-weight:800">
        <td colspan="4" style="text-align:left">جمع کل {{ $expense->items->count() }} قلم:</td>
        <td>{{ number_format($itemsSum) }}</td>
        <td colspan="{{ $canEdit ? 2 : 1 }}"></td>
      </tr>
    </table>
  </div>
</div>

{{-- ➕ افزودن قلم دستی --}}
@if($canEdit)
<div class="card" style="border:2px solid var(--accent);background:#fffdf5">
  <div class="card-h">➕ افزودن قلم دستی (بدون تراکنش بانکی — مثلاً هزینه نقدی همراه همین گروه)</div>
  <div class="card-b">
    <form method="POST" action="{{ route('pettycash.expenses.items.store', $expense) }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
      @csrf
      <div style="flex:2;min-width:220px"><label>شرح قلم *</label><input name="description" placeholder="مثلاً: کرایه وانت حمل بار (نقدی)" required></div>
      <div style="flex:1;min-width:130px"><label>مبلغ (ریال) *</label><input name="amount" type="number" min="1" required style="direction:ltr;text-align:center"></div>
      <div style="flex:1;min-width:120px"><label>تاریخ شمسی *</label><input name="jdate" value="{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}" required style="direction:ltr;text-align:center"></div>
      <button class="btn btn-gold">➕ افزودن قلم</button>
      <div style="font-size:11px;color:var(--muted);flex-basis:100%">جمع و تعداد اقلام هزینه خودکار بازمحاسبه می‌شود؛ اگر هزینه قبلاً تایید شده باشد برای شفافیت به صف بازبینی برمی‌گردد.</div>
    </form>
  </div>
</div>

{{-- فرم‌های مستقل ویرایش/حذف هر قلم (الگوی معتبر form="") --}}
@foreach($expense->items as $item)
<form id="itF{{ $item->id }}" method="POST" action="{{ route('pettycash.expenses.items.update', [$expense, $item]) }}">@csrf @method('PUT')</form>
<form id="delItF{{ $item->id }}" method="POST" action="{{ route('pettycash.expenses.items.destroy', [$expense, $item]) }}">@csrf @method('DELETE')</form>
@endforeach
@endif
@endsection
