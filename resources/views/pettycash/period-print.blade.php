<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>صورت وضعیت دوره {{ $period->period_label }} — {{ $fund->name }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:12mm 13mm; display:flex; flex-direction:column; }
  h1 { font-size:14px; color:#1e3a5f; text-align:center; margin-bottom:2mm; }
  .sub { text-align:center; font-size:11px; color:#475569; margin-bottom:5mm; }
  table { width:100%; border-collapse:collapse; font-size:10.5px; margin-bottom:4mm; }
  td, th { border:1px solid #475569; padding:1.8mm 2.2mm; text-align:center; }
  th { background:#eef4fb; color:#1e3a5f; font-weight:800; }
  td.txt { text-align:right; }
  .totals td { background:#fffbe8; font-weight:800; }
  .sign-row { display:flex; gap:6mm; margin-top:auto; padding-top:8mm; }
  .sign { flex:1; text-align:center; font-size:12px; font-weight:700; color:#334155; }
  .sign .line { border-top:1px solid #94a3b8; margin-top:14mm; padding-top:2mm; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; font-family:inherit; }
  @media print { body { background:#fff; } .toolbar { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ صورت وضعیت دوره</button></div>
<div class="sheet">
  <h1>صورت وضعیت تسویه دوره تنخواه — شرکت فن آوران دریا</h1>
  <div class="sub">
    دوره: <b>{{ $period->period_label }}</b> ({{ $period->from_jdate }} تا {{ $period->to_jdate }}) |
    تنخواه: {{ $fund->name }} | تنخواه‌دار: {{ $fund->holder->full_name ?? '' }} |
    بسته‌شده توسط {{ $period->closedBy->name ?? '—' }} در {{ $period->closed_at ? \Morilog\Jalali\Jalalian::fromDateTime($period->closed_at)->format('Y/m/d H:i') : '' }}
  </div>

  <table>
    <tr><th>مانده ابتدای دوره (انتقالی)</th><th>جمع شارژهای دوره</th><th>جمع هزینه‌های معتبر</th><th>مانده انتقالی به دوره بعد</th></tr>
    <tr class="totals">
      <td>{{ number_format((float)$period->opening_balance) }} ریال</td>
      <td>{{ number_format((float)$period->total_charges) }} ریال</td>
      <td>{{ number_format((float)$period->total_expenses) }} ریال</td>
      <td>{{ number_format((float)$period->closing_balance) }} ریال</td>
    </tr>
  </table>

  <table>
    <tr><th colspan="4" style="background:#f0fdf4">دریافت‌ها (شارژ) — {{ $charges->count() }} مورد</th></tr>
    <tr><th>#</th><th>تاریخ</th><th>شماره پیگیری</th><th>مبلغ (ریال)</th></tr>
    @foreach($charges as $i => $c)
    <tr><td>{{ $i+1 }}</td><td>{{ $c->jdate }}</td><td>{{ $c->payment_reference ?: '—' }}</td><td>{{ number_format((float)$c->amount) }}</td></tr>
    @endforeach
    <tr class="totals"><td colspan="3">جمع دریافت‌ها</td><td>{{ number_format((float)$period->total_charges) }}</td></tr>
  </table>

  <table>
    <tr><th colspan="6" style="background:#fff5f5">پرداخت‌ها (هزینه‌های معتبر) — {{ $expenses->where('review_status', '!=', 'rejected')->count() }} مورد</th></tr>
    <tr><th>#</th><th>تاریخ</th><th>شرح</th><th>دسته</th><th>وضعیت</th><th>مبلغ (ریال)</th></tr>
    @foreach($expenses->where('review_status', '!=', 'rejected')->values() as $i => $e)
    <tr>
      <td>{{ $i+1 }}</td><td>{{ mb_substr($e->jdate, 0, 10) }}</td>
      <td class="txt">{{ $e->title }}{{ $e->is_grouped ? ' (سرجمع ' . $e->items_count . ' قلم)' : '' }}</td>
      <td>{{ $e->category ?: '—' }}</td>
      <td>{{ \App\Models\PettyCashExpense::statusLabel($e->review_status) }}</td>
      <td>{{ number_format((float)$e->amount) }}</td>
    </tr>
    @endforeach
    <tr class="totals"><td colspan="5">جمع پرداخت‌ها</td><td>{{ number_format((float)$period->total_expenses) }}</td></tr>
  </table>

  @if($period->notes)<div style="font-size:11px;margin-bottom:4mm">📝 یادداشت تسویه: {{ $period->notes }}</div>@endif

  <div class="sign-row">
    <div class="sign">تنخواه‌دار<div class="line">{{ $fund->holder->full_name ?? '' }}</div></div>
    <div class="sign">حسابداری<div class="line">&nbsp;</div></div>
    <div class="sign">مدیریت<div class="line">&nbsp;</div></div>
  </div>
</div>
</body>
</html>
