@extends('layouts.app')
@section('title', 'پرونده پرسنلی: ' . $person->full_name)
@section('content')

<div class="grid g3">
  <div class="card" style="grid-column: span 2">
    <div class="card-h">مشخصات فردی
      <span>
        <form method="POST" action="{{ route('personnel.welcome', $person) }}" style="display:inline" onsubmit="return confirm('پیامک خوش‌آمد (لینک CRM + فعال‌سازی ربات‌ها) برای {{ $person->full_name }} ارسال شود؟')">
          @csrf<button class="btn btn-sm btn-gold">📨 ارسال پیامک خوش‌آمد + لینک ربات‌ها</button>
        </form>
        <a class="btn btn-sm btn-outline" href="{{ route('personnel.edit', $person) }}">ویرایش</a>
      </span>
    </div>
    <div class="card-b">
      <table>
        <tr><td style="color:var(--muted)">کد پرسنلی</td><td><strong>{{ $person->code }}</strong></td><td style="color:var(--muted)">کد ملی</td><td>{{ $person->national_code }}</td></tr>
        <tr><td style="color:var(--muted)">نام پدر</td><td>{{ $person->father_name ?? '—' }}</td><td style="color:var(--muted)">ش. شناسنامه</td><td>{{ $person->id_number ?? '—' }}</td></tr>
        <tr><td style="color:var(--muted)">تاریخ تولد</td><td>{{ $person->jdate('birth_date') ?? '—' }}</td><td style="color:var(--muted)">محل تولد</td><td>{{ $person->birth_place ?? '—' }}</td></tr>
        <tr><td style="color:var(--muted)">تاهل</td><td>{{ \App\Models\Personnel::maritalLabel($person->marital_status) }}</td><td style="color:var(--muted)">تاریخ ازدواج</td><td>{{ $person->jdate('marriage_date') ?? '—' }}</td></tr>
        <tr><td style="color:var(--muted)">موبایل</td><td>{{ $person->phone ?? '—' }}</td><td style="color:var(--muted)">ش. بیمه</td><td>{{ $person->insurance_number ?? '—' }}</td></tr>
        <tr><td style="color:var(--muted)">واحد</td><td>{{ $person->department->name ?? '—' }}</td><td style="color:var(--muted)">عنوان شغلی</td><td>{{ $person->jobTitle->name ?? '—' }}</td></tr>
        <tr><td style="color:var(--muted)">استخدام</td><td>{{ $person->jdate('hire_date') ?? '—' }}</td><td style="color:var(--muted)">بومی</td><td>{{ $person->is_local ? 'بومی' : 'غیربومی' }}</td></tr>
        <tr><td style="color:var(--muted)">حساب بانکی</td><td>{{ $person->bank_account ?? '—' }} {{ $person->bank_name ? '(' . $person->bank_name . ')' : '' }}</td>
            <td style="color:var(--muted)">دستمزد روزانه</td><td class="money">{{ number_format($person->base_daily_wage ?? 0) }} ریال</td></tr>
      </table>
    </div>
  </div>

  <div>
    {{-- ═══ (v5.24) عکس پرسنلی ۳×۴ — برای پروفایل و فرم نامنویسی بیمه ═══ --}}
    <div class="card">
      <div class="card-h">🖼 عکس پرسنلی ۳×۴</div>
      <div class="card-b" style="text-align:center">
        @if($person->photo_path)
          <img src="{{ \App\Services\Media::url($person->photo_path) }}" alt="عکس پرسنلی {{ $person->full_name }}"
               style="width:120px;height:160px;object-fit:cover;border:2px solid var(--border);border-radius:8px;background:#f8fafc">
        @else
          <div style="width:120px;height:160px;border:2px dashed var(--border);border-radius:8px;display:inline-flex;align-items:center;justify-content:center;color:var(--muted);font-size:11.5px;background:#f8fafc">بدون عکس<br>(نسبت ۳×۴)</div>
        @endif
        <form method="POST" action="{{ route('personnel.photo', $person) }}" enctype="multipart/form-data" style="margin-top:10px;display:grid;gap:8px">
          @csrf
          <input type="file" name="photo" accept=".jpg,.jpeg,.png" required style="font-size:11.5px">
          <div style="display:flex;gap:6px;justify-content:center">
            <button class="btn btn-sm btn-gold">📤 بارگذاری عکس ۳×۴</button>
            @if($person->photo_path)
            <button form="delPhotoForm" class="btn btn-sm btn-danger">🗑 حذف</button>
            @endif
          </div>
        </form>
        @if($person->photo_path)
        <form id="delPhotoForm" method="POST" action="{{ route('personnel.photo.delete', $person) }}" onsubmit="return confirm('عکس پرسنلی حذف شود؟')">@csrf @method('DELETE')</form>
        @endif
        <div style="font-size:10.5px;color:var(--muted);margin-top:6px;line-height:1.9">در فرم نامنویسی بیمه تامین اجتماعی و پرونده پرسنلی استفاده می‌شود — JPG/PNG تا ۴MB</div>
      </div>
    </div>

    <div class="card">
      <div class="card-h">✍ نمونه امضا و اثر انگشت (برای امضای دیجیتال اسناد)</div>
    <div class="card-b">
      <form method="POST" action="{{ route('personnel.signature', $person) }}" enctype="multipart/form-data">
        @csrf
        <div style="display:flex;gap:14px;flex-wrap:wrap;align-items:flex-end">
          <div style="text-align:center">
            <div style="width:130px;height:70px;border:1px dashed var(--border);border-radius:8px;display:flex;align-items:center;justify-content:center;background:#fafcff;overflow:hidden">
              @if($person->signature_image)
                <img src="{{ \App\Services\Media::url($person->signature_image) }}" style="max-width:126px;max-height:66px;object-fit:contain">
              @else <span style="font-size:11px;color:var(--muted)">امضا آپلود نشده</span> @endif
            </div>
            <label style="margin-top:6px">تصویر امضا</label>
            <input type="file" name="signature_image" accept=".png,.jpg,.jpeg" style="max-width:150px;font-size:11px">
          </div>
          <div style="text-align:center">
            <div style="width:90px;height:70px;border:1px dashed var(--border);border-radius:8px;display:flex;align-items:center;justify-content:center;background:#fafcff;overflow:hidden">
              @if($person->fingerprint_image)
                <img src="{{ \App\Services\Media::url($person->fingerprint_image) }}" style="max-width:86px;max-height:66px;object-fit:contain">
              @else <span style="font-size:11px;color:var(--muted)">اثر انگشت</span> @endif
            </div>
            <label style="margin-top:6px">تصویر اثر انگشت</label>
            <input type="file" name="fingerprint_image" accept=".png,.jpg,.jpeg" style="max-width:150px;font-size:11px">
          </div>
          <div style="flex:1;min-width:220px">
            <button class="btn btn-gold">💾 ذخیره امضا و اثر انگشت</button>
            <div style="font-size:11px;color:var(--muted);line-height:2;margin-top:6px">
              📌 روند قانونی: پرسنل روی کاغذ سفید امضا و اثر انگشت می‌زند ← اسکن/عکس اینجا بارگذاری می‌شود ←
              هنگام امضای هر سند (قرارداد/تسویه/مساعده/وام/فیش) با تایید <strong>کد پیامکی</strong>،
              تصویر امضا و اثر انگشت به‌طور خودکار روی سند مهر و تاریخ/ساعت/IP ثبت می‌شود.
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">خانواده
        @if(in_array($person->marital_status, ['divorced', 'widowed']) && $person->has_dependent_children)
          <span class="badge b-gold">سرپرست فرزند</span>
        @endif
      </div>
      <div class="card-b" style="padding:0">
        <table>
          <tr><th>نسبت</th><th>نام</th><th>کد ملی</th><th>تولد</th></tr>
          @forelse($person->dependents as $d)
          <tr>
            <td>{{ $d->relation === 'spouse' ? 'همسر' : 'فرزند' }}</td>
            <td>{{ $d->full_name }}</td>
            <td>{{ $d->national_code ?? '—' }}</td>
            <td>{{ $d->birth_date ? \Morilog\Jalali\Jalalian::fromDateTime($d->birth_date)->format('Y/m/d') : '—' }}</td>
          </tr>
          @empty
          <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:18px">
            @if($person->marital_status === 'married')
              {{ $person->has_no_children ? 'فرزند ندارد' : 'ثبت نشده' }}
            @elseif(in_array($person->marital_status, ['divorced', 'widowed']))
              {{ $person->has_dependent_children === true ? 'دارای فرزند تحت تکفل — اطلاعات ثبت نشده' : ($person->has_dependent_children === false ? 'فرزند تحت تکفل ندارد' : 'وضعیت تکفل مشخص نشده') }}
            @else
              مجرد
            @endif
          </td></tr>
          @endforelse
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-h">تخصیص شیفت</div>
      <div class="card-b">
        <form method="POST" action="{{ route('personnel.assign-shift', $person) }}">
          @csrf
          <div style="margin-bottom:10px"><label>الگوی شیفت</label>
            <select name="shift_pattern_id" required>
              @foreach($patterns as $pt)<option value="{{ $pt->id }}">{{ $pt->name }}</option>@endforeach
            </select>
          </div>
          <div style="display:flex;gap:8px;margin-bottom:10px">
            <div style="flex:1"><label>تیم</label><input name="team" placeholder="الف / ب / پ"></div>
            <div style="flex:1"><label>از تاریخ (شمسی)</label><input name="start_jdate" placeholder="1405/05/01" required></div>
          </div>
          <button class="btn btn-primary btn-sm">تخصیص شیفت</button>
        </form>
        <hr style="margin:12px 0;border:none;border-top:1px solid var(--border)">
        @foreach($person->shiftAssignments->sortByDesc('start_date') as $a)
          <div style="font-size:12.5px;padding:6px 0;border-bottom:1px dashed var(--border)">
            <strong>{{ $a->pattern->name ?? '' }}</strong> {{ $a->team ? '— تیم ' . $a->team : '' }}<br>
            <span style="color:var(--muted)">از {{ \Morilog\Jalali\Jalalian::fromDateTime($a->start_date)->format('Y/m/d') }}
            {{ $a->end_date ? ' تا ' . \Morilog\Jalali\Jalalian::fromDateTime($a->end_date)->format('Y/m/d') : ' (فعال)' }}</span>
          </div>
        @endforeach
      </div>
    </div>
  </div>
