@extends('layouts.app')
@section('title', 'گفتگو: ' . $room->displayName($me->id))
@section('content')

<style>
@media (max-width:1024px){
  #chatBox { height: calc(100dvh - 150px) !important; }
  .chat-side { display: none; } /* اعضا در موبایل با دکمه باز می‌شود */
  .chat-side.show { display: block; position: fixed; inset: auto 8px 8px 8px; z-index: 60; max-height: 55dvh; overflow-y: auto; box-shadow: 0 -8px 30px rgba(0,0,0,.25); }
  .chat-members-btn { display: inline-flex !important; }
}
</style>
<div class="grid g2" style="grid-template-columns: 1fr 300px">
  <div class="card" id="chatBox" style="display:flex;flex-direction:column;height:calc(100vh - 160px)">
    <div class="card-h">
      {{ $room->type === 'group' ? '👥' : '💬' }} {{ $room->displayName($me->id) }}
      <span style="display:flex;gap:8px;align-items:center">
        <button type="button" class="btn btn-sm btn-outline chat-members-btn" style="display:none" onclick="document.querySelector('.chat-side').classList.toggle('show')">👥 اعضا</button>
        <span style="font-size:12px;color:var(--muted)">شما: {{ $me->full_name }}</span>
      </span>
    </div>

    {{-- 📌 نوار پیام‌های سنجاق‌شده --}}
    @php $pinnedMsgs = $messages->filter(fn ($m) => ($pinnedIds ?? collect())->contains($m->id) && !$m->is_deleted); @endphp
    @if($pinnedMsgs->count())
    <div style="background:#fdf8e7;border-bottom:1px solid var(--border);padding:8px 14px;font-size:12px;max-height:90px;overflow-y:auto">
      @foreach($pinnedMsgs as $pm)
      <div style="display:flex;gap:6px;align-items:center;padding:2px 0">
        <span>📌</span>
        <strong>{{ $pm->sender->full_name ?? '' }}:</strong>
        <span style="flex:1">{{ Str::limit($pm->body ?? '📎 پیوست', 90) }}</span>
      </div>
      @endforeach
    </div>
    @endif

    {{-- پیام‌ها --}}
    <div id="msgs" style="flex:1;overflow-y:auto;padding:16px;background:#f4f6f9;display:flex;flex-direction:column;gap:10px">
      @forelse($messages as $msg)
      @php $mine = $msg->sender_id === $me->id; @endphp
      <div style="display:flex;{{ $mine ? 'justify-content:flex-start' : 'justify-content:flex-end' }}">
        <div style="max-width:75%;background:{{ $mine ? 'var(--navy)' : '#fff' }};color:{{ $mine ? '#fff' : 'var(--text)' }};border:1px solid var(--border);border-radius:10px;padding:10px 14px;font-size:13.5px">
          <div style="font-size:11px;font-weight:700;{{ $mine ? 'color:#c9d8ea' : 'color:var(--navy)' }};margin-bottom:4px">
            {{ $msg->sender->full_name ?? '' }}
          </div>

          @if($msg->reply_to && $msg->replyTo)
            <div style="border-right:3px solid var(--accent);padding:4px 8px;margin-bottom:6px;font-size:11.5px;opacity:.8;border-radius:4px;background:rgba(0,0,0,.07)">
              ↩ {{ $msg->replyTo->sender->full_name ?? '' }}: {{ Str::limit($msg->replyTo->body ?? '📎', 60) }}
            </div>
          @endif

          @if($msg->is_deleted)
            <em style="opacity:.6;font-size:12px">🗑️ این پیام حذف شده است</em>
          @else
            {{-- تاریخچه ویرایش: متن‌های قبلی خط‌خورده --}}
            @foreach($msg->revisions as $rev)
              <div style="text-decoration:line-through;opacity:.55;font-size:12.5px;margin-bottom:3px">{{ $rev->old_body }}</div>
            @endforeach
            @if($msg->body)<div style="white-space:pre-wrap">{{ $msg->body }}</div>@endif

            @if($msg->attachment_path)
              <div style="margin-top:8px">
                @if($msg->attachment_type === 'image')
                  <a href="{{ \App\Services\Media::url($msg->attachment_path) }}" target="_blank"><img src="{{ \App\Services\Media::url($msg->attachment_path) }}" style="max-width:220px;border-radius:8px;display:block"></a>
                @elseif($msg->attachment_type === 'video')
                  <video src="{{ \App\Services\Media::url($msg->attachment_path) }}" controls style="max-width:250px;border-radius:8px"></video>
                @elseif($msg->attachment_type === 'audio')
                  <audio src="{{ \App\Services\Media::url($msg->attachment_path) }}" controls preload="metadata" style="width:230px;max-width:62vw;height:38px"></audio>
                  <div style="font-size:9.5px;opacity:.6">🎙 پیام صوتی{{ $msg->attachment_size_kb ? ' — ' . ($msg->attachment_size_kb < 1024 ? $msg->attachment_size_kb . 'KB' : round($msg->attachment_size_kb/1024, 1) . 'MB') : '' }}</div>
                  <div style="font-size:10px;opacity:.7">🎵 {{ $msg->attachment_name }}</div>
                @else
                  <a href="{{ \App\Services\Media::url($msg->attachment_path) }}" target="_blank" style="color:{{ $mine ? '#ffd97a' : 'var(--navy)' }}">📎 {{ $msg->attachment_name }}</a>
                @endif
                @if($msg->attachment_size_kb)<div style="font-size:9.5px;opacity:.55">{{ $msg->attachment_size_kb >= 1024 ? round($msg->attachment_size_kb/1024,1).' MB' : $msg->attachment_size_kb.' KB' }}</div>@endif
              </div>
            @endif
          @endif

          <div style="font-size:10px;opacity:.65;margin-top:5px;display:flex;gap:8px;align-items:center">
            {{ \Morilog\Jalali\Jalalian::fromDateTime($msg->created_at)->format('H:i — Y/m/d') }}
            @if($mine && !$msg->is_deleted)
              @php
                $readers = $room->members->filter(fn ($mm) => $mm->personnel_id !== $me->id
                    && $mm->last_read_at && $mm->last_read_at >= $msg->created_at);
                $others = $room->members->count() - 1;
              @endphp
              @if($others > 0 && $readers->count() >= $others)
                <span title="خوانده‌شده توسط: {{ $readers->map(fn ($mm) => $mm->personnel->full_name ?? '')->implode('، ') }}" style="color:#4fc3f7">✓✓</span>
              @elseif($readers->count() > 0)
                <span title="خوانده‌شده توسط {{ $readers->count() }} نفر: {{ $readers->map(fn ($mm) => $mm->personnel->full_name ?? '')->implode('، ') }}" style="color:#4fc3f7">✓✓ {{ $readers->count() }}/{{ $others }}</span>
              @else
                <span title="ارسال شد — هنوز خوانده نشده">✓</span>
              @endif
            @endif
            @if($msg->is_edited)<span>✏ ویرایش شده</span>@endif
            @if($mine && !$msg->is_deleted)
              <button type="button" onclick="editMsg({{ $msg->id }}, {{ json_encode($msg->body) }})" style="background:none;border:none;cursor:pointer;color:inherit;font-size:10px;padding:0">ویرایش</button>
              <form method="POST" action="{{ route('chat.message.delete', $msg) }}" style="display:inline" onsubmit="return confirm('حذف پیام؟ (سابقه حفظ می‌شود)')">
                @csrf @method('DELETE')<input type="hidden" name="as" value="{{ $me->id }}">
                <button style="background:none;border:none;cursor:pointer;color:inherit;font-size:10px;padding:0">حذف</button>
              </form>
            @endif
            @if(!$msg->is_deleted)
              <button type="button" onclick="replyTo({{ $msg->id }}, {{ json_encode(Str::limit($msg->body ?? 'پیوست', 40)) }})" style="background:none;border:none;cursor:pointer;color:inherit;font-size:10px;padding:0">↩ پاسخ</button>
              {{-- ⭐ ستاره شخصی --}}
              <form method="POST" action="{{ route('chat.message.star', $msg) }}" style="display:inline">@csrf<input type="hidden" name="as" value="{{ $me->id }}">
                <button title="{{ ($myStars ?? collect())->contains($msg->id) ? 'برداشتن نشان' : 'نشان‌کردن پیام' }}" style="background:none;border:none;cursor:pointer;color:inherit;font-size:11px;padding:0;{{ ($myStars ?? collect())->contains($msg->id) ? '' : 'opacity:.45' }}">⭐</button>
              </form>
              {{-- 📌 سنجاق گروهی (مدیر) --}}
              <form method="POST" action="{{ route('chat.message.pin', $msg) }}" style="display:inline">@csrf<input type="hidden" name="as" value="{{ $me->id }}">
                <button title="{{ ($pinnedIds ?? collect())->contains($msg->id) ? 'برداشتن سنجاق' : 'سنجاق برای همه (مدیر)' }}" style="background:none;border:none;cursor:pointer;color:inherit;font-size:11px;padding:0;{{ ($pinnedIds ?? collect())->contains($msg->id) ? '' : 'opacity:.45' }}">📌</button>
              </form>
            @endif
          </div>
        </div>
      </div>
      @empty
      <div style="text-align:center;color:var(--muted);padding:40px">هنوز پیامی ارسال نشده — اولین پیام را بفرستید</div>
      @endforelse
    </div>

    {{-- فرم ارسال --}}
    <div style="border-top:1px solid var(--border);padding:12px;background:#fff">
      <div id="replyBar" style="display:none;background:#f8fafc;border-right:3px solid var(--accent);padding:6px 10px;border-radius:5px;margin-bottom:8px;font-size:12px">
        ↩ پاسخ به: <span id="replyText"></span>
        <button type="button" onclick="cancelReply()" style="background:none;border:none;cursor:pointer;color:var(--red)">✕</button>
      </div>
      <div id="emojiBar" style="display:none;flex-wrap:wrap;gap:2px;background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:7px;margin-bottom:8px;max-height:130px;overflow-y:auto"></div>
      <div id="attachPreview" style="display:none;background:#faf3d9;border-radius:6px;padding:6px 10px;margin-bottom:8px;font-size:12px">
        📎 <span id="attachName"></span> <button type="button" onclick="clearAttach()" style="background:none;border:none;color:var(--red);cursor:pointer">✕</button>
      </div>
      <form method="POST" action="{{ route('chat.send', $room) }}" enctype="multipart/form-data" style="display:flex;gap:6px;align-items:flex-end" id="chatForm">
        @csrf
        <input type="hidden" name="as" value="{{ $me->id }}">
        <input type="hidden" name="reply_to" id="replyToId">
        <button type="button" class="btn btn-outline" onclick="toggleEmoji()" title="ایموجی" style="padding:8px 12px">😊</button>
        <textarea name="body" id="msgBody" rows="2" placeholder="پیام خود را بنویسید..." style="flex:1"></textarea>
        <label class="btn btn-outline" style="cursor:pointer;margin:0;padding:8px 12px" title="پیوست: عکس، ویدیو، صوت، فایل">📎<input type="file" name="attachment" id="attachInput" style="display:none" onchange="showAttach(this)"></label>
        @php $chatS = \App\Models\ChatSetting::get(); @endphp
        @if($chatS->voice_enabled)
        <button type="button" class="btn btn-outline" id="voiceCancelBtn" onclick="cancelVoice()" title="لغو ضبط" style="padding:8px 10px;display:none;color:var(--red)">✕</button>
        <button type="button" class="btn btn-outline" id="voiceBtn" onclick="toggleVoice()" title="پیام صوتی" style="padding:8px 12px;min-width:44px">🎙</button>
        @endif
        <button class="btn btn-gold">ارسال</button>
      </form>
    </div>
  </div>

  {{-- ستون اعضا --}}
  <div class="chat-side">
    <div class="card">
      <div class="card-h">اعضا ({{ $room->members->count() }})</div>
      <div class="card-b" style="padding:10px">
        @php
          $myMember = $room->members->firstWhere('personnel_id', $me->id);
          $iManage = (auth()->check() && auth()->user()->hasPermission('*'))
              || ($myMember && in_array($myMember->role, ['owner', 'admin']));
        @endphp
        @foreach($room->members as $member)
        @php
          $seen = $member->personnel?->last_seen_at;
          $online = $seen && $seen->gt(now()->subMinutes(3));
        @endphp
        <div style="display:flex;justify-content:space-between;align-items:center;padding:7px 6px;border-bottom:1px dashed var(--border);font-size:13px">
          <span style="display:flex;align-items:center;gap:6px">
            <span style="width:9px;height:9px;border-radius:50%;background:{{ $online ? '#22c55e' : '#cbd5e1' }};flex-shrink:0" title="{{ $online ? 'آنلاین' : ($seen ? 'آخرین بازدید: ' . \Morilog\Jalali\Jalalian::fromDateTime($seen)->ago() : 'هرگز آنلاین نشده') }}"></span>
            <span>
              {{ $member->personnel->full_name ?? '' }}
              @if($member->role === 'owner')<span class="badge b-gold">سازنده</span>@endif
              @if($member->personnel_id === $me->id)<span style="font-size:10px;color:var(--muted)">(شما)</span>@endif
              <div style="font-size:10px;color:{{ $online ? '#16a34a' : 'var(--muted)' }}">
                {{ $online ? '● آنلاین' : ($seen ? 'آخرین بازدید ' . \Morilog\Jalali\Jalalian::fromDateTime($seen)->ago() : 'آفلاین') }}
              </div>
            </span>
          </span>
          @if($room->type === 'group' && $member->personnel_id !== $me->id && $iManage)
          <form method="POST" action="{{ route('chat.members.remove', [$room, $member->personnel_id]) }}" onsubmit="return confirm('حذف عضو از گروه؟')">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-danger">حذف</button>
          </form>
          @endif
          @if($room->type === 'group' && $member->personnel_id === $me->id && $member->role !== 'owner')
          <form method="POST" action="{{ route('chat.members.remove', [$room, $member->personnel_id]) }}" onsubmit="return confirm('از گروه خارج می‌شوید؟')">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-outline">خروج</button>
          </form>
          @endif
        </div>
        @endforeach

        @if($room->type === 'group' && $iManage)
        <form method="POST" action="{{ route('chat.members.add', $room) }}" style="display:flex;gap:6px;margin-top:12px">
          @csrf
          <select name="personnel_id" style="flex:1">
            @foreach($allPersonnel as $p)
              @if(!$room->members->contains('personnel_id', $p->id))
                <option value="{{ $p->id }}">{{ $p->full_name }}</option>
              @endif
            @endforeach
          </select>
          <button class="btn btn-sm btn-primary">+ عضو</button>
        </form>
        @endif
      </div>
    </div>

    <a class="btn btn-outline" href="{{ route('chat.index', ['as' => $me->id]) }}" style="width:100%;text-align:center;margin-bottom:10px">← بازگشت به گفتگوها</a>
    @if($iManage)
    <form method="POST" action="{{ route('chat.destroy', $room) }}" onsubmit="return confirm('بایگانی گفتگو؟ پیام‌ها حفظ می‌شوند.')">
      @csrf @method('DELETE')<input type="hidden" name="as" value="{{ $me->id }}">
      <button class="btn btn-danger" style="width:100%">🗄️ بایگانی گفتگو</button>
    </form>
    @endif
  </div>
