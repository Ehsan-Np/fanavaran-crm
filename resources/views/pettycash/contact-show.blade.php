@extends('layouts.app')
@section('title', 'پروفایل مخاطب — ' . $contact->name)
@section('content')

{{-- (v5.41) پروفایل مخاطب: تمام مراودات مالی یک شخص یک‌جا — حساب‌ها تفکیک‌شده --}}

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;font-size:12.5px">
    <span style="font-size:15px;font-weight:800;color:var(--navy)">👤 {{ $contact->name }}</span>
    <span class="badge b-blue">{{ $contact->kindLabel() }}</span>
    @if($contact->relation)<span>🏷 {{ $contact->relation }}</span>@endif
    @if($contact->mobile)<span style="direction:ltr">📱 {{ $contact->mobile }}</span>@endif
    <span style="margin-right:auto"></span>
    <a class="btn btn-sm btn-outline" href="{{ route('pettycash.contacts', $fund) }}">↩ دفترچه مخاطبین</a>
    <a class="btn btn-sm btn-outline" href="{{ route('pettycash.show', $fund) }}">دفتر تنخواه</a>
  </div>
</div>

{{-- وضعیت کامل واریز و دریافت --}}
<div class="grid g4" style="margin-bottom:16px">
  <div class="stat"><div class="num" style="font-size:16px;color:var(--green)">{{ number_format($stats['deposits']) }}</div><div class="lbl">📥 جمع واریز او به حساب من (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:16px;color:var(--red)">{{ number_format($stats['withdrawals']) }}</div><div class="lbl">📤 جمع پرداخت من به او (ریال)</div></div>
  <div class="stat {{ $stats['net'] >= 0 ? 'gold' : '' }}"><div class="num" style="font-size:16px;color:{{ $stats['net'] >= 0 ? 'var(--green)' : 'var(--red)' }}">{{ number_format(abs($stats['net'])) }}</div>
    <div class="lbl">{{ $stats['net'] > 0 ? 'خالص: او بیشتر واریز کرده' : ($stats['net'] < 0 ? 'خالص: من بیشتر پرداخت کرده‌ام' : 'تراز صفر') }}</div></div>
  <div class="stat"><div class="num">{{ number_format($stats['count']) }}</div><div class="lbl">کل تراکنش‌های مشترک</div></div>
</div>

{{-- حساب‌های تفکیک‌شده این مخاطب --}}
<div class="card">
  <div class="card-h">💳 حساب‌های این مخاطب ({{ $contact->numbers->count() }}) — مراودات یک‌جا، حساب‌ها تفکیک</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12px">
      <tr><th>نوع</th><th>شماره</th><th>بانک</th><th>وضعیت استعلام</th><th>تراکنش با این حساب</th><th>واریز از این حساب</th><th>پرداخت به این حساب</th></tr>
      @forelse($contact->numbers as $n)
      @php $s = $byNumber[$n->number] ?? null; @endphp
      <tr>
        <td>{{ $n->typeLabel() }}</td>
        <td style="direction:ltr;font-family:monospace">{{ $n->pretty() }}</td>
        <td>{{ $n->bank_name ?: '—' }}</td>
        <td>
          <span class="badge {{ $n->inquiry_status === 'ok' ? 'b-green' : ($n->inquiry_status === 'failed' ? 'b-red' : 'b-gray') }}">{{ $n->statusLabel() }}</span>
          @if($n->inquired_at)<br><span style="font-size:10px;color:var(--muted)">{{ \Morilog\Jalali\Jalalian::fromDateTime($n->inquired_at)->format('Y/m/d H:i') }}</span>@endif
        </td>
        <td>{{ $s ? number_format($s['count']) : '—' }}</td>
        <td style="color:var(--green);font-weight:700">{{ $s && $s['deposit'] ? number_format($s['deposit']) : '—' }}</td>
        <td style="color:var(--red);font-weight:700">{{ $s && $s['withdrawal'] ? number_format($s['withdrawal']) : '—' }}</td>
      </tr>
      @empty
      <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:22px">شماره‌ای برای این مخاطب ثبت نشده</td></tr>
      @endforelse
    </table>
  </div>
</div>

{{-- (v5.43) شفافیت حساب من: این مخاطب به کدام حساب من واریز کرده / از کدام حساب من به او پرداخت شده --}}
<div class="card">
  <div class="card-h">🏦 تفکیک مراوده به ازای «حساب‌های من» ({{ $byMyAccount->count() }}) — به کدام حساب واریز شده / از کدام حساب پرداخت شده</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12px">
      <tr><th>حساب من</th><th>بانک</th><th>تراکنش مشترک</th><th>واریز او به این حساب من (ریال)</th><th>پرداخت من از این حساب به او (ریال)</th></tr>
      @forelse($byMyAccount as $acc => $s)
      <tr>
        <td style="direction:ltr;font-family:monospace">{{ $acc }}</td>
        <td>{{ $s['bank'] ?: '—' }}</td>
        <td>{{ number_format($s['count']) }}</td>
        <td style="color:var(--green);font-weight:700">{{ $s['deposit'] ? number_format($s['deposit']) : '—' }}</td>
        <td style="color:var(--red);font-weight:700">{{ $s['withdrawal'] ? number_format($s['withdrawal']) : '—' }}</td>
      </tr>
      @empty
      <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:20px">تراکنشی ثبت نشده</td></tr>
      @endforelse
    </table>
  </div>
</div>

{{-- ریز همه مراودات مالی --}}
<div class="card">
  <div class="card-h">📄 ریز مراودات مالی (صفحه {{ $txns->currentPage() }} از {{ $txns->lastPage() }} — {{ number_format($txns->total()) }} تراکنش)
    <form method="GET" style="margin-right:auto;display:inline-flex">
      <select name="per_page" onchange="this.form.submit()" style="width:auto;font-size:11.5px" title="تعداد در هر صفحه">
        @foreach($perPageOptions as $pp)<option value="{{ $pp }}" @selected((int)request('per_page', 100) === $pp)>{{ $pp }} در صفحه</option>@endforeach
      </select>
    </form>
  </div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12px">
      <tr><th>تاریخ</th><th>زمان</th><th>🏦 حساب من (مقصد/مبدا)</th><th>حساب طرف</th><th>شرح بانک</th><th>دسته‌بندی</th><th>توضیح من</th><th>واریز او (ریال)</th><th>پرداخت من (ریال)</th></tr>
      @forelse($txns as $t)
      <tr>
        <td style="white-space:nowrap">{{ $t->jdate }}</td>
        <td style="direction:ltr">{{ $t->time }}</td>
        {{-- (v5.43) شفافیت: این تراکنش روی کدام حساب من انجام شده --}}
        <td style="white-space:nowrap">
          <span style="direction:ltr;display:inline-block;font-family:monospace;font-size:10.5px">{{ $t->statement->account_no ?? '—' }}</span>
          @if($t->statement?->bank_name)<br><span style="font-size:10px;color:var(--muted)">{{ $t->statement->bank_name }}</span>@endif
        </td>
        <td style="direction:ltr;font-family:monospace;font-size:10.5px">{{ $t->counterparty_no ?: '—' }}</td>
        <td style="text-align:right;max-width:260px">{{ $t->description }}</td>
        <td style="white-space:nowrap">{{ $t->depositCategoryLabel() ?: '—' }}</td>
        <td style="text-align:right">{{ $t->user_note ?: '—' }}</td>
        <td style="color:var(--green);font-weight:{{ (float)$t->deposit > 0 ? '800' : '400' }}">{{ (float)$t->deposit > 0 ? number_format((float)$t->deposit) : '—' }}</td>
        <td style="color:var(--red);font-weight:{{ (float)$t->withdrawal > 0 ? '800' : '400' }}">{{ (float)$t->withdrawal > 0 ? number_format((float)$t->withdrawal) : '—' }}</td>
      </tr>
      @empty
      <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:26px">تراکنشی با این مخاطب ثبت نشده</td></tr>
      @endforelse
    </table>
  </div>
  @if($txns->hasPages())<div class="card-b">{{ $txns->links() }}</div>@endif
</div>
@endsection
