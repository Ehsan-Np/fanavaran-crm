@extends('layouts.app')
@section('title', 'صورتحساب ' . ($type === 'fisherman' ? 'صیاد' : 'راننده') . ': ' . $st['party']->name)
@section('content')

@php $label = $type === 'fisherman' ? 'صیاد' : 'راننده'; @endphp

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:center">
  <a href="{{ $type === 'fisherman' ? route('fishermen.index') : route('drivers.index') }}" class="btn btn-sm btn-outline">→ فهرست {{ $label }}‌ها</a>
  <span class="badge b-gold" style="font-size:13px">{{ $type === 'fisherman' ? '🎣' : '🚛' }} {{ $st['party']->name }}</span>
  <form method="GET" style="display:inline-flex;gap:6px">
    <input name="year" value="{{ $jYear }}" placeholder="سال (خالی = کل)" style="width:110px">
    <button class="btn btn-sm btn-primary">فیلتر سال</button>
  </form>
  <span style="margin-inline-start:auto;display:flex;gap:6px;flex-wrap:wrap">
    <a class="btn btn-sm btn-gold" target="_blank" href="{{ route('partyfinance.print', ['type' => $type, 'id' => $st['party']->id, 'year' => $jYear, 'with_price' => 1]) }}">🖨 صدور صورتحساب</a>
    <a class="btn btn-sm btn-outline" target="_blank" href="{{ route('partyfinance.print', ['type' => $type, 'id' => $st['party']->id, 'year' => $jYear, 'with_price' => 0]) }}">🖨 صدور صورتحساب بدون قیمت</a>
    <a class="btn btn-sm btn-outline" target="_blank" href="{{ route('public.party-statement', \App\Http\Controllers\PartyFinanceController::ensurePartyToken($st['party'])) }}" title="لینک انحصاری آنلاین — قابل ارسال به {{ $label }}">🌐 نسخه آنلاین {{ $label }}</a>
    <form method="POST" action="{{ route('partyfinance.gl', ['type' => $type, 'id' => $st['party']->id]) }}" style="display:inline">@csrf
      <input type="hidden" name="year" value="{{ $jYear ?: \Morilog\Jalali\Jalalian::now()->getYear() }}">
      <button class="btn btn-sm btn-outline">📒 صدور سند حسابداری</button>
    </form>
  </span>
</div>

{{-- ═══ خلاصه لحظه‌ای ═══ --}}
<div class="grid g4" style="margin-bottom:12px">
  <div class="stat"><div class="num">{{ number_format($st['total_weight']) }} کیلوگرم</div><div class="lbl">جمع بار تحویلی</div></div>
  <div class="stat"><div class="num money" style="font-size:16px">{{ \App\Services\Money::rial($st['total_value']) }}</div><div class="lbl">ارزش بارها (ریال)</div></div>
  <div class="stat"><div class="num money" style="font-size:16px">{{ \App\Services\Money::rial($st['total_paid']) }}</div><div class="lbl">جمع واریزی‌ها (ریال)</div></div>
  <div class="stat gold"><div class="num money" style="font-size:16px;color:{{ $st['balance'] > 0 ? 'var(--red)' : 'var(--green)' }}">{{ \App\Services\Money::rial(abs($st['balance'])) }}</div>
    <div class="lbl">{{ $st['balance'] > 0 ? "طلب {$label} (بستانکار)" : ($st['balance'] < 0 ? "بدهکاری {$label}" : 'تسویه کامل ✓') }}</div></div>
</div>
{{-- (v5.22) داده‌های آماری کلان — فقط پنل مدیر سایت / مدیر حسابداری / مدیرعامل --}}
@if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('finance') || auth()->user()->hasRole('ceo'))
@php
  $aggLoads = \App\Models\WeighbridgeRecord::where('direction', 'in')->whereNotNull('fisherman_id');
  $aggStats = [
    'parties' => $type === 'fisherman' ? \App\Models\Fisherman::count() : \App\Models\Driver::count(),
    'total_w' => (clone $aggLoads)->sum('net_weight'),
    'total_paid_all' => \App\Models\FishermanPayment::sum('amount'),
    'share' => $st['total_weight'] > 0 && (clone $aggLoads)->sum('net_weight') > 0 ? round($st['total_weight'] * 100 / (clone $aggLoads)->sum('net_weight'), 1) : 0,
  ];
