@extends('layouts.app')
@section('title', 'مدیریت نقش‌ها و سطوح دسترسی')
@section('content')

<div class="card">
  <div class="card-h">🔐 مدیریت نقش‌ها و سطوح دسترسی — با چک‌مارک</div>
  <div class="card-b">
    <div style="background:#eef4fb;border-radius:8px;padding:10px 14px;font-size:12.5px;line-height:2">
      برای هر نقش، دسترسی به هر بخش را تیک بزنید یا بردارید. تغییرات بلافاصله روی منو و مسیرهای همه کاربرانِ آن نقش اعمال می‌شود.
      نقش «مدیر CRM» همیشه دسترسی کامل دارد (قفل‌ناشدنی). نقش جدید هم از پایین همین صفحه قابل ساخت است.
    </div>
    {{-- (v5.28) ابزارهای پیش‌فرض کارخانه --}}
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
      <form method="POST" action="{{ route('roles.seed-defaults') }}">
        @csrf <button class="btn btn-outline">🏗 ساخت نقش‌های استاندارد جانمانده (خرید/فروش/فنی/انبار/اپراتور/باسکول ...)</button>
      </form>
      <form method="POST" action="{{ route('roles.auto-assign') }}"
            onsubmit="return confirm('نقش کاربرانی که اکنون «پرسنل» هستند، بر اساس عنوان شغلی/واحد سازمانی ارتقا داده شود؟ نقش‌هایی که دستی تنظیم کرده‌اید دست‌نخورده می‌مانند و هیچ کاربری خودکار مدیر/مدیرعامل نمی‌شود.')">
        @csrf <button class="btn btn-outline">🎯 تخصیص خودکار نقش کاربران از روی عنوان شغلی</button>
      </form>
    </div>
    <div style="font-size:11.5px;color:var(--muted);margin-top:6px;line-height:1.9">
      💡 هر نقش استاندارد از «امکانات پایه» (درخواست‌های شخصی، چت، تسک‌ها، قرارداد و فیش خودش، کارتابل داخلی، حضور GPS) به‌علاوه مجوزهای حوزه کاری خودش تشکیل می‌شود.
      دکمه «↩ پیش‌فرض کارخانه» کنار هر نقش استاندارد، دسترسی‌های آن را به همین ترکیب مصوب بازمی‌گرداند.
    </div>
  </div>
</div>

