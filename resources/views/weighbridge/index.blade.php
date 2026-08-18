@extends('layouts.app')
@section('title', 'گزارش باسکول — ورود ماهی و فروش محصول')
@section('content')

<div class="grid g4" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ number_format($stats['in_weight']) }}</div><div class="lbl">وزن خالص ماهی ورودی (کیلوگرم)</div></div>
  <div class="stat"><div class="num">{{ number_format($stats['out_weight']) }}</div><div class="lbl">وزن محصول خروجی (کیلوگرم)</div></div>
  <div class="stat"><div class="num">{{ number_format($stats['count']) }}</div><div class="lbl">تعداد قبض (با فیلتر فعلی)</div></div>
  <div class="stat"><div class="num">{{ number_format($stats['in_weight'] / 1000, 1) }}</div><div class="lbl">تناژ ورودی (تن)</div></div>
</div>

<div class="card">
  <div class="card-b toolbar">
    <form method="GET" class="toolbar" style="flex:1">
      <div style="min-width:170px"><label>جستجو</label><input name="search" value="{{ request('search') }}" placeholder="قبض، فروشنده، راننده، کامیون"></div>
      <div><label>نوع</label>
        <select name="direction"><option value="">همه</option>
          <option value="in" @selected(request('direction')=='in')>ماهی ورودی</option>
          <option value="out" @selected(request('direction')=='out')>محصول خروجی</option>
        </select>
      </div>
      <div style="min-width:150px"><label>صیاد</label>
        <select name="fisherman_id"><option value="">همه</option>
          @foreach($fishermen as $f)<option value="{{ $f->id }}" @selected(request('fisherman_id')==$f->id)>{{ $f->name }}</option>@endforeach
        </select>
      </div>
      <div><label>پرداخت</label>
        <select name="payment"><option value="">همه</option>
          <option value="نقدي" @selected(request('payment')=='نقدي')>نقدی</option>
          <option value="اعتباري" @selected(request('payment')=='اعتباري')>اعتباری</option>
        </select>
      </div>
      <button class="btn btn-primary">فیلتر</button>
    </form>
    <a class="btn btn-outline" href="{{ route('weighbridge.export', request()->query()) }}">⬇ خروجی اکسل</a>
    <form method="POST" action="{{ route('weighbridge.import') }}" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:flex-end">
      @csrf
      <div><label>آپلود خروجی نرم‌افزار باسکول (اکسل/CSV)</label><input type="file" name="file" accept=".xlsx,.xls,.csv,.txt" required style="max-width:240px"></div>
      <button class="btn btn-gold">آپلود و پردازش</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-h">قبض‌های باسکول ({{ $records->total() }})</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>قبض</th><th>تاریخ</th><th>ساعت</th><th>نوع</th><th>فروشنده / صیاد</th><th>راننده</th><th>کامیون</th><th>کالا</th><th>وزن کل</th><th>وزن خالص</th><th>پرداخت</th><th>متصدی</th><th></th></tr>
      @forelse($records as $rec)
      <tr>
        <td><strong>{{ $rec->ticket_no }}</strong></td>
        <td>{{ $rec->jdate }}</td>
        <td>{{ $rec->time }}</td>
        <td><span class="badge {{ $rec->direction=='in'?'b-blue':'b-gold' }}">{{ $rec->direction=='in'?'ورودی':'خروجی' }}</span></td>
        <td>{{ $rec->fisherman->name ?? $rec->seller_name ?? '—' }}</td>
        <td>{{ $rec->driver->name ?? $rec->driver_name ?? '—' }}</td>
        <td>{{ $rec->truck_no ?? '—' }}</td>
        <td>{{ $rec->product_name ?? '—' }}</td>
        <td class="money">{{ number_format($rec->gross_weight) }}</td>
        <td class="money"><strong>{{ number_format($rec->net_weight) }}</strong></td>
        <td>{{ $rec->payment_method ?? '—' }}</td>
        <td>{{ $rec->operator ?? '—' }}</td>
        <td style="white-space:nowrap">
          @if($rec->direction === 'out' && auth()->user()->hasPermission('commerce.view'))
          <form method="POST" action="{{ route('shipments.from-weighbridge', $rec) }}" style="display:inline" onsubmit="return confirm('برای قبض فروش {{ $rec->ticket_no }} صورتجلسه حمل صادر شود؟ اطلاعات توزین به‌صورت خودکار منتقل می‌شود.')">
            @csrf <button class="btn btn-sm btn-gold" title="صدور صورتجلسه حمل از این قبض">🚚 صورتجلسه</button>
          </form>
          @endif
          <form method="POST" action="{{ route('weighbridge.destroy', $rec) }}" style="display:inline" onsubmit="return confirm('حذف قبض {{ $rec->ticket_no }}؟')">
            @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
          </form>
        </td>
      </tr>
      @empty
      <tr><td colspan="13" style="text-align:center;color:var(--muted);padding:30px">قبضی ثبت نشده — فایل خروجی نرم‌افزار باسکول را آپلود کنید (دقیقاً همان فرمت فایل نمونه شما پشتیبانی می‌شود)</td></tr>
      @endforelse
    </table>
  </div>
</div>
{{ $records->links() }}
@endsection
