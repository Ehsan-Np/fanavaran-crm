@extends('layouts.app')
@section('title', 'پیش‌فاکتورها')
@section('content')

<div style="margin-bottom:14px"><a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline">→ قیف فروش</a></div>

<div class="grid g2" style="grid-template-columns: 440px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">📄 پیش‌فاکتور جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('sales.proformas.store') }}" id="pf-form">
        @csrf
        <div style="display:grid;gap:10px">
          <input name="buyer_name" placeholder="نام خریدار *" required>
          <div style="display:flex;gap:8px">
            <select name="lead_id" style="flex:1"><option value="">— سرنخ مرتبط —</option>@foreach($leads as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select>
            <select name="customer_id" style="flex:1"><option value="">— مشتری موجود —</option>@foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
          </div>
          <div><label>اقلام *</label>
            <div id="pf-items">
              <div class="pf-row" style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:6px;margin-bottom:6px">
                <input name="items[0][title]" placeholder="شرح کالا *" required>
                <input name="items[0][qty]" type="number" step="0.01" placeholder="مقدار *" required>
                <input name="items[0][unit]" value="kg" placeholder="واحد">
                <input name="items[0][fee]" type="number" placeholder="فی (ریال) *" required>
                <button type="button" class="btn btn-sm btn-danger" onclick="this.parentNode.remove()">✖</button>
              </div>
            </div>
            <button type="button" class="btn btn-sm btn-outline" onclick="addPfRow()">➕ ردیف</button>
          </div>
          <div style="display:flex;gap:8px">
            <input name="validity_days" type="number" min="1" value="7" placeholder="اعتبار (روز)" style="flex:1">
          </div>
          <textarea name="terms" rows="2" placeholder="شرایط پرداخت/تحویل"></textarea>
          <button class="btn btn-gold">صدور پیش‌فاکتور</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:6px">
        <select name="status" style="width:150px"><option value="">همه وضعیت‌ها</option>
          @foreach(\App\Models\Proforma::STATUSES as $sv=>$sl)<option value="{{ $sv }}" @selected(request('status')==$sv)>{{ $sl }}</option>@endforeach
        </select>
        <button class="btn btn-sm btn-primary">فیلتر</button>
      </form>
      <span>{{ $proformas->total() }} پیش‌فاکتور</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>شماره</th><th>خریدار</th><th>تاریخ</th><th>مبلغ (ریال)</th><th>وضعیت</th><th style="min-width:230px"></th></tr>
        @forelse($proformas as $pf)
        <tr>
          <td><strong>{{ $pf->pf_no }}</strong></td>
          <td>{{ $pf->buyer_name }}@if($pf->lead)<div style="font-size:10.5px;color:var(--muted)">🎯 {{ $pf->lead->name }}</div>@endif</td>
          <td>{{ $pf->jdate }}<div style="font-size:10.5px;color:var(--muted)">اعتبار {{ $pf->validity_days }} روز</div></td>
          <td class="money">{{ \App\Services\Money::rial($pf->total) }}</td>
          <td><span class="badge {{ $pf->status=='converted'?'b-green':($pf->status=='expired'?'b-red':'b-gold') }}">{{ $pf->statusLabel() }}</span></td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-outline" href="{{ route('sales.proformas.print', $pf) }}" target="_blank">🖨</a>
            @if($pf->status !== 'converted')
            <form method="POST" action="{{ route('sales.proformas.status', $pf) }}" style="display:inline">@csrf
              <select name="status" onchange="this.form.submit()" style="font-size:11px;width:100px">
                @foreach(['draft','sent','accepted','expired'] as $sv)<option value="{{ $sv }}" @selected($pf->status==$sv)>{{ \App\Models\Proforma::STATUSES[$sv] }}</option>@endforeach
              </select>
            </form>
            <form method="POST" action="{{ route('sales.proformas.convert', $pf) }}" style="display:inline" onsubmit="return confirm('تبدیل به فاکتور واقعی؟')">@csrf
              <button class="btn btn-sm btn-gold">→ فاکتور</button>
            </form>
            @else
            <a class="btn btn-sm btn-green badge b-green" href="{{ $pf->invoice_id ? route('invoices.show', $pf->invoice_id) : '#' }}">فاکتور ✓</a>
            @endif
            <form method="POST" action="{{ route('sales.proformas.destroy', $pf) }}" style="display:inline" onsubmit="return confirm('حذف؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">🗑</button></form>
          </td>
        </tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:30px">پیش‌فاکتوری صادر نشده</td></tr>
        @endforelse
      </table>
    </div>
    <div style="padding:10px">{{ $proformas->links() }}</div>
  </div>
</div>

<script>
let pfIdx = 1;
function addPfRow() {
  const div = document.createElement('div');
  div.className = 'pf-row';
  div.style.cssText = 'display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:6px;margin-bottom:6px';
  div.innerHTML = `<input name="items[${pfIdx}][title]" placeholder="شرح کالا *" required>
    <input name="items[${pfIdx}][qty]" type="number" step="0.01" placeholder="مقدار *" required>
    <input name="items[${pfIdx}][unit]" value="kg" placeholder="واحد">
    <input name="items[${pfIdx}][fee]" type="number" placeholder="فی *" required>
    <button type="button" class="btn btn-sm btn-danger" onclick="this.parentNode.remove()">✖</button>`;
  document.getElementById('pf-items').appendChild(div);
  pfIdx++;
}
</script>
@endsection
