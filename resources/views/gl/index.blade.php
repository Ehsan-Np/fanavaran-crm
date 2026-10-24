@extends('layouts.app')
@section('title', 'حسابداری — دفتر روزنامه')
@section('content')

<div style="margin-bottom:14px;display:flex;gap:8px;flex-wrap:wrap">
  <a class="btn btn-sm btn-outline" href="{{ route('gl.trial') }}">⚖ تراز آزمایشی</a>
  <a class="btn btn-sm btn-outline" href="{{ route('gl.profit-loss') }}">📈 سود و زیان</a>
  <a class="btn btn-sm btn-outline" href="{{ route('gl.export-journal') }}">⬇ اکسل دفتر روزنامه</a>
  <form method="POST" action="{{ route('gl.post-payroll') }}" style="display:inline-flex;gap:6px;align-items:center">@csrf
    <input type="hidden" name="year" value="{{ \Morilog\Jalali\Jalalian::now()->getYear() }}">
    <select name="month" style="width:110px">@for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($m == max(1, \Morilog\Jalali\Jalalian::now()->getMonth()-1))>{{ \App\Models\Payslip::monthName($m) }}</option>@endfor</select>
    <button class="btn btn-sm btn-gold" onclick="return confirm('سند خودکار حقوق این ماه صادر شود؟ (ضدتکرار)')">🧾 سند حقوق ماه</button>
  </form>
  {{-- 🧮 (v5.54) سند تعهدی ۱/۱۲ عیدی و سنوات — ترازنامه همیشه سود واقعی --}}
  <form method="POST" action="{{ route('gl.post-accrual') }}" style="display:inline-flex;gap:6px;align-items:center">@csrf
    <input type="hidden" name="year" value="{{ \Morilog\Jalali\Jalalian::now()->getYear() }}">
    <select name="month" style="width:110px">@for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($m == max(1, \Morilog\Jalali\Jalalian::now()->getMonth()-1))>{{ \App\Models\Payslip::monthName($m) }}</option>@endfor</select>
    <button class="btn btn-sm btn-outline" onclick="return confirm('سند تعهدی ۱/۱۲ عیدی و سنوات این ماه صادر شود؟ (بدهکار هزینه حقوق / بستانکار ذخیره ۲۱۰۶ — ضدتکرار)')">🧮 سند تعهدی عیدی/سنوات</button>
  </form>
  <form method="POST" action="{{ route('gl.post-invoices') }}" style="display:inline-flex;gap:6px;align-items:center">@csrf
    <input type="hidden" name="year" value="{{ \Morilog\Jalali\Jalalian::now()->getYear() }}">
    <select name="month" style="width:110px">@for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($m == \Morilog\Jalali\Jalalian::now()->getMonth())>{{ \App\Models\Payslip::monthName($m) }}</option>@endfor</select>
    <button class="btn btn-sm btn-gold" onclick="return confirm('سند خودکار فاکتورهای این ماه صادر شود؟')">🧾 سند فاکتورهای ماه</button>
  </form>
</div>

