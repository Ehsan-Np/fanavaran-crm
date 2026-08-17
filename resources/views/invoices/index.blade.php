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

<div class="grid g2" style="grid-template-columns: 470px 1fr">
  {{-- ═══ صدور فاکتور جدید ═══ --}}
  @if($canManage)
  <div class="card" style="align-self:flex-start">
    <div class="card-h">🧾 صدور فاکتور جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('invoices.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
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

          <div><label>خریدار از دفتر مشتریان</label>
            <select name="customer_id" onchange="fillBuyer(this)">
              <option value="">— ورود دستی —</option>
              @foreach($customers as $c)
                <option value="{{ $c->id }}" data-name="{{ $c->company_name ?: $c->name }}" data-eco="{{ $c->economic_code }}" data-nid="{{ $c->national_id }}" data-phone="{{ $c->mobile ?: $c->phone }}" data-addr="{{ $c->address }}">{{ $c->company_name ?: $c->name }}</option>
              @endforeach
            </select>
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
            <label style="font-weight:700">ردیف‌های کالا/خدمت *</label>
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
          <td class="money"><strong>{{ number_format((float) $f->grand_total) }}</strong></td>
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
  div.innerHTML = `
    <div style="display:flex;gap:6px">
      <input name="items[${rowIdx}][title]" placeholder="شرح کالا/خدمت" required style="flex:2">
      <input name="items[${rowIdx}][sstid]" class="sstidIn" placeholder="شناسه ۱۳ رقمی (رسمی)" pattern="\\d{13}" maxlength="13" style="flex:1;direction:ltr" ${isOfficial() ? 'required' : ''}>
      <button type="button" class="btn btn-sm btn-outline" onclick="this.closest('div').parentNode.remove()">✕</button>
    </div>
    <div style="display:flex;gap:6px">
      <select name="items[${rowIdx}][mu]" style="flex:1">${unitOpts}</select>
      <input name="items[${rowIdx}][qty]" type="number" step="0.0001" min="0.0001" placeholder="مقدار" required style="flex:1">
      <input name="items[${rowIdx}][fee]" type="number" step="1" min="0" placeholder="فی (ریال)" required style="flex:1">
      <input name="items[${rowIdx}][dis]" type="number" step="1" min="0" placeholder="تخفیف" value="0" style="flex:1">
      <input name="items[${rowIdx}][vra]" class="vraIn" type="number" step="0.01" min="0" max="100" value="${isOfficial() ? DEFVAT : 0}" title="نرخ ارزش افزوده ٪" style="width:70px">
    </div>`;
  wrap.appendChild(div);
  rowIdx++;
}
function fillBuyer(sel) {
  const o = sel.selectedOptions[0];
  if (!o || !o.value) return;
  document.getElementById('bName').value = o.dataset.name || '';
  document.getElementById('bEco').value = o.dataset.eco || '';
  document.getElementById('bNid').value = o.dataset.nid || '';
  document.getElementById('bPhone').value = o.dataset.phone || '';
  document.getElementById('bAddr').value = o.dataset.addr || '';
}
addRow();
</script>

@endsection
