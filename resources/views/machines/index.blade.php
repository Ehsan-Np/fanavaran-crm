@extends('layouts.app')
@section('title', 'دستگاه‌های کارخانه')
@section('content')

<div class="grid g2" style="grid-template-columns: 340px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت دستگاه جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('machines.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>نام دستگاه *</label><input name="name" placeholder="مثلاً: دیگ بخار ۱۲ تن" required></div>
          <div><label>کد دستگاه</label><input name="code" placeholder="BOILER-12T"></div>
          <div><label>دسته‌بندی</label><input name="category" placeholder="تاسیسات / تولید / حمل و نقل" list="cats">
            <datalist id="cats"><option>تاسیسات</option><option>تولید</option><option>حمل و نقل</option><option>برق</option></datalist>
          </div>
          <div><label>محل استقرار</label><input name="location" placeholder="سالن تولید / اتاق برق"></div>
          <div><label>وضعیت</label>
            <select name="status"><option value="active">فعال</option><option value="repairing">در حال تعمیر</option><option value="inactive">غیرفعال</option></select>
          </div>
          <div><label>توضیحات</label><textarea name="description" rows="2"></textarea></div>
          <button class="btn btn-gold">ثبت دستگاه</button>
        </div>
      </form>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-h">
        <form method="GET" style="display:inline-flex;gap:8px">
          <input name="search" value="{{ request('search') }}" placeholder="جستجوی نام..." style="width:180px">
          <select name="status" style="width:140px"><option value="">همه وضعیت‌ها</option>
            <option value="active" @selected(request('status')=='active')>فعال</option>
            <option value="repairing" @selected(request('status')=='repairing')>در حال تعمیر</option>
            <option value="inactive" @selected(request('status')=='inactive')>غیرفعال</option>
          </select>
          <button class="btn btn-sm btn-primary">فیلتر</button>
        </form>
        <span>{{ $machines->total() }} دستگاه</span>
      </div>
      <div class="card-b" style="padding:0">
        <table>
          <tr><th>نام دستگاه</th><th>کد</th><th>دسته</th><th>محل</th><th>گروه مشخصات</th><th>تعمیرات</th><th>وضعیت</th><th>عملیات</th></tr>
          @forelse($machines as $m)
          <tr>
            <td><a href="{{ route('machines.show', $m) }}" style="color:var(--navy);font-weight:700">{{ $m->name }}</a></td>
            <td>{{ $m->code ?? '—' }}</td>
            <td>{{ $m->category ?? '—' }}</td>
            <td>{{ $m->location ?? '—' }}</td>
            <td>{{ $m->groups_count }}</td>
            <td>{{ $m->repairs_count }}</td>
            <td><span class="badge {{ $m->status=='active'?'b-green':($m->status=='repairing'?'b-gold':'b-gray') }}">{{ \App\Models\Machine::statusLabel($m->status) }}</span></td>
            <td style="white-space:nowrap">
              <a class="btn btn-sm btn-outline" href="{{ route('machines.show', $m) }}">صفحه دستگاه</a>
              <form method="POST" action="{{ route('machines.copy', $m) }}" style="display:inline">
                @csrf<button class="btn btn-sm btn-outline" title="کپی با تمام مشخصات">کپی</button>
              </form>
              <form method="POST" action="{{ route('machines.destroy', $m) }}" style="display:inline" onsubmit="return confirm('حذف کامل دستگاه {{ $m->name }} با تمام مشخصات و سوابق؟')">
                @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
              </form>
            </td>
          </tr>
          @empty
          <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:30px">دستگاهی ثبت نشده — از فرم کنار شروع کنید</td></tr>
          @endforelse
        </table>
      </div>
    </div>
    {{ $machines->links() }}
  </div>
</div>
@endsection