@endphp
<div class="card" style="margin-bottom:12px">
  <div class="card-h">📊 داده‌های آماری کلان (ویژه مدیریت ارشد و حسابداری)
    <span style="margin-inline-start:auto;display:flex;gap:6px">
      <a class="btn btn-sm btn-outline" href="{{ route('fisherfinance.monthly') }}">گزارش ماهانه همه صیادان</a>
      <a class="btn btn-sm btn-outline" href="{{ route('fisherfinance.annual') }}">گزارش سالانه تجمیعی</a>
    </span>
  </div>
  <div class="card-b" style="display:flex;gap:18px;flex-wrap:wrap;font-size:13px">
    <div>👥 کل {{ $label }}‌ها: <strong>{{ number_format($aggStats['parties']) }}</strong></div>
    <div>⚖ کل تناژ ورودی کارخانه: <strong>{{ number_format($aggStats['total_w']) }} کیلوگرم</strong></div>
    <div>💰 کل واریزی به صیادان: <strong>{{ \App\Services\Money::rial($aggStats['total_paid_all']) }} ریال</strong></div>
    <div>📈 سهم این {{ $label }} از کل بار: <strong>{{ $aggStats['share'] }}٪</strong></div>
  </div>
</div>
@endif

@if($st['komati'] > 0 || $st['bonuses'] > 0 || $st['deductions'] > 0)
<div class="grid g3" style="margin-bottom:16px">
  @if($type === 'fisherman')<div class="stat"><div class="num money" style="font-size:15px">{{ \App\Services\Money::rial($st['komati']) }}</div><div class="lbl">دستمزد کماطی ({{ number_format((float)$st['party']->komati_per_kg) }} ریال/کیلو)</div></div>@endif
  <div class="stat"><div class="num money" style="font-size:15px;color:var(--green)">{{ \App\Services\Money::rial($st['bonuses']) }}</div><div class="lbl">پاداش‌ها</div></div>
  <div class="stat"><div class="num money" style="font-size:15px;color:var(--red)">{{ \App\Services\Money::rial($st['deductions']) }}</div><div class="lbl">کسورات</div></div>
</div>
@endif

