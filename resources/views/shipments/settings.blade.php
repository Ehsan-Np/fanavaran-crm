@extends('layouts.app')
@section('title', 'تنظیمات اختصاصی صورتجلسه حمل')
@section('content')

<div style="margin-bottom:14px"><a href="{{ route('shipments.index') }}" class="btn btn-sm btn-outline">→ صورتجلسات حمل</a></div>

<div class="card" style="max-width:900px">
  <div class="card-h">⚙️ تنظیمات اختصاصی سربرگ صورتجلسه حمل</div>
  <div class="card-b">
    <div style="background:#eef4fb;border:1px solid #bfdbfe;border-radius:8px;padding:12px;font-size:12.5px;line-height:2;margin-bottom:14px">
      💡 این تنظیمات <strong>مستقل از تنظیمات سراسری پروژه</strong> است و فقط روی چاپ صورتجلسه‌های حمل اثر می‌گذارد.<br>
      اگر فیلدی را <strong>خالی</strong> بگذارید، مقدار آن به‌صورت خودکار از تنظیمات پیش‌فرض پروژه (برندینگ/اطلاعات شرکت) خوانده می‌شود — مقدار پیش‌فرض فعلی زیر هر فیلد نمایش داده شده است.
    </div>
    <form method="POST" action="{{ route('shipments.settings.save') }}">
      @csrf
      <div style="display:grid;gap:12px">
        @php
          $labels = [
            'shipment_company_name'   => 'نام شرکت (سربرگ)',
            'shipment_origin_address' => 'آدرس مبدا (فرستنده)',
            'shipment_factory_phone'  => 'تلفن کارخانه',
            'shipment_factory_fax'    => 'فاکس دفتر کارخانه',
            'shipment_office_phone'   => 'تلفن دفتر',
            'shipment_ceo_phone'      => 'تلفن مدیرعامل',
            'shipment_email'          => 'ایمیل',
            'shipment_website'        => 'وب‌سایت شرکت',
            'shipment_doc_title'      => 'عنوان سند (وسط سربرگ)',
            'shipment_validity_note'  => 'متن اعتبار نسخه الکترونیکی/فیزیکی (زیر عنوان سند)',
            'shipment_terms'          => 'متن تعهدات و شرایط حمل (پایین فرم)',
          ];
        @endphp
        @foreach($labels as $key => $label)
        <div>
          <label>{{ $label }}</label>
          @if(in_array($key, ['shipment_origin_address', 'shipment_terms', 'shipment_validity_note']))
            <textarea name="{{ $key }}" rows="{{ $key === 'shipment_terms' ? 6 : 2 }}">{{ $saved[$key] }}</textarea>
          @else
            <input name="{{ $key }}" value="{{ $saved[$key] }}" @if(str_contains($key, 'phone') || str_contains($key, 'fax') || str_contains($key, 'email') || str_contains($key, 'website')) style="direction:ltr" @endif>
          @endif
          <small style="color:var(--muted);font-size:11px">پیش‌فرض پروژه: {{ \Illuminate\Support\Str::limit($defaults[$key] ?: '— (خالی)', 110) }}</small>
        </div>
        @endforeach
        <button class="btn btn-gold">💾 ذخیره تنظیمات صورتجلسه</button>
      </div>
    </form>
  </div>
</div>

@endsection
