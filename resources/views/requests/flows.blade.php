@extends('layouts.app')
@section('title', 'گردش‌های تایید — تنظیم زنجیره تاییدکنندگان')
@section('content')

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="font-size:13px;line-height:2">
    💡 برای هر نوع درخواست، زنجیره تایید <strong>جداگانه</strong> تعریف کنید — مثلاً: ۱) سرپرست گروه ← ۲) مسئول نیروی انسانی ← ۳) مدیرعامل.
    درخواست به ترتیب مراحل جلو می‌رود؛ هر تاییدکننده پیامک اطلاع‌رسانی دریافت می‌کند و در صورت رد در هر مرحله، فرایند متوقف و به درخواست‌دهنده اطلاع داده می‌شود.
    برای مساعده و وام می‌توانید «ارجاع خودکار به حسابداری» را فعال کنید تا پس از تایید نهایی، در صف واریز حسابداری قرار گیرد.
  </div>
</div>

<div class="grid g3">
  @foreach(['leave' => '🏖 درخواست مرخصی', 'advance' => '💵 درخواست مساعده', 'loan' => '🏦 درخواست وام'] as $type => $label)
  @php $flow = $flows[$type]; @endphp
  <div class="card">
    <div class="card-h">{{ $label }}
      @if($flow && $flow->steps->count())<span class="badge b-green">{{ $flow->steps->count() }} مرحله فعال</span>
      @else<span class="badge b-red">تنظیم نشده</span>@endif
    </div>
    <div class="card-b">
      <form method="POST" action="{{ route('requests.flows.save') }}">
        @csrf
        <input type="hidden" name="request_type" value="{{ $type }}">
        <div id="steps-{{ $type }}">
          @php $steps = $flow ? $flow->steps : collect(); @endphp
          @forelse($steps as $i => $step)
          <div style="display:flex;gap:6px;margin-bottom:8px;align-items:center" class="steprow">
            <span style="background:var(--navy);color:#fff;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:12px;flex-shrink:0">{{ $i+1 }}</span>
            <input name="steps[{{ $i }}][title]" value="{{ $step->title }}" placeholder="عنوان مرحله" style="flex:1" required>
            <select name="steps[{{ $i }}][approver_id]" style="flex:1" required>
              @foreach($personnel as $p)<option value="{{ $p->id }}" @selected($step->approver_id == $p->id)>{{ $p->full_name }}</option>@endforeach
            </select>
            {{-- 🌳 (v5.54) سرپرست پویا از چارت --}}
            <label style="display:flex;gap:4px;align-items:center;font-size:11px;white-space:nowrap;margin:0;font-weight:400" title="تاییدکننده = سرپرست مستقیم درخواست‌دهنده از چارت سازمانی؛ شخص انتخابی فقط جایگزین (وقتی سرپرست تعریف نشده) است">
              <input type="checkbox" name="steps[{{ $i }}][dynamic_supervisor]" value="1" @checked(!empty($step->dynamic_supervisor)) style="width:14px;height:14px">🌳 سرپرست چارت
            </label>
            <button type="button" class="btn btn-sm btn-danger" onclick="this.closest('.steprow').remove()">✕</button>
          </div>
          @empty
          <div style="display:flex;gap:6px;margin-bottom:8px;align-items:center" class="steprow">
            <span style="background:var(--navy);color:#fff;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:12px;flex-shrink:0">1</span>
            <input name="steps[0][title]" placeholder="مثلاً: سرپرست گروه" style="flex:1" required>
            <select name="steps[0][approver_id]" style="flex:1" required>
              @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endforeach
            </select>
            <button type="button" class="btn btn-sm btn-danger" onclick="this.closest('.steprow').remove()">✕</button>
          </div>
          @endforelse
        </div>
        <button type="button" class="btn btn-sm btn-outline" onclick="addStep('{{ $type }}')">+ افزودن مرحله</button>
        @if($type !== 'leave')
        <label style="display:flex;gap:8px;align-items:center;margin:12px 0;font-weight:400;cursor:pointer;background:#f8fafc;padding:8px;border-radius:6px">
          <input type="checkbox" name="auto_refer_finance" value="1" @checked($flow?->auto_refer_finance ?? true) style="width:auto">
          پس از تایید نهایی، خودکار به صف واریز حسابداری ارجاع شود
        </label>
        @endif
        <button class="btn btn-gold" style="width:100%;margin-top:8px">ذخیره زنجیره {{ $label }}</button>
      </form>
    </div>
  </div>
  @endforeach
</div>

<template id="personnelOptions">
  @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endforeach
</template>

<script>
function addStep(type) {
  const box = document.getElementById('steps-' + type);
  const idx = Date.now();
  const n = box.querySelectorAll('.steprow').length + 1;
  const div = document.createElement('div');
  div.className = 'steprow';
  div.style.cssText = 'display:flex;gap:6px;margin-bottom:8px;align-items:center';
  div.innerHTML = `
    <span style="background:var(--navy);color:#fff;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:12px;flex-shrink:0">${n}</span>
    <input name="steps[${idx}][title]" placeholder="عنوان مرحله" style="flex:1" required>
    <select name="steps[${idx}][approver_id]" style="flex:1" required>${document.getElementById('personnelOptions').innerHTML}</select>
    <button type="button" class="btn btn-sm btn-danger" onclick="this.closest('.steprow').remove()">✕</button>`;
  box.appendChild(div);
}
</script>
@endsection
