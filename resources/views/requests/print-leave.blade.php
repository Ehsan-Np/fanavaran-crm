@extends('prints._form-layout', [
  'printTitle' => 'فرم درخواست مرخصی',
  'printNo' => 'مر-' . str_pad($leave->id, 4, '0', STR_PAD_LEFT),
  'printDate' => \Morilog\Jalali\Jalalian::fromDateTime($leave->created_at)->format('Y/m/d'),
  'printQr' => \App\Services\Qr::dataUri(route('public.leave-form', $leave->ensureToken())),
])
@section('form-body')

<div class="sec-h">مشخصات درخواست‌کننده</div>
<table>
  <tr>
    <th>نام و نام خانوادگی</th><td><strong>{{ $leave->personnel->full_name ?? '—' }}</strong></td>
    <th>کد پرسنلی</th><td>{{ $leave->personnel->code ?? '—' }}</td>
  </tr>
  <tr>
    <th>سمت</th><td>{{ $leave->personnel->jobTitle->name ?? '—' }}</td>
    <th>واحد</th><td>{{ $leave->personnel->department->name ?? '—' }}</td>
  </tr>
</table>

<div class="sec-h">مشخصات مرخصی</div>
<table>
  <tr>
    <th>نوع مرخصی</th><td colspan="3"><strong>{{ \App\Models\LeaveRequest::typeLabel($leave->type) }}</strong></td>
  </tr>
  <tr>
    <th>از تاریخ</th><td>{{ $leave->from_date ? \Morilog\Jalali\Jalalian::fromDateTime($leave->from_date)->format('Y/m/d') : '—' }}{{ $leave->from_time ? ' — ساعت ' . $leave->from_time : '' }}</td>
    <th>تا تاریخ</th><td>{{ $leave->to_date ? \Morilog\Jalali\Jalalian::fromDateTime($leave->to_date)->format('Y/m/d') : '—' }}{{ $leave->to_time ? ' — ساعت ' . $leave->to_time : '' }}</td>
  </tr>
  <tr>
    <th>مدت</th>
    <td>
      @if($leave->type === 'hourly' && $leave->from_time && $leave->to_time)
        {{ round((strtotime($leave->to_time) - strtotime($leave->from_time)) / 3600, 1) }} ساعت
      @elseif($leave->from_date && $leave->to_date)
        {{ \Carbon\Carbon::parse($leave->from_date)->diffInDays(\Carbon\Carbon::parse($leave->to_date)) + 1 }} روز
      @else — @endif
    </td>
    <th>وضعیت</th><td><strong>{{ ['pending'=>'در انتظار','in_approval'=>'در گردش تایید','approved'=>'تاییدشده','rejected'=>'ردشده'][$leave->status] ?? $leave->status }}</strong></td>
  </tr>
  @if($leave->shift_title || $leave->shift_hours)
  <tr>
    <th>شیفت روز مرخصی</th><td>{{ $leave->shift_title ?: '—' }}</td>
    <th>ساعت کاری شیفت</th><td>{{ $leave->shift_hours ?: '—' }}</td>
  </tr>
  @endif
</table>

<div class="sec-h">علت / توضیحات</div>
<div class="box">{{ $leave->reason ?: '—' }}</div>

@if($leave->approvals->count())
<div class="sec-h">گردش تایید</div>
<table>
  <tr><th style="width:8%">مرحله</th><th>عنوان</th><th>تاییدکننده</th><th>اقدام</th><th>توضیح</th><th>تاریخ</th></tr>
  @foreach($leave->approvals as $a)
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

<div class="note">⚖ مبانی قانونی: مرخصی استحقاقی سالانه یک ماه — ۲.۵ روز به ازای هر ماه کار (ماده ۶۴ ق.کار) | ذخیره حداکثر ۹ روز (ماده ۶۶) | استعلاجی با تایید پزشک — غرامت دستمزد با تامین اجتماعی (ماده ۷۴) | ازدواج/فوت بستگان درجه یک: ۳ روز با مزد (ماده ۷۳) | بدون حقوق با توافق کتبی (ماده ۷۲).</div>

<div class="sign-row">
  <div class="sign">درخواست‌کننده<br><small style="font-weight:400">{{ $leave->personnel->full_name ?? '' }}</small></div>
  <div class="sign">سرپرست واحد</div>
  <div class="sign">منابع انسانی</div>
  <div class="sign">مدیریت</div>
</div>

@endsection
