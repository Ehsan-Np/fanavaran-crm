@extends('layouts.app')
@section('title', 'این جنس را از کجا بخریم؟')
@section('content')

<div class="card">
  <div class="card-h">🔍 جستجوی کالا در بین همه تامین‌کنندگان</div>
  <div class="card-b">
    <form method="GET" style="display:flex;gap:8px">
      <input name="q" value="{{ $q }}" placeholder="نام کالا... مثلاً: تسمه B-44، بلبرینگ، الکترود" style="flex:1" autofocus>
      <button class="btn btn-primary">جستجو</button>
      <a class="btn btn-outline" href="{{ route('suppliers.index') }}">← بازگشت به تامین‌کنندگان</a>
    </form>
  </div>
</div>

@if($q !== '')
<div class="card">
  <div class="card-h">نتایج برای «{{ $q }}» ({{ $items->count() }})</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>کالا</th><th>تامین‌کننده</th><th>تماس</th><th>شهر</th><th>ساعت کاری</th><th>آخرین قیمت (ریال)</th><th>آخرین خرید</th><th>نقشه</th></tr>
      @forelse($items as $item)
      <tr>
        <td><strong>{{ $item->item_name }}</strong>@if($item->category)<span style="font-size:11px;color:var(--muted)"> ({{ $item->category }})</span>@endif</td>
        <td><a href="{{ route('suppliers.show', $item->supplier) }}">{{ $item->supplier->name }}</a></td>
        <td style="direction:ltr;text-align:right;font-size:12px">{{ $item->supplier->mobile ?? ($item->supplier->phone ?? '—') }}</td>
        <td>{{ $item->supplier->city ?? '—' }}</td>
        <td style="font-size:11px">{{ $item->supplier->working_hours ?? '—' }}</td>
        <td class="money">{{ $item->last_price ? number_format($item->last_price) : '—' }}</td>
        <td>{{ $item->last_purchase_jalali ?? '—' }}</td>
        <td style="white-space:nowrap">
          @foreach($item->supplier->mapLinks() as $label => $link)
            <a href="{{ $link }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline" style="padding:2px 7px">📍 {{ $label }}</a>
          @endforeach
        </td>
      </tr>
      @empty
      <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px">کالایی با این نام در بین تامین‌کنندگان پیدا نشد.</td></tr>
      @endforelse
    </table>
  </div>
</div>
@endif
@endsection
