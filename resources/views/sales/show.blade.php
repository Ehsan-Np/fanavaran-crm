@extends('layouts.app')
@section('title', 'سرنخ: ' . $lead->name)
@section('content')

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:center">
  <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline">→ قیف فروش</a>
  <span class="badge b-gold" style="font-size:13px">🎯 {{ $lead->name }}</span>
  <span class="badge {{ $lead->status=='won'?'b-green':($lead->status=='lost'?'b-red':'b-blue') }}">{{ $lead->statusLabel() }}</span>
  @if($lead->customer)<a class="badge b-green" href="{{ route('customers.show', $lead->customer) }}" style="text-decoration:none">🛒 پرونده مشتری ←</a>@endif
</div>

<div class="grid g2" style="grid-template-columns: 1fr 380px">
  <div>
    {{-- ═══ ثبت پیگیری ═══ --}}
    <div class="card">
      <div class="card-h">📞 ثبت پیگیری جدید</div>
      <div class="card-b">
        <form method="POST" action="{{ route('sales.activities.add', $lead) }}">
          @csrf
          <div style="display:grid;gap:8px">
            <div style="display:flex;gap:8px">
              <select name="kind" style="flex:1">@foreach(\App\Models\LeadActivity::KINDS as $kv=>$kl)<option value="{{ $kv }}">{{ $kl }}</option>@endforeach</select>
              <select name="new_status" style="flex:1"><option value="">وضعیت (بدون تغییر)</option>@foreach(\App\Models\Lead::STATUSES as $sv=>$sl)<option value="{{ $sv }}">{{ $sl }}</option>@endforeach</select>
              <input name="next_followup_jdate" placeholder="پیگیری بعدی 1405/06/10" style="flex:1">
            </div>
            <textarea name="note" rows="2" required placeholder="نتیجه تماس/جلسه... *"></textarea>
            <button class="btn btn-gold">ثبت پیگیری</button>
          </div>
        </form>
      </div>
    </div>

    {{-- ═══ تاریخچه ═══ --}}
    <div class="card">
      <div class="card-h">🕓 تاریخچه پیگیری‌ها ({{ $lead->activities->count() }})</div>
      <div class="card-b">
        @forelse($lead->activities as $act)
        <div style="border-right:3px solid var(--accent);padding:8px 12px;margin-bottom:8px;background:#fafbfd;border-radius:5px">
          <div style="font-size:11px;color:var(--muted)">{{ $act->kindLabel() }} — {{ $act->jdate }} — {{ $act->author->full_name ?? '' }}</div>
          <div style="font-size:13px;white-space:pre-wrap">{{ $act->note }}</div>
        </div>
        @empty
        <div style="text-align:center;color:var(--muted);padding:20px">هنوز پیگیری ثبت نشده</div>
        @endforelse
      </div>
    </div>
  </div>

  <div style="align-self:flex-start">
    <div class="card">
      <div class="card-h">✏️ ویرایش سرنخ</div>
      <div class="card-b">
        <form method="POST" action="{{ route('sales.update', $lead) }}">
          @csrf @method('PUT')
          <div style="display:grid;gap:8px">
            <input name="name" value="{{ $lead->name }}" required>
            <div style="display:flex;gap:6px">
              <input name="phone" value="{{ $lead->phone }}" placeholder="تلفن" style="flex:1">
              <input name="city" value="{{ $lead->city }}" placeholder="شهر" style="flex:1">
            </div>
            <input name="source" value="{{ $lead->source }}" placeholder="منبع">
            <input name="product_interest" value="{{ $lead->product_interest }}" placeholder="محصول">
            <input name="expected_value" type="number" value="{{ (float)$lead->expected_value + 0 }}" placeholder="ارزش (ریال)">
            <input name="next_followup_jdate" value="{{ $lead->next_followup_jdate }}" placeholder="پیگیری بعدی">
            <select name="assigned_to"><option value="">— مسئول —</option>@foreach($personnel as $p)<option value="{{ $p->id }}" @selected($lead->assigned_to==$p->id)>{{ $p->first_name }} {{ $p->last_name }}</option>@endforeach</select>
            <select name="status">@foreach(\App\Models\Lead::STATUSES as $sv=>$sl)<option value="{{ $sv }}" @selected($lead->status==$sv)>{{ $sl }}</option>@endforeach</select>
            <input name="lost_reason" value="{{ $lead->lost_reason }}" placeholder="علت باخت (در صورت باخت)">
            <textarea name="notes" rows="2" placeholder="یادداشت">{{ $lead->notes }}</textarea>
            <button class="btn btn-gold">💾 ذخیره (برد = تبدیل خودکار به مشتری)</button>
          </div>
        </form>
        <form method="POST" action="{{ route('sales.destroy', $lead) }}" style="margin-top:8px" onsubmit="return confirm('حذف سرنخ؟')">@csrf @method('DELETE')
          <button class="btn btn-sm btn-danger">🗑 حذف سرنخ</button>
        </form>
      </div>
    </div>

    @if($lead->proformas->count())
    <div class="card">
      <div class="card-h">📄 پیش‌فاکتورهای این سرنخ</div>
      <div class="card-b" style="padding:0">
        <table>
          <tr><th>شماره</th><th>مبلغ</th><th>وضعیت</th></tr>
          @foreach($lead->proformas as $pf)
          <tr><td>{{ $pf->pf_no }}</td><td class="money">{{ \App\Services\Money::rial($pf->total) }}</td><td>{{ $pf->statusLabel() }}</td></tr>
          @endforeach
        </table>
      </div>
    </div>
    @endif
    <a class="btn btn-outline" style="width:100%;text-align:center" href="{{ route('sales.proformas') }}">📄 صدور پیش‌فاکتور برای این سرنخ ←</a>
  </div>
</div>
@endsection
