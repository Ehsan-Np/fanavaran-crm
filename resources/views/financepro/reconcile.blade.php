@extends('layouts.app')
@section('title', 'تطبیق بانکی (مغایرت‌گیری)')
@section('content')

<div class="grid g3" style="margin-bottom:16px">
  <div class="stat gold"><div class="num">{{ $stats['unreconciled_txns'] }}</div><div class="lbl">گردش بانکی تطبیق‌نشده</div></div>
  <div class="stat"><div class="num" style="color:var(--green)">{{ $stats['reconciled_txns'] }}</div><div class="lbl">تطبیق‌خورده ✓</div></div>
  <div class="stat"><div class="num">{{ $stats['unreconciled_entries'] }}</div><div class="lbl">سند حسابداری بانکی بدون تطبیق</div></div>
</div>

<div class="card" style="margin-bottom:14px">
  <div class="card-b" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <form method="POST" action="{{ route('financepro.reconcile.auto') }}">@csrf
      <button class="btn btn-gold">⚡ تطبیق خودکار (مبلغ برابر + تاریخ ±۳ روز)</button>
    </form>
    <span style="font-size:12px;color:var(--muted)">گردش‌هایی که پس از تطبیق خودکار باقی بمانند = «ثبت‌نشده در دفاتر» — باید برایشان سند صادر یا در «درون‌ریزی بانکی» به موضوع متصل شوند.</span>
  </div>
</div>

<div class="grid g2">
  <div class="card">
    <div class="card-h">🏦 گردش‌های بانکی تطبیق‌نشده</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>تاریخ</th><th>شرح</th><th>مبلغ</th><th>تطبیق دستی</th></tr>
        @forelse($txns as $t)
        <tr>
          <td style="font-size:11.5px">{{ $t->jdate }}<div style="color:var(--muted);font-size:10px">سند {{ $t->doc_no }}</div></td>
          <td style="font-size:11.5px;max-width:200px">{{ Str::limit($t->description, 60) }}</td>
          <td class="money" style="color:{{ (float)$t->withdrawal > 0 ? 'var(--red)' : 'var(--green)' }}">{{ \App\Services\Money::rial((float)$t->withdrawal > 0 ? $t->withdrawal : $t->deposit) }}</td>
          <td>
            <form method="POST" action="{{ route('financepro.reconcile.manual') }}" style="display:flex;gap:4px">
              @csrf
              <input type="hidden" name="txn_id" value="{{ $t->id }}">
              <select name="entry_id" style="font-size:10.5px;max-width:190px" required>
                <option value="">— سند GL —</option>
                @foreach($entries as $e)<option value="{{ $e->id }}">#{{ $e->no }} — {{ Str::limit($e->memo, 34) }}</option>@endforeach
              </select>
              <button class="btn btn-sm btn-primary">🔗</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="4" style="text-align:center;color:var(--green);padding:26px">🎉 همه گردش‌ها تطبیق خورده‌اند</td></tr>
        @endforelse
      </table>
    </div>
    <div style="padding:10px">{{ $txns->links() }}</div>
  </div>

  <div class="card" style="align-self:flex-start">
    <div class="card-h">📒 اسناد حسابداری بانکی بدون تطبیق ({{ $entries->count() }})</div>
    <div class="card-b" style="padding:0;overflow-x:auto;max-height:560px;overflow-y:auto">
      <table>
        <tr><th>سند</th><th>تاریخ</th><th>شرح</th></tr>
        @forelse($entries as $e)
        <tr><td><strong>#{{ $e->no }}</strong></td><td>{{ $e->jdate }}</td><td style="font-size:12px">{{ Str::limit($e->memo, 55) }}</td></tr>
        @empty
        <tr><td colspan="3" style="text-align:center;color:var(--green);padding:26px">همه اسناد بانکی تطبیق خورده‌اند ✓</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
@endsection
