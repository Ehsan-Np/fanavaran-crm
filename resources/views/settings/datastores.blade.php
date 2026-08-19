@extends('layouts.app')
@section('title', 'دیتابیس‌های جانبی و تفکیک داده')
@section('content')

<div style="background:#eef4fb;border:1px solid #bfdbfe;border-radius:10px;padding:12px 16px;font-size:12.5px;line-height:2.2;margin-bottom:16px">
  🗄 <strong>تفکیک داده‌های پرحجم:</strong> می‌توانید هر تعداد دیتابیس (SQLite جانبی یا MySQL جداگانه) تعریف کنید و
  حوزه‌های پرتراکنش (چت، GPS، گفتگوی مشتریان، لاگ اعلان‌ها) را به آن‌ها منتقل کنید تا دیتابیس اصلی سبک و سریع بماند.
  انتخاب «دیتابیس اصلی» یعنی رفتار عادی قبلی. جدول‌ها در مقصد خودکار ساخته می‌شوند و داده‌های موجود (در صورت انتخاب) منتقل می‌شوند.
</div>

<div class="grid g2" style="grid-template-columns: 400px 1fr">
  {{-- تعریف دیتابیس جدید --}}
  <div class="card" style="align-self:flex-start">
    <div class="card-h">➕ دیتابیس جانبی جدید</div>
    <div class="card-b">
      <form method="POST" action="{{ route('datastores.store') }}">
        @csrf
        <div style="display:grid;gap:10px">
          <div><label>نام نمایشی *</label><input name="label" value="{{ old('label') }}" placeholder="دیتابیس GPS" required></div>
          <div><label>نوع *</label>
            <select name="driver" onchange="document.getElementById('mysqlFields').style.display = this.value === 'mysql' ? 'grid' : 'none'">
              <option value="sqlite">SQLite جانبی (خودکار داخل هاست — ساده‌ترین)</option>
              <option value="mysql">MySQL جداگانه (دیتابیس دوم هاست)</option>
            </select>
          </div>
          <div id="mysqlFields" style="display:none;gap:10px;grid-template-columns:1fr 1fr">
            <div><label>هاست</label><input name="host" value="{{ old('host', '127.0.0.1') }}" style="direction:ltr"></div>
            <div><label>پورت</label><input name="port" type="number" value="{{ old('port', 3306) }}" style="direction:ltr"></div>
            <div style="grid-column:1/-1"><label>نام دیتابیس</label><input name="database" value="{{ old('database') }}" style="direction:ltr"></div>
            <div><label>نام کاربری</label><input name="username" value="{{ old('username') }}" style="direction:ltr"></div>
            <div><label>رمز عبور</label><input name="password" type="password" style="direction:ltr"></div>
          </div>
          <button class="btn btn-gold">➕ تعریف و تست اتصال</button>
          <div style="font-size:11px;color:var(--muted)">SQLite: فایل خودکار در storage/app/datastores ساخته می‌شود — نیازی به تنظیم ندارید.</div>
        </div>
      </form>
    </div>
  </div>

  <div style="align-self:flex-start">
    {{-- دیتابیس‌های تعریف‌شده --}}
    <div class="card" style="margin-bottom:14px">
      <div class="card-h">🗄 دیتابیس‌های تعریف‌شده ({{ count($connections) }})</div>
      <div class="card-b" style="padding:0">
        <table>
          <tr><th>نام</th><th>نوع</th><th>مقصد</th><th>وضعیت اتصال</th><th></th></tr>
          @forelse($connections as $c)
          <tr>
            <td><strong>{{ $c['label'] }}</strong> <span style="font-size:10px;color:var(--muted);direction:ltr">({{ $c['key'] }})</span></td>
            <td>{{ $c['driver'] === 'sqlite' ? 'SQLite جانبی' : 'MySQL' }}</td>
            <td style="direction:ltr;text-align:right;font-size:11px">{{ $c['driver'] === 'sqlite' ? 'storage/app/datastores/' . $c['key'] . '.sqlite' : ($c['host'] . '/' . $c['database']) }}</td>
            <td>
              @if($status[$c['key']]['ok'])<span class="badge b-green">✓ متصل</span>
              @else<span class="badge b-red" title="{{ $status[$c['key']]['msg'] }}">✗ قطع</span>@endif
            </td>
            <td>
              <form method="POST" action="{{ route('datastores.destroy', $c['key']) }}" onsubmit="return confirm('تعریف دیتابیس «{{ $c['label'] }}» حذف شود؟ (فایل/دیتابیس و داده‌ها دست‌نخورده می‌مانند)')">
                @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف تعریف</button>
              </form>
            </td>
          </tr>
          @empty
          <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px">دیتابیس جانبی تعریف نشده — همه داده‌ها در دیتابیس اصلی است.</td></tr>
          @endforelse
        </table>
      </div>
    </div>

    {{-- نگاشت حوزه‌ها --}}
    <div class="card">
      <div class="card-h">🔀 نگاشت حوزه‌های داده به دیتابیس‌ها</div>
      <div class="card-b" style="padding:0">
        <table>
          <tr><th>حوزه داده</th><th>رکوردها</th><th>دیتابیس فعلی</th><th>تغییر به</th></tr>
          @foreach($scopes as $key => $def)
          @php $current = $map[$key] ?? 'default'; @endphp
          <tr>
            <td><strong>{{ $def['label'] }}</strong><br><span style="font-size:10px;color:var(--muted);direction:ltr">{{ implode('، ', $def['tables']) }}</span></td>
            <td>{{ number_format($counts[$key] ?? 0) }}</td>
            <td>
              @if($current === 'default')<span class="badge b-gray">دیتابیس اصلی</span>
              @else<span class="badge b-blue">{{ collect($connections)->firstWhere('key', $current)['label'] ?? $current }}</span>@endif
            </td>
            <td>
              <form method="POST" action="{{ route('datastores.assign') }}" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
                @csrf
                <input type="hidden" name="scope" value="{{ $key }}">
                <select name="connection" style="min-width:150px;font-size:12px">
                  <option value="default" @selected($current === 'default')>دیتابیس اصلی</option>
                  @foreach($connections as $c)
                    <option value="{{ $c['key'] }}" @selected($current === $c['key'])>{{ $c['label'] }}</option>
                  @endforeach
                </select>
                <label style="display:flex;gap:4px;align-items:center;font-size:11px;font-weight:400;margin:0">
                  <input type="checkbox" name="move_data" value="1" style="width:15px;height:15px"> انتقال داده‌های موجود
                </label>
                <button class="btn btn-sm btn-primary" onclick="return confirm('حوزه «{{ $def['label'] }}» به دیتابیس انتخابی متصل شود؟ جدول‌ها خودکار ساخته می‌شوند.')">اعمال</button>
              </form>
            </td>
          </tr>
          @endforeach
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
