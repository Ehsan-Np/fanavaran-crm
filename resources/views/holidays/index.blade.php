@extends('layouts.app')
@section('title', 'تقویم و تعطیلات رسمی')
@section('content')

<div class="card">
  <div class="card-b toolbar">
    <form method="GET" class="toolbar">
      <div><label>سال شمسی</label><input name="year" value="{{ $year }}" style="width:100px"></div>
      <div><label>ماه</label>
        <select name="month" style="width:130px">
          @for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($month==$m)>{{ \App\Models\Payslip::monthName($m) }}</option>@endfor
        </select>
      </div>
      <button class="btn btn-primary">نمایش</button>
    </form>
    <form method="POST" action="{{ route('holidays.fetch-sources') }}" onsubmit="return confirm('تعطیلات کل سال {{ $year }} از منابع معتبر (pnldev.com ← گیت‌هاب mndco/تقویم رسمی دانشگاه تهران ← بانک محلی) دریافت شود؟ ثبت‌های دستی شما حفظ می‌شوند.')">
      @csrf
      <input type="hidden" name="year" value="{{ $year }}">
      <button class="btn btn-gold">🌐 دریافت دقیق تعطیلات سال {{ $year }} از منابع معتبر</button>
    </form>
    <form method="POST" action="{{ route('holidays.fetch-timeir') }}">
      @csrf
      <input type="hidden" name="year" value="{{ $year }}"><input type="hidden" name="month" value="{{ $month }}">
      <button class="btn btn-outline">⟳ دریافت {{ \App\Models\Payslip::monthName($month) }} {{ $year }} از time.ir</button>
    </form>
    <form method="POST" action="{{ route('holidays.import') }}" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:flex-end">
      @csrf
      <div><label>ایمپورت اکسل (ستون‌ها: تاریخ شمسی، عنوان)</label><input type="file" name="file" accept=".xlsx,.xls,.csv" required style="max-width:220px"></div>
      <button class="btn btn-primary">آپلود</button>
    </form>
  </div>
</div>

<div class="grid g2" style="grid-template-columns: 350px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت دستی روز تعطیل</div>
    <div class="card-b">
      <form method="POST" action="{{ route('holidays.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>تاریخ شمسی *</label><input name="jdate" placeholder="{{ $year }}/{{ str_pad($month,2,'0',STR_PAD_LEFT) }}/01" required></div>
          <div><label>عنوان *</label><input name="title" placeholder="مثلاً: عید سعید فطر" required></div>
          <button class="btn btn-primary">ثبت</button>
        </div>
      </form>
      <form method="POST" action="{{ route('holidays.rebuild-official') }}" style="margin-top:12px" onsubmit="return confirm('تعطیلات سال {{ $year }} از تقویم رسمی مصوب بازسازی شود؟ ردیف‌های محاسباتی/نادرست قبلی این سال حذف و تاریخ‌های دقیق جایگزین می‌شوند (ثبت‌های دستی شما حفظ می‌شوند).')">
        @csrf
        <input type="hidden" name="year" value="{{ $year }}">
        <button class="btn btn-gold" style="width:100%">📅 بازسازی دقیق تعطیلات {{ $year }} از تقویم رسمی</button>
        <div style="font-size:11px;color:var(--muted);margin-top:4px">تاریخ‌های مصوب کشور (منبع: تقویم رسمی) — دقیق‌تر از محاسبه قمری و time.ir</div>
      </form>
      <div style="margin-top:14px;padding:10px;background:#f8fafc;border-radius:6px;font-size:12px;color:var(--muted)">
        این ماه <strong>{{ $daysInMonth }}</strong> روز دارد. جمعه‌ها به صورت خودکار در موتور حقوق به عنوان تعطیل هفتگی (جمعه‌کاری) محاسبه می‌شوند و نیازی به ثبت ندارند.
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">تعطیلات {{ \App\Models\Payslip::monthName($month) }} {{ $year }}</div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th>تاریخ شمسی</th><th>روز هفته</th><th>عنوان</th><th>منبع</th><th></th></tr>
        @forelse($holidays as $h)
        <tr style="{{ !empty($h->virtual) ? 'background:#f0f9ff' : (!empty($h->is_friday) ? 'background:#fefce8' : '') }}">
          <td>{{ $h->jdate }}</td>
          <td>{{ \Morilog\Jalali\Jalalian::fromDateTime($h->date)->format('%A') }}</td>
          <td>{{ $h->title }}</td>
          <td>
            @if(!empty($h->virtual))
              <span class="badge b-blue">جمعه (خودکار)</span>
            @else
              <span class="badge {{ $h->source === 'time.ir' ? 'b-gold' : 'b-gray' }}">{{ $h->source }}</span>
            @endif
          </td>
          <td style="white-space:nowrap">
            @if(empty($h->virtual))
            <button type="button" class="btn btn-sm btn-gold" onclick="editHoliday({{ json_encode(['id'=>$h->id,'jdate'=>$h->jdate,'title'=>$h->title], JSON_HEX_APOS|JSON_HEX_QUOT) }})">✏ ویرایش</button>
            <form method="POST" action="{{ route('holidays.destroy', $h) }}" onsubmit="return confirm('حذف؟')" style="display:inline">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
            @else
            <span style="font-size:11px;color:var(--muted)">تعطیل هفتگی — خودکار در محاسبات لحاظ می‌شود</span>
            @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:26px">تعطیلی ثبت نشده — از دکمه «دریافت از time.ir» استفاده کنید</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>

{{-- مودال ویرایش تعطیلی --}}
<div id="holModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:999;align-items:center;justify-content:center" onclick="if(event.target===this)this.style.display='none'">
  <div style="background:#fff;border-radius:12px;padding:20px;max-width:400px;width:92%">
    <h3 style="color:var(--navy);margin-bottom:12px">✏ ویرایش تعطیلی</h3>
    <form method="POST" id="holForm">
      @csrf @method('PUT')
      <div class="frm">
        <div class="full"><label>تاریخ شمسی *</label><input name="jdate" id="hol_jdate" required style="direction:ltr;text-align:center"></div>
        <div class="full"><label>عنوان *</label><input name="title" id="hol_title" required></div>
      </div>
      <div style="display:flex;gap:8px;margin-top:12px">
        <button class="btn btn-gold" style="flex:1">💾 ذخیره (با ثبت تاریخچه)</button>
        <button type="button" class="btn btn-outline" onclick="document.getElementById('holModal').style.display='none'">انصراف</button>
      </div>
    </form>
  </div>
</div>
<script>
function editHoliday(h) {
  document.getElementById('hol_jdate').value = h.jdate;
  document.getElementById('hol_title').value = h.title;
  document.getElementById('holForm').action = '{{ url("holidays") }}/' + h.id;
  document.getElementById('holModal').style.display = 'flex';
}
</script>
@endsection