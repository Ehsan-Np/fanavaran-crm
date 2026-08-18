<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>صورت وضعیت تنخواه‌گردان — {{ $fund->holder->full_name ?? '' }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:12mm 13mm; display:flex; flex-direction:column; }
  .head { display:flex; justify-content:space-between; align-items:flex-start; }
  .head .brand { display:flex; gap:5mm; align-items:center; }
  .head h1 { font-size:14px; color:#1e3a5f; }
  .head .co { font-size:9.5px; color:#475569; margin-top:1mm; }
  .head .meta { font-size:11px; line-height:2.2; text-align:right; }
  .doc-title { text-align:center; margin:5mm 0 4mm; font-size:14px; font-weight:800; color:#1e3a5f; }
  table { width:100%; border-collapse:collapse; font-size:11px; }
  td, th { border:1px solid #475569; padding:2mm 2.5mm; text-align:center; vertical-align:middle; }
  th { background:#eef4fb; color:#1e3a5f; font-weight:800; }
  td.txt { text-align:right; }
  .money { direction:ltr; }
  .sign-row { display:flex; gap:6mm; margin-top:auto; padding-top:8mm; }
  .sign { flex:1; text-align:center; font-size:12px; font-weight:700; color:#334155; }
  .sign .line { border-top:1px solid #94a3b8; margin-top:16mm; padding-top:2mm; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body { background:#fff; } .toolbar { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
<div class="toolbar">
  <button onclick="window.print()">🖨 چاپ صورت وضعیت</button>
  <span style="font-size:12px;color:#475569"> — A4 عمودی | نسخه فیزیکی امضاشده به همراه فاکتورها به دفتر شرکت ارسال شود</span>
</div>

<div class="sheet">
  {{-- سربرگ مطابق فرم شرکت: لوگو راست، شماره/تاریخ/پیوست چپ --}}
  <div class="head">
    <div class="brand">
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="" style="width:17mm;height:17mm;object-fit:contain">
      <div>
        <h1>{{ \App\Services\Branding::get('company_name') }} {{ \App\Services\Branding::get('company_type') }}</h1>
        <div class="co">{{ \App\Services\Branding::get('company_slogan') }}</div>
      </div>
    </div>
    <div class="meta">
      <div>شماره: <strong>ت-{{ str_pad($fund->id, 3, '0', STR_PAD_LEFT) }}-{{ \Morilog\Jalali\Jalalian::now()->format('ym') }}</strong></div>
      <div>تاریخ: <strong>{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</strong></div>
      <div>پیوست: <strong>{{ $rows->where('kind', 'expense')->count() }} برگ فاکتور</strong></div>
    </div>
  </div>

  <div class="doc-title">
    صورت وضعیت تنخواه‌گردان نزد {{ ($fund->holder->gender ?? '') === 'female' ? 'خانم' : 'آقای' }} {{ $fund->holder->full_name ?? '—' }}
    از تاریخ {{ $fromJ }} تا تاریخ {{ $toJ }}
  </div>

  {{-- جدول مطابق فرم: ردیف | تاریخ | شرح | فاکتور | دریافت | پرداخت --}}
  <table>
    <tr>
      <th style="width:7%">ردیف</th>
      <th style="width:13%">تاریخ</th>
      <th>شرح</th>
      <th style="width:12%">فاکتور</th>
      <th style="width:16%">دریافت (ریال)</th>
      <th style="width:16%">پرداخت (ریال)</th>
    </tr>
    @php($i = 0)
    @foreach($rows as $row)
    <tr>
      <td>{{ ++$i }}</td>
      <td>{{ $row['jdate'] }}</td>
      <td class="txt">{{ $row['title'] }}
        @if($row['kind'] === 'expense' && $row['status'] !== 'approved')
          <span style="font-size:9px;color:{{ $row['status'] === 'rejected' ? '#b91c1c' : '#b45309' }}">({{ $row['status'] === 'rejected' ? 'ردشده' : 'در انتظار بررسی' }})</span>
        @endif
      </td>
      <td>{{ $row['invoice_no'] ?: '—' }}</td>
      <td class="money">{{ $row['kind'] === 'charge' ? number_format($row['amount']) : '' }}</td>
      <td class="money">{{ $row['kind'] === 'expense' ? number_format($row['amount']) : '' }}</td>
    </tr>
    @endforeach
    {{-- ردیف‌های خالی تا حداقل ۱۵ (مطابق فرم کاغذی) --}}
    @for($k = $i + 1; $k <= max(15, $i + 1); $k++)
    <tr><td>{{ $k }}</td><td></td><td></td><td></td><td></td><td></td></tr>
    @endfor
    <tr style="background:#eef4fb;font-weight:800">
      <td colspan="4" class="txt">جمع کل هزینه‌های صورت‌گرفته (ریال)</td>
      <td class="money">{{ number_format($totalCharges) }}</td>
      <td class="money">{{ number_format($totalExpenses) }}</td>
    </tr>
    <tr style="font-weight:800">
      <td colspan="4" class="txt">مانده تنخواه (ریال)</td>
      <td colspan="2" class="money">{{ number_format($totalCharges - $totalExpenses) }}
        <div style="font-size:9px;color:#0f766e;font-weight:400">{{ \App\Services\Money::toman($totalCharges - $totalExpenses) }} تومان — {{ \App\Services\Money::tomanWords($totalCharges - $totalExpenses) }}</div>
      </td>
    </tr>
  </table>

  <div style="font-size:10px;color:#64748b;margin-top:3mm;line-height:2">
    ⚖ اسناد هزینه باید متکی به فاکتور معتبر باشند (مواد ۱۴۷ و ۱۴۸ ق.م.مستقیم) — اصل فاکتورهای فیزیکی به پیوست همین صورت وضعیت به دفتر شرکت ارسال گردد.
  </div>

  {{-- امضاها مطابق فرم: تهیه‌کننده | تاییدکننده | رسیدگی‌کننده --}}
  <div class="sign-row">
    <div class="sign">تهیه‌کننده: {{ $fund->holder->full_name ?? '' }}<div class="line">امضا</div></div>
    <div class="sign">تاییدکننده<div class="line">امضا</div></div>
    <div class="sign">رسیدگی‌کننده<div class="line">امضا</div></div>
  </div>
</div>
</body>
</html>
