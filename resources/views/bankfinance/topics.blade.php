@extends('layouts.app')
@section('title', 'موضوعات گردش بانکی و هزینه')
@section('content')

<div style="margin-bottom:14px"><a href="{{ route('bankfinance.index') }}" class="btn btn-sm btn-outline">→ صورتحساب‌های بانکی</a></div>

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">🏷 موضوع جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('bankfinance.topics.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>نام موضوع *</label><input name="name" required placeholder="پیش‌پرداخت ماهی / کرایه حمل / مساعده / ..."></div>
          <div><label>مخصوص نوع طرف</label>
            <select name="link_type">
              <option value="">🌐 عمومی (همه)</option>
              <option value="fisherman">🎣 صیاد</option>
              <option value="driver">🚛 راننده</option>
              <option value="personnel">👤 پرسنل</option>
              <option value="pettycash">💼 تنخواه‌دار</option>
              <option value="purchase">🛍 خرید کالا</option>
            </select>
          </div>
          <div><label>حساب معین حسابداری (برای سند خودکار)</label>
            <select name="gl_code">
              <option value="">— بدون سند —</option>
              @foreach($accounts as $a)<option value="{{ $a->code }}">{{ $a->code }} — {{ $a->name }}</option>@endforeach
            </select>
          </div>
          <button class="btn btn-gold">ثبت موضوع</button>
        </div>
      </form>
      <div class="alert" style="background:#eef4ff;border:1px solid #bcd0f7;color:#1e3a5f;font-size:11.5px;margin-top:10px;line-height:2">
        موضوعات کاملاً قابل ایجاد/ویرایش هستند — هنگام اتصال گردش بانکی یا هزینه تنخواه، فقط موضوعات «عمومی + مخصوص همان نوع طرف» نمایش داده می‌شوند.
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">موضوعات موجود <span class="badge b-gold">{{ $topics->count() }}</span></div>
    <div class="card-b" style="padding:0">
      @foreach($topics as $tp)
      <details style="border-bottom:1px solid var(--border)">
        <summary style="padding:11px 16px;cursor:pointer;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
          <strong>{{ $tp->name }}</strong>
          <span class="badge b-blue">{{ ['fisherman'=>'🎣 صیاد','driver'=>'🚛 راننده','personnel'=>'👤 پرسنل','pettycash'=>'💼 تنخواه','purchase'=>'🛍 خرید'][$tp->link_type] ?? '🌐 عمومی' }}</span>
          @if($tp->gl_code)<span class="badge b-gray">معین {{ $tp->gl_code }}</span>@endif
          @unless($tp->active)<span class="badge b-red">غیرفعال</span>@endunless
        </summary>
        <div style="padding:0 16px 14px">
          <form method="POST" action="{{ route('bankfinance.topics.update', $tp) }}">
            @csrf @method('PUT')
            <div style="display:grid;gap:8px">
              <div style="display:flex;gap:8px;flex-wrap:wrap">
                <div style="flex:2;min-width:160px"><label>نام</label><input name="name" value="{{ $tp->name }}" required></div>
                <div style="flex:1;min-width:120px"><label>نوع طرف</label>
                  <select name="link_type">
                    <option value="">🌐 عمومی</option>
                    @foreach(['fisherman'=>'🎣 صیاد','driver'=>'🚛 راننده','personnel'=>'👤 پرسنل','pettycash'=>'💼 تنخواه','purchase'=>'🛍 خرید'] as $lv=>$ll)
                      <option value="{{ $lv }}" @selected($tp->link_type==$lv)>{{ $ll }}</option>
                    @endforeach
                  </select>
                </div>
                <div style="flex:1;min-width:170px"><label>حساب معین</label>
                  <select name="gl_code">
                    <option value="">— بدون سند —</option>
                    @foreach($accounts as $a)<option value="{{ $a->code }}" @selected($tp->gl_code==$a->code)>{{ $a->code }} — {{ $a->name }}</option>@endforeach
                  </select>
                </div>
              </div>
              <div style="display:flex;gap:8px;align-items:center">
                <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="active" value="1" @checked($tp->active) style="width:auto"> فعال</label>
                <button class="btn btn-sm btn-primary">💾 ذخیره</button>
              </div>
            </div>
          </form>
          <form method="POST" action="{{ route('bankfinance.topics.destroy', $tp) }}" style="margin-top:6px" onsubmit="return confirm('حذف موضوع «{{ $tp->name }}»؟')">
            @csrf @method('DELETE')<button class="btn btn-sm btn-danger">🗑 حذف</button>
          </form>
        </div>
      </details>
      @endforeach
    </div>
  </div>
</div>
@endsection