</div>

{{-- ═══ اشتغال / طب کار / سربازی ═══ --}}
<div class="grid g3">
  {{-- ترک کار / اخراج --}}
  <div class="card">
    <div class="card-h">وضعیت اشتغال
      <span class="badge {{ $person->status === 'active' ? 'b-green' : 'b-red' }}">{{ $person->status === 'active' ? 'شاغل' : \App\Models\EmploymentRecord::endTypeLabel($person->termination_type) }}</span>
    </div>
    <div class="card-b">
      <table style="margin-bottom:10px;font-size:12.5px">
        <tr><td style="color:var(--muted)">شروع به کار</td><td><strong>{{ $person->jdate('hire_date') ?? '—' }}</strong></td></tr>
        @if($person->termination_date)
        <tr><td style="color:var(--muted)">تاریخ ترک/اخراج</td><td><strong style="color:var(--red)">{{ $person->jdate('termination_date') }}</strong></td></tr>
        <tr><td style="color:var(--muted)">نوع</td><td>{{ \App\Models\EmploymentRecord::endTypeLabel($person->termination_type) }}</td></tr>
        @if($person->termination_reason)<tr><td style="color:var(--muted)">علت</td><td style="font-size:11.5px">{{ $person->termination_reason }}</td></tr>@endif
        @endif
      </table>
      @if($person->status === 'active')
      <form method="POST" action="{{ route('personnel.terminate', $person) }}" onsubmit="return confirm('ثبت خاتمه همکاری {{ $person->full_name }}؟ حساب کاربری غیرفعال و شیفت بسته می‌شود.')">
        @csrf
        <div style="display:grid;gap:8px">
          <input name="termination_jdate" placeholder="تاریخ خاتمه (شمسی) *" required>
          <select name="termination_type" required>
            <option value="resigned">ترک کار (استعفا)</option>
            <option value="fired">اخراج</option>
            <option value="contract_end">پایان قرارداد</option>
            <option value="retired">بازنشستگی</option>
          </select>
          <textarea name="termination_reason" rows="2" placeholder="علت / توضیحات"></textarea>
          <button class="btn btn-danger">ثبت خاتمه همکاری</button>
        </div>
      </form>
      @else
      <form method="POST" action="{{ route('personnel.rehire', $person) }}">
        @csrf
        <div style="display:flex;gap:6px">
          <input name="rehire_jdate" placeholder="تاریخ استخدام مجدد" style="flex:1" required>
          <button class="btn btn-gold">بازگشت به کار</button>
        </div>
      </form>
      @endif
      @if($person->employmentRecords->count())
      <div style="margin-top:10px;font-size:11.5px;color:var(--muted)">سوابق دوره‌های کاری:</div>
      @foreach($person->employmentRecords as $er)
      <div style="font-size:11.5px;padding:4px 0;border-bottom:1px dashed var(--border)">
        {{ $er->start_jdate }} تا {{ $er->end_jdate ?? 'اکنون' }} {{ $er->end_type ? '— ' . \App\Models\EmploymentRecord::endTypeLabel($er->end_type) : '' }}
      </div>
      @endforeach
      @endif
    </div>
  </div>

  {{-- طب کار --}}
  <div class="card">
    <div class="card-h">🩺 طب کار
      <span class="badge {{ $person->medical_status === 'has' ? 'b-green' : ($person->medical_status === 'missing' ? 'b-red' : 'b-gray') }}">
        {{ ['has' => 'دارد', 'missing' => '⚠ ندارد', 'unknown' => 'نامشخص'][$person->medical_status] ?? 'نامشخص' }}
      </span>
    </div>
    <div class="card-b">
      @if($person->medical_status === 'has')
        <div style="font-size:12.5px;margin-bottom:8px">
          انقضا: <strong>{{ $person->medical_expire_date ? \Morilog\Jalali\Jalalian::fromDateTime($person->medical_expire_date)->format('Y/m/d') : '—' }}</strong>
          @if($person->medical_expire_date && \Carbon\Carbon::parse($person->medical_expire_date)->isPast())<span class="badge b-red">منقضی!</span>@endif
          @if($person->medical_file)<br><a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($person->medical_file) }}" target="_blank" style="margin-top:4px">📎 مشاهده مدرک</a>@endif
        </div>
      @endif
      <form method="POST" action="{{ route('personnel.medical', $person) }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:8px">
          <select name="medical_status" onchange="document.getElementById('medFields').style.display = this.value === 'has' ? '' : 'none'">
            <option value="has" @selected($person->medical_status === 'has')>دارد — بارگذاری مدرک</option>
            <option value="missing" @selected($person->medical_status === 'missing')>ندارد — اطلاع‌رسانی به پرسنل</option>
          </select>
          <div id="medFields" style="display:{{ $person->medical_status === 'missing' ? 'none' : '' }};gap:8px">
            <input name="medical_expire_jdate" placeholder="تاریخ انقضا (شمسی)" style="margin-bottom:8px" value="{{ $person->medical_expire_date ? \Morilog\Jalali\Jalalian::fromDateTime($person->medical_expire_date)->format('Y/m/d') : '' }}">
            <input type="file" name="medical_file" accept=".jpg,.jpeg,.png,.pdf">
          </div>
          <textarea name="medical_notes" rows="2" placeholder="توضیحات">{{ $person->medical_notes }}</textarea>
          <button class="btn btn-primary">ثبت وضعیت طب کار</button>
        </div>
      </form>
      <div style="margin-top:8px;font-size:11px;color:var(--muted)">در حالت «ندارد»، پیامک الزام دریافت طب کار خودکار به پرسنل ارسال می‌شود.</div>
    </div>
  </div>

  {{-- خدمت سربازی --}}
  <div class="card">
    <div class="card-h">🎖 خدمت سربازی
      <span class="badge {{ in_array($person->military_served, ['served','exempt']) ? 'b-green' : ($person->military_served === 'not_served' ? 'b-gold' : 'b-gray') }}">
        {{ ['served' => 'انجام داده', 'exempt' => 'معاف', 'not_served' => 'انجام نداده', 'unknown' => 'نامشخص'][$person->military_served] ?? 'نامشخص' }}
      </span>
    </div>
    <div class="card-b">
      @if($person->military_file)
        <a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($person->military_file) }}" target="_blank" style="margin-bottom:8px">📎 مشاهده کارت</a>
      @endif
      <form method="POST" action="{{ route('personnel.military', $person) }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:8px">
          <select name="military_served" onchange="document.getElementById('milFile').style.display = this.value === 'not_served' ? 'none' : ''">
            <option value="served" @selected($person->military_served === 'served')>انجام داده — کارت پایان خدمت</option>
            <option value="exempt" @selected($person->military_served === 'exempt')>معاف — کارت معافیت</option>
            <option value="not_served" @selected($person->military_served === 'not_served')>انجام نداده</option>
          </select>
          <input type="file" name="military_file" id="milFile" accept=".jpg,.jpeg,.png,.pdf" style="display:{{ $person->military_served === 'not_served' ? 'none' : '' }}">
          <button class="btn btn-primary">ثبت وضعیت سربازی</button>
        </div>
      </form>
      <div style="margin-top:8px;font-size:11px;color:var(--muted)">برای «انجام داده» یا «معاف»، عکس کارت را بارگذاری کنید؛ برای «انجام نداده» جزئیاتی لازم نیست.</div>
    </div>
  </div>
