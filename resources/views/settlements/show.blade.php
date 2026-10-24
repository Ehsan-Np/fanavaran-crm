@extends('layouts.app')
@section('title', 'تسویه حساب ' . $s->number . ' — ' . $s->personnel->full_name)
@section('content')

<div class="card">
  <div class="card-h">🧾 فیش تسویه {{ $s->number }} — {{ $s->personnel->full_name }}
    <span>
      <a class="btn btn-sm btn-primary" href="{{ route('settlements.print', $s) }}" target="_blank">🖨 چاپ فیش تسویه</a>
      <a class="btn btn-sm btn-gold" href="{{ route('settlements.agreement', $s) }}" target="_blank">📜 توافق‌نامه عدم ادعا (برگه دوم)</a>
      <a class="btn btn-sm btn-outline" href="{{ route('settlements.work-certificate', $s) }}" target="_blank">📜 گواهی کار (ماده ۱۸۷)</a>
      <a class="btn btn-sm btn-outline" href="{{ route('settlements.unemployment-letter', $s) }}" target="_blank">🏛 اعلام خاتمه — بیمه بیکاری</a>
      <form method="POST" action="{{ route('settlements.physical-sign', $s) }}" enctype="multipart/form-data" style="display:inline" onsubmit="return confirm('{{ $s->physical_signed ? 'برداشتن علامت امضای فیزیکی؟ (تسویه به پیش‌نویس برمی‌گردد)' : 'تایید می‌کنید پرسنل نسخه چاپی تسویه را امضا کرده است؟ تسویه نهایی و بدهی‌های کسرشده بسته می‌شوند.' }}')">
        @csrf
        <input type="hidden" name="signed" value="{{ $s->physical_signed ? 0 : 1 }}">
        @unless($s->physical_signed)<input type="file" name="signed_scan" accept=".pdf,.jpg,.jpeg,.png" style="width:150px;font-size:10px" title="اسکن نسخه امضاشده (اختیاری ولی توصیه‌شده — م۱۰ ق.ت.الکترونیکی)">@endunless
        <button class="btn btn-sm {{ $s->physical_signed ? 'btn-outline' : 'btn-gold' }}">{{ $s->physical_signed ? '✓ امضا شده ' . $s->physical_signed_at . ' — برداشتن' : '☑ نسخه فیزیکی امضا شد' }}</button>
      </form>
      @if($s->signed_scan_path)<a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($s->signed_scan_path) }}" target="_blank">📎 اسکن امضاشده</a>@endif
      <a class="btn btn-sm btn-outline" href="{{ route('settlements.index') }}">← فهرست</a>
    </span>
  </div>
  <div class="card-b">
    <form method="POST" action="{{ route('settlements.update', $s) }}">
      @csrf @method('PUT')

      {{-- مشخصات --}}
      <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px">
        <div><label>شماره حکم</label><input name="decree_no" value="{{ $s->decree_no }}"></div>
        <div><label>نوع قرارداد</label><input name="contract_type" value="{{ $s->contract_type }}"></div>
        <div><label>تاریخ شروع *</label><input name="period_start" value="{{ $s->period_start }}" style="direction:ltr;text-align:center" required></div>
        <div><label>تاریخ پایان *</label><input name="period_end" value="{{ $s->period_end }}" style="direction:ltr;text-align:center" required></div>
        <div><label>کارکرد دوره (روز) *</label><input name="worked_days" type="number" value="{{ $s->worked_days }}" required></div>
        <div><label>آخرین دستمزد پایه روزانه *</label><input name="last_daily_wage" type="number" value="{{ (int) $s->last_daily_wage }}" required></div>
        <div><label>نام کارفرما (متن اقرار)</label><input name="employer_name" value="{{ $s->employer_name }}"></div>
        <div style="display:flex;align-items:flex-end;font-size:12px;color:var(--muted)">تعداد حق اولاد: {{ $s->child_count }}</div>
      </div>

      {{-- مطالبات --}}
      <h3 style="margin:16px 0 8px;color:var(--navy);font-size:14px">➕ مطالبات</h3>
      <table id="claimsTbl">
        <tr><th style="width:34%">عنوان</th><th style="width:12%">تعداد/ماه</th><th style="width:20%">مبلغ (ریال)</th><th>توضیحات</th><th style="width:40px"></th></tr>
        @foreach($s->claims ?? [] as $i => $c)
        <tr>
          <td><input name="claims[{{ $i }}][title]" value="{{ $c['title'] }}"></td>
          <td><input name="claims[{{ $i }}][count]" value="{{ $c['count'] }}" style="text-align:center"></td>
          <td><input name="claims[{{ $i }}][amount]" type="number" value="{{ (int) $c['amount'] }}" class="sumC"></td>
          <td><input name="claims[{{ $i }}][note]" value="{{ $c['note'] }}"></td>
          <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove();reSum()">✕</button></td>
        </tr>
        @endforeach
      </table>
      <button type="button" class="btn btn-sm btn-outline" style="margin-top:6px" onclick="addRow('claimsTbl','claims')">+ سطر مطالبه</button>

      {{-- کسورات --}}
      <h3 style="margin:16px 0 8px;color:var(--navy);font-size:14px">➖ کسورات</h3>
      <table id="dedTbl">
        <tr><th style="width:34%">عنوان</th><th style="width:12%">تعداد/ماه</th><th style="width:20%">مبلغ (ریال)</th><th>توضیحات</th><th style="width:40px"></th></tr>
        @foreach($s->deductions ?? [] as $i => $c)
        <tr>
          <td><input name="deductions[{{ $i }}][title]" value="{{ $c['title'] }}"></td>
          <td><input name="deductions[{{ $i }}][count]" value="{{ $c['count'] }}" style="text-align:center"></td>
          <td><input name="deductions[{{ $i }}][amount]" type="number" value="{{ (int) $c['amount'] }}" class="sumD"></td>
          <td><input name="deductions[{{ $i }}][note]" value="{{ $c['note'] }}">
              <input type="hidden" name="deductions[{{ $i }}][debt_id]" value="{{ $c['debt_id'] ?? '' }}"></td>
          <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove();reSum()">✕</button></td>
        </tr>
        @endforeach
      </table>
      <button type="button" class="btn btn-sm btn-outline" style="margin-top:6px" onclick="addRow('dedTbl','deductions')">+ سطر کسر</button>

      {{-- جمع زنده --}}
      <div style="display:flex;gap:14px;margin-top:14px;background:#f8fafc;border-radius:8px;padding:12px;font-weight:700;flex-wrap:wrap">
        <span>جمع مطالبات: <span id="sumClaims" class="money" style="color:#15803d">{{ number_format($s->total_claims) }}</span> ریال</span>
        <span>جمع کسورات: <span id="sumDeds" class="money" style="color:#b91c1c">{{ number_format($s->total_deductions) }}</span> ریال</span>
        <span>خالص تسویه: <span id="sumNet" class="money" style="color:var(--navy);font-size:15px">{{ number_format($s->net_amount) }}</span> ریال</span>
      </div>

      <div style="margin-top:12px"><label>متن اقرارنامه (قابل ویرایش)</label>
        <textarea name="statement" rows="4">{{ $s->statement }}</textarea></div>

      <button class="btn btn-gold" style="margin-top:12px">💾 ذخیره فیش تسویه</button>
    </form>

    <form method="POST" action="{{ route('settlements.destroy', $s) }}" style="margin-top:10px" onsubmit="return confirm('حذف فیش تسویه {{ $s->number }}؟')">
      @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف فیش</button>
    </form>
  </div>
