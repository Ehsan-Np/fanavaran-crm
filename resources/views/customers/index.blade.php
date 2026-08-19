@extends('layouts.app')
@section('title', 'مشتریان')
@section('content')

<div class="card">
  <div class="card-b toolbar" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
    <a class="btn btn-outline" href="{{ route('customers.template') }}">⬇ دانلود قالب اکسل</a>
    <a class="btn btn-outline" href="{{ route('customers.export') }}">📤 برون‌بری اکسل مشتریان</a>
    <form method="POST" action="{{ route('customers.import') }}" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:flex-end">
      @csrf
      <div><label>درون‌ریزی اکسل مشتریان</label><input type="file" name="file" accept=".xlsx,.xls,.csv" required style="max-width:230px"></div>
      <button class="btn btn-primary">آپلود</button>
    </form>
    <a class="btn btn-gold" href="{{ route('shipments.index') }}">🚚 صورتجلسات حمل ←</a>
    <span style="font-size:11px;color:var(--muted)">ضدتکراری: شناسه ملی ← موبایل ← نام</span>
  </div>
</div>
@if(session('import_errors') && count(session('import_errors')))
<div class="card"><div class="card-b" style="color:#b91c1c;font-size:12px">
  @foreach(session('import_errors') as $e)<div>• {{ $e }}</div>@endforeach
</div></div>
@endif

<div class="grid g2" style="grid-template-columns: 360px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت مشتری جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('customers.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>نام شخص / شرکت *</label><input name="name" value="{{ old('name') }}" required></div>
          <div><label>نام شرکت (در صورت تفاوت)</label><input name="company_name" value="{{ old('company_name') }}"></div>
          <div><label>حوزه فعالیت</label><input name="business_field" value="{{ old('business_field') }}"></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>تلفن ثابت</label><input name="phone" value="{{ old('phone') }}"></div>
            <div><label>موبایل</label><input name="mobile" value="{{ old('mobile') }}" placeholder="0917..."></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>کد اقتصادی</label><input name="economic_code" value="{{ old('economic_code') }}"></div>
            <div><label>شناسه/کد ملی</label><input name="national_id" value="{{ old('national_id') }}"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>ایمیل</label><input name="email" value="{{ old('email') }}" style="direction:ltr"></div>
            <div><label>شهر</label><input name="city" value="{{ old('city') }}"></div>
          </div>
          <div><label>آدرس</label><textarea name="address" rows="2">{{ old('address') }}</textarea></div>
          <div><label>توضیحات</label><textarea name="notes" rows="2">{{ old('notes') }}</textarea></div>
          <button class="btn btn-gold">ثبت مشتری</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:8px">
        <input name="search" value="{{ request('search') }}" placeholder="نام، شرکت، موبایل، شهر..." style="width:220px">
        <button class="btn btn-sm btn-primary">جستجو</button>
      </form>
      <span>{{ $customers->total() }} مشتری</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>نام</th><th>حوزه فعالیت</th><th>موبایل</th><th>شهر</th><th>صورتجلسات حمل</th><th>عملیات</th></tr>
        @forelse($customers as $c)
        <tr>
          <td><a href="{{ route('customers.show', $c) }}" style="color:var(--navy)"><strong>{{ $c->name }}</strong></a>@if($c->company_name && $c->company_name !== $c->name)<div style="font-size:11px;color:var(--muted)">{{ $c->company_name }}</div>@endif</td>
          <td>{{ $c->business_field ?? '—' }}</td>
          <td style="direction:ltr;text-align:right">{{ $c->mobile ?? ($c->phone ?? '—') }}</td>
          <td>{{ $c->city ?? '—' }}</td>
          <td><a href="{{ route('shipments.index', ['customer_id' => $c->id]) }}">{{ $c->shipments_count }}</a></td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-gold" href="{{ route('customers.show', $c) }}">📂 پرونده</a>
            <button class="btn btn-sm btn-outline" onclick="editRow({{ $c->id }}, {{ json_encode([$c->name,$c->company_name,$c->business_field,$c->phone,$c->mobile,$c->economic_code,$c->national_id,$c->email,$c->city,$c->address,$c->notes], JSON_HEX_APOS|JSON_HEX_QUOT) }})">ویرایش</button>
            <button class="btn btn-sm btn-primary" onclick="smsRow({{ $c->id }}, '{{ $c->name }}')">پیام</button>
            <form method="POST" action="{{ route('customers.destroy', $c) }}" style="display:inline" onsubmit="return confirm('حذف {{ $c->name }}؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:26px">مشتری‌ای ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $customers->links() }}

{{-- مودال ویرایش --}}
<div id="editModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:50;align-items:center;justify-content:center;overflow:auto">
  <div class="card" style="width:500px;max-width:92vw;margin:20px auto">
    <div class="card-h">ویرایش مشتری <button class="btn btn-sm btn-outline" onclick="closeModals()">✕</button></div>
    <div class="card-b">
      <form method="POST" id="editForm">
        @csrf @method('PUT')
        <div style="display:grid;gap:10px">
          <div><label>نام *</label><input name="name" id="e_name" required></div>
          <div><label>نام شرکت</label><input name="company_name" id="e_company"></div>
          <div><label>حوزه فعالیت</label><input name="business_field" id="e_field"></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>تلفن</label><input name="phone" id="e_phone"></div>
            <div><label>موبایل</label><input name="mobile" id="e_mobile"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>کد اقتصادی</label><input name="economic_code" id="e_eco"></div>
            <div><label>شناسه/کد ملی</label><input name="national_id" id="e_nid"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>ایمیل</label><input name="email" id="e_email" style="direction:ltr"></div>
            <div><label>شهر</label><input name="city" id="e_city"></div>
          </div>
          <div><label>آدرس</label><textarea name="address" id="e_addr" rows="2"></textarea></div>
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
          <div style="display:flex;gap:12px;flex-wrap:wrap;padding:8px;background:#f8fafc;border-radius:6px">
            <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="kavenegar" checked style="width:auto"> پیامک</label>
            <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="bale" style="width:auto"> بله</label>
            <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="telegram" style="width:auto"> تلگرام</label>
          </div>
          <textarea name="message" rows="4" required></textarea>
          <button class="btn btn-gold">ارسال</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function editRow(id, d) {
  document.getElementById('editForm').action = '{{ url("customers") }}/' + id;
  ['e_name','e_company','e_field','e_phone','e_mobile','e_eco','e_nid','e_email','e_city','e_addr','e_notes'].forEach((f,i) => document.getElementById(f).value = d[i] || '');
  document.getElementById('editModal').style.display = 'flex';
}
function smsRow(id, name) {
  document.getElementById('smsForm').action = '{{ url("customers") }}/' + id + '/sms';
  document.getElementById('s_name').textContent = name;
  document.getElementById('smsModal').style.display = 'flex';
}
function closeModals() { ['editModal','smsModal'].forEach(m => document.getElementById(m).style.display = 'none'); }
</script>
@endsection
