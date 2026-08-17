@extends('layouts.app')
@section('title', 'شرکت‌های همکار')
@section('content')

<div class="card">
  <div class="card-b toolbar" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
    <a class="btn btn-outline" href="{{ route('companies.template') }}">⬇ دانلود قالب اکسل</a>
    <a class="btn btn-outline" href="{{ route('companies.export') }}">📤 برون‌بری اکسل شرکت‌ها</a>
    <form method="POST" action="{{ route('companies.import') }}" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:flex-end">
      @csrf
      <div><label>درون‌ریزی اکسل شرکت‌ها</label><input type="file" name="file" accept=".xlsx,.xls,.csv" required style="max-width:230px"></div>
      <button class="btn btn-primary">آپلود</button>
    </form>
    <span style="font-size:11px;color:var(--muted)">تشخیص تکراری خودکار: شناسه ملی ← کد اقتصادی ← نام شرکت</span>
  </div>
</div>
@if(session('import_errors') && count(session('import_errors')))
<div class="card"><div class="card-b" style="color:#b91c1c;font-size:12px">
  @foreach(session('import_errors') as $e)<div>• {{ $e }}</div>@endforeach
</div></div>
@endif

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت شرکت همکار جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('companies.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>نام شرکت *</label><input name="name" value="{{ old('name') }}" required></div>
          <div><label>حوزه فعالیت</label><input name="business_field" value="{{ old('business_field') }}" placeholder="مثلاً: تولید خوراک آبزیان"></div>
          <div><label>نوع همکاری</label>
            <select name="relation_type">
              @foreach($relationTypes as $k => $v)<option value="{{ $k }}" @selected(old('relation_type')==$k)>{{ $v }}</option>@endforeach
            </select>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>شخص رابط</label><input name="contact_person" value="{{ old('contact_person') }}"></div>
            <div><label>سمت رابط</label><input name="contact_position" value="{{ old('contact_position') }}"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>تلفن ثابت</label><input name="phone" value="{{ old('phone') }}"></div>
            <div><label>موبایل رابط</label><input name="mobile" value="{{ old('mobile') }}" placeholder="0917..."></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>ایمیل</label><input name="email" value="{{ old('email') }}" style="direction:ltr"></div>
            <div><label>وب‌سایت</label><input name="website" value="{{ old('website') }}" style="direction:ltr"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>کد اقتصادی</label><input name="economic_code" value="{{ old('economic_code') }}"></div>
            <div><label>شناسه ملی</label><input name="national_id" value="{{ old('national_id') }}"></div>
          </div>
          <div><label>شهر</label><input name="city" value="{{ old('city') }}"></div>
          <div><label>آدرس</label><textarea name="address" rows="2">{{ old('address') }}</textarea></div>
          <div><label>توضیحات</label><textarea name="notes" rows="2">{{ old('notes') }}</textarea></div>
          <button class="btn btn-gold">ثبت شرکت</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:8px">
        <input name="search" value="{{ request('search') }}" placeholder="جستجوی نام، رابط، حوزه، شهر..." style="width:220px">
        <select name="relation_type" style="width:140px">
          <option value="">همه انواع</option>
          @foreach($relationTypes as $k => $v)<option value="{{ $k }}" @selected(request('relation_type')==$k)>{{ $v }}</option>@endforeach
        </select>
        <button class="btn btn-sm btn-primary">جستجو</button>
      </form>
      <span>{{ $companies->total() }} شرکت</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>نام شرکت</th><th>حوزه فعالیت</th><th>نوع</th><th>رابط</th><th>موبایل</th><th>شهر</th><th>وضعیت</th><th>عملیات</th></tr>
        @forelse($companies as $c)
        <tr>
          <td><strong>{{ $c->name }}</strong>@if($c->website)<div style="font-size:11px;direction:ltr;text-align:right"><a href="{{ $c->website }}" target="_blank" rel="noopener">{{ $c->website }}</a></div>@endif</td>
          <td>{{ $c->business_field ?? '—' }}</td>
          <td>{{ $c->relation_label }}</td>
          <td>{{ $c->contact_person ?? '—' }}@if($c->contact_position)<div style="font-size:11px;color:var(--muted)">{{ $c->contact_position }}</div>@endif</td>
          <td>{{ $c->mobile ?? ($c->phone ?? '—') }}</td>
          <td>{{ $c->city ?? '—' }}</td>
          <td>{!! $c->active ? '<span style="color:#15803d">فعال</span>' : '<span style="color:#b91c1c">غیرفعال</span>' !!}</td>
          <td style="white-space:nowrap">
            <button class="btn btn-sm btn-outline" onclick="editRow({{ $c->id }}, {{ json_encode([$c->name,$c->business_field,$c->relation_type,$c->contact_person,$c->contact_position,$c->phone,$c->mobile,$c->email,$c->website,$c->city,$c->address,$c->economic_code,$c->national_id,$c->active?1:0,$c->notes], JSON_HEX_APOS|JSON_HEX_QUOT) }})">ویرایش</button>
            <button class="btn btn-sm btn-primary" onclick="smsRow({{ $c->id }}, '{{ $c->name }}')">پیام</button>
            <form method="POST" action="{{ route('companies.destroy', $c) }}" style="display:inline" onsubmit="return confirm('حذف {{ $c->name }}؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px">شرکتی ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $companies->links() }}

