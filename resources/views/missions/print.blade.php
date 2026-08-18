@extends('prints._form-layout', [
  'printTitle' => 'فرم ماموریت کاری',
  'printNo' => 'م-' . str_pad($mission->id, 4, '0', STR_PAD_LEFT),
  'printDate' => $mission->start_jdate,
])
@section('form-body')

<div class="sec-h">مشخصات ماموریت</div>
<table>
  <tr>
    <th>عنوان ماموریت</th><td colspan="3"><strong>{{ $mission->title }}</strong></td>
  </tr>
  <tr>
    <th>مامور</th><td>{{ $mission->personnel->full_name ?? '—' }} (کد {{ $mission->personnel->code ?? '—' }})</td>
    <th>سمت</th><td>{{ $mission->personnel->jobTitle->name ?? '—' }}</td>
  </tr>
  <tr>
    <th>درخواست‌کننده / ارجاع‌دهنده</th><td>{{ $mission->assigner->full_name ?? '—' }}</td>
    <th>وضعیت</th><td>{{ ['assigned'=>'ابلاغ‌شده','accepted'=>'پذیرفته‌شده','in_progress'=>'در حال انجام','reported'=>'گزارش‌شده','closed'=>'خاتمه‌یافته','declined'=>'ردشده'][$mission->status] ?? $mission->status }}</td>
  </tr>
  <tr>
    <th>مبدا</th><td>{{ $mission->origin ?: '—' }}</td>
    <th>مقصد</th><td>{{ $mission->destination ?: '—' }}</td>
  </tr>
  <tr>
    <th>تاریخ شروع</th><td>{{ $mission->start_jdate }} {{ $mission->start_time ? '— ساعت ' . $mission->start_time : '' }}</td>
    <th>تاریخ پایان</th><td>{{ $mission->end_jdate ?: '—' }}</td>
  </tr>
  <tr>
    <th>وسیله نقلیه</th><td>{{ $mission->vehicle ?: '—' }} {{ $mission->vehicle_plate ? '— پلاک ' . $mission->vehicle_plate : '' }}</td>
    <th>اسکان</th><td>{{ $mission->accommodation_provided ? 'توسط شرکت تامین می‌شود' : 'بر عهده مامور (با فوق‌العاده)' }}</td>
  </tr>
  <tr>
    <th>فوق‌العاده روزانه</th>
    <td class="money-cell">{{ number_format((float)$mission->daily_allowance) }} ریال<small>{{ \App\Services\Money::toman($mission->daily_allowance) }} تومان</small></td>
    <th>علی‌الحساب دریافتی</th>
    <td class="money-cell">{{ number_format((float)$mission->advance_amount) }} ریال<small>{{ \App\Services\Money::toman($mission->advance_amount) }} تومان</small></td>
  </tr>
</table>

<div class="sec-h">شرح و هدف ماموریت</div>
<div class="box">{{ $mission->objective ?: '—' }}</div>

@if($mission->expenses->count())
<div class="sec-h">هزینه‌های ماموریت</div>
<table>
  <tr><th style="width:6%">ردیف</th><th>شرح</th><th>تاریخ</th><th>مبلغ (ریال)</th><th>وضعیت بررسی</th></tr>
  @foreach($mission->expenses as $i => $e)
  <tr>
    <td style="text-align:center">{{ $i + 1 }}</td>
    <td>{{ $e->title }}</td>
    <td>{{ $e->jdate }}</td>
    <td class="money-cell">{{ number_format((float)$e->amount) }}<small>{{ \App\Services\Money::toman($e->amount) }} ت</small></td>
    <td>{{ ['approved'=>'✓ تاییدشده','pending'=>'در انتظار','rejected'=>'✗ ردشده'][$e->review_status] ?? $e->review_status }}</td>
  </tr>
  @endforeach
  <tr style="background:#eef4fb;font-weight:800">
    <td colspan="3">جمع هزینه‌ها</td>
    <td colspan="2">{{ number_format((float)$mission->expenses->sum('amount')) }} ریال — {{ \App\Services\Money::tomanWords($mission->expenses->sum('amount')) }}</td>
  </tr>
</table>
@endif

@if($mission->final_report)
<div class="sec-h">گزارش پایان ماموریت</div>
<div class="box">{{ $mission->final_report }}</div>
@endif

<div class="note">⚖ فوق‌العاده ماموریت طبق ماده ۴۶ قانون کار: به کارگرانی که به موجب قرارداد یا موافقت بعدی به ماموریت خارج از محل خدمت اعزام می‌شوند، فوق‌العاده ماموریت (حداقل معادل مزد ثابت روزانه) تعلق می‌گیرد و وسیله رفت‌وبرگشت نیز بر عهده کارفرماست.</div>

<div class="sign-row">
  <div class="sign">درخواست‌کننده<br><small style="font-weight:400">{{ $mission->assigner->full_name ?? '' }}</small></div>
  <div class="sign">مامور<br><small style="font-weight:400">{{ $mission->personnel->full_name ?? '' }}</small></div>
  <div class="sign">مدیریت / امور اداری</div>
  <div class="sign">امور مالی</div>
</div>

@endsection
