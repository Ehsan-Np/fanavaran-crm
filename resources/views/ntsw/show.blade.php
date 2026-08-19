@extends('layouts.app')
@section('title', 'پرونده تجاری ' . $order->file_no)
@section('content')

<div style="margin-bottom:14px;display:flex;gap:8px;flex-wrap:wrap">
  <a href="{{ route('ntsw.index') }}" class="btn btn-sm btn-outline">→ پرونده‌های تجاری</a>
  <span class="badge {{ $order->kind === 'import' ? 'b-blue' : 'b-green' }}" style="font-size:12px">{{ $order->kindLabel() }}</span>
  <span class="badge b-gold" style="font-size:12px">{{ $order->statusLabel() }}</span>
  @if($order->order_no)
  <form method="POST" action="{{ route('ntsw.sync-api', $order) }}" style="display:inline">@csrf
    <button class="btn btn-sm btn-outline">📡 همگام‌سازی با NTSW (کارگزاری)</button>
  </form>
  @endif
  @if(($d = $order->daysToExpire()) !== null && $d <= 30)
    <span class="badge" style="background:#fee2e2;color:#b91c1c;font-size:12px">⏰ {{ $d < 0 ? 'اعتبار منقضی شده!' : "فقط $d روز تا انقضا" }}</span>
  @endif
</div>

{{-- نوار پیشرفت گردش کار --}}
<div class="card" style="margin-bottom:16px">
  <div class="card-b">
    <div style="display:flex;gap:4px;flex-wrap:wrap">
      @foreach(\App\Models\NtswOrder::FLOW as $k => $l)
        @php $keys = array_keys(\App\Models\NtswOrder::FLOW); $cur = array_search($order->status, $keys); $idx = array_search($k, $keys); @endphp
        <div style="flex:1;min-width:110px;text-align:center;padding:8px 4px;border-radius:8px;font-size:11px;font-weight:700;
          {{ $idx < $cur ? 'background:#e6f4ea;color:#276749' : ($idx === $cur ? 'background:var(--navy);color:#fff' : 'background:#f1f5f9;color:#94a3b8') }}">
          {{ $idx < $cur ? '✓' : ($idx === $cur ? '●' : ($idx + 1)) }} {{ $l }}
        </div>
      @endforeach
    </div>
    <form method="POST" action="{{ route('ntsw.status', $order) }}" style="display:flex;gap:8px;margin-top:12px;align-items:flex-end;flex-wrap:wrap">
      @csrf
      <div style="flex:1;min-width:220px"><label>تغییر مرحله پرونده</label>
        <select name="status">
          @foreach(\App\Models\NtswOrder::FLOW as $k => $l)<option value="{{ $k }}" @selected($order->status===$k)>{{ $l }}</option>@endforeach
          <option value="canceled" @selected($order->status==='canceled')>ابطال پرونده</option>
        </select>
      </div>
      <button class="btn btn-primary">ثبت مرحله</button>
      <form method="POST" action="{{ route('ntsw.extend', $order) }}" style="display:flex;gap:8px;align-items:flex-end">
      </form>
    </form>
    <form method="POST" action="{{ route('ntsw.extend', $order) }}" style="display:flex;gap:8px;margin-top:8px;align-items:flex-end;flex-wrap:wrap">
      @csrf
      <div><label>تمدید اعتبار تا (شمسی)</label><input name="expire_jdate" style="direction:ltr;text-align:center" placeholder="1405/10/01" required></div>
      <button class="btn btn-outline">⏳ ثبت تمدید (تاکنون: {{ $order->extensions }})</button>
    </form>
  </div>
</div>

