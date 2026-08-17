@extends('layouts.app')
@section('title', 'گواهی اشتغال به کار')
@section('content')

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">📄 درخواست گواهی اشتغال {!! \App\Services\LegalGuide::icon('cert.employment') !!}</div>
    <div class="card-b">
      <div style="background:#eef4fb;border:1px solid #bfdbfe;border-radius:8px;padding:10px;font-size:12px;line-height:2;margin-bottom:12px">
        ⚖ <strong>مبنای قانونی:</strong> طبق ماده ۱۸۷ قانون کار، کارفرما مکلف است بنا به درخواست کارگر، گواهی انجام کار صادر کند. گواهی با شماره یکتا و QR اصالت‌سنجی صادر می‌شود و مرجع دریافت‌کننده می‌تواند آنلاین صحت آن را استعلام کند.
      </div>
      <form method="POST" action="{{ route('certificates.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>هدف درخواست * {!! \App\Services\LegalGuide::icon('cert.salary') !!}</label>
            <select name="purpose" required>
              @foreach($purposes as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
            </select>
          </div>
          <div><label>خطاب به (نام دقیق مرجع) *</label><input name="addressed_to" required placeholder="بانک ملت — شعبه مرکزی شیراز"></div>
          <div><label>توضیح تکمیلی</label><input name="purpose_note" placeholder="بابت ضمانت وام آقای ..."></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>مدت اعتبار گواهی</label>
              <select name="validity_months"><option value="1">۱ ماه</option><option value="2">۲ ماه</option><option value="3">۳ ماه</option><option value="6">۶ ماه</option></select>
            </div>
          </div>
          <label style="display:flex;gap:8px;align-items:center;font-weight:400;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:10px;font-size:12.5px">
            <input type="checkbox" name="include_salary" value="1" style="width:18px;height:18px">
            <span>رضایت دارم <strong>مبلغ حقوق</strong> در گواهی درج شود (برای گواهی کسر از حقوق بانک الزامی است — داده مالی شخصی شماست و فقط با رضایت شما درج می‌شود)</span>
          </label>
          <button class="btn btn-gold">📨 ثبت درخواست</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      {{ $isManager ? 'همه درخواست‌های گواهی اشتغال' : 'درخواست‌های من' }}
      @if($isManager && $pendingCount)<span class="badge b-red">{{ $pendingCount }} در انتظار تایید</span>@endif
      <form method="GET" style="margin-right:auto">
        <select name="status" onchange="this.form.submit()">
          <option value="">همه وضعیت‌ها</option>
          <option value="pending" @selected(request('status')=='pending')>در انتظار</option>
          <option value="issued" @selected(request('status')=='issued')>صادرشده</option>
          <option value="rejected" @selected(request('status')=='rejected')>ردشده</option>
        </select>
      </form>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>شماره</th>@if($isManager)<th>پرسنل</th>@endif<th>هدف</th><th>خطاب به</th><th>حقوق؟</th><th>تاریخ</th><th>وضعیت</th><th></th></tr>
        @forelse($certs as $c)
        <tr>
          <td><strong>{{ $c->cert_no }}</strong></td>
          @if($isManager)<td>{{ $c->personnel->full_name ?? '—' }}</td>@endif
          <td style="font-size:12px">{{ $c->purposeLabel() }}@if($c->purpose_note)<div style="font-size:10.5px;color:var(--muted)">{{ $c->purpose_note }}</div>@endif</td>
          <td style="font-size:12px">{{ $c->addressed_to }}</td>
          <td>{{ $c->include_salary ? '✓ با حقوق' : '— بدون' }}</td>
          <td style="font-size:11px">{{ $c->jdate }}</td>
          <td>
            @php $map = ['pending'=>'b-gold','issued'=>'b-green','rejected'=>'b-red','approved'=>'b-green']; @endphp
            <span class="badge {{ $map[$c->status] ?? 'b-gray' }}">{{ $c->statusLabel() }}</span>
            @if($c->status === 'rejected' && $c->reject_reason)<div style="font-size:10.5px;color:var(--red)">{{ $c->reject_reason }}</div>@endif
          </td>
          <td style="white-space:nowrap">
            @if($c->status === 'issued')
              <a class="btn btn-sm btn-primary" href="{{ route('certificates.print', $c) }}" target="_blank">🖨 چاپ</a>
            @endif
            @if($isManager && $c->status === 'pending')
              <form method="POST" action="{{ route('certificates.approve', $c) }}" style="display:inline">@csrf<button class="btn btn-sm btn-gold">✓ تایید و صدور</button></form>
              <button class="btn btn-sm btn-outline" style="color:var(--red)" onclick="var f=document.getElementById('rej{{ $c->id }}');f.style.display=f.style.display==='none'?'':'none'">✕ رد</button>
              <form id="rej{{ $c->id }}" method="POST" action="{{ route('certificates.reject', $c) }}" style="display:none;margin-top:4px">@csrf
                <input name="reject_reason" placeholder="علت رد" required style="width:150px;padding:4px">
                <button class="btn btn-sm btn-outline">ثبت رد</button>
              </form>
            @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px">درخواستی ثبت نشده است.</td></tr>
        @endforelse
      </table>
    </div>
    <div style="padding:10px">{{ $certs->links() }}</div>
  </div>
</div>

@endsection
