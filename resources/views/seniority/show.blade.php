@extends('layouts.app')
@section('title', 'سوابق بیمه — ' . $person->full_name)
@section('content')

<div class="grid g2" style="grid-template-columns: 400px 1fr">
  {{-- خلاصه محاسبه + آپلود --}}
  <div style="display:grid;gap:14px;align-self:flex-start">
    <div class="card" style="margin:0;border-top:3px solid var(--accent)">
      <div class="card-h">💼 محاسبه حق سنوات — {{ $person->full_name }}
        <a class="btn btn-sm btn-outline" href="{{ route('seniority.index') }}">← فهرست</a>
      </div>
      <div class="card-b">
        @php($b = $calc['breakdown'])
        <table>
          <tr><td style="color:var(--muted)">روزهای لحاظ‌شده در سنوات</td><td><strong>{{ number_format($calc['counted_days']) }} روز</strong></td></tr>
          <tr><td style="color:var(--muted)">معادل</td><td><span class="badge b-blue">{{ $b['years'] }} سال و {{ $b['months'] }} ماه و {{ $b['days'] }} روز</span></td></tr>
          <tr><td style="color:var(--muted)">کل روزهای بیمه (با سربازی)</td><td>{{ number_format($calc['all_days']) }} روز</td></tr>
          <tr><td style="color:var(--muted)">مزد روزانه مبنا</td><td class="money">{{ number_format($calc['daily_wage']) }} ریال</td></tr>
          <tr><td style="color:var(--muted)">حق سنوات هر سال کامل (۳۰ روز مزد)</td><td class="money">{{ number_format($calc['per_year']) }} ریال</td></tr>
          <tr><td style="color:var(--muted);font-weight:700">ذخیره سنوات کل</td><td class="money" style="font-size:16px;font-weight:800;color:#15803d">{{ number_format($calc['amount']) }} ریال</td></tr>
        </table>
        <div style="margin-top:8px;font-size:11px;color:var(--muted);background:#f8fafc;border-radius:6px;padding:8px">
          فرمول (ماده ۲۴ قانون کار): ({{ number_format($calc['counted_days']) }} ÷ ۳۶۵) × ۳۰ × {{ number_format($calc['daily_wage']) }} = {{ number_format($calc['amount']) }} ریال
        </div>
      </div>
    </div>

    <div class="card" style="margin:0">
      <div class="card-h">📄 آپلود گزارش سوابق تامین اجتماعی (PDF)</div>
      <div class="card-b">
        <form method="POST" action="{{ route('seniority.upload', $person) }}" enctype="multipart/form-data">
          @csrf
          <div style="display:grid;gap:10px">
            <div><label>فایل «گزارش کلیه سوابق» رسمی سامانه تامین اجتماعی *</label>
              <input type="file" name="file" accept=".pdf" required></div>
            <button class="btn btn-gold">📥 ایمپورت سوابق از PDF</button>
            <div style="font-size:11.5px;color:var(--muted);line-height:2">
              • کارکرد ۱۲ ماه هر سال به تفکیک استخراج و ثبت می‌شود.<br>
              • سطرهای مربوط به کارگاه «<strong>{{ $workshopName }}</strong>» خودکار تیک «لحاظ در سنوات» می‌خورند.<br>
              • سوابق سربازی/جبهه خودکار از محاسبه خارج می‌شوند.<br>
              • آپلود مجدد همان فایل، سطرها را به‌روزرسانی می‌کند (تکراری نمی‌سازد).
            </div>
          </div>
        </form>
      </div>
    </div>

    <div class="card" style="margin:0">
      <div class="card-h">✏ اصلاحیه دستی (اختیاری)</div>
      <div class="card-b">
        <form method="POST" action="{{ route('seniority.adjust', $person) }}">
          @csrf
          <div style="display:grid;gap:10px">
            <div><label>روزهای اصلاحی (+ افزودن / − کسر)</label>
              <input type="number" name="seniority_adjust_days" value="{{ $person->seniority_adjust_days }}"></div>
            <div><label>یادداشت (دلیل اصلاح)</label>
              <textarea name="seniority_notes" rows="2">{{ $person->seniority_notes }}</textarea></div>
            <button class="btn btn-primary">ذخیره اصلاحیه</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  {{-- جدول سوابق --}}
  <div style="display:grid;gap:14px;align-self:flex-start">
    <div class="card" style="margin:0">
      <div class="card-h">📋 سوابق بیمه ثبت‌شده ({{ $histories->count() }} سطر)</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table style="font-size:12px">
          <tr>
            <th>سال</th><th>نوع سابقه</th><th>کارگاه</th>
            @foreach($months as $m => $name)<th style="padding:6px 4px;font-size:10.5px">{{ mb_substr($name, 0, 3) }}</th>@endforeach
            <th>جمع</th><th>لحاظ در سنوات</th><th></th>
          </tr>
          @forelse($histories as $h)
          <tr style="{{ !$h->counted ? 'opacity:.55' : '' }}">
            <td><strong>{{ $h->jyear }}</strong>@if(str_contains($h->source, 'review'))<span style="color:#b45309;font-size:10px" title="چینش ماه‌ها نیاز به بازبینی دارد"> ⚠</span>@endif</td>
            <td style="font-size:11px">{{ $h->record_type }}</td>
            <td style="font-size:11px">{{ $h->workshop_name ?? '—' }}@if($h->workshop_code)<div style="color:var(--muted);font-size:10px;direction:ltr;text-align:right">{{ $h->workshop_code }}</div>@endif</td>
            @foreach($h->monthDays() as $d)
              <td style="padding:6px 4px;text-align:center;{{ $d > 0 ? 'font-weight:700' : 'color:#cbd5e1' }}">{{ $d }}</td>
            @endforeach
            <td><strong>{{ $h->total_days }}</strong></td>
            <td>
              <form method="POST" action="{{ route('seniority.toggle', $h) }}" style="display:inline">
                @csrf
                <button class="btn btn-sm {{ $h->counted ? 'btn-primary' : 'btn-outline' }}" style="padding:4px 8px;font-size:10.5px">
                  {{ $h->counted ? '✓ بله' : '✗ خیر' }}
                </button>
              </form>
            </td>
            <td style="white-space:nowrap">
              <button class="btn btn-sm btn-outline" style="padding:4px 8px" onclick="editRow({{ $h->id }}, {{ json_encode(array_merge([$h->jyear, $h->record_type, $h->branch_name, $h->workshop_code, $h->workshop_name], array_values($h->monthDays()), [$h->counted ? 1 : 0]), JSON_HEX_APOS|JSON_HEX_QUOT) }})">✏</button>
              <form method="POST" action="{{ route('seniority.row.destroy', $h) }}" style="display:inline" onsubmit="return confirm('حذف سطر سال {{ $h->jyear }}؟')">
                @csrf @method('DELETE')<button class="btn btn-sm btn-danger" style="padding:4px 8px">🗑️</button>
              </form>
            </td>
          </tr>
          @empty
          <tr><td colspan="18" style="text-align:center;color:var(--muted);padding:26px">سابقه‌ای ثبت نشده — فایل PDF گزارش سوابق را آپلود کنید یا دستی اضافه کنید.</td></tr>
          @endforelse
        </table>
      </div>
    </div>

    {{-- افزودن دستی --}}
    <div class="card" style="margin:0">
      <div class="card-h">➕ افزودن سطر سابقه دستی</div>
      <div class="card-b">
        <form method="POST" action="{{ route('seniority.row.store', $person) }}">
          @csrf
          <div style="display:grid;grid-template-columns:100px 1fr 1fr 1fr;gap:8px">
            <div><label>سال *</label><input type="number" name="jyear" value="{{ \Morilog\Jalali\Jalalian::now()->getYear() }}" required></div>
            <div><label>نوع سابقه</label>
              <select name="record_type">
                <option value="لیست">لیست (کارکرد عادی)</option>
                <option value="ناشی از بازرسی">ناشی از بازرسی</option>
                <option value="سوابق مدت سربازی/جبهه">سوابق مدت سربازی/جبهه</option>
                <option value="سایر">سایر</option>
              </select>
            </div>
            <div><label>نام کارگاه</label><input name="workshop_name" value="{{ $workshopName }}"></div>
            <div><label>شماره کارگاه</label><input name="workshop_code"></div>
          </div>
          <label style="margin-top:10px">کارکرد ماه‌ها (روز)</label>
          <div style="display:grid;grid-template-columns:repeat(12,1fr);gap:4px">
            @foreach($months as $m => $name)
              <div><div style="font-size:10px;color:var(--muted);text-align:center">{{ mb_substr($name, 0, 3) }}</div>
              <input type="number" name="m{{ $m }}" value="0" min="0" max="31" style="padding:6px 4px;text-align:center;font-size:12px"></div>
            @endforeach
          </div>
          <label style="display:flex;gap:6px;align-items:center;font-weight:400;margin-top:10px">
            <input type="checkbox" name="counted" value="1" checked style="width:18px;height:18px"> در محاسبه سنوات لحاظ شود
          </label>
          <button class="btn btn-gold" style="margin-top:10px">ثبت سطر</button>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- مودال ویرایش --}}
