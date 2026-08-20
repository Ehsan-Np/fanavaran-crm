<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>📺 داشبورد کارخانه</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:Tahoma,'Vazirmatn',sans-serif; background:#0f1c2e; color:#fff; min-height:100vh; padding:24px; }
  .head { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }
  .head h1 { font-size:26px; } .head .clock { font-size:18px; color:#8fa8c4; }
  .grid { display:grid; grid-template-columns:repeat(4, 1fr); gap:18px; margin-bottom:18px; }
  .tile { background:#16283f; border-radius:16px; padding:26px; text-align:center; border-top:4px solid #c9a227; }
  .tile .n { font-size:52px; font-weight:900; line-height:1.2; }
  .tile .l { font-size:15px; color:#8fa8c4; margin-top:6px; }
  .g { color:#4ade80; } .r { color:#f87171; } .y { color:#fbbf24; }
  .row2 { display:grid; grid-template-columns:2fr 1fr; gap:18px; }
  .panel { background:#16283f; border-radius:16px; padding:20px; }
  .panel h2 { font-size:17px; color:#c9a227; margin-bottom:12px; }
  table { width:100%; border-collapse:collapse; font-size:15px; }
  td, th { padding:8px 12px; border-bottom:1px solid #24374f; text-align:right; }
  .alert-row { background:#7f1d1d55; border:1px solid #f87171; border-radius:10px; padding:12px 16px; font-size:16px; margin-bottom:8px; }
</style>
</head>
<body>
<div class="head">
  <h1>🏭 {{ \App\Models\AppSetting::get('company_name', 'شرکت فن آوران دریا') }}</h1>
  <div class="clock" id="tv-time">{{ $data['time'] }}</div>
</div>

<div class="grid">
  <div class="tile"><div class="n g" id="tv-today">{{ $data['today_tonnage'] }}</div><div class="l">تناژ ماهی امروز (تن) — <span id="tv-loads">{{ $data['today_loads'] }}</span> بار</div></div>
  <div class="tile"><div class="n" id="tv-month">{{ $data['month_tonnage'] }}</div><div class="l">تناژ ماه جاری (تن)</div></div>
  <div class="tile"><div class="n g" id="tv-present">{{ $data['present'] }}</div><div class="l">حاضرین امروز</div></div>
  <div class="tile"><div class="n {{ $data['machines_repair'] > 0 ? 'y' : 'g' }}" id="tv-machines">{{ $data['machines_ok'] }}</div><div class="l">دستگاه فعال — <span id="tv-repair">{{ $data['machines_repair'] }}</span> در تعمیر</div></div>
</div>

<div class="row2">
  <div class="panel">
    <h2>🏭 بچ‌های تولید در جریان</h2>
    <table id="tv-batches">
      <tr><th>بچ</th><th>ماهی شارژشده (کیلوگرم)</th><th>پودر تاکنون (کیلوگرم)</th></tr>
      @forelse($data['open_batches'] as $b)
      <tr><td>{{ $b['no'] }}</td><td>{{ number_format($b['fish']) }}</td><td>{{ number_format($b['meal']) }}</td></tr>
      @empty
      <tr><td colspan="3" style="color:#8fa8c4">بچ بازی نیست</td></tr>
      @endforelse
    </table>
  </div>
  <div class="panel">
    <h2>🔔 هشدارها</h2>
    <div id="tv-alerts">
      @forelse($data['alerts'] as $a)<div class="alert-row">{{ $a }}</div>@empty<div style="color:#4ade80;font-size:16px">✅ همه‌چیز مرتب است</div>@endforelse
    </div>
  </div>
</div>

<script>
/* رفرش خودکار هر ۶۰ ثانیه */
setInterval(async () => {
  try {
    const res = await fetch('{{ route('tv.data') }}');
    const d = await res.json();
    document.getElementById('tv-time').textContent = d.time;
    document.getElementById('tv-today').textContent = d.today_tonnage;
    document.getElementById('tv-loads').textContent = d.today_loads;
    document.getElementById('tv-month').textContent = d.month_tonnage;
    document.getElementById('tv-present').textContent = d.present;
    document.getElementById('tv-machines').textContent = d.machines_ok;
    document.getElementById('tv-repair').textContent = d.machines_repair;
    let bt = '<tr><th>بچ</th><th>ماهی (کیلوگرم)</th><th>پودر (کیلوگرم)</th></tr>';
    if (d.open_batches.length) d.open_batches.forEach(b => bt += `<tr><td>${b.no}</td><td>${b.fish.toLocaleString()}</td><td>${b.meal.toLocaleString()}</td></tr>`);
    else bt += '<tr><td colspan="3" style="color:#8fa8c4">بچ بازی نیست</td></tr>';
    document.getElementById('tv-batches').innerHTML = bt;
    document.getElementById('tv-alerts').innerHTML = d.alerts.length
      ? d.alerts.map(a => `<div class="alert-row">${a}</div>`).join('')
      : '<div style="color:#4ade80;font-size:16px">✅ همه‌چیز مرتب است</div>';
  } catch (e) {}
}, 60000);
</script>
</body>
</html>
