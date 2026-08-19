<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\Letterhead;
use App\Models\Personnel;
use App\Models\Signature;
use App\Services\NotificationService;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * نامه‌نگاری اداری — سربرگ A4/A5، چاپ دقیق میلی‌متری، امضای دیجیتال، QR عمومی
 */
class LetterController extends Controller
{
    /* ================= سربرگ‌ها ================= */

    public function letterheads()
    {
        return view('letters.letterheads', [
            'letterheads' => Letterhead::withCount('letters')->get(),
        ]);
    }

    public function storeLetterhead(Request $r)
    {
        $data = $this->validateLetterhead($r);
        if ($r->hasFile('image')) {
            $data['image_path'] = $r->file('image')->store('letterheads', 'public');
        }
        Letterhead::create($data);
        return back()->with('ok', 'سربرگ ثبت شد — حالا مختصات چاپ را با «پیش‌نمایش تنظیم» کالیبره کنید.');
    }

    public function updateLetterhead(Request $r, Letterhead $letterhead)
    {
        $data = $this->validateLetterhead($r);
        if ($r->hasFile('image')) {
            $data['image_path'] = $r->file('image')->store('letterheads', 'public');
        }
        $data['active'] = $r->boolean('active', true);
        $letterhead->update($data);
        return back()->with('ok', 'سربرگ و مختصات چاپ به‌روزرسانی شد.');
    }

    public function destroyLetterhead(Letterhead $letterhead)
    {
        if ($letterhead->letters()->exists()) {
            return back()->with('err', 'این سربرگ در نامه‌ها استفاده شده و قابل حذف نیست؛ آن را غیرفعال کنید.');
        }
        $letterhead->delete();
        return back()->with('ok', 'سربرگ حذف شد.');
    }

    /** پیش‌نمایش کالیبراسیون: صفحه با خطوط راهنمای میلی‌متری */
    public function calibrate(Letterhead $letterhead)
    {
        return view('letters.calibrate', ['lh' => $letterhead]);
    }

    /* ================= امضاهای دیجیتال ================= */

    public function signatures()
    {
        return view('letters.signatures', [
            'signatures' => Signature::with('personnel')->get(),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
        ]);
    }

    public function storeSignature(Request $r)
    {
        $r->validate([
            'personnel_id' => 'required|exists:personnel,id',
            'title' => 'required|string|max:100',
            'image' => 'required|image|max:2048',
        ]);
        Signature::create([
            'personnel_id' => $r->personnel_id,
            'title' => $r->title,
            'image_path' => $r->file('image')->store('signatures', 'public'),
        ]);
        return back()->with('ok', 'امضای دیجیتال ثبت شد.');
    }

    /** ویرایش امضای دیجیتال: عنوان/شخص/وضعیت + تعویض تصویر (اختیاری) */
    public function updateSignature(Request $r, Signature $signature)
    {
        $r->validate([
            'personnel_id' => 'required|exists:personnel,id',
            'title' => 'required|string|max:100',
            'image' => 'nullable|image|max:2048',
        ]);
        $data = [
            'personnel_id' => $r->personnel_id,
            'title' => $r->title,
            'active' => $r->boolean('active', true),
        ];
        if ($r->hasFile('image')) {
            $data['image_path'] = $r->file('image')->store('signatures', 'public');
        }
        $signature->update($data);
        return back()->with('ok', 'امضای دیجیتال ویرایش شد' . ($r->hasFile('image') ? ' — تصویر جدید جایگزین گردید.' : '.'));
    }

    public function destroySignature(Signature $signature)
    {
        $signature->delete();
        return back()->with('ok', 'امضا حذف شد.');
    }

    /* ================= نامه‌ها ================= */

