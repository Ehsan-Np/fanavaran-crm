<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ریز اقلام هزینه — {{ $expense->title }}</title>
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
  .doc-title { text-align:center; margin:5mm 0 2mm; font-size:14px; font-weight:800; color:#1e3a5f; }
  .doc-sub { text-align:center; font-size:11px; color:#475569; margin-bottom:4mm; }
  table { width:100%; border-collapse:collapse; font-size:11px; }
  td, th { border:1px solid #475569; padding:2mm 2.5mm; text-align:center; vertical-align:middle; }
  th { background:#eef4fb; color:#1e3a5f; font-weight:800; }
  td.txt { text-align:right; }
  tfoot td { background:#fffbe8; font-weight:800; }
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
  <button onclick="window.print()">🖨 چاپ ریز اقلام</button>
  <span style="font-size:12px;color:#475569"> — این لیست به‌عنوان ضمیمه گردش مالی تنخواه به همراه صورت وضعیت ارسال شود</span>
</div>

<div class="sheet">
  <div class="head">
    <div class="brand">
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="" style="width:17mm;height:17mm;object-fit:contain">
      <div>
        <h1>{{ \App\Services\Branding::get('company_name') }} {{ \App\Services\Branding::get('company_type') }}</h1>
        <div class="co">{{ \App\Services\Branding::get('company_slogan') }}</div>
      </div>
    </div>
    <div class="meta">
      <div>شماره هزینه: <strong>هس-{{ str_pad($expense->id, 5, '0', STR_PAD_LEFT) }}</strong></div>
      <div>تاریخ ثبت: <strong>{{ $expense->jdate }}</strong></div>
      <div>پیوستِ: <strong>صورت وضعیت تنخواه «{{ $fund->name }}»</strong></div>
    </div>
  </div>

  <div class="doc-title">لیست ریز اقلام هزینه سرجمع — {{ $expense->title }}</div>
  <div class="doc-sub">
    تنخواه‌دار: {{ $fund->holder->full_name ?? '—' }}
    | تعداد اقلام: {{ $expense->items->count() }} قلم
    | وضعیت بررسی: {{ \App\Models\PettyCashExpense::statusLabel($expense->review_status) }}
    @if($expense->category) | دسته: {{ $expense->category }} @endif
  </div>

  <table>
    <thead>
      <tr><th style="width:9mm">ردیف</th><th style="width:22mm">تاریخ</th><th style="width:14mm">ساعت</th><th>شرح قلم</th><th style="width:32mm">مبلغ (ریال)</th></tr>
    </thead>
    <tbody>
      @foreach($expense->items as $i => $item)
      <tr>
        <td>{{ $i + 1 }}</td>
        <td>{{ $item->jdate }}</td>
        <td style="direction:ltr">{{ $item->time ?: '—' }}</td>
        <td class="txt">{{ $item->description }}</td>
        <td style="direction:ltr;text-align:left;font-weight:700">{{ number_format((float)$item->amount) }}</td>
      </tr>
      @endforeach
    </tbody>
    <tfoot>
      <tr>
        <td colspan="4" style="text-align:right">جمع کل {{ $expense->items->count() }} قلم — {{ \App\Services\Money::rialWords($expense->amount) }}</td>
        <td style="direction:ltr;text-align:left">{{ number_format((float)$expense->amount) }}</td>
      </tr>
    </tfoot>
  </table>

  @if($expense->description)
  <div style="font-size:10.5px;color:#475569;margin-top:3mm;line-height:1.9">📝 {{ $expense->description }}</div>
  @endif

  <div class="sign-row">
    <div class="sign">تهیه‌کننده (تنخواه‌دار)<div class="line">{{ $fund->holder->full_name ?? '' }}</div></div>
    <div class="sign">تاییدکننده<div class="line">{{ $expense->reviewer->full_name ?? '' }}</div></div>
    <div class="sign">رسیدگی‌کننده (حسابداری)<div class="line">&nbsp;</div></div>
  </div>
</div>
</body>
</html>
