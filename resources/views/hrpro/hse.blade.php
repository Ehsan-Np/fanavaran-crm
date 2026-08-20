@extends('layouts.app')
@section('title', 'HSE — ایمنی و حوادث کار')
@section('content')

@if($pendingTa->count())
<div class="card" style="border-right:4px solid var(--red);margin-bottom:14px">
  <div class="card-h">🚨 حوادث جرحی گزارش‌نشده به تامین اجتماعی — مهلت قانونی ۳ روز اداری (ماده ۶۵ ق.ت.ا)!</div>
  <div class="card-b" style="padding:0">
    <table>
      <tr><th>شماره</th><th>تاریخ</th><th>مصدوم</th><th></th></tr>
      @foreach($pendingTa as $inc)
      <tr style="background:#fef2f2">
        <td><strong>{{ $inc->incident_no }}</strong></td>
        <td>{{ $inc->jdate }}</td>
        <td>{{ $inc->personnel->full_name ?? '—' }}</td>
        <td><form method="POST" action="{{ route('hrpro.hse.ta', $inc) }}">@csrf<button class="btn btn-sm btn-gold">✔ به شعبه گزارش شد</button></form></td>
      </tr>
      @endforeach
    </table>
  </div>
</div>
@endif

<div class="grid g4" style="margin-bottom:16px">
  <div class="stat"><div class="num">{{ $stats['total'] }}</div><div class="lbl">کل رخدادها</div></div>
  <div class="stat"><div class="num" style="color:var(--red)">{{ $stats['injuries'] }}</div><div class="lbl">حادثه جرحی</div></div>
  <div class="stat"><div class="num">{{ $stats['days_lost'] }}</div><div class="lbl">روز ازکارافتادگی</div></div>
  <div class="stat gold"><div class="num">{{ $stats['open'] }}</div><div class="lbl">پرونده باز</div></div>
</div>

