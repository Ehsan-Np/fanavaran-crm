@extends('layouts.app')
@section('title', $person->exists ? 'ویرایش پرسنل: ' . $person->full_name : 'ثبت پرسنل جدید')
@section('content')

<form method="POST" action="{{ $person->exists ? route('personnel.update', $person) : route('personnel.store') }}">
  @csrf
  @if($person->exists) @method('PUT') @endif

  <div class="card">
    <div class="card-h">اطلاعات شناسنامه‌ای (مطابق شناسنامه ایرانی)</div>
    <div class="card-b frm">
      <div><label>کد پرسنلی *</label><input name="code" value="{{ old('code', $person->code) }}" required></div>
      <div><label>نام *</label><input name="first_name" value="{{ old('first_name', $person->first_name) }}" required></div>
      <div><label>نام خانوادگی *</label><input name="last_name" value="{{ old('last_name', $person->last_name) }}" required></div>
      <div><label>نام پدر</label><input name="father_name" value="{{ old('father_name', $person->father_name) }}"></div>
      <div><label>کد ملی *</label><input name="national_code" value="{{ old('national_code', $person->national_code) }}" maxlength="10" required></div>
      <div><label>شماره شناسنامه</label><input name="id_number" value="{{ old('id_number', $person->id_number) }}"></div>
      <div><label>سریال شناسنامه</label><input name="id_serial" value="{{ old('id_serial', $person->id_serial) }}"></div>
      <div><label>سریال کارت ملی</label><input name="national_card_serial" value="{{ old('national_card_serial', $person->national_card_serial) }}"></div>
      <div><label>تاریخ تولد (شمسی)</label><input name="birth_date_j" value="{{ old('birth_date_j', $person->jdate('birth_date')) }}" placeholder="1370/01/01"></div>
      <div><label>محل تولد</label><input name="birth_place" value="{{ old('birth_place', $person->birth_place) }}"></div>
      <div><label>محل صدور</label><input name="issue_place" value="{{ old('issue_place', $person->issue_place) }}"></div>
      <div><label>جنسیت *</label>
        <select name="gender"><option value="male" @selected(old('gender', $person->gender)=='male')>مرد</option><option value="female" @selected(old('gender', $person->gender)=='female')>زن</option></select>
      </div>
      <div><label>تحصیلات</label><input name="education" value="{{ old('education', $person->education) }}"></div>
      <div><label>وضعیت نظام وظیفه</label><input name="military_status" value="{{ old('military_status', $person->military_status) }}"></div>
      <div style="grid-column:1/-1;border:1.5px solid #f59e0b;border-radius:8px;padding:10px 12px;background:#fffbeb">
        <label style="display:flex;gap:8px;align-items:center;font-weight:700;margin-bottom:6px">
          <input type="checkbox" name="hard_job" value="1" style="width:18px;height:18px" @checked(old('hard_job', $person->hard_job))>
          ⚒ شغل سخت و زیان‌آور (ماده ۷۶ ق.تامین اجتماعی)
        </label>
        <input name="hard_job_note" value="{{ old('hard_job_note', $person->hard_job_note) }}" placeholder="شماره و تاریخ رای کمیته استانی مشاغل سخت (مثال: رای ۱۲۳۴ مورخ ۱۴۰۴/۰۳/۱۵)">
        <div style="font-size:11px;color:#92400e;margin-top:4px">اثر قانونی: ۴٪ حق بیمه مازاد به عهده کارفرما + بازنشستگی با ۲۰ سال سابقه متوالی (۲۵ سال متناوب) — در لیست بیمه با ردیف نارنجی مشخص می‌شود.</div>
      </div>
      <div><label>بومی / غیربومی</label>
        <select name="is_local"><option value="1" @selected(old('is_local', $person->is_local ?? true))>بومی</option><option value="0" @selected(!old('is_local', $person->is_local ?? true))>غیربومی</option></select>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">وضعیت تاهل و خانواده</div>
    <div class="card-b">
      <div class="frm">
        <div>
          <label>وضعیت تاهل *</label>
          <select name="marital_status" id="marital" onchange="toggleFamily()">
            @foreach(['single'=>'مجرد','married'=>'متاهل','divorced'=>'جدا شده','widowed'=>'همسر فوت شده'] as $k=>$v)
              <option value="{{ $k }}" @selected(old('marital_status', $person->marital_status)==$k)>{{ $v }}</option>
            @endforeach
          </select>
        </div>
        <div id="marriageDateBox"><label>تاریخ ازدواج (شمسی)</label><input name="marriage_date_j" value="{{ old('marriage_date_j', $person->jdate('marriage_date')) }}" placeholder="1395/06/01"></div>
        <div id="noChildBox" style="display:flex;align-items:flex-end;gap:8px">
          <label style="display:flex;align-items:center;gap:8px;margin:0;cursor:pointer">
            <input type="checkbox" name="has_no_children" value="1" style="width:auto" @checked(old('has_no_children', $person->has_no_children)) onchange="toggleFamily()" id="noChild"> فرزند ندارد
          </label>
        </div>
        {{-- سوال ویژه جدا شده / همسر فوت شده: فرزند تحت تکفل --}}
        <div id="dependentChildrenBox" style="display:none">
          <label>آیا دارای فرزند تحت تکفل می‌باشد؟ *</label>
          <select name="has_dependent_children" id="hasDepChildren" onchange="toggleFamily()">
            <option value="">— انتخاب کنید —</option>
            <option value="1" @selected(old('has_dependent_children', $person->has_dependent_children === null ? '' : ($person->has_dependent_children ? '1' : '0'))==='1')>بله — سرپرست فرزند است</option>
            <option value="0" @selected(old('has_dependent_children', $person->has_dependent_children === null ? '' : ($person->has_dependent_children ? '1' : '0'))==='0')>خیر — فرزند تحت تکفل ندارد</option>
          </select>
        </div>
      </div>
      <div id="depChildrenHint" style="display:none;margin-top:10px;padding:10px 14px;background:#fff8e6;border-right:4px solid var(--accent);border-radius:6px;font-size:12.5px;line-height:1.9">
        💡 با انتخاب «بله»، بخش اطلاعات فرزندان در پایین فعال می‌شود. فرزندان تحت تکفلِ سرپرست (جدا شده / همسر فوت شده) در محاسبه <strong>حق اولاد</strong> فیش حقوقی نیز لحاظ می‌شوند.
      </div>

      <div id="familyBox" style="margin-top:16px">
        <div id="spouseSection">
        <h4 style="color:var(--navy);margin-bottom:10px">اطلاعات همسر</h4>
        <div class="frm">
          <div><label>نام و نام خانوادگی همسر</label><input name="spouse_name" value="{{ old('spouse_name', optional($person->dependents->firstWhere('relation','spouse'))->full_name) }}"></div>
          <div><label>کد ملی همسر</label><input name="spouse_national_code" value="{{ old('spouse_national_code', optional($person->dependents->firstWhere('relation','spouse'))->national_code) }}" maxlength="10"></div>
          <div><label>تاریخ تولد همسر (شمسی)</label><input name="spouse_birth_date_j" value="{{ old('spouse_birth_date_j', optional($person->dependents->firstWhere('relation','spouse'))->birth_date ? \Morilog\Jalali\Jalalian::fromDateTime($person->dependents->firstWhere('relation','spouse')->birth_date)->format('Y/m/d') : '') }}" placeholder="1372/03/10"></div>
        </div>
        </div>

        <h4 style="color:var(--navy);margin:18px 0 10px" id="childrenTitle">اطلاعات فرزندان <span id="childrenTitleSuffix" style="font-size:12px;color:var(--muted);font-weight:400"></span></h4>
        <div id="childrenBox">
          @php $kids = $person->exists ? $person->dependents->where('relation','child')->values() : collect(); @endphp
          @foreach($kids as $i => $kid)
          <div class="frm child-row" style="margin-bottom:10px;padding:12px;background:#f8fafc;border-radius:6px">
            <div><label>نام و نام خانوادگی فرزند</label><input name="children[{{ $i }}][full_name]" value="{{ $kid->full_name }}"></div>
            <div><label>کد ملی</label><input name="children[{{ $i }}][national_code]" value="{{ $kid->national_code }}" maxlength="10"></div>
            <div><label>تاریخ تولد (شمسی)</label><input name="children[{{ $i }}][birth_date_j]" value="{{ $kid->birth_date ? \Morilog\Jalali\Jalalian::fromDateTime($kid->birth_date)->format('Y/m/d') : '' }}"></div>
            <div><label>جنسیت</label><select name="children[{{ $i }}][gender]" onchange="toggleGirlFields(this)"><option value="male" @selected($kid->gender=='male')>پسر</option><option value="female" @selected($kid->gender=='female')>دختر</option></select></div>
            <div class="girl-only" style="{{ $kid->gender === 'female' ? '' : 'display:none' }}"><label>وضعیت تاهل (فرزند دختر)</label>
              <select name="children[{{ $i }}][marital_status]">
                <option value="single" @selected($kid->marital_status !== 'married')>مجرد — مشمول حق اولاد</option>
                <option value="married" @selected($kid->marital_status === 'married')>ازدواج کرده — قطع حق اولاد</option>
              </select>
            </div>
            <div class="girl-only" style="{{ $kid->gender === 'female' ? '' : 'display:none' }}"><label>تاریخ ازدواج (شمسی — در صورت ازدواج)</label><input name="children[{{ $i }}][marriage_date_j]" value="{{ $kid->marriage_date_j }}" placeholder="1404/06/01"></div>
            <div class="girl-only" style="{{ $kid->gender === 'female' ? '' : 'display:none' }}"><label>آخرین ارائه شناسنامه برای بررسی (شمسی)</label><input name="children[{{ $i }}][last_id_check_j]" value="{{ $kid->last_id_check_j }}" placeholder="1405/01/15"></div>
            <div style="display:flex;gap:16px;align-items:center;padding-top:20px">
              <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="children[{{ $i }}][is_student]" value="1" style="width:16px;height:16px" @checked($kid->is_student)> منحصراً مشغول به تحصیل (برای ۱۸ سال به بالا)</label>
              <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="children[{{ $i }}][is_disabled]" value="1" style="width:16px;height:16px" @checked($kid->is_disabled)> ازکارافتاده — گواهی کمیسیون ماده ۹۱</label>
            </div>
          </div>
          @endforeach
        </div>
        <button type="button" class="btn btn-outline btn-sm" onclick="addChild()" id="addChildBtn">+ افزودن فرزند</button>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">اطلاعات تماس، بانکی و استخدام</div>
    <div class="card-b frm">
      <div><label>موبایل</label><input name="phone" value="{{ old('phone', $person->phone) }}" placeholder="0917..."></div>
      <div><label>تلفن اضطراری</label><input name="emergency_phone" value="{{ old('emergency_phone', $person->emergency_phone) }}"></div>
      <div><label>شماره بیمه تامین اجتماعی</label><input name="insurance_number" value="{{ old('insurance_number', $person->insurance_number) }}"></div>
      <div><label>نام بانک</label><input name="bank_name" value="{{ old('bank_name', $person->bank_name) }}"></div>
      <div><label>شماره حساب</label><input name="bank_account" value="{{ old('bank_account', $person->bank_account) }}"></div>
      <div><label>شماره شبا</label><input name="iban" value="{{ old('iban', $person->iban) }}" placeholder="IR..."></div>
      <div><label>تاریخ استخدام (شمسی)</label><input name="hire_date_j" value="{{ old('hire_date_j', $person->jdate('hire_date')) }}" placeholder="1400/01/15"></div>
      <div><label>واحد سازمانی</label>
        <select name="department_id"><option value="">— انتخاب —</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id', $person->department_id)==$d->id)>{{ $d->name }}</option>@endforeach</select>
      </div>
      <div><label>عنوان شغلی</label>
        <select name="job_title_id"><option value="">— انتخاب —</option>@foreach($jobTitles as $j)<option value="{{ $j->id }}" @selected(old('job_title_id', $person->job_title_id)==$j->id)>{{ $j->name }}{{ $j->parent ? ' (زیرمجموعه ' . $j->parent->name . ')' : '' }}</option>@endforeach</select>
      </div>
      <div><label>دستمزد روزانه (ریال)</label><input name="base_daily_wage" type="number" value="{{ old('base_daily_wage', $person->base_daily_wage) }}"></div>
      <div><label>پایه سنوات روزانه (ریال)</label><input name="seniority_daily" type="number" value="{{ old('seniority_daily', $person->seniority_daily) }}"></div>
      <div><label>حق جذب ماهانه (ریال)</label><input name="attraction_allowance" type="number" value="{{ old('attraction_allowance', $person->attraction_allowance) }}"></div>
      <div class="full"><label>آدرس</label><textarea name="address" rows="2">{{ old('address', $person->address) }}</textarea></div>
      <div class="full"><label>توضیحات</label><textarea name="notes" rows="2">{{ old('notes', $person->notes) }}</textarea></div>
      <div><label>وضعیت</label>
        <select name="status"><option value="active" @selected(old('status', $person->status)=='active')>فعال</option><option value="inactive" @selected(old('status', $person->status)=='inactive')>غیرفعال</option></select>
      </div>
    </div>
  </div>

  {{-- ═══ (v5.26) اطلاعات فرم رسمی نامنویسی متمرکز تامین اجتماعی ═══ --}}
  <div class="card">
    <div class="card-h">🪪 اطلاعات نامنویسی بیمه تامین اجتماعی (پرسشنامه شناسائی و نامنویسی متمرکز — پیوست شماره یک)
      <span class="badge b-gold" style="font-size:10.5px">این بخش در اولین ثبت‌نام کامل شود — فرم رسمی خودکار تولید می‌شود</span>
    </div>
    <div class="card-b frm">
      <div><label>دین</label>
        <select name="religion">
          @foreach(['اسلام','مسیحی','کلیمی','زرتشتی','سایر'] as $rl)<option value="{{ $rl }}" @selected(old('religion', $person->religion ?: 'اسلام')==$rl)>{{ $rl }}</option>@endforeach
        </select>
      </div>
      <div><label>مذهب</label>
        <select name="religion_branch">
          <option value="">—</option>
          @foreach(['شیعه','سنی','سایر'] as $rb)<option value="{{ $rb }}" @selected(old('religion_branch', $person->religion_branch)==$rb)>{{ $rb }}</option>@endforeach
        </select>
      </div>
      <div><label>گروه خونی</label>
        <select name="blood_type">
          <option value="">—</option>
          @foreach(['O+','O-','A+','A-','B+','B-','AB+','AB-'] as $bt)<option value="{{ $bt }}" @selected(old('blood_type', $person->blood_type)==$bt)>{{ $bt }}</option>@endforeach
        </select>
      </div>
      <div><label>بخش صدور شناسنامه</label><input name="issue_district" value="{{ old('issue_district', $person->issue_district) }}"></div>
      <div><label>کشور محل تولد</label><input name="birth_country" value="{{ old('birth_country', $person->birth_country ?: 'ایران') }}"></div>
      <div><label>سال اخذ مدرک تحصیلی</label><input name="education_year" value="{{ old('education_year', $person->education_year) }}" placeholder="1398" style="direction:ltr;text-align:center"></div>
      <div><label>رشته تحصیلی</label><input name="education_field" value="{{ old('education_field', $person->education_field) }}"></div>
      <div><label>استان محل سکونت</label><input name="province" value="{{ old('province', $person->province) }}" placeholder="هرمزگان"></div>
      <div><label>شهر محل سکونت</label><input name="city" value="{{ old('city', $person->city) }}" placeholder="بندرجاسک"></div>
      <div><label>کد پستی ۱۰ رقمی</label><input name="postal_code" value="{{ old('postal_code', $person->postal_code) }}" maxlength="10" style="direction:ltr;text-align:center"></div>
      <div><label>تاریخ شروع سکونت (شمسی)</label><input name="residence_since" value="{{ old('residence_since', $person->residence_since) }}" placeholder="1395/01/01" style="direction:ltr;text-align:center"></div>
      <div><label>کد شهر</label><input name="city_code" value="{{ old('city_code', $person->city_code) }}" placeholder="076" style="direction:ltr;text-align:center"></div>
      <div><label>تلفن ثابت</label><input name="landline" value="{{ old('landline', $person->landline) }}" style="direction:ltr;text-align:center"></div>
      <div><label>نشانی الکترونیکی (ایمیل)</label><input name="email" type="email" value="{{ old('email', $person->email) }}" style="direction:ltr"></div>
      <div><label>نوع حساب بانکی</label>
        <select name="bank_account_type">
          <option value="">—</option>
          @foreach(['قرض‌الحسنه پس‌انداز','قرض‌الحسنه جاری','سپرده کوتاه‌مدت','سپرده بلندمدت'] as $at)<option value="{{ $at }}" @selected(old('bank_account_type', $person->bank_account_type)==$at)>{{ $at }}</option>@endforeach
        </select>
      </div>
      <div><label>تاریخ افتتاح حساب (شمسی)</label><input name="bank_open_jdate" value="{{ old('bank_open_jdate', $person->bank_open_jdate) }}" placeholder="1400/01/01" style="direction:ltr;text-align:center"></div>
      <div><label>نام شعبه بانک</label><input name="bank_branch_name" value="{{ old('bank_branch_name', $person->bank_branch_name) }}"></div>
      <div><label>کد شعبه بانک</label><input name="bank_branch_code" value="{{ old('bank_branch_code', $person->bank_branch_code) }}" style="direction:ltr;text-align:center"></div>
      <div><label>نوع بیماری خاص</label>
        <select name="special_disease">
          <option value="none" @selected(old('special_disease', $person->special_disease ?: 'none')=='none')>ندارد</option>
          <option value="thalassemia" @selected(old('special_disease', $person->special_disease)=='thalassemia')>تالاسمی</option>
          <option value="hemophilia" @selected(old('special_disease', $person->special_disease)=='hemophilia')>هموفیلی</option>
          <option value="renal" @selected(old('special_disease', $person->special_disease)=='renal')>کلیوی</option>
        </select>
      </div>
      <div><label>تاریخ شروع بیماری خاص (شمسی)</label><input name="special_disease_since" value="{{ old('special_disease_since', $person->special_disease_since) }}" style="direction:ltr;text-align:center"></div>
      <div>
        <label>معاینات قبل از استخدام (تاییدیه کارفرما)</label>
        <input type="hidden" name="pre_employment_exam_set" value="1">
        <select name="pre_employment_exam">
          <option value="1" @selected(old('pre_employment_exam', $person->pre_employment_exam) == 1)>دارد</option>
          <option value="0" @selected(old('pre_employment_exam', $person->pre_employment_exam) !== null && old('pre_employment_exam', $person->pre_employment_exam) == 0)>ندارد</option>
        </select>
      </div>

      {{-- آشنایان مخاطب (۲ نفر — الزام فرم رسمی) --}}
      @php
        $c1 = old('contact1', $person->contact1_json ? json_decode($person->contact1_json, true) : []);
        $c2 = old('contact2', $person->contact2_json ? json_decode($person->contact2_json, true) : []);
      @endphp
      <div class="full" style="border-top:1px dashed var(--border);padding-top:10px">
        <label style="font-weight:800;color:var(--navy)">👥 اطلاعات آشنایان مخاطب (دو نفر — الزام فرم نامنویسی)</label>
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-top:6px">
          <input name="contact1[name]" value="{{ $c1['name'] ?? '' }}" placeholder="آشنای اول — نام">
          <input name="contact1[family]" value="{{ $c1['family'] ?? '' }}" placeholder="نام خانوادگی">
          <input name="contact1[national]" value="{{ $c1['national'] ?? '' }}" placeholder="شماره ملی" style="direction:ltr;text-align:center">
          <input name="contact1[mobile]" value="{{ $c1['mobile'] ?? '' }}" placeholder="تلفن همراه" style="direction:ltr;text-align:center">
          <input name="contact1[phone]" value="{{ $c1['phone'] ?? '' }}" placeholder="تلفن ثابت" style="direction:ltr;text-align:center">
          <input name="contact1[ins_no]" value="{{ $c1['ins_no'] ?? '' }}" placeholder="شماره بیمه (اختیاری)" style="direction:ltr;text-align:center">
          <input name="contact1[address]" value="{{ $c1['address'] ?? '' }}" placeholder="نشانی" style="grid-column:span 2">
        </div>
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-top:8px">
          <input name="contact2[name]" value="{{ $c2['name'] ?? '' }}" placeholder="آشنای دوم — نام">
          <input name="contact2[family]" value="{{ $c2['family'] ?? '' }}" placeholder="نام خانوادگی">
          <input name="contact2[national]" value="{{ $c2['national'] ?? '' }}" placeholder="شماره ملی" style="direction:ltr;text-align:center">
          <input name="contact2[mobile]" value="{{ $c2['mobile'] ?? '' }}" placeholder="تلفن همراه" style="direction:ltr;text-align:center">
          <input name="contact2[phone]" value="{{ $c2['phone'] ?? '' }}" placeholder="تلفن ثابت" style="direction:ltr;text-align:center">
          <input name="contact2[ins_no]" value="{{ $c2['ins_no'] ?? '' }}" placeholder="شماره بیمه (اختیاری)" style="direction:ltr;text-align:center">
          <input name="contact2[address]" value="{{ $c2['address'] ?? '' }}" placeholder="نشانی" style="grid-column:span 2">
        </div>
      </div>
    </div>
  </div>

  <button class="btn btn-gold" style="font-size:15px;padding:11px 34px">{{ $person->exists ? 'ذخیره تغییرات' : 'ثبت پرسنل' }}</button>
  <a class="btn btn-outline" href="{{ route('personnel.index') }}">انصراف</a>
