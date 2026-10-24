@extends('layouts.app')
@section('title', 'حساب‌های بانکی اشخاص')
@section('content')

<div style="margin-bottom:14px"><a href="{{ route('bankfinance.index') }}" class="btn btn-sm btn-outline">→ صورتحساب‌های بانکی</a></div>

<div class="grid g2" style="grid-template-columns: 400px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">💳 حساب بانکی جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('bankfinance.accounts.store') }}" id="acc-form">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>نوع مالک *</label>
            <select name="owner_type" id="acc-type" required onchange="accType(this.value)">
              <option value="">— انتخاب —</option>
              <option value="personnel">👤 پرسنل</option>
              <option value="fisherman">🎣 صیاد</option>
              <option value="driver">🚛 راننده</option>
              <option value="customer">🛒 مشتری</option>
              <option value="supplier">📦 تامین‌کننده</option>
              <option value="company">🏢 شرکت (حساب خودمان)</option>
            </select>
          </div>
          <div><label>شخص *</label><select name="owner_id" id="acc-person" required><option value="">— ابتدا نوع را انتخاب کنید —</option></select></div>
          <div><label>نام بانک *</label><input name="bank_name" required list="banks" placeholder="بانک رفاه کارگران"></div>
          <datalist id="banks">
            @foreach(['بانک رفاه کارگران','بانک ملی','بانک ملت','بانک صادرات','بانک تجارت','بانک سپه','بانک کشاورزی','بانک مسکن','پست بانک','بانک پارسیان','بانک پاسارگاد','بانک سامان','بانک اقتصاد نوین','بانک آینده','بانک شهر','بانک دی','بانک رسالت'] as $b)<option value="{{ $b }}">@endforeach
          </datalist>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>شماره حساب</label><input name="account_no" placeholder="12441740" style="direction:ltr"></div>
            <div style="flex:1"><label>شماره کارت</label><input name="card_no" placeholder="5041..." style="direction:ltr"></div>
          </div>
          <div><label>شبا (بدون IR هم قبول است)</label><input name="iban" placeholder="IR..." style="direction:ltr"></div>
          <div><label>عنوان دلخواه</label><input name="title" placeholder="حساب حقوق / حساب شخصی / ..."></div>
          <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="is_default" value="1" style="width:auto"> حساب پیش‌فرض واریز این شخص</label>
          <button class="btn btn-gold">ثبت حساب</button>
        </div>
      </form>
      <div class="alert" style="background:#eef4ff;border:1px solid #bcd0f7;color:#1e3a5f;font-size:11.5px;margin-top:10px;line-height:2">
        هر شخص می‌تواند <strong>چندین حساب از چندین بانک</strong> داشته باشد. هنگام درون‌ریزی صورتحساب بانکی، «شماره حساب» سربرگ فایل خودکار با این دفتر تطبیق داده می‌شود.
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:6px;flex-wrap:wrap">
        <input name="search" value="{{ request('search') }}" placeholder="شماره حساب، شبا، کارت، بانک..." style="width:200px">
        <select name="owner_type" style="width:140px"><option value="">همه انواع</option>
          @foreach(\App\Models\BankAccount::OWNER_TYPES as $ov=>$ol)<option value="{{ $ov }}" @selected(request('owner_type')==$ov)>{{ $ol }}</option>@endforeach
        </select>
        {{-- (v5.39) صفحه‌بندی انتخابی --}}
        <select name="per_page" onchange="this.form.submit()" style="width:auto" title="تعداد در هر صفحه">
          @foreach($perPageOptions ?? [50,100,250,500,1000] as $pp)<option value="{{ $pp }}" @selected((int)request('per_page', 100) === $pp)>{{ $pp }} در صفحه</option>@endforeach
        </select>
        <button class="btn btn-sm btn-primary">فیلتر</button>
      </form>
      <span>{{ $accounts->total() }} حساب</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>مالک</th><th>بانک</th><th>شماره حساب</th><th>کارت</th><th>شبا</th><th>عنوان</th><th></th></tr>
        @forelse($accounts as $acc)
        <tr>
          <td><span class="badge b-blue" style="font-size:10px">{{ $acc->ownerTypeLabel() }}</span> <strong>{{ $acc->ownerName() }}</strong>
            @if($acc->is_default)<span class="badge b-gold" style="font-size:10px">پیش‌فرض</span>@endif
            @unless($acc->active)<span class="badge b-red" style="font-size:10px">غیرفعال</span>@endunless
          </td>
          <td>{{ $acc->bank_name }}</td>
          <td style="direction:ltr;text-align:right">{{ $acc->account_no ?: '—' }}</td>
          <td style="direction:ltr;text-align:right;font-size:11px">{{ $acc->card_no ?: '—' }}</td>
          <td style="direction:ltr;text-align:right;font-size:10px">{{ $acc->iban ?: '—' }}</td>
          <td style="font-size:11.5px">{{ $acc->title ?: '—' }}</td>
          <td style="white-space:nowrap">
            <details style="display:inline-block">
              <summary class="btn btn-sm btn-outline" style="cursor:pointer;list-style:none;display:inline-block">✏️</summary>
              <div style="position:absolute;z-index:30;background:#fff;border:1px solid var(--border);border-radius:8px;padding:10px;margin-top:4px;min-width:260px;box-shadow:0 8px 24px rgba(0,0,0,.15)">
                <form method="POST" action="{{ route('bankfinance.accounts.update', $acc) }}">
                  @csrf @method('PUT')
                  <div style="display:grid;gap:6px">
                    <input name="bank_name" value="{{ $acc->bank_name }}" required placeholder="بانک">
                    <input name="account_no" value="{{ $acc->account_no }}" placeholder="شماره حساب" style="direction:ltr">
                    <input name="card_no" value="{{ $acc->card_no }}" placeholder="کارت" style="direction:ltr">
                    <input name="iban" value="{{ $acc->iban }}" placeholder="شبا" style="direction:ltr">
                    <input name="title" value="{{ $acc->title }}" placeholder="عنوان">
                    <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:12px"><input type="checkbox" name="is_default" value="1" @checked($acc->is_default) style="width:auto"> پیش‌فرض</label>
                    <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:12px"><input type="checkbox" name="active" value="1" @checked($acc->active) style="width:auto"> فعال</label>
                    <button class="btn btn-sm btn-primary">💾 ذخیره</button>
                  </div>
                </form>
              </div>
            </details>
            <form method="POST" action="{{ route('bankfinance.accounts.destroy', $acc) }}" style="display:inline" onsubmit="return confirm('حذف حساب؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">🗑</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">حسابی ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
    <div style="padding:10px">{{ $accounts->links() }}</div>
  </div>
