@extends('layouts.app')
@section('title', 'کاردکس کلی انبار')
@section('content')

<div class="card">
  <div class="card-b toolbar">
    <form method="GET" class="toolbar">
      <div><label>نوع</label>
        <select name="type"><option value="">همه</option>
          <option value="in" @selected(request('type')=='in')>ورود</option>
          <option value="out" @selected(request('type')=='out')>مصرف/خروج</option>
          <option value="adjust" @selected(request('type')=='adjust')>اصلاح</option>
        </select>
      </div>
      <div style="min-width:170px"><label>دستگاه</label>
        <select name="machine_id"><option value="">همه</option>
          @foreach($machines as $m)<option value="{{ $m->id }}" @selected(request('machine_id')==$m->id)>{{ $m->name }}</option>@endforeach
        </select>
      </div>
      <div style="min-width:170px"><label>بردارنده</label>
        <select name="taken_by"><option value="">همه</option>
          @foreach($personnel as $p)<option value="{{ $p->id }}" @selected(request('taken_by')==$p->id)>{{ $p->full_name }}</option>@endforeach
        </select>
      </div>
      <button class="btn btn-primary">فیلتر</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-h">تمام تراکنش‌های انبار ({{ $transactions->total() }}) — مبنای ارزیابی دقت و پاداش پرسنل</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>تاریخ</th><th>کالا</th><th>نوع</th><th>مقدار</th><th>بردارنده</th><th>دستگاه</th><th>تعمیر</th><th>سرنوشت داغی</th><th>محل داغی</th></tr>
      @forelse($transactions as $tx)
      <tr>
        <td>{{ $tx->jdate }}</td>
        <td><a href="{{ route('warehouse.show', $tx->item_id) }}" style="color:var(--navy)">{{ $tx->item->name ?? '' }}</a></td>
        <td><span class="badge {{ $tx->type=='in'?'b-green':($tx->type=='out'?'b-red':'b-gray') }}">{{ \App\Models\StockTransaction::typeLabel($tx->type) }}</span></td>
        <td><strong>{{ $tx->quantity + 0 }}</strong> {{ $tx->item->unit ?? '' }}</td>
        <td>{{ $tx->takenBy->full_name ?? '—' }}</td>
        <td>{{ $tx->machine->name ?? '—' }}</td>
        <td style="font-size:11.5px">{{ $tx->repair ? ($tx->repair->machine->name ?? '') . ' — ' . Str::limit($tx->repair->title, 30) : '—' }}</td>
        <td>{{ \App\Models\StockTransaction::fateLabel($tx->old_part_fate) }}</td>
        <td style="font-size:11.5px">{{ $tx->old_part_location ?? '—' }}</td>
      </tr>
      @empty
      <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:26px">تراکنشی یافت نشد</td></tr>
      @endforelse
    </table>
  </div>
</div>
{{ $transactions->links() }}
@endsection
