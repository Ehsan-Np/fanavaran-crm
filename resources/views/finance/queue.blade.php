@extends('layouts.app')
@section('title', 'پنل حسابداری — صف واریز درخواست‌ها')
@section('content')

<div class="grid g3" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ $stats['queue_count'] }}</div><div class="lbl">در صف واریز</div></div>
  <div class="stat"><div class="num" style="font-size:19px">{{ number_format($stats['queue_amount']) }}</div><div class="lbl">جمع مبالغ صف (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:19px">{{ number_format($stats['paid_month']) }}</div><div class="lbl">واریزشده این ماه (ریال)</div></div>
</div>

<div class="card">
  <div class="card-h">صف واریز — درخواست‌های تاییدشده ({{ $queue->count() }})</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>نوع</th><th>درخواست‌دهنده</th><th>واحد</th><th>مبلغ مصوب</th><th>مسیر تایید طی‌شده</th><th>ثبت واریز</th></tr>
      @forelse($queue as $req)
      <tr>
        <td><span class="badge {{ $req->type=='advance'?'b-blue':'b-gold' }}">{{ \App\Models\MoneyRequest::typeLabel($req->type) }}</span></td>
        <td><strong>{{ $req->personnel->full_name ?? '' }}</strong><br><span style="font-size:11px;color:var(--muted)">حساب: {{ $req->personnel->bank_account ?? '—' }} {{ $req->personnel->bank_name ? '('.$req->personnel->bank_name.')' : '' }}</span></td>
        <td>{{ $req->personnel->department->name ?? '—' }}</td>
        <td class="money"><strong>{{ number_format((float)$req->amount) }}</strong>@if($req->installments)<br><span style="font-size:11px;color:var(--muted)">{{ $req->installments }} قسط</span>@endif</td>
        <td style="font-size:11px">
          @foreach($req->approvals as $ap)
            <div>✓ {{ $ap->step_title }} — {{ $ap->approver->full_name ?? '' }} ({{ \Morilog\Jalali\Jalalian::fromDateTime($ap->acted_at)->format('m/d H:i') }})</div>
          @endforeach
        </td>
        <td style="min-width:340px">
          <form method="POST" action="{{ route('finance.pay', $req) }}" enctype="multipart/form-data" style="display:grid;gap:6px">
            @csrf
            <div style="display:flex;gap:6px">
              <select name="payer_id" style="flex:1;font-size:12px" required>
                <option value="">— حسابدار واریزکننده —</option>
                @foreach($accountants as $a)<option value="{{ $a->id }}">{{ $a->full_name }}</option>@endforeach
              </select>
              <input name="paid_amount" type="number" value="{{ (int)$req->amount }}" style="flex:1;font-size:12px" required>
            </div>
            <div style="display:flex;gap:6px">
              <input name="payment_reference" placeholder="شماره پیگیری" style="flex:1;font-size:12px">
              <label class="btn btn-sm btn-outline" style="cursor:pointer;margin:0">📎 رسید<input type="file" name="receipt" accept="image/*" style="display:none" onchange="this.parentElement.style.background='#faf3d9'"></label>
            </div>
            <input name="finance_note" placeholder="یادداشت حسابداری (اختیاری)" style="font-size:12px">
            <div style="display:flex;gap:8px;flex-wrap:wrap;padding:6px;background:#f8fafc;border-radius:5px;font-size:11px">
              <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="kavenegar" checked style="width:auto">پیامک</label>
              <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="bale" style="width:auto">بله</label>
              <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="telegram" style="width:auto">تلگرام</label>
              <label style="display:flex;gap:4px;align-items:center;margin:0;font-weight:400"><input type="checkbox" name="channels[]" value="rubika" style="width:auto">روبیکا</label>
            </div>
            <button class="btn btn-sm btn-gold">💰 ثبت واریز + ارسال رسید و اطلاع‌رسانی</button>
          </form>
        </td>
      </tr>
      @empty
      <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:30px">صف واریز خالی است ✓</td></tr>
      @endforelse
    </table>
  </div>
</div>

<div class="card">
  <div class="card-h">واریزهای اخیر</div>
  <div class="card-b" style="padding:0;overflow-x:auto">
    <table>
      <tr><th>نوع</th><th>گیرنده</th><th>مبلغ واریزی</th><th>تاریخ واریز</th><th>واریزکننده</th><th>پیگیری</th><th>رسید</th></tr>
      @forelse($paid as $req)
      <tr>
        <td>{{ \App\Models\MoneyRequest::typeLabel($req->type) }}</td>
        <td>{{ $req->personnel->full_name ?? '' }}</td>
        <td class="money">{{ number_format((float)$req->paid_amount) }}</td>
        <td>{{ $req->paid_jdate }}</td>
        <td>{{ $req->payer->full_name ?? '—' }}</td>
        <td>{{ $req->payment_reference ?? '—' }}</td>
        <td>@if($req->receipt_path)<a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($req->receipt_path) }}" target="_blank">مشاهده رسید</a>@else —@endif</td>
      </tr>
      @empty
      <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:26px">واریزی ثبت نشده</td></tr>
      @endforelse
    </table>
  </div>
</div>
@endsection