</form>

<script>
let childIdx = {{ $person->exists ? $person->dependents->where('relation','child')->count() : 0 }};
function addChild() {
  const box = document.getElementById('childrenBox');
  const div = document.createElement('div');
  div.className = 'frm child-row';
  div.style.cssText = 'margin-bottom:10px;padding:12px;background:#f8fafc;border-radius:6px';
  div.innerHTML = `
    <div><label>نام و نام خانوادگی فرزند</label><input name="children[${childIdx}][full_name]"></div>
    <div><label>کد ملی</label><input name="children[${childIdx}][national_code]" maxlength="10"></div>
    <div><label>تاریخ تولد (شمسی)</label><input name="children[${childIdx}][birth_date_j]" placeholder="1400/01/01"></div>
    <div><label>جنسیت</label><select name="children[${childIdx}][gender]" onchange="toggleGirlFields(this)"><option value="male">پسر</option><option value="female">دختر</option></select></div>
    <div class="girl-only" style="display:none"><label>وضعیت تاهل (فرزند دختر)</label>
      <select name="children[${childIdx}][marital_status]">
        <option value="single">مجرد — مشمول حق اولاد</option>
        <option value="married">ازدواج کرده — قطع حق اولاد</option>
      </select>
    </div>
    <div class="girl-only" style="display:none"><label>تاریخ ازدواج (شمسی — در صورت ازدواج)</label><input name="children[${childIdx}][marriage_date_j]" placeholder="1404/06/01"></div>
    <div class="girl-only" style="display:none"><label>آخرین ارائه شناسنامه برای بررسی (شمسی)</label><input name="children[${childIdx}][last_id_check_j]" placeholder="1405/01/15"></div>
    <div style="display:flex;gap:16px;align-items:center;padding-top:20px">
      <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="children[${childIdx}][is_student]" value="1" style="width:16px;height:16px"> منحصراً مشغول به تحصیل (برای ۱۸ سال به بالا)</label>
      <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="children[${childIdx}][is_disabled]" value="1" style="width:16px;height:16px"> ازکارافتاده — گواهی کمیسیون ماده ۹۱</label>
    </div>`;
  box.appendChild(div);
  childIdx++;
}
function toggleGirlFields(sel) {
  const row = sel.closest('.child-row');
  if (!row) return;
  row.querySelectorAll('.girl-only').forEach(el => el.style.display = sel.value === 'female' ? '' : 'none');
}
function toggleFamily() {
  const status = document.getElementById('marital').value;
  const married = status === 'married';
  // جدا شده یا همسر فوت شده → سوال «فرزند تحت تکفل»
  const singleParent = status === 'divorced' || status === 'widowed';
  const noChild = document.getElementById('noChild').checked;
  const hasDep = document.getElementById('hasDepChildren').value === '1';

  // سوال فرزند تحت تکفل فقط برای جدا شده / همسر فوت شده
  document.getElementById('dependentChildrenBox').style.display = singleParent ? '' : 'none';
  document.getElementById('depChildrenHint').style.display = (singleParent && !hasDep) ? '' : 'none';

  // متاهل: همسر + فرزندان | سرپرست (جدا/فوت همسر) با فرزند تحت تکفل: فقط فرزندان (بدون همسر)
  const showChildren = (married && !noChild) || (singleParent && hasDep);
  document.getElementById('familyBox').style.display = (married || (singleParent && hasDep)) ? '' : 'none';
  document.getElementById('spouseSection').style.display = married ? '' : 'none';
  document.getElementById('marriageDateBox').style.display = married ? '' : 'none';
  document.getElementById('noChildBox').style.display = married ? 'flex' : 'none';
  document.getElementById('childrenBox').style.display = showChildren ? '' : 'none';
  document.getElementById('childrenTitle').style.display = showChildren ? '' : 'none';
  document.getElementById('addChildBtn').style.display = showChildren ? '' : 'none';
  document.getElementById('childrenTitleSuffix').textContent = (singleParent && hasDep) ? '(فرزندان تحت تکفل — سرپرست: خود پرسنل)' : '';
}
toggleFamily();
</script>
@endsection
