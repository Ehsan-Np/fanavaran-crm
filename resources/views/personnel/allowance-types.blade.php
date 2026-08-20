@extends('layouts.app')
@section('title', 'بانک انواع مزایای مزدی — مدیریت گزینه‌های سایر سطوح مزدی')
@section('content')

<div class="card" style="margin-bottom:14px">
  <div class="card-b" style="font-size:12px;line-height:2.1;background:#eef4fb;border-radius:8px">
    🗂 <strong>بانک انواع مزایای مزدی:</strong> گزینه‌های بخش «💰 سایر سطوح مزدی» پروفایل پرسنل از اینجا مدیریت می‌شوند —
    نوع جدید بسازید، عنوان/ماهیت مالیاتی/بیمه/مبلغ پیشنهادی را ویرایش کنید یا نوعی را غیرفعال کنید (سابقه پرسنل حفظ می‌شود).
    هنگام ویرایش می‌توانید با تیک «اعمال به ردیف‌های متصل»، تغییرات را یکجا به همه پرسنلی که این نوع را دارند منتقل کنید — مبلغ فردی هر پرسنل و فیش‌های صادرشده دست‌نخورده می‌مانند.
    ⚖ ماهیت «رفاهی» = معاف از مالیات حقوق (آرای هیات عمومی دیوان عدالت اداری + بخشنامه ۲۰۰/۱۴۰۳/۳۹) | «شغلی» = مشمول مالیات م۸۳ ق.م.م.
  </div>
</div>

