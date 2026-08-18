@extends('layouts.app')
@section('title', 'تجارت داخلی — سامانه جامع تجارت')
@section('content')

<div style="margin-bottom:14px"><a href="{{ route('ntsw.index') }}" class="btn btn-sm btn-outline">→ سامانه جامع تجارت</a></div>

<div class="grid g4" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ $stats['total'] }}</div><div class="lbl">کل اسناد تجارت داخلی</div></div>
  <div class="stat"><div class="num">{{ $stats['registered'] }}</div><div class="lbl">ثبت/تاییدشده در NTSW</div></div>
  <div class="stat"><div class="num" style="font-size:16px">{{ \App\Services\Money::rial($stats['month_amount']) }}</div><div class="lbl">جمع مبالغ این ماه (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:13px">{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</div><div class="lbl">امروز</div></div>
</div>

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  {{-- ثبت سند جدید --}}
  <div class="card" style="align-self:flex-start">
    <div class="card-h">🏪 سند تجارت داخلی جدید <span style="font-size:11px;color:var(--muted)">({{ $nextNo }})</span></div>
    <div class="card-b">
      <div style="background:#eef4fb;border:1px solid #bfdbfe;border-radius:8px;padding:10px 12px;font-size:12px;line-height:2;margin-bottom:12px">
        💡 آینه داخلی زیرسامانه «تجارت داخلی» ntsw.ir: هر فاکتور الکترونیکی فروش، انتقال مالکیت، انتقال مکان/حمل
        یا تایید فاکتور خریدی که در سامانه ثبت می‌کنید، اینجا هم ثبت کنید تا سوابق و کد رهگیری همیشه در CRM باشد.
      </div>
      <form method="POST" action="{{ route('ntsw.domestic.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>نوع سند *</label>
            <select name="kind" required>
              @foreach(\App\Models\NtswDomesticDoc::KINDS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
            </select>
          </div>
          <div><label>شرح کالا *</label><input name="goods_desc" required placeholder="پودر ماهی ۶۵٪ — ۲۰ تن"></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div><label>طرف معامله</label><input name="party_name" placeholder="شرکت خوراک دام ..."></div>
            <div><label>شناسه/کد ملی طرف</label><input name="party_national_id" style="direction:ltr;text-align:center"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px">
            <div><label>شناسه کالا (۱۳ رقمی)</label><input name="stuff_code" maxlength="13" pattern="\d{13}" style="direction:ltr;text-align:center"></div>
            <div><label>مقدار</label><input name="qty" type="number" step="0.001" min="0"></div>
            <div><label>واحد</label><input name="unit" placeholder="تن"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div><label>مبلغ (ریال)</label><input name="amount" type="number" min="0" style="direction:ltr;text-align:center"></div>
            <div><label>انبار (سامانه جامع انبارها)</label><input name="warehouse" placeholder="انبار کارخانه بندرجاسک"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div><label>کد رهگیری NTSW</label><input name="ntsw_ref" style="direction:ltr;text-align:center"></div>
            <div><label>تاریخ (شمسی)</label><input name="jdate" style="direction:ltr;text-align:center" placeholder="امروز"></div>
          </div>
          <div><label>وضعیت *</label>
            <select name="status">
              @foreach(\App\Models\NtswDomesticDoc::STATUSES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
            </select>
          </div>
          <div><label>یادداشت</label><textarea name="notes" rows="2"></textarea></div>
          <button class="btn btn-gold">🏪 ثبت سند</button>
        </div>
      </form>
    </div>
  </div>

  {{-- فهرست اسناد --}}
  <div class="card" style="align-self:flex-start">
    <div class="card-h">📑 اسناد تجارت داخلی ({{ $docs->total() }})
      <form method="GET" style="display:flex;gap:6px;align-items:center">
        <input name="search" value="{{ request('search') }}" placeholder="شماره/طرف/کالا/رهگیری" style="width:170px">
        <select name="kind" style="width:170px"><option value="">همه انواع</option>
          @foreach(\App\Models\NtswDomesticDoc::KINDS as $k => $l)<option value="{{ $k }}" @selected(request('kind')==$k)>{{ $l }}</option>@endforeach
        </select>
        <button class="btn btn-sm btn-primary">فیلتر</button>
      </form>
    </div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th>سند</th><th>نوع</th><th>طرف معامله</th><th>کالا</th><th>مبلغ (ریال)</th><th>رهگیری NTSW</th><th>تاریخ</th><th>وضعیت</th><th></th></tr>
        @forelse($docs as $d)
        <tr>
          <td><strong style="direction:ltr;display:inline-block">{{ $d->doc_no }}</strong></td>
          <td style="font-size:11.5px">{{ $d->kindLabel() }}</td>
          <td>{{ $d->party_name ?: '—' }}</td>
          <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $d->goods_desc }}</td>
          <td class="money">{{ $d->amount ? \App\Services\Money::rial($d->amount) : '—' }}</td>
          <td class="money">{{ $d->ntsw_ref ?: '—' }}</td>
          <td class="money">{{ $d->jdate }}</td>
          <td>
            <form method="POST" action="{{ route('ntsw.domestic.status', $d) }}">
              @csrf @method('PUT')
              <input type="hidden" name="ntsw_ref" value="{{ $d->ntsw_ref }}">
              <select name="status" onchange="this.form.submit()" style="font-size:11px;padding:4px">
                @foreach(\App\Models\NtswDomesticDoc::STATUSES as $k => $l)<option value="{{ $k }}" @selected($d->status===$k)>{{ $l }}</option>@endforeach
              </select>
            </form>
          </td>
          <td>
            <form method="POST" action="{{ route('ntsw.domestic.destroy', $d) }}" onsubmit="return confirm('سند {{ $d->doc_no }} حذف شود؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:28px">سندی ثبت نشده — فاکتورهای الکترونیکی و انتقال‌های NTSW را اینجا آینه کنید.</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $docs->links() }}
@endsection
