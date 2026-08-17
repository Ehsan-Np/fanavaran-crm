@extends('layouts.app')
@section('title', 'قراردادهای من')
@section('content')

<div class="card">
  <div class="card-h">📝 قراردادهای من</div>
  <div class="card-b" style="padding:0">
    <table>
      <tr><th>شماره</th><th>عنوان</th><th>بازه قرارداد</th><th>وضعیت امضا</th><th></th></tr>
      @forelse($contracts as $c)
      <tr>
        <td>{{ $c->contract_no ?? $c->id }}</td>
        <td><strong>{{ $c->title }}</strong></td>
        <td style="font-size:12px">{{ $c->start_date ? \Morilog\Jalali\Jalalian::fromDateTime($c->start_date)->format('Y/m/d') : '—' }} تا {{ $c->end_date ? \Morilog\Jalali\Jalalian::fromDateTime($c->end_date)->format('Y/m/d') : '—' }}</td>
        <td>
          @if($c->physical_signed)
            <span class="badge b-green">✓ امضا شده ({{ $c->physical_signed_at }})</span>
          @else
            <span class="badge b-gray">در انتظار امضای نسخه فیزیکی</span>
          @endif
        </td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('my.contracts.print', $c) }}" target="_blank">🖨 مشاهده و چاپ</a></td>
      </tr>
      @empty
      <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:26px">قراردادی برای شما ثبت نشده است.</td></tr>
      @endforelse
    </table>
  </div>
</div>
@endsection
