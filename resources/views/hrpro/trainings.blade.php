@extends('layouts.app')
@section('title', 'آموزش و گواهینامه‌های پرسنل')
@section('content')

@if($expiring->count())
<div class="card" style="border-right:4px solid var(--accent);margin-bottom:14px">
  <div class="card-h">⏰ گواهینامه‌های نزدیک انقضا / منقضی ({{ $expiring->count() }})</div>
  <div class="card-b" style="padding:0">
    <table>
      <tr><th>پرسنل</th><th>دوره</th><th>انقضا</th></tr>
      @foreach($expiring as $tr)
      <tr><td>{{ $tr->personnel->full_name ?? '' }}</td><td>{{ $tr->title }}</td><td><span class="badge b-red">{{ $tr->expire_jdate }}</span></td></tr>
      @endforeach
    </table>
  </div>
</div>
@endif

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">🎓 ثبت دوره/گواهینامه</div>
    <div class="card-b">
      <form method="POST" action="{{ route('hrpro.trainings.store') }}" enctype="multipart/form-data">
        @csrf
        <div style="display:grid;gap:10px">
          <select name="personnel_id" required><option value="">— پرسنل —</option>
            @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
          </select>
          <input name="title" list="training-titles" placeholder="عنوان دوره *" required>
          <datalist id="training-titles">@foreach(['اپراتوری دیگ بخار','اطفاء حریق','کمک‌های اولیه','ایمنی و بهداشت کار','کار در ارتفاع','برق صنعتی'] as $t)<option value="{{ $t }}">@endforeach</datalist>
          <input name="institute" placeholder="موسسه/مرجع صادرکننده">
          <input name="cert_no" placeholder="شماره گواهینامه">
          <div style="display:flex;gap:8px">
            <input name="issue_jdate" placeholder="صدور 1404/05/01" style="flex:1">
            <input name="expire_jdate" placeholder="انقضا 1406/05/01" style="flex:1">
          </div>
          <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png">
          <button class="btn btn-gold">ثبت</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:6px">
        <select name="personnel_id" style="width:180px"><option value="">همه پرسنل</option>@foreach($personnel as $p)<option value="{{ $p->id }}" @selected(request('personnel_id')==$p->id)>{{ $p->full_name }}</option>@endforeach</select>
        <button class="btn btn-sm btn-primary">فیلتر</button>
      </form>
      <span>{{ $trainings->total() }} مورد</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>پرسنل</th><th>دوره</th><th>موسسه</th><th>صدور</th><th>انقضا</th><th>فایل</th><th></th></tr>
        @forelse($trainings as $tr)
        <tr>
          <td>{{ $tr->personnel->full_name ?? '' }}</td>
          <td><strong>{{ $tr->title }}</strong>@if($tr->cert_no)<div style="font-size:10.5px;color:var(--muted)">ش: {{ $tr->cert_no }}</div>@endif</td>
          <td style="font-size:11.5px">{{ $tr->institute ?: '—' }}</td>
          <td>{{ $tr->issue_jdate ?: '—' }}</td>
          <td>@if($tr->expire_jdate)<span class="badge {{ $tr->expire_jdate < \Morilog\Jalali\Jalalian::now()->format('Y/m/d') ? 'b-red' : 'b-green' }}">{{ $tr->expire_jdate }}</span>@else — @endif</td>
          <td>@if($tr->file_path)<a class="btn btn-sm btn-outline" href="{{ \App\Services\Media::url($tr->file_path) }}" target="_blank">📎</a>@endif</td>
          <td><form method="POST" action="{{ route('hrpro.trainings.destroy', $tr) }}" onsubmit="return confirm('حذف؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">🗑</button></form></td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">دوره‌ای ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
    <div style="padding:10px">{{ $trainings->links() }}</div>
  </div>
</div>
@endsection
