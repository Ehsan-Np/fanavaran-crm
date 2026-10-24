<?php

namespace App\Http\Controllers;

use App\Models\InternalLetter;
use App\Models\InternalLetterRecipient;
use App\Models\LetterAttachment;
use App\Models\LetterTemplate;
use App\Models\Personnel;
use App\Services\AuditLogger;
use App\Services\ManagementNotifier;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * کارتابل نامه‌نگاری سازمانی داخلی —
 * پیش‌نویس + ارسال، چند گیرنده/رونوشت (فردی یا گروهی بر اساس واحد/سِمت)،
 * چند پیوست، قالب‌های آماده، ارجاع گروهی با مهلت اقدام و پیگیری «اقدام شد»،
 * جستجو/فیلتر کارتابل، اعلان به گیرندگان، شماره اندیکاتور، رهگیری خوانده‌شدن و بایگانی.
 */
class InternalLetterController extends Controller
{
    /** پرسنل جاری (از حساب کاربری) */
    private function me(): ?Personnel
    {
        return optional(auth()->user())->personnel;
    }

    private function isManager(): bool
    {
        $u = auth()->user();
        return $u && ($u->hasPermission('letters.manage') || $u->hasPermission('personnel.manage'));
    }

    /* ================= کارتابل ================= */

    public function index(Request $r)
    {
        $me = $this->me();
        abort_unless($me, 403, 'حساب کاربری شما به پرونده پرسنلی متصل نیست.');

        $box = $r->query('box', 'inbox'); // inbox | sent | drafts | archive | all

        /* ── فیلترهای جستجو (روی همه صندوق‌ها اعمال می‌شوند) ── */
        $search   = trim((string) $r->query('search', ''));
        $fCat     = $r->query('category');
        $fPri     = $r->query('priority');
        $fFrom    = trim((string) $r->query('from_date', '')); // شمسی Y/m/d
        $fTo      = trim((string) $r->query('to_date', ''));
        $fSender  = $r->query('sender_id');

        $letterFilter = function ($q) use ($search, $fCat, $fPri, $fFrom, $fTo, $fSender) {
            if ($search !== '') {
                $q->where(fn ($w) => $w->where('subject', 'like', "%$search%")
                    ->orWhere('body', 'like', "%$search%")
                    ->orWhere('indicator_no', 'like', "%$search%"));
            }
            if ($fCat)    $q->where('category', $fCat);
            if ($fPri)    $q->where('priority', $fPri);
            if ($fSender) $q->where('from_personnel_id', $fSender);
            if ($fFrom !== '') $q->where('jdate', '>=', $fFrom);
            if ($fTo !== '')   $q->where('jdate', '<=', $fTo . ' 23:59');
        };

        $inboxQ = InternalLetterRecipient::with(['letter.sender', 'letter.toRecipients.personnel', 'referrer'])
            ->where('personnel_id', $me->id)
            ->whereHas('letter', fn ($q) => $letterFilter($q->where('is_draft', false)));

        if ($box === 'archive') {
            $rows = $inboxQ->whereNotNull('archived_at')->latest()->paginate(25)->withQueryString();
        } elseif ($box === 'inbox') {
            $rows = $inboxQ->whereNull('archived_at')->latest()->paginate(25)->withQueryString();
        } elseif ($box === 'drafts') {
            $rows = InternalLetter::with(['toRecipients.personnel'])
                ->where('from_personnel_id', $me->id)->where('is_draft', true)->whereNull('parent_id')
                ->tap($letterFilter)->latest()->paginate(25)->withQueryString();
        } elseif ($box === 'all' && $this->isManager()) {
            $rows = InternalLetter::with(['sender', 'toRecipients.personnel'])
                ->whereNull('parent_id')->where('is_draft', false)
                ->tap($letterFilter)->latest()->paginate(25)->withQueryString();
        } else { // sent
            $box = 'sent';
            $rows = InternalLetter::with(['toRecipients.personnel'])
                ->where('from_personnel_id', $me->id)->whereNull('parent_id')->where('is_draft', false)
                ->tap($letterFilter)->latest()->paginate(25)->withQueryString();
        }

        $unread = InternalLetterRecipient::where('personnel_id', $me->id)->whereNull('read_at')->whereNull('archived_at')
            ->whereHas('letter', fn ($q) => $q->where('is_draft', false))->count();
        $draftCount = InternalLetter::where('from_personnel_id', $me->id)->where('is_draft', true)->whereNull('parent_id')->count();

        /* ارجاع‌های دارای مهلت که به من سپرده شده و اقدام نشده */
        $myActions = InternalLetterRecipient::with('letter')
            ->where('personnel_id', $me->id)->where('kind', 'ref')
            ->where('action_status', 'pending')
            ->whereHas('letter', fn ($q) => $q->where('status', 'open'))
            ->orderBy('due_jdate')->get();

        $personnel = Personnel::with(['department', 'jobTitle'])->where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get();

        return view('correspondence.index', [
            'box'        => $box,
            'rows'       => $rows,
            'unread'     => $unread,
            'draftCount' => $draftCount,
            'myActions'  => $myActions,
            'me'         => $me,
            'isManager'  => $this->isManager(),
            'personnel'  => $personnel,
            'departments'=> $personnel->pluck('department.name', 'department.id')->filter()->unique(),
            'jobTitles'  => $personnel->pluck('jobTitle.name', 'jobTitle.id')->filter()->unique(),
            'templates'  => LetterTemplate::activeFor('internal'),
            'nextNo'     => InternalLetter::nextIndicator(),
        ]);
    }

