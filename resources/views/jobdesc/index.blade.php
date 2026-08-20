@extends('layouts.app')
@section('title', 'شرح وظایف پرسنل')
@section('content')

{{-- ═══ اسناد ابلاغ‌شده به من ═══ --}}
@if($myAssignments->count())
<div class="card" style="border-right:4px solid var(--accent)">
  <div class="card-h">📋 شرح وظایف ابلاغ‌شده به من ({{ $myAssignments->count() }})</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>عنوان مسئولیت</th><th>نسخه</th><th>آخرین بروزرسانی</th><th>وضعیت رویت من</th><th></th></tr>
      @foreach($myAssignments as $as)
      @php $d = $as->jobDescription; @endphp
      @if($d && $d->status === 'active')
      <tr>
        <td><strong>{{ $d->title }}</strong></td>
        <td><span class="badge b-gold">نسخه {{ $d->version }}</span></td>
        <td>{{ $d->updated_jdate ?: $d->jdate }}</td>
        <td>
          @if($as->isAckedLatest())<span class="badge b-green">✓ رویت و تایید شد</span>
          @else<span class="badge b-red">در انتظار رویت شما</span>@endif
        </td>
        <td><a class="btn btn-sm btn-gold" href="{{ route('jobdesc.public', $as->ack_token) }}">📖 مشاهده {{ $as->isAckedLatest() ? '' : '+ تایید رویت' }}</a></td>
      </tr>
      @endif
      @endforeach
    </table>
  </div>
</div>
@endif

@if($isHr)
<div class="grid g2" style="grid-template-columns: 420px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">✍️ تدوین شرح وظایف جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('jobdesc.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>عنوان مسئولیت *</label><input name="title" required placeholder="اپراتور دیگ بخار / مسئول باسکول / سرپرست تولید ..."></div>
          <div><label>شرح کلی مسئولیت (اختیاری)</label><textarea name="summary" rows="2" placeholder="هدف کلی این مسئولیت..."></textarea></div>
          <div><label>بندهای وظایف * <small style="color:var(--muted)">(هر خط یک بند — «دسته: متن» برای دسته‌بندی)</small></label>
            <textarea name="items" rows="9" required placeholder="روزانه: بازدید فشار و دمای دیگ در ابتدای هر شیفت&#10;روزانه: ثبت ساعت کارکرد در دفتر&#10;هفتگی: بلودان و تخلیه رسوب&#10;ایمنی: استفاده از تجهیزات حفاظت فردی&#10;گزارش‌دهی: اعلام فوری هر نشتی به سرپرست"></textarea>
          </div>
          <button class="btn btn-gold">📋 تدوین سند (نسخه ۱)</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:6px">
        <input name="search" value="{{ request('search') }}" placeholder="جستجوی عنوان..." style="width:170px">
        <select name="status" style="width:120px">
          <option value="active" @selected(request('status','active')=='active')>فعال</option>
          <option value="archived" @selected(request('status')=='archived')>بایگانی</option>
        </select>
        <button class="btn btn-sm btn-primary">فیلتر</button>
      </form>
      <span>{{ $docs->total() }} سند</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>عنوان مسئولیت</th><th>نسخه</th><th>بندها</th><th>افراد</th><th>تدوین / بروزرسانی</th><th>وضعیت ابلاغ</th><th></th></tr>
        @forelse($docs as $d)
        <tr>
          <td><a href="{{ route('jobdesc.show', $d) }}" style="color:var(--navy);font-weight:700">{{ $d->title }}</a></td>
          <td><span class="badge b-gold">نسخه {{ $d->version }}</span></td>
          <td>{{ $d->items_count }}</td>
          <td>{{ $d->assignments_count }}</td>
          <td style="font-size:11.5px">{{ $d->jdate }}@if($d->updated_jdate)<div style="color:#b45309">🔄 {{ $d->updated_jdate }}</div>@endif</td>
          <td>
            @php $pn = $d->pendingNotifyCount(); $pa = $d->pendingAckCount(); @endphp
            @if($d->assignments_count == 0)<span class="badge b-gray">تخصیص نشده</span>
            @elseif($pn > 0)<span class="badge b-red">{{ $pn }} نفر نیازمند ابلاغ</span>
            @elseif($pa > 0)<span class="badge b-gold">{{ $pa }} نفر رویت نکرده</span>
            @else<span class="badge b-green">✓ همه ابلاغ و رویت شد</span>@endif
          </td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-gold" href="{{ route('jobdesc.show', $d) }}">مدیریت</a>
            <a class="btn btn-sm btn-outline" href="{{ route('jobdesc.print', $d) }}" target="_blank">🖨</a>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">سندی تدوین نشده — از فرم کنار شروع کنید.</td></tr>
        @endforelse
      </table>
    </div>
    <div style="padding:10px">{{ $docs->links() }}</div>
  </div>
</div>
@endif

@endsection
