@extends('layouts.app')
@section('title', 'دفتر کل — ' . $account->code . ' ' . $account->name)
@section('content')

<div style="margin-bottom:14px;display:flex;gap:8px">
  <a href="{{ route('gl.trial') }}" class="btn btn-sm btn-outline">→ تراز آزمایشی</a>
  <a href="{{ route('gl.index') }}" class="btn btn-sm btn-outline">دفتر روزنامه</a>
</div>

<div class="card">
  <div class="card-h">📖 دفتر کل: {{ $account->code }} — {{ $account->name }} ({{ $account->typeLabel() }})
    <form method="GET" style="display:flex;gap:6px;align-items:center">
      <input name="from" value="{{ $from }}" placeholder="از 1405/01/01" style="width:120px;direction:ltr;text-align:center">
      <input name="to" value="{{ $to }}" placeholder="تا" style="width:120px;direction:ltr;text-align:center">
      <button class="btn btn-sm btn-primary">اعمال</button>
    </form>
  </div>
  <div class="card-b" style="padding:0">
    <table>
      <tr><th>سند</th><th>تاریخ</th><th>شرح</th><th>بدهکار</th><th>بستانکار</th><th>مانده جاری</th></tr>
      @forelse($rows as $r)
      <tr>
        <td><strong>{{ $r['line']->entry->no }}</strong></td>
        <td class="money">{{ $r['line']->entry->jdate }}</td>
        <td>{{ $r['line']->description ?: $r['line']->entry->memo }}</td>
        <td class="money">{{ $r['line']->debit > 0 ? number_format($r['line']->debit) : '—' }}</td>
        <td class="money">{{ $r['line']->credit > 0 ? number_format($r['line']->credit) : '—' }}</td>
        <td class="money"><strong>{{ number_format(abs($r['balance'])) }} {{ $r['balance'] >= 0 ? 'بد' : 'بس' }}</strong></td>
      </tr>
      @empty
      <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:28px">گردشی برای این حساب نیست.</td></tr>
      @endforelse
    </table>
  </div>
</div>
@endsection
