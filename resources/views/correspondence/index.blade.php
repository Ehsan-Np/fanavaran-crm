@extends('layouts.app')
@section('title', 'کارتابل نامه‌های داخلی')
@section('content')

{{-- (v5.15) انتخاب‌گر گیرندگان لمسی — چک‌مارک، جستجو، سازگار کامل با موبایل --}}
<style>
  .pk { border:1px solid var(--border); border-radius:8px; background:#fff; overflow:hidden; }
  .pk-tools { display:flex; gap:6px; padding:8px; border-bottom:1px solid var(--border); background:#f8fafc; flex-wrap:wrap; }
  .pk-tools .pk-search { flex:1; min-width:130px; padding:7px 10px; font-size:12.5px; }
  .pk-list { max-height:230px; overflow-y:auto; -webkit-overflow-scrolling:touch; }
  .pk-sm .pk-list { max-height:160px; }
  .pk-item { display:flex; align-items:center; gap:10px; padding:10px 12px; cursor:pointer; border-bottom:1px solid #f1f5f9; margin:0; font-weight:400; color:var(--text,#2d3748); font-size:13px; user-select:none; transition:background .12s; }
  .pk-item:last-child { border-bottom:none; }
  .pk-item:hover { background:#f8fafc; }
  .pk-item input { display:none; }
  .pk-item .pk-name { flex:1; }
  .pk-item .pk-name small { color:var(--muted); font-size:11px; }
  .pk-item .pk-check { width:22px; height:22px; border:2px solid var(--border); border-radius:6px; display:flex; align-items:center; justify-content:center; color:transparent; font-weight:800; font-size:13px; flex-shrink:0; transition:all .12s; }
  .pk-item:has(input:checked) { background:#fdf8e7; }
  .pk-item:has(input:checked) .pk-check { background:var(--accent); border-color:var(--accent); color:#1a202c; }
  .pk-item:has(input:checked) .pk-name { font-weight:700; color:var(--navy); }
  @media (max-width: 700px) { .pk-item { padding:13px 12px; } .pk-list { max-height:260px; } }
</style>

<div class="grid g3" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ $unread }}</div><div class="lbl">نامه خوانده‌نشده</div></div>
  <div class="stat"><div class="num" style="font-size:16px">{{ $nextNo }}</div><div class="lbl">شماره اندیکاتور بعدی</div></div>
  <div class="stat"><div class="num" style="font-size:16px">{{ $me->full_name }}</div><div class="lbl">کارتابل شخصی</div></div>
</div>

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">✍️ نامه جدید <span class="badge b-gold">{{ $nextNo }}</span></div>
    <div class="card-b">
      <form method="POST" action="{{ route('correspondence.store') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:10px">
          <div>
            <label style="display:flex;justify-content:space-between;align-items:center">
              <span>گیرنده / گیرندگان *</span>
              <span class="pk-count" data-for="pk-to" style="font-weight:400;color:var(--muted)">انتخاب نشده</span>
            </label>
            <div class="pk" id="pk-to">
              <div class="pk-tools">
                <input type="text" class="pk-search" placeholder="🔍 جستجوی نام، کد یا سِمت..." autocomplete="off">
                <button type="button" class="btn btn-sm btn-outline pk-all">انتخاب همه</button>
                <button type="button" class="btn btn-sm btn-outline pk-none">هیچ‌کدام</button>
              </div>
              <div class="pk-list">
                @foreach($personnel as $p)
                  @if($p->id !== $me->id)
                  <label class="pk-item" data-search="{{ $p->code }} {{ $p->full_name }} {{ $p->jobTitle->name ?? '' }}">
                    <input type="checkbox" name="to[]" value="{{ $p->id }}">
                    <span class="pk-name">{{ $p->code }} — {{ $p->full_name }} <small>{{ $p->jobTitle->name ?? '' }}</small></span>
                    <span class="pk-check">✓</span>
                  </label>
                  @endif
                @endforeach
              </div>
            </div>
            <small style="color:var(--muted)">روی نام هر نفر ضربه بزنید تا با علامت ✓ انتخاب شود — انتخاب چند نفر به‌سادگی در موبایل و کامپیوتر.</small>
          </div>
          <div>
            <label style="display:flex;justify-content:space-between;align-items:center">
              <span>رونوشت (اختیاری)</span>
              <span class="pk-count" data-for="pk-cc" style="font-weight:400;color:var(--muted)">انتخاب نشده</span>
            </label>
            <div class="pk pk-sm" id="pk-cc">
              <div class="pk-tools">
                <input type="text" class="pk-search" placeholder="🔍 جستجو..." autocomplete="off">
                <button type="button" class="btn btn-sm btn-outline pk-none">هیچ‌کدام</button>
              </div>
              <div class="pk-list">
                @foreach($personnel as $p)
                  @if($p->id !== $me->id)
                  <label class="pk-item" data-search="{{ $p->code }} {{ $p->full_name }} {{ $p->jobTitle->name ?? '' }}">
                    <input type="checkbox" name="cc[]" value="{{ $p->id }}">
                    <span class="pk-name">{{ $p->code }} — {{ $p->full_name }} <small>{{ $p->jobTitle->name ?? '' }}</small></span>
                    <span class="pk-check">✓</span>
                  </label>
                  @endif
                @endforeach
              </div>
            </div>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>نوع نامه *</label>
              <select name="category" required>
                <option value="request">درخواست</option>
                <option value="report">گزارش</option>
                <option value="coordination">هماهنگی</option>
                <option value="other">سایر</option>
              </select>
            </div>
            <div style="flex:1"><label>فوریت *</label>
              <select name="priority" required>
                <option value="normal">عادی</option>
                <option value="urgent">فوری</option>
                <option value="instant">آنی</option>
              </select>
            </div>
          </div>
          <div><label>موضوع *</label><input name="subject" required placeholder="درخواست تعمیر دستگاه / درخواست مرخصی ساعتی / ..."></div>
          <div><label>متن نامه *</label><textarea name="body" rows="7" required placeholder="با سلام و احترام؛&#10;بدین‌وسیله به استحضار می‌رساند ..."></textarea></div>
          <div><label>پیوست (PDF/عکس/اکسل — حداکثر ۱۰MB)</label><input type="file" name="attachment"></div>
          <button class="btn btn-gold">📨 ثبت و ارسال نامه</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
      <a href="{{ route('correspondence.index', ['box' => 'inbox']) }}" class="btn btn-sm {{ $box=='inbox'?'btn-gold':'btn-outline' }}">📥 دریافتی @if($unread)<span class="badge b-red">{{ $unread }}</span>@endif</a>
      <a href="{{ route('correspondence.index', ['box' => 'sent']) }}" class="btn btn-sm {{ $box=='sent'?'btn-gold':'btn-outline' }}">📤 ارسالی من</a>
      <a href="{{ route('correspondence.index', ['box' => 'archive']) }}" class="btn btn-sm {{ $box=='archive'?'btn-gold':'btn-outline' }}">🗃 بایگانی</a>
      @if($isManager)<a href="{{ route('correspondence.index', ['box' => 'all']) }}" class="btn btn-sm {{ $box=='all'?'btn-gold':'btn-outline' }}">🗂 همه نامه‌ها (مدیریتی)</a>@endif
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        @if($box === 'sent' || $box === 'all')
          <tr><th>اندیکاتور</th><th>موضوع</th>@if($box==='all')<th>فرستنده</th>@endif<th>گیرنده</th><th>نوع</th><th>فوریت</th><th>تاریخ</th><th>وضعیت</th></tr>
          @forelse($rows as $l)
          <tr>
            <td><a href="{{ route('correspondence.show', $l) }}" style="color:var(--navy);font-weight:700">{{ $l->indicator_no }}</a></td>
            <td><a href="{{ route('correspondence.show', $l) }}">{{ $l->subject }}</a></td>
            @if($box==='all')<td>{{ $l->sender->full_name ?? '—' }}</td>@endif
            <td>{{ $l->toRecipients->map(fn($rc) => $rc->personnel->full_name ?? '')->implode('، ') }}</td>
            <td>{{ $l->categoryLabel() }}</td>
            <td>@if($l->priority !== 'normal')<span class="badge b-red">{{ $l->priorityLabel() }}</span>@else عادی @endif</td>
            <td>{{ $l->jdate }}</td>
            <td><span class="badge {{ $l->status=='open'?'b-green':'b-gray' }}">{{ $l->status=='open'?'باز':'مختومه' }}</span></td>
          </tr>
          @empty
          <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:30px">نامه‌ای یافت نشد.</td></tr>
          @endforelse
        @else
          <tr><th></th><th>اندیکاتور</th><th>موضوع</th><th>فرستنده</th><th>نقش من</th><th>فوریت</th><th>تاریخ</th><th></th></tr>
          @forelse($rows as $rc)
          @php $l = $rc->letter; @endphp
          @if($l)
          <tr style="{{ $rc->read_at ? '' : 'background:#fffbe6;font-weight:700' }}">
            <td>{{ $rc->read_at ? '✉️' : '📩' }}</td>
            <td><a href="{{ route('correspondence.show', $l) }}" style="color:var(--navy);font-weight:700">{{ $l->indicator_no }}</a></td>
            <td><a href="{{ route('correspondence.show', $l) }}">{{ $l->subject }}</a>
              @if($rc->kind === 'ref' && $rc->ref_note)<div style="font-size:11px;color:var(--muted)">دستور: {{ $rc->ref_note }}</div>@endif
            </td>
            <td>{{ $l->sender->full_name ?? '—' }}</td>
            <td>
              @if($rc->kind==='ref')<span class="badge b-gold">ارجاع از {{ $rc->referrer->full_name ?? '' }}</span>
              @elseif($rc->kind==='cc')<span class="badge b-gray">رونوشت</span>
              @else <span class="badge b-green">گیرنده</span>@endif
            </td>
            <td>@if($l->priority !== 'normal')<span class="badge b-red">{{ $l->priorityLabel() }}</span>@else عادی @endif</td>
            <td>{{ $l->jdate }}</td>
            <td>
              <form method="POST" action="{{ route('correspondence.archive', $l) }}" style="display:inline">@csrf
                <button class="btn btn-sm btn-outline" title="بایگانی/خروج از بایگانی">{{ $rc->archived_at ? '↩' : '🗃' }}</button>
              </form>
            </td>
          </tr>
          @endif
          @empty
          <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:30px">نامه‌ای یافت نشد.</td></tr>
          @endforelse
        @endif
      </table>
    </div>
    @if(method_exists($rows, 'links'))<div style="padding:10px">{{ $rows->links() }}</div>@endif
  </div>
</div>

<script>
/* (v5.15) انتخاب‌گر گیرندگان: جستجوی زنده + شمارنده + انتخاب همه/هیچ‌کدام */
document.querySelectorAll('.pk').forEach(function (pk) {
  var counter = document.querySelector('.pk-count[data-for="' + pk.id + '"]');
  var items = pk.querySelectorAll('.pk-item');

  function refresh() {
    var n = pk.querySelectorAll('input:checked').length;
    if (counter) {
      counter.textContent = n ? (n + ' نفر انتخاب شد ✓') : 'انتخاب نشده';
      counter.style.color = n ? 'var(--green)' : 'var(--muted)';
      counter.style.fontWeight = n ? '700' : '400';
    }
  }
  pk.addEventListener('change', refresh);

  var search = pk.querySelector('.pk-search');
  if (search) search.addEventListener('input', function () {
    var q = this.value.trim();
    items.forEach(function (it) {
      it.style.display = !q || it.dataset.search.indexOf(q) !== -1 ? '' : 'none';
    });
  });

  var btnAll = pk.querySelector('.pk-all');
  if (btnAll) btnAll.addEventListener('click', function () {
    items.forEach(function (it) { if (it.style.display !== 'none') it.querySelector('input').checked = true; });
    refresh();
  });
  var btnNone = pk.querySelector('.pk-none');
  if (btnNone) btnNone.addEventListener('click', function () {
    pk.querySelectorAll('input:checked').forEach(function (i) { i.checked = false; });
    refresh();
  });
  refresh();
});

/* اعتبارسنجی سمت کاربر: حداقل یک گیرنده */
(function () {
  var form = document.querySelector('form[action*="correspondence"]');
  if (!form) return;
  form.addEventListener('submit', function (e) {
    var pkTo = document.getElementById('pk-to');
    if (pkTo && !pkTo.querySelector('input:checked')) {
      e.preventDefault();
      alert('لطفاً حداقل یک گیرنده انتخاب کنید.');
      pkTo.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });
})();
</script>

@endsection
