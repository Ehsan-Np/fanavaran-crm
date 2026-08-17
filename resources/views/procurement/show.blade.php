@extends('layouts.app')
@section('title', 'پرونده تامین‌کننده — ' . $supplier->name)
@section('content')

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  {{-- مشخصات و ویرایش --}}
  <div style="display:grid;gap:14px;align-self:flex-start">
    <div class="card" style="margin:0">
      <div class="card-h">🏪 {{ $supplier->name }} <span style="font-size:11px;color:var(--muted)">({{ $supplier->kind_label }})</span></div>
      <div class="card-b">
        <form method="POST" action="{{ route('suppliers.update', $supplier) }}">
          @csrf @method('PUT')
          <div style="display:grid;gap:10px">
            <div><label>نام *</label><input name="name" value="{{ $supplier->name }}" required></div>
            <div><label>نوع</label>
              <select name="kind">
                @foreach($kinds as $k => $v)<option value="{{ $k }}" @selected($supplier->kind==$k)>{{ $v }}</option>@endforeach
              </select>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
              <div><label>شخص رابط</label><input name="contact_person" value="{{ $supplier->contact_person }}"></div>
              <div><label>شهر</label><input name="city" value="{{ $supplier->city }}"></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
              <div><label>تلفن ثابت</label><input name="phone" value="{{ $supplier->phone }}"></div>
              <div><label>موبایل</label><input name="mobile" value="{{ $supplier->mobile }}"></div>
            </div>
            <div><label>آدرس</label><textarea name="address" rows="2">{{ $supplier->address }}</textarea></div>
            <div><label>ساعت کاری</label><input name="working_hours" value="{{ $supplier->working_hours }}"></div>
            <div><label>لینک نشان</label><input name="neshan_link" value="{{ $supplier->neshan_link }}" style="direction:ltr"></div>
            <div><label>لینک بلد</label><input name="balad_link" value="{{ $supplier->balad_link }}" style="direction:ltr"></div>
            <div><label>لینک گوگل‌مپ</label><input name="google_link" value="{{ $supplier->google_link }}" style="direction:ltr"></div>
            <div><label>وب‌سایت</label><input name="website" value="{{ $supplier->website }}" style="direction:ltr"></div>
            <div><label>اطلاعات حساب / کارت</label><input name="bank_info" value="{{ $supplier->bank_info }}"></div>
            <div><label>توضیحات</label><textarea name="notes" rows="2">{{ $supplier->notes }}</textarea></div>
            <label style="display:flex;gap:6px;align-items:center;font-weight:400"><input type="checkbox" name="active" value="1" @checked($supplier->active) style="width:auto"> فعال</label>
            <button class="btn btn-gold">ذخیره تغییرات</button>
          </div>
        </form>
        <div style="margin-top:12px;display:flex;gap:6px;flex-wrap:wrap">
          @foreach($supplier->mapLinks() as $label => $link)
            <a href="{{ $link }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline">📍 مسیریابی با {{ $label }}</a>
          @endforeach
        </div>
      </div>
    </div>

    {{-- ارسال پیام --}}
    <div class="card" style="margin:0">
      <div class="card-h">📨 ارسال پیام</div>
      <div class="card-b">
        <form method="POST" action="{{ route('suppliers.sms', $supplier) }}">
          @csrf
          <div style="display:grid;gap:8px">
            <div style="display:flex;gap:12px;padding:8px;background:#f8fafc;border-radius:6px;font-size:12px">
              <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="kavenegar" checked style="width:auto"> پیامک</label>
              <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="bale" style="width:auto"> بله</label>
              <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="telegram" style="width:auto"> تلگرام</label>
            </div>
            <textarea name="message" rows="3" required placeholder="مثلاً: سلام، لطفاً پیش‌فاکتور ۱۰ عدد بلبرینگ ۶۲۰۵ ارسال کنید."></textarea>
            <button class="btn btn-primary">ارسال</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  {{-- اقلام قابل تهیه --}}
  <div style="display:grid;gap:14px;align-self:flex-start">
    <div class="card" style="margin:0">
      <div class="card-h">➕ افزودن قلم قابل تهیه</div>
      <div class="card-b">
        <form method="POST" action="{{ route('suppliers.items.store', $supplier) }}">
          @csrf
          <div style="display:grid;grid-template-columns:2fr 1fr 1fr;gap:8px">
            <div><label>نام کالا / خدمت *</label><input name="item_name" required placeholder="مثلاً: تسمه B-44"></div>
            <div><label>دسته</label><input name="category" placeholder="قطعات، ابزار..."></div>
            <div><label>واحد</label><input name="unit" placeholder="عدد، کیلو..."></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-top:8px">
            <div><label>آخرین قیمت (ریال)</label><input name="last_price" type="number" min="0"></div>
            <div><label>آخرین خرید (شمسی)</label><input name="last_purchase_date" placeholder="1405/05/01" style="direction:ltr"></div>
            <div><label>کیفیت / برند</label><input name="quality_note"></div>
          </div>
          <button class="btn btn-gold" style="margin-top:10px">افزودن قلم</button>
          <span style="font-size:11px;color:var(--muted)"> — قلم تکراری (با همان نام) به‌روزرسانی می‌شود، نه تکرار.</span>
        </form>
      </div>
    </div>

    <div class="card" style="margin:0">
      <div class="card-h">📦 اقلام قابل تهیه از این تامین‌کننده ({{ $supplier->items->count() }})</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>کالا / خدمت</th><th>دسته</th><th>واحد</th><th>آخرین قیمت (ریال)</th><th>آخرین خرید</th><th>کیفیت/برند</th><th>عملیات</th></tr>
          @forelse($supplier->items as $item)
          <tr>
            <td><strong>{{ $item->item_name }}</strong></td>
            <td>{{ $item->category ?? '—' }}</td>
            <td>{{ $item->unit ?? '—' }}</td>
            <td class="money">{{ $item->last_price ? number_format($item->last_price) : '—' }}</td>
            <td>{{ $item->last_purchase_jalali ?? '—' }}</td>
            <td style="font-size:11px">{{ $item->quality_note ?? '—' }}</td>
            <td style="white-space:nowrap">
              <button class="btn btn-sm btn-outline" onclick="editItem({{ $item->id }}, {{ json_encode([$item->item_name, $item->category, $item->unit, $item->last_price, $item->last_purchase_jalali, $item->quality_note, $item->notes], JSON_HEX_APOS|JSON_HEX_QUOT) }})">ویرایش</button>
              <form method="POST" action="{{ route('suppliers.items.destroy', $item) }}" style="display:inline" onsubmit="return confirm('حذف قلم؟')">
                @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
              </form>
            </td>
          </tr>
          @empty
          <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:20px">قلمی ثبت نشده — از فرم بالا اضافه کنید.</td></tr>
          @endforelse
        </table>
      </div>
    </div>
  </div>
