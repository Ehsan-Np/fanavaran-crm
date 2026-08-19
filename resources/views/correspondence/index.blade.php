@extends('layouts.app')
@section('title', 'کارتابل نامه‌های داخلی')
@section('content')

{{-- (v5.15/5.16) انتخاب‌گر گیرندگان لمسی — چک‌مارک، جستجو، سازگار کامل با موبایل --}}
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

{{-- ═══ کارهای ارجاعی من (با مهلت اقدام) ═══ --}}
@if($myActions->count())
<div class="card" style="border-right:4px solid var(--accent)">
  <div class="card-h">📌 ارجاع‌های در انتظار اقدام شما <span class="badge b-red">{{ $myActions->count() }}</span></div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>نامه</th><th>موضوع</th><th>دستور اقدام</th><th>مهلت</th><th></th></tr>
      @foreach($myActions as $act)
      <tr>
        <td><a href="{{ route('correspondence.show', $act->letter) }}" style="color:var(--navy);font-weight:700">{{ $act->letter->indicator_no }}</a></td>
        <td>{{ $act->letter->subject }}</td>
        <td style="font-size:12px">{{ $act->ref_note ?: '—' }}</td>
        <td>@if($act->due_jdate)<span class="badge {{ $act->due_jdate < \Morilog\Jalali\Jalalian::now()->format('Y/m/d') ? 'b-red' : 'b-gold' }}">{{ $act->due_jdate }}</span>@else — @endif</td>
        <td><a class="btn btn-sm btn-gold" href="{{ route('correspondence.show', $act->letter) }}">اقدام →</a></td>
      </tr>
      @endforeach
    </table>
  </div>
