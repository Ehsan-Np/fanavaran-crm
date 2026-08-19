@extends('layouts.app')
@section('title', 'انبارگردانی')
@section('content')

<div style="margin-bottom:14px"><a href="{{ route('warehouse.index') }}" class="btn btn-sm btn-outline">→ بازگشت به انبار</a></div>

<div class="grid g2" style="grid-template-columns: 360px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">📋 انبارگردانی جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('warehouse.stocktakings.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>عنوان *</label><input name="title" required placeholder="انبارگردانی پایان تابستان ۱۴۰۵"></div>
          <div><label>انبار (خالی = همه انبارها)</label>
            <select name="warehouse_id"><option value="">— همه —</option>
              @foreach($warehouses as $wh)<option value="{{ $wh->id }}">{{ $wh->name }}</option>@endforeach
            </select>
          </div>
          <div class="alert" style="background:#eef4ff;border:1px solid #bcd0f7;color:#1e3a5f;font-size:12px;margin:0">
            با شروع، از موجودی سیستمی همه کالاها «عکس لحظه‌ای» گرفته می‌شود؛ سپس شمارش فیزیکی را وارد و در پایان، مغایرت‌ها با سند اصلاح خودکار تنظیم می‌شوند.
          </div>
          <button class="btn btn-gold">▶ شروع انبارگردانی</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">سوابق انبارگردانی</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>عنوان</th><th>انبار</th><th>تاریخ</th><th>اقلام</th><th>وضعیت</th><th></th></tr>
        @forelse($stocktakings as $st)
        <tr>
          <td><a href="{{ route('warehouse.stocktakings.show', $st) }}" style="color:var(--navy);font-weight:700">{{ $st->title }}</a></td>
          <td>{{ $st->warehouse->name ?? 'همه' }}</td>
          <td>{{ $st->jdate }}</td>
          <td>{{ $st->lines_count }}</td>
          <td><span class="badge {{ $st->status=='open'?'b-gold':'b-green' }}">{{ $st->status=='open'?'در جریان':'بسته شده' }}</span></td>
          <td><a class="btn btn-sm btn-outline" href="{{ route('warehouse.stocktakings.show', $st) }}">{{ $st->status=='open' ? '✏️ شمارش' : '👁 مشاهده' }}</a></td>
        </tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:30px">انبارگردانی ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
    <div style="padding:10px">{{ $stocktakings->links() }}</div>
  </div>
</div>
@endsection
