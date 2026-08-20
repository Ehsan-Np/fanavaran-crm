@extends('layouts.app')
@section('title', 'پنل رانندگان')
@section('content')

<div class="card">
  <div class="card-b toolbar" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
    <a class="btn btn-outline" href="{{ route('drivers.template') }}">⬇ دانلود قالب اکسل</a>
    <a class="btn btn-outline" href="{{ route('drivers.export') }}">📤 برون‌بری اکسل رانندگان</a>
    <form method="POST" action="{{ route('drivers.import') }}" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:flex-end">
      @csrf
      <div><label>درون‌ریزی اکسل رانندگان</label><input type="file" name="file" accept=".xlsx,.xls,.csv" required style="max-width:230px"></div>
      <button class="btn btn-primary">آپلود</button>
    </form>
    <span style="font-size:11px;color:var(--muted)">تشخیص تکراری خودکار: پلاک ← تلفن ← نام (رکورد تکراری به‌روزرسانی می‌شود، نه تکرار)</span>
  </div>
</div>
@if(session('import_errors') && count(session('import_errors')))
<div class="card"><div class="card-b" style="color:#b91c1c;font-size:12px">
  @foreach(session('import_errors') as $e)<div>• {{ $e }}</div>@endforeach
</div></div>
@endif

<div class="grid g2" style="grid-template-columns: 360px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت راننده جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('drivers.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>نام و نام خانوادگی *</label><input name="name" required></div>
          <div><label>شماره پلاک</label><input name="plate" placeholder="مثلاً 83ی758"></div>
          <div><label>کد کامیون (باسکول)</label><input name="code"></div>
          <div><label>شماره تلفن</label><input name="phone" placeholder="0917..."></div>
          <div><label>نام بانک</label><input name="bank_name"></div>
          <div><label>شماره حساب</label><input name="bank_account"></div>
          <div><label>شماره شبا</label><input name="iban" placeholder="IR..."></div>
          <div><label>توضیحات</label><textarea name="notes" rows="2"></textarea></div>
          <button class="btn btn-gold">ثبت راننده</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:8px">
        <input name="search" value="{{ request('search') }}" placeholder="نام یا پلاک..." style="width:200px">
        <button class="btn btn-sm btn-primary">جستجو</button>
      </form>
      <span>{{ $drivers->total() }} راننده</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>کد</th><th>نام</th><th>پلاک</th><th>تلفن</th><th>حساب</th><th>تعداد بار</th><th>جمع وزن (کیلوگرم)</th><th>عملیات</th></tr>
        @forelse($drivers as $d)
        <tr>
          <td>{{ $d->code ?? '—' }}</td>
          <td><strong>{{ $d->name }}</strong></td>
          <td>{{ $d->plate ?? '—' }}</td>
          <td>{{ $d->phone ?? '—' }}</td>
          <td>{{ $d->bank_account ?? '—' }}</td>
          <td>{{ $d->records_count }}</td>
          <td class="money">{{ number_format($d->records_sum_net_weight ?? 0) }}</td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-gold" href="{{ route('partyfinance.statement', ['type' => 'driver', 'id' => $d->id]) }}">💰 صورتحساب</a>
            <button class="btn btn-sm btn-outline" onclick="editRow({{ $d->id }}, {{ json_encode([$d->name, $d->plate, $d->code, $d->phone, $d->bank_name, $d->bank_account, $d->iban, $d->notes]) }})">ویرایش</button>
            <button class="btn btn-sm btn-primary" onclick="smsRow({{ $d->id }}, '{{ $d->name }}')">پیام</button>
            <form method="POST" action="{{ route('drivers.destroy', $d) }}" style="display:inline" onsubmit="return confirm('حذف {{ $d->name }}؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px">راننده‌ای ثبت نشده — با آپلود فایل باسکول به صورت خودکار ساخته می‌شوند</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $drivers->links() }}

<div id="editModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:50;align-items:center;justify-content:center">
  <div class="card" style="width:440px;max-width:92vw;margin:0">
    <div class="card-h">ویرایش راننده <button class="btn btn-sm btn-outline" onclick="closeModals()">✕</button></div>
    <div class="card-b">
      <form method="POST" id="editForm">
        @csrf @method('PUT')
        <div style="display:grid;gap:10px">
          <div><label>نام *</label><input name="name" id="e_name" required></div>
          <div><label>پلاک</label><input name="plate" id="e_plate"></div>
          <div><label>کد</label><input name="code" id="e_code"></div>
          <div><label>تلفن</label><input name="phone" id="e_phone"></div>
          <div><label>بانک</label><input name="bank_name" id="e_bank"></div>
          <div><label>شماره حساب</label><input name="bank_account" id="e_account"></div>
          <div><label>شبا</label><input name="iban" id="e_iban"></div>
          <div><label>توضیحات</label><textarea name="notes" id="e_notes" rows="2"></textarea></div>
          <button class="btn btn-gold">ذخیره</button>
        </div>
      </form>
    </div>
  </div>
</div>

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
          <div><label>متن پیام</label><textarea name="message" rows="4" required placeholder="مثلاً: راننده گرامی، کرایه حمل شما واریز شد."></textarea></div>
          <button class="btn btn-gold">ارسال</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function editRow(id, d) {
  document.getElementById('editForm').action = '{{ url("drivers") }}/' + id;
  ['e_name','e_plate','e_code','e_phone','e_bank','e_account','e_iban','e_notes'].forEach((f,i) => document.getElementById(f).value = d[i] || '');
  document.getElementById('editModal').style.display = 'flex';
}
function smsRow(id, name) {
  document.getElementById('smsForm').action = '{{ url("drivers") }}/' + id + '/sms';
  document.getElementById('s_name').textContent = name;
  document.getElementById('smsModal').style.display = 'flex';
}
function closeModals() {
  document.getElementById('editModal').style.display = 'none';
  document.getElementById('smsModal').style.display = 'none';
}
</script>
@endsection
