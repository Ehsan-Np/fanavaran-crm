@extends('layouts.app')
@section('title', 'استخدام — موقعیت‌های شغلی')
@section('content')

<div class="grid g2" style="grid-template-columns: 1fr 420px">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">💼 موقعیت‌های شغلی ({{ $positions->count() }})</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>عنوان</th><th>تعداد فیلد فرم</th><th>رزومه‌ها</th><th>وضعیت</th><th>لینک عمومی</th><th>عملیات</th></tr>
        @forelse($positions as $p)
        <tr>
          <td><strong>{{ $p->title }}</strong>
            @if($p->description)<div style="font-size:11px;color:var(--muted)">{{ Str::limit($p->description, 60) }}</div>@endif</td>
          <td>{{ count($p->form_schema ?? []) }}</td>
          <td><a href="{{ route('recruitment.applications', ['position' => $p->id]) }}">{{ $p->applications_count }}</a></td>
          <td>{!! $p->active ? '<span style="color:#15803d">فعال</span>' : '<span style="color:#b91c1c">غیرفعال</span>' !!}</td>
          <td>
            @if($p->is_public)
              <input readonly value="{{ route('jobs.public', $p) }}" style="font-size:10px;direction:ltr;width:180px" onclick="this.select()">
            @else <span style="color:var(--muted);font-size:11px">خصوصی</span> @endif
          </td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-gold" href="{{ route('recruitment.apply', $p) }}">ثبت رزومه</a>
            <a class="btn btn-sm btn-outline" href="{{ route('recruitment.positions.edit', $p) }}">ویرایش فرم</a>
            <form method="POST" action="{{ route('recruitment.positions.destroy', $p) }}" style="display:inline" onsubmit="return confirm('حذف موقعیت و همه رزومه‌های آن؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:26px">موقعیتی تعریف نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>

  <div class="card" style="align-self:flex-start">
    <div class="card-h">➕ ساخت موقعیت شغلی جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('recruitment.positions.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>عنوان شغل *</label><input name="title" required placeholder="مثلاً: راننده لیفتراک"></div>
          <div><label>توضیحات</label><textarea name="description" rows="2"></textarea></div>
          @include('recruitment._builder', ['builderId' => 'newPos', 'schema' => \Database\Seeders\JobPositionSeeder::commonFields()])
          <label style="display:flex;gap:6px;align-items:center;font-weight:400"><input type="checkbox" name="active" value="1" checked style="width:auto"> فعال</label>
          <label style="display:flex;gap:6px;align-items:center;font-weight:400"><input type="checkbox" name="is_public" value="1" checked style="width:auto"> فرم عمومی (بدون لاگین) در دسترس باشد</label>
          <button class="btn btn-gold">ساخت موقعیت شغلی</button>
          <div style="font-size:11px;color:var(--muted)">💡 فیلدهای عمومی رزومه به‌صورت پیش‌فرض قرار داده شده — می‌توانید تغییر دهید یا فیلد تخصصی اضافه کنید.</div>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
