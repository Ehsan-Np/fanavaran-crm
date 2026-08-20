@extends('layouts.app')
@section('title', 'فرم نامنویسی بیمه تامین اجتماعی')
@section('content')

<div class="card" style="margin-bottom:14px">
  <div class="card-b" style="font-size:12px;line-height:2.1;background:#eef4fb;border-radius:8px">
    📋 <strong>پرسشنامه اولیه نامنویسی سازمان تامین اجتماعی (فرم شماره یک):</strong>
    برای پرسنل جدیدی که شماره بیمه ندارند، این فرم به‌همراه شناسنامه و کارت ملی در سامانه نامنویسی غیرحضوری کارفرما (eservices.tamin.ir) بارگذاری یا به کارگزاری ارائه می‌شود.
    یک‌بار اطلاعات کارگاه را ثبت کنید؛ سپس برای هر پرسنل با یک کلیک فرم چاپ می‌شود —
    <strong>حالت خام</strong> (بدون عکس/مهر — امضای دستی) یا <strong>حالت دیجیتال</strong> (با عکس ۳×۴ + امضا و اثر انگشت ثبت‌شده + مهر کارگاه — طبق الزام سازمان: فرم باید حاوی امضا و اثر انگشت بیمه‌شده و مهر و امضای کارفرما باشد).
  </div>
</div>

<div class="grid g2" style="grid-template-columns: 430px 1fr">
  {{-- ═══ تنظیمات کارگاه ═══ --}}
  <div class="card" style="align-self:flex-start">
    <div class="card-h">🏭 اطلاعات کارگاه (بخش «ز» فرم — یک‌بار ثبت کنید)</div>
    <div class="card-b">
      <form method="POST" action="{{ route('insurance-enrollment.settings') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:10px">
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>شماره کارگاه (کد ۱۰ رقمی) *</label><input name="ins_workshop_code" value="{{ $settings['ins_workshop_code'] }}" style="direction:ltr;text-align:center" required></div>
            <div style="flex:1"><label>کد شعبه</label><input name="ins_branch_code" value="{{ $settings['ins_branch_code'] }}" style="direction:ltr;text-align:center"></div>
          </div>
          <div><label>نام کارگاه *</label><input name="ins_workshop_name" value="{{ $settings['ins_workshop_name'] }}" required></div>
          <div><label>نام کارفرما *</label><input name="ins_employer_name" value="{{ $settings['ins_employer_name'] }}" required></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>شماره ملی کارفرما</label><input name="ins_employer_national" value="{{ $settings['ins_employer_national'] ?? '' }}" style="direction:ltr;text-align:center"></div>
            <div style="flex:1"><label>شناسه حقوقی کارگاه</label><input name="ins_workshop_legal_id" value="{{ $settings['ins_workshop_legal_id'] ?? '' }}" style="direction:ltr;text-align:center"></div>
          </div>
          <div><label>نام شعبه تامین اجتماعی</label><input name="ins_branch_name" value="{{ $settings['ins_branch_name'] }}" placeholder="شعبه بندرجاسک"></div>
          <div><label>نشانی کارگاه</label><textarea name="ins_workshop_address" rows="2">{{ $settings['ins_workshop_address'] }}</textarea></div>
          <div><label>تلفن کارگاه</label><input name="ins_workshop_phone" value="{{ $settings['ins_workshop_phone'] }}" style="direction:ltr;text-align:center"></div>
          <div>
            <label>🖃 تصویر مهر کارفرما (PNG شفاف — برای حالت چاپ دیجیتال)</label>
            <input type="file" name="stamp" accept=".png,.jpg,.jpeg">
            @if($settings['ins_stamp_path'])
            <div style="margin-top:6px;display:flex;align-items:center;gap:8px">
              <img src="{{ \App\Services\Media::url($settings['ins_stamp_path']) }}" alt="مهر" style="width:70px;height:70px;object-fit:contain;border:1px dashed var(--border);border-radius:6px;background:#fff">
              <span class="badge b-green" style="font-size:10px">✓ مهر بارگذاری شده</span>
            </div>
            @endif
          </div>
          <button class="btn btn-gold">💾 ذخیره اطلاعات کارگاه</button>
        </div>
      </form>
    </div>
  </div>

  {{-- ═══ فهرست پرسنل + چاپ دو حالته ═══ --}}
  <div class="card" style="align-self:flex-start">
    <div class="card-h">👥 چاپ فرم نامنویسی پرسنل
      <form method="GET" style="display:inline-flex;gap:6px;margin-inline-start:auto">
        <input name="search" value="{{ request('search') }}" placeholder="🔍 نام / کد / کد ملی" style="width:170px">
        <button class="btn btn-sm btn-primary">جستجو</button>
      </form>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>کد</th><th>نام و نام خانوادگی</th><th>کد ملی</th><th>ش. بیمه</th><th>آمادگی چاپ دیجیتال</th><th>چاپ فرم</th></tr>
        @forelse($personnel as $p)
        @php
          $ready = $p->photo_path && $p->signature_image && $p->fingerprint_image;
        @endphp
        <tr>
          <td>{{ $p->code }}</td>
          <td><a href="{{ route('personnel.show', $p) }}"><strong>{{ $p->full_name }}</strong></a></td>
          <td style="direction:ltr">{{ $p->national_code }}</td>
          <td>{{ $p->insurance_number ?: '— (نیازمند نامنویسی)' }}</td>
          <td style="font-size:11px">
            {{ $p->photo_path ? '🖼✓' : '🖼✗' }} عکس |
            {{ $p->signature_image ? '✍✓' : '✍✗' }} امضا |
            {{ $p->fingerprint_image ? '👍✓' : '👍✗' }} اثرانگشت
            @if($ready)<span class="badge b-green" style="font-size:9.5px">آماده</span>@endif
          </td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-outline" target="_blank" href="{{ route('insurance-enrollment.print', ['person' => $p->id, 'mode' => 'blank']) }}" title="فرم خام — بدون عکس و مهر (تکمیل و امضای دستی)">🖨 خام</a>
            <a class="btn btn-sm {{ $ready ? 'btn-gold' : 'btn-outline' }}" target="_blank" href="{{ route('insurance-enrollment.print', ['person' => $p->id, 'mode' => 'digital']) }}" title="با عکس ۳×۴، امضا، اثر انگشت و مهر کارگاه">🖨 دیجیتال</a>
          </td>
        </tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:24px">پرسنلی یافت نشد</td></tr>
        @endforelse
      </table>
    </div>
    <div style="padding:10px">{{ $personnel->links() }}</div>
  </div>
</div>
@endsection