    /* ================= ثبت نامه جدید (ارسال یا پیش‌نویس) ================= */

    public function store(Request $r)
    {
        $me = $this->me();
        abort_unless($me, 403, 'حساب کاربری شما به پرونده پرسنلی متصل نیست.');

        $asDraft = $r->input('save_mode') === 'draft';

        $data = $r->validate([
            'subject'       => 'required|string|max:250',
            'body'          => 'required|string|max:20000',
            'category'      => 'required|in:request,report,coordination,other',
            'priority'      => 'required|in:normal,urgent,instant',
            'to'            => 'nullable|array',
            'to.*'          => 'exists:personnel,id',
            'cc'            => 'nullable|array',
            'cc.*'          => 'exists:personnel,id',
            'to_dept'       => 'nullable|integer',   // گیرنده گروهی: همه پرسنل یک واحد
            'to_jobtitle'   => 'nullable|integer',   // گیرنده گروهی: همه دارندگان یک سِمت
            'attachments'   => 'nullable|array|max:5',
            'attachments.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,xlsx,docx,zip',
        ], [], ['subject' => 'موضوع', 'body' => 'متن نامه', 'to' => 'گیرنده', 'attachments' => 'پیوست‌ها']);

        $letter = InternalLetter::create([
            'indicator_no'      => InternalLetter::nextIndicator(),
            'subject'           => $data['subject'],
            'body'              => $data['body'],
            'category'          => $data['category'],
            'priority'          => $data['priority'],
            'from_personnel_id' => $me->id,
            'is_draft'          => $asDraft,
            'jdate'             => Jalalian::now()->format('Y/m/d H:i'),
        ]);

        $this->syncRecipients($letter, $r, $me);

        // ارسال بدون هیچ گیرنده (فردی یا گروهی) ممنوع — پیش‌نویس آزاد است
        if (!$asDraft && !$letter->recipients()->where('kind', 'to')->exists()) {
            $letter->recipients()->delete();
            $letter->delete();
            return back()->withInput()->withErrors(['to' => 'حداقل یک گیرنده (فردی یا گروهی) انتخاب کنید.']);
        }

        if ($r->hasFile('attachments')) {
            LetterAttachment::storeMany('internal', $letter->id, $r->file('attachments'));
        }

        AuditLogger::created($letter);

        if ($asDraft) {
            return redirect()->route('correspondence.index', ['box' => 'drafts'])
                ->with('ok', "پیش‌نویس با شماره {$letter->indicator_no} ذخیره شد — هر زمان خواستید ویرایش و ارسال کنید.");
        }

        $this->notifyRecipients($letter, $me);

        return redirect()->route('correspondence.show', $letter)->with('ok', "نامه با شماره اندیکاتور {$letter->indicator_no} ثبت و ارسال شد.");
    }

