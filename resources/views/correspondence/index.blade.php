@extends('layouts.app')
@section('title', 'کارتابل نامه‌های داخلی')
@section('content')

<div class="grid g3" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ $unread }}</div><div class="lbl">نامه خوانده‌نشده</div></div>
  <div class="stat"><div class="num" style="font-size:16px">{{ $nextNo }}</div><div class="lbl">شماره اندیکاتور بعدی</div></div>
  <div class="stat"><div class="num" style="font-size:16px">{{ $me->full_name }}</div><div class="lbl">کارتابل شخصی</div></div>
</div>

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">✍️ نامه جدید <span class="badge b-gold">{{ $nextNo }}</span></div>
    <div class="card-b">
      <form method="POST" action="{{ route('correspondence.store') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>گیرنده / گیرندگان *</label>
            <select name="to[]" multiple size="5" required style="width:100%">
              @foreach($personnel as $p)
                @if($p->id !== $me->id)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }} ({{ $p->jobTitle->name ?? '' }})</option>@endif
              @endforeach
            </select>
            <small style="color:var(--muted)">با نگه‌داشتن Ctrl چند نفر را انتخاب کنید.</small>
          </div>
          <div><label>رونوشت (اختیاری)</label>
            <select name="cc[]" multiple size="3" style="width:100%">
              @foreach($personnel as $p)
                @if($p->id !== $me->id)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endif
              @endforeach
            </select>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>نوع نامه *</label>
              <select name="category" required>
                <option value="request">درخواست</option>
                <option value="report">گزارش</option>
                <option value="coordination">هماهنگی</option>
                <option value="other">سایر</option>
              </select>
            </div>
            <div style="flex:1"><label>فوریت *</label>
              <select name="priority" required>
                <option value="normal">عادی</option>
                <option value="urgent">فوری</option>
                <option value="instant">آنی</option>
              </select>
            </div>
          </div>
          <div><label>موضوع *</label><input name="subject" required placeholder="درخواست تعمیر دستگاه / درخواست مرخصی ساعتی / ..."></div>
          <div><label>متن نامه *</label><textarea name="body" rows="7" required placeholder="با سلام و احترام؛&#10;بدین‌وسیله به استحضار می‌رساند ..."></textarea></div>
          <div><label>پیوست (PDF/عکس/اکسل — حداکثر ۱۰MB)</label><input type="file" name="attachment"></div>
          <button class="btn btn-gold">📨 ثبت و ارسال نامه</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
      <a href="{{ route('correspondence.index', ['box' => 'inbox']) }}" class="btn btn-sm {{ $box=='inbox'?'btn-gold':'btn-outline' }}">📥 دریافتی @if($unread)<span class="badge b-red">{{ $unread }}</span>@endif</a>
      <a href="{{ route('correspondence.index', ['box' => 'sent']) }}" class="btn btn-sm {{ $box=='sent'?'btn-gold':'btn-outline' }}">📤 ارسالی من</a>
      <a href="{{ route('correspondence.index', ['box' => 'archive']) }}" class="btn btn-sm {{ $box=='archive'?'btn-gold':'btn-outline' }}">🗃 بایگانی</a>
      @if($isManager)<a href="{{ route('correspondence.index', ['box' => 'all']) }}" class="btn btn-sm {{ $box=='all'?'btn-gold':'btn-outline' }}">🗂 همه نامه‌ها (مدیریتی)</a>@endif
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        @if($box === 'sent' || $box === 'all')
          <tr><th>اندیکاتور</th><th>موضوع</th>@if($box==='all')<th>فرستنده</th>@endif<th>گیرنده</th><th>نوع</th><th>فوریت</th><th>تاریخ</th><th>وضعیت</th></tr>
          @forelse($rows as $l)
          <tr>
            <td><a href="{{ route('correspondence.show', $l) }}" style="color:var(--navy);font-weight:700">{{ $l->indicator_no }}</a></td>
            <td><a href="{{ route('correspondence.show', $l) }}">{{ $l->subject }}</a></td>
            @if($box==='all')<td>{{ $l->sender->full_name ?? '—' }}</td>@endif
            <td>{{ $l->toRecipients->map(fn($rc) => $rc->personnel->full_name ?? '')->implode('، ') }}</td>
            <td>{{ $l->categoryLabel() }}</td>
            <td>@if($l->priority !== 'normal')<span class="badge b-red">{{ $l->priorityLabel() }}</span>@else عادی @endif</td>
            <td>{{ $l->jdate }}</td>
            <td><span class="badge {{ $l->status=='open'?'b-green':'b-gray' }}">{{ $l->status=='open'?'باز':'مختومه' }}</span></td>
          </tr>
          @empty
          <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:30px">نامه‌ای یافت نشد.</td></tr>
          @endforelse
        @else
          <tr><th></th><th>اندیکاتور</th><th>موضوع</th><th>فرستنده</th><th>نقش من</th><th>فوریت</th><th>تاریخ</th><th></th></tr>
          @forelse($rows as $rc)
          @php $l = $rc->letter; @endphp
          @if($l)
          <tr style="{{ $rc->read_at ? '' : 'background:#fffbe6;font-weight:700' }}">
            <td>{{ $rc->read_at ? '✉️' : '📩' }}</td>
            <td><a href="{{ route('correspondence.show', $l) }}" style="color:var(--navy);font-weight:700">{{ $l->indicator_no }}</a></td>
            <td><a href="{{ route('correspondence.show', $l) }}">{{ $l->subject }}</a>
              @if($rc->kind === 'ref' && $rc->ref_note)<div style="font-size:11px;color:var(--muted)">دستور: {{ $rc->ref_note }}</div>@endif
            </td>
            <td>{{ $l->sender->full_name ?? '—' }}</td>
            <td>
              @if($rc->kind==='ref')<span class="badge b-gold">ارجاع از {{ $rc->referrer->full_name ?? '' }}</span>
              @elseif($rc->kind==='cc')<span class="badge b-gray">رونوشت</span>
              @else <span class="badge b-green">گیرنده</span>@endif
            </td>
            <td>@if($l->priority !== 'normal')<span class="badge b-red">{{ $l->priorityLabel() }}</span>@else عادی @endif</td>
            <td>{{ $l->jdate }}</td>
            <td>
              <form method="POST" action="{{ route('correspondence.archive', $l) }}" style="display:inline">@csrf
                <button class="btn btn-sm btn-outline" title="بایگانی/خروج از بایگانی">{{ $rc->archived_at ? '↩' : '🗃' }}</button>
              </form>
            </td>
          </tr>
          @endif
          @empty
          <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:30px">نامه‌ای یافت نشد.</td></tr>
          @endforelse
        @endif
      </table>
    </div>
    @if(method_exists($rows, 'links'))<div style="padding:10px">{{ $rows->links() }}</div>@endif
  </div>
</div>

@endsection
