<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Holiday;
use App\Models\Payslip;
use App\Models\Personnel;
use Morilog\Jalali\Jalalian;

class DashboardController extends Controller
{
    /** ویجت‌های قابل شخصی‌سازی داشبورد (کلید => برچسب) */
    public const WIDGETS = [
        'legal'      => '⚖ هشدارهای انطباق قانونی',
        'chat'       => '💬 گفتگوی آنلاین',
        'todos'      => '📝 کارهای روزانه و تسک‌ها',
        'stats'      => '📊 آمار پرسنلی و حضور',
        'attendance' => '🕐 وضعیت حضور امروز',
        'recent'     => '👥 آخرین پرسنل ثبت‌شده',
    ];

    /** ترجیحات ویجت کاربر جاری (پیش‌فرض: همه فعال) */
    public static function prefs(): array
    {
        $saved = json_decode((string) (auth()->user()->dashboard_prefs ?? ''), true) ?: [];
        $prefs = [];
        foreach (self::WIDGETS as $key => $label) {
            $prefs[$key] = array_key_exists($key, $saved) ? (bool) $saved[$key] : true;
        }
        return $prefs;
    }

    /** ذخیره ترجیحات ویجت داشبورد */
    public function savePrefs(\Illuminate\Http\Request $r)
    {
        $prefs = [];
        foreach (self::WIDGETS as $key => $label) {
            $prefs[$key] = (bool) $r->boolean("w_$key");
        }
        auth()->user()->update(['dashboard_prefs' => json_encode($prefs)]);
        return back()->with('ok', 'چیدمان داشبورد شما ذخیره شد.');
    }

    /** ⚡ (v5.55) TTL کش آمار داشبوردها (ثانیه) — کلید dash_cache_minutes، ۰ = بدون کش */
    public static function cacheSeconds(): int
    {
        try {
            return max(0, (int) SettingsController::adv('dash_cache_minutes')) * 60;
        } catch (\Throwable) {
            return 300; // پیش از نصب — پیش‌فرض ۵ دقیقه
        }
    }

    /** remember شرطی: با TTL صفر مستقیم محاسبه می‌کند (بدون کش) */
    public static function cached(string $key, \Closure $fn)
    {
        $ttl = self::cacheSeconds();
        if ($ttl <= 0) return $fn();
        try {
            return \Cache::remember($key, $ttl, $fn);
        } catch (\Throwable) {
            return $fn(); // خطای درایور کش هرگز داشبورد را نمی‌شکند
        }
    }

