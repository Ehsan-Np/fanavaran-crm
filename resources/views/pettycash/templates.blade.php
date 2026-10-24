@extends('layouts.app')
@section('title', 'الگوهای هزینه تکرارشونده — ' . $fund->name)
@section('content')

{{-- 📋 (v5.46) الگوهای هزینه تکرارشونده: «بنزین هفتگی» — یک کلیک ثبت با دسته/مخاطب از پیش تنظیم --}}

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;font-size:12.5px">
    <span style="font-weight:800;color:var(--navy)">📋 الگوهای هزینه تکرارشونده — {{ $fund->name }}</span>
    <span style="font-size:11.5px;color:var(--muted)">هزینه‌های همیشگی را یک بار تعریف کنید؛ از این پس با «⚡ ثبت» یک‌کلیکی ثبت می‌شوند</span>
    <a class="btn btn-sm btn-outline" style="margin-right:auto" href="{{ route('pettycash.show', $fund) }}">↩ دفتر تنخواه</a>
  </div>
</div>

<div class="grid g2" style="grid-template-columns:360px 1fr;align-items:start">
  {{-- افزودن الگو --}}
  <div class="card">
    <div class="card-h">➕ الگوی جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('pettycash.templates.store', $fund) }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>عنوان الگو *</label><input name="title" placeholder="مثلاً: بنزین هفتگی وانت" required></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>مبلغ پیش‌فرض (ریال)</label><input name="amount" type="number" min="0" placeholder="قابل اصلاح هنگام ثبت" style="direction:ltr;text-align:center"></div>
            <div style="flex:1"><label>دسته</label>
              <select name="category"><option value="">—</option>@foreach($categories as $c)<option>{{ $c }}</option>@endforeach</select>
            </div>
          </div>
          <div><label>مخاطب پیش‌فرض (دریافت‌کننده)</label>
            <select name="contact_id"><option value="">—</option>@foreach($contacts as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
          </div>
          <div><label>توضیح پیش‌فرض</label><input name="description" placeholder="در توضیحات هزینه ثبت می‌شود"></div>
          <button class="btn btn-gold">➕ ساخت الگو</button>
        </div>
      </form>
    </div>
  </div>

  {{-- فهرست الگوها با ثبت یک‌کلیکی و ویرایش درجا --}}
  <div class="card">
    <div class="card-h">📋 الگوها ({{ $templates->count() }}) — مرتب بر اساس پرکاربردترین</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table style="font-size:12px">
        <tr><th>عنوان</th><th>دسته</th><th>مبلغ پیش‌فرض</th><th>مخاطب</th><th>استفاده</th><th>⚡ ثبت سریع</th><th>مدیریت</th></tr>
        @forelse($templates as $t)
        <tr @if(!$t->active) style="opacity:.55" @endif>
          <td style="min-width:150px"><input name="title" value="{{ $t->title }}" form="tplF{{ $t->id }}" required style="font-size:12px;width:100%"></td>
          <td style="min-width:110px">
            <select name="category" form="tplF{{ $t->id }}" style="font-size:11.5px">
              <option value="">—</option>@foreach($categories as $c)<option @selected($t->category === $c)>{{ $c }}</option>@endforeach
            </select>
          </td>
          <td style="min-width:120px"><input name="amount" type="number" min="0" value="{{ (int)$t->amount }}" form="tplF{{ $t->id }}" style="direction:ltr;text-align:center;font-size:11.5px;width:110px"></td>
          <td>{{ $t->contact->name ?? '—' }}</td>
          <td><span class="badge b-blue">{{ $t->use_count }}×</span></td>
          <td style="white-space:nowrap">
            {{-- ⚡ ثبت یک‌کلیکی: مبلغ همان پیش‌فرض یا مقدار واردشده --}}
            <input name="amount" type="number" min="1000" placeholder="{{ (int)$t->amount ?: 'مبلغ' }}" form="useF{{ $t->id }}" style="direction:ltr;text-align:center;font-size:11.5px;width:100px">
            <button class="btn btn-sm btn-gold" form="useF{{ $t->id }}"
                    onclick="return confirm('هزینه «{{ $t->title }}» از الگو ثبت شود؟ (تاریخ امروز — در صف بررسی)')">⚡ ثبت</button>
          </td>
          <td style="white-space:nowrap">
            <label style="display:inline-flex;gap:3px;align-items:center;font-weight:400;font-size:10.5px;margin:0">
              <input type="checkbox" name="active" value="1" @checked($t->active) form="tplF{{ $t->id }}" style="width:14px;height:14px">فعال
            </label>
            <button class="btn btn-sm btn-outline" form="tplF{{ $t->id }}">💾</button>
            <button class="btn btn-sm btn-danger" form="delTplF{{ $t->id }}" onclick="return confirm('حذف الگوی «{{ $t->title }}»؟')">🗑</button>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:26px">الگویی تعریف نشده — هزینه‌های تکراری (بنزین، پیک، پذیرایی...) را الگو کنید</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>

{{-- فرم‌های مستقل (الگوی معتبر form="") --}}
@foreach($templates as $t)
<form id="tplF{{ $t->id }}" method="POST" action="{{ route('pettycash.templates.update', [$fund, $t]) }}">@csrf @method('PUT')
  <input type="hidden" name="description" value="{{ $t->description }}"></form>
<form id="delTplF{{ $t->id }}" method="POST" action="{{ route('pettycash.templates.destroy', [$fund, $t]) }}">@csrf @method('DELETE')</form>
<form id="useF{{ $t->id }}" method="POST" action="{{ route('pettycash.templates.use', [$fund, $t]) }}">@csrf</form>
@endforeach
@endsection
