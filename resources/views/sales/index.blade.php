@extends('layouts.app')
@section('title', 'قیف فروش — سرنخ‌ها')
@section('content')

{{-- ═══ یادآور پیگیری ═══ --}}
@if($due->count())
<div class="card" style="border-right:4px solid var(--accent);margin-bottom:14px">
  <div class="card-h">⏰ سرنخ‌های منتظر پیگیری امروز ({{ $due->count() }})</div>
  <div class="card-b" style="padding:0">
    <table>
      <tr><th>سرنخ</th><th>وضعیت</th><th>موعد پیگیری</th><th></th></tr>
      @foreach($due as $l)
      <tr><td><strong>{{ $l->name }}</strong> {{ $l->phone }}</td><td>{{ $l->statusLabel() }}</td><td><span class="badge b-red">{{ $l->next_followup_jdate }}</span></td>
      <td><a class="btn btn-sm btn-gold" href="{{ route('sales.show', $l) }}">پیگیری ←</a></td></tr>
      @endforeach
    </table>
  </div>
</div>
@endif

{{-- ═══ قیف ═══ --}}
<div class="card" style="margin-bottom:14px">
  <div class="card-h">🎯 قیف فروش @if($winRate !== null)<span class="badge b-gold">نرخ برد: {{ $winRate }}٪</span>@endif
    <a class="btn btn-sm btn-outline" href="{{ route('sales.proformas') }}">📄 پیش‌فاکتورها</a>
  </div>
  <div class="card-b">
    <div style="display:grid;grid-template-columns:repeat(6,1fr);gap:8px;text-align:center">
      @foreach($funnel as $st => $f)
      <div style="background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:10px">
        <div style="font-size:20px;font-weight:800;color:var(--navy)">{{ $f['count'] }}</div>
        <div style="font-size:11px;color:var(--muted)">{{ $f['label'] }}</div>
        @if($f['value'] > 0)<div style="font-size:10px;color:var(--green)">{{ \App\Services\Money::rial($f['value']) }}</div>@endif
      </div>
      @endforeach
    </div>
  </div>
</div>

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">➕ سرنخ جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('sales.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <input name="name" placeholder="نام شخص/شرکت *" required>
          <div style="display:flex;gap:8px">
            <input name="phone" placeholder="تلفن" style="flex:1">
            <input name="city" placeholder="شهر" style="flex:1">
          </div>
          <div style="display:flex;gap:8px">
            <input name="source" list="lead-sources" placeholder="منبع آشنایی" style="flex:1">
            <input name="product_interest" placeholder="محصول موردنظر" style="flex:1">
          </div>
          <datalist id="lead-sources">@foreach(['معرفی','نمایشگاه','تماس سرد','سایت','اینستاگرام','مشتری قبلی'] as $s)<option value="{{ $s }}">@endforeach</datalist>
          <input name="expected_value" type="number" min="0" placeholder="ارزش موردانتظار معامله (ریال)">
          <div style="display:flex;gap:8px">
            <input name="next_followup_jdate" placeholder="پیگیری بعدی 1405/06/05" style="flex:1">
            <select name="assigned_to" style="flex:1"><option value="">— مسئول —</option>@foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->first_name }} {{ $p->last_name }}</option>@endforeach</select>
          </div>
          <textarea name="notes" rows="2" placeholder="یادداشت"></textarea>
          <button class="btn btn-gold">ثبت سرنخ</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:6px">
        <input name="search" value="{{ request('search') }}" placeholder="نام، تلفن، شهر..." style="width:160px">
        <select name="status" style="width:140px"><option value="">همه وضعیت‌ها</option>
          @foreach(\App\Models\Lead::STATUSES as $sv=>$sl)<option value="{{ $sv }}" @selected(request('status')==$sv)>{{ $sl }}</option>@endforeach
        </select>
        <button class="btn btn-sm btn-primary">فیلتر</button>
      </form>
      <span>{{ $leads->total() }} سرنخ</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>سرنخ</th><th>محصول</th><th>ارزش</th><th>وضعیت</th><th>پیگیری بعدی</th><th>مسئول</th><th></th></tr>
        @forelse($leads as $l)
        <tr>
          <td><a href="{{ route('sales.show', $l) }}" style="color:var(--navy);font-weight:700">{{ $l->name }}</a><div style="font-size:11px;color:var(--muted)">{{ $l->phone }} {{ $l->city ? '— ' . $l->city : '' }}</div></td>
          <td style="font-size:11.5px">{{ $l->product_interest ?: '—' }}</td>
          <td class="money">{{ (float)$l->expected_value > 0 ? \App\Services\Money::rial($l->expected_value) : '—' }}</td>
          <td><span class="badge {{ $l->status=='won'?'b-green':($l->status=='lost'?'b-red':'b-gold') }}">{{ $l->statusLabel() }}</span></td>
          <td>{{ $l->next_followup_jdate ?: '—' }}</td>
          <td style="font-size:11.5px">{{ $l->assignee->full_name ?? '—' }}</td>
          <td><a class="btn btn-sm btn-gold" href="{{ route('sales.show', $l) }}">پرونده</a></td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">سرنخی ثبت نشده — اولین سرنخ را از فرم کنار اضافه کنید.</td></tr>
        @endforelse
      </table>
    </div>
    <div style="padding:10px">{{ $leads->links() }}</div>
  </div>
</div>
@endsection
