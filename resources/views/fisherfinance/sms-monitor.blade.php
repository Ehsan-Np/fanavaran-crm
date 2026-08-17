@extends('layouts.app')
@section('title', 'مانیتور پیامک بانکی — ثبت خودکار واریزی صیادان')
@section('content')

<div class="card" style="background:#f0f7ff;border-color:#b8d4f0">
  <div class="card-b" style="font-size:13px;line-height:2.1">
    <strong>📲 نحوه کار:</strong> پیامک‌های بانکیِ خط <strong>مدیرعامل، ذیحساب، حسابدار یا هر شخص دلخواه</strong> به صورت خودکار خوانده و پردازش می‌شوند.
    <br>۱) خط موردنظر را پایین ثبت کنید — یک <strong>آدرس وب‌هوک اختصاصی</strong> می‌گیرید.
    ۲) روی گوشی همان شخص، اپ رایگان <strong>SMS Forwarder</strong> (یا Tasker/Macrodroid) را نصب و آدرس وب‌هوک را در آن قرار دهید تا هر پیامک بانکی خودکار به سامانه ارسال شود.
    ۳) پارسر مبلغ، بانک، حساب، پیگیری و تاریخ را استخراج و <strong>صیاد را با شماره حساب یا نام تطبیق</strong> می‌دهد.
    ۴) بسته به تنظیم شما: ثبت کاملاً خودکار یا صف «در انتظار تایید».
    <br>مسیر جایگزین: متن پیامک را در باکس پایین <strong>paste</strong> کنید — بدون نیاز به اپ.
  </div>
</div>

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  <div>
    <div class="card">
      <div class="card-h">ثبت خط مانیتورشده جدید</div>
      <div class="card-b">
        <form method="POST" action="{{ route('fisherfinance.sms.sources.store') }}">
          @csrf
          <div style="display:grid;gap:10px">
            <div><label>نام صاحب خط *</label><input name="owner_name" placeholder="مثلاً: مدیرعامل / ذیحساب / حسابدار" required></div>
            <div><label>شماره موبایل خط *</label><input name="phone" placeholder="0917..." required></div>
            <label style="display:flex;gap:8px;align-items:center;margin:0;font-weight:400;cursor:pointer">
              <input type="checkbox" name="auto_match" value="1" checked style="width:auto"> تطبیق خودکار صیاد (با شماره حساب / نام)
            </label>
            <label style="display:flex;gap:8px;align-items:center;margin:0;font-weight:400;cursor:pointer">
              <input type="checkbox" name="auto_register" value="1" style="width:auto"> ثبت کاملاً خودکار واریزی (بدون تایید دستی)
            </label>
            <button class="btn btn-gold">ثبت خط و دریافت وب‌هوک</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-h">📋 چسباندن دستی پیامک بانک</div>
      <div class="card-b">
        <form method="POST" action="{{ route('fisherfinance.sms.paste') }}">
          @csrf
          <textarea name="body" rows="4" placeholder="بانک ملت&#10;برداشت: 25,000,000 ریال&#10;حساب: 44557711&#10;پیگیری: 118822&#10;1405/05/20 - 11:30" required></textarea>
          <button class="btn btn-primary" style="margin-top:8px">پردازش پیامک</button>
        </form>
      </div>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-h">خط‌های مانیتورشده ({{ $sources->count() }})</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>صاحب خط</th><th>شماره</th><th>وب‌هوک اختصاصی</th><th>پیامک</th><th>تنظیمات</th><th></th></tr>
          @forelse($sources as $src)
          <tr>
            <td><strong>{{ $src->owner_name }}</strong></td>
            <td>{{ $src->phone }}</td>
            <td style="direction:ltr;text-align:left;font-size:10.5px;max-width:200px;word-break:break-all">{{ url('/api/sms-webhook/' . $src->api_token) }}</td>
            <td>{{ $src->messages_count }}</td>
            <td>
              <form method="POST" action="{{ route('fisherfinance.sms.sources.update', $src) }}" style="display:grid;gap:3px;font-size:11px">
                @csrf @method('PUT')
                <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="active" value="1" @checked($src->active) style="width:auto">فعال</label>
                <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="auto_match" value="1" @checked($src->auto_match) style="width:auto">تطبیق خودکار</label>
                <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="auto_register" value="1" @checked($src->auto_register) style="width:auto">ثبت خودکار</label>
                <button class="btn btn-sm btn-outline">ذخیره</button>
              </form>
            </td>
            <td>
              <form method="POST" action="{{ route('fisherfinance.sms.sources.destroy', $src) }}" onsubmit="return confirm('حذف خط؟')">
                @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
              </form>
            </td>
          </tr>
          @empty
          <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:26px">خطی ثبت نشده</td></tr>
          @endforelse
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-h">صندوق پیامک‌های دریافتی (۶۰ مورد اخیر)</div>
      <div class="card-b" style="padding:0;overflow-x:auto;max-height:500px;overflow-y:auto">
        <table>
          <tr><th>زمان</th><th>متن</th><th>مبلغ استخراجی</th><th>صیاد تطبیقی</th><th>وضعیت</th><th>اقدام</th></tr>
          @forelse($messages as $sms)
          <tr>
            <td style="font-size:11px;white-space:nowrap">{{ \Morilog\Jalali\Jalalian::fromDateTime($sms->received_at)->format('m/d H:i') }}<br><span style="color:var(--muted)">{{ $sms->source->owner_name ?? 'paste' }}</span></td>
            <td style="font-size:11px;max-width:220px">{{ Str::limit($sms->body, 90) }}</td>
            <td class="money">{{ $sms->parsed_amount ? number_format((float)$sms->parsed_amount) : '—' }}<br><span style="font-size:10px;color:var(--muted)">{{ $sms->parsed_bank }}</span></td>
            <td>{{ $sms->matchedFisherman->name ?? '—' }}</td>
            <td><span class="badge {{ $sms->status=='registered'?'b-green':($sms->status=='failed'||$sms->status=='ignored'?'b-red':'b-gold') }}">{{ \App\Models\IncomingSms::statusLabel($sms->status) }}</span></td>
            <td style="min-width:170px">
              @if(in_array($sms->status, ['parsed', 'matched', 'pending_review']) && $sms->parsed_amount)
              <form method="POST" action="{{ route('fisherfinance.sms.confirm', $sms) }}" style="display:flex;gap:4px">
                @csrf
                <select name="fisherman_id" style="font-size:11px;flex:1" required>
                  @foreach($fishermen as $f)<option value="{{ $f->id }}" @selected($sms->matched_fisherman_id == $f->id)>{{ $f->name }}</option>@endforeach
                </select>
                <button class="btn btn-sm btn-gold">✓ ثبت</button>
              </form>
              <form method="POST" action="{{ route('fisherfinance.sms.ignore', $sms) }}" style="margin-top:3px">
                @csrf<button class="btn btn-sm btn-outline" style="width:100%">نادیده بگیر</button>
              </form>
              @else — @endif
            </td>
          </tr>
          @empty
          <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:26px">پیامکی دریافت نشده</td></tr>
          @endforelse
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
