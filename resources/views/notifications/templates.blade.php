@extends('layouts.app')
@section('title', 'قالب‌های پیام (قابل شخصی‌سازی)')
@section('content')

<div class="grid g2" style="grid-template-columns: 400px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">قالب جدید / ویرایش</div>
    <div class="card-b">
      <form method="POST" action="{{ route('notifications.templates.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>کلید یکتا *</label><input name="key" id="t_key" placeholder="salary_paid" required></div>
          <div><label>عنوان *</label><input name="title" id="t_title" placeholder="اطلاع واریز حقوق" required></div>
          <div><label>متن پیام * <span style="font-weight:400;color:var(--muted)">متغیرها: {name} {code} {month} {amount} {link}</span></label>
            <textarea name="body" id="t_body" rows="5" required placeholder="همکار گرامی {name}، حقوق {month} شما به مبلغ {amount} ریال واریز شد."></textarea>
          </div>
          <button class="btn btn-gold">ذخیره قالب</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-h">قالب‌های تعریف‌شده ({{ $templates->count() }})</div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th>کلید</th><th>عنوان</th><th>متن</th><th></th></tr>
        @forelse($templates as $t)
        <tr>
          <td style="direction:ltr;text-align:left;font-size:12px">{{ $t->key }}</td>
          <td><strong>{{ $t->title }}</strong></td>
          <td style="font-size:12px;max-width:340px">{{ Str::limit($t->body, 110) }}</td>
          <td style="white-space:nowrap">
            <button class="btn btn-sm btn-outline" onclick='fillForm(@json($t->key), @json($t->title), @json($t->body))'>ویرایش</button>
            <form method="POST" action="{{ route('notifications.templates.destroy', $t) }}" style="display:inline" onsubmit="return confirm('حذف قالب؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:26px">قالبی ثبت نشده</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>

<script>
function fillForm(key, title, body) {
  document.getElementById('t_key').value = key;
  document.getElementById('t_title').value = title;
  document.getElementById('t_body').value = body;
  window.scrollTo({top: 0, behavior: 'smooth'});
}
</script>
@endsection