</div>
@endif

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">✍️ نامه جدید <span class="badge b-gold">{{ $nextNo }}</span></div>
    <div class="card-b">
      <form method="POST" action="{{ route('correspondence.store') }}" enctype="multipart/form-data" id="letter-form">
        @csrf
        <div style="display:grid;gap:10px">

          {{-- ═══ قالب آماده ═══ --}}
          @if($templates->count())
          <div><label>📋 قالب آماده (اختیاری)</label>
            <select id="tpl-select">
              <option value="">— بدون قالب / متن آزاد —</option>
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
                <input type="text" class="pk-search" placeholder="🔍 جستجوی نام، کد یا سِمت..." autocomplete="off">
                <button type="button" class="btn btn-sm btn-outline pk-all">انتخاب همه</button>
                <button type="button" class="btn btn-sm btn-outline pk-none">هیچ‌کدام</button>
              </div>
              <div class="pk-list">
                @foreach($personnel as $p)
                  @if($p->id !== $me->id)
                  <label class="pk-item" data-search="{{ $p->code }} {{ $p->full_name }} {{ $p->jobTitle->name ?? '' }} {{ $p->department->name ?? '' }}">
                    <input type="checkbox" name="to[]" value="{{ $p->id }}">
                    <span class="pk-name">{{ $p->code }} — {{ $p->full_name }} <small>{{ $p->jobTitle->name ?? '' }}</small></span>
                    <span class="pk-check">✓</span>
                  </label>
                  @endif
                @endforeach
              </div>
            </div>
            <small style="color:var(--muted)">روی نام هر نفر ضربه بزنید تا با علامت ✓ انتخاب شود.</small>
          </div>

          {{-- ═══ گیرنده گروهی: واحد یا سِمت ═══ --}}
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
          <small style="color:var(--muted);margin-top:-6px">گیرنده گروهی به انتخاب‌های فردی بالا «اضافه» می‌شود.</small>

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
              <select name="category" id="f-category" required>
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
          <div><label>موضوع *</label><input name="subject" id="f-subject" required placeholder="درخواست تعمیر دستگاه / درخواست مرخصی ساعتی / ..."></div>
          <div><label>متن نامه *</label><textarea name="body" id="f-body" rows="7" required placeholder="با سلام و احترام؛&#10;بدین‌وسیله به استحضار می‌رساند ..."></textarea></div>
          <div><label>پیوست‌ها (تا ۵ فایل — PDF/عکس/اکسل هرکدام تا ۱۰MB)</label><input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.xlsx,.docx,.zip"></div>
          <div style="display:flex;gap:8px">
            <button class="btn btn-gold" style="flex:1" name="save_mode" value="send">📨 ثبت و ارسال نامه</button>
            <button class="btn btn-outline" name="save_mode" value="draft" formnovalidate id="btn-draft">💾 ذخیره پیش‌نویس</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
      <a href="{{ route('correspondence.index', ['box' => 'inbox']) }}" class="btn btn-sm {{ $box=='inbox'?'btn-gold':'btn-outline' }}">📥 دریافتی @if($unread)<span class="badge b-red">{{ $unread }}</span>@endif</a>
      <a href="{{ route('correspondence.index', ['box' => 'sent']) }}" class="btn btn-sm {{ $box=='sent'?'btn-gold':'btn-outline' }}">📤 ارسالی من</a>
      <a href="{{ route('correspondence.index', ['box' => 'drafts']) }}" class="btn btn-sm {{ $box=='drafts'?'btn-gold':'btn-outline' }}">💾 پیش‌نویس‌ها @if($draftCount)<span class="badge b-gold">{{ $draftCount }}</span>@endif</a>
      <a href="{{ route('correspondence.index', ['box' => 'archive']) }}" class="btn btn-sm {{ $box=='archive'?'btn-gold':'btn-outline' }}">🗃 بایگانی</a>
      @if($isManager)
        <a href="{{ route('correspondence.index', ['box' => 'all']) }}" class="btn btn-sm {{ $box=='all'?'btn-gold':'btn-outline' }}">🗂 همه نامه‌ها (مدیریتی)</a>
        <a href="{{ route('correspondence.templates') }}" class="btn btn-sm btn-outline">📋 قالب‌ها</a>
      @endif
    </div>

    {{-- ═══ جستجو / فیلتر کارتابل ═══ --}}
    <div style="padding:10px 14px;border-bottom:1px solid var(--border);background:#f8fafc">
      <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
        <input type="hidden" name="box" value="{{ $box }}">
        <div style="flex:2;min-width:150px"><label>جستجو</label><input name="search" value="{{ request('search') }}" placeholder="موضوع، متن یا شماره اندیکاتور..."></div>
        <div style="flex:1;min-width:100px"><label>نوع</label>
          <select name="category"><option value="">همه</option>
            @foreach(['request'=>'درخواست','report'=>'گزارش','coordination'=>'هماهنگی','other'=>'سایر'] as $cv=>$cl)
              <option value="{{ $cv }}" @selected(request('category')==$cv)>{{ $cl }}</option>
            @endforeach
          </select>
        </div>
        <div style="flex:1;min-width:90px"><label>فوریت</label>
          <select name="priority"><option value="">همه</option>
            @foreach(['normal'=>'عادی','urgent'=>'فوری','instant'=>'آنی'] as $pv=>$pl)
              <option value="{{ $pv }}" @selected(request('priority')==$pv)>{{ $pl }}</option>
            @endforeach
          </select>
        </div>
        @if($box === 'all' || $box === 'inbox' || $box === 'archive')
        <div style="flex:1;min-width:120px"><label>فرستنده</label>
          <select name="sender_id"><option value="">همه</option>
            @foreach($personnel as $p)<option value="{{ $p->id }}" @selected(request('sender_id')==$p->id)>{{ $p->full_name }}</option>@endforeach
          </select>
        </div>
        @endif
        <div style="min-width:95px"><label>از تاریخ</label><input name="from_date" value="{{ request('from_date') }}" placeholder="1405/01/01"></div>
        <div style="min-width:95px"><label>تا تاریخ</label><input name="to_date" value="{{ request('to_date') }}" placeholder="1405/12/29"></div>
        <button class="btn btn-sm btn-primary">🔍 فیلتر</button>
        @if(request()->hasAny(['search','category','priority','from_date','to_date','sender_id']))
          <a href="{{ route('correspondence.index', ['box' => $box]) }}" class="btn btn-sm btn-outline">✖ حذف فیلتر</a>
        @endif
      </form>
    </div>

    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        @if($box === 'drafts')
          <tr><th>اندیکاتور</th><th>موضوع</th><th>گیرندگان انتخابی</th><th>نوع</th><th>تاریخ</th><th></th></tr>
          @forelse($rows as $l)
          <tr>
            <td><span class="badge b-gray">{{ $l->indicator_no }}</span></td>
            <td><a href="{{ route('correspondence.draft.edit', $l) }}" style="color:var(--navy);font-weight:700">{{ $l->subject }}</a></td>
            <td style="font-size:12px">{{ $l->toRecipients->map(fn($rc) => $rc->personnel->full_name ?? '')->implode('، ') ?: '—' }}</td>
            <td>{{ $l->categoryLabel() }}</td>
            <td>{{ $l->jdate }}</td>
            <td style="white-space:nowrap">
              <a class="btn btn-sm btn-gold" href="{{ route('correspondence.draft.edit', $l) }}">✏️ ویرایش / ارسال</a>
              <form method="POST" action="{{ route('correspondence.draft.destroy', $l) }}" style="display:inline" onsubmit="return confirm('پیش‌نویس حذف شود؟')">@csrf @method('DELETE')
                <button class="btn btn-sm btn-danger">🗑</button>
              </form>
            </td>
          </tr>
          @empty
          <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:30px">پیش‌نویسی ندارید.</td></tr>
          @endforelse
        @elseif($box === 'sent' || $box === 'all')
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
              @if($rc->kind === 'ref' && $rc->due_jdate)<div style="font-size:11px;color:#b45309">⏰ مهلت اقدام: {{ $rc->due_jdate }} @if($rc->action_status==='done')<span class="badge b-green">اقدام شد ✓</span>@endif</div>@endif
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