</div>

{{-- ═══ (v5.23) سایر سطوح مزدی — مزایای اضافه حقوق و دستمزد اختصاصی این پرسنل ═══ --}}
@php $canPayroll = auth()->user()->hasPermission('payroll.manage'); @endphp
<div class="card">
  <div class="card-h">💰 سایر سطوح مزدی — مزایای اختصاصی حقوق {{ $person->full_name }}
    <span class="badge b-gold">{{ $person->allowances->where('active', true)->count() }} ردیف فعال — جمع ماهانه: {{ number_format($person->allowances->where('active', true)->sum('amount')) }} ریال</span>
  </div>
  <div class="card-b">
    <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:9px 12px;font-size:11.5px;line-height:2.1;margin-bottom:12px">
      ⚖ <strong>ماهیت مالیاتی هر ردیف را درست انتخاب کنید:</strong>
      «<strong style="color:#166534">رفاهی/انگیزشی</strong>» (ایاب‌وذهاب، مهدکودک، تلفن، یارانه غذا، پاداش افزایش تولید و…) طبق آرای هیات عمومی دیوان عدالت اداری
      (از جمله دادنامه‌های ۱۰۶۵۴۱۱ مورخ ۱۴۰۳/۵/۹ و ۸۷۶۵۴۶ مورخ ۱۴۰۵/۴/۹) و بخشنامه ۲۰۰/۱۴۰۳/۳۹ <strong>معاف از مالیات حقوق</strong> است؛
      «<strong style="color:#1e3a5f">مربوط به شغل</strong>» (حق سرپرستی، سختی کار، فوق‌العاده مسئولیت و…) طبق ماده ۸۳ ق.م.م <strong>مشمول مالیات</strong> است.
      بیمه مستقل از مالیات است: مزایای «نقدی مستمر» طبق ماده ۳۰ ق.تامین اجتماعی مشمول کسر حق بیمه‌اند.
    </div>

    @if($canPayroll)
    <form method="POST" action="{{ route('personnel.allowances.store', $person) }}" style="border:1.5px dashed var(--border);border-radius:10px;padding:12px;margin-bottom:14px">
      @csrf
      {{-- (v5.25) انتخاب از بانک انواع قابل مدیریت — با پرشدن خودکار ماهیت/بیمه/مبلغ پیشنهادی --}}
      <div style="display:flex;gap:10px;align-items:flex-end;margin-bottom:10px;flex-wrap:wrap">
        <div style="flex:1;min-width:230px"><label>انتخاب از بانک انواع مزایا (اختیاری — فیلدها خودکار پر می‌شوند)</label>
          <select id="alTypePick" onchange="alTypePicked(this)">
            <option value="">— انتخاب نوع یا ورود دستی در پایین —</option>
            @foreach($allowanceTypes as $ty)
            <option value="{{ $ty->id }}" data-title="{{ $ty->title }}" data-nature="{{ $ty->nature }}" data-insurable="{{ $ty->insurable ? 1 : 0 }}" data-amount="{{ (int)$ty->default_amount }}" data-note="{{ $ty->note }}">
              {{ $ty->title }} ({{ $ty->nature === 'welfare' ? 'رفاهی — معاف مالیات' : 'شغلی — مشمول' }}{{ $ty->default_amount > 0 ? ' — ' . number_format((float)$ty->default_amount) . ' ریال' : '' }})
            </option>
            @endforeach
          </select>
          <input type="hidden" name="allowance_type_id" id="alTypeId">
        </div>
        <a class="btn btn-sm btn-outline" href="{{ route('personnel.allowance-types') }}" title="افزودن/ویرایش/غیرفعال‌سازی گزینه‌های این فهرست">🗂 مدیریت انواع مزایا</a>
      </div>
      <div style="display:grid;grid-template-columns:2fr 1.2fr 1.6fr 1fr 1fr;gap:10px">
        <div><label>عنوان مزایا *</label>
          <input name="title" id="alTitle" placeholder="حق سرپرستی / ایاب و ذهاب / ..." required>
        </div>
        <div><label>مبلغ ماهانه (ریال) *</label><input name="amount" id="alAmount" type="number" min="0" required></div>
        <div><label>ماهیت مالیاتی *</label>
          <select name="nature" id="alNature">
            @foreach(\App\Models\PersonnelAllowance::NATURES as $nk => $nv)<option value="{{ $nk }}">{{ $nv }}</option>@endforeach
          </select>
        </div>
        <div><label>از ماه (اختیاری)</label><input name="from_jdate" placeholder="1405/06/01" style="direction:ltr;text-align:center"></div>
        <div><label>تا ماه (اختیاری)</label><input name="to_jdate" placeholder="خالی = دائمی" style="direction:ltr;text-align:center"></div>
      </div>
      <div style="display:flex;gap:14px;align-items:center;margin-top:10px;flex-wrap:wrap">
        <label style="display:flex;gap:8px;align-items:center;font-weight:400;font-size:12.5px;margin:0;cursor:pointer">
          <input type="checkbox" name="insurable" id="alInsurable" value="1" checked style="width:18px;height:18px"> مشمول کسر حق بیمه (نقدی مستمر — م۳۰ ق.ت.ا)
        </label>
        <input name="note" id="alNote" placeholder="مبنای پرداخت / توضیح (اختیاری)" style="flex:1;min-width:200px">
        <button class="btn btn-gold">➕ افزودن ردیف مزدی</button>
      </div>
    </form>
    <script>
    /* (v5.25) انتخاب نوع از بانک → پرشدن خودکار عنوان/ماهیت/بیمه/مبلغ پیشنهادی (قابل بازنویسی دستی) */
    function alTypePicked(sel) {
      const o = sel.selectedOptions[0];
      document.getElementById('alTypeId').value = o?.value || '';
      if (!o || !o.value) return;
      document.getElementById('alTitle').value = o.dataset.title || '';
      document.getElementById('alNature').value = o.dataset.nature || 'welfare';
      document.getElementById('alInsurable').checked = o.dataset.insurable === '1';
      if (parseInt(o.dataset.amount || '0') > 0) document.getElementById('alAmount').value = o.dataset.amount;
      if (o.dataset.note) document.getElementById('alNote').value = o.dataset.note;
    }
    </script>
    @endif

    @if($person->allowances->count())
    <div style="overflow-x:auto">
    <table>
      <tr><th>عنوان</th><th>مبلغ ماهانه (ریال)</th><th>ماهیت مالیاتی</th><th>بیمه</th><th>بازه اعتبار</th><th>وضعیت</th><th>توضیح</th>@if($canPayroll)<th></th>@endif</tr>
      @foreach($person->allowances as $al)
      <tr style="{{ $al->active ? '' : 'opacity:.55' }}">
        <td><strong>{{ $al->title }}</strong></td>
        <td class="money"><strong>{{ number_format((float)$al->amount) }}</strong></td>
        <td><span class="badge {{ $al->nature === 'welfare' ? 'b-green' : 'b-blue' }}" style="font-size:10.5px">{{ $al->nature === 'welfare' ? '🟢 رفاهی — معاف مالیات' : '🔵 شغلی — مشمول مالیات' }}</span></td>
        <td>{{ $al->insurable ? '✓ مشمول بیمه' : '— معاف بیمه' }}</td>
        <td style="font-size:11.5px;direction:ltr;text-align:center">{{ $al->from_jdate ?: '∞' }} ← {{ $al->to_jdate ?: '∞' }}</td>
        <td><span class="badge {{ $al->active ? 'b-green' : 'b-gray' }}" style="font-size:10px">{{ $al->active ? 'فعال' : 'معلق' }}</span></td>
        <td style="font-size:11.5px;color:var(--muted)">{{ $al->note ?: '—' }}</td>
        @if($canPayroll)
        <td style="white-space:nowrap">
          <button type="button" class="btn btn-sm btn-outline" onclick="document.getElementById('editAl{{ $al->id }}').style.display='flex'">✏</button>
          <form method="POST" action="{{ route('personnel.allowances.destroy', $al) }}" style="display:inline" onsubmit="return confirm('حذف ردیف «{{ $al->title }}»؟ (فیش‌های قبلی دست‌نخورده می‌مانند)')">
            @csrf @method('DELETE')<button class="btn btn-sm btn-danger">🗑</button>
          </form>
          {{-- مودال ویرایش --}}
          <div id="editAl{{ $al->id }}" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:999;align-items:center;justify-content:center" onclick="if(event.target===this)this.style.display='none'">
            <div class="card" style="width:480px;max-width:94vw;margin:0;text-align:right" onclick="event.stopPropagation()">
              <div class="card-h">✏ ویرایش ردیف مزدی — {{ $al->title }}</div>
              <div class="card-b">
                <form method="POST" action="{{ route('personnel.allowances.update', $al) }}">
                  @csrf @method('PUT')
                  <div style="display:grid;gap:10px">
                    <div><label>عنوان *</label><input name="title" value="{{ $al->title }}" required></div>
                    <div><label>مبلغ ماهانه (ریال) *</label><input name="amount" type="number" min="0" value="{{ (int)$al->amount }}" required></div>
                    <div><label>ماهیت مالیاتی *</label>
                      <select name="nature">
                        @foreach(\App\Models\PersonnelAllowance::NATURES as $nk => $nv)<option value="{{ $nk }}" @selected($al->nature==$nk)>{{ $nv }}</option>@endforeach
                      </select>
                    </div>
                    <div style="display:flex;gap:8px">
                      <div style="flex:1"><label>از ماه</label><input name="from_jdate" value="{{ $al->from_jdate }}" style="direction:ltr;text-align:center"></div>
                      <div style="flex:1"><label>تا ماه</label><input name="to_jdate" value="{{ $al->to_jdate }}" style="direction:ltr;text-align:center"></div>
                    </div>
                    <label style="display:flex;gap:8px;align-items:center;font-weight:400;font-size:12.5px;margin:0;cursor:pointer">
                      <input type="checkbox" name="insurable" value="1" @checked($al->insurable) style="width:18px;height:18px"> مشمول کسر حق بیمه
                    </label>
                    <label style="display:flex;gap:8px;align-items:center;font-weight:400;font-size:12.5px;margin:0;cursor:pointer">
                      <input type="checkbox" name="active" value="1" @checked($al->active) style="width:18px;height:18px"> فعال (برداشتن تیک = تعلیق بدون حذف سابقه)
                    </label>
                    <div><label>توضیح</label><input name="note" value="{{ $al->note }}"></div>
                    <div style="display:flex;gap:8px">
                      <button class="btn btn-gold" style="flex:1">💾 ذخیره</button>
                      <button type="button" class="btn btn-outline" onclick="document.getElementById('editAl{{ $al->id }}').style.display='none'">انصراف</button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </td>
        @endif
      </tr>
      @endforeach
    </table>
    </div>
    @else
    <div style="color:var(--muted);font-size:12.5px;text-align:center;padding:12px">ردیف مزدی اختصاصی ثبت نشده — دستمزد این پرسنل فقط بر اساس مزد روزانه + مزایای عمومی سال محاسبه می‌شود.</div>
    @endif
  </div>
