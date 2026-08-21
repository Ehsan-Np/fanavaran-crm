{{-- بخش مشترک لیست و فرم درخواست‌های مالی (مساعده / وام) --}}
@php $typeLabel = \App\Models\MoneyRequest::typeLabel($type); @endphp

<div class="grid g4" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ $stats['pending'] }}</div><div class="lbl">در گردش تایید</div></div>
  <div class="stat"><div class="num">{{ $stats['finance'] }}</div><div class="lbl">در صف واریز حسابداری</div></div>
  <div class="stat"><div class="num" style="font-size:19px">{{ number_format($stats['paid_month']) }}</div><div class="lbl">واریزشده این ماه (ریال)</div></div>
  <div class="stat"><div class="num">{{ $flow ? $flow->steps->count() : 0 }}</div><div class="lbl">مراحل زنجیره تایید</div></div>
</div>

@unless($flow && $flow->steps->count())
<div class="alert alert-err">⚠ زنجیره تایید {{ $typeLabel }} هنوز تنظیم نشده — <a href="{{ route('requests.flows') }}">تنظیم گردش تایید</a></div>
@endunless

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت درخواست {{ $typeLabel }} جدید {!! \App\Services\LegalGuide::icon('loan.request') !!}</div>
    <div class="card-b">
      <form method="POST" action="{{ route('requests.money.store') }}">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">
        <div style="display:grid;gap:10px">
          <div><label>درخواست‌دهنده *</label>
            <select name="personnel_id" required>
              @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
            </select>
          </div>
          <div><label>مبلغ درخواستی (ریال) *</label><input name="amount" type="number" min="1000" placeholder="مثلاً 50000000" required></div>
          @if($type === 'loan')
          <div><label>تعداد اقساط *</label><input name="installments" type="number" min="1" max="60" value="10" required></div>
          @endif
          <div><label>علت / توضیحات</label><textarea name="reason" rows="3"></textarea></div>
          <button class="btn btn-gold">ثبت و شروع گردش تایید</button>
        </div>
      </form>
      @if($flow && $flow->steps->count())
      <div style="margin-top:14px;padding:10px;background:#f8fafc;border-radius:6px;font-size:12px">
        <strong>مسیر تایید:</strong>
        @foreach($flow->steps as $s)
          <div>{{ $s->step_order }}. {{ $s->title }} — {{ $s->approver->full_name ?? '' }}</div>
        @endforeach
        @if($flow->auto_refer_finance)<div style="color:var(--green)">↳ سپس ارجاع خودکار به حسابداری</div>@endif
      </div>
      @endif
    </div>
  </div>

  <div class="card">
    <div class="card-h">درخواست‌های {{ $typeLabel }} ({{ $requests->total() }})</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>#</th><th>درخواست‌دهنده</th><th>مبلغ (ریال)</th>@if($type==='loan')<th>اقساط</th>@endif<th>تاریخ</th><th>وضعیت</th><th>مرحله فعلی / اقدام</th><th></th></tr>
        @forelse($requests as $req)
        <tr>
          <td>{{ $req->id }}</td>
          <td><strong>{{ $req->personnel->full_name ?? '' }}</strong></td>
          <td class="money">{{ number_format((float)$req->amount) }}</td>
          @if($type==='loan')<td>{{ $req->installments }}</td>@endif
          <td>{{ $req->request_jdate }}</td>
          <td><span class="badge {{ in_array($req->status,['paid'])?'b-green':($req->status=='rejected'?'b-red':($req->status=='referred_finance'?'b-gold':'b-blue')) }}">{{ \App\Models\MoneyRequest::statusLabel($req->status) }}</span></td>
          <td>
            @if($req->status === 'in_approval' && $flow)
              @php $step = $flow->steps->firstWhere('step_order', $req->current_step); @endphp
              <div style="font-size:12px;margin-bottom:5px">مرحله {{ $req->current_step }}: <strong>{{ $step->title ?? '' }}</strong> ({{ $step->approver->full_name ?? '' }})</div>
              <form method="POST" action="{{ route('requests.money.act', $req) }}" style="display:flex;gap:5px;flex-wrap:wrap">
                @csrf
                {{-- (v5.27) هویت تاییدکننده از حساب لاگین‌شده مشتق می‌شود — فیلد جعل‌پذیر حذف شد --}}
                <input name="comment" placeholder="توضیح (اختیاری)" style="width:120px;font-size:11px;padding:5px">
                <button name="action" value="approved" class="btn btn-sm btn-primary">✓ تایید</button>
                <button name="action" value="rejected" class="btn btn-sm btn-danger">✗ رد</button>
              </form>
            @elseif($req->approvals->count())
              <div style="font-size:11px">
                @foreach($req->approvals as $ap)
                  <div>{{ $ap->step_order }}. {{ $ap->step_title }}: <span style="color:{{ $ap->action=='approved'?'var(--green)':'var(--red)' }}">{{ $ap->action=='approved'?'تایید':'رد' }}</span> — {{ $ap->approver->full_name ?? '' }}</div>
                @endforeach
                @if($req->status === 'paid')<div style="color:var(--green)">💰 واریز: {{ $req->paid_jdate }} — {{ number_format((float)$req->paid_amount) }} ریال @if($req->receipt_path)| <a href="{{ \App\Services\Media::url($req->receipt_path) }}" target="_blank">رسید</a>@endif</div>@endif
                <a class="btn btn-sm btn-outline" href="{{ route('requests.money.print', $req) }}" target="_blank" style="margin-top:4px">🖨 چاپ فرم درخواست</a>
              </div>
            @else — @endif
          </td>
          <td style="white-space:nowrap">
            {{-- (v5.22) تاریخچه شفاف رویت --}}
            <details style="font-size:11px;margin-bottom:4px">
              <summary style="cursor:pointer;font-weight:700">👁 {{ $req->views->count() }} رویت</summary>
              <div style="max-height:110px;overflow-y:auto;margin-top:4px">
                @forelse($req->views as $v)
                <div style="border-bottom:1px dashed var(--border);padding:2px 0">{{ $v->user->name ?? '—' }} <span style="color:var(--muted);direction:ltr;display:inline-block">{{ $v->jdt }}</span></div>
                @empty<div style="color:var(--muted)">رویتی ثبت نشده</div>@endforelse
              </div>
            </details>
            <button type="button" class="btn btn-sm btn-outline" onclick="document.getElementById('editMr{{ $req->id }}').style.display='flex'">✏ ویرایش</button>
            <form method="POST" action="{{ route('requests.money.destroy', $req) }}" onsubmit="return confirm('حذف درخواست؟')" style="display:inline">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>

            {{-- (v5.22) مودال ویرایش کامل درخواست مالی --}}
            <div id="editMr{{ $req->id }}" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:999;align-items:center;justify-content:center" onclick="if(event.target===this)this.style.display='none'">
              <div class="card" style="width:460px;max-width:94vw;margin:0" onclick="event.stopPropagation()">
                <div class="card-h">✏ ویرایش درخواست {{ $typeLabel }} #{{ $req->id }}</div>
                <div class="card-b">
                  <form method="POST" action="{{ route('requests.money.update', $req) }}">
                    @csrf @method('PUT')
                    <div style="display:grid;gap:10px;text-align:right">
                      <div><label>درخواست‌دهنده *</label>
                        <select name="personnel_id">
                          @foreach($personnel as $p)<option value="{{ $p->id }}" @selected($req->personnel_id==$p->id)>{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
                        </select>
                      </div>
                      <div><label>مبلغ (ریال) *</label><input name="amount" type="number" min="1000" value="{{ (int)$req->amount }}" required></div>
                      @if($type === 'loan')
                      <div><label>تعداد اقساط *</label><input name="installments" type="number" min="1" max="60" value="{{ (int)$req->installments }}"></div>
                      @endif
                      <div><label>علت / توضیحات</label><textarea name="reason" rows="2">{{ $req->reason }}</textarea></div>
                      <div style="display:flex;gap:8px">
                        <button class="btn btn-gold" style="flex:1">💾 ذخیره ویرایش کامل</button>
                        <button type="button" class="btn btn-outline" onclick="document.getElementById('editMr{{ $req->id }}').style.display='none'">انصراف</button>
                      </div>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </td>
        </tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:30px">درخواستی ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $requests->links() }}
