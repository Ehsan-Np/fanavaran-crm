@extends('layouts.app')
@section('title', 'فیش تسویه حساب پایان قرارداد')
@section('content')

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">🧾 صدور فیش تسویه حساب جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('settlements.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>پرسنل *</label>
            <select name="personnel_id" required>
              <option value="">انتخاب کنید...</option>
              @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
            </select>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>تاریخ شروع دوره *</label><input name="period_start" placeholder="1404/01/01" style="direction:ltr;text-align:center" required></div>
            <div><label>تاریخ پایان دوره *</label><input name="period_end" placeholder="1404/12/29" style="direction:ltr;text-align:center" required></div>
          </div>
          <button class="btn btn-gold">ساخت پیش‌نویس با پیش‌محاسبه خودکار ←</button>
          <div style="font-size:11.5px;color:var(--muted);line-height:2">
            ✨ خودکار پیش‌محاسبه می‌شود: کارکرد دوره از حضورغیاب · عیدی و پاداش (سقف قانونی) ·
            حق سنوات (ماده ۲۴) · مانده وام/مساعده در کسورات — سپس همه اقلام قابل ویرایش کامل است.
          </div>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:8px">
        <input name="search" value="{{ request('search') }}" placeholder="شماره تصفیه یا نام..." style="width:200px">
        <button class="btn btn-sm btn-primary">جستجو</button>
      </form>
      <span>{{ $settlements->total() }} فیش</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>شماره تصفیه</th><th>پرسنل</th><th>دوره</th><th>کارکرد (روز)</th><th>جمع مطالبات</th><th>جمع کسورات</th><th>خالص تسویه</th><th>وضعیت</th><th></th></tr>
        @forelse($settlements as $st)
        <tr>
          <td style="direction:ltr;text-align:right"><strong>{{ $st->number }}</strong></td>
          <td>{{ $st->personnel->full_name ?? '' }}</td>
          <td style="font-size:11px;direction:ltr;text-align:right">{{ $st->period_start }} ← {{ $st->period_end }}</td>
          <td>{{ $st->worked_days }}</td>
          <td class="money">{{ number_format($st->total_claims) }}</td>
          <td class="money">{{ number_format($st->total_deductions) }}</td>
          <td class="money" style="font-weight:800;color:{{ $st->net_amount >= 0 ? '#15803d' : '#b91c1c' }}">{{ number_format($st->net_amount) }}</td>
          <td><span class="badge {{ $st->status === 'signed' ? 'b-green' : ($st->status === 'final' ? 'b-blue' : 'b-gray') }}">{{ ['draft' => 'پیش‌نویس', 'final' => 'در انتظار امضا', 'signed' => 'امضا شده'][$st->status] ?? $st->status }}</span></td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-outline" href="{{ route('settlements.show', $st) }}">ویرایش</a>
            <a class="btn btn-sm btn-primary" href="{{ route('settlements.print', $st) }}" target="_blank">🖨 چاپ</a>
          </td>
        </tr>
        @empty
        <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:26px">فیش تسویه‌ای صادر نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $settlements->links() }}
@endsection
