@extends('layouts.app')
@section('title', 'صورتحساب بانکی تنخواه — ' . $fund->name)
@section('content')

{{-- (v5.31) صورتحساب بانکی درون‌ریزی‌شده تنخواه:
     تفکیک نوع تراکنش + فیلترها + انتخاب گروهی چند پرداخت → یک هزینه سرجمع --}}

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="font-size:12.5px;line-height:2;display:flex;gap:14px;flex-wrap:wrap;align-items:center">
    <span>🏦 <b>{{ $statement->bank_name }}</b> — حساب <b style="direction:ltr">{{ $statement->account_no }}</b></span>
    @if($statement->holder_name)<span>👤 {{ $statement->holder_name }}</span>@endif
    @if($statement->from_jdate)<span>📅 {{ $statement->from_jdate }} تا {{ $statement->to_jdate }}</span>@endif
    <span>📄 {{ $statement->original_name }}</span>
    <span class="badge b-blue">{{ number_format($stats['total']) }} تراکنش</span>
    @if((int)$statement->dupes_count > 0)<span class="badge b-gold">{{ number_format((int)$statement->dupes_count) }} تکراری حذف شد</span>@endif
    <a class="btn btn-sm btn-outline" href="{{ route('pettycash.show', $fund) }}">↩ بازگشت به تنخواه</a>
    <a class="btn btn-sm btn-gold" href="{{ route('pettycash.report', $fund) }}">📊 گزارش دوره‌ای</a>
    <a class="btn btn-sm btn-primary" href="{{ route('pettycash.contacts', $fund) }}" title="دفترچه واریزکنندگان و دریافت‌کنندگان + استعلام کارت/شبا زحل">👥 دفترچه مخاطبین</a>
    {{-- (v5.42) استخراج مخاطبین با یک دکمه: بررسی کامل صورتحساب ← ساخت خودکار نام‌دارها ← ناشناس‌ها آماده استعلام --}}
    <form method="POST" action="{{ route('pettycash.statement.extract-contacts', [$fund, $statement]) }}" style="display:inline">
      @csrf
      <button class="btn btn-sm btn-gold" title="بررسی خودکار کل صورتحساب: شماره‌های کارت/شبا/حساب استخراج، مخاطبین نام‌دار ساخته و ناشناس‌ها برای استعلام زحل آماده می‌شوند">👥 استخراج مخاطبین از صورتحساب</button>
    </form>
    <a class="btn btn-sm btn-danger" href="{{ route('pettycash.reconcile', $fund) }}" title="مغایرت‌گیری شارژ دفتری با واریزهای این صورتحساب">⚖ مغایرت‌گیری</a>
    <a class="btn btn-sm btn-outline" href="{{ route('pettycash.ledger') }}" title="تفکیک خودکار سال ← شماره حساب ← ماه شمسی">🗂 آرشیو تفکیکی</a>
    <a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.statement', [$fund, $statement, 'xlsx']) }}" title="خروجی Excel با تفکیک انواع">📊 Excel</a>
    <a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.statement', [$fund, $statement, 'pdf']) }}" title="خروجی PDF">📄 PDF</a>
  </div>
</div>

