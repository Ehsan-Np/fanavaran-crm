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
      <tr><th>کاربر (ویرایش/حذف)</th><th>تایید حساب</th><th>نقش</th><th>روش‌های ورود</th><th>رمز جدید</th><th>وضعیت</th><th></th></tr>
      @forelse($users as $u)
      {{-- (v5.29) فرم ذخیره تنظیمات هر کاربر با الگوی معتبر HTML5 (attribute form="")
           — فرم قبلی بین سلول‌های جدول باز می‌شد؛ مرورگرها آن را از جدول بیرون می‌انداختند
           و دکمه‌های ذخیره/ویرایش/حذف عملاً کار نمی‌کردند --}}
      <tr>
        <td>
          <form id="updU{{ $u->id }}" method="POST" action="{{ route('users.update', $u) }}">@csrf @method('PUT')</form>
          <strong>{{ $u->name }}</strong>
          <div style="font-size:11px;color:var(--muted)">{{ $u->mobile ?? '—' }} — {{ $u->personnel->full_name ?? 'بدون پرونده' }}</div>
          <button type="button" class="btn btn-sm btn-outline" style="margin-top:4px" onclick="document.getElementById('editU{{ $u->id }}').style.display='flex'">✏ ویرایش مشخصات</button>
          @if(auth()->id() !== $u->id)
          <form method="POST" action="{{ route('users.destroy', $u) }}" style="display:inline"
                onsubmit="return confirm('کاربر «{{ $u->name }}» حذف شود؟ پرونده پرسنلی و سوابق او حفظ می‌ماند — فقط دسترسی ورود حذف می‌شود.')">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-danger" style="margin-top:4px">🗑 حذف</button>
          </form>
          @endif
          {{-- مودال ویرایش مشخصات --}}
          <div id="editU{{ $u->id }}" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:999;align-items:center;justify-content:center" onclick="if(event.target===this)this.style.display='none'">
            <div class="card" style="width:420px;max-width:92vw;margin:0" onclick="event.stopPropagation()">
              <div class="card-h">✏ ویرایش مشخصات — {{ $u->name }}</div>
              <div class="card-b">
                <form method="POST" action="{{ route('users.edit-profile', $u) }}">
                  @csrf @method('PUT')
                  <div style="display:grid;gap:10px">
                    <div><label>نام کامل *</label><input name="name" value="{{ $u->name }}" required></div>
                    <div><label>شماره موبایل (نام کاربری) *</label><input name="mobile" value="{{ $u->mobile }}" style="direction:ltr;text-align:center" required></div>
                    {{-- (v5.48) ایمیل + همگام‌سازی شماره پرونده — ویرایش کامل همه اطلاعات --}}
                    <div><label>ایمیل</label><input name="email" type="email" value="{{ str_contains((string)$u->email, '.local') ? '' : $u->email }}" placeholder="اختیاری" style="direction:ltr;text-align:left"></div>
                    <div><label>اتصال به پرونده پرسنلی</label>
                      <select name="personnel_id">
                        <option value="">— بدون اتصال —</option>
                        @foreach(\App\Models\Personnel::orderByRaw('CAST(code AS INTEGER) ASC')->get() as $p)
                          <option value="{{ $p->id }}" @selected($u->personnel_id == $p->id)>{{ $p->code }} — {{ $p->full_name }}</option>
                        @endforeach
                      </select>
                    </div>
                    <label style="display:flex;gap:7px;align-items:center;margin:0;font-weight:400;font-size:12px">
                      <input type="checkbox" name="sync_personnel_phone" value="1" style="width:15px;height:15px">
                      شماره پرونده پرسنلی هم به همین شماره تغییر کند (پیامک/OTP به شماره جدید برود)
                    </label>
                    <div style="display:flex;gap:8px">
                      <button class="btn btn-gold" style="flex:1">💾 ذخیره مشخصات</button>
                      <button type="button" class="btn btn-outline" onclick="document.getElementById('editU{{ $u->id }}').style.display='none'">انصراف</button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </td>
        <td>
          <select name="approval_status" form="updU{{ $u->id }}" style="min-width:120px;{{ $u->approval_status === 'pending' ? 'border-color:var(--red);background:#fff5f5' : '' }}">
            <option value="pending" @selected($u->approval_status=='pending')>⏳ در انتظار تایید</option>
            <option value="approved" @selected($u->approval_status=='approved')>✓ تایید شده</option>
            <option value="blocked" @selected($u->approval_status=='blocked')>⛔ مسدود</option>
          </select>
          @if($u->approved_at)<div style="font-size:10px;color:var(--muted)">{{ \Morilog\Jalali\Jalalian::fromDateTime($u->approved_at)->format('Y/m/d') }}</div>@endif
        </td>
        <td>
          <select name="role_id" form="updU{{ $u->id }}" style="min-width:130px">
            @foreach($roles as $role)<option value="{{ $role->id }}" @selected($u->role_id == $role->id)>{{ $role->name }}</option>@endforeach
          </select>
          <div style="margin-top:5px;font-size:11px;color:var(--muted)">نقش‌های اضافی:</div>
          <div style="display:grid;gap:2px;max-height:90px;overflow-y:auto;font-size:11px">
            @foreach($roles as $role)
            <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400">
              <input type="checkbox" name="extra_roles[]" value="{{ $role->id }}" form="updU{{ $u->id }}" @checked($u->roles->contains('id', $role->id)) style="width:auto"> {{ $role->name }}
            </label>
            @endforeach
          </div>
        </td>
        <td style="white-space:nowrap">
          <label style="display:flex;gap:5px;align-items:center;margin:0 0 4px;font-weight:400;font-size:12px">
            <input type="checkbox" name="password_enabled" value="1" form="updU{{ $u->id }}" @checked($u->password_enabled) style="width:auto"> 🔑 رمز عبور
          </label>
          <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:12px">
            <input type="checkbox" name="otp_enabled" value="1" form="updU{{ $u->id }}" @checked($u->otp_enabled) style="width:auto"> 📲 کد پیامکی
          </label>
        </td>
        <td><input name="new_password" form="updU{{ $u->id }}" placeholder="خالی = بدون تغییر" style="width:140px;font-size:12px;direction:ltr"></td>
        <td>
          <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400">
            <input type="checkbox" name="is_active" value="1" form="updU{{ $u->id }}" @checked($u->is_active) style="width:auto"> فعال
          </label>
        </td>
        <td><button class="btn btn-sm btn-primary" form="updU{{ $u->id }}">ذخیره</button></td>
      </tr>
      @empty
      <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">هنوز کاربری وارد نشده</td></tr>
      @endforelse
    </table>
  </div>
</div>
@endsection
