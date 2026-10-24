<?php

namespace App\Http\Controllers;

use App\Models\GpsCheckin;
use App\Models\Personnel;
use App\Models\WorkSite;
use App\Services\GeoService;
use Illuminate\Http\Request;

class GpsAttendanceController extends Controller
{
    /* ---------------- مدیریت سایت‌های کاری (ژئوفنس) ---------------- */

    public function sites()
    {
        return view('gps.sites', [
            'sites' => WorkSite::withCount('checkins')->orderBy('name')->get(),
        ]);
    }

    public function storeSite(Request $r)
    {
        $data = $this->validateSite($r);
        $utm = GeoService::toUtm((float)$data['latitude'], (float)$data['longitude']);
        $data += ['utm_zone' => $utm['zone'], 'utm_easting' => $utm['easting'], 'utm_northing' => $utm['northing']];
        WorkSite::create($data);
        return back()->with('ok', 'سایت کاری ثبت شد. (UTM: ' . $utm['zone'] . ' ' . $utm['easting'] . 'E ' . $utm['northing'] . 'N)');
    }

    public function updateSite(Request $r, WorkSite $site)
    {
        $data = $this->validateSite($r);
        $utm = GeoService::toUtm((float)$data['latitude'], (float)$data['longitude']);
        $data += ['utm_zone' => $utm['zone'], 'utm_easting' => $utm['easting'], 'utm_northing' => $utm['northing']];
        $data['active'] = $r->boolean('active', true);
        $site->update($data);
        return back()->with('ok', 'سایت کاری به‌روزرسانی شد.');
    }

    public function destroySite(WorkSite $site)
    {
        $site->delete();
        return back()->with('ok', 'سایت حذف شد.');
    }

    /** تبدیل مختصات UTM واردشده به Lat/Lon (کمکی برای فرم) */
    public function utmConvert(Request $r)
    {
        $r->validate(['zone' => 'required|integer|min:1|max:60', 'hemisphere' => 'required|in:n,s',
                      'easting' => 'required|numeric', 'northing' => 'required|numeric']);
        $res = GeoService::fromUtm((int)$r->zone, $r->hemisphere, (float)$r->easting, (float)$r->northing);
        return response()->json($res);
    }

    /* ---------------- صفحه ثبت حضور GPS (موبایل پرسنل) ---------------- */

