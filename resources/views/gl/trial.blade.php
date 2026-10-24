@extends('layouts.app')
@section('title', 'تراز آزمایشی')
@section('content')

<div style="margin-bottom:14px;display:flex;gap:8px;flex-wrap:wrap">
  <a href="{{ route('gl.index') }}" class="btn btn-sm btn-outline">→ دفتر روزنامه</a>
  <a href="{{ route('gl.profit-loss') }}" class="btn btn-sm btn-outline">📈 سود و زیان</a>
  <button class="btn btn-sm btn-outline" onclick="window.print()">🖨 چاپ</button>
</div>

<div class="card">
  <div class="card-h">⚖ تراز آزمایشی
    <form method="GET" style="display:flex;gap:6px;align-items:center">
      <input name="from" value="{{ $from }}" placeholder="از 1405/01/01" style="width:120px;direction:ltr;text-align:center">
      <input name="to" value="{{ $to }}" placeholder="تا 1405/12/29" style="width:120px;direction:ltr;text-align:center">
      <button class="btn btn-sm btn-primary">اعمال</button>
    </form>
  </div>
  <div class="card-b" style="padding:0">
    <table>
      <tr><th>کد</th><th>حساب</th><th>نوع</th><th>گردش بدهکار</th><th>گردش بستانکار</th><th>مانده</th><th></th></tr>
      @php $td = 0; $tc = 0; @endphp
      @forelse($rows as $r)
      @php $td += $r['debit']; $tc += $r['credit']; @endphp
      <tr>
        <td class="money"><strong>{{ $r['code'] }}</strong></td>
        <td>{{ $r['name'] }}</td>
        <td><span class="badge b-gray" style="font-size:10px">{{ \App\Services\GlService::TYPES[$r['type']] ?? $r['type'] }}</span></td>
        <td class="money">{{ number_format($r['debit']) }}</td>
        <td class="money">{{ number_format($r['credit']) }}</td>
        <td class="money" style="color:{{ $r['balance'] >= 0 ? 'var(--navy)' : 'var(--red)' }}"><strong>{{ number_format(abs($r['balance'])) }} {{ $r['balance'] >= 0 ? 'بد' : 'بس' }}</strong></td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('gl.ledger', $r['id']) }}">دفتر کل</a></td>
      </tr>
      @empty
      <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:28px">گردشی ثبت نشده است.</td></tr>
      @endforelse
      @if(count($rows))
      <tr style="background:#eef2f7;font-weight:800">
        <td colspan="3">جمع کل — {{ $td === $tc ? '✓ تراز است' : '✗ اختلاف: ' . number_format(abs($td - $tc)) }}</td>
        <td class="money">{{ number_format($td) }}</td>
        <td class="money">{{ number_format($tc) }}</td>
        <td colspan="2"></td>
      </tr>
      @endif
    </table>
  </div>
</div>
@endsection
