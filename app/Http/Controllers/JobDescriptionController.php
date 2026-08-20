<?php

namespace App\Http\Controllers;

use App\Models\JobDescription;
use App\Models\JobDescriptionAssignment;
use App\Models\JobDescriptionItem;
use App\Models\JobDescriptionRevision;
use App\Models\Personnel;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * 📋 شرح وظایف پرسنل (منابع انسانی) —
 * تدوین سند وظایف برای هر مسئولیت + بندهای دسته‌بندی‌شده،
 * تخصیص با تیک به یک/چند نفر، ابلاغ با لینک اختصاصی (پیامک/کپی)،
 * بروزرسانی نسخه‌دار با ثبت تاریخ شمسی + ابلاغ مجدد خودکار + تاییدیه رویت هر نفر.
 */
class JobDescriptionController extends Controller
{
    private function isHr(): bool
    {
        $u = auth()->user();
        return $u && ($u->hasPermission('personnel.manage') || $u->hasPermission('personnel.view'));
    }

    /* ================= فهرست ================= */

    public function index(Request $r)
    {
        $q = JobDescription::withCount(['items', 'assignments']);
        if ($r->filled('search')) $q->where('title', 'like', '%' . $r->search . '%');
        if ($r->input('status')) $q->where('status', $r->status);
        else $q->where('status', 'active');

        // اسناد تخصیص‌یافته به من (برای پرسنل عادی: فقط مال خودش را می‌بیند)
        $me = auth()->user()?->personnel_id;
        $myAssignments = $me
            ? JobDescriptionAssignment::with('jobDescription')->where('personnel_id', $me)->get()
            : collect();

        return view('jobdesc.index', [
            'docs'          => $this->isHr() ? $q->orderByDesc('id')->paginate(20)->withQueryString() : null,
            'myAssignments' => $myAssignments,
            'isHr'          => $this->isHr(),
        ]);
    }

    /* ================= ایجاد ================= */

    public function store(Request $r)
    {
        abort_unless($this->isHr(), 403, 'تدوین شرح وظایف مخصوص منابع انسانی است.');
        $data = $r->validate([
            'title'   => 'required|string|max:200',
            'summary' => 'nullable|string|max:2000',
            'items'   => 'required|string',                 // هر خط یک بند («دسته: متن» هم قبول است)
        ], [], ['title' => 'عنوان مسئولیت', 'items' => 'بندهای وظایف']);

        $doc = JobDescription::create([
            'title'      => $data['title'],
            'summary'    => $data['summary'] ?? null,
            'version'    => 1,
            'jdate'      => Jalalian::now()->format('Y/m/d H:i'),
            'status'     => 'active',
            'created_by' => auth()->user()?->personnel_id,
        ]);

        $this->syncItems($doc, $data['items']);

        // نسخه ۱ در تاریخچه
        JobDescriptionRevision::create([
            'job_description_id' => $doc->id,
            'version'            => 1,
            'jdate'              => $doc->jdate,
            'snapshot'           => $doc->fresh()->load('items')->snapshot(),
            'change_note'        => 'تدوین اولیه',
            'changed_by'         => auth()->user()?->personnel_id,
        ]);

        AuditLogger::created($doc);
        return redirect()->route('jobdesc.show', $doc)->with('ok', "سند شرح وظایف «{$doc->title}» (نسخه ۱) تدوین شد — حالا افراد را تخصیص دهید.");
    }

    /** بندها از textarea: هر خط یک بند؛ «دسته: متن» → دسته‌بندی */
    private function syncItems(JobDescription $doc, string $itemsText): void
    {
        $doc->items()->delete();
        $sort = 0;
        foreach (preg_split('/\r\n|\r|\n/', $itemsText) as $line) {
            $line = trim($line);
            if ($line === '') continue;
            $category = null;
            if (preg_match('/^([^:：]{2,40})\s*[:：]\s*(.+)$/u', $line, $m) && mb_strlen($m[1]) <= 40) {
                $category = trim($m[1]);
                $line = trim($m[2]);
            }
            JobDescriptionItem::create(['job_description_id' => $doc->id, 'body' => $line, 'category' => $category, 'sort' => $sort++]);
        }
    }

    /* ================= مشاهده و مدیریت ================= */

    public function show(JobDescription $jobdesc)
    {
        abort_unless($this->isHr(), 403);
        $jobdesc->load(['items', 'assignments.personnel', 'revisions.changer', 'creator']);
        return view('jobdesc.show', [
            'doc'       => $jobdesc,
            'personnel' => Personnel::with('jobTitle')->where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
        ]);
    }