{{-- آمار تفکیکی نوع تراکنش — کلیک = فیلتر --}}
<div class="card">
  <div class="card-h">🏷 تفکیک انواع تراکنش (کلیک روی هر نوع = فیلتر جدول)</div>
  <div class="card-b" style="display:flex;gap:8px;flex-wrap:wrap">
    <a href="{{ route('pettycash.statement', [$fund, $statement]) }}" class="btn btn-sm {{ request('kind') ? 'btn-outline' : 'btn-primary' }}">همه ({{ number_format($stats['total']) }})</a>
    @foreach($byKind as $kind => $s)
    <a href="{{ route('pettycash.statement', [$fund, $statement, 'kind' => $kind]) }}"
       class="btn btn-sm {{ request('kind') === $kind ? 'btn-primary' : 'btn-outline' }}"
       title="واریز: {{ number_format($s['deposit']) }} | برداشت: {{ number_format($s['withdrawal']) }} ریال">
      {{ \App\Services\BankTxnClassifier::label($kind) }} ({{ number_format($s['count']) }})
    </a>
    @endforeach
  </div>
  <div class="card-b" style="display:flex;gap:14px;flex-wrap:wrap;font-size:12.5px;border-top:1px solid var(--border)">
    <span>📥 جمع واریزها: <b style="color:var(--green)">{{ number_format($stats['deposits']) }}</b> ریال</span>
    <span>📤 جمع برداشت‌ها: <b style="color:var(--red)">{{ number_format($stats['withdrawals']) }}</b> ریال</span>
    <span>🔗 متصل به هزینه: <b>{{ number_format($stats['assigned']) }}</b> تراکنش</span>
    <span>🏷 دسته‌بندی‌شده: <b>{{ number_format($stats['categorized']) }}</b></span>
    {{-- فیلترهای تکمیلی --}}
    <form method="GET" style="display:flex;gap:6px;align-items:center;margin-right:auto;flex-wrap:wrap">
      @if(request('kind'))<input type="hidden" name="kind" value="{{ request('kind') }}">@endif
      <select name="dir" onchange="this.form.submit()" style="width:auto">
        <option value="">واریز و برداشت</option>
        <option value="in" @selected(request('dir')==='in')>فقط واریزها</option>
        <option value="out" @selected(request('dir')==='out')>فقط برداشت‌ها</option>
      </select>
      <select name="jmonth" onchange="this.form.submit()" style="width:auto">
        <option value="">همه ماه‌ها</option>
        @foreach($months as $m)
          @php $jm = \App\Services\BankTxnClassifier::jmonth($m . '/01'); @endphp
          <option value="{{ $m }}" @selected(request('jmonth')===$m)>{{ $jm['label'] ?? $m }}</option>
        @endforeach
      </select>
      {{-- (v5.39) فیلتر دسته‌بندی دلیل واریز --}}
      <select name="deposit_category" onchange="this.form.submit()" style="width:auto">
        <option value="">همه دسته‌بندی‌های واریز</option>
        @foreach($depositCategories as $k => $lbl)
          <option value="{{ $k }}" @selected(request('deposit_category')===$k)>{{ $lbl }}</option>
        @endforeach
      </select>
      {{-- (v5.39) صفحه‌بندی انتخابی ۵۰/۱۰۰/۲۵۰/۵۰۰/۱۰۰۰ — پیش‌فرض ۱۰۰ --}}
      <select name="per_page" onchange="this.form.submit()" style="width:auto" title="تعداد تراکنش در هر صفحه">
        @foreach($perPageOptions as $pp)
          <option value="{{ $pp }}" @selected((int)request('per_page', 100) === $pp)>{{ $pp }} در صفحه</option>
        @endforeach
      </select>
      <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400;font-size:12px">
        <input type="checkbox" name="unassigned" value="1" @checked(request('unassigned')) onchange="this.form.submit()" style="width:auto"> فقط ثبت‌نشده‌ها
      </label>
    </form>
  </div>
</div>

{{-- فرم هزینه سرجمع: تراکنش‌های تیک‌خورده → یک هزینه --}}
@if($isHolder || $isFinance)
<form method="POST" action="{{ route('pettycash.grouped-expense', $fund) }}" id="groupForm">
  @csrf
  <div class="card" style="border:2px solid var(--accent);background:#fffdf5">
    <div class="card-h">🧾 ثبت هزینه سرجمع از تراکنش‌های انتخابی
      <span style="font-weight:400;font-size:11.5px;color:var(--muted)">— مثال: ۱۰ خرید بنزین را تیک بزنید و با عنوان «بنزین» یک هزینه با ریز اقلام ثبت کنید</span>
    </div>
    <div class="card-b" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
      <div style="flex:2;min-width:220px"><label>عنوان هزینه سرجمع *</label><input name="title" placeholder="مثلاً: هزینه بنزین اسفند ماه" required></div>
      <div style="flex:1;min-width:150px"><label>دسته</label>
        <select name="category">@foreach($categories as $c)<option>{{ $c }}</option>@endforeach</select>
      </div>
      <div style="flex:2;min-width:200px"><label>توضیح (اختیاری)</label><input name="description"></div>
      <div style="text-align:center">
        <div style="font-size:11.5px;color:var(--muted)">انتخاب‌شده: <b id="selCount">0</b> قلم</div>
        <div style="font-size:13px;font-weight:800;color:var(--navy)"><span id="selSum">0</span> ریال</div>
      </div>
      <button class="btn btn-gold" id="groupBtn" disabled>🧾 ثبت هزینه سرجمع</button>
    </div>
    {{-- (v5.38) تعمیم تراکنش‌های انتخابی به هزینه سرجمع موجود — بدون ساخت هزینه جدید --}}
    @if($groupedExpenses->count())
    <div class="card-b" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;border-top:1px dashed var(--border);background:#f8fbff">
      <div style="flex:2;min-width:260px">
        <label>➕ یا افزودن تراکنش‌های انتخابی به هزینه سرجمع موجود</label>
        <select name="expense_id" id="attachTarget">
          <option value="">— انتخاب هزینه سرجمع مقصد —</option>
          @foreach($groupedExpenses as $ge)
          <option value="{{ $ge->id }}" @disabled($ge->period_id)>#{{ $ge->id }} — {{ $ge->title }} ({{ $ge->items_count }} قلم — {{ number_format((float)$ge->amount) }} ریال){{ $ge->period_id ? ' — 🔒 دوره بسته' : '' }}</option>
          @endforeach
        </select>
      </div>
      <button class="btn btn-primary" id="attachBtn" disabled formnovalidate
              formaction="{{ route('pettycash.attach-txns', $fund) }}"
              onclick="if(!document.getElementById('attachTarget').value){alert('ابتدا هزینه سرجمع مقصد را انتخاب کنید.');return false;}">➕ افزودن به این سرجمع</button>
      <div style="font-size:11px;color:var(--muted);flex-basis:100%">مبلغ، تعداد اقلام و بازه تاریخ هزینه مقصد خودکار بازمحاسبه می‌شود؛ اگر هزینه قبلاً تایید شده باشد، برای بازبینی مجدد به صف حسابداری برمی‌گردد.</div>
    </div>
    @endif
  </div>

