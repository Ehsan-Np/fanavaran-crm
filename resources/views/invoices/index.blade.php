@extends('layouts.app')
@section('title', 'فاکتورهای فروش')
@section('content')

@php $canManage = auth()->user()->hasPermission('invoices.manage'); $canMoadian = auth()->user()->hasPermission('moadian.manage'); @endphp

<div class="grid g3" style="margin-bottom:20px">
  <div class="stat gold"><div class="num" style="font-size:18px">{{ number_format($stats['month_sum']) }}</div><div class="lbl">جمع فاکتورهای این ماه (ریال)</div></div>
  <div class="stat"><div class="num">{{ $stats['official'] }} / {{ $stats['total'] }}</div><div class="lbl">فاکتور رسمی از کل</div></div>
  <div class="stat"><div class="num" style="color:{{ $stats['pending_moadian'] > 0 ? 'var(--red)' : 'var(--green)' }}">{{ $stats['pending_moadian'] }}</div><div class="lbl">رسمیِ در انتظار ارسال/اصلاحیه مودیان</div></div>
</div>

@if(session('moadian_bulk'))
<div class="card" style="margin-bottom:16px">
  <div class="card-h">📡 نتیجه ارسال گروهی به سامانه مودیان</div>
  <div class="card-b" style="padding:0;max-height:280px;overflow-y:auto">
    <table>
      <tr><th>سند</th><th>نتیجه</th><th>پیام</th></tr>
      @foreach(session('moadian_bulk')['details'] as $row)
      <tr><td>{{ $row['label'] }}</td><td>{{ $row['ok'] ? '✅' : (str_contains($row['message'], 'بدون تغییر') ? '⏭' : '❌') }}</td><td style="font-size:12px">{{ $row['message'] }}</td></tr>
      @endforeach
    </table>
  </div>
</div>
@endif

