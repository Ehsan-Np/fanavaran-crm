@extends('prints._form-layout', [
  'printTitle' => 'فرم درخواست ' . ($req->type === 'loan' ? 'وام' : 'مساعده'),
  'printNo' => ($req->type === 'loan' ? 'و' : 'س') . '-' . str_pad($req->id, 4, '0', STR_PAD_LEFT),
  'printDate' => $req->request_jdate,
])
@section('form-body')

<div class="sec-h">مشخصات درخواست‌کننده</div>
<table>
  <tr>
    <th>نام و نام خانوادگی</th><td><strong>{{ $req->personnel->full_name ?? '—' }}</strong></td>
    <th>کد پرسنلی</th><td>{{ $req->personnel->code ?? '—' }}</td>
  </tr>
  <tr>
    <th>سمت</th><td>{{ $req->personnel->jobTitle->name ?? '—' }}</td>
    <th>واحد</th><td>{{ $req->personnel->department->name ?? '—' }}</td>
  </tr>
</table>

<div class="sec-h">مشخصات درخواست</div>
<table>
  <tr>
    <th>مبلغ درخواستی</th>
    <td class="money-cell" colspan="3"><strong>{{ number_format((float)$req->amount) }} ریال</strong>
      <small>{{ \App\Services\Money::toman($req->amount) }} تومان — {{ \App\Services\Money::tomanWords($req->amount) }}</small></td>
  </tr>
  @if($req->type === 'loan')
  <tr>
    <th>تعداد اقساط</th><td>{{ $req->installments }} قسط ماهانه</td>
    <th>مبلغ هر قسط (تقریبی)</th>
    <td class="money-cell">{{ number_format((float)$req->amount / max(1, (int)$req->installments)) }} ریال<small>{{ \App\Services\Money::toman((float)$req->amount / max(1, (int)$req->installments)) }} تومان</small></td>
  </tr>
  @endif
  <tr>
    <th>تاریخ درخواست</th><td>{{ $req->request_jdate }}</td>
    <th>وضعیت</th><td><strong>{{ \App\Models\MoneyRequest::statusLabel($req->status) }}</strong></td>
  </tr>
  @if($req->status === 'paid')
  <tr>
    <th>تاریخ واریز</th><td>{{ $req->paid_jdate }}</td>
    <th>مرجع پرداخت</th><td>{{ $req->payment_reference ?: '—' }}</td>
  </tr>
  @endif
</table>

<div class="sec-h">علت درخواست</div>
<div class="box">{{ $req->reason ?: '—' }}</div>

@if($req->approvals->count())
<div class="sec-h">گردش تایید</div>
<table>
  <tr><th style="width:8%">مرحله</th><th>عنوان</th><th>تاییدکننده</th><th>اقدام</th><th>توضیح</th><th>تاریخ</th></tr>
  @foreach($req->approvals as $a)
  <tr>
    <td style="text-align:center">{{ $a->step_order }}</td>
    <td>{{ $a->step_title }}</td>
    <td>{{ $a->approver->full_name ?? '—' }}</td>
    <td>{{ ['approved'=>'✓ تایید','rejected'=>'✗ رد'][$a->action] ?? 'در انتظار' }}</td>
    <td>{{ $a->comment ?: '—' }}</td>
    <td>{{ $a->acted_at ? \Morilog\Jalali\Jalalian::fromDateTime($a->acted_at)->format('Y/m/d') : '—' }}</td>
  </tr>
  @endforeach
</table>
@endif

<div class="note">⚖ مبنای قانونی بازپرداخت: مواد ۴۴ و ۴۵ قانون کار — کسر اقساط از حقوق حداکثر تا یک‌چهارم مزد ماهانه مجاز است؛ کسر بیش از آن صرفاً با درخواست و توافق کتبی کارگر انجام می‌شود (توافق‌نامه ماده ۴۵ در پرونده بدهی بایگانی می‌گردد).</div>

<div class="sign-row">
  <div class="sign">درخواست‌کننده<br><small style="font-weight:400">{{ $req->personnel->full_name ?? '' }}</small></div>
  <div class="sign">سرپرست / تاییدکننده</div>
  <div class="sign">امور مالی</div>
  <div class="sign">مدیریت</div>
</div>

@endsection