/* اعتبارسنجی سمت کاربر: حداقل یک گیرنده (فردی یا گروهی) — پیش‌نویس معاف است */
(function () {
  var form = document.getElementById('letter-form');
  if (!form) return;
  var mode = 'send';
  form.querySelectorAll('button[name=save_mode]').forEach(function (b) {
    b.addEventListener('click', function () { mode = this.value; });
  });
  form.addEventListener('submit', function (e) {
    if (mode === 'draft') return; // پیش‌نویس بدون گیرنده هم ذخیره می‌شود
    var pkTo = document.getElementById('pk-to');
    var hasGroup = form.querySelector('[name=to_dept]').value || form.querySelector('[name=to_jobtitle]').value;
    if (pkTo && !pkTo.querySelector('input:checked') && !hasGroup) {
      e.preventDefault();
      alert('لطفاً حداقل یک گیرنده (فردی یا گروهی) انتخاب کنید.');
      pkTo.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });
})();

/* قالب آماده: پر کردن خودکار موضوع/متن/نوع */
(function () {
  var sel = document.getElementById('tpl-select');
  if (!sel) return;
  sel.addEventListener('change', function () {
    var opt = this.options[this.selectedIndex];
    if (!opt.value) return;
    var subj = document.getElementById('f-subject'), body = document.getElementById('f-body'), cat = document.getElementById('f-category');
    if (opt.dataset.subject && (!subj.value || confirm('موضوع فعلی با قالب جایگزین شود؟'))) subj.value = opt.dataset.subject;
    if (opt.dataset.body) body.value = opt.dataset.body;
    if (opt.dataset.category) cat.value = opt.dataset.category;
  });
})();
</script>

@endsection