</div>

{{-- مودال ویرایش پیام --}}
<div id="editModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:50;align-items:center;justify-content:center">
  <div class="card" style="width:460px;max-width:92vw;margin:0">
    <div class="card-h">ویرایش پیام <button class="btn btn-sm btn-outline" onclick="document.getElementById('editModal').style.display='none'">✕</button></div>
    <div class="card-b">
      <form method="POST" id="editForm">
        @csrf @method('PUT')
        <input type="hidden" name="as" value="{{ $me->id }}">
        <textarea name="body" id="editBody" rows="4" required></textarea>
        <p style="font-size:11.5px;color:var(--muted);margin:8px 0">⚠ متن فعلی به صورت خط‌خورده در تاریخچه پیام باقی می‌ماند و متن جدید کنار آن نمایش داده می‌شود.</p>
        <button class="btn btn-gold">ذخیره ویرایش</button>
      </form>
    </div>
  </div>
</div>

<script src="{{ asset('assets/vendor/lame.min.js') }}"></script>
<script>
const msgs = document.getElementById('msgs');
msgs.scrollTop = msgs.scrollHeight;

function editMsg(id, body) {
  document.getElementById('editForm').action = '{{ url("chat/messages") }}/' + id;
  document.getElementById('editBody').value = body || '';
  document.getElementById('editModal').style.display = 'flex';
}
function replyTo(id, text) {
  document.getElementById('replyToId').value = id;
  document.getElementById('replyText').textContent = text;
  document.getElementById('replyBar').style.display = 'block';
}
function cancelReply() {
  document.getElementById('replyToId').value = '';
  document.getElementById('replyBar').style.display = 'none';
}
/* ─── ایموجی (بدون CDN) ─── */
const EMOJIS = ['😀','😂','🤣','😊','😍','😘','🤗','🤔','😐','😴','😷','🤒','😎','🥳','😢','😭','😡','👍','👎','👌','✌️','🙏','👏','💪','🤝','❤️','💔','🔥','⭐','✅','❌','⚠️','📌','📞','🕐','💰','🎉','🌹','☀️','🌙','🚗','🏭','⚓','🐟','🍽','☕'];
const bar = document.getElementById('emojiBar');
EMOJIS.forEach(e => {
  const b = document.createElement('button');
  b.type = 'button'; b.textContent = e;
  b.style.cssText = 'background:none;border:none;font-size:21px;cursor:pointer;padding:2px';
  b.onclick = () => { const t = document.getElementById('msgBody'); t.value += e; t.focus(); };
  bar.appendChild(b);
});
function toggleEmoji() { bar.style.display = bar.style.display === 'none' ? 'flex' : 'none'; }
function showAttach(inp) {
  if (inp.files.length) {
    document.getElementById('attachName').textContent = inp.files[0].name + ' (' + (inp.files[0].size/1024/1024).toFixed(1) + ' MB)';
    document.getElementById('attachPreview').style.display = 'block';
  }
}
function clearAttach() {
  document.getElementById('attachInput').value = '';
  document.getElementById('attachPreview').style.display = 'none';
}

