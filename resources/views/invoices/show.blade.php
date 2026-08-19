@extends('layouts.app')
@section('title', 'فاکتور ' . $inv->invoice_no)
@section('content')

@php
  $canManage = auth()->user()->hasPermission('invoices.manage');
  $canMoadian = auth()->user()->hasPermission('moadian.manage');
  $d = $inv->dispatch;
  $lastDoc = $d?->moadian;
@endphp

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;align-items:center">
  <a href="{{ route('invoices.index') }}" class="btn btn-sm btn-outline">→ فهرست فاکتورها</a>
  <a href="{{ route('invoices.print', $inv) }}" target="_blank" class="btn btn-sm btn-outline">🖨 چاپ</a>
  <span class="badge {{ $inv->kind=='official'?'b-gold':'b-gray' }}" style="font-size:13px">{{ $inv->kindLabel() }}</span>
  <span class="badge {{ $inv->status=='paid'?'b-green':($inv->status=='void'?'b-red':'b-gray') }}">{{ $inv->statusLabel() }}</span>

  @if($canManage && $inv->status !== 'void')
  <form method="POST" action="{{ route('invoices.status', $inv) }}" style="display:inline">@csrf
    <input type="hidden" name="status" value="{{ $inv->status === 'paid' ? 'issued' : 'paid' }}">
    <button class="btn btn-sm btn-outline">{{ $inv->status === 'paid' ? '↩ برگشت به صادرشده' : '💰 ثبت تسویه' }}</button>
  </form>
  <form method="POST" action="{{ route('invoices.status', $inv) }}" style="display:inline" onsubmit="return confirm('فاکتور باطل شود؟')">@csrf
    <input type="hidden" name="status" value="void">
    <button class="btn btn-sm btn-outline" style="color:var(--red)">🚫 ابطال داخلی</button>
  </form>
  @endif

  {{-- ═══ دکمه‌های مودیان (فقط رسمی) ═══ --}}
  @if($inv->kind === 'official' && $canMoadian)
    @if($inv->status !== 'void' && (!$d || in_array($d->status, ['none', 'modified']) || ($lastDoc && $lastDoc->status === 'failed')))
    <form method="POST" action="{{ route('invoices.moadian', $inv) }}" style="display:inline;margin-right:auto"
          onsubmit="return confirm('{{ $d && $d->status === 'modified' ? 'این فاکتور قبلاً ثبت شده و ویرایش شده است — صورتحساب «اصلاحی» با مرجع قبلی ارسال می‌شود. ادامه؟' : 'فاکتور به سامانه مودیان ارسال شود؟' }}')">
      @csrf<button class="btn btn-sm btn-gold">📡 {{ $d && $d->status === 'modified' ? 'ارسال اصلاحیه به مودیان' : 'ارسال به سامانه مودیان' }}</button>
    </form>
    @endif
    @if($d && $d->status === 'sent')
    <form method="POST" action="{{ route('invoices.moadian-cancel', $inv) }}" style="display:inline" onsubmit="return confirm('صورتحساب ابطالی در سازمان ثبت شود؟ این عمل برگشت‌پذیر نیست.')">
      @csrf<button class="btn btn-sm btn-outline" style="color:var(--red)">🚫 ابطال در مودیان</button>
    </form>
    @endif
  @endif

  @if($canManage && (!$d || $d->status === 'none'))
  <form method="POST" action="{{ route('invoices.destroy', $inv) }}" style="display:inline" onsubmit="return confirm('فاکتور حذف شود؟')">
    @csrf @method('DELETE')<button class="btn btn-sm btn-outline" style="color:var(--red)">🗑️ حذف</button>
  </form>
  @endif
</div>

{{-- ═══ کارت وضعیت مودیان ═══ --}}
@if($inv->kind === 'official')
<div class="card" style="margin-bottom:14px;border-right:4px solid {{ !$d || $d->status=='none' ? '#94a3b8' : ($d->status=='sent' ? 'var(--green)' : 'var(--red)') }}">
  <div class="card-b" style="display:flex;gap:20px;flex-wrap:wrap;align-items:center;font-size:12.5px">
    <div><strong>📡 وضعیت مودیان:</strong>
      @if(!$d || $d->status === 'none') <span class="badge b-gray">ارسال‌نشده</span>
      @elseif($d->status === 'sent') <span class="badge b-green">✓ ثبت‌شده در سازمان</span>
      @elseif($d->status === 'modified') <span class="badge b-red">⚠ ویرایش پس از ارسال — نیازمند اصلاحیه</span>
      @else <span class="badge b-red">ابطال‌شده</span>
      @endif
    </div>
    @if($d)
    <div>شناسه اختصاصی ارسال (ثابت): <code style="direction:ltr;font-size:11px">{{ $d->dispatch_key }}</code></div>
    <div>تعداد ارسال زنجیره: {{ $d->send_count }}</div>
    @endif
    @if($lastDoc && $lastDoc->taxid)
    <div>آخرین شماره مالیاتی: <a href="{{ route('moadian.show', $lastDoc) }}" style="font-family:monospace;direction:ltr;display:inline-block">{{ $lastDoc->taxid }}</a></div>
    @endif
    @if($d?->note)<div style="color:var(--muted)">{{ $d->note }}</div>@endif
  </div>
