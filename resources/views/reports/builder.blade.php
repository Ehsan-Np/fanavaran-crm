@extends('layouts.app')
@section('title', 'گزارش‌ساز دلخواه')
@section('content')

<div class="grid g2" style="grid-template-columns: 320px 1fr">
  <div style="align-self:flex-start">
    <div class="card">
      <div class="card-h">📊 ساخت گزارش</div>
      <div class="card-b">
        <form method="GET" action="{{ route('reports.builder') }}">
          <div style="display:grid;gap:10px">
            <div><label>ماژول *</label>
              <select name="module" onchange="this.form.submit()">
                <option value="">— انتخاب —</option>
                @foreach($modules as $mk => $md)<option value="{{ $mk }}" @selected($module==$mk)>{{ $md['label'] }}</option>@endforeach
              </select>
            </div>
            @if($def)
            <div><label>ستون‌ها (تیک بزنید)</label>
              <div style="border:1px solid var(--border);border-radius:8px;max-height:220px;overflow-y:auto;padding:4px">
                @foreach($def['columns'] as $ck => $cl)
                <label style="display:flex;gap:8px;align-items:center;padding:6px 10px;margin:0;font-weight:400;font-size:12.5px;cursor:pointer">
                  <input type="checkbox" name="cols[]" value="{{ $ck }}" @checked(in_array($ck, $selectedCols)) style="width:auto"> {{ $cl }}
                </label>
                @endforeach
              </div>
            </div>
            <div><label>جستجوی متنی</label><input name="q" value="{{ request('q') }}" placeholder="در ستون‌های انتخابی..."></div>
            <div style="display:flex;gap:6px">
              <input name="from" value="{{ request('from') }}" placeholder="از تاریخ" style="flex:1">
              <input name="to" value="{{ request('to') }}" placeholder="تا تاریخ" style="flex:1">
            </div>
            <div style="display:flex;gap:6px">
              <select name="sort" style="flex:2"><option value="">مرتب‌سازی: جدیدترین</option>
                @foreach($def['columns'] as $ck => $cl)<option value="{{ $ck }}" @selected(request('sort')==$ck)>{{ $cl }}</option>@endforeach
              </select>
              <select name="dir" style="flex:1"><option value="desc" @selected(request('dir','desc')=='desc')>نزولی</option><option value="asc" @selected(request('dir')=='asc')>صعودی</option></select>
            </div>
            <button class="btn btn-gold">🔍 اجرای گزارش</button>
            @endif
          </div>
        </form>
        @if($def)
        <form method="POST" action="{{ route('reports.builder.save') }}" style="margin-top:10px;display:flex;gap:6px">
          @csrf
          <input type="hidden" name="module" value="{{ $module }}">
          @foreach($selectedCols as $c)<input type="hidden" name="cols[]" value="{{ $c }}">@endforeach
          <input type="hidden" name="q" value="{{ request('q') }}"><input type="hidden" name="from" value="{{ request('from') }}"><input type="hidden" name="to" value="{{ request('to') }}">
          <input type="hidden" name="sort" value="{{ request('sort') }}"><input type="hidden" name="dir" value="{{ request('dir') }}">
          <input name="name" placeholder="نام گزارش برای ذخیره" required style="flex:1">
          <button class="btn btn-sm btn-outline">💾</button>
        </form>
        <a class="btn btn-outline" style="width:100%;text-align:center;margin-top:8px" href="{{ route('reports.builder.export', array_merge(request()->all(), ['module' => $module])) }}">📤 خروجی اکسل (CSV فارسی)</a>
        @endif
      </div>
    </div>

    @if($saved->count())
    <div class="card">
      <div class="card-h">💾 گزارش‌های ذخیره‌شده</div>
      <div class="card-b" style="padding:0">
        @foreach($saved as $sv)
        <div style="display:flex;align-items:center;gap:6px;padding:8px 12px;border-bottom:1px solid #f1f5f9">
          <a href="{{ route('reports.saved.open', $sv) }}" style="flex:1;color:var(--navy);font-size:12.5px;font-weight:600">{{ $sv->name }}</a>
          <span class="badge b-gray" style="font-size:10px">{{ \App\Http\Controllers\ReportBuilderController::MODULES[$sv->module]['label'] ?? $sv->module }}</span>
          <form method="POST" action="{{ route('reports.saved.destroy', $sv) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" style="padding:1px 7px">✖</button></form>
        </div>
        @endforeach
      </div>
    </div>
    @endif
  </div>

  <div class="card">
    <div class="card-h">{{ $def['label'] ?? 'نتیجه گزارش' }} @if($rows)<span class="badge b-gold">{{ $rows->total() }} ردیف</span>@endif</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      @if($rows)
      <table>
        <tr>@foreach($selectedCols as $c)<th>{{ $def['columns'][$c] }}</th>@endforeach</tr>
        @forelse($rows as $row)
        <tr>@foreach($selectedCols as $c)<td style="font-size:12px">{{ is_numeric($row->$c) && (float)$row->$c > 9999 ? number_format((float)$row->$c) : $row->$c }}</td>@endforeach</tr>
        @empty
        <tr><td colspan="{{ count($selectedCols) }}" style="text-align:center;color:var(--muted);padding:26px">ردیفی مطابق فیلترها نیست</td></tr>
        @endforelse
      </table>
      @else
      <div style="padding:40px;text-align:center;color:var(--muted)">از سمت راست یک ماژول انتخاب کنید — ستون‌ها و فیلترهای دلخواه را بچینید و خروجی اکسل بگیرید.</div>
      @endif
    </div>
    @if($rows)<div style="padding:10px">{{ $rows->links() }}</div>@endif
  </div>
</div>
@endsection