    /** ساخت لیست گیرندگان از انتخاب فردی + گروهی (واحد/سِمت) */
    private function syncRecipients(InternalLetter $letter, Request $r, Personnel $me): void
    {
        $to = collect($r->input('to', []));

        // گیرنده گروهی: همه پرسنل فعال واحد انتخابی
        if ($r->filled('to_dept')) {
            $to = $to->merge(Personnel::where('status', 'active')->where('department_id', $r->to_dept)->pluck('id'));
        }
        // گیرنده گروهی: همه دارندگان سِمت انتخابی
        if ($r->filled('to_jobtitle')) {
            $to = $to->merge(Personnel::where('status', 'active')->where('job_title_id', $r->to_jobtitle)->pluck('id'));
        }

        $to = $to->map(fn ($id) => (int) $id)->unique()->reject(fn ($id) => $id === $me->id);
        $cc = collect($r->input('cc', []))->map(fn ($id) => (int) $id)->unique()->diff($to)->reject(fn ($id) => $id === $me->id);

        // جایگزینی کامل (برای ویرایش پیش‌نویس idempotent است)
        $letter->recipients()->whereIn('kind', ['to', 'cc'])->delete();
        foreach ($to as $pid) {
            InternalLetterRecipient::create(['letter_id' => $letter->id, 'personnel_id' => $pid, 'kind' => 'to']);
        }
        foreach ($cc as $pid) {
            InternalLetterRecipient::create(['letter_id' => $letter->id, 'personnel_id' => $pid, 'kind' => 'cc']);
        }
    }

    /** اعلان به همه گیرندگان (درون‌سامانه‌ای از طریق کارتابل + پیامک برای فوری/آنی) */
    private function notifyRecipients(InternalLetter $letter, Personnel $me): void
    {
        // نامه فوری/آنی: اطلاع به مدیران + پیامک به گیرندگان
        if ($letter->priority !== 'normal') {
            ManagementNotifier::notify('نامه داخلی ' . $letter->priorityLabel(),
                "نامه {$letter->indicator_no} — «{$letter->subject}» از {$me->full_name}");
        }

        // اعلان به هر گیرنده: نامه عادی هم پیامک اطلاع‌رسانی می‌گیرد (درگاه فعال باشد ارسال، نباشد صرفاً لاگ)
        foreach ($letter->recipients()->with('personnel')->get() as $rc) {
            if (!$rc->personnel || !$rc->personnel->mobile) continue;
            try {
                NotificationService::send(['kavenegar'],
                    "📩 نامه داخلی جدید {$letter->indicator_no}\nاز: {$me->full_name}\nموضوع: {$letter->subject}\nفوریت: {$letter->priorityLabel()}\nبرای مشاهده وارد کارتابل CRM شوید.",
                    NotificationService::recipientFromPersonnel($rc->personnel));
            } catch (\Throwable) {
                // شکست اعلان نباید ثبت نامه را مختل کند
            }
        }
    }

    /* ================= ویرایش و ارسال پیش‌نویس ================= */