    public function index()
    {
        $now = Jalalian::now();
        $today = now()->toDateString();

        $todayRecords = AttendanceRecord::with('personnel')->whereDate('date', $today)->get();

        $start = (new Jalalian($now->getYear(), $now->getMonth(), 1))->toCarbon();

        /* ═══ ویجت گفتگوی آنلاین: گروه‌های من + پیام‌های خوانده‌نشده + آخرین پیام‌ها ═══ */
        $me = auth()->user()?->personnel_id;
        $chatRooms = collect();
        $recentMessages = collect();
        if ($me) {
            $chatRooms = \App\Models\ChatRoom::whereHas('members', fn ($q) => $q->where('personnel_id', $me))
                ->with(['members'])
                ->get()
                ->map(function ($room) use ($me) {
                    $member = $room->members->firstWhere('personnel_id', $me);
                    $lastRead = $member?->last_read_at;
                    $unread = \App\Models\ChatMessage::where('room_id', $room->id)
                        ->where('sender_id', '!=', $me)->where('is_deleted', false)
                        ->when($lastRead, fn ($q) => $q->where('created_at', '>', $lastRead))
                        ->count();
                    $last = \App\Models\ChatMessage::where('room_id', $room->id)
                        ->where('is_deleted', false)->latest()->with('sender')->first();
                    $room->unread_count = $unread;
                    $room->last_message = $last;
                    return $room;
                })
                ->sortByDesc(fn ($r) => $r->last_message?->created_at ?? $r->created_at)
                ->values();

            $recentMessages = \App\Models\ChatMessage::whereIn('room_id', $chatRooms->pluck('id'))
                ->where('is_deleted', false)->where('sender_id', '!=', $me)
                ->with(['sender', 'room'])->latest()->take(5)->get();
        }

        /* ═══ ویجت کارهای روزانه: تسک‌های امروز/عقب‌افتاده/پیش‌رو + چک‌لیست ═══ */
        $todos = collect();
        $todoStats = ['today' => 0, 'overdue' => 0, 'upcoming' => 0, 'done_today' => 0];
        if ($me) {
            $all = \App\Models\Todo::where('personnel_id', $me)->with('items')->get();
            $todayJ = $now->format('Y/m/d');
            $todos = $all->where('is_done', false)
                ->sortBy([['due_date', 'asc'], ['priority', 'desc']])
                ->take(8)->values();
            $todoStats = [
                'today' => $all->where('is_done', false)->where('due_jdate', $todayJ)->count(),
                'overdue' => $all->where('is_done', false)->filter(fn ($t) => $t->due_date && $t->due_date->isPast() && !$t->due_date->isToday())->count(),
                'upcoming' => $all->where('is_done', false)->filter(fn ($t) => $t->due_date && $t->due_date->isFuture())->count(),
                'done_today' => $all->where('is_done', true)->filter(fn ($t) => $t->done_at && $t->done_at->isToday())->count(),
            ];
        }

        // تسک‌های سازمانی محول‌شده به من (جدا از کارهای شخصی)
        $myTasks = $me
            ? \App\Models\Task::where('assigned_to', $me)->whereNotIn('status', ['done', 'cancelled'])
                ->latest()->take(5)->get()
            : collect();

        return view('dashboard', [
            'widgetPrefs' => self::prefs(),
            'widgetList' => self::WIDGETS,
            'now' => $now,
            'chatRooms' => $chatRooms,
            'recentMessages' => $recentMessages,
            'todos' => $todos,
            'todoStats' => $todoStats,
            'myTasks' => $myTasks,
            /* ⚡ (v5.55) آمار سنگین ماهانه با کش کوتاه (dash_cache_minutes) — آمار «امروز»
             * از $todayRecords همین درخواست است و همیشه تازه می‌ماند */
            'stats' => array_merge(
                self::cached('dash:stats:' . $now->format('Y-m'), fn () => [
                    'personnel_total' => Personnel::where('status', 'active')->count(),
                    'departments' => Department::count(),
                    'month_worked_hours' => round(AttendanceRecord::where('date', '>=', $start)->sum('worked_minutes') / 60),
                    'month_overtime_hours' => round(AttendanceRecord::where('date', '>=', $start)->sum('overtime_minutes') / 60),
                    'payslips_this_month' => Payslip::where('year', $now->getYear())->where('month', $now->getMonth())->count(),
                    'holidays_this_month' => Holiday::whereBetween('date', [$start, (clone $start)->addDays(30)])->count(),
                ]),
                [
                    'present_today' => $todayRecords->where('day_type', 'work')->count(),
                    'absent_today' => $todayRecords->where('day_type', 'absence')->count(),
                    'on_leave_today' => $todayRecords->whereIn('day_type', ['daily_leave', 'hourly_leave'])->count(),
                ]
            ),
            'todayRecords' => $todayRecords->take(10),
            'recentPersonnel' => Personnel::latest()->take(5)->get(),
            /* ═══ هشدارهای انطباق قانونی (فقط برای نقش‌های دارای مجوز پرسنلی) — ⚡ کش‌شده ═══ */
            'legalAlerts' => auth()->user()?->hasPermission('personnel.view')
                ? self::cached('dash:legal', fn () => self::legalAlerts())
                : [],
        ]);
    }

