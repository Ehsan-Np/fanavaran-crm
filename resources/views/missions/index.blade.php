@extends('layouts.app')
@section('title', 'ماموریت‌های کاری')
@section('content')

<div class="grid g3" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ $stats['active'] }}</div><div class="lbl">ماموریت فعال</div></div>
  <div class="stat"><div class="num">{{ $stats['pending'] }}</div><div class="lbl">در انتظار پذیرش مامور</div></div>
  <div class="stat"><div class="num" style="font-size:17px">{{ number_format($stats['month_cost']) }}</div><div class="lbl">هزینه ماموریت‌های این ماه (ریال)</div></div>
</div>

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">📤 صدور ماموریت جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('missions.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>عنوان ماموریت *</label><input name="title" placeholder="مثلاً: خرید قطعات از شیراز" required></div>
          <div><label>شرح هدف و فعالیت</label><textarea name="objective" rows="3" placeholder="فعالیت موردنظر که باید انجام شود..."></textarea></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>مامور *</label>
              <select name="personnel_id" required>
                @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
              </select>
            </div>
            <div style="flex:1"><label>صادرکننده (مدیر) *</label>
              <select name="assigned_by" required>
                @foreach($personnel as $p)<option value="{{ $p->id }}" @selected($p->national_code === '2295357098')>{{ $p->full_name }}</option>@endforeach
              </select>
            </div>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>مبدا</label><input name="origin" placeholder="بندرجاسک"></div>
            <div style="flex:1"><label>مقصد *</label><input name="destination" placeholder="شیراز" required></div>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>از تاریخ (شمسی) *</label><input name="start_jdate" placeholder="{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}" required></div>
            <div style="flex:1"><label>تا تاریخ (شمسی) *</label><input name="end_jdate" required></div>
            <div style="flex:1"><label>ساعت حضور</label><input name="start_time" placeholder="08:00" style="direction:ltr;text-align:center"></div>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>وسیله نقلیه</label>
              <select name="vehicle">
                <option value="">—</option>
                <option>خودرو شرکت</option><option>خودرو شخصی</option>
                <option>اتوبوس</option><option>قطار</option><option>هواپیما</option>
              </select>
            </div>
            <div style="flex:1"><label>پلاک خودرو</label><input name="vehicle_plate"></div>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>فوق‌العاده روزانه (ریال)</label><input name="daily_allowance" type="number" value="0"></div>
            <div style="flex:1"><label>علی‌الحساب/تنخواه (ریال)</label><input name="advance_amount" type="number" value="0"></div>
          </div>
          <label style="display:flex;gap:8px;align-items:center;margin:0;font-weight:400;cursor:pointer">
            <input type="checkbox" name="accommodation_provided" value="1" style="width:auto"> اسکان توسط شرکت تامین می‌شود
          </label>
          <button class="btn btn-gold">صدور ماموریت + اطلاع به مامور</button>
        </div>
      </form>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-b toolbar">
        <form method="GET" class="toolbar">
          <div><label>وضعیت</label>
            <select name="status"><option value="">همه</option>
              @foreach(['pending','accepted','in_progress','report_submitted','completed','declined','cancelled'] as $s)
                <option value="{{ $s }}" @selected(request('status')==$s)>{{ \App\Models\Mission::statusLabel($s) }}</option>
              @endforeach
            </select>
          </div>
          <div style="min-width:170px"><label>مامور</label>
            <select name="personnel_id"><option value="">همه</option>
              @foreach($personnel as $p)<option value="{{ $p->id }}" @selected(request('personnel_id')==$p->id)>{{ $p->full_name }}</option>@endforeach
            </select>
          </div>
          <button class="btn btn-primary">فیلتر</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-h">ماموریت‌ها ({{ $missions->total() }})</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>عنوان</th><th>مامور</th><th>مقصد</th><th>بازه</th><th>هزینه‌ها</th><th>وضعیت</th><th></th></tr>
          @forelse($missions as $m)
          <tr>
            <td><a href="{{ route('missions.show', $m) }}" style="color:var(--navy);font-weight:700">{{ Str::limit($m->title, 35) }}</a></td>
            <td>{{ $m->personnel->full_name ?? '' }}</td>
            <td>{{ $m->destination }}</td>
            <td style="font-size:12px">{{ $m->start_jdate }}<br>تا {{ $m->end_jdate }}</td>
            <td>{{ $m->expenses_count }} مورد</td>
            <td><span class="badge {{ in_array($m->status,['completed'])?'b-green':(in_array($m->status,['declined','cancelled'])?'b-red':($m->status=='pending'?'b-gold':'b-blue')) }}">{{ \App\Models\Mission::statusLabel($m->status) }}</span></td>
            <td><a class="btn btn-sm btn-outline" href="{{ route('missions.show', $m) }}">پرونده</a></td>
          </tr>
          @empty
          <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">ماموریتی ثبت نشده</td></tr>
          @endforelse
        </table>
      </div>
    </div>
    {{ $missions->links() }}
  </div>
</div>
@endsection
