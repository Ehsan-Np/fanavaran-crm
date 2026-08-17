@extends('layouts.app')
@section('title', 'رزومه — ' . $application->full_name)
@section('content')

<div class="grid g2" style="grid-template-columns: 1fr 380px">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">📄 رزومه {{ $application->full_name }} — {{ $application->position->title ?? '' }}
      <a class="btn btn-sm btn-outline" href="{{ route('recruitment.applications') }}">← بانک رزومه‌ها</a>
    </div>
    <div class="card-b">
      <table>
        <tr><td style="width:200px;color:var(--muted)">نام و نام خانوادگی</td><td><strong>{{ $application->full_name }}</strong></td></tr>
        <tr><td style="color:var(--muted)">موبایل</td><td style="direction:ltr;text-align:right">{{ $application->phone ?? '—' }}</td></tr>
        <tr><td style="color:var(--muted)">کد ملی</td><td>{{ $application->national_code ?? '—' }}</td></tr>
        <tr><td style="color:var(--muted)">شهر</td><td>{{ $application->city ?? '—' }}</td></tr>
        <tr><td style="color:var(--muted)">تاریخ ثبت</td><td>{{ \Morilog\Jalali\Jalalian::fromCarbon($application->created_at)->format('Y/m/d H:i') }}</td></tr>
        <tr><td style="color:var(--muted)">منبع</td><td>{{ $application->source === 'public' ? 'فرم عمومی سایت' : 'ثبت داخلی پنل' }}</td></tr>
        @if($application->invited_at)
        <tr><td style="color:var(--muted)">آخرین دعوت به همکاری</td><td>{{ \Morilog\Jalali\Jalalian::fromCarbon($application->invited_at)->format('Y/m/d H:i') }}</td></tr>
        @endif
      </table>

      <h3 style="margin:18px 0 8px;font-size:14px;color:var(--navy)">پاسخ‌های فرم</h3>
      <table>
        @forelse($application->answers ?? [] as $key => $ans)
        <tr>
          <td style="width:250px;color:var(--muted)">{{ $ans['label'] ?? $key }}</td>
          <td>
            @if(($ans['type'] ?? '') === 'file' && $ans['value'])
              <a class="btn btn-sm btn-outline" href="{{ route('recruitment.applications.file', [$application, $key]) }}">⬇ دانلود فایل</a>
            @elseif(($ans['type'] ?? '') === 'rating' && $ans['value'])
              {{ str_repeat('⭐', (int)$ans['value']) }}
            @elseif(is_array($ans['value'] ?? null))
              {{ implode('، ', $ans['value']) ?: '—' }}
            @else
              {{ $ans['value'] !== null && $ans['value'] !== '' ? $ans['value'] : '—' }}
            @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="2" style="color:var(--muted)">فرم بدون فیلد تکمیلی</td></tr>
        @endforelse
      </table>
    </div>
  </div>

  <div style="display:grid;gap:14px;align-self:flex-start">
    <div class="card" style="margin:0">
      <div class="card-h">⚙ وضعیت و ارزیابی</div>
      <div class="card-b">
        <form method="POST" action="{{ route('recruitment.applications.update', $application) }}">
          @csrf @method('PUT')
          <div style="display:grid;gap:10px">
            <div><label>وضعیت</label>
              <select name="status">
                @foreach($statuses as $k => $v)<option value="{{ $k }}" @selected($application->status==$k)>{{ $v }}</option>@endforeach
              </select>
            </div>
            <div><label>امتیاز (۱ تا ۵)</label>
              <select name="rating">
                <option value="">بدون امتیاز</option>
                @for($i=1;$i<=5;$i++)<option value="{{ $i }}" @selected($application->rating==$i)>{{ str_repeat('⭐', $i) }}</option>@endfor
              </select>
            </div>
            <div><label>یادداشت داخلی</label><textarea name="admin_notes" rows="3">{{ $application->admin_notes }}</textarea></div>
            <button class="btn btn-gold">ذخیره</button>
          </div>
        </form>
      </div>
    </div>

    @if($application->phone)
    <div class="card" style="margin:0">
      <div class="card-h">📨 دعوت به همکاری</div>
      <div class="card-b">
        <form method="POST" action="{{ route('recruitment.invite') }}">
          @csrf
          <input type="hidden" name="ids[]" value="{{ $application->id }}">
          <textarea name="message" rows="4" required>{{ optional(\App\Models\MessageTemplate::where('key','job_invite')->first())->body ?? '' }}</textarea>
          <button class="btn btn-primary" style="margin-top:8px">ارسال پیامک دعوت</button>
        </form>
      </div>
    </div>
    @endif
  </div>
</div>
@endsection