<div class="grid g2" style="grid-template-columns: 1fr 400px">
  <div style="align-self:flex-start">
    {{-- اقلام کالا --}}
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">📦 اقلام کالا ({{ $order->items->count() }}) — جمع: {{ \App\Services\Money::smart($order->total_value) }} {{ $order->currency }}</div>
      <div class="card-b">
        <table style="margin-bottom:12px">
          <tr><th>شرح</th><th>HS</th><th>شناسه ۱۳ رقمی</th><th>مقدار</th><th>فی</th><th>جمع</th><th></th></tr>
          @forelse($order->items as $it)
          <tr>
            <td>{{ $it->title }}</td>
            <td class="money">{{ $it->hs_code ?: '—' }}</td>
            <td class="money">{{ $it->stuff_code ?: '—' }}</td>
            <td>{{ rtrim(rtrim(number_format($it->qty, 3), '0'), '.') }} {{ $it->unit }}</td>
            <td class="money">{{ \App\Services\Money::smart($it->unit_price) }}</td>
            <td class="money"><strong>{{ \App\Services\Money::smart($it->total_price) }}</strong></td>
            <td><form method="POST" action="{{ route('ntsw.items.remove', [$order, $it]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button></form></td>
          </tr>
          @empty
          <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:16px">قلمی ثبت نشده</td></tr>
          @endforelse
        </table>
        <form method="POST" action="{{ route('ntsw.items.add', $order) }}">
          @csrf
          <div style="display:grid;grid-template-columns:2fr 1fr 1fr;gap:8px">
            <div><label>شرح کالا *</label><input name="title" required></div>
            <div><label>کد HS</label><input name="hs_code" style="direction:ltr;text-align:center"></div>
            <div><label>شناسه ۱۳ رقمی</label><input name="stuff_code" maxlength="13" pattern="\d{13}" style="direction:ltr;text-align:center"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:8px;margin-top:8px;align-items:flex-end">
            <div><label>مقدار *</label><input name="qty" type="number" step="0.001" min="0.001" required></div>
            <div><label>واحد</label><input name="unit" placeholder="تن / کیلوگرم"></div>
            <div><label>فی ({{ $order->currency }}) *</label><input name="unit_price" type="number" step="0.01" min="0" required></div>
            <button class="btn btn-gold">＋ افزودن</button>
          </div>
        </form>
      </div>
    </div>

    {{-- مجوزها --}}
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">📜 مجوزهای سازمان‌های همجوار ({{ $order->licenses->count() }})</div>
      <div class="card-b">
        <table style="margin-bottom:12px">
          <tr><th>مجوز</th><th>سازمان</th><th>شماره</th><th>صدور</th><th>انقضا</th><th>وضعیت</th><th></th></tr>
          @forelse($order->licenses as $lic)
          <tr>
            <td>{{ $lic->title }}</td>
            <td>{{ $lic->authority ?: '—' }}</td>
            <td class="money">{{ $lic->number ?: '—' }}</td>
            <td class="money">{{ $lic->issue_jdate ?: '—' }}</td>
            <td class="money">{{ $lic->expire_jdate ?: '—' }}</td>
            <td>
              <form method="POST" action="{{ route('ntsw.licenses.update', [$order, $lic]) }}" style="display:flex;gap:4px">
                @csrf @method('PUT')
                <input type="hidden" name="number" value="{{ $lic->number }}">
                <select name="status" onchange="this.form.submit()" style="font-size:11px;padding:4px">
                  @foreach(\App\Models\NtswLicense::STATUSES as $k => $l)<option value="{{ $k }}" @selected($lic->status===$k)>{{ $l }}</option>@endforeach
                </select>
              </form>
            </td>
            <td><form method="POST" action="{{ route('ntsw.licenses.remove', [$order, $lic]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button></form></td>
          </tr>
          @empty
          <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:16px">مجوزی ثبت نشده</td></tr>
          @endforelse
        </table>
        <form method="POST" action="{{ route('ntsw.licenses.add', $order) }}">
          @csrf
          <div style="display:grid;grid-template-columns:2fr 1fr 1fr;gap:8px">
            <div><label>نوع مجوز *</label>
              <input name="title" list="commonLic" required placeholder="انتخاب یا تایپ...">
              <datalist id="commonLic">@foreach($commonLicenses as $cl)<option value="{{ $cl }}">@endforeach</datalist>
            </div>
            <div><label>سازمان</label><input name="authority" placeholder="دامپزشکی کشور"></div>
            <div><label>شماره مجوز</label><input name="number" style="direction:ltr;text-align:center"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:8px;margin-top:8px;align-items:flex-end">
            <div><label>تاریخ صدور</label><input name="issue_jdate" style="direction:ltr;text-align:center" placeholder="1405/06/01"></div>
            <div><label>انقضا</label><input name="expire_jdate" style="direction:ltr;text-align:center"></div>
            <div><label>وضعیت *</label>
              <select name="status">@foreach(\App\Models\NtswLicense::STATUSES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
            </div>
            <button class="btn btn-gold">＋ ثبت مجوز</button>
          </div>
        </form>
      </div>
    </div>

    {{-- عملیات ارزی --}}
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">💱 عملیات ارزی ({{ $order->currencyOps->count() }})</div>
      <div class="card-b">
        <table style="margin-bottom:12px">
          <tr><th>نوع</th><th>مبلغ</th><th>نرخ (ریال)</th><th>بانک/صرافی</th><th>مرجع</th><th>تاریخ</th><th>وضعیت</th><th></th></tr>
          @forelse($order->currencyOps as $op)
          <tr>
            <td>{{ $op->kindLabel() }}</td>
            <td class="money"><strong>{{ \App\Services\Money::smart($op->amount) }} {{ $op->currency }}</strong></td>
            <td class="money">{{ $op->rate ? number_format($op->rate) : '—' }}</td>
            <td>{{ $op->bank ?: '—' }}</td>
            <td class="money">{{ $op->ref_no ?: '—' }}</td>
            <td class="money">{{ $op->jdate }}</td>
            <td><span class="badge {{ $op->status === 'done' ? 'b-green' : ($op->status === 'failed' ? 'b-red' : 'b-gold') }}">{{ $op->statusLabel() }}</span></td>
            <td><form method="POST" action="{{ route('ntsw.currency.remove', [$order, $op]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button></form></td>
          </tr>
          @empty
          <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:16px">عملیاتی ثبت نشده</td></tr>
          @endforelse
        </table>
        <form method="POST" action="{{ route('ntsw.currency.add', $order) }}">
          @csrf
          <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px">
            <div><label>نوع *</label>
              <select name="kind">@foreach(\App\Models\NtswCurrencyOp::KINDS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
            </div>
            <div><label>مبلغ *</label><input name="amount" type="number" step="0.01" min="0.01" required></div>
            <div><label>ارز *</label><input name="currency" value="{{ $order->currency }}" required style="direction:ltr;text-align:center"></div>
            <div><label>نرخ ریالی</label><input name="rate" type="number" min="0"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr auto;gap:8px;margin-top:8px;align-items:flex-end">
            <div><label>بانک/صرافی</label><input name="bank"></div>
            <div><label>شماره مرجع</label><input name="ref_no" style="direction:ltr;text-align:center"></div>
            <div><label>تاریخ (شمسی)</label><input name="jdate" style="direction:ltr;text-align:center" placeholder="امروز"></div>
            <div><label>وضعیت *</label>
              <select name="status">@foreach(\App\Models\NtswCurrencyOp::STATUSES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
            </div>
            <button class="btn btn-gold">＋ ثبت</button>
          </div>
        </form>
      </div>
    </div>

    {{-- عملیات گمرکی --}}
    <div class="card">
      <div class="card-h">🛃 عملیات گمرکی ({{ $order->customsOps->count() }})</div>
      <div class="card-b">
        <table style="margin-bottom:12px">
          <tr><th>کوتاژ</th><th>گمرک</th><th>تاریخ اظهار</th><th>حقوق ورودی (ریال)</th><th>وضعیت</th><th></th></tr>
          @forelse($order->customsOps as $op)
          <tr>
            <td class="money"><strong>{{ $op->cottage_no ?: '—' }}</strong></td>
            <td>{{ $op->customs_name ?: '—' }}</td>
            <td class="money">{{ $op->declare_jdate }}</td>
            <td class="money">{{ $op->duties_amount ? number_format($op->duties_amount) : '—' }}</td>
            <td><span class="badge {{ $op->status === 'cleared' ? 'b-green' : 'b-gold' }}">{{ $op->statusLabel() }}</span></td>
            <td><form method="POST" action="{{ route('ntsw.customs.remove', [$order, $op]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button></form></td>
          </tr>
          @empty
          <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:16px">عملیاتی ثبت نشده</td></tr>
          @endforelse
        </table>
        <form method="POST" action="{{ route('ntsw.customs.add', $order) }}">
          @csrf
          <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr 1fr auto;gap:8px;align-items:flex-end">
            <div><label>شماره کوتاژ</label><input name="cottage_no" style="direction:ltr;text-align:center"></div>
            <div><label>گمرک</label><input name="customs_name" value="{{ $order->target_customs }}"></div>
            <div><label>تاریخ اظهار</label><input name="declare_jdate" style="direction:ltr;text-align:center" placeholder="امروز"></div>
            <div><label>حقوق ورودی (ریال)</label><input name="duties_amount" type="number" min="0"></div>
            <div><label>وضعیت *</label>
              <select name="status">@foreach(\App\Models\NtswCustomsOp::STATUSES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
            </div>
            <button class="btn btn-gold">＋ ثبت</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  {{-- ستون کناری: مشخصات پرونده --}}
  <div style="align-self:flex-start">
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">⚙️ مشخصات پرونده</div>
      <div class="card-b">
        <form method="POST" action="{{ route('ntsw.update', $order) }}">
          @csrf @method('PUT')
          <div style="display:grid;gap:10px">
            <div><label>نوع *</label>
              <select name="kind">@foreach(\App\Models\NtswOrder::KINDS as $k => $l)<option value="{{ $k }}" @selected($order->kind===$k)>{{ $l }}</option>@endforeach</select>
            </div>
            <div><label>شرح کالا *</label><input name="goods_summary" value="{{ $order->goods_summary }}" required></div>
            <div><label>شماره ثبت سفارش NTSW</label><input name="order_no" value="{{ $order->order_no }}" style="direction:ltr;text-align:center"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
              <div><label>کد HS</label><input name="hs_code" value="{{ $order->hs_code }}" style="direction:ltr;text-align:center"></div>
              <div><label>کشور</label><input name="origin_country" value="{{ $order->origin_country }}"></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
              <div><label>ارز *</label><input name="currency" value="{{ $order->currency }}" required style="direction:ltr;text-align:center"></div>
              <div><label>ارزش کل</label><input name="total_value" type="number" step="0.01" value="{{ $order->total_value }}" style="direction:ltr;text-align:center"></div>
            </div>
            <div><label>محل تامین ارز</label>
              <select name="currency_source"><option value="">—</option>
                @foreach(\App\Models\NtswOrder::CURRENCY_SOURCES as $k => $l)<option value="{{ $k }}" @selected($order->currency_source===$k)>{{ $l }}</option>@endforeach
              </select>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
              <div><label>بانک عامل</label><input name="operating_bank" value="{{ $order->operating_bank }}"></div>
              <div><label>گمرک هدف</label><input name="target_customs" value="{{ $order->target_customs }}"></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
              <div><label>تاریخ ثبت سفارش</label><input name="register_jdate" value="{{ $order->register_jdate }}" style="direction:ltr;text-align:center"></div>
              <div><label>انقضای اعتبار</label><input name="expire_jdate" value="{{ $order->expire_jdate }}" style="direction:ltr;text-align:center"></div>
            </div>
            {{-- v5.10 — پروفرما و فروشنده خارجی (الزامات ثبت سفارش NTSW) --}}
            <div style="border-top:1px dashed var(--border);padding-top:8px;font-weight:700;font-size:12px;color:var(--navy)">📄 پیش‌فاکتور (پروفرما) و فروشنده خارجی</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
              <div><label>شماره پروفرما</label><input name="proforma_no" value="{{ $order->proforma_no }}" style="direction:ltr;text-align:center"></div>
              <div><label>تاریخ پروفرما</label><input name="proforma_jdate" value="{{ $order->proforma_jdate }}" style="direction:ltr;text-align:center"></div>
            </div>
            <div><label>نام فروشنده خارجی</label><input name="seller_name" value="{{ $order->seller_name }}"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px">
              <div><label>شناسه فروشنده NTSW (۱۰ رقمی)</label><input name="seller_id_ntsw" value="{{ $order->seller_id_ntsw }}" maxlength="10" style="direction:ltr;text-align:center"></div>
              <div><label>کشور فروشنده</label><input name="seller_country" value="{{ $order->seller_country }}"></div>
              <div><label>اینکوترمز</label>
                <select name="incoterm"><option value="">—</option>
                  @foreach(['EXW','FCA','FOB','CFR','CIF','CPT','CIP','DAP','DPU','DDP'] as $ic)<option value="{{ $ic }}" @selected($order->incoterm===$ic)>{{ $ic }}</option>@endforeach
                </select>
              </div>
            </div>
            <div><label>مهلت رفع تعهد ارزی (شمسی)</label><input name="commitment_deadline_jdate" value="{{ $order->commitment_deadline_jdate }}" style="direction:ltr;text-align:center" placeholder="1406/02/01"></div>
            <div><label>یادداشت</label><textarea name="notes" rows="3">{{ $order->notes }}</textarea></div>
            <button class="btn btn-primary">💾 ذخیره</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card" style="margin-bottom:14px">
      <div class="card-h">📊 خلاصه پرونده</div>
      <div class="card-b" style="font-size:12.5px;line-height:2.3">
        شماره پرونده: <strong style="direction:ltr;display:inline-block">{{ $order->file_no }}</strong><br>
        ایجاد: {{ \Morilog\Jalali\Jalalian::fromDateTime($order->created_at)->format('Y/m/d H:i') }} — {{ $order->creator->name ?? '—' }}<br>
        مجوزهای صادرشده: {{ $order->licenses->where('status', 'issued')->count() }} از {{ $order->licenses->count() }}<br>
        ارز تامین‌شده: {{ \App\Services\Money::smart($order->currencyOps->where('status', 'done')->sum('amount')) }} از {{ \App\Services\Money::smart($order->total_value) }} {{ $order->currency }}<br>
        حقوق ورودی پرداختی: {{ number_format($order->customsOps->sum('duties_amount')) }} ریال<br>
        تمدیدها: {{ $order->extensions }} بار<br>
        رفع تعهد ارزی:
        @if($order->commitment_settled)
          <span class="badge b-green">✓ انجام شد — {{ $order->commitment_settled_jdate }}</span>
        @else
          <span class="badge b-gold">در تعهد</span>
          @if($order->commitment_deadline_jdate)<span style="font-size:11px;color:var(--muted)"> (مهلت: {{ $order->commitment_deadline_jdate }})</span>@endif
        @endif
      </div>
    </div>

    @if(!$order->commitment_settled)
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">✅ رفع تعهد ارزی</div>
      <div class="card-b">
        <div style="font-size:12px;color:var(--muted);line-height:2;margin-bottom:10px">
          پس از ارائه اسناد ترخیص/برگشت ارز به بانک و تایید رفع تعهد در سامانه، اینجا ثبت کنید — پرونده مختومه می‌شود.
        </div>
        <form method="POST" action="{{ route('ntsw.settle', $order) }}" onsubmit="return confirm('رفع تعهد ارزی پرونده {{ $order->file_no }} ثبت و پرونده مختومه شود؟')">
          @csrf
          <button class="btn btn-gold" style="width:100%">✅ ثبت رفع تعهد ارزی و اختتام پرونده</button>
        </form>
      </div>
    </div>
    @endif

    <div class="card">
      <div class="card-h">🗑 حذف پرونده</div>
      <div class="card-b">
        <form method="POST" action="{{ route('ntsw.destroy', $order) }}" onsubmit="return confirm('پرونده {{ $order->file_no }} با همه اقلام/مجوزها/عملیات حذف شود؟')">
          @csrf @method('DELETE')
          <button class="btn btn-danger" style="width:100%">حذف کامل پرونده</button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
