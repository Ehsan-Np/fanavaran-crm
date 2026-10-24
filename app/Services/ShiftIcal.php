<?php

namespace App\Services;

use App\Models\Personnel;
use App\Models\ShiftOverride;
use Carbon\Carbon;
use Morilog\Jalali\Jalalian;

/**
 * 📅 (v5.55) خروجی iCal (ics) شیفت‌های هر پرسنل — تقویم شخصی گوشی
 *
 * لینک توکن‌دار شخصی (بدون لاگین — مثل Google Calendar «آدرس مخفی»):
 *   /ical/{token}  →  فایل ics شامل شیفت‌های ۷ روز گذشته تا ۴۵ روز آینده
 *
 * منبع رویدادها دقیقاً همان منطق سامانه است:
 *  ▸ اول ShiftOverride روز (ویرایش دستی/تعویض شیفت تاییدشده) — «استراحت/مرخصی» = بدون رویداد
 *  ▸ سپس الگوی تخصیص فعال (ShiftEngine::expectedShift) — همه انواع چرخشی
 * شیفت شب که از نیمه‌شب می‌گذرد (19 تا 07) با DTEND روز بعد صادر می‌شود.
 *
 * امنیت: توکن ۴۰ کاراکتری تصادفی؛ فقط برنامه شیفت (بدون هیچ داده مالی)؛
 * دکمه «لینک نو» در پروفایل توکن قبلی را باطل می‌کند.
 */
class ShiftIcal
{
    /** توکن iCal پرسنل — اگر ندارد همین لحظه ساخته می‌شود */
    public static function tokenFor(Personnel $p): string
    {
        if (!$p->ical_token) {
            $p->forceFill(['ical_token' => bin2hex(random_bytes(20))])->saveQuietly();
        }
        return $p->ical_token;
    }

    /** ساخت متن کامل فایل ics — بازه [امروز−۷ ، امروز+۴۵] */
    public static function build(Personnel $p, int $daysBack = 7, int $daysAhead = 45): string
    {
        $from = now()->startOfDay()->subDays($daysBack);
        $to = now()->startOfDay()->addDays($daysAhead);

        $assignments = $p->shiftAssignments()->with('pattern')
            ->where('start_date', '<=', $to)
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $from))
            ->orderBy('start_date')->get();
        $overrides = ShiftOverride::where('personnel_id', $p->id)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get()->keyBy(fn ($o) => $o->date->toDateString());

        $events = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $key = $d->toDateString();
            $label = null; $start = null; $end = null; $crosses = false;

            if ($ov = $overrides->get($key)) {
                /* override روز — استراحت/مرخصی یعنی آن روز شیفت ندارد */
                if (!$ov->start_time || !$ov->end_time || in_array($ov->label, ['استراحت', 'مرخصی'])) continue;
                $label = $ov->label; $start = $ov->start_time; $end = $ov->end_time;
                $crosses = (bool) $ov->crosses_midnight || ShiftEngine::toMin($ov->end_time) <= ShiftEngine::toMin($ov->start_time);
            } else {
                $as = $assignments->first(fn ($a) => $a->start_date->lte($d) && (!$a->end_date || $a->end_date->gte($d)));
                if (!$as || !($shift = ShiftEngine::expectedShift($as, $d->copy()))) continue;
                $label = 'شیفت کاری'; $start = $shift['start']; $end = $shift['end'];
                $crosses = (bool) $shift['crosses_midnight'];
            }

            $s = $d->copy()->setTimeFromTimeString(self::hhmm($start));
            $e = ($crosses ? $d->copy()->addDay() : $d->copy())->setTimeFromTimeString(self::hhmm($end));
            $events[] = [
                'uid' => 'shift-' . $p->id . '-' . $key . '@fanavaran-crm',
                'summary' => $label . ' — ' . $p->full_name,
                'desc' => 'شیفت ' . Jalalian::fromCarbon($d)->format('l d F Y') . ' ساعت ' . $start . ' تا ' . $end,
                'start' => $s, 'end' => $e,
            ];
        }

        return self::render($p, $events);
    }

    /** «24:00» معتبر Carbon نیست → 23:59:59 پایان همان روز */
    private static function hhmm(string $t): string
    {
        return $t === '24:00' ? '23:59:59' : $t . ':00';
    }

    private static function render(Personnel $p, array $events): string
    {
        $stamp = now('UTC')->format('Ymd\THis\Z');
        $out = [];
        $out[] = 'BEGIN:VCALENDAR';
        $out[] = 'VERSION:2.0';
        $out[] = 'PRODID:-//Fanavaran Darya CRM//Shift Calendar//FA';
        $out[] = 'CALSCALE:GREGORIAN';
        $out[] = 'METHOD:PUBLISH';
        $out[] = 'X-WR-CALNAME:' . self::esc('شیفت‌های ' . $p->full_name);
        $out[] = 'X-WR-TIMEZONE:Asia/Tehran';
        foreach ($events as $ev) {
            $out[] = 'BEGIN:VEVENT';
            $out[] = 'UID:' . $ev['uid'];
            $out[] = 'DTSTAMP:' . $stamp;
            /* زمان‌ها محلی (TZID تهران) — گوشی ایرانی همان ساعت دیواری را نشان می‌دهد */
            $out[] = 'DTSTART;TZID=Asia/Tehran:' . $ev['start']->format('Ymd\THis');
            $out[] = 'DTEND;TZID=Asia/Tehran:' . $ev['end']->format('Ymd\THis');
            $out[] = 'SUMMARY:' . self::esc($ev['summary']);
            $out[] = 'DESCRIPTION:' . self::esc($ev['desc']);
            $out[] = 'END:VEVENT';
        }
        $out[] = 'END:VCALENDAR';
        return implode("\r\n", $out) . "\r\n";
    }

    /** فرار کاراکترهای خاص iCal (RFC 5545) */
    private static function esc(string $s): string
    {
        return str_replace(['\\', ',', ';', "\n"], ['\\\\', '\\,', '\\;', '\\n'], $s);
    }
}
