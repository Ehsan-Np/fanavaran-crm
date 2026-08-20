@extends('layouts.app')
@section('title', 'مدیریت چک‌ها')
@section('content')

{{-- ═══ هشدار سررسید ═══ --}}
@if($dueSoon->count())
<div class="card" style="border-right:4px solid var(--red);margin-bottom:14px">
  <div class="card-h">⏰ چک‌های سررسید ۷ روز آینده ({{ $dueSoon->count() }})</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>نوع</th><th>شماره</th><th>طرف</th><th>مبلغ</th><th>سررسید</th><th>وضعیت</th></tr>
      @foreach($dueSoon as $c)
      <tr style="{{ ($c->daysToDue() ?? 1) <= 0 ? 'background:#fef2f2' : '' }}">
        <td><span class="badge {{ $c->kind=='received'?'b-green':'b-red' }}">{{ $c->kindLabel() }}</span></td>
        <td><strong>{{ $c->cheque_no }}</strong></td>
        <td>{{ $c->party_name }}</td>
        <td class="money">{{ \App\Services\Money::rial($c->amount) }}</td>
        <td>{{ $c->due_jdate }} @if(($c->daysToDue() ?? 1) <= 0)<span class="badge b-red">امروز/گذشته!</span>@else<span class="badge b-gold">{{ $c->daysToDue() }} روز</span>@endif</td>
        <td>{{ $c->statusLabel() }}</td>
      </tr>
      @endforeach
    </table>
  </div>
</div>
@endif

<div class="grid g4" style="margin-bottom:16px">
  <div class="stat"><div class="num money" style="font-size:16px;color:var(--green)">{{ \App\Services\Money::rial($stats['received_open']) }}</div><div class="lbl">چک‌های دریافتی باز (ریال)</div></div>
  <div class="stat"><div class="num money" style="font-size:16px;color:var(--red)">{{ \App\Services\Money::rial($stats['issued_open']) }}</div><div class="lbl">چک‌های پرداختی باز (ریال)</div></div>
  <div class="stat"><div class="num" style="color:var(--red)">{{ $stats['bounced'] }}</div><div class="lbl">چک برگشتی</div></div>
  <div class="stat"><div class="num money" style="font-size:16px">{{ \App\Services\Money::rial($stats['bounced_amount']) }}</div><div class="lbl">مبلغ برگشتی‌ها (ریال)</div></div>
</div>

