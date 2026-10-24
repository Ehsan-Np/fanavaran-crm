@extends('layouts.app')
@section('title', 'درون‌ریزی صورتحساب بانکی')
@section('content')

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
  <a href="{{ route('bankfinance.accounts') }}" class="btn btn-outline">💳 حساب‌های بانکی اشخاص</a>
  <a href="{{ route('bankfinance.topics') }}" class="btn btn-outline">🏷 موضوعات گردش (قابل ویرایش)</a>
</div>

<div class="grid g2" style="grid-template-columns: 400px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">📥 درون‌ریزی فایل صورتحساب</div>
    <div class="card-b">
      <form method="POST" action="{{ route('bankfinance.import') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>فایل صورتحساب بانک (CSV / XLS / XLSX / PDF — تا ۲۰MB)</label>
            <input type="file" name="file" required accept=".csv,.txt,.xls,.xlsx,.pdf">
          </div>
          <div class="alert" style="background:#eef4ff;border:1px solid #bcd0f7;color:#1e3a5f;font-size:12px;margin:0;line-height:2">
            🔤 <strong>موتور تبدیل فارسی UTF-8:</strong> هر فایلی با هر انکدینگی (UTF-8/UTF-16/Windows-1256/عربی) به‌صورت ۱۰۰٪ مطمئن به فارسی UTF-8 تبدیل می‌شود — حروف ي/ك عربی و ارقام هم خودکار اصلاح می‌شوند.<br>
            🏦 قالب پشتیبانی‌شده: صورتحساب بانک رفاه (نام مشتری/شماره حساب در سربرگ + جدول گردش‌ها).<br>
            🔗 شماره حساب سربرگ خودکار با «حساب‌های بانکی اشخاص» تطبیق داده می‌شود.<br>
            🛡 ضدتکرار: ردیف‌های قبلاً درون‌ریزی‌شده دوباره ثبت نمی‌شوند.
          </div>
          <button class="btn btn-gold">📥 درون‌ریزی</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">صورتحساب‌های درون‌ریزی‌شده (حساب‌های شرکت)
      {{-- (v5.39) صفحه‌بندی انتخابی --}}
      <form method="GET" style="display:inline-flex;margin-right:auto">
        <select name="per_page" onchange="this.form.submit()" style="width:auto;font-size:11.5px" title="تعداد در هر صفحه">
          @foreach($perPageOptions ?? [50,100,250,500,1000] as $pp)<option value="{{ $pp }}" @selected((int)request('per_page', 100) === $pp)>{{ $pp }} در صفحه</option>@endforeach
        </select>
      </form>
      @if(($pettyStatementsCount ?? 0) > 0)
      <a class="btn btn-sm btn-outline" href="{{ route('pettycash.hub.statements') }}"
         title="صورتحساب‌های تنخواه در بخش تنخواه‌گردان مدیریت می‌شوند">💼 {{ $pettyStatementsCount }} صورتحساب تنخواه ← بخش تنخواه‌گردان</a>
      @endif
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>صاحب حساب</th><th>شماره حساب</th><th>بازه</th><th>فرمت</th><th>گردش‌ها</th><th>تطبیق</th><th>درون‌ریز</th><th></th></tr>
        @forelse($statements as $s)
        <tr>
          <td><a href="{{ route('bankfinance.show', $s) }}" style="color:var(--navy);font-weight:700">{{ $s->holder_name ?: '—' }}</a></td>
          <td style="direction:ltr;text-align:right">{{ $s->account_no }}</td>
          <td style="font-size:11.5px">{{ $s->from_jdate }} تا {{ $s->to_jdate }}</td>
          <td><span class="badge b-gray">{{ strtoupper($s->format) }}</span></td>
          <td>{{ $s->transactions_count }}</td>
          <td>@if($s->matchedOwnerName())<span class="badge b-green">{{ $s->matchedOwnerName() }}</span>@else<span class="badge b-gold">تطبیق نشد</span>@endif</td>
          <td style="font-size:11.5px">{{ $s->importer->name ?? '—' }}<br>{{ \Morilog\Jalali\Jalalian::fromDateTime($s->created_at)->format('Y/m/d H:i') }}</td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-gold" href="{{ route('bankfinance.show', $s) }}">گردش‌ها</a>
            <form method="POST" action="{{ route('bankfinance.destroy', $s) }}" style="display:inline" onsubmit="return confirm('کل صورتحساب و گردش‌های آن حذف شود؟ (سندهای حسابداری صادرشده باقی می‌مانند)')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">🗑</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:30px">هنوز صورتحسابی درون‌ریزی نشده — فایل بانک را از فرم کنار آپلود کنید.</td></tr>
        @endforelse
      </table>
    </div>
    <div style="padding:10px">{{ $statements->links() }}</div>
  </div>
</div>
@endsection
