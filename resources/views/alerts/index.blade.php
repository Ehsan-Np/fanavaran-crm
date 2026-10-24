@extends('layouts.app')
@section('title', '🔔 اعلان‌های من')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px">
  <h2 style="margin:0">🔔 اعلان‌های من @if($unread)<span style="background:#c0392b;color:#fff;border-radius:12px;padding:1px 10px;font-size:13px">{{ $unread }} نخوانده</span>@endif</h2>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <a href="{{ route('alerts.index') }}" class="btn {{ $filter === 'all' ? '' : 'btn-outline' }}">همه</a>
    <a href="{{ route('alerts.index', ['filter' => 'unread']) }}" class="btn {{ $filter === 'unread' ? '' : 'btn-outline' }}">نخوانده‌ها</a>
    @if($unread)
    <form method="post" action="{{ route('alerts.read-all') }}" style="display:inline">@csrf
      <button class="btn btn-outline">✓ خواندن همه</button>
    </form>
    @endif
    <form method="post" action="{{ route('alerts.clear-read') }}" style="display:inline"
          onsubmit="return confirm('اعلان‌های خوانده‌شده حذف شوند؟')">@csrf
      <button class="btn btn-outline">🗑 پاکسازی خوانده‌شده‌ها</button>
    </form>
  </div>
</div>

@if(session('ok'))<div class="alert alert-ok">{{ session('ok') }}</div>@endif

@forelse($alerts as $a)
  <div style="background:{{ $a->read_at ? '#fff' : '#eef6ff' }};border:1px solid {{ $a->read_at ? '#e2e8f0' : '#aed6f1' }};border-radius:10px;padding:12px 16px;margin-bottom:8px;display:flex;gap:12px;align-items:flex-start">
    <span style="font-size:20px">{{ $a->icon() }}</span>
    <div style="flex:1;min-width:0">
      <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap">
        <b>{{ $a->title }}</b>
        <small style="color:#7f8c9b;white-space:nowrap">{{ $a->jdt }}</small>
      </div>
      @if($a->body)<div style="color:#4a5568;font-size:13px;margin-top:4px;white-space:pre-line">{{ $a->body }}</div>@endif
      <div style="margin-top:6px;display:flex;gap:8px">
        @if($a->url || !$a->read_at)
        <form method="post" action="{{ route('alerts.read', $a) }}">@csrf
          <button class="btn btn-sm {{ $a->url ? '' : 'btn-outline' }}">{{ $a->url ? '👁 مشاهده' : '✓ خواندم' }}</button>
        </form>
        @endif
      </div>
    </div>
  </div>
@empty
  <div style="background:#fff;border:1px dashed #cbd5e0;border-radius:10px;padding:40px;text-align:center;color:#7f8c9b">
    {{ $filter === 'unread' ? 'اعلان نخوانده‌ای ندارید ✓' : 'هنوز اعلانی ندارید — رویدادهای مهم سامانه (تایید هزینه، درخواست جدید، سررسید چک و …) اینجا نمایش داده می‌شوند.' }}
  </div>
@endforelse

{{ $alerts->links() }}
@endsection
