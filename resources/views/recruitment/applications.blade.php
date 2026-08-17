@extends('layouts.app')
@section('title', 'بانک رزومه‌ها')
@section('content')

<div class="card">
  <div class="card-h">
    <form method="GET" style="display:inline-flex;gap:8px;flex-wrap:wrap">
      <input name="search" value="{{ request('search') }}" placeholder="نام، موبایل، شهر..." style="width:180px">
      <select name="position" style="width:180px">
        <option value="">همه موقعیت‌ها</option>
        @foreach($positions as $p)<option value="{{ $p->id }}" @selected(request('position')==$p->id)>{{ $p->title }}</option>@endforeach
      </select>
      <select name="status" style="width:140px">
        <option value="">همه وضعیت‌ها</option>
        @foreach($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status')==$k)>{{ $v }}</option>@endforeach
      </select>
      <button class="btn btn-sm btn-primary">فیلتر</button>
    </form>
    <span>{{ $applications->total() }} رزومه</span>
  </div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <form method="POST" action="{{ route('recruitment.invite') }}" id="inviteForm">
      @csrf
      <table>
        <tr><th style="width:30px"></th><th>نام و نام خانوادگی</th><th>موقعیت</th><th>موبایل</th><th>شهر</th><th>وضعیت</th><th>امتیاز</th><th>تاریخ ثبت</th><th>عملیات</th></tr>
        @forelse($applications as $a)
        <tr>
          <td><input type="checkbox" name="ids[]" value="{{ $a->id }}" style="width:auto" @disabled(!$a->phone)></td>
          <td><a href="{{ route('recruitment.applications.show', $a) }}" style="font-weight:700">{{ $a->full_name }}</a>
            @if($a->source === 'public')<span style="font-size:10px;background:#eff6ff;color:#1d4ed8;border-radius:4px;padding:1px 5px">فرم عمومی</span>@endif</td>
          <td>{{ $a->position->title ?? '—' }}</td>
          <td style="direction:ltr;text-align:right">{{ $a->phone ?? '—' }}</td>
          <td>{{ $a->city ?? '—' }}</td>
          <td>{{ $a->status_label }}</td>
          <td>{{ $a->rating ? str_repeat('⭐', $a->rating) : '—' }}</td>
          <td style="font-size:11px">{{ \Morilog\Jalali\Jalalian::fromCarbon($a->created_at)->format('Y/m/d') }}</td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-outline" href="{{ route('recruitment.applications.show', $a) }}">مشاهده</a>
            <form method="POST" action="{{ route('recruitment.applications.destroy', $a) }}" style="display:inline" onsubmit="return confirm('حذف رزومه {{ $a->full_name }}؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:26px">رزومه‌ای ثبت نشده</td></tr>
        @endforelse
      </table>

      @if($applications->count())
      <div style="padding:14px;border-top:1px solid #e2e8f0;background:#fafcff">
        <strong style="font-size:13px">📨 پیام دعوت به همکاری برای افراد انتخاب‌شده:</strong>
        <div style="display:flex;gap:8px;margin-top:8px;align-items:flex-start">
          <textarea name="message" rows="3" style="flex:1" required>{{ optional(\App\Models\MessageTemplate::where('key','job_invite')->first())->body ?? '' }}</textarea>
          <button class="btn btn-gold">ارسال دعوت</button>
        </div>
        <div style="font-size:11px;color:var(--muted);margin-top:4px">متغیرها: {name} = نام کامل، {position} = عنوان شغل</div>
      </div>
      @endif
    </form>
  </div>
</div>
{{ $applications->links() }}
@endsection