<div>{{-- فرم ثبت تمام‌عرض (یک بلوک) + فهرست جدا در پایین --}}
  {{-- ═══ (v5.22) دکمه صدور فاکتور جدید — فرم فقط با کلیک باز می‌شود ═══ --}}
  @if($canManage)
  <div style="margin-bottom:14px">
    <button type="button" id="newInvBtn" class="btn btn-gold" style="font-size:14.5px;padding:11px 30px" onclick="toggleInvForm()">🧾 صدور فاکتور جدید</button>
  </div>
  <div class="card" id="newInvCard" style="margin-bottom:20px;display:{{ $errors->any() ? 'block' : 'none' }}">
    <div class="card-h">🧾 صدور فاکتور جدید {!! \App\Services\LegalGuide::icon('invoice.official') !!}
      <button type="button" class="btn btn-sm btn-outline" style="margin-inline-start:auto" onclick="toggleInvForm()">✖ بستن فرم</button>
    </div>
    <div class="card-b">
      <form method="POST" action="{{ route('invoices.store') }}">
        @csrf
        <div style="display:grid;gap:10px;max-width:1100px">
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>نوع فاکتور *</label>
              <select name="kind" id="invKind" onchange="kindChanged()">
                <option value="normal">معمولی — {{ $nextNormal }}</option>
                <option value="official">رسمی (قابل ارسال به مودیان) — {{ $nextOfficial }}</option>
              </select>
            </div>
            <div style="flex:1"><label>تسویه *</label>
              <select name="setm"><option value="1">نقد</option><option value="2">نسیه</option><option value="3">نقد/نسیه</option></select>
            </div>
          </div>
          <div id="officialHint" style="display:none;background:#fff8e1;border:1px solid #e6c200;border-radius:6px;padding:8px;font-size:11.5px;line-height:1.9">
            📌 فاکتور رسمی: شناسه ۱۳ رقمی کالا برای همه ردیف‌ها الزامی است و ارزش افزوده ({{ $settings['default_vat'] }}٪) خودکار اعمال می‌شود. پس از صدور، با دکمه «ارسال به مودیان» در سازمان ثبت می‌شود.
          </div>

          {{-- (v5.22) خریدار از دفتر مشتریان — انتخاب با چک‌مارک لمسی (به‌جای منوی کشویی) + جستجو، مناسب موبایل --}}
          <div>
            <label>خریدار از دفتر مشتریان (انتخاب با چک‌مارک — یا خالی بگذارید و دستی وارد کنید)</label>
            <div style="border:1.5px solid var(--border);border-radius:10px;overflow:hidden">
              <div style="display:flex;gap:8px;align-items:center;background:#f8fafc;padding:8px 10px;border-bottom:1px solid var(--border)">
                <input id="custSearch" placeholder="🔍 جستجوی نام مشتری..." oninput="custFilter()" style="flex:1;font-size:12.5px">
                <span class="badge b-gold" id="custPicked">— ورود دستی —</span>
              </div>
              <div id="custList" style="max-height:220px;overflow-y:auto">
                <label class="cust-row" data-name="— ورود دستی —" style="display:flex;gap:10px;align-items:center;padding:10px 12px;border-bottom:1px solid #f1f5f9;font-weight:400;cursor:pointer;margin:0">
                  <input type="radio" name="customer_id" value="" checked onchange="custChanged(this)" style="width:20px;height:20px;flex-shrink:0">
                  <span style="font-size:13px">✍ — ورود دستی —</span>
                </label>
                @foreach($customers as $c)
                <label class="cust-row" data-name="{{ $c->company_name ?: $c->name }}" style="display:flex;gap:10px;align-items:center;padding:10px 12px;border-bottom:1px solid #f1f5f9;font-weight:400;cursor:pointer;margin:0">
                  <input type="radio" name="customer_id" value="{{ $c->id }}" onchange="custChanged(this)"
                         data-name="{{ $c->company_name ?: $c->name }}" data-eco="{{ $c->economic_code }}" data-nid="{{ $c->national_id }}" data-phone="{{ $c->mobile ?: $c->phone }}" data-addr="{{ $c->address }}"
                         style="width:20px;height:20px;flex-shrink:0">
                  <span style="font-size:13px">👤 {{ $c->company_name ?: $c->name }}@if($c->mobile || $c->phone)<span style="color:var(--muted);font-size:11px;direction:ltr;display:inline-block;margin-inline-start:6px">{{ $c->mobile ?: $c->phone }}</span>@endif</span>
                </label>
                @endforeach
              </div>
            </div>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:2"><label>نام خریدار</label><input name="buyer_name" id="bName" placeholder="خالی = مصرف‌کننده نهایی"></div>
            <div style="flex:1"><label>نوع</label>
              <select name="tob"><option value="">—</option><option value="1">حقیقی</option><option value="2">حقوقی</option></select>
            </div>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>کد/شناسه ملی</label><input name="bid" id="bNid"></div>
            <div style="flex:1"><label>شماره اقتصادی</label><input name="tinb" id="bEco"></div>
            <div style="flex:1"><label>کدپستی</label><input name="bpc"></div>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>تلفن خریدار</label><input name="buyer_phone" id="bPhone"></div>
            <div style="flex:2"><label>نشانی</label><input name="buyer_address" id="bAddr"></div>
          </div>

          <div style="border-top:1px dashed #ccc;padding-top:10px">
            <label style="font-weight:700">ردیف‌های کالا/خدمت * {!! \App\Services\LegalGuide::icon('invoice.sstid') !!}</label>
            <div style="display:flex;gap:8px;align-items:center;margin-bottom:6px;flex-wrap:wrap">
              @if(auth()->user()->hasPermission('moadian.manage'))
              <form method="POST" action="{{ route('stuffids.refresh') }}" style="display:inline">@csrf
                <button class="btn btn-sm btn-outline" onclick="return confirm('بانک شناسه‌های کالا/خدمت از سامانه stuffid.tax.gov.ir بروزرسانی شود؟')">🔄 بروزرسانی شناسه‌ها از stuffid.tax.gov.ir</button>
              </form>
              <form method="POST" action="{{ route('stuffids.import') }}" enctype="multipart/form-data" style="display:inline-flex;gap:4px;align-items:center">@csrf
                <input type="file" name="file" accept=".xlsx,.xls,.csv" style="width:170px;font-size:10px" required>
                <button class="btn btn-sm btn-outline">📥 درون‌ریزی اکسل رسمی</button>
              </form>
              @endif
              <a class="btn btn-sm btn-outline" href="{{ route('stuffids.export') }}">⬇ اکسل بانک شناسه‌ها (قابل جستجو)</a>
              <span style="font-size:11px;color:var(--muted)">در هر ردیف، با دکمه 🔍 شناسه را با نام فارسی جستجو و انتخاب کنید.</span>
            </div>
            <div id="itemRows"></div>
            <button type="button" class="btn btn-sm btn-outline" onclick="addRow()">＋ افزودن ردیف</button>
          </div>

          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>هزینه حمل/سایر (ریال)</label><input name="shipping_cost" type="number" min="0" value="0"></div>
            <div style="flex:1"><label>پیش‌پرداخت (ریال)</label><input name="prepaid" type="number" min="0" value="0"></div>
          </div>
          <div><label>توضیحات فاکتور (شرایط، گارانتی، مهلت اعتبار...)</label><textarea name="terms" rows="2"></textarea></div>
          <button class="btn btn-gold">🧾 صدور فاکتور</button>
        </div>
      </form>
    </div>
  </div>
  @endif

  {{-- ═══ فهرست ═══ --}}
  <div class="card">
    <div class="card-h" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      فاکتورها
      <form method="GET" style="display:flex;gap:6px;margin-right:auto;flex-wrap:wrap">
        <input name="search" value="{{ request('search') }}" placeholder="شماره / خریدار" style="width:150px">
        <select name="kind" onchange="this.form.submit()">
          <option value="">هر دو نوع</option>
          <option value="normal" @selected(request('kind')=='normal')>معمولی</option>
          <option value="official" @selected(request('kind')=='official')>رسمی</option>
        </select>
        <select name="moadian" onchange="this.form.submit()">
          <option value="">وضعیت مودیان (همه)</option>
          <option value="none" @selected(request('moadian')=='none')>ارسال‌نشده</option>
          <option value="sent" @selected(request('moadian')=='sent')>ارسال‌شده</option>
          <option value="modified" @selected(request('moadian')=='modified')>نیازمند اصلاحیه</option>
          <option value="cancelled" @selected(request('moadian')=='cancelled')>ابطال‌شده</option>
        </select>
        <button class="btn btn-sm btn-outline">🔍</button>
      </form>
    </div>

    @if($canMoadian)
    <form method="POST" action="{{ route('invoices.bulk-moadian') }}" id="bulkForm"
          onsubmit="if(!document.querySelectorAll('.invSel:checked').length){alert('ابتدا فاکتورهای رسمی موردنظر را تیک بزنید.');return false;} return confirm('فاکتورهای انتخابی به سامانه مودیان ارسال شوند؟\nموارد بدون تغییر خودبه‌خود رد می‌شوند (ضد تکرار) و ویرایش‌شده‌ها اصلاحیه می‌روند.')">
      @csrf
      <div style="padding:8px 14px;background:#f0f9ff;border-bottom:1px solid #bae6fd;display:flex;gap:10px;align-items:center;flex-wrap:wrap;font-size:12.5px">
        <strong>📡 ارسال گروهی به مودیان:</strong>
        <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" onclick="document.querySelectorAll('.invSel').forEach(x => x.checked = this.checked)" style="width:16px;height:16px"> انتخاب همه رسمی‌ها</label>
        <button class="btn btn-sm btn-gold">ارسال انتخاب‌شده‌ها</button>
        <span style="color:var(--muted)">هر فاکتور فقط یک‌بار ثبت می‌شود؛ ویرایش‌شده‌ها اصلاحیه، بدون‌تغییرها رد.</span>
      </div>
    </form>
    @endif

    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr>@if($canMoadian)<th style="width:34px"></th>@endif<th>شماره</th><th>نوع</th><th>خریدار</th><th>تاریخ</th><th>مبلغ نهایی</th><th>وضعیت</th><th>مودیان</th><th></th></tr>
        @forelse($invoices as $f)
        @php $d = $f->dispatch; @endphp
        <tr>
          @if($canMoadian)
          <td>@if($f->kind === 'official' && $f->status !== 'void')<input type="checkbox" name="ids[]" value="{{ $f->id }}" class="invSel" form="bulkForm" style="width:18px;height:18px">@endif</td>
          @endif
          <td><a href="{{ route('invoices.show', $f) }}" style="color:var(--navy);font-weight:700">{{ $f->invoice_no }}</a></td>
          <td><span class="badge {{ $f->kind=='official'?'b-gold':'b-gray' }}">{{ $f->kindLabel() }}</span></td>
          <td>{{ $f->buyer_name ?: 'مصرف‌کننده نهایی' }}</td>
          <td>{{ $f->jdate }}</td>
          <td class="money"><strong>{{ number_format((float) $f->grand_total) }}</strong> ریال<br>
