@extends('layouts.app')
@section('title', 'امضای مطمئن (ماده ۱۰ ق.ت.الکترونیکی)')
@section('content')

<div style="background:#eef4fb;border:1px solid #bfdbfe;border-radius:10px;padding:12px 16px;font-size:12.5px;line-height:2.2;margin-bottom:16px">
  🔏 <strong>امضای مطمئن:</strong> امضای دیجیتال RSA-2048 روی اسناد پرریسک (قرارداد، تسویه، نامه رسمی، فاکتور) —
  چهار شرط ماده ۱۰ ق.تجارت الکترونیکی پیاده شده: کلید منحصر هر کاربر، گره‌خوردن به هویت احرازشده، تایید رمز هنگام هر امضا،
  و کشف خودکار هر تغییر سند پس از امضا. برای هم‌ارزی رسمی کامل، فیلد اتصال گواهی مرکز میانی (GICA) نیز آماده است.
</div>

@if(!$hasKeys)
<div class="card" style="border:2px solid var(--accent)">
  <div class="card-b" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>🔑 هنوز جفت کلید شخصی ندارید — برای امضای مطمئن ابتدا کلید بسازید (یک بار برای همیشه).</div>
    <form method="POST" action="{{ route('securesign.keys') }}">@csrf
      <button class="btn btn-gold">🔑 ساخت جفت کلید RSA-2048 من</button>
    </form>
  </div>
</div>
@endif

<div class="card" style="margin-bottom:16px">
  <div class="card-h">🖋 امضای سند جدید</div>
  <div class="card-b">
    <form method="POST" action="{{ route('securesign.sign') }}">
      @csrf
      <div style="display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:10px;align-items:flex-end">
        <div><label>نوع سند *</label>
          <select name="signable" required>
            <option value="contract">قرارداد کار</option>
            <option value="settlement">تسویه‌حساب</option>
            <option value="letter">نامه رسمی</option>
            <option value="invoice">فاکتور فروش</option>
          </select>
        </div>
        <div><label>شناسه سند (ID) *</label><input name="signable_id" type="number" min="1" required style="direction:ltr;text-align:center"></div>
        <div><label>رمز عبور شما (تایید اراده — م۱۰) *</label><input name="password" type="password" required style="direction:ltr"></div>
        <button class="btn btn-gold">🔏 امضای مطمئن</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-h">📜 امضاهای ثبت‌شده ({{ $sigs->total() }})</div>
  <div class="card-b" style="padding:0">
    <table>
      <tr><th>سند</th><th>امضاکننده</th><th>تاریخ/ساعت</th><th>الگوریتم</th><th>هش سند</th><th>اصالت‌سنجی</th><th></th></tr>
      @forelse($sigs as $s)
      <tr @if($s->revoked) style="opacity:.5" @endif>
        <td>{{ class_basename($s->signable_type) }} #{{ $s->signable_id }}</td>
        <td><strong>{{ $s->signer_name }}</strong></td>
        <td class="money" style="font-size:11.5px">{{ $s->jdatetime }}</td>
        <td><span class="badge b-blue" style="font-size:10px">{{ $s->algorithm }}</span></td>
        <td style="font-family:monospace;font-size:10px;direction:ltr;text-align:right" title="{{ $s->doc_hash }}">{{ substr($s->doc_hash, 0, 16) }}…</td>
        <td><a class="btn btn-sm btn-outline" href="{{ route('securesign.verify', $s->token) }}" target="_blank">🔍 بررسی</a></td>
        <td>
          @if(!$s->revoked)
          <form method="POST" action="{{ route('securesign.revoke', $s) }}" onsubmit="return confirm('این امضا ابطال شود؟')">
            @csrf<button class="btn btn-sm btn-danger">ابطال</button>
          </form>
          @else<span class="badge b-red">ابطال‌شده</span>@endif
        </td>
      </tr>
      @empty
      <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:28px">امضایی ثبت نشده است.</td></tr>
      @endforelse
    </table>
  </div>
</div>
{{ $sigs->links() }}
@endsection
