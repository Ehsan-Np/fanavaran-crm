<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<title>فاکتور {{ $inv->invoice_no }}</title>
<style>
  @page { size: A4; margin: 12mm; }
  body { font-family: Tahoma, sans-serif; font-size: 12px; color: #111; margin: 0; }
  .frame { border: 2px solid #123; border-radius: 8px; padding: 14px; }
  .head { display: flex; justify-content: space-between; align-items: center; gap: 12px; border-bottom: 2px solid #123; padding-bottom: 10px; margin-bottom: 10px; }
  .head h1 { font-size: 17px; margin: 0 0 4px; }
  .meta { font-size: 11px; color: #444; line-height: 1.9; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
  th, td { border: 1px solid #999; padding: 5px 7px; text-align: right; }
  th { background: #eef2f7; font-size: 11px; }
  .money { text-align: left; direction: ltr; }
  .noborder td { border: none; padding: 2px 4px; }
  .taxid { font-family: monospace; direction: ltr; letter-spacing: 1px; }
  .stamp { border: 2px dashed #b00; color: #b00; display: inline-block; padding: 3px 12px; border-radius: 6px; font-weight: 700; transform: rotate(-4deg); }
  .sign { display: flex; gap: 14px; margin-top: 14px; }
  .sign div { flex: 1; border: 1px solid #bbb; border-radius: 6px; min-height: 70px; padding: 6px; font-size: 11px; color: #555; }
  @media print { .noprint { display: none; } }
</style>
</head>
<body onload="window.print()">
<div class="frame">

  <div class="head">
    <div style="display:flex;align-items:center;gap:10px">
      @if(\App\Services\Branding::get('print_show_logo') === '1' || true)
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="" style="width:17mm;height:17mm;object-fit:contain">
      @endif
      <div>
        <h1>{{ \App\Models\AppSetting::get('company_name', 'شرکت فن آوران دریا') }}</h1>
        <div class="meta">
          {{ $inv->kind === 'official' ? 'فاکتور فروش رسمی (صورتحساب کالا و خدمات)' : 'فاکتور فروش' }}
          @if($inv->status === 'void') — <span class="stamp">باطل شد</span>@endif
        </div>
      </div>
    </div>
    <div class="meta" style="text-align:left">
      شماره: <strong>{{ $inv->invoice_no }}</strong><br>
      تاریخ: {{ $inv->jdate }}<br>
      تسویه: {{ $inv->setmLabel() }}
    </div>
  </div>

  @php $lastDoc = $inv->dispatch?->moadian; @endphp
  @if($inv->kind === 'official' && $lastDoc && $lastDoc->taxid && $inv->dispatch->status !== 'none')
  <div style="background:#f0fdf4;border:1px solid #86efac;border-radius:6px;padding:6px 10px;margin-bottom:8px;font-size:11px">
    ✅ ثبت‌شده در سامانه مودیان — شماره منحصر به فرد مالیاتی: <span class="taxid"><strong>{{ $lastDoc->taxid }}</strong></span>
    @if($lastDoc->simulated) <span class="stamp" style="color:#c60;border-color:#c60;font-size:10px">شبیه‌سازی</span>@endif
  </div>
  @endif

  {{-- فروشنده / خریدار --}}
  <table>
    <tr><th colspan="4" style="background:#dbe7f5">مشخصات فروشنده</th></tr>
    <tr>
      <td>نام: <strong>{{ \App\Models\AppSetting::get('company_name', 'شرکت فن آوران دریا') }}</strong></td>
      <td>شماره اقتصادی: {{ $settings['economic_code'] ?: '—' }}</td>
      <td>تلفن: {{ \App\Models\AppSetting::get('company_phone', '—') }}</td>
      <td>کدپستی: {{ \App\Models\AppSetting::get('company_postal', '—') }}</td>
    </tr>
    <tr><td colspan="4">نشانی: {{ \App\Models\AppSetting::get('company_address', '—') }}</td></tr>
    <tr><th colspan="4" style="background:#dbe7f5">مشخصات خریدار</th></tr>
    <tr>
      <td>نام: <strong>{{ $inv->buyer_name ?: 'مصرف‌کننده نهایی' }}</strong></td>
      <td>{{ $inv->tob == 2 ? 'شناسه ملی' : 'کد ملی' }}: {{ $inv->bid ?: '—' }}</td>
      <td>شماره اقتصادی: {{ $inv->tinb ?: '—' }}</td>
      <td>تلفن: {{ $inv->buyer_phone ?: '—' }}</td>
    </tr>
    <tr><td colspan="3">نشانی: {{ $inv->buyer_address ?: '—' }}</td><td>کدپستی: {{ $inv->bpc ?: '—' }}</td></tr>
  </table>

  {{-- اقلام --}}
  <table>
    <tr>
      <th>#</th>
      @if($inv->kind === 'official')<th>شناسه کالا/خدمت</th>@endif
      <th>شرح کالا / خدمت</th><th>واحد</th><th>مقدار</th><th>فی (ریال)</th><th>مبلغ کل</th><th>تخفیف</th><th>پس از تخفیف</th>
      <th>ارزش افزوده</th><th>جمع ردیف</th>
    </tr>
    @foreach($inv->items as $i => $it)
    <tr>
      <td>{{ $i + 1 }}</td>
      @if($inv->kind === 'official')<td class="taxid" style="font-size:10px">{{ $it->sstid }}</td>@endif
      <td>{{ $it->title }}</td>
      <td>{{ $it->unitLabel() }}</td>
      <td>{{ rtrim(rtrim(number_format((float)$it->qty, 4), '0'), '.') }}</td>
      <td class="money">{{ number_format((float)$it->fee) }}</td>
      <td class="money">{{ number_format((float)$it->prdis) }}</td>
      <td class="money">{{ number_format((float)$it->dis) }}</td>
      <td class="money">{{ number_format((float)$it->adis) }}</td>
      <td class="money">{{ number_format((float)$it->vam) }}</td>
      <td class="money"><strong>{{ number_format((float)$it->total) }}</strong></td>
    </tr>
    @endforeach
    <tr style="background:#eef2f7;font-weight:700">
      <td colspan="{{ $inv->kind === 'official' ? 6 : 5 }}">جمع کل (ریال)</td>
      <td class="money">{{ number_format((float)$inv->total_sum) }}</td>
      <td class="money">{{ number_format((float)$inv->total_discount) }}</td>
      <td class="money">{{ number_format((float)$inv->total_after_discount) }}</td>
      <td class="money">{{ number_format((float)$inv->total_vat) }}</td>
      <td class="money">{{ number_format((float)$inv->grand_total - (float)$inv->shipping_cost) }}</td>
    </tr>
  </table>

  {{-- جمع‌بندی --}}
  <table class="noborder" style="width:auto;margin-right:auto;font-size:12px">
    @if((float)$inv->shipping_cost > 0)<tr class="noborder"><td>هزینه حمل/سایر:</td><td class="money">{{ number_format((float)$inv->shipping_cost) }} ریال</td></tr>@endif
    <tr class="noborder"><td><strong>مبلغ نهایی فاکتور:</strong></td><td class="money"><strong>{{ number_format((float)$inv->grand_total) }} ریال</strong></td></tr>
    @if((float)$inv->prepaid > 0)
    <tr class="noborder"><td>پیش‌پرداخت:</td><td class="money">{{ number_format((float)$inv->prepaid) }} ریال</td></tr>
    <tr class="noborder"><td><strong>مانده قابل پرداخت:</strong></td><td class="money"><strong>{{ number_format($inv->balanceDue()) }} ریال</strong></td></tr>
    @endif
  </table>
  <div style="font-size:11.5px;margin:4px 0 8px"><strong>مبلغ به حروف:</strong> {{ \App\Services\NumberToWords::toWords((int)$inv->grand_total) }} ریال</div>

  @if($inv->terms)
  <div style="border:1px dashed #999;border-radius:6px;padding:8px;font-size:11px;margin-bottom:8px"><strong>توضیحات:</strong> {{ $inv->terms }}</div>
  @endif

  <div class="sign">
    <div>مهر و امضای فروشنده</div>
    <div>نام و امضای خریدار</div>
  </div>

  <div class="meta" style="margin-top:8px;text-align:center;border-top:1px solid #ddd;padding-top:6px">
    مشاهده نسخه آنلاین: {{ route('invoices.public', $inv->public_token) }}
  </div>
</div>
</body>
</html>