</td>
          <td><span class="badge {{ $f->status=='paid'?'b-green':($f->status=='void'?'b-red':'b-gray') }}">{{ $f->statusLabel() }}</span></td>
          <td style="font-size:11px">
            @if($f->kind !== 'official') — 
            @elseif(!$d || $d->status === 'none') <span class="badge b-gray">ارسال‌نشده</span>
            @elseif($d->status === 'sent') <span class="badge b-green" title="{{ $d->moadian->taxid ?? '' }}">✓ ثبت‌شده</span>
            @elseif($d->status === 'modified') <span class="badge b-red">⚠ نیازمند اصلاحیه</span>
            @else <span class="badge b-red">ابطال‌شده</span>
            @endif
          </td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-outline" href="{{ route('invoices.show', $f) }}">جزئیات</a>
            <a class="btn btn-sm btn-primary" href="{{ route('invoices.print', $f) }}" target="_blank">🖨</a>
          </td>
        </tr>
        @empty
        <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:30px">هنوز فاکتوری صادر نشده است.</td></tr>
        @endforelse
      </table>
    </div>
    <div style="padding:10px">{{ $invoices->links() }}</div>
  </div>
</div>

<script>
const UNITS = {!! json_encode($units, JSON_UNESCAPED_UNICODE) !!};
const DEFVAT = {{ (float) $settings['default_vat'] }};
let rowIdx = 0;
function isOfficial() { return document.getElementById('invKind').value === 'official'; }
function kindChanged() {
  document.getElementById('officialHint').style.display = isOfficial() ? '' : 'none';
  document.querySelectorAll('.sstidIn').forEach(x => x.required = isOfficial());
  document.querySelectorAll('.vraIn').forEach(x => { if (isOfficial() && !parseFloat(x.value)) x.value = DEFVAT; });
}
function addRow() {
  const wrap = document.getElementById('itemRows');
  const div = document.createElement('div');
  div.style = 'border:1px solid #e2e8f0;border-radius:6px;padding:8px;margin:6px 0;display:grid;gap:6px';
  let unitOpts = '';
  for (const [code, name] of Object.entries(UNITS)) unitOpts += `<option value="${code}">${name}</option>`;
  const i = rowIdx;
  div.innerHTML = `
    <div style="display:flex;gap:6px">
      <input name="items[${i}][title]" id="title_${i}" placeholder="شرح کالا/خدمت" required style="flex:2">
      <input name="items[${i}][sstid]" id="sstid_${i}" class="sstidIn" placeholder="شناسه ۱۳ رقمی (رسمی)" pattern="\\d{13}" maxlength="13" style="flex:1;direction:ltr" ${isOfficial() ? 'required' : ''}>
      <button type="button" class="btn btn-sm btn-outline" title="جستجوی شناسه از بانک stuffid" onclick="openStuffSearch(${i})">🔍</button>
      <button type="button" class="btn btn-sm btn-outline" onclick="this.closest('div').parentNode.remove()">✕</button>
    </div>
    <div style="display:flex;gap:6px">
      <select name="items[${i}][mu]" style="flex:1">${unitOpts}</select>
      <input name="items[${i}][qty]" type="number" step="0.0001" min="0.0001" placeholder="مقدار" required style="flex:1">
      <input name="items[${i}][fee]" type="number" step="1" min="0" placeholder="فی (ریال)" required style="flex:1" oninput="showToman(this)">
      <input name="items[${i}][dis]" type="number" step="1" min="0" placeholder="تخفیف" value="0" style="flex:1">
      <input name="items[${i}][vra]" class="vraIn" type="number" step="0.01" min="0" max="100" value="${isOfficial() ? DEFVAT : 0}" title="نرخ ارزش افزوده ٪" style="width:70px">
    </div>
    <div class="tomanHint" style="font-size:10.5px;color:#0f766e"></div>`;
  wrap.appendChild(div);
  rowIdx++;
}

