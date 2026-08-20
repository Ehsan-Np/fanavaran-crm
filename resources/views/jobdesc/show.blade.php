@extends('layouts.app')
@section('title', 'شرح وظایف: ' . $doc->title)
@section('content')

<style>
  .pk { border:1px solid var(--border); border-radius:8px; background:#fff; overflow:hidden; }
  .pk-tools { display:flex; gap:6px; padding:8px; border-bottom:1px solid var(--border); background:#f8fafc; flex-wrap:wrap; }
  .pk-tools .pk-search { flex:1; min-width:120px; padding:7px 10px; font-size:12.5px; }
  .pk-list { max-height:260px; overflow-y:auto; -webkit-overflow-scrolling:touch; }
  .pk-item { display:flex; align-items:center; gap:10px; padding:10px 12px; cursor:pointer; border-bottom:1px solid #f1f5f9; margin:0; font-weight:400; font-size:13px; user-select:none; }
  .pk-item:hover { background:#f8fafc; }
  .pk-item input { display:none; }
  .pk-item .pk-name { flex:1; }
  .pk-item .pk-name small { color:var(--muted); font-size:11px; }
  .pk-item .pk-check { width:22px; height:22px; border:2px solid var(--border); border-radius:6px; display:flex; align-items:center; justify-content:center; color:transparent; font-weight:800; font-size:13px; flex-shrink:0; }
  .pk-item:has(input:checked) { background:#fdf8e7; }
  .pk-item:has(input:checked) .pk-check { background:var(--accent); border-color:var(--accent); color:#1a202c; }
  .pk-item:has(input:checked) .pk-name { font-weight:700; color:var(--navy); }
  @media (max-width:700px){ .pk-item{padding:13px 12px} }
</style>

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:center">
  <a href="{{ route('jobdesc.index') }}" class="btn btn-sm btn-outline">→ فهرست اسناد</a>
  <span class="badge b-gold" style="font-size:13px">📋 {{ $doc->title }} — نسخه {{ $doc->version }}</span>
  <span style="font-size:12px;color:var(--muted)">تدوین: {{ $doc->jdate }}@if($doc->updated_jdate) | آخرین بروزرسانی: {{ $doc->updated_jdate }}@endif | تدوین‌گر: {{ $doc->creator->full_name ?? '—' }}</span>
  <span style="margin-inline-start:auto;display:flex;gap:6px">
    <a class="btn btn-sm btn-outline" href="{{ route('jobdesc.print', $doc) }}" target="_blank">🖨 چاپ</a>
    <form method="POST" action="{{ route('jobdesc.destroy', $doc) }}" style="display:inline">@csrf @method('DELETE')
      <button class="btn btn-sm btn-outline">{{ $doc->status === 'active' ? '🗃 بایگانی' : '↩ فعال‌سازی' }}</button>
    </form>
  </span>
</div>

<div class="grid g2" style="grid-template-columns: 1fr 400px">
  <div>
    {{-- ═══ ویرایش سند (بروزرسانی = نسخه جدید) ═══ --}}
    <div class="card">
      <div class="card-h">✏️ ویرایش سند — ذخیره = نسخه {{ $doc->version + 1 }} + ثبت تاریخ بروزرسانی + نیاز به ابلاغ مجدد</div>
      <div class="card-b">
        <form method="POST" action="{{ route('jobdesc.update', $doc) }}">
          @csrf @method('PUT')
          <div style="display:grid;gap:10px">
            <div><label>عنوان مسئولیت *</label><input name="title" value="{{ $doc->title }}" required></div>
            <div><label>شرح کلی</label><textarea name="summary" rows="2">{{ $doc->summary }}</textarea></div>
            <div><label>بندهای وظایف * <small style="color:var(--muted)">(هر خط یک بند — «دسته: متن»)</small></label>
              <textarea name="items" rows="12" required>@foreach($doc->items as $it){{ $it->category ? $it->category . ': ' : '' }}{{ $it->body }}
@endforeach</textarea>
            </div>
            <div><label>شرح تغییرات این بروزرسانی</label><input name="change_note" placeholder="افزودن بند ایمنی جدید / اصلاح بند ۳ ..."></div>
            <button class="btn btn-gold">💾 ذخیره به‌عنوان نسخه {{ $doc->version + 1 }}</button>
          </div>
        </form>
      </div>
    </div>

    {{-- ═══ تاریخچه نسخه‌ها ═══ --}}
    <div class="card">
      <div class="card-h">🕓 تاریخچه نسخه‌ها ({{ $doc->revisions->count() }})</div>
      <div class="card-b" style="padding:0">
        @foreach($doc->revisions as $rev)
        <details style="border-bottom:1px solid var(--border)">
          <summary style="padding:10px 16px;cursor:pointer;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <span class="badge {{ $rev->version == $doc->version ? 'b-gold' : 'b-gray' }}">نسخه {{ $rev->version }}</span>
            <span style="font-size:12px">{{ $rev->jdate }}</span>
            <span style="font-size:12px;color:var(--muted)">{{ $rev->change_note }} — {{ $rev->changer->full_name ?? '' }}</span>
          </summary>
          @php $snap = $rev->data(); @endphp
          <div style="padding:0 16px 12px;font-size:12.5px">
            <strong>{{ $snap['title'] ?? '' }}</strong>
            @if(!empty($snap['summary']))<div style="color:var(--muted)">{{ $snap['summary'] }}</div>@endif
            <ol style="margin:6px 18px 0 0;line-height:2">
              @foreach(($snap['items'] ?? []) as $it)
              <li>@if(!empty($it['category']))<span class="badge b-blue" style="font-size:10px">{{ $it['category'] }}</span>@endif {{ $it['body'] }}</li>
              @endforeach
            </ol>
          </div>
        </details>
        @endforeach
      </div>
    </div>
  </div>

  <div style="align-self:flex-start">
    {{-- ═══ تخصیص با تیک ═══ --}}
    <div class="card">
      <div class="card-h">👥 تخصیص به پرسنل <span class="pk-count" data-for="pk-assign" style="font-weight:400;color:var(--muted);font-size:12px">—</span></div>
      <div class="card-b">
        <form method="POST" action="{{ route('jobdesc.assign', $doc) }}">
          @csrf
          @php $assigned = $doc->assignments->pluck('personnel_id'); @endphp
          <div class="pk" id="pk-assign">
            <div class="pk-tools">
              <input type="text" class="pk-search" placeholder="🔍 جستجو..." autocomplete="off">
              <button type="button" class="btn btn-sm btn-outline pk-none">هیچ‌کدام</button>
            </div>
            <div class="pk-list">
              @foreach($personnel as $p)
              <label class="pk-item" data-search="{{ $p->code }} {{ $p->full_name }} {{ $p->jobTitle->name ?? '' }}">
                <input type="checkbox" name="personnel[]" value="{{ $p->id }}" @checked($assigned->contains($p->id))>
                <span class="pk-name">{{ $p->code }} — {{ $p->full_name }} <small>{{ $p->jobTitle->name ?? '' }}</small></span>
                <span class="pk-check">✓</span>
              </label>
              @endforeach
            </div>
          </div>
          <button class="btn btn-gold" style="width:100%;margin-top:10px">💾 ذخیره تخصیص</button>
        </form>
      </div>
    </div>

    {{-- ═══ وضعیت ابلاغ و رویت ═══ --}}
    <div class="card">
      <div class="card-h">📤 ابلاغ و رهگیری رویت
        @if($doc->pendingNotifyCount() > 0)
        <form method="POST" action="{{ route('jobdesc.notify', $doc) }}" style="display:inline">@csrf
          <button class="btn btn-sm btn-gold">📨 ابلاغ نسخه {{ $doc->version }} به {{ $doc->pendingNotifyCount() }} نفر</button>
        </form>
        @endif
      </div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>شخص</th><th>ابلاغ</th><th>رویت</th><th>لینک</th></tr>
          @forelse($doc->assignments as $as)
          <tr>
            <td>{{ $as->personnel->full_name ?? '—' }}</td>
            <td style="font-size:11px">
              @if($as->isNotifiedLatest())<span class="badge b-green">✓ نسخه {{ $as->notified_version }}</span>
                <div style="color:var(--muted)">{{ $as->notified_at ? \Morilog\Jalali\Jalalian::fromDateTime($as->notified_at)->format('Y/m/d H:i') : '' }}</div>
              @elseif($as->notified_version > 0)<span class="badge b-red">نسخه قدیم {{ $as->notified_version }} — ابلاغ مجدد لازم</span>
              @else<span class="badge b-gray">ابلاغ نشده</span>@endif
            </td>
            <td style="font-size:11px">
              @if($as->isAckedLatest())<span class="badge b-green">✓ تایید</span>
                <div style="color:var(--muted)">{{ $as->acked_at ? \Morilog\Jalali\Jalalian::fromDateTime($as->acked_at)->format('Y/m/d H:i') : '' }}</div>
              @else<span class="badge b-gold">در انتظار</span>@endif
            </td>
            <td>
              <button type="button" class="btn btn-sm btn-outline" onclick="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from(route('jobdesc.public', $as->ack_token)) }});this.textContent='✓'">📋 کپی</button>
            </td>
          </tr>
          @empty
          <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:20px">هنوز کسی تخصیص نیافته</td></tr>
          @endforelse
        </table>
      </div>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.pk').forEach(function (pk) {
  var counter = document.querySelector('.pk-count[data-for="' + pk.id + '"]');
  var items = pk.querySelectorAll('.pk-item');
  function refresh() {
    var n = pk.querySelectorAll('input:checked').length;
    if (counter) counter.textContent = n ? (n + ' نفر ✓') : 'انتخاب نشده';
  }
  pk.addEventListener('change', refresh);
  var search = pk.querySelector('.pk-search');
  if (search) search.addEventListener('input', function () {
    var q = this.value.trim();
    items.forEach(function (it) { it.style.display = !q || it.dataset.search.indexOf(q) !== -1 ? '' : 'none'; });
  });
  var btnNone = pk.querySelector('.pk-none');
  if (btnNone) btnNone.addEventListener('click', function () { pk.querySelectorAll('input:checked').forEach(function (i) { i.checked = false; }); refresh(); });
  refresh();
});
</script>

@endsection
