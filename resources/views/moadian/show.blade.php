@extends('layouts.app')
@section('title', 'صورتحساب ' . ($inv->inno ?: ('#' . $inv->id)))
@section('content')

@php
  $canManage = auth()->user()->hasPermission('moadian.manage');
  $statusMap = ['draft'=>'b-gray','sent'=>'b-gold','confirmed'=>'b-green','failed'=>'b-red'];
@endphp

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;align-items:center">
  <a href="{{ route('moadian.index') }}" class="btn btn-sm btn-outline">→ فهرست صورتحساب‌ها</a>
  <a href="{{ route('moadian.print', $inv) }}" target="_blank" class="btn btn-sm btn-outline">🖨 چاپ</a>
  <span class="badge {{ $statusMap[$inv->status] ?? 'b-gray' }}" style="font-size:13px">{{ $inv->statusLabel() }}</span>
  <span class="badge {{ $inv->ins==1?'b-green':($inv->ins==3?'b-red':'b-gold') }}">{{ $inv->insLabel() }}</span>
  @if($inv->simulated)<span class="badge b-gray">🧪 شبیه‌سازی</span>@endif

  @if($canManage && in_array($inv->status, ['draft','failed']))
  <form method="POST" action="{{ route('moadian.send', $inv) }}" style="display:inline" onsubmit="return confirm('صورتحساب به سامانه مودیان ارسال شود؟ پس از ارسال، ویرایش مستقیم ممکن نیست.')">
    @csrf<button class="btn btn-sm btn-gold">📡 {{ $inv->status === 'failed' ? 'ارسال مجدد (retry)' : 'ارسال به سامانه مودیان' }}</button>
  </form>
  @endif
  @if($inv->uid)
  <form method="POST" action="{{ route('moadian.inquiry', $inv) }}" style="display:inline">
    @csrf<button class="btn btn-sm btn-outline">🔄 استعلام وضعیت</button>
  </form>
  @endif
  @if($canManage && in_array($inv->status, ['sent','confirmed']) && $inv->ins != 3)
  <form method="POST" action="{{ route('moadian.referral', $inv) }}" style="display:inline;margin-right:auto" onsubmit="return confirm('سند ارجاعی از روی این صورتحساب ساخته شود؟')">
    @csrf
    <select name="kind" class="btn-sm" style="padding:6px">
      @if($inv->ins != 4)<option value="2">صورتحساب اصلاحی</option>@endif
      <option value="4">برگشت از فروش</option>
      <option value="3">ابطالی</option>
    </select>
    <button class="btn btn-sm btn-outline">➕ صدور سند ارجاعی</button>
  </form>
  @endif
  @if($canManage && $inv->status === 'draft')
  <form method="POST" action="{{ route('moadian.destroy', $inv) }}" style="display:inline" onsubmit="return confirm('پیش‌نویس حذف شود؟')">
    @csrf @method('DELETE')<button class="btn btn-sm btn-outline" style="color:var(--red)">🗑️ حذف پیش‌نویس</button>
  </form>
  @endif
</div>

@if($inv->status === 'failed' && $inv->moadian_message)
<div class="alert alert-err" style="margin-bottom:14px">❌ خطای سازمان: <span style="direction:ltr;display:inline-block">{{ Str::limit($inv->moadian_message, 400) }}</span></div>
@endif

