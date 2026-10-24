@extends('layouts.app')
@section('title', 'دفتر تنخواه: ' . $fund->name)
@section('content')

<div class="grid g4" style="margin-bottom:20px">
  <div class="stat gold"><div class="num" style="font-size:17px">{{ number_format((float)$fund->balance) }}</div><div class="lbl">مانده فعلی (ریال) — ({{ \App\Services\Money::rialWords($fund->balance) }})</div></div>
  <div class="stat"><div class="num" style="font-size:17px">{{ number_format((float)$fund->charges->sum('amount')) }}</div><div class="lbl">جمع شارژها</div></div>
  <div class="stat"><div class="num" style="font-size:17px">{{ number_format((float)$fund->expenses->where('review_status','!=','rejected')->sum('amount')) }}</div><div class="lbl">جمع هزینه‌ها</div></div>
  <div class="stat"><div class="num">{{ $fund->expenses->where('review_status','pending')->count() }}</div><div class="lbl">در انتظار بررسی</div></div>
</div>

<div class="grid g2" style="grid-template-columns: 400px 1fr">
  <div>
    @if($isHolder || $isFinance)
    <div class="card">
      <div class="card-h">💸 ثبت هزینه جدید (تنخواه‌دار)
        <a class="btn btn-sm btn-gold" href="{{ route('pettycash.print', $fund) }}" target="_blank">🖨 صورت وضعیت</a>
        <a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.fund', [$fund, 'xlsx']) }}" title="خروجی Excel دفتر هزینه‌ها و شارژها">📊 Excel</a>
        <a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.fund', [$fund, 'pdf']) }}" title="خروجی PDF دفتر هزینه‌ها">📄 PDF</a>
      </div>
      <div class="card-b">
        <form method="POST" action="{{ route('pettycash.expenses.store', $fund) }}" enctype="multipart/form-data">
          @csrf
          <div style="display:grid;gap:10px">
            <div><label>شرح هزینه *</label><input name="title" placeholder="مثلاً: خرید تسمه B-44 خشک‌کن ۱" required></div>
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>مبلغ (ریال) *</label><input name="amount" type="number" min="1000" required></div>
              <div style="flex:1"><label>تاریخ (شمسی) *</label><input name="jdate" value="{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}" required></div>
            </div>
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>دسته</label>
                <select name="category">@foreach($categories as $c)<option>{{ $c }}</option>@endforeach</select>
              </div>
              <div style="flex:1"><label>دستگاه مرتبط</label>
                <select name="machine_id"><option value="">—</option>@foreach($machines as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select>
              </div>
            </div>
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>فروشنده</label><input name="vendor"></div>
              <div style="flex:1"><label>شماره فاکتور</label><input name="invoice_no"></div>
            </div>
            {{-- 🔗 اتصال هزینه به طرف: صیاد/راننده/پرسنل/خرید + موضوع (v5.17) --}}
            <div style="background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:10px">
              <label style="margin-bottom:6px">🔗 این هزینه بابت چه کسی/چه موضوعی است؟ (اختیاری — برای بسط به پرونده مالی)</label>
              <div style="display:grid;gap:6px">
                <select name="link_type" id="pce-lt" onchange="pceLt(this.value)">
                  <option value="">— عمومی (بدون اتصال) —</option>
                  <option value="fisherman">🎣 صیاد (در پرونده مالی او ثبت می‌شود)</option>
                  <option value="driver">🚛 راننده (در پرونده مالی او ثبت می‌شود)</option>
                  <option value="personnel">👤 پرسنل</option>
                  <option value="purchase">🛍 خرید کالا</option>
                </select>
                <select name="link_id" id="pce-person" style="display:none"><option value="">— شخص —</option></select>
                <select name="topic_id" id="pce-topic">
                  <option value="">— موضوع —</option>
                  @foreach($topics as $tp)<option value="{{ $tp->id }}" data-lt="{{ $tp->link_type ?: '' }}">{{ $tp->name }}</option>@endforeach
                </select>
              </div>
            </div>
            {{-- 🔍 (v5.46) OCR متن رسید: متن پیامک بانک/رسید را بچسبانید — مبلغ و تاریخ خودکار پر می‌شود --}}
            <div style="background:#f0fdf4;border:1px solid #86efac;border-radius:8px;padding:8px">
              <label style="font-size:11px">🔍 استخراج خودکار از متن رسید (اختیاری) — متن پیامک بانک یا رسید را اینجا بچسبانید</label>
              <div style="display:flex;gap:6px">
                <input id="ocrText" placeholder="مثلاً: برداشت مبلغ 1,250,000 ریال 1404/05/17" style="flex:1;font-size:11.5px">
                <button type="button" class="btn btn-sm btn-primary" onclick="pceOcr()">استخراج</button>
              </div>
              <div id="ocrResult" style="font-size:10.5px;color:var(--muted);margin-top:3px"></div>
            </div>
            <div><label>عکس فاکتور / رسید</label><input type="file" name="receipt" accept="image/*"></div>
            <div><label>توضیحات</label><textarea name="description" rows="2"></textarea></div>
            <button class="btn btn-gold">ثبت هزینه</button>
          </div>
        </form>
      </div>
    </div>
    @endif

    @if($isFinance)
    <div class="card">
      <div class="card-h">💰 شارژ تنخواه (حسابداری)</div>
      <div class="card-b">
        <form method="POST" action="{{ route('pettycash.charge', $fund) }}" enctype="multipart/form-data">
          @csrf
          <div style="display:grid;gap:10px">
            <div><label>مبلغ شارژ (ریال) *</label><input name="amount" type="number" min="1000" required></div>
            <div><label>واریزکننده (حسابدار) *</label>
              <select name="charged_by" required>
                @forelse($accountants as $a)<option value="{{ $a->id }}">{{ $a->full_name }}</option>
                @empty <option value="">— پرسنل واحد حسابداری یافت نشد —</option>@endforelse
              </select>
            </div>
            <div><label>شماره پیگیری واریز</label><input name="payment_reference"></div>
            <div><label>رسید واریز</label><input type="file" name="receipt" accept="image/*"></div>
            <button class="btn btn-primary">شارژ + اطلاع به تنخواه‌دار</button>
          </div>
        </form>
        <div style="margin-top:10px;font-size:12px;color:var(--muted)">سوابق شارژ (✏ قابل ویرایش/حذف):</div>
        @foreach($fund->charges->take(8) as $c)
          <div style="font-size:12px;padding:5px 0;border-bottom:1px dashed var(--border);display:flex;gap:6px;align-items:center;flex-wrap:wrap">
            <span>{{ $c->jdate }} — <strong>{{ number_format((float)$c->amount) }}</strong> ریال — {{ $c->chargedBy->full_name ?? '' }}</span>
            @if($c->receipt_path)<a href="{{ \App\Services\Media::url($c->receipt_path) }}" target="_blank">رسید</a>@endif
            {{-- (v5.38) ویرایش/حذف شارژ --}}
            <span style="margin-right:auto;display:inline-flex;gap:4px">
              <a class="btn btn-sm btn-outline" style="padding:1px 7px" href="{{ route('audit.history', ['charge', $c->id]) }}" title="تاریخچه کامل این شارژ — لاگ دائمی">🕐</a>
              <button type="button" class="btn btn-sm btn-outline" style="padding:1px 7px"
                      onclick="editCharge({{ json_encode(['id'=>$c->id,'amount'=>(int)$c->amount,'jdate'=>$c->jdate,'payment_reference'=>$c->payment_reference,'charged_by'=>$c->charged_by,'notes'=>$c->notes], JSON_HEX_APOS|JSON_HEX_QUOT) }})">✏</button>
              <form method="POST" action="{{ route('pettycash.charges.destroy', $c->id) }}" style="display:inline"
                    onsubmit="return confirm('حذف این شارژ {{ number_format((float)$c->amount) }} ریالی؟ مانده تنخواه بازمحاسبه می‌شود.')">
                @csrf @method('DELETE')<button class="btn btn-sm btn-danger" style="padding:1px 7px">🗑</button>
              </form>
            </span>
          </div>
        @endforeach
      </div>
    </div>

    {{-- ✏ (v5.38) ویرایش مشخصات تنخواه: نام/تنخواه‌دار/سقف/بازبین پیش‌فرض/وضعیت + حذف --}}
    <div class="card">
      <div class="card-h">⚙ ویرایش مشخصات تنخواه (حسابداری)</div>
      <div class="card-b">
        <form method="POST" action="{{ route('pettycash.funds.update', $fund) }}">
          @csrf @method('PUT')
          <div style="display:grid;gap:10px">
            <div><label>نام تنخواه *</label><input name="name" value="{{ $fund->name }}" required></div>
            <div><label>تنخواه‌دار *</label>
              <select name="holder_id" required>
                @foreach($allPersonnel as $p)<option value="{{ $p->id }}" @selected($fund->holder_id === $p->id)>{{ $p->code }} — {{ $p->first_name }} {{ $p->last_name }}</option>@endforeach
              </select>
            </div>
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>سقف (ریال) *</label><input name="ceiling" type="number" min="0" value="{{ (int)$fund->ceiling }}" required></div>
              <div style="flex:1"><label>وضعیت *</label>
                <select name="status" required>
                  <option value="active" @selected($fund->status==='active')>فعال</option>
                  <option value="closed" @selected($fund->status==='closed')>بسته</option>
                </select>
              </div>
            </div>
            <div><label>بازبین پیش‌فرض هزینه‌ها (مدیر) — هزینه‌های جدید خودکار به او ارجاع می‌شوند</label>
              <select name="default_reviewer_id">
                <option value="">— بدون بازبین پیش‌فرض —</option>
                @foreach($allPersonnel as $p)<option value="{{ $p->id }}" @selected((int)$fund->default_reviewer_id === $p->id)>{{ $p->code }} — {{ $p->first_name }} {{ $p->last_name }}</option>@endforeach
              </select>
            </div>
            {{-- 🔔 (v5.46) تنظیمات هشدار هوشمند --}}
            <div style="display:flex;gap:8px;background:#fffbeb;border:1px solid #fcd34d;border-radius:8px;padding:8px">
              <div style="flex:1"><label style="font-size:11px">🔔 هشدار مانده کمتر از (ریال — ۰=خاموش)</label>
                <input name="alert_low_balance" type="number" min="0" value="{{ (int)$fund->alert_low_balance }}" style="direction:ltr;text-align:center"></div>
              <div style="flex:1"><label style="font-size:11px">⏳ هشدار هزینه معطل بیش از (روز — ۰=خاموش)</label>
                <input name="alert_pending_days" type="number" min="0" max="90" value="{{ (int)$fund->alert_pending_days }}" style="direction:ltr;text-align:center"></div>
            </div>
            <div><label>توضیحات</label><textarea name="notes" rows="2">{{ $fund->notes }}</textarea></div>
            <button class="btn btn-gold">💾 ذخیره تغییرات تنخواه</button>
          </div>
        </form>
        <form method="POST" action="{{ route('pettycash.funds.destroy', $fund) }}" style="margin-top:8px"
              onsubmit="return confirm('حذف کامل این تنخواه؟ فقط وقتی ممکن است که هیچ هزینه/شارژ/صورتحسابی نداشته باشد.')">
          @csrf @method('DELETE')
          <button class="btn btn-sm btn-danger" style="width:100%">🗑 حذف تنخواه (فقط بدون سابقه مالی)</button>
        </form>
      </div>
    </div>
    @endif
  </div>

  <div>
  {{-- ═══ (v5.31) تنخواه پیشرفته: درون‌ریزی صورتحساب بانکی + گزارش دوره‌ای ═══ --}}
  @if($isHolder || $isFinance)
  <div class="card" style="border:2px solid #2c5282;background:#f8fbff">
    <div class="card-h">📥 درون‌ریزی صورتحساب بانکی تنخواه (CSV / Excel / PDF)
      <a class="btn btn-sm btn-gold" href="{{ route('pettycash.report', $fund) }}">📊 گزارش ماهانه/فصلی/سالانه</a>
      <a class="btn btn-sm btn-primary" href="{{ route('pettycash.contacts', $fund) }}" title="واریزکنندگان به حساب من + دریافت‌کنندگان از من + استعلام نام صاحب کارت/شبا با زحل">👥 دفترچه مخاطبین</a>
      <a class="btn btn-sm btn-danger" href="{{ route('pettycash.reconcile', $fund) }}" title="مغایرت‌گیری شارژهای دفتری با واریزهای واقعی بانک — اختلاف حساب رقم‌به‌رقم">⚖ مغایرت‌گیری شارژ ↔ واریز</a>
      {{-- (v5.46) بستن دوره + الگوها --}}
      <a class="btn btn-sm btn-outline" href="{{ route('pettycash.periods', $fund) }}" title="تسویه ماهانه/فصلی/سالانه با مانده انتقالی و قفل رکوردها">🔒 بستن دوره</a>
      <a class="btn btn-sm btn-outline" href="{{ route('pettycash.templates', $fund) }}" title="هزینه‌های تکرارشونده با ثبت یک‌کلیکی">📋 الگوها</a>
    </div>
    <div class="card-b">
      {{-- (v5.32) دفتر حساب‌های بانکی تنخواه: تعریف حساب‌های بانک‌های مختلف --}}
      <div style="background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:10px 12px;margin-bottom:10px">
        <label style="margin-bottom:6px">🏦 دفتر حساب‌های بانکی این تنخواه ({{ $fundAccounts->count() }})</label>
        @if($fundAccounts->count())
        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px">
          @foreach($fundAccounts as $acc)
          <span class="badge b-blue" style="display:inline-flex;gap:6px;align-items:center">
            {{ $acc->bank_name }} — <span style="direction:ltr">{{ $acc->account_no }}</span>
            @if($acc->title)<span style="opacity:.75">({{ $acc->title }})</span>@endif
            {{-- (v5.38) ویرایش حساب دفتر --}}
            <button type="button" style="background:none;border:none;cursor:pointer;font-size:12px;padding:0" title="ویرایش حساب"
                    onclick="editAccount({{ json_encode(['id'=>$acc->id,'bank_name'=>$acc->bank_name,'account_no'=>$acc->account_no,'title'=>$acc->title], JSON_HEX_APOS|JSON_HEX_QUOT) }})">✏</button>
            <form method="POST" action="{{ route('pettycash.accounts.destroy', [$fund, $acc]) }}" style="display:inline" onsubmit="return confirm('حذف این حساب از دفتر؟')">
              @csrf @method('DELETE')<button style="background:none;border:none;color:var(--red);cursor:pointer;font-size:13px;padding:0">✗</button>
            </form>
          </span>
          @endforeach
        </div>
        @endif
        <form method="POST" action="{{ route('pettycash.accounts.store', $fund) }}" style="display:flex;gap:6px;flex-wrap:wrap;align-items:flex-end">
          @csrf
          <div style="flex:1;min-width:130px"><label style="font-size:11px">بانک *</label>
            <select name="bank_name" required>
              @foreach(\App\Models\BankAccount::BANKS as $b)<option>{{ $b }}</option>@endforeach
            </select>
          </div>
          <div style="flex:1;min-width:140px"><label style="font-size:11px">شماره حساب *</label><input name="account_no" placeholder="354746224" style="direction:ltr;text-align:center" required></div>
          <div style="flex:1;min-width:120px"><label style="font-size:11px">عنوان دلخواه</label><input name="title" placeholder="حساب پشتیبان"></div>
          <button class="btn btn-sm btn-outline">+ افزودن حساب</button>
        </form>
      </div>

      <form method="POST" action="{{ route('pettycash.import-statement', $fund) }}" enctype="multipart/form-data"
            style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
        @csrf
        <div style="flex:2;min-width:220px">
          <label>فایل صورتحساب بانک *</label>
          <input type="file" name="file" accept=".csv,.xls,.xlsx,.pdf,.txt" required>
        </div>
        <div style="flex:1;min-width:170px">
          <label>حساب مربوطه <span style="font-size:10.5px;color:var(--muted)">(برای فایل‌های بدون شماره حساب)</span></label>
          <select name="account_id">
            <option value="">— خواندن خودکار از فایل —</option>
            @foreach($fundAccounts as $acc)
            <option value="{{ $acc->id }}">{{ $acc->bank_name }} — {{ $acc->account_no }}</option>
            @endforeach
          </select>
        </div>
        <div style="flex:1;min-width:150px">
          <label>یا شماره حساب دستی</label>
          <input name="account_no" placeholder="مثلاً 12441740" style="direction:ltr;text-align:center">
        </div>
        <button class="btn btn-primary">📥 درون‌ریزی</button>
      </form>
      <div style="font-size:11.5px;color:var(--muted);line-height:2;margin-top:8px">
        ✅ ضدتکرار دولایه: تراکنش‌های تکراری همسان + <b>مغایرت‌گیری بین‌فرمتی در لحظه</b> (تطبیق تاریخ + مبلغ + شماره سند/رهگیری با همه فایل‌های قبلی همین حساب — حتی وقتی دو گزارش با ساختار متفاوت از بانک گرفته‌اید)
        | 🏷 نوع هر تراکنش (پوز/اینترنتی/کارت‌به‌کارت/انتقال/قبض/سود/کارمزد و…) خودکار از شرح استخراج می‌شود
        | ✏️ در صفحه صورتحساب برای هر تراکنش «عنوان هزینه‌کرد» دقیق ثبت می‌کنید و چند پرداخت را به‌عنوان «یک هزینه سرجمع» با ریز اقلام چاپی ثبت می‌کنید
      </div>
      @php $funds_statements = \App\Models\BankStatement::where('fund_id', $fund->id)->withCount('transactions')->orderByDesc('id')->get(); @endphp
      @if($funds_statements->count())
      <table style="font-size:12px;margin-top:8px">
        <tr><th style="text-align:right">فایل</th><th>حساب</th><th>بازه</th><th>تراکنش</th><th>تکراری حذف‌شده</th><th></th></tr>
        @foreach($funds_statements as $st)
        <tr>
          <td style="text-align:right">{{ $st->original_name }}</td>
          <td style="direction:ltr">{{ $st->account_no }}</td>
          <td>{{ $st->from_jdate ?: '—' }} تا {{ $st->to_jdate ?: '—' }}</td>
          <td>{{ number_format($st->transactions_count) }}</td>
          <td>{{ (int)$st->dupes_count > 0 ? number_format((int)$st->dupes_count) : '—' }}</td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-primary" href="{{ route('pettycash.statement', [$fund, $st]) }}" title="تراکنش‌ها + ویرایش/حذف صورتحساب">📄 مشاهده و ثبت هزینه</a>
            {{-- (v5.42) استخراج مخاطبین با یک دکمه --}}
            <button class="btn btn-sm btn-gold" form="exSF{{ $st->id }}" title="بررسی خودکار: مخاطبین نام‌دار ساخته و ناشناس‌ها آماده استعلام زحل می‌شوند">👥 استخراج مخاطبین</button>
          </td>
        </tr>
        @endforeach
      </table>
      @foreach($funds_statements as $st)
      <form id="exSF{{ $st->id }}" method="POST" action="{{ route('pettycash.statement.extract-contacts', [$fund, $st]) }}">@csrf</form>
      @endforeach
      @endif
    </div>
  </div>
  @endif

  <div class="card">
    <div class="card-h">دفتر هزینه‌ها ({{ $fund->expenses->count() }}) — تنخواه‌دار: {{ $fund->holder->full_name ?? '' }}</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>تاریخ</th><th>شرح</th><th>دسته</th><th>مبلغ</th><th>فاکتور</th><th>وضعیت بررسی</th>@if($isFinance)<th>اقدام حسابداری</th>@endif</tr>
        @forelse($fund->expenses as $e)
        <tr @if($e->review_status=='rejected') style="background:#fff5f5;opacity:.75" @endif>
          <td>{{ $e->jdate }}</td>
          <td><strong>{{ $e->title }}</strong>
            @if($e->is_grouped)
              {{-- (v5.44) مشاهده و ویرایش دقیق ریز اقلام در دفتر هزینه‌ها --}}
              <a class="badge b-blue" href="{{ route('pettycash.expenses.items', $e) }}"
                 title="مشاهده کامل + ویرایش شرح/مبلغ/تاریخ هر قلم + افزودن/حذف قلم">🧾 سرجمع {{ $e->items_count }} قلم — مشاهده و ویرایش ریز اقلام</a>
            @endif
            @if($e->machine)<br><span style="font-size:11px;color:var(--muted)">🏭 {{ $e->machine->name }}</span>@endif
            @if($e->vendor)<br><span style="font-size:11px;color:var(--muted)">فروشنده: {{ $e->vendor }} {{ $e->invoice_no ? '| فاکتور '.$e->invoice_no : '' }}</span>@endif
          </td>
          <td>{{ $e->category ?? '—' }}</td>
          <td class="money"><strong>{{ \App\Services\Money::rial($e->amount) }}</strong></td>
          <td>@if($e->receipt_path)<a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($e->receipt_path) }}" target="_blank">📎</a>@else —@endif</td>
          <td>
            <span class="badge {{ $e->review_status=='approved'?'b-green':($e->review_status=='rejected'?'b-red':'b-gold') }}">{{ \App\Models\PettyCashExpense::statusLabel($e->review_status) }}</span>
            {{-- (v5.38) بازبین تعیین‌شده فعلی (ارجاع‌شده) --}}
            @if($e->review_status === 'pending' && $e->reviewer_id)
              <br><span style="font-size:10.5px;color:#2c5282">👤 بازبین: {{ $e->assignedReviewer->full_name ?? '' }}</span>
            @endif
            @if($e->reviewed_by)<br><span style="font-size:10.5px;color:var(--muted)">{{ $e->reviewer->full_name ?? '' }} — {{ $e->reviewed_at ? \Morilog\Jalali\Jalalian::fromDateTime($e->reviewed_at)->format('m/d H:i') : '' }}</span>@endif
            @if($e->review_note)<br><span style="font-size:11px;color:var(--red)">{{ $e->review_note }}</span>@endif
          </td>
          @if($isFinance)
          <td style="min-width:230px">
            @if($e->review_status === 'pending')
            <form method="POST" action="{{ route('pettycash.expenses.review', $e) }}" style="display:grid;gap:4px">
              @csrf
              {{-- (v5.38) بازبین: پیش‌فرض = بازبین ارجاع‌شده هزینه یا بازبین پیش‌فرض تنخواه (مدیر)؛ قابل تغییر به مدیرعامل/حسابدار/... --}}
              @php $defRev = $e->reviewer_id ?: $fund->default_reviewer_id; @endphp
              <select name="reviewer_id" style="font-size:11.5px" required title="تاییدکننده / بازبین">
                @foreach($allPersonnel as $p)
                  <option value="{{ $p->id }}" @selected((int)$defRev === $p->id)>{{ $p->code }} — {{ $p->first_name }} {{ $p->last_name }}</option>
                @endforeach
              </select>
              <input name="review_note" placeholder="توضیح / دلیل رد" style="font-size:11.5px">
              <div style="display:flex;gap:4px">
                <button name="action" value="approved" class="btn btn-sm btn-primary" style="flex:1">✓ تایید</button>
                <button name="action" value="rejected" class="btn btn-sm btn-danger" style="flex:1">✗ رد</button>
              </div>
              {{-- (v5.38) ارجاع بازبینی به شخص انتخابی بالا — بدون تایید/رد (مثلاً به مدیرعامل یا حسابدار) --}}
              <button class="btn btn-sm btn-outline" formaction="{{ route('pettycash.expenses.assign-reviewer', $e) }}"
                      title="هزینه به شخص انتخاب‌شده در فهرست بالا برای بازبینی ارجاع می‌شود (پیامک اطلاع‌رسانی)">🔁 ارجاع بازبینی به شخص انتخابی</button>
            </form>
            @else
            {{-- (v5.38) پس از تایید/رد هم می‌توان بازبینی را به شخص دیگری ارجاع داد (برگشت به صف بازبینی) --}}
            <form method="POST" action="{{ route('pettycash.expenses.assign-reviewer', $e) }}" style="display:grid;gap:4px"
                  onsubmit="return confirm('هزینه برای بازبینی مجدد به شخص انتخابی ارجاع و به صف بررسی برگردد؟')">
              @csrf
              <select name="reviewer_id" style="font-size:11.5px" required>
                @foreach($allPersonnel as $p)
                  <option value="{{ $p->id }}" @selected((int)($fund->default_reviewer_id) === $p->id)>{{ $p->code }} — {{ $p->first_name }} {{ $p->last_name }}</option>
                @endforeach
              </select>
              <button class="btn btn-sm btn-outline">🔁 ارجاع برای بازبینی مجدد</button>
            </form>
            @endif
            <div style="display:flex;gap:4px;margin-top:4px;flex-wrap:wrap">
              <a class="btn btn-sm btn-outline" href="{{ route('audit.history', ['expense', $e->id]) }}" title="چه کسی چه تغییری داده">🕐 تاریخچه</a>
              {{-- (v5.46) سند حسابداری خودکار از هزینه تاییدشده --}}
              @if($e->review_status === 'approved')
                @if($e->gl_entry_id)
                  <span class="badge b-green" title="سند حسابداری صادر شده">📒 سند #{{ $e->glEntry->no ?? $e->gl_entry_id }}</span>
                @else
                  <form method="POST" action="{{ route('pettycash.expenses.post-gl', $e) }}" style="display:inline"
                        onsubmit="return confirm('سند دوبل حسابداری صادر شود؟ بدهکار «هزینه» / بستانکار «تنخواه‌گردان ۱۱۰۴» — {{ number_format((float)$e->amount) }} ریال')">
                    @csrf<button class="btn btn-sm btn-primary" title="صدور سند دوبل در دفتر کل">📒 سند GL</button>
                  </form>
                @endif
              @endif
              @if($e->period_id)<span class="badge b-gray" title="عضو دوره بسته — قفل">🔒 دوره بسته</span>@endif
              <button type="button" class="btn btn-sm btn-gold" onclick="editExpense({{ json_encode(['id'=>$e->id,'title'=>$e->title,'amount'=>(int)$e->amount,'jdate'=>$e->jdate,'category'=>$e->category,'description'=>$e->description], JSON_HEX_APOS|JSON_HEX_QUOT) }})">✏ ویرایش</button>
              <form method="POST" action="{{ route('pettycash.expenses.destroy', $e) }}" style="display:inline"
                    onsubmit="return confirm('حذف هزینه «{{ $e->title }}»؟ مانده تنخواه اصلاح می‌شود{{ $e->is_grouped ? ' و تراکنش‌های بانکی متصل آزاد می‌شوند' : '' }}.')">
                @csrf @method('DELETE')<button class="btn btn-sm btn-danger">🗑 حذف</button>
              </form>
            </div>
          </td>
          @endif
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">هزینه‌ای ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
  </div>{{-- پایان ستون دوم (v5.31) --}}
