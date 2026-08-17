@extends('layouts.app')
@section('title', 'گزارش ترددهای GPS')
@section('content')

<div class="grid g4" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ $stats['today_ok'] }}</div><div class="lbl">تایید شده امروز</div></div>
  <div class="stat"><div class="num" style="color:var(--red)">{{ $stats['today_rejected'] }}</div><div class="lbl">رد شده امروز (خارج محدوده)</div></div>
  <div class="stat"><div class="num">{{ number_format($stats['total']) }}</div><div class="lbl">کل ترددها</div></div>
  <div class="stat"><div class="num">{{ $checkins->total() }}</div><div class="lbl">نتایج فیلتر فعلی</div></div>
</div>

<div class="card">
  <div class="card-b toolbar">
    <form method="GET" class="toolbar">
      <div style="min-width:170px"><label>پرسنل</label>
        <select name="personnel_id"><option value="">همه</option>
          @foreach($personnel as $p)<option value="{{ $p->id }}" @selected(request('personnel_id')==$p->id)>{{ $p->full_name }}</option>@endforeach
        </select>
      </div>
      <div style="min-width:170px"><label>سایت</label>
        <select name="site_id"><option value="">همه</option>
          @foreach($sites as $s)<option value="{{ $s->id }}" @selected(request('site_id')==$s->id)>{{ $s->name }}</option>@endforeach
        </select>
      </div>
      <div><label>وضعیت</label>
        <select name="status"><option value="">همه</option>
          <option value="accepted" @selected(request('status')=='accepted')>تایید شده</option>
          <option value="rejected" @selected(request('status')=='rejected')>رد شده</option>
          <option value="flagged" @selected(request('status')=='flagged')>⚠ مشکوک (نیاز بازبینی)</option>
        </select>
      </div>
      <button class="btn btn-primary">فیلتر</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-h">ترددهای ثبت‌شده</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>تاریخ</th><th>ساعت</th><th>پرسنل</th><th>نوع</th><th>سایت</th><th>فاصله از مرکز</th><th>دقت GPS</th><th>مختصات</th><th>وضعیت</th></tr>
      @forelse($checkins as $c)
      <tr @if(!$c->inside_fence) style="background:#fff5f5" @endif>
        <td>{{ $c->jdate }}</td>
        <td>{{ substr($c->time, 0, 5) }}</td>
        <td><strong>{{ $c->personnel->full_name ?? '' }}</strong></td>
        <td><span class="badge {{ $c->kind=='in'?'b-green':'b-blue' }}">{{ $c->kind=='in'?'ورود':'خروج' }}</span></td>
        <td>{{ $c->site->name ?? '—' }}</td>
        <td>{{ $c->distance_m !== null ? number_format((float)$c->distance_m) . ' م' : '—' }}</td>
        <td>{{ $c->accuracy_m !== null ? '±' . round($c->accuracy_m) . ' م' : '—' }}</td>
        <td style="direction:ltr;text-align:left;font-size:11px">
          <a href="https://www.google.com/maps?q={{ $c->latitude }},{{ $c->longitude }}" target="_blank" style="color:var(--navy)">{{ number_format((float)$c->latitude, 5) }}, {{ number_format((float)$c->longitude, 5) }}</a>
        </td>
        <td>
          <span class="badge {{ $c->inside_fence ? ($c->status === 'flagged' ? 'b-gold' : 'b-green') : 'b-red' }}">{{ $c->inside_fence ? ($c->status === 'flagged' ? '⚠ داخل — مشکوک' : '✓ داخل محدوده') : '✗ خارج محدوده' }}</span>
          @if($c->flag_reason)<div style="font-size:10px;color:#b45309;margin-top:3px">🚩 {{ $c->flag_reason }}</div>@endif
        </td>
      </tr>
      @empty
      <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:30px">ترددی ثبت نشده</td></tr>
      @endforelse
    </table>
  </div>
</div>
{{ $checkins->links() }}
@endsection
