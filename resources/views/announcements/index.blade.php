@extends('layouts.app')
@section('title', '📢 ابلاغیه‌ها')

@section('content')
<h2 style="margin:0 0 14px">📢 ابلاغیه‌های رسمی <small style="color:var(--muted);font-size:13px">با رسید دیجیتال «خواندم و مطلع شدم»</small></h2>

@if(session('ok'))<div class="alert alert-ok">{{ session('ok') }}</div>@endif
@if(session('err'))<div class="alert alert-err">{{ session('err') }}</div>@endif
@if($errors->any())<div class="alert alert-err">{{ $errors->first() }}</div>@endif

<div style="display:grid;grid-template-columns:{{ $canManage ? '1.4fr 1fr' : '1fr' }};gap:14px;align-items:start" class="ann-grid">

  {{-- ═══ ابلاغیه‌های من ═══ --}}
  <div class="card">
    <div class="card-h">📥 ابلاغیه‌های من</div>
    <div class="card-b">
      @forelse($mine as $a)
        @php $confirmed = $a->my_read?->confirmed_at; $needs = $a->require_confirm && !$confirmed; @endphp
        <div style="border:1px solid {{ $needs ? '#e9c46a' : '#e2e8f0' }};background:{{ $needs ? '#fdf9ee' : '#fff' }};border-radius:10px;padding:12px 14px;margin-bottom:8px">
          <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;align-items:center">
            <a href="{{ route('announcements.show', $a) }}" style="font-weight:700">{{ $a->title }}</a>
            <small style="color:var(--muted)">{{ $a->jdate }}</small>
          </div>
          <div style="font-size:12.5px;color:#4a5568;margin-top:4px">{{ \Illuminate\Support\Str::limit(strip_tags($a->body), 120) }}</div>
          <div style="margin-top:8px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            @if($confirmed)
              <span style="color:#1e8449;font-size:12.5px">✅ تایید شد — {{ \Morilog\Jalali\Jalalian::fromDateTime($confirmed)->format('Y/m/d H:i') }}</span>
            @elseif($a->require_confirm)
              <a href="{{ route('announcements.show', $a) }}" class="btn btn-sm btn-gold">📖 مطالعه و تایید «خواندم»</a>
              @if($a->deadline_jdate)<small style="color:#c0392b">مهلت: {{ $a->deadline_jdate }}</small>@endif
            @else
              <span style="color:var(--muted);font-size:12px">جهت اطلاع — نیازی به تایید ندارد</span>
            @endif
          </div>
        </div>
      @empty
        <div style="text-align:center;color:#7f8c9b;padding:24px">ابلاغیه‌ای خطاب به شما صادر نشده است.</div>
      @endforelse
    </div>
  </div>

  @if($canManage)
  <div style="display:flex;flex-direction:column;gap:14px">
    {{-- ═══ صدور ابلاغیه ═══ --}}
    <div class="card">
      <div class="card-h">✍️ صدور ابلاغیه جدید</div>
      <div class="card-b">
        <form method="POST" action="{{ route('announcements.store') }}">
          @csrf
          <label>عنوان *</label>
          <input name="title" class="input" required maxlength="200" placeholder="مثال: آیین‌نامه انضباطی جدید کارخانه" value="{{ old('title') }}">
          <label style="margin-top:8px">متن کامل ابلاغیه *</label>
          <textarea name="body" class="input" rows="5" required>{{ old('body') }}</textarea>
          <label style="margin-top:8px">مخاطبان</label>
          <select name="audience" class="input" id="annAudience" onchange="annAud()">
            <option value="all">همه پرسنل فعال</option>
            <option value="department">یک واحد سازمانی</option>
            <option value="list">فهرست انتخابی</option>
          </select>
          <div id="annDept" style="display:none;margin-top:8px">
            <label>واحد</label>
            <select name="department_id" class="input">
              @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
            </select>
          </div>
          <div id="annList" style="display:none;margin-top:8px;max-height:180px;overflow:auto;border:1px solid #e2e8f0;border-radius:8px;padding:8px">
            @foreach($personnelList as $p)
              <label style="display:block;font-size:12.5px"><input type="checkbox" name="personnel_ids[]" value="{{ $p->id }}"> {{ $p->code }} — {{ $p->first_name }} {{ $p->last_name }}</label>
            @endforeach
          </div>
          <label style="margin-top:8px">مهلت تایید (اختیاری — شمسی)</label>
          <input name="deadline_jdate" class="input" placeholder="1405/07/15" style="direction:ltr;text-align:center">
          <label style="display:flex;gap:6px;align-items:center;margin-top:10px;font-size:13px">
            <input type="checkbox" name="require_confirm" value="1" checked> ✍️ تایید «خواندم و مطلع شدم» الزامی باشد (رسید حقوقی ابلاغ)
          </label>
          <label style="display:flex;gap:6px;align-items:center;margin-top:6px;font-size:13px">
            <input type="checkbox" name="send_bot" value="1"> 🤖 علاوه بر اعلان داخلی، به ربات پیام‌رسان مخاطبان هم ارسال شود
          </label>
          <button class="btn btn-gold" style="width:100%;margin-top:12px">📢 صدور و ابلاغ</button>
        </form>
      </div>
    </div>

    {{-- ═══ همه ابلاغیه‌ها (مدیریت) ═══ --}}
    <div class="card">
      <div class="card-h">🗂 همه ابلاغیه‌ها + وضعیت تایید</div>
      <div class="card-b" style="overflow-x:auto">
        <table class="table">
          <thead><tr><th>عنوان</th><th>تاریخ</th><th>تایید</th><th></th></tr></thead>
          <tbody>
          @forelse($all as $a)
            @php $t = $targetCounts[$a->id] ?? 0; $done = (int) $a->confirmed_count; @endphp
            <tr style="{{ $a->active ? '' : 'opacity:.5' }}">
              <td><a href="{{ route('announcements.show', $a) }}">{{ \Illuminate\Support\Str::limit($a->title, 40) }}</a></td>
              <td>{{ $a->jdate }}</td>
              <td style="text-align:center">
                @if($a->require_confirm)
                  <b style="color:{{ $done >= $t ? '#1e8449' : '#b7791f' }}">{{ $done }}/{{ $t }}</b>
                @else — @endif
              </td>
              <td style="white-space:nowrap">
                @if($a->require_confirm && $done < $t && $a->active)
                <form method="POST" action="{{ route('announcements.remind', $a) }}" style="display:inline">@csrf
                  <button class="btn btn-sm btn-outline" title="یادآوری به تاییدنکرده‌ها">⏰</button>
                </form>
                @endif
                <form method="POST" action="{{ route('announcements.toggle', $a) }}" style="display:inline">@csrf
                  <button class="btn btn-sm btn-outline">{{ $a->active ? '🗃 بایگانی' : '↩️ فعال' }}</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="4" style="text-align:center;color:#7f8c9b">هنوز ابلاغیه‌ای صادر نشده.</td></tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
  @endif
</div>

<style>@media(max-width:900px){.ann-grid{grid-template-columns:1fr!important}}</style>
<script>
function annAud(){
  const v = document.getElementById('annAudience').value;
  document.getElementById('annDept').style.display = v === 'department' ? 'block' : 'none';
  document.getElementById('annList').style.display = v === 'list' ? 'block' : 'none';
}
</script>
@endsection