</div>

<a class="btn btn-outline" href="{{ route('pettycash.index') }}">← بازگشت به تنخواه‌ها</a>

{{-- مودال ویرایش هزینه (با ثبت تاریخچه کامل تغییرات) --}}
<div id="editModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:999;align-items:center;justify-content:center" onclick="if(event.target===this)this.style.display='none'">
  <div style="background:#fff;border-radius:12px;padding:20px;max-width:480px;width:92%">
    <h3 style="color:var(--navy);margin-bottom:12px">✏ ویرایش هزینه <span id="em_id"></span></h3>
    <form method="POST" id="editForm">
      @csrf @method('PUT')
      <div class="frm">
        <div class="full"><label>عنوان / علت هزینه *</label><input name="title" id="em_title" required></div>
        <div><label>مبلغ (ریال) *</label><input name="amount" id="em_amount" type="number" min="1000" required></div>
        <div><label>تاریخ شمسی *</label><input name="jdate" id="em_jdate" required style="direction:ltr;text-align:center"></div>
        <div class="full"><label>دسته</label><input name="category" id="em_category"></div>
        <div class="full"><label>توضیحات</label><textarea name="description" id="em_description" rows="2"></textarea></div>
        <div class="full"><label>رسید جدید (اختیاری — جایگزین قبلی)</label><input type="file" name="receipt" accept="image/*"></div>
      </div>
      <div style="display:flex;gap:8px;margin-top:12px">
        <button class="btn btn-gold" style="flex:1">💾 ذخیره — تغییرات در تاریخچه ثبت می‌شود</button>
        <button type="button" class="btn btn-outline" onclick="document.getElementById('editModal').style.display='none'">انصراف</button>
      </div>
      <div style="font-size:11px;color:var(--muted);margin-top:8px">⚠ اگر هزینه قبلاً تایید شده باشد، با ویرایش به «صف بررسی مجدد حسابداری» برمی‌گردد.</div>
    </form>
  </div>
