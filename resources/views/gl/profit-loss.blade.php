@extends('layouts.app')
@section('title', '📈 صورت سود و زیان')
@section('content')

<div style="margin-bottom:14px;display:flex;gap:8px;flex-wrap:wrap">
  <a href="{{ route('gl.index') }}" class="btn btn-sm btn-outline">→ دفتر روزنامه</a>
  <a href="{{ route('gl.trial') }}" class="btn btn-sm btn-outline">⚖ تراز آزمایشی</a>
  <button class="btn btn-sm btn-outline" onclick="window.print()">🖨 چاپ</button>
</div>

<div class="card">
  <div class="card-h">📈 صورت سود و زیان (ساده)
    <form method="GET" style="display:flex;gap:6px;align-items:center">
      <input name="from" value="{{ $from }}" placeholder="از 1405/01/01" style="width:120px;direction:ltr;text-align:center">
      <input name="to" value="{{ $to }}" placeholder="تا 1405/12/29" style="width:120px;direction:ltr;text-align:center">
      <button class="btn btn-sm btn-primary">اعمال</button>
    </form>
  </div>
  <div class="card-b" style="padding:0">
    <table>
      <tr style="background:#eafaf1"><th colspan="3">💰 درآمدها</th></tr>
      @forelse($pl['income'] as $r)
        <tr>
          <td class="money" style="width:80px"><strong>{{ $r['code'] }}</strong></td>
          <td>{{ $r['name'] }}</td>
          <td class="money">{{ number_format($r['credit'] - $r['debit']) }}</td>
        </tr>
      @empty
        <tr><td colspan="3" style="text-align:center;color:var(--muted)">درآمدی در این بازه ثبت نشده</td></tr>
      @endforelse
      <tr style="background:#f6f9fc;font-weight:700"><td colspan="2">جمع درآمد</td><td class="money">{{ number_format($pl['total_income']) }}</td></tr>

      <tr style="background:#fdedec"><th colspan="3">💸 هزینه‌ها</th></tr>
      @forelse($pl['expense'] as $r)
        <tr>
          <td class="money" style="width:80px"><strong>{{ $r['code'] }}</strong></td>
          <td>{{ $r['name'] }}</td>
          <td class="money">{{ number_format($r['debit'] - $r['credit']) }}</td>
        </tr>
      @empty
        <tr><td colspan="3" style="text-align:center;color:var(--muted)">هزینه‌ای در این بازه ثبت نشده</td></tr>
      @endforelse
      <tr style="background:#f6f9fc;font-weight:700"><td colspan="2">جمع هزینه</td><td class="money">{{ number_format($pl['total_expense']) }}</td></tr>

      <tr style="background:{{ $pl['net'] >= 0 ? '#eafaf1' : '#fdedec' }};font-weight:800;font-size:15px">
        <td colspan="2">{{ $pl['net'] >= 0 ? '✅ سود خالص دوره' : '🔻 زیان خالص دوره' }}
          <small style="font-weight:400;color:var(--muted)">({{ $from }} تا {{ $to }})</small></td>
        <td class="money">{{ number_format(abs($pl['net'])) }} ریال</td>
      </tr>
    </table>
  </div>
</div>

<div class="card" style="margin-top:12px">
  <div class="card-b" style="font-size:12px;color:var(--muted)">
    ℹ این گزارش از سندهای «ثبت‌شده» دفتر کل ساخته می‌شود (حساب‌های نوع درآمد/هزینه). هرچه سندهای خودکار بیشتری صادر کنید
    (حقوق، فاکتور، هزینه تنخواه)، تصویر دقیق‌تر می‌شود — مبالغ به ریال.
  </div>
</div>
@endsection
