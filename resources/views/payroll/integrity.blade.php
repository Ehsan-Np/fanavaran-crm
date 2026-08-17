@extends('layouts.app')
@section('title', 'سلامت مالی (یکپارچگی فیش‌ها و بدهی‌ها)')
@section('content')

<div class="grid g4" style="grid-template-columns:repeat(4,1fr);gap:12px">
  <div class="stat"><div class="num">{{ $stats['slips'] }}</div><div class="lbl">فیش حقوقی</div></div>
  <div class="stat"><div class="num">{{ $stats['debts_open'] }} / {{ $stats['debts_open'] + $stats['debts_settled'] }}</div><div class="lbl">بدهی باز / کل (وام و مساعده)</div></div>
  <div class="stat"><div class="num" style="font-size:18px">{{ number_format($stats['debts_remaining']) }}</div><div class="lbl">جمع مانده بدهی‌ها (ریال)</div></div>
  <div class="stat gold"><div class="num">{{ $stats['installments'] }}</div><div class="lbl">قسط کسرشده | {{ $stats['settlements'] }} تسویه</div></div>
</div>

<div class="card">
  <div class="card-h">
    {{ count($issues) ? '⚠ ' . count($issues) . ' مغایرت مالی یافت شد' : '✅ یکپارچگی مالی کامل است — هیچ مغایرتی وجود ندارد' }}
    <form method="POST" action="{{ route('payroll.integrity') }}" onsubmit="return confirm('همه فیش‌ها با دفتر بدهی و کسورات دستی همگام‌سازی شوند؟')">
      @csrf
      <input type="hidden" name="action" value="repair">
      <button class="btn btn-sm btn-gold">🔧 ترمیم خودکار همه فیش‌ها</button>
    </form>
  </div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    @if(count($issues))
    <table>
      <tr><th style="width:80px">سطح</th><th style="width:280px">موضوع</th><th>شرح مغایرت</th></tr>
      @foreach($issues as $issue)
      <tr>
        <td><span class="badge {{ $issue['level'] === 'خطا' ? 'b-red' : 'b-gold' }}">{{ $issue['level'] }}</span></td>
        <td>{{ $issue['subject'] }}</td>
        <td style="font-size:12.5px">{{ $issue['msg'] }}</td>
      </tr>
      @endforeach
    </table>
    @else
    <div style="padding:26px;text-align:center;color:var(--green);font-size:14px">
      همه فیش‌ها، دفتر بدهی، اقساط و تسویه‌حساب‌ها با هم سازگارند. ✓<br>
      <span style="font-size:12px;color:var(--muted)">قواعد کنترل‌شده: اصل بدهی = مانده + اقساط | وام/مساعده فیش = دفتر | جمع کسورات = اجزا | خالص = مزایا − کسورات | بدهیِ تسویه‌شده دوباره کسر نمی‌شود</span>
    </div>
    @endif
  </div>
</div>

<div class="card">
  <div class="card-b" style="font-size:12px;color:var(--muted);line-height:2.3">
    <strong style="color:var(--text)">🔗 ساز و کار یکپارچگی مالی (چهار سند به هم متصل):</strong><br>
    ۱) <strong>درخواست مساعده/وام</strong> ← پس از تایید زنجیره و واریز حسابداری، خودکار در «دفتر بدهی» با مانده و قسط پیشنهادی ثبت می‌شود.<br>
    ۲) <strong>فیش حقوقی</strong> ← قسط فقط از دفتر بدهی کسر می‌شود (فیلد دستی حذف شد)؛ هر کسر، مانده را کم و پیامک وضعیت بدهی را برای پرسنل می‌فرستد. محاسبه مجدد فیش هرگز اقساط را نمی‌پراند.<br>
    ۳) <strong>فیش تسویه حساب</strong> ← مانده بدهی‌های باز خودکار در کسورات می‌آید؛ با نهایی‌شدن تسویه، آن بدهی‌ها «بسته» می‌شوند و گارد ضد کسر دوباره اجازه کسر مجدد از فیش حقوقی را نمی‌دهد.<br>
    ۴) <strong>این صفحه</strong> ← هر لحظه همه روابط را رقم‌به‌رقم راستی‌آزمایی می‌کند و در صورت نیاز با یک دکمه ترمیم می‌کند.
  </div>
</div>
@endsection
