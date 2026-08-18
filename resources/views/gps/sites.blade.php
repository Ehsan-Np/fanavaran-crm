@extends('layouts.app')
@section('title', 'سایت‌های کاری — ژئوفنس (UTM)')
@section('content')

<div class="grid g2" style="grid-template-columns: 420px 1fr">
  <div>
    <div class="card">
      <div class="card-h">ثبت سایت کاری جدید</div>
      <div class="card-b">
        <form method="POST" action="{{ route('gps.sites.store') }}">
          @csrf
          <div style="display:grid;gap:10px">
            <div><label>نام سایت *</label><input name="name" placeholder="مثلاً: کارخانه بندرجاسک" required></div>
            <div style="display:flex;gap:8px">
              <div style="flex:1"><label>عرض جغرافیایی (Lat) *</label><input name="latitude" id="lat" placeholder="25.6446" required style="direction:ltr"></div>
              <div style="flex:1"><label>طول جغرافیایی (Lon) *</label><input name="longitude" id="lon" placeholder="57.7745" required style="direction:ltr"></div>
            </div>
            <div><label>شعاع مجاز (متر) *</label><input name="radius_m" type="number" value="300" min="20" max="10000" required></div>
            <div><label>آدرس</label><textarea name="address" rows="2"></textarea></div>
            <button class="btn btn-gold">ثبت سایت (UTM خودکار محاسبه می‌شود)</button>
          </div>
        </form>
        <div style="margin-top:12px;padding:10px;background:#f8fafc;border-radius:6px;font-size:12px;color:var(--muted);line-height:1.9">
          💡 مختصات را از <strong>نقشه نشان، بلد یا گوگل‌مپس</strong> کپی کنید (کلیک راست روی نقطه ← کپی مختصات).<br>
          مختصات UTM سایت به صورت خودکار محاسبه و ذخیره می‌شود.
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-h">تبدیل UTM → Lat/Lon</div>
      <div class="card-b">
        <div style="display:grid;gap:10px">
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>زون</label><input id="uZone" type="number" value="40" min="1" max="60" style="direction:ltr"></div>
            <div style="flex:1"><label>نیم‌کره</label><select id="uHemi"><option value="n">شمالی (ایران)</option><option value="s">جنوبی</option></select></div>
          </div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>Easting</label><input id="uEast" placeholder="377000" style="direction:ltr"></div>
            <div style="flex:1"><label>Northing</label><input id="uNorth" placeholder="2837000" style="direction:ltr"></div>
          </div>
          <button type="button" class="btn btn-outline" onclick="convertUtm()">تبدیل و پرکردن فرم بالا</button>
          <div id="utmResult" style="font-size:12.5px;color:var(--green)"></div>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">سایت‌های تعریف‌شده ({{ $sites->count() }})</div>
    <div class="card-b" style="padding:0;overflow-x:auto">
      <table>
        <tr><th>نام</th><th>مختصات (Lat, Lon)</th><th>UTM</th><th>محدوده</th><th>ترددها</th><th>وضعیت</th><th>عملیات</th></tr>
        @forelse($sites as $site)
        <tr>
          <td><strong>{{ $site->name }}</strong>@if($site->address)<br><span style="font-size:11px;color:var(--muted)">{{ Str::limit($site->address, 40) }}</span>@endif</td>
          <td style="direction:ltr;text-align:left;font-size:12px">{{ $site->latitude }}, {{ $site->longitude }}</td>
          <td style="direction:ltr;text-align:left;font-size:11.5px">{{ $site->utm_zone }}<br>{{ number_format((float)$site->utm_easting) }}E {{ number_format((float)$site->utm_northing) }}N</td>
          <td style="font-size:11.5px">
            @if(is_array($site->polygon) && count($site->polygon) >= 3)
              <span class="badge b-green">چندضلعی ({{ count($site->polygon) }} نقطه)</span>
            @else
              دایره {{ number_format($site->radius_m) }} م
            @endif
          </td>
          <td>{{ $site->checkins_count }}</td>
          <td><span class="badge {{ $site->active ? 'b-green' : 'b-gray' }}">{{ $site->active ? 'فعال' : 'غیرفعال' }}</span></td>
          <td style="white-space:nowrap">
            @php $siteJson = json_encode(['name'=>$site->name,'latitude'=>$site->latitude,'longitude'=>$site->longitude,'radius_m'=>$site->radius_m,'address'=>$site->address,'active'=>$site->active], JSON_UNESCAPED_UNICODE); @endphp
            <button class="btn btn-sm btn-outline" onclick='editSite({{ $site->id }}, {{ $siteJson }})'>ویرایش</button>
            <button class="btn btn-sm btn-gold" onclick='openMap({{ $site->id }}, {{ json_encode(["name"=>$site->name,"lat"=>(float)$site->latitude,"lng"=>(float)$site->longitude,"radius"=>(float)$site->radius_m,"polygon"=>$site->polygon], JSON_UNESCAPED_UNICODE) }})'>🗺 رسم محدوده</button>
            <form method="POST" action="{{ route('gps.sites.destroy', $site) }}" style="display:inline" onsubmit="return confirm('حذف سایت؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">حذف</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">سایتی تعریف نشده — کارخانه بندرجاسک و دفتر شیراز را ثبت کنید</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>