    public function update(Request $r, InternalLetter $letter)
    {
        $me = $this->me();
        abort_unless($me && $letter->from_personnel_id === $me->id && $letter->is_draft, 403, 'فقط پیش‌نویس‌های خودتان قابل ویرایش هستند.');

        $send = $r->input('save_mode') === 'send';

        $data = $r->validate([
            'subject'       => 'required|string|max:250',
            'body'          => 'required|string|max:20000',
            'category'      => 'required|in:request,report,coordination,other',
            'priority'      => 'required|in:normal,urgent,instant',
            'to'            => 'nullable|array',
            'to.*'          => 'exists:personnel,id',
            'cc'            => 'nullable|array',
            'cc.*'          => 'exists:personnel,id',
            'to_dept'       => 'nullable|integer',
            'to_jobtitle'   => 'nullable|integer',
            'attachments'   => 'nullable|array|max:5',
            'attachments.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,xlsx,docx,zip',
        ], [], ['subject' => 'موضوع', 'body' => 'متن نامه', 'to' => 'گیرنده']);

        $this->syncRecipients($letter, $r, $me);

        // برای «ارسال» باید حداقل یک گیرنده ثبت شده باشد
        if ($send && !$letter->recipients()->where('kind', 'to')->exists()) {
            return back()->withInput()->withErrors(['to' => 'برای ارسال، حداقل یک گیرنده (فردی یا گروهی) انتخاب کنید.']);
        }

        $letter->update([
            'subject'  => $data['subject'],
            'body'     => $data['body'],
            'category' => $data['category'],
            'priority' => $data['priority'],
            'is_draft' => !$send,
            'jdate'    => $send ? Jalalian::now()->format('Y/m/d H:i') : $letter->jdate,
        ]);

        if ($r->hasFile('attachments')) {
            LetterAttachment::storeMany('internal', $letter->id, $r->file('attachments'));
        }

        if ($send) {
            $this->notifyRecipients($letter, $me);
            return redirect()->route('correspondence.show', $letter)->with('ok', "نامه {$letter->indicator_no} ارسال شد.");
        }
        return back()->with('ok', 'پیش‌نویس به‌روزرسانی شد.');
    }

    /** حذف پیش‌نویس (فقط توسط نویسنده) */
    public function destroyDraft(InternalLetter $letter)
    {
        $me = $this->me();
        abort_unless($me && $letter->from_personnel_id === $me->id && $letter->is_draft, 403);
        $letter->recipients()->delete();
        LetterAttachment::where('letter_type', 'internal')->where('letter_id', $letter->id)->delete();
        $letter->delete();
        return redirect()->route('correspondence.index', ['box' => 'drafts'])->with('ok', 'پیش‌نویس حذف شد.');
    }

    /** فرم ویرایش پیش‌نویس */
    public function editDraft(InternalLetter $letter)
    {
        $me = $this->me();
        abort_unless($me && $letter->from_personnel_id === $me->id && $letter->is_draft, 403);
        $letter->load('recipients');
        $personnel = Personnel::with(['department', 'jobTitle'])->where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get();
        return view('correspondence.draft-edit', [
            'letter'      => $letter,
            'me'          => $me,
            'personnel'   => $personnel,
            'departments' => $personnel->pluck('department.name', 'department.id')->filter()->unique(),
            'jobTitles'   => $personnel->pluck('jobTitle.name', 'jobTitle.id')->filter()->unique(),
            'templates'   => LetterTemplate::activeFor('internal'),
            'attachments' => LetterAttachment::of('internal', $letter->id),
        ]);
    }

    /* ================= مشاهده نامه ================= */

    public function show(InternalLetter $letter)
    {
        $me = $this->me();
        abort_unless($me, 403);

        $root = ($letter->parent_id ? $letter->parent : null) ?? $letter; // (v5.51) والد حذف‌شده → خود نامه ریشه می‌شود (رفع 500 مرجع یتیم)

        // پیش‌نویس: فقط نویسنده — هدایت به فرم ویرایش
        if ($root->is_draft) {
            abort_unless($root->from_personnel_id === $me->id, 403, 'این پیش‌نویس متعلق به شما نیست.');
            return redirect()->route('correspondence.draft.edit', $root);
        }

        $root->load(['sender', 'recipients.personnel', 'recipients.referrer', 'replies.sender', 'replies.recipients.personnel']);

        // دسترسی: فرستنده، هر گیرنده در زنجیره، یا مدیر
        $involved = collect([$root->from_personnel_id])
            ->merge($root->recipients->pluck('personnel_id'))
            ->merge($root->replies->pluck('from_personnel_id'))
            ->merge($root->replies->flatMap(fn ($rep) => $rep->recipients->pluck('personnel_id')));
        abort_unless($involved->contains($me->id) || $this->isManager(), 403, 'این نامه به شما مربوط نیست.');

        // ثبت خوانده‌شدن
        InternalLetterRecipient::whereIn('letter_id', collect([$root->id])->merge($root->replies->pluck('id')))
            ->where('personnel_id', $me->id)->whereNull('read_at')->update(['read_at' => now()]);

        // رهگیری دقیق بازدید: چه کسی، چند بار، اولین/آخرین بازدید (تاریخ + ساعت)
        \App\Models\LetterView::record($root, $me->id);

        $attachments = LetterAttachment::of('internal', $root->id);
        $replyAttachments = LetterAttachment::whereIn('letter_id', $root->replies->pluck('id'))
            ->where('letter_type', 'internal')->get()->groupBy('letter_id');

        return view('correspondence.show', [
            'letter'           => $root,
            'me'               => $me,
            'isManager'        => $this->isManager(),
            'personnel'        => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'views'            => \App\Models\LetterView::of($root),
            'signs'            => \App\Models\InternalLetterSignature::with('personnel')->where('letter_id', $root->id)->orderBy('signed_at')->get(),
            'attachments'      => $attachments,
            'replyAttachments' => $replyAttachments,
        ]);
    }

