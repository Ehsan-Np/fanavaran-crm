@extends('layouts.app')
@section('title', 'کنترل قانونی حق اولاد — ماده ۸۶ تامین اجتماعی')
@section('content')

<div class="card">
  <div class="card-h">⚖ کنترل قانونی حق اولاد (کمک‌هزینه عائله‌مندی) — ماده ۸۶ قانون تامین اجتماعی</div>
  <div class="card-b">
    <div style="background:#eef4fb;border:1px solid #bfdbfe;border-radius:8px;padding:12px;font-size:12.5px;line-height:2">
      <strong>قواعد اعمال‌شده در محاسبه فیش (خودکار):</strong><br>
      ۱) <strong>زیر ۱۸ سال</strong>: همه فرزندان (دختر و پسر) مشمول‌اند — ماده ۸۶ بند ۲.<br>
      ۲) <strong>فرزند پسر</strong>: در همان روز رسیدن به ۱۸ سال تمام قطع می‌شود؛ ماهِ تولد ۱۸سالگی «روزشمار» محاسبه می‌گردد. تنها استثنا: اشتغال منحصر به تحصیل (تا پایان تحصیل) یا ازکارافتادگی با گواهی کمیسیون ماده ۹۱.<br>
      ۳) <strong>فرزند دختر</strong>: تا قبل از ازدواج مشمول است؛ با ثبت ازدواج، حق اولاد از فیش‌های بعد قطع می‌شود. برای صحت‌سنجی، هر <strong>۶ ماه</strong> پیامک یادآوری «ارائه شناسنامه» به پرسنل و مسئول نیروی انسانی ارسال می‌شود.<br>
      ۴) <strong>سقف تعداد فرزند ندارد</strong> — طبق قانون حمایت از خانواده و جوانی جمعیت (۱۴۰۰)، محدودیت «دو فرزند» ماده ۸۶ ملغی است.<br>
      ۵) مبلغ هر فرزند = <strong>۳ برابر حداقل مزد روزانه</strong> (یا مبلغ دستی تنظیمات حقوق).<br>
      ۶) شرط <strong>۷۲۰ روز سابقه بیمه</strong> (ماده ۸۶ بند ۱) — از پایین همین صفحه قابل فعال‌سازی است (مبنا: سوابق بیمه درون‌ریزی‌شده).
    </div>

    <form method="GET" style="display:flex;gap:8px;align-items:flex-end;margin-top:12px;flex-wrap:wrap">
      <div><label>سال</label><input name="year" value="{{ $year }}" style="width:90px"></div>
      <div><label>ماه</label>
        <select name="month" style="width:120px">
          @for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($m==$month)>{{ \App\Models\Payslip::monthName($m) }}</option>@endfor
        </select>
      </div>
      <button class="btn btn-outline">نمایش</button>
    </form>
  </div>
</div>

{{-- قواعد قانونی قابل انتخاب --}}
<div class="card">
  <div class="card-h">⚙ قواعد قانونی حق اولاد این کارگاه</div>
  <div class="card-b">
    <form method="POST" action="{{ route('payroll.child-allowance.toggle-720') }}">
      @csrf
      <div style="display:flex;flex-direction:column;gap:14px">
        <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400">
          <input type="checkbox" name="require_720" value="1" style="width:18px;height:18px" @checked($require720)>
          اعمال شرط حداقل <strong>۷۲۰ روز سابقه پرداخت حق بیمه</strong> برای برقراری حق اولاد (ماده ۸۶ بند ۱)
          <span style="font-size:11.5px;color:var(--muted)">— مبنا: سوابق بیمه درون‌ریزی‌شده؛ پرسنل بدون سوابق درون‌ریزی‌شده با هشدار مشمول می‌ماند</span>
        </label>
        <div>
          <label style="font-weight:700;margin-bottom:6px;display:block">قاعده فرزندان دختر بالای ۱۸ سال (غیرمحصل):</label>
          <label style="display:flex;gap:6px;align-items:flex-start;margin:0 0 6px;font-weight:400">
            <input type="radio" name="daughter_rule" value="until_marriage" style="width:16px;height:16px;margin-top:3px" @checked($daughterRule === 'until_marriage')>
            <span><strong>تا زمان ازدواج مشمول بماند</strong> (پیش‌فرض — رویه متداول کارگاه‌ها برای فرزندان اناث؛ کنترل ۶ماهه شناسنامه از همین صفحه انجام می‌شود و با ثبت ازدواج، قطع می‌گردد)</span>
          </label>
          <label style="display:flex;gap:6px;align-items:flex-start;margin:0;font-weight:400">
            <input type="radio" name="daughter_rule" value="strict" style="width:16px;height:16px;margin-top:3px" @checked($daughterRule === 'strict')>
            <span><strong>قرائت سخت‌گیرانه ماده ۸۶</strong> (دختر نیز مانند پسر از ۱۸ سالگی قطع می‌شود مگر منحصراً مشغول به تحصیل یا ازکارافتاده باشد)</span>
          </label>
        </div>
        <div><button class="btn btn-gold">ذخیره قواعد</button> <span style="font-size:11.5px;color:var(--muted)">پس از تغییر، فیش‌های ماه جاری را «محاسبه مجدد» کنید.</span></div>
      </div>
    </form>
  </div>
