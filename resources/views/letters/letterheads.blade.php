@extends('layouts.app')
@section('title', 'سربرگ‌ها و مختصات چاپ')
@section('content')

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="font-size:13px;line-height:2">
    📐 <strong>روش کالیبراسیون دقیق:</strong> سربرگ را ثبت کنید ← از دکمه «کالیبراسیون» شبکه میلی‌متری را روی یک سربرگ آزمایشی چاپ کنید (Scale=100%، Margins=None) ← با خط‌کش محل دقیق شماره/تاریخ/متن را از <strong>لبه راست و بالای کاغذ به میلی‌متر</strong> اندازه بگیرید ← مختصات را اینجا وارد کنید. از این پس متن همیشه دقیقاً در محل درست چاپ می‌شود.
  </div>
</div>

<div class="grid g2" style="grid-template-columns: 440px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت سربرگ جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('letters.letterheads.store') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:10px">
          <div style="display:flex;gap:8px">
            <div style="flex:2"><label>نام سربرگ *</label><input name="name" placeholder="سربرگ اصلی شرکت" required></div>
            <div style="flex:1"><label>سایز *</label><select name="paper_size"><option value="A4">A4</option><option value="A5">A5</option></select></div>
          </div>
          <div><label>تصویر اسکن سربرگ (فقط برای پیش‌نمایش — چاپ نمی‌شود)</label><input type="file" name="image" accept="image/*"></div>
          <fieldset style="border:1px solid var(--border);border-radius:8px;padding:10px">
            <legend style="font-size:12px;color:var(--muted);padding:0 6px">مختصات میلی‌متری (X از لبه راست، Y از بالا)</legend>
            <div class="frm" style="grid-template-columns:1fr 1fr 1fr 1fr;gap:8px">
              <div><label>شماره X</label><input name="number_x" type="number" step="0.5" value="25" required></div>
              <div><label>شماره Y</label><input name="number_y" type="number" step="0.5" value="28" required></div>
              <div><label>تاریخ X</label><input name="date_x" type="number" step="0.5" value="25" required></div>
              <div><label>تاریخ Y</label><input name="date_y" type="number" step="0.5" value="35" required></div>
              <div><label>پیوست X</label><input name="attachment_x" type="number" step="0.5" value="25" required></div>
              <div><label>پیوست Y</label><input name="attachment_y" type="number" step="0.5" value="42" required></div>
              <div><label>متن از بالا</label><input name="body_top" type="number" step="0.5" value="55" required></div>
              <div><label>حاشیه راست</label><input name="body_right" type="number" step="0.5" value="20" required></div>
              <div><label>حاشیه چپ</label><input name="body_left" type="number" step="0.5" value="20" required></div>
              <div><label>حاشیه پایین</label><input name="body_bottom" type="number" step="0.5" value="40" required></div>
              <div><label>امضا Y (0=بعد متن)</label><input name="signature_y" type="number" step="0.5" value="0"></div>
              <div><label>QR X</label><input name="qr_x" type="number" step="0.5" value="170" required></div>
              <div><label>QR Y</label><input name="qr_y" type="number" step="0.5" value="260" required></div>
              <div><label>QR سایز</label><input name="qr_size" type="number" step="0.5" value="18" required></div>
              <div><label>فونت (pt)</label><input name="font_size" type="number" step="0.5" value="14" required></div>
              <div><label>فاصله خطوط</label><input name="line_height" type="number" step="0.1" value="2" required></div>
            </div>
          </fieldset>
          <button class="btn btn-gold">ثبت سربرگ</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">سربرگ‌های ثبت‌شده ({{ $letterheads->count() }})</div>
    <div class="card-b">
      @forelse($letterheads as $lh)
      <details style="border:1px solid var(--border);border-radius:8px;margin-bottom:12px;padding:12px">
        <summary style="cursor:pointer;font-weight:700;color:var(--navy)">
          {{ $lh->name }} <span class="badge b-blue">{{ $lh->paper_size }}</span>
          <span class="badge {{ $lh->active?'b-green':'b-gray' }}">{{ $lh->active?'فعال':'غیرفعال' }}</span>
          — {{ $lh->letters_count }} نامه
          <a class="btn btn-sm btn-gold" href="{{ route('letters.letterheads.calibrate', $lh) }}" target="_blank" style="float:left">📐 کالیبراسیون</a>
        </summary>
        <form method="POST" action="{{ route('letters.letterheads.update', $lh) }}" enctype="multipart/form-data" style="margin-top:12px">
          @csrf @method('PUT')
          <div class="frm" style="grid-template-columns:repeat(4,1fr);gap:8px">
            <div style="grid-column:span 2"><label>نام</label><input name="name" value="{{ $lh->name }}" required></div>
            <div><label>سایز</label><select name="paper_size"><option value="A4" @selected($lh->paper_size=='A4')>A4</option><option value="A5" @selected($lh->paper_size=='A5')>A5</option></select></div>
            <div><label>وضعیت</label><select name="active"><option value="1" @selected($lh->active)>فعال</option><option value="0" @selected(!$lh->active)>غیرفعال</option></select></div>
            <div><label>شماره X</label><input name="number_x" type="number" step="0.5" value="{{ $lh->number_x+0 }}" required></div>
            <div><label>شماره Y</label><input name="number_y" type="number" step="0.5" value="{{ $lh->number_y+0 }}" required></div>
            <div><label>تاریخ X</label><input name="date_x" type="number" step="0.5" value="{{ $lh->date_x+0 }}" required></div>
            <div><label>تاریخ Y</label><input name="date_y" type="number" step="0.5" value="{{ $lh->date_y+0 }}" required></div>
            <div><label>پیوست X</label><input name="attachment_x" type="number" step="0.5" value="{{ $lh->attachment_x+0 }}" required></div>
            <div><label>پیوست Y</label><input name="attachment_y" type="number" step="0.5" value="{{ $lh->attachment_y+0 }}" required></div>
            <div><label>متن از بالا</label><input name="body_top" type="number" step="0.5" value="{{ $lh->body_top+0 }}" required></div>
            <div><label>حاشیه راست</label><input name="body_right" type="number" step="0.5" value="{{ $lh->body_right+0 }}" required></div>
            <div><label>حاشیه چپ</label><input name="body_left" type="number" step="0.5" value="{{ $lh->body_left+0 }}" required></div>
            <div><label>حاشیه پایین</label><input name="body_bottom" type="number" step="0.5" value="{{ $lh->body_bottom+0 }}" required></div>
            <div><label>امضا Y</label><input name="signature_y" type="number" step="0.5" value="{{ $lh->signature_y+0 }}"></div>
            <div><label>QR X</label><input name="qr_x" type="number" step="0.5" value="{{ $lh->qr_x+0 }}" required></div>
            <div><label>QR Y</label><input name="qr_y" type="number" step="0.5" value="{{ $lh->qr_y+0 }}" required></div>
            <div><label>QR سایز</label><input name="qr_size" type="number" step="0.5" value="{{ $lh->qr_size+0 }}" required></div>
            <div><label>فونت pt</label><input name="font_size" type="number" step="0.5" value="{{ $lh->font_size+0 }}" required></div>
            <div><label>فاصله خطوط</label><input name="line_height" type="number" step="0.1" value="{{ $lh->line_height+0 }}" required></div>
            <div style="grid-column:span 2"><label>تصویر جدید سربرگ</label><input type="file" name="image" accept="image/*"></div>
          </div>
          <div style="margin-top:10px;display:flex;gap:8px">
            <button class="btn btn-primary btn-sm">ذخیره تغییرات</button>
        </form>
            <form method="POST" action="{{ route('letters.letterheads.destroy', $lh) }}" onsubmit="return confirm('حذف سربرگ؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </div>
      </details>
      @empty
      <div style="text-align:center;color:var(--muted);padding:26px">سربرگی ثبت نشده</div>
      @endforelse
    </div>
  </div>
</div>
@endsection
