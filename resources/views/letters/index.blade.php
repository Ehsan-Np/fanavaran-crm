@extends('layouts.app')
@section('title', 'نامه‌نگاری اداری (دبیرخانه)')
@section('content')

{{-- ═══ هشدار پیگیری‌های سررسیدشده ═══ --}}
@if($followupDue->count())
<div class="card" style="border-right:4px solid var(--red);margin-bottom:16px">
  <div class="card-h">⏰ نامه‌های نیازمند پیگیری ({{ $followupDue->count() }}) — مهلت پاسخ گذشته و پاسخی ثبت نشده</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>شماره</th><th>گیرنده</th><th>موضوع</th><th>تایید</th><th>مهلت پیگیری</th><th></th></tr>
      @foreach($followupDue as $fl)
      <tr>
        <td><strong>{{ $fl->letter_no }}</strong></td>
        <td>{{ Str::limit($fl->recipient, 30) }}</td>
        <td><a href="{{ route('letters.show', $fl) }}">{{ Str::limit($fl->subject, 40) }}</a></td>
        <td>{{ $fl->approved_at ? \Morilog\Jalali\Jalalian::fromDateTime($fl->approved_at)->format('Y/m/d') : '—' }}</td>
        <td><span class="badge b-red">{{ $fl->followup_days }} روز — سررسید شده</span></td>
        <td>
          <form method="POST" action="{{ route('letters.followup.done', $fl) }}" style="display:inline">@csrf
            <button class="btn btn-sm btn-gold">✔ پاسخ رسید</button>
          </form>
        </td>
      </tr>
      @endforeach
    </table>
  </div>
</div>
@endif

{{-- ═══ تب‌های دبیرخانه ═══ --}}
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
  <a href="{{ route('letters.index', ['dir' => 'out']) }}" class="btn {{ $dir=='out'?'btn-gold':'btn-outline' }}">📤 نامه‌های صادره</a>
  <a href="{{ route('letters.index', ['dir' => 'in']) }}" class="btn {{ $dir=='in'?'btn-gold':'btn-outline' }}">📥 دبیرخانه وارده</a>
  <a href="{{ route('letters.index', ['dir' => 'followup']) }}" class="btn {{ $dir=='followup'?'btn-gold':'btn-outline' }}">⏰ در حال پیگیری</a>
</div>

