@extends('layouts.app')
@section('title', 'دفتر تنخواه: ' . $fund->name)
@section('content')

<div class="grid g4" style="margin-bottom:20px">
  <div class="stat gold"><div class="num" style="font-size:17px">{{ number_format((float)$fund->balance) }}</div><div class="lbl">مانده فعلی (ریال) — ({{ \App\Services\Money::rialWords($fund->balance) }})</div></div>
  <div class="stat"><div class="num" style="font-size:17px">{{ number_format((float)$fund->charges->sum('amount')) }}</div><div class="lbl">جمع شارژها</div></div>
  <div class="stat"><div class="num" style="font-size:17px">{{ number_format((float)$fund->expenses->where('review_status','!=','rejected')->sum('amount')) }}</div><div class="lbl">جمع هزینه‌ها</div></div>
  <div class="stat"><div class="num">{{ $fund->expenses->where('review_status','pending')->count() }}</div><div class="lbl">در انتظار بررسی</div></div>
</div>

<div class="grid g2" style="grid-template-columns: 400px 1fr">
  <div>
    @if($isHolder || $isFinance)
    <div class="card">
      <div class="card-h">💸 ثبت هزینه جدید (تنخواه‌دار) <a class="btn btn-sm btn-gold" href="{{ route('pettycash.print', $fund) }}" target="_blank">🖨 چاپ صورت وضعیت</a></div>
      <div class="card-b">
        <form method="POST" action="{{ route('pettycash.expenses.store', $fund) }}" enctype="multipart/form-data">
          @csrf
          <div style="display:grid;gap:10px">
            <div><label>شرح هزینه *</label><input name="title" placeholder="مثلاً: خرید تسمه B-44 خشک‌کن ۱" required></div>
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>مبلغ (ریال) *</label><input name="amount" type="number" min="1000" required></div>
              <div style="flex:1"><label>تاریخ (شمسی) *</label><input name="jdate" value="{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}" required></div>
            </div>
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>دسته</label>
                <select name="category">@foreach($categories as $c)<option>{{ $c }}</option>@endforeach</select>
              </div>
              <div style="flex:1"><label>دستگاه مرتبط</label>
                <select name="machine_id"><option value="">—</option>@foreach($machines as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select>
              </div>
            </div>
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>فروشنده</label><input name="vendor"></div>
              <div style="flex:1"><label>شماره فاکتور</label><input name="invoice_no"></div>
            </div>
            {{-- 🔗 اتصال هزینه به طرف: صیاد/راننده/پرسنل/خرید + موضوع (v5.17) --}}
            <div style="background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:10px">
              <label style="margin-bottom:6px">🔗 این هزینه بابت چه کسی/چه موضوعی است؟ (اختیاری — برای بسط به پرونده مالی)</label>
              <div style="display:grid;gap:6px">
                <select name="link_type" id="pce-lt" onchange="pceLt(this.value)">
                  <option value="">— عمومی (بدون اتصال) —</option>
                  <option value="fisherman">🎣 صیاد (در پرونده مالی او ثبت می‌شود)</option>
                  <option value="driver">🚛 راننده (در پرونده مالی او ثبت می‌شود)</option>
                  <option value="personnel">👤 پرسنل</option>
                  <option value="purchase">🛍 خرید کالا</option>
                </select>
                <select name="link_id" id="pce-person" style="display:none"><option value="">— شخص —</option></select>
                <select name="topic_id" id="pce-topic">
                  <option value="">— موضوع —</option>
                  @foreach($topics as $tp)<option value="{{ $tp->id }}" data-lt="{{ $tp->link_type ?: '' }}">{{ $tp->name }}</option>@endforeach
                </select>
              </div>
            </div>
            <div><label>عکس فاکتور / رسید</label><input type="file" name="receipt" accept="image/*"></div>
            <div><label>توضیحات</label><textarea name="description" rows="2"></textarea></div>
            <button class="btn btn-gold">ثبت هزینه</button>
          </div>
        </form>
      </div>
    </div>
    @endif

    @if($isFinance)
    <div class="card">
      <div class="card-h">💰 شارژ تنخواه (حسابداری)</div>
      <div class="card-b">
        <form method="POST" action="{{ route('pettycash.charge', $fund) }}" enctype="multipart/form-data">
          @csrf
          <div style="display:grid;gap:10px">
            <div><label>مبلغ شارژ (ریال) *</label><input name="amount" type="number" min="1000" required></div>
            <div><label>واریزکننده (حسابدار) *</label>
              <select name="charged_by" required>
                @forelse($accountants as $a)<option value="{{ $a->id }}">{{ $a->full_name }}</option>
                @empty <option value="">— پرسنل واحد حسابداری یافت نشد —</option>@endforelse
              </select>
            </div>
            <div><label>شماره پیگیری واریز</label><input name="payment_reference"></div>
            <div><label>رسید واریز</label><input type="file" name="receipt" accept="image/*"></div>
            <button class="btn btn-primary">شارژ + اطلاع به تنخواه‌دار</button>
          </div>
        </form>
        <div style="margin-top:10px;font-size:12px;color:var(--muted)">سوابق شارژ:</div>
        @foreach($fund->charges->take(5) as $c)
          <div style="font-size:12px;padding:5px 0;border-bottom:1px dashed var(--border)">
            {{ $c->jdate }} — <strong>{{ number_format((float)$c->amount) }}</strong> ریال — {{ $c->chargedBy->full_name ?? '' }}
            @if($c->receipt_path)| <a href="{{ \App\Services\Media::url($c->receipt_path) }}" target="_blank">رسید</a>@endif
          </div>
        @endforeach
      </div>
    </div>
    @endif
  </div>

  <div class="card">
    <div class="card-h">دفتر هزینه‌ها ({{ $fund->expenses->count() }}) — تنخواه‌دار: {{ $fund->holder->full_name ?? '' }}</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>تاریخ</th><th>شرح</th><th>دسته</th><th>مبلغ</th><th>فاکتور</th><th>وضعیت بررسی</th>@if($isFinance)<th>اقدام حسابداری</th>@endif</tr>
        @forelse($fund->expenses as $e)
        <tr @if($e->review_status=='rejected') style="background:#fff5f5;opacity:.75" @endif>
          <td>{{ $e->jdate }}</td>
          <td><strong>{{ $e->title }}</strong>
            @if($e->machine)<br><span style="font-size:11px;color:var(--muted)">🏭 {{ $e->machine->name }}</span>@endif
            @if($e->vendor)<br><span style="font-size:11px;color:var(--muted)">فروشنده: {{ $e->vendor }} {{ $e->invoice_no ? '| فاکتور '.$e->invoice_no : '' }}</span>@endif
          </td>
          <td>{{ $e->category ?? '—' }}</td>
          <td class="money"><strong>{{ \App\Services\Money::rial($e->amount) }}</strong></td>
          <td>@if($e->receipt_path)<a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($e->receipt_path) }}" target="_blank">📎</a>@else —@endif</td>
          <td>
            <span class="badge {{ $e->review_status=='approved'?'b-green':($e->review_status=='rejected'?'b-red':'b-gold') }}">{{ \App\Models\PettyCashExpense::statusLabel($e->review_status) }}</span>
            @if($e->reviewed_by)<br><span style="font-size:10.5px;color:var(--muted)">{{ $e->reviewer->full_name ?? '' }} — {{ $e->reviewed_at ? \Morilog\Jalali\Jalalian::fromDateTime($e->reviewed_at)->format('m/d H:i') : '' }}</span>@endif
            @if($e->review_note)<br><span style="font-size:11px;color:var(--red)">{{ $e->review_note }}</span>@endif
          </td>
          @if($isFinance)
          <td style="min-width:210px">
            @if($e->review_status === 'pending')
            <form method="POST" action="{{ route('pettycash.expenses.review', $e) }}" style="display:grid;gap:4px">
              @csrf
              <select name="reviewer_id" style="font-size:11.5px" required>
                @forelse($accountants as $a)<option value="{{ $a->id }}">{{ $a->full_name }}</option>
                @empty<option value="">—</option>@endforelse
              </select>
              <input name="review_note" placeholder="توضیح / دلیل رد" style="font-size:11.5px">
              <div style="display:flex;gap:4px">
                <button name="action" value="approved" class="btn btn-sm btn-primary" style="flex:1">✓ تایید</button>
                <button name="action" value="rejected" class="btn btn-sm btn-danger" style="flex:1">✗ رد</button>
              </div>
            </form>
            @else
            <form method="POST" action="{{ route('pettycash.expenses.destroy', $e) }}" onsubmit="return confirm('حذف هزینه؟')" style="display:inline">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
            @endif
            <div style="display:flex;gap:4px;margin-top:4px">
              <a class="btn btn-sm btn-outline" href="{{ route('audit.history', ['expense', $e->id]) }}" title="چه کسی چه تغییری داده">🕐 تاریخچه</a>
              <button type="button" class="btn btn-sm btn-gold" onclick="editExpense({{ json_encode(['id'=>$e->id,'title'=>$e->title,'amount'=>(int)$e->amount,'jdate'=>$e->jdate,'category'=>$e->category,'description'=>$e->description], JSON_HEX_APOS|JSON_HEX_QUOT) }})">✏ ویرایش</button>
            </div>
          </td>
          @endif
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">هزینه‌ای ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>