<div class="grid g2" style="grid-template-columns: 400px 1fr">
  <div style="align-self:flex-start">
    <div class="card">
      <div class="card-h">🦺 ثبت رخداد جدید</div>
      <div class="card-b">
        <form method="POST" action="{{ route('hrpro.hse.store') }}">
          @csrf
          <div style="display:grid;gap:10px">
            <div style="display:flex;gap:8px">
              <select name="kind" required style="flex:1">
                @foreach(\App\Models\HseIncident::KINDS as $kv=>$kl)<option value="{{ $kv }}">{{ $kl }}</option>@endforeach
              </select>
              <select name="severity" required style="flex:1">
                @foreach(\App\Models\HseIncident::SEVERITIES as $sv=>$sl)<option value="{{ $sv }}">{{ $sl }}</option>@endforeach
              </select>
            </div>
            <div style="display:flex;gap:8px">
              <input name="jdate" value="{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}" required style="flex:1">
              <input name="time" placeholder="ساعت 10:30" style="flex:1">
            </div>
            <select name="personnel_id"><option value="">— مصدوم (در صورت جرحی) —</option>
              @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
            </select>
            <input name="location" placeholder="محل: سالن تولید / دیگ بخار...">
            <textarea name="description" rows="3" required placeholder="شرح دقیق رخداد *"></textarea>
            <input name="days_lost" type="number" min="0" placeholder="روزهای ازکارافتادگی">
            <textarea name="actions" rows="2" placeholder="اقدامات اصلاحی انجام‌شده/برنامه‌ریزی‌شده"></textarea>
            <button class="btn btn-gold">ثبت رخداد</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-h">🧤 تحویل تجهیزات حفاظت فردی</div>
      <div class="card-b">
        <form method="POST" action="{{ route('hrpro.ppe.store') }}">
          @csrf
          <div style="display:grid;gap:8px">
            <select name="personnel_id" required><option value="">— پرسنل —</option>
              @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
            </select>
            <div style="display:flex;gap:6px">
              <input name="item" list="ppe-items" placeholder="تجهیز *" required style="flex:2">
              <input name="qty" type="number" min="1" value="1" style="flex:1">
            </div>
            <datalist id="ppe-items">@foreach(['کلاه ایمنی','کفش ایمنی','دستکش','ماسک','گوشی حفاظتی','عینک','لباس کار','کمربند ایمنی'] as $it)<option value="{{ $it }}">@endforeach</datalist>
            <div style="display:flex;gap:6px">
              <input name="issue_jdate" value="{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}" required style="flex:1">
              <input name="expire_jdate" placeholder="تعویض بعدی" style="flex:1">
            </div>
            <button class="btn btn-sm btn-gold">ثبت تحویل</button>
          </div>
        </form>
        @if($ppes->count())
        <details style="margin-top:10px">
          <summary style="cursor:pointer;font-size:12px;color:var(--muted)">آخرین تحویل‌ها ({{ $ppes->count() }})</summary>
          <table style="margin-top:6px">
            <tr><th>شخص</th><th>تجهیز</th><th>تاریخ</th><th></th></tr>
            @foreach($ppes->take(15) as $ppe)
            <tr><td style="font-size:11.5px">{{ $ppe->personnel->full_name ?? '' }}</td><td style="font-size:11.5px">{{ $ppe->item }} ×{{ $ppe->qty }}</td><td style="font-size:11px">{{ $ppe->issue_jdate }}</td>
            <td><form method="POST" action="{{ route('hrpro.ppe.destroy', $ppe) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" style="padding:1px 7px">✖</button></form></td></tr>
            @endforeach
          </table>
        </details>
        @endif
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <form method="GET" style="display:inline-flex;gap:6px">
        <select name="kind" style="width:140px"><option value="">همه انواع</option>
          @foreach(\App\Models\HseIncident::KINDS as $kv=>$kl)<option value="{{ $kv }}" @selected(request('kind')==$kv)>{{ $kl }}</option>@endforeach
        </select>
        <select name="status" style="width:110px"><option value="">همه</option><option value="open" @selected(request('status')=='open')>باز</option><option value="closed" @selected(request('status')=='closed')>بسته</option></select>
        <button class="btn btn-sm btn-primary">فیلتر</button>
      </form>
      <span>{{ $incidents->total() }} رخداد</span>
    </div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>شماره</th><th>تاریخ</th><th>نوع / شدت</th><th>مصدوم</th><th>شرح</th><th>م۶۵</th><th></th></tr>
        @forelse($incidents as $inc)
        <tr>
          <td><strong>{{ $inc->incident_no }}</strong></td>
          <td style="font-size:11.5px">{{ $inc->jdate }} {{ $inc->time }}</td>
          <td><span class="badge {{ $inc->kind=='injury'?'b-red':'b-gold' }}">{{ $inc->kindLabel() }}</span><div style="font-size:10.5px">{{ $inc->severityLabel() }}@if($inc->days_lost) — {{ $inc->days_lost }} روز@endif</div></td>
          <td>{{ $inc->personnel->full_name ?? '—' }}</td>
          <td style="font-size:11.5px;max-width:210px">{{ Str::limit($inc->description, 70) }}@if($inc->location)<div style="color:var(--muted);font-size:10.5px">📍 {{ $inc->location }}</div>@endif</td>
          <td>@if($inc->kind !== 'injury')—@elseif($inc->reported_ta)<span class="badge b-green">✓ {{ $inc->reported_ta_jdate }}</span>@else<span class="badge b-red">گزارش نشده!</span>@endif</td>
          <td style="white-space:nowrap">
            <form method="POST" action="{{ route('hrpro.hse.close', $inc) }}" style="display:inline">@csrf<button class="btn btn-sm btn-outline">{{ $inc->status=='open'?'بستن':'↩' }}</button></form>
            <form method="POST" action="{{ route('hrpro.hse.destroy', $inc) }}" style="display:inline" onsubmit="return confirm('حذف؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">🗑</button></form>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">رخدادی ثبت نشده 🎉</td></tr>
        @endforelse
      </table>
    </div>
    <div style="padding:10px">{{ $incidents->links() }}</div>
  </div>
</div>
@endsection