    public function checkinPage(Request $r)
    {
        return view('gps.checkin', [
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'first_name', 'last_name', 'code']),
            'sites' => WorkSite::where('active', 1)->get(),
        ]);
    }

    public function checkin(Request $r)
    {
        $r->validate([
            'personnel_id' => 'required|exists:personnel,id',
            'kind' => 'required|in:in,out',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric',
        ]);
        $p = Personnel::findOrFail($r->personnel_id);

        /* ═══ رضایت آگاهانه ثبت موقعیت (حریم خصوصی — ماده ۱۷ ق.جرایم رایانه‌ای) ═══
         * موقعیت جغرافیایی «داده شخصی» است؛ ثبت آن نیازمند اعلام رضایت است.
         * اولین بار: با تیک «رضایت می‌دهم» در فرم، رضایت با تاریخ در پرونده ثبت می‌شود.
         */
        if (!$p->gps_consent_at) {
            if (!$r->boolean('gps_consent')) {
                return back()->with('err', 'برای ثبت اولین تردد GPS، لازم است رضایت‌نامه ثبت موقعیت را تایید کنید (تیک «اعلام رضایت» را بزنید). موقعیت شما فقط هنگام ثبت ورود/خروج و صرفاً برای حضور و غیاب ذخیره می‌شود.');
            }
            $p->update(['gps_consent_at' => now()]);
        }

        /* 🛡 (v5.54) گارد استراحت ماده ۵۳ روی ورود GPS: پرسنل شیفت شب تا پایان
         * ۱۱ ساعت استراحت قانونی نمی‌تواند ورود جدید بزند (مسدود قطعی — بدون override) */
        if ($r->kind === 'in') {
            $violation = \App\Services\AttendanceGuard::restViolation($p, now()->copy(), now()->format('H:i'));
            if ($violation) {
                return back()->with('err', $violation['msg']);
            }
        }

        $checkin = GeoService::checkin(
            $p, $r->kind, (float)$r->latitude, (float)$r->longitude,
            $r->accuracy !== null ? (float)$r->accuracy : null,
            substr((string)$r->header('User-Agent'), 0, 250),
            substr((string)$r->input('device_id', ''), 0, 64) ?: null
        );

        if ($checkin->inside_fence) {
            $siteName = $checkin->site->name ?? '';
            $msg = ($r->kind === 'in' ? 'ورود' : 'خروج') . " شما در «{$siteName}» تایید و در حضور و غیاب ثبت شد. فاصله از مرکز: " . round($checkin->distance_m) . " متر";
            return back()->with('ok', $msg);
        }
        $near = $checkin->site ? ' نزدیک‌ترین سایت: ' . $checkin->site->name . ' (فاصله ' . number_format((float)$checkin->distance_m) . ' متر — شعاع مجاز ' . $checkin->site->radius_m . ' متر)' : '';
        return back()->with('err', 'شما خارج از محدوده مجاز هستید! ثبت رد شد.' . $near);
    }

    /* ---------------- گزارش ترددهای GPS ---------------- */

    public function log(Request $r)
    {
        /* ═══ اصل حداقل‌سازی داده (م۵۹ ق.تجارت الکترونیکی + م۱۷ ق.جرایم رایانه‌ای) ═══
         * مختصات دقیق GPS پس از دوره نگهداری (پیش‌فرض ۱۲ ماه — قابل تنظیم با کلید
         * gps_retention_months) بی‌نام‌سازی می‌شود: lat/lng/device_id پاک، ولی رکورد
         * حضور (تاریخ/وضعیت داخل محدوده) برای سوابق حضورغیاب باقی می‌ماند.
         * حداکثر یک‌بار در روز و بدون کرون اجرا می‌شود. */
        $retMonths = max(1, (int) \App\Models\AppSetting::get('gps_retention_months', 12));
        if (\App\Models\AppSetting::get('gps_purge_last_run') !== now()->toDateString()) {
            \App\Models\AppSetting::set('gps_purge_last_run', now()->toDateString());
            try {
                $purged = GpsCheckin::where('date', '<', now()->subMonths($retMonths)->toDateString())
                    ->whereNotNull('latitude')
                    ->update(['latitude' => null, 'longitude' => null, 'accuracy_m' => null, 'device_id' => null]);
                if ($purged) \Log::info("GPS retention: مختصات {$purged} رکورد قدیمی‌تر از {$retMonths} ماه بی‌نام‌سازی شد.");
            } catch (\Throwable $e) {
                \Log::warning('gps purge failed: ' . $e->getMessage());
            }
        }

        $q = GpsCheckin::with(['personnel', 'site']);
        if ($r->filled('personnel_id')) $q->where('personnel_id', $r->personnel_id);
        if ($r->filled('site_id')) $q->where('work_site_id', $r->site_id);
        if ($r->filled('status')) $q->where('status', $r->status);

        return view('gps.log', [
            'checkins' => $q->orderByDesc('id')->paginate(40)->withQueryString(),
            'personnel' => Personnel::orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'first_name', 'last_name']),
            'sites' => WorkSite::orderBy('name')->get(['id', 'name']),
            'stats' => [
                'today_ok' => GpsCheckin::whereDate('date', now())->where('inside_fence', 1)->count(),
                'today_rejected' => GpsCheckin::whereDate('date', now())->where('inside_fence', 0)->count(),
                'total' => GpsCheckin::count(),
            ],
        ]);
    }

    /** ذخیره چندضلعی محدوده (رسم روی نقشه) */
    public function savePolygon(Request $r, WorkSite $site)
    {
        $r->validate(['polygon' => 'nullable|string']);
        $poly = json_decode((string) $r->input('polygon'), true);
        if ($poly !== null && (!is_array($poly) || count($poly) < 3)) {
            return back()->with('err', 'محدوده باید حداقل ۳ نقطه داشته باشد.');
        }
        // اعتبارسنجی نقاط
        if (is_array($poly)) {
            foreach ($poly as $pt) {
                if (!is_array($pt) || count($pt) !== 2 || !is_numeric($pt[0]) || !is_numeric($pt[1])) {
                    return back()->with('err', 'مختصات نقاط نامعتبر است.');
                }
            }
        }
        $site->update(['polygon' => $poly]);
        return back()->with('ok', $poly
            ? 'محدوده چندضلعی «' . $site->name . '» با ' . count($poly) . ' نقطه ذخیره شد — ملاک حضورغیاب از این پس همین محدوده است.'
            : 'محدوده چندضلعی حذف شد — ملاک به شعاع دایره‌ای برگشت.');
    }

    private function validateSite(Request $r): array
    {
        return $r->validate([
            'name' => 'required|string|max:150',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius_m' => 'required|integer|min:20|max:10000',
            'address' => 'nullable|string',
        ]);
    }
}
