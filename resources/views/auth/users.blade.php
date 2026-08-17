@extends('layouts.app')
@section('title', 'مدیریت کاربران و سطوح دسترسی')
@section('content')

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="font-size:13px;line-height:2">
    🔒 <strong>سامانه خصوصی است:</strong> فقط پرسنل ثبت‌شده امکان ثبت‌نام دارند و تا مدیر حساب را <strong>«تایید»</strong> نکند، ورود ممکن نیست (پس از تایید، پیامک خودکار ارسال می‌شود). برای هر کاربر می‌توانید <strong>روش ورود</strong> (رمز عبور / کد پیامکی / هر دو)، نقش و وضعیت را جداگانه تنظیم کنید و در صورت نیاز رمز جدید بگذارید. حداقل یک روش ورود همیشه فعال می‌ماند.
  </div>
</div>

<div class="card">
  <div class="card-h">کاربران سامانه ({{ $users->count() }})</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>نام</th><th>موبایل</th><th>پرونده پرسنلی</th><th>تایید حساب</th><th>نقش</th><th>روش‌های ورود</th><th>رمز جدید</th><th>وضعیت</th><th></th></tr>
      @forelse($users as $u)
      <tr>
        <td><strong>{{ $u->name }}</strong></td>
        <td>{{ $u->mobile ?? '—' }}</td>
        <td>{{ $u->personnel->full_name ?? '—' }}</td>
        <form method="POST" action="{{ route('users.update', $u) }}">
          <td>
            <select name="approval_status" style="min-width:120px;{{ $u->approval_status === 'pending' ? 'border-color:var(--red);background:#fff5f5' : '' }}">
              <option value="pending" @selected($u->approval_status=='pending')>⏳ در انتظار تایید</option>
              <option value="approved" @selected($u->approval_status=='approved')>✓ تایید شده</option>
              <option value="blocked" @selected($u->approval_status=='blocked')>⛔ مسدود</option>
            </select>
            @if($u->approved_at)<div style="font-size:10px;color:var(--muted)">{{ \Morilog\Jalali\Jalalian::fromDateTime($u->approved_at)->format('Y/m/d') }}</div>@endif
          </td>
          @csrf @method('PUT')
          <td>
            <select name="role_id" style="min-width:130px">
              @foreach($roles as $role)<option value="{{ $role->id }}" @selected($u->role_id == $role->id)>{{ $role->name }}</option>@endforeach
            </select>
            <div style="margin-top:5px;font-size:11px;color:var(--muted)">نقش‌های اضافی:</div>
            <div style="display:grid;gap:2px;max-height:90px;overflow-y:auto;font-size:11px">
              @foreach($roles as $role)
              <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400">
                <input type="checkbox" name="extra_roles[]" value="{{ $role->id }}" @checked($u->roles->contains('id', $role->id)) style="width:auto"> {{ $role->name }}
              </label>
              @endforeach
            </div>
          </td>
          <td style="white-space:nowrap">
            <label style="display:flex;gap:5px;align-items:center;margin:0 0 4px;font-weight:400;font-size:12px">
              <input type="checkbox" name="password_enabled" value="1" @checked($u->password_enabled) style="width:auto"> 🔑 رمز عبور
            </label>
            <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:12px">
              <input type="checkbox" name="otp_enabled" value="1" @checked($u->otp_enabled) style="width:auto"> 📲 کد پیامکی
            </label>
          </td>
          <td><input name="new_password" placeholder="خالی = بدون تغییر" style="width:140px;font-size:12px;direction:ltr"></td>
          <td>
            <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400">
              <input type="checkbox" name="is_active" value="1" @checked($u->is_active) style="width:auto"> فعال
            </label>
          </td>
          <td><button class="btn btn-sm btn-primary">ذخیره</button></td>
        </form>
      </tr>
      @empty
      <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:30px">هنوز کاربری وارد نشده</td></tr>
      @endforelse
    </table>
  </div>
</div>
@endsection
