<?php

namespace App\Services;

use App\Models\GpsCheckin;
use App\Models\Personnel;
use App\Models\WorkSite;
use App\Services\ShiftEngine;
use Carbon\Carbon;
use Morilog\Jalali\Jalalian;

/**
 * سرویس موقعیت‌یابی — ژئوفنس، تبدیل UTM/WGS84، فاصله هاورساین
 *
 * حضور و غیاب GPS: پرسنل با مرورگر موبایل (یا اپ آینده) موقعیت خود را ارسال می‌کند؛
 * اگر داخل شعاع سایت کاری (کارخانه بندرجاسک / دفتر شیراز) باشد، ورود/خروج تایید
 * و به صورت خودکار در جدول حضور و غیاب (attendance_records) ثبت می‌شود.
 */
class GeoService
{
    /** فاصله دو نقطه به متر (هاورساین) */
    public static function distanceM(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $R = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return $R * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /* ---------------- تبدیل WGS84 → UTM (برای نمایش و ثبت مختصات UTM سایت) ---------------- */
    public static function toUtm(float $lat, float $lon): array
    {
        $a = 6378137.0; $f = 1 / 298.257223563;
        $k0 = 0.9996;
        $zone = (int)floor(($lon + 180) / 6) + 1;
        $lonOrigin = ($zone - 1) * 6 - 180 + 3;

        $e2 = $f * (2 - $f);
        $ep2 = $e2 / (1 - $e2);
        $latR = deg2rad($lat); $lonR = deg2rad($lon); $lonOR = deg2rad($lonOrigin);

        $N = $a / sqrt(1 - $e2 * sin($latR) ** 2);
        $T = tan($latR) ** 2;
        $C = $ep2 * cos($latR) ** 2;
        $A = cos($latR) * ($lonR - $lonOR);

        $M = $a * ((1 - $e2 / 4 - 3 * $e2 ** 2 / 64 - 5 * $e2 ** 3 / 256) * $latR
            - (3 * $e2 / 8 + 3 * $e2 ** 2 / 32 + 45 * $e2 ** 3 / 1024) * sin(2 * $latR)
            + (15 * $e2 ** 2 / 256 + 45 * $e2 ** 3 / 1024) * sin(4 * $latR)
            - (35 * $e2 ** 3 / 3072) * sin(6 * $latR));

        $easting = $k0 * $N * ($A + (1 - $T + $C) * $A ** 3 / 6
            + (5 - 18 * $T + $T ** 2 + 72 * $C - 58 * $ep2) * $A ** 5 / 120) + 500000;
        $northing = $k0 * ($M + $N * tan($latR) * ($A ** 2 / 2 + (5 - $T + 9 * $C + 4 * $C ** 2) * $A ** 4 / 24
            + (61 - 58 * $T + $T ** 2 + 600 * $C - 330 * $ep2) * $A ** 6 / 720));
        if ($lat < 0) $northing += 10000000;

        // حرف زون (باند عرض جغرافیایی)
        $letters = 'CDEFGHJKLMNPQRSTUVWX';
        $letter = ($lat >= -80 && $lat <= 84) ? $letters[(int)floor(($lat + 80) / 8)] : '?';

        return ['zone' => $zone . $letter, 'easting' => round($easting, 2), 'northing' => round($northing, 2)];
    }

    /* ---------------- تبدیل UTM → WGS84 (اگر کاربر مختصات UTM وارد کند) ---------------- */
    public static function fromUtm(int $zone, string $hemisphere, float $easting, float $northing): array
    {
        $a = 6378137.0; $f = 1 / 298.257223563;
        $k0 = 0.9996;
        $e2 = $f * (2 - $f);
        $ep2 = $e2 / (1 - $e2);
        $e1 = (1 - sqrt(1 - $e2)) / (1 + sqrt(1 - $e2));

        $x = $easting - 500000;
        $y = strtolower($hemisphere) === 's' ? $northing - 10000000 : $northing;

        $M = $y / $k0;
        $mu = $M / ($a * (1 - $e2 / 4 - 3 * $e2 ** 2 / 64 - 5 * $e2 ** 3 / 256));

        $phi1 = $mu + (3 * $e1 / 2 - 27 * $e1 ** 3 / 32) * sin(2 * $mu)
            + (21 * $e1 ** 2 / 16 - 55 * $e1 ** 4 / 32) * sin(4 * $mu)
            + (151 * $e1 ** 3 / 96) * sin(6 * $mu);

        $N1 = $a / sqrt(1 - $e2 * sin($phi1) ** 2);
        $T1 = tan($phi1) ** 2;
        $C1 = $ep2 * cos($phi1) ** 2;
        $R1 = $a * (1 - $e2) / pow(1 - $e2 * sin($phi1) ** 2, 1.5);
        $D = $x / ($N1 * $k0);

        $lat = $phi1 - ($N1 * tan($phi1) / $R1) * ($D ** 2 / 2
            - (5 + 3 * $T1 + 10 * $C1 - 4 * $C1 ** 2 - 9 * $ep2) * $D ** 4 / 24
            + (61 + 90 * $T1 + 298 * $C1 + 45 * $T1 ** 2 - 252 * $ep2 - 3 * $C1 ** 2) * $D ** 6 / 720);
        $lon = ($D - (1 + 2 * $T1 + $C1) * $D ** 3 / 6
            + (5 - 2 * $C1 + 28 * $T1 - 3 * $C1 ** 2 + 8 * $ep2 + 24 * $T1 ** 2) * $D ** 5 / 120) / cos($phi1);

        $lonOrigin = ($zone - 1) * 6 - 180 + 3;
        return ['lat' => rad2deg($lat), 'lon' => $lonOrigin + rad2deg($lon)];
    }

    /**
     * آیا نقطه داخل چندضلعی است؟ (الگوریتم Ray Casting)
     * @param array $polygon [[lat,lng], ...] حداقل ۳ نقطه
     */
    public static function pointInPolygon(float $lat, float $lon, array $polygon): bool
    {
        $n = count($polygon);
        if ($n < 3) return false;
        $inside = false;
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            [$latI, $lonI] = [(float) $polygon[$i][0], (float) $polygon[$i][1]];
            [$latJ, $lonJ] = [(float) $polygon[$j][0], (float) $polygon[$j][1]];
            if ((($lonI > $lon) !== ($lonJ > $lon))
                && ($lat < ($latJ - $latI) * ($lon - $lonI) / (($lonJ - $lonI) ?: 1e-12) + $latI)) {
                $inside = !$inside;
            }
        }
        return $inside;
    }

