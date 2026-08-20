@extends('layouts.app')
@section('title', 'نامه بانکی ' . $letter->letter_no)
@section('content')

@php $monthName = \App\Models\Payslip::monthName($letter->month); @endphp

<div style="margin-bottom:14px;display:flex;gap:8px;flex-wrap:wrap">
  <a href="{{ route('bankletter.index') }}" class="btn btn-sm btn-outline">→ نامه‌های بانکی</a>
  <a href="{{ route('bankletter.print', $letter) }}" target="_blank" class="btn btn-sm btn-primary">🖨 چاپ فرم رسمی A4</a>
  <a href="{{ route('bankletter.pdf', $letter) }}" class="btn btn-sm btn-gold">📄 دانلود PDF</a>
  <a href="{{ route('bankletter.excel', $letter) }}" class="btn btn-sm btn-outline">📊 خروجی اکسل</a>
  @if($letter->status === 'draft')
  <form method="POST" action="{{ route('bankletter.sent', $letter) }}" style="display:inline">@csrf
    <button class="btn btn-sm btn-outline">📤 علامت «ارائه‌شده به بانک»</button>
  </form>
  @endif
  <form method="POST" action="{{ route('bankletter.pay-all', $letter) }}" style="display:inline"
        onsubmit="return confirm('پرداخت گروهی: همه ردیف‌های پرداخت‌نشده ({{ $letter->items->where('paid', false)->count() }} نفر) به «پرداخت شد» تغییر کند و فیش‌های حقوقی همگام شوند؟')">
    @csrf <button class="btn btn-sm btn-gold">💰 حقوق همه پرداخت شد (گروهی)</button>
  </form>
</div>

