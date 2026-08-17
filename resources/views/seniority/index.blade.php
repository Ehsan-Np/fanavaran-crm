@extends('layouts.app')
@section('title', 'سنوات پرسنل (سوابق بیمه)')
@section('content')

<div class="grid g3" style="grid-template-columns:repeat(3,1fr);gap:12px">
  <div class="card"><div class="card-b" style="text-align:center"><div style="font-size:24px;font-weight:800">{{ $totals['people'] }}</div><div style="color:var(--muted);font-size:12px">پرسنل فعال</div></div></div>
  <div class="card"><div class="card-b" style="text-align:center"><div style="font-size:24px;font-weight:800;color:#1e3a5f">{{ $totals['with_history'] }}</div><div style="color:var(--muted);font-size:12px">دارای سوابق بیمه ثبت‌شده</div></div></div>
  <div class="card"><div class="card-b" style="text-align:center"><div style="font-size:20px;font-weight:800;color:#15803d">{{ number_format($totals['total_amount']) }}</div><div style="color:var(--muted);font-size:12px">جمع ذخیره سنوات (ریال)</div></div></div>
</div>

<div class="card">
  <div class="card-b toolbar" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
    <form method="POST" action="{{ route('seniority.workshop') }}" style="display:flex;gap:8px;align-items:flex-end;flex:1;min-width:420px;flex-wrap:wrap">
      @csrf
      <div style="flex:1;min-width:200px"><label>نام کارگاه شرکت (مبنای تطبیق سوابق) *</label>
        <input name="company_workshop_name" value="{{ $workshopName }}" required></div>
      <div style="min-width:190px"><label>شماره کارگاه (چندتا با کاما — ملاک قاطع)</label>
        <input name="company_workshop_code" value="{{ $workshopCode }}" placeholder="مثلاً 7633400001,9000490073" style="direction:ltr;text-align:center"></div>
      <button class="btn btn-primary">ذخیره</button>
    </form>
    <form method="POST" action="{{ route('seniority.rematch') }}" style="display:inline" onsubmit="return confirm('وضعیت «لحاظ در سنوات» همه سطرهای موجود بر اساس شماره/نام کارگاه فعلی بازتطبیق شود؟')">
      @csrf<button class="btn btn-outline" title="پس از تغییر نام/شماره کارگاه، سوابق قبلی را هم اصلاح می‌کند">🔄 بازتطبیق سوابق موجود</button>
    </form>
    <div style="flex-basis:100%;font-size:11.5px;color:var(--muted);margin-top:-4px">
      ⚖ منطق تطبیق: <strong>۱)</strong> شماره کارگاه سطر با شماره‌های ثبت‌شده مقایسه عددی می‌شود (صفر ابتدایی بی‌اثر) — در مغایرت نام، <strong>شماره کارگاه ملاک است</strong> · <strong>۲)</strong> اگر کد نبود، نام کارگاه تطبیق می‌شود · <strong>۳)</strong> سربازی/جبهه هرگز لحاظ نمی‌شود.
    </div>
    <a class="btn btn-outline" href="{{ route('seniority.export') }}">📤 خروجی اکسل سنوات</a>
    <form method="GET" style="display:flex;gap:8px;align-items:flex-end">
      <div><label>جستجو</label><input name="search" value="{{ request('search') }}" placeholder="نام، کد ملی..."></div>
      <button class="btn btn-primary">جستجو</button>
    </form>
  </div>
</div>