{{-- مودال ویرایش --}}
<div id="editModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:50;align-items:center;justify-content:center">
  <div class="card" style="width:440px;max-width:92vw;margin:0">
    <div class="card-h">ویرایش سایت <button class="btn btn-sm btn-outline" onclick="document.getElementById('editModal').style.display='none'">✕</button></div>
    <div class="card-b">
      <form method="POST" id="editForm">
        @csrf @method('PUT')
        <div style="display:grid;gap:10px">
          <div><label>نام *</label><input name="name" id="s_name" required></div>
          <div style="display:flex;gap:8px">
            <div style="flex:1"><label>Lat *</label><input name="latitude" id="s_lat" required style="direction:ltr"></div>
            <div style="flex:1"><label>Lon *</label><input name="longitude" id="s_lon" required style="direction:ltr"></div>
          </div>
          <div><label>شعاع (متر) *</label><input name="radius_m" id="s_radius" type="number" required></div>
          <div><label>آدرس</label><textarea name="address" id="s_address" rows="2"></textarea></div>
          <div><label>وضعیت</label><select name="active" id="s_active"><option value="1">فعال</option><option value="0">غیرفعال</option></select></div>
          <button class="btn btn-gold">ذخیره</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function editSite(id, d) {
  document.getElementById('editForm').action = '{{ url("gps/sites") }}/' + id;
  document.getElementById('s_name').value = d.name || '';
  document.getElementById('s_lat').value = d.latitude || '';
  document.getElementById('s_lon').value = d.longitude || '';
  document.getElementById('s_radius').value = d.radius_m || 300;
  document.getElementById('s_address').value = d.address || '';
  document.getElementById('s_active').value = d.active ? '1' : '0';
  document.getElementById('editModal').style.display = 'flex';
}
async function convertUtm() {
  const res = await fetch('{{ route("gps.utm-convert") }}', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}'},
    body: JSON.stringify({
      zone: document.getElementById('uZone').value,
      hemisphere: document.getElementById('uHemi').value,
      easting: document.getElementById('uEast').value,
      northing: document.getElementById('uNorth').value,
    })
  });
  if (res.ok) {
    const d = await res.json();
    document.getElementById('lat').value = d.lat.toFixed(6);
    document.getElementById('lon').value = d.lon.toFixed(6);
    document.getElementById('utmResult').textContent = '✓ تبدیل شد: ' + d.lat.toFixed(6) + ', ' + d.lon.toFixed(6);
  } else {
    document.getElementById('utmResult').textContent = 'خطا در تبدیل — مقادیر را بررسی کنید';
  }
}
</script>

