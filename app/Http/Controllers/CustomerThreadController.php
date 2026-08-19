<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerThread;
use App\Models\CustomerThreadMessage;
use App\Models\Personnel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * ═══════════════════════════════════════════════════════════════
 *  صندوق گفتگوی مشتریان (v5.12) — جایگزین داخلی Chatwoot
 * ═══════════════════════════════════════════════════════════════
 *  هر گفتگو یک لینک عمومی توکن‌دار دارد که برای مشتری ارسال می‌شود؛
 *  مشتری بدون نصب هیچ برنامه‌ای، در مرورگر پیام می‌فرستد و پاسخ می‌گیرد.
 *  سمت شرکت: صندوق واحد با تخصیص به پرسنل، وضعیت باز/بسته و شمارنده
 *  پیام‌های خوانده‌نشده. لینک قابل ارسال با پیامک/واتساپ/تلگرام/بله است.
 */
class CustomerThreadController extends Controller
{
    public function index(Request $r)
    {
        $q = CustomerThread::with(['customer', 'assignee'])
            ->withCount(['messages as unread_count' => fn ($w) => $w->where('sender_type', 'customer')->whereNull('read_at')]);
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('search')) {
            $s = trim($r->search);
            $q->where(fn ($w) => $w->where('subject', 'like', "%$s%")->orWhere('guest_name', 'like', "%$s%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$s%")));
        }
        return view('customer-threads.index', [
            'threads' => $q->orderByDesc('last_message_at')->orderByDesc('id')->paginate(25)->withQueryString(),
            'customers' => Customer::orderBy('name')->get(['id', 'name']),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'first_name', 'last_name']),
            'stats' => [
                'open' => CustomerThread::where('status', 'open')->count(),
                'unread' => CustomerThreadMessage::where('sender_type', 'customer')->whereNull('read_at')->count(),
            ],
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'subject' => 'required|string|max:200',
            'customer_id' => 'nullable|exists:customers,id',
            'guest_name' => 'nullable|string|max:150',
            'guest_phone' => 'nullable|string|max:20',
            'first_message' => 'nullable|string|max:3000',
        ], [], ['subject' => 'موضوع']);
        if (empty($d['customer_id']) && empty($d['guest_name'])) {
            return back()->withErrors(['customer_id' => 'مشتری را انتخاب کنید یا نام مهمان را بنویسید.'])->withInput();
        }
        $thread = CustomerThread::create([
            'subject' => $d['subject'],
            'customer_id' => $d['customer_id'] ?? null,
            'guest_name' => $d['guest_name'] ?? null,
            'guest_phone' => $d['guest_phone'] ?? null,
            'token' => Str::random(48),
            'assigned_to' => $r->user()?->personnel_id,
            'last_message_at' => now(),
        ]);
        if (!empty($d['first_message'])) {
            CustomerThreadMessage::create([
                'thread_id' => $thread->id, 'sender_type' => 'staff',
                'personnel_id' => $r->user()?->personnel_id, 'body' => $d['first_message'],
            ]);
        }
        return redirect()->route('cthreads.show', $thread)
            ->with('ok', 'گفتگو ساخته شد — لینک عمومی را برای مشتری بفرستید.');
    }

    public function show(Request $r, CustomerThread $thread)
    {
        // خوانده‌شدن پیام‌های مشتری توسط تیم
        $thread->messages()->where('sender_type', 'customer')->whereNull('read_at')->update(['read_at' => now()]);
        return view('customer-threads.show', [
            'thread' => $thread->load(['customer', 'assignee', 'messages.personnel']),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'first_name', 'last_name']),
        ]);
    }

    public function reply(Request $r, CustomerThread $thread)
    {
        $r->validate(['body' => 'required|string|max:3000'], [], ['body' => 'متن پیام']);
        abort_if($thread->status === 'closed', 422, 'گفتگو بسته شده — ابتدا بازش کنید.');
        CustomerThreadMessage::create([
            'thread_id' => $thread->id, 'sender_type' => 'staff',
            'personnel_id' => $r->user()?->personnel_id, 'body' => $r->body,
        ]);
        $thread->update(['last_message_at' => now()]);
        return back()->with('ok', 'پاسخ ثبت شد — مشتری با همان لینک قبلی آن را می‌بیند.');
    }

    public function setStatus(Request $r, CustomerThread $thread)
    {
        $r->validate(['status' => 'required|in:open,closed']);
        $thread->update(['status' => $r->status]);
        return back()->with('ok', $r->status === 'closed' ? 'گفتگو بسته شد.' : 'گفتگو دوباره باز شد.');
    }

    public function assign(Request $r, CustomerThread $thread)
    {
        $r->validate(['assigned_to' => 'nullable|exists:personnel,id']);
        $thread->update(['assigned_to' => $r->assigned_to ?: null]);
        return back()->with('ok', 'مسئول گفتگو تغییر کرد.');
    }

    public function destroy(CustomerThread $thread)
    {
        \App\Services\AuditLogger::deleted($thread);
        $thread->delete();
        return redirect()->route('cthreads.index')->with('ok', 'گفتگو حذف شد.');
    }

    /* ═══════════ سمت مشتری — عمومی با توکن، بدون لاگین ═══════════ */

    public function publicView(string $token)
    {
        $thread = CustomerThread::where('token', $token)->firstOrFail();
        // خوانده‌شدن پیام‌های تیم توسط مشتری
        $thread->messages()->where('sender_type', 'staff')->whereNull('read_at')->update(['read_at' => now()]);
        return view('customer-threads.public', ['thread' => $thread->load('messages')]);
    }

    public function publicReply(Request $r, string $token)
    {
        $thread = CustomerThread::where('token', $token)->firstOrFail();
        abort_if($thread->status === 'closed', 422, 'این گفتگو بسته شده است.');
        $r->validate(['body' => 'required|string|max:3000']);
        // محدودیت نرخ: حداکثر ۲۰ پیام در ۱۰ دقیقه از هر گفتگو (ضد اسپم)
        $recent = CustomerThreadMessage::where('thread_id', $thread->id)
            ->where('sender_type', 'customer')->where('created_at', '>', now()->subMinutes(10))->count();
        abort_if($recent >= 20, 429, 'تعداد پیام‌ها زیاد است — چند دقیقه صبر کنید.');

        CustomerThreadMessage::create(['thread_id' => $thread->id, 'sender_type' => 'customer', 'body' => $r->body]);
        $thread->update(['last_message_at' => now()]);
        return back()->with('ok', 'پیام شما ثبت شد — کارشناسان ما پاسخ می‌دهند.');
    }
}
