@extends('layouts.app')
@section('title', 'گردش‌های بانکی: ' . ($statement->holder_name ?: $statement->account_no))
@section('content')

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:center">
  <a href="{{ route('bankfinance.index') }}" class="btn btn-sm btn-outline">→ صورتحساب‌ها</a>
  <span class="badge b-gold" style="font-size:12.5px">🏦 {{ $statement->bank_name }} — {{ $statement->holder_name }}</span>
  <span class="badge b-gray" style="direction:ltr">{{ $statement->account_no }}</span>
  @if($statement->matchedOwnerName())<span class="badge b-green">تطبیق: {{ $statement->matchedOwnerName() }}</span>@endif
  <a class="btn btn-sm btn-outline" href="{{ route('bankfinance.export', $statement) }}">📤 برون‌بری CSV (UTF-8)</a>
</div>

<div class="grid g4" style="margin-bottom:16px">
  <div class="stat"><div class="num">{{ $stats['total'] }}</div><div class="lbl">کل گردش‌ها</div></div>
  <div class="stat gold"><div class="num">{{ $stats['pending'] }}</div><div class="lbl">در انتظار بررسی</div></div>
  <div class="stat"><div class="num" style="color:var(--green)">{{ $stats['linked'] }}</div><div class="lbl">متصل‌شده ✓</div></div>
  <div class="stat"><div class="num" style="color:var(--red)">{{ $stats['excluded'] }}</div><div class="lbl">غیرمرتبط با شرکت</div></div>
</div>
<div class="grid g2" style="margin-bottom:16px">
  <div class="stat"><div class="num money" style="font-size:17px;color:var(--green)">{{ \App\Services\Money::rial($stats['deposit']) }}</div><div class="lbl">جمع واریز (ریال)</div></div>
  <div class="stat"><div class="num money" style="font-size:17px;color:var(--red)">{{ \App\Services\Money::rial($stats['withdraw']) }}</div><div class="lbl">جمع برداشت (ریال)</div></div>
</div>

<div class="card">
  <div class="card-h" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    <form method="GET" style="display:inline-flex;gap:6px;flex-wrap:wrap">
      <input name="search" value="{{ request('search') }}" placeholder="توضیحات، سند، تاریخ..." style="width:170px">
      <select name="status" style="width:140px"><option value="">همه وضعیت‌ها</option>
        <option value="pending" @selected(request('status')=='pending')>بررسی‌نشده</option>
        <option value="linked" @selected(request('status')=='linked')>متصل ✓</option>
        <option value="excluded" @selected(request('status')=='excluded')>غیرمرتبط</option>
      </select>
      {{-- (v5.39) صفحه‌بندی انتخابی ۵۰/۱۰۰/۲۵۰/۵۰۰/۱۰۰۰ --}}
      <select name="per_page" onchange="this.form.submit()" style="width:auto" title="تعداد تراکنش در هر صفحه">
        @foreach($perPageOptions ?? [50,100,250,500,1000] as $pp)<option value="{{ $pp }}" @selected((int)request('per_page', 100) === $pp)>{{ $pp }} در صفحه</option>@endforeach
      </select>
      <select name="kind" style="width:110px"><option value="">واریز و برداشت</option>
        <option value="deposit" @selected(request('kind')=='deposit')>فقط واریز</option>
        <option value="withdraw" @selected(request('kind')=='withdraw')>فقط برداشت</option>
      </select>
      <button class="btn btn-sm btn-primary">فیلتر</button>
    </form>
    @if($stats['excluded'] > 0)
    <form method="POST" action="{{ route('bankfinance.purge', $statement) }}" style="margin-inline-start:auto" onsubmit="return confirm('{{ $stats['excluded'] }} گردش علامت‌خورده به‌عنوان «غیرمرتبط با شرکت» برای همیشه حذف شوند؟')">
      @csrf<button class="btn btn-sm btn-danger">🧹 حذف {{ $stats['excluded'] }} قلم غیرمرتبط با شرکت</button>
    </form>
    @endif
  </div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>#</th><th>تاریخ</th><th>شرح</th><th>واریز</th><th>برداشت</th><th>وضعیت / اتصال</th><th style="min-width:340px">عملیات</th></tr>
      @forelse($txns as $t)
      <tr style="{{ $t->status === 'excluded' ? 'opacity:.5;background:#fef2f2' : ($t->status === 'linked' ? 'background:#f0fdf4' : '') }}">
        <td>{{ $t->row_no }}</td>
        <td style="white-space:nowrap">{{ $t->jdate }}<div style="font-size:10px;color:var(--muted)">{{ $t->time }} | سند {{ $t->doc_no }}</div></td>
        <td style="font-size:12px;max-width:260px">{{ $t->description }}@if($t->note)<div style="font-size:10.5px;color:#b45309">📝 {{ $t->note }}</div>@endif</td>
        <td class="money" style="color:var(--green)">{{ (float)$t->deposit > 0 ? \App\Services\Money::rial($t->deposit) : '—' }}</td>
        <td class="money" style="color:var(--red)">{{ (float)$t->withdrawal > 0 ? \App\Services\Money::rial($t->withdrawal) : '—' }}</td>
        <td style="font-size:11.5px">
          <span class="badge {{ $t->status=='linked'?'b-green':($t->status=='excluded'?'b-red':'b-gold') }}">{{ $t->statusLabel() }}</span>
          @if($t->link_type)<div style="margin-top:3px">{{ $t->linkTypeLabel() }} {{ $t->linkedName() }}</div>@endif
          @if($t->topic)<div style="color:var(--muted)">🏷 {{ $t->topic->name }}</div>@endif
          @if($t->gl_entry_id)<div style="color:var(--green)">📒 سند {{ $t->glEntry->no ?? $t->gl_entry_id }}</div>@endif
        </td>
        <td>
          <details>
            <summary class="btn btn-sm btn-outline" style="cursor:pointer;list-style:none;display:inline-block">🔗 اتصال / عملیات</summary>
            <div style="background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:10px;margin-top:6px">
              <form method="POST" action="{{ route('bankfinance.txn.link', $t) }}">
                @csrf
                <div style="display:grid;gap:6px">
                  <select name="link_type" class="lt-select" onchange="ltChange(this)">
                    <option value="">— نوع طرف —</option>
                    <option value="fisherman" @selected($t->link_type=='fisherman')>🎣 صیاد</option>
                    <option value="driver" @selected($t->link_type=='driver')>🚛 راننده</option>
                    <option value="personnel" @selected($t->link_type=='personnel')>👤 پرسنل</option>
                    <option value="pettycash" @selected($t->link_type=='pettycash')>💼 تنخواه‌دار</option>
                    <option value="purchase" @selected($t->link_type=='purchase')>🛍 خرید کالا</option>
                    <option value="other" @selected($t->link_type=='other')>📎 سایر</option>
                  </select>
                  <select name="link_id" class="lt-person" data-selected="{{ $t->link_id }}">
                    <option value="">— شخص —</option>
                  </select>
                  <select name="topic_id" class="lt-topic" data-selected="{{ $t->topic_id }}">
                    <option value="">— موضوع —</option>
                    @foreach($topics as $tp)
                      <option value="{{ $tp->id }}" data-lt="{{ $tp->link_type ?: '' }}" @selected($t->topic_id==$tp->id)>{{ $tp->name }}</option>
                    @endforeach
                  </select>
                  <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400;font-size:12px">
                    <input type="checkbox" name="make_gl" value="1" checked style="width:auto"> صدور سند حسابداری دوبل
                  </label>
                  <button class="btn btn-sm btn-gold">🔗 اتصال{{ (float)$t->withdrawal > 0 ? ' + ثبت پرداختی' : '' }}</button>
                </div>
              </form>
              <form method="POST" action="{{ route('bankfinance.txn.update', $t) }}" style="margin-top:6px;display:flex;gap:6px">
                @csrf @method('PUT')
                <input name="note" value="{{ $t->note }}" placeholder="یادداشت..." style="flex:1">
                <button class="btn btn-sm btn-primary">💾</button>
              </form>
              <div style="display:flex;gap:6px;margin-top:6px">
                <form method="POST" action="{{ route('bankfinance.txn.exclude', $t) }}" style="flex:1">@csrf
                  <button class="btn btn-sm {{ $t->status=='excluded' ? 'btn-gold' : 'btn-outline' }}" style="width:100%">{{ $t->status=='excluded' ? '↩ بازگشت به بررسی' : '🚫 غیرمرتبط با شرکت' }}</button>
                </form>
                <form method="POST" action="{{ route('bankfinance.txn.destroy', $t) }}" onsubmit="return confirm('این گردش حذف شود؟')">@csrf @method('DELETE')
                  <button class="btn btn-sm btn-danger">🗑</button>
                </form>
              </div>
            </div>
          </details>
        </td>
      </tr>
      @empty
      <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">گردشی یافت نشد.</td></tr>
      @endforelse
    </table>
  </div>
  <div style="padding:10px">{{ $txns->links() }}</div>
