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
            <div><label>امضاکننده دوم (اختیاری)</label>
              <select name="signature2_id" @disabled($letter->status==='approved')><option value="">— ندارد —</option>
                @foreach($signatures as $sig)<option value="{{ $sig->id }}" @selected($letter->signature2_id==$sig->id)>{{ $sig->title }} — {{ $sig->personnel->full_name ?? '' }}</option>@endforeach
              </select>
            </div>
            <div><label>رونوشت‌ها (هر خط یک نام)</label>
              <textarea name="cc_names" rows="2" @disabled($letter->status==='approved')>{{ $letter->cc_names }}</textarea>
            </div>
          </div>

          @if($letter->ref_type && $letter->refLetter)
          <div class="alert" style="background:#eef4ff;border:1px solid #bcd0f7;color:#1e3a5f">
            🔗 {{ $letter->refTypeLabel() }} نامه <strong>{{ $letter->refLetter->letter_no }}</strong> — {{ $letter->refLetter->subject }}
            <a href="{{ route('letters.show', $letter->refLetter) }}">(مشاهده)</a>
          </div>
          @endif
          @if(($chain ?? collect())->count())
          <div class="alert" style="background:#f0fdf4;border:1px solid #b7dfc2;color:#276749">
            🔗 نامه‌های مرتبط با این نامه:
            @foreach($chain as $ch)<a href="{{ route('letters.show', $ch) }}" style="margin-inline-start:6px">{{ $ch->letter_no }} ({{ $ch->refTypeLabel() }})</a>@endforeach
          </div>
          @endif
          @if(($attachments ?? collect())->count())
          <div style="display:flex;gap:6px;flex-wrap:wrap">
            @foreach($attachments as $att)<a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($att->path) }}" target="_blank">📎 {{ $att->original_name }} ({{ $att->size_kb }}KB)</a>@endforeach
          </div>
          @endif
          @if($letter->scan_path)
          <a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($letter->scan_path) }}" target="_blank">🖼 اسکن نامه وارده</a>
          @endif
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

          {{-- ═══ ارسال مستقیم نامه تاییدشده (مانند اشتراک فاکتور) ═══ --}}
          @php
            $pubUrl = route('letters.public', $letter->public_token);
            $shareText = "نامه {$letter->letter_no} — " . \App\Services\Branding::get('company_name') . "\nموضوع: {$letter->subject}\nمشاهده و اصالت‌سنجی:\n{$pubUrl}";
            $encText = rawurlencode($shareText);
          @endphp
          <div style="border-top:1px dashed var(--border);padding-top:8px">
            <label style="margin-bottom:6px">📨 ارسال مستقیم نامه</label>
            <input id="letterPubLink" value="{{ $pubUrl }}" readonly style="font-size:11px;direction:ltr;margin-bottom:6px">
            <div style="display:flex;gap:6px;flex-wrap:wrap">
              <a class="btn btn-sm btn-outline" target="_blank" href="https://wa.me/?text={{ $encText }}">💬 واتساپ</a>
              <a class="btn btn-sm btn-outline" target="_blank" href="https://t.me/share/url?url={{ rawurlencode($pubUrl) }}&text={{ rawurlencode("نامه {$letter->letter_no} — " . \App\Services\Branding::get('company_name')) }}">✈️ تلگرام</a>
              <a class="btn btn-sm btn-outline" target="_blank" href="https://web.bale.ai/">🕊 بله</a>
              <a class="btn btn-sm btn-outline" href="mailto:?subject={{ rawurlencode('نامه ' . $letter->letter_no) }}&body={{ $encText }}">📧 ایمیل</a>
              <button type="button" class="btn btn-sm btn-outline" onclick="navigator.clipboard.writeText(document.getElementById('letterPubLink').value + String.fromCharCode(10) + {{ \Illuminate\Support\Js::from($shareText) }});this.textContent='✓ کپی شد'">📋 کپی</button>
            </div>
          </div>

          {{-- ═══ یادآوری پیگیری ═══ --}}
          @if($letter->direction !== 'in')
          <div style="border-top:1px dashed var(--border);padding-top:8px">
            @if($letter->followup_days > 0 && !$letter->followup_done_at)
              @php $daysPassed = $letter->approved_at ? now()->diffInDays($letter->approved_at) : 0; @endphp
              <div style="font-size:12px;margin-bottom:6px">
                ⏰ یادآوری پیگیری: <strong>{{ $letter->followup_days }} روز</strong> پس از تایید
                @if($daysPassed >= $letter->followup_days)
                  <span class="badge b-red">سررسید شده — {{ $daysPassed }} روز گذشته و پاسخی ثبت نشده!</span>
                @else
                  <span class="badge b-gold">{{ $letter->followup_days - $daysPassed }} روز مانده</span>
                @endif
              </div>
              <form method="POST" action="{{ route('letters.followup.done', $letter) }}">@csrf
                <button class="btn btn-sm btn-gold" style="width:100%">✔ پاسخ رسید — پیگیری بسته شود</button>
              </form>
            @elseif($letter->followup_done_at)
              <div style="font-size:12px;color:var(--green)">✓ پیگیری بسته شده ({{ \Morilog\Jalali\Jalalian::fromDateTime($letter->followup_done_at)->format('Y/m/d') }})</div>
            @endif
          </div>
          @endif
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