<div class="grid g2" style="grid-template-columns: 1fr 380px">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">👥 پرسنل نامه — {{ $letter->pay_title }}
      <span class="badge {{ $letter->paidCount() === $letter->items->count() ? 'b-green' : 'b-gold' }}">{{ $letter->paidCount() }} از {{ $letter->items->count() }} پرداخت شد</span>
    </div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th>#</th><th>نام و نام خانوادگی</th><th>نام پدر</th><th>کد ملی</th><th>شماره حساب</th><th>مبلغ (ریال)</th><th>وضعیت پرداخت</th><th></th></tr>
        @foreach($letter->items as $i => $it)
        <tr @if($it->paid) style="background:#f0fdf4" @endif>
          <td>{{ $i + 1 }}</td>
          <td><strong>{{ $it->full_name }}</strong></td>
          <td>{{ $it->father_name ?: '—' }}</td>
          <td class="money">{{ $it->national_code ?: '—' }}</td>
          <td class="money">{{ $it->bank_account ?: '—' }}</td>
          <td class="money"><strong>{{ number_format($it->amount) }}</strong></td>
          <td>
            @if($it->paid)
              <span class="badge b-green">✓ پرداخت شد</span>
              <div style="font-size:10.5px;color:var(--muted);direction:ltr;text-align:right">{{ $it->paid_jdt }}</div>
            @else
              <span class="badge b-gray">در انتظار</span>
            @endif
          </td>
          <td>
            <form method="POST" action="{{ route('bankletter.pay-item', $it) }}">@csrf
              <button class="btn btn-sm {{ $it->paid ? 'btn-outline' : 'btn-gold' }}">{{ $it->paid ? '↩ لغو پرداخت' : '💰 حقوق پرداخت شد' }}</button>
            </form>
          </td>
        </tr>
        @endforeach
        <tr style="background:#eef2f7;font-weight:800">
          <td colspan="5">جمع کل مبلغ قابل پرداخت</td>
          <td class="money">{{ number_format($letter->totalAmount()) }}</td>
          <td colspan="2">{{ \App\Services\Money::rialWords($letter->totalAmount()) }}</td>
        </tr>
      </table>
    </div>
  </div>

  <div style="align-self:flex-start">
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">⚙️ مشخصات نامه (قابل شخصی‌سازی)</div>
      <div class="card-b">
        <form method="POST" action="{{ route('bankletter.update', $letter) }}">
          @csrf @method('PUT')
          <div style="display:grid;gap:10px">
            <div><label>نام بانک *</label><input name="bank_name" value="{{ $letter->bank_name }}" required></div>
            <div><label>شعبه بانک</label><input name="bank_branch" value="{{ $letter->bank_branch }}"></div>
            <div><label>نام درخواست‌دهنده *</label><input name="requester_name" value="{{ $letter->requester_name }}" required></div>
            <div><label>شماره حساب شرکت (برداشت) *</label><input name="account_no" value="{{ $letter->account_no }}" style="direction:ltr;text-align:center" required></div>
            <div><label>تاریخ برداشت و واریز</label><input name="pay_jdate" value="{{ $letter->pay_jdate }}" style="direction:ltr;text-align:center"></div>
            <div><label>عنوان پرداخت *</label><input name="pay_title" value="{{ $letter->pay_title }}" required></div>

            {{-- (v5.22) راست‌چین کامل: عرض چک‌باکس صریح شد تا قانون سراسری input{width:100%}
                 آن را تمام‌عرض نکند و متن برچسب به سطر بعد/چپ پرتاب نشود --}}
            <div style="border-top:1px solid var(--border);padding-top:10px;direction:rtl;text-align:right">
              <label style="font-weight:700;margin-bottom:6px;display:block;text-align:right">امضاهای پایین فرم (فعال/غیرفعال)</label>
              <label style="display:flex;flex-direction:row;align-items:center;justify-content:flex-start;gap:8px;font-size:13px;margin-bottom:6px;font-weight:400;cursor:pointer;text-align:right">
                <input type="checkbox" name="show_sign_hr" value="1" @checked($letter->show_sign_hr) style="width:18px;height:18px;flex:0 0 18px;margin:0"> <span>امضای واحد منابع انسانی</span>
              </label>
              <label style="display:flex;flex-direction:row;align-items:center;justify-content:flex-start;gap:8px;font-size:13px;margin-bottom:6px;font-weight:400;cursor:pointer;text-align:right">
                <input type="checkbox" name="show_sign_accounting" value="1" @checked($letter->show_sign_accounting) style="width:18px;height:18px;flex:0 0 18px;margin:0"> <span>امضای واحد حسابداری</span>
              </label>
              <label style="display:flex;flex-direction:row;align-items:center;justify-content:flex-start;gap:8px;font-size:13px;font-weight:400;cursor:pointer;text-align:right">
                <input type="checkbox" name="show_sign_ceo" value="1" @checked($letter->show_sign_ceo) style="width:18px;height:18px;flex:0 0 18px;margin:0"> <span>مهر شرکت و امضای مدیرعامل</span>
              </label>
            </div>
            <button class="btn btn-primary">💾 ذخیره تغییرات</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card" style="margin-bottom:14px">
      <div class="card-h">📊 اطلاعات نامه</div>
      <div class="card-b" style="font-size:13px;line-height:2.3">
        شماره نامه: <strong style="direction:ltr;display:inline-block">{{ $letter->letter_no }}</strong><br>
        دوره حقوق: <strong>{{ $monthName }} {{ $letter->year }}</strong><br>
        تاریخ نامه: {{ $letter->jdate }}<br>
        وضعیت: <span class="badge {{ ['draft'=>'b-gray','sent'=>'b-blue','paid'=>'b-green'][$letter->status] ?? 'b-gray' }}">{{ $letter->statusLabel() }}</span><br>
        <label style="margin-top:8px;display:block">لینک نسخه آنلاین (بارکد اختصاصی این ماه):</label>
        <input readonly value="{{ route('bankletter.public', $letter->token) }}" style="font-size:11px;direction:ltr" onclick="this.select()">
      </div>
    </div>

    <div class="card">
      <div class="card-h">🗑 حذف نامه</div>
      <div class="card-b">
        <form method="POST" action="{{ route('bankletter.destroy', $letter) }}" onsubmit="return confirm('نامه بانکی {{ $letter->letter_no }} حذف شود؟ (فیش‌های حقوقی دست‌نخورده می‌مانند)')">
          @csrf @method('DELETE')
          <button class="btn btn-danger" style="width:100%">حذف نامه بانکی</button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
