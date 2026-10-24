@extends('layouts.app')
@section('title', 'درخواست‌های مرخصی — گردش کار تایید')
@section('content')

@unless($flow && $flow->steps->count())
<div class="alert alert-err">⚠ زنجیره تایید مرخصی هنوز تنظیم نشده — <a href="{{ route('requests.flows') }}">تنظیم گردش تایید</a></div>
@endunless

<div class="grid g2" style="grid-template-columns: 400px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت درخواست مرخصی</div>
    <div class="card-b">
      <form method="POST" action="{{ route('requests.leaves.store') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>درخواست‌دهنده *</label>
            <select name="personnel_id" required>
              @foreach($personnel as $p)<option value="{{ $p->id }}" data-name="{{ $p->full_name }}" data-nid="{{ $p->national_code }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
            </select>
          </div>

          {{-- (v5.22) تطابق نام و کد ملی — ضد تداخل ثبت نیابتی توسط مدیران --}}
          <div style="border:1.5px solid #fcd34d;background:#fffbeb;border-radius:8px;padding:10px">
            <div style="font-size:11.5px;color:#92400e;font-weight:700;margin-bottom:8px">🔒 تطابق هویتی (الزامی): نام و کد ملی باید دقیقاً با پرونده پرسنل یکی باشد تا مرخصی در پروفایل شخصِ درست ثبت شود.</div>
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>نام و نام خانوادگی *</label><input name="confirm_name" value="{{ old('confirm_name') }}" required></div>
              <div style="flex:1"><label>کد ملی *</label><input name="confirm_national" value="{{ old('confirm_national') }}" style="direction:ltr;text-align:center" required></div>
            </div>
          </div>

          <div><label>نوع مرخصی *</label>
            <select name="type">
              @foreach(\App\Models\LeaveRequest::TYPES as $tk => $tv)
              <option value="{{ $tk }}">{{ $tv }}</option>
              @endforeach
            </select>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>از تاریخ (شمسی) *</label><input name="from_jdate" placeholder="{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}" required></div>
            <div style="flex:1"><label>تا تاریخ (شمسی)</label><input name="to_jdate"></div>
          </div>
          {{-- 🧮 (v5.54) مانده زنده مرخصی استحقاقی — راهنمای آنی؛ مرجع نهایی سرور است --}}
          <div id="leaveBalanceHint" style="display:none;border-radius:8px;padding:9px 12px;font-size:12.5px;line-height:1.9"></div>

          {{-- (v5.22) شیفت دلخواه کاربر در روز مرخصی + ساعت کاری شیفت --}}
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>شیفت در تاریخ مرخصی</label><input name="shift_title" placeholder="مثلاً: شیفت روز / شیفت ۱۲/۲۴" value="{{ old('shift_title') }}"></div>
            <div style="flex:1"><label>ساعت کاری شیفت</label><input name="shift_hours" placeholder="مثلاً: 07:00-19:00" style="direction:ltr;text-align:center" value="{{ old('shift_hours') }}"></div>
          </div>

          <div><label>پیوست گواهی (برای استعلاجی الزامی — تا ۳ روز: پزشک معالج؛ بیش از ۳ روز: تایید پزشک معتمد تامین اجتماعی)</label><input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png"></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>از ساعت (مرخصی ساعتی)</label><input name="from_time" placeholder="10:00"></div>
            <div style="flex:1"><label>تا ساعت</label><input name="to_time" placeholder="13:00"></div>
          </div>
          <div><label>علت</label><textarea name="reason" rows="2"></textarea></div>
          <div style="font-size:11.5px;color:var(--muted);background:#f0fdf4;border:1px solid #bbf7d0;border-radius:6px;padding:8px;line-height:2">
            ✅ پس از تایید نهایی، مرخصی به‌صورت <strong>خودکار در جدول حضور و غیاب همان روز(ها)</strong> ثبت می‌شود (با تطابق نام و کد ملی).
          </div>
          <button class="btn btn-gold">ثبت و شروع گردش تایید</button>
        </div>
      </form>
      @if($flow && $flow->steps->count())
      <div style="margin-top:14px;padding:10px;background:#f8fafc;border-radius:6px;font-size:12px">
        <strong>مسیر تایید:</strong>
        @foreach($flow->steps as $s)<div>{{ $s->step_order }}. {{ $s->title }} — {{ $s->approver->full_name ?? '' }}</div>@endforeach
      </div>
      @endif
    </div>
  </div>

  <div class="card">
    <div class="card-h">درخواست‌های مرخصی ({{ $requests->total() }})</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>#</th><th>درخواست‌دهنده</th><th>نوع / شیفت</th><th>بازه</th><th>وضعیت</th><th>مرحله فعلی / اقدام</th><th>رویت / حضورغیاب</th></tr>
        @forelse($requests as $req)
        <tr>
          <td>{{ $req->id }}</td>
          <td><strong>{{ $req->personnel->full_name ?? '' }}</strong></td>
          <td>{{ \App\Models\LeaveRequest::typeLabel($req->type) }}
            @if($req->shift_title || $req->shift_hours)<div style="font-size:10.5px;color:var(--muted)">⏱ {{ $req->shift_title }} {{ $req->shift_hours ? '('.$req->shift_hours.')' : '' }}</div>@endif
            @if($req->attachment_path)<div><a href="{{ url('storage-file/' . base64_encode($req->attachment_path)) }}" target="_blank" style="font-size:10.5px">📎 گواهی پیوست</a></div>@endif
          </td>
          <td style="font-size:12px">
            {{ $req->from_date ? \Morilog\Jalali\Jalalian::fromDateTime($req->from_date)->format('Y/m/d') : '' }}
            {{ $req->to_date ? ' تا ' . \Morilog\Jalali\Jalalian::fromDateTime($req->to_date)->format('Y/m/d') : '' }}
            {{ $req->from_time ? ' | ' . substr($req->from_time,0,5) . '-' . substr($req->to_time ?? '',0,5) : '' }}
          </td>
          <td><span class="badge {{ $req->flow_status=='approved'?'b-green':($req->flow_status=='rejected'?'b-red':'b-blue') }}">{{ ['pending'=>'در انتظار','in_approval'=>'در گردش تایید','approved'=>'✓ تایید نهایی','rejected'=>'رد شد'][$req->flow_status] ?? $req->flow_status }}</span></td>
          <td>
            @if($req->flow_status === 'in_approval' && $flow)
              @php $step = $flow->steps->firstWhere('step_order', $req->current_step); @endphp
              <div style="font-size:12px;margin-bottom:5px">مرحله {{ $req->current_step }}: <strong>{{ $step->title ?? '' }}</strong> ({{ $step->approver->full_name ?? '' }})</div>
              <form method="POST" action="{{ route('requests.leaves.act', $req) }}" style="display:flex;gap:5px;flex-wrap:wrap">
                @csrf
                {{-- (v5.27) هویت تاییدکننده از حساب لاگین‌شده مشتق می‌شود — فیلد جعل‌پذیر حذف شد --}}
                <input name="comment" placeholder="توضیح" style="width:110px;font-size:11px;padding:5px">
                <button name="action" value="approved" class="btn btn-sm btn-primary">✓ تایید</button>
                <button name="action" value="rejected" class="btn btn-sm btn-danger">✗ رد</button>
              </form>
            @else
              <span style="font-size:11.5px;color:var(--muted)">
                @foreach(\App\Models\RequestApproval::where('approvable_type','leave_request')->where('approvable_id',$req->id)->orderBy('step_order')->get() as $ap)
                  {{ $ap->step_order }}.{{ $ap->action=='approved'?'✓':'✗' }} {{ $ap->step_title }}<br>
                @endforeach
              </span>
            @endif
            <div style="display:flex;gap:4px;flex-wrap:wrap;margin-top:4px">
              <a class="btn btn-sm btn-outline" href="{{ route('requests.leaves.print', $req) }}" target="_blank">🖨 چاپ</a>
              <button type="button" class="btn btn-sm btn-outline" onclick="document.getElementById('editLv{{ $req->id }}').style.display='flex'">✏ ویرایش</button>
            </div>

            {{-- (v5.22) مودال ویرایش کامل درخواست --}}
            <div id="editLv{{ $req->id }}" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:999;align-items:center;justify-content:center" onclick="if(event.target===this)this.style.display='none'">
              <div class="card" style="width:520px;max-width:94vw;margin:0;max-height:90vh;overflow-y:auto" onclick="event.stopPropagation()">
                <div class="card-h">✏ ویرایش درخواست مرخصی #{{ $req->id }} — {{ $req->personnel->full_name ?? '' }}</div>
                <div class="card-b">
                  <form method="POST" action="{{ route('requests.leaves.update', $req) }}">
                    @csrf @method('PUT')
                    <div style="display:grid;gap:10px">
                      <div><label>نوع مرخصی *</label>
                        <select name="type">
                          @foreach(\App\Models\LeaveRequest::TYPES as $tk => $tv)<option value="{{ $tk }}" @selected($req->type==$tk)>{{ $tv }}</option>@endforeach
                        </select>
                      </div>
                      <div style="display:flex;gap:8px">
                        <div style="flex:1"><label>از تاریخ *</label><input name="from_jdate" value="{{ $req->from_date ? \Morilog\Jalali\Jalalian::fromDateTime($req->from_date)->format('Y/m/d') : '' }}" style="direction:ltr;text-align:center" required></div>
                        <div style="flex:1"><label>تا تاریخ</label><input name="to_jdate" value="{{ $req->to_date ? \Morilog\Jalali\Jalalian::fromDateTime($req->to_date)->format('Y/m/d') : '' }}" style="direction:ltr;text-align:center"></div>
                      </div>
                      <div style="display:flex;gap:8px">
                        <div style="flex:1"><label>شیفت</label><input name="shift_title" value="{{ $req->shift_title }}"></div>
                        <div style="flex:1"><label>ساعت کاری شیفت</label><input name="shift_hours" value="{{ $req->shift_hours }}" style="direction:ltr;text-align:center"></div>
                      </div>
                      <div style="display:flex;gap:8px">
                        <div style="flex:1"><label>از ساعت</label><input name="from_time" value="{{ $req->from_time ? substr($req->from_time,0,5) : '' }}"></div>
                        <div style="flex:1"><label>تا ساعت</label><input name="to_time" value="{{ $req->to_time ? substr($req->to_time,0,5) : '' }}"></div>
                      </div>
                      <div><label>علت</label><textarea name="reason" rows="2">{{ $req->reason }}</textarea></div>
                      @if($req->attendance_synced_at)
                      <div style="font-size:11px;color:#92400e;background:#fffbeb;border:1px solid #fcd34d;border-radius:6px;padding:7px">⚠ این مرخصی قبلاً در حضورغیاب درج شده — پس از ویرایش، رکوردهای حضورغیاب هم خودکار به‌روزرسانی می‌شوند.</div>
                      @endif
                      <div style="display:flex;gap:8px">
                        <button class="btn btn-gold" style="flex:1">💾 ذخیره ویرایش کامل</button>
                        <button type="button" class="btn btn-outline" onclick="document.getElementById('editLv{{ $req->id }}').style.display='none'">انصراف</button>
                      </div>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </td>
          <td style="font-size:11px">
            {{-- (v5.22) تاریخچه شفاف رویت --}}
            <details>
              <summary style="cursor:pointer;font-weight:700">👁 {{ $req->views->count() }} رویت</summary>
              <div style="max-height:120px;overflow-y:auto;margin-top:4px">
                @forelse($req->views as $v)
                <div style="border-bottom:1px dashed var(--border);padding:2px 0">{{ $v->user->name ?? '—' }} <span style="color:var(--muted);direction:ltr;display:inline-block">{{ $v->jdt }}</span></div>
                @empty
                <div style="color:var(--muted)">رویتی ثبت نشده</div>
                @endforelse
              </div>
            </details>
            @if($req->attendance_synced_at)
              <span class="badge b-green" style="font-size:10px;margin-top:4px">✓ در حضورغیاب ثبت شد</span>
            @elseif($req->flow_status === 'approved')
              <span class="badge b-gold" style="font-size:10px;margin-top:4px">در انتظار درج حضورغیاب</span>
            @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">درخواستی ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $requests->links() }}