    /**
     * ✏️ بروزرسانی سند: version+1 + ثبت تاریخ بروزرسانی شمسی + snapshot در تاریخچه
     * (وضعیت ابلاغ همه به «نیازمند ابلاغ مجدد» برمی‌گردد چون notified_version < version)
     */
    public function update(Request $r, JobDescription $jobdesc)
    {
        abort_unless($this->isHr(), 403);
        $data = $r->validate([
            'title'       => 'required|string|max:200',
            'summary'     => 'nullable|string|max:2000',
            'items'       => 'required|string',
            'change_note' => 'nullable|string|max:500',
        ], [], ['title' => 'عنوان', 'items' => 'بندها', 'change_note' => 'شرح تغییرات']);

        $now = Jalalian::now()->format('Y/m/d H:i');
        $jobdesc->update([
            'title'         => $data['title'],
            'summary'       => $data['summary'] ?? null,
            'version'       => $jobdesc->version + 1,
            'updated_jdate' => $now,
        ]);
        $this->syncItems($jobdesc, $data['items']);

        JobDescriptionRevision::create([
            'job_description_id' => $jobdesc->id,
            'version'            => $jobdesc->version,
            'jdate'              => $now,
            'snapshot'           => $jobdesc->fresh()->load('items')->snapshot(),
            'change_note'        => $data['change_note'] ?: 'بروزرسانی',
            'changed_by'         => auth()->user()?->personnel_id,
        ]);

        return back()->with('ok', "سند به نسخه {$jobdesc->version} بروزرسانی شد ({$now}) — افراد تخصیص‌یافته «نیازمند ابلاغ مجدد» علامت خوردند؛ دکمه ابلاغ را بزنید.");
    }

    public function destroy(JobDescription $jobdesc)
    {
        abort_unless($this->isHr(), 403);
        $jobdesc->update(['status' => $jobdesc->status === 'active' ? 'archived' : 'active']);
        return back()->with('ok', $jobdesc->status === 'archived' ? 'سند بایگانی شد.' : 'سند فعال شد.');
    }

    /* ================= تخصیص با تیک ================= */

    public function assign(Request $r, JobDescription $jobdesc)
    {
        abort_unless($this->isHr(), 403);
        $data = $r->validate([
            'personnel' => 'required|array|min:1',
            'personnel.*' => 'exists:personnel,id',
        ], [], ['personnel' => 'پرسنل']);

        $current = $jobdesc->assignments()->pluck('personnel_id')->all();
        $selected = array_map('intval', $data['personnel']);

        // افزودن جدیدها
        $added = 0;
        foreach ($selected as $pid) {
            if (!in_array($pid, $current)) {
                JobDescriptionAssignment::create([
                    'job_description_id' => $jobdesc->id,
                    'personnel_id'       => $pid,
                    'ack_token'          => JobDescriptionAssignment::newToken(),
                ]);
                $added++;
            }
        }
        // حذف تیک‌برداشته‌ها
        $removed = $jobdesc->assignments()->whereNotIn('personnel_id', $selected)->delete();

        return back()->with('ok', "تخصیص بروزرسانی شد: {$added} نفر اضافه، {$removed} نفر حذف — برای اطلاع‌رسانی دکمه «ابلاغ» را بزنید.");
    }

    /* ================= ابلاغ (اطلاع‌رسانی با لینک اختصاصی) ================= */

    /** ابلاغ به همه افرادی که آخرین نسخه به آن‌ها ابلاغ نشده (پیامک + ثبت نسخه/زمان) */
    public function notify(JobDescription $jobdesc)
    {
        abort_unless($this->isHr(), 403);
        $pending = $jobdesc->assignments()->with('personnel')->where('notified_version', '<', $jobdesc->version)->get();
        if ($pending->isEmpty()) return back()->with('err', 'همه افراد، آخرین نسخه را ابلاغ‌شده دارند.');

        $sent = 0;
        foreach ($pending as $as) {
            $url = route('jobdesc.public', $as->ack_token);
            $isUpdate = $as->notified_version > 0;
            if ($as->personnel?->mobile) {
                try {
                    NotificationService::send(['kavenegar'],
                        ($isUpdate ? "📋 بروزرسانی شرح وظایف\n" : "📋 ابلاغ شرح وظایف\n") .
                        "همکار گرامی {$as->personnel->full_name}\n" .
                        "سند «{$jobdesc->title}» (نسخه {$jobdesc->version} — " . ($jobdesc->updated_jdate ?: $jobdesc->jdate) . ") " .
                        ($isUpdate ? 'بروزرسانی شد' : 'به شما ابلاغ شد') . ".\nمشاهده و تایید رویت:\n{$url}",
                        NotificationService::recipientFromPersonnel($as->personnel));
                } catch (\Throwable) {
                }
            }
            $as->update(['notified_version' => $jobdesc->version, 'notified_at' => now()]);
            $sent++;
        }
        return back()->with('ok', "نسخه {$jobdesc->version} به {$sent} نفر ابلاغ شد (پیامک لینک اختصاصی + ثبت زمان ابلاغ).");
    }

    /* ================= صفحه عمومی رویت + تاییدیه ================= */

    /** مشاهده سند با لینک اختصاصی — بدون نیاز به ورود */
    public function publicView(string $token)
    {
        $as = JobDescriptionAssignment::with(['jobDescription.items', 'personnel'])->where('ack_token', $token)->firstOrFail();
        return view('jobdesc.public', ['as' => $as, 'doc' => $as->jobDescription]);
    }

    /** تایید رویت توسط خود شخص */
    public function ack(string $token)
    {
        $as = JobDescriptionAssignment::with('jobDescription')->where('ack_token', $token)->firstOrFail();
        $as->update(['acked_version' => $as->jobDescription->version, 'acked_at' => now()]);
        return redirect()->route('jobdesc.public', $token)->with('ok', 'رویت شما ثبت شد — متشکریم.');
    }

    /* ================= چاپ ================= */

    public function printView(JobDescription $jobdesc)
    {
        $jobdesc->load(['items', 'assignments.personnel']);
        return view('jobdesc.print', ['doc' => $jobdesc, 'today' => Jalalian::now()->format('Y/m/d')]);
    }
}