</div>

<script>
/* فهرست اشخاص هر نوع (برای پرشدن داینامیک سلکت «شخص») */
const LT_PEOPLE = {
  fisherman: [@foreach($fishermen as $f){id:{{ $f->id }},n:{{ \Illuminate\Support\Js::from($f->code . ' — ' . $f->name) }}},@endforeach],
  driver:    [@foreach($drivers as $d){id:{{ $d->id }},n:{{ \Illuminate\Support\Js::from($d->name) }}},@endforeach],
  personnel: [@foreach($personnel as $p){id:{{ $p->id }},n:{{ \Illuminate\Support\Js::from($p->code . ' — ' . $p->first_name . ' ' . $p->last_name) }}},@endforeach],
  pettycash: [@foreach($funds as $fu){id:{{ $fu->id }},n:{{ \Illuminate\Support\Js::from(($fu->title ?: 'تنخواه') . ' — ' . ($fu->holder->full_name ?? '')) }}},@endforeach],
};

function ltChange(sel) {
  const box = sel.closest('form');
  const person = box.querySelector('.lt-person');
  const topic = box.querySelector('.lt-topic');
  const type = sel.value;
  // پر کردن اشخاص
  person.innerHTML = '<option value="">— شخص —</option>';
  (LT_PEOPLE[type] || []).forEach(p => {
    const o = document.createElement('option');
    o.value = p.id; o.textContent = p.n;
    person.appendChild(o);
  });
  person.style.display = (type && LT_PEOPLE[type]) ? '' : 'none';
  // فیلتر موضوعات: عمومی + مخصوص همین نوع
  topic.querySelectorAll('option[data-lt]').forEach(o => {
    o.hidden = o.dataset.lt !== '' && o.dataset.lt !== type;
  });
}

/* مقداردهی اولیه سلکت‌های از قبل متصل */
document.querySelectorAll('.lt-select').forEach(sel => {
  if (sel.value) {
    ltChange(sel);
    const person = sel.closest('form').querySelector('.lt-person');
    if (person.dataset.selected) person.value = person.dataset.selected;
  }
});
</script>
@endsection