<div class="card">
  <div class="card-h">گردش‌های صورتحساب (صفحه {{ $txns->currentPage() }} از {{ $txns->lastPage() }} — {{ number_format($txns->total()) }} تراکنش)
    <label style="font-weight:400;font-size:12px;display:inline-flex;gap:5px;align-items:center;margin-right:10px">
      <input type="checkbox" id="checkAll" style="width:16px;height:16px"> انتخاب همه برداشت‌های قابل‌ثبت
    </label>
  </div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12px">
      <tr>
        <th style="width:34px"></th>
        <th>ردیف</th><th>تاریخ</th><th>زمان</th><th>نوع تراکنش</th><th>شرح بانک</th>
        <th>👤 نام صاحب شماره کارت / شماره شبا</th>
        <th>🏷 دسته‌بندی / مخاطب / توضیح</th>
        <th>✏️ عنوان هزینه‌کرد</th>
        <th>واریز (ریال)</th><th>برداشت (ریال)</th><th>مانده</th><th>وضعیت</th>
      </tr>
      @forelse($txns as $t)
      <tr @if($t->expense_id) style="background:#f0fdf4" @elseif((float)$t->deposit > 0 && $t->deposit_category) style="background:#f0f7ff" @endif>
        <td style="text-align:center">
          @if((float)$t->withdrawal > 0 && !$t->expense_id)
            <input type="checkbox" class="txnChk" name="txn_ids[]" value="{{ $t->id }}" data-amount="{{ (int)$t->withdrawal }}" style="width:16px;height:16px">
          @endif
        </td>
        <td>{{ $t->row_no }}</td>
        <td style="white-space:nowrap">{{ $t->jdate }}</td>
        <td style="direction:ltr">{{ $t->time }}</td>
        <td style="white-space:nowrap">{{ $t->kindLabel() }}</td>
        <td style="text-align:right;max-width:230px">{{ $t->description }}
          @if($t->serial)<br><span style="font-size:10px;color:var(--muted)">رهگیری: {{ $t->serial }}</span>@endif
        </td>
        {{-- (v5.39) نام صاحب شماره کارت/شبا طرف مقابل — از استعلام زحل یا دفترچه --}}
        <td style="min-width:120px;text-align:right">
          @if($t->counterparty_name)
            <span class="badge b-green" title="{{ $t->counterparty_no ? 'شماره: ' . $t->counterparty_no : '' }}">👤 {{ $t->counterparty_name }}</span>
          @elseif($t->counterparty_no)
            <span style="direction:ltr;font-family:monospace;font-size:10.5px" title="نام هنوز استعلام نشده — از «دفترچه مخاطبین ← استعلام زحل»">{{ $t->counterparty_no }}</span>
            <br><span style="font-size:10px;color:var(--muted)">استعلام‌نشده</span>
          @else
            <span style="color:var(--muted)">—</span>
          @endif
        </td>
        {{-- (v5.39) دسته‌بندی دلیل واریز/برداشت + مخاطب + توضیح کاربر — ثبت درجا --}}
        <td style="min-width:180px">
          <div style="display:grid;gap:3px">
            <select name="deposit_category" form="clsF{{ $t->id }}" style="font-size:11px"
                    title="{{ (float)$t->deposit > 0 ? 'دلیل واریز به حساب من (حقوق/تنخواه/مساعده/قرض...)' : 'دسته‌بندی پرداخت' }}">
              <option value="">— دسته‌بندی —</option>
              @foreach($depositCategories as $k => $lbl)
                <option value="{{ $k }}" @selected($t->deposit_category === $k)>{{ $lbl }}</option>
              @endforeach
            </select>
            <select name="contact_id" form="clsF{{ $t->id }}" style="font-size:11px"
                    title="{{ (float)$t->deposit > 0 ? 'چه کسی به حساب من واریز کرده؟' : 'به چه کسی پرداخت کرده‌ام؟' }}">
              <option value="">— مخاطب ({{ (float)$t->deposit > 0 ? 'واریزکننده' : 'دریافت‌کننده' }}) —</option>
              @foreach($contacts as $c)
                <option value="{{ $c->id }}" @selected((int)$t->contact_id === $c->id)>{{ $c->name }}</option>
              @endforeach
            </select>
            <div style="display:flex;gap:3px">
              <input name="user_note" value="{{ $t->user_note }}" placeholder="توضیحات..." form="clsF{{ $t->id }}" style="font-size:11px;flex:1"
                     onkeydown="if(event.key==='Enter'){event.preventDefault();document.getElementById('clsF{{ $t->id }}').submit();}">
              <button class="btn btn-sm btn-outline" form="clsF{{ $t->id }}" style="padding:1px 7px" title="ذخیره دسته‌بندی/مخاطب/توضیح">💾</button>
            </div>
          </div>
        </td>
        {{-- (v5.32) عنوان هزینه‌کرد دقیق — ثبت درجا با فرم مستقل (الگوی معتبر form="") --}}
        <td style="min-width:130px">
          <input name="label" value="{{ $t->label }}" placeholder="مثلاً: بنزین وانت"
                 form="lblF{{ $t->id }}" style="font-size:11.5px;width:120px"
                 onkeydown="if(event.key==='Enter'){event.preventDefault();document.getElementById('lblF{{ $t->id }}').submit();}">
        </td>
        <td style="color:var(--green);font-weight:{{ (float)$t->deposit > 0 ? '800' : '400' }}">{{ (float)$t->deposit > 0 ? number_format((float)$t->deposit) : '—' }}</td>
        <td style="color:var(--red);font-weight:{{ (float)$t->withdrawal > 0 ? '800' : '400' }}">{{ (float)$t->withdrawal > 0 ? number_format((float)$t->withdrawal) : '—' }}</td>
        <td>{{ $t->balance ? number_format((float)$t->balance) : '—' }}</td>
        <td style="white-space:nowrap">
          @if($t->expense_id)
            <a href="{{ route('pettycash.expenses.items-print', $t->expense_id) }}" target="_blank" class="badge b-green" title="مشاهده هزینه سرجمع">✓ ثبت‌شده #{{ $t->expense_id }}</a>
            {{-- (v5.38) جداکردن تراکنش از هزینه سرجمع — (v5.47) هزینه دوره بسته قفل است --}}
            @if($t->expense?->period_id)
              <span class="badge b-gray" title="هزینه عضو دوره بسته — برای جداسازی ابتدا دوره را بازگشایی کنید">🔒</span>
            @else
              <button type="button" class="btn btn-sm btn-outline" style="color:var(--red);padding:1px 7px"
                      title="جداکردن از هزینه سرجمع — مبلغ و ریز اقلام هزینه خودکار اصلاح می‌شود"
                      onclick="if(confirm('این تراکنش از هزینه سرجمع #{{ $t->expense_id }} جدا شود؟ مبلغ هزینه خودکار بازمحاسبه می‌شود.'))document.getElementById('dtF{{ $t->id }}').submit();">➖ جدا</button>
            @endif
          @else
            <span class="badge">{{ $t->statusLabel() }}</span>
          @endif
        </td>
      </tr>
      @empty
      <tr><td colspan="13" style="text-align:center;color:var(--muted);padding:26px">تراکنشی با این فیلتر یافت نشد</td></tr>
      @endforelse
    </table>
  </div>
  @if($txns->hasPages())<div class="card-b">{{ $txns->links() }}</div>@endif