</div>
{{-- (v5.38) مودال ویرایش حساب دفتر تنخواه --}}
<div id="accModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:999;align-items:center;justify-content:center" onclick="if(event.target===this)this.style.display='none'">
  <div style="background:#fff;border-radius:12px;padding:20px;max-width:420px;width:92%">
    <h3 style="color:var(--navy);margin-bottom:12px">✏ ویرایش حساب بانکی تنخواه</h3>
    <form method="POST" id="accForm">
      @csrf @method('PUT')
      <div class="frm">
        <div class="full"><label>بانک *</label>
          <select name="bank_name" id="am_bank" required>
            @foreach(\App\Models\BankAccount::BANKS as $b)<option>{{ $b }}</option>@endforeach
          </select>
        </div>
        <div class="full"><label>شماره حساب *</label><input name="account_no" id="am_no" style="direction:ltr;text-align:center" required></div>
        <div class="full"><label>عنوان دلخواه</label><input name="title" id="am_title"></div>
      </div>
      <div style="display:flex;gap:8px;margin-top:12px">
        <button class="btn btn-gold" style="flex:1">💾 ذخیره</button>
        <button type="button" class="btn btn-outline" onclick="document.getElementById('accModal').style.display='none'">انصراف</button>
      </div>
      <div style="font-size:11px;color:var(--muted);margin-top:8px">⚠ اگر با این حساب صورتحساب درون‌ریزی شده باشد، شماره حساب قابل تغییر نیست (بانک و عنوان قابل ویرایش‌اند).</div>
    </form>
  </div>
