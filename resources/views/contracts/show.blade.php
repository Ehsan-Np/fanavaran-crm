@extends('layouts.app')
@section('title', 'ویرایش قرارداد ' . $contract->contract_no . ' — ' . ($contract->personnel->full_name ?? ''))
@section('content')

<style>
  .editor-toolbar { display:flex; gap:4px; flex-wrap:wrap; padding:8px; background:#f8fafc; border:1px solid var(--border); border-radius:8px 8px 0 0; }
  .editor-toolbar button { padding:6px 11px; border:1px solid var(--border); background:#fff; border-radius:5px; cursor:pointer; font-family:inherit; font-size:13px; }
  .editor-toolbar button:hover { background:#eef2f7; border-color:var(--navy); }
  .editor-body { min-height:480px; max-height:640px; overflow-y:auto; padding:24px 30px; border:1px solid var(--border); border-top:none; border-radius:0 0 8px 8px; background:#fff; line-height:2.2; font-size:14px; }
  .editor-body:focus { outline:2px solid rgba(30,58,95,.25); }
  .editor-body h2, .editor-body h3 { margin:10px 0; }
  .editor-body h4 { color:var(--navy); margin:14px 0 6px; }
  .editor-body p { margin-bottom:8px; text-align:justify; }
  .editor-body table { width:100%; border-collapse:collapse; }
  .editor-body td { border:none; padding:8px; }
  .var-chip { display:inline-block; background:#e8f0fb; color:var(--navy); border:1px solid #b8d4f0; border-radius:14px; padding:3px 11px; font-size:11.5px; cursor:pointer; margin:2px; }
  .var-chip:hover { background:var(--navy); color:#fff; }
  mark.var-token { background:#fff3cd; padding:0 3px; border-radius:3px; }
</style>

<div class="grid g2" style="grid-template-columns: 1fr 320px">
  <div>
    <div class="card">
      <div class="card-h">✍️ ویرایشگر قرارداد — {{ $contract->personnel->full_name ?? '' }}
        <span class="badge {{ $contract->status=='signed'?'b-green':($contract->status=='rejected'?'b-red':'b-gray') }}">{{ \App\Models\Contract::statusLabel($contract->status) }}</span>
      </div>
      <div class="card-b">
        <form method="POST" action="{{ route('contracts.update', $contract) }}" id="contractForm">
          @csrf @method('PUT')
          <input type="hidden" name="is_html" value="1">
          <div class="frm" style="grid-template-columns:1fr 1fr 1fr;margin-bottom:12px">
            <div><label>عنوان *</label><input name="title" value="{{ $contract->title }}" required @disabled($contract->status==='signed')></div>
            <div><label>شماره قرارداد</label><input name="contract_no" value="{{ $contract->contract_no }}" @disabled($contract->status==='signed')></div>
            <div><label>حقوق ماهانه (ریال)</label><input name="monthly_wage" type="number" value="{{ (int)$contract->monthly_wage }}" @disabled($contract->status==='signed')></div>
            <div><label>از تاریخ (شمسی)</label><input name="start_jdate" value="{{ $contract->start_date ? \Morilog\Jalali\Jalalian::fromDateTime($contract->start_date)->format('Y/m/d') : '' }}" @disabled($contract->status==='signed')></div>
            <div><label>تا تاریخ (شمسی)</label><input name="end_jdate" value="{{ $contract->end_date ? \Morilog\Jalali\Jalalian::fromDateTime($contract->end_date)->format('Y/m/d') : '' }}" @disabled($contract->status==='signed')></div>
          </div>

          @if($contract->status !== 'signed')
          <div class="editor-toolbar">
            <button type="button" onclick="fmt('bold')" title="پررنگ"><b>B</b></button>
            <button type="button" onclick="fmt('italic')" title="مورب"><i>I</i></button>
            <button type="button" onclick="fmt('underline')" title="زیرخط"><u>U</u></button>
            <button type="button" onclick="fmt('strikeThrough')" title="خط‌خورده"><s>S</s></button>
            <span style="border-right:1px solid var(--border);margin:0 4px"></span>
            <button type="button" onclick="fmt('formatBlock','h2')">عنوان ۱</button>
            <button type="button" onclick="fmt('formatBlock','h4')">عنوان ماده</button>
            <button type="button" onclick="fmt('formatBlock','p')">متن عادی</button>
            <span style="border-right:1px solid var(--border);margin:0 4px"></span>
            <button type="button" onclick="fmt('insertUnorderedList')">• لیست</button>
            <button type="button" onclick="fmt('insertOrderedList')">۱. لیست</button>
            <span style="border-right:1px solid var(--border);margin:0 4px"></span>
            <button type="button" onclick="fmt('justifyRight')">راست</button>
            <button type="button" onclick="fmt('justifyCenter')">وسط</button>
            <button type="button" onclick="fmt('justifyFull')">تراز کامل</button>
            <span style="border-right:1px solid var(--border);margin:0 4px"></span>
            <button type="button" onclick="fmt('hiliteColor','#fff3cd')">🖍 هایلایت</button>
            <button type="button" onclick="fmt('removeFormat')">پاک‌کردن قالب</button>
            <button type="button" onclick="fmt('undo')">↩ واگرد</button>
            <button type="button" onclick="fmt('redo')">↪ ازنو</button>
          </div>
          @endif

          <div class="editor-body" id="editor" contenteditable="{{ $contract->status !== 'signed' ? 'true' : 'false' }}">{!! $contract->is_html ? $contract->body : nl2br(e($contract->body)) !!}</div>
          <textarea name="body" id="bodyField" style="display:none"></textarea>

          @if($contract->status !== 'signed')
          <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
            <button class="btn btn-gold" onclick="syncBody()">💾 ذخیره قرارداد</button>
            <a class="btn btn-outline" href="{{ route('contracts.print', $contract) }}" target="_blank">🖨 پیش‌نمایش چاپ</a>
            <a class="btn btn-outline" href="{{ route('contracts.index') }}">← بازگشت</a>
          </div>
          @else
          <div class="alert alert-ok" style="margin-top:12px">این قرارداد امضا شده و قابل ویرایش نیست.
            <a class="btn btn-sm btn-outline" href="{{ route('contracts.print', $contract) }}" target="_blank">🖨 چاپ</a>
          </div>
          @endif
        </form>
      </div>
    </div>
  </div>

  <div>
    <div class="card" style="align-self:flex-start">
      <div class="card-h">🏷 متغیرهای خودکار</div>
      <div class="card-b">
        <div style="font-size:12px;color:var(--muted);margin-bottom:8px">کلیک کنید تا در محل مکان‌نما درج شود — هنگام ذخیره با اطلاعات واقعی <strong>{{ $contract->personnel->full_name ?? '' }}</strong> جایگزین نمی‌شود (متغیر می‌ماند) مگر از قالب استفاده کنید. برای جایگذاری فوری، دکمه زیر را بزنید.</div>
        <div style="max-height:280px;overflow-y:auto">
          @foreach($variables as $var => $label)
            <span class="var-chip" onclick="insertVar('{{ $var }}')" title="{{ $label }}">{{ $var }}</span>
          @endforeach
        </div>
        <button type="button" class="btn btn-primary" style="width:100%;margin-top:10px" onclick="fillVars()">⚡ جایگذاری متغیرها با اطلاعات {{ $contract->personnel->first_name ?? '' }}</button>
      </div>
    </div>

    <div class="card">
      <div class="card-h">📄 بارگذاری از قالب</div>
      <div class="card-b">
        <select id="tplSelect" style="margin-bottom:8px">
          @foreach($templates as $tpl)<option value="{{ $tpl->id }}">{{ $tpl->name }}{{ $tpl->is_default ? ' ⭐' : '' }}</option>@endforeach
        </select>
        <button type="button" class="btn btn-outline" style="width:100%" onclick="loadTemplate()">بارگذاری قالب + جایگذاری خودکار اطلاعات</button>
        <div style="font-size:11.5px;color:var(--muted);margin-top:8px">⚠ متن فعلی ویرایشگر جایگزین می‌شود.</div>
      </div>
    </div>

    <div class="card">
      <div class="card-h">مشخصات طرف قرارداد</div>
      <div class="card-b" style="font-size:12.5px;line-height:2.2">
        <strong>{{ $contract->personnel->full_name ?? '' }}</strong> — {{ $contract->personnel->jobTitle->name ?? '—' }}<br>
        کد ملی: {{ $contract->personnel->national_code ?? '—' }} | فرزند: {{ $contract->personnel->father_name ?? '—' }}<br>
        موبایل: {{ $contract->personnel->phone ?? '—' }} | حساب: {{ $contract->personnel->bank_account ?? '—' }}
      </div>
    </div>
  </div>
</div>

<script>
const editor = document.getElementById('editor');
function fmt(cmd, val) { editor.focus(); document.execCommand(cmd, false, val || null); }
function syncBody() { document.getElementById('bodyField').value = editor.innerHTML; }
document.getElementById('contractForm').addEventListener('submit', syncBody);

function insertVar(v) {
  editor.focus();
  document.execCommand('insertText', false, v);
}

const personData = {!! json_encode([
  '{نام_کامل}' => $contract->personnel->full_name ?? '',
  '{نام}' => $contract->personnel->first_name ?? '',
  '{نام_خانوادگی}' => $contract->personnel->last_name ?? '',
  '{نام_پدر}' => $contract->personnel->father_name ?? '.........',
  '{کد_ملی}' => $contract->personnel->national_code ?? '',
  '{شماره_شناسنامه}' => $contract->personnel->id_number ?? '.........',
  '{تاریخ_تولد}' => $contract->personnel->birth_date ? \Morilog\Jalali\Jalalian::fromDateTime($contract->personnel->birth_date)->format('Y/m/d') : '.........',
  '{وضعیت_تاهل}' => \App\Models\Personnel::maritalLabel($contract->personnel->marital_status ?? null),
  '{تعداد_فرزند}' => (string)($contract->personnel ? $contract->personnel->children()->count() : 0),
  '{شماره_تماس}' => $contract->personnel->phone ?? '.........',
  '{آدرس}' => $contract->personnel->address ?? '.........',
  '{سمت}' => $contract->personnel->jobTitle->name ?? '.........',
  '{واحد}' => $contract->personnel->department->name ?? '.........',
  '{کد_پرسنلی}' => $contract->personnel->code ?? '',
  '{شماره_حساب}' => $contract->personnel->bank_account ?? '.........',
  '{بانک}' => $contract->personnel->bank_name ?? '.........',
  '{شبا}' => $contract->personnel->iban ?? '.........',
  '{تاریخ_استخدام}' => $contract->personnel->hire_date ? \Morilog\Jalali\Jalalian::fromDateTime($contract->personnel->hire_date)->format('Y/m/d') : '.........',
  '{تاریخ_امروز}' => \Morilog\Jalali\Jalalian::now()->format('Y/m/d'),
  '{شماره_قرارداد}' => $contract->contract_no,
], JSON_UNESCAPED_UNICODE) !!};

function fillVars() {
  let html = editor.innerHTML;
  for (const [k, v] of Object.entries(personData)) {
    html = html.split(k).join(v);
  }
  // متغیرهای تاریخ قرارداد از فیلدهای فرم
  const sj = document.querySelector('[name=start_jdate]').value || '.........';
  const ej = document.querySelector('[name=end_jdate]').value || '.........';
  const mw = document.querySelector('[name=monthly_wage]').value;
  html = html.split('{شروع_قرارداد}').join(sj).split('{پایان_قرارداد}').join(ej);
  html = html.split('{حقوق_ماهانه}').join(mw ? Number(mw).toLocaleString('fa-IR') : '.........');
  editor.innerHTML = html;
}

async function loadTemplate() {
  const res = await fetch('{{ route("contracts.templates.preview") }}', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}'},
    body: JSON.stringify({
      template_id: document.getElementById('tplSelect').value,
      personnel_id: {{ $contract->personnel_id }},
      start_jdate: document.querySelector('[name=start_jdate]').value,
      end_jdate: document.querySelector('[name=end_jdate]').value,
    })
  });
  if (res.ok) {
    const d = await res.json();
    editor.innerHTML = d.body;
  } else alert('خطا در بارگذاری قالب');
}
</script>

{{-- ═══ داور مرضی‌الطرفین (شرط داوری) ═══ --}}
<div class="card">
  <div class="card-h">⚖ داور مرضی‌الطرفین — شرط داوری قرارداد (ماده ۴۵۵ ق.آیین دادرسی مدنی)</div>
  <div class="card-b">
    <div style="font-size:12px;color:var(--muted);margin-bottom:10px">در صورت درج شرط داوری، اختلافات ابتدا به داور منتخب طرفین ارجاع می‌شود. توجه: طبق ماده ۱۵۷ قانون کار، رسیدگی به دعاوی «رابطه کارگری» در صلاحیت هیئت‌های تشخیص/حل اختلاف اداره کار است و شرط داوری صرفاً برای اختلافات مدنی/قراردادیِ خارج از رابطه کار (تضامین، خسارات و...) قابل استناد است.</div>
    <form method="POST" action="{{ route('contracts.arbitrator', $contract) }}">
      @csrf
      <div class="frm">
        <div><label>نام و نام خانوادگی داور</label><input name="arbitrator_name" value="{{ old('arbitrator_name', $contract->arbitrator_name) }}"></div>
        <div><label>کد ملی داور</label><input name="arbitrator_national" value="{{ old('arbitrator_national', $contract->arbitrator_national) }}" maxlength="10"></div>
        <div><label>تلفن داور</label><input name="arbitrator_phone" value="{{ old('arbitrator_phone', $contract->arbitrator_phone) }}"></div>
        <div class="full"><label>نشانی داور</label><input name="arbitrator_address" value="{{ old('arbitrator_address', $contract->arbitrator_address) }}"></div>
        <div class="full"><label>شرح شرط داوری (اختیاری)</label><textarea name="arbitrator_notes" rows="2" placeholder="مثلاً: کلیه اختلافات ناشی از تضامین این قرارداد ابتدا به داوری آقای/خانم ... ارجاع می‌گردد و رای ایشان برای طرفین لازم‌الاجراست.">{{ old('arbitrator_notes', $contract->arbitrator_notes) }}</textarea></div>
      </div>
      <button class="btn btn-primary" style="margin-top:10px">💾 ذخیره اطلاعات داور</button>
    </form>
  </div>
</div>

{{-- ═══ ضامنین و تضامین قرارداد ═══ --}}
<div class="card">
  <div class="card-h">🛡 ضامنین و تضامین قرارداد ({{ $contract->guarantors->count() }})</div>
  <div class="card-b">
    <form method="POST" action="{{ route('contracts.guarantors.add', $contract) }}">
      @csrf
      <div class="frm">
        <div><label>نام و نام خانوادگی ضامن *</label><input name="full_name" required></div>
        <div><label>نام پدر</label><input name="father_name"></div>
        <div><label>کد ملی</label><input name="national_code" maxlength="10"></div>
        <div><label>تلفن</label><input name="phone"></div>
        <div><label>نسبت با پرسنل</label><input name="relation" placeholder="پدر / برادر / دوست و..."></div>
        <div><label>شغل ضامن</label><input name="job"></div>
        <div class="full"><label>نشانی ضامن</label><input name="address"></div>
        <div><label>نوع تضمین</label>
          <select name="guarantee_type">
            @foreach(\App\Models\ContractGuarantor::GUARANTEE_TYPES as $gk => $gv)
            <option value="{{ $gk }}">{{ $gv }}</option>
            @endforeach
          </select>
        </div>
        <div><label>شماره چک/سفته/سند</label><input name="doc_number"></div>
        <div><label>بانک (برای چک)</label><input name="bank_name"></div>
        <div><label>مبلغ تضمین (ریال)</label><input name="amount" type="number" min="0"></div>
        <div class="full"><label>توضیحات</label><input name="notes"></div>
      </div>
      <button class="btn btn-primary" style="margin-top:10px">+ افزودن ضامن</button>
    </form>

    @if($contract->guarantors->count())
    <table style="margin-top:14px">
      <tr><th>ضامن</th><th>کد ملی</th><th>نسبت</th><th>تلفن</th><th>نوع تضمین</th><th>شماره سند</th><th>مبلغ (ریال)</th><th></th></tr>
      @foreach($contract->guarantors as $g)
      <tr>
        <td><strong>{{ $g->full_name }}</strong>{{ $g->father_name ? ' فرزند ' . $g->father_name : '' }}</td>
        <td>{{ $g->national_code ?: '—' }}</td>
        <td>{{ $g->relation ?: '—' }}</td>
        <td>{{ $g->phone ?: '—' }}</td>
        <td>{{ $g->guarantee_type_label }}{{ $g->bank_name ? ' — ' . $g->bank_name : '' }}</td>
        <td>{{ $g->doc_number ?: '—' }}</td>
        <td class="money">{{ number_format($g->amount) }}</td>
        <td>
          <form method="POST" action="{{ route('contracts.guarantors.remove', $g) }}" onsubmit="return confirm('حذف ضامن {{ $g->full_name }}؟')">
            @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
          </form>
        </td>
      </tr>
      @endforeach
      <tr style="background:#eef4fb"><th colspan="6">جمع مبلغ تضامین</th><th class="money">{{ number_format($contract->guarantors->sum('amount')) }}</th><th></th></tr>
    </table>
    @endif
  </div>
</div>
@endsection