/* ─── ضبط پیام صوتی به سبک تلگرام ───
 * ۱) MediaRecorder (استاندارد مدرن — خروجی webm/ogg/mp4 بسته به مرورگر)
 * ۲) fallback: Web Audio + انکود MP3 محلی (lamejs) برای مرورگرهای قدیمی
 * رفتار تلگرامی: با توقف ضبط، ویس «بلافاصله خودکار ارسال» می‌شود؛
 * دکمه لغو ✕ حین ضبط برای انصراف. نیازمند HTTPS یا localhost. */
let mediaRec = null, mediaChunks = [], micStream = null;
let audioCtx = null, micSource = null, micProcessor = null, pcmChunks = [];
let recording = false, recCancelled = false, recStart = 0, recTimer = null, useFallback = false;

function recUI(on) {
  const btn = document.getElementById('voiceBtn');
  const cancel = document.getElementById('voiceCancelBtn');
  if (on) {
    btn.textContent = '⏺ 0:00';
    btn.style.background = '#fecaca'; btn.style.borderColor = '#dc2626'; btn.style.color = '#991b1b';
    btn.title = 'پایان ضبط و ارسال';
    cancel.style.display = '';
    recTimer = setInterval(() => {
      const t = Math.floor((Date.now() - recStart) / 1000);
      btn.textContent = '⏺ ' + Math.floor(t / 60) + ':' + String(t % 60).padStart(2, '0');
    }, 500);
  } else {
    clearInterval(recTimer);
    btn.textContent = '🎙'; btn.style.background = ''; btn.style.borderColor = ''; btn.style.color = '';
    btn.title = 'پیام صوتی'; btn.disabled = false;
    cancel.style.display = 'none';
  }
}