<div class="grid g2" style="grid-template-columns: 1fr 380px">
  <div>
    {{-- ═══ بارها + تسویه FIFO ═══ --}}
    @php
      // (v5.22) ویرایش قبض از داخل صورتحساب — فقط مدیر سایت (admin)، مدیر حسابداری (finance) و مدیرعامل (ceo)
      $canEditTicket = auth()->user()->hasRole('admin') || auth()->user()->hasRole('finance') || auth()->user()->hasRole('ceo');
    @endphp
    <div class="card">
      <div class="card-h">🚚 بارهای تحویلی ({{ count($st['loads']) }}) — تسویه خودکار واریزی‌ها به‌ترتیب تاریخ (FIFO)</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>قبض</th><th>تاریخ</th><th>محصول</th><th>وزن (کیلوگرم)</th><th>نرخ</th><th>ارزش</th><th>تسویه‌شده</th><th>مانده</th><th></th></tr>
          @forelse($st['loads'] as $row)
          <tr style="{{ $row['remaining'] <= 0 ? 'background:#f0fdf4' : '' }}">
            <td>{{ $row['record']->ticket_no ?: $row['record']->id }}</td>
            <td>{{ $row['record']->jdate }}</td>
            <td style="font-size:12px">{{ $row['record']->product_name }}</td>
            <td class="money">{{ number_format((float)$row['record']->net_weight) }}</td>
            <td style="font-size:11px">{{ $row['rate_used'] !== null ? number_format($row['rate_used']) . ' ر/کیلو' : '' }}<div style="color:var(--muted);font-size:10px">{{ $row['rate_source'] }}</div></td>
            <td class="money">{{ \App\Services\Money::rial($row['value']) }}</td>
            <td class="money" style="color:var(--green)">{{ $row['settled'] > 0 ? \App\Services\Money::rial($row['settled']) : '—' }}</td>
            <td class="money" style="color:{{ $row['remaining'] > 0 ? 'var(--red)' : 'var(--green)' }}">{{ $row['remaining'] > 0 ? \App\Services\Money::rial($row['remaining']) : '✓ صفر' }}</td>
            <td style="white-space:nowrap">
              <a class="btn btn-sm btn-outline" href="{{ route('weighbridge.print', $row['record']) }}" target="_blank" title="چاپ قبض A5">🖨</a>
              @if($canEditTicket)
              <button type="button" class="btn btn-sm btn-outline" onclick="document.getElementById('editPfWb{{ $row['record']->id }}').style.display='flex'" title="ویرایش قبض">✏</button>
              {{-- مودال ویرایش قبض از داخل صورتحساب --}}
              <div id="editPfWb{{ $row['record']->id }}" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:999;align-items:center;justify-content:center" onclick="if(event.target===this)this.style.display='none'">
                <div class="card" style="width:560px;max-width:94vw;margin:0;max-height:90vh;overflow-y:auto;text-align:right" onclick="event.stopPropagation()">
                  <div class="card-h">✏ ویرایش قبض {{ $row['record']->ticket_no }}</div>
                  <div class="card-b">
                    <form method="POST" action="{{ route('weighbridge.update', $row['record']) }}">
                      @csrf @method('PUT')
                      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                        <div><label>شماره قبض *</label><input name="ticket_no" value="{{ $row['record']->ticket_no }}" required></div>
                        <div><label>تاریخ (شمسی) *</label><input name="jdate" value="{{ $row['record']->jdate }}" style="direction:ltr;text-align:center" required></div>
                        <input type="hidden" name="direction" value="{{ $row['record']->direction }}">
                        <div><label>فروشنده/صیاد</label><input name="seller_name" value="{{ $row['record']->seller_name }}"></div>
                        <div><label>راننده</label><input name="driver_name" value="{{ $row['record']->driver_name }}"></div>
                        <div><label>کالا</label><input name="product_name" value="{{ $row['record']->product_name }}"></div>
                        <div><label>وزن خالص (کیلوگرم)</label><input name="net_weight" type="number" value="{{ (int)$row['record']->net_weight }}"></div>
                        <div><label>فی هر تن (ریال)</label><input name="price_per_ton" type="number" value="{{ (int)$row['record']->price_per_ton }}"></div>
                        <div><label>پرداخت</label><input name="payment_method" value="{{ $row['record']->payment_method }}"></div>
                      </div>
                      <div style="display:flex;gap:8px;margin-top:12px">
                        <button class="btn btn-gold" style="flex:1">💾 ذخیره تغییرات قبض</button>
                        <button type="button" class="btn btn-outline" onclick="document.getElementById('editPfWb{{ $row['record']->id }}').style.display='none'">انصراف</button>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
              @endif
            </td>
          </tr>
          @empty
          <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:24px">باری ثبت نشده</td></tr>
          @endforelse
        </table>
      </div>
    </div>

    {{-- ═══ آرشیو سال / ماه — (v5.22) خطوط جداکننده کامل بین همه فیلدها + تراز دقیق محتوا زیر عنوان ستون ═══ --}}
    <div class="card">
      <div class="card-h">🗓 آرشیو ماهانه بار و واریزی (به تفکیک سال/ماه)</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table style="border-collapse:collapse;table-layout:fixed;min-width:640px">
          <tr>
            <th style="border:1px solid var(--border);text-align:right;width:26%">ماه</th>
            <th style="border:1px solid var(--border);text-align:center;width:13%">تعداد بار</th>
            <th style="border:1px solid var(--border);text-align:center;width:17%">وزن (کیلوگرم)</th>
            <th style="border:1px solid var(--border);text-align:center;width:22%">ارزش (ریال)</th>
            <th style="border:1px solid var(--border);text-align:center;width:22%">واریزی (ریال)</th>
          </tr>
          @forelse($st['monthly'] as $ym => $m)
          <tr>
            <td style="border:1px solid var(--border);text-align:right"><strong>{{ $ym }}</strong> — {{ \App\Models\Payslip::monthName((int)substr($ym, 5, 2)) }}</td>
            <td style="border:1px solid var(--border);text-align:center">{{ $m['loads'] ?? 0 }}</td>
            <td style="border:1px solid var(--border);text-align:center;direction:ltr">{{ number_format($m['weight'] ?? 0) }}</td>
            <td style="border:1px solid var(--border);text-align:center;direction:ltr">{{ \App\Services\Money::rial($m['value'] ?? 0) }}</td>
            <td style="border:1px solid var(--border);text-align:center;direction:ltr">{{ \App\Services\Money::rial($m['paid'] ?? 0) }}</td>
          </tr>
          @empty
          <tr><td colspan="5" style="border:1px solid var(--border);text-align:center;color:var(--muted);padding:20px">داده‌ای نیست</td></tr>
          @endforelse
        </table>
      </div>
    </div>

    {{-- ═══ واریزی‌ها ═══ --}}
    <div class="card">
      <div class="card-h">💰 واریزی‌ها ({{ $st['payments']->count() }})</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>تاریخ</th><th>مبلغ (ریال)</th><th>بانک</th><th>پیگیری</th><th>منبع</th>@if($type==='driver')<th></th>@endif</tr>
          @forelse($st['payments'] as $p)
          <tr>
            <td>{{ $p->jdate }}</td>
            <td class="money">{{ \App\Services\Money::rial($p->amount) }}</td>
            <td>{{ $p->bank_name ?: '—' }}</td>
            <td style="font-size:11px">{{ $p->reference_no ?: '—' }}</td>
            <td><span class="badge b-gray" style="font-size:10px">{{ $p->source === 'bank_import' ? 'درون‌ریزی بانک' : ($p->source === 'sms_auto' ? 'پیامک خودکار' : 'دستی') }}</span></td>
            @if($type==='driver')
            <td>
              <form method="POST" action="{{ route('partyfinance.driverpay.destroy', $p) }}" onsubmit="return confirm('حذف واریزی؟')">@csrf @method('DELETE')
                <button class="btn btn-sm btn-danger">🗑</button>
              </form>
            </td>
            @endif
          </tr>
          @empty
          <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:20px">واریزی ثبت نشده</td></tr>
          @endforelse
        </table>
      </div>
    </div>
  </div>

  <div style="align-self:flex-start">
    {{-- ═══ کماطی (فقط صیاد) ═══ --}}
    @if($type === 'fisherman')
    <div class="card">
      <div class="card-h">⚓ دستمزد کماطی</div>
      <div class="card-b">
        <form method="POST" action="{{ route('partyfinance.komati', $st['party']) }}">
          @csrf
          <div style="display:grid;gap:8px">
            <label style="display:flex;gap:8px;align-items:center;margin:0;font-weight:400;cursor:pointer">
              <input type="checkbox" name="komati_enabled" value="1" @checked($st['party']->komati_enabled) style="width:auto">
              این صیاد به‌عنوان <strong>کماط</strong> فعالیت دارد
            </label>
            <div><label>نرخ کماطی (ریال به ازای هر کیلو)</label><input name="komati_per_kg" type="number" min="0" value="{{ (float)$st['party']->komati_per_kg + 0 }}"></div>
            @if($st['party']->komati_enabled && $st['komati'] > 0)
            <div class="alert alert-ok" style="margin:0;font-size:12px">{{ number_format($st['total_weight'], 1) }} کیلو × {{ number_format((float)$st['party']->komati_per_kg) }} ریال = <strong>{{ \App\Services\Money::rial($st['komati']) }} ریال</strong></div>
            @endif
            <button class="btn btn-sm btn-gold">💾 ذخیره</button>
          </div>
        </form>
      </div>
    </div>
    @else
    <div class="card">
      <div class="card-h">🚛 نرخ پیش‌فرض کرایه</div>
      <div class="card-b">
        <form method="POST" action="{{ route('partyfinance.driverrate', $st['party']) }}">
          @csrf
          <div style="display:grid;gap:8px">
            <div><label>کرایه هر کیلو (ریال)</label><input name="default_freight_per_kg" type="number" min="0" value="{{ (float)($st['party']->default_freight_per_kg ?? 0) + 0 }}" required></div>
            <button class="btn btn-sm btn-gold">💾 ذخیره</button>
          </div>
        </form>
      </div>
    </div>
    {{-- واریزی جدید راننده --}}
    <div class="card">
      <div class="card-h">💰 ثبت واریزی راننده</div>
      <div class="card-b">
        <form method="POST" action="{{ route('partyfinance.driverpay.store') }}">
          @csrf
          <input type="hidden" name="driver_id" value="{{ $st['party']->id }}">
          <div style="display:grid;gap:8px">
            <div><label>مبلغ (ریال) *</label><input name="amount" type="number" min="1000" required></div>
            <div><label>تاریخ (شمسی) *</label><input name="jdate" value="{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}" required></div>
            <div style="display:flex;gap:6px">
              <input name="bank_name" placeholder="بانک" style="flex:1">
              <input name="reference_no" placeholder="پیگیری" style="flex:1">
            </div>
            <button class="btn btn-sm btn-gold">ثبت واریزی</button>
          </div>
        </form>
      </div>
    </div>
    @endif

    {{-- ═══ پاداش / کسور ═══ --}}
    <div class="card">
      <div class="card-h">🎁 پاداش / کسور ({{ $st['adjustments']->count() }})</div>
      <div class="card-b">
        @if($st['adjustments']->count())
        <table style="margin-bottom:10px">
          <tr><th>نوع</th><th>تاریخ</th><th>مبلغ</th><th></th></tr>
          @foreach($st['adjustments'] as $adj)
          <tr>
            <td><span class="badge {{ $adj->kind=='bonus'?'b-green':'b-red' }}">{{ $adj->kindLabel() }}</span>@if($adj->note)<div style="font-size:10px;color:var(--muted)">{{ $adj->note }}</div>@endif</td>
            <td style="font-size:11.5px">{{ $adj->jdate }}</td>
            <td class="money">{{ \App\Services\Money::rial($adj->amount) }}</td>
            <td>
              <form method="POST" action="{{ route('partyfinance.adjust.destroy', $adj) }}" onsubmit="return confirm('حذف؟')">@csrf @method('DELETE')
                <button class="btn btn-sm btn-danger" style="padding:2px 8px">✖</button>
              </form>
            </td>
          </tr>
          @endforeach
        </table>
        @endif
        <form method="POST" action="{{ route('partyfinance.adjust.store') }}">
          @csrf
          <input type="hidden" name="party_type" value="{{ $type }}">
          <input type="hidden" name="party_id" value="{{ $st['party']->id }}">
          <div style="display:grid;gap:8px">
            <div style="display:flex;gap:6px">
              <select name="kind" style="flex:1"><option value="bonus">🎁 پاداش</option><option value="deduction">➖ کسر</option></select>
              <input name="jdate" value="{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}" style="flex:1" required>
            </div>
            <input name="amount" type="number" min="1" placeholder="مبلغ (ریال)" required>
            <input name="note" placeholder="شرح (اختیاری)">
            <button class="btn btn-sm btn-outline">➕ افزودن</button>
          </div>
        </form>
      </div>
    </div>

    {{-- ═══ نرخ‌های بازه‌ای حاکم ═══ --}}
    <div class="card">
      <div class="card-h">💹 نرخ‌های بازه‌ای حاکم
        <a class="btn btn-sm btn-outline" href="{{ route('partyfinance.prices', ['type' => $type]) }}">مدیریت نرخ‌ها</a>
      </div>
      <div class="card-b" style="padding:0">
        <table>
          <tr><th>دامنه</th><th>بازه</th><th>نرخ (ر/کیلو)</th></tr>
          @forelse($periods as $pp)
          <tr>
            <td style="font-size:11.5px">{{ $pp->scope_id ? '👤 شخصی' : '🌐 گروهی' }}</td>
            <td style="font-size:11.5px">{{ $pp->from_jdate }} تا {{ $pp->to_jdate }}</td>
            <td class="money">{{ number_format((float)$pp->price_per_kg) }}</td>
          </tr>
          @empty
          <tr><td colspan="3" style="text-align:center;color:var(--muted);padding:14px">نرخ بازه‌ای تعریف نشده — نرخ پیش‌فرض ({{ number_format($st['default_rate']) }} ریال) اعمال می‌شود</td></tr>
          @endforelse
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
