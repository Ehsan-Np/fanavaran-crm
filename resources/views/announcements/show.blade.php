@extends('layouts.app')
@section('title', '📢 ' . $ann->title)

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px">
  <h2 style="margin:0">📢 {{ $ann->title }}</h2>
  <a href="{{ route('announcements.index') }}" class="btn btn-outline">↩️ همه ابلاغیه‌ها</a>
</div>

@if(session('ok'))<div class="alert alert-ok">{{ session('ok') }}</div>@endif
@if(session('err'))<div class="alert alert-err">{{ session('err') }}</div>@endif

<div class="card" style="margin-bottom:14px">
  <div class="card-h" style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px">
    <span>متن ابلاغیه — {{ $ann->jdate }}</span>
    <small style="color:var(--muted)">
      صادرکننده: {{ $ann->creator?->name ?? '—' }}
      @if(!$ann->active) | 🗃 بایگانی‌شده @endif
      @if($ann->deadline_jdate) | مهلت تایید: <b style="color:#c0392b">{{ $ann->deadline_jdate }}</b> @endif
    </small>
  </div>
  <div class="card-b">
    <div style="white-space:pre-line;line-height:2.2">{{ $ann->body }}</div>

    @if($isTarget && $ann->require_confirm)
      <hr style="margin:16px 0;border:none;border-top:1px dashed #cbd5e0">
      @if($myRead?->confirmed_at)
        <div style="background:#eafaf1;border:1px solid #a9dfbf;border-radius:10px;padding:12px 16px;color:#1e8449">
          ✅ شما این ابلاغیه را در تاریخ
          <b>{{ \Morilog\Jalali\Jalalian::fromDateTime($myRead->confirmed_at)->format('Y/m/d ساعت H:i') }}</b>
          تایید کرده‌اید — رسید دیجیتال شما ثبت است.
        </div>
      @else
        <form method="POST" action="{{ route('announcements.confirm', $ann) }}"
              onsubmit="return confirm('با زدن این دکمه، رسید رسمی «خواندم و مطلع شدم» با تاریخ، ساعت و IP شما ثبت می‌شود. ادامه می‌دهید؟')">
          @csrf
          <button class="btn btn-gold" style="width:100%;font-size:15px">✍️ خواندم و مطلع شدم — ثبت تایید رسمی</button>
        </form>
        <div style="font-size:11.5px;color:var(--muted);margin-top:6px">این تایید معادل امضای ذیل نسخه کاغذی ابلاغیه است و در پرونده شما بایگانی می‌شود.</div>
      @endif
    @endif
  </div>
</div>

@if($canManage)
<div class="card">
  <div class="card-h">📊 ماتریس ابلاغ — چه کسی خوانده و تایید کرده؟
    <small style="color:var(--muted)">({{ $matrix->whereNotNull('confirmed')->count() }} تایید از {{ $matrix->count() }} مخاطب)</small>
  </div>
  <div class="card-b" style="overflow-x:auto">
    <table class="table">
      <thead><tr><th>کد</th><th>نام</th><th>رویت</th><th>تایید «خواندم»</th><th>IP تایید</th></tr></thead>
      <tbody>
      @foreach($matrix as $m)
        <tr style="{{ $m->confirmed ? '' : 'background:#fdf9ee' }}">
          <td>{{ $m->p->code }}</td>
          <td>{{ $m->p->full_name }}</td>
          <td>{{ $m->read ? '👁 ' . \Morilog\Jalali\Jalalian::fromDateTime($m->read)->format('Y/m/d H:i') : '—' }}</td>
          <td>{{ $m->confirmed ? '✅ ' . \Morilog\Jalali\Jalalian::fromDateTime($m->confirmed)->format('Y/m/d H:i') : '⏳ هنوز تایید نکرده' }}</td>
          <td style="direction:ltr;text-align:center;font-size:12px">{{ $m->ip ?: '—' }}</td>
        </tr>
      @endforeach
      </tbody>
    </table>
    @if($ann->require_confirm && $matrix->whereNull('confirmed')->count() && $ann->active)
    <form method="POST" action="{{ route('announcements.remind', $ann) }}" style="margin-top:10px">@csrf
      <button class="btn btn-outline">⏰ ارسال یادآوری به {{ $matrix->whereNull('confirmed')->count() }} نفر تاییدنکرده</button>
    </form>
    @endif
  </div>
</div>
@endif
@endsection
