@extends('layouts.app')
@section('title', 'بچ تولید ' . $batch->batch_no)
@section('content')

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:center">
  <a href="{{ route('production.index') }}" class="btn btn-sm btn-outline">→ فهرست بچ‌ها</a>
  <span class="badge b-gold" style="font-size:13px">🏭 {{ $batch->batch_no }}</span>
  <span class="badge {{ $batch->status=='open'?'b-gold':'b-green' }}">{{ $batch->statusLabel() }}</span>
  <span style="font-size:12px;color:var(--muted)">{{ $batch->jdate }} | ثبت: {{ $batch->creator->full_name ?? '—' }}</span>
  <span style="margin-inline-start:auto;display:flex;gap:6px">
    <a class="btn btn-sm btn-outline" href="{{ route('production.label', $batch) }}" target="_blank">🏷 برچسب QR کیسه</a>
    @if($batch->status === 'open')
      <form method="POST" action="{{ route('production.close', $batch) }}" onsubmit="return confirm('بچ بسته و سند بهای تمام‌شده صادر شود؟')">@csrf<button class="btn btn-sm btn-gold">🔒 بستن بچ + سند</button></form>
    @else
      <form method="POST" action="{{ route('production.reopen', $batch) }}">@csrf<button class="btn btn-sm btn-outline">↩ بازگشایی</button></form>
    @endif
  </span>
</div>

{{-- ═══ شاخص‌های بچ ═══ --}}
<div class="grid g4" style="margin-bottom:16px">
  <div class="stat"><div class="num">{{ number_format((float)$batch->fish_input_kg) }} kg</div><div class="lbl">ماهی شارژشده</div></div>
  <div class="stat"><div class="num">{{ number_format($batch->mealKg()) }} kg</div><div class="lbl">پودر خروجی @if($batch->mealYield() !== null)<span class="badge b-green">Yield {{ $batch->mealYield() }}٪</span>@endif</div></div>
  <div class="stat"><div class="num">{{ number_format($batch->oilKg()) }} kg</div><div class="lbl">روغن خروجی @if($batch->oilYield() !== null)({{ $batch->oilYield() }}٪)@endif</div></div>
  <div class="stat gold"><div class="num money" style="font-size:16px">{{ \App\Services\Money::rial($batch->totalCost()) }}</div><div class="lbl">جمع بهای تمام‌شده (ریال)@if($batch->costPerMealKg() !== null)<br>هر کیلو پودر: {{ \App\Services\Money::rial($batch->costPerMealKg()) }}@endif</div></div>
</div>

