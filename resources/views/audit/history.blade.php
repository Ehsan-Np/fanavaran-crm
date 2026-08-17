@extends('layouts.app')
@section('title', 'تاریخچه تغییرات')
@section('content')

<div class="card">
  <div class="card-h">🕐 تاریخچه تغییرات — {{ ['expense'=>'هزینه تنخواه','attendance'=>'رکورد حضورغیاب','shift-override'=>'شیفت دستی','shift-assignment'=>'تخصیص شیفت','debt'=>'بدهی (وام/مساعده)','payslip'=>'فیش حقوقی'][$type] ?? $type }} #{{ $model->id }}
    <a class="btn btn-sm btn-outline" href="{{ url()->previous() }}" style="float:left">← بازگشت</a>
  </div>
  <div class="card-b">
    <div style="background:#eef4fb;border-radius:8px;padding:10px 14px;font-size:12.5px;margin-bottom:14px">
      💡 «نسخه نهایی» همان است که اکنون در سامانه نمایش داده می‌شود؛ در زیر، همه تغییرات از ابتدا تا کنون با نام تغییردهنده و مبدا تغییر (وب/ربات) ثبت شده است.
    </div>

    @forelse($logs as $log)
    <div style="border:1px solid var(--border);border-radius:10px;margin-bottom:10px;overflow:hidden">
      <div style="display:flex;gap:10px;align-items:center;padding:9px 14px;background:{{ $log->action === 'created' ? '#f0fdf4' : ($log->action === 'deleted' ? '#fef2f2' : '#fffbeb') }};font-size:12.5px;flex-wrap:wrap">
        <span class="badge {{ $log->action === 'created' ? 'b-green' : ($log->action === 'deleted' ? 'b-red' : 'b-gold') }}">{{ $log->action_label }}</span>
        <strong>👤 {{ $log->user_name ?? 'سیستم' }}</strong>
        <span style="color:var(--muted)">از طریق {{ \App\Services\AuditLogger::viaLabel($log->via) }}</span>
        <span style="margin-right:auto;color:var(--muted);direction:ltr">{{ $log->jdate }}</span>
      </div>
      @if($log->action === 'updated' && is_array($log->changes))
      <table>
        <tr><th style="width:22%">فیلد</th><th>مقدار قبلی</th><th style="width:30px"></th><th>مقدار جدید</th></tr>
        @foreach($log->changes as $field => $c)
        <tr>
          <td><strong>{{ $c['label'] ?? $field }}</strong></td>
          <td style="color:#b91c1c;text-decoration:line-through">{{ $c['from'] ?? '—' }}</td>
          <td style="text-align:center">←</td>
          <td style="color:#166534;font-weight:700">{{ $c['to'] ?? '—' }}</td>
        </tr>
        @endforeach
      </table>
      @endif
    </div>
    @empty
    <div style="text-align:center;color:var(--muted);padding:26px">تغییری برای این رکورد ثبت نشده است.</div>
    @endforelse
  </div>
</div>
@endsection
