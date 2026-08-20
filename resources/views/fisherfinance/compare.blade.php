@extends('layouts.app')
@section('title', 'آمار مقایسه‌ای تناژ ورودی' . ($selected ? ' — ' . $selected->name : ' (کل کارخانه)'))
@section('content')

<div class="card">
  <div class="card-b toolbar">
    <form method="GET" class="toolbar">
      <div style="min-width:240px"><label>صیاد (خالی = کل کارخانه)</label>
        <select name="fisherman_id">
          <option value="">— کل بار ورودی کارخانه —</option>
          @foreach($fishermen as $f)<option value="{{ $f->id }}" @selected(request('fisherman_id')==$f->id)>{{ $f->name }}</option>@endforeach
        </select>
      </div>
      <button class="btn btn-primary">نمایش مقایسه</button>
    </form>
    <span style="font-size:13px;color:var(--muted)">مبنا: وزن خالص رکوردهای باسکول (direction = ورودی)</span>
  </div>
</div>

@php
  $maxYear = count($byYear) ? max($byYear) : 0;
  $monthNames = ['','فرو','ارد','خرد','تیر','مرد','شهر','مهر','آبا','آذر','دی','بهم','اسف'];
  $palette = ['#1e3a5f', '#c9a227', '#2c7a7b', '#9b2c2c', '#553c9a', '#975a16'];
@endphp

<div class="grid g2">
  {{-- نمودار ستونی سالانه --}}
  <div class="card">
    <div class="card-h">تناژ سالانه {{ $selected ? '— ' . $selected->name : '(کل)' }}</div>
    <div class="card-b">
      @if(count($byYear))
      <svg viewBox="0 0 640 300" style="width:100%;background:#fafbfd;border-radius:8px">
        @php $n = count($byYear); $bw = min(90, 520 / max(1,$n)); $i = 0; @endphp
        @foreach($byYear as $year => $weight)
          @php
            $h = $maxYear > 0 ? ($weight / $maxYear) * 200 : 0;
            $x = 70 + $i * ($bw + 30);
            $g = $growth[$year];
          @endphp
          <rect x="{{ $x }}" y="{{ 250 - $h }}" width="{{ $bw }}" height="{{ $h }}" fill="{{ $palette[$i % 6] }}" rx="4"/>
          <text x="{{ $x + $bw/2 }}" y="{{ 240 - $h }}" text-anchor="middle" font-size="13" font-weight="bold" fill="#1a202c">{{ number_format($weight/1000, 1) }} تن</text>
          @if($g !== null)
          <text x="{{ $x + $bw/2 }}" y="{{ 222 - $h }}" text-anchor="middle" font-size="11" fill="{{ $g >= 0 ? '#276749' : '#c53030' }}">{{ $g >= 0 ? '▲' : '▼' }} {{ abs($g) }}%</text>
          @endif
          <text x="{{ $x + $bw/2 }}" y="272" text-anchor="middle" font-size="13" fill="#1e3a5f" font-weight="bold">{{ $year }}</text>
          @php $i++; @endphp
        @endforeach
        <line x1="50" y1="250" x2="620" y2="250" stroke="#cbd5e0" stroke-width="1"/>
      </svg>
      <table style="margin-top:12px">
        <tr><th>سال شمسی</th><th>تناژ (کیلوگرم)</th><th>تناژ (تن)</th><th>رشد نسبت به سال قبل</th></tr>
        @foreach($byYear as $year => $weight)
        <tr>
          <td><strong>{{ $year }}</strong></td>
          <td class="money">{{ number_format($weight) }}</td>
          <td class="money">{{ number_format($weight/1000, 1) }}</td>
          <td>
            @if($growth[$year] !== null)
              <span class="badge {{ $growth[$year] >= 0 ? 'b-green' : 'b-red' }}">{{ $growth[$year] >= 0 ? '▲ افزایش' : '▼ کاهش' }} {{ abs($growth[$year]) }}٪</span>
            @else <span class="badge b-gray">سال مبنا</span> @endif
          </td>
        </tr>
        @endforeach
      </table>
      @else
      <div style="text-align:center;color:var(--muted);padding:36px">داده‌ای برای نمایش نیست — ابتدا فایل باسکول را ایمپورت کنید</div>
      @endif
    </div>
  </div>

  {{-- نمودار خطی ماهانه (مقایسه سال‌ها روی هم) --}}
  <div class="card">
    <div class="card-h">روند ماهانه — مقایسه سال‌ها روی یک نمودار</div>
    <div class="card-b">
      @php
        $maxMonth = 0;
        foreach ($byYearMonth as $months) foreach ($months as $w) $maxMonth = max($maxMonth, $w);
      @endphp
      @if($maxMonth > 0)
      <svg viewBox="0 0 640 300" style="width:100%;background:#fafbfd;border-radius:8px">
        <line x1="45" y1="250" x2="620" y2="250" stroke="#cbd5e0"/>
        @for($m = 1; $m <= 12; $m++)
          <text x="{{ 45 + ($m-0.5) * 47.9 }}" y="268" text-anchor="middle" font-size="10" fill="#718096">{{ $monthNames[$m] }}</text>
        @endfor
        @php $ci = 0; @endphp
        @foreach($byYearMonth as $year => $months)
          @php
            $pts = [];
            for ($m = 1; $m <= 12; $m++) {
              if (isset($months[$m])) {
                $px = 45 + ($m - 0.5) * 47.9;
                $py = 250 - ($months[$m] / $maxMonth) * 210;
                $pts[] = round($px,1) . ',' . round($py,1);
              }
            }
            $color = $palette[$ci % 6];
          @endphp
          @if(count($pts) > 1)
            <polyline points="{{ implode(' ', $pts) }}" fill="none" stroke="{{ $color }}" stroke-width="2.5"/>
          @endif
          @foreach($pts as $pt)
            @php [$px, $py] = explode(',', $pt); @endphp
            <circle cx="{{ $px }}" cy="{{ $py }}" r="4" fill="{{ $color }}"/>
          @endforeach
          <rect x="{{ 500 - $ci * 0 }}" y="{{ 15 + $ci * 20 }}" width="14" height="14" fill="{{ $color }}" rx="3"/>
          <text x="{{ 520 }}" y="{{ 26 + $ci * 20 }}" font-size="12" fill="#1a202c">سال {{ $year }}</text>
          @php $ci++; @endphp
        @endforeach
      </svg>
      <div style="font-size:12px;color:var(--muted);margin-top:8px">هر خط یک سال شمسی — محور افقی: ماه‌های سال | محور عمودی: وزن خالص ورودی</div>
      @else
      <div style="text-align:center;color:var(--muted);padding:36px">داده ماهانه‌ای موجود نیست</div>
      @endif
    </div>
  </div>
