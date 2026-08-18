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
        @if($letter->attachment_path)
          <div style="margin-top:12px"><a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($letter->attachment_path) }}" target="_blank">📎 مشاهده پیوست</a></div>
        @endif
      </div>
    </div>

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
        @if($rep->attachment_path)
          <div style="margin-top:10px"><a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($rep->attachment_path) }}" target="_blank">📎 پیوست</a></div>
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
            <div style="display:flex;gap:10px;align-items:center">
              <input type="file" name="attachment" style="flex:1">
              <button class="btn btn-gold">📨 ارسال پاسخ</button>
            </div>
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

    {{-- ارجاع --}}
    @if($letter->status === 'open' && ($isManager || $letter->recipients->contains('personnel_id', $me->id)))
    <div class="card">
      <div class="card-h">↪️ ارجاع نامه</div>
      <div class="card-b">
        <form method="POST" action="{{ route('correspondence.refer', $letter) }}">
          @csrf
          <div style="display:grid;gap:10px">
            <div><label>ارجاع به *</label>
              <select name="to_personnel" required>
                @foreach($personnel as $p)
                  @if($p->id !== $me->id)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endif
                @endforeach
              </select>
            </div>
            <div><label>دستور اقدام (اختیاری)</label><input name="ref_note" placeholder="بررسی و اعلام نظر ظرف ۲ روز"></div>
            <button class="btn btn-outline">↪ ارجاع</button>
          </div>
        </form>
      </div>
    </div>
    @endif
  </div>
</div>

@endsection