    /* ---------------- ثبت ورود/خروج GPS با کنترل ژئوفنس (شعاعی یا چندضلعی) ---------------- */
    public static function checkin(Personnel $p, string $kind, float $lat, float $lon, ?float $accuracy, ?string $device, ?string $deviceId = null): GpsCheckin
    {
        // نزدیک‌ترین سایت فعال + کنترل چندضلعی (اولویت با polygon اگر رسم شده)
        $best = null; $bestDist = INF; $insidePolygon = false;
        foreach (WorkSite::where('active', 1)->get() as $site) {
            $d = self::distanceM($lat, $lon, (float)$site->latitude, (float)$site->longitude);
            $poly = $site->polygon;
            if (is_array($poly) && count($poly) >= 3 && self::pointInPolygon($lat, $lon, $poly)) {
                $best = $site; $bestDist = $d; $insidePolygon = true;
                break; // داخل محدوده رسم‌شده — قطعی
            }
            if ($d < $bestDist && !$insidePolygon) { $bestDist = $d; $best = $site; }
        }

        // داخل بودن: چندضلعی (اگر تعریف شده) وگرنه شعاع دایره‌ای
        $hasPolygon = $best && is_array($best->polygon) && count($best->polygon) >= 3;
        $inside = $hasPolygon ? $insidePolygon : ($best && $bestDist <= (float)$best->radius_m);
        $now = Carbon::now();

        /* ═══ ضدتقلب: پرچم‌گذاری موارد مشکوک (رد نمی‌شود؛ برای بازبینی علامت می‌خورد) ═══ */
        $flags = [];
        // ۱) دقت GPS خیلی پایین (مکان جعلی/داخل ساختمان دور)
        if ($accuracy !== null && $accuracy > 100) $flags[] = 'دقت GPS پایین (' . round($accuracy) . ' متر)';
        // ۲) یک دستگاه برای چند پرسنل در همان روز (ثبت جمعی توسط یک نفر)
        if ($deviceId) {
            $othersOnDevice = GpsCheckin::whereDate('date', $now->toDateString())
                ->where('device_id', $deviceId)->where('personnel_id', '!=', $p->id)
                ->distinct('personnel_id')->count('personnel_id');
            if ($othersOnDevice > 0) $flags[] = 'این دستگاه امروز برای ' . $othersOnDevice . ' پرسنل دیگر هم ثبت زده';
        }
        // ۳) سرعت غیرممکن: فاصله زیاد از آخرین ثبت در زمان کوتاه (تلپورت)
        $last = GpsCheckin::where('personnel_id', $p->id)->latest('id')->first();
        if ($last && $last->created_at->gt($now->copy()->subHours(2))) {
            $gap = max(1, $last->created_at->diffInSeconds($now));
            $moved = self::distanceM($lat, $lon, (float)$last->latitude, (float)$last->longitude);
            $speedKmh = ($moved / $gap) * 3.6;
            if ($speedKmh > 150) $flags[] = 'جابجایی غیرممکن (' . round($speedKmh) . ' km/h نسبت به ثبت قبلی)';
        }
        // ۴) مختصات رُند مشکوک (mock location معمولاً اعشار کوتاه دارد)
        if (preg_match('/^-?\d+\.\d{0,3}$/', (string) $lat) && preg_match('/^-?\d+\.\d{0,3}$/', (string) $lon)) {
            $flags[] = 'مختصات با دقت اعشاری غیرعادی (احتمال mock)';
        }

        $checkin = GpsCheckin::create([
            'personnel_id' => $p->id,
            'work_site_id' => $best?->id,
            'kind' => $kind,
            'latitude' => $lat, 'longitude' => $lon,
            'accuracy_m' => $accuracy,
            'distance_m' => $best ? round($bestDist, 1) : null,
            'inside_fence' => $inside,
            'status' => $inside ? (count($flags) ? 'flagged' : 'accepted') : 'rejected',
            'date' => $now->toDateString(),
            'jdate' => Jalalian::fromCarbon($now)->format('Y/m/d'),
            'time' => $now->format('H:i:s'),
            'device_info' => $device,
            'device_id' => $deviceId,
            'flag_reason' => count($flags) ? implode(' | ', $flags) : null,
        ]);

        // اگر داخل محدوده بود → ثبت خودکار در حضور و غیاب
        if ($inside) {
            self::syncAttendance($p, $now, $kind);
        }
        return $checkin;
    }