    public function index(Request $r)
    {
        $dir = $r->query('dir', 'out'); // out صادره | in وارده | followup پیگیری
        $q = Letter::with(['letterhead', 'signature.personnel', 'creator', 'approver']);

        if ($dir === 'in') {
            $q->where('direction', 'in');
        } elseif ($dir === 'followup') {
            // نامه‌های صادره تاییدشده دارای یادآور پیگیری که هنوز پاسخ نگرفته‌اند
            $q->where('direction', 'out')->where('followup_days', '>', 0)->whereNull('followup_done_at')->where('status', 'approved');
        } else {
            $dir = 'out';
            $q->where(fn ($w) => $w->where('direction', 'out')->orWhereNull('direction'));
        }

        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('dossier')) $q->where('dossier', $r->dossier);
        if ($r->filled('search')) {
            $s = $r->search;
            $q->where(fn($w) => $w->where('subject', 'like', "%$s%")
                ->orWhere('letter_no', 'like', "%$s%")->orWhere('recipient', 'like', "%$s%")
                ->orWhere('incoming_no', 'like', "%$s%")->orWhere('external_no', 'like', "%$s%"));
        }

        // 🔔 نامه‌های سررسید پیگیری (X روز از تایید گذشته و پاسخی ثبت نشده)
        $followupDue = Letter::where('direction', 'out')->where('followup_days', '>', 0)
            ->whereNull('followup_done_at')->where('status', 'approved')
            ->get()->filter(fn ($l) => $l->approved_at && now()->diffInDays($l->approved_at) >= $l->followup_days);

