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
        $q = Letter::with(['letterhead', 'signature.personnel', 'creator', 'approver']);
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('search')) {
            $s = $r->search;
            $q->where(fn($w) => $w->where('subject', 'like', "%$s%")
                ->orWhere('letter_no', 'like', "%$s%")->orWhere('recipient', 'like', "%$s%"));
        }
        return view('letters.index', [
            'letters' => $q->orderByDesc('id')->paginate(20)->withQueryString(),
            'letterheads' => Letterhead::where('active', 1)->get(),
            'signatures' => Signature::with('personnel')->where('active', 1)->get(),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'nextNo' => Letter::nextNumber(Jalalian::now()->getYear()),
        ]);
    }

    public function store(Request $r)
    {
        $r->validate([
            'subject' => 'required|string|max:250',
            'recipient' => 'required|string|max:250',
            'body' => 'required|string',
            'letterhead_id' => 'required|exists:letterheads,id',
            'attachment_file' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,xlsx,docx,zip',
        ]);
        $now = Jalalian::now();
        $letter = Letter::create([
            'letter_no' => $r->filled('letter_no') ? $r->letter_no : Letter::nextNumber($now->getYear()),
            'subject' => $r->subject,
            'recipient' => $r->recipient,
            'body' => $r->body,
            'attachment_note' => $r->attachment_note ?: 'ندارد',
            'attachment_path' => $r->hasFile('attachment_file') ? $r->file('attachment_file')->store('correspondence', 'public') : null,
            'letterhead_id' => $r->letterhead_id,
            'signature_id' => $r->signature_id ?: null,
            'created_by_personnel' => $r->created_by_personnel ?: null,
            'date' => now()->toDateString(),
            'jdate' => $now->format('Y/m/d'),
            'status' => 'draft',
            'public_token' => Letter::newToken(),
        ]);
        return redirect()->route('letters.show', $letter)->with('ok', 'نامه با شماره ' . $letter->letter_no . ' ثبت شد.');
    }

    public function show(Letter $letter)
    {
        $letter->load(['letterhead', 'signature.personnel', 'creator', 'approver']);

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
        ]);
    }

    public function update(Request $r, Letter $letter)
    {
        if ($letter->status === 'approved') {
            return back()->with('err', 'نامه تاییدشده قابل ویرایش نیست (هش صحت‌سنجی باطل می‌شود). نامه جدید بسازید.');
        }
        $r->validate(['subject' => 'required|string|max:250', 'recipient' => 'required|string|max:250', 'body' => 'required|string']);
        $letter->update($r->only(['subject', 'recipient', 'body', 'attachment_note', 'letterhead_id', 'signature_id']) + ['status' => 'draft']);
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
        $letter->load(['letterhead', 'signature']);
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