</div>


{{-- یادآوری ۶ماهه دختران --}}
<div class="card">
  <div class="card-h">📨 کنترل ۶ماهه فرزندان دختر — ارائه شناسنامه ({{ $dueReminders->count() }} مورد در موعد)</div>
  <div class="card-b">
    @if($dueReminders->count())
    <table>
      <tr><th>پرسنل</th><th>فرزند دختر</th><th>تولد</th><th>سن</th><th>آخرین ارائه شناسنامه</th><th>آخرین پیامک</th><th>عملیات</th></tr>
      @foreach($dueReminders as $c)
      <tr>
        <td>{{ $c->personnel->full_name ?? '' }} (کد {{ $c->personnel->code ?? '' }})</td>
        <td><strong>{{ $c->full_name }}</strong></td>
        <td>{{ $c->birth_date ? \Morilog\Jalali\Jalalian::fromDateTime($c->birth_date)->format('Y/m/d') : '—' }}</td>
        <td>{{ $c->age_years !== null ? $c->age_years . ' سال' : '—' }}</td>
        <td>{{ $c->last_id_check_j ?? 'هرگز' }}</td>
        <td>{{ $c->last_reminder_at ? \Morilog\Jalali\Jalalian::fromDateTime($c->last_reminder_at)->format('Y/m/d') : 'هرگز' }}</td>
        <td style="display:flex;gap:6px;flex-wrap:wrap">
          <form method="POST" action="{{ route('payroll.child-allowance.checked', $c) }}">@csrf<button class="btn btn-sm btn-primary">✓ شناسنامه رویت شد — مجرد</button></form>
          <form method="POST" action="{{ route('payroll.child-allowance.married', $c) }}" style="display:flex;gap:4px" onsubmit="return confirm('ثبت ازدواج و قطع حق اولاد {{ $c->full_name }}؟')">
            @csrf<input name="marriage_date_j" placeholder="تاریخ ازدواج 1405/01/01" style="width:150px;padding:5px" required>
            <button class="btn btn-sm btn-danger">💍 ثبت ازدواج — قطع</button>
          </form>
        </td>
      </tr>
      @endforeach
    </table>
    <form method="POST" action="{{ route('payroll.child-allowance.reminders') }}" style="margin-top:12px">
      @csrf
      <button class="btn btn-gold">📱 ارسال پیامک یادآوری به پرسنل + مسئول نیروی انسانی ({{ $dueReminders->count() }} مورد)</button>
      <span style="font-size:11.5px;color:var(--muted)">متن پیامک: الزام ارائه شناسنامه دختر ظرف ۱۵ روز برای بررسی وضعیت تاهل — طبق ماده ۸۶</span>
    </form>
    @else
    <div style="color:var(--muted);font-size:13px">✓ همه فرزندان دختر در ۶ ماه اخیر کنترل شده‌اند یا موعد یادآوری‌شان نرسیده است.</div>
    @endif
  </div>
</div>