</div>
{{-- (v5.38) مودال ویرایش شارژ تنخواه --}}
<div id="chargeModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:999;align-items:center;justify-content:center" onclick="if(event.target===this)this.style.display='none'">
  <div style="background:#fff;border-radius:12px;padding:20px;max-width:440px;width:92%">
    <h3 style="color:var(--navy);margin-bottom:12px">✏ ویرایش شارژ <span id="cm_id"></span></h3>
    <form method="POST" id="chargeForm" enctype="multipart/form-data">
      @csrf @method('PUT')
      <div class="frm">
        <div><label>مبلغ (ریال) *</label><input name="amount" id="cm_amount" type="number" min="1000" required></div>
        <div><label>تاریخ شمسی *</label><input name="jdate" id="cm_jdate" required style="direction:ltr;text-align:center"></div>
        <div class="full"><label>واریزکننده *</label>
          <select name="charged_by" id="cm_charged_by" required>
            @foreach($allPersonnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->first_name }} {{ $p->last_name }}</option>@endforeach
          </select>
        </div>
        <div class="full"><label>شماره پیگیری واریز</label><input name="payment_reference" id="cm_ref"></div>
        <div class="full"><label>توضیحات</label><textarea name="notes" id="cm_notes" rows="2"></textarea></div>
        <div class="full"><label>رسید جدید (اختیاری — جایگزین قبلی)</label><input type="file" name="receipt" accept="image/*"></div>
      </div>
      <div style="display:flex;gap:8px;margin-top:12px">
        <button class="btn btn-gold" style="flex:1">💾 ذخیره — مانده بازمحاسبه می‌شود</button>
        <button type="button" class="btn btn-outline" onclick="document.getElementById('chargeModal').style.display='none'">انصراف</button>
      </div>
    </form>
  </div>
