@extends('layouts.app')
@section('title', 'نامه بانکی واریز حقوق')
@section('content')

{{-- (v5.22) فرم تغییر دوره (سال/ماه) — برای بروزشدن فهرست تفکیک صادرشده/نشده --}}
<div class="card" style="margin-bottom:14px">
  <div class="card-b" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
    <form method="GET" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
      <div><label>سال حقوق</label><input name="year" type="number" value="{{ $year }}" style="width:110px"></div>
      <div><label>ماه حقوق</label>
        <select name="month" style="min-width:130px">
          @for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($month==$m)>{{ \App\Models\Payslip::monthName($m) }}</option>@endfor
        </select>
      </div>
      <button class="btn btn-primary">نمایش وضعیت این دوره</button>
    </form>
    <div style="font-size:12px;color:var(--muted);line-height:2">
      💡 نامه از روی <strong>فیش‌های حقوقی نهایی‌شده</strong> دوره ساخته می‌شود. می‌توانید برای <strong>همه پرسنل</strong> یا فقط <strong>تعداد مشخصی از پرسنل (انتخاب با چک‌مارک)</strong> نامه صادر کنید — وضعیت «نامه صادر شده / نشده» هر پرسنل در جدول زیر کاملاً شفاف است.
    </div>
  </div>
</div>

