@extends('layouts.app')
@section('title', 'چنددفتری — شرکت‌ها')
@section('content')

<div style="background:#eef4fb;border:1px solid #bfdbfe;border-radius:10px;padding:12px 16px;font-size:12.5px;line-height:2.2;margin-bottom:16px">
  🏢 <strong>چنددفتری:</strong> با تعریف شرکت دوم (مثلاً فرادانه)، «دفتر فعال» را از همین صفحه عوض کنید؛
  فاکتورها، صورتجلسات حمل، پرونده‌های تجاری، اسناد تجارت داخلی و نامه‌های بانکیِ جدید به نام دفتر فعال ثبت و فهرست‌ها بر همان اساس فیلتر می‌شوند.
  «شرکت اصلی» همان فن آوران دریا با همه داده‌های قبلی است.
</div>

@if($activeId)
@php $activeCo = $companies->firstWhere('id', $activeId); @endphp
<div class="alert" style="background:#fffbeb;border:1px solid #fcd34d;color:#92400e;margin-bottom:16px">
  📌 دفتر فعال فعلی: <strong>{{ $activeCo->name ?? '?' }}</strong> — اسناد جدید به نام این شرکت ثبت می‌شوند.
</div>
@endif

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">➕ شرکت جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('companybook.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>نام نمایشی *</label><input name="name" placeholder="شرکت فرادانه" required></div>
          <div><label>نام ثبتی کامل</label><input name="legal_name"></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div><label>شناسه ملی</label><input name="national_id" style="direction:ltr;text-align:center"></div>
            <div><label>شماره اقتصادی</label><input name="economic_code" style="direction:ltr;text-align:center"></div>
          </div>
          <button class="btn btn-gold">🏢 تعریف شرکت</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card" style="align-self:flex-start">
    <div class="card-h">🏢 شرکت‌ها ({{ $companies->count() + 1 }})</div>
    <div class="card-b">
      {{-- شرکت اصلی --}}
      <div style="border:1.5px solid var(--accent);border-radius:10px;padding:12px 14px;margin-bottom:10px;background:#fffdf5;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
        <div>
          <strong>{{ \App\Services\Branding::get('company_name') }}</strong>
          <span class="badge b-gold" style="font-size:10px">شرکت اصلی</span>
          <div style="font-size:11px;color:var(--muted)">همه داده‌های قبلی سامانه متعلق به این دفتر است</div>
        </div>
        @if(!$activeId)
          <span class="badge b-blue">✓ دفتر فعال</span>
        @else
          <form method="POST" action="{{ route('companybook.switch') }}">@csrf
            <input type="hidden" name="company_id" value="">
            <button class="btn btn-sm btn-primary">انتخاب به‌عنوان دفتر فعال</button>
          </form>
        @endif
      </div>

      {{-- شرکت‌های تعریف‌شده --}}
      @forelse($companies as $c)
      <div style="border:1px solid var(--border);border-radius:10px;padding:12px 14px;margin-bottom:10px">
        <form method="POST" action="{{ route('companybook.update', $c) }}">
          @csrf @method('PUT')
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px">
            <div><label>نام نمایشی *</label><input name="name" value="{{ $c->name }}" required></div>
            <div><label>نام ثبتی</label><input name="legal_name" value="{{ $c->legal_name }}"></div>
            <div><label>شناسه ملی</label><input name="national_id" value="{{ $c->national_id }}" style="direction:ltr;text-align:center"></div>
            <div><label>شماره اقتصادی</label><input name="economic_code" value="{{ $c->economic_code }}" style="direction:ltr;text-align:center"></div>
          </div>
          <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <label style="display:flex;gap:5px;align-items:center;font-weight:400;margin:0;font-size:12.5px">
              <input type="checkbox" name="active" value="1" @checked($c->active) style="width:16px;height:16px"> فعال
            </label>
            <button class="btn btn-sm btn-primary">💾 ذخیره</button>
            @if($activeId == $c->id)
              <span class="badge b-blue">✓ دفتر فعال</span>
            @endif
          </div>
        </form>
        <div style="display:flex;gap:8px;margin-top:8px">
          @if($activeId != $c->id && $c->active)
          <form method="POST" action="{{ route('companybook.switch') }}">@csrf
            <input type="hidden" name="company_id" value="{{ $c->id }}">
            <button class="btn btn-sm btn-outline">📌 انتخاب به‌عنوان دفتر فعال</button>
          </form>
          @endif
          <form method="POST" action="{{ route('companybook.destroy', $c) }}" onsubmit="return confirm('شرکت «{{ $c->name }}» حذف شود؟ (فقط اگر داده‌ای ندارد)')">
            @csrf @method('DELETE')<button class="btn btn-sm btn-danger">🗑 حذف</button>
          </form>
        </div>
      </div>
      @empty
      <div style="text-align:center;color:var(--muted);padding:20px">شرکت دومی تعریف نشده است.</div>
      @endforelse
    </div>
  </div>
</div>
@endsection