@foreach($roles as $role)
<div class="card">
  <div class="card-h" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
    {{ in_array('*', $role->permissions ?? []) ? '⭐' : '👤' }} {{ $role->name }}
    <span style="font-weight:400;font-size:11.5px;opacity:.8">(کلید: {{ $role->key }} — {{ $role->users_count }} کاربر)</span>
    @if(in_array('*', $role->permissions ?? []))<span class="badge b-gold">دسترسی کامل</span>@endif
    @if(in_array($role->key, $standardRoles) && $role->key !== 'admin')
    <form method="POST" action="{{ route('roles.reset', $role) }}" style="margin-right:auto"
          onsubmit="return confirm('دسترسی‌های نقش «{{ $role->name }}» به پیش‌فرض کارخانه بازنشانی شود؟ سفارشی‌سازی‌های فعلی این نقش پاک می‌شود.')">
      @csrf <button class="btn btn-sm btn-outline">↩ پیش‌فرض کارخانه</button>
    </form>
    @endif
    @if(!in_array($role->key, ['admin','staff']) && $role->users_count === 0)
    <form method="POST" action="{{ route('roles.destroy', $role) }}" style="{{ in_array($role->key, $standardRoles) && $role->key !== 'admin' ? '' : 'margin-right:auto' }}" onsubmit="return confirm('حذف نقش {{ $role->name }}؟')">
      @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف نقش</button>
    </form>
    @endif
  </div>
  <div class="card-b">
    <form method="POST" action="{{ route('roles.update', $role) }}">
      @csrf @method('PUT')
      <div style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;margin-bottom:12px">
        <div><label>نام نقش</label><input name="name" value="{{ $role->name }}" required style="width:200px"></div>
        @if($role->key !== 'admin')
        <label style="display:flex;gap:6px;align-items:center;margin:0 0 8px;font-weight:400">
          <input type="checkbox" name="full_access" value="1" style="width:18px;height:18px" @checked(in_array('*', $role->permissions ?? [])) onchange="this.closest('form').querySelectorAll('.permBox input').forEach(c => c.disabled = this.checked)">
          دسترسی کامل به همه بخش‌ها (*)
        </label>
        @endif
        <button class="btn btn-gold" style="margin-bottom:6px">💾 ذخیره دسترسی‌ها</button>
      </div>

      @if($role->key !== 'admin')
      <div class="permBox" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px">
        @foreach($permissionGroups as $groupName => $perms)
        <div style="border:1px solid var(--border);border-radius:10px;padding:10px 12px">
          <strong style="font-size:12.5px;color:var(--navy);display:block;margin-bottom:8px">{{ $groupName }}</strong>
          @foreach($perms as $key => $label)
          <label style="display:flex;gap:7px;align-items:center;margin-bottom:6px;font-weight:400;font-size:12px">
            <input type="checkbox" name="permissions[]" value="{{ $key }}" style="width:16px;height:16px"
              @checked($role->can($key) && !in_array('*', $role->permissions ?? []))
              @disabled(in_array('*', $role->permissions ?? []))>
            {{ $label }} <span style="font-size:9.5px;color:var(--muted);direction:ltr">{{ $key }}</span>
          </label>
          @endforeach
        </div>
        @endforeach
      </div>
      @else
      <div style="font-size:12.5px;color:var(--muted)">🔒 نقش مدیر همیشه دسترسی کامل دارد تا هرگز دسترسی مدیریت قفل نشود.</div>
      @endif

      {{-- ═══ (v5.12) ماتریس ویرایش/حذف هر بخش برای این نقش ═══ --}}
      @if($role->key !== 'admin')
      <div style="margin-top:14px;border:2px solid var(--accent);border-radius:10px;padding:12px 14px;background:#fffdf5">
        <strong style="font-size:13px;color:var(--navy);display:block;margin-bottom:4px">🔏 کنترل ریز «ویرایش» و «حذف» بخش‌ها برای این نقش</strong>
        <div style="font-size:11.5px;color:var(--muted);margin-bottom:10px">تیک = مجاز | برداشتن تیک = آن عمل برای این نقش در آن بخش <strong>غیرفعال</strong> می‌شود (حتی اگر دسترسی کامل داشته باشد).</div>
        <div style="overflow-x:auto">
          <table style="font-size:12px">
            <tr><th style="text-align:right">بخش</th><th style="width:90px">✏ ویرایش</th><th style="width:90px">🗑 حذف</th></tr>
            @foreach($editDeleteModules as $mk => $ml)
            <tr>
              <td>{{ $ml }}</td>
              <td style="text-align:center">
                <input type="checkbox" name="allow_edit[]" value="{{ $mk }}" style="width:17px;height:17px"
                  @checked(!in_array('!' . $mk . '.edit', $role->permissions ?? []))>
              </td>
              <td style="text-align:center">
                <input type="checkbox" name="allow_delete[]" value="{{ $mk }}" style="width:17px;height:17px"
                  @checked(!in_array('!' . $mk . '.delete', $role->permissions ?? []))>
              </td>
            </tr>
            @endforeach
          </table>
        </div>
      </div>
      @endif
    </form>
  </div>
</div>
@endforeach

{{-- ساخت نقش جدید --}}
<div class="card">
  <div class="card-h">➕ ساخت نقش جدید</div>
  <div class="card-b">
    <form method="POST" action="{{ route('roles.store') }}">
      @csrf
      <div style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;margin-bottom:12px">
        <div><label>نام نقش (فارسی) *</label><input name="name" required placeholder="مثلاً: انباردار" style="width:200px"></div>
        <div><label>کلید انگلیسی * (یکتا)</label><input name="key" required placeholder="warehouse-keeper" style="width:200px;direction:ltr"></div>
        <label style="display:flex;gap:6px;align-items:center;margin:0 0 8px;font-weight:400">
          <input type="checkbox" name="full_access" value="1" style="width:18px;height:18px"> دسترسی کامل
        </label>
        <button class="btn btn-primary" style="margin-bottom:6px">+ ساخت نقش</button>
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px">
        @foreach($permissionGroups as $groupName => $perms)
        <div style="border:1px solid var(--border);border-radius:10px;padding:10px 12px">
          <strong style="font-size:12.5px;color:var(--navy);display:block;margin-bottom:8px">{{ $groupName }}</strong>
          @foreach($perms as $key => $label)
          <label style="display:flex;gap:7px;align-items:center;margin-bottom:6px;font-weight:400;font-size:12px">
            <input type="checkbox" name="permissions[]" value="{{ $key }}" style="width:16px;height:16px">
            {{ $label }}
          </label>
          @endforeach
        </div>
        @endforeach
      </div>
    </form>
  </div>
</div>
@endsection
