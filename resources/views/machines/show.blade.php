@extends('layouts.app')
@section('title', 'صفحه دستگاه: ' . $machine->name)
@section('content')

<div class="card">
  <div class="card-h">مشخصات کلی
    <span>
      <form method="POST" action="{{ route('machines.copy', $machine) }}" style="display:inline">
        @csrf<button class="btn btn-sm btn-outline">کپی دستگاه</button>
      </form>
      <form method="POST" action="{{ route('machines.destroy', $machine) }}" style="display:inline" onsubmit="return confirm('حذف کامل دستگاه؟')">
        @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف دستگاه</button>
      </form>
    </span>
  </div>
  <div class="card-b">
    <form method="POST" action="{{ route('machines.update', $machine) }}">
      @csrf @method('PUT')
      <div class="frm" style="grid-template-columns:repeat(5,1fr)">
        <div><label>نام دستگاه *</label><input name="name" value="{{ $machine->name }}" required></div>
        <div><label>کد</label><input name="code" value="{{ $machine->code }}"></div>
        <div><label>دسته‌بندی</label><input name="category" value="{{ $machine->category }}"></div>
        <div><label>محل استقرار</label><input name="location" value="{{ $machine->location }}"></div>
        <div><label>وضعیت</label>
          <select name="status">
            <option value="active" @selected($machine->status=='active')>فعال</option>
            <option value="repairing" @selected($machine->status=='repairing')>در حال تعمیر</option>
            <option value="inactive" @selected($machine->status=='inactive')>غیرفعال</option>
          </select>
        </div>
        <div class="full"><label>توضیحات</label><textarea name="description" rows="2">{{ $machine->description }}</textarea></div>
      </div>
      <button class="btn btn-primary btn-sm" style="margin-top:10px">ذخیره تغییرات</button>
    </form>
  </div>
</div>

{{-- ============ مشخصات فنی داینامیک ============ --}}
<div class="card">
  <div class="card-h">مشخصات فنی (گروه‌ها و فیلدهای دلخواه)
    <form method="POST" action="{{ route('machines.groups.store', $machine) }}" style="display:inline-flex;gap:8px">
      @csrf
      <input name="title" placeholder="عنوان گروه جدید — مثلاً: خورشیدی، بلبرینگ" style="width:260px" required>
      <button class="btn btn-sm btn-gold">+ افزودن گروه</button>
    </form>
  </div>
  <div class="card-b">
    @forelse($machine->groups as $group)
    <div style="border:1px solid var(--border);border-radius:8px;margin-bottom:14px;overflow:hidden">
      <div style="background:#f8fafc;padding:10px 14px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--border)">
        <form method="POST" action="{{ route('machines.groups.update', $group) }}" style="display:inline-flex;gap:8px;align-items:center">
          @csrf @method('PUT')
          <strong style="color:var(--navy)">🔧</strong>
          <input name="title" value="{{ $group->title }}" style="width:220px;font-weight:700">
          <button class="btn btn-sm btn-outline">ذخیره عنوان</button>
        </form>
        <form method="POST" action="{{ route('machines.groups.destroy', $group) }}" onsubmit="return confirm('حذف گروه «{{ $group->title }}» و همه فیلدهایش؟')">
          @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف گروه</button>
        </form>
      </div>
      <table>
        <tr><th style="width:30%">عنوان فیلد</th><th style="width:30%">مقدار</th><th style="width:15%">واحد</th><th>عملیات</th></tr>
        @foreach($group->attributes_ as $attr)
        <tr>
          <form method="POST" action="{{ route('machines.attributes.update', $attr) }}">
            @csrf @method('PUT')
            <td><input name="title" value="{{ $attr->title }}"></td>
            <td><input name="value" value="{{ $attr->value }}"></td>
            <td><input name="unit" value="{{ $attr->unit }}"></td>
            <td style="white-space:nowrap">
              <button class="btn btn-sm btn-outline">ذخیره</button>
          </form>
              <form method="POST" action="{{ route('machines.attributes.destroy', $attr) }}" style="display:inline" onsubmit="return confirm('حذف فیلد؟')">
                @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
              </form>
            </td>
        </tr>
        @endforeach
        <tr style="background:#fafbfd">
          <form method="POST" action="{{ route('machines.attributes.store', $group) }}">
            @csrf
            <td><input name="title" placeholder="فیلد جدید — مثلاً: تعداد دندانه" required></td>
            <td><input name="value" placeholder="مقدار — مثلاً: 42"></td>
            <td><input name="unit" placeholder="عدد / mm"></td>
            <td><button class="btn btn-sm btn-primary">+ افزودن فیلد</button></td>
          </form>
        </tr>
      </table>
    </div>
    @empty
    <div style="text-align:center;color:var(--muted);padding:20px">
      هنوز گروه مشخصاتی ثبت نشده.<br>
      <span style="font-size:12px">مثال: گروه «خورشیدی» با فیلدهای تعداد دندانه، قطر، اندازه زنجیر، ارتفاع نافی، عرض نافی، قطر داخلی، قطر خار، گوشت نافی — یا گروه «بلبرینگ» با قطر خارجی، قطر داخلی، ارتفاع، شماره و نوع بلبرینگ</span>
    </div>
    @endforelse
  </div>
</div>