</div>

<div class="card">
  <div class="card-h">فیش‌های حقوقی</div>
  <div class="card-b" style="padding:0">
    <table>
      <tr><th>دوره</th><th>کارکرد</th><th>جمع مزایا</th><th>جمع کسورات</th><th>خالص پرداختی</th><th>وضعیت</th><th></th></tr>
      @forelse($person->payslips->sortByDesc(fn($s) => $s->year * 100 + $s->month) as $s)
      <tr>
        <td>{{ \App\Models\Payslip::monthName($s->month) }} {{ $s->year }}</td>
        <td>{{ $s->work_days }} روز</td>
        <td class="money">{{ number_format($s->total_earnings) }}</td>
        <td class="money">{{ number_format($s->total_deductions) }}</td>
        <td class="money"><strong>{{ number_format($s->net_pay) }}</strong></td>
        <td><span class="badge {{ $s->status === 'paid' ? 'b-green' : 'b-gray' }}">{{ ['draft'=>'پیش‌نویس','final'=>'نهایی','paid'=>'پرداخت شده'][$s->status] ?? $s->status }}</span></td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('payroll.show', $s) }}">مشاهده فیش</a></td>
      </tr>
      @empty
      <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:22px">فیش حقوقی صادر نشده است</td></tr>
      @endforelse
    </table>
  </div>