</div>

{{-- جدول مقایسه عملکرد همه صیادان --}}
<div class="card">
  <div class="card-h">مقایسه عملکرد همه صیادان به تفکیک سال (کیلوگرم)</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>صیاد</th>
        @foreach($allYears as $y)<th>{{ $y }}</th>@endforeach
        <th>روند</th>
      </tr>
      @forelse($perFisherman as $fid => $years)
      @php $f = $fishermen->firstWhere('id', $fid); if(!$f) continue; @endphp
      <tr>
        <td><a href="{{ route('fisherfinance.compare', ['fisherman_id' => $fid]) }}" style="color:var(--navy);font-weight:700">{{ $f->name }}</a></td>
        @foreach($allYears as $y)
          <td class="money">{{ isset($years[$y]) ? number_format($years[$y]) : '—' }}</td>
        @endforeach
        <td>
          @php
            $vals = array_values(array_intersect_key($years, array_flip($allYears)));
            $trend = count($vals) >= 2 ? end($vals) - $vals[count($vals)-2] : null;
          @endphp
          @if($trend !== null)
            <span class="badge {{ $trend >= 0 ? 'b-green' : 'b-red' }}">{{ $trend >= 0 ? '▲' : '▼' }} {{ number_format(abs($trend)) }} کیلوگرم</span>
          @else <span class="badge b-gray">تک‌سال</span> @endif
        </td>
      </tr>
      @empty
      <tr><td colspan="{{ count($allYears) + 2 }}" style="text-align:center;color:var(--muted);padding:26px">داده‌ای موجود نیست</td></tr>
      @endforelse
    </table>
  </div>
</div>
@endsection