</div>
</form>

{{-- (v5.32) فرم‌های مستقل «عنوان هزینه‌کرد» + (v5.39) دسته‌بندی/مخاطب/توضیح — خارج از فرم اصلی (الگوی معتبر HTML5 با attribute form) --}}
@foreach($txns as $t)
<form id="lblF{{ $t->id }}" method="POST" action="{{ route('pettycash.txn.label', $t) }}">@csrf</form>
<form id="clsF{{ $t->id }}" method="POST" action="{{ route('pettycash.txn.classify', $t) }}">@csrf</form>
@if($t->expense_id)
<form id="dtF{{ $t->id }}" method="POST" action="{{ route('pettycash.txn.detach', $t) }}">@csrf</form>
@endif
@endforeach
<div style="font-size:11.5px;color:var(--muted);margin:6px 0 14px">✏️ برای ثبت «عنوان هزینه‌کرد» هر تراکنش، عنوان را بنویسید و Enter بزنید — عنوان بر شرح بانک مقدم است و در ریز اقلام هزینه سرجمع استفاده می‌شود.</div>

{{-- (v5.38) هزینه‌های سرجمع این تنخواه — ویرایش عنوان/دسته/توضیح درجا (اقلام از ستون وضعیت جدول با ➖ جدا و از بخش ➕ افزوده می‌شوند) --}}
@if($groupedExpenses->count())
<div class="card">
  <div class="card-h">🧾 هزینه‌های سرجمع این تنخواه ({{ $groupedExpenses->count() }}) — ویرایش مشخصات گروه</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12px">
      <tr><th>#</th><th>عنوان</th><th>دسته</th><th>توضیح</th><th>اقلام</th><th>مبلغ (ریال)</th><th>وضعیت</th><th>اقدام</th></tr>
      @foreach($groupedExpenses as $ge)
      <tr>
        <td>{{ $ge->id }}</td>
        <td style="min-width:170px"><input name="title" value="{{ $ge->title }}" form="geF{{ $ge->id }}" required style="font-size:12px;width:100%"></td>
        <td style="min-width:130px">
          <select name="category" form="geF{{ $ge->id }}" style="font-size:12px">
            <option value="">—</option>
            @foreach($categories as $c)<option @selected($ge->category === $c)>{{ $c }}</option>@endforeach
          </select>
        </td>
        <td style="min-width:160px"><input name="description" value="{{ trim(preg_replace('#سرجمع \d+ تراکنش بانکی از .+ تا .+#u', '', (string)$ge->description)) }}" form="geF{{ $ge->id }}" placeholder="توضیح دستی (اختیاری)" style="font-size:12px;width:100%"></td>
        <td>{{ $ge->items_count }}</td>
        <td style="font-weight:700">{{ number_format((float)$ge->amount) }}</td>
        <td><span class="badge {{ $ge->review_status=='approved'?'b-green':($ge->review_status=='rejected'?'b-red':'b-gold') }}">{{ \App\Models\PettyCashExpense::statusLabel($ge->review_status) }}</span></td>
        <td style="white-space:nowrap">
          @if($ge->period_id)
            <span class="badge b-gray" title="عضو دوره بسته — برای ویرایش ابتدا دوره را بازگشایی کنید">🔒 دوره بسته</span>
          @else
            <button class="btn btn-sm btn-gold" form="geF{{ $ge->id }}">💾 ذخیره</button>
          @endif
          <a class="btn btn-sm btn-outline" href="{{ route('pettycash.expenses.items', $ge->id) }}" title="مشاهده و ویرایش ریز اقلام">🧾 ریز اقلام</a>
        </td>
      </tr>
      @endforeach
    </table>
  </div>
  <div class="card-b" style="font-size:11.5px;color:var(--muted)">➖ برای جداکردن یک تراکنش از گروه، در جدول بالا روی «➖ جدا» بزنید | ➕ برای افزودن تراکنش جدید به گروه، تراکنش‌ها را تیک بزنید و «افزودن به این سرجمع» را انتخاب کنید — مبلغ و ریز اقلام همیشه خودکار بازمحاسبه می‌شوند.</div>