</div>

<script>
let idx = 100;
function addRow(tblId, group) {
  const tbl = document.getElementById(tblId);
  const cls = group === 'claims' ? 'sumC' : 'sumD';
  const tr = document.createElement('tr');
  tr.innerHTML = `<td><input name="${group}[${idx}][title]"></td>
    <td><input name="${group}[${idx}][count]" style="text-align:center"></td>
    <td><input name="${group}[${idx}][amount]" type="number" value="0" class="${cls}"></td>
    <td><input name="${group}[${idx}][note]"></td>
    <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove();reSum()">✕</button></td>`;
  tbl.appendChild(tr); idx++;
  tr.querySelector('.' + cls).addEventListener('input', reSum);
}
function reSum() {
  const sc = [...document.querySelectorAll('.sumC')].reduce((a, x) => a + (+x.value || 0), 0);
  const sd = [...document.querySelectorAll('.sumD')].reduce((a, x) => a + (+x.value || 0), 0);
  document.getElementById('sumClaims').textContent = sc.toLocaleString();
  document.getElementById('sumDeds').textContent = sd.toLocaleString();
  document.getElementById('sumNet').textContent = (sc - sd).toLocaleString();
}
document.querySelectorAll('.sumC,.sumD').forEach(x => x.addEventListener('input', reSum));
</script>
@endsection
