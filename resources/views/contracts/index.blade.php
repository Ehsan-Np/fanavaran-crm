@extends('layouts.app')
@section('title', 'قراردادها و امضای الکترونیک')
@section('content')

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">قرارداد جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('contracts.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>پرسنل *</label>
            <select name="personnel_id" required>
              @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
            </select>
          </div>
          <div><label>قالب قرارداد (اختیاری — متن خودکار با اطلاعات پرسنل پر می‌شود)</label>
            <select name="template_id"><option value="">— بدون قالب (متن دستی) —</option>
              @foreach($templates as $tpl)<option value="{{ $tpl->id }}" @selected($tpl->is_default)>{{ $tpl->name }}{{ $tpl->is_default ? ' ⭐' : '' }}</option>@endforeach
            </select>
          </div>
          <div><label>عنوان قرارداد *</label><input name="title" placeholder="قرارداد کار با مدت موقت" required></div>
          <div><label>شماره قرارداد</label><input name="contract_no"></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>از تاریخ (شمسی)</label><input name="start_jdate" placeholder="1405/01/01"></div>
            <div style="flex:1"><label>تا تاریخ (شمسی)</label><input name="end_jdate" placeholder="1405/12/29"></div>
          </div>
          <div><label>حقوق ماهانه (ریال)</label><input name="monthly_wage" type="number" value="0"></div>
          <div><label>متن دستی (خالی = استفاده از قالب انتخابی)</label><textarea name="body" rows="4" placeholder="در صورت انتخاب قالب، خالی بگذارید — پس از ثبت در ویرایشگر حرفه‌ای قابل ویرایش است"></textarea></div>
          <button class="btn btn-gold">ایجاد قرارداد</button>
        </div>
      </form>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-h">قراردادها ({{ $contracts->total() }})</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>#</th><th>پرسنل</th><th>عنوان</th><th>بازه</th><th>وضعیت</th><th>عملیات</th></tr>
          @forelse($contracts as $c)
          <tr>
            <td>{{ $c->contract_no ?? $c->id }}</td>
            <td>{{ $c->personnel->full_name ?? '' }}</td>
            <td><strong>{{ $c->title }}</strong></td>
            <td style="font-size:12px">{{ $c->start_date ? \Morilog\Jalali\Jalalian::fromDateTime($c->start_date)->format('Y/m/d') : '—' }} تا {{ $c->end_date ? \Morilog\Jalali\Jalalian::fromDateTime($c->end_date)->format('Y/m/d') : '—' }}</td>
            <td>
              @if($c->physical_signed)
                <span class="badge b-green">✓ نسخه فیزیکی امضا شد ({{ $c->physical_signed_at }})</span>
                @if($c->signed_scan_path)<a href="{{ \App\Services\Media::url($c->signed_scan_path) }}" target="_blank" style="font-size:11px">📎 اسکن</a>@endif
              @else
                <span class="badge b-gray">در انتظار امضای فیزیکی</span>
              @endif
            </td>
            <td style="white-space:nowrap">
              <a class="btn btn-sm btn-gold" href="{{ route('contracts.show', $c) }}">✍️ ویرایشگر</a>
              <a class="btn btn-sm btn-primary" href="{{ route('contracts.print', $c) }}" target="_blank" title="نسخه چاپی / ذخیره PDF">🖨 چاپ / PDF</a>
              <form method="POST" action="{{ route('contracts.physical-sign', $c) }}" enctype="multipart/form-data" style="display:inline" onsubmit="return confirm('{{ $c->physical_signed ? 'برداشتن علامت امضای فیزیکی قرارداد؟' : 'تایید می‌کنید پرسنل نسخه چاپی قرارداد را امضا کرده است؟' }}')">
                @csrf
                @unless($c->physical_signed)<input type="file" name="signed_scan" accept=".pdf,.jpg,.jpeg,.png" style="width:140px;font-size:10px" title="اسکن نسخه امضاشده">@endunless
                <input type="hidden" name="signed" value="{{ $c->physical_signed ? 0 : 1 }}">
                <button class="btn btn-sm {{ $c->physical_signed ? 'btn-outline' : 'btn-primary' }}">{{ $c->physical_signed ? '↩ برداشتن علامت' : '☑ نسخه فیزیکی امضا شد' }}</button>
              </form>
              <form method="POST" action="{{ route('contracts.destroy', $c) }}" style="display:inline" onsubmit="return confirm('حذف قرارداد؟')">
                @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
              </form>
            </td>
          </tr>
          @empty
          <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:26px">قراردادی ثبت نشده</td></tr>
          @endforelse
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-h">درخواست‌های امضا (قرارداد / فیش حقوقی / مرخصی)</div>
      <div class="card-b" style="padding:0;overflow-x:auto">
        <table>
          <tr><th>نوع سند</th><th>پرسنل</th><th>وضعیت</th><th>زمان امضا</th><th>IP امضا</th><th>لینک امضا</th></tr>
          @forelse($signatures as $sig)
          <tr>
            <td>{{ \App\Models\SignatureRequest::typeLabel($sig->signable_type) }}</td>
            <td>{{ $sig->personnel->full_name ?? '' }}</td>
            <td><span class="badge {{ $sig->status=='signed'?'b-green':($sig->status=='rejected'?'b-red':'b-gold') }}">{{ ['pending'=>'در انتظار','signed'=>'✓ امضا شده','rejected'=>'رد شده','expired'=>'منقضی'][$sig->status] ?? $sig->status }}</span></td>
            <td>{{ $sig->signed_at ? \Morilog\Jalali\Jalalian::fromDateTime($sig->signed_at)->format('Y/m/d H:i') : '—' }}</td>
            <td style="direction:ltr;font-size:11px">{{ $sig->signed_ip ?? '—' }}</td>
            <td><a class="btn btn-sm btn-outline" href="{{ route('sign.show', $sig->token) }}" target="_blank">مشاهده صفحه امضا</a></td>
          </tr>
          @empty
          <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:26px">درخواستی ثبت نشده</td></tr>
          @endforelse
        </table>
      </div>
    </div>
  </div>
</div>

<div style="padding:10px;background:#f8fafc;border-radius:6px;font-size:12.5px;color:var(--muted)">
  💡 برای ارسال <strong>فیش حقوقی</strong> جهت امضا: از صفحه فیش حقوقی هر پرسنل استفاده کنید. جریان امضا: پیامک لینک ← مشاهده سند ← درخواست کد OTP ← تایید کد ۶ رقمی ← ثبت امضا با IP و زمان.
</div>
@endsection