<div class="grid g2" style="grid-template-columns: 480px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">🏦 صدور نامه بانکی واریز حقوق — {{ \App\Models\Payslip::monthName($month) }} {{ $year }}</div>
    <div class="card-b">
      <form method="POST" action="{{ route('bankletter.store') }}">
        @csrf
        <input type="hidden" name="year" value="{{ $year }}">
        <input type="hidden" name="month" value="{{ $month }}">
        <div style="display:grid;gap:10px">
          <div><label>نام بانک *</label><input name="bank_name" value="{{ old('bank_name', $defaults['bankletter_bank_name']) }}" placeholder="ملی / ملت / صادرات ..." required></div>
          <div><label>شعبه بانک</label><input name="bank_branch" value="{{ old('bank_branch', $defaults['bankletter_bank_branch']) }}" placeholder="شعبه مرکزی بندرجاسک"></div>
          <div><label>نام درخواست‌دهنده (صاحب امضای حساب) *</label><input name="requester_name" value="{{ old('requester_name', $defaults['bankletter_requester_name']) }}" placeholder="آقای / خانم ..." required></div>
          <div><label>شماره حساب شرکت (برداشت) *</label><input name="account_no" value="{{ old('account_no', $defaults['bankletter_account_no']) }}" style="direction:ltr;text-align:center" required></div>
          <div><label>تاریخ برداشت و واریز (شمسی)</label><input name="pay_jdate" value="{{ old('pay_jdate', \Morilog\Jalali\Jalalian::now()->format('Y/m/d')) }}" style="direction:ltr;text-align:center"></div>
          <div><label>عنوان پرداخت — خالی = «حقوق [ماه] ماه [سال]»</label><input name="pay_title" value="{{ old('pay_title') }}" placeholder="حقوق {{ \App\Models\Payslip::monthName($month) }} ماه {{ $year }}"></div>

          {{-- ═══ (v5.22) دامنه پرسنل: همه یا انتخابی با چک‌مارک ═══ --}}
          <div style="border-top:1px dashed var(--border);padding-top:10px">
            <label style="font-weight:700;display:block;margin-bottom:8px">دامنه پرسنل نامه</label>
            <label style="display:flex;gap:8px;align-items:center;font-weight:400;margin-bottom:6px;cursor:pointer">
              <input type="radio" name="scope" value="all" checked onchange="scopeChanged()" style="width:17px;height:17px"> <strong>همه پرسنلِ بدون نامه</strong> در این دوره
            </label>
            <label style="display:flex;gap:8px;align-items:center;font-weight:400;cursor:pointer">
              <input type="radio" name="scope" value="custom" onchange="scopeChanged()" style="width:17px;height:17px"> <strong>فقط پرسنل انتخاب‌شده</strong> (چک‌مارک از فهرست زیر)
            </label>

            <div id="pkBox" style="display:none;margin-top:10px;border:1.5px solid var(--border);border-radius:10px;overflow:hidden">
              <div style="display:flex;gap:8px;align-items:center;background:#f8fafc;padding:8px 10px;border-bottom:1px solid var(--border);flex-wrap:wrap">
                <input id="pkSearch" placeholder="🔍 جستجوی نام / کد پرسنلی..." oninput="pkFilter()" style="flex:1;min-width:150px;font-size:12.5px">
                <label style="display:flex;gap:6px;align-items:center;font-size:12px;font-weight:700;margin:0;cursor:pointer;white-space:nowrap">
                  <input type="checkbox" id="pkAll" onchange="pkToggleAll(this)" style="width:17px;height:17px"> انتخاب همه
                </label>
                <span class="badge b-gold" id="pkCount">۰ انتخاب</span>
              </div>
              <div style="max-height:300px;overflow-y:auto">
                @forelse($slips as $s)
                @php $issued = $issuedIds->contains($s->personnel_id); @endphp
                <label class="pk-row" data-name="{{ $s->personnel->full_name }} {{ $s->personnel->code }}" style="display:flex;gap:10px;align-items:center;padding:9px 12px;border-bottom:1px solid #f1f5f9;font-weight:400;cursor:pointer;{{ $issued ? 'background:#f0fdf4;opacity:.75' : '' }}">
                  <input type="checkbox" name="personnel_ids[]" value="{{ $s->personnel_id }}" onchange="pkCount()" @disabled($issued) style="width:19px;height:19px;flex-shrink:0">
                  <span style="flex:1;font-size:13px"><strong>{{ $s->personnel->full_name }}</strong>
                    <span style="color:var(--muted);font-size:11px">— کد {{ $s->personnel->code }}</span>
                    <div style="font-size:11px;color:var(--muted)">خالص فیش: {{ number_format((int)$s->net_pay) }} ریال</div>
                  </span>
                  @if($issued)<span class="badge b-green" style="font-size:10px">✓ نامه صادر شده</span>@endif
                </label>
                @empty
                <div style="padding:20px;text-align:center;color:var(--muted);font-size:12.5px">برای این دوره فیش نهایی‌شده‌ای وجود ندارد.</div>
                @endforelse
              </div>
            </div>
          </div>

          <button class="btn btn-gold">🏦 صدور نامه بانکی</button>
        </div>
      </form>
    </div>
  </div>

  <div style="align-self:flex-start">
    {{-- ═══ (v5.22) تفکیک شفاف: صادرشده / صادرنشده در دوره انتخابی ═══ --}}
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">👥 وضعیت پرسنل دوره {{ \App\Models\Payslip::monthName($month) }} {{ $year }}
        <span class="badge b-green">{{ $slips->filter(fn($s)=>$issuedIds->contains($s->personnel_id))->count() }} با نامه</span>
        <span class="badge b-red">{{ $slips->reject(fn($s)=>$issuedIds->contains($s->personnel_id))->count() }} بدون نامه</span>
      </div>
      <div class="card-b" style="padding:0;max-height:340px;overflow-y:auto">
        <table>
          <tr><th>#</th><th>پرسنل</th><th>کد</th><th>خالص فیش (ریال)</th><th>وضعیت نامه بانکی</th></tr>
          @forelse($slips as $i => $s)
          @php $issued = $issuedIds->contains($s->personnel_id); @endphp
          <tr style="{{ $issued ? 'background:#f0fdf4' : 'background:#fff7f7' }}">
            <td>{{ $i + 1 }}</td>
            <td><strong>{{ $s->personnel->full_name }}</strong></td>
            <td>{{ $s->personnel->code }}</td>
            <td class="money">{{ number_format((int)$s->net_pay) }}</td>
            <td>
              @if($issued)<span class="badge b-green">✓ نامه صادر شده</span>
              @else<span class="badge b-red">✗ نامه صادر نشده</span>@endif
            </td>
          </tr>
          @empty
          <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px">فیش نهایی‌شده‌ای برای این دوره نیست — ابتدا حقوق ماه را محاسبه و نهایی کنید.</td></tr>
          @endforelse
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-h">📑 نامه‌های صادرشده ({{ $letters->total() }})</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>شماره</th><th>دوره حقوق</th><th>دامنه</th><th>بانک</th><th>تعداد پرسنل</th><th>جمع (ریال)</th><th>پرداخت‌شده</th><th>وضعیت</th><th></th></tr>
          @forelse($letters as $l)
          <tr>
            <td><strong style="direction:ltr;display:inline-block">{{ $l->letter_no }}</strong></td>
            <td>{{ \App\Models\Payslip::monthName($l->month) }} {{ $l->year }}</td>
            <td><span class="badge {{ ($l->scope ?? 'all') === 'custom' ? 'b-gold' : 'b-blue' }}" style="font-size:10px">{{ ($l->scope ?? 'all') === 'custom' ? '☑ انتخابی' : '👥 همه' }}</span></td>
            <td>{{ $l->bank_name }}{{ $l->bank_branch ? ' — ' . $l->bank_branch : '' }}</td>
            <td>{{ $l->items->count() }}</td>
            <td class="money">{{ number_format($l->totalAmount()) }}</td>
            <td>
              <span class="badge {{ $l->paidCount() === $l->items->count() ? 'b-green' : 'b-gold' }}">{{ $l->paidCount() }} / {{ $l->items->count() }}</span>
            </td>
            <td><span class="badge {{ ['draft'=>'b-gray','sent'=>'b-blue','paid'=>'b-green'][$l->status] ?? 'b-gray' }}">{{ $l->statusLabel() }}</span></td>
            <td style="white-space:nowrap">
              <a class="btn btn-sm btn-primary" href="{{ route('bankletter.show', $l) }}">مدیریت</a>
              <a class="btn btn-sm btn-outline" href="{{ route('bankletter.print', $l) }}" target="_blank" title="چاپ">🖨</a>
              <a class="btn btn-sm btn-outline" href="{{ route('bankletter.pdf', $l) }}" title="دانلود PDF">📄</a>
              <a class="btn btn-sm btn-outline" href="{{ route('bankletter.excel', $l) }}" title="خروجی اکسل">📊</a>
            </td>
          </tr>
          @empty
          <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:28px">هنوز نامه بانکی صادر نشده — از فرم روبه‌رو برای دوره دلخواه صادر کنید.</td></tr>
          @endforelse
        </table>
      </div>
    </div>
  </div>
</div>
{{ $letters->links() }}

<script>
function scopeChanged() {
  const custom = document.querySelector('input[name="scope"][value="custom"]').checked;
  document.getElementById('pkBox').style.display = custom ? 'block' : 'none';
}
function pkRows() { return Array.from(document.querySelectorAll('.pk-row')); }
function pkFilter() {
  const q = document.getElementById('pkSearch').value.trim();
  pkRows().forEach(row => { row.style.display = !q || row.dataset.name.includes(q) ? 'flex' : 'none'; });
}
function pkToggleAll(el) {
  pkRows().forEach(row => {
    if (row.style.display === 'none') return;
    const cb = row.querySelector('input[type=checkbox]');
    if (!cb.disabled) cb.checked = el.checked;
  });
  pkCount();
}
function pkCount() {
  const n = pkRows().filter(r => r.querySelector('input[type=checkbox]').checked).length;
  document.getElementById('pkCount').textContent = n.toLocaleString('fa-IR') + ' انتخاب';
}
</script>
@endsection