<a class="btn btn-outline" href="{{ route('pettycash.index') }}">← بازگشت به تنخواه‌ها</a>

{{-- مودال ویرایش هزینه (با ثبت تاریخچه کامل تغییرات) --}}
<div id="editModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:999;align-items:center;justify-content:center" onclick="if(event.target===this)this.style.display='none'">
  <div style="background:#fff;border-radius:12px;padding:20px;max-width:480px;width:92%">
    <h3 style="color:var(--navy);margin-bottom:12px">✏ ویرایش هزینه <span id="em_id"></span></h3>
    <form method="POST" id="editForm">
      @csrf @method('PUT')
      <div class="frm">
        <div class="full"><label>عنوان / علت هزینه *</label><input name="title" id="em_title" required></div>
        <div><label>مبلغ (ریال) *</label><input name="amount" id="em_amount" type="number" min="1000" required></div>
        <div><label>تاریخ شمسی *</label><input name="jdate" id="em_jdate" required style="direction:ltr;text-align:center"></div>
        <div class="full"><label>دسته</label><input name="category" id="em_category"></div>
        <div class="full"><label>توضیحات</label><textarea name="description" id="em_description" rows="2"></textarea></div>
        <div class="full"><label>رسید جدید (اختیاری — جایگزین قبلی)</label><input type="file" name="receipt" accept="image/*"></div>
      </div>
      <div style="display:flex;gap:8px;margin-top:12px">
        <button class="btn btn-gold" style="flex:1">💾 ذخیره — تغییرات در تاریخچه ثبت می‌شود</button>
        <button type="button" class="btn btn-outline" onclick="document.getElementById('editModal').style.display='none'">انصراف</button>
      </div>
      <div style="font-size:11px;color:var(--muted);margin-top:8px">⚠ اگر هزینه قبلاً تایید شده باشد، با ویرایش به «صف بررسی مجدد حسابداری» برمی‌گردد.</div>
    </form>
  </div>