async function toggleVoice() {
  if (!recording) {
    if (!navigator.mediaDevices?.getUserMedia) {
      alert('مرورگر شما از ضبط صدا پشتیبانی نمی‌کند یا صفحه روی HTTPS نیست.\nراهکار: سامانه را با https باز کنید (روی هاست، SSL رایگان فعال کنید).');
      return;
    }
    try {
      micStream = await navigator.mediaDevices.getUserMedia({ audio: { channelCount: 1, echoCancellation: true, noiseSuppression: true } });
    } catch (e) {
      alert('دسترسی به میکروفن رد شد: ' + e.message + '\n(از آیکون قفل کنار آدرس، مجوز میکروفن را بدهید)');
      return;
    }
    recording = true; recCancelled = false; recStart = Date.now();

    // مسیر ۱: MediaRecorder استاندارد
    useFallback = typeof MediaRecorder === 'undefined';
    if (!useFallback) {
      /* (v5.14) فرمت بهینه: Opus 32kbps — کمترین حجم با کیفیت عالی گفتار
         (~240KB بر دقیقه؛ نصف قبلی). ترتیب: ogg/opus (فایرفاکس/کروم)،
         webm/opus (کروم/اج/اندروید)، mp4/aac (سافاری iOS). */
      const mimes = ['audio/ogg;codecs=opus', 'audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', ''];
      const mime = mimes.find(m => m === '' || MediaRecorder.isTypeSupported(m)) ?? '';
      try {
        mediaRec = mime ? new MediaRecorder(micStream, { mimeType: mime, audioBitsPerSecond: 32000 })
                        : new MediaRecorder(micStream);
        mediaChunks = [];
        mediaRec.ondataavailable = e => { if (e.data.size) mediaChunks.push(e.data); };
        mediaRec.onstop = () => finishVoice();
        mediaRec.start(250);
      } catch (e) { useFallback = true; }
    }
    // مسیر ۲: fallback — PCM خام + انکود MP3 با lamejs
    if (useFallback) {
      audioCtx = new (window.AudioContext || window.webkitAudioContext)();
      micSource = audioCtx.createMediaStreamSource(micStream);
      micProcessor = audioCtx.createScriptProcessor(4096, 1, 1);
      pcmChunks = [];
      micProcessor.onaudioprocess = e => { if (recording) pcmChunks.push(new Float32Array(e.inputBuffer.getChannelData(0))); };
      micSource.connect(micProcessor);
      micProcessor.connect(audioCtx.destination);
    }
    recUI(true);
  } else {
    stopVoice(false);
  }
}

