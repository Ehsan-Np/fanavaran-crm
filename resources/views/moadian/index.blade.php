@extends('layouts.app')
@section('title', 'سامانه مودیان — صورتحساب الکترونیکی')
@section('content')

@if(!$configured)
<div class="alert alert-err" style="margin-bottom:16px">
  ⚠️ شناسه یکتای حافظه مالیاتی و کلید خصوصی هنوز ثبت نشده‌اند — سامانه در <strong>حالت شبیه‌سازی</strong> کار می‌کند (صورتحساب‌ها به سازمان ارسال نمی‌شوند).
  <a href="{{ route('moadian.settings') }}">تنظیمات اتصال ←</a>
</div>
@elseif($settings['mode'] === 'simulate')
<div class="alert" style="margin-bottom:16px;background:#fff8e1;border:1px solid #e6c200;border-radius:6px;padding:10px">
  🧪 حالت فعلی: <strong>شبیه‌سازی</strong> — چرخه امضا و رمزنگاری کامل انجام می‌شود ولی بسته به سرور سازمان ارسال نمی‌شود. برای ارسال واقعی از <a href="{{ route('moadian.settings') }}">تنظیمات</a> حالت را تغییر دهید.
</div>
@endif

<div class="grid g3" style="margin-bottom:20px">
  <div class="stat gold"><div class="num" style="font-size:18px">{{ number_format($stats['month_sum']) }}</div><div class="lbl">جمع فروش ارسالی این ماه (ریال)</div></div>
  <div class="stat"><div class="num">{{ $stats['confirmed'] }}</div><div class="lbl">تایید سازمان از {{ $stats['total'] }} صورتحساب</div></div>
  <div class="stat"><div class="num" style="color:{{ $stats['failed'] > 0 ? 'var(--red)' : 'var(--green)' }}">{{ $stats['failed'] }}</div><div class="lbl">خطادار (نیازمند ارسال مجدد)</div></div>
</div>