        return view('letters.index', [
            'dir' => $dir,
            'letters' => $q->orderByDesc('id')->paginate(20)->withQueryString(),
            'letterheads' => Letterhead::where('active', 1)->get(),
            'signatures' => Signature::with('personnel')->where('active', 1)->get(),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'nextNo' => Letter::nextNumber(Jalalian::now()->getYear()),
            'nextIncoming' => Letter::nextIncomingNumber(Jalalian::now()->getYear()),
            'parties' => $this->partyBook(),
            'chainable' => Letter::orderByDesc('id')->take(200)->get(['id', 'letter_no', 'incoming_no', 'subject', 'direction']),
            'dossiers' => Letter::whereNotNull('dossier')->distinct()->pluck('dossier'),
            'followupDue' => $followupDue,
            'templates' => \App\Models\LetterTemplate::activeFor('official'),
        ]);
    }

    /** دفترچه طرف‌های مکاتبه: مشتریان + تامین‌کنندگان + شرکت‌های همکار از دفاتر موجود */
    private function partyBook(): array
    {
        $parties = [];
        foreach (\App\Models\Customer::orderBy('name')->get(['id', 'name']) as $c) {
            $parties[] = ['key' => "customer:{$c->id}", 'label' => "🛒 {$c->name} (مشتری)", 'name' => $c->name];
        }
        foreach (\App\Models\Supplier::orderBy('name')->get(['id', 'name']) as $s) {
            $parties[] = ['key' => "supplier:{$s->id}", 'label' => "📦 {$s->name} (تامین‌کننده)", 'name' => $s->name];
        }
        if (class_exists(\App\Models\PartnerCompany::class)) {
            foreach (\App\Models\PartnerCompany::orderBy('name')->get(['id', 'name']) as $p) {
                $parties[] = ['key' => "partner:{$p->id}", 'label' => "🤝 {$p->name} (شرکت همکار)", 'name' => $p->name];
            }
        }
        return $parties;
    }

    public function store(Request $r)
    {
        $r->validate([
            'subject' => 'required|string|max:250',
            'recipient' => 'required|string|max:250',
            'body' => 'required|string',
            'letterhead_id' => 'required|exists:letterheads,id',
            'attachment_file' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,xlsx,docx,zip',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,xlsx,docx,zip',
        ]);
        $now = Jalalian::now();

        // دفترچه طرف مکاتبه: "customer:12" → type=customer, id=12
        [$partyType, $partyId] = $this->parseParty($r->input('party_key'));

        $letter = Letter::create([
            'letter_no' => $r->filled('letter_no') ? $r->letter_no : Letter::nextNumber($now->getYear()),
            'subject' => $r->subject,
            'recipient' => $r->recipient,
            'body' => $r->body,
            'attachment_note' => $r->attachment_note ?: 'ندارد',
            'attachment_path' => $r->hasFile('attachment_file') ? $r->file('attachment_file')->store('correspondence', 'public') : null,
            'letterhead_id' => $r->letterhead_id,
            'signature_id' => $r->signature_id ?: null,
            'signature2_id' => $r->signature2_id ?: null,          // امضاکننده دوم
            'created_by_personnel' => $r->created_by_personnel ?: null,
            'direction' => 'out',
            'party_type' => $partyType,
            'party_id' => $partyId,
            'ref_type' => $r->ref_type ?: null,                    // reply | atf | peyro
            'ref_letter_id' => $r->ref_letter_id ?: null,          // زنجیره مکاتبات
            'cc_names' => $r->cc_names ?: null,                    // رونوشت‌ها
            'followup_days' => (int) ($r->followup_days ?: 0),     // یادآوری پیگیری
            'dossier' => $r->dossier ?: null,                      // پرونده موضوعی
            'date' => now()->toDateString(),
            'jdate' => $now->format('Y/m/d'),
            'status' => 'draft',
            'public_token' => Letter::newToken(),
        ]);

        if ($r->hasFile('attachments')) {
            \App\Models\LetterAttachment::storeMany('official', $letter->id, $r->file('attachments'));
        }

        return redirect()->route('letters.show', $letter)->with('ok', 'نامه با شماره ' . $letter->letter_no . ' ثبت شد.');
    }

    /** ثبت نامه وارده (دبیرخانه): شماره وارده خودکار + اسکن + ارجاع داخلی به کارتابل */
    public function storeIncoming(Request $r)
    {
        $r->validate([
            'subject' => 'required|string|max:250',
            'recipient' => 'required|string|max:250',        // فرستنده بیرونی (در فیلد recipient ذخیره می‌شود)
            'external_no' => 'nullable|string|max:100',
            'external_jdate' => 'nullable|string|max:12',
            'scan' => 'nullable|file|max:15360|mimes:pdf,jpg,jpeg,png',
            'body' => 'nullable|string',
        ], [], ['subject' => 'موضوع', 'recipient' => 'فرستنده', 'scan' => 'اسکن نامه']);

        $now = Jalalian::now();
        [$partyType, $partyId] = $this->parseParty($r->input('party_key'));

        $letter = Letter::create([
            'letter_no' => 'وارده-' . Letter::nextIncomingNumber($now->getYear()),
            'incoming_no' => Letter::nextIncomingNumber($now->getYear()),
            'direction' => 'in',
            'subject' => $r->subject,
            'recipient' => $r->recipient,                     // = فرستنده بیرونی
            'body' => $r->body ?: '—',
            'external_no' => $r->external_no ?: null,
            'external_jdate' => $r->external_jdate ?: null,
            'scan_path' => $r->hasFile('scan') ? $r->file('scan')->store('correspondence', 'public') : null,
            'party_type' => $partyType,
            'party_id' => $partyId,
            'ref_type' => $r->ref_type ?: null,
            'ref_letter_id' => $r->ref_letter_id ?: null,
            'dossier' => $r->dossier ?: null,
            'letterhead_id' => Letterhead::first()?->id ?? Letterhead::create(['name' => 'پیش‌فرض', 'paper_size' => 'A4',
                'number_x' => 170, 'number_y' => 30, 'date_x' => 170, 'date_y' => 38, 'attachment_x' => 170, 'attachment_y' => 46,
                'body_top' => 60, 'body_right' => 20, 'body_left' => 20, 'body_bottom' => 40,
                'qr_x' => 15, 'qr_y' => 270, 'qr_size' => 18, 'font_size' => 12, 'line_height' => 2])->id,
            'date' => now()->toDateString(),
            'jdate' => $now->format('Y/m/d'),
            'status' => 'approved',                           // نامه وارده نیاز به تایید ندارد
            'public_token' => Letter::newToken(),
        ]);

        // ارجاع داخلی به کارتابل: نامه داخلی خودکار برای شخص مسئول
        if ($r->filled('assign_to')) {
            $me = optional(auth()->user())->personnel;
            $internal = \App\Models\InternalLetter::create([
                'indicator_no' => \App\Models\InternalLetter::nextIndicator(),
                'subject' => "ارجاع نامه وارده {$letter->incoming_no}: {$r->subject}",
                'body' => "نامه وارده به شماره {$letter->incoming_no} از «{$r->recipient}» جهت بررسی و اقدام به شما ارجاع می‌شود." .
                          ($r->assign_note ? "\nدستور: {$r->assign_note}" : ''),
                'category' => 'coordination',
                'priority' => 'normal',
                'from_personnel_id' => $me?->id ?? 1,
                'jdate' => $now->format('Y/m/d H:i'),
            ]);
            \App\Models\InternalLetterRecipient::create(['letter_id' => $internal->id, 'personnel_id' => $r->assign_to, 'kind' => 'to']);
            if ($letter->scan_path) {
                \App\Models\LetterAttachment::create(['letter_type' => 'internal', 'letter_id' => $internal->id,
                    'path' => $letter->scan_path, 'original_name' => 'اسکن نامه وارده ' . $letter->incoming_no, 'size_kb' => 0]);
            }
        }

        return redirect()->route('letters.index', ['dir' => 'in'])
            ->with('ok', "نامه وارده با شماره {$letter->incoming_no} در دبیرخانه ثبت شد" . ($r->filled('assign_to') ? ' و به کارتابل ارجاع گردید' : '') . '.');
    }

    /** بستن پیگیری: پاسخ نامه رسید */
    public function followupDone(Letter $letter)
    {
        $letter->update(['followup_done_at' => now()]);
        return back()->with('ok', "پیگیری نامه {$letter->letter_no} بسته شد (پاسخ دریافت شد).");
    }

    private function parseParty(?string $key): array
    {
        if (!$key || !str_contains($key, ':')) return [null, null];
        [$type, $id] = explode(':', $key, 2);
        return in_array($type, ['customer', 'supplier', 'partner']) ? [$type, (int) $id] : [null, null];
    }

    public function show(Letter $letter)
    {
        $letter->load(['letterhead', 'signature.personnel', 'signature2.personnel', 'creator', 'approver', 'refLetter']);

        // رهگیری دقیق بازدید نامه رسمی (چه کسی، چند بار، اولین/آخرین بازدید)
        if ($p = optional(auth()->user())->personnel) {
            \App\Models\LetterView::record($letter, $p->id);
        }

        return view('letters.show', [
            'letter' => $letter,
            'letterheads' => Letterhead::where('active', 1)->get(),
            'signatures' => Signature::with('personnel')->where('active', 1)->get(),
            'ceo' => Personnel::whereHas('jobTitle', fn($q) => $q->where('name', 'like', '%مدیرعامل%'))->first(),
            'views' => \App\Models\LetterView::of($letter),
            'attachments' => \App\Models\LetterAttachment::of('official', $letter->id),
            'chain' => $letter->chainChildren()->orderBy('id')->get(),
        ]);
    }

    public function update(Request $r, Letter $letter)
    {
        if ($letter->status === 'approved') {
            return back()->with('err', 'نامه تاییدشده قابل ویرایش نیست (هش صحت‌سنجی باطل می‌شود). نامه جدید بسازید.');
        }
        $r->validate(['subject' => 'required|string|max:250', 'recipient' => 'required|string|max:250', 'body' => 'required|string']);
        $letter->update($r->only(['subject', 'recipient', 'body', 'attachment_note', 'letterhead_id', 'signature_id', 'signature2_id', 'cc_names', 'followup_days', 'dossier']) + ['status' => 'draft']);
        return back()->with('ok', 'نامه ویرایش شد (وضعیت به پیش‌نویس برگشت).');
    }

    public function destroy(Letter $letter)
    {
        $letter->delete();
        return redirect()->route('letters.index')->with('ok', 'نامه حذف شد.');
    }

    /** ارسال برای تایید مدیرعامل + اطلاع‌رسانی */
    public function submitForApproval(Letter $letter)
    {
        $letter->update(['status' => 'pending_approval']);
        $ceo = Personnel::whereHas('jobTitle', fn($q) => $q->where('name', 'like', '%مدیرعامل%'))->first();
        if ($ceo) {
            NotificationService::send(['kavenegar'],
                "جناب {$ceo->full_name}\nنامه شماره {$letter->letter_no} با موضوع «{$letter->subject}» در انتظار تایید شماست.",
                NotificationService::recipientFromPersonnel($ceo));
        }
        return back()->with('ok', 'نامه برای تایید مدیرعامل ارسال شد.');
    }

    /** تایید / رد توسط مدیرعامل — با ثبت هش صحت‌سنجی */
    public function approve(Request $r, Letter $letter)
    {
        $r->validate(['action' => 'required|in:approved,rejected', 'approver_id' => 'required|exists:personnel,id']);
        $letter->update([
            'status' => $r->action,
            'approved_by' => $r->approver_id,
            'approved_at' => now(),
            'approval_note' => $r->approval_note,
            'verify_hash' => $r->action === 'approved' ? $letter->computeHash() : null,
        ]);
        return back()->with('ok', $r->action === 'approved'
            ? 'نامه تایید شد ✓ — هش صحت‌سنجی ثبت گردید و اکنون قابل چاپ است.'
            : 'نامه رد شد.');
    }

    /** نسخه چاپی — فقط متن، دقیق در مختصات میلی‌متری سربرگ از پیش چاپ‌شده */
    public function printView(Letter $letter, Request $r)
    {
        $letter->load(['letterhead', 'signature', 'signature2']);
        return view('letters.print', [
            'letter' => $letter,
            'lh' => $letter->letterhead,
            'showGuide' => $r->boolean('guide'),      // نمایش تصویر سربرگ برای پیش‌نمایش
            'qrDataUri' => $this->qrDataUri($letter),
        ]);
    }

    /** صفحه عمومی مشاهده نامه با اسکن QR — بدون نیاز به ورود */
    public function publicView(string $token)
    {
        $letter = Letter::with(['letterhead', 'signature.personnel', 'approver'])
            ->where('public_token', $token)->firstOrFail();
        $valid = $letter->status === 'approved' && $letter->verify_hash === $letter->computeHash();
        return view('letters.public', ['letter' => $letter, 'valid' => $valid]);
    }

    /* ---------------- helpers ---------------- */

    private function qrDataUri(Letter $letter): string
    {
        $url = route('letters.public', $letter->public_token);
        $options = new QROptions([
            'outputBase64' => true,
            'scale' => 4,
            'quietzoneSize' => 1,
        ]);
        return (new QRCode($options))->render($url);
    }

    private function validateLetterhead(Request $r): array
    {
        return $r->validate([
            'name' => 'required|string|max:150',
            'paper_size' => 'required|in:A4,A5',
            'number_x' => 'required|numeric', 'number_y' => 'required|numeric',
            'date_x' => 'required|numeric', 'date_y' => 'required|numeric',
            'attachment_x' => 'required|numeric', 'attachment_y' => 'required|numeric',
            'body_top' => 'required|numeric', 'body_right' => 'required|numeric',
            'body_left' => 'required|numeric', 'body_bottom' => 'required|numeric',
            'signature_y' => 'nullable|numeric',
            'qr_x' => 'required|numeric', 'qr_y' => 'required|numeric', 'qr_size' => 'required|numeric|min:10|max:40',
            'font_size' => 'required|numeric|min:8|max:24',
            'line_height' => 'required|numeric|min:1|max:4',
            'image' => 'nullable|image|max:6144',
        ]);
    }
}
