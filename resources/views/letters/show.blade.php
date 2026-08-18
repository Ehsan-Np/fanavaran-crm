@extends('layouts.app')
@section('title', 'نامه ' . $letter->letter_no . ' — ' . $letter->subject)
@section('content')

<div class="grid g2" style="grid-template-columns: 1fr 380px">
  <div class="card">
    <div class="card-h">محتوای نامه
      <span class="badge {{ $letter->status=='approved'?'b-green':($letter->status=='rejected'?'b-red':($letter->status=='pending_approval'?'b-gold':'b-gray')) }}">{{ \App\Models\Letter::statusLabel($letter->status) }}</span>
    </div>
    <div class="card-b">
      <form method="POST" action="{{ route('letters.update', $letter) }}">
        @csrf @method('PUT')
        <div style="display:grid;gap:10px">
          <div class="frm" style="grid-template-columns:1fr 1fr 1fr">
            <div><label>شماره نامه</label><input value="{{ $letter->letter_no }}" disabled style="background:#f8fafc"></div>
            <div><label>تاریخ</label><input value="{{ $letter->jdate }}" disabled style="background:#f8fafc"></div>
            <div><label>پیوست</label><input name="attachment_note" value="{{ $letter->attachment_note }}" @disabled($letter->status==='approved')>
              @if($letter->attachment_path)<a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($letter->attachment_path) }}" target="_blank" style="margin-top:4px">📎 مشاهده فایل پیوست</a>@endif
            </div>
          </div>
          <div><label>گیرنده *</label><input name="recipient" value="{{ $letter->recipient }}" required @disabled($letter->status==='approved')></div>
          <div><label>موضوع *</label><input name="subject" value="{{ $letter->subject }}" required @disabled($letter->status==='approved')></div>
          <div><label>متن نامه *</label><textarea name="body" rows="10" required @disabled($letter->status==='approved')>{{ $letter->body }}</textarea></div>
          <div class="frm" style="grid-template-columns:1fr 1fr">
            <div><label>سربرگ</label>
              <select name="letterhead_id" @disabled($letter->status==='approved')>
                @foreach($letterheads as $lh)<option value="{{ $lh->id }}" @selected($letter->letterhead_id==$lh->id)>{{ $lh->name }} ({{ $lh->paper_size }})</option>@endforeach
              </select>
            </div>
            <div><label>امضاکننده</label>
              <select name="signature_id" @disabled($letter->status==='approved')><option value="">— بدون امضا —</option>
                @foreach($signatures as $sig)<option value="{{ $sig->id }}" @selected($letter->signature_id==$sig->id)>{{ $sig->title }} — {{ $sig->personnel->full_name ?? '' }}</option>@endforeach
              </select>
            </div>
          </div>
          @if($letter->status !== 'approved')
          <button class="btn btn-primary">ذخیره تغییرات</button>
          @endif
        </div>
      </form>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-h">گردش تایید مدیرعامل</div>
      <div class="card-b">
        @if($letter->status === 'draft' || $letter->status === 'rejected')
          <form method="POST" action="{{ route('letters.submit', $letter) }}">
            @csrf<button class="btn btn-gold" style="width:100%">📤 ارسال برای تایید مدیرعامل</button>
          </form>
          @if($letter->status === 'rejected' && $letter->approval_note)
            <div class="alert alert-err" style="margin-top:10px">علت رد: {{ $letter->approval_note }}</div>
          @endif
        @elseif($letter->status === 'pending_approval')
          <form method="POST" action="{{ route('letters.approve', $letter) }}">
            @csrf
            <div style="display:grid;gap:10px">
              <div><label>تاییدکننده (مدیرعامل)</label>
                <select name="approver_id" required>
                  @if($ceo)<option value="{{ $ceo->id }}">{{ $ceo->full_name }} (مدیرعامل)</option>@endif
                  @foreach(\App\Models\Personnel::where('status','active')->orderBy('last_name')->get() as $p)
                    <option value="{{ $p->id }}">{{ $p->full_name }}</option>
                  @endforeach
                </select>
              </div>
              <div><label>یادداشت</label><input name="approval_note"></div>
              <div style="display:flex;gap:8px">
                <button name="action" value="approved" class="btn btn-gold" style="flex:1">✓ تایید نهایی</button>
                <button name="action" value="rejected" class="btn btn-danger" style="flex:1">✗ رد</button>
              </div>
            </div>
          </form>
        @else
          <div style="font-size:13px;line-height:2.2">
            ✅ تایید شده توسط <strong>{{ $letter->approver->full_name ?? '' }}</strong><br>
            زمان: {{ $letter->approved_at ? \Morilog\Jalali\Jalalian::fromDateTime($letter->approved_at)->format('Y/m/d H:i') : '' }}<br>
            هش صحت‌سنجی: <span style="direction:ltr;display:inline-block;font-size:10px;color:var(--muted)">{{ Str::limit($letter->verify_hash, 24) }}</span>
          </div>
        @endif
      </div>
    </div>

    <div class="card">
      <div class="card-h">چاپ و بارکد</div>
      <div class="card-b" style="display:grid;gap:8px">
        <a class="btn btn-outline" href="{{ route('letters.print', ['letter' => $letter, 'guide' => 1]) }}" target="_blank">👁 پیش‌نمایش با سربرگ</a>
        @if($letter->status === 'approved')
          <a class="btn btn-gold" href="{{ route('letters.print', $letter) }}" target="_blank">🖨 چاپ روی سربرگ (متن + QR + امضا)</a>
          <a class="btn btn-outline" href="{{ route('letters.public', $letter->public_token) }}" target="_blank">🔗 صفحه عمومی (اسکن QR)</a>
          <div style="font-size:11.5px;color:var(--muted);line-height:1.9">با اسکن بارکد QR چاپ‌شده روی نامه، این صفحه بدون نیاز به ورود به سامانه باز می‌شود و اصالت نامه تایید می‌گردد.</div>
        @else
          <div style="font-size:12px;color:var(--muted)">چاپ نهایی، امضای دیجیتال و بارکد QR فقط پس از تایید مدیرعامل فعال می‌شوند.</div>
        @endif
        <form method="POST" action="{{ route('letters.destroy', $letter) }}" onsubmit="return confirm('حذف نامه؟')">
          @csrf @method('DELETE')<button class="btn btn-danger" style="width:100%">حذف نامه</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-h">اطلاعات ثبت</div>
      <div class="card-b" style="font-size:12.5px;line-height:2.2;color:var(--muted)">
        تهیه‌کننده: {{ $letter->creator->full_name ?? '—' }}<br>
        سربرگ: {{ $letter->letterhead->name ?? '' }} ({{ $letter->letterhead->paper_size ?? '' }})<br>
        ایجاد: {{ \Morilog\Jalali\Jalalian::fromDateTime($letter->created_at)->format('Y/m/d H:i') }}
      </div>
    </div>

    {{-- ═══ بازدیدکنندگان نامه — نام کامل + تاریخ و ساعت دقیق ═══ --}}
    <div class="card" style="margin-top:14px">
      <div class="card-h">👁 بازدیدکنندگان نامه ({{ ($views ?? collect())->count() }})</div>
      <div class="card-b" style="padding:0">
        <table>
          <tr><th>نام کامل</th><th>اولین بازدید</th><th>آخرین بازدید</th><th>دفعات</th></tr>
          @forelse(($views ?? collect()) as $v)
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
  </div>
</div>
@endsection
