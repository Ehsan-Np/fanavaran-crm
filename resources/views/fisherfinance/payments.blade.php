@extends('layouts.app')
@section('title', 'واریزی‌های صیادان')
@section('content')

<div class="grid g4" style="margin-bottom:20px">
  <div class="stat gold"><div class="num" style="font-size:18px">{{ number_format($stats['total']) }}</div><div class="lbl">جمع کل واریزی‌ها (ریال)</div></div>
  <div class="stat"><div class="num" style="font-size:18px">{{ number_format($stats['month']) }}</div><div class="lbl">واریزی این ماه (ریال)</div></div>
  <div class="stat"><div class="num">{{ $stats['auto'] }}</div><div class="lbl">ثبت خودکار از پیامک</div></div>
  <div class="stat"><div class="num">{{ $stats['pending_sms'] }}</div><div class="lbl">پیامک در انتظار بررسی</div></div>
</div>

<div class="grid g2" style="grid-template-columns: 360px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت دستی واریزی</div>
    <div class="card-b">
      <form method="POST" action="{{ route('fisherfinance.payments.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>صیاد *</label>
            <select name="fisherman_id" required>
              @foreach($fishermen as $f)<option value="{{ $f->id }}">{{ $f->name }}</option>@endforeach
            </select>
          </div>
          <div><label>مبلغ (ریال) *</label><input name="amount" type="number" min="1000" required></div>
          <div><label>تاریخ (شمسی) *</label><input name="jdate" value="{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}" required></div>
          <div><label>بانک</label><input name="bank_name"></div>
          <div><label>شماره پیگیری</label><input name="reference_no"></div>
          <div><label>توضیحات</label><textarea name="notes" rows="2"></textarea></div>
          <button class="btn btn-gold">ثبت واریزی</button>
        </div>
      </form>
      <div style="margin-top:12px;padding:10px;background:#f8fafc;border-radius:6px;font-size:12px;color:var(--muted)">
        💡 برای ثبت خودکار از پیامک بانکی، بخش <a href="{{ route('fisherfinance.sms') }}">مانیتور پیامک بانکی</a> را تنظیم کنید.
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:8px">
        <select name="fisherman_id" style="width:180px"><option value="">همه صیادان</option>
          @foreach($fishermen as $f)<option value="{{ $f->id }}" @selected(request('fisherman_id')==$f->id)>{{ $f->name }}</option>@endforeach
        </select>
        <select name="source" style="width:150px"><option value="">همه منابع</option>
          <option value="manual" @selected(request('source')=='manual')>دستی</option>
          <option value="sms_auto" @selected(request('source')=='sms_auto')>خودکار از پیامک</option>
        </select>
        <button class="btn btn-sm btn-primary">فیلتر</button>
      </form>
      <span>{{ $payments->total() }} واریزی</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>تاریخ</th><th>صیاد</th><th>مبلغ (ریال)</th><th>بانک</th><th>پیگیری</th><th>منبع ثبت</th><th></th></tr>
        @forelse($payments as $pay)
        <tr @if($pay->is_duplicate) style="background:#fff5f5" @endif>
          <td>{{ $pay->jdate }} {{ $pay->time ? substr($pay->time,0,5) : '' }}</td>
          <td><strong>{{ $pay->fisherman->name ?? '—' }}</strong> @if($pay->is_duplicate)<span class="badge b-red">⚠ تکراری (رکورد #{{ $pay->duplicate_of }})</span>@endif</td>
          <td class="money"><strong>{{ number_format((float)$pay->amount) }}</strong></td>
          <td>{{ $pay->bank_name ?? '—' }}</td>
          <td>{{ $pay->reference_no ?? '—' }}</td>
          <td><span class="badge {{ $pay->source=='sms_auto'?'b-green':'b-gray' }}">{{ \App\Models\FishermanPayment::sourceLabel($pay->source) }}</span></td>
          <td>
            <form method="POST" action="{{ route('fisherfinance.payments.destroy', $pay) }}" onsubmit="return confirm('حذف واریزی؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">واریزی ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $payments->links() }}
@endsection