<div class="grid g2" style="grid-template-columns: 440px 1fr">
  <div class="card" style="align-self:flex-start">
    @if($dir === 'in')
    {{-- ═══ فرم ثبت نامه وارده (دبیرخانه) ═══ --}}
    <div class="card-h">📥 ثبت نامه وارده <span class="badge b-gold">{{ $nextIncoming }}</span></div>
    <div class="card-b">
      <form method="POST" action="{{ route('letters.incoming.store') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>فرستنده (شخص/شرکت) *</label><input name="recipient" required placeholder="اداره کل شیلات هرمزگان / شرکت ..."></div>
          <div><label>انتخاب از دفترچه طرف‌های مکاتبه</label>
            <select name="party_key" onchange="if(this.value){this.form.recipient.value=this.options[this.selectedIndex].dataset.name}">
              <option value="">— دستی (فیلد بالا) —</option>
              @foreach($parties as $pt)<option value="{{ $pt['key'] }}" data-name="{{ $pt['name'] }}">{{ $pt['label'] }}</option>@endforeach
            </select>
          </div>
          <div><label>موضوع *</label><input name="subject" required></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>شماره نامه فرستنده</label><input name="external_no" placeholder="۱۲۳/الف"></div>
            <div style="flex:1"><label>تاریخ نامه فرستنده</label><input name="external_jdate" placeholder="1405/05/20"></div>
          </div>
          <div><label>زنجیره مکاتبات (اختیاری)</label>
            <div style="display:flex;gap:8px">
              <select name="ref_type" style="flex:1"><option value="">—</option><option value="reply">پاسخ به</option><option value="atf">عطف به</option><option value="peyro">پیرو</option></select>
              <select name="ref_letter_id" style="flex:2"><option value="">— نامه مرجع —</option>
                @foreach($chainable as $ch)<option value="{{ $ch->id }}">{{ $ch->letter_no }} — {{ Str::limit($ch->subject, 30) }}</option>@endforeach
              </select>
            </div>
          </div>
          <div><label>پرونده موضوعی (اختیاری)</label><input name="dossier" list="dossier-list" placeholder="مکاتبات شیلات / پرونده گمرک ..."></div>
          <datalist id="dossier-list">@foreach($dossiers as $d)<option value="{{ $d }}">@endforeach</datalist>
          <div><label>اسکن نامه (PDF/عکس تا ۱۵MB)</label><input type="file" name="scan" accept=".pdf,.jpg,.jpeg,.png"></div>
          <div><label>خلاصه/متن (اختیاری)</label><textarea name="body" rows="3"></textarea></div>
          <div style="border-top:1px dashed var(--border);padding-top:8px">
            <label>↪ ارجاع داخلی به کارتابل (اختیاری)</label>
            <select name="assign_to"><option value="">— بدون ارجاع —</option>
              @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
            </select>
            <input name="assign_note" placeholder="دستور اقدام (اختیاری)" style="margin-top:6px">
          </div>
          <button class="btn btn-gold">📥 ثبت در دبیرخانه</button>
        </div>
      </form>
    </div>
    @else
    {{-- ═══ فرم نامه صادره ═══ --}}
    <div class="card-h">نامه جدید <span class="badge b-gold">شماره بعدی: {{ $nextNo }}</span></div>
    <div class="card-b">
      @unless($letterheads->count())
        <div class="alert alert-err">ابتدا از بخش <a href="{{ route('letters.letterheads') }}">سربرگ‌ها</a> یک سربرگ ثبت کنید.</div>
      @endunless
      <form method="POST" action="{{ route('letters.store') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:10px">
          @if($templates->count())
          <div><label>📋 قالب آماده (اختیاری)</label>
            <select id="tpl-select">
              <option value="">— بدون قالب —</option>
              @foreach($templates as $tpl)<option value="{{ $tpl->id }}" data-subject="{{ $tpl->subject }}" data-body="{{ $tpl->body }}">{{ $tpl->title }}</option>@endforeach
            </select>
          </div>
          @endif
          <div><label>شماره نامه (خالی = خودکار {{ $nextNo }})</label><input name="letter_no" placeholder="{{ $nextNo }}"></div>
          <div><label>گیرنده *</label><input name="recipient" id="f-recipient" placeholder="جناب آقای مهندس ... / شرکت ..." required></div>
          <div><label>انتخاب از دفترچه طرف‌های مکاتبه</label>
            <select name="party_key" onchange="if(this.value){document.getElementById('f-recipient').value=this.options[this.selectedIndex].dataset.name}">
              <option value="">— دستی (فیلد بالا) —</option>
              @foreach($parties as $pt)<option value="{{ $pt['key'] }}" data-name="{{ $pt['name'] }}">{{ $pt['label'] }}</option>@endforeach
            </select>
          </div>
          <div><label>موضوع *</label><input name="subject" id="f-subject" required></div>
          <div><label>زنجیره مکاتبات (اختیاری)</label>
            <div style="display:flex;gap:8px">
              <select name="ref_type" style="flex:1"><option value="">—</option><option value="reply">پاسخ به</option><option value="atf">عطف به</option><option value="peyro">پیرو</option></select>
              <select name="ref_letter_id" style="flex:2"><option value="">— نامه مرجع —</option>
                @foreach($chainable as $ch)<option value="{{ $ch->id }}">{{ $ch->direction=='in' ? ($ch->incoming_no ?: $ch->letter_no) : $ch->letter_no }} — {{ Str::limit($ch->subject, 28) }}</option>@endforeach
              </select>
            </div>
          </div>
          <div><label>متن نامه *</label><textarea name="body" id="f-body" rows="8" placeholder="با سلام و احترام؛&#10;..." required></textarea></div>
          <div><label>رونوشت‌ها (هر خط یک نام — اختیاری)</label><textarea name="cc_names" rows="2" placeholder="مدیر محترم امور مالی&#10;بایگانی"></textarea></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>سربرگ *</label>
              <select name="letterhead_id" required>
                @foreach($letterheads as $lh)<option value="{{ $lh->id }}">{{ $lh->name }} ({{ $lh->paper_size }})</option>@endforeach
              </select>
            </div>
            <div style="flex:1"><label>شرح پیوست</label><input name="attachment_note" placeholder="ندارد" value="ندارد"></div>
          </div>
          <div><label>فایل‌های پیوست (تا ۵ فایل — PDF/عکس/اکسل هرکدام تا ۱۰MB)</label><input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.xlsx,.docx,.zip"></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>امضاکننده</label>
              <select name="signature_id"><option value="">— بدون امضا —</option>
                @foreach($signatures as $sig)<option value="{{ $sig->id }}">{{ $sig->title }} — {{ $sig->personnel->full_name ?? '' }}</option>@endforeach
              </select>
            </div>
            <div style="flex:1"><label>امضاکننده دوم</label>
              <select name="signature2_id"><option value="">— ندارد —</option>
                @foreach($signatures as $sig)<option value="{{ $sig->id }}">{{ $sig->title }} — {{ $sig->personnel->full_name ?? '' }}</option>@endforeach
              </select>
            </div>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>تهیه‌کننده</label>
              <select name="created_by_personnel"><option value="">—</option>
                @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endforeach
              </select>
            </div>
            <div style="flex:1"><label>یادآوری پیگیری (روز — ۰ = ندارد)</label><input name="followup_days" type="number" min="0" max="90" value="0"></div>
          </div>
          <div><label>پرونده موضوعی (اختیاری)</label><input name="dossier" list="dossier-list2" placeholder="مکاتبات بانک / پرونده گمرک ..."></div>
          <datalist id="dossier-list2">@foreach($dossiers as $d)<option value="{{ $d }}">@endforeach</datalist>
          <button class="btn btn-gold">ثبت نامه (پیش‌نویس)</button>
        </div>
      </form>
    </div>
    @endif
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:8px;flex-wrap:wrap">
        <input type="hidden" name="dir" value="{{ $dir }}">
        <input name="search" value="{{ request('search') }}" placeholder="شماره، موضوع، طرف مکاتبه..." style="width:180px">
        <select name="status" style="width:150px"><option value="">همه وضعیت‌ها</option>
          @foreach(['draft','pending_approval','approved','rejected'] as $s)
            <option value="{{ $s }}" @selected(request('status')==$s)>{{ \App\Models\Letter::statusLabel($s) }}</option>
          @endforeach
        </select>
        <select name="dossier" style="width:140px"><option value="">همه پرونده‌ها</option>
          @foreach($dossiers as $d)<option value="{{ $d }}" @selected(request('dossier')==$d)>{{ $d }}</option>@endforeach
        </select>
        <button class="btn btn-sm btn-primary">فیلتر</button>
      </form>
      <span>{{ $letters->total() }} نامه</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        @if($dir === 'in')
        <tr><th>شماره وارده</th><th>تاریخ ثبت</th><th>فرستنده</th><th>موضوع</th><th>شماره/تاریخ فرستنده</th><th>پرونده</th><th></th></tr>
        @forelse($letters as $l)
        <tr>
          <td><strong>{{ $l->incoming_no }}</strong></td>
          <td>{{ $l->jdate }}</td>
          <td>{{ Str::limit($l->recipient, 28) }}@if($l->partyName())<div style="font-size:10.5px;color:var(--muted)">{{ $l->partyName() }}</div>@endif</td>
          <td><a href="{{ route('letters.show', $l) }}" style="color:var(--navy);font-weight:600">{{ Str::limit($l->subject, 38) }}</a>
            @if($l->ref_type && $l->refLetter)<div style="font-size:10.5px;color:var(--muted)">🔗 {{ $l->refTypeLabel() }} {{ $l->refLetter->letter_no }}</div>@endif
          </td>
          <td style="font-size:11.5px">{{ $l->external_no ?: '—' }}<br>{{ $l->external_jdate }}</td>
          <td>@if($l->dossier)<span class="badge b-blue">{{ $l->dossier }}</span>@endif</td>
          <td style="white-space:nowrap">
            @if($l->scan_path)<a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($l->scan_path) }}" target="_blank">🖼 اسکن</a>@endif
            <a class="btn btn-sm btn-outline" href="{{ route('letters.show', $l) }}">مشاهده</a>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">نامه وارده‌ای ثبت نشده</td></tr>
        @endforelse
        @else
        <tr><th>شماره</th><th>تاریخ</th><th>گیرنده</th><th>موضوع</th><th>زنجیره</th><th>وضعیت</th><th></th></tr>
        @forelse($letters as $l)
        <tr>
          <td><strong>{{ $l->letter_no }}</strong>@if($l->followup_days > 0 && !$l->followup_done_at)<div style="font-size:10px;color:#b45309">⏰ پیگیری {{ $l->followup_days }} روزه</div>@endif</td>
          <td>{{ $l->jdate }}</td>
          <td>{{ Str::limit($l->recipient, 26) }}@if($l->partyName())<div style="font-size:10.5px;color:var(--muted)">{{ $l->partyName() }}</div>@endif</td>
          <td><a href="{{ route('letters.show', $l) }}" style="color:var(--navy);font-weight:600">{{ Str::limit($l->subject, 36) }}</a>
            @if($l->dossier)<span class="badge b-blue" style="font-size:10px">{{ $l->dossier }}</span>@endif
          </td>
          <td style="font-size:11px">@if($l->ref_type && $l->refLetter)🔗 {{ $l->refTypeLabel() }} {{ $l->refLetter->letter_no }}@else — @endif</td>
          <td><span class="badge {{ $l->status=='approved'?'b-green':($l->status=='rejected'?'b-red':($l->status=='pending_approval'?'b-gold':'b-gray')) }}">{{ \App\Models\Letter::statusLabel($l->status) }}</span></td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-outline" href="{{ route('letters.show', $l) }}">مشاهده</a>
            @if($l->status === 'approved')<a class="btn btn-sm btn-gold" href="{{ route('letters.print', $l) }}" target="_blank">🖨</a>@endif
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">نامه‌ای ثبت نشده</td></tr>
        @endforelse
        @endif
      </table>
    </div>
  </div>
</div>
{{ $letters->links() }}

<script>
(function () {
  var sel = document.getElementById('tpl-select');
  if (!sel) return;
  sel.addEventListener('change', function () {
    var opt = this.options[this.selectedIndex];
    if (!opt.value) return;
    if (opt.dataset.subject) document.getElementById('f-subject').value = opt.dataset.subject;
    if (opt.dataset.body) document.getElementById('f-body').value = opt.dataset.body;
  });
})();
</script>
@endsection
