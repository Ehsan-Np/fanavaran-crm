@extends('layouts.app')
@section('title', 'درخواست‌های مرخصی — گردش کار تایید')
@section('content')

@unless($flow && $flow->steps->count())
<div class="alert alert-err">⚠ زنجیره تایید مرخصی هنوز تنظیم نشده — <a href="{{ route('requests.flows') }}">تنظیم گردش تایید</a></div>
@endunless

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">ثبت درخواست مرخصی</div>
    <div class="card-b">
      <form method="POST" action="{{ route('requests.leaves.store') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>درخواست‌دهنده *</label>
            <select name="personnel_id" required>
              @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
            </select>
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
          <div><label>پیوست گواهی (برای استعلاجی الزامی — تا ۳ روز: پزشک معالج؛ بیش از ۳ روز: تایید پزشک معتمد تامین اجتماعی)</label><input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png"></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>از ساعت (مرخصی ساعتی)</label><input name="from_time" placeholder="10:00"></div>
            <div style="flex:1"><label>تا ساعت</label><input name="to_time" placeholder="13:00"></div>
          </div>
          <div><label>علت</label><textarea name="reason" rows="2"></textarea></div>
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
        <tr><th>#</th><th>درخواست‌دهنده</th><th>نوع</th><th>بازه</th><th>وضعیت</th><th>مرحله فعلی / اقدام</th></tr>
        @forelse($requests as $req)
        <tr>
          <td>{{ $req->id }}</td>
          <td><strong>{{ $req->personnel->full_name ?? '' }}</strong></td>
          <td>{{ \App\Models\LeaveRequest::typeLabel($req->type) }}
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
                <input type="hidden" name="approver_id" value="{{ $step->approver_id ?? '' }}">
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
            <a class="btn btn-sm btn-outline" href="{{ route('requests.leaves.print', $req) }}" target="_blank" style="margin-top:4px">🖨 چاپ</a>
          </td>
        </tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:30px">درخواستی ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $requests->links() }}
@endsection
