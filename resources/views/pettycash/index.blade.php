@extends('layouts.app')
@section('title', 'تنخواه‌گردان')
@section('content')

<div class="grid g3" style="margin-bottom:20px">
  <div class="stat gold"><div class="num" style="font-size:18px">{{ number_format($stats['total_balance']) }}</div><div class="lbl">جمع مانده تنخواه‌ها (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:18px">{{ number_format($stats['month_expenses']) }}</div><div class="lbl">هزینه این ماه (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:18px;color:{{ $pendingCount > 0 ? 'var(--red)' : 'var(--green)' }}">{{ $pendingCount }}</div><div class="lbl">هزینه در انتظار بررسی حسابداری</div></div>
</div>

<div class="grid g2" style="grid-template-columns: {{ $isFinance ? '380px 1fr' : '1fr' }}">
  @if($isFinance)
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ایجاد تنخواه جدید (حسابداری)</div>
    <div class="card-b">
      <form method="POST" action="{{ route('pettycash.funds.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>نام تنخواه *</label><input name="name" placeholder="تنخواه کارخانه بندرجاسک" required></div>
          <div><label>تنخواه‌دار *</label>
            <select name="holder_id" required>
              @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
            </select>
          </div>
          <div><label>سقف تنخواه (ریال) *</label><input name="ceiling" type="number" min="0" value="100000000" required></div>
          {{-- (v5.38) بازبین پیش‌فرض: هزینه‌های جدید خودکار به او ارجاع می‌شوند (ثبت اولیه توسط مدیر → بازبینی مدیرعامل/حسابدار) --}}
          <div><label>بازبین پیش‌فرض هزینه‌ها (مثلاً مدیر)</label>
            <select name="default_reviewer_id">
              <option value="">— بدون بازبین پیش‌فرض —</option>
              @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
            </select>
          </div>
          <div><label>توضیحات</label><textarea name="notes" rows="2"></textarea></div>
          <button class="btn btn-gold">ایجاد تنخواه</button>
        </div>
      </form>
      <div style="margin-top:12px;padding:10px;background:#f8fafc;border-radius:6px;font-size:12px;color:var(--muted);line-height:1.9">
        💡 برای دادن دسترسی تنخواه‌گردان به یک کاربر (مثلاً مسئول نیروی انسانی)، از «مدیریت کاربران» نقش «تنخواه‌دار» را به نقش‌های او <strong>اضافه</strong> کنید — بدون حذف نقش اصلی.
      </div>
    </div>
  </div>
  @endif

  <div class="card">
    <div class="card-h">{{ $isFinance ? 'همه تنخواه‌ها (نمای مدیر حسابداری)' : 'تنخواه‌های من' }} ({{ $funds->count() }})</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>نام</th><th>تنخواه‌دار</th><th>سقف</th><th>مانده</th><th>هزینه‌ها</th><th>وضعیت</th><th></th></tr>
        @forelse($funds as $f)
        <tr>
          <td><a href="{{ route('pettycash.show', $f) }}" style="color:var(--navy);font-weight:700">{{ $f->name }}</a></td>
          <td>{{ $f->holder->full_name ?? '' }}</td>
          <td class="money">{{ number_format((float)$f->ceiling) }}</td>
          <td class="money"><strong style="color:{{ $f->balance < 0 ? 'var(--red)' : 'var(--green)' }}">{{ \App\Services\Money::rial($f->balance) }}</strong></td>
          <td>{{ $f->expenses_count }}</td>
          <td><span class="badge {{ $f->status=='active'?'b-green':'b-gray' }}">{{ $f->status=='active'?'فعال':'بسته' }}</span></td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-outline" href="{{ route('pettycash.show', $f) }}">دفتر تنخواه</a>
            <a class="btn btn-sm btn-outline" href="{{ route('pettycash.contacts', $f) }}" title="واریزکنندگان و دریافت‌کنندگان + استعلام زحل">👥 مخاطبین</a>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">تنخواهی تعریف نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
@endsection
