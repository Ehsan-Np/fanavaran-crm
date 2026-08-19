@extends('layouts.app')
@section('title', 'گفتگو: ' . $thread->subject)
@section('content')

<div style="margin-bottom:14px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
  <a href="{{ route('cthreads.index') }}" class="btn btn-sm btn-outline">→ صندوق گفتگوها</a>
  <span class="badge {{ $thread->status == 'open' ? 'b-green' : 'b-gray' }}">{{ $thread->status == 'open' ? 'باز' : 'بسته' }}</span>
  <form method="POST" action="{{ route('cthreads.status', $thread) }}" style="display:inline">@csrf
    <input type="hidden" name="status" value="{{ $thread->status == 'open' ? 'closed' : 'open' }}">
    <button class="btn btn-sm btn-outline">{{ $thread->status == 'open' ? '🔒 بستن گفتگو' : '🔓 بازکردن' }}</button>
  </form>
  <form method="POST" action="{{ route('cthreads.destroy', $thread) }}" style="display:inline" onsubmit="return confirm('گفتگو با همه پیام‌ها حذف شود؟')">
    @csrf @method('DELETE')<button class="btn btn-sm btn-danger">🗑 حذف</button>
  </form>
</div>

<div class="grid g2" style="grid-template-columns: 1fr 360px">
  <div class="card" style="align-self:flex-start;display:flex;flex-direction:column">
    <div class="card-h">💬 {{ $thread->subject }} — {{ $thread->partyName() }}</div>
    <div class="card-b" style="background:#f4f6f9;display:flex;flex-direction:column;gap:10px;max-height:60vh;overflow-y:auto">
      @forelse($thread->messages as $msg)
      <div style="display:flex;{{ $msg->sender_type === 'staff' ? 'justify-content:flex-start' : 'justify-content:flex-end' }}">
        <div style="max-width:75%;background:{{ $msg->sender_type === 'staff' ? 'var(--navy)' : '#fff' }};color:{{ $msg->sender_type === 'staff' ? '#fff' : 'var(--text)' }};border:1px solid var(--border);border-radius:10px;padding:9px 13px;font-size:13px">
          <div style="font-size:10.5px;font-weight:700;margin-bottom:3px;{{ $msg->sender_type === 'staff' ? 'color:#c9d8ea' : 'color:var(--navy)' }}">
            {{ $msg->sender_type === 'staff' ? ($msg->personnel->full_name ?? 'تیم پشتیبانی') : $thread->partyName() }}
          </div>
          <div style="white-space:pre-wrap">{{ $msg->body }}</div>
          <div style="font-size:9.5px;opacity:.65;margin-top:3px;direction:ltr;text-align:left">
            {{ \Morilog\Jalali\Jalalian::fromDateTime($msg->created_at)->format('Y/m/d H:i') }} {{ $msg->read_at ? '✓✓' : '✓' }}
          </div>
        </div>
      </div>
      @empty
      <div style="text-align:center;color:var(--muted);padding:20px">پیامی نیست — اولین پیام را بفرستید.</div>
      @endforelse
    </div>
    <div class="card-b" style="border-top:1px solid var(--border)">
      <form method="POST" action="{{ route('cthreads.reply', $thread) }}">
        @csrf
        <div style="display:flex;gap:8px;align-items:flex-end">
          <textarea name="body" rows="2" required placeholder="پاسخ به مشتری..." style="flex:1"></textarea>
          <button class="btn btn-gold">📨 ارسال</button>
        </div>
      </form>
    </div>
  </div>

  <div style="align-self:flex-start">
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">🔗 لینک مشتری</div>
      <div class="card-b" style="font-size:12px">
        @php
          $pubUrl = route('cthreads.public', $thread->token);
          $shareText = rawurlencode("گفتگوی پشتیبانی " . \App\Services\Branding::get('company_name') . " — {$thread->subject}\n{$pubUrl}");
          $phone = preg_replace('/\D/', '', (string) ($thread->guest_phone ?: ($thread->customer->mobile ?? '')));
          $waPhone = $phone ? ('98' . ltrim($phone, '0')) : '';
        @endphp
        <input readonly value="{{ $pubUrl }}" onclick="this.select()" style="width:100%;direction:ltr;font-size:11px">
        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px">
          <a class="btn btn-sm" style="background:#25D366;color:#fff" target="_blank" rel="noopener" href="https://wa.me/{{ $waPhone }}?text={{ $shareText }}">💬 واتساپ</a>
          <a class="btn btn-sm" style="background:#2AABEE;color:#fff" target="_blank" rel="noopener" href="https://t.me/share/url?url={{ rawurlencode($pubUrl) }}&text={{ rawurlencode($thread->subject) }}">✈️ تلگرام</a>
          <button type="button" class="btn btn-sm btn-outline" onclick="navigator.clipboard.writeText('{{ $pubUrl }}');this.textContent='✓'">📋 کپی</button>
        </div>
        <div style="color:var(--muted);margin-top:6px">مشتری با این لینک بدون نصب برنامه، در مرورگر گفتگو می‌کند.</div>
      </div>
    </div>

    <div class="card">
      <div class="card-h">⚙️ مسئول گفتگو</div>
      <div class="card-b">
        <form method="POST" action="{{ route('cthreads.assign', $thread) }}">
          @csrf
          <select name="assigned_to" onchange="this.form.submit()">
            <option value="">— بدون مسئول —</option>
            @foreach($personnel as $p)
              <option value="{{ $p->id }}" @selected($thread->assigned_to == $p->id)>{{ $p->full_name }}</option>
            @endforeach
          </select>
        </form>
        <div style="font-size:12px;color:var(--muted);margin-top:8px;line-height:2">
          طرف گفتگو: <strong>{{ $thread->partyName() }}</strong><br>
          @if($thread->guest_phone)موبایل: {{ $thread->guest_phone }}<br>@endif
          ایجاد: {{ \Morilog\Jalali\Jalalian::fromDateTime($thread->created_at)->format('Y/m/d H:i') }}
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
