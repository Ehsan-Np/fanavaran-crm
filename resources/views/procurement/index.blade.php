@extends('layouts.app')
@section('title', 'خرید و تامین — تامین‌کنندگان')
@section('content')

<div class="card">
  <div class="card-b toolbar" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
    <a class="btn btn-outline" href="{{ route('suppliers.template') }}">⬇ دانلود قالب اکسل</a>
    <a class="btn btn-outline" href="{{ route('suppliers.export') }}">📤 برون‌بری اکسل تامین‌کنندگان</a>
    <form method="POST" action="{{ route('suppliers.import') }}" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:flex-end">
      @csrf
      <div><label>درون‌ریزی اکسل</label><input type="file" name="file" accept=".xlsx,.xls,.csv" required style="max-width:230px"></div>
      <button class="btn btn-primary">آپلود</button>
    </form>
    <a class="btn btn-gold" href="{{ route('suppliers.who-sells') }}">🔍 این جنس را از کجا بخریم؟</a>
    <span style="font-size:11px;color:var(--muted)">{{ $itemsCount }} قلم کالا از {{ $suppliers->total() }} تامین‌کننده ثبت شده</span>
  </div>
</div>
@if(session('import_errors') && count(session('import_errors')))
<div class="card"><div class="card-b" style="color:#b91c1c;font-size:12px">
  @foreach(session('import_errors') as $e)<div>• {{ $e }}</div>@endforeach
</div></div>
@endif

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت تامین‌کننده جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('suppliers.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>نام فروشگاه / شخص / شرکت *</label><input name="name" value="{{ old('name') }}" required></div>
          <div><label>نوع</label>
            <select name="kind">
              @foreach($kinds as $k => $v)<option value="{{ $k }}" @selected(old('kind')==$k)>{{ $v }}</option>@endforeach
            </select>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>شخص رابط</label><input name="contact_person" value="{{ old('contact_person') }}"></div>
            <div><label>شهر</label><input name="city" value="{{ old('city') }}"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>تلفن ثابت</label><input name="phone" value="{{ old('phone') }}"></div>
            <div><label>موبایل</label><input name="mobile" value="{{ old('mobile') }}" placeholder="0917..."></div>
          </div>
          <div><label>آدرس</label><textarea name="address" rows="2">{{ old('address') }}</textarea></div>
          <div><label>ساعت کاری</label><input name="working_hours" value="{{ old('working_hours') }}" placeholder="شنبه تا پنجشنبه ۸ تا ۱۳ و ۱۶ تا ۲۱"></div>
          <div><label>لینک نقشه نشان</label><input name="neshan_link" value="{{ old('neshan_link') }}" style="direction:ltr" placeholder="https://nshn.ir/..."></div>
          <div><label>لینک نقشه بلد</label><input name="balad_link" value="{{ old('balad_link') }}" style="direction:ltr" placeholder="https://balad.ir/p/..."></div>
          <div><label>لینک گوگل‌مپ</label><input name="google_link" value="{{ old('google_link') }}" style="direction:ltr" placeholder="https://maps.app.goo.gl/..."></div>
          <div><label>اطلاعات حساب / کارت (برای واریز)</label><input name="bank_info" value="{{ old('bank_info') }}"></div>
          <div><label>توضیحات</label><textarea name="notes" rows="2">{{ old('notes') }}</textarea></div>
          <button class="btn btn-gold">ثبت تامین‌کننده ←</button>
          <div style="font-size:11px;color:var(--muted)">پس از ثبت، به صفحه تامین‌کننده هدایت می‌شوید تا «اقلام قابل تهیه» را اضافه کنید.</div>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:8px">
        <input name="search" value="{{ request('search') }}" placeholder="نام، رابط، شهر، کالا..." style="width:200px">
        <select name="kind" style="width:120px">
          <option value="">همه انواع</option>
          @foreach($kinds as $k => $v)<option value="{{ $k }}" @selected(request('kind')==$k)>{{ $v }}</option>@endforeach
        </select>
        <button class="btn btn-sm btn-primary">جستجو</button>
      </form>
      <span>{{ $suppliers->total() }} تامین‌کننده</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>نام</th><th>نوع</th><th>رابط</th><th>تماس</th><th>شهر</th><th>ساعت کاری</th><th>نقشه</th><th>اقلام</th><th>عملیات</th></tr>
        @forelse($suppliers as $s)
        <tr>
          <td><a href="{{ route('suppliers.show', $s) }}" style="font-weight:700">{{ $s->name }}</a>
            @if(!$s->active)<span style="color:#b91c1c;font-size:11px"> (غیرفعال)</span>@endif</td>
          <td>{{ $s->kind_label }}</td>
          <td>{{ $s->contact_person ?? '—' }}</td>
          <td style="direction:ltr;text-align:right;font-size:12px">{{ $s->mobile ?? ($s->phone ?? '—') }}</td>
          <td>{{ $s->city ?? '—' }}</td>
          <td style="font-size:11px">{{ $s->working_hours ?? '—' }}</td>
          <td style="white-space:nowrap;font-size:11px">
            @foreach($s->mapLinks() as $label => $link)
              <a href="{{ $link }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline" style="padding:2px 7px">📍 {{ $label }}</a>
            @endforeach
            @if(!count($s->mapLinks()))—@endif
          </td>
          <td>{{ $s->items_count }}</td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-outline" href="{{ route('suppliers.show', $s) }}">پرونده</a>
            <form method="POST" action="{{ route('suppliers.destroy', $s) }}" style="display:inline" onsubmit="return confirm('حذف {{ $s->name }} و همه اقلام آن؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:26px">تامین‌کننده‌ای ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $suppliers->links() }}
@endsection