</div>

<script>
const ACC_PEOPLE = {
  personnel: [@foreach($personnel as $p){id:{{ $p->id }},n:{{ \Illuminate\Support\Js::from($p->code.' — '.$p->first_name.' '.$p->last_name) }}},@endforeach],
  fisherman: [@foreach($fishermen as $f){id:{{ $f->id }},n:{{ \Illuminate\Support\Js::from($f->code.' — '.$f->name) }}},@endforeach],
  driver:    [@foreach($drivers as $d){id:{{ $d->id }},n:{{ \Illuminate\Support\Js::from($d->name) }}},@endforeach],
  customer:  [@foreach($customers as $c){id:{{ $c->id }},n:{{ \Illuminate\Support\Js::from($c->name) }}},@endforeach],
  supplier:  [@foreach($suppliers as $s){id:{{ $s->id }},n:{{ \Illuminate\Support\Js::from($s->name) }}},@endforeach],
  company:   [{id:1,n:'شرکت فن آوران دریا'}],
};
function accType(type) {
  const sel = document.getElementById('acc-person');
  sel.innerHTML = '<option value="">— شخص —</option>';
  (ACC_PEOPLE[type] || []).forEach(p => {
    const o = document.createElement('option');
    o.value = p.id; o.textContent = p.n;
    sel.appendChild(o);
  });
}
</script>
@endsection
