@extends('layouts.app')
@section('title', 'هوش تجاری و پیش‌بینی')
@section('content')

{{-- شاخص‌های کلیدی --}}
<div class="grid g4" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ $kpis['conversion'] }}٪</div><div class="lbl">نرخ تبدیل ماهی ← محصول (سال جاری)</div></div>
  <div class="stat"><div class="num" style="font-size:15px">{{ \App\Services\Money::rial($kpis['revenue_per_ton']) }}</div><div class="lbl">درآمد هر تن محصول (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:15px">{{ \App\Services\Money::rial($kpis['payroll_per_head']) }}</div><div class="lbl">سرانه ماهانه هزینه پرسنل (ریال)</div></div>
  <div class="stat"><div class="num">{{ $kpis['payroll_to_sales'] }}٪</div><div class="lbl">نسبت هزینه پرسنلی به فروش</div></div>
</div>

@php
/** رسم نمودار میله‌ای SVG خالص (بدون CDN) */
function biChart(array $labels, array $data, array $forecast = [], string $color = '#1e3a5f', string $unit = '') {
  $all = array_merge($data, $forecast);
  $max = max(1, max($all));
  $n = count($data) + count($forecast);
  $bw = 100 / max(1, $n);
  $svg = '<svg viewBox="0 0 100 46" style="width:100%;height:210px" preserveAspectRatio="none">';
  foreach ($data as $i => $v) {
    $h = $v / $max * 36;
    $svg .= sprintf('<rect x="%.2f" y="%.2f" width="%.2f" height="%.2f" fill="%s" rx="0.5"><title>%s: %s %s</title></rect>',
      $i * $bw + $bw * 0.15, 40 - $h, $bw * 0.7, $h, $color, $labels[$i] ?? '', number_format($v), $unit);
  }
  foreach ($forecast as $j => $v) {
    $i = count($data) + $j;
    $h = $v / $max * 36;
    $svg .= sprintf('<rect x="%.2f" y="%.2f" width="%.2f" height="%.2f" fill="%s" opacity="0.35" rx="0.5" stroke="%s" stroke-width="0.3" stroke-dasharray="1,0.7"><title>پیش‌بینی: %s %s</title></rect>',
      $i * $bw + $bw * 0.15, 40 - $h, $bw * 0.7, $h, $color, $color, number_format($v), $unit);
  }
  $svg .= '<line x1="0" y1="40" x2="100" y2="40" stroke="#cbd5e1" stroke-width="0.3"/></svg>';
  return $svg;
}
@endphp

<div class="grid g2" style="gap:16px">
  <div class="card">
    <div class="card-h">🐟 تناژ ماهی ورودی (تن) — ۱۲ ماه + پیش‌بینی ۳ ماه (کم‌رنگ)</div>
    <div class="card-b">
      {!! biChart($labels, $series['in_tonnage'], $forecast['in_tonnage'], '#1e3a5f', 'تن') !!}
      <div style="display:flex;justify-content:space-between;font-size:9.5px;color:var(--muted);direction:ltr">
        <span>{{ $labels[0] }}</span><span>{{ end($labels) }} → +۳ ماه</span>
      </div>
    </div>
  </div>
  <div class="card">
    <div class="card-h">📦 تناژ محصول خروجی (تن)</div>
    <div class="card-b">
      {!! biChart($labels, $series['out_tonnage'], [], '#c9a227', 'تن') !!}
    </div>
  </div>
  <div class="card">
    <div class="card-h">💰 فروش فاکتوری (میلیون ریال) — با پیش‌بینی</div>
    <div class="card-b">
      {!! biChart($labels, $series['sales'], $forecast['sales'], '#0f766e', 'میلیون ریال') !!}
    </div>
  </div>
  <div class="card">
    <div class="card-h">👥 هزینه حقوق ماهانه (میلیون ریال)</div>
    <div class="card-b">
      {!! biChart($labels, $series['payroll'], [], '#b45309', 'میلیون ریال') !!}
    </div>
  </div>
</div>

<div style="background:#fffbeb;border:1px solid #fcd34d;border-radius:10px;padding:12px 16px;font-size:12px;line-height:2.1;margin-top:16px">
  📈 <strong>روش پیش‌بینی:</strong> رگرسیون خطی روی ۱۲ ماه اخیر (ستون‌های خط‌چین کم‌رنگ = ۳ ماه آینده).
  پیش‌بینی با انباشت داده واقعی هر ماه دقیق‌تر می‌شود؛ پس از یک سال کامل داده، تعدیل فصلی صید نیز به مدل اضافه خواهد شد.
  روی هر ستون بروید تا مقدار دقیق را ببینید.
</div>
{{-- ═══ 🔮 پیش‌بینی هوشمند نقدینگی صیادان (v5.21) ═══ --}}
@if(!empty($cashForecast))
<div class="card">
  <div class="card-h">🔮 پیش‌بینی نقدینگی واریز صیادان — ۳ ماه آینده <span class="badge b-gold">نرخ میانگین اخیر: {{ number_format($avgRate) }} ریال/کیلو</span></div>
  <div class="card-b">
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;text-align:center">
      @foreach($cashForecast as $i => $cash)
      <div style="background:#f8fafc;border:1px solid var(--border);border-radius:10px;padding:16px">
        <div style="font-size:12px;color:var(--muted)">ماه {{ $i + 1 }} آینده — تناژ پیش‌بینی: {{ $forecast['in_tonnage'][$i] ?? '—' }} تن</div>
        <div style="font-size:19px;font-weight:800;color:var(--navy);margin-top:6px">{{ \App\Services\Money::rial($cash) }} ریال</div>
        <div style="font-size:11px;color:var(--muted)">نیاز نقدی تقریبی خرید ماهی</div>
      </div>
      @endforeach
    </div>
    <div style="font-size:11.5px;color:var(--muted);margin-top:10px">مبنا: رگرسیون خطی تناژ ورودی ۱۲ ماه اخیر × میانگین نرخ خرید ۶۰ بار آخر — برای برنامه‌ریزی خط اعتباری و چک‌های پرداختی.</div>
  </div>
</div>
@endif

{{-- ═══ راندمان تولید ۶ ماه (اتصال BI به ماژول تولید) ═══ --}}
@if(!empty($prodYield) && collect($prodYield)->whereNotNull('yield')->count())
<div class="card">
  <div class="card-h">🏭 روند راندمان تبدیل ماهی به پودر (Yield ٪)</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr>@foreach($prodYield as $py)<th>{{ $py['label'] }}</th>@endforeach</tr>
      <tr>@foreach($prodYield as $py)<td style="text-align:center">@if($py['yield'] !== null)<span class="badge {{ $py['yield'] >= 20 ? 'b-green' : 'b-gold' }}">{{ $py['yield'] }}٪</span>@else <span style="color:var(--muted)">—</span> @endif</td>@endforeach</tr>
    </table>
  </div>
</div>
@endif
@endsection