</div>
<script>
function editAccount(a) {
  document.getElementById('am_bank').value = a.bank_name || '';
  document.getElementById('am_no').value = a.account_no || '';
  document.getElementById('am_title').value = a.title || '';
  document.getElementById('accForm').action = '{{ url("pettycash/" . $fund->id . "/accounts") }}/' + a.id;
  document.getElementById('accModal').style.display = 'flex';
}
function editCharge(c) {
  document.getElementById('cm_id').textContent = '#' + c.id;
  document.getElementById('cm_amount').value = c.amount || '';
  document.getElementById('cm_jdate').value = (c.jdate || '').split(' ')[0];
  document.getElementById('cm_ref').value = c.payment_reference || '';
  document.getElementById('cm_notes').value = c.notes || '';
  if (c.charged_by) document.getElementById('cm_charged_by').value = c.charged_by;
  document.getElementById('chargeForm').action = '{{ url("pettycash/charges") }}/' + c.id;
  document.getElementById('chargeModal').style.display = 'flex';
}
function editExpense(e) {
  document.getElementById('em_id').textContent = '#' + e.id;
  document.getElementById('em_title').value = e.title || '';
  document.getElementById('em_amount').value = e.amount || '';
  document.getElementById('em_jdate').value = (e.jdate || '').split(' ')[0];
  document.getElementById('em_category').value = e.category || '';
  document.getElementById('em_description').value = e.description || '';
  document.getElementById('editForm').action = '{{ url("pettycash/expenses") }}/' + e.id;
  document.getElementById('editForm').enctype = 'multipart/form-data';
  document.getElementById('editModal').style.display = 'flex';
}