function cancelVoice() { stopVoice(true); }

function stopVoice(cancelled) {
  recording = false; recCancelled = cancelled;
  document.getElementById('voiceBtn').disabled = true;
  if (!useFallback && mediaRec && mediaRec.state !== 'inactive') {
    mediaRec.stop(); // → onstop → finishVoice
  } else {
    finishVoice();
  }
}

function finishVoice() {
  try { micStream?.getTracks().forEach(t => t.stop()); } catch (e) {}
  let blob = null, ext = 'webm';
  if (!recCancelled) {
    if (!useFallback && mediaChunks.length) {
      const mime = mediaRec?.mimeType || 'audio/webm';
      blob = new Blob(mediaChunks, { type: mime });
      ext = mime.includes('ogg') ? 'ogg' : (mime.includes('mp4') ? 'm4a' : 'webm');
    } else if (useFallback && pcmChunks.length) {
      const sr = audioCtx?.sampleRate || 44100;
      try { blob = encodeMp3(pcmChunks, sr); ext = 'mp3'; } catch (e) { alert('خطای تبدیل MP3: ' + e.message); }
    }
  }
  if (useFallback) {
    try { micProcessor?.disconnect(); micSource?.disconnect(); audioCtx?.close(); } catch (e) {}
  }
  mediaRec = null; mediaChunks = []; pcmChunks = [];
  recUI(false);

  if (recCancelled || !blob || blob.size < 500) return; // لغو یا ضبط خیلی کوتاه

  // رفتار تلگرامی: ارسال خودکار بلافاصله
  const file = new File([blob], 'voice-' + Date.now() + '.' + ext, { type: blob.type });
  const dt = new DataTransfer();
  dt.items.add(file);
  const input = document.getElementById('attachInput');
  input.files = dt.files;
  showAttach(input);
  document.getElementById('chatForm').submit();
}

