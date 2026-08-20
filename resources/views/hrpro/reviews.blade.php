@extends('layouts.app')
@section('title', 'ارزیابی عملکرد پرسنل')
@section('content')

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">📋 ارزیابی جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('hrpro.reviews.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <select name="personnel_id" required>
            <option value="">— پرسنل —</option>
            @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
          </select>
          <div style="display:flex;gap:8px">
            <input name="year" value="{{ $year }}" required style="flex:1">
            <select name="period" required style="flex:1">
              @for($i=1;$i<=12;$i++)<option value="{{ $i }}">{{ \App\Models\Payslip::monthName($i) }}</option>@endfor
              <option value="Q1">فصل بهار</option><option value="Q2">فصل تابستان</option><option value="Q3">فصل پاییز</option><option value="Q4">فصل زمستان</option>
              <option value="سالانه">سالانه</option>
            </select>
          </div>
          <button class="btn btn-gold">شروع ارزیابی (معیارها از شرح وظایف)</button>
        </div>
      </form>
      <div class="alert" style="background:#eef4ff;border:1px solid #bcd0f7;color:#1e3a5f;font-size:11.5px;margin-top:10px;line-height:2">
        معیارهای ارزیابی خودکار از «بندهای شرح وظایف» تخصیص‌یافته به شخص + ۳ معیار عمومی ساخته می‌شوند. نمره ۰ تا ۵ با وزن — خروجی: نمره کل + پیشنهاد پاداش برای فیش.
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:6px">
        <input name="year" value="{{ request('year', $year) }}" style="width:90px">
        <select name="personnel_id" style="width:170px"><option value="">همه پرسنل</option>@foreach($personnel as $p)<option value="{{ $p->id }}" @selected(request('personnel_id')==$p->id)>{{ $p->full_name }}</option>@endforeach</select>
        <button class="btn btn-sm btn-primary">فیلتر</button>
      </form>
      <span>{{ $reviews->total() }} ارزیابی</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>پرسنل</th><th>دوره</th><th>نمره کل</th><th>پیشنهاد پاداش</th><th>وضعیت</th><th>ارزیاب</th><th></th></tr>
        @forelse($reviews as $rv)
        <tr>
          <td><strong>{{ $rv->personnel->full_name ?? '—' }}</strong></td>
          <td>{{ is_numeric($rv->period) ? \App\Models\Payslip::monthName((int)$rv->period) : $rv->period }} {{ $rv->year }}</td>
          <td><span class="badge {{ $rv->total_score >= 4 ? 'b-green' : ($rv->total_score >= 3 ? 'b-gold' : 'b-red') }}">{{ $rv->total_score + 0 }} از ۵</span></td>
          <td class="money">{{ (float)$rv->bonus_suggestion > 0 ? \App\Services\Money::rial($rv->bonus_suggestion) : '—' }}</td>
          <td><span class="badge {{ $rv->status=='final'?'b-green':'b-gray' }}">{{ $rv->status=='final'?'نهایی ✓':'پیش‌نویس' }}</span></td>
          <td style="font-size:11.5px">{{ $rv->reviewer->full_name ?? '—' }}</td>
          <td><a class="btn btn-sm btn-gold" href="{{ route('hrpro.reviews.show', $rv) }}">نمره‌دهی</a></td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">ارزیابی ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
    <div style="padding:10px">{{ $reviews->links() }}</div>
  </div>
</div>
@endsection
