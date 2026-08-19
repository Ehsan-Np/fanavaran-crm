<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>فاکتور {{ $inv->invoice_no }}</title>
<style>
  /* ═══ چاپ استاندارد ISO A4 افقی (Landscape) — ستون‌های اقلام جادار و کاملاً خوانا ═══ */
  * { margin:0; padding:0; box-sizing:border-box; }
  @page { size: A4 landscape; margin: 0; }
  html, body { font-family: Tahoma, 'Vazirmatn', sans-serif; font-size: 12px; color: #111; }
  body { background:#e2e8f0; }

  /* هر برگه دقیقاً A4 افقی با حاشیه استاندارد 12mm — محتوا هرگز بیرون نمی‌زند */
  .sheet { width:297mm; height:210mm; background:#fff; margin:8px auto; padding:12mm;
           display:flex; flex-direction:column; overflow:hidden; page-break-after:always; position:relative; }
  .sheet:last-of-type { page-break-after:auto; }

  .frame { border:2px solid #123; border-radius:8px; padding:4mm 5mm; display:flex; flex-direction:column; flex:1; min-height:0; }
  .head { display:flex; justify-content:space-between; align-items:center; gap:10px; border-bottom:2px solid #123; padding-bottom:2.5mm; margin-bottom:2.5mm; }
  .head h1 { font-size:16px; margin:0 0 3px; }
  .meta { font-size:11px; color:#444; line-height:1.9; }
  table { width:100%; border-collapse:collapse; margin-bottom:2.5mm; }
  th, td { border:1px solid #999; padding:1.6mm 2.2mm; text-align:right; word-break:break-word; }
  th { background:#eef2f7; font-size:11px; white-space:nowrap; }
  .money { text-align:left; direction:ltr; white-space:nowrap; font-variant-numeric:tabular-nums; }

  /* ═══ جدول اقلام: عرض ستون‌ها ثابت و حساب‌شده — همه ۱۰ ستون شفاف و بدون له‌شدگی ═══ */
  .items { table-layout:fixed; }
  .items th, .items td { padding:1.8mm 2mm; font-size:11px; overflow:hidden; }
  .items .c-row   { width:8mm;  text-align:center; }
  .items .c-sstid { width:26mm; }
  .items .c-title { width:auto; }   /* شرح کالا — بقیه فضا */
  .items .c-unit  { width:14mm; text-align:center; }
  .items .c-qty   { width:17mm; text-align:center; }
  .items .c-fee   { width:24mm; }
  .items .c-sum   { width:26mm; }
  .items .c-dis   { width:20mm; }
  .items .c-adis  { width:26mm; }
  .items .c-vat   { width:22mm; }
  .items .c-total { width:27mm; }

  /* ═══ بارکد QR انحصاری فاکتور — در سربرگ، خارج از جدول‌ها: هیچ محتوایی را نمی‌پوشاند ═══ */
  .qr-box { display:flex; flex-direction:column; align-items:center; gap:1mm; flex-shrink:0; }
  .qr-box img { width:20mm; height:20mm; }
  .qr-box small { font-size:8.5px; color:#555; }
  .noborder td { border:none; padding:.8mm 1.5mm; }
  .taxid { font-family:monospace; direction:ltr; letter-spacing:1px; }
  .stamp { border:2px dashed #b00; color:#b00; display:inline-block; padding:2px 10px; border-radius:6px; font-weight:700; transform:rotate(-4deg); }
  .sign { display:flex; gap:12px; margin-top:auto; padding-top:4mm; }
  .sign div { flex:1; border:1px solid #bbb; border-radius:6px; min-height:16mm; padding:2mm; font-size:11px; color:#555; }
  .page-no { text-align:center; font-size:10.5px; color:#64748b; margin-top:2.5mm; }
  .cont-note { background:#fffbeb; border:1px solid #fcd34d; border-radius:6px; padding:2mm 4mm; font-size:11px; margin-bottom:3mm; }

  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body { background:#fff; } .toolbar { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
@php
  /* ═══ صفحه‌بندی اقلام: هر برگ A4 حداکثر ظرفیت مشخص؛
     همه صفحات «اطلاعات پایه کامل» (سربرگ + فروشنده + خریدار) را تکرار می‌کنند
     و جمع‌بندی/امضا فقط در برگ آخر می‌آید. ═══ */
  $items = $inv->items->values();
  $perFirst = 8;              // ظرفیت ردیف برگ اول A4 افقی (با جمع‌بندی اگر تک‌برگ باشد)
  $perNext  = 14;             // ظرفیت برگ‌های بعدی (اطلاعات پایه دارند ولی جمع‌بندی ندارند)
  $pages = [];
  if ($items->count() <= $perFirst) {
      $pages[] = $items;
  } else {
      // برگ آخر باید جای جمع‌بندی داشته باشد → ظرفیت برگ آخر هم $perFirst
      $chunked = $items->chunk($perNext)->map->values()->values();
      // اگر برگ آخر بیش از ظرفیت جمع‌بندی شد، یک برگ اضافه می‌شود
      $pages = $chunked->all();
      $lastIdx = count($pages) - 1;
      if ($pages[$lastIdx]->count() > $perFirst) {
          $extra = $pages[$lastIdx]->splice($perFirst);
          $pages[] = $extra->values();
      }
  }
  $totalPages = count($pages);
  $rowOffset = 0;
  $lastDoc = $inv->dispatch?->moadian;
@endphp

<div class="toolbar">
  <button onclick="window.print()">🖨 چاپ فاکتور ({{ $totalPages }} برگ A4 افقی)</button>
  <span style="font-size:12px;color:#475569"> — تنظیم چاپ: کاغذ A4 افقی (Landscape)، Margins = None، Scale = 100%</span>
</div>

@foreach($pages as $pageIdx => $pageItems)
<div class="sheet">
<div class="frame">

  {{-- ═══ سربرگ — در همه صفحات تکرار می‌شود ═══ --}}
  <div class="head">
    <div style="display:flex;align-items:center;gap:10px">
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="" style="width:16mm;height:16mm;object-fit:contain">
      <div>
        <h1>{{ \App\Models\AppSetting::get('company_name', 'شرکت فن آوران دریا') }}</h1>
        <div class="meta">
          {{ $inv->kind === 'official' ? 'فاکتور فروش رسمی (صورتحساب کالا و خدمات)' : 'فاکتور فروش' }}
          @if($inv->status === 'void') — <span class="stamp">باطل شد</span>@endif
        </div>
      </div>
    </div>
    <div style="display:flex;align-items:center;gap:6mm">
      <div class="meta" style="text-align:left">
        شماره: <strong>{{ $inv->invoice_no }}</strong><br>
        تاریخ: {{ $inv->jdate }}<br>
        تسویه: {{ $inv->setmLabel() }}@if($totalPages > 1)<br>برگ {{ $pageIdx + 1 }} از {{ $totalPages }}@endif
      </div>
      {{-- ═══ بارکد QR انحصاری این فاکتور — اسکن = نمایش نسخه آنلاین با لینک اختصاصی ═══ --}}
      @if(!empty($qrDataUri))
      <div class="qr-box">
        <img src="{{ $qrDataUri }}" alt="بارکد اصالت فاکتور {{ $inv->invoice_no }}">
        <small>اصالت‌سنجی با اسکن</small>
      </div>
      @endif
    </div>
  </div>

  @if($pageIdx > 0)
  <div class="cont-note">⬅ ادامه اقلام فاکتور شماره <strong>{{ $inv->invoice_no }}</strong> — برگ {{ $pageIdx + 1 }} از {{ $totalPages }} (اطلاعات پایه فروشنده و خریدار مطابق برگ نخست، در این برگ نیز درج شده است)</div>
  @endif

  @if($inv->kind === 'official' && $lastDoc && $lastDoc->taxid && $inv->dispatch->status !== 'none')
  <div style="background:#f0fdf4;border:1px solid #86efac;border-radius:6px;padding:1.6mm 3mm;margin-bottom:3mm;font-size:11px">
    ✅ ثبت‌شده در سامانه مودیان — شماره منحصر به فرد مالیاتی: <span class="taxid"><strong>{{ $lastDoc->taxid }}</strong></span>
    @if($lastDoc->simulated) <span class="stamp" style="color:#c60;border-color:#c60;font-size:10px">شبیه‌سازی</span>@endif
  </div>
  @endif

  {{-- ═══ فروشنده / خریدار — اطلاعات پایه در همه صفحات ═══ --}}
  <table>
    <tr><th colspan="4" style="background:#dbe7f5">مشخصات فروشنده</th></tr>
    <tr>
      <td>نام: <strong>{{ \App\Models\AppSetting::get('company_name', 'شرکت فن آوران دریا') }}</strong></td>
      <td>شماره اقتصادی: {{ $settings['economic_code'] ?: '—' }}</td>
      <td>تلفن: {{ \App\Models\AppSetting::get('company_phone', '—') }}</td>
      <td>کدپستی: {{ \App\Models\AppSetting::get('company_postal', '—') }}</td>
    </tr>
    <tr><td colspan="4">نشانی: {{ \App\Models\AppSetting::get('company_address', '—') }}</td></tr>
    <tr><th colspan="4" style="background:#dbe7f5">مشخصات خریدار</th></tr>
    <tr>
      <td>نام: <strong>{{ $inv->buyer_name ?: 'مصرف‌کننده نهایی' }}</strong></td>
      <td>{{ $inv->tob == 2 ? 'شناسه ملی' : 'کد ملی' }}: {{ $inv->bid ?: '—' }}</td>
      <td>شماره اقتصادی: {{ $inv->tinb ?: '—' }}</td>
      <td>تلفن: {{ $inv->buyer_phone ?: '—' }}</td>
    </tr>
    <tr><td colspan="3">نشانی: {{ $inv->buyer_address ?: '—' }}</td><td>کدپستی: {{ $inv->bpc ?: '—' }}</td></tr>
  </table>

  {{-- ═══ اقلام این برگ — جدول با عرض ستون ثابت: هر ۱۰ ستون شفاف و خوانا در A4 افقی ═══ --}}
  <table class="items">
    <tr>
      <th class="c-row">#</th>
      @if($inv->kind === 'official')<th class="c-sstid">شناسه کالا/خدمت</th>@endif
      <th class="c-title">شرح کالا / خدمت</th>
      <th class="c-unit">واحد</th>
      <th class="c-qty">مقدار</th>
      <th class="c-fee">فی (ریال)</th>
      <th class="c-sum">مبلغ کل</th>
      <th class="c-dis">تخفیف</th>
      <th class="c-adis">پس از تخفیف</th>
      <th class="c-vat">ارزش افزوده</th>
      <th class="c-total">جمع ردیف</th>
    </tr>
    @foreach($pageItems as $k => $it)
    <tr>
      <td class="c-row">{{ $rowOffset + $k + 1 }}</td>
      @if($inv->kind === 'official')<td class="c-sstid taxid" style="font-size:10px">{{ $it->sstid }}</td>@endif
      <td class="c-title">{{ $it->title }}</td>
      <td class="c-unit">{{ $it->unitLabel() }}</td>
      <td class="c-qty">{{ rtrim(rtrim(number_format((float)$it->qty, 4), '0'), '.') }}</td>
      <td class="c-fee money">{{ number_format((float)$it->fee) }}</td>
      <td class="c-sum money">{{ number_format((float)$it->prdis) }}</td>
      <td class="c-dis money">{{ number_format((float)$it->dis) }}</td>
      <td class="c-adis money">{{ number_format((float)$it->adis) }}</td>
      <td class="c-vat money">{{ number_format((float)$it->vam) }}</td>
      <td class="c-total money"><strong>{{ number_format((float)$it->total) }}</strong></td>
    </tr>
    @endforeach
    @php $rowOffset += $pageItems->count(); @endphp

    @if($pageIdx === $totalPages - 1)
    <tr style="background:#eef2f7;font-weight:700">
      <td colspan="{{ $inv->kind === 'official' ? 6 : 5 }}">جمع کل (ریال)</td>
      <td class="money">{{ number_format((float)$inv->total_sum) }}</td>
      <td class="money">{{ number_format((float)$inv->total_discount) }}</td>
      <td class="money">{{ number_format((float)$inv->total_after_discount) }}</td>
      <td class="money">{{ number_format((float)$inv->total_vat) }}</td>
      <td class="money">{{ number_format((float)$inv->grand_total - (float)$inv->shipping_cost) }}</td>
    </tr>
    @endif
  </table>

  @if($pageIdx === $totalPages - 1)
    {{-- ═══ جمع‌بندی نهایی — فقط برگ آخر ═══ --}}
    <table class="noborder" style="width:auto;margin-right:auto;font-size:12px">
      @if((float)$inv->shipping_cost > 0)<tr class="noborder"><td>هزینه حمل/سایر:</td><td class="money">{{ number_format((float)$inv->shipping_cost) }} ریال</td></tr>@endif
      <tr class="noborder"><td><strong>مبلغ نهایی فاکتور:</strong></td><td class="money"><strong>{{ number_format((float)$inv->grand_total) }} ریال</strong></td></tr>
      @if((float)$inv->prepaid > 0)
      <tr class="noborder"><td>پیش‌پرداخت:</td><td class="money">{{ number_format((float)$inv->prepaid) }} ریال</td></tr>
      <tr class="noborder"><td><strong>مانده قابل پرداخت:</strong></td><td class="money"><strong>{{ number_format($inv->balanceDue()) }} ریال</strong></td></tr>
      @endif
    </table>
    <div style="font-size:11.5px;margin:1.5mm 0 2.5mm"><strong>مبلغ به حروف:</strong> {{ \App\Services\NumberToWords::toWords((int)$inv->grand_total) }} ریال
</div>

    @if($inv->terms)
    <div style="border:1px dashed #999;border-radius:6px;padding:2mm 3mm;font-size:11px;margin-bottom:2.5mm"><strong>توضیحات:</strong> {{ $inv->terms }}</div>
    @endif
  @else
    <div style="text-align:center;font-size:11px;color:#64748b;margin-top:2mm">— ادامه اقلام و جمع‌بندی نهایی در برگ بعدی —</div>
  @endif

  {{-- ═══ امضاها — در همه برگ‌ها (هر برگ سندی مستقل و کامل است) ═══ --}}
  <div class="sign">
    <div>مهر و امضای فروشنده</div>
    <div>نام و امضای خریدار</div>
  </div>

  <div class="page-no">
    مشاهده نسخه آنلاین: {{ route('invoices.public', $inv->public_token) }}
    @if($totalPages > 1) &nbsp;|&nbsp; برگ {{ $pageIdx + 1 }} از {{ $totalPages }} — فاکتور {{ $inv->invoice_no }}@endif
  </div>
</div>
</div>
@endforeach

<script>
/* کنترل نهایی تک‌برگ‌بودن هر صفحه: اگر محتوای برگی از ارتفاع A4 بیشتر شد،
   مقیاس داخلی همان برگ به‌صورت خودکار ریز می‌شود تا هیچ متنی شکسته/حذف نشود */
function fitSheets() {
  document.querySelectorAll('.sheet').forEach(sheet => {
    const frame = sheet.querySelector('.frame');
    frame.style.transform = '';
    frame.style.transformOrigin = '';
    const avail = sheet.clientHeight - (parseFloat(getComputedStyle(sheet).paddingTop) + parseFloat(getComputedStyle(sheet).paddingBottom));
    const need = frame.scrollHeight;
    if (need > avail) {
      const scale = Math.max(0.6, avail / need);
      frame.style.transformOrigin = 'top right';
      frame.style.transform = 'scale(' + scale + ')';
    }
  });
}
window.addEventListener('load', () => { fitSheets(); window.print(); });
window.addEventListener('beforeprint', fitSheets);
</script>
</body>
</html>