</div>
<script>
function editExpense(e) {
  document.getElementById('em_id').textContent = '#' + e.id;
  document.getElementById('em_title').value = e.title || '';
  document.getElementById('em_amount').value = e.amount || '';
  document.getElementById('em_jdate').value = (e.jdate || '').split(' ')[0];
  document.getElementById('em_category').value = e.category || '';
  document.getElementById('em_description').value = e.description || '';
  document.getElementById('editForm').action = '{{ url("pettycash/expenses") }}/' + e.id;
  document.getElementById('editForm').enctype = 'multipart/form-data';
  document.getElementById('editModal').style.display = 'flex';
}

/* 🔗 اتصال هزینه به طرف (v5.17) */
const PCE_PEOPLE = {
  fisherman: [@foreach($fishermen as $f){id:{{ $f->id }},n:{{ \Illuminate\Support\Js::from($f->code.' — '.$f->name) }}},@endforeach],
  driver:    [@foreach($drivers as $d){id:{{ $d->id }},n:{{ \Illuminate\Support\Js::from($d->name) }}},@endforeach],
  personnel: [@foreach($allPersonnel as $p){id:{{ $p->id }},n:{{ \Illuminate\Support\Js::from($p->code.' — '.$p->first_name.' '.$p->last_name) }}},@endforeach],
};
function pceLt(type) {
  const person = document.getElementById('pce-person');
  person.innerHTML = '<option value="">— شخص —</option>';
  (PCE_PEOPLE[type] || []).forEach(p => {
    const o = document.createElement('option');
    o.value = p.id; o.textContent = p.n;
    person.appendChild(o);
  });
  person.style.display = (type && PCE_PEOPLE[type]) ? '' : 'none';
  document.querySelectorAll('#pce-topic option[data-lt]').forEach(o => {
    o.hidden = o.dataset.lt !== '' && o.dataset.lt !== type;
  });
}
</script>
@endsection