<div>{{-- فرم صدور تمام‌عرض (یک بلوک) + فهرست جدا در پایین --}}
  {{-- ═══ صدور صورتحساب جدید ═══ --}}
  @if(auth()->user()->hasPermission('moadian.manage'))
  <div class="card" style="margin-bottom:20px">
    <div class="card-h">🧾 صدور صورتحساب الکترونیکی جدید {!! \App\Services\LegalGuide::icon('invoice.taxid') !!}</div>
    <div class="card-b">
      <form method="POST" action="{{ route('moadian.store') }}" id="invForm">
        @csrf
        <div style="display:grid;gap:10px;max-width:1100px">
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>نوع *</label>
              <select name="inty"><option value="1">نوع ۱ — با خریدار مشخص</option><option value="2">نوع ۲ — بدون خریدار (مصرف‌کننده نهایی)</option></select>
            </div>
            <div style="flex:1"><label>الگو *</label>
              <select name="inp"><option value="1">فروش</option><option value="4">پیمانکاری</option><option value="7">صادرات</option></select>
            </div>
            <div style="flex:1"><label>تسویه *</label>
              <select name="setm"><option value="1">نقد</option><option value="2">نسیه</option><option value="3">نقد/نسیه</option></select>
            </div>
          </div>

          <div><label>خریدار از دفتر مشتریان</label>
            <select name="customer_id" id="custSel" onchange="fillBuyer(this)">
              <option value="">— انتخاب دستی —</option>
              @foreach($customers as $c)
                <option value="{{ $c->id }}" data-name="{{ $c->company_name ?: $c->name }}" data-eco="{{ $c->economic_code }}" data-nid="{{ $c->national_id }}">{{ $c->company_name ?: $c->name }}</option>
              @endforeach
            </select>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:2"><label>نام خریدار</label><input name="buyer_name" id="bName"></div>
            <div style="flex:1"><label>نوع خریدار</label>
              <select name="tob"><option value="">—</option><option value="1">حقیقی</option><option value="2">حقوقی</option><option value="3">مشارکت مدنی</option><option value="4">اتباع غیرایرانی</option></select>
            </div>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>کد/شناسه ملی</label><input name="bid" id="bNid"></div>
            <div style="flex:1"><label>شماره اقتصادی</label><input name="tinb" id="bEco"></div>
            <div style="flex:1"><label>کدپستی</label><input name="bpc"></div>
          </div>

          <div style="border-top:1px dashed #ccc;padding-top:10px">
            <label style="font-weight:700">ردیف‌های کالا/خدمت * {!! \App\Services\LegalGuide::icon('invoice.sstid') !!}</label>
            <div style="display:flex;gap:8px;align-items:center;margin-bottom:6px;flex-wrap:wrap">
              <form method="POST" action="{{ route('stuffids.refresh') }}" style="display:inline">@csrf
                <button class="btn btn-sm btn-outline" onclick="return confirm('بانک شناسه‌های کالا/خدمت از سامانه stuffid.tax.gov.ir بروزرسانی شود؟')">🔄 بروزرسانی شناسه‌ها از stuffid.tax.gov.ir</button>
              </form>
              <form method="POST" action="{{ route('stuffids.import') }}" enctype="multipart/form-data" style="display:inline-flex;gap:4px;align-items:center">@csrf
                <input type="file" name="file" accept=".xlsx,.xls,.csv" style="width:170px;font-size:10px" required>
                <button class="btn btn-sm btn-outline">📥 درون‌ریزی اکسل رسمی</button>
              </form>
              <span style="font-size:11px;color:var(--muted)">در هر ردیف با 🔍 شناسه را جستجو و انتخاب کنید. نرخ پیش‌فرض ارزش افزوده: {{ $settings['default_vat'] }}٪</span>
            </div>
            <div id="itemRows"></div>
            <button type="button" class="btn btn-sm btn-outline" onclick="addRow()">＋ افزودن ردیف</button>
          </div>

          <div><label>یادداشت داخلی</label><input name="notes"></div>
          <button class="btn btn-gold">ثبت پیش‌نویس صورتحساب</button>
        </div>
      </form>
    </div>
  </div>
  @endif

  {{-- ═══ فهرست ═══ --}}
  <div class="card">
    <div class="card-h" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      صورتحساب‌های الکترونیکی
      <form method="GET" style="display:flex;gap:6px;margin-right:auto">
        <input name="search" value="{{ request('search') }}" placeholder="جستجو: شماره مالیاتی / خریدار" style="width:200px">
        <select name="status" onchange="this.form.submit()">
          <option value="">همه وضعیت‌ها</option>
          <option value="draft" @selected(request('status')=='draft')>پیش‌نویس</option>
          <option value="sent" @selected(request('status')=='sent')>ارسال‌شده</option>
          <option value="confirmed" @selected(request('status')=='confirmed')>تایید سازمان</option>
          <option value="failed" @selected(request('status')=='failed')>خطا</option>
        </select>
        <select name="ins" onchange="this.form.submit()">
          <option value="">همه موضوع‌ها</option>
          <option value="1" @selected(request('ins')=='1')>اصلی</option>
          <option value="2" @selected(request('ins')=='2')>اصلاحی</option>
          <option value="3" @selected(request('ins')=='3')>ابطالی</option>
          <option value="4" @selected(request('ins')=='4')>برگشت از فروش</option>
        </select>
        <button class="btn btn-sm btn-outline">🔍</button>
      </form>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>سریال</th><th>موضوع</th><th>خریدار</th><th>تاریخ</th><th>جمع کل (ریال)</th><th>شماره مالیاتی</th><th>وضعیت</th></tr>
        @forelse($invoices as $inv)
        <tr>
          <td><a href="{{ route('moadian.show', $inv) }}" style="color:var(--navy);font-weight:700">{{ $inv->inno ?: ('#' . $inv->id) }}</a></td>
          <td>
            <span class="badge {{ $inv->ins==1?'b-green':($inv->ins==3?'b-red':'b-gold') }}">{{ $inv->insLabel() }}</span>
            @if($inv->simulated)<span class="badge b-gray" title="شبیه‌سازی">🧪</span>@endif
          </td>
          <td>{{ $inv->buyer_name ?: 'مصرف‌کننده نهایی' }}</td>
          <td>{{ $inv->jdate }}</td>
          <td class="money">{{ number_format((float) $inv->tbill) }} ریال<br>
            <small style="color:#0f766e;font-size:10.5px">{{ \App\Services\Money::toman($inv->tbill) }} تومان</small></td>
          <td style="font-size:10px;direction:ltr">{{ $inv->taxid ?: '—' }}</td>
          <td>
            @php $map = ['draft'=>'b-gray','sent'=>'b-gold','confirmed'=>'b-green','failed'=>'b-red']; @endphp
            <span class="badge {{ $map[$inv->status] ?? 'b-gray' }}">{{ $inv->statusLabel() }}</span>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">هنوز صورتحسابی صادر نشده است.</td></tr>
        @endforelse
      </table>
    </div>
    <div style="padding:10px">{{ $invoices->links() }}</div>
  </div>