    /* ================= پاسخ ================= */

    public function reply(Request $r, InternalLetter $letter)
    {
        $me = $this->me();
        abort_unless($me, 403);
        $root = ($letter->parent_id ? $letter->parent : null) ?? $letter; // (v5.51) والد حذف‌شده → خود نامه ریشه می‌شود (رفع 500 مرجع یتیم)
        abort_if($root->status === 'closed', 422, 'این نامه مختومه شده است.');

        $data = $r->validate([
            'body'          => 'required|string|max:20000',
            'attachments'   => 'nullable|array|max:5',
            'attachments.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,xlsx,docx,zip',
        ], [], ['body' => 'متن پاسخ']);

        $reply = InternalLetter::create([
            'indicator_no'      => InternalLetter::nextIndicator(),
            'subject'           => 'پاسخ: ' . $root->subject,
            'body'              => $data['body'],
            'category'          => $root->category,
            'priority'          => $root->priority,
            'from_personnel_id' => $me->id,
            'parent_id'         => $root->id,
            'jdate'             => Jalalian::now()->format('Y/m/d H:i'),
        ]);

        if ($r->hasFile('attachments')) {
            LetterAttachment::storeMany('internal', $reply->id, $r->file('attachments'));
        }

        // گیرندگان پاسخ: فرستنده اصلی + همه گیرندگان قبلی (منهای خود پاسخ‌دهنده)
        $targets = collect([$root->from_personnel_id])
            ->merge($root->recipients->pluck('personnel_id'))
            ->unique()->reject(fn ($id) => (int) $id === $me->id);
        foreach ($targets as $pid) {
            InternalLetterRecipient::create(['letter_id' => $reply->id, 'personnel_id' => $pid, 'kind' => 'to']);
        }

        return back()->with('ok', 'پاسخ با شماره ' . $reply->indicator_no . ' ثبت شد.');
    }

    /* ================= ارجاع (تکی یا گروهی + مهلت اقدام) ================= */