{{-- هشدار پسران در آستانه ۱۸ سالگی --}}
@if($soon18->count())
<div class="card">
  <div class="card-h">⏳ هشدار پیشگیرانه — پسرانی که ظرف ۶ ماه آینده ۱۸ ساله می‌شوند ({{ $soon18->count() }})</div>
  <div class="card-b">
    <table>
      <tr><th>پرسنل</th><th>فرزند پسر</th><th>تولد</th><th>تاریخ ۱۸سالگی (قطع خودکار)</th><th>روز باقی‌مانده</th></tr>
      @foreach($soon18 as $c)
      @php $e = \App\Services\ChildAllowanceService::eighteenthBirthday($c); @endphp
      <tr>
        <td>{{ $c->personnel->full_name ?? '' }}</td>
        <td><strong>{{ $c->full_name }}</strong></td>
        <td>{{ \Morilog\Jalali\Jalalian::fromDateTime($c->birth_date)->format('Y/m/d') }}</td>
        <td style="color:#b91c1c;font-weight:700">{{ \Morilog\Jalali\Jalalian::fromDateTime($e)->format('Y/m/d') }}</td>
        <td>{{ (int) now()->diffInDays($e) }} روز</td>
      </tr>
      @endforeach
    </table>
    <div style="font-size:11.5px;color:var(--muted);margin-top:8px">قطع در ماهِ تولد به صورت روزشمار و کاملاً خودکار انجام می‌شود — اگر فرزند «منحصراً مشغول به تحصیل» است، تیک آن را در پرونده پرسنل بزنید تا حق اولاد تا پایان تحصیل ادامه یابد.</div>
  </div>
</div>
@endif

{{-- وضعیت شمول همه پرسنل --}}
<div class="card">
  <div class="card-h">👨‍👩‍👧‍👦 وضعیت شمول حق اولاد — {{ \App\Models\Payslip::monthName($month) }} {{ $year }}</div>
  <div class="card-b">
    <table>
      <tr><th>کد</th><th>پرسنل</th><th>سابقه بیمه</th><th>فرزند</th><th>جنسیت</th><th>تولد</th><th>سن</th><th>وضعیت شمول (دلیل قانونی)</th><th>مبلغ این ماه (ریال)</th></tr>
      @foreach($rows as $row)
        @php $ev = $row['eval']; $p = $row['personnel']; $n = max(count($ev['details']), 1); @endphp
        @foreach($ev['details'] as $i => $c)
        <tr>
          @if($i === 0)
          <td rowspan="{{ $n }}">{{ $p->code }}</td>
          <td rowspan="{{ $n }}"><strong>{{ $p->full_name }}</strong></td>
          <td rowspan="{{ $n }}">
            @if($ev['insurance_days'] === null)
              <span style="color:var(--muted)">درون‌ریزی نشده</span>
            @else
              {{ number_format($ev['insurance_days']) }} روز
              {!! $ev['insurance_days'] >= 720 ? '<span style="color:#166534">✓</span>' : '<span style="color:#b91c1c">＜۷۲۰</span>' !!}
            @endif
          </td>
          @endif
          <td>{{ $c['name'] }}</td>
          <td>{{ $c['gender_label'] }}</td>
          <td>{{ $c['birth_jdate'] ?? '—' }}</td>
          <td>{{ $c['age_years'] !== null ? $c['age_years'] : '—' }}</td>
          <td style="font-size:11.5px;{{ $c['eligible'] ? 'color:#166534' : 'color:#b91c1c' }}">
            {{ $c['eligible'] ? '✓' : '✗' }} {{ $c['reason'] }}
            @if(!empty($c['warning']))<div style="color:#b45309">⚠ {{ $c['warning'] }}</div>@endif
          </td>
          <td class="money" style="font-weight:700">{{ number_format($c['amount']) }}@if($c['fraction'] > 0 && $c['fraction'] < 1) <span style="font-size:10px;color:var(--muted)">({{ round($c['fraction']*100) }}٪ ماه)</span>@endif</td>
        </tr>
        @endforeach
        <tr style="background:#f8fafc">
          <td colspan="8" style="text-align:left"><strong>جمع حق اولاد {{ $p->full_name }} — {{ $ev['count'] }} فرزند مشمول</strong></td>
          <td class="money"><strong>{{ number_format($ev['amount']) }}</strong></td>
        </tr>
      @endforeach
    </table>
  </div>
</div>

