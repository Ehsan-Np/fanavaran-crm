@extends('layouts.app')
@section('title', 'تنظیمات آپلود چت — کنترل حجم و فرمت')
@section('content')

<div class="card" style="max-width:760px">
  <div class="card-h">🎛 کنترل کامل فایل‌های قابل ارسال در گفتگو</div>
  <div class="card-b">
    <form method="POST" action="{{ route('chat.settings.save') }}">
      @csrf
      <table>
        <tr><th>نوع</th><th>حداکثر حجم (KB)</th><th>فرمت‌های مجاز (با کاما جدا کنید)</th></tr>
        <tr>
          <td>🖼 عکس</td>
          <td><input name="max_image_kb" type="number" value="{{ $s->max_image_kb }}" style="width:110px"></td>
          <td><input name="allowed_image_ext" value="{{ $s->allowed_image_ext }}" style="direction:ltr"></td>
        </tr>
        <tr>
          <td>🎵 صوت</td>
          <td><input name="max_audio_kb" type="number" value="{{ $s->max_audio_kb }}" style="width:110px"></td>
          <td><input name="allowed_audio_ext" value="{{ $s->allowed_audio_ext }}" style="direction:ltr"></td>
        </tr>
        <tr>
          <td>🎬 ویدیو</td>
          <td><input name="max_video_kb" type="number" value="{{ $s->max_video_kb }}" style="width:110px"></td>
          <td><input name="allowed_video_ext" value="{{ $s->allowed_video_ext }}" style="direction:ltr"></td>
        </tr>
        <tr>
          <td>📎 سایر فایل‌ها</td>
          <td><input name="max_file_kb" type="number" value="{{ $s->max_file_kb }}" style="width:110px"></td>
          <td><input name="allowed_file_ext" value="{{ $s->allowed_file_ext }}" style="direction:ltr"></td>
        </tr>
      </table>
      <label style="display:flex;gap:8px;align-items:center;margin:14px 0;font-weight:400;cursor:pointer">
        <input type="checkbox" name="voice_enabled" value="1" @checked($s->voice_enabled) style="width:auto"> 🎙 ضبط پیام صوتی در چت فعال باشد
      </label>
      <div style="font-size:12px;color:var(--muted);margin-bottom:12px;line-height:1.9">
        💡 راهنما: ۱۰۲۴ کیلوبایت = ۱ مگابایت. فایل‌هایی با فرمت یا حجم خارج از این تنظیمات با پیام خطای فارسی رد می‌شوند.
        نکته هاست: مقادیر <code>upload_max_filesize</code> و <code>post_max_size</code> در PHP هاست هم باید بزرگ‌تر از این سقف‌ها باشند.
      </div>
      <button class="btn btn-gold">ذخیره تنظیمات</button>
    </form>
  </div>
</div>
@endsection