<div class="grid g2" style="grid-template-columns: 1fr 360px">
  <div>
    {{-- مشخصات و ردیف‌ها --}}
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">مشخصات صورتحساب</div>
      <div class="card-b" style="padding:0">
        <table>
          <tr><th>شماره مالیاتی (taxid)</th><td style="direction:ltr;font-family:monospace">{{ $inv->taxid ?: 'پس از ارسال تولید می‌شود' }}</td>
              <th>سریال داخلی</th><td>{{ $inv->inno ?: '—' }}</td></tr>
          <tr><th>تاریخ صدور</th><td>{{ $inv->jdate }}</td><th>الگو / نوع</th><td>{{ $inv->inpLabel() }} / نوع {{ $inv->inty }}</td></tr>
          <tr><th>خریدار</th><td>{{ $inv->buyer_name ?: 'مصرف‌کننده نهایی' }}</td><th>روش تسویه</th><td>{{ $inv->setmLabel() }}</td></tr>
          <tr><th>کد/شناسه ملی</th><td>{{ $inv->bid ?: '—' }}</td><th>شماره اقتصادی خریدار</th><td>{{ $inv->tinb ?: '—' }}</td></tr>
          @if($inv->irtaxid)
          <tr><th>مرجع (irtaxid)</th><td colspan="3" style="direction:ltr;font-family:monospace">
            {{ $inv->irtaxid }} @if($inv->reference)— <a href="{{ route('moadian.show', $inv->reference) }}">مشاهده مرجع</a>@endif
          </td></tr>
          @endif
          @if($inv->uid)
          <tr><th>شناسه ارسال (uid)</th><td style="direction:ltr;font-size:11px">{{ $inv->uid }}</td>
              <th>رسید سازمان</th><td style="direction:ltr;font-size:11px">{{ $inv->reference_number ?: '—' }}</td></tr>
          @endif
          @if($inv->source_type)
          <tr><th>سند مبدا</th><td colspan="3">
            @if($inv->source_type === \App\Models\Invoice::class && ($src = \App\Models\Invoice::find($inv->source_id)))
              🧾 <a href="{{ route('invoices.show', $src) }}">فاکتور {{ $src->invoice_no }}</a>
            @elseif($inv->source_type === \App\Models\Payslip::class && ($src = \App\Models\Payslip::find($inv->source_id)))
              💵 <a href="{{ route('payroll.show', $src) }}">فیش حقوقی {{ $src->personnel->full_name ?? '' }} — {{ \App\Models\Payslip::monthName($src->month) }} {{ $src->year }}</a>
            @else {{ class_basename($inv->source_type) }} #{{ $inv->source_id }}
            @endif
            @if($inv->dispatch_key)<span style="font-size:11px;color:var(--muted)"> | شناسه ارسال پایدار: <code style="direction:ltr">{{ $inv->dispatch_key }}</code></span>@endif
          </td></tr>
          @endif
        </table>
      </div>
    </div>

    <div class="card" style="margin-bottom:14px">
      <div class="card-h">ردیف‌های کالا/خدمت ({{ $inv->items->count() }})</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>#</th><th>شناسه</th><th>شرح</th><th>واحد</th><th>مقدار</th><th>فی</th><th>قبل تخفیف</th><th>تخفیف</th><th>نرخ٪</th><th>ارزش افزوده</th><th>جمع ردیف</th></tr>
          @foreach($inv->items as $i => $it)
          <tr>
            <td>{{ $i + 1 }}</td>
            <td style="direction:ltr;font-size:11px">{{ $it->sstid }}</td>
            <td>{{ $it->sstt }}</td>
            <td>{{ $it->unitLabel() }}</td>
            <td>{{ rtrim(rtrim(number_format((float)$it->am, 4), '0'), '.') }}</td>
            <td class="money">{{ number_format((float)$it->fee) }}</td>
            <td class="money">{{ number_format((float)$it->prdis) }}</td>
            <td class="money">{{ number_format((float)$it->dis) }}</td>
            <td>{{ rtrim(rtrim(number_format((float)$it->vra, 2), '0'), '.') }}</td>
            <td class="money">{{ number_format((float)$it->vam) }}</td>
            <td class="money"><strong>{{ number_format((float)$it->tsstam) }}</strong></td>
          </tr>
          @endforeach
          <tr style="background:#f8fafc;font-weight:700">
            <td colspan="6">جمع کل</td>
            <td class="money">{{ number_format((float)$inv->tprdis) }}</td>
            <td class="money">{{ number_format((float)$inv->tdis) }}</td>
            <td></td>
            <td class="money">{{ number_format((float)$inv->tvam) }}</td>
            <td class="money" style="color:var(--navy)">{{ number_format((float)$inv->tbill) }} ریال<br><small style="color:#0f766e;font-size:10px">{{ \App\Services\Money::toman($inv->tbill) }} تومان — {{ \App\Services\Money::tomanWords($inv->tbill) }}</small></td>
          </tr>
        </table>
      </div>
    </div>

    {{-- فرم ویرایش (فقط پیش‌نویس/خطادار) --}}
    @if($canManage && $inv->isEditable())
    <div class="card">
      <div class="card-h">✏️ ویرایش صورتحساب (قبل از ارسال)</div>
      <div class="card-b">
        <form method="POST" action="{{ route('moadian.update', $inv) }}">
          @csrf @method('PUT')
          <div style="display:grid;gap:10px">
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>نوع</label>
                <select name="inty"><option value="1" @selected($inv->inty==1)>با خریدار مشخص</option><option value="2" @selected($inv->inty==2)>بدون خریدار</option></select></div>
              <div style="flex:1"><label>الگو</label>
                <select name="inp">@foreach([1=>'فروش',4=>'پیمانکاری',7=>'صادرات'] as $v=>$l)<option value="{{ $v }}" @selected($inv->inp==$v)>{{ $l }}</option>@endforeach</select></div>
              <div style="flex:1"><label>تسویه</label>
                <select name="setm">@foreach([1=>'نقد',2=>'نسیه',3=>'نقد/نسیه'] as $v=>$l)<option value="{{ $v }}" @selected($inv->setm==$v)>{{ $l }}</option>@endforeach</select></div>
            </div>
            <div style="display:flex;gap:8px">
              <div style="flex:2"><label>نام خریدار</label><input name="buyer_name" value="{{ $inv->buyer_name }}"></div>
              <div style="flex:1"><label>نوع خریدار</label>
                <select name="tob"><option value="">—</option>@foreach([1=>'حقیقی',2=>'حقوقی',3=>'مشارکت مدنی',4=>'اتباع'] as $v=>$l)<option value="{{ $v }}" @selected($inv->tob==$v)>{{ $l }}</option>@endforeach</select></div>
            </div>
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>کد/شناسه ملی</label><input name="bid" value="{{ $inv->bid }}"></div>
              <div style="flex:1"><label>شماره اقتصادی</label><input name="tinb" value="{{ $inv->tinb }}"></div>
              <div style="flex:1"><label>کدپستی</label><input name="bpc" value="{{ $inv->bpc }}"></div>
            </div>
            <input type="hidden" name="customer_id" value="{{ $inv->customer_id }}">

            <label style="font-weight:700">ردیف‌ها (ویرایش کامل)</label>
            <div id="editRows"></div>
            <div><button type="button" class="btn btn-sm btn-outline" onclick="addEditRow()">＋ افزودن ردیف</button></div>
            <div><label>یادداشت</label><input name="notes" value="{{ $inv->notes }}"></div>
            <button class="btn btn-gold">💾 ذخیره تغییرات</button>
          </div>
        </form>
      </div>
    </div>
    @endif
  </div>

  <div style="align-self:flex-start">
    {{-- اسناد ارجاعی --}}
    @if($inv->children->count() || $inv->reference)
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">🔗 زنجیره اسناد</div>
      <div class="card-b" style="padding:0">
        <table>
          @if($inv->reference)
          <tr><td><span class="badge b-gray">مرجع</span></td><td><a href="{{ route('moadian.show', $inv->reference) }}">{{ $inv->reference->inno }} — {{ $inv->reference->insLabel() }}</a></td></tr>
          @endif
          @foreach($inv->children as $ch)
          <tr><td><span class="badge {{ $ch->ins==3?'b-red':'b-gold' }}">{{ $ch->insLabel() }}</span></td>
              <td><a href="{{ route('moadian.show', $ch) }}">{{ $ch->inno ?: ('#'.$ch->id) }}</a> — {{ $ch->statusLabel() }}</td></tr>
          @endforeach
        </table>
      </div>
    </div>
    @endif

    {{-- تاریخچه تبادل --}}
    <div class="card">
      <div class="card-h">🕐 تاریخچه تبادل با سازمان</div>
      <div class="card-b" style="padding:0;max-height:500px;overflow-y:auto">
        <table>
          @forelse($inv->logs as $log)
          <tr>
            <td style="font-size:11px">
              {{ $log->success ? '✅' : '❌' }} {{ $log->actionLabel() }}
              @if($log->simulated)<span class="badge b-gray">🧪</span>@endif
              <div style="color:var(--muted)">{{ \Morilog\Jalali\Jalalian::fromDateTime($log->created_at)->format('Y/m/d H:i') }} — {{ $log->user_name }}</div>
              @if($log->response)<details><summary style="cursor:pointer;color:var(--navy)">جزئیات</summary><pre style="font-size:10px;white-space:pre-wrap;direction:ltr;max-height:150px;overflow:auto">{{ Str::limit($log->response, 800) }}</pre></details>@endif
            </td>
          </tr>
          @empty
          <tr><td style="text-align:center;color:var(--muted);padding:20px">هنوز تبادلی انجام نشده.</td></tr>
          @endforelse
        </table>
      </div>
    </div>
  </div>
