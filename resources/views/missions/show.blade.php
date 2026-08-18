@extends('layouts.app')
@section('title', 'پرونده ماموریت: ' . $mission->title)
@section('content')

<div class="grid g4" style="margin-bottom:20px">
  <div class="stat gold"><div class="num" style="font-size:15px">{{ \App\Models\Mission::statusLabel($mission->status) }}</div><div class="lbl">وضعیت</div></div>
  <div class="stat"><div class="num">{{ $mission->durationDays() }}</div><div class="lbl">مدت (روز) — {{ $mission->start_jdate }} تا {{ $mission->end_jdate }}</div></div>
  <div class="stat"><div class="num" style="font-size:16px">{{ number_format($mission->totalExpenses()) }}</div><div class="lbl">جمع هزینه‌های تایید/در انتظار (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:16px">{{ number_format((float)$mission->advance_amount) }}</div><div class="lbl">علی‌الحساب دریافتی (ریال)</div></div>
</div>

<div class="grid g2" style="grid-template-columns: 1fr 420px">
  <div>
    {{-- مشخصات --}}
    <div class="card">
      <div class="card-h">مشخصات ماموریت <a class="btn btn-sm btn-gold" href="{{ route('missions.print', $mission) }}" target="_blank">🖨 چاپ فرم ماموریت</a></div>
      <div class="card-b">
        <table>
          <tr><td style="color:var(--muted)">مامور</td><td><strong>{{ $mission->personnel->full_name ?? '' }}</strong></td>
              <td style="color:var(--muted)">صادرکننده</td><td>{{ $mission->assigner->full_name ?? '—' }}</td></tr>
          <tr><td style="color:var(--muted)">مسیر</td><td>{{ $mission->origin ?: '—' }} ← {{ $mission->destination }}</td>
              <td style="color:var(--muted)">ساعت حضور</td><td>{{ $mission->start_time ?: '—' }}</td></tr>
          <tr><td style="color:var(--muted)">وسیله</td><td>{{ $mission->vehicle ?: '—' }} {{ $mission->vehicle_plate ? '('.$mission->vehicle_plate.')' : '' }}</td>
              <td style="color:var(--muted)">اسکان شرکت</td><td>{{ $mission->accommodation_provided ? 'بله' : 'خیر' }}</td></tr>
          <tr><td style="color:var(--muted)">فوق‌العاده روزانه</td><td class="money">{{ number_format((float)$mission->daily_allowance) }} ریال</td>
              <td style="color:var(--muted)">فوق‌العاده کل دوره</td><td class="money">{{ number_format((float)$mission->daily_allowance * $mission->durationDays()) }} ریال</td></tr>
        </table>
        @if($mission->objective)<div style="margin-top:10px;padding:10px;background:#f8fafc;border-radius:6px;font-size:13px"><strong>شرح هدف:</strong> {{ $mission->objective }}</div>@endif
        @if($mission->decline_reason)<div class="alert alert-err" style="margin-top:10px">دلیل رد مامور: {{ $mission->decline_reason }}</div>@endif
        @if($mission->final_report)<div style="margin-top:10px;padding:12px;background:#e6f4ea;border-radius:6px;font-size:13px;white-space:pre-wrap"><strong>📋 گزارش پایانی مامور ({{ $mission->report_at ? \Morilog\Jalali\Jalalian::fromDateTime($mission->report_at)->format('Y/m/d H:i') : '' }}):</strong><br>{{ $mission->final_report }}</div>@endif
        @if($mission->close_note)<div style="margin-top:10px;padding:10px;background:#fffbe9;border-radius:6px;font-size:13px"><strong>ارزیابی مدیر:</strong> {{ $mission->close_note }}</div>@endif
      </div>
    </div>

    {{-- هزینه‌ها --}}
    <div class="card">
      <div class="card-h">💸 هزینه‌های ماموریت ({{ $mission->expenses->count() }})</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>تاریخ</th><th>دسته</th><th>شرح</th><th>مبلغ</th><th>جزئیات</th><th>فاکتور</th><th>بررسی</th></tr>
          @forelse($mission->expenses as $e)
          <tr @if($e->review_status=='rejected') style="background:#fff5f5;opacity:.7" @endif>
            <td>{{ $e->jdate }}</td>
            <td><span class="badge b-blue">{{ $e->category }}</span></td>
            <td>{{ $e->title }}@if($e->vendor)<br><span style="font-size:11px;color:var(--muted)">{{ $e->vendor }} {{ $e->invoice_no ? '| '.$e->invoice_no : '' }}</span>@endif</td>
            <td class="money"><strong>{{ number_format((float)$e->amount) }}</strong></td>
            <td style="font-size:11px">
              @if($e->odometer_km)کیلومتر: {{ $e->odometer_km+0 }}<br>@endif
              @if($e->fuel_liters)سوخت: {{ $e->fuel_liters+0 }} لیتر@endif
              {{ !$e->odometer_km && !$e->fuel_liters ? '—' : '' }}
            </td>
            <td>@if($e->receipt_path)<a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($e->receipt_path) }}" target="_blank">📎</a>@else —@endif</td>
            <td style="min-width:190px">
              @if($e->review_status === 'pending')
              <form method="POST" action="{{ route('missions.expenses.review', $e) }}" style="display:grid;gap:3px">
                @csrf
                <select name="reviewer_id" style="font-size:11px" required>
                  @foreach($personnel as $p)<option value="{{ $p->id }}" @selected($p->id === $mission->assigned_by)>{{ $p->full_name }}</option>@endforeach
                </select>
                <input name="review_note" placeholder="توضیح/دلیل رد" style="font-size:11px">
                <div style="display:flex;gap:3px">
                  <button name="action" value="approved" class="btn btn-sm btn-primary" style="flex:1">✓</button>
                  <button name="action" value="rejected" class="btn btn-sm btn-danger" style="flex:1">✗</button>
                </div>
              </form>
              @else
                <span class="badge {{ $e->review_status=='approved'?'b-green':'b-red' }}">{{ $e->review_status=='approved'?'✓ تایید':'✗ رد' }}</span>
                @if($e->review_note)<div style="font-size:10.5px;color:var(--red)">{{ $e->review_note }}</div>@endif
              @endif
            </td>
          </tr>
          @empty
          <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:24px">هزینه‌ای ثبت نشده</td></tr>
          @endforelse
        </table>
      </div>
    </div>

    {{-- تایم‌لاین روند کار --}}
    <div class="card">
      <div class="card-h">📝 روند انجام کار ({{ $mission->logs->count() }})</div>
      <div class="card-b">
        @forelse($mission->logs as $log)
        <div style="border-right:3px solid {{ $log->kind=='status'?'var(--navy)':'var(--border)' }};padding:7px 12px;margin-bottom:8px;background:#fafbfd;border-radius:5px">
          <div style="font-size:11.5px;color:var(--muted);display:flex;justify-content:space-between">
            <span>{{ $log->personnel->full_name ?? 'سیستم' }}</span>
            <span>{{ \Morilog\Jalali\Jalalian::fromDateTime($log->created_at)->format('Y/m/d H:i') }}</span>
          </div>
          <div style="font-size:13px;margin-top:3px;white-space:pre-wrap">{{ $log->body }}</div>
          @if($log->attachment_path)<a href="{{ \App\Services\Media::url($log->attachment_path) }}" target="_blank" style="font-size:11.5px">📎 ضمیمه</a>@endif
        </div>
        @empty
        <div style="text-align:center;color:var(--muted);padding:16px">گزارشی ثبت نشده</div>
        @endforelse
      </div>
    </div>
  </div>

  {{-- ستون اقدامات --}}
  <div>
    @if($mission->status === 'pending')
    <div class="card">
      <div class="card-h">پاسخ مامور</div>
      <div class="card-b">
        <form method="POST" action="{{ route('missions.respond', $mission) }}" style="display:grid;gap:8px">
          @csrf
          <input name="decline_reason" placeholder="دلیل رد (فقط در صورت رد)">
          <div style="display:flex;gap:8px">
            <button name="action" value="accept" class="btn btn-gold" style="flex:1">✓ پذیرش ماموریت</button>
            <button name="action" value="decline" class="btn btn-danger" style="flex:1">✗ رد</button>
          </div>
        </form>
      </div>
    </div>
    @endif

    @if($mission->status === 'accepted')
    <div class="card"><div class="card-b">
      <form method="POST" action="{{ route('missions.start', $mission) }}">
        @csrf<button class="btn btn-gold" style="width:100%">🚗 حضور در محل — شروع ماموریت</button>
      </form>
    </div></div>
    @endif

    @if(in_array($mission->status, ['accepted', 'in_progress']))
    <div class="card">
      <div class="card-h">ثبت گزارش روند کار</div>
      <div class="card-b">
        <form method="POST" action="{{ route('missions.logs.store', $mission) }}" enctype="multipart/form-data" style="display:grid;gap:8px">
          @csrf
          <textarea name="body" rows="3" placeholder="امروز چه کارهایی انجام شد..." required></textarea>
          <input type="file" name="attachment">
          <button class="btn btn-primary">ثبت گزارش</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-h">ثبت هزینه</div>
      <div class="card-b">
        <form method="POST" action="{{ route('missions.expenses.store', $mission) }}" enctype="multipart/form-data" style="display:grid;gap:8px">
          @csrf
          <select name="category" required>@foreach($categories as $c)<option>{{ $c }}</option>@endforeach</select>
          <input name="title" placeholder="شرح هزینه *" required>
          <div style="display:flex;gap:6px">
            <input name="amount" type="number" placeholder="مبلغ (ریال) *" style="flex:1" required>
            <input name="jdate" value="{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}" style="flex:1" required>
          </div>
          <div style="display:flex;gap:6px">
            <input name="vendor" placeholder="فروشنده" style="flex:1">
            <input name="invoice_no" placeholder="ش. فاکتور" style="flex:1">
          </div>
          <div style="display:flex;gap:6px">
            <input name="odometer_km" type="number" step="0.1" placeholder="کیلومتر خودرو" style="flex:1">
            <input name="fuel_liters" type="number" step="0.01" placeholder="لیتر سوخت" style="flex:1">
          </div>
          <input type="file" name="receipt" accept="image/*">
          <textarea name="description" rows="2" placeholder="توضیحات"></textarea>
          <button class="btn btn-gold">ثبت هزینه</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-h">⏰ درخواست تمدید زمان</div>
      <div class="card-b">
        <form method="POST" action="{{ route('missions.extend', $mission) }}" style="display:grid;gap:8px">
          @csrf
          <input name="new_end_jdate" placeholder="تاریخ پایان جدید (شمسی)" required>
          <textarea name="reason" rows="2" placeholder="دلیل تمدید *" required></textarea>
          <button class="btn btn-primary">ارسال درخواست تمدید</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-h">📋 گزارش پایانی و اتمام</div>
      <div class="card-b">
        <form method="POST" action="{{ route('missions.report', $mission) }}" style="display:grid;gap:8px">
          @csrf
          <textarea name="final_report" rows="4" placeholder="شرح کامل نتیجه ماموریت (حداقل ۲۰ کاراکتر)..." required></textarea>
          <button class="btn btn-gold">ثبت گزارش پایانی</button>
        </form>
      </div>
    </div>
    @endif

    {{-- تمدیدها --}}
    @if($mission->extensions->count())
    <div class="card">
      <div class="card-h">درخواست‌های تمدید</div>
      <div class="card-b">
        @foreach($mission->extensions as $ext)
        <div style="border:1px solid var(--border);border-radius:6px;padding:10px;margin-bottom:8px;font-size:12.5px">
          تا <strong>{{ $ext->new_end_jdate }}</strong> — {{ $ext->reason }}<br>
          @if($ext->status === 'pending')
          <form method="POST" action="{{ route('missions.extensions.decide', $ext) }}" style="display:grid;gap:4px;margin-top:6px">
            @csrf
            <select name="decided_by" style="font-size:11.5px" required>
              @foreach($personnel as $p)<option value="{{ $p->id }}" @selected($p->id === $mission->assigned_by)>{{ $p->full_name }}</option>@endforeach
            </select>
            <input name="decision_note" placeholder="توضیح" style="font-size:11.5px">
            <div style="display:flex;gap:4px">
              <button name="action" value="approved" class="btn btn-sm btn-primary" style="flex:1">✓ تایید تمدید</button>
              <button name="action" value="rejected" class="btn btn-sm btn-danger" style="flex:1">✗ رد</button>
            </div>
          </form>
          @else
          <span class="badge {{ $ext->status=='approved'?'b-green':'b-red' }}">{{ $ext->status=='approved'?'تایید شد':'رد شد' }}</span>
          <span style="color:var(--muted)">{{ $ext->decider->full_name ?? '' }}</span>
          @endif
        </div>
        @endforeach
      </div>
    </div>
    @endif

    @if($mission->status === 'report_submitted')
    <div class="card">
      <div class="card-h">✅ بررسی و خاتمه (مدیر)</div>
      <div class="card-b">
        <form method="POST" action="{{ route('missions.close', $mission) }}" style="display:grid;gap:8px">
          @csrf
          <select name="closed_by" required>
            @foreach($personnel as $p)<option value="{{ $p->id }}" @selected($p->id === $mission->assigned_by)>{{ $p->full_name }}</option>@endforeach
          </select>
          <textarea name="close_note" rows="2" placeholder="ارزیابی و یادداشت مدیر"></textarea>
          <div style="display:flex;gap:6px">
            <button name="action" value="completed" class="btn btn-gold" style="flex:1">✓ تایید و خاتمه</button>
            <button name="action" value="cancelled" class="btn btn-danger" style="flex:1">لغو ماموریت</button>
          </div>
        </form>
      </div>
    </div>
    @endif

    <a class="btn btn-outline" href="{{ route('missions.index') }}" style="width:100%;text-align:center;margin-bottom:8px">← بازگشت</a>
    <form method="POST" action="{{ route('missions.destroy', $mission) }}" onsubmit="return confirm('حذف ماموریت؟')">
      @csrf @method('DELETE')<button class="btn btn-danger" style="width:100%">حذف ماموریت</button>
    </form>
  </div>
</div>
@endsection
