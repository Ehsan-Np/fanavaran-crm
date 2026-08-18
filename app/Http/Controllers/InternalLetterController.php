<?php

namespace App\Http\Controllers;

use App\Models\InternalLetter;
use App\Models\InternalLetterRecipient;
use App\Models\Personnel;
use App\Services\AuditLogger;
use App\Services\ManagementNotifier;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * کارتابل نامه‌نگاری سازمانی داخلی —
 * هر پرسنل می‌تواند به‌صورت سیستمی نامه بزند (درخواست/گزارش/هماهنگی)،
 * گیرنده پاسخ دهد یا به همکار دیگری ارجاع کند؛ با شماره اندیکاتور، رونوشت،
 * رهگیری خوانده‌شدن و بایگانی شخصی.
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

        $box = $r->query('box', 'inbox'); // inbox | sent | archive | all

        $inboxQ = InternalLetterRecipient::with(['letter.sender', 'letter.toRecipients.personnel', 'referrer'])
            ->where('personnel_id', $me->id)
            ->whereHas('letter');

        if ($box === 'archive') {
            $rows = $inboxQ->whereNotNull('archived_at')->latest()->paginate(25)->withQueryString();
        } elseif ($box === 'inbox') {
            $rows = $inboxQ->whereNull('archived_at')->latest()->paginate(25)->withQueryString();
        } elseif ($box === 'all' && $this->isManager()) {
            $rows = InternalLetter::with(['sender', 'toRecipients.personnel'])->whereNull('parent_id')->latest()->paginate(25)->withQueryString();
        } else { // sent
            $box = 'sent';
            $rows = InternalLetter::with(['toRecipients.personnel'])
                ->where('from_personnel_id', $me->id)->whereNull('parent_id')
                ->latest()->paginate(25)->withQueryString();
        }

        $unread = InternalLetterRecipient::where('personnel_id', $me->id)->whereNull('read_at')->whereNull('archived_at')->count();

        return view('correspondence.index', [
            'box'       => $box,
            'rows'      => $rows,
            'unread'    => $unread,
            'me'        => $me,
            'isManager' => $this->isManager(),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'nextNo'    => InternalLetter::nextIndicator(),
        ]);
    }

    /* ================= ثبت نامه جدید ================= */

    public function store(Request $r)
    {
        $me = $this->me();
        abort_unless($me, 403, 'حساب کاربری شما به پرونده پرسنلی متصل نیست.');

        $data = $r->validate([
            'subject'    => 'required|string|max:250',
            'body'       => 'required|string|max:20000',
            'category'   => 'required|in:request,report,coordination,other',
            'priority'   => 'required|in:normal,urgent,instant',
            'to'         => 'required|array|min:1',
            'to.*'       => 'exists:personnel,id',
            'cc'         => 'nullable|array',
            'cc.*'       => 'exists:personnel,id',
            'attachment' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,xlsx,docx,zip',
        ], [], ['subject' => 'موضوع', 'body' => 'متن نامه', 'to' => 'گیرنده', 'attachment' => 'پیوست']);

        $letter = InternalLetter::create([
            'indicator_no'      => InternalLetter::nextIndicator(),
            'subject'           => $data['subject'],
            'body'              => $data['body'],
            'category'          => $data['category'],
            'priority'          => $data['priority'],
            'from_personnel_id' => $me->id,
            'attachment_path'   => $r->hasFile('attachment') ? $r->file('attachment')->store('correspondence', 'public') : null,
            'jdate'             => Jalalian::now()->format('Y/m/d H:i'),
        ]);

        $to = collect($data['to'])->unique()->reject(fn ($id) => (int) $id === $me->id);
        $cc = collect($data['cc'] ?? [])->unique()->diff($to)->reject(fn ($id) => (int) $id === $me->id);

        foreach ($to as $pid) {
            InternalLetterRecipient::create(['letter_id' => $letter->id, 'personnel_id' => $pid, 'kind' => 'to']);
        }
        foreach ($cc as $pid) {
            InternalLetterRecipient::create(['letter_id' => $letter->id, 'personnel_id' => $pid, 'kind' => 'cc']);
        }

        AuditLogger::created($letter);

        if ($letter->priority !== 'normal') {
            ManagementNotifier::notify('نامه داخلی ' . $letter->priorityLabel(),
                "نامه {$letter->indicator_no} — «{$letter->subject}» از {$me->full_name}");
        }

        return redirect()->route('correspondence.show', $letter)->with('ok', "نامه با شماره اندیکاتور {$letter->indicator_no} ثبت و ارسال شد.");
    }

    /* ================= مشاهده نامه ================= */

    public function show(InternalLetter $letter)
    {
        $me = $this->me();
        abort_unless($me, 403);

        $root = $letter->parent_id ? $letter->parent : $letter;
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

        return view('correspondence.show', [
            'letter'    => $root,
            'me'        => $me,
            'isManager' => $this->isManager(),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'views'     => \App\Models\LetterView::of($root),
            'signs'     => \App\Models\InternalLetterSignature::with('personnel')->where('letter_id', $root->id)->orderBy('signed_at')->get(),
        ]);
    }

    /* ================= پاسخ ================= */

    public function reply(Request $r, InternalLetter $letter)
    {
        $me = $this->me();
        abort_unless($me, 403);
        $root = $letter->parent_id ? $letter->parent : $letter;
        abort_if($root->status === 'closed', 422, 'این نامه مختومه شده است.');

        $data = $r->validate([
            'body'       => 'required|string|max:20000',
            'attachment' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,xlsx,docx,zip',
        ], [], ['body' => 'متن پاسخ']);

        $reply = InternalLetter::create([
            'indicator_no'      => InternalLetter::nextIndicator(),
            'subject'           => 'پاسخ: ' . $root->subject,
            'body'              => $data['body'],
            'category'          => $root->category,
            'priority'          => $root->priority,
            'from_personnel_id' => $me->id,
            'parent_id'         => $root->id,
            'attachment_path'   => $r->hasFile('attachment') ? $r->file('attachment')->store('correspondence', 'public') : null,
            'jdate'             => Jalalian::now()->format('Y/m/d H:i'),
        ]);

        // گیرندگان پاسخ: فرستنده اصلی + همه گیرندگان قبلی (منهای خود پاسخ‌دهنده)
        $targets = collect([$root->from_personnel_id])
            ->merge($root->recipients->pluck('personnel_id'))
            ->unique()->reject(fn ($id) => (int) $id === $me->id);
        foreach ($targets as $pid) {
            InternalLetterRecipient::create(['letter_id' => $reply->id, 'personnel_id' => $pid, 'kind' => 'to']);
        }

        return back()->with('ok', 'پاسخ با شماره ' . $reply->indicator_no . ' ثبت شد.');
    }

    /* ================= ارجاع ================= */

    public function refer(Request $r, InternalLetter $letter)
    {
        $me = $this->me();
        abort_unless($me, 403);
        $root = $letter->parent_id ? $letter->parent : $letter;

        // فقط گیرنده نامه یا مدیر می‌تواند ارجاع دهد
        $isRecipient = $root->recipients->contains('personnel_id', $me->id);
        abort_unless($isRecipient || $this->isManager(), 403, 'فقط گیرنده نامه یا مدیر می‌تواند ارجاع دهد.');

        $data = $r->validate([
            'to_personnel' => 'required|exists:personnel,id',
            'ref_note'     => 'nullable|string|max:500',
        ], [], ['to_personnel' => 'ارجاع به', 'ref_note' => 'دستور اقدام']);

        abort_if((int) $data['to_personnel'] === $me->id, 422, 'ارجاع به خودتان معنا ندارد.');

        InternalLetterRecipient::updateOrCreate(
            ['letter_id' => $root->id, 'personnel_id' => $data['to_personnel'], 'kind' => 'ref'],
            ['referred_by' => $me->id, 'ref_note' => $data['ref_note'] ?? null, 'read_at' => null]
        );

        $target = Personnel::find($data['to_personnel']);
        return back()->with('ok', "نامه به {$target->full_name} ارجاع شد.");
    }

    /* ================= مختومه / بازگشایی ================= */

    public function close(InternalLetter $letter)
    {
        $me = $this->me();
        $root = $letter->parent_id ? $letter->parent : $letter;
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
        $root = $letter->parent_id ? $letter->parent : $letter;
        $root->load(['sender.jobTitle', 'recipients.personnel', 'replies.sender']);
        $involved = collect([$root->from_personnel_id])->merge($root->recipients->pluck('personnel_id'));
        abort_unless($me && ($involved->contains($me->id) || $this->isManager()), 403);
        return view('correspondence.print', [
            'letter' => $root,
            'views'  => \App\Models\LetterView::of($root),
            'signs'  => \App\Models\InternalLetterSignature::with('personnel')->where('letter_id', $root->id)->orderBy('signed_at')->get(),
        ]);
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
        $root = $letter->parent_id ? $letter->parent : $letter;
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
