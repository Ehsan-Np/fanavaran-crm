<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تسویه‌حساب صیاد {{ $fisherman->name }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  @page { size: A4 portrait; margin: 0; }
  html, body { font-family: Tahoma, 'Vazirmatn', sans-serif; font-size: 12px; color:#111; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:15mm; }
  .frame { border:2px solid #123; border-radius:8px; padding:6mm; }
  h1 { font-size:16px; text-align:center; margin-bottom:2mm; }
  .sub { text-align:center; font-size:11px; color:#555; margin-bottom:5mm; }
  table { width:100%; border-collapse:collapse; margin-bottom:4mm; }
  th, td { border:1px solid #999; padding:1.7mm 2.5mm; text-align:right; }
  th { background:#eef2f7; font-size:10.5px; }
  .money { text-align:left; direction:ltr; white-space:nowrap; font-variant-numeric:tabular-nums; }
  .total { background:#eef2f7; font-weight:700; }
  .sign { display:flex; gap:10mm; margin-top:8mm; }
  .sign div { flex:1; border:1px solid #bbb; border-radius:6px; min-height:22mm; padding:2mm; font-size:11px; color:#555; text-align:center; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body{background:#fff} .toolbar{display:none} .sheet{margin:0} }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ تسویه‌حساب</button></div>

<div class="sheet"><div class="frame">
  <h1>صورت تسویه‌حساب صیاد</h1>
  <div class="sub">{{ \App\Models\AppSetting::get('company_name', 'شرکت فن آوران دریا') }} — تاریخ تنظیم: {{ $today }} @if($jYear) | دوره: سال {{ $jYear }} @else | کل دوره همکاری @endif</div>

  <table>
    <tr>
      <td>نام صیاد: <strong>{{ $fisherman->name }}</strong></td>
      <td>کد: {{ $fisherman->code }}</td>
      <td>تلفن: {{ $fisherman->phone ?: '—' }}</td>
      <td>شبا: <span style="direction:ltr;display:inline-block;font-size:10px">{{ $fisherman->iban ?: '—' }}</span></td>
    </tr>
  </table>

  <h3 style="font-size:12.5px;margin-bottom:2mm">الف) بارهای تحویلی (باسکول)</h3>
  <table>
    <tr><th>#</th><th>تاریخ</th><th>قبض باسکول</th><th>وزن خالص (کیلوگرم)</th><th>ارزش (ریال)</th></tr>
    @forelse($statement['loads'] as $i => $row)
    <tr>
      <td>{{ $i + 1 }}</td>
      <td>{{ $row['record']->jdate }}</td>
      <td>{{ $row['record']->ticket_no ?? $row['record']->id }}</td>
      <td class="money">{{ number_format((float)$row['record']->net_weight) }}</td>
      <td class="money">{{ \App\Services\Money::rial($row['value']) }}</td>
    </tr>
    @empty
    <tr><td colspan="5" style="text-align:center;color:#888">باری ثبت نشده</td></tr>
    @endforelse
    <tr class="total"><td colspan="3">جمع</td><td class="money">{{ number_format($statement['total_weight']) }}</td><td class="money">{{ \App\Services\Money::rial($statement['total_value']) }}</td></tr>
  </table>

  <h3 style="font-size:12.5px;margin-bottom:2mm">ب) واریزی‌های انجام‌شده</h3>
  <table>
    <tr><th>#</th><th>تاریخ</th><th>بانک</th><th>پیگیری</th><th>مبلغ (ریال)</th></tr>
    @forelse($statement['payments'] as $i => $p)
    <tr>
      <td>{{ $i + 1 }}</td>
      <td>{{ $p->jdate }}</td>
      <td>{{ $p->bank_name ?: '—' }}</td>
      <td>{{ $p->reference_no ?: '—' }}</td>
      <td class="money">{{ \App\Services\Money::rial($p->amount) }}</td>
    </tr>
    @empty
    <tr><td colspan="5" style="text-align:center;color:#888">واریزی ثبت نشده</td></tr>
    @endforelse
    <tr class="total"><td colspan="4">جمع واریزی‌ها</td><td class="money">{{ \App\Services\Money::rial($statement['total_paid']) }}</td></tr>
  </table>

  <h3 style="font-size:12.5px;margin-bottom:2mm">ج) مانده نهایی</h3>
  <table>
    <tr>
      <td>ارزش کل بارها: <strong class="money" style="display:inline">{{ \App\Services\Money::rial($statement['total_value']) }} ریال</strong></td>
      <td>جمع واریزی‌ها: <strong class="money" style="display:inline">{{ \App\Services\Money::rial($statement['total_paid']) }} ریال</strong></td>
      <td style="background:{{ $statement['balance'] > 0 ? '#fde8e8' : '#e6f4ea' }}">
        مانده: <strong class="money" style="display:inline">{{ \App\Services\Money::rial(abs($statement['balance'])) }} ریال</strong>
        ({{ $statement['balance'] > 0 ? 'بستانکاری صیاد — قابل پرداخت' : ($statement['balance'] < 0 ? 'بدهکاری صیاد' : 'تسویه کامل') }})
      </td>
    </tr>
  </table>
  <div style="font-size:11px;margin-bottom:3mm"><strong>مانده به حروف:</strong> {{ \App\Services\NumberToWords::toWords((int) abs($statement['balance'])) }} ریال</div>

  @unless($statement['has_prices'])
  <div style="border:1px dashed #b45309;color:#92400e;background:#fffbeb;border-radius:6px;padding:2mm 3mm;font-size:10.5px;margin-bottom:3mm">
    توجه: برای برخی بارها قیمت ثبت نشده و ارزش بر اساس نرخ پیش‌فرض {{ number_format($statement['rate_used']) }} ریال/کیلو محاسبه شده است.
  </div>
  @endunless

  <div class="sign">
    <div>امضای صیاد<br><small>نام: {{ $fisherman->name }}</small></div>
    <div>امضای مسئول مالی</div>
    <div>مهر و امضای شرکت</div>
  </div>
</div></div>
</body>
</html>