<script>
// (v5.22) پر کردن خودکار نام/کدملی تطابق از پرسنل انتخابی (قابل ویرایش برای سنجش صحت)
document.querySelector('select[name=personnel_id]')?.addEventListener('change', function () {
  const o = this.selectedOptions[0];
  document.querySelector('input[name=confirm_name]').value = o?.dataset.name || '';
  document.querySelector('input[name=confirm_national]').value = o?.dataset.nid || '';
});
document.querySelector('select[name=personnel_id]')?.dispatchEvent(new Event('change'));

/* 🧮 (v5.54) مانده زنده مرخصی: با انتخاب پرسنل/بازه، مانده استحقاقی روزشمار نمایش
 * داده می‌شود؛ اگر درخواست بیش از مانده باشد هشدار «تبدیل خودکار به ماده ۷۲» می‌آید
 * (سرور مرجع نهایی تبدیل است — این راهنما برای شفافیت پیش از ثبت است). */
(function () {
  var hint = document.getElementById('leaveBalanceHint');
  var pid = document.querySelector('select[name=personnel_id]');
  var fromJ = document.querySelector('input[name=from_jdate]');
  var toJ = document.querySelector('input[name=to_jdate]');
  if (!hint || !pid) return;
  var t = null;
  function refresh() {
    if (!pid.value || !fromJ.value) { hint.style.display = 'none'; return; }
    clearTimeout(t);
    t = setTimeout(function () {
      fetch('{{ route('requests.leaves.balance') }}?personnel_id=' + pid.value +
            '&from_jdate=' + encodeURIComponent(fromJ.value) + '&to_jdate=' + encodeURIComponent(toJ.value || fromJ.value),
            { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) {
          if (!d) return;
          hint.style.display = 'block';
          hint.style.background = d.exceeds ? '#fdedec' : '#eafaf1';
          hint.style.border = '1px solid ' + (d.exceeds ? '#f1948a' : '#82e0aa');
          hint.textContent = (d.exceeds ? '⚠ ' : '🧮 ') + d.hint +
            (d.requested ? ' | روزهای درخواستی: ' + d.requested : '');
        }).catch(function () {});
    }, 400);
  }
  pid.addEventListener('change', refresh);
  fromJ && fromJ.addEventListener('input', refresh);
  toJ && toJ.addEventListener('input', refresh);
})();
</script>

