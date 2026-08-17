@extends('layouts.app')
@section('title', 'مدیریت پرسنل')
@section('content')

<div class="card">
  <div class="card-b toolbar">
    <form method="GET" class="toolbar" style="flex:1">
      <div style="min-width:220px"><label>جستجو</label><input name="search" value="{{ request('search') }}" placeholder="نام، کد ملی یا کد پرسنلی..."></div>
      <div style="min-width:180px"><label>واحد</label>
        <select name="department_id">
          <option value="">همه واحدها</option>
          @foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id')==$d->id)>{{ $d->name }}</option>@endforeach
        </select>
      </div>
      <button class="btn btn-primary">جستجو</button>
    </form>
    <a class="btn btn-gold" href="{{ route('personnel.create') }}">+ ثبت پرسنل جدید</a>
    <a class="btn btn-outline" href="{{ route('personnel.template') }}">⬇ دانلود قالب اکسل</a>
    <a class="btn btn-outline" href="{{ route('personnel.export') }}">📤 برون‌بری اکسل پرسنل</a>
    <form method="POST" action="{{ route('personnel.import') }}" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:flex-end">
      @csrf
      <div><label>ایمپورت اکسل پرسنل</label><input type="file" name="file" accept=".xlsx,.xls,.csv" required style="max-width:230px"></div>
      <button class="btn btn-primary">آپلود</button>
    </form>
  </div>
</div>

{{-- تب‌های فعال / ترک کار --}}
<div style="display:flex;gap:8px;margin-bottom:12px">
  <a class="btn {{ $tab === 'active' ? 'btn-primary' : 'btn-outline' }}" href="{{ route('personnel.index') }}">👷 پرسنل فعال ({{ $activeCount }})</a>
  <a class="btn {{ $tab === 'terminated' ? 'btn-primary' : 'btn-outline' }}" href="{{ route('personnel.index', ['tab' => 'terminated']) }}">🚪 پرسنل ترک کار ({{ $terminatedCount }})</a>
</div>