/* تبدیل PCM Float32 به MP3 با lamejs (mono 64kbps) — fallback مرورگرهای قدیمی */
function encodeMp3(chunks, sampleRate) {
  const total = chunks.reduce((n, c) => n + c.length, 0);
  const pcm = new Int16Array(total);
  let off = 0;
  for (const c of chunks) {
    for (let i = 0; i < c.length; i++) {
      const v = Math.max(-1, Math.min(1, c[i]));
      pcm[off++] = v < 0 ? v * 0x8000 : v * 0x7FFF;
    }
  }
  const enc = new lamejs.Mp3Encoder(1, sampleRate, 32); // 32kbps mono — کم‌حجم با کیفیت گفتار عالی
  const out = [];
  const block = 1152;
  for (let i = 0; i < pcm.length; i += block) {
    const buf = enc.encodeBuffer(pcm.subarray(i, i + block));
    if (buf.length) out.push(new Int8Array(buf));
  }
  const end = enc.flush();
  if (end.length) out.push(new Int8Array(end));
  return new Blob(out, { type: 'audio/mpeg' });
}

/* ⚡ بروزرسانی زنده (v5.21): polling سبک ۴ ثانیه‌ای — فقط شناسه آخرین پیام چک می‌شود
 * (پاسخ چندبایتی؛ فشار سرور تقریباً صفر) و فقط وقتی پیام جدید آمد، صفحه رفرش می‌شود.
 * جایگزین امن WebSocket برای هاست اشتراکی — تجربه نزدیک به آنی. */
const LAST_MSG_ID = {{ $messages->last()->id ?? 0 }};
setInterval(async () => {
  const t = document.getElementById('msgBody');
  if (recording || t.value || document.getElementById('attachInput').files.length > 0) return;
  try {
    const res = await fetch('{{ route('chat.lastid', $room) }}', { headers: { 'Accept': 'application/json' } });
    if (!res.ok) return;
    const data = await res.json();
    if (data.last_id > LAST_MSG_ID) location.reload();
  } catch (e) { /* آفلاین موقت — تلاش بعدی */ }
}, 4000);
</script>
@endsection