</div>

<script>
const UNITS = @json($units);
const DEFVAT = {{ (float) $settings['default_vat'] }};
let rowIdx = 0;
function addRow(data = {}) {
  const wrap = document.getElementById('itemRows');
  const div = document.createElement('div');
  div.style = 'border:1px solid #e2e8f0;border-radius:6px;padding:8px;margin:6px 0;display:grid;gap:6px';
  let unitOpts = '';
  for (const [code, name] of Object.entries(UNITS)) unitOpts += `<option value="${code}">${name}</option>`;
  const i = rowIdx;
  div.innerHTML = `
    <div style="display:flex;gap:6px">
      <input name="items[${i}][sstid]" id="msstid_${i}" placeholder="شناسه ۱۳ رقمی" required pattern="\\d{13}" maxlength="13" style="flex:1;direction:ltr">
      <input name="items[${i}][sstt]" id="msstt_${i}" placeholder="شرح کالا/خدمت" required style="flex:2">
      <button type="button" class="btn btn-sm btn-outline" title="جستجوی شناسه از بانک stuffid" onclick="openStuffSearch(${i})">🔍</button>
      <button type="button" class="btn btn-sm btn-outline" onclick="this.closest('div').parentNode.remove()">✕</button>
    </div>
    <div style="display:flex;gap:6px">
      <select name="items[${i}][mu]" style="flex:1">${unitOpts}</select>
      <input name="items[${i}][am]" type="number" step="0.0001" min="0.0001" placeholder="مقدار" required style="flex:1">
      <input name="items[${i}][fee]" type="number" step="1" min="0" placeholder="فی (ریال)" required style="flex:1" oninput="showToman(this)">
      <input name="items[${i}][dis]" type="number" step="1" min="0" placeholder="تخفیف" value="0" style="flex:1">
      <input name="items[${i}][vra]" type="number" step="0.01" min="0" max="100" value="${DEFVAT}" title="نرخ ارزش افزوده ٪" style="width:70px">
    </div>
    <div class="tomanHint" style="font-size:10.5px;color:#0f766e"></div>`;
  wrap.appendChild(div);
  rowIdx++;
}

function showToman(inp) {
  const hint = inp.closest('div').parentNode.querySelector('.tomanHint');
  const v = parseFloat(inp.value || 0);
  hint.textContent = v > 0 ? 'فی: ' + (v / 10).toLocaleString('fa-IR') + ' تومان' : '';
}

/* جستجوی زنده شناسه کالا از بانک محلی */
let stuffTarget = null;
function openStuffSearch(i) {
  stuffTarget = i;
  document.getElementById('stuffModal').style.display = 'flex';
  document.getElementById('stuffQ').value = document.getElementById('msstt_' + i).value || '';
  doStuffSearch();
  setTimeout(() => document.getElementById('stuffQ').focus(), 50);
}
async function doStuffSearch() {
  const q = document.getElementById('stuffQ').value.trim();
  const res = await fetch('{{ route('stuffids.search') }}?q=' + encodeURIComponent(q));
  const data = await res.json();
  const box = document.getElementById('stuffResults');
  if (!data.total) {
    box.innerHTML = '<div style="padding:14px;color:#b45309">بانک شناسه‌ها خالی است — ابتدا «🔄 بروزرسانی شناسه‌ها» را بزنید.</div>';
    return;
  }
  box.innerHTML = data.rows.length
    ? data.rows.map(r => `<div style="padding:8px 10px;border-bottom:1px solid #e2e8f0;cursor:pointer;display:flex;justify-content:space-between;gap:8px" onclick="pickStuff('${r.code}', this.dataset.t)" data-t="${r.title.replace(/"/g, '&quot;')}"><span>${r.title}</span><code style="direction:ltr">${r.code}</code></div>`).join('')
    : '<div style="padding:14px;color:#64748b">موردی یافت نشد.</div>';
}
function pickStuff(code, title) {
  document.getElementById('msstid_' + stuffTarget).value = code;
  const t = document.getElementById('msstt_' + stuffTarget);
  if (!t.value) t.value = title;
  document.getElementById('stuffModal').style.display = 'none';
}
function fillBuyer(sel) {
  const o = sel.selectedOptions[0];
  if (!o || !o.value) return;
  document.getElementById('bName').value = o.dataset.name || '';
  document.getElementById('bEco').value = o.dataset.eco || '';
  document.getElementById('bNid').value = o.dataset.nid || '';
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