</div>

@if($canManage && $inv->isEditable())
@php
  $existingItems = $inv->items->map(function ($it) {
      return ['sstid' => $it->sstid, 'sstt' => $it->sstt, 'mu' => $it->mu,
              'am' => (float) $it->am, 'fee' => (float) $it->fee,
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
      <input name="items[${eIdx}][sstid]" value="${d.sstid||''}" placeholder="شناسه ۱۳ رقمی" required pattern="\\d{13}" maxlength="13" style="flex:1;direction:ltr">
      <input name="items[${eIdx}][sstt]" value="${d.sstt||''}" placeholder="شرح" required style="flex:2">
      <button type="button" class="btn btn-sm btn-outline" onclick="this.closest('div').parentNode.remove()">✕</button>
    </div>
    <div style="display:flex;gap:6px">
      <select name="items[${eIdx}][mu]" style="flex:1">${unitOpts}</select>
      <input name="items[${eIdx}][am]" type="number" step="0.0001" min="0.0001" value="${d.am||''}" placeholder="مقدار" required style="flex:1">
      <input name="items[${eIdx}][fee]" type="number" step="1" min="0" value="${d.fee||''}" placeholder="فی" required style="flex:1">
      <input name="items[${eIdx}][dis]" type="number" step="1" min="0" value="${d.dis||0}" placeholder="تخفیف" style="flex:1">
      <input name="items[${eIdx}][vra]" type="number" step="0.01" min="0" max="100" value="${d.vra??10}" style="width:70px" title="نرخ ٪">
    </div>`;
  wrap.appendChild(div);
  eIdx++;
}
EXISTING.forEach(d => addEditRow(d));
if (!EXISTING.length) addEditRow();
</script>
@endif

@endsection
