@extends('layouts.app')
@section('title', "گردش حساب {$monthName} {$jyear} — شماره حساب {$account}")
@section('content')

{{-- 📄 (v5.43) دفتر ماهانه یک حساب: همه تراکنش‌های یک ماهِ یک شماره حساب —
     تجمیع از همه صورتحساب‌های درون‌ریزی‌شده همان حساب (مستقل از فایل مبدا) --}}

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;font-size:12.5px">
    <span style="font-size:15px;font-weight:800;color:var(--navy)">
      📄 گردش حساب {{ $monthName }} {{ $jyear }} — شماره حساب <span style="direction:ltr;display:inline-block;font-family:monospace">{{ $account }}</span>
    </span>
    <span>🏦 بانک {{ $bankName ?: '—' }}</span>
    @if($fund)<span>💼 {{ $fund->name }}</span>@endif
    <span style="margin-right:auto"></span>
    <a class="btn btn-sm btn-outline" href="{{ route('pettycash.ledger') }}">🗂 آرشیو تفکیکی</a>
    @if($fund)
    <a class="btn btn-sm btn-outline" href="{{ route('pettycash.show', $fund) }}">دفتر تنخواه</a>
    <a class="btn btn-sm btn-primary" href="{{ route('pettycash.contacts', $fund) }}">👥 دفترچه مخاطبین</a>
    @endif
  </div>
  {{-- ناوبری ماه‌های همین حساب در همین سال --}}
  <div class="card-b" style="display:flex;gap:6px;flex-wrap:wrap;border-top:1px solid var(--border)">
    @foreach($accMonths as $m)
    <a href="{{ route('pettycash.ledger.month', [$jyear, $m, $account]) }}"
       class="btn btn-sm {{ $m === $jmonth ? 'btn-primary' : 'btn-outline' }}">{{ \App\Services\BankTxnClassifier::MONTHS[$m] }}</a>
    @endforeach
  </div>
</div>

<div class="grid g4" style="margin-bottom:14px">
  <div class="stat"><div class="num">{{ number_format($stats['total']) }}</div><div class="lbl">تراکنش این ماه</div></div>
  <div class="stat"><div class="num" style="font-size:15px;color:var(--green)">{{ number_format($stats['deposits']) }}</div><div class="lbl">📥 جمع واریز (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:15px;color:var(--red)">{{ number_format($stats['withdrawals']) }}</div><div class="lbl">📤 جمع برداشت (ریال)</div></div>
  <div class="stat"><div class="num">{{ number_format($stats['assigned']) }}</div><div class="lbl">متصل به هزینه سرجمع</div></div>
</div>

{{-- تفکیک نوع + فیلترها --}}
<div class="card">
  <div class="card-b" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    <a href="{{ route('pettycash.ledger.month', [$jyear, $jmonth, $account]) }}" class="btn btn-sm {{ request('kind') || request('dir') ? 'btn-outline' : 'btn-primary' }}">همه ({{ number_format($stats['total']) }})</a>
    @foreach($byKind as $kind => $s)
    <a href="{{ route('pettycash.ledger.month', [$jyear, $jmonth, $account, 'kind' => $kind]) }}"
       class="btn btn-sm {{ request('kind') === $kind ? 'btn-primary' : 'btn-outline' }}"
       title="واریز: {{ number_format($s['deposit']) }} | برداشت: {{ number_format($s['withdrawal']) }} ریال">
      {{ \App\Services\BankTxnClassifier::label($kind) }} ({{ number_format($s['count']) }})
    </a>
    @endforeach
    <form method="GET" style="display:flex;gap:6px;align-items:center;margin-right:auto">
      @if(request('kind'))<input type="hidden" name="kind" value="{{ request('kind') }}">@endif
      <select name="dir" onchange="this.form.submit()" style="width:auto">
        <option value="">واریز و برداشت</option>
        <option value="in" @selected(request('dir')==='in')>فقط واریزها</option>
        <option value="out" @selected(request('dir')==='out')>فقط برداشت‌ها</option>
      </select>
      <select name="per_page" onchange="this.form.submit()" style="width:auto" title="تعداد در هر صفحه">
        @foreach($perPageOptions as $pp)<option value="{{ $pp }}" @selected((int)request('per_page', 100) === $pp)>{{ $pp }} در صفحه</option>@endforeach
      </select>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-h">تراکنش‌های {{ $monthName }} {{ $jyear }} (صفحه {{ $txns->currentPage() }} از {{ $txns->lastPage() }} — {{ number_format($txns->total()) }} مورد)</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12px">
      <tr><th>تاریخ</th><th>زمان</th><th>نوع</th><th>شرح بانک</th><th>👤 طرف تراکنش</th><th>واریز (ریال)</th><th>برداشت (ریال)</th><th>مانده</th><th>وضعیت</th></tr>
      @forelse($txns as $t)
      <tr @if($t->expense_id) style="background:#f0fdf4" @endif>
        <td style="white-space:nowrap">{{ $t->jdate }}</td>
        <td style="direction:ltr">{{ $t->time }}</td>
        <td style="white-space:nowrap">{{ $t->kindLabel() }}</td>
        <td style="text-align:right;max-width:270px">{{ $t->description }}
          @if($t->user_note)<br><span style="font-size:10.5px;color:#2c5282">💬 {{ $t->user_note }}</span>@endif
        </td>
        <td style="text-align:right;white-space:nowrap">
          @if($t->contact)
            <a href="{{ route('pettycash.contacts.show', [$t->statement->fund_id ?? ($fund->id ?? 0), $t->contact_id]) }}" class="badge b-green">👤 {{ $t->contact->name }}</a>
          @elseif($t->counterparty_name)
            <span class="badge b-blue">👤 {{ $t->counterparty_name }}</span>
          @elseif($t->counterparty_no)
            <span style="direction:ltr;font-family:monospace;font-size:10.5px">{{ $t->counterparty_no }}</span>
          @else — @endif
        </td>
        <td style="color:var(--green);font-weight:{{ (float)$t->deposit > 0 ? '800' : '400' }}">{{ (float)$t->deposit > 0 ? number_format((float)$t->deposit) : '—' }}</td>
        <td style="color:var(--red);font-weight:{{ (float)$t->withdrawal > 0 ? '800' : '400' }}">{{ (float)$t->withdrawal > 0 ? number_format((float)$t->withdrawal) : '—' }}</td>
        <td>{{ $t->balance ? number_format((float)$t->balance) : '—' }}</td>
        <td style="white-space:nowrap">
          @if($t->expense_id)
            <a href="{{ route('pettycash.expenses.items-print', $t->expense_id) }}" target="_blank" class="badge b-green">✓ هزینه #{{ $t->expense_id }}</a>
          @else
            <span class="badge">{{ $t->statusLabel() }}</span>
          @endif
        </td>
      </tr>
      @empty
      <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:26px">تراکنشی با این فیلتر یافت نشد</td></tr>
      @endforelse
    </table>
  </div>
  @if($txns->hasPages())<div class="card-b">{{ $txns->links() }}</div>@endif
</div>
@endsection
