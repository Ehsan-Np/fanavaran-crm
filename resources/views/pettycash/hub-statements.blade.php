@extends('layouts.app')
@section('title', 'صورتحساب‌های بانکی تنخواه')
@section('content')

{{-- (v5.35) هاب صورتحساب‌ها + (v5.42) انتخاب گروهی برای حذف کامل + استخراج مخاطبین هر صورتحساب --}}

<div class="card">
  <div class="card-h">🏦 صورتحساب‌های بانکی درون‌ریزی‌شده ({{ $statements->total() }})
    <form method="GET" style="margin-right:auto;display:flex;gap:6px">
      <select name="fund_id" onchange="this.form.submit()" style="width:auto">
        <option value="">همه تنخواه‌ها</option>
        @foreach($funds as $f)<option value="{{ $f->id }}" @selected(request('fund_id')==$f->id)>{{ $f->name }}</option>@endforeach
      </select>
      {{-- (v5.39) صفحه‌بندی انتخابی ۵۰/۱۰۰/۲۵۰/۵۰۰/۱۰۰۰ --}}
      <select name="per_page" onchange="this.form.submit()" style="width:auto" title="تعداد در هر صفحه">
        @foreach($perPageOptions as $pp)<option value="{{ $pp }}" @selected((int)request('per_page', 100) === $pp)>{{ $pp }} در صفحه</option>@endforeach
      </select>
      <a class="btn btn-sm btn-primary" href="{{ route('pettycash.ledger') }}" title="تفکیک خودکار همه تراکنش‌ها: سال ← شماره حساب ← ماه شمسی">🗂 آرشیو تفکیکی</a>
      <a class="btn btn-sm btn-gold" href="{{ route('pettycash.hub.import') }}">📥 درون‌ریزی جدید</a>
    </form>
  </div>
  {{-- (v5.42) نوار حذف گروهی صورتحساب‌های انتخابی --}}
  <div class="card-b" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;border-bottom:1px solid var(--border)">
    <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:12px">
      <input type="checkbox" id="stAll" style="width:15px;height:15px"> انتخاب همه
    </label>
    <span style="font-size:11.5px;color:var(--muted)">انتخاب‌شده: <b id="stCount">0</b> صورتحساب</span>
    <button form="bulkDelF" class="btn btn-sm btn-danger" id="bulkDelBtn" disabled
            onclick="return confirm('صورتحساب‌های انتخابی به‌همراه همه تراکنش‌هایشان کامل حذف شوند؟ هزینه‌های سرجمعِ فقط-از-این-صورتحساب‌ها حذف، بقیه بازمحاسبه و تطبیق‌های مغایرت‌گیری لغو می‌شوند؛ مانده تنخواه‌ها اصلاح می‌گردد.')">
      🗑 حذف کامل انتخاب‌شده‌ها
    </button>
    <span style="font-size:11px;color:var(--muted)">حذف کامل شامل: تراکنش‌ها + جداسازی از هزینه‌های سرجمع (بازمحاسبه خودکار) + لغو تطبیق مغایرت‌گیری + اصلاح مانده</span>
  </div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table style="font-size:12px">
      <tr><th style="width:34px"></th><th>#</th><th>تنخواه</th><th>بانک / حساب</th><th>فایل</th><th>بازه</th><th>تراکنش</th><th>تکراری حذف‌شده</th><th>عملیات و خروجی</th></tr>
      @forelse($statements as $st)
      <tr>
        <td style="text-align:center"><input type="checkbox" class="stChk" name="statement_ids[]" value="{{ $st->id }}" form="bulkDelF" style="width:15px;height:15px"></td>
        <td>{{ $st->id }}</td>
        <td>{{ $st->fund->name ?? '—' }}<br><span style="font-size:10.5px;color:var(--muted)">{{ $st->fund->holder->full_name ?? '' }}</span></td>
        <td>{{ $st->bank_name }}<br><span style="direction:ltr;font-size:11px">{{ $st->account_no }}</span></td>
        <td style="text-align:right;max-width:170px">{{ $st->original_name }}</td>
        <td style="white-space:nowrap">{{ $st->from_jdate ?: '—' }}<br>تا {{ $st->to_jdate ?: '—' }}</td>
        <td>{{ number_format($st->transactions_count) }}</td>
        <td>{{ (int)$st->dupes_count > 0 ? number_format((int)$st->dupes_count) : '—' }}</td>
        <td style="white-space:nowrap">
          <a class="btn btn-sm btn-primary" href="{{ route('pettycash.statement', [$st->fund_id, $st]) }}" title="تراکنش‌ها + ویرایش/حذف صورتحساب">📄 تراکنش‌ها</a>
          {{-- (v5.42) استخراج مخاطبین با یک دکمه --}}
          <button class="btn btn-sm btn-gold" form="exF{{ $st->id }}"
                  title="بررسی خودکار صورتحساب: مخاطبین نام‌دار ساخته و ناشناس‌ها برای استعلام زحل آماده می‌شوند">👥 استخراج مخاطبین</button>
          <a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.statement', [$st->fund_id, $st, 'xlsx']) }}" title="خروجی Excel">📊</a>
          <a class="btn btn-sm btn-outline" href="{{ route('pettycash.export.statement', [$st->fund_id, $st, 'pdf']) }}" title="خروجی PDF">📄</a>
        </td>
      </tr>
      @empty
      <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:30px">هنوز صورتحسابی درون‌ریزی نشده — از «📥 درون‌ریزی صورتحساب بانکی» شروع کنید.</td></tr>
      @endforelse
    </table>
  </div>
  @if($statements->hasPages())<div class="card-b">{{ $statements->links() }}</div>@endif
</div>

{{-- فرم‌های مستقل: حذف گروهی + استخراج مخاطبین هر صورتحساب (الگوی معتبر form="") --}}
<form id="bulkDelF" method="POST" action="{{ route('pettycash.hub.statements.bulk-destroy') }}">@csrf</form>
@foreach($statements as $st)
<form id="exF{{ $st->id }}" method="POST" action="{{ route('pettycash.statement.extract-contacts', [$st->fund_id, $st]) }}">@csrf</form>
@endforeach

<script>
(function () {
  var chks = document.querySelectorAll('.stChk');
  var all = document.getElementById('stAll'), cnt = document.getElementById('stCount'), btn = document.getElementById('bulkDelBtn');
  function refresh() {
    var n = 0;
    chks.forEach(function (c) { if (c.checked) n++; });
    cnt.textContent = n.toLocaleString('fa-IR');
    btn.disabled = n === 0;
  }
  chks.forEach(function (c) { c.addEventListener('change', refresh); });
  if (all) all.addEventListener('change', function () { chks.forEach(function (c) { c.checked = all.checked; }); refresh(); });
  refresh();
})();
</script>
@endsection
