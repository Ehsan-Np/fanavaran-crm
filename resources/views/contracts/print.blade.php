<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>چاپ قرارداد {{ $contract->contract_no }}</title>
<style>
  @page { size: A4; margin: 18mm 16mm; }
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: Vazirmatn, 'B Nazanin', Tahoma, sans-serif; font-size:12.5pt; line-height:2.1; color:#000; }
  h2, h3 { text-align:center; margin:6px 0; }
  h4 { margin:12px 0 5px; }
  p { text-align:justify; margin-bottom:6px; }
  table { width:100%; border-collapse:collapse; }
  td { padding:8px; }
  .toolbar { position:fixed; top:10px; left:10px; background:#1e3a5f; color:#fff; padding:9px 14px; border-radius:8px; font-size:13px; }
  .toolbar button { background:#c9a227; border:none; padding:6px 14px; border-radius:5px; cursor:pointer; font-weight:bold; font-family:inherit; }
  @media print { .toolbar { display:none !important; } }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ</button>
  <span style="font-size:12px;color:#475569"> — برای دریافت PDF: در پنجره چاپ، مقصد را «Save as PDF / ذخیره به‌عنوان PDF» انتخاب کنید</span> A4 | Scale=100%</div>
{!! $contract->is_html ? $contract->body : nl2br(e($contract->body)) !!}

@if($contract->arbitrator_name)
<h4 style="margin-top:16px">ماده الحاقی — داور مرضی‌الطرفین</h4>
<p>طرفین توافق نمودند {{ $contract->arbitrator_notes ?: 'کلیه اختلافات ناشی از تضامین و تعهدات مدنی این قرارداد (خارج از صلاحیت مراجع حل اختلاف کار) ابتدا به داوری شخص زیر ارجاع گردد و رای ایشان لازم‌الاجرا باشد' }}:</p>
<p><strong>داور مرضی‌الطرفین:</strong> {{ $contract->arbitrator_name }}
{{ $contract->arbitrator_national ? '— کد ملی: ' . $contract->arbitrator_national : '' }}
{{ $contract->arbitrator_phone ? '— تلفن: ' . $contract->arbitrator_phone : '' }}
{{ $contract->arbitrator_address ? '— نشانی: ' . $contract->arbitrator_address : '' }}</p>
@endif

@php $guarantors = $contract->guarantors ?? collect(); @endphp
@if($guarantors->count())
<h4 style="margin-top:14px">ماده الحاقی — ضامنین و تضامین</h4>
<table style="border-collapse:collapse;width:100%;font-size:11pt">
  <tr>
    <td style="border:1px solid #000;padding:5px;font-weight:bold">ضامن</td>
    <td style="border:1px solid #000;padding:5px;font-weight:bold">کد ملی</td>
    <td style="border:1px solid #000;padding:5px;font-weight:bold">نوع تضمین</td>
    <td style="border:1px solid #000;padding:5px;font-weight:bold">شماره سند</td>
    <td style="border:1px solid #000;padding:5px;font-weight:bold">مبلغ (ریال)</td>
    <td style="border:1px solid #000;padding:5px;font-weight:bold">امضای ضامن</td>
  </tr>
  @foreach($guarantors as $g)
  <tr>
    <td style="border:1px solid #000;padding:5px">{{ $g->full_name }}{{ $g->father_name ? ' فرزند ' . $g->father_name : '' }}</td>
    <td style="border:1px solid #000;padding:5px">{{ $g->national_code }}</td>
    <td style="border:1px solid #000;padding:5px">{{ $g->guarantee_type_label }}{{ $g->bank_name ? ' — ' . $g->bank_name : '' }}</td>
    <td style="border:1px solid #000;padding:5px">{{ $g->doc_number }}</td>
    <td style="border:1px solid #000;padding:5px">{{ number_format($g->amount) }}</td>
    <td style="border:1px solid #000;padding:5px;height:40px"></td>
  </tr>
  @endforeach
</table>
<p style="font-size:10.5pt">ضامن/ضامنین فوق با امضای این قرارداد، پرداخت دیون و خسارات احتمالی همکار در حدود مبلغ تضمین را متضامناً تعهد می‌نمایند.</p>
@endif
</body>
</html>