{{-- ═══ مودال نقشه: رسم محدوده چندضلعی روی OpenStreetMap ═══ --}}
<link rel="stylesheet" href="{{ asset('assets/vendor/leaflet.css') }}">
<div id="mapModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:100;align-items:center;justify-content:center">
  <div class="card" style="width:860px;max-width:96vw;margin:0">
    <div class="card-h">🗺 رسم محدوده کارخانه — <span id="mapSiteName"></span>
      <button class="btn btn-sm btn-outline" onclick="closeMap()" style="float:left">✕ بستن</button>
    </div>
    <div class="card-b">
      <div style="display:flex;gap:8px;margin-bottom:8px;flex-wrap:wrap;font-size:12px">
        <span style="background:#eef4fb;border-radius:6px;padding:6px 10px">👆 روی نقشه کلیک کنید تا نقاط محدوده اضافه شود (حداقل ۳ نقطه) — نقشه: OpenStreetMap</span>
        <button type="button" class="btn btn-sm btn-outline" onclick="undoPoint()">↩ حذف آخرین نقطه</button>
        <button type="button" class="btn btn-sm btn-outline" onclick="clearPoints()">🗑️ پاک‌کردن همه</button>
        <span id="ptCount" style="padding:6px 10px;color:var(--muted)">۰ نقطه</span>
      </div>
      <div id="map" style="height:440px;border-radius:10px;border:1px solid var(--border)"></div>
      <div style="display:flex;gap:8px;margin-top:10px;align-items:center;flex-wrap:wrap">
        <form method="POST" id="polyForm" style="display:flex;gap:8px;align-items:center">
          @csrf
          <input type="hidden" name="polygon" id="polyInput">
          <button class="btn btn-gold">💾 ذخیره محدوده — حضورغیاب با همین محدوده کنترل می‌شود</button>
        </form>
        <form method="POST" id="polyClearForm">
          @csrf
          <input type="hidden" name="polygon" value="">
          <button class="btn btn-outline" onclick="return confirm('حذف محدوده چندضلعی و برگشت به شعاع دایره‌ای؟')">حذف محدوده (برگشت به دایره)</button>
        </form>
        <span style="font-size:11.5px;color:var(--muted)">مختصات UTM هر نقطه هنگام ذخیره خودکار قابل استخراج است — مبنای کنترل، مرز رسم‌شده است.</span>
      </div>
    </div>
  </div>
</div>

<script src="{{ asset('assets/vendor/leaflet.js') }}"></script>
<script>
let map = null, poly = null, circle = null, pts = [], markers = [];

function openMap(siteId, site) {
  document.getElementById('mapModal').style.display = 'flex';
  document.getElementById('mapSiteName').textContent = site.name;
  document.getElementById('polyForm').action = '{{ url("gps/sites") }}/' + siteId + '/polygon';
  document.getElementById('polyClearForm').action = '{{ url("gps/sites") }}/' + siteId + '/polygon';

  setTimeout(() => {
    if (map) { map.remove(); map = null; }
    map = L.map('map').setView([site.lat, site.lng], 15);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19, attribution: '© OpenStreetMap'
    }).addTo(map);
    L.marker([site.lat, site.lng]).addTo(map).bindPopup('مرکز سایت: ' + site.name);
    circle = L.circle([site.lat, site.lng], { radius: site.radius, color: '#94a3b8', fillOpacity: .05, dashArray: '6' }).addTo(map);

    pts = Array.isArray(site.polygon) ? site.polygon.map(p => [parseFloat(p[0]), parseFloat(p[1])]) : [];
    markers = [];
    redraw();
    pts.forEach(pt => addMarker(pt));

    map.on('click', e => {
      const pt = [e.latlng.lat, e.latlng.lng];
      pts.push(pt);
      addMarker(pt);
      redraw();
    });
  }, 100);
}
function addMarker(pt) {
  const m = L.circleMarker(pt, { radius: 5, color: '#c9a227', fillOpacity: 1 }).addTo(map);
  markers.push(m);
}
function redraw() {
  if (poly) { map.removeLayer(poly); poly = null; }
  if (pts.length >= 3) {
    poly = L.polygon(pts, { color: '#1e3a5f', fillColor: '#c9a227', fillOpacity: .18, weight: 2 }).addTo(map);
  }
  document.getElementById('ptCount').textContent = pts.length + ' نقطه';
  document.getElementById('polyInput').value = pts.length >= 3 ? JSON.stringify(pts.map(p => [p[0].toFixed(7)*1, p[1].toFixed(7)*1])) : '';
}
function undoPoint() {
  pts.pop();
  const m = markers.pop();
  if (m) map.removeLayer(m);
  redraw();
}
function clearPoints() {
  pts = [];
  markers.forEach(m => map.removeLayer(m));
  markers = [];
  redraw();
}
function closeMap() {
  document.getElementById('mapModal').style.display = 'none';
  if (map) { map.remove(); map = null; }
}
</script>
@endsection