<div class="grid g2" style="grid-template-columns: 440px 1fr">
  {{-- سند دستی --}}
  <div class="card" style="align-self:flex-start">
    <div class="card-h">✍ سند دستی جدید <span style="font-size:11px;color:var(--muted)">(شماره بعدی: {{ $nextNo }})</span></div>
    <div class="card-b">
      <form method="POST" action="{{ route('gl.store') }}" id="glForm">
        @csrf
        <div style="display:grid;gap:10px">
          <div style="display:grid;grid-template-columns:130px 1fr;gap:10px">
            <div><label>تاریخ *</label><input name="jdate" value="{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}" style="direction:ltr;text-align:center" required></div>
            <div><label>شرح سند *</label><input name="memo" required placeholder="خرید ماهی از صیادان"></div>
          </div>
          <div id="glLines"></div>
          <button type="button" class="btn btn-sm btn-outline" onclick="addGlLine()">＋ آرتیکل</button>
          <div id="glSum" style="font-size:12px;font-weight:700;padding:8px 10px;border-radius:8px;background:#f1f5f9">بدهکار: ۰ | بستانکار: ۰</div>
          <button class="btn btn-gold">💾 ثبت سند (توازن اجباری)</button>
        </div>
      </form>
    </div>
  </div>

  {{-- فهرست اسناد --}}
  <div class="card" style="align-self:flex-start">
    <div class="card-h">📒 دفتر روزنامه ({{ $stats['entries'] }} سند — این ماه: {{ $stats['this_month'] }})
      <form method="GET" style="display:flex;gap:6px">
        <input name="search" value="{{ request('search') }}" placeholder="شرح/شماره" style="width:140px">
        <button class="btn btn-sm btn-primary">جستجو</button>
      </form>
    </div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th>سند</th><th>تاریخ</th><th>شرح</th><th>مبلغ (ریال)</th><th>منبع</th><th></th></tr>
        @forelse($entries as $e)
        <tr>
          <td><strong>{{ $e->no }}</strong></td>
          <td class="money">{{ $e->jdate }}</td>
          <td>{{ $e->memo }}
            <div style="font-size:10.5px;color:var(--muted)">
              @foreach($e->lines as $l)
                {{ $l->account->code ?? '' }} {{ $l->debit > 0 ? 'بد ' . number_format($l->debit) : 'بس ' . number_format($l->credit) }}@if(!$loop->last) | @endif
              @endforeach
            </div>
          </td>
          <td class="money"><strong>{{ number_format($e->totalDebit()) }}</strong></td>
          <td>@if($e->source_type)<span class="badge b-blue" style="font-size:10px">{{ $e->source_type }}</span>@else<span class="badge b-gray" style="font-size:10px">دستی</span>@endif</td>
          <td>
            <form method="POST" action="{{ route('gl.destroy', $e) }}" onsubmit="return confirm('سند {{ $e->no }} حذف شود؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:28px">سندی ثبت نشده — با «سند حقوق ماه» یا «سند فاکتورهای ماه» شروع کنید.</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $entries->links() }}

<script>
const glAccounts = @json($accounts->map(fn($a) => ['id' => $a->id, 'label' => $a->code . ' — ' . $a->name]));
let glIdx = 0;
function addGlLine() {
  const d = document.createElement('div');
  d.style.cssText = 'display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:6px;margin-bottom:6px';
  d.innerHTML = `
    <select name="lines[${glIdx}][account_id]" required style="font-size:12px">
      <option value="">— حساب —</option>
      ${glAccounts.map(a => `<option value="${a.id}">${a.label}</option>`).join('')}
    </select>
    <input name="lines[${glIdx}][debit]" type="number" min="0" placeholder="بدهکار" oninput="glSum()" style="direction:ltr;font-size:12px">
    <input name="lines[${glIdx}][credit]" type="number" min="0" placeholder="بستانکار" oninput="glSum()" style="direction:ltr;font-size:12px">
    <button type="button" class="btn btn-sm btn-danger" onclick="this.parentElement.remove();glSum()">✕</button>`;
  document.getElementById('glLines').appendChild(d);
  glIdx++;
}
function glSum() {
  let deb = 0, cre = 0;
  document.querySelectorAll('[name$="[debit]"]').forEach(i => deb += +i.value || 0);
  document.querySelectorAll('[name$="[credit]"]').forEach(i => cre += +i.value || 0);
  const el = document.getElementById('glSum');
  el.textContent = `بدهکار: ${deb.toLocaleString('fa-IR')} | بستانکار: ${cre.toLocaleString('fa-IR')}` + (deb === cre && deb > 0 ? ' ✓ تراز' : ' — تراز نیست');
  el.style.background = deb === cre && deb > 0 ? '#e6f4ea' : '#fee2e2';
}
addGlLine(); addGlLine();
</script>
@endsection