</div>

{{-- مودال ویرایش قلم --}}
<div id="itemModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:50;align-items:center;justify-content:center">
  <div class="card" style="width:480px;max-width:92vw;margin:0">
    <div class="card-h">ویرایش قلم <button class="btn btn-sm btn-outline" onclick="document.getElementById('itemModal').style.display='none'">✕</button></div>
    <div class="card-b">
      <form method="POST" id="itemForm">
        @csrf @method('PUT')
        <div style="display:grid;gap:10px">
          <div><label>نام کالا *</label><input name="item_name" id="i_name" required></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>دسته</label><input name="category" id="i_cat"></div>
            <div><label>واحد</label><input name="unit" id="i_unit"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <div><label>آخرین قیمت (ریال)</label><input name="last_price" id="i_price" type="number" min="0"></div>
            <div><label>آخرین خرید (شمسی)</label><input name="last_purchase_date" id="i_date" style="direction:ltr"></div>
          </div>
          <div><label>کیفیت / برند</label><input name="quality_note" id="i_quality"></div>
          <div><label>توضیحات</label><textarea name="notes" id="i_notes" rows="2"></textarea></div>
          <button class="btn btn-gold">ذخیره</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function editItem(id, d) {
  document.getElementById('itemForm').action = '{{ url("supplier-items") }}/' + id;
  ['i_name','i_cat','i_unit','i_price','i_date','i_quality','i_notes'].forEach((f,i) => document.getElementById(f).value = d[i] ?? '');
  document.getElementById('itemModal').style.display = 'flex';
}
</script>
@endsection