    /* ═══════════ هشدارهای انطباق قانونی داشبورد ═══════════
     * ۱) پرسنل فعال بدون شماره بیمه (ماده ۱۴۸ ق.کار — بیمه از روز اول الزامی؛ جرم م۱۸۳)
     * ۲) کارگر نوجوان ۱۵-۱۸ سال (مواد ۸۰-۸۴ — ممنوعیت اضافه‌کار/شب‌کاری + معاینه سالانه)
     * ۳) روزهای اضافه‌کار بیش از ۴ ساعت ماه جاری (تبصره م۵۹)
     * ۴) پرسنل با مزد پایه کمتر از حداقل قانونی سال (م۴۱ — در فیش خودکار تصحیح می‌شود
     *    ولی پرونده باید اصلاح شود) */
    private static function legalAlerts(): array
    {
        $alerts = [];
        try {
            $now = \Morilog\Jalali\Jalalian::now();

            $noInsurance = Personnel::where('status', 'active')
                ->where(fn ($q) => $q->whereNull('insurance_number')->orWhere('insurance_number', ''))
                ->orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'code', 'first_name', 'last_name']);
            if ($noInsurance->count()) {
                $alerts[] = ['icon' => '🛡', 'level' => 'red',
                    'title' => $noInsurance->count() . ' پرسنل فعال بدون شماره بیمه',
                    'law' => 'ماده ۱۴۸ ق.کار — بیمه از روز اول اشتغال الزامی است (ضمانت اجرای ماده ۱۸۳)',
                    'detail' => $noInsurance->take(5)->map(fn ($p) => $p->code . '-' . $p->first_name . ' ' . $p->last_name)->implode('، ')
                        . ($noInsurance->count() > 5 ? ' و...' : ''),
                    'link' => route('personnel.index')];
            }

            $teen = Personnel::where('status', 'active')->whereNotNull('birth_date')->get()
                ->filter(function ($p) {
                    $age = \Carbon\Carbon::parse($p->birth_date)->diffInYears(now());
                    return $age >= 15 && $age < 18;
                });
            if ($teen->count()) {
                $alerts[] = ['icon' => '🧒', 'level' => 'red',
                    'title' => $teen->count() . ' کارگر نوجوان (۱۵ تا ۱۸ سال)',
                    'law' => 'مواد ۸۰ تا ۸۴ ق.کار — ممنوعیت اضافه‌کار، شب‌کاری و کار سخت + معاینه پزشکی سالانه + ساعت کار روزانه نیم‌ساعت کمتر',
                    'detail' => $teen->map(fn ($p) => $p->code . '-' . $p->full_name)->implode('، '),
                    'link' => route('personnel.index')];
            }

            $monthStart = (new \Morilog\Jalali\Jalalian($now->getYear(), $now->getMonth(), 1))->toCarbon()->startOfDay();
            $over4 = AttendanceRecord::where('date', '>=', $monthStart)->where('ot_over4_flag', true)->count();
            if ($over4 > 0) {
                $alerts[] = ['icon' => '🚩', 'level' => 'amber',
                    'title' => $over4 . ' روز-نفر اضافه‌کار بیش از ۴ ساعت در ماه جاری',
                    'law' => 'تبصره ماده ۵۹ ق.کار — اضافه‌کار بیش از ۴ ساعت/روز فقط در موارد استثنایی با توافق طرفین',
                    'detail' => 'مستند توافق کتبی را بایگانی کنید — جزئیات در حضورغیاب و فیش هر پرسنل.',
                    'link' => route('attendance.index')];
            }

            $minWage = (float) (\App\Models\PayrollSetting::where('year', $now->getYear())->value('min_daily_wage') ?: 0);
            if ($minWage > 0) {
                $below = Personnel::where('status', 'active')->where('base_daily_wage', '>', 0)
                    ->where('base_daily_wage', '<', $minWage)->get(['id', 'code', 'first_name', 'last_name', 'base_daily_wage']);
                if ($below->count()) {
                    $alerts[] = ['icon' => '⚖', 'level' => 'amber',
                        'title' => $below->count() . ' پرسنل با مزد پایه کمتر از حداقل قانونی ' . $now->getYear(),
                        'law' => 'ماده ۴۱ ق.کار — توافق بر مزد کمتر از حداقل باطل است (فیش خودکار با حداقل محاسبه می‌شود؛ پرونده را اصلاح کنید)',
                        'detail' => $below->take(5)->map(fn ($p) => $p->code . '-' . $p->first_name . ' ' . $p->last_name)->implode('، ')
                            . ($below->count() > 5 ? ' و...' : ''),
                        'link' => route('personnel.index')];
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('legal alerts failed: ' . $e->getMessage());
        }
        return $alerts;
    }
}