<div class="grid g2" style="grid-template-columns: 400px 1fr">
  {{-- ═══ افزودن نوع جدید ═══ --}}
  <div class="card" style="align-self:flex-start">
    <div class="card-h">➕ افزودن نوع مزایای جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('personnel.allowance-types.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>عنوان نوع * (یکتا)</label><input name="title" placeholder="مثلاً: فوق‌العاده بدی آب و هوا" required></div>
          <div><label>ماهیت مالیاتی *</label>
            <select name="nature">
              @foreach(\App\Models\PersonnelAllowance::NATURES as $nk => $nv)<option value="{{ $nk }}">{{ $nv }}</option>@endforeach
            </select>
          </div>
          <div><label>مبلغ پیشنهادی ماهانه (ریال — ۰ = بدون پیش‌فرض)</label><input name="default_amount" type="number" min="0" value="0"></div>
          <label style="display:flex;gap:8px;align-items:center;font-weight:400;font-size:12.5px;margin:0;cursor:pointer">
            <input type="checkbox" name="insurable" value="1" checked style="width:18px;height:18px"> پیش‌فرض مشمول کسر حق بیمه (م۳۰ ق.ت.ا)
          </label>
          <div><label>مبنای قانونی / توضیح (اختیاری)</label><input name="note" placeholder="طرح طبقه‌بندی مشاغل / توافق کارگاهی..."></div>
          <button class="btn btn-gold">➕ افزودن به بانک گزینه‌ها</button>
        </div>
      </form>
    </div>
  </div>

  {{-- ═══ فهرست و ویرایش انواع ═══ --}}
  <div class="card" style="align-self:flex-start">
    <div class="card-h">🗂 انواع ثبت‌شده ({{ $types->count() }})
      <a class="btn btn-sm btn-outline" href="{{ route('personnel.index') }}" style="margin-inline-start:auto">→ پرسنل</a>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>عنوان</th><th>ماهیت مالیاتی</th><th>بیمه</th><th>مبلغ پیشنهادی</th><th>استفاده</th><th>وضعیت</th><th></th></tr>
        @forelse($types as $t)
        <tr style="{{ $t->active ? '' : 'opacity:.55' }}">
          <td><strong>{{ $t->title }}</strong>@if($t->note)<div style="font-size:10.5px;color:var(--muted)">{{ $t->note }}</div>@endif</td>
          <td><span class="badge {{ $t->nature === 'welfare' ? 'b-green' : 'b-blue' }}" style="font-size:10.5px">{{ $t->nature === 'welfare' ? '🟢 رفاهی — معاف مالیات' : '🔵 شغلی — مشمول' }}</span></td>
          <td>{{ $t->insurable ? '✓ مشمول' : '— معاف' }}</td>
          <td class="money">{{ $t->default_amount > 0 ? number_format((float)$t->default_amount) : '—' }}</td>
          <td><span class="badge b-gray" style="font-size:10px">{{ $t->allowances_count }} پرسنل</span></td>
          <td><span class="badge {{ $t->active ? 'b-green' : 'b-gray' }}" style="font-size:10px">{{ $t->active ? 'فعال' : 'غیرفعال' }}</span></td>
          <td style="white-space:nowrap">
            <button type="button" class="btn btn-sm btn-outline" onclick="document.getElementById('editTy{{ $t->id }}').style.display='flex'">✏ ویرایش</button>
            <form method="POST" action="{{ route('personnel.allowance-types.destroy', $t) }}" style="display:inline"
                  onsubmit="return confirm('{{ $t->allowances_count > 0 ? "این نوع به {$t->allowances_count} ردیف پرسنلی متصل است — به‌جای حذف «غیرفعال» می‌شود. ادامه؟" : "نوع «{$t->title}» حذف شود؟" }}')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">🗑</button>
            </form>

            {{-- مودال ویرایش کامل نوع --}}
            <div id="editTy{{ $t->id }}" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:999;align-items:center;justify-content:center" onclick="if(event.target===this)this.style.display='none'">
              <div class="card" style="width:500px;max-width:94vw;margin:0;text-align:right" onclick="event.stopPropagation()">
                <div class="card-h">✏ ویرایش نوع — {{ $t->title }}</div>
                <div class="card-b">
                  <form method="POST" action="{{ route('personnel.allowance-types.update', $t) }}">
                    @csrf @method('PUT')
                    <div style="display:grid;gap:10px">
                      <div><label>عنوان * (یکتا)</label><input name="title" value="{{ $t->title }}" required></div>
                      <div><label>ماهیت مالیاتی *</label>
                        <select name="nature">
                          @foreach(\App\Models\PersonnelAllowance::NATURES as $nk => $nv)<option value="{{ $nk }}" @selected($t->nature==$nk)>{{ $nv }}</option>@endforeach
                        </select>
                      </div>
                      <div><label>مبلغ پیشنهادی ماهانه (ریال)</label><input name="default_amount" type="number" min="0" value="{{ (int)$t->default_amount }}"></div>
                      <label style="display:flex;gap:8px;align-items:center;font-weight:400;font-size:12.5px;margin:0;cursor:pointer">
                        <input type="checkbox" name="insurable" value="1" @checked($t->insurable) style="width:18px;height:18px"> مشمول کسر حق بیمه
                      </label>
                      <label style="display:flex;gap:8px;align-items:center;font-weight:400;font-size:12.5px;margin:0;cursor:pointer">
                        <input type="checkbox" name="active" value="1" @checked($t->active) style="width:18px;height:18px"> فعال (برداشتن تیک = خروج از فهرست انتخاب، بدون حذف سابقه)
                      </label>
                      <div><label>مبنای قانونی / توضیح</label><input name="note" value="{{ $t->note }}"></div>
                      @if($t->allowances_count > 0)
                      <label style="display:flex;gap:8px;align-items:flex-start;font-weight:400;font-size:12px;margin:0;cursor:pointer;background:#fffbeb;border:1px solid #fcd34d;border-radius:8px;padding:9px">
                        <input type="checkbox" name="propagate" value="1" style="width:18px;height:18px;margin-top:2px;flex-shrink:0">
                        <span><strong>اعمال گروهی به {{ $t->allowances_count }} ردیف متصلِ پرسنل</strong><br>
                        <span style="color:#92400e;font-size:11px">عنوان، ماهیت مالیاتی و وضعیت بیمه ردیف‌های موجود هم به‌روزرسانی می‌شود — مبلغ فردی هر پرسنل و فیش‌های صادرشده (اسنپ‌شات) دست‌نخورده می‌مانند؛ فیش‌های ماه جاری را دوباره محاسبه کنید.</span></span>
                      </label>
                      @endif
                      <div style="display:flex;gap:8px">
                        <button class="btn btn-gold" style="flex:1">💾 ذخیره ویرایش</button>
                        <button type="button" class="btn btn-outline" onclick="document.getElementById('editTy{{ $t->id }}').style.display='none'">انصراف</button>
                      </div>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:24px">نوعی ثبت نشده — با اولین بازدید، الگوهای پیش‌فرض کاشته می‌شوند.</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
@endsection
