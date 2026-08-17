@extends('layouts.app')
@section('title', 'کاردکس کالا: ' . $item->name)
@section('content')

<div class="grid g3">
  <div class="card" style="grid-column: span 2">
    <div class="card-h">مشخصات کالا</div>
    <div class="card-b">
      <form method="POST" action="{{ route('warehouse.update', $item) }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="frm">
          <div><label>کد کالا *</label><input name="code" value="{{ $item->code }}" required></div>
          <div><label>نام کالا *</label><input name="name" value="{{ $item->name }}" required></div>
          <div><label>واحد</label><input name="unit" value="{{ $item->unit }}"></div>
          <div><label>محل قرارگیری</label><input name="warehouse_location" value="{{ $item->warehouse_location }}"></div>
          <div><label>شماره قفسه</label><input name="shelf_no" value="{{ $item->shelf_no }}"></div>
          <div><label>حداقل موجودی</label><input name="min_stock" type="number" step="0.01" value="{{ $item->min_stock + 0 }}"></div>
          <div><label>عکس جدید</label><input type="file" name="photo" accept="image/*"></div>
          <div class="full"><label>شرایط نگهداری</label><textarea name="storage_notes" rows="2">{{ $item->storage_notes }}</textarea></div>
        </div>
        <button class="btn btn-primary btn-sm" style="margin-top:10px">ذخیره</button>
      </form>
    </div>
  </div>

  <div class="card" style="align-self:flex-start">
    <div class="card-h">وضعیت موجودی</div>
    <div class="card-b" style="text-align:center">
      @if($item->photo_path)
        <img src="{{ asset('storage/' . $item->photo_path) }}" style="width:120px;height:120px;object-fit:cover;border-radius:10px;margin-bottom:10px">
      @endif
      <div style="font-size:34px;font-weight:800;color:{{ $item->stock < $item->min_stock ? 'var(--red)' : 'var(--navy)' }}">{{ $item->stock + 0 }}</div>
      <div style="color:var(--muted)">{{ $item->unit }} موجود @if($item->stock < $item->min_stock) — ⚠ زیر حداقل! @endif</div>
      <div style="margin-top:10px;font-size:12.5px;color:var(--muted)">قفسه: {{ $item->shelf_no ?? '—' }} | {{ $item->warehouse_location ?? '' }}</div>
    </div>
  </div>
</div>

<div class="grid g2" style="grid-template-columns: 400px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت تراکنش (ورود / مصرف)</div>
    <div class="card-b">
      <form method="POST" action="{{ route('warehouse.transactions.store', $item) }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>نوع تراکنش *</label>
            <select name="type" id="txType" onchange="toggleTx()">
              <option value="in">ورود به انبار (خرید/شارژ)</option>
              <option value="out">مصرف / خروج (برداشت قطعه)</option>
              <option value="adjust">اصلاح موجودی (+/-)</option>
            </select>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>مقدار *</label><input name="quantity" type="number" step="0.01" required></div>
            <div style="flex:1"><label>تاریخ شمسی *</label><input name="jdate" value="{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}" required></div>
          </div>
          <div class="tx tx-in"><label>تامین‌کننده</label><input name="supplier" placeholder="نام فروشنده/شرکت"></div>
          <div class="tx tx-in"><label>قیمت واحد (ریال)</label><input name="unit_price" type="number" value="0"></div>
          <div class="tx tx-out"><label>چه کسی برداشت؟ (پرسنل)</label>
            <select name="taken_by"><option value="">— انتخاب —</option>
              @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
            </select>
          </div>
          <div class="tx tx-out"><label>برای کدام دستگاه؟</label>
            <select name="machine_id"><option value="">— انتخاب —</option>
              @foreach($machines as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach
            </select>
          </div>
          <div class="tx tx-out"><label>مرتبط با کدام تعمیر؟</label>
            <select name="repair_id"><option value="">— هیچکدام —</option>
              @foreach($repairs as $rep)<option value="{{ $rep->id }}">{{ $rep->jdate }} — {{ $rep->machine->name ?? '' }} — {{ Str::limit($rep->title, 40) }}</option>@endforeach
            </select>
          </div>
          <div class="tx tx-out"><label>سرنوشت قطعه کهنه (داغی)</label>
            <select name="old_part_fate">
              <option value="none">ندارد</option>
              <option value="returned">تحویل انبار شد</option>
              <option value="scrapped">اسقاط شد</option>
              <option value="kept">در محل نگهداری می‌شود</option>
            </select>
          </div>
          <div class="tx tx-out"><label>محل نگهداری داغی</label><input name="old_part_location" placeholder="انبار داغی — قفسه D2"></div>
          <div><label>توضیحات</label><textarea name="notes" rows="2"></textarea></div>
          <button class="btn btn-gold">ثبت تراکنش</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">کاردکس کالا ({{ $item->transactions->count() }} تراکنش)</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>تاریخ</th><th>نوع</th><th>مقدار</th><th>بردارنده</th><th>دستگاه</th><th>تعمیر مرتبط</th><th>داغی</th><th>تامین‌کننده</th><th></th></tr>
        @forelse($item->transactions as $tx)
        <tr>
          <td>{{ $tx->jdate }}</td>
          <td><span class="badge {{ $tx->type=='in'?'b-green':($tx->type=='out'?'b-red':'b-gray') }}">{{ \App\Models\StockTransaction::typeLabel($tx->type) }}</span></td>
          <td><strong>{{ $tx->quantity + 0 }}</strong> {{ $item->unit }}</td>
          <td>{{ $tx->takenBy->full_name ?? '—' }}</td>
          <td>{{ $tx->machine->name ?? '—' }}</td>
          <td style="font-size:11.5px">{{ $tx->repair ? Str::limit($tx->repair->title, 35) : '—' }}</td>
          <td style="font-size:11.5px">{{ \App\Models\StockTransaction::fateLabel($tx->old_part_fate) }}@if($tx->old_part_location)<br><span style="color:var(--muted)">{{ $tx->old_part_location }}</span>@endif</td>
          <td>{{ $tx->supplier ?? '—' }}</td>
          <td>
            <form method="POST" action="{{ route('warehouse.transactions.destroy', $tx) }}" onsubmit="return confirm('حذف تراکنش و اصلاح موجودی؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:26px">تراکنشی ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>

<script>
function toggleTx() {
  const t = document.getElementById('txType').value;
  document.querySelectorAll('.tx').forEach(el => {
    el.style.display = el.classList.contains('tx-' + t) ? '' : 'none';
  });
}
toggleTx();
</script>
@endsection
