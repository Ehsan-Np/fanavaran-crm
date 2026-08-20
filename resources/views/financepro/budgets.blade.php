@extends('layouts.app')
@section('title', 'بودجه‌بندی سرفصل‌ها')
@section('content')

@if($overruns->count())
<div class="card" style="border-right:4px solid var(--red);margin-bottom:14px">
  <div class="card-h">⚠ سرفصل‌های نزدیک/بالای سقف بودجه ({{ $overruns->count() }})</div>
  <div class="card-b">
    @foreach($overruns as $b)
    <div style="margin-bottom:8px">
      <div style="display:flex;justify-content:space-between;font-size:12.5px">
        <span>{{ $b->gl_code }}{{ $b->month ? ' — ' . \App\Models\Payslip::monthName($b->month) : ' (سالانه)' }}</span>
        <span class="{{ $b->pct >= 100 ? 'money' : '' }}" style="{{ $b->pct >= 100 ? 'color:var(--red);font-weight:700' : '' }}">{{ $b->pct }}٪ مصرف شد</span>
      </div>
      <div style="height:8px;background:#e2e8f0;border-radius:4px;overflow:hidden"><div style="height:100%;width:{{ min(100, $b->pct) }}%;background:{{ $b->pct >= 100 ? 'var(--red)' : '#f59e0b' }}"></div></div>
    </div>
    @endforeach
  </div>
</div>
@endif

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">💰 بودجه جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('financepro.budgets.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div style="display:flex;gap:8px">
            <input name="year" value="{{ $year }}" required style="flex:1">
            <select name="month" style="flex:1"><option value="">سالانه</option>@for($i=1;$i<=12;$i++)<option value="{{ $i }}">{{ \App\Models\Payslip::monthName($i) }}</option>@endfor</select>
          </div>
          <select name="gl_code" required>
            <option value="">— سرفصل هزینه —</option>
            @foreach($accounts as $a)<option value="{{ $a->code }}">{{ $a->code }} — {{ $a->name }}</option>@endforeach
          </select>
          <input name="amount" type="number" min="1" placeholder="سقف بودجه (ریال) *" required>
          <input name="note" placeholder="توضیح">
          <button class="btn btn-gold">ثبت بودجه</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:6px"><input name="year" value="{{ $year }}" style="width:90px"><button class="btn btn-sm btn-primary">سال</button></form>
      <span>{{ $budgets->count() }} بودجه</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>سرفصل</th><th>دوره</th><th>سقف (ریال)</th><th>هزینه واقعی</th><th>انحراف</th><th>مصرف</th><th></th></tr>
        @forelse($budgets as $b)
        <tr style="{{ $b->pct >= 100 ? 'background:#fef2f2' : ($b->pct >= 90 ? 'background:#fffbeb' : '') }}">
          <td><strong>{{ $b->gl_code }}</strong>@if($b->note)<div style="font-size:10.5px;color:var(--muted)">{{ $b->note }}</div>@endif</td>
          <td>{{ $b->month ? \App\Models\Payslip::monthName($b->month) : 'سالانه' }}</td>
          <td class="money">{{ \App\Services\Money::rial($b->amount) }}</td>
          <td class="money">{{ \App\Services\Money::rial($b->actual_amount) }}</td>
          <td class="money" style="color:{{ $b->variance >= 0 ? 'var(--green)' : 'var(--red)' }}">{{ \App\Services\Money::rial(abs($b->variance)) }} {{ $b->variance >= 0 ? 'مانده' : 'اضافه!' }}</td>
          <td><span class="badge {{ $b->pct >= 100 ? 'b-red' : ($b->pct >= 90 ? 'b-gold' : 'b-green') }}">{{ $b->pct }}٪</span></td>
          <td><form method="POST" action="{{ route('financepro.budgets.destroy', $b) }}" onsubmit="return confirm('حذف؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">🗑</button></form></td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">بودجه‌ای برای {{ $year }} تعریف نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
@endsection
