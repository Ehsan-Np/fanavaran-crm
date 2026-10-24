@extends('layouts.app')
@section('title', 'مغایرت‌گیری شارژ ↔ واریز بانکی — ' . $fund->name)
@section('content')

{{-- ⚖ (v5.41) مغایرت‌گیری گردش مالی تنخواه:
     شارژهای دفتری ثبت‌شده ↔ واریزهای واقعی صورتحساب بانکی — اختلاف رقم‌به‌رقم و شفاف --}}

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;font-size:12.5px">
    <span style="font-weight:800;color:var(--navy)">⚖ مغایرت‌گیری شارژ دفتری ↔ واریز بانکی — {{ $fund->name }}</span>
    <span>تنخواه‌دار: {{ $fund->holder->full_name ?? '' }}</span>
    <span style="margin-right:auto"></span>
    <form method="POST" action="{{ route('pettycash.reconcile.auto', $fund) }}" style="display:inline">
      @csrf<button class="btn btn-sm btn-gold" title="تطبیق خودکار شارژهای بدون واریز با واریزهای هم‌مبلغ در بازه ±۳ روز">🤖 تطبیق خودکار</button>
    </form>
    <a class="btn btn-sm btn-outline" href="{{ route('pettycash.show', $fund) }}">↩ دفتر تنخواه</a>
  </div>
</div>

