<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use App\Services\HolidayService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;
use PhpOffice\PhpSpreadsheet\IOFactory;

class HolidayController extends Controller
{
    public function index(Request $r)
    {
        $now = Jalalian::now();
        $year = (int)$r->input('year', $now->getYear());
        $month = (int)$r->input('month', $now->getMonth());

        $start = (new Jalalian($year, $month, 1))->toCarbon();
        $days = (new Jalalian($year, $month, 1))->getMonthDays();
        $end = (new Jalalian($year, $month, $days))->toCarbon();

        // جمعه‌های ماه: تعطیل هفتگی قانونی (ماده ۶۲) — در لیست کنار تعطیلات رسمی
        $holidays = Holiday::whereBetween('date', [$start, $end])->orderBy('date')->get();
        $rows = collect();
        for ($d = 1; $d <= $days; $d++) {
            $c = (new Jalalian($year, $month, $d))->toCarbon();
            $h = $holidays->first(fn ($x) => $x->date->isSameDay($c));
            $isFriday = $c->dayOfWeek === \Carbon\Carbon::FRIDAY;
            if ($h) {
                $h->is_friday = $isFriday;
                $rows->push($h);
            } elseif ($isFriday) {
                $v = new Holiday(['date' => $c, 'jdate' => sprintf('%d/%02d/%02d', $year, $month, $d),
                    'title' => 'جمعه — تعطیل هفتگی (ماده ۶۲ قانون کار)', 'source' => 'friday']);
                $v->is_friday = true;
                $v->virtual = true; // رکورد دیتابیس نیست
                $rows->push($v);
            }
        }

        return view('holidays.index', [
            'holidays' => $rows,
            'year' => $year, 'month' => $month, 'daysInMonth' => $days,
        ]);
    }

    public function fetchTimeIr(Request $r)
    {
        $year = (int)$r->input('year'); $month = (int)$r->input('month');
        $res = HolidayService::fetchFromTimeIr($year, $month);
        $msg = "{$res['saved']} روز تعطیل از time.ir دریافت و ذخیره شد.";
        if ($res['errors']) $msg .= ' (' . implode(' | ', $res['errors']) . ')';
        return back()->with($res['saved'] > 0 ? 'ok' : 'err', $msg);
    }

    /**
     * دریافت دقیق تعطیلات رسمی سال از منابع معتبر (نسخه ۵.۵):
     * pnldev.com → گیت‌هاب mndco/iranian-holidays (مبتنی بر تقویم رسمی
     * دانشگاه تهران calendar.ut.ac.ir) → بانک محلی همراه سامانه → جدول رسمی داخلی
     */
    public function fetchSources(Request $r)
    {
        $year = (int) $r->input('year', Jalalian::now()->getYear());
        $res = \App\Services\IranHolidayService::fetchFromSources($year);
        $srcLabel = [
            'pnldev'      => 'وب‌سرویس pnldev.com',
            'mndco'       => 'بانک گیت‌هاب mndco (تقویم رسمی دانشگاه تهران)',
            'mndco-local' => 'بانک محلی همراه سامانه (منبع: تقویم رسمی دانشگاه تهران)',
            'official'    => 'جدول رسمی مصوب داخلی سامانه',
            'generated'   => 'محاسبه تقویمی (قمری حسابی — نیازمند بازبینی دستی)',
        ][$res['source']] ?? $res['source'];
        $msg = "تعطیلات سال {$year}: {$res['saved']} روز از «{$srcLabel}» دریافت و ذخیره شد.";
        if ($res['errors']) $msg .= ' — منابع ناموفق: ' . implode(' | ', $res['errors']);
        return back()->with($res['saved'] > 0 ? 'ok' : 'err', $msg);
    }

    public function store(Request $r)
    {
        $r->validate(['jdate' => 'required', 'title' => 'required|string|max:200']);
        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($r->jdate));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) {
            return back()->withErrors(['jdate' => 'تاریخ شمسی نامعتبر است.']);
        }
        $jal = new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]);
        Holiday::updateOrCreate(
            ['date' => $jal->toCarbon()->toDateString()],
            ['jdate' => $jal->format('Y/m/d'), 'title' => $r->title, 'source' => 'manual']
        );
        return back()->with('ok', 'روز تعطیل ثبت شد.');
    }

    public function import(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx,xls,csv']);
        $rows = IOFactory::load($r->file('file')->getRealPath())->getActiveSheet()->toArray(null, true, true, false);
        array_shift($rows); // header
        $res = HolidayService::importFromRows($rows);
        return back()->with('ok', "{$res['saved']} روز تعطیل ایمپورت شد.")->with('import_errors', $res['errors']);
    }

    /** ویرایش تعطیلی ثبت‌شده (عنوان و تاریخ) */
    public function update(Request $r, Holiday $holiday)
    {
        $r->validate(['jdate' => 'required', 'title' => 'required|string|max:200']);
        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($r->jdate));
        if (!preg_match('#^(\\d{4})/(\\d{1,2})/(\\d{1,2})$#', $j, $m)) {
            return back()->withErrors(['jdate' => 'تاریخ شمسی نامعتبر است.']);
        }
        $jal = new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]);
        $original = $holiday->getOriginal();
        $holiday->update([
            'date' => $jal->toCarbon()->toDateString(),
            'jdate' => $jal->format('Y/m/d'),
            'title' => $r->title,
            'source' => 'manual-edited',
        ]);
        \App\Services\AuditLogger::updated($holiday, $original);
        return back()->with('ok', 'تعطیلی ویرایش شد — تغییر در تاریخچه ثبت گردید.');
    }

    public function destroy(Holiday $holiday)
    {
        $holiday->delete();
        return back()->with('ok', 'حذف شد.');
    }

    /** بازسازی تعطیلات سال از «تقویم رسمی مصوب» (جدول دقیق داخل سامانه) —
     * جایگزین ردیف‌های محاسباتی/دریافتی؛ ثبت‌های دستی کاربر دست‌نخورده می‌مانند. */
    public function rebuildOfficial(Request $r)
    {
        $year = (int) $r->input('year', \Morilog\Jalali\Jalalian::now()->getYear());
        $n = \App\Services\IranHolidayService::seedOfficialYear($year);
        if ($n === 0) {
            return back()->with('err', "برای سال {$year} جدول تقویم رسمی دقیق در سامانه موجود نیست — از دریافت time.ir یا ثبت دستی استفاده کنید. (جدول رسمی فعلاً برای: " . implode('، ', array_keys(\App\Services\IranHolidayService::OFFICIAL)) . ")");
        }
        return back()->with('ok', "تعطیلات رسمی سال {$year} از تقویم مصوب کشور بازسازی شد — {$n} روز تعطیل دقیق ثبت گردید (ردیف‌های نادرست قبلی حذف شدند).");
    }
}