<div id="editModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:50;align-items:center;justify-content:center;overflow:auto">
  <div class="card" style="width:680px;max-width:94vw;margin:20px auto">
    <div class="card-h">ویرایش سطر سابقه <button class="btn btn-sm btn-outline" onclick="document.getElementById('editModal').style.display='none'">✕</button></div>
    <div class="card-b">
      <form method="POST" id="editForm">
        @csrf @method('PUT')
        <div style="display:grid;grid-template-columns:100px 1fr 1fr 1fr;gap:8px">
          <div><label>سال *</label><input type="number" name="jyear" id="e_year" required></div>
          <div><label>نوع سابقه</label>
            <select name="record_type" id="e_type">
              <option value="لیست">لیست (کارکرد عادی)</option>
              <option value="ناشی از بازرسی">ناشی از بازرسی</option>
              <option value="سوابق مدت سربازی/جبهه">سوابق مدت سربازی/جبهه</option>
              <option value="سایر">سایر</option>
            </select>
          </div>
          <div><label>نام کارگاه</label><input name="workshop_name" id="e_wname"></div>
          <div><label>شماره کارگاه</label><input name="workshop_code" id="e_wcode"></div>
        </div>
        <input type="hidden" name="branch_name" id="e_branch">
        <label style="margin-top:10px">کارکرد ماه‌ها (روز)</label>
        <div style="display:grid;grid-template-columns:repeat(12,1fr);gap:4px">
          @foreach($months as $m => $name)
            <div><div style="font-size:10px;color:var(--muted);text-align:center">{{ mb_substr($name, 0, 3) }}</div>
            <input type="number" name="m{{ $m }}" id="e_m{{ $m }}" min="0" max="31" style="padding:6px 4px;text-align:center;font-size:12px"></div>
          @endforeach
        </div>
        <label style="display:flex;gap:6px;align-items:center;font-weight:400;margin-top:10px">
          <input type="checkbox" name="counted" value="1" id="e_counted" style="width:18px;height:18px"> در محاسبه سنوات لحاظ شود
        </label>
        <button class="btn btn-gold" style="margin-top:10px">ذخیره تغییرات</button>
      </form>
    </div>
  </div>
</div>

<script>
function editRow(id, d) {
  document.getElementById('editForm').action = '{{ url("seniority/row") }}/' + id;
  document.getElementById('e_year').value = d[0];
  document.getElementById('e_type').value = d[1];
  document.getElementById('e_branch').value = d[2] || '';
  document.getElementById('e_wcode').value = d[3] || '';
  document.getElementById('e_wname').value = d[4] || '';
  for (let m = 1; m <= 12; m++) document.getElementById('e_m' + m).value = d[4 + m] || 0;
  document.getElementById('e_counted').checked = !!d[17];
  document.getElementById('editModal').style.display = 'flex';
}
</script>
@endsection
