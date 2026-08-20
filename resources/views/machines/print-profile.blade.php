<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>شناسنامه دستگاه {{ $machine->name }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; font-size:12px; color:#111; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:13mm 14mm; }
  .head { display:flex; justify-content:space-between; align-items:center; border-bottom:3px double #1e3a5f; padding-bottom:4mm; margin-bottom:4mm; }
  .head img { width:17mm; height:17mm; object-fit:contain; }
  h1 { font-size:15px; color:#1e3a5f; }
  h2.title { text-align:center; font-size:15px; color:#1e3a5f; border:2px solid #1e3a5f; border-radius:8px; padding:2mm 10mm; display:table; margin:0 auto 4mm; background:#f8fafc; }
  .sec { background:#1e3a5f; color:#fff; font-size:12px; font-weight:800; padding:2mm 4mm; border-radius:5px 5px 0 0; margin-top:4mm; }
  table { width:100%; border-collapse:collapse; font-size:11.3px; }
  td, th { border:1px solid #8ea3bd; padding:2mm 3mm; text-align:right; }
  th { background:#eef4fb; color:#1e3a5f; white-space:nowrap; }
  .shared { background:#fffbeb; }
  .toolbar { text-align:center; padding:12px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  @media print { body{background:#fff} .toolbar{display:none} .sheet{margin:0} }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ شناسنامه دستگاه</button></div>
<div class="sheet">
  <div class="head">
    <div style="display:flex;gap:4mm;align-items:center">
      <img src="{{ \App\Services\Branding::logoUrl('print') }}" alt="لوگو">
      <div>
        <h1>{{ \App\Services\Branding::get('company_name') }}</h1>
        <div style="font-size:9.5px;color:#475569;margin-top:1mm">{{ \App\Services\Branding::get('company_slogan') }}</div>
      </div>
    </div>
    <div style="font-size:11px;line-height:2;text-align:left">
      <div>تاریخ چاپ: <strong>{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</strong></div>
      <div>کد دستگاه: <strong>{{ $machine->code ?: '—' }}</strong></div>
    </div>
  </div>

  <h2 class="title">🏭 شناسنامه فنی دستگاه — {{ $machine->name }}</h2>

  <table>
    <tr>
      <th style="width:16%">نام دستگاه</th><td><strong>{{ $machine->name }}</strong></td>
      <th style="width:14%">دسته</th><td>{{ $machine->category ?: '—' }}</td>
    </tr>
    <tr>
      <th>محل استقرار</th><td>{{ $machine->location ?: '—' }}</td>
      <th>وضعیت</th><td>{{ ['active'=>'✅ فعال','repairing'=>'🔧 در تعمیر','inactive'=>'⛔ غیرفعال'][$machine->status] ?? $machine->status }}</td>
    </tr>
    @if($machine->description)<tr><th>توضیحات</th><td colspan="3">{{ $machine->description }}</td></tr>@endif
  </table>

  {{-- مشخصات فنی گروه‌بندی‌شده --}}
  @foreach($machine->groups as $g)
  <div class="sec">⚙ {{ $g->title }}</div>
  <table>
    @foreach($g->attributes_->chunk(2) as $pair)
    <tr>
      @foreach($pair as $a)
      <th style="width:18%">{{ $a->title }}</th><td style="width:32%">{{ $a->value ?: '—' }} {{ $a->unit }}</td>
      @endforeach
      @if($pair->count() === 1)<th style="width:18%"></th><td style="width:32%"></td>@endif
    </tr>
    @endforeach
  </table>
  @endforeach

  {{-- اسناد فنی --}}
  @if($machine->documents->count())
  <div class="sec">📁 اسناد فنی بایگانی‌شده (نقشه / کاتالوگ / دفترچه)</div>
  <table>
    <tr><th>#</th><th>نوع</th><th>عنوان</th><th>نام فایل</th></tr>
    @foreach($machine->documents as $i => $doc)
    <tr><td>{{ $i+1 }}</td><td>{{ $doc->kindLabel() }}</td><td>{{ $doc->title }}</td><td style="direction:ltr;text-align:left;font-size:10px">{{ $doc->original_name }}</td></tr>
    @endforeach
  </table>
  @endif

  {{-- (v5.22) وضعیت موجودی انبار قطعات این دستگاه + قطعات مشترک --}}
  <div class="sec">📦 وضعیت موجودی انبار قطعات این دستگاه — قطعات مشترک با سایر دستگاه‌ها مشخص شده‌اند</div>
  <table>
    <tr><th>#</th><th>قلم انبار</th><th>کد</th><th>موجودی فعلی</th><th>کاربرد در این دستگاه</th><th>اشتراک با دستگاه‌های دیگر</th></tr>
    @forelse($machine->itemLinks as $i => $link)
    @php
      $item = $link->item;
      $otherMachines = $item ? $item->machineLinks->where('machine_id', '!=', $machine->id)->map(fn($l) => $l->machine?->name)->filter()->values() : collect();
    @endphp
    <tr class="{{ $otherMachines->count() ? 'shared' : '' }}">
      <td>{{ $i+1 }}</td>
      <td><strong>{{ $item->name ?? '—' }}</strong></td>
      <td>{{ $item->code ?? '—' }}</td>
      <td style="direction:ltr;text-align:left">{{ $item ? number_format((float)$item->stock) . ' ' . ($item->unit ?: '') : '—' }}</td>
      <td>{{ $link->note ?: '—' }}</td>
      <td>
        @if($otherMachines->count())
          ⚠ مشترک با: {{ $otherMachines->implode('، ') }}
        @else
          اختصاصی این دستگاه
        @endif
      </td>
    </tr>
    @empty
    <tr><td colspan="6" style="text-align:center;color:#888">قلم انباری به این دستگاه متصل نشده — از صفحه دستگاه، قطعات مصرفی را متصل کنید.</td></tr>
    @endforelse
  </table>

  {{-- سرویس‌های دوره‌ای --}}
  @if($machine->services->count())
  <div class="sec">🔄 برنامه سرویس‌های دوره‌ای (PM)</div>
  <table>
    <tr><th>شرح سرویس</th><th>بازه (روز)</th><th>آخرین انجام</th><th>سررسید بعدی</th></tr>
    @foreach($machine->services as $svc)
    <tr><td>{{ $svc->title }}</td><td>{{ $svc->interval_days }}</td><td>{{ $svc->last_done_jdate ?: '—' }}</td><td><strong>{{ $svc->next_due_jdate ?: '—' }}</strong></td></tr>
    @endforeach
  </table>
  @endif

  {{-- چک‌لیست هفتگی --}}
  @if($machine->checklistItems->count())
  <div class="sec">📋 آیتم‌های چک‌لیست هفتگی</div>
  <table>
    <tr><th style="width:8%">#</th><th>شرح کنترل هفتگی</th></tr>
    @foreach($machine->checklistItems as $i => $ci)
    <tr><td>{{ $i+1 }}</td><td>{{ $ci->title }}</td></tr>
    @endforeach
  </table>
  @endif

  {{-- آخرین تعمیرات --}}
  @if($machine->repairs->count())
  <div class="sec">🔧 آخرین سوابق تعمیرات ({{ min(8, $machine->repairs->count()) }} مورد اخیر)</div>
  <table>
    <tr><th>تاریخ</th><th>شرح</th><th>تکنسین</th><th>هزینه (ریال)</th></tr>
    @foreach($machine->repairs->take(8) as $rep)
    <tr><td>{{ $rep->jdate }}</td><td>{{ $rep->title }}</td><td>{{ $rep->technician->full_name ?? ($rep->reported_by ?: '—') }}</td><td style="direction:ltr;text-align:left">{{ number_format((float)$rep->cost) }}</td></tr>
    @endforeach
  </table>
  @endif
</div>
</body>
</html>
