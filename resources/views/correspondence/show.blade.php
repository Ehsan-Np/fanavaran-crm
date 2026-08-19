@extends('layouts.app')
@section('title', 'نامه ' . $letter->indicator_no)
@section('content')

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;align-items:center">
  <a href="{{ route('correspondence.index') }}" class="btn btn-sm btn-outline">→ بازگشت به کارتابل</a>
  <a href="{{ route('correspondence.print', $letter) }}" target="_blank" class="btn btn-sm btn-outline">🖨 چاپ</a>
  <form method="POST" action="{{ route('correspondence.close', $letter) }}" style="display:inline">@csrf
    <button class="btn btn-sm {{ $letter->status === 'open' ? 'btn-outline' : 'btn-gold' }}">{{ $letter->status === 'open' ? '✔ مختومه‌کردن' : '↩ بازگشایی' }}</button>
  </form>
  <span class="badge {{ $letter->status=='open'?'b-green':'b-gray' }}">{{ $letter->status=='open'?'باز':'مختومه' }}</span>
  @if($letter->priority !== 'normal')<span class="badge b-red">{{ $letter->priorityLabel() }}</span>@endif
</div>

<div class="grid g2" style="grid-template-columns: 1fr 340px">
  <div>
    {{-- نامه اصلی --}}
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">
        <span class="badge b-gold">{{ $letter->indicator_no }}</span>
        {{ $letter->subject }}
        <span style="font-size:12px;color:var(--muted);margin-right:auto">{{ $letter->jdate }}</span>
      </div>
      <div class="card-b">
        <div style="font-size:12px;color:var(--muted);margin-bottom:10px">
          فرستنده: <strong>{{ $letter->sender->full_name ?? '—' }}</strong> ({{ $letter->sender->jobTitle->name ?? '' }})
          | نوع: {{ $letter->categoryLabel() }}
        </div>
        <div style="white-space:pre-wrap;line-height:2.2">{{ $letter->body }}</div>
        @php $allAtt = collect(); if($letter->attachment_path) $allAtt->push((object)['path'=>$letter->attachment_path,'original_name'=>'پیوست','size_kb'=>null]); $allAtt = $allAtt->merge($attachments ?? collect()); @endphp
        @if($allAtt->count())
          <div style="margin-top:12px;display:flex;gap:6px;flex-wrap:wrap">
            @foreach($allAtt as $att)
              <a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($att->path) }}" target="_blank">📎 {{ $att->original_name }}@if($att->size_kb) ({{ $att->size_kb }}KB)@endif</a>
            @endforeach
          </div>
        @endif
      </div>
    </div>

    {{-- ═══ اگر این نامه به من ارجاع شده و اقدام نکرده‌ام: دکمه «اقدام شد» ═══ --}}
    @php $myRef = $letter->recipients->first(fn($rc) => $rc->kind === 'ref' && $rc->personnel_id === $me->id); @endphp
    @if($myRef && $myRef->action_status === 'pending' && $letter->status === 'open')
    <div class="card" style="margin-bottom:14px;border-right:4px solid var(--accent)">
      <div class="card-h">📌 این نامه به شما ارجاع شده — پس از انجام، اقدام خود را ثبت کنید
        @if($myRef->due_jdate)<span class="badge b-gold">مهلت: {{ $myRef->due_jdate }}</span>@endif
      </div>
      <div class="card-b">
        <form method="POST" action="{{ route('correspondence.action', $letter) }}">
          @csrf
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <input name="action_note" placeholder="شرح اقدام انجام‌شده (اختیاری)" style="flex:1;min-width:200px">
            <button class="btn btn-gold">✔ اقدام شد</button>
          </div>
        </form>
      </div>
    </div>
    @elseif($myRef && $myRef->action_status === 'done')
    <div class="alert alert-ok" style="margin-bottom:14px">✓ شما اقدام این ارجاع را در {{ \Morilog\Jalali\Jalalian::fromCarbon($myRef->action_at)->format('Y/m/d H:i') }} ثبت کرده‌اید@if($myRef->action_note) — «{{ $myRef->action_note }}»@endif</div>
    @endif

    {{-- پاسخ‌ها --}}
    @foreach($letter->replies as $rep)
    <div class="card" style="margin-bottom:14px;border-right:4px solid var(--gold)">
      <div class="card-h" style="font-size:13px">
        <span class="badge b-gray">{{ $rep->indicator_no }}</span>
        پاسخ از <strong>{{ $rep->sender->full_name ?? '—' }}</strong>
        <span style="font-size:12px;color:var(--muted);margin-right:auto">{{ $rep->jdate }}</span>
      </div>
      <div class="card-b">
        <div style="white-space:pre-wrap;line-height:2.2">{{ $rep->body }}</div>
        @php $repAtts = collect(); if($rep->attachment_path) $repAtts->push((object)['path'=>$rep->attachment_path,'original_name'=>'پیوست','size_kb'=>null]); $repAtts = $repAtts->merge(($replyAttachments ?? collect())[$rep->id] ?? collect()); @endphp
        @if($repAtts->count())
          <div style="margin-top:10px;display:flex;gap:6px;flex-wrap:wrap">
            @foreach($repAtts as $att)<a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($att->path) }}" target="_blank">📎 {{ $att->original_name }}</a>@endforeach
          </div>
        @endif
      </div>
    </div>
    @endforeach

    {{-- فرم پاسخ --}}
    @if($letter->status === 'open')
    <div class="card">
      <div class="card-h">✍️ ثبت پاسخ</div>
      <div class="card-b">
        <form method="POST" action="{{ route('correspondence.reply', $letter) }}" enctype="multipart/form-data">
          @csrf
          <div style="display:grid;gap:10px">
            <textarea name="body" rows="4" required placeholder="متن پاسخ ..."></textarea>
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
              <input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.xlsx,.docx,.zip" style="flex:1;min-width:200px">
              <button class="btn btn-gold">📨 ارسال پاسخ</button>
            </div>
            <small style="color:var(--muted)">تا ۵ پیوست، هرکدام حداکثر ۱۰MB</small>
          </div>
        </form>
      </div>
    </div>
    @endif
  </div>

  <div style="align-self:flex-start">
    {{-- گیرندگان و وضعیت خوانده‌شدن --}}
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">👥 گیرندگان و رهگیری</div>
      <div class="card-b" style="padding:0">
        <table>
          <tr><th>شخص</th><th>نقش</th><th>خوانده</th></tr>
          @foreach($letter->recipients as $rc)
          <tr>
            <td>{{ $rc->personnel->full_name ?? '—' }}
              @if($rc->kind === 'ref' && $rc->referrer)<div style="font-size:11px;color:var(--muted)">ارجاع از {{ $rc->referrer->full_name }}@if($rc->ref_note) — «{{ $rc->ref_note }}»@endif</div>@endif
              @if($rc->kind === 'ref' && $rc->due_jdate)<div style="font-size:11px;color:#b45309">⏰ مهلت: {{ $rc->due_jdate }}</div>@endif
              @if($rc->kind === 'ref' && $rc->action_status === 'done')<div style="font-size:11px;color:var(--green)">✔ اقدام شد@if($rc->action_note) — «{{ $rc->action_note }}»@endif</div>
              @elseif($rc->kind === 'ref' && $rc->action_status === 'pending')<div style="font-size:11px;color:#b45309">در انتظار اقدام...</div>@endif
            </td>
            <td><span class="badge {{ $rc->kind=='to'?'b-green':($rc->kind=='ref'?'b-gold':'b-gray') }}">{{ $rc->kindLabel() }}</span></td>
            <td>@if($rc->read_at)<span title="{{ $rc->read_at }}" style="color:var(--green)">✓✓</span>@else<span style="color:var(--muted)">—</span>@endif</td>
          </tr>
          @endforeach
        </table>
      </div>
    </div>

    {{-- ═══ بازدیدکنندگان نامه — نام کامل + تاریخ و ساعت دقیق + تعداد دفعات ═══ --}}
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">👁 بازدیدکنندگان نامه ({{ $views->count() }})</div>
      <div class="card-b" style="padding:0">
        <table>
          <tr><th>نام کامل</th><th>اولین بازدید</th><th>آخرین بازدید</th><th>دفعات</th></tr>
          @forelse($views as $v)
          <tr>
            <td><strong>{{ $v->personnel->full_name ?? '—' }}</strong></td>
            <td style="font-size:11.5px;direction:ltr;text-align:right">{{ $v->first_viewed_jdt }}</td>
            <td style="font-size:11.5px;direction:ltr;text-align:right">{{ $v->last_viewed_jdt }}</td>
            <td style="text-align:center">{{ $v->views_count }}</td>
          </tr>
          @empty
          <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:14px">هنوز کسی نامه را ندیده است</td></tr>
          @endforelse
        </table>
      </div>
    </div>

    {{-- ═══ امضاهای الکترونیک ═══ --}}
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">🖋 امضاهای الکترونیک ({{ $signs->count() }})</div>
      <div class="card-b">
        @if($signs->count())
        <table style="margin-bottom:10px">
          <tr><th>امضاکننده</th><th>تاریخ و ساعت</th><th>کد رهگیری</th></tr>
          @foreach($signs as $s)
          <tr>
            <td><strong>{{ $s->personnel->full_name ?? '—' }}</strong></td>
            <td style="font-size:11.5px;direction:ltr;text-align:right">{{ $s->jdatetime }}</td>
            <td style="font-family:monospace;font-size:10px;direction:ltr;text-align:right" title="{{ $s->sign_hash }}">{{ substr($s->sign_hash, 0, 12) }}…</td>
          </tr>
          @endforeach
        </table>
        @endif
        @php $iSigned = $signs->contains('personnel_id', $me->id); @endphp
        @if(!$iSigned)
        <form method="POST" action="{{ route('correspondence.sign', $letter) }}" onsubmit="return confirm('این نامه با نام و مشخصات شما و ثبت تاریخ/ساعت دقیق به‌صورت الکترونیک امضا می‌شود. ادامه می‌دهید؟')">
          @csrf
          <button class="btn btn-gold" style="width:100%">🖋 امضای الکترونیک این نامه</button>
        </form>
        <div style="font-size:10.5px;color:var(--muted);margin-top:5px">امضا با هش SHA-256 از متن نامه + هویت شما + زمان دقیق، غیرقابل جعل ثبت می‌شود.</div>
        @else
        <div style="background:#e6f4ea;color:#276749;border-radius:6px;padding:8px;text-align:center;font-size:12px;font-weight:700">✓ شما این نامه را امضا کرده‌اید</div>
        @endif
      </div>
    </div>

    {{-- ارجاع (گروهی + مهلت اقدام) --}}
    @if($letter->status === 'open' && ($isManager || $letter->recipients->contains('personnel_id', $me->id)))
    <div class="card">
      <div class="card-h">↪️ ارجاع نامه (یک یا چند نفر)</div>
      <div class="card-b">
        <form method="POST" action="{{ route('correspondence.refer', $letter) }}">
          @csrf
          <div style="display:grid;gap:10px">
            <div><label>ارجاع به * <small style="color:var(--muted)">(با تیک ✓ چند نفر انتخاب کنید)</small></label>
              <div style="border:1px solid var(--border);border-radius:8px;max-height:180px;overflow-y:auto;-webkit-overflow-scrolling:touch">
                @foreach($personnel as $p)
                  @if($p->id !== $me->id)
                  <label style="display:flex;align-items:center;gap:8px;padding:9px 12px;margin:0;font-weight:400;font-size:13px;cursor:pointer;border-bottom:1px solid #f1f5f9">
                    <input type="checkbox" name="to_personnel[]" value="{{ $p->id }}" style="width:auto">
                    {{ $p->code }} — {{ $p->full_name }}
                  </label>
                  @endif
                @endforeach
              </div>
            </div>
            <div><label>دستور اقدام (اختیاری)</label><input name="ref_note" placeholder="بررسی و اعلام نظر ظرف ۲ روز"></div>
            <div><label>مهلت اقدام (اختیاری — شمسی)</label><input name="due_jdate" placeholder="1405/06/05"></div>
            <button class="btn btn-outline">↪ ارجاع</button>
          </div>
        </form>
      </div>
    </div>
    @endif
  </div>
</div>

@endsection