{{-- ═══ 🔄 (v5.54) تعویض شیفت (Shift Swapping) — با تایید سرپرست، بدون اثر بر موتور حقوق ═══ --}}
<div class="card" style="margin-top:16px">
  <div class="card-h">🔄 تعویض شیفت با همکار (با تایید سرپرست)</div>
  <div class="card-b">
    <form method="POST" action="{{ route('requests.shift-swaps.store') }}"
          style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;background:#f6f9fc;border:1px solid var(--border);border-radius:8px;padding:10px;margin-bottom:12px">
      @csrf
      <div><label style="font-size:11.5px">درخواست‌دهنده *</label>
        <select name="requester_id" style="width:170px" required>
          @foreach($personnel as $pp)
            <option value="{{ $pp->id }}" @selected(auth()->user()->personnel_id == $pp->id)>{{ $pp->code }} — {{ $pp->full_name }}</option>
          @endforeach
        </select></div>
      <div><label style="font-size:11.5px">همکار جایگزین (هم‌رده) *</label>
        <select name="target_id" style="width:170px" required>
          <option value="">— انتخاب —</option>
          @foreach($personnel as $pp)<option value="{{ $pp->id }}">{{ $pp->code }} — {{ $pp->full_name }}</option>@endforeach
        </select></div>
      <div><label style="font-size:11.5px">تاریخ شیفت *</label><input name="jdate" placeholder="{{ \Morilog\Jalali\Jalalian::now()->addDays(1)->format('Y/m/d') }}" style="width:110px;direction:ltr;text-align:center" required></div>
      <div style="flex:1;min-width:160px"><label style="font-size:11.5px">توضیح</label><input name="note" placeholder="اختیاری"></div>
      <button class="btn btn-sm btn-primary">🔄 ثبت درخواست تعویض</button>
    </form>

    @if($swaps->count())
    <table>
      <tr><th>#</th><th>درخواست‌دهنده ⇄ جایگزین</th><th>تاریخ</th><th>وضعیت</th><th>سرپرست</th><th></th></tr>
      @foreach($swaps as $sw)
      <tr>
        <td>{{ $sw->id }}</td>
        <td>{{ $sw->requester->full_name ?? '—' }} ⇄ {{ $sw->target->full_name ?? '—' }}
          @if($sw->note)<div style="font-size:11px;color:var(--muted)">{{ $sw->note }}</div>@endif
          @if($sw->reject_reason)<div style="font-size:11px;color:var(--red)">علت رد: {{ $sw->reject_reason }}</div>@endif
        </td>
        <td style="direction:ltr;text-align:center">{{ $sw->jdate }}</td>
        <td><span class="badge {{ ['pending' => 'b-gold', 'approved' => 'b-green', 'rejected' => 'b-red'][$sw->status] }}">{{ $sw->statusLabel() }}</span></td>
        <td>{{ $sw->approver->full_name ?? '—' }}</td>
        <td style="white-space:nowrap">
          @if($sw->status === 'pending' && $canApproveSwap)
          <form method="POST" action="{{ route('requests.shift-swaps.act', $sw) }}" style="display:inline">@csrf
            <input type="hidden" name="action" value="approved">
            <button class="btn btn-sm btn-gold" onclick="return confirm('تعویض شیفت {{ $sw->jdate }} تایید شود؟ شیفت هر دو نفر در جدول جابجا می‌شود.')">✔ تایید</button>
          </form>
          <form method="POST" action="{{ route('requests.shift-swaps.act', $sw) }}" style="display:inline">@csrf
            <input type="hidden" name="action" value="rejected">
            <input type="hidden" name="reject_reason" value="">
            <button class="btn btn-sm btn-danger" onclick="var x = prompt('علت رد (اختیاری):'); if (x === null) return false; this.form.reject_reason.value = x; return true;">✕ رد</button>
          </form>
          @endif
        </td>
      </tr>
      @endforeach
    </table>
    @else
    <div style="color:var(--muted);font-size:12.5px">درخواستی ثبت نشده — پرسنل شیفت تولید می‌توانند شیفت یک روز خود را با همکار هم‌رده جابجا کنند؛ پس از تایید سرپرست، جدول شیفت هر دو نفر خودکار به‌روز می‌شود و دستمزد/اضافه‌کار از حضورغیاب واقعی محاسبه می‌ماند.</div>
    @endif
  </div>
</div>
@endsection
