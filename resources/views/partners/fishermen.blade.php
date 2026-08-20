@extends('layouts.app')
@section('title', 'پنل صیادان')
@section('content')

<div class="card">
  <div class="card-b toolbar" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
    <a class="btn btn-outline" href="{{ route('fishermen.template') }}">⬇ دانلود قالب اکسل</a>
    <a class="btn btn-outline" href="{{ route('fishermen.export') }}">📤 برون‌بری اکسل صیادان</a>
    <form method="POST" action="{{ route('fishermen.import') }}" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:flex-end">
      @csrf
      <div><label>درون‌ریزی اکسل صیادان</label><input type="file" name="file" accept=".xlsx,.xls,.csv" required style="max-width:230px"></div>
      <button class="btn btn-primary">آپلود</button>
    </form>
    <span style="font-size:11px;color:var(--muted)">تشخیص تکراری خودکار: تلفن ← کد فروشنده ← نام (رکورد تکراری به‌روزرسانی می‌شود، نه تکرار)</span>
  </div>
</div>
@if(session('import_errors') && count(session('import_errors')))
<div class="card"><div class="card-b" style="color:#b91c1c;font-size:12px">
  @foreach(session('import_errors') as $e)<div>• {{ $e }}</div>@endforeach
</div></div>
@endif

<div class="grid g2" style="grid-template-columns: 360px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت صیاد جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('fishermen.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>نام و نام خانوادگی *</label><input name="name" required></div>
          <div><label>کد فروشنده (باسکول)</label><input name="code"></div>
          <div><label>شماره تلفن</label><input name="phone" placeholder="0917..."></div>
          <div><label>نام بانک</label><input name="bank_name"></div>
          <div><label>شماره حساب</label><input name="bank_account"></div>
          <div><label>شماره شبا</label><input name="iban" placeholder="IR..."></div>
          <div><label>قیمت پیش‌فرض هر کیلو (ریال)</label><input name="default_price_per_kg" type="number" min="0"></div>
          <div><label>توضیحات</label><textarea name="notes" rows="2"></textarea></div>
          <button class="btn btn-gold">ثبت صیاد</button>
        </div>
      </form>
      <div style="margin-top:12px;padding:10px;background:#f8fafc;border-radius:6px;font-size:12px;color:var(--muted)">
        💡 با آپلود فایل باسکول، صیادان جدید به صورت خودکار از ستون «نام فروشنده» ساخته می‌شوند و اینجا فقط باید تلفن و شماره حساب را تکمیل کنید.
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:8px">
        <input name="search" value="{{ request('search') }}" placeholder="جستجوی نام..." style="width:200px">
        <button class="btn btn-sm btn-primary">جستجو</button>
      </form>
      <span>{{ $fishermen->total() }} صیاد</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>کد</th><th>نام</th><th>تلفن</th><th>حساب</th><th>تعداد بار</th><th>جمع وزن (کیلوگرم)</th><th>عملیات</th></tr>
        @forelse($fishermen as $f)
        <tr>
          <td>{{ $f->code ?? '—' }}</td>
          <td><strong>{{ $f->name }}</strong></td>
          <td>{{ $f->phone ?? '—' }}</td>
          <td>{{ $f->bank_account ?? '—' }}</td>
          <td>{{ $f->records_count }}</td>
          <td class="money">{{ number_format($f->records_sum_net_weight ?? 0) }}</td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-gold" href="{{ route('partyfinance.statement', ['type' => 'fisherman', 'id' => $f->id]) }}">💰 صورتحساب</a>
            <button class="btn btn-sm btn-outline" onclick="editRow({{ $f->id }}, {{ json_encode([$f->name, $f->code, $f->phone, $f->bank_name, $f->bank_account, $f->iban, $f->default_price_per_kg, $f->notes]) }})">ویرایش</button>
            <button class="btn btn-sm btn-primary" onclick="smsRow({{ $f->id }}, '{{ $f->name }}')">پیام</button>
            <form method="POST" action="{{ route('fishermen.destroy', $f) }}" style="display:inline" onsubmit="return confirm('حذف {{ $f->name }}؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:26px">صیادی ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $fishermen->links() }}

{{-- مودال ویرایش --}}
<div id="editModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:50;align-items:center;justify-content:center">
  <div class="card" style="width:440px;max-width:92vw;margin:0">
    <div class="card-h">ویرایش صیاد <button class="btn btn-sm btn-outline" onclick="closeModals()">✕</button></div>
    <div class="card-b">
      <form method="POST" id="editForm">
        @csrf @method('PUT')
        <div style="display:grid;gap:10px">
          <div><label>نام *</label><input name="name" id="e_name" required></div>
          <div><label>کد</label><input name="code" id="e_code"></div>
          <div><label>تلفن</label><input name="phone" id="e_phone"></div>
          <div><label>بانک</label><input name="bank_name" id="e_bank"></div>
          <div><label>شماره حساب</label><input name="bank_account" id="e_account"></div>
          <div><label>شبا</label><input name="iban" id="e_iban"></div>
          <div><label>قیمت پیش‌فرض هر کیلو (ریال)</label><input name="default_price_per_kg" id="e_price" type="number" min="0"></div>
          <div><label>توضیحات</label><textarea name="notes" id="e_notes" rows="2"></textarea></div>
          <button class="btn btn-gold">ذخیره</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- مودال پیام --}}
<div id="smsModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:50;align-items:center;justify-content:center">
  <div class="card" style="width:440px;max-width:92vw;margin:0">
    <div class="card-h">ارسال پیام به <span id="s_name"></span> <button class="btn btn-sm btn-outline" onclick="closeModals()">✕</button></div>
    <div class="card-b">
      <form method="POST" id="smsForm">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>کانال‌های ارسال</label>
            <div style="display:flex;gap:14px;flex-wrap:wrap;padding:8px;background:#f8fafc;border-radius:6px">
              <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="kavenegar" checked style="width:auto"> پیامک کاوه‌نگار</label>
              <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="mellipayamak" style="width:auto"> ملی پیامک</label>
            </div>
          </div>
          <div><label>متن پیام</label><textarea name="message" rows="4" required placeholder="مثلاً: صیاد گرامی، مبلغ بار شما امروز واریز شد."></textarea></div>
          <button class="btn btn-gold">ارسال</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function editRow(id, d) {
  document.getElementById('editForm').action = '{{ url("fishermen") }}/' + id;
  ['e_name','e_code','e_phone','e_bank','e_account','e_iban','e_price','e_notes'].forEach((f,i) => document.getElementById(f).value = d[i] || '');
  document.getElementById('editModal').style.display = 'flex';
}
function smsRow(id, name) {
  document.getElementById('smsForm').action = '{{ url("fishermen") }}/' + id + '/sms';
  document.getElementById('s_name').textContent = name;
  document.getElementById('smsModal').style.display = 'flex';
}
function closeModals() {
  document.getElementById('editModal').style.display = 'none';
  document.getElementById('smsModal').style.display = 'none';
}
</script>
@endsection