{{-- مودال ویرایش --}}
<div id="editModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:50;align-items:center;justify-content:center;overflow:auto">
  <div class="card" style="width:520px;max-width:92vw;margin:20px auto">
    <div class="card-h">ویرایش شرکت <button class="btn btn-sm btn-outline" onclick="closeModals()">✕</button></div>
    <div class="card-b">
      <form method="POST" id="editForm">
        @csrf @method('PUT')
        <div style="display:grid;gap:10px">
          <div><label>نام شرکت *</label><input name="name" id="e_name" required></div>
          <div><label>حوزه فعالیت</label><input name="business_field" id="e_field"></div>
          <div><label>نوع همکاری</label>
            <select name="relation_type" id="e_rel">
              @foreach($relationTypes as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>شخص رابط</label><input name="contact_person" id="e_person"></div>
            <div><label>سمت رابط</label><input name="contact_position" id="e_pos"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>تلفن ثابت</label><input name="phone" id="e_phone"></div>
            <div><label>موبایل رابط</label><input name="mobile" id="e_mobile"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>ایمیل</label><input name="email" id="e_email" style="direction:ltr"></div>
            <div><label>وب‌سایت</label><input name="website" id="e_web" style="direction:ltr"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>کد اقتصادی</label><input name="economic_code" id="e_eco"></div>
            <div><label>شناسه ملی</label><input name="national_id" id="e_nid"></div>
          </div>
          <div><label>شهر</label><input name="city" id="e_city"></div>
          <div><label>آدرس</label><textarea name="address" id="e_addr" rows="2"></textarea></div>
          <div><label>توضیحات</label><textarea name="notes" id="e_notes" rows="2"></textarea></div>
          <label style="display:flex;gap:6px;align-items:center;font-weight:400"><input type="checkbox" name="active" value="1" id="e_active" style="width:auto"> شرکت فعال است</label>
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
          <div><label>متن پیام</label><textarea name="message" rows="4" required></textarea></div>
          <button class="btn btn-gold">ارسال</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function editRow(id, d) {
  document.getElementById('editForm').action = '{{ url("companies") }}/' + id;
  const map = ['e_name','e_field','e_rel','e_person','e_pos','e_phone','e_mobile','e_email','e_web','e_city','e_addr','e_eco','e_nid'];
  map.forEach((f,i) => document.getElementById(f).value = d[i] || '');
  document.getElementById('e_active').checked = !!d[13];
  document.getElementById('e_notes').value = d[14] || '';
  document.getElementById('editModal').style.display = 'flex';
}
function smsRow(id, name) {
  document.getElementById('smsForm').action = '{{ url("companies") }}/' + id + '/sms';
  document.getElementById('s_name').textContent = name;
  document.getElementById('smsModal').style.display = 'flex';
}
function closeModals() {
  document.getElementById('editModal').style.display = 'none';
  document.getElementById('smsModal').style.display = 'none';
}
</script>
@endsection
