<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ردیابی محصول — بچ {{ $batch->batch_no }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:Tahoma,'Vazirmatn',sans-serif; background:#f1f5f9; color:#1a202c; font-size:14px; }
  .wrap { max-width:640px; margin:20px auto; padding:0 14px; }
  .card { background:#fff; border-radius:14px; box-shadow:0 4px 18px rgba(0,0,0,.07); padding:24px; margin-bottom:14px; }
  h1 { font-size:17px; color:#1e3a5f; margin-bottom:4px; }
  table { width:100%; border-collapse:collapse; font-size:13px; margin-top:8px; }
  th, td { border:1px solid #e2e8f0; padding:8px 12px; text-align:right; }
  th { background:#f8fafc; }
  .grade { display:inline-block; border-radius:8px; padding:4px 16px; font-weight:800; font-size:16px; }
  .gA { background:#e6f4ea; color:#166534; } .gB { background:#faf3d9; color:#8a6d0b; } .gC { background:#fde8e8; color:#c53030; }
  .ok { color:#166534; }
</style>
</head>
<body>
<div class="wrap">
  <div class="card" style="text-align:center">
    <h1>✅ ردیابی اصالت محصول</h1>
    <div style="color:#64748b;font-size:12px">{{ \App\Models\AppSetting::get('company_name', 'شرکت فن آوران دریا') }} — بندرجاسک</div>
    <div style="font-family:monospace;font-size:18px;font-weight:800;margin:10px 0">{{ $batch->batch_no }}</div>
    @php $qcTest = $batch->qcTests->first(); @endphp
    @if($qcTest && $qcTest->grade)
      <span class="grade g{{ $qcTest->grade }}">درجه کیفی {{ $qcTest->grade }}</span>
    @endif
  </div>

  <div class="card">
    <h1>📋 شناسنامه بچ</h1>
    <table>
      <tr><th>تاریخ تولید</th><td>{{ $batch->jdate }}</td></tr>
      <tr><th>وضعیت</th><td class="ok">{{ $batch->status === 'closed' ? 'تولید تکمیل و کنترل شده ✓' : 'در جریان تولید' }}</td></tr>
      @foreach($batch->outputs as $o)
      <tr><th>{{ $o->productLabel() }}</th><td>{{ number_format((float)$o->quantity_kg) }} کیلوگرم @if($o->packages)({{ $o->packages }} بسته)@endif</td></tr>
      @endforeach
    </table>
  </div>

  @if($qcTest)
  <div class="card">
    <h1>🔬 نتایج آزمایشگاه کنترل کیفیت</h1>
    <table>
      @if($qcTest->protein_pct !== null)<tr><th>پروتئین</th><td><strong>{{ $qcTest->protein_pct + 0 }}٪</strong></td></tr>@endif
      @if($qcTest->moisture_pct !== null)<tr><th>رطوبت</th><td>{{ $qcTest->moisture_pct + 0 }}٪</td></tr>@endif
      @if($qcTest->fat_pct !== null)<tr><th>چربی</th><td>{{ $qcTest->fat_pct + 0 }}٪</td></tr>@endif
      @if($qcTest->tvn !== null)<tr><th>TVN (تازگی)</th><td>{{ $qcTest->tvn + 0 }} mg/100g</td></tr>@endif
      @if($qcTest->salt_pct !== null)<tr><th>نمک</th><td>{{ $qcTest->salt_pct + 0 }}٪</td></tr>@endif
      <tr><th>تاریخ آزمایش</th><td>{{ $qcTest->jdate }}</td></tr>
    </table>
  </div>
  @endif

  <div class="card" style="text-align:center;font-size:11.5px;color:#64748b">
    این صفحه با اسکن QR روی کیسه محصول باز شده و مستقیماً از سامانه تولید کارخانه می‌آید.<br>
    در صورت هرگونه مغایرت با شماره بچ چاپی، با شرکت تماس بگیرید.
  </div>
</div>
</body>
</html>
