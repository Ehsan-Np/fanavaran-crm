@extends('layouts.app')
@section('title', 'آرشیو تفکیکی گردش حساب — سال / حساب / ماه')
@section('content')

{{-- 🗂 (v5.43) آرشیو تفکیکی گردش حساب تنخواه:
     سال ← شماره حساب ← ماه شمسی — دقیقاً مطابق ساختار خواسته‌شده:
     سال 1404
       شماره حساب 12441740 — بانک رفاه
         گردش حساب فروردین 1404 — شماره حساب 12441740
         ... --}}

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="font-size:12.5px;line-height:2">
    🗂 <b>آرشیو تفکیکی گردش حساب</b> — همه تراکنش‌های درون‌ریزی‌شده، خودکار به تفکیک
    «سال شمسی ← شماره حساب ← ماه» دسته‌بندی می‌شوند؛ مستقل از اینکه از کدام فایل آمده باشند.
    روی هر ماه کلیک کنید تا «گردش حساب همان ماهِ همان حساب» را کامل ببینید.
  </div>
</div>

@forelse($tree as $year => $ydata)
<div class="card">
  <div class="card-h" style="font-size:15px">
    📅 سال {{ $year }}
    <span style="font-weight:400;font-size:11.5px;color:var(--muted)">
      — {{ number_format($ydata['count']) }} تراکنش |
      واریز: <b style="color:var(--green)">{{ number_format($ydata['deposit']) }}</b> |
      برداشت: <b style="color:var(--red)">{{ number_format($ydata['withdrawal']) }}</b> ریال
    </span>
  </div>
  <div class="card-b">
    @foreach($ydata['accounts'] as $acc => $adata)
    <div style="border:1px solid var(--border);border-radius:10px;padding:12px 14px;margin-bottom:12px;background:#fbfcfe">
      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:10px">
        <span style="font-weight:800;color:var(--navy);font-size:13.5px">
          🏦 شماره حساب <span style="direction:ltr;display:inline-block;font-family:monospace">{{ $acc }}</span>
          — بانک {{ $adata['bank'] ?: '—' }}
        </span>
        <span class="badge b-blue">{{ number_format($adata['count']) }} تراکنش در {{ count($adata['months']) }} ماه</span>
        <span style="font-size:11.5px;color:var(--muted);margin-right:auto">
          واریز سال: <b style="color:var(--green)">{{ number_format($adata['deposit']) }}</b> |
          برداشت سال: <b style="color:var(--red)">{{ number_format($adata['withdrawal']) }}</b> ریال
        </span>
      </div>
      {{-- ماه‌های شمسی — فقط ماه‌های دارای تراکنش فعال؛ بقیه کم‌رنگ --}}
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:8px">
        @foreach($months as $mNo => $mName)
          @php $md = $adata['months'][$mNo] ?? null; @endphp
          @if($md)
          <a href="{{ route('pettycash.ledger.month', [$year, $mNo, $acc]) }}"
             style="display:block;border:1px solid #b8d4f0;border-radius:8px;padding:8px 10px;background:#fff;text-decoration:none;color:var(--ink)"
             title="گردش حساب {{ $mName }} {{ $year }} — شماره حساب {{ $acc }}">
            <div style="font-weight:700;color:var(--navy);font-size:12.5px">📄 گردش حساب {{ $mName }} {{ $year }}</div>
            <div style="font-size:10.5px;color:var(--muted);direction:ltr;text-align:right;font-family:monospace">{{ $acc }}</div>
            <div style="font-size:11px;margin-top:4px;display:flex;gap:8px;flex-wrap:wrap">
              <span>{{ number_format($md['count']) }} تراکنش</span>
              <span style="color:var(--green)">▼ {{ number_format($md['deposit']) }}</span>
              <span style="color:var(--red)">▲ {{ number_format($md['withdrawal']) }}</span>
            </div>
          </a>
          @else
          <div style="border:1px dashed var(--border);border-radius:8px;padding:8px 10px;background:#fafafa;color:#c0c6cf;font-size:12px">
            {{ $mName }} {{ $year }} — بدون تراکنش
          </div>
          @endif
        @endforeach
      </div>
    </div>
    @endforeach
  </div>
</div>
@empty
<div class="card"><div class="card-b" style="text-align:center;color:var(--muted);padding:34px">
  هنوز صورتحسابی درون‌ریزی نشده — از «📥 درون‌ریزی صورتحساب بانکی» شروع کنید؛ آرشیو خودکار ساخته می‌شود.
</div></div>
@endforelse
@endsection
