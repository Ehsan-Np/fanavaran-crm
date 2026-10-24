<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Personnel;
use App\Services\AlertCenter;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * 📢 (v5.56) ابلاغیه رسمی با تایید خواندن (Read-Confirm)
 *
 * گردش کامل:
 *  ۱) مدیر (personnel.manage) ابلاغیه صادر می‌کند (همه / یک واحد / فهرست انتخابی)
 *  ۲) هر مخاطب اعلان داخلی 🔔 (+ در صورت تیک، پیام ربات) می‌گیرد
 *  ۳) باز کردن ابلاغیه = مهر «رویت» (read_at)؛ دکمه «خواندم و مطلع شدم» = مهر تایید
 *     (confirmed_at + IP) — رسید حقوقی اثبات ابلاغ
 *  ۴) صادرکننده ماتریس زنده «چه کسی تایید کرده/نکرده» را می‌بیند + دکمه یادآوری به نخوانده‌ها
 */
class AnnouncementController extends Controller
{
    /** فهرست: ابلاغیه‌های من (همه کاربران) + مدیریت صدور (personnel.manage) */
    public function index(Request $r)
    {
        $me = auth()->user()?->personnel;
        $canManage = auth()->user()->hasPermission('personnel.manage');

        $mine = collect();
        if ($me) {
            $reads = AnnouncementRead::where('personnel_id', $me->id)->get()->keyBy('announcement_id');
            $mine = Announcement::forPersonnel($me)->orderByDesc('id')->get()
                ->map(function ($a) use ($reads) {
                    $a->my_read = $reads->get($a->id);
                    return $a;
                });
        }

        $all = collect();
        $stats = [];
        if ($canManage) {
            $all = Announcement::withCount(['reads as confirmed_count' => fn ($q) => $q->whereNotNull('confirmed_at')])
                ->orderByDesc('id')->get();
            foreach ($all as $a) $stats[$a->id] = $a->targetPersonnel()->count();
        }

        return view('announcements.index', [
            'mine' => $mine,
            'all' => $all,
            'targetCounts' => $stats,
            'canManage' => $canManage,
            'departments' => \App\Models\Department::orderBy('name')->get(),
            'personnelList' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'code', 'first_name', 'last_name']),
        ]);
    }

    /** صدور ابلاغیه + اعلان به مخاطبان */
    public function store(Request $r)
    {
        $data = $r->validate([
            'title' => 'required|string|max:200',
            'body' => 'required|string|max:20000',
            'audience' => 'required|in:all,department,list',
            'department_id' => 'required_if:audience,department|nullable|integer|exists:departments,id',
            'personnel_ids' => 'required_if:audience,list|nullable|array',
            'personnel_ids.*' => 'integer',
            'deadline_jdate' => ['nullable', new \App\Rules\JalaliDate()],
        ], [], ['title' => 'عنوان', 'body' => 'متن ابلاغیه', 'audience' => 'مخاطبان', 'department_id' => 'واحد سازمانی', 'personnel_ids' => 'پرسنل انتخابی']);

        $ann = Announcement::create([
            'title' => $data['title'],
            'body' => $data['body'],
            'jdate' => Jalalian::now()->format('Y/m/d'),
            'created_by' => auth()->id(),
            'audience' => $data['audience'],
            'department_id' => $data['audience'] === 'department' ? $data['department_id'] : null,
            'personnel_ids' => $data['audience'] === 'list' ? ',' . implode(',', array_map('intval', $data['personnel_ids'])) . ',' : null,
            'require_confirm' => $r->boolean('require_confirm', true),
            'deadline_jdate' => $data['deadline_jdate'] ?? null,
        ]);
        \App\Services\AuditLogger::created($ann);

        /* اعلان داخلی 🔔 به همه مخاطبان + (اختیاری) پیام ربات */
        $targets = $ann->targetPersonnel();
        $sendBot = $r->boolean('send_bot');
        foreach ($targets as $p) {
            AlertCenter::pushToPersonnel($p->id, "📢 ابلاغیه جدید: {$ann->title}",
                $ann->require_confirm ? 'مطالعه و تایید «خواندم» الزامی است.' : 'جهت اطلاع.',
                route('announcements.show', $ann), 'warning', "ann:{$ann->id}");
            if ($sendBot) {
                $channels = \App\Services\PayslipNotifier::activeChannels($p->id);
                if ($channels) {
                    NotificationService::sendQueued($channels,
                        "📢 ابلاغیه رسمی\n{$ann->title}\n{$ann->jdate}\n" . mb_substr(strip_tags($ann->body), 0, 500)
                        . ($ann->require_confirm ? "\n⚠️ ورود به سامانه و زدن «خواندم و مطلع شدم» الزامی است." : ''),
                        NotificationService::recipientFromPersonnel($p), auth()->id());
                }
            }
        }

        return back()->with('ok', "📢 ابلاغیه «{$ann->title}» برای {$targets->count()} پرسنل صادر و اعلان شد" . ($sendBot ? ' (+ پیام ربات)' : '') . '.');
    }

    /** مشاهده — مهر «رویت» خودکار + ماتریس تاییدها برای صادرکننده/مدیر */
    public function show(Announcement $announcement)
    {
        $me = auth()->user()?->personnel;
        $canManage = auth()->user()->hasPermission('personnel.manage');
        $isTarget = $me && $announcement->targets($me);
        abort_unless($isTarget || $canManage, 403, 'این ابلاغیه خطاب به شما نیست.');

        $myRead = null;
        if ($isTarget) {
            $myRead = AnnouncementRead::firstOrCreate(
                ['announcement_id' => $announcement->id, 'personnel_id' => $me->id],
                ['read_at' => now()]
            );
            if (!$myRead->read_at) $myRead->update(['read_at' => now()]);
        }

        $matrix = collect();
        if ($canManage) {
            $reads = $announcement->reads->keyBy('personnel_id');
            $matrix = $announcement->targetPersonnel()->map(function ($p) use ($reads) {
                $rd = $reads->get($p->id);
                return (object) ['p' => $p, 'read' => $rd?->read_at, 'confirmed' => $rd?->confirmed_at, 'ip' => $rd?->confirm_ip];
            });
        }

        return view('announcements.show', [
            'ann' => $announcement,
            'myRead' => $myRead,
            'isTarget' => $isTarget,
            'canManage' => $canManage,
            'matrix' => $matrix,
        ]);
    }

    /** ✍️ تایید صریح «خواندم و مطلع شدم» — رسید با زمان + IP */
    public function confirm(Request $r, Announcement $announcement)
    {
        $me = auth()->user()?->personnel;
        abort_unless($me && $announcement->targets($me), 403, 'این ابلاغیه خطاب به شما نیست.');
        abort_unless($announcement->active, 422, 'این ابلاغیه بایگانی شده است.');

        $read = AnnouncementRead::firstOrCreate(
            ['announcement_id' => $announcement->id, 'personnel_id' => $me->id],
            ['read_at' => now()]
        );
        if (!$read->confirmed_at) {
            $read->update(['confirmed_at' => now(), 'confirm_ip' => (string) $r->ip(), 'read_at' => $read->read_at ?? now()]);
        }
        return back()->with('ok', '✓ تایید «خواندم و مطلع شدم» شما با تاریخ و ساعت ثبت شد.');
    }

    /** 🔔 یادآوری به تاییدنکرده‌ها (فقط صادرکننده/مدیر) */
    public function remind(Announcement $announcement)
    {
        $confirmed = $announcement->reads()->whereNotNull('confirmed_at')->pluck('personnel_id')->all();
        $pending = $announcement->targetPersonnel()->reject(fn ($p) => in_array($p->id, $confirmed));

        foreach ($pending as $p) {
            AlertCenter::pushToPersonnel($p->id, "⏰ یادآوری ابلاغیه: {$announcement->title}",
                'هنوز تایید «خواندم و مطلع شدم» شما ثبت نشده است.',
                route('announcements.show', $announcement), 'danger',
                "ann-remind:{$announcement->id}:" . Jalalian::now()->format('Y/m/d'));
        }
        return back()->with('ok', "⏰ یادآوری برای {$pending->count()} پرسنل تاییدنکرده ارسال شد.");
    }

    /** بایگانی/فعال‌سازی مجدد */
    public function toggle(Announcement $announcement)
    {
        $announcement->update(['active' => !$announcement->active]);
        return back()->with('ok', $announcement->active ? 'ابلاغیه دوباره فعال شد.' : 'ابلاغیه بایگانی شد (از فهرست پرسنل حذف می‌شود؛ رسیدها محفوظ‌اند).');
    }
}
