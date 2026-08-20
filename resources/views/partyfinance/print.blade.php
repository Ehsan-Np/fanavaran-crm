<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
@php $label = $st['type'] === 'fisherman' ? 'صیاد' : 'راننده'; @endphp
<title>صورتحساب {{ $label }} {{ $st['party']->name }}{{ $withPrice ? '' : ' (بدون قیمت)' }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  @page { size: A4 portrait; margin: 0; }
  html, body { font-family: Tahoma, 'Vazirmatn', sans-serif; font-size: 12px; color:#111; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:14mm; }
  .frame { border:2px solid #123; border-radius:8px; padding:6mm; }
  h1 { font-size:16px; text-align:center; margin-bottom:2mm; }
  .sub { text-align:center; font-size:11px; color:#555; margin-bottom:5mm; }
  table { width:100%; border-collapse:collapse; margin-bottom:4mm; }
  th, td { border:1px solid #999; padding:1.6mm 2.4mm; text-align:right; }
  th { background:#eef2f7; font-size:10.5px; }
  .money { text-align:left; direction:ltr; white-space:nowrap; font-variant-numeric:tabular-nums; }
  .total { background:#eef2f7; font-weight:700; }
  h3 { font-size:12.5px; margin:3mm 0 2mm; }
  .sign { display:flex; gap:10mm; margin-top:8mm; }
  .sign div { flex:1; border:1px solid #bbb; border-radius:6px; min-height:20mm; padding:2mm; font-size:11px; color:#555; text-align:center; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body{background:#fff} .toolbar{display:none} .sheet{margin:0} }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ صورتحساب{{ $withPrice ? '' : ' (بدون قیمت)' }}</button></div>

<div class="sheet"><div class="frame">
  {{-- (v5.22) سربرگ با لوگوی شرکت + بارکد اختصاصی نسخه آنلاین --}}
  <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2.5px double #123;padding-bottom:3mm;margin-bottom:4mm">
    <div style="display:flex;gap:4mm;align-items:center">
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="لوگو" style="width:17mm;height:17mm;object-fit:contain">
      <div>
        <div style="font-size:14px;font-weight:800;color:#1e3a5f">{{ \App\Services\Branding::get('company_name') }}</div>
        <div style="font-size:9.5px;color:#475569;margin-top:1mm">{{ \App\Services\Branding::get('company_slogan') }}</div>
      </div>
    </div>
    @isset($qr)
    <div style="text-align:center">
      <img src="{{ $qr }}" alt="QR" style="width:18mm;height:18mm;display:block">
      <div style="font-size:7.5px;color:#64748b;margin-top:.5mm">نسخه آنلاین صورتحساب — اسکن کنید</div>
    </div>
    @endisset
  </div>

  <h1>صورتحساب {{ $label }}</h1>
  <div class="sub">تاریخ تنظیم: {{ $today }} @if($jYear) | دوره: سال {{ $jYear }} @else | کل دوره @endif</div>

  <table>
    <tr>
      <td>نام: <strong>{{ $st['party']->name }}</strong></td>
      <td>کد: {{ $st['party']->code ?? '—' }}</td>
      <td>تلفن: {{ $st['party']->phone ?: '—' }}</td>
      @if($st['type'] === 'driver')<td>پلاک: {{ $st['party']->plate ?: '—' }}</td>@endif
    </tr>
  </table>

  <h3>الف) بارهای تحویلی ({{ count($st['loads']) }} بار — {{ number_format($st['total_weight']) }} کیلوگرم)</h3>
  <table>
    <tr><th>#</th><th>تاریخ</th><th>قبض</th><th>محصول</th><th>وزن خالص (کیلوگرم)</th>@if($withPrice)<th>نرخ (ر/کیلو)</th><th>ارزش (ریال)</th><th>مانده (ریال)</th>@endif</tr>
    @forelse($st['loads'] as $i => $row)
    <tr>
      <td>{{ $i + 1 }}</td>
      <td>{{ $row['record']->jdate }}</td>
      <td>{{ $row['record']->ticket_no ?: $row['record']->id }}</td>
      <td>{{ $row['record']->product_name }}</td>
      <td class="money">{{ number_format((float)$row['record']->net_weight) }}</td>
      @if($withPrice)
      <td class="money">{{ $row['rate_used'] !== null ? number_format($row['rate_used']) : '—' }}</td>
      <td class="money">{{ \App\Services\Money::rial($row['value']) }}</td>
      <td class="money">{{ $row['remaining'] > 0 ? \App\Services\Money::rial($row['remaining']) : '✓ تسویه' }}</td>
      @endif
    </tr>
    @empty
    <tr><td colspan="8" style="text-align:center;color:#888">باری ثبت نشده</td></tr>
    @endforelse
    <tr class="total"><td colspan="4">جمع</td><td class="money">{{ number_format($st['total_weight']) }}</td>@if($withPrice)<td></td><td class="money">{{ \App\Services\Money::rial($st['total_value']) }}</td><td></td>@endif</tr>
  </table>

  @if($withPrice)
  @if($st['komati'] > 0 || $st['bonuses'] > 0 || $st['deductions'] > 0)
  <h3>ب) اقلام تکمیلی</h3>
  <table>
    <tr><th>شرح</th><th>مبلغ (ریال)</th></tr>
    @if($st['komati'] > 0)<tr><td>دستمزد کماطی ({{ number_format($st['total_weight'], 1) }} کیلو × {{ number_format((float)$st['party']->komati_per_kg) }} ریال)</td><td class="money">{{ \App\Services\Money::rial($st['komati']) }}</td></tr>@endif
    @foreach($st['adjustments'] as $adj)
    <tr><td>{{ $adj->kindLabel() }} — {{ $adj->jdate }}{{ $adj->note ? ' — ' . $adj->note : '' }}</td><td class="money">{{ $adj->kind === 'deduction' ? '(' : '' }}{{ \App\Services\Money::rial($adj->amount) }}{{ $adj->kind === 'deduction' ? ')' : '' }}</td></tr>
    @endforeach
  </table>
  @endif

  <h3>{{ $st['komati'] > 0 || $st['bonuses'] > 0 || $st['deductions'] > 0 ? 'ج' : 'ب' }}) واریزی‌های انجام‌شده ({{ $st['payments']->count() }})</h3>
  <table>
    <tr><th>#</th><th>تاریخ</th><th>بانک</th><th>پیگیری</th><th>مبلغ (ریال)</th></tr>
    @forelse($st['payments'] as $i => $p)
    <tr><td>{{ $i + 1 }}</td><td>{{ $p->jdate }}</td><td>{{ $p->bank_name ?: '—' }}</td><td>{{ $p->reference_no ?: '—' }}</td><td class="money">{{ \App\Services\Money::rial($p->amount) }}</td></tr>
    @empty
    <tr><td colspan="5" style="text-align:center;color:#888">واریزی ثبت نشده</td></tr>
    @endforelse
    <tr class="total"><td colspan="4">جمع واریزی‌ها</td><td class="money">{{ \App\Services\Money::rial($st['total_paid']) }}</td></tr>
  </table>

  <h3>جمع‌بندی نهایی</h3>
  <table>
    <tr>
      <td>کل بستانکاری (بار + کماطی + پاداش − کسور): <strong class="money" style="display:inline">{{ \App\Services\Money::rial($st['grand_total']) }} ریال</strong></td>
      <td>جمع واریزی: <strong class="money" style="display:inline">{{ \App\Services\Money::rial($st['total_paid']) }} ریال</strong></td>
      <td style="background:{{ $st['balance'] > 0 ? '#fde8e8' : '#e6f4ea' }}">
        مانده: <strong class="money" style="display:inline">{{ \App\Services\Money::rial(abs($st['balance'])) }} ریال</strong>
        ({{ $st['balance'] > 0 ? "طلب {$label} — قابل پرداخت" : ($st['balance'] < 0 ? "بدهکاری {$label}" : 'تسویه کامل') }})
      </td>
    </tr>
  </table>
  <div style="font-size:11px;margin-bottom:3mm"><strong>مانده به حروف:</strong> {{ \App\Services\NumberToWords::toWords((int)abs($st['balance'])) }} ریال</div>
  @else
  {{-- (v5.22) نسخه بدون قیمت: بدون هیچ اطلاعیه یا توضیحی درباره عدم درج مبالغ --}}
  <h3>ب) واریزی‌های انجام‌شده: {{ $st['payments']->count() }} فقره</h3>
  @endif

  <div class="sign">
    <div>امضای {{ $label }}<br><small>{{ $st['party']->name }}</small></div>
    <div>امضای مسئول مالی</div>
    <div>مهر و امضای شرکت</div>
  </div>
</div></div>
</body>
</html>
