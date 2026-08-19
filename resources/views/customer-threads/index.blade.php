@extends('layouts.app')
@section('title', 'صندوق گفتگوی مشتریان')
@section('content')

<div class="grid g4" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ $stats['open'] }}</div><div class="lbl">گفتگوهای باز</div></div>
  <div class="stat"><div class="num" style="color:{{ $stats['unread'] ? 'var(--red)' : 'inherit' }}">{{ $stats['unread'] }}</div><div class="lbl">پیام خوانده‌نشده مشتریان</div></div>
  <div class="stat"><div class="num">{{ $threads->total() }}</div><div class="lbl">کل گفتگوها</div></div>
  <div class="stat"><div class="num" style="font-size:13px">{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</div><div class="lbl">امروز</div></div>
</div>

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">💬 گفتگوی جدید با مشتری</div>
    <div class="card-b">
      <div style="background:#eef4fb;border:1px solid #bfdbfe;border-radius:8px;padding:10px 12px;font-size:12px;line-height:2;margin-bottom:12px">
        💡 هر گفتگو یک <strong>لینک اختصاصی</strong> می‌گیرد؛ آن را با پیامک/واتساپ/تلگرام برای مشتری بفرستید —
        مشتری بدون نصب هیچ برنامه‌ای در مرورگر پیام می‌دهد و پاسخ می‌گیرد.
      </div>
      <form method="POST" action="{{ route('cthreads.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>موضوع *</label><input name="subject" required placeholder="پیگیری سفارش پودر ماهی"></div>
          <div><label>مشتری (از دفتر مشتریان)</label>
            <select name="customer_id"><option value="">— مهمان / انتخاب نشده —</option>
              @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div><label>نام مهمان (اگر مشتری ثبت نیست)</label><input name="guest_name"></div>
            <div><label>موبایل مهمان</label><input name="guest_phone" style="direction:ltr;text-align:center"></div>
          </div>
          <div><label>پیام اول (اختیاری)</label><textarea name="first_message" rows="3" placeholder="سلام، درباره سفارش شما..."></textarea></div>
          <button class="btn btn-gold">💬 ساخت گفتگو و دریافت لینک</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card" style="align-self:flex-start">
    <div class="card-h">📥 صندوق گفتگوها ({{ $threads->total() }})
      <form method="GET" style="display:flex;gap:6px;align-items:center">
        <input name="search" value="{{ request('search') }}" placeholder="موضوع/مشتری" style="width:160px">
        <select name="status" style="width:110px"><option value="">همه</option>
          <option value="open" @selected(request('status')=='open')>باز</option>
          <option value="closed" @selected(request('status')=='closed')>بسته</option>
        </select>
        <button class="btn btn-sm btn-primary">فیلتر</button>
      </form>
    </div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th>موضوع</th><th>طرف گفتگو</th><th>مسئول</th><th>آخرین پیام</th><th>خوانده‌نشده</th><th>وضعیت</th><th></th></tr>
        @forelse($threads as $t)
        <tr @if($t->unread_count) style="background:#fffbeb" @endif>
          <td><strong>{{ $t->subject }}</strong></td>
          <td>{{ $t->partyName() }}</td>
          <td>{{ $t->assignee->full_name ?? '—' }}</td>
          <td style="font-size:11.5px;color:var(--muted)">{{ $t->last_message_at ? \Morilog\Jalali\Jalalian::fromDateTime($t->last_message_at)->ago() : '—' }}</td>
          <td>@if($t->unread_count)<span class="badge b-red">{{ $t->unread_count }}</span>@else —@endif</td>
          <td><span class="badge {{ $t->status == 'open' ? 'b-green' : 'b-gray' }}">{{ $t->status == 'open' ? 'باز' : 'بسته' }}</span></td>
          <td><a class="btn btn-sm btn-primary" href="{{ route('cthreads.show', $t) }}">گفتگو</a></td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:28px">گفتگویی نیست — اولین گفتگو را با مشتری بسازید.</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $threads->links() }}
@endsection