/* نمایش زنده فی واردشده (ریال) */
function showToman(inp) {
  const hint = inp.closest('div').parentNode.querySelector('.tomanHint');
  const v = parseFloat(inp.value || 0);
  hint.textContent = v > 0 ? 'فی: ' + Math.round(v).toLocaleString('fa-IR') + ' ریال' : '';
}

/* ═══ جستجوی زنده شناسه کالا از بانک محلی (stuffid.tax.gov.ir) ═══ */
let stuffTarget = null;
function openStuffSearch(i) {
  stuffTarget = i;
  document.getElementById('stuffModal').style.display = 'flex';
  document.getElementById('stuffQ').value = document.getElementById('title_' + i).value || '';
  doStuffSearch();
  setTimeout(() => document.getElementById('stuffQ').focus(), 50);
}
async function doStuffSearch() {
  const q = document.getElementById('stuffQ').value.trim();
  const res = await fetch('{{ route('stuffids.search') }}?q=' + encodeURIComponent(q));
  const data = await res.json();
  const box = document.getElementById('stuffResults');
  if (!data.total) {
    box.innerHTML = '<div style="padding:14px;color:#b45309">بانک شناسه‌ها خالی است — ابتدا دکمه «🔄 بروزرسانی شناسه‌ها» را بزنید یا اکسل رسمی را درون‌ریزی کنید.</div>';
    return;
  }
  box.innerHTML = data.rows.length
    ? data.rows.map(r => `<div style="padding:8px 10px;border-bottom:1px solid #e2e8f0;cursor:pointer;display:flex;justify-content:space-between;gap:8px" onclick="pickStuff('${r.code}', this.dataset.t)" data-t="${r.title.replace(/"/g, '&quot;')}"><span>${r.title}</span><code style="direction:ltr">${r.code}</code></div>`).join('')
    : '<div style="padding:14px;color:#64748b">موردی یافت نشد — عبارت دیگری جستجو کنید.</div>';
}
function pickStuff(code, title) {
  document.getElementById('sstid_' + stuffTarget).value = code;
  const t = document.getElementById('title_' + stuffTarget);
  if (!t.value) t.value = title;
  document.getElementById('stuffModal').style.display = 'none';
}
/* (v5.22) نمایش/پنهان فرم صدور فاکتور با دکمه */
function toggleInvForm() {
  const c = document.getElementById('newInvCard'), b = document.getElementById('newInvBtn');
  const open = c.style.display !== 'none';
  c.style.display = open ? 'none' : 'block';
  b.style.display = open ? 'inline-block' : 'none';
  if (!open) c.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

/* (v5.22) انتخاب خریدار با چک‌مارک — جایگزین منوی کشویی (مناسب موبایل) */
function custChanged(el) {
  document.getElementById('custPicked').textContent = el.value ? (el.dataset.name || '') : '— ورود دستی —';
  if (!el.value) return;
  document.getElementById('bName').value = el.dataset.name || '';
  document.getElementById('bEco').value = el.dataset.eco || '';
  document.getElementById('bNid').value = el.dataset.nid || '';
  document.getElementById('bPhone').value = el.dataset.phone || '';
  document.getElementById('bAddr').value = el.dataset.addr || '';
}
function custFilter() {
  const q = document.getElementById('custSearch').value.trim();
  document.querySelectorAll('.cust-row').forEach(r => { r.style.display = !q || r.dataset.name.includes(q) ? 'flex' : 'none'; });
}
addRow();
</script>

{{-- مودال جستجوی شناسه کالا/خدمت --}}
<div id="stuffModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:999;align-items:center;justify-content:center" onclick="if(event.target===this)this.style.display='none'">
  <div style="background:#fff;border-radius:12px;width:min(620px,94vw);max-height:80vh;display:flex;flex-direction:column;overflow:hidden">
    <div style="background:var(--navy);color:#fff;padding:12px 16px;font-weight:800;display:flex;justify-content:space-between">
      🔍 جستجوی شناسه کالا/خدمت (بانک stuffid.tax.gov.ir)
      <span style="cursor:pointer" onclick="document.getElementById('stuffModal').style.display='none'">✕</span>
    </div>
    <div style="padding:12px 16px">
      <input id="stuffQ" placeholder="نام کالا یا بخشی از شناسه..." style="width:100%" oninput="doStuffSearch()">
    </div>
    <div id="stuffResults" style="overflow-y:auto;flex:1;font-size:13px"></div>
  </div>
</div>

@endsection
