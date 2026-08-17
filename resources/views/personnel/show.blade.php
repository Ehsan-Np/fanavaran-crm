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
@endsection
