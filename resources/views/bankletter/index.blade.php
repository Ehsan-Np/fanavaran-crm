@extends('layouts.app')
@section('title', 'نامه بانکی واریز حقوق')
@section('content')

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">🏦 صدور نامه بانکی واریز حقوق</div>
    <div class="card-b">
      <div style="background:#eef4fb;border:1px solid #bfdbfe;border-radius:8px;padding:10px 12px;font-size:12px;line-height:2;margin-bottom:12px">
        💡 نامه از روی <strong>فیش‌های حقوقی نهایی‌شده</strong> همان ماه ساخته می‌شود (نام، نام پدر، کد ملی، شماره حساب و خالص پرداختی هر پرسنل خودکار پر می‌شود).
        هر ماه <strong>یک نامه و یک بارکد اختصاصی</strong> دارد.
      </div>
      <form method="POST" action="{{ route('bankletter.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div><label>سال حقوق *</label><input name="year" type="number" value="{{ $year }}" required></div>
            <div><label>ماه حقوق *</label>
              <select name="month" required>
                @for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($month==$m)>{{ \App\Models\Payslip::monthName($m) }}</option>@endfor
              </select>
            </div>
          </div>
          <div><label>نام بانک *</label><input name="bank_name" value="{{ old('bank_name', $defaults['bankletter_bank_name']) }}" placeholder="ملی / ملت / صادرات ..." required></div>
          <div><label>شعبه بانک</label><input name="bank_branch" value="{{ old('bank_branch', $defaults['bankletter_bank_branch']) }}" placeholder="شعبه مرکزی بندرجاسک"></div>
          <div><label>نام درخواست‌دهنده (صاحب امضای حساب) *</label><input name="requester_name" value="{{ old('requester_name', $defaults['bankletter_requester_name']) }}" placeholder="آقای / خانم ..." required></div>
          <div><label>شماره حساب شرکت (برداشت) *</label><input name="account_no" value="{{ old('account_no', $defaults['bankletter_account_no']) }}" style="direction:ltr;text-align:center" required></div>
          <div><label>تاریخ برداشت و واریز (شمسی)</label><input name="pay_jdate" value="{{ old('pay_jdate', \Morilog\Jalali\Jalalian::now()->format('Y/m/d')) }}" style="direction:ltr;text-align:center"></div>
          <div><label>عنوان پرداخت — خالی = «حقوق [ماه] ماه [سال]»</label><input name="pay_title" value="{{ old('pay_title') }}" placeholder="حقوق مرداد ماه {{ $year }}"></div>
          <button class="btn btn-gold">🏦 صدور نامه بانکی این ماه</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card" style="align-self:flex-start">
    <div class="card-h">📑 نامه‌های صادرشده ({{ $letters->total() }})</div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th>شماره</th><th>دوره حقوق</th><th>بانک</th><th>تعداد پرسنل</th><th>جمع (ریال)</th><th>پرداخت‌شده</th><th>وضعیت</th><th></th></tr>
        @forelse($letters as $l)
        <tr>
          <td><strong style="direction:ltr;display:inline-block">{{ $l->letter_no }}</strong></td>
          <td>{{ \App\Models\Payslip::monthName($l->month) }} {{ $l->year }}</td>
          <td>{{ $l->bank_name }}{{ $l->bank_branch ? ' — ' . $l->bank_branch : '' }}</td>
          <td>{{ $l->items->count() }}</td>
          <td class="money">{{ number_format($l->totalAmount()) }}</td>
          <td>
            <span class="badge {{ $l->paidCount() === $l->items->count() ? 'b-green' : 'b-gold' }}">{{ $l->paidCount() }} / {{ $l->items->count() }}</span>
          </td>
          <td><span class="badge {{ ['draft'=>'b-gray','sent'=>'b-blue','paid'=>'b-green'][$l->status] ?? 'b-gray' }}">{{ $l->statusLabel() }}</span></td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-primary" href="{{ route('bankletter.show', $l) }}">مدیریت</a>
            <a class="btn btn-sm btn-outline" href="{{ route('bankletter.print', $l) }}" target="_blank">🖨</a>
          </td>
        </tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:28px">هنوز نامه بانکی صادر نشده — از فرم روبه‌رو برای ماه دلخواه صادر کنید.</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $letters->links() }}
@endsection