</div>

{{-- ═══════════ (v5.14) پرونده جامع ۳۶۰ درجه — همه اطلاعات فرد یکجا ═══════════ --}}
@if(isset($dossier))
<div class="card" style="margin-top:18px">
  <div class="card-h">🗃 پرونده جامع — همه اطلاعات {{ $person->full_name }} در سراسر سامانه</div>
  <div class="card-b">

    {{-- خلاصه مالی و آماری --}}
    <div class="grid g4" style="margin-bottom:14px">
      <div class="stat gold"><div class="num" style="font-size:14px">{{ number_format($dossier['totals']['last_net']) }}</div><div class="lbl">آخرین خالص حقوق (ریال)</div></div>
      <div class="stat"><div class="num" style="font-size:14px">{{ number_format($dossier['totals']['ytd_net']) }}</div><div class="lbl">جمع دریافتی سال جاری (ریال)</div></div>
      <div class="stat"><div class="num" style="font-size:14px;color:{{ $dossier['totals']['debt_remaining'] > 0 ? 'var(--red)' : 'inherit' }}">{{ number_format($dossier['totals']['debt_remaining']) }}</div><div class="lbl">مانده بدهی وام/مساعده (ریال)</div></div>
      <div class="stat"><div class="num">{{ $dossier['leave_card']['remaining'] ?? '—' }}</div><div class="lbl">مانده مرخصی سال (روز)</div></div>
    </div>

    {{-- فیش‌های حقوقی --}}
    <details style="border:1px solid var(--border);border-radius:10px;margin-bottom:8px" open>
      <summary style="padding:11px 14px;cursor:pointer;font-weight:700">💰 فیش‌های حقوقی ({{ $dossier['payslips']->count() }} ماه اخیر)</summary>
      <div class="table-wrap" style="padding:0 12px 10px">
        <table>
          <tr><th>دوره</th><th>کارکرد</th><th>جمع مزایا</th><th>کسورات</th><th>خالص</th><th>وضعیت</th><th></th></tr>
          @foreach($dossier['payslips'] as $ps)
          <tr>
            <td>{{ \App\Models\Payslip::monthName($ps->month) }} {{ $ps->year }}</td>
            <td>{{ $ps->work_days }}</td>
            <td class="money">{{ number_format($ps->total_earnings) }}</td>
            <td class="money">{{ number_format($ps->total_deductions) }}</td>
            <td class="money"><strong>{{ number_format($ps->net_pay) }}</strong></td>
            <td><span class="badge {{ ['draft'=>'b-gray','final'=>'b-blue','paid'=>'b-green'][$ps->status] ?? 'b-gray' }}" style="font-size:10px">{{ ['draft'=>'پیش‌نویس','final'=>'نهایی','paid'=>'پرداخت‌شده'][$ps->status] ?? $ps->status }}</span></td>
            <td><a class="btn btn-sm btn-outline" href="{{ route('payroll.print', $ps) }}" target="_blank">🖨</a></td>
          </tr>
          @endforeach
        </table>
      </div>
    </details>

    {{-- وام و مساعده --}}
    <details style="border:1px solid var(--border);border-radius:10px;margin-bottom:8px">
      <summary style="padding:11px 14px;cursor:pointer;font-weight:700">🏦 وام و مساعده — دفتر بدهی ({{ $dossier['debts']->count() }}) و درخواست‌ها ({{ $dossier['money_requests']->count() }})</summary>
      <div class="table-wrap" style="padding:0 12px 10px">
        <table style="margin-bottom:8px">
          <tr><th>نوع</th><th>مبلغ کل</th><th>مانده</th><th>قسط ماهانه</th><th>وضعیت</th></tr>
          @forelse($dossier['debts'] as $db)
          <tr>
            <td>{{ $db->kind === 'loan' ? '🏦 وام' : '💵 مساعده' }}</td>
            <td class="money">{{ number_format($db->amount) }}</td>
            <td class="money" style="color:{{ $db->remaining > 0 ? 'var(--red)' : 'var(--green)' }}">{{ number_format($db->remaining) }}</td>
            <td class="money">{{ number_format($db->monthly_installment) }}</td>
            <td>{{ $db->remaining <= 0 ? '✓ تسویه' : 'در حال کسر' }}</td>
          </tr>
          @empty
          <tr><td colspan="5" style="color:var(--muted);text-align:center">بدهی ندارد</td></tr>
          @endforelse
        </table>
        <div style="font-size:12px">
          @foreach($dossier['money_requests']->take(6) as $mr)
            <span class="badge b-gray" style="margin:2px">{{ $mr->type === 'loan' ? 'وام' : 'مساعده' }} {{ number_format($mr->amount) }} — {{ $mr->status }}</span>
          @endforeach
        </div>
      </div>
    </details>

    {{-- مرخصی‌ها --}}
    <details style="border:1px solid var(--border);border-radius:10px;margin-bottom:8px">
      <summary style="padding:11px 14px;cursor:pointer;font-weight:700">🏖 مرخصی‌ها ({{ $dossier['leaves']->count() }} درخواست اخیر){{ $dossier['leave_card'] ? ' — مانده: ' . $dossier['leave_card']['remaining'] . ' روز' : '' }}</summary>
      <div class="table-wrap" style="padding:0 12px 10px">
        <table>
          <tr><th>نوع</th><th>از</th><th>تا</th><th>مدت</th><th>وضعیت</th></tr>
          @forelse($dossier['leaves'] as $lv)
          <tr>
            <td>{{ \App\Models\LeaveRequest::typeLabel($lv->type) }}</td>
            <td class="money">{{ $lv->from_jdate }}</td>
            <td class="money">{{ $lv->to_jdate ?? '—' }}</td>
            <td>{{ $lv->days ?? $lv->hours ?? '—' }}</td>
            <td><span class="badge {{ $lv->status === 'approved' ? 'b-green' : ($lv->status === 'rejected' ? 'b-red' : 'b-gray') }}" style="font-size:10px">{{ ['pending' => 'در انتظار', 'approved' => 'تایید', 'rejected' => 'رد'][$lv->status] ?? $lv->status }}</span></td>
          </tr>
          @empty
          <tr><td colspan="5" style="color:var(--muted);text-align:center">درخواستی ندارد</td></tr>
          @endforelse
        </table>
      </div>
    </details>

    {{-- ماموریت‌ها --}}
    @if($dossier['missions']->count())
    <details style="border:1px solid var(--border);border-radius:10px;margin-bottom:8px">
      <summary style="padding:11px 14px;cursor:pointer;font-weight:700">🚗 ماموریت‌ها ({{ $dossier['missions']->count() }})</summary>
      <div style="padding:0 14px 10px;font-size:12.5px;line-height:2.2">
        @foreach($dossier['missions'] as $ms)
          <div>• {{ $ms->destination }} — {{ $ms->from_jdate }} تا {{ $ms->to_jdate ?? '—' }} <span class="badge b-gray" style="font-size:10px">{{ $ms->status }}</span></div>
        @endforeach
      </div>
    </details>
    @endif

    {{-- تنخواه (اگر تنخواه‌دار است) --}}
    @if($dossier['petty_funds']->count())
    <details style="border:1.5px solid var(--accent);border-radius:10px;margin-bottom:8px" open>
      <summary style="padding:11px 14px;cursor:pointer;font-weight:700;background:#fffdf5">💼 تنخواه‌گردان — این فرد تنخواه‌دار است</summary>
      <div class="table-wrap" style="padding:0 12px 10px">
        <table>
          <tr><th>تنخواه</th><th>مانده فعلی (ریال)</th><th>هزینه‌های ماه جاری</th><th></th></tr>
          @foreach($dossier['petty_funds'] as $pf)
          <tr>
            <td><strong>{{ $pf->title ?? 'تنخواه' }}</strong></td>
            <td class="money" style="color:{{ $pf->balance < 0 ? 'var(--red)' : 'var(--green)' }}"><strong>{{ number_format($pf->balance) }}</strong></td>
            <td>{{ $dossier['petty_expenses_month'] }} سند</td>
            <td><a class="btn btn-sm btn-primary" href="{{ route('pettycash.show', $pf) }}">صورتحساب کامل تنخواه</a></td>
          </tr>
          @endforeach
        </table>
      </div>
    </details>
    @endif

    {{-- قرارداد/تسویه/گواهی/تسک/نامه/GPS — خلاصه --}}
    <details style="border:1px solid var(--border);border-radius:10px;margin-bottom:8px">
      <summary style="padding:11px 14px;cursor:pointer;font-weight:700">📎 سایر سوابق (قرارداد، گواهی، تسک، کارتابل، GPS)</summary>
      <div style="padding:0 14px 12px;display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px;font-size:12.5px">
        <div style="border:1px solid var(--border);border-radius:8px;padding:10px">📝 قراردادها: <strong>{{ $dossier['contracts']->count() }}</strong>
          @if($dossier['contracts']->count())<a href="{{ route('contracts.index') }}" style="font-size:11px"> — مشاهده</a>@endif</div>
        <div style="border:1px solid var(--border);border-radius:8px;padding:10px">🧾 تسویه‌حساب: <strong>{{ $dossier['settlements']->count() }}</strong></div>
        <div style="border:1px solid var(--border);border-radius:8px;padding:10px">🎓 گواهی اشتغال: <strong>{{ $dossier['certificates']->count() }}</strong></div>
        <div style="border:1px solid var(--border);border-radius:8px;padding:10px">✅ تسک‌های محول: <strong>{{ $dossier['tasks']->count() }}</strong>
          ({{ $dossier['tasks']->whereIn('status', ['todo','in_progress'])->count() }} باز)</div>
        <div style="border:1px solid var(--border);border-radius:8px;padding:10px">✉️ کارتابل: <strong>{{ $dossier['letters_sent'] }}</strong> ارسالی / <strong>{{ $dossier['letters_received'] }}</strong> دریافتی</div>
        <div style="border:1px solid var(--border);border-radius:8px;padding:10px">📍 ترددهای GPS این ماه: <strong>{{ $dossier['gps_month'] }}</strong></div>
      </div>
    </details>

  </div>