/* 🔗 اتصال هزینه به طرف (v5.17) */
const PCE_PEOPLE = {
  fisherman: [@foreach($fishermen as $f){id:{{ $f->id }},n:{{ \Illuminate\Support\Js::from($f->code.' — '.$f->name) }}},@endforeach],
  driver:    [@foreach($drivers as $d){id:{{ $d->id }},n:{{ \Illuminate\Support\Js::from($d->name) }}},@endforeach],
  personnel: [@foreach($allPersonnel as $p){id:{{ $p->id }},n:{{ \Illuminate\Support\Js::from($p->code.' — '.$p->first_name.' '.$p->last_name) }}},@endforeach],
};
/* 🔍 (v5.46) OCR متن رسید — پرشدن خودکار مبلغ/تاریخ فرم ثبت هزینه */
function pceOcr() {
  var txt = document.getElementById('ocrText').value.trim();
  var out = document.getElementById('ocrResult');
  if (!txt) { out.textContent = 'متنی وارد نشده.'; return; }
  fetch('{{ route("pettycash.ocr-receipt", $fund) }}', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
    body: JSON.stringify({ text: txt })
  }).then(r => r.json()).then(d => {
    var parts = [];
    var form = document.getElementById('ocrText').closest('form');
    if (d.amount) { form.querySelector('input[name=amount]').value = d.amount; parts.push('مبلغ: ' + d.amount.toLocaleString('fa-IR') + ' ریال' + (d.guessed && d.guessed.includes('toman_to_rial') ? ' (تومان→ریال)' : '')); }
    if (d.jdate) { form.querySelector('input[name=jdate]').value = d.jdate; parts.push('تاریخ: ' + d.jdate); }
    out.textContent = parts.length ? '✓ ' + parts.join(' | ') + ' — پیش از ثبت بازبینی کنید' : 'مبلغ/تاریخی در متن پیدا نشد.';
  }).catch(() => { out.textContent = 'خطا در استخراج.'; });
}

function pceLt(type) {
  const person = document.getElementById('pce-person');
  person.innerHTML = '<option value="">— شخص —</option>';
  (PCE_PEOPLE[type] || []).forEach(p => {
    const o = document.createElement('option');
    o.value = p.id; o.textContent = p.n;
    person.appendChild(o);
  });
  person.style.display = (type && PCE_PEOPLE[type]) ? '' : 'none';
  document.querySelectorAll('#pce-topic option[data-lt]').forEach(o => {
    o.hidden = o.dataset.lt !== '' && o.dataset.lt !== type;
  });
}
</script>
@endsection