@extends('layouts.app')
@section('title', 'ارزیابی ' . ($review->personnel->full_name ?? ''))
@section('content')

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:center">
  <a href="{{ route('hrpro.reviews') }}" class="btn btn-sm btn-outline">→ فهرست ارزیابی‌ها</a>
  <span class="badge b-gold" style="font-size:13px">📋 {{ $review->personnel->full_name ?? '' }} — {{ is_numeric($review->period) ? \App\Models\Payslip::monthName((int)$review->period) : $review->period }} {{ $review->year }}</span>
  <span class="badge {{ $review->total_score >= 4 ? 'b-green' : ($review->total_score >= 3 ? 'b-gold' : 'b-red') }}" style="font-size:13px">نمره: {{ $review->total_score + 0 }} از ۵</span>
  @if($review->jobDescription)<span class="badge b-blue">شرح وظایف: {{ $review->jobDescription->title }}</span>@endif
  <span style="margin-inline-start:auto;display:flex;gap:6px">
    <form method="POST" action="{{ route('hrpro.reviews.finalize', $review) }}">@csrf
      <button class="btn btn-sm {{ $review->status=='final'?'btn-outline':'btn-gold' }}">{{ $review->status=='final' ? '↩ بازگشت به پیش‌نویس' : '✔ نهایی‌سازی' }}</button>
    </form>
    <form method="POST" action="{{ route('hrpro.reviews.destroy', $review) }}" onsubmit="return confirm('حذف ارزیابی؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">🗑</button></form>
  </span>
</div>

<form method="POST" action="{{ route('hrpro.reviews.scores', $review) }}">
  @csrf
  <div class="card">
    <div class="card-h">معیارها و نمره‌دهی (۰ تا ۵)
      @if($review->status !== 'final')<button class="btn btn-sm btn-gold">💾 ذخیره نمرات</button>@endif
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>معیار</th><th style="width:90px">نمره</th><th style="width:80px">وزن</th><th>یادداشت</th></tr>
        @foreach($review->items as $item)
        <tr>
          <td style="font-size:12.5px">{{ $item->criterion }}</td>
          <td><input name="scores[{{ $item->id }}]" type="number" step="0.5" min="0" max="5" value="{{ $item->score + 0 }}" @disabled($review->status=='final') style="max-width:75px"></td>
          <td><input name="weights[{{ $item->id }}]" type="number" step="0.5" min="0.5" value="{{ $item->weight + 0 }}" @disabled($review->status=='final') style="max-width:65px"></td>
          <td><input name="notes[{{ $item->id }}]" value="{{ $item->note }}" @disabled($review->status=='final') placeholder="..."></td>
        </tr>
        @endforeach
      </table>
    </div>
    <div class="card-b" style="border-top:1px dashed var(--border)">
      <div style="display:grid;grid-template-columns:1fr 260px;gap:10px">
        <div><label>جمع‌بندی ارزیاب</label><textarea name="summary" rows="2" @disabled($review->status=='final')>{{ $review->summary }}</textarea></div>
        <div><label>💰 پیشنهاد پاداش (ریال) — قابل‌اعمال در «پاداش تولید» فیش</label>
          <input name="bonus_suggestion" type="number" min="0" value="{{ (float)$review->bonus_suggestion + 0 }}" @disabled($review->status=='final')>
        </div>
      </div>
    </div>
  </div>
</form>
@endsection