</div>
@endif

{{-- ═══ 🗂 (v5.49) آرشیو مدارک پرسنلی — پوشه دیجیتال پرونده ═══ --}}
<div class="card" style="margin-top:14px">
  <div class="card-h">🗂 آرشیو مدارک پرونده ({{ $documents->count() }})</div>
  <div class="card-b">
    <form method="POST" action="{{ route('personnel.documents.store', $person) }}" enctype="multipart/form-data"
          style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;background:#f6f9fc;border:1px solid var(--border);border-radius:8px;padding:10px;margin-bottom:12px">
      @csrf
      <div><label style="font-size:11.5px">عنوان مدرک *</label><input name="title" required placeholder="مثلاً: گواهینامه لیفتراک" style="width:190px"></div>
      <div><label style="font-size:11.5px">نوع</label>
        <select name="doc_type" style="width:140px">
          <option value="">— انتخاب —</option>
          @foreach(\App\Models\PersonnelDocument::DOC_TYPES as $t)<option>{{ $t }}</option>@endforeach
        </select></div>
      <div><label style="font-size:11.5px">تاریخ انقضا (اختیاری — یادآور خودکار)</label><input name="expire_jdate" placeholder="1406/05/01" style="width:120px;direction:ltr;text-align:center"></div>
      <div><label style="font-size:11.5px">فایل * (PDF/عکس تا ۱۰MB)</label><input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.webp"></div>
      <button class="btn btn-sm btn-primary">📤 بایگانی مدرک</button>
    </form>

    @if($documents->count())
    <table>
      <tr><th>عنوان</th><th>نوع</th><th>حجم</th><th>انقضا</th><th>بایگانی توسط</th><th></th></tr>
      @foreach($documents as $doc)
      <tr>
        <td><strong>{{ $doc->title }}</strong> <small style="color:var(--muted)">{{ $doc->original_name }}</small></td>
        <td>{{ $doc->doc_type ?: '—' }}</td>
        <td>{{ $doc->humanSize() }}</td>
        <td style="direction:ltr;text-align:center">{{ $doc->expire_jdate ?: '—' }}</td>
        <td style="font-size:11.5px">{{ $doc->uploader?->name ?: '—' }} — {{ \Morilog\Jalali\Jalalian::fromDateTime($doc->created_at)->format('Y/m/d') }}</td>
        <td style="white-space:nowrap">
          <a class="btn btn-sm btn-outline" href="{{ route('personnel.documents.download', [$person, $doc]) }}">⬇ دانلود</a>
          <form method="POST" action="{{ route('personnel.documents.destroy', [$person, $doc]) }}" style="display:inline"
                onsubmit="return confirm('مدرک «{{ $doc->title }}» حذف شود؟')">
            @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
          </form>
        </td>
      </tr>
      @endforeach
    </table>
    @else
    <div style="color:var(--muted);font-size:12.5px">مدرکی بایگانی نشده — شناسنامه، کارت ملی، مدارک تحصیلی و گواهینامه‌ها را اینجا نگه دارید؛ مدارک دارای تاریخ انقضا خودکار یادآوری می‌شوند.</div>
    @endif
    <div style="font-size:11px;color:var(--muted);margin-top:8px">🔒 فایل‌ها خارج از پوشه عمومی نگهداری می‌شوند — دانلود فقط برای دارندگان مجوز «مشاهده پرسنل» ممکن است و در گزارش خروج داده ثبت می‌شود.</div>
  </div>
</div>
@endsection