<div class="grid g2" style="grid-template-columns: 1fr 1fr">
  <div>
    {{-- ═══ شارژ ماهی از باسکول ═══ --}}
    <div class="card">
      <div class="card-h">🐟 شارژ ماهی از قبض‌های باسکول ({{ $batch->loads->count() }})</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>قبض</th><th>صیاد</th><th>وزن استفاده‌شده</th><th>بها (ریال)</th>@if($batch->status=='open')<th></th>@endif</tr>
          @forelse($batch->loads as $l)
          <tr>
            <td>{{ $l->record->ticket_no ?? $l->record->id }}</td>
            <td>{{ $l->record->fisherman->name ?? $l->record->seller_name ?? '—' }}</td>
            <td class="money">{{ number_format((float)$l->used_kg) }} kg</td>
            <td class="money">{{ \App\Services\Money::rial($l->cost) }}</td>
            @if($batch->status=='open')
            <td><form method="POST" action="{{ route('production.loads.remove', [$batch, $l]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">✖</button></form></td>
            @endif
          </tr>
          @empty
          <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:16px">قبضی شارژ نشده</td></tr>
          @endforelse
        </table>
      </div>
      @if($batch->status === 'open')
      <div class="card-b" style="border-top:1px dashed var(--border)">
        <form method="POST" action="{{ route('production.loads.add', $batch) }}">
          @csrf
          <div style="display:grid;gap:8px">
            <select name="weighbridge_record_id" required>
              <option value="">— قبض ورودی با ظرفیت آزاد —</option>
              @foreach($available as $w)
              @php $rem = (float)$w->net_weight - (float)($usedByRecord[$w->id] ?? 0); @endphp
              <option value="{{ $w->id }}">قبض {{ $w->ticket_no ?: $w->id }} — {{ $w->jdate }} — {{ $w->fisherman->name ?? $w->seller_name }} — آزاد: {{ number_format($rem) }} kg</option>
              @endforeach
            </select>
            <div style="display:flex;gap:8px">
              <input name="used_kg" type="number" step="0.01" min="0.01" placeholder="وزن (خالی = کل باقیمانده قبض)" style="flex:1">
              <button class="btn btn-gold">🐟 شارژ به بچ</button>
            </div>
          </div>
        </form>
      </div>
      @endif
    </div>

    {{-- ═══ مراحل فرآیند ═══ --}}
    <div class="card">
      <div class="card-h">⚙️ مراحل فرآیند ({{ $batch->stages->count() }})</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>مرحله</th><th>ساعت</th><th>دستگاه</th><th>اپراتور</th><th>دما</th><th></th></tr>
          @forelse($batch->stages as $st)
          <tr>
            <td><strong>{{ $st->stageLabel() }}</strong>@if($st->note)<div style="font-size:11px;color:var(--muted)">{{ $st->note }}</div>@endif</td>
            <td style="font-size:12px">{{ $st->start_time }}@if($st->end_time) تا {{ $st->end_time }}@endif</td>
            <td>{{ $st->machine->name ?? '—' }}</td>
            <td>{{ $st->operator->full_name ?? '—' }}</td>
            <td>{{ $st->temperature !== null ? $st->temperature + 0 . '°' : '—' }}</td>
            <td><form method="POST" action="{{ route('production.stages.destroy', [$batch, $st]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">✖</button></form></td>
          </tr>
          @empty
          <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:16px">مرحله‌ای ثبت نشده</td></tr>
          @endforelse
        </table>
      </div>
      <div class="card-b" style="border-top:1px dashed var(--border)">
        <form method="POST" action="{{ route('production.stages.add', $batch) }}">
          @csrf
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <select name="stage" required>
              @foreach(\App\Models\ProductionBatch::STAGES as $sv => $sl)<option value="{{ $sv }}">{{ $sl }}</option>@endforeach
            </select>
            <select name="machine_id"><option value="">— دستگاه —</option>@foreach($machines as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select>
            <input name="start_time" placeholder="شروع 07:30">
            <input name="end_time" placeholder="پایان 09:00">
            <select name="operator_id"><option value="">— اپراتور —</option>@foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->first_name }} {{ $p->last_name }}</option>@endforeach</select>
            <input name="temperature" type="number" step="0.1" placeholder="دما °C">
            <input name="note" placeholder="توضیح" style="grid-column:1/-1">
            <button class="btn btn-sm btn-gold" style="grid-column:1/-1">➕ ثبت مرحله</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div>
    {{-- ═══ خروجی محصول ═══ --}}
    <div class="card">
      <div class="card-h">📦 خروجی محصول ({{ $batch->outputs->count() }})</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>محصول</th><th>وزن (kg)</th><th>بسته</th><th>انبار</th>@if($batch->status=='open')<th></th>@endif</tr>
          @forelse($batch->outputs as $o)
          <tr>
            <td><strong>{{ $o->productLabel() }}</strong></td>
            <td class="money">{{ number_format((float)$o->quantity_kg) }}</td>
            <td>{{ $o->packages ?: '—' }}</td>
            <td style="font-size:11.5px">{{ $o->warehouseItem->name ?? '—' }}@if($o->stock_txn_id)<span class="badge b-green" style="font-size:10px">ورود خودکار ✓</span>@endif</td>
            @if($batch->status=='open')
            <td><form method="POST" action="{{ route('production.outputs.destroy', [$batch, $o]) }}" onsubmit="return confirm('حذف خروجی و برگشت تراکنش انبار؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">✖</button></form></td>
            @endif
          </tr>
          @empty
          <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:16px">خروجی ثبت نشده</td></tr>
          @endforelse
        </table>
      </div>
      @if($batch->status === 'open')
      <div class="card-b" style="border-top:1px dashed var(--border)">
        <form method="POST" action="{{ route('production.outputs.add', $batch) }}">
          @csrf
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <select name="product" required>
              @foreach(\App\Models\ProductionBatch::PRODUCTS as $pv => $pl)<option value="{{ $pv }}">{{ $pl }}</option>@endforeach
            </select>
            <input name="quantity_kg" type="number" step="0.1" min="0.1" placeholder="وزن خالص kg *" required>
            <input name="packages" type="number" min="0" placeholder="تعداد کیسه/بشکه">
            <select name="warehouse_item_id"><option value="">— بدون ورود انبار —</option>@foreach($warehouseItems as $wi)<option value="{{ $wi->id }}">{{ $wi->code }} — {{ $wi->name }}</option>@endforeach</select>
            <button class="btn btn-sm btn-gold" style="grid-column:1/-1">📦 ثبت خروجی (+ ورود انبار)</button>
          </div>
        </form>
      </div>
      @endif
    </div>

    {{-- ═══ QC ═══ --}}
    <div class="card">
      <div class="card-h">🔬 کنترل کیفیت ({{ $batch->qcTests->count() }})</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>تاریخ</th><th>پروتئین</th><th>رطوبت</th><th>چربی</th><th>TVN</th><th>درجه</th><th></th></tr>
          @forelse($batch->qcTests as $qc)
          <tr>
            <td style="font-size:11.5px">{{ $qc->jdate }}<div style="color:var(--muted);font-size:10px">{{ $qc->tester->full_name ?? '' }}</div></td>
            <td><strong>{{ $qc->protein_pct !== null ? $qc->protein_pct + 0 . '٪' : '—' }}</strong></td>
            <td>{{ $qc->moisture_pct !== null ? $qc->moisture_pct + 0 . '٪' : '—' }}</td>
            <td>{{ $qc->fat_pct !== null ? $qc->fat_pct + 0 . '٪' : '—' }}</td>
            <td>{{ $qc->tvn !== null ? $qc->tvn + 0 : '—' }}</td>
            <td>@if($qc->grade)<span class="badge {{ $qc->grade=='A'?'b-green':($qc->grade=='B'?'b-gold':'b-red') }}">{{ $qc->grade }}</span>@endif</td>
            <td><form method="POST" action="{{ route('production.qc.destroy', [$batch, $qc]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">✖</button></form></td>
          </tr>
          @empty
          <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:16px">آزمایشی ثبت نشده</td></tr>
          @endforelse
        </table>
      </div>
      <div class="card-b" style="border-top:1px dashed var(--border)">
        <form method="POST" action="{{ route('production.qc.add', $batch) }}">
          @csrf
          <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px">
            <input name="protein_pct" type="number" step="0.1" placeholder="پروتئین ٪">
            <input name="moisture_pct" type="number" step="0.1" placeholder="رطوبت ٪">
            <input name="fat_pct" type="number" step="0.1" placeholder="چربی ٪">
            <input name="tvn" type="number" step="0.1" placeholder="TVN">
            <input name="salt_pct" type="number" step="0.1" placeholder="نمک ٪">
            <select name="grade"><option value="">درجه خودکار</option><option>A</option><option>B</option><option>C</option></select>
            <input name="note" placeholder="توضیح" style="grid-column:1/-1">
            <button class="btn btn-sm btn-gold" style="grid-column:1/-1">🔬 ثبت آزمایش (درجه خودکار از پروتئین/TVN)</button>
          </div>
        </form>
      </div>
    </div>

    {{-- ═══ بهای تمام‌شده ═══ --}}
    <div class="card">
      <div class="card-h">💰 بهای تمام‌شده
        <button type="button" class="btn btn-sm btn-outline" onclick="suggestCosts()">💡 پیشنهاد خودکار سهم ماه</button>
      </div>
      <div class="card-b">
        <form method="POST" action="{{ route('production.costs', $batch) }}">
          @csrf
          <table style="margin-bottom:10px">
            <tr><td>🐟 بهای ماهی (خودکار از قبض‌ها)</td><td class="money"><strong>{{ \App\Services\Money::rial($batch->fish_cost) }}</strong></td></tr>
            <tr><td>👷 سهم دستمزد</td><td><input name="labor_cost" id="c-labor" type="number" min="0" value="{{ (float)$batch->labor_cost + 0 }}" style="max-width:170px"></td></tr>
            <tr><td>⚡ انرژی (برق/گازوئیل)</td><td><input name="energy_cost" type="number" min="0" value="{{ (float)$batch->energy_cost + 0 }}" style="max-width:170px"></td></tr>
            <tr><td>🏗 سهم استهلاک</td><td><input name="depreciation_cost" id="c-dep" type="number" min="0" value="{{ (float)$batch->depreciation_cost + 0 }}" style="max-width:170px"></td></tr>
            <tr><td>📎 سربار سایر</td><td><input name="overhead_cost" type="number" min="0" value="{{ (float)$batch->overhead_cost + 0 }}" style="max-width:170px"></td></tr>
            <tr style="background:#eef2f7;font-weight:700"><td>جمع</td><td class="money">{{ \App\Services\Money::rial($batch->totalCost()) }} ریال</td></tr>
          </table>
          <button class="btn btn-gold" style="width:100%">💾 ذخیره هزینه‌ها</button>
        </form>
        <div style="font-size:11px;color:var(--muted);margin-top:8px">💡 «پیشنهاد خودکار» = حقوق و استهلاک ماه ÷ تعداد بچ‌های همان ماه — قابل ویرایش دستی.</div>
      </div>
    </div>
  </div>
</div>

<script>
async function suggestCosts() {
  try {
    const res = await fetch('{{ route('production.costs.suggest', $batch) }}');
    const d = await res.json();
    document.getElementById('c-labor').value = d.labor;
    document.getElementById('c-dep').value = d.depreciation;
    alert('پیشنهاد بر اساس ' + d.batches + ' بچ این ماه: دستمزد ' + d.labor.toLocaleString() + ' و استهلاک ' + d.depreciation.toLocaleString() + ' ریال — پس از بررسی، ذخیره بزنید.');
  } catch (e) { alert('خطا در دریافت پیشنهاد'); }
}
</script>
@endsection
