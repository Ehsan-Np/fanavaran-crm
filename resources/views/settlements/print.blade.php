<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تصفیه حساب {{ $s->number }} — {{ $s->personnel->full_name }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 landscape; margin:0; }
  body { background:#e2e8f0; }
  .sheet { width:297mm; min-height:210mm; background:#fff; margin:8px auto; padding:8mm 10mm; display:flex; flex-direction:column; font-size:10.5px; }
  table { width:100%; border-collapse:collapse; }
  td, th { border:1px solid #64748b; padding:1.6mm 2.2mm; text-align:center; font-size:10px; }
  th { background:#eef4fb; color:#1e3a5f; }
  .num { direction:ltr; font-variant-numeric:tabular-nums; }
  .head-tbl td { border:1px solid #64748b; }
  .sec { background:#1e3a5f; color:#fff; font-weight:800; text-align:center; padding:1.6mm; font-size:11px; }
  .toolbar { text-align:center; padding:10px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body { background:#fff; } .toolbar { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
<div class="toolbar">
  <button onclick="window.print()">🖨 چاپ فیش تسویه حساب</button>
  <span style="font-size:12px;color:#475569"> — A4 افقی، Margins = None، Scale = 100%</span>
</div>

<div class="sheet">
  {{-- سربرگ: عنوان + شماره‌ها + لوگو (مطابق فرم نمونه) --}}
  <table class="head-tbl" style="margin-bottom:2mm">
    <tr>
      <td style="width:22%;text-align:right;border:none">
        <div>شماره تصفیه: <strong style="direction:ltr;display:inline-block">{{ $s->number }}</strong></div>
        <div>شماره حکم: <strong style="direction:ltr;display:inline-block">{{ $s->decree_no ?? '—' }}</strong></div>
        <div>کد پرسنلی: <strong>{{ $s->personnel->code }}</strong></div>
      </td>
      <td style="border:none;text-align:center">
        <div style="font-size:15px;font-weight:800;color:#1e3a5f">تصفیه حساب پایان قرارداد</div>
        <div style="font-size:12px;margin-top:1mm">{{ \App\Services\Branding::get('company_name') }} {{ \App\Services\Branding::get('company_type') }}</div>
      </td>
      <td style="width:16%;border:none;text-align:left">
        @if(\App\Services\Branding::get('print_show_logo') === '1')
        <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="" style="width:16mm;height:16mm;object-fit:contain">
        @endif
      </td>
    </tr>
  </table>

  {{-- مشخصات فردی --}}
  <div class="sec">مشخصات فردی</div>
  <table>
    <tr>
      <th>نام و نام خانوادگی</th><th>نام پدر</th><th>شماره ملی</th><th>تاریخ تولد</th><th>عنوان شغلی</th><th>شماره حساب</th><th>تاریخ شروع به کار</th>
    </tr>
    <tr>
      <td><strong>{{ $s->personnel->full_name }}</strong></td>
      <td>{{ $s->personnel->father_name ?? '—' }}</td>
      <td class="num">{{ $s->personnel->national_code }}</td>
      <td class="num">{{ $s->personnel->jdate('birth_date') ?? '—' }}</td>
      <td>{{ $s->personnel->jobTitle->name ?? '—' }}</td>
      <td class="num">{{ $s->personnel->bank_account ?? '—' }}</td>
      <td class="num">{{ $s->personnel->jdate('hire_date') ?? '—' }}</td>
    </tr>
    <tr>
      <th>تاریخ شروع</th><th>تاریخ پایان</th><th>کارکرد دوره (روز)</th><th>تاریخ پرداخت</th><th>نوع قرارداد</th><th>آخرین دستمزد پایه روزانه</th><th>تعداد حق اولاد</th>
    </tr>
    <tr>
      <td class="num">{{ $s->period_start }}</td>
      <td class="num">{{ $s->period_end }}</td>
      <td>{{ $s->worked_days }}</td>
      <td class="num">{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</td>
      <td>{{ $s->contract_type ?? '—' }}</td>
      <td class="num">{{ number_format($s->last_daily_wage) }}</td>
      <td>{{ $s->child_count }}</td>
    </tr>
  </table>

  {{-- مطالبات و کسورات کنار هم (مطابق فرم) --}}
  <div style="display:flex;gap:2mm;margin-top:2mm;flex:1">
    <div style="flex:1">
      <div class="sec">مطالبات</div>
      <table>
        <tr><th style="width:44%">عنوان</th><th style="width:14%">تعداد/ماه</th><th>مبلغ</th></tr>
        @foreach($s->claims ?? [] as $c)
        <tr>
          <td style="text-align:right">{{ $c['title'] }}</td>
          <td>{{ $c['count'] ?: '—' }}</td>
          <td class="num">{{ $c['amount'] > 0 ? number_format($c['amount']) . ' ریال' : ($c['note'] ?: '—') }}</td>
        </tr>
        @endforeach
        <tr style="background:#e6f4ea"><th colspan="2">جمع اضافات</th><th class="num">{{ number_format($s->total_claims) }} ریال</th></tr>
      </table>
    </div>
    <div style="flex:1">
      <div class="sec">کسورات</div>
      <table>
        <tr><th style="width:44%">عنوان</th><th style="width:14%">تعداد/ماه</th><th>مبلغ</th><th>توضیحات</th></tr>
        @foreach($s->deductions ?? [] as $c)
        <tr>
          <td style="text-align:right">{{ $c['title'] }}</td>
          <td>{{ $c['count'] ?: '—' }}</td>
          <td class="num">{{ number_format($c['amount']) }} ریال</td>
          <td style="font-size:9px">{{ $c['note'] ?: '' }}</td>
        </tr>
        @endforeach
        <tr style="background:#fde8e8"><th colspan="2">جمع کسورات</th><th class="num" colspan="2">{{ number_format($s->total_deductions) }} ریال</th></tr>
      </table>
    </div>
  </div>

  {{-- خالص --}}
  <table style="margin-top:2mm">
    <tr style="background:#1e3a5f">
      <th style="background:#1e3a5f;color:#fff;font-size:12px">خالص مبلغ تصفیه حساب</th>
      <th style="background:#1e3a5f;color:#fff;font-size:13px" class="num">{{ number_format($s->net_amount) }} ریال</th>
    </tr>
  </table>

  {{-- اقرارنامه --}}
  <div style="border:1px solid #64748b;padding:2.5mm 3mm;margin-top:2mm;font-size:9.5px;line-height:2;text-align:justify">
    {{ $s->statement }}
  </div>

  {{-- امضاها (مطابق فرم نمونه) --}}
  <div style="display:flex;gap:3mm;margin-top:3mm">
    @php($sig = \App\Models\SignatureRequest::where('signable_type', \App\Models\Settlement::class)->where('signable_id', $s->id)->where('status', 'signed')->latest()->first())
    <div style="flex:1;border:1px dashed #64748b;border-radius:4px;height:22mm;padding:1.5mm 2.5mm;font-size:9px;color:#475569">واحد اداری و منابع انسانی</div>
    <div style="flex:1;border:1px dashed #64748b;border-radius:4px;height:22mm;padding:1.5mm 2.5mm;font-size:9px;color:#475569">واحد مالی</div>
    <div style="flex:1;border:1px dashed #64748b;border-radius:4px;height:22mm;padding:1.5mm 2.5mm;font-size:9px;color:#475569;position:relative">
      امضا و اثر انگشت کارگر
      @if($sig)
        <div style="display:flex;gap:2mm;align-items:center;justify-content:center;margin-top:1mm">
          @if($sig->stamped_signature && $s->personnel->signature_image)
            <img src="{{ \App\Services\Media::url($s->personnel->signature_image) }}" style="max-height:13mm;max-width:26mm;object-fit:contain">
          @endif
          @if($sig->stamped_fingerprint && $s->personnel->fingerprint_image)
            <img src="{{ \App\Services\Media::url($s->personnel->fingerprint_image) }}" style="max-height:13mm;max-width:15mm;object-fit:contain">
          @endif
        </div>
        <div style="font-size:7.5px;color:#166534;text-align:center">✓ امضای دیجیتال با کد پیامکی — {{ \Morilog\Jalali\Jalalian::fromCarbon($sig->signed_at)->format('Y/m/d H:i') }}</div>
      @endif
    </div>
    <div style="flex:1;border:1px dashed #64748b;border-radius:4px;height:22mm;padding:1.5mm 2.5mm;font-size:9px;color:#475569">مهر و امضا کارفرما</div>
  </div>
</div>
</body>
</html>
