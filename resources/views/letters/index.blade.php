@extends('layouts.app')
@section('title', 'نامه‌نگاری اداری')
@section('content')

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">نامه جدید <span class="badge b-gold">شماره بعدی: {{ $nextNo }}</span></div>
    <div class="card-b">
      @unless($letterheads->count())
        <div class="alert alert-err">ابتدا از بخش <a href="{{ route('letters.letterheads') }}">سربرگ‌ها</a> یک سربرگ ثبت کنید.</div>
      @endunless
      <form method="POST" action="{{ route('letters.store') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>شماره نامه (خالی = خودکار {{ $nextNo }})</label><input name="letter_no" placeholder="{{ $nextNo }}"></div>
          <div><label>گیرنده *</label><input name="recipient" placeholder="جناب آقای مهندس ... / شرکت ..." required></div>
          <div><label>موضوع *</label><input name="subject" required></div>
          <div><label>متن نامه *</label><textarea name="body" rows="8" placeholder="با سلام و احترام؛&#10;..." required></textarea></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>سربرگ *</label>
              <select name="letterhead_id" required>
                @foreach($letterheads as $lh)<option value="{{ $lh->id }}">{{ $lh->name }} ({{ $lh->paper_size }})</option>@endforeach
              </select>
            </div>
            <div style="flex:1"><label>شرح پیوست</label><input name="attachment_note" placeholder="ندارد" value="ندارد"></div>
          </div>
          <div><label>فایل پیوست (اختیاری — PDF/عکس/اکسل تا ۱۰MB)</label><input type="file" name="attachment_file" accept=".pdf,.jpg,.jpeg,.png,.xlsx,.docx,.zip"></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>امضاکننده</label>
              <select name="signature_id"><option value="">— بدون امضا —</option>
                @foreach($signatures as $sig)<option value="{{ $sig->id }}">{{ $sig->title }} — {{ $sig->personnel->full_name ?? '' }}</option>@endforeach
              </select>
            </div>
            <div style="flex:1"><label>تهیه‌کننده</label>
              <select name="created_by_personnel"><option value="">—</option>
                @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endforeach
              </select>
            </div>
          </div>
          <button class="btn btn-gold">ثبت نامه (پیش‌نویس)</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:8px">
        <input name="search" value="{{ request('search') }}" placeholder="شماره، موضوع، گیرنده..." style="width:190px">
        <select name="status" style="width:170px"><option value="">همه وضعیت‌ها</option>
          @foreach(['draft','pending_approval','approved','rejected'] as $s)
            <option value="{{ $s }}" @selected(request('status')==$s)>{{ \App\Models\Letter::statusLabel($s) }}</option>
          @endforeach
        </select>
        <button class="btn btn-sm btn-primary">فیلتر</button>
      </form>
      <span>{{ $letters->total() }} نامه</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>شماره</th><th>تاریخ</th><th>گیرنده</th><th>موضوع</th><th>سربرگ</th><th>وضعیت</th><th></th></tr>
        @forelse($letters as $l)
        <tr>
          <td><strong>{{ $l->letter_no }}</strong></td>
          <td>{{ $l->jdate }}</td>
          <td>{{ Str::limit($l->recipient, 30) }}</td>
          <td><a href="{{ route('letters.show', $l) }}" style="color:var(--navy);font-weight:600">{{ Str::limit($l->subject, 40) }}</a></td>
          <td><span class="badge b-gray">{{ $l->letterhead->paper_size ?? '' }}</span></td>
          <td><span class="badge {{ $l->status=='approved'?'b-green':($l->status=='rejected'?'b-red':($l->status=='pending_approval'?'b-gold':'b-gray')) }}">{{ \App\Models\Letter::statusLabel($l->status) }}</span></td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-outline" href="{{ route('letters.show', $l) }}">مشاهده</a>
            @if($l->status === 'approved')<a class="btn btn-sm btn-gold" href="{{ route('letters.print', $l) }}" target="_blank">🖨 چاپ</a>@endif
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">نامه‌ای ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $letters->links() }}
@endsection