    public function refer(Request $r, InternalLetter $letter)
    {
        $me = $this->me();
        abort_unless($me, 403);
        $root = ($letter->parent_id ? $letter->parent : null) ?? $letter; // (v5.51) والد حذف‌شده → خود نامه ریشه می‌شود (رفع 500 مرجع یتیم)

        // فقط گیرنده نامه یا مدیر می‌تواند ارجاع دهد
        $isRecipient = $root->recipients->contains('personnel_id', $me->id);
        abort_unless($isRecipient || $this->isManager(), 403, 'فقط گیرنده نامه یا مدیر می‌تواند ارجاع دهد.');

        $data = $r->validate([
            'to_personnel'   => 'required|array|min:1',      // ✨ ارجاع گروهی: چند نفر همزمان
            'to_personnel.*' => 'exists:personnel,id',
            'ref_note'       => 'nullable|string|max:500',
            'due_jdate'      => 'nullable|string|max:10',    // مهلت اقدام (شمسی)
        ], [], ['to_personnel' => 'ارجاع به', 'ref_note' => 'دستور اقدام', 'due_jdate' => 'مهلت اقدام']);

        $targets = collect($data['to_personnel'])->map(fn ($id) => (int) $id)->unique()->reject(fn ($id) => $id === $me->id);
        abort_if($targets->isEmpty(), 422, 'ارجاع به خودتان معنا ندارد.');

        $names = [];
        foreach ($targets as $pid) {
            InternalLetterRecipient::updateOrCreate(
                ['letter_id' => $root->id, 'personnel_id' => $pid, 'kind' => 'ref'],
                [
                    'referred_by'   => $me->id,
                    'ref_note'      => $data['ref_note'] ?? null,
                    'due_jdate'     => $data['due_jdate'] ?? null,
                    'action_status' => 'pending',   // پیگیری: در انتظار اقدام
                    'action_note'   => null,
                    'action_at'     => null,
                    'read_at'       => null,
                ]
            );
            $p = Personnel::find($pid);
            $names[] = $p?->full_name;

            // اعلان پیامکی به گیرنده ارجاع
            if ($p && $p->mobile) {
                try {
                    NotificationService::send(['kavenegar'],
                        "↪️ ارجاع نامه {$root->indicator_no}\nاز: {$me->full_name}\nموضوع: {$root->subject}" .
                        (!empty($data['ref_note']) ? "\nدستور: {$data['ref_note']}" : '') .
                        (!empty($data['due_jdate']) ? "\nمهلت اقدام: {$data['due_jdate']}" : ''),
                        NotificationService::recipientFromPersonnel($p));
                } catch (\Throwable) {
                }
            }
        }

        return back()->with('ok', 'نامه به ' . implode('، ', array_filter($names)) . ' ارجاع شد' .
            (!empty($data['due_jdate']) ? " (مهلت اقدام: {$data['due_jdate']})" : '') . '.');
    }

    /** اعلام «اقدام شد» توسط گیرنده ارجاع */
    public function markActionDone(Request $r, InternalLetter $letter)
    {
        $me = $this->me();
        abort_unless($me, 403);
        $root = ($letter->parent_id ? $letter->parent : null) ?? $letter; // (v5.51) والد حذف‌شده → خود نامه ریشه می‌شود (رفع 500 مرجع یتیم)

        $rec = InternalLetterRecipient::where('letter_id', $root->id)
            ->where('personnel_id', $me->id)->where('kind', 'ref')->firstOrFail();

        $data = $r->validate(['action_note' => 'nullable|string|max:500'], [], ['action_note' => 'شرح اقدام']);

        $rec->update([
            'action_status' => 'done',
            'action_note'   => $data['action_note'] ?? null,
            'action_at'     => now(),
        ]);

        return back()->with('ok', 'اقدام شما روی این ارجاع ثبت شد ✓');
    }

    /* ================= مختومه / بازگشایی ================= */

    public function close(InternalLetter $letter)
    {
        $me = $this->me();
        $root = ($letter->parent_id ? $letter->parent : null) ?? $letter; // (v5.51) والد حذف‌شده → خود نامه ریشه می‌شود (رفع 500 مرجع یتیم)
        abort_unless($me && ($root->from_personnel_id === $me->id || $root->recipients->contains('personnel_id', $me->id) || $this->isManager()), 403);
        $root->update(['status' => $root->status === 'closed' ? 'open' : 'closed']);
        return back()->with('ok', $root->status === 'closed' ? 'نامه مختومه شد.' : 'نامه بازگشایی شد.');
    }

    /* ================= بایگانی شخصی ================= */

    public function archive(InternalLetter $letter)
    {
        $me = $this->me();
        abort_unless($me, 403);
        $rec = InternalLetterRecipient::where('letter_id', $letter->id)->where('personnel_id', $me->id)->firstOrFail();
        $rec->update(['archived_at' => $rec->archived_at ? null : now()]);
        return back()->with('ok', $rec->archived_at ? 'نامه بایگانی شد.' : 'نامه از بایگانی خارج شد.');
    }

    /* ================= چاپ ================= */

