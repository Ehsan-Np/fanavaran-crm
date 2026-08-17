{{-- فرم مشترک ثبت رزومه — استفاده در نمای عمومی (apply-public) و پنل داخلی (apply)
     متغیرها: $position + $isPublic --}}

@if($position->description)<p style="font-size:13px;color:#64748b;margin-bottom:8px">{{ $position->description }}</p>@endif

@if($errors->any())
<div class="alert" style="padding:11px 14px;border-radius:8px;margin-bottom:12px;font-size:13px;background:#fde8e8;color:#c53030">
  {{ $errors->first() }}
</div>
@endif

<form method="POST" action="{{ $isPublic ? route('jobs.public.store', $position) : route('recruitment.apply.store', $position) }}" enctype="multipart/form-data">
  @csrf
  <div class="sec" style="{{ $isPublic ? '' : 'margin-top:0;padding:8px 12px;background:#f0f6ff;border-radius:8px;color:#1e3a5f;font-weight:800;font-size:13px' }}">مشخصات پایه</div>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
    <div><label>نام *</label><input name="first_name" value="{{ old('first_name') }}" required></div>
    <div><label>نام خانوادگی *</label><input name="last_name" value="{{ old('last_name') }}" required></div>
    <div><label>شماره موبایل *</label><input name="phone" value="{{ old('phone') }}" required style="direction:ltr;text-align:center" placeholder="0917..."></div>
    <div><label>کد ملی</label><input name="national_code" value="{{ old('national_code') }}" style="direction:ltr;text-align:center" maxlength="10"></div>
  </div>
  <div><label>شهر محل سکونت</label><input name="city" value="{{ old('city') }}"></div>

  @php($lastSection = null)
  @foreach($position->form_schema ?? [] as $f)
    @if(($f['section'] ?? '') !== '' && $f['section'] !== $lastSection)
      <div class="sec" style="{{ $isPublic ? '' : 'margin-top:16px;padding:8px 12px;background:#f0f6ff;border-radius:8px;color:#1e3a5f;font-weight:800;font-size:13px' }}">{{ $f['section'] }}</div>
      @php($lastSection = $f['section'])
    @endif

    <label>{{ $f['label'] }} {{ !empty($f['required']) ? '*' : '' }}</label>
    @switch($f['type'])
      @case('textarea')
        <textarea name="f_{{ $f['key'] }}" rows="3" placeholder="{{ $f['placeholder'] }}" @required(!empty($f['required']))>{{ old('f_'.$f['key']) }}</textarea>
        @break
      @case('number')
        <input type="number" name="f_{{ $f['key'] }}" value="{{ old('f_'.$f['key']) }}" placeholder="{{ $f['placeholder'] }}" @required(!empty($f['required']))>
        @break
      @case('select')
        <select name="f_{{ $f['key'] }}" @required(!empty($f['required']))>
          <option value="">انتخاب کنید...</option>
          @foreach($f['options'] ?? [] as $opt)<option value="{{ $opt }}" @selected(old('f_'.$f['key'])==$opt)>{{ $opt }}</option>@endforeach
        </select>
        @break
      @case('radio')
        <div class="radio-row" style="{{ $isPublic ? '' : 'display:flex;gap:14px;flex-wrap:wrap;padding:8px;background:#f8fafc;border-radius:6px' }}">
          @foreach($f['options'] ?? [] as $opt)
            <label style="{{ $isPublic ? '' : 'display:inline-flex;gap:5px;align-items:center;margin:0;font-weight:400' }}"><input type="radio" name="f_{{ $f['key'] }}" value="{{ $opt }}" @checked(old('f_'.$f['key'])==$opt) style="width:auto" @required(!empty($f['required']))> {{ $opt }}</label>
          @endforeach
        </div>
        @break
      @case('checkbox')
        <div class="check-row" style="{{ $isPublic ? '' : 'display:flex;gap:14px;flex-wrap:wrap;padding:8px;background:#f8fafc;border-radius:6px' }}">
          @foreach($f['options'] ?? [] as $opt)
            <label style="{{ $isPublic ? '' : 'display:inline-flex;gap:5px;align-items:center;margin:0;font-weight:400' }}"><input type="checkbox" name="f_{{ $f['key'] }}[]" value="{{ $opt }}" @checked(in_array($opt, (array)old('f_'.$f['key'], []))) style="width:auto"> {{ $opt }}</label>
          @endforeach
        </div>
        @break
      @case('date_jalali')
        <input name="f_{{ $f['key'] }}" value="{{ old('f_'.$f['key']) }}" placeholder="{{ $f['placeholder'] ?: '1370/01/01' }}" style="direction:ltr;text-align:center" @required(!empty($f['required']))>
        @break
      @case('mobile')
        <input name="f_{{ $f['key'] }}" value="{{ old('f_'.$f['key']) }}" style="direction:ltr;text-align:center" placeholder="0917..." @required(!empty($f['required']))>
        @break
      @case('national_code')
        <input name="f_{{ $f['key'] }}" value="{{ old('f_'.$f['key']) }}" style="direction:ltr;text-align:center" maxlength="10" @required(!empty($f['required']))>
        @break
      @case('file')
        <input type="file" name="f_{{ $f['key'] }}" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" @required(!empty($f['required']))>
        @break
      @case('rating')
        <select name="f_{{ $f['key'] }}" @required(!empty($f['required']))>
          <option value="">انتخاب کنید...</option>
          @for($i=1;$i<=5;$i++)<option value="{{ $i }}" @selected(old('f_'.$f['key'])==$i)>{{ str_repeat('⭐', $i) }} ({{ $i }} از ۵)</option>@endfor
        </select>
        @break
      @default
        <input name="f_{{ $f['key'] }}" value="{{ old('f_'.$f['key']) }}" placeholder="{{ $f['placeholder'] }}" @required(!empty($f['required']))>
    @endswitch
  @endforeach

  <button class="btn {{ $isPublic ? '' : 'btn-gold' }}" style="{{ $isPublic ? '' : 'margin-top:16px' }}">📤 ثبت رزومه</button>
</form>
