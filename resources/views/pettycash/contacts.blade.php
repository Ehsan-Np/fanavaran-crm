@extends('layouts.app')
@section('title', 'دفترچه مخاطبین تنخواه — ' . $fund->name)
@section('content')

{{-- (v5.39) دفترچه حساب مخاطبین تنخواه:
     ۱) واریزکنندگان به حساب من (حقوق/شارژ/مساعده/قرض...)
     ۲) دریافت‌کنندگان پول از من (کارت‌به‌کارت/انتقال)
     + شماره‌های بدون نام (استخراج از صورتحساب) + استعلام نام صاحب کارت/شبا با زحل --}}

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;font-size:12.5px">
    <span>👥 <b>دفترچه مخاطبین تنخواه «{{ $fund->name }}»</b> — تنخواه‌دار: {{ $fund->holder->full_name ?? '' }}</span>
    <a class="btn btn-sm btn-outline" href="{{ route('pettycash.show', $fund) }}">↩ دفتر تنخواه</a>
    @if(!$zohalReady)
    <span class="badge b-gold" title="برای استعلام خودکار نام صاحب کارت/شبا، توکن API زحل را در تنظیمات وارد کنید">⚠ توکن زحل تنظیم نشده — استعلام غیرفعال</span>
    @else
    <span class="badge b-green">🔍 استعلام زحل فعال</span>
    @endif
  </div>
</div>

{{-- ═══ شماره‌های بدون نام: استخراج‌شده از صورتحساب‌ها — استعلام همه یا انتخابی ═══ --}}
<div class="card" style="border:2px solid #b45309;background:#fffdf5">
  <div class="card-h">🔍 شماره‌های کارت / شبا بدون نام ({{ $unknownNumbers->count() }})
    <span style="font-weight:400;font-size:11.5px;color:var(--muted)">— شماره‌هایی که نام صاحبشان هنوز مشخص نیست؛ همه یا موارد دلخواه را با زحل استعلام کنید</span>
  </div>
  <div class="card-b">
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px">
      <form method="POST" action="{{ route('pettycash.collect-numbers', $fund) }}" style="display:inline">
        @csrf
        <button class="btn btn-sm btn-outline" title="جمع‌آوری شماره‌های طرف مقابل از تراکنش‌ها + ساخت خودکار مخاطب برای شماره‌های دارای نام + ادغام هم‌نام‌ها">🔄 همگام‌سازی خودکار مخاطبین از تراکنش‌ها</button>
      </form>
      @if($unknownNumbers->count())
      <button form="inqForm" class="btn btn-sm btn-primary" name="all" value="1"
              onclick="document.querySelectorAll('.numChk').forEach(c=>c.checked=false)"
              title="استعلام نام صاحب همه شماره‌های بدون نام از زحل">🔍 استعلام همه ({{ $unknownNumbers->count() }})</button>
      <button form="inqForm" class="btn btn-sm btn-gold" title="فقط شماره‌های تیک‌خورده استعلام می‌شوند">🔍 استعلام انتخابی‌ها</button>
      @endif
    </div>
    @if($unknownNumbers->count())
    <form method="POST" action="{{ route('pettycash.inquire-numbers', $fund) }}" id="inqForm">@csrf</form>
    <div style="overflow-x:auto">
      <table style="font-size:12px">
        <tr><th style="width:34px"><input type="checkbox" id="numAll" style="width:15px;height:15px"></th>
            <th>نوع</th><th>شماره</th><th>بانک</th><th>وضعیت استعلام</th><th>ثبت دستی نام / حذف</th></tr>
        @foreach($unknownNumbers as $n)
        <tr>
          <td style="text-align:center"><input type="checkbox" class="numChk" name="number_ids[]" value="{{ $n->id }}" form="inqForm" style="width:15px;height:15px"></td>
          <td>{{ $n->typeLabel() }}</td>
          <td style="direction:ltr;font-family:monospace">{{ $n->pretty() }}</td>
          <td>{{ $n->bank_name ?: '—' }}</td>
          <td>
            <span class="badge {{ $n->inquiry_status === 'failed' ? 'b-red' : 'b-gray' }}">{{ $n->statusLabel() }}</span>
            @if($n->inquiry_message)<br><span style="font-size:10.5px;color:var(--red)">{{ $n->inquiry_message }}</span>@endif
          </td>
          <td style="white-space:nowrap">
            {{-- (v5.41) استعلام تکی همین شماره از زحل --}}
            @if(in_array($n->number_type, ['card', 'iban']))
            <button class="btn btn-sm btn-primary" form="inq1F{{ $n->id }}" title="استعلام نام صاحب همین شماره از زحل — پس از استعلام، مخاطب خودکار ساخته و حساب‌های هم‌نام ادغام می‌شوند">🔍 استعلام</button>
            @endif
            <input name="owner_name" placeholder="نام صاحب (دستی)" form="mnF{{ $n->id }}" style="font-size:11.5px;width:120px">
            <button class="btn btn-sm btn-outline" form="mnF{{ $n->id }}">💾</button>
            <button class="btn btn-sm btn-danger" form="delNF{{ $n->id }}" onclick="return confirm('حذف این شماره از دفترچه؟')">🗑</button>
          </td>
        </tr>
        @endforeach
      </table>
    </div>
    @else
    <div style="color:var(--muted);font-size:12.5px">شماره بدون نامی وجود ندارد — با دکمه «همگام‌سازی خودکار» شماره‌های طرف مقابل تراکنش‌ها استخراج می‌شوند.</div>
    @endif
    <div style="font-size:11px;color:var(--muted);margin-top:8px;line-height:1.9">
      🔀 <b>ادغام خودکار حساب‌های یک شخص:</b> پس از هر استعلام موفق، اگر نام دریافتی با مخاطب موجود یکسان باشد، شماره جدید خودکار زیر همان «مخاطب اصلی» قرار می‌گیرد (نه مخاطب تکراری) — تمام مراودات مالی یک شخص یک‌جا و فقط حساب‌ها تفکیک‌شده‌اند.
    </div>
  </div>
