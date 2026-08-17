@extends('layouts.app')
@section('title', 'گزارش ارسال اطلاعیه‌ها')
@section('content')

<div class="grid g4" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ number_format($stats['total']) }}</div><div class="lbl">کل پیام‌ها</div></div>
  <div class="stat"><div class="num" style="color:var(--green)">{{ number_format($stats['sent']) }}</div><div class="lbl">ارسال موفق</div></div>
  <div class="stat"><div class="num" style="color:var(--red)">{{ number_format($stats['failed']) }}</div><div class="lbl">ناموفق</div></div>
  <div class="stat"><div class="num">{{ number_format($stats['simulated']) }}</div><div class="lbl">شبیه‌سازی (بدون کلید API)</div></div>
</div>

<div class="card">
  <div class="card-b toolbar">
    <form method="GET" class="toolbar">
      <div style="min-width:160px"><label>جستجو</label><input name="search" value="{{ request('search') }}" placeholder="نام یا شماره..."></div>
      <div><label>کانال</label>
        <select name="channel"><option value="">همه</option>
          @foreach(['kavenegar','mellipayamak','bale','telegram','rubika'] as $c)
            <option value="{{ $c }}" @selected(request('channel')==$c)>{{ \App\Models\NotificationLog::channelLabel($c) }}</option>
          @endforeach
        </select>
      </div>
      <div><label>وضعیت</label>
        <select name="status"><option value="">همه</option>
          @foreach(['sent','delivered','seen','failed','simulated','pending'] as $s)
            <option value="{{ $s }}" @selected(request('status')==$s)>{{ \App\Models\NotificationLog::statusLabel($s) }}</option>
          @endforeach
        </select>
      </div>
      <button class="btn btn-primary">فیلتر</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-h">تاریخچه کامل ارسال‌ها ({{ $logs->total() }})</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>#</th><th>زمان</th><th>گیرنده</th><th>شماره</th><th>کانال</th><th>متن پیام</th><th>وضعیت</th><th>پاسخ سرویس</th></tr>
      @forelse($logs as $log)
      <tr>
        <td>{{ $log->id }}</td>
        <td style="white-space:nowrap">{{ \Morilog\Jalali\Jalalian::fromDateTime($log->created_at)->format('Y/m/d H:i') }}</td>
        <td>{{ $log->recipient_name ?? '—' }}</td>
        <td>{{ $log->phone ?? '—' }}</td>
        <td><span class="badge b-blue">{{ \App\Models\NotificationLog::channelLabel($log->channel) }}</span></td>
        <td style="max-width:280px;font-size:12px">{{ Str::limit($log->message, 90) }}</td>
        <td><span class="badge {{ in_array($log->status,['sent','delivered','seen'])?'b-green':($log->status=='failed'?'b-red':'b-gray') }}">{{ \App\Models\NotificationLog::statusLabel($log->status) }}</span></td>
        <td style="max-width:200px;font-size:11px;color:var(--muted)">{{ Str::limit($log->provider_response, 70) }}</td>
      </tr>
      @empty
      <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px">پیامی ارسال نشده است</td></tr>
      @endforelse
    </table>
  </div>
</div>
{{ $logs->links() }}
@endsection
