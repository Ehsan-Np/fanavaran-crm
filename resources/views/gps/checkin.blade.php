@extends('layouts.app')
@section('title', 'ثبت حضور با موقعیت GPS')
@section('content')

<div class="grid g2" style="grid-template-columns: 460px 1fr">
  <div class="card" style="align-self:flex-start">
    <div class="card-h">📍 ثبت ورود / خروج</div>
    <div class="card-b">
      <form method="POST" action="{{ route('gps.checkin.store') }}" id="checkinForm">
        <input type="hidden" name="device_id" id="deviceId">
        @csrf
        <input type="hidden" name="latitude" id="c_lat">
        <input type="hidden" name="longitude" id="c_lon">
        <input type="hidden" name="accuracy" id="c_acc">
        <div style="display:grid;gap:12px">
          <div><label>پرسنل *</label>
            <select name="personnel_id" required>
              @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->full_name }}</option>@endforeach
            </select>
          </div>
          <div><label>نوع ثبت *</label>
            <select name="kind"><option value="in">ورود</option><option value="out">خروج</option></select>
          </div>

          <div id="gpsStatus" style="padding:12px;background:#f8fafc;border-radius:8px;font-size:13px;text-align:center;color:var(--muted)">
            برای دریافت موقعیت، دکمه زیر را بزنید
          </div>

          <label style="display:flex;gap:6px;align-items:flex-start;margin:8px 0;font-weight:400;font-size:12px;background:#eef4fb;border:1px solid #bfdbfe;border-radius:8px;padding:8px 10px">
            <input type="checkbox" name="gps_consent" value="1" style="width:16px;height:16px;margin-top:2px">
            <span><strong>اعلام رضایت ثبت موقعیت:</strong> موافقم موقعیت جغرافیایی من صرفاً هنگام ثبت ورود/خروج و فقط برای ثبت حضور و غیاب ذخیره شود. (یک‌بار برای همیشه — پس از اولین تایید، در پرونده ثبت می‌شود)</span>
          </label>
          <button type="button" class="btn btn-primary" onclick="getLocation()">🛰 دریافت موقعیت من</button>
          <button type="submit" class="btn btn-gold" id="submitBtn" disabled style="opacity:.5">✓ ثبت حضور با این موقعیت</button>
        </div>
      </form>

      <div style="margin-top:14px;padding:10px;background:#fffbe9;border:1px solid #e8d99a;border-radius:6px;font-size:12px;line-height:1.9">
        ⚠ <strong>نکته مهم:</strong> دریافت GPS در مرورگر نیازمند HTTPS است (روی هاست اصلی با SSL فعال می‌شود).
        اگر GPS در دسترس نبود، می‌توانید برای <strong>تست</strong> مختصات را دستی وارد کنید:
        <div style="display:flex;gap:8px;margin-top:8px">
          <input id="m_lat" placeholder="Lat مثلاً 25.6446" style="direction:ltr;font-size:12px">
          <input id="m_lon" placeholder="Lon مثلاً 57.7745" style="direction:ltr;font-size:12px">
          <button type="button" class="btn btn-sm btn-outline" onclick="manualLoc()">اعمال</button>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">سایت‌های کاری فعال (محدوده مجاز)</div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th>سایت</th><th>مختصات مرکز</th><th>UTM</th><th>شعاع مجاز</th></tr>
        @forelse($sites as $site)
        <tr>
          <td><strong>{{ $site->name }}</strong></td>
          <td style="direction:ltr;text-align:left;font-size:12px">{{ $site->latitude }}, {{ $site->longitude }}</td>
          <td style="direction:ltr;text-align:left;font-size:11.5px">{{ $site->utm_zone }} {{ number_format((float)$site->utm_easting) }}E</td>
          <td>{{ number_format($site->radius_m) }} متر</td>
        </tr>
        @empty
        <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:26px">سایتی تعریف نشده — ابتدا از بخش «سایت‌های کاری» ثبت کنید</td></tr>
        @endforelse
      </table>
      <div class="card-b" style="font-size:13px;color:var(--muted);line-height:2">
        <strong>مکانیزم:</strong> موقعیت شما با مرکز نزدیک‌ترین سایت مقایسه می‌شود؛ اگر داخل شعاع مجاز باشید، ورود/خروج تایید و
        <strong>به صورت خودکار در جدول حضور و غیاب ثبت</strong> می‌شود (اولین ورود روز = ساعت ورود، خروج = ساعت خروج؛ خروجِ بعد از نیمه‌شبِ شیفت شب هم به روز قبل وصل می‌شود).
        خارج از محدوده → ثبت <span class="badge b-red">رد شده</span> با فاصله دقیق در گزارش مدیریتی.
      </div>
    </div>
  </div>
</div>

<script>
function setLoc(lat, lon, acc, src) {
  document.getElementById('c_lat').value = lat;
  document.getElementById('c_lon').value = lon;
  document.getElementById('c_acc').value = acc || '';
  const btn = document.getElementById('submitBtn');
  btn.disabled = false; btn.style.opacity = 1;
  document.getElementById('gpsStatus').innerHTML =
    '✅ موقعیت دریافت شد (' + src + ')<br><span style="direction:ltr;display:inline-block">' +
    parseFloat(lat).toFixed(6) + ', ' + parseFloat(lon).toFixed(6) + '</span>' +
    (acc ? '<br>دقت: ±' + Math.round(acc) + ' متر' : '');
}
function getLocation() {
  const st = document.getElementById('gpsStatus');
  if (!navigator.geolocation) { st.textContent = 'مرورگر شما GPS را پشتیبانی نمی‌کند'; return; }
  st.textContent = 'در حال دریافت موقعیت...';
  navigator.geolocation.getCurrentPosition(
    p => setLoc(p.coords.latitude, p.coords.longitude, p.coords.accuracy, 'GPS'),
    e => { st.innerHTML = '❌ خطا: ' + e.message + '<br><span style="font-size:11px">از ورود دستی پایین استفاده کنید</span>'; },
    { enableHighAccuracy: true, timeout: 15000 }
  );
}
function manualLoc() {
  const lat = document.getElementById('m_lat').value, lon = document.getElementById('m_lon').value;
  if (lat && lon) setLoc(lat, lon, null, 'دستی');
}
</script>

<script>
/* اثرانگشت پایدار دستگاه (ضدتقلب: تشخیص ثبت جمعی با یک گوشی) */
(function () {
  let id = localStorage.getItem('crm-device-id');
  if (!id) {
    const raw = [navigator.userAgent, screen.width, screen.height, navigator.language,
      Intl.DateTimeFormat().resolvedOptions().timeZone, navigator.hardwareConcurrency].join('|')
      + '|' + Math.random().toString(36).slice(2);
    id = btoa(unescape(encodeURIComponent(raw))).replace(/[^a-zA-Z0-9]/g, '').slice(0, 40);
    localStorage.setItem('crm-device-id', id);
  }
  const el = document.getElementById('deviceId');
  if (el) el.value = id;
})();
</script>
@endsection