{{-- ============ سرویس دوره‌ای برنامه‌ریزی‌شده (PM) ============ --}}
<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">🔧 سرویس دوره‌ای جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('machines.services.store', $machine) }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>شرح سرویس *</label><input name="title" required placeholder="تعویض روغن / سرویس فیلتر هوا / گریس‌کاری"></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>هر چند روز؟ *</label><input name="interval_days" type="number" min="1" max="3650" required placeholder="90"></div>
            <div style="flex:1"><label>آخرین انجام (شمسی — خالی = امروز)</label><input name="last_done_jdate" placeholder="{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}"></div>
          </div>
          <div><label>توضیحات</label><textarea name="notes" rows="2"></textarea></div>
          <button class="btn btn-gold">ثبت برنامه سرویس</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">برنامه سرویس‌های دوره‌ای ({{ $machine->services->count() }})</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>سرویس</th><th>بازه</th><th>آخرین انجام</th><th>سررسید بعدی</th><th>وضعیت</th><th></th></tr>
        @forelse($machine->services as $svc)
        @php $d = $svc->daysToDue(); @endphp
        <tr @if($d !== null && $d <= 0) style="background:#fff5f5" @endif>
          <td><strong>{{ $svc->title }}</strong>@if($svc->notes)<div style="font-size:11px;color:var(--muted)">{{ $svc->notes }}</div>@endif</td>
          <td>هر {{ $svc->interval_days }} روز</td>
          <td>{{ $svc->last_done_jdate ?: '—' }}</td>
          <td>{{ $svc->next_due_jdate ?: '—' }}</td>
          <td>
            @if(!$svc->active)<span class="badge b-gray">غیرفعال</span>
            @elseif($d !== null && $d < 0)<span class="badge b-red">{{ abs($d) }} روز گذشته!</span>
            @elseif($d === 0)<span class="badge b-red">امروز</span>
            @elseif($d !== null && $d <= 7)<span class="badge b-gold">{{ $d }} روز مانده</span>
            @else<span class="badge b-green">{{ $d }} روز مانده</span>@endif
          </td>
          <td style="white-space:nowrap">
            <form method="POST" action="{{ route('machines.services.done', $svc) }}" style="display:inline">@csrf
              <button class="btn btn-sm btn-gold" title="ثبت انجام امروز">✔ انجام شد</button>
            </form>
            <form method="POST" action="{{ route('machines.services.destroy', $svc) }}" style="display:inline" onsubmit="return confirm('حذف برنامه سرویس؟')">@csrf @method('DELETE')
              <button class="btn btn-sm btn-danger">🗑</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:20px">برنامه سرویسی تعریف نشده — از فرم کنار اضافه کنید.</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>

{{-- ============ تعمیرات ============ --}}
<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت تعمیر جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('machines.repairs.store', $machine) }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>تاریخ (شمسی) *</label><input name="jdate" placeholder="{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}" required></div>
          <div><label>عنوان تعمیر *</label><input name="title" placeholder="مثلاً: تعویض بلبرینگ خشک‌کن ۲" required></div>
          <div><label>شرح کامل</label><textarea name="description" rows="3" placeholder="جزئیات دقیق کار انجام شده..."></textarea></div>
          <div><label>تعمیرکار (پرسنل فنی)</label>
            <select name="technician_id"><option value="">— انتخاب —</option>
              @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
            </select>
          </div>
          <div><label>ثبت‌کننده برگه کاغذی</label><input name="reported_by"></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>هزینه (ریال)</label><input name="cost" type="number" value="0"></div>
            <div style="flex:1"><label>توقف دستگاه (دقیقه)</label><input name="downtime_minutes" type="number" value="0"></div>
          </div>
          <div><label>کیفیت کار (مبنای پاداش)</label>
            <select name="quality_rating"><option value="">— ارزیابی نشده —</option>
              <option value="excellent">عالی</option><option value="good">خوب</option>
              <option value="average">متوسط</option><option value="poor">ضعیف</option>
            </select>
          </div>
          <button class="btn btn-gold">ثبت تعمیر</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">سوابق تعمیرات ({{ $machine->repairs->count() }})</div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th>تاریخ</th><th>عنوان</th><th>تعمیرکار</th><th>هزینه</th><th>توقف</th><th>کیفیت</th><th>قطعات مصرفی</th><th></th></tr>
        @forelse($machine->repairs as $rep)
        <tr>
          <td>{{ $rep->jdate }}</td>
          <td><strong>{{ $rep->title }}</strong>@if($rep->description)<br><span style="font-size:11.5px;color:var(--muted)">{{ Str::limit($rep->description, 80) }}</span>@endif</td>
          <td>{{ $rep->technician->full_name ?? $rep->reported_by ?? '—' }}</td>
          <td class="money">{{ number_format($rep->cost) }}</td>
          <td>{{ $rep->downtime_minutes ? round($rep->downtime_minutes/60,1) . ' س' : '—' }}</td>
          <td>
            @if($rep->quality_rating)
              <span class="badge {{ in_array($rep->quality_rating,['excellent','good'])?'b-green':($rep->quality_rating=='average'?'b-gold':'b-red') }}">{{ \App\Models\MachineRepair::ratingLabel($rep->quality_rating) }}</span>
            @else — @endif
          </td>
          <td style="font-size:11.5px">
            @forelse($rep->stockTransactions as $tx)
              <div>• {{ $tx->item->name ?? '' }} ({{ $tx->quantity }} {{ $tx->item->unit ?? '' }})</div>
            @empty <span style="color:var(--muted)">—</span>
            @endforelse
          </td>
          <td>
            <form method="POST" action="{{ route('machines.repairs.destroy', $rep) }}" onsubmit="return confirm('حذف سابقه تعمیر؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px">تعمیری ثبت نشده است</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>

<div style="padding:10px;background:#f8fafc;border-radius:6px;font-size:12.5px;color:var(--muted)">
  💡 برای ثبت «قطعه مصرفی از انبار برای این تعمیر»، به صفحه همان کالا در <a href="{{ route('warehouse.index') }}">انبار</a> بروید و تراکنش «مصرف» را با انتخاب این دستگاه و این تعمیر ثبت کنید — شامل نام بردارنده قطعه و سرنوشت قطعه داغی.
</div>
@endsection
