<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>صورتحساب الکترونیکی {{ $inv->inno }}</title>
<style>
  @page { size: A4; margin: 15mm; }
  body { font-family: Tahoma, sans-serif; font-size: 12px; color: #111; }
  h1 { font-size: 16px; text-align: center; margin: 0 0 4px; }
  .sub { text-align: center; color: #555; font-size: 11px; margin-bottom: 12px; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
  th, td { border: 1px solid #999; padding: 5px 7px; text-align: right; }
  th { background: #eef2f7; font-size: 11px; }
  .money { text-align: left; direction: ltr; }
  .taxid { font-family: monospace; direction: ltr; letter-spacing: 1px; }
  .stamp { border: 2px dashed #b00; color: #b00; display: inline-block; padding: 4px 14px; border-radius: 6px; font-weight: 700; transform: rotate(-4deg); }
</style>
</head>
<body onload="window.print()">

<h1>صورتحساب الکترونیکی — {{ $inv->insLabel() }}</h1>
<div class="sub">قانون پایانه‌های فروشگاهی و سامانه مودیان — الگوی {{ $inv->inpLabel() }} — نوع {{ $inv->inty }}</div>

@if($inv->ins == 3)<div style="text-align:center;margin-bottom:8px"><span class="stamp">ابطالی</span></div>@endif
@if($inv->simulated)<div style="text-align:center;margin-bottom:8px"><span class="stamp" style="color:#c60;border-color:#c60">نمونه شبیه‌سازی — فاقد اعتبار مالیاتی</span></div>@endif

<table>
  <tr>
    <th>شماره منحصر به فرد مالیاتی</th><td class="taxid" colspan="3">{{ $inv->taxid ?: '—' }}</td>
  </tr>
  <tr>
    <th>سریال داخلی</th><td>{{ $inv->inno ?: '—' }}</td>
    <th>تاریخ صدور</th><td>{{ $inv->jdate }}</td>
  </tr>
  @if($inv->irtaxid)
  <tr><th>شماره مالیاتی مرجع</th><td class="taxid" colspan="3">{{ $inv->irtaxid }}</td></tr>
  @endif
  <tr>
    <th>فروشنده</th><td>{{ \App\Models\AppSetting::get('company_name', 'شرکت فن آوران دریا') }}</td>
    <th>شماره اقتصادی فروشنده</th><td>{{ $settings['economic_code'] ?: '—' }}</td>
  </tr>
  <tr>
    <th>خریدار</th><td>{{ $inv->buyer_name ?: 'مصرف‌کننده نهایی' }}</td>
    <th>شماره اقتصادی / کد ملی</th><td>{{ $inv->tinb ?: ($inv->bid ?: '—') }}</td>
  </tr>
  <tr>
    <th>روش تسویه</th><td>{{ $inv->setmLabel() }}</td>
    <th>وضعیت سازمان</th><td>{{ $inv->statusLabel() }} {{ $inv->reference_number ? '— رسید: ' . $inv->reference_number : '' }}</td>
  </tr>
</table>

<table>
  <tr><th>#</th><th>شناسه کالا/خدمت</th><th>شرح</th><th>واحد</th><th>مقدار</th><th>فی (ریال)</th><th>قبل تخفیف</th><th>تخفیف</th><th>پس از تخفیف</th><th>نرخ٪</th><th>ارزش افزوده</th><th>جمع ردیف</th></tr>
  @foreach($inv->items as $i => $it)
  <tr>
    <td>{{ $i + 1 }}</td>
    <td class="taxid" style="font-size:10px">{{ $it->sstid }}</td>
    <td>{{ $it->sstt }}</td>
    <td>{{ $it->unitLabel() }}</td>
    <td>{{ rtrim(rtrim(number_format((float)$it->am, 4), '0'), '.') }}</td>
    <td class="money">{{ number_format((float)$it->fee) }}</td>
    <td class="money">{{ number_format((float)$it->prdis) }}</td>
    <td class="money">{{ number_format((float)$it->dis) }}</td>
    <td class="money">{{ number_format((float)$it->adis) }}</td>
    <td>{{ rtrim(rtrim(number_format((float)$it->vra, 2), '0'), '.') }}</td>
    <td class="money">{{ number_format((float)$it->vam) }}</td>
    <td class="money"><strong>{{ number_format((float)$it->tsstam) }}</strong></td>
  </tr>
  @endforeach
  <tr style="background:#eef2f7;font-weight:700">
    <td colspan="6">جمع کل (ریال)</td>
    <td class="money">{{ number_format((float)$inv->tprdis) }}</td>
    <td class="money">{{ number_format((float)$inv->tdis) }}</td>
    <td class="money">{{ number_format((float)$inv->tadis) }}</td>
    <td></td>
    <td class="money">{{ number_format((float)$inv->tvam) }}</td>
    <td class="money">{{ number_format((float)$inv->tbill) }}</td>
  </tr>
</table>

<div style="font-size:11px;color:#555;line-height:2">
  مبلغ نقدی: {{ number_format((float)$inv->cap) }} ریال — مبلغ نسیه: {{ number_format((float)$inv->insp) }} ریال
  @if($inv->notes)<br>یادداشت: {{ $inv->notes }}@endif
</div>

</body>
</html>
