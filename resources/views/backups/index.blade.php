@extends('layouts.app')
@section('title', 'بک‌آپ‌گیری از سامانه')
@section('content')

<div class="grid g3" style="margin-bottom:20px">
  <div class="stat gold"><div class="num">{{ $stats['total'] }}</div><div class="lbl">کل بک‌آپ‌ها</div></div>
  <div class="stat"><div class="num">{{ $stats['completed'] }}</div><div class="lbl">آماده / ارسال‌شده</div></div>
  <div class="stat"><div class="num" style="font-size:18px">{{ $stats['disk_usage'] >= 1048576 ? round($stats['disk_usage']/1048576,1) . ' MB' : round($stats['disk_usage']/1024,1) . ' KB' }}</div><div class="lbl">فضای اشغالی روی سرور</div></div>
</div>

<div class="grid g2" style="grid-template-columns: 430px 1fr">
  <div>
    {{-- بک‌آپ دستی --}}
    <div class="card">
      <div class="card-h">🗄️ بک‌آپ دستی فوری</div>
      <div class="card-b">
        <form method="POST" action="{{ route('backups.create') }}">
          @csrf
          <label>پس از ساخت، به این ربات‌ها هم ارسال شود:</label>
          <div style="display:flex;gap:12px;flex-wrap:wrap;padding:10px;background:#f8fafc;border-radius:6px;margin-bottom:12px">
            <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:13px"><input type="checkbox" name="channels[]" value="telegram" style="width:auto"> 🔵 تلگرام</label>
            <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:13px"><input type="checkbox" name="channels[]" value="bale" style="width:auto"> 🟢 بله</label>
            <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:13px"><input type="checkbox" name="channels[]" value="rubika" style="width:auto"> 🟣 روبیکا</label>
          </div>
          <button class="btn btn-gold" style="width:100%">🗄️ ساخت بک‌آپ کامل الان</button>
        </form>
        <div style="margin-top:10px;font-size:12px;color:var(--muted);line-height:1.9">
          محتوا: کل دیتابیس (SQL + کپی باینری) + همه فایل‌های آپلودی (عکس‌ها، رسیدها، امضاها، سربرگ‌ها، فایل‌های چت) + manifest با checksum
        </div>
      </div>
    </div>

    {{-- تنظیمات خودکار --}}
    <div class="card">
      <div class="card-h">⏰ بک‌آپ خودکار (زمان‌بندی)</div>
      <div class="card-b">
        <form method="POST" action="{{ route('backups.settings') }}">
          @csrf
          <div style="display:grid;gap:11px">
            <label style="display:flex;gap:8px;align-items:center;margin:0;font-weight:700;cursor:pointer;background:#fffbe9;padding:10px;border-radius:6px">
              <input type="checkbox" name="auto_enabled" value="1" @checked($settings->auto_enabled) style="width:auto"> فعال‌سازی بک‌آپ خودکار
            </label>
            <div style="display:flex;gap:8px;align-items:center">
              <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;flex:1"><input type="checkbox" name="daily_enabled" value="1" @checked($settings->daily_enabled) style="width:auto"> روزانه، ساعت</label>
              <input name="daily_time" value="{{ $settings->daily_time }}" style="width:80px;direction:ltr;text-align:center">
            </div>
            <div style="display:flex;gap:8px;align-items:center">
              <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;flex:1"><input type="checkbox" name="weekly_enabled" value="1" @checked($settings->weekly_enabled) style="width:auto"> هفتگی، روز</label>
              <select name="weekly_day" style="width:110px">
                @foreach([6=>'شنبه',0=>'یکشنبه',1=>'دوشنبه',2=>'سه‌شنبه',3=>'چهارشنبه',4=>'پنجشنبه',5=>'جمعه'] as $d=>$n)
                  <option value="{{ $d }}" @selected($settings->weekly_day==$d)>{{ $n }}</option>
                @endforeach
              </select>
            </div>
            <div style="display:flex;gap:8px;align-items:center">
              <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;flex:1"><input type="checkbox" name="monthly_enabled" value="1" @checked($settings->monthly_enabled) style="width:auto"> ماهانه، روز شمسی</label>
              <input name="monthly_jday" type="number" min="1" max="29" value="{{ $settings->monthly_jday }}" style="width:70px;text-align:center">
            </div>
            <div style="display:flex;gap:8px;align-items:center">
              <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;flex:1"><input type="checkbox" name="yearly_enabled" value="1" @checked($settings->yearly_enabled) style="width:auto"> سالیانه، ماه/روز</label>
              <input name="yearly_jmonth" type="number" min="1" max="12" value="{{ $settings->yearly_jmonth }}" style="width:55px;text-align:center">
              <input name="yearly_jday" type="number" min="1" max="29" value="{{ $settings->yearly_jday }}" style="width:55px;text-align:center">
            </div>
            <hr style="border:none;border-top:1px dashed var(--border)">
            <label>ارسال خودکار به ربات‌ها:</label>
            <div style="display:flex;gap:12px;flex-wrap:wrap">
              @foreach(['telegram'=>'🔵 تلگرام','bale'=>'🟢 بله','rubika'=>'🟣 روبیکا'] as $ch=>$lbl)
              <label style="display:flex;gap:5px;align-items:center;margin:0;font-weight:400;font-size:13px">
                <input type="checkbox" name="channels[]" value="{{ $ch }}" @checked(in_array($ch, $settings->channels ?? [])) style="width:auto"> {{ $lbl }}
              </label>
              @endforeach
            </div>
            <div><label>شناسه چت مقصد تلگرام (chat_id مدیر)</label><input name="chat_telegram" value="{{ $chatIds['telegram'] }}" style="direction:ltr" placeholder="123456789"></div>
            <div><label>شناسه چت مقصد بله</label><input name="chat_bale" value="{{ $chatIds['bale'] }}" style="direction:ltr"></div>
            <div><label>شناسه چت مقصد روبیکا</label><input name="chat_rubika" value="{{ $chatIds['rubika'] }}" style="direction:ltr"></div>
            <div style="display:flex;gap:8px;align-items:center">
              <label style="margin:0;flex:1">حداکثر بک‌آپ نگهداری روی سرور</label>
              <input name="keep_count" type="number" min="1" max="100" value="{{ $settings->keep_count }}" style="width:70px;text-align:center">
            </div>
            <label style="display:flex;gap:8px;align-items:center;margin:0;font-weight:400;cursor:pointer">
              <input type="checkbox" name="delete_after_download" value="1" @checked($settings->delete_after_download) style="width:auto"> پس از «تایید دانلود»، فایل از سرور حذف شود
            </label>
            <button class="btn btn-primary">ذخیره تنظیمات</button>
          </div>
        </form>
        <div style="margin-top:10px;font-size:11.5px;color:var(--muted);line-height:1.8">
          ⏰ زمان‌بندی در هر بازدید از این صفحه بررسی و اجرا می‌شود (سازگار با هاست اشتراکی). برای دقت بیشتر، کران‌جاب زیر را در هاست تنظیم کنید:<br>
          <code style="direction:ltr;display:block;background:#f4f6f9;padding:5px 8px;border-radius:5px;margin-top:4px;font-size:11px">*/30 * * * * curl -s {{ url('/backups') }} >/dev/null</code>
        </div>
      </div>
    </div>
  </div>

  {{-- لیست بک‌آپ‌ها --}}
  <div class="card">
    <div class="card-h">سوابق بک‌آپ ({{ $backups->total() }})</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>فایل</th><th>نوع</th><th>حجم</th><th>وضعیت</th><th>ارسال ربات‌ها</th><th>عملیات</th></tr>
        @forelse($backups as $b)
        <tr>
          <td style="font-size:11.5px;direction:ltr;text-align:left">{{ $b->filename }}<br>
            <span style="color:var(--muted)">{{ \Morilog\Jalali\Jalalian::fromDateTime($b->created_at)->format('Y/m/d H:i') }}</span>
          </td>
          <td><span class="badge b-blue">{{ \App\Models\Backup::triggerLabel($b->trigger) }}</span></td>
          <td>{{ $b->humanSize() }}</td>
          <td><span class="badge {{ in_array($b->status,['completed','sent'])?'b-green':($b->status=='failed'?'b-red':($b->status=='downloaded'?'b-gold':'b-gray')) }}">{{ \App\Models\Backup::statusLabel($b->status) }}</span></td>
          <td style="font-size:11px">
            @if($b->sent_channels)
              @foreach($b->sent_channels as $ch => $res)
                <div>{{ ['telegram'=>'تلگرام','bale'=>'بله','rubika'=>'روبیکا'][$ch] ?? $ch }}:
                  {{ ($res['ok'] ?? false) ? '✓' : (($res['simulated'] ?? false) || str_contains($res['info'] ?? '', 'شبیه') ? 'شبیه‌سازی' : '✗') }}</div>
              @endforeach
            @else — @endif
          </td>
          <td style="white-space:nowrap">
            @if(!in_array($b->status, ['deleted', 'failed']))
              <a class="btn btn-sm btn-outline" href="{{ route('backups.download', $b->download_token) }}">⬇ دانلود</a>
              <form method="POST" action="{{ route('backups.confirm', $b) }}" style="display:inline">
                @csrf<button class="btn btn-sm btn-gold" title="پس از دانلود موفق بزنید تا فایل از سرور حذف شود">✓ تایید دانلود</button>
              </form>
              <form method="POST" action="{{ route('backups.send', $b) }}" style="display:inline">
                @csrf
                <input type="hidden" name="channels[]" value="telegram">
                <input type="hidden" name="channels[]" value="bale">
                <input type="hidden" name="channels[]" value="rubika">
                <button class="btn btn-sm btn-primary">📤 ارسال به ربات‌ها</button>
              </form>
              <form method="POST" action="{{ route('backups.verify', $b) }}" style="display:inline">
                @csrf<button class="btn btn-sm btn-outline" title="سلامت فایل و آمار محتوا — بدون هیچ تغییری">🩺 راستی‌آزمایی</button>
              </form>
              <button type="button" class="btn btn-sm" style="background:#7b3f00;color:#fff"
                      onclick="document.getElementById('restore-{{ $b->id }}').style.display='block'">♻️ بازیابی</button>
              <form method="POST" action="{{ route('backups.destroy', $b) }}" style="display:inline" onsubmit="return confirm('حذف فایل بک‌آپ؟')">
                @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
              </form>
              {{-- ♻️ (v5.49) پنل بازیابی — تیک تأیید + رمز مدیر + هشدار روشن --}}
              <div id="restore-{{ $b->id }}" style="display:none;background:#fdf3e7;border:2px solid #d68910;border-radius:8px;padding:12px;margin-top:8px;max-width:520px">
                <b style="color:#7b3f00">♻️ بازیابی کامل از این بکاپ ({{ $b->filename }})</b>
                <div style="font-size:12px;color:#7b3f00;margin:6px 0">
                  ⚠ همه داده‌های فعلی با محتوای این بکاپ <b>جایگزین</b> می‌شود.<br>
                  🛡 قبل از بازیابی، خودکار یک «بکاپ اضطراری» از وضعیت فعلی ساخته می‌شود — پس برگشت‌پذیر است.
                </div>
                <form method="POST" action="{{ route('backups.restore', $b) }}">
                  @csrf
                  <label style="display:flex;gap:6px;align-items:center;font-size:12.5px;margin-bottom:8px">
                    <input type="checkbox" name="confirm_restore" value="1" required style="width:auto">
                    می‌دانم داده‌های فعلی جایگزین می‌شوند و بکاپ اضطراری ساخته می‌شود
                  </label>
                  <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <input type="password" name="admin_password" placeholder="رمز عبور شما (احراز مجدد)" required style="flex:1;min-width:180px">
                    <button class="btn btn-sm" style="background:#7b3f00;color:#fff"
                            onclick="return confirm('بازیابی نهایی انجام شود؟')">♻️ بازیابی نهایی</button>
                    <button type="button" class="btn btn-sm btn-outline" onclick="document.getElementById('restore-{{ $b->id }}').style.display='none'">انصراف</button>
                  </div>
                </form>
              </div>
            @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:30px">بک‌آپی ساخته نشده — دکمه «ساخت بک‌آپ کامل الان» را بزنید</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
{{ $backups->links() }}
@endsection
