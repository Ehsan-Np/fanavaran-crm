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
            {{-- (v5.22) دامنه اعمال با چک‌مارک لمسی + «انتخاب همه» — مناسب موبایل --}}
            <div>
              <label>دامنه اعمال (انتخاب با چک‌مارک)</label>
              <div style="border:1.5px solid var(--border);border-radius:10px;overflow:hidden">
                <div style="display:flex;gap:8px;align-items:center;background:#f8fafc;padding:8px 10px;border-bottom:1px solid var(--border);flex-wrap:wrap">
                  <label style="display:flex;gap:8px;align-items:center;font-size:12.5px;font-weight:800;margin:0;cursor:pointer;white-space:nowrap">
                    <input type="checkbox" name="scope_all" value="1" id="scAll" onchange="scAllChanged(this)" checked style="width:20px;height:20px">
                    🌐 انتخاب همه {{ $type=='fisherman' ? 'صیادان' : 'رانندگان' }} (نرخ گروهی)
                  </label>
                  <span class="badge b-gold" id="scCount" style="margin-inline-start:auto">همه</span>
                </div>
                <div style="padding:8px 10px;border-bottom:1px solid var(--border);background:#fff">
                  <input id="scSearch" placeholder="🔍 جستجوی نام..." oninput="scFilter()" style="font-size:12.5px">
                </div>
                <div id="scList" style="max-height:250px;overflow-y:auto;opacity:.45;pointer-events:none">
                  @foreach(($type=='fisherman' ? $fishermen : $drivers) as $p)
                  <label class="sc-row" data-name="{{ $p->name }} {{ $p->code ?? '' }}" style="display:flex;gap:10px;align-items:center;padding:10px 12px;border-bottom:1px solid #f1f5f9;font-weight:400;cursor:pointer;margin:0">
                    <input type="checkbox" name="scope_ids[]" value="{{ $p->id }}" onchange="scCount()" style="width:20px;height:20px;flex-shrink:0">
                    <span style="font-size:13px">👤 {{ $p->code ?? '' }} {{ $p->name }}</span>
                  </label>
                  @endforeach
                </div>
              </div>
              <div style="font-size:11px;color:var(--muted);margin-top:4px">تیک «انتخاب همه» = یک نرخ گروهی؛ برداشتن تیک = انتخاب چند نفر دلخواه با چک‌مارک (برای هر نفر نرخ شخصی ثبت می‌شود).</div>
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

<script>
// (v5.22) چک‌مارک دامنه اعمال — «انتخاب همه» فهرست افراد را غیرفعال می‌کند (نرخ گروهی)
function scAllChanged(el) {
  const list = document.getElementById('scList');
  list.style.opacity = el.checked ? '.45' : '1';
  list.style.pointerEvents = el.checked ? 'none' : 'auto';
  if (el.checked) list.querySelectorAll('input[type=checkbox]').forEach(c => c.checked = false);
  scCount();
}
function scFilter() {
  const q = document.getElementById('scSearch').value.trim();
  document.querySelectorAll('.sc-row').forEach(r => { r.style.display = !q || r.dataset.name.includes(q) ? 'flex' : 'none'; });
}
function scCount() {
  const all = document.getElementById('scAll').checked;
  const n = document.querySelectorAll('#scList input[type=checkbox]:checked').length;
  document.getElementById('scCount').textContent = all ? 'همه' : (n.toLocaleString('fa-IR') + ' نفر');
}
</script>
@endsection