    public function printView(InternalLetter $letter)
    {
        $me = $this->me();
        $root = ($letter->parent_id ? $letter->parent : null) ?? $letter; // (v5.51) والد حذف‌شده → خود نامه ریشه می‌شود (رفع 500 مرجع یتیم)
        $root->load(['sender.jobTitle', 'recipients.personnel', 'replies.sender']);
        $involved = collect([$root->from_personnel_id])->merge($root->recipients->pluck('personnel_id'));
        abort_unless($me && ($involved->contains($me->id) || $this->isManager()), 403);
        return view('correspondence.print', [
            'letter' => $root,
            'views'  => \App\Models\LetterView::of($root),
            'signs'  => \App\Models\InternalLetterSignature::with('personnel')->where('letter_id', $root->id)->orderBy('signed_at')->get(),
        ]);
    }

    /* ================= قالب‌های آماده نامه (مدیریت توسط مدیر) ================= */

    public function templates()
    {
        abort_unless($this->isManager(), 403, 'مدیریت قالب‌ها مخصوص مدیران است.');
        return view('correspondence.templates', [
            'templates' => LetterTemplate::orderBy('scope')->orderBy('title')->get(),
        ]);
    }

    public function storeTemplate(Request $r)
    {
        abort_unless($this->isManager(), 403);
        $data = $r->validate([
            'title'    => 'required|string|max:150',
            'scope'    => 'required|in:internal,official',
            'category' => 'required|in:request,report,coordination,other',
            'subject'  => 'nullable|string|max:250',
            'body'     => 'required|string|max:20000',
        ], [], ['title' => 'عنوان قالب', 'body' => 'متن قالب']);
        LetterTemplate::create($data + ['active' => true]);
        return back()->with('ok', 'قالب نامه ثبت شد.');
    }

    public function updateTemplate(Request $r, LetterTemplate $template)
    {
        abort_unless($this->isManager(), 403);
        $data = $r->validate([
            'title'    => 'required|string|max:150',
            'scope'    => 'required|in:internal,official',
            'category' => 'required|in:request,report,coordination,other',
            'subject'  => 'nullable|string|max:250',
            'body'     => 'required|string|max:20000',
        ]);
        $template->update($data + ['active' => $r->boolean('active', true)]);
        return back()->with('ok', 'قالب ویرایش شد.');
    }

    public function destroyTemplate(LetterTemplate $template)
    {
        abort_unless($this->isManager(), 403);
        $template->delete();
        return back()->with('ok', 'قالب حذف شد.');
    }

    /* ================= امضای الکترونیک نامه ================= */

    /**
     * امضای الکترونیک نامه داخلی توسط پرسنل درگیر (فرستنده/گیرندگان) —
     * ثبت نام کامل + تاریخ و ساعت دقیق (شمسی) + هش SHA-256 ضدجعل
     */
    public function sign(InternalLetter $letter)
    {
        $me = $this->me();
        abort_unless($me, 403);
        $root = ($letter->parent_id ? $letter->parent : null) ?? $letter; // (v5.51) والد حذف‌شده → خود نامه ریشه می‌شود (رفع 500 مرجع یتیم)
        $root->load('recipients');

        $involved = collect([$root->from_personnel_id])->merge($root->recipients->pluck('personnel_id'));
        abort_unless($involved->contains($me->id) || $this->isManager(), 403, 'فقط فرستنده یا گیرندگان نامه می‌توانند امضا کنند.');

        $exists = \App\Models\InternalLetterSignature::where('letter_id', $root->id)->where('personnel_id', $me->id)->exists();
        if ($exists) return back()->with('err', 'شما قبلاً این نامه را امضا کرده‌اید.');

        $now = now();
        $sig = \App\Models\InternalLetterSignature::create([
            'letter_id'    => $root->id,
            'personnel_id' => $me->id,
            'sign_hash'    => hash('sha256', implode('|', [$root->id, $root->indicator_no, $root->body, $me->id, $me->national_code, $now->timestamp, config('app.key')])),
            'jdatetime'    => Jalalian::fromCarbon($now)->format('Y/m/d H:i:s'),
            'signed_at'    => $now,
        ]);

        AuditLogger::created($sig);
        return back()->with('ok', "نامه {$root->indicator_no} توسط {$me->full_name} به‌صورت الکترونیک امضا شد.");
    }
}
