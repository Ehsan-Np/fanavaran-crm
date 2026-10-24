@extends('layouts.app')
@section('title', 'هزینه‌های تنخواه')
@section('content')

{{-- (v5.35) هاب هزینه‌ها: همه هزینه‌های تنخواه‌ها با فیلتر و خروجی --}}

<div class="grid g2" style="margin-bottom:16px">
  <div class="stat gold"><div class="num" style="font-size:16px">{{ number_format($stats['total']) }}</div><div class="lbl">جمع هزینه‌های معتبر (ریال)</div></div>
  <div class="stat"><div class="num">{{ $stats['pending'] }}</div><div class="lbl">در انتظار بررسی حسابداری</div></div>
</div>

<div class="card">
  <div class="card-h">💸 هزینه‌های تنخواه ({{ $expenses->total() }})
    <form method="GET" style="margin-right:auto;display:flex;gap:6px;flex-wrap:wrap">
      <select name="fund_id" onchange="this.form.submit()" style="width:auto">
        <option value="">همه تنخواه‌ها</option>
        @foreach($funds as $f)<option value="{{ $f->id }}" @selected(request('fund_id')==$f->id)>{{ $f->name }}</option>@endforeach
      </select>
      <select name="status" onchange="this.form.submit()" style="width:auto">
        <option value="">همه وضعیت‌ها</option>
        <option value="pending" @selected(request('status')=='pending')>در انتظار بررسی</option>
        <option value="approved" @selected(request('status')=='approved')>تاییدشده</option>
        <option value="rejected" @selected(request('status')=='rejected')>ردشده</option>
      </select>
      <select name="category" onchange="this.form.submit()" style="width:auto">
        <option value="">همه دسته‌ها</option>
        @foreach($categories as $c)<option @selected(request('category')==$c)>{{ $c }}</option>@endforeach
      </select>
      <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400;font-size:12px">
        <input type="checkbox" name="grouped" value="1" @checked(request('grouped')) onchange="this.form.submit()" style="width:auto"> فقط سرجمع‌ها
      </label>
      {{-- (v5.39) صفحه‌بندی انتخابی ۵۰/۱۰۰/۲۵۰/۵۰۰/۱۰۰۰ --}}
      <select name="per_page" onchange="this.form.submit()" style="width:auto" title="تعداد در هر صفحه">
        @foreach($perPageOptions as $pp)<option value="{{ $pp }}" @selected((int)request('per_page', 100) === $pp)>{{ $pp }} در صفحه</option>@endforeach
      </select>
    </form>
  </div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12px">
      <tr><th>تاریخ</th><th>تنخواه</th><th>شرح</th><th>دسته</th><th>مبلغ (ریال)</th><th>وضعیت</th><th>خروجی / اقدام</th></tr>
      @forelse($expenses as $e)
      <tr @if($e->review_status=='rejected') style="background:#fff5f5;opacity:.75" @endif>
        <td style="white-space:nowrap">{{ $e->jdate }}</td>
        <td>{{ $e->fund->name ?? '—' }}</td>
        <td style="text-align:right"><strong>{{ $e->title }}</strong>
          @if($e->is_grouped)<span class="badge b-blue">سرجمع {{ $e->items_count }} قلم</span>@endif
          @if($e->vendor)<br><span style="font-size:10.5px;color:var(--muted)">{{ $e->vendor }}</span>@endif
        </td>
        <td>{{ $e->category ?: '—' }}</td>
        <td style="font-weight:700">{{ number_format((float)$e->amount) }}</td>
        <td><span class="badge {{ $e->review_status=='approved'?'b-green':($e->review_status=='rejected'?'b-red':'b-gold') }}">{{ \App\Models\PettyCashExpense::statusLabel($e->review_status) }}</span>
          {{-- (v5.38) بازبین تعیین‌شده / تصمیم‌گیرنده --}}
          @if($e->review_status=='pending' && $e->reviewer_id)<br><span style="font-size:10.5px;color:#2c5282">👤 بازبین: {{ $e->assignedReviewer->full_name ?? '' }}</span>@endif
          @if($e->reviewed_by)<br><span style="font-size:10.5px;color:var(--muted)">{{ $e->reviewer->full_name ?? '' }}</span>@endif
        </td>
        <td style="white-space:nowrap">
          {{-- (v5.38) لینک مستقیم اقدامات حسابداری: تایید/رد/ارجاع/ویرایش/حذف در دفتر تنخواه --}}
          <a class="btn btn-sm {{ $e->review_status=='pending' && $isFinance ? 'btn-primary' : 'btn-outline' }}" href="{{ route('pettycash.show', $e->fund_id) }}"
             title="{{ $e->review_status=='pending' ? 'تایید / رد / ارجاع بازبینی / ویرایش این هزینه در دفتر تنخواه' : 'دفتر تنخواه — ویرایش/حذف/ارجاع مجدد' }}">{{ $e->review_status=='pending' && $isFinance ? '✓ بررسی' : 'دفتر' }}</a>
          <a class="btn btn-sm btn-outline" href="{{ route('audit.history', ['expense', $e->id]) }}" title="تاریخچه تغییرات">🕐</a>
          @if($e->is_grouped)
          <a class="btn btn-sm btn-gold" href="{{ route('pettycash.expenses.items', $e) }}" title="مشاهده و ویرایش ریز اقلام">🧾 اقلام</a>
          <a class="btn btn-sm btn-outline" href="{{ route('pettycash.expenses.items-print', $e) }}" target="_blank">🖨</a>
          <a class="btn btn-sm btn-outline" href="{{ route('pettycash.expenses.items-export', [$e, 'xlsx']) }}">Excel</a>
          <a class="btn btn-sm btn-outline" href="{{ route('pettycash.expenses.items-export', [$e, 'pdf']) }}">PDF</a>
          @endif
        </td>
      </tr>
      @empty
      <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">هزینه‌ای با این فیلتر یافت نشد</td></tr>
      @endforelse
    </table>
  </div>
  @if($expenses->hasPages())<div class="card-b">{{ $expenses->links() }}</div>@endif
</div>
@endsection