    /** همگام‌سازی با جدول حضور و غیاب: اولین ورود = check_in، آخرین خروج = check_out */
    private static function syncAttendance(Personnel $p, Carbon $now, string $kind): void
    {
        $today = $now->copy()->startOfDay();
        $existing = \App\Models\AttendanceRecord::where('personnel_id', $p->id)
            ->whereDate('date', $today)->first();

        if ($kind === 'in') {
            if (!$existing || !$existing->check_in) {
                ShiftEngine::upsertAttendance($p, $today, [
                    'day_type' => 'work',
                    'check_in' => $now->format('H:i'),
                    'check_out' => $existing->check_out ?? null,
                    'source' => 'gps',
                ]);
            }
        } else { // out
            $in = $existing?->check_in;
            if ($in) {
                // اگر خروج قبل از ورود است یعنی شیفت شب — خروج روز قبل را آپدیت کن
                $inMin = ShiftEngine::toMin(substr($in, 0, 5));
                $outMin = ShiftEngine::toMin($now->format('H:i'));
                ShiftEngine::upsertAttendance($p, $today, [
                    'day_type' => 'work',
                    'check_in' => substr($in, 0, 5),
                    'check_out' => $now->format('H:i'),
                    'check_out_next_day' => false,
                    'source' => 'gps',
                ]);
            } else {
                // خروج بدون ورود امروز → احتمالاً شیفت شب دیروز
                $yesterday = $today->copy()->subDay();
                $yRec = \App\Models\AttendanceRecord::where('personnel_id', $p->id)
                    ->whereDate('date', $yesterday)->first();
                if ($yRec && $yRec->check_in && !$yRec->check_out) {
                    ShiftEngine::upsertAttendance($p, $yesterday, [
                        'day_type' => 'work',
                        'check_in' => substr($yRec->check_in, 0, 5),
                        'check_out' => $now->format('H:i'),
                        'check_out_next_day' => true,
                        'source' => 'gps',
                    ]);
                }
            }
        }
    }
}