{{-- ═══ مدیریت گواهی تحصیلی + استرداد اضافه‌پرداخت ═══ --}}
<div class="card">
  <div class="card-h">🎓 گواهی تحصیلی فرزندان + استرداد اضافه‌پرداخت {!! \App\Services\LegalGuide::icon('wage.child') !!}</div>
  <div class="card-b">
    <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:10px;font-size:12px;line-height:2;margin-bottom:12px">
      ⚖ <strong>فرزند پسر بالای ۱۸ سال</strong> فقط با گواهی «اشتغال منحصر به تحصیل» مشمول حق اولاد می‌ماند (ماده ۸۶ بند ۲ ق.ت.ا) — گواهی هر سال تحصیلی را اینجا ثبت کنید (تاریخ اعتبار + فایل).<br>
      💰 اگر رویداد قطع (ازدواج دختر / پایان تحصیل پسر / ۱۸سالگی) با تاخیر ثبت شده و ماه‌هایی <strong>اضافه پرداخت</strong> شده باشد، مبلغ مازاد را ثبت کنید تا به‌عنوان بدهی پرسنل با رعایت سقف ¼ مزد (ماده ۴۴ ق.کار) از فیش‌های بعدی کسر شود.
    </div>
    <table>
      <tr><th>پرسنل</th><th>فرزند</th><th>جنسیت / سن</th><th>وضعیت تحصیل</th><th>ثبت گواهی تحصیلی</th><th>استرداد اضافه‌پرداخت</th></tr>
      @foreach($rows as $row)
        @php $p = $row['personnel']; @endphp
        @foreach($p->children as $child)
        <tr>
          <td>{{ $p->full_name }}</td>
          <td><strong>{{ $child->full_name }}</strong></td>
          <td>{{ $child->gender === 'female' ? 'دختر' : 'پسر' }}{{ $child->birth_date ? ' — ' . (int) $child->birth_date->diffInYears(now()) . ' سال' : '' }}</td>
          <td>
            {!! $child->is_student ? '<span class="badge b-green">🎓 محصل</span>' : '<span class="badge b-gray">غیرمحصل</span>' !!}
            @if($child->student_cert_file)<div><a href="{{ \App\Services\Media::url($child->student_cert_file) }}" target="_blank" style="font-size:11px">📎 فایل گواهی</a></div>@endif
            @if($child->student_cert_expire_j)
              <div style="font-size:10.5px;{{ $child->student_cert_expire_j < \Morilog\Jalali\Jalalian::now()->format('Y/m/d') ? 'color:var(--red);font-weight:700' : 'color:var(--muted)' }}">
                اعتبار تا {{ $child->student_cert_expire_j }}{{ $child->student_cert_expire_j < \Morilog\Jalali\Jalalian::now()->format('Y/m/d') ? ' — ⚠ منقضی!' : '' }}
              </div>
            @endif
          </td>
          <td>
            <form method="POST" action="{{ route('payroll.child-allowance.student-cert', $child) }}" enctype="multipart/form-data" style="display:flex;gap:4px;flex-wrap:wrap;align-items:center">
              @csrf
              <select name="is_student" style="padding:4px;width:92px">
                <option value="1" @selected($child->is_student)>محصل</option>
                <option value="0" @selected(!$child->is_student)>غیرمحصل</option>
              </select>
              <input name="student_cert_expire_j" value="{{ $child->student_cert_expire_j }}" placeholder="اعتبار: 1406/06/31" style="width:125px;padding:4px;direction:ltr;text-align:center">
              <input type="file" name="student_cert_file" accept=".pdf,.jpg,.jpeg,.png" style="width:140px;font-size:10px">
              <button class="btn btn-sm btn-primary">ثبت</button>
            </form>
          </td>
          <td>
            <button type="button" class="btn btn-sm btn-outline" style="color:var(--red)" onclick="var f=document.getElementById('rec{{ $child->id }}');f.style.display=f.style.display==='none'?'':'none'">💰 ثبت استرداد</button>
            <form id="rec{{ $child->id }}" method="POST" action="{{ route('payroll.child-allowance.recover', $child) }}" style="display:none;margin-top:6px;background:#fef2f2;border:1px solid #fca5a5;border-radius:6px;padding:8px"
                  onsubmit="return confirm('بدهی استرداد اضافه‌پرداخت ثبت شود؟ با رعایت سقف ¼ مزد از فیش‌های بعدی کسر می‌شود.')">
              @csrf
              <div style="display:flex;gap:4px;flex-wrap:wrap;align-items:center;font-size:11px">
                <input name="months" type="number" min="1" max="24" placeholder="چند ماه؟" required style="width:78px;padding:4px">
                <input name="monthly_amount" type="number" min="1" placeholder="حق اولاد ماهانه (ریال)" required style="width:150px;padding:4px">
                <input name="installment" type="number" min="0" placeholder="قسط کسر ماهانه (خالی=یکجا)" style="width:170px;padding:4px">
                <input name="note" placeholder="توضیح" style="width:110px;padding:4px">
                <button class="btn btn-sm btn-outline" style="color:var(--red)">ثبت بدهی</button>
              </div>
            </form>
          </td>
        </tr>
        @endforeach
      @endforeach
    </table>
  </div>
</div>

@endsection
