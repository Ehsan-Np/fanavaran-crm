@extends('layouts.app')
@section('title', 'ویرایش پیش‌نویس ' . $letter->indicator_no)
@section('content')

<style>
  .pk { border:1px solid var(--border); border-radius:8px; background:#fff; overflow:hidden; }
  .pk-tools { display:flex; gap:6px; padding:8px; border-bottom:1px solid var(--border); background:#f8fafc; flex-wrap:wrap; }
  .pk-tools .pk-search { flex:1; min-width:130px; padding:7px 10px; font-size:12.5px; }
  .pk-list { max-height:230px; overflow-y:auto; -webkit-overflow-scrolling:touch; }
  .pk-sm .pk-list { max-height:160px; }
  .pk-item { display:flex; align-items:center; gap:10px; padding:10px 12px; cursor:pointer; border-bottom:1px solid #f1f5f9; margin:0; font-weight:400; font-size:13px; user-select:none; }
  .pk-item:hover { background:#f8fafc; }
  .pk-item input { display:none; }
  .pk-item .pk-name { flex:1; }
  .pk-item .pk-name small { color:var(--muted); font-size:11px; }
  .pk-item .pk-check { width:22px; height:22px; border:2px solid var(--border); border-radius:6px; display:flex; align-items:center; justify-content:center; color:transparent; font-weight:800; font-size:13px; flex-shrink:0; }
  .pk-item:has(input:checked) { background:#fdf8e7; }
  .pk-item:has(input:checked) .pk-check { background:var(--accent); border-color:var(--accent); color:#1a202c; }
  .pk-item:has(input:checked) .pk-name { font-weight:700; color:var(--navy); }
  @media (max-width: 700px) { .pk-item { padding:13px 12px; } .pk-list { max-height:260px; } }
</style>

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;align-items:center">
  <a href="{{ route('correspondence.index', ['box' => 'drafts']) }}" class="btn btn-sm btn-outline">→ بازگشت به پیش‌نویس‌ها</a>
  <span class="badge b-gray">پیش‌نویس {{ $letter->indicator_no }}</span>
</div>

@php $selectedTo = $letter->recipients->where('kind','to')->pluck('personnel_id'); $selectedCc = $letter->recipients->where('kind','cc')->pluck('personnel_id'); @endphp

<div class="card" style="max-width:760px">
  <div class="card-h">✏️ ویرایش پیش‌نویس — پس از تکمیل «ارسال» بزنید</div>
  <div class="card-b">
    <form method="POST" action="{{ route('correspondence.draft.update', $letter) }}" enctype="multipart/form-data" id="letter-form">
      @csrf @method('PUT')
      <div style="display:grid;gap:10px">

        @if($templates->count())
        <div><label>📋 قالب آماده (اختیاری)</label>
          <select id="tpl-select">
            <option value="">— بدون قالب —</option>
            @foreach($templates as $tpl)
              <option value="{{ $tpl->id }}" data-subject="{{ $tpl->subject }}" data-body="{{ $tpl->body }}" data-category="{{ $tpl->category }}">{{ $tpl->title }}</option>
            @endforeach
          </select>
        </div>
        @endif

        <div>
          <label style="display:flex;justify-content:space-between;align-items:center">
            <span>گیرنده / گیرندگان *</span>
            <span class="pk-count" data-for="pk-to" style="font-weight:400;color:var(--muted)">انتخاب نشده</span>
          </label>
          <div class="pk" id="pk-to">
            <div class="pk-tools">
              <input type="text" class="pk-search" placeholder="🔍 جستجو..." autocomplete="off">
              <button type="button" class="btn btn-sm btn-outline pk-all">انتخاب همه</button>
              <button type="button" class="btn btn-sm btn-outline pk-none">هیچ‌کدام</button>
            </div>
            <div class="pk-list">
              @foreach($personnel as $p)
                @if($p->id !== $me->id)
                <label class="pk-item" data-search="{{ $p->code }} {{ $p->full_name }} {{ $p->jobTitle->name ?? '' }}">
                  <input type="checkbox" name="to[]" value="{{ $p->id }}" @checked($selectedTo->contains($p->id))>
                  <span class="pk-name">{{ $p->code }} — {{ $p->full_name }} <small>{{ $p->jobTitle->name ?? '' }}</small></span>
                  <span class="pk-check">✓</span>
                </label>
                @endif
              @endforeach
            </div>
          </div>
        </div>

        <div style="display:flex;gap:8px">
          <div style="flex:1"><label>➕ همه پرسنل واحد</label>
            <select name="to_dept"><option value="">—</option>
              @foreach($departments as $dId => $dName)<option value="{{ $dId }}">{{ $dName }}</option>@endforeach
            </select>
          </div>
          <div style="flex:1"><label>➕ همه دارندگان سِمت</label>
            <select name="to_jobtitle"><option value="">—</option>
              @foreach($jobTitles as $jId => $jName)<option value="{{ $jId }}">{{ $jName }}</option>@endforeach
            </select>
          </div>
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
                <label class="pk-item" data-search="{{ $p->code }} {{ $p->full_name }}">
                  <input type="checkbox" name="cc[]" value="{{ $p->id }}" @checked($selectedCc->contains($p->id))>
                  <span class="pk-name">{{ $p->code }} — {{ $p->full_name }}</span>
                  <span class="pk-check">✓</span>
                </label>
                @endif
              @endforeach
            </div>
          </div>
        </div>

        <div style="display:flex;gap:8px">
          <div style="flex:1"><label>نوع نامه *</label>
            <select name="category" id="f-category" required>
              @foreach(['request'=>'درخواست','report'=>'گزارش','coordination'=>'هماهنگی','other'=>'سایر'] as $cv=>$cl)
                <option value="{{ $cv }}" @selected($letter->category==$cv)>{{ $cl }}</option>
              @endforeach
            </select>
          </div>
          <div style="flex:1"><label>فوریت *</label>
            <select name="priority" required>
              @foreach(['normal'=>'عادی','urgent'=>'فوری','instant'=>'آنی'] as $pv=>$pl)
                <option value="{{ $pv }}" @selected($letter->priority==$pv)>{{ $pl }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div><label>موضوع *</label><input name="subject" id="f-subject" required value="{{ $letter->subject }}"></div>
        <div><label>متن نامه *</label><textarea name="body" id="f-body" rows="9" required>{{ $letter->body }}</textarea></div>

        @if($attachments->count())
        <div><label>پیوست‌های فعلی</label>
          <div style="display:flex;gap:6px;flex-wrap:wrap">
            @foreach($attachments as $att)
              <a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($att->path) }}" target="_blank">📎 {{ $att->original_name }} ({{ $att->size_kb }}KB)</a>
            @endforeach
          </div>
        </div>
        @endif
        <div><label>افزودن پیوست جدید (تا ۵ فایل)</label><input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.xlsx,.docx,.zip"></div>

        <div style="display:flex;gap:8px">
          <button class="btn btn-gold" style="flex:1" name="save_mode" value="send">📨 ارسال نامه</button>
          <button class="btn btn-outline" name="save_mode" value="update">💾 ذخیره پیش‌نویس</button>
        </div>
      </div>
    </form>
    <form method="POST" action="{{ route('correspondence.draft.destroy', $letter) }}" style="margin-top:10px" onsubmit="return confirm('پیش‌نویس برای همیشه حذف شود؟')">@csrf @method('DELETE')
      <button class="btn btn-sm btn-danger">🗑 حذف پیش‌نویس</button>
    </form>
  </div>
</div>

<script>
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
    items.forEach(function (it) { it.style.display = !q || it.dataset.search.indexOf(q) !== -1 ? '' : 'none'; });
  });
  var btnAll = pk.querySelector('.pk-all');
  if (btnAll) btnAll.addEventListener('click', function () { items.forEach(function (it) { if (it.style.display !== 'none') it.querySelector('input').checked = true; }); refresh(); });
  var btnNone = pk.querySelector('.pk-none');
  if (btnNone) btnNone.addEventListener('click', function () { pk.querySelectorAll('input:checked').forEach(function (i) { i.checked = false; }); refresh(); });
  refresh();
});
(function () {
  var form = document.getElementById('letter-form');
  var mode = 'send';
  form.querySelectorAll('button[name=save_mode]').forEach(function (b) { b.addEventListener('click', function () { mode = this.value; }); });
  form.addEventListener('submit', function (e) {
    if (mode !== 'send') return;
    var pkTo = document.getElementById('pk-to');
    var hasGroup = form.querySelector('[name=to_dept]').value || form.querySelector('[name=to_jobtitle]').value;
    if (pkTo && !pkTo.querySelector('input:checked') && !hasGroup) {
      e.preventDefault();
      alert('برای ارسال، حداقل یک گیرنده انتخاب کنید.');
    }
  });
  var sel = document.getElementById('tpl-select');
  if (sel) sel.addEventListener('change', function () {
    var opt = this.options[this.selectedIndex];
    if (!opt.value) return;
    if (confirm('متن فعلی با قالب جایگزین شود؟')) {
      if (opt.dataset.subject) document.getElementById('f-subject').value = opt.dataset.subject;
      document.getElementById('f-body').value = opt.dataset.body || '';
      document.getElementById('f-category').value = opt.dataset.category || 'request';
    }
  });
})();
</script>

@endsection
