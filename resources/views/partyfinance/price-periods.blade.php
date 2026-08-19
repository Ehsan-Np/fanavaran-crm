@extends('layouts.app')
@section('title', 'نرخ‌های بازه‌ای ' . ($type === 'fisherman' ? 'خرید ماهی (صیادان)' : 'کرایه حمل (رانندگان)'))
@section('content')

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
  <a href="{{ route('partyfinance.prices', ['type' => 'fisherman']) }}" class="btn {{ $type=='fisherman'?'btn-gold':'btn-outline' }}">🎣 نرخ خرید ماهی</a>
  <a href="{{ route('partyfinance.prices', ['type' => 'driver']) }}" class="btn {{ $type=='driver'?'btn-gold':'btn-outline' }}">🚛 نرخ کرایه حمل</a>
</div>

<div class="grid g2" style="grid-template-columns: 400px 1fr">
  <div style="align-self:flex-start">
    <div class="card">
      <div class="card-h">💹 نرخ بازه‌ای جدید</div>
      <div class="card-b">
        <form method="POST" action="{{ route('partyfinance.prices.store') }}">
          @csrf
          <input type="hidden" name="scope_type" value="{{ $type }}">
          <div style="display:grid;gap:10px">
            <div><label>دامنه اعمال</label>
              <select name="scope_id">
                <option value="">🌐 گروهی — همه {{ $type=='fisherman' ? 'صیادان' : 'رانندگان' }}</option>
                @if($type=='fisherman')
                  @foreach($fishermen as $f)<option value="{{ $f->id }}">👤 {{ $f->code }} — {{ $f->name }}</option>@endforeach
                @else
                  @foreach($drivers as $d)<option value="{{ $d->id }}">👤 {{ $d->name }}</option>@endforeach
                @endif
              </select>
            </div>
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>از تاریخ (شمسی) *</label><input name="from_jdate" placeholder="1404/05/01" required></div>
              <div style="flex:1"><label>تا تاریخ (شمسی) *</label><input name="to_jdate" placeholder="1404/10/01" required></div>
            </div>
            <div><label>نرخ هر کیلو (ریال) *</label><input name="price_per_kg" type="number" min="0" step="0.01" required></div>
            <div><label>توضیح (اختیاری)</label><input name="note" placeholder="نرخ فصل صید پاییز..."></div>
            <button class="btn btn-gold">ثبت نرخ بازه‌ای</button>
          </div>
        </form>
        <div class="alert" style="background:#eef4ff;border:1px solid #bcd0f7;color:#1e3a5f;font-size:11.5px;margin-top:10px;line-height:2.1">
          <strong>اولویت محاسبه نرخ هر بار:</strong><br>
          ① بهای ثبت‌شده در قبض باسکول (اگر باشد)<br>
          ② نرخ بازه‌ای <strong>شخصی</strong> شامل تاریخ بار<br>
          ③ نرخ بازه‌ای <strong>گروهی</strong> شامل تاریخ بار<br>
          ④ نرخ پیش‌فرض شخص — بی‌نهایت بازه قابل تعریف است.
        </div>
      </div>
    </div>

    {{-- نرخ‌های پیش‌فرض --}}
    <div class="card">
      <div class="card-h">نرخ پیش‌فرض هر {{ $type=='fisherman' ? 'صیاد' : 'راننده' }}</div>
      <div class="card-b" style="padding:0;max-height:320px;overflow-y:auto">
        <table>
          <tr><th>نام</th><th>نرخ پیش‌فرض (ر/کیلو)</th></tr>
          @foreach(($type=='fisherman' ? $fishermen : $drivers) as $p)
          <tr>
            <td>{{ $p->name }}</td>
            <td class="money">{{ number_format((float)($type=='fisherman' ? $p->default_price_per_kg : $p->default_freight_per_kg)) }}</td>
          </tr>
          @endforeach
        </table>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">نرخ‌های بازه‌ای ثبت‌شده <span class="badge b-gold">{{ $periods->total() }}</span></div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>دامنه</th><th>از تاریخ</th><th>تا تاریخ</th><th>نرخ (ر/کیلو)</th><th>توضیح</th><th></th></tr>
        @forelse($periods as $pp)
        <tr>
          <td style="font-size:12px">{{ $pp->scopeName() }}</td>
          <td><input form="pf-{{ $pp->id }}" name="from_jdate" value="{{ $pp->from_jdate }}" required style="min-width:95px"></td>
          <td><input form="pf-{{ $pp->id }}" name="to_jdate" value="{{ $pp->to_jdate }}" required style="min-width:95px"></td>
          <td><input form="pf-{{ $pp->id }}" name="price_per_kg" type="number" min="0" step="0.01" value="{{ (float)$pp->price_per_kg + 0 }}" required style="min-width:100px"></td>
          <td><input form="pf-{{ $pp->id }}" name="note" value="{{ $pp->note }}" placeholder="توضیح" style="min-width:110px"></td>
          <td style="white-space:nowrap">
            <form id="pf-{{ $pp->id }}" method="POST" action="{{ route('partyfinance.prices.update', $pp) }}" style="display:inline">@csrf @method('PUT')
              <button class="btn btn-sm btn-primary" title="ذخیره">💾</button>
            </form>
            <form method="POST" action="{{ route('partyfinance.prices.destroy', $pp) }}" style="display:inline" onsubmit="return confirm('حذف نرخ بازه‌ای؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">🗑</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:30px">نرخ بازه‌ای ثبت نشده — از فرم کنار اضافه کنید (بی‌نهایت بازه).</td></tr>
        @endforelse
      </table>
    </div>
    <div style="padding:10px">{{ $periods->links() }}</div>
  </div>
</div>
@endsection
