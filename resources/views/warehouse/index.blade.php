@extends('layouts.app')
@section('title', 'انبار — کالاها و موجودی')
@section('content')

@if($lowStockCount > 0)
<div class="alert alert-err">⚠ {{ $lowStockCount }} کالا زیر حداقل موجودی هستند! <a href="{{ route('warehouse.index', ['low_stock' => 1]) }}">نمایش</a></div>
@endif
@if($reorderCount > 0)
<div class="alert" style="background:#fffbeb;border:1px solid #fcd34d;color:#92400e">🛒 {{ $reorderCount }} کالا به «نقطه سفارش» رسیده‌اند — زمان خرید مجدد است. <a href="{{ route('warehouse.index', ['reorder' => 1]) }}">نمایش</a></div>
@endif

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
  <a href="{{ route('warehouse.stocktakings') }}" class="btn btn-outline">📋 انبارگردانی</a>
  <a href="{{ route('warehouse.transactions') }}" class="btn btn-outline">🔄 همه تراکنش‌ها</a>
  <a href="{{ route('warehouse.print-blank', request()->only('category_id', 'warehouse_id')) }}" target="_blank" class="btn btn-outline">🖨 فرم خام موجودی (کاغذی)</a>
  <details style="display:inline-block">
    <summary class="btn btn-outline" style="cursor:pointer;list-style:none">🏬 مدیریت انبارها ({{ $warehouses->count() }})</summary>
    <div class="card" style="position:absolute;z-index:30;min-width:320px;margin-top:6px;box-shadow:0 8px 24px rgba(0,0,0,.15)">
      <div class="card-b">
        @foreach($warehouses as $wh)
        <form method="POST" action="{{ route('warehouse.warehouses.update', $wh) }}" style="display:flex;gap:6px;margin-bottom:6px">
          @csrf @method('PUT')
          <input name="name" value="{{ $wh->name }}" required style="flex:2">
          <input name="location" value="{{ $wh->location }}" placeholder="محل" style="flex:1">
          <button class="btn btn-sm btn-primary">💾</button>
        </form>
        @endforeach
        <form method="POST" action="{{ route('warehouse.warehouses.store') }}" style="display:flex;gap:6px;border-top:1px dashed var(--border);padding-top:8px">
          @csrf
          <input name="name" placeholder="نام انبار جدید *" required style="flex:2">
          <input name="location" placeholder="محل" style="flex:1">
          <button class="btn btn-sm btn-gold">➕</button>
        </form>
      </div>
    </div>
  </details>
</div>

<div class="grid g2" style="grid-template-columns: 360px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت کالای جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('warehouse.store') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>کد کالا *</label><input name="code" placeholder="BRG-6205" required></div>
          <div><label>نام کالا *</label><input name="name" placeholder="بلبرینگ 6205" required></div>
          <div><label>دسته‌بندی موجود</label>
            <select name="category_id"><option value="">— انتخاب —</option>
              @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
          </div>
          <div><label>یا دسته‌بندی جدید</label><input name="new_category" placeholder="مثلاً: بلبرینگ و یاتاقان"></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>واحد</label><input name="unit" value="عدد"></div>
            <div style="flex:1"><label>حداقل موجودی</label><input name="min_stock" type="number" step="0.01" value="0"></div>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>نقطه سفارش (هشدار خرید)</label><input name="reorder_point" type="number" step="0.01" value="0"></div>
            <div style="flex:1"><label>انبار</label>
              <select name="warehouse_id"><option value="">— پیش‌فرض —</option>
                @foreach($warehouses as $wh)<option value="{{ $wh->id }}">{{ $wh->name }}</option>@endforeach
              </select>
            </div>
          </div>
          <div><label>محل قرارگیری در انبار</label><input name="warehouse_location" placeholder="انبار اصلی — ردیف ۳"></div>
          <div><label>شماره قفسه</label><input name="shelf_no" placeholder="A-12"></div>
          <div><label>عکس محصول</label><input type="file" name="photo" accept="image/*"></div>
          <div><label>شرایط نگهداری</label><textarea name="storage_notes" rows="2" placeholder="دور از رطوبت..."></textarea></div>
          <button class="btn btn-gold">ثبت کالا</button>
        </div>
      </form>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-h">
        <form method="GET" style="display:inline-flex;gap:8px">
          <input name="search" value="{{ request('search') }}" placeholder="نام، کد، قفسه..." style="width:170px">
          <select name="category_id" style="width:150px"><option value="">همه دسته‌ها</option>
            @foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id')==$c->id)>{{ $c->name }}</option>@endforeach
          </select>
          <select name="warehouse_id" style="width:130px"><option value="">همه انبارها</option>
            @foreach($warehouses as $wh)<option value="{{ $wh->id }}" @selected(request('warehouse_id')==$wh->id)>{{ $wh->name }}</option>@endforeach
          </select>
          <label style="display:flex;align-items:center;gap:5px;margin:0;font-weight:400"><input type="checkbox" name="low_stock" value="1" @checked(request('low_stock')) style="width:auto">فقط کسری</label>
          <label style="display:flex;align-items:center;gap:5px;margin:0;font-weight:400"><input type="checkbox" name="reorder" value="1" @checked(request('reorder')) style="width:auto">نقطه سفارش</label>
          <button class="btn btn-sm btn-primary">فیلتر</button>
        </form>
        <span>{{ $items->total() }} کالا</span>
      </div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>عکس</th><th>کد</th><th>نام کالا</th><th>دسته</th><th>موجودی</th><th>حداقل</th><th>قفسه</th><th>محل</th><th>عملیات</th></tr>
          @forelse($items as $item)
          <tr @if($item->stock < $item->min_stock) style="background:#fff5f5" @endif>
            <td>
              @if($item->photo_path)
                <img src="{{ asset('storage/' . $item->photo_path) }}" style="width:42px;height:42px;object-fit:cover;border-radius:6px">
              @else <span style="font-size:20px">📦</span> @endif
            </td>
            <td>{{ $item->code }}</td>
            <td><a href="{{ route('warehouse.show', $item) }}" style="color:var(--navy);font-weight:700">{{ $item->name }}</a></td>
            <td>{{ $item->category->name ?? '—' }}</td>
            <td><strong class="{{ $item->stock < $item->min_stock ? 'money' : '' }}" @if($item->stock < $item->min_stock) style="color:var(--red)" @endif>{{ $item->stock + 0 }} {{ $item->unit }}</strong></td>
            <td>{{ $item->min_stock + 0 }}</td>
            <td>{{ $item->shelf_no ?? '—' }}</td>
            <td>{{ $item->warehouse_location ?? '—' }}</td>
            <td style="white-space:nowrap">
              <a class="btn btn-sm btn-outline" href="{{ route('warehouse.show', $item) }}">کاردکس</a>
              <form method="POST" action="{{ route('warehouse.destroy', $item) }}" style="display:inline" onsubmit="return confirm('حذف کالا و تمام تراکنش‌ها؟')">
                @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
              </form>
            </td>
          </tr>
          @empty
          <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:30px">کالایی ثبت نشده</td></tr>
          @endforelse
        </table>
      </div>
    </div>
    {{ $items->links() }}
  </div>
</div>
@endsection
