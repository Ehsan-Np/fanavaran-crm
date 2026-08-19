@extends('layouts.app')
@section('title', 'انبارگردانی: ' . $st->title)
@section('content')

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:center">
  <a href="{{ route('warehouse.stocktakings') }}" class="btn btn-sm btn-outline">→ سوابق انبارگردانی</a>
  <span class="badge {{ $st->status=='open'?'b-gold':'b-green' }}">{{ $st->status=='open'?'در جریان':'بسته شده' }}</span>
  <span style="font-size:12.5px;color:var(--muted)">تاریخ: {{ $st->jdate }} | انبار: {{ $st->warehouse->name ?? 'همه' }} | شروع‌کننده: {{ $st->creator->full_name ?? '—' }}</span>
</div>

@php
  $counted = $st->lines->whereNotNull('counted_qty')->count();
  $diffs = $st->lines->filter(fn($l) => $l->counted_qty !== null && abs($l->diff()) > 0.001)->count();
@endphp
<div class="grid g3" style="margin-bottom:16px">
  <div class="stat"><div class="num">{{ $st->lines->count() }}</div><div class="lbl">کل اقلام</div></div>
  <div class="stat gold"><div class="num">{{ $counted }}</div><div class="lbl">شمارش‌شده</div></div>
  <div class="stat"><div class="num" style="color:{{ $diffs ? 'var(--red)' : 'var(--green)' }}">{{ $diffs }}</div><div class="lbl">دارای مغایرت</div></div>
</div>

<form method="POST" action="{{ route('warehouse.stocktakings.counts', $st) }}">
  @csrf
  <div class="card">
    <div class="card-h">برگه شمارش فیزیکی
      @if($st->status === 'open')<button class="btn btn-sm btn-primary">💾 ذخیره شمارش‌ها</button>@endif
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>کد</th><th>نام کالا</th><th>واحد</th><th>موجودی سیستمی</th><th>شمارش فیزیکی</th><th>مغایرت</th><th>توضیح</th></tr>
        @foreach($st->lines as $line)
        @php $d = $line->diff(); @endphp
        <tr @if($line->counted_qty !== null && abs($d) > 0.001) style="background:#fff5f5" @endif>
          <td>{{ $line->item->code ?? '—' }}</td>
          <td>{{ $line->item->name ?? '—' }}</td>
          <td>{{ $line->item->unit ?? '' }}</td>
          <td class="money">{{ $line->system_qty + 0 }}</td>
          <td style="max-width:110px">
            @if($st->status === 'open')
              <input name="counts[{{ $line->id }}]" type="number" step="0.01" value="{{ $line->counted_qty }}" style="max-width:100px" inputmode="decimal">
            @else
              {{ $line->counted_qty !== null ? $line->counted_qty + 0 : '—' }}
            @endif
          </td>
          <td>
            @if($line->counted_qty !== null)
              <strong style="color:{{ abs($d) > 0.001 ? 'var(--red)' : 'var(--green)' }}">{{ $d > 0 ? '+' : '' }}{{ round($d, 2) + 0 }}</strong>
            @else — @endif
          </td>
          <td style="max-width:160px">
            @if($st->status === 'open')
              <input name="notes[{{ $line->id }}]" value="{{ $line->note }}" placeholder="علت مغایرت...">
            @else {{ $line->note ?: '—' }} @endif
          </td>
        </tr>
        @endforeach
      </table>
    </div>
  </div>
</form>

@if($st->status === 'open')
<form method="POST" action="{{ route('warehouse.stocktakings.close', $st) }}" onsubmit="return confirm('انبارگردانی بسته و برای همه مغایرت‌ها سند اصلاح خودکار صادر شود؟ (شمارش‌های ذخیره‌نشده ثبت نمی‌شوند — ابتدا 💾 بزنید)')">
  @csrf
  <button class="btn btn-gold">🔒 بستن انبارگردانی و اصلاح خودکار مغایرت‌ها</button>
</form>
@endif

@endsection