{{-- درون‌ریزی گروهی سوابق بیمه --}}
<div class="card" style="border:2px dashed #2c5282">
  <div class="card-h">📦 درون‌ریزی گروهی سوابق بیمه (چند فایل PDF یکجا)</div>
  <div class="card-b">
    <form method="POST" action="{{ route('seniority.bulk') }}" enctype="multipart/form-data"
          onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='⏳ در حال پردازش فایل‌ها... (بسته به تعداد ممکن است ۱-۲ دقیقه طول بکشد)';">
      @csrf
      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
        <div style="flex:1;min-width:260px">
          <label>فایل‌های «گزارش کلیه سوابق» تامین اجتماعی (تا ۴۰ فایل PDF)</label>
          <input type="file" name="files[]" accept=".pdf" multiple required>
        </div>
        <button class="btn btn-gold">📥 درون‌ریزی و تخصیص خودکار</button>
      </div>
      <div style="font-size:11.5px;color:var(--muted);line-height:2;margin-top:8px">
        صاحب هر فایل به‌صورت خودکار از روی اطلاعات داخل خود PDF شناسایی می‌شود — به ترتیب اولویت:
        <strong>۱) کد ملی</strong> ← <strong>۲) شماره بیمه</strong> ← <strong>۳) نام + تاریخ تولد</strong> ← <strong>۴) نام کامل</strong>.
        اگر شماره بیمه در پرونده پرسنل خالی باشد، از فایل تکمیل می‌شود. آپلود مجدد همان فایل، سوابق را به‌روزرسانی می‌کند (تکراری نمی‌سازد).
      </div>
    </form>

    @if(session('bulk_report'))
    <div style="margin-top:14px;overflow-x:auto">
      <table style="font-size:12.5px">
        <tr><th>فایل</th><th>وضعیت</th><th>تخصیص به</th><th>روش شناسایی</th><th>نتیجه</th></tr>
        @foreach(session('bulk_report') as $row)
        <tr>
          <td style="direction:ltr;text-align:right;font-size:11.5px">{{ $row['file'] }}</td>
          <td>{!! $row['status'] === 'ok' ? '<span style="color:#15803d;font-weight:700">✓ موفق</span>' : '<span style="color:#b91c1c;font-weight:700">✗ ناموفق</span>' !!}</td>
          <td>
            @if(!empty($row['person']))
              <a href="{{ route('seniority.show', $row['person_id']) }}"><strong>{{ $row['person'] }}</strong></a>
            @else — @endif
          </td>
          <td>{{ $row['method'] ?? '—' }}</td>
          <td style="font-size:11.5px">{{ $row['msg'] }}</td>
        </tr>
        @endforeach
      </table>
    </div>
    @endif
  </div>
</div>

<div class="card">
  <div class="card-h">💼 سنوات پرسنل بر اساس سوابق واقعی بیمه تامین اجتماعی (ماده ۲۴ قانون کار)</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>کد</th><th>نام و نام خانوادگی</th><th>سمت</th><th>روز کارکرد لحاظ‌شده</th><th>سنوات</th><th>مزد روزانه (ریال)</th><th>ذخیره سنوات (ریال)</th><th>عملیات</th></tr>
      @forelse($personnel as $p)
      <tr>
        <td>{{ $p->code }}</td>
        <td><strong>{{ $p->full_name }}</strong></td>
        <td style="font-size:12px">{{ $p->jobTitle->name ?? '—' }}</td>
        <td>{{ number_format($p->seniority['counted_days']) }}
          @if($p->seniority['all_days'] > $p->seniority['counted_days'])
            <span style="font-size:10px;color:var(--muted)">(کل بیمه: {{ number_format($p->seniority['all_days']) }})</span>
          @endif
        </td>
        <td>
          @php($b = $p->seniority['breakdown'])
          @if($p->seniority['counted_days'] > 0)
            <span class="badge b-blue">{{ $b['years'] }} سال و {{ $b['months'] }} ماه و {{ $b['days'] }} روز</span>
          @else
            <span style="color:var(--muted);font-size:12px">بدون سابقه ثبت‌شده</span>
          @endif
        </td>
        <td class="money">{{ number_format($p->seniority['daily_wage']) }}</td>
        <td class="money"><strong>{{ number_format($p->seniority['amount']) }}</strong></td>
        <td>
          <a class="btn btn-sm btn-gold" href="{{ route('seniority.show', $p) }}">پرونده سوابق + آپلود</a>
        </td>
      </tr>
      @empty
      <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px">پرسنلی یافت نشد</td></tr>
      @endforelse
    </table>
  </div>
</div>

<div class="card">
  <div class="card-b" style="font-size:12px;color:var(--muted);line-height:2.2">
    <strong style="color:var(--text)">📖 مبنای قانونی محاسبه:</strong><br>
    • <strong>ماده ۲۴ قانون کار:</strong> برای هر سال سابقه کار (متوالی یا متناوب)، معادل ۳۰ روز آخرین مزد به عنوان حق سنوات تعلق می‌گیرد.<br>
    • کارکرد کمتر از یک سال <strong>به نسبت روزهای کارکرد</strong> محاسبه می‌شود: (روزهای کارکرد ÷ ۳۶۵) × ۳۰ × مزد روزانه.<br>
    • مبنا «روزهای کارکرد واقعی در لیست بیمه» است — ماه‌هایی که کارگاه تعطیل بوده و لیست رد نشده (مثل ۳ ماه تعطیلی تابستان) خودبه‌خود صفر است و در سنوات حساب نمی‌شود.<br>
    • سوابق <strong>سربازی/جبهه</strong> جزو سابقه بیمه‌ای فرد است اما سابقه کار نزد این کارفرما نیست → به‌طور خودکار از محاسبه خارج می‌شود (قابل تغییر برای هر سطر).<br>
    • فقط سوابق «کارگاهی که نام آن در بالا ثبت شده» به‌طور خودکار لحاظ می‌شود؛ سوابق کارگاه‌های دیگر نمایش داده می‌شود ولی بدون تیک.
  </div>
</div>
@endsection