</div>
@endif

<div class="grid g2" style="grid-template-columns: 1fr 380px">
  <div>
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">مشخصات فاکتور {{ $inv->invoice_no }}</div>
      <div class="card-b" style="padding:0">
        <table>
          <tr><th>تاریخ صدور</th><td>{{ $inv->jdate }}</td><th>روش تسویه</th><td>{{ $inv->setmLabel() }}</td></tr>
          <tr><th>خریدار</th><td>{{ $inv->buyer_name ?: 'مصرف‌کننده نهایی' }}</td><th>تلفن</th><td>{{ $inv->buyer_phone ?: '—' }}</td></tr>
          <tr><th>کد/شناسه ملی</th><td>{{ $inv->bid ?: '—' }}</td><th>شماره اقتصادی</th><td>{{ $inv->tinb ?: '—' }}</td></tr>
          <tr><th>نشانی</th><td colspan="3">{{ $inv->buyer_address ?: '—' }}</td></tr>
          @if($inv->terms)<tr><th>توضیحات</th><td colspan="3">{{ $inv->terms }}</td></tr>@endif
        </table>
      </div>
    </div>

    <div class="card" style="margin-bottom:14px">
      <div class="card-h">ردیف‌ها ({{ $inv->items->count() }})</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>#</th><th>شرح</th><th>شناسه</th><th>واحد</th><th>مقدار</th><th>فی</th><th>تخفیف</th><th>ارزش افزوده</th><th>جمع ردیف</th></tr>
          @foreach($inv->items as $i => $it)
          <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $it->title }}</td>
            <td style="direction:ltr;font-size:10px">{{ $it->sstid ?: '—' }}</td>
            <td>{{ $it->unitLabel() }}</td>
            <td>{{ rtrim(rtrim(number_format((float)$it->qty, 4), '0'), '.') }}</td>
            <td class="money">{{ number_format((float)$it->fee) }}</td>
            <td class="money">{{ number_format((float)$it->dis) }}</td>
            <td class="money">{{ number_format((float)$it->vam) }} <span style="color:var(--muted);font-size:10px">({{ rtrim(rtrim(number_format((float)$it->vra,2),'0'),'.') }}٪)</span></td>
            <td class="money"><strong>{{ number_format((float)$it->total) }}</strong></td>
          </tr>
          @endforeach
          <tr style="background:#f8fafc;font-weight:700">
            <td colspan="5">جمع</td>
            <td class="money">{{ number_format((float)$inv->total_sum) }}</td>
            <td class="money">{{ number_format((float)$inv->total_discount) }}</td>
            <td class="money">{{ number_format((float)$inv->total_vat) }}</td>
            <td class="money" style="color:var(--navy)">{{ number_format((float)$inv->grand_total) }}</td>
          </tr>
        </table>
      </div>
      <div class="card-b" style="font-size:12.5px;display:flex;gap:24px;flex-wrap:wrap">
        <span>هزینه حمل: <strong>{{ number_format((float)$inv->shipping_cost) }}</strong></span>
        <span>پیش‌پرداخت: <strong>{{ number_format((float)$inv->prepaid) }}</strong></span>
        <span>مانده: <strong style="color:var(--red)">{{ number_format($inv->balanceDue()) }}</strong> ریال</span>
        <span style="margin-right:auto">مبلغ نهایی: <strong>{{ \App\Services\Money::rial($inv->grand_total) }} ریال</strong> — به حروف: <strong>{{ \App\Services\Money::rialWords($inv->grand_total) }}</strong></span>
      </div>
    </div>

    {{-- ═══ فرم ویرایش ═══ --}}
    @if($canManage && $inv->status !== 'void')
    <div class="card">
      <div class="card-h">✏️ ویرایش فاکتور
        @if($d && $d->status !== 'none')<span class="badge b-gold" style="font-size:11px">شناسه ارسال ثابت می‌ماند — ویرایش، در ارسال بعدی «اصلاحیه» می‌شود</span>@endif
      </div>
      <div class="card-b">
        <form method="POST" action="{{ route('invoices.update', $inv) }}">
          @csrf @method('PUT')
          <input type="hidden" name="customer_id" value="{{ $inv->customer_id }}">
          <div style="display:grid;gap:10px">
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>نوع</label>
                <select name="kind"><option value="normal" @selected($inv->kind=='normal')>معمولی</option><option value="official" @selected($inv->kind=='official')>رسمی</option></select></div>
              <div style="flex:1"><label>تسویه</label>
                <select name="setm">@foreach([1=>'نقد',2=>'نسیه',3=>'نقد/نسیه'] as $v=>$l)<option value="{{ $v }}" @selected($inv->setm==$v)>{{ $l }}</option>@endforeach</select></div>
            </div>
            <div style="display:flex;gap:8px">
              <div style="flex:2"><label>نام خریدار</label><input name="buyer_name" value="{{ $inv->buyer_name }}"></div>
              <div style="flex:1"><label>نوع خریدار</label>
                <select name="tob"><option value="">—</option><option value="1" @selected($inv->tob==1)>حقیقی</option><option value="2" @selected($inv->tob==2)>حقوقی</option></select></div>
            </div>
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>کد/شناسه ملی</label><input name="bid" value="{{ $inv->bid }}"></div>
              <div style="flex:1"><label>شماره اقتصادی</label><input name="tinb" value="{{ $inv->tinb }}"></div>
              <div style="flex:1"><label>کدپستی</label><input name="bpc" value="{{ $inv->bpc }}"></div>
            </div>
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>تلفن</label><input name="buyer_phone" value="{{ $inv->buyer_phone }}"></div>
              <div style="flex:2"><label>نشانی</label><input name="buyer_address" value="{{ $inv->buyer_address }}"></div>
            </div>
            <label style="font-weight:700">ردیف‌ها</label>
            <div id="editRows"></div>
            <div><button type="button" class="btn btn-sm btn-outline" onclick="addEditRow()">＋ افزودن ردیف</button></div>
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>هزینه حمل</label><input name="shipping_cost" type="number" min="0" value="{{ (float)$inv->shipping_cost }}"></div>
              <div style="flex:1"><label>پیش‌پرداخت</label><input name="prepaid" type="number" min="0" value="{{ (float)$inv->prepaid }}"></div>
            </div>
            <div><label>توضیحات</label><textarea name="terms" rows="2">{{ $inv->terms }}</textarea></div>
            <button class="btn btn-gold">💾 ذخیره تغییرات</button>
          </div>
        </form>
      </div>
    </div>
    @endif
  </div>

  <div style="align-self:flex-start">
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">🔗 لینک عمومی فاکتور</div>
      <div class="card-b" style="font-size:12px">
        <input id="pubLink" readonly value="{{ route('invoices.public', $inv->public_token) }}" onclick="this.select()" style="width:100%;direction:ltr;font-size:11px">
        <div style="color:var(--muted);margin-top:6px">این لینک را برای مشتری بفرستید — بدون ورود به سامانه، فاکتور را می‌بیند و چاپ می‌کند.</div>

        {{-- ═══ (v5.12) فاز الف — ارسال فاکتور به پیام‌رسان‌ها ═══ --}}
        @php
          $pubUrl = route('invoices.public', $inv->public_token);
          $shareText = "فاکتور {$inv->invoice_no} — " . \App\Services\Branding::get('company_name')
            . "\nمبلغ: " . \App\Services\Money::rial($inv->grand_total) . " ریال"
            . "\nمشاهده و چاپ آنلاین:\n" . $pubUrl;
          $encText = rawurlencode($shareText);
          $buyerPhone = preg_replace('/\D/', '', (string) $inv->buyer_phone);
          $waPhone = $buyerPhone ? ('98' . ltrim($buyerPhone, '0')) : '';
        @endphp
        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:10px">
          <a class="btn btn-sm" style="background:#25D366;color:#fff" target="_blank" rel="noopener"
             href="https://wa.me/{{ $waPhone }}?text={{ $encText }}">💬 واتساپ{{ $waPhone ? ' مشتری' : '' }}</a>
          <a class="btn btn-sm" style="background:#2AABEE;color:#fff" target="_blank" rel="noopener"
             href="https://t.me/share/url?url={{ rawurlencode($pubUrl) }}&text={{ rawurlencode("فاکتور {$inv->invoice_no} — " . \App\Services\Branding::get('company_name')) }}">✈️ تلگرام</a>
          <a class="btn btn-sm" style="background:#57BB63;color:#fff" target="_blank" rel="noopener"
             href="https://web.bale.ai/">🕊 بله</a>
          <a class="btn btn-sm btn-outline" href="mailto:?subject={{ rawurlencode('فاکتور ' . $inv->invoice_no) }}&body={{ $encText }}">📧 ایمیل</a>
          <button type="button" class="btn btn-sm btn-outline"
                  onclick="navigator.clipboard.writeText(document.getElementById('pubLink').value + String.fromCharCode(10) + {{ \Illuminate\Support\Js::from($shareText) }});this.textContent='✓ کپی شد'">📋 کپی متن + لینک</button>
        </div>
        <div style="font-size:10.5px;color:var(--muted);margin-top:6px">
          واتساپ: اگر «تلفن خریدار» در فاکتور ثبت باشد، مستقیم به شماره او باز می‌شود. بله: پس از باز شدن نسخه وب، متن کپی‌شده را جای‌گذاری کنید.
        </div>
      </div>
    </div>

    @if($lastDoc)
    <div class="card">
      <div class="card-h">🧾 زنجیره اسناد مودیان</div>
      <div class="card-b" style="padding:0">
        <table>
          @php
            $chain = \App\Models\MoadianInvoice::where('dispatch_key', $d->dispatch_key)->orderBy('id')->get();
          @endphp
          @foreach($chain as $doc)
          <tr>
            <td><span class="badge {{ $doc->ins==1?'b-green':($doc->ins==3?'b-red':'b-gold') }}">{{ $doc->insLabel() }}</span></td>
            <td style="font-size:11px"><a href="{{ route('moadian.show', $doc) }}">{{ $doc->inno ?: ('#'.$doc->id) }}</a> — {{ $doc->statusLabel() }}</td>
            <td style="font-size:10px;direction:ltr">{{ $doc->taxid }}</td>
          </tr>
          @endforeach
        </table>
      </div>
    </div>
    @endif
  </div>