<form method="POST" action="{{ route('personnel.bulk') }}" id="bulkForm">
@csrf
<div class="card">
  <div class="card-h">{{ $tab === 'terminated' ? '🚪 پرسنل ترک کار' : 'فهرست پرسنل' }} ({{ $personnel->total() }} نفر) — مرتب بر اساس کد پرسنلی
    <span id="selCount" style="font-size:12px;color:var(--accent);font-weight:700"></span>
  </div>

  {{-- نوار عملیات گروهی (با انتخاب ظاهر می‌شود) --}}
  <div id="bulkBar" style="display:none;padding:10px 14px;background:#fffbeb;border-bottom:1px solid #fde68a;align-items:center;gap:8px;flex-wrap:wrap">
    <strong style="font-size:12.5px">عملیات گروهی:</strong>
    <button type="button" class="btn btn-sm btn-primary" onclick="bulkDo('sms')">📨 پیامک گروهی</button>
    <button type="button" class="btn btn-sm btn-outline" onclick="bulkDo('welcome')">👋 پیامک خوش‌آمد</button>
    <button type="button" class="btn btn-sm btn-outline" onclick="bulkDo('export')">📤 خروجی اکسل انتخاب‌شده‌ها</button>
    <select id="bulkDept" style="width:170px;padding:6px">
      <option value="">انتقال به واحد...</option>
      @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
    </select>
    <button type="button" class="btn btn-sm btn-gold" onclick="bulkDept()">انتقال واحد</button>
    <input type="hidden" name="bulk_action" id="bulkAction">
    <input type="hidden" name="message" id="bulkMessage">
    <input type="hidden" name="target_department_id" id="bulkDeptId">
  </div>

  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr>
        <th style="width:34px"><input type="checkbox" id="selAll" onclick="toggleAll(this)" style="width:18px;height:18px"></th>
        <th>کد</th><th>نام و نام خانوادگی</th><th>کد ملی</th><th>موبایل</th><th>واحد</th><th>عنوان شغلی</th><th>تاهل</th><th>استخدام</th><th>{{ $tab === 'terminated' ? 'خاتمه' : 'وضعیت' }}</th><th>{{ $tab === 'terminated' ? 'اسناد ترک کار' : '' }}</th>
      </tr>
      @forelse($personnel as $p)
      <tr>
        <td><input type="checkbox" name="ids[]" value="{{ $p->id }}" class="rowSel" onchange="updateBar()" style="width:18px;height:18px"></td>
        <td><strong>{{ $p->code }}</strong></td>
        <td><a href="{{ route('personnel.show', $p) }}" style="color:var(--navy);font-weight:600">{{ $p->full_name }}</a></td>
        <td>{{ $p->national_code }}</td>
        <td>{{ $p->phone ?? '—' }}</td>
        <td>{{ $p->department->name ?? '—' }}</td>
        <td>{{ $p->jobTitle->name ?? '—' }}</td>
        <td>{{ \App\Models\Personnel::maritalLabel($p->marital_status) }}</td>
        <td>{{ $p->jdate('hire_date') ?? '—' }}</td>
        @if($tab === 'terminated')
        <td>
          <span class="badge b-red">{{ ['resigned'=>'ترک کار/استعفا','fired'=>'اخراج','retired'=>'بازنشستگی','contract_end'=>'پایان قرارداد'][$p->termination_type] ?? 'خاتمه' }}</span>
          <div style="font-size:10.5px;color:var(--muted)">{{ $p->jdate('termination_date') }}</div>
        </td>
        <td style="white-space:nowrap">
          @php $st = $settlementsByPersonnel[$p->id] ?? null; @endphp
          @if($st)
            <a class="btn btn-sm btn-gold" href="{{ route('settlements.show', $st) }}" title="فیش تسویه {{ $st->number }}">🧾 تسویه {{ $st->physical_signed ? '✓' : '' }}</a>
            <a class="btn btn-sm btn-outline" href="{{ route('settlements.print', $st) }}" target="_blank">🖨 چاپ تسویه</a>
            <a class="btn btn-sm btn-outline" href="{{ route('settlements.work-certificate', $st) }}" target="_blank">📜 گواهی کار</a>
            <a class="btn btn-sm btn-outline" href="{{ route('settlements.unemployment-letter', $st) }}" target="_blank">🏛 بیمه بیکاری</a>
          @else
            <form method="POST" action="{{ route('settlements.store') }}" style="display:inline">
              @csrf
              <input type="hidden" name="personnel_id" value="{{ $p->id }}">
              <input type="hidden" name="period_start" value="{{ $p->jdate('hire_date') ?? '1405/01/01' }}">
              <input type="hidden" name="period_end" value="{{ $p->jdate('termination_date') }}">
              <button class="btn btn-sm btn-gold">+ ساخت فیش تسویه</button>
            </form>
          @endif
          <a class="btn btn-sm btn-outline" href="{{ route('personnel.resignation', $p) }}" target="_blank">📝 فرم استعفا/ترک کار</a>
          <a class="btn btn-sm btn-outline" href="{{ route('personnel.show', $p) }}">پرونده</a>
        </td>
        @else
        <td><span class="badge {{ $p->status === 'active' ? 'b-green' : 'b-gray' }}">{{ $p->status === 'active' ? 'فعال' : 'غیرفعال' }}</span></td>
        <td style="white-space:nowrap">
          <a class="btn btn-sm btn-outline" href="{{ route('personnel.edit', $p) }}">ویرایش</a>
        </td>
        @endif
      </tr>
      @empty
      <tr><td colspan="11" style="text-align:center;color:var(--muted);padding:30px">پرسنلی یافت نشد</td></tr>
      @endforelse
    </table>
  </div>
</div>
</form>
{{ $personnel->links() }}

<script>
function toggleAll(cb) {
  document.querySelectorAll('.rowSel').forEach(x => x.checked = cb.checked);
  updateBar();
}
function updateBar() {
  const n = document.querySelectorAll('.rowSel:checked').length;
  document.getElementById('bulkBar').style.display = n ? 'flex' : 'none';
  document.getElementById('selCount').textContent = n ? '— ' + n + ' نفر انتخاب شده' : '';
}
function bulkDo(action) {
  const n = document.querySelectorAll('.rowSel:checked').length;
  if (!n) return alert('ابتدا پرسنل موردنظر را انتخاب کنید.');
  if (action === 'sms') {
    const msg = prompt('متن پیامک گروهی (متغیر {name} = نام هر نفر):', 'همکار گرامی {name}\n');
    if (!msg) return;
    document.getElementById('bulkMessage').value = msg;
  }
  if (action === 'welcome' && !confirm('پیامک خوش‌آمد (لینک ورود + ربات‌ها) برای ' + n + ' نفر ارسال شود؟')) return;
  document.getElementById('bulkAction').value = action;
  document.getElementById('bulkForm').submit();
}
function bulkDept() {
  const d = document.getElementById('bulkDept').value;
  if (!d) return alert('واحد مقصد را انتخاب کنید.');
  if (!confirm('پرسنل انتخاب‌شده به این واحد منتقل شوند؟')) return;
  document.getElementById('bulkDeptId').value = d;
  document.getElementById('bulkAction').value = 'department';
  document.getElementById('bulkForm').submit();
}
</script>
@endsection
