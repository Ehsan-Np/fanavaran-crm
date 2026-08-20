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
    <form method="POST" action="{{ route('weighbridge.auto-assign') }}" style="display:inline">
      @csrf <button class="btn btn-primary" title="اتصال خودکار قبض‌ها به پروفایل صیاد و راننده بر اساس تطبیق نام">🔗 اتصال خودکار به پروفایل‌ها</button>
    </form>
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
        <td>
          @if($rec->fisherman)
            <a href="{{ route('partyfinance.statement', ['type' => 'fisherman', 'id' => $rec->fisherman_id]) }}" title="صورتحساب کامل صیاد">{{ $rec->fisherman->name }}</a>
            <span title="متصل به پروفایل صیاد" style="color:var(--green);font-size:10px">✓</span>
          @else {{ $rec->seller_name ?? '—' }} @endif
        </td>
        <td>
          @if($rec->driver)
            <a href="{{ route('partyfinance.statement', ['type' => 'driver', 'id' => $rec->driver_id]) }}" title="صورتحساب کامل راننده">{{ $rec->driver->name }}</a>
            <span title="متصل به پروفایل راننده" style="color:var(--green);font-size:10px">✓</span>
          @else {{ $rec->driver_name ?? '—' }} @endif
        </td>
        <td>{{ $rec->truck_no ?? '—' }}</td>
        <td>{{ $rec->product_name ?? '—' }}</td>
        <td class="money">{{ number_format($rec->gross_weight) }}</td>
        <td class="money"><strong>{{ number_format($rec->net_weight) }}</strong></td>
        <td>{{ $rec->payment_method ?? '—' }}</td>
        <td>{{ $rec->operator ?? '—' }}</td>
        <td style="white-space:nowrap">
          <a class="btn btn-sm btn-outline" href="{{ route('weighbridge.print', $rec) }}" target="_blank" title="چاپ قبض باسکول A5">🖨</a>
          @if(auth()->user()->canEdit('weighbridge'))
          <button type="button" class="btn btn-sm btn-outline" onclick="document.getElementById('editWb{{ $rec->id }}').style.display='flex'">✏</button>
          {{-- مودال ویرایش قبض --}}
          <div id="editWb{{ $rec->id }}" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:999;align-items:center;justify-content:center" onclick="if(event.target===this)this.style.display='none'">
            <div class="card" style="width:640px;max-width:94vw;margin:0;max-height:90vh;overflow-y:auto" onclick="event.stopPropagation()">
              <div class="card-h">✏ ویرایش قبض {{ $rec->ticket_no }}</div>
              <div class="card-b">
                <form method="POST" action="{{ route('weighbridge.update', $rec) }}">
                  @csrf @method('PUT')
                  <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px">
                    <div><label>شماره قبض *</label><input name="ticket_no" value="{{ $rec->ticket_no }}" required></div>
                    <div><label>تاریخ (شمسی) *</label><input name="jdate" value="{{ $rec->jdate }}" style="direction:ltr;text-align:center" required></div>
                    <div><label>ساعت</label><input name="time" value="{{ $rec->time }}" style="direction:ltr;text-align:center"></div>
                    <div><label>نوع *</label>
                      <select name="direction"><option value="in" @selected($rec->direction=='in')>ماهی ورودی</option><option value="out" @selected($rec->direction=='out')>محصول خروجی</option></select>
                    </div>
                    <div><label>خریدار</label><input name="buyer" value="{{ $rec->buyer }}"></div>
                    <div><label>فروشنده</label><input name="seller_name" value="{{ $rec->seller_name }}"></div>
                    <div><label>راننده</label><input name="driver_name" value="{{ $rec->driver_name }}"></div>
                    <div><label>کامیون</label><input name="truck_no" value="{{ $rec->truck_no }}" style="direction:ltr;text-align:center"></div>
                    <div><label>کالا</label><input name="product_name" value="{{ $rec->product_name }}"></div>
                    <div><label>وزن کل (کیلوگرم)</label><input name="gross_weight" type="number" value="{{ (int)$rec->gross_weight }}"></div>
                    <div><label>وزن کامیون</label><input name="truck_weight" type="number" value="{{ (int)$rec->truck_weight }}"></div>
                    <div><label>وزن خالص (خالی=خودکار)</label><input name="net_weight" type="number" value="{{ (int)$rec->net_weight }}"></div>
                    <div><label>فی هر تن (ریال)</label><input name="price_per_ton" type="number" value="{{ (int)$rec->price_per_ton }}"></div>
                    <div><label>پرداخت</label><input name="payment_method" value="{{ $rec->payment_method }}"></div>
                    <div><label>مقصد</label><input name="destination" value="{{ $rec->destination }}"></div>
                    <div><label>متصدی</label><input name="operator" value="{{ $rec->operator }}"></div>
                  </div>
                  <div style="display:flex;gap:8px;margin-top:12px">
                    <button class="btn btn-gold" style="flex:1">💾 ذخیره تغییرات قبض</button>
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('editWb{{ $rec->id }}').style.display='none'">انصراف</button>
                  </div>
                </form>
              </div>
            </div>
          </div>
          @endif
          @if($rec->direction === 'out' && auth()->user()->hasPermission('commerce.view'))
          <form method="POST" action="{{ route('shipments.from-weighbridge', $rec) }}" style="display:inline" onsubmit="return confirm('برای قبض فروش {{ $rec->ticket_no }} صورتجلسه حمل صادر شود؟ اطلاعات توزین به‌صورت خودکار منتقل می‌شود.')">
            @csrf <button class="btn btn-sm btn-gold" title="صدور صورتجلسه حمل از این قبض">🚚 صورتجلسه</button>
          </form>
          @endif
          @if(auth()->user()->canDelete('weighbridge'))
          <form method="POST" action="{{ route('weighbridge.destroy', $rec) }}" style="display:inline" onsubmit="return confirm('حذف قبض {{ $rec->ticket_no }}؟')">
            @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
          </form>
          @endif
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
