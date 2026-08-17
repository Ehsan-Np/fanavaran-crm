@extends('layouts.app')
@section('title', 'امضاهای دیجیتال')
@section('content')

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت امضای جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('letters.signatures.store') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>شخص *</label>
            <select name="personnel_id" required>
              @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endforeach
            </select>
          </div>
          <div><label>عنوان *</label><input name="title" placeholder="مدیرعامل" required></div>
          <div><label>تصویر امضا * (PNG با پس‌زمینه شفاف — ترجیحاً همراه مهر)</label><input type="file" name="image" accept="image/*" required></div>
          <button class="btn btn-gold">ثبت امضا</button>
        </div>
      </form>
      <div style="margin-top:12px;padding:10px;background:#f8fafc;border-radius:6px;font-size:12px;color:var(--muted)">
        💡 امضای دیجیتال فقط روی نامه‌های <strong>تاییدشده</strong> چاپ می‌شود؛ روی پیش‌نویس هرگز ظاهر نمی‌شود.
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">امضاهای ثبت‌شده ({{ $signatures->count() }})</div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th>تصویر</th><th>عنوان</th><th>شخص</th><th>وضعیت</th><th></th></tr>
        @forelse($signatures as $sig)
        <tr>
          <td><img src="{{ asset('storage/' . $sig->image_path) }}" style="height:44px;background:#f8fafc;border-radius:6px;padding:3px"></td>
          <td><strong>{{ $sig->title }}</strong></td>
          <td>{{ $sig->personnel->full_name ?? '' }}</td>
          <td><span class="badge {{ $sig->active?'b-green':'b-gray' }}">{{ $sig->active?'فعال':'غیرفعال' }}</span></td>
          <td>
            <form method="POST" action="{{ route('letters.signatures.destroy', $sig) }}" onsubmit="return confirm('حذف امضا؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:26px">امضایی ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
@endsection