</div>

@if($canManage && $inv->status !== 'void')
@php
  $existingItems = $inv->items->map(function ($it) {
      return ['sstid' => $it->sstid, 'title' => $it->title, 'mu' => $it->mu,
              'qty' => (float) $it->qty, 'fee' => (float) $it->fee,
              'dis' => (float) $it->dis, 'vra' => (float) $it->vra];
  })->values();
@endphp
<script>
const UNITS = {!! json_encode($units, JSON_UNESCAPED_UNICODE) !!};
const EXISTING = {!! json_encode($existingItems, JSON_UNESCAPED_UNICODE) !!};
let eIdx = 0;
function addEditRow(d = {}) {
  const wrap = document.getElementById('editRows');
  const div = document.createElement('div');
  div.style = 'border:1px solid #e2e8f0;border-radius:6px;padding:8px;margin:6px 0;display:grid;gap:6px';
  let unitOpts = '';
  for (const [code, name] of Object.entries(UNITS)) unitOpts += `<option value="${code}" ${d.mu===code?'selected':''}>${name}</option>`;
  div.innerHTML = `
    <div style="display:flex;gap:6px">
      <input name="items[${eIdx}][title]" value="${d.title||''}" placeholder="شرح" required style="flex:2">
      <input name="items[${eIdx}][sstid]" value="${d.sstid||''}" placeholder="شناسه ۱۳ رقمی" pattern="\\d{13}" maxlength="13" style="flex:1;direction:ltr">
      <button type="button" class="btn btn-sm btn-outline" onclick="this.closest('div').parentNode.remove()">✕</button>
    </div>
    <div style="display:flex;gap:6px">
      <select name="items[${eIdx}][mu]" style="flex:1">${unitOpts}</select>
      <input name="items[${eIdx}][qty]" type="number" step="0.0001" min="0.0001" value="${d.qty||''}" placeholder="مقدار" required style="flex:1">
      <input name="items[${eIdx}][fee]" type="number" step="1" min="0" value="${d.fee||''}" placeholder="فی" required style="flex:1">
      <input name="items[${eIdx}][dis]" type="number" step="1" min="0" value="${d.dis||0}" placeholder="تخفیف" style="flex:1">
      <input name="items[${eIdx}][vra]" type="number" step="0.01" min="0" max="100" value="${d.vra??0}" style="width:70px" title="نرخ ٪">
    </div>`;
  wrap.appendChild(div);
  eIdx++;
}
EXISTING.forEach(d => addEditRow(d));
if (!EXISTING.length) addEditRow();
</script>
@endif

@endsection