</div>

{{-- فرم‌های مستقل ثبت دستی نام / حذف / استعلام تکی شماره (الگوی معتبر form="") --}}
@foreach($unknownNumbers as $n)
<form id="mnF{{ $n->id }}" method="POST" action="{{ route('pettycash.contact-numbers.update', [$fund, $n]) }}">@csrf @method('PUT')</form>
<form id="delNF{{ $n->id }}" method="POST" action="{{ route('pettycash.contact-numbers.destroy', [$fund, $n]) }}">@csrf @method('DELETE')</form>
<form id="inq1F{{ $n->id }}" method="POST" action="{{ route('pettycash.inquire-numbers', $fund) }}">@csrf<input type="hidden" name="number_ids[]" value="{{ $n->id }}"></form>
@endforeach

<div class="grid g2" style="grid-template-columns:380px 1fr;align-items:start">
  <div>
    {{-- ➕ افزودن مخاطب --}}
    <div class="card">
      <div class="card-h">➕ افزودن مخاطب به دفترچه</div>
      <div class="card-b">
        <form method="POST" action="{{ route('pettycash.contacts.store', $fund) }}">
          @csrf
          <div style="display:grid;gap:10px">
            <div><label>نام و نام خانوادگی *</label><input name="name" required placeholder="مثلاً: علی محمدی"></div>
            <div><label>نوع مخاطب *</label>
              <select name="kind" required>
                @foreach(\App\Models\PettyCashContact::KINDS as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
              </select>
            </div>
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>نسبت / سمت</label><input name="relation" placeholder="حسابدار شرکت / دوست / فروشنده"></div>
              <div style="flex:1"><label>موبایل</label><input name="mobile" style="direction:ltr;text-align:center"></div>
            </div>
            <div><label>شماره کارت / شبا / حساب (هر خط یک شماره)</label>
              <textarea name="numbers" rows="2" placeholder="6037991234567890&#10;IR120620000000246388553648" style="direction:ltr;text-align:left;font-family:monospace"></textarea>
            </div>
            <div><label>یادداشت</label><textarea name="notes" rows="2"></textarea></div>
            <button class="btn btn-gold">➕ افزودن مخاطب</button>
          </div>
        </form>
      </div>
    </div>

    {{-- ➕ افزودن شماره تکی --}}
    <div class="card">
      <div class="card-h">💳 افزودن شماره کارت / شبا</div>
      <div class="card-b">
        <form method="POST" action="{{ route('pettycash.contact-numbers.store', $fund) }}">
          @csrf
          <div style="display:grid;gap:10px">
            <div><label>شماره کارت / شبا / حساب *</label><input name="number" required style="direction:ltr;text-align:center;font-family:monospace" placeholder="6037... یا IR..."></div>
            <div><label>متعلق به مخاطب</label>
              <select name="contact_id">
                <option value="">— بعداً با استعلام مشخص شود —</option>
                @foreach($contacts as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
              </select>
            </div>
            <button class="btn btn-primary">💾 ثبت شماره</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  {{-- ═══ فهرست مخاطبین: دو بخش واریزکننده / دریافت‌کننده ═══ --}}
  <div class="card">
    <div class="card-h">👥 مخاطبین ({{ $contacts->total() }})
      <form method="GET" style="margin-right:auto;display:flex;gap:6px;align-items:center">
        <a href="{{ route('pettycash.contacts', $fund) }}" class="btn btn-sm {{ !request('kind') ? 'btn-primary' : 'btn-outline' }}">همه</a>
        <a href="{{ route('pettycash.contacts', [$fund, 'kind' => 'payer']) }}" class="btn btn-sm {{ request('kind')=='payer' ? 'btn-primary' : 'btn-outline' }}">📥 واریزکنندگان به حساب من</a>
        <a href="{{ route('pettycash.contacts', [$fund, 'kind' => 'receiver']) }}" class="btn btn-sm {{ request('kind')=='receiver' ? 'btn-primary' : 'btn-outline' }}">📤 دریافت‌کنندگان از من</a>
        {{-- (v5.39) صفحه‌بندی انتخابی --}}
        <select name="per_page" onchange="this.form.submit()" style="width:auto;font-size:11.5px" title="تعداد در هر صفحه">
          @foreach($perPageOptions as $pp)<option value="{{ $pp }}" @selected((int)request('per_page', 100) === $pp)>{{ $pp }} در صفحه</option>@endforeach
        </select>
        @if(request('kind'))<input type="hidden" name="kind" value="{{ request('kind') }}">@endif
      </form>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table style="font-size:12px">
        <tr><th>نام</th><th>نوع</th><th>نسبت</th><th>شماره‌ها (کارت/شبا) + نام استعلام‌شده</th><th>تراکنش‌ها</th><th>جمع واریز به من</th><th>جمع پرداخت من</th><th>اقدام</th></tr>
        @forelse($contacts as $c)
        @php $s = $sums[$c->id] ?? null; @endphp
        <tr>
          <td style="min-width:150px">
            {{-- (v5.41) لینک به پروفایل مخاطب: وضعیت کامل واریز/دریافت + همه حساب‌ها --}}
            <a href="{{ route('pettycash.contacts.show', [$fund, $c]) }}" class="btn btn-sm btn-primary" style="margin-bottom:3px;width:100%" title="پروفایل کامل: جمع واریز/دریافت + ریز مراودات">👤 {{ $c->name }}</a>
            <input name="name" value="{{ $c->name }}" form="cF{{ $c->id }}" required style="font-size:11px;width:100%" title="ویرایش نام">
          </td>
          <td style="min-width:120px">
            <select name="kind" form="cF{{ $c->id }}" style="font-size:11.5px">
              @foreach(\App\Models\PettyCashContact::KINDS as $k => $lbl)<option value="{{ $k }}" @selected($c->kind === $k)>{{ $lbl }}</option>@endforeach
            </select>
          </td>
          <td style="min-width:100px"><input name="relation" value="{{ $c->relation }}" form="cF{{ $c->id }}" style="font-size:11.5px;width:100%"></td>
          <td style="text-align:right">
            @forelse($c->numbers as $n)
            <div style="display:flex;gap:6px;align-items:center;padding:2px 0;border-bottom:1px dashed var(--border)">
              <span style="direction:ltr;font-family:monospace;font-size:11px">{{ $n->pretty() }}</span>
              @if($n->bank_name)<span class="badge b-gray" style="font-size:10px">{{ $n->bank_name }}</span>@endif
              @if($n->owner_name)<span class="badge {{ $n->inquiry_status === 'ok' ? 'b-green' : 'b-blue' }}" style="font-size:10px"
                    title="{{ $n->inquiry_status === 'ok' ? 'استعلام‌شده از زحل — ' . optional($n->inquired_at)->format('Y-m-d H:i') : 'نام ثبت دستی' }}">👤 {{ $n->owner_name }}</span>@endif
              <button style="background:none;border:none;color:var(--red);cursor:pointer;font-size:12px;padding:0" form="delNF2{{ $n->id }}"
                      onclick="return confirm('حذف این شماره؟')" title="حذف شماره">✗</button>
            </div>
            @empty<span style="color:var(--muted);font-size:11px">شماره‌ای ثبت نشده</span>@endforelse
          </td>
          <td>{{ $c->txns_count }}</td>
          <td style="color:var(--green);font-weight:700">{{ $s ? number_format((float)$s->dep) : '—' }}</td>
          <td style="color:var(--red);font-weight:700">{{ $s ? number_format((float)$s->wd) : '—' }}</td>
          <td style="white-space:nowrap">
            <button class="btn btn-sm btn-gold" form="cF{{ $c->id }}">💾</button>
            <a class="btn btn-sm btn-outline" href="{{ route('audit.history', ['contact', $c->id]) }}" title="تاریخچه کامل این مخاطب">🕐</a>
            <button class="btn btn-sm btn-danger" form="delCF{{ $c->id }}" onclick="return confirm('حذف مخاطب «{{ $c->name }}»؟ تراکنش‌های متصل آزاد می‌شوند.')">🗑</button>
          </td>
        </tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px">مخاطبی ثبت نشده — از فرم سمت راست اضافه کنید</td></tr>
        @endforelse
      </table>
    </div>
    @if($contacts->hasPages())<div class="card-b">{{ $contacts->links() }}</div>@endif
  </div>
</div>

{{-- فرم‌های مستقل ویرایش/حذف مخاطبین و شماره‌ها --}}
@foreach($contacts as $c)
<form id="cF{{ $c->id }}" method="POST" action="{{ route('pettycash.contacts.update', [$fund, $c]) }}">@csrf @method('PUT')</form>
<form id="delCF{{ $c->id }}" method="POST" action="{{ route('pettycash.contacts.destroy', [$fund, $c]) }}">@csrf @method('DELETE')</form>
@foreach($c->numbers as $n)
<form id="delNF2{{ $n->id }}" method="POST" action="{{ route('pettycash.contact-numbers.destroy', [$fund, $n]) }}">@csrf @method('DELETE')</form>
@endforeach
@endforeach

<script>
(function () {
  var all = document.getElementById('numAll');
  if (all) all.addEventListener('change', function () {
    document.querySelectorAll('.numChk').forEach(function (c) { c.checked = all.checked; });
  });
})();
</script>
@endsection