</div>
{{-- فرم‌های مستقل ویرایش سرجمع (الگوی معتبر form="") --}}
@foreach($groupedExpenses as $ge)
<form id="geF{{ $ge->id }}" method="POST" action="{{ route('pettycash.expenses.grouped.update', $ge->id) }}">@csrf @method('PUT')</form>
@endforeach
@endif
@endif

{{-- ⚙ (v5.42) مدیریت کامل صورتحساب: ویرایش مشخصات + حذف کامل (با یا بدون وابستگی) --}}
@if($isFinance || $isHolder)
<div class="card">
  <div class="card-h">⚙ مدیریت این صورتحساب — ویرایش و حذف
    <a class="btn btn-sm btn-outline" style="margin-right:auto" href="{{ route('audit.history', ['statement', $statement->id]) }}" title="تاریخچه کامل این صورتحساب — لاگ دائمی">🕐 تاریخچه</a>
  </div>
  <div class="card-b" style="display:flex;gap:18px;flex-wrap:wrap;align-items:flex-end">
    {{-- ✏ ویرایش مشخصات صورتحساب --}}
    <form method="POST" action="{{ route('pettycash.statement.update', [$fund, $statement]) }}"
          style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;flex:2;min-width:340px">
      @csrf @method('PUT')
      <div style="flex:1;min-width:120px"><label style="font-size:11px">بانک *</label>
        <select name="bank_name" required>
          @foreach(\App\Models\BankAccount::BANKS as $b)<option @selected($statement->bank_name === $b)>{{ $b }}</option>@endforeach
          @if($statement->bank_name && !in_array($statement->bank_name, \App\Models\BankAccount::BANKS))<option selected>{{ $statement->bank_name }}</option>@endif
        </select>
      </div>
      <div style="flex:1;min-width:130px"><label style="font-size:11px">شماره حساب *</label>
        <input name="account_no" value="{{ $statement->account_no }}" style="direction:ltr;text-align:center" required></div>
      <div style="flex:1;min-width:130px"><label style="font-size:11px">نام صاحب حساب</label>
        <input name="holder_name" value="{{ $statement->holder_name }}"></div>
      <button class="btn btn-sm btn-gold">✏ ذخیره ویرایش</button>
    </form>
    {{-- 🗑 حذف کامل — با تایید وابستگی‌ها --}}
    @php $linkedCnt = $statement->transactions()->whereNotNull('expense_id')->count(); @endphp
    <form method="POST" action="{{ route('pettycash.statement.destroy', [$fund, $statement]) }}" style="display:grid;gap:5px"
          onsubmit="return confirm('کل این صورتحساب و {{ number_format($stats['total']) }} تراکنش آن کامل حذف شود؟{{ $linkedCnt ? ' شامل جداسازی ' . $linkedCnt . ' تراکنش از هزینه‌های سرجمع (هزینه‌های فقط-از-این-صورتحساب حذف و بقیه بازمحاسبه می‌شوند) و لغو تطبیق‌های مغایرت‌گیری.' : '' }} مانده تنخواه اصلاح می‌شود.')">
      @csrf @method('DELETE')
      @if($linkedCnt)
      <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400;font-size:11.5px;color:var(--red)">
        <input type="checkbox" name="force" value="1" required style="width:15px;height:15px">
        تایید حذف کامل با وابستگی‌ها ({{ $linkedCnt }} تراکنش متصل به هزینه)
      </label>
      @endif
      <button class="btn btn-sm btn-danger">🗑 حذف کامل این صورتحساب</button>
    </form>
  </div>
</div>
@endif

<script>
(function () {
  var chks = document.querySelectorAll('.txnChk');
  var count = document.getElementById('selCount'), sum = document.getElementById('selSum'), btn = document.getElementById('groupBtn');
  var attachBtn = document.getElementById('attachBtn'); // (v5.38) افزودن به سرجمع موجود
  function refresh() {
    var n = 0, s = 0;
    chks.forEach(function (c) { if (c.checked) { n++; s += parseInt(c.dataset.amount || 0); } });
    count.textContent = n.toLocaleString('fa-IR');
    sum.textContent = s.toLocaleString('fa-IR');
    btn.disabled = n === 0;
    if (attachBtn) attachBtn.disabled = n === 0;
  }
  chks.forEach(function (c) { c.addEventListener('change', refresh); });
  var all = document.getElementById('checkAll');
  if (all) all.addEventListener('change', function () { chks.forEach(function (c) { c.checked = all.checked; }); refresh(); });
  refresh();
})();
</script>
@endsection
