@extends('layouts.app')
@section('title', 'قالب‌های آماده نامه')
@section('content')

<div style="margin-bottom:14px">
  <a href="{{ route('correspondence.index') }}" class="btn btn-sm btn-outline">→ بازگشت به کارتابل</a>
</div>

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">📋 قالب جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('correspondence.templates.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>عنوان قالب *</label><input name="title" required placeholder="درخواست مرخصی روزانه / گزارش روزانه تولید / ..."></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>حوزه *</label>
              <select name="scope" required>
                <option value="internal">نامه داخلی (کارتابل)</option>
                <option value="official">نامه رسمی (سربرگ‌دار)</option>
              </select>
            </div>
            <div style="flex:1"><label>نوع *</label>
              <select name="category" required>
                <option value="request">درخواست</option>
                <option value="report">گزارش</option>
                <option value="coordination">هماهنگی</option>
                <option value="other">سایر</option>
              </select>
            </div>
          </div>
          <div><label>موضوع پیش‌فرض</label><input name="subject" placeholder="درخواست مرخصی مورخ ..."></div>
          <div><label>متن قالب *</label><textarea name="body" rows="8" required placeholder="با سلام و احترام؛&#10;اینجانب .......... به کد پرسنلی .......... تقاضای ..."></textarea></div>
          <button class="btn btn-gold">ثبت قالب</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">قالب‌های موجود <span class="badge b-gold">{{ $templates->count() }}</span></div>
    <div class="card-b" style="padding:0">
      @forelse($templates as $tpl)
      <details style="border-bottom:1px solid var(--border)">
        <summary style="padding:12px 16px;cursor:pointer;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
          <strong>{{ $tpl->title }}</strong>
          <span class="badge {{ $tpl->scope=='internal'?'b-blue':'b-gold' }}">{{ $tpl->scope=='internal'?'داخلی':'رسمی' }}</span>
          @unless($tpl->active)<span class="badge b-red">غیرفعال</span>@endunless
        </summary>
        <div style="padding:0 16px 14px">
          <form method="POST" action="{{ route('correspondence.templates.update', $tpl) }}">
            @csrf @method('PUT')
            <div style="display:grid;gap:8px">
              <div style="display:flex;gap:8px;flex-wrap:wrap">
                <div style="flex:2;min-width:150px"><label>عنوان</label><input name="title" value="{{ $tpl->title }}" required></div>
                <div style="flex:1;min-width:110px"><label>حوزه</label>
                  <select name="scope"><option value="internal" @selected($tpl->scope=='internal')>داخلی</option><option value="official" @selected($tpl->scope=='official')>رسمی</option></select>
                </div>
                <div style="flex:1;min-width:110px"><label>نوع</label>
                  <select name="category">
                    @foreach(['request'=>'درخواست','report'=>'گزارش','coordination'=>'هماهنگی','other'=>'سایر'] as $cv=>$cl)
                      <option value="{{ $cv }}" @selected($tpl->category==$cv)>{{ $cl }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
              <div><label>موضوع پیش‌فرض</label><input name="subject" value="{{ $tpl->subject }}"></div>
              <div><label>متن</label><textarea name="body" rows="6" required>{{ $tpl->body }}</textarea></div>
              <div style="display:flex;gap:8px;align-items:center">
                <label style="display:flex;align-items:center;gap:6px;margin:0"><input type="checkbox" name="active" value="1" @checked($tpl->active) style="width:auto"> فعال</label>
                <button class="btn btn-sm btn-primary">💾 ذخیره</button>
              </div>
            </div>
          </form>
          <form method="POST" action="{{ route('correspondence.templates.destroy', $tpl) }}" style="margin-top:6px" onsubmit="return confirm('قالب حذف شود؟')">@csrf @method('DELETE')
            <button class="btn btn-sm btn-danger">🗑 حذف</button>
          </form>
        </div>
      </details>
      @empty
      <div style="padding:30px;text-align:center;color:var(--muted)">هنوز قالبی ثبت نشده — از فرم کنار، قالب‌های پرکاربرد (درخواست مرخصی، گزارش روزانه...) را بسازید.</div>
      @endforelse
    </div>
  </div>
</div>

@endsection