<div class="grid g2" style="grid-template-columns: 400px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">🧾 ثبت چک جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('cheques.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div style="display:flex;gap:8px">
            <select name="kind" required style="flex:1">
              <option value="received">📥 دریافتی (از دیگران)</option>
              <option value="issued">📤 پرداختی (چک خودمان)</option>
            </select>
            <input name="amount" type="number" min="1000" placeholder="مبلغ (ریال) *" required style="flex:1">
          </div>
          <div style="display:flex;gap:8px">
            <input name="cheque_no" placeholder="شماره چک *" required style="flex:1">
            <input name="sayad_no" placeholder="شناسه صیادی ۱۶ رقمی" style="flex:1;direction:ltr">
          </div>
          <div style="display:flex;gap:8px">
            <input name="bank_name" list="banks2" placeholder="بانک *" required style="flex:1">
            <input name="branch" placeholder="شعبه" style="flex:1">
          </div>
          <datalist id="banks2">@foreach(['بانک رفاه کارگران','بانک ملی','بانک ملت','بانک صادرات','بانک تجارت','بانک سپه','بانک کشاورزی','پست بانک'] as $b)<option value="{{ $b }}">@endforeach</datalist>
          <div style="display:flex;gap:8px">
            <input name="issue_jdate" placeholder="صدور 1405/06/01" style="flex:1">
            <input name="due_jdate" placeholder="سررسید 1405/08/01 *" required style="flex:1">
          </div>
          <div><label>طرف حساب *</label>
            <div style="display:flex;gap:6px">
              <select name="party_type" id="chq-pt" onchange="chqPt(this.value)" style="flex:1">
                <option value="">— دستی —</option>
                <option value="customer">🛒 مشتری</option><option value="supplier">📦 تامین‌کننده</option>
                <option value="fisherman">🎣 صیاد</option><option value="driver">🚛 راننده</option>
                <option value="personnel">👤 پرسنل</option><option value="other">سایر</option>
              </select>
              <select name="party_id" id="chq-person" style="flex:1;display:none"><option value="">— شخص —</option></select>
            </div>
            <input name="party_name" id="chq-name" placeholder="نام طرف *" required style="margin-top:6px">
          </div>
          <input name="description" placeholder="بابت... (اختیاری)">
          <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="make_gl" value="1" checked style="width:auto"> سند حسابداری خودکار (اسناد دریافتنی/پرداختنی)</label>
          <button class="btn btn-gold">ثبت چک</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
      <form method="GET" style="display:inline-flex;gap:6px;flex-wrap:wrap">
        <input name="search" value="{{ request('search') }}" placeholder="شماره، طرف، صیادی..." style="width:160px">
        <select name="kind" style="width:110px"><option value="">هر دو نوع</option>
          <option value="received" @selected(request('kind')=='received')>دریافتی</option>
          <option value="issued" @selected(request('kind')=='issued')>پرداختی</option>
        </select>
        <select name="status" style="width:140px"><option value="">همه وضعیت‌ها</option>
          @foreach(\App\Models\Cheque::STATUSES as $sv=>$sl)<option value="{{ $sv }}" @selected(request('status')==$sv)>{{ $sl }}</option>@endforeach
        </select>
        <button class="btn btn-sm btn-primary">فیلتر</button>
      </form>
      <a class="btn btn-sm btn-outline" style="margin-inline-start:auto" href="{{ route('cheques.export') }}">📤 برون‌بری CSV</a>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>نوع</th><th>شماره / بانک</th><th>طرف</th><th>مبلغ (ریال)</th><th>سررسید</th><th>وضعیت</th><th style="min-width:230px">عملیات</th></tr>
        @forelse($cheques as $c)
        <tr style="{{ $c->status=='bounced' ? 'background:#fef2f2' : '' }}">
          <td><span class="badge {{ $c->kind=='received'?'b-green':'b-red' }}">{{ $c->kindLabel() }}</span></td>
          <td><strong>{{ $c->cheque_no }}</strong><div style="font-size:11px;color:var(--muted)">{{ $c->bank_name }}@if($c->sayad_no) | صیادی {{ $c->sayad_no }}@endif</div></td>
          <td>{{ $c->party_name }}@if($c->description)<div style="font-size:10.5px;color:var(--muted)">{{ Str::limit($c->description, 40) }}</div>@endif</td>
          <td class="money">{{ \App\Services\Money::rial($c->amount) }}</td>
          <td>{{ $c->due_jdate }} @if(in_array($c->status,['portfolio','deposited']) && $c->daysToDue() !== null)
            @if($c->daysToDue() <= 0)<span class="badge b-red">سررسید!</span>@elseif($c->daysToDue() <= 7)<span class="badge b-gold">{{ $c->daysToDue() }}روز</span>@endif
          @endif</td>
          <td><span class="badge {{ $c->status=='cleared'?'b-green':($c->status=='bounced'?'b-red':'b-gold') }}">{{ $c->statusLabel() }}</span></td>
          <td>
            <form method="POST" action="{{ route('cheques.status', $c) }}" style="display:flex;gap:4px">
              @csrf
              <select name="status" style="font-size:11px">
                @foreach(\App\Models\Cheque::STATUSES as $sv=>$sl)<option value="{{ $sv }}" @selected($c->status==$sv)>{{ $sl }}</option>@endforeach
              </select>
              <button class="btn btn-sm btn-primary" title="تغییر وضعیت (وصول = سند خودکار)">✓</button>
            </form>
            <div style="display:flex;gap:4px;margin-top:4px">
              <details style="flex:1">
                <summary style="font-size:10.5px;cursor:pointer;color:var(--muted)">تاریخچه ({{ $c->events->count() }})</summary>
                <div style="font-size:10px;line-height:1.9">
                  @foreach($c->events as $ev)<div>{{ $ev->jdate }} — {{ \App\Models\Cheque::STATUSES[$ev->to_status] ?? $ev->to_status }}@if($ev->note) ({{ $ev->note }})@endif</div>@endforeach
                </div>
              </details>
              <form method="POST" action="{{ route('cheques.destroy', $c) }}" onsubmit="return confirm('حذف چک؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">🗑</button></form>
            </div>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">چکی ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
    <div style="padding:10px">{{ $cheques->links() }}</div>
  </div>
</div>

<script>
const CHQ_PEOPLE = {
  fisherman: [@foreach($fishermen as $f){id:{{ $f->id }},n:{{ \Illuminate\Support\Js::from($f->name) }}},@endforeach],
  driver:    [@foreach($drivers as $d){id:{{ $d->id }},n:{{ \Illuminate\Support\Js::from($d->name) }}},@endforeach],
  customer:  [@foreach($customers as $c2){id:{{ $c2->id }},n:{{ \Illuminate\Support\Js::from($c2->name) }}},@endforeach],
  supplier:  [@foreach($suppliers as $s){id:{{ $s->id }},n:{{ \Illuminate\Support\Js::from($s->name) }}},@endforeach],
  personnel: [@foreach($personnel as $p){id:{{ $p->id }},n:{{ \Illuminate\Support\Js::from($p->code.' — '.$p->first_name.' '.$p->last_name) }}},@endforeach],
};
function chqPt(type) {
  const sel = document.getElementById('chq-person');
  sel.innerHTML = '<option value="">— شخص —</option>';
  (CHQ_PEOPLE[type] || []).forEach(p => { const o = document.createElement('option'); o.value = p.id; o.textContent = p.n; sel.appendChild(o); });
  sel.style.display = (type && CHQ_PEOPLE[type]) ? '' : 'none';
  sel.onchange = () => { if (sel.value) document.getElementById('chq-name').value = sel.options[sel.selectedIndex].textContent.replace(/^\d+ — /, ''); };
}
</script>
@endsection
