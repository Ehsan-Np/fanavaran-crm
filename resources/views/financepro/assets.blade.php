@extends('layouts.app')
@section('title', 'اموال و استهلاک (م۱۴۹ ق.م.م)')
@section('content')

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div style="align-self:flex-start">
    <div class="card">
      <div class="card-h">🏗 دارایی ثابت جدید</div>
      <div class="card-b">
        <form method="POST" action="{{ route('financepro.assets.store') }}">
          @csrf
          <div style="display:grid;gap:10px">
            <input name="name" placeholder="نام دارایی * (دیگ بخار ۱۲ تن...)" required>
            <select name="machine_id"><option value="">— اتصال به دستگاه (اختیاری) —</option>
              @foreach($machines as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach
            </select>
            <div style="display:flex;gap:8px">
              <input name="cost" type="number" min="1" placeholder="بهای تحصیل (ریال) *" required style="flex:1">
              <input name="salvage" type="number" min="0" placeholder="ارزش اسقاط" style="flex:1">
            </div>
            <div style="display:flex;gap:8px">
              <input name="useful_life_years" type="number" min="1" max="60" placeholder="عمر مفید (سال) *" required style="flex:1">
              <input name="purchase_jdate" placeholder="تاریخ خرید 1400/01/01 *" required style="flex:1">
            </div>
            <input name="note" placeholder="توضیح">
            <button class="btn btn-gold">ثبت دارایی</button>
          </div>
        </form>
        <div class="alert" style="background:#eef4ff;border:1px solid #bcd0f7;color:#1e3a5f;font-size:11.5px;margin-top:10px;line-height:2">
          عمر مفید طبق «جدول استهلاکات ماده ۱۴۹»: ماشین‌آلات صنعتی معمولاً ۱۰-۱۵ سال، ساختمان ۲۵ سال، وسائط نقلیه ۶ سال، اثاثه ۱۰ سال. روش: خط مستقیم.
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-h">▶ اجرای استهلاک ماه</div>
      <div class="card-b">
        <form method="POST" action="{{ route('financepro.depreciation.run') }}">
          @csrf
          <div style="display:flex;gap:8px;align-items:flex-end">
            <div><label>سال</label><input name="year" value="{{ \Morilog\Jalali\Jalalian::now()->getYear() }}" style="width:90px"></div>
            <div><label>ماه</label><select name="month" style="width:110px">@for($i=1;$i<=12;$i++)<option value="{{ $i }}" @selected(\Morilog\Jalali\Jalalian::now()->getMonth()==$i)>{{ \App\Models\Payslip::monthName($i) }}</option>@endfor</select></div>
            <button class="btn btn-gold">▶ اجرا + سند خودکار</button>
          </div>
        </form>
        @if($runs->count())
        <table style="margin-top:12px">
          <tr><th>دوره</th><th>مبلغ (ریال)</th><th>سند</th></tr>
          @foreach($runs as $run)
          <tr><td>{{ $run->year }}/{{ $run->month }}</td><td class="money">{{ \App\Services\Money::rial($run->total_amount) }}</td><td>{{ $run->gl_entry_id ? '#' . ($run->glEntry->no ?? $run->gl_entry_id) : '—' }}</td></tr>
          @endforeach
        </table>
        @endif
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">دارایی‌های ثابت ({{ $assets->count() }})</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>دارایی</th><th>بهای تحصیل</th><th>عمر مفید</th><th>استهلاک ماهانه</th><th>انباشته</th><th>ارزش دفتری</th><th></th></tr>
        @forelse($assets as $a)
        <tr @unless($a->active) style="opacity:.5" @endunless>
          <td><strong>{{ $a->name }}</strong>@if($a->machine)<div style="font-size:10.5px;color:var(--muted)">⚙ {{ $a->machine->name }}</div>@endif<div style="font-size:10.5px;color:var(--muted)">خرید: {{ $a->purchase_jdate }}</div></td>
          <td class="money">{{ \App\Services\Money::rial($a->cost) }}</td>
          <td>{{ $a->useful_life_years }} سال</td>
          <td class="money">{{ \App\Services\Money::rial($a->monthlyDepreciation()) }}</td>
          <td class="money">{{ \App\Services\Money::rial($a->accumulated) }}</td>
          <td class="money"><strong>{{ \App\Services\Money::rial($a->bookValue()) }}</strong></td>
          <td style="white-space:nowrap">
            <details style="display:inline-block">
              <summary class="btn btn-sm btn-outline" style="cursor:pointer;list-style:none;display:inline-block">✏️</summary>
              <div style="position:absolute;z-index:30;background:#fff;border:1px solid var(--border);border-radius:8px;padding:10px;margin-top:4px;min-width:250px;box-shadow:0 8px 24px rgba(0,0,0,.15)">
                <form method="POST" action="{{ route('financepro.assets.update', $a) }}">
                  @csrf @method('PUT')
                  <div style="display:grid;gap:6px">
                    <input name="name" value="{{ $a->name }}" required>
                    <input name="cost" type="number" value="{{ (float)$a->cost + 0 }}" required>
                    <input name="salvage" type="number" value="{{ (float)$a->salvage + 0 }}">
                    <input name="useful_life_years" type="number" value="{{ $a->useful_life_years }}" required>
                    <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:12px"><input type="checkbox" name="active" value="1" @checked($a->active) style="width:auto"> فعال</label>
                    <button class="btn btn-sm btn-primary">💾</button>
                  </div>
                </form>
              </div>
            </details>
            <form method="POST" action="{{ route('financepro.assets.destroy', $a) }}" style="display:inline" onsubmit="return confirm('حذف دارایی؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">🗑</button></form>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">دارایی ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
@endsection
