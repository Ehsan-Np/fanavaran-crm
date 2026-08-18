@extends('layouts.app')
@section('title', 'الگوهای شیفت کاری')
@section('content')

<div class="grid g2">
  <div class="card">
    <div class="card-h">تعریف الگوی شیفت جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('shifts.store') }}">
        @csrf
        <div class="frm" style="grid-template-columns:1fr 1fr">
          <div><label>نام الگو *</label><input name="name" placeholder="مثلاً: شیفت ۱۲ ساعته تولید" required></div>
          <div><label>کد یکتا *</label><input name="code" placeholder="PROD-12H" required></div>
          <div class="full"><label>نوع شیفت *</label>
            <select name="type" id="shiftType" onchange="toggleCfg()">
              <option value="fixed">ثابت (اداری)</option>
              <option value="cycle_12_24">۱۲ ساعت کار / ۲۴ ساعت استراحت</option>
              <option value="cycle_48_48">۴۸ ساعت کار / ۴۸ ساعت استراحت (تعویض ساعت ۱۶)</option>
              <option value="offshore_20_10">اقماری — ۲۰ روز کار / ۱۰ روز مرخصی</option>
              <option value="rotating_8h">گردشی ۸ ساعته (هفته صبح/عصر/شب)</option>
              <option value="custom">سفارشی</option>
            </select>
          </div>
          <div class="cfg cfg-fixed cfg-offshore_20_10 cfg-custom"><label>ساعت شروع</label><input name="config[start]" placeholder="07:00"></div>
          <div class="cfg cfg-fixed cfg-offshore_20_10 cfg-custom"><label>ساعت پایان</label><input name="config[end]" placeholder="19:00"></div>
          <div class="cfg cfg-cycle_12_24"><label>شروع شیفت روز</label><input name="config[day_start]" placeholder="07:00"></div>
          <div class="cfg cfg-cycle_12_24"><label>پایان شیفت روز</label><input name="config[day_end]" placeholder="19:00"></div>
          <div class="cfg cfg-cycle_12_24"><label>شروع شیفت شب</label><input name="config[night_start]" placeholder="19:00"></div>
          <div class="cfg cfg-cycle_12_24"><label>پایان شیفت شب</label><input name="config[night_end]" placeholder="07:00"></div>
          <div class="cfg cfg-cycle_12_24"><label>تیم شب‌کار؟</label>
            <select name="config[night_team]"><option value="0">خیر — روزکار</option><option value="1">بله — شب‌کار (۱۹ تا ۷)</option></select>
          </div>
          <div class="cfg cfg-cycle_48_48"><label>ساعت تعویض شیفت</label><input name="config[switch_time]" value="16:00"></div>
          <div class="cfg cfg-rotating_8h"><label>آفست هفته (۰=صبح، ۱=عصر، ۲=شب)</label><input name="config[week_offset]" type="number" min="0" max="2" value="0"></div>
          <div class="full"><label>تاریخ مبنا چرخه (میلادی Y-m-d — برای محاسبه چرخش)</label><input name="config[anchor_date]" placeholder="2026-07-23"></div>
          <div class="full"><label>توضیحات</label><textarea name="description" rows="2"></textarea></div>
        </div>
        <button class="btn btn-gold" style="margin-top:12px">ایجاد الگو</button>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">الگوهای تعریف‌شده</div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th>نام</th><th>نوع</th><th>پیکربندی</th><th>تخصیص</th><th>وضعیت</th><th></th></tr>
        @forelse($patterns as $pt)
        <tr>
          <td><strong>{{ $pt->name }}</strong><br><span style="color:var(--muted);font-size:11px">{{ $pt->code }}</span></td>
          <td>{{ \App\Models\ShiftPattern::typeLabel($pt->type) }}</td>
          <td style="font-size:11.5px;direction:ltr;text-align:left">{{ collect($pt->config)->map(fn($v,$k)=>"$k: $v")->implode(' | ') ?: '—' }}</td>
          <td>{{ $pt->assignments_count }} نفر</td>
          <td><span class="badge {{ $pt->active ? 'b-green' : 'b-gray' }}">{{ $pt->active ? 'فعال' : 'غیرفعال' }}</span></td>
          <td style="white-space:nowrap">
            <button type="button" class="btn btn-sm btn-primary" onclick="var m=document.getElementById('edit{{ $pt->id }}');m.style.display=m.style.display==='none'?'':'none'">✏ ویرایش</button>
            <form method="POST" action="{{ route('shifts.destroy', $pt) }}" onsubmit="return confirm('حذف الگو؟')" style="display:inline">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        {{-- ═══ فرم ویرایش کامل الگو (همه فیلدها + پیکربندی) ═══ --}}
        <tr id="edit{{ $pt->id }}" style="display:none;background:#fffbeb">
          <td colspan="6" style="padding:12px">
            <form method="POST" action="{{ route('shifts.update', $pt) }}">
              @csrf @method('PUT')
              <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:8px;font-size:12px">
                <div><label>نام الگو *</label><input name="name" value="{{ $pt->name }}" required></div>
                <div><label>کد یکتا *</label><input name="code" value="{{ $pt->code }}" required></div>
                <div><label>نوع شیفت *</label>
                  <select name="type">
                    @foreach(['fixed'=>'ثابت (اداری)','cycle_12_24'=>'۱۲ کار / ۲۴ استراحت','cycle_48_48'=>'۴۸ کار / ۴۸ استراحت','offshore_20_10'=>'اقماری ۲۰/۱۰','rotating_8h'=>'گردشی ۸ ساعته','custom'=>'سفارشی'] as $tv=>$tl)
                      <option value="{{ $tv }}" @selected($pt->type===$tv)>{{ $tl }}</option>
                    @endforeach
                  </select>
                </div>
                <div><label>وضعیت</label>
                  <select name="active"><option value="1" @selected($pt->active)>فعال</option><option value="0" @selected(!$pt->active)>غیرفعال</option></select>
                </div>
                @php($cfg = $pt->config ?? [])
                <div><label>ساعت شروع</label><input name="config[start]" value="{{ $cfg['start'] ?? '' }}" placeholder="07:00" style="direction:ltr;text-align:center"></div>
                <div><label>ساعت پایان</label><input name="config[end]" value="{{ $cfg['end'] ?? '' }}" placeholder="19:00" style="direction:ltr;text-align:center"></div>
                <div><label>شروع شیفت روز</label><input name="config[day_start]" value="{{ $cfg['day_start'] ?? '' }}" placeholder="07:00" style="direction:ltr;text-align:center"></div>
                <div><label>پایان شیفت روز</label><input name="config[day_end]" value="{{ $cfg['day_end'] ?? '' }}" placeholder="19:00" style="direction:ltr;text-align:center"></div>
                <div><label>شروع شیفت شب</label><input name="config[night_start]" value="{{ $cfg['night_start'] ?? '' }}" placeholder="19:00" style="direction:ltr;text-align:center"></div>
                <div><label>پایان شیفت شب</label><input name="config[night_end]" value="{{ $cfg['night_end'] ?? '' }}" placeholder="07:00" style="direction:ltr;text-align:center"></div>
                <div><label>تیم شب‌کار؟</label>
                  <select name="config[night_team]"><option value="0" @selected(($cfg['night_team'] ?? '0')=='0')>خیر — روزکار</option><option value="1" @selected(($cfg['night_team'] ?? '')=='1')>بله — شب‌کار</option></select>
                </div>
                <div><label>ساعت تعویض (۴۸/۴۸)</label><input name="config[switch_time]" value="{{ $cfg['switch_time'] ?? '' }}" placeholder="16:00" style="direction:ltr;text-align:center"></div>
                <div><label>آفست هفته (گردشی)</label><input name="config[week_offset]" type="number" min="0" max="2" value="{{ $cfg['week_offset'] ?? '' }}"></div>
                <div><label>تاریخ مبنا چرخه</label><input name="config[anchor_date]" value="{{ $cfg['anchor_date'] ?? '' }}" placeholder="2026-07-23" style="direction:ltr;text-align:center"></div>
                <div style="grid-column:1/-1"><label>توضیحات</label><input name="description" value="{{ $pt->description }}"></div>
              </div>
              <div style="margin-top:8px;display:flex;gap:8px;align-items:center">
                <button class="btn btn-sm btn-gold">💾 ذخیره تغییرات الگو</button>
                <span style="font-size:11px;color:var(--muted)">⚠ تغییر ساعت‌ها/چرخه روی محاسبه شیفت ماه‌های بعدی اثر می‌گذارد؛ برای ماه جاری «جدول شیفت‌بندی» را دوباره بسازید.</span>
              </div>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:26px">الگویی تعریف نشده است</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>

<script>
function toggleCfg() {
  const t = document.getElementById('shiftType').value;
  document.querySelectorAll('.cfg').forEach(el => {
    el.style.display = el.classList.contains('cfg-' + t) ? '' : 'none';
  });
}
toggleCfg();
</script>
@endsection