{{-- سرجمع اختلاف حساب — رقم‌به‌رقم --}}
<div class="grid g4" style="margin-bottom:10px">
  <div class="stat"><div class="num" style="font-size:15px;color:var(--green)">{{ number_format($totals['bank_deposits']) }}</div><div class="lbl">🏦 کل واریز واقعی بانک (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:15px">{{ number_format($totals['book_charges']) }}</div><div class="lbl">📒 کل شارژ دفتری ثبت‌شده (ریال)</div></div>
  <div class="stat {{ $totals['charge_diff'] == 0 ? 'gold' : '' }}">
    <div class="num" style="font-size:15px;color:{{ $totals['charge_diff'] == 0 ? 'var(--green)' : 'var(--red)' }}">{{ $totals['charge_diff'] == 0 ? '✓ صفر' : number_format(abs($totals['charge_diff'])) }}</div>
    <div class="lbl">{{ $totals['charge_diff'] == 0 ? 'اختلاف واریز و شارژ: تراز ✓' : ($totals['charge_diff'] > 0 ? '⚠ واریز بانکی بیشتر از شارژ دفتری' : '⚠ شارژ دفتری بیشتر از واریز بانکی') }}</div>
  </div>
  <div class="stat"><div class="num" style="font-size:15px">{{ number_format($totals['matched_count']) }}</div><div class="lbl">✅ تطبیق‌خورده ({{ number_format($totals['matched_amount']) }} ریال)</div></div>
</div>
<div class="grid g3" style="margin-bottom:16px">
  <div class="stat"><div class="num" style="font-size:15px;color:var(--red)">{{ number_format($totals['bank_withdrawals']) }}</div><div class="lbl">🏦 کل برداشت واقعی بانک (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:15px">{{ number_format($totals['book_expenses']) }}</div><div class="lbl">📒 کل هزینه دفتری معتبر (ریال)</div></div>
  <div class="stat">
    <div class="num" style="font-size:15px;color:{{ $totals['expense_diff'] == 0 ? 'var(--green)' : 'var(--red)' }}">{{ $totals['expense_diff'] == 0 ? '✓ صفر' : number_format(abs($totals['expense_diff'])) }}</div>
    <div class="lbl">{{ $totals['expense_diff'] == 0 ? 'اختلاف برداشت و هزینه: تراز ✓' : ($totals['expense_diff'] > 0 ? '⚠ برداشت بانکی بیشتر از هزینه ثبت‌شده (هزینه ثبت‌نشده دارید)' : '⚠ هزینه دفتری بیشتر از برداشت بانکی') }}</div>
  </div>
</div>

<div class="grid g2" style="align-items:start">
  {{-- واریزهای بانکی بدون شارژ --}}
  <div class="card" style="border:2px solid #b45309;background:#fffdf5">
    <div class="card-h">🏦 واریز بانکی هست، شارژ ثبت نشده ({{ $unmatchedDeposits->count() }} — {{ number_format($totals['unmatched_deposits_amount']) }} ریال)</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table style="font-size:11.5px">
        <tr><th>تاریخ</th><th>شرح</th><th>مبلغ (ریال)</th><th>اقدام</th></tr>
        @forelse($unmatchedDeposits as $d)
        <tr>
          <td style="white-space:nowrap">{{ $d->jdate }}</td>
          <td style="text-align:right;max-width:200px">{{ mb_substr((string)$d->description, 0, 60) }}
            @if($d->counterparty_name)<br><span class="badge b-green" style="font-size:10px">👤 {{ $d->counterparty_name }}</span>@endif
          </td>
          <td style="color:var(--green);font-weight:800">{{ number_format((float)$d->deposit) }}</td>
          <td style="white-space:nowrap">
            @if($isFinance)
            <form method="POST" action="{{ route('pettycash.reconcile.create-charge', $fund) }}" style="display:inline"
                  onsubmit="return confirm('این واریز {{ number_format((float)$d->deposit) }} ریالی به‌عنوان شارژ تنخواه ثبت و تطبیق شود؟ مانده بروزرسانی می‌شود.')">
              @csrf<input type="hidden" name="txn_id" value="{{ $d->id }}">
              <button class="btn btn-sm btn-gold" title="ثبت به‌عنوان شارژ + تطبیق در یک کلیک">💰 ثبت شارژ</button>
            </form>
            @endif
            <button type="button" class="btn btn-sm btn-outline" onclick="pickTxn({{ $d->id }}, '{{ number_format((float)$d->deposit) }}')" title="تطبیق دستی با یک شارژ موجود">🔗</button>
          </td>
        </tr>
        @empty
        <tr><td colspan="4" style="text-align:center;color:var(--green);padding:20px">✓ همه واریزهای بانکی شارژ متناظر دارند</td></tr>
        @endforelse
      </table>
    </div>
  </div>

  {{-- شارژهای دفتری بدون واریز --}}
  <div class="card" style="border:2px solid #9f1239;background:#fff7f8">
    <div class="card-h">📒 شارژ ثبت شده، واریز بانکی پیدا نشد ({{ $unmatchedCharges->count() }} — {{ number_format($totals['unmatched_charges_amount']) }} ریال)</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table style="font-size:11.5px">
        <tr><th>تاریخ</th><th>مبلغ (ریال)</th><th>پیگیری</th><th>واریزکننده</th><th>تطبیق دستی</th></tr>
        @forelse($unmatchedCharges as $c)
        <tr>
          <td style="white-space:nowrap">{{ $c->jdate }}</td>
          <td style="font-weight:800">{{ number_format((float)$c->amount) }}</td>
          <td>{{ $c->payment_reference ?: '—' }}</td>
          <td>{{ $c->chargedBy->full_name ?? '—' }}</td>
          <td>
            <button type="button" class="btn btn-sm btn-outline txn-target" data-charge="{{ $c->id }}"
                    onclick="pickCharge({{ $c->id }}, '{{ number_format((float)$c->amount) }}')"
                    title="ابتدا این شارژ، سپس تراکنش واریزی را از ستون مقابل انتخاب کنید">🔗 انتخاب برای تطبیق</button>
          </td>
        </tr>
        @empty
        <tr><td colspan="5" style="text-align:center;color:var(--green);padding:20px">✓ همه شارژهای دفتری واریز متناظر دارند</td></tr>
        @endforelse
      </table>
    </div>
    <div class="card-b" style="font-size:11px;color:var(--muted)">
      💡 شارژ بدون واریز بانکی یعنی: واریز نقدی بوده، از حساب دیگری آمده که صورتحسابش درون‌ریزی نشده، یا ثبت اشتباه است.
    </div>
  </div>
</div>

{{-- تطبیق‌خورده‌ها --}}
<div class="card">
  <div class="card-h">✅ تطبیق‌خورده‌ها ({{ $matched->count() }})</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:11.5px">
      <tr><th>تاریخ شارژ</th><th>مبلغ شارژ (ریال)</th><th>تاریخ واریز بانک</th><th>مبلغ واریز (ریال)</th><th>اختلاف</th><th>نوع تطبیق</th><th></th></tr>
      @forelse($matched as $m)
      @php $diff = (int)($m['txn']->deposit ?? 0) - (int)$m['charge']->amount; @endphp
      <tr>
        <td>{{ $m['charge']->jdate }}</td>
        <td style="font-weight:700">{{ number_format((float)$m['charge']->amount) }}</td>
        <td>{{ $m['txn']->jdate ?? '—' }}</td>
        <td style="color:var(--green);font-weight:700">{{ $m['txn'] ? number_format((float)$m['txn']->deposit) : '—' }}</td>
        <td style="color:{{ $diff == 0 ? 'var(--green)' : 'var(--red)' }};font-weight:800">{{ $diff == 0 ? '✓ صفر' : number_format(abs($diff)) }}</td>
        <td><span class="badge {{ ($m['charge']->match_type ?? '') === 'auto' ? 'b-blue' : 'b-gold' }}">{{ ($m['charge']->match_type ?? '') === 'auto' ? '🤖 خودکار' : '✋ دستی' }}</span></td>
        <td>
          <form method="POST" action="{{ route('pettycash.reconcile.unmatch', [$fund, $m['charge']]) }}" style="display:inline"
                onsubmit="return confirm('تطبیق این شارژ لغو شود؟')">
            @csrf<button class="btn btn-sm btn-outline" style="color:var(--red)">✗ لغو</button>
          </form>
        </td>
      </tr>
      @empty
      <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:22px">هنوز تطبیقی ثبت نشده — با «🤖 تطبیق خودکار» شروع کنید</td></tr>
      @endforelse
    </table>
  </div>
</div>

{{-- فرم تطبیق دستی --}}
<form method="POST" action="{{ route('pettycash.reconcile.match', $fund) }}" id="matchForm">
  @csrf
  <input type="hidden" name="charge_id" id="mf_charge">
  <input type="hidden" name="txn_id" id="mf_txn">
</form>
<div id="matchBar" style="display:none;position:fixed;bottom:18px;right:50%;transform:translateX(50%);background:var(--navy);color:#fff;border-radius:10px;padding:10px 18px;z-index:99;font-size:12.5px;display:none;gap:10px;align-items:center">
  <span id="matchTxt"></span>
  <button class="btn btn-sm btn-gold" onclick="submitMatch()">✓ ثبت تطبیق</button>
  <button class="btn btn-sm btn-outline" style="color:#fff" onclick="resetMatch()">انصراف</button>
</div>

<script>
var selCharge = null, selTxn = null, selChargeAmt = '', selTxnAmt = '';
function refreshBar() {
  var bar = document.getElementById('matchBar'), txt = document.getElementById('matchTxt');
  if (selCharge || selTxn) {
    bar.style.display = 'flex';
    txt.textContent = 'تطبیق دستی: ' +
      (selCharge ? ('شارژ ' + selChargeAmt + ' ریال ✓') : 'شارژ را انتخاب کنید') + ' ↔ ' +
      (selTxn ? ('واریز ' + selTxnAmt + ' ریال ✓') : 'واریز را انتخاب کنید');
  } else bar.style.display = 'none';
}
function pickCharge(id, amt) { selCharge = id; selChargeAmt = amt; refreshBar(); }
function pickTxn(id, amt) { selTxn = id; selTxnAmt = amt; refreshBar(); }
function resetMatch() { selCharge = selTxn = null; refreshBar(); }
function submitMatch() {
  if (!selCharge || !selTxn) { alert('هم شارژ و هم تراکنش واریزی را انتخاب کنید.'); return; }
  document.getElementById('mf_charge').value = selCharge;
  document.getElementById('mf_txn').value = selTxn;
  document.getElementById('matchForm').submit();
}
</script>
@endsection
