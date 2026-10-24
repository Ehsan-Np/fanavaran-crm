<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\ChatSetting;
use App\Models\ChatRoom;
use App\Models\Personnel;
use Illuminate\Http\Request;

/**
 * چت گروهی و خصوصی — پیام‌ها فقط برای اعضای همان اتاق قابل مشاهده است.
 * ویرایش پیام متن قبلی را حفظ می‌کند (نمایش خط‌خورده).
 *
 * نکته: در نسخه فعلی «کاربر جاری» با انتخابگر پرسنل شبیه‌سازی می‌شود (?as=ID)
 * تا جریان کامل چت بدون سیستم لاگین قابل تست باشد. با فعال شدن احراز هویت،
 * viewer از auth()->user()->personnel_id خوانده می‌شود.
 */
class ChatController extends Controller
{
    private function viewer(Request $r): Personnel
    {
        /* امنیت: کاربر جاری همیشه از حساب لاگین‌شده تعیین می‌شود —
         * پارامتر ?as= حذف شد (حفره جعل هویت). فقط مدیر سامانه برای
         * پشتیبانی می‌تواند موقتاً از دید عضو دیگری وارد شود. */
        $user = $r->user();
        $p = null;
        if ($user?->personnel_id) $p = Personnel::find($user->personnel_id);
        if ($user && $user->hasPermission('*') && $r->filled('as')) {
            $p = Personnel::find((int) $r->input('as')) ?: $p;
        }
        abort_unless($p, 403, 'حساب کاربری شما به پرونده پرسنلی متصل نیست.');
        // وضعیت آنلاین: هر فعالیت چت = دیده‌شدن
        $p->timestamps = false;
        $p->forceFill(['last_seen_at' => now()])->saveQuietly();
        $p->timestamps = true;
        return $p;
    }

    /** (v5.14) مدیریت گفتگو فقط توسط «شخص ایجادکننده» یا مدیر سامانه —
     * نقش admin عضویت دیگر کافی نیست (درخواست صریح کارفرما) */
    private function canManageRoom(Request $r, ChatRoom $room, Personnel $me): bool
    {
        if ($r->user()?->hasPermission('*')) return true;
        // سازنده گفتگو: created_by یا نقش owner
        if ((int) $room->created_by === (int) $me->id) return true;
        $member = $room->members()->where('personnel_id', $me->id)->first();
        return $member && $member->role === 'owner';
    }

    /** (v5.14) آیا کاربر مجاز به «ساخت گروه جدید» است؟ فقط مدیران (نه پرسنل عادی) */
    private function canCreateGroup(Request $r): bool
    {
        $u = $r->user();
        return $u && ($u->hasPermission('*') || $u->hasPermission('chat.manage')
            || $u->hasPermission('personnel.manage') || $u->hasPermission('users.manage'));
    }

    public function index(Request $r)
    {
        $me = $this->viewer($r);
        $rooms = ChatRoom::with(['members.personnel', 'messages' => fn($q) => $q->latest()->limit(1)])
            ->whereHas('members', fn($q) => $q->where('personnel_id', $me->id))
            ->where('active', 1)->latest('updated_at')->get();

        return view('chat.index', [
            'canCreateGroup' => $this->canCreateGroup($r),
            'me' => $me,
            'rooms' => $rooms,
            'allPersonnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
        ]);
    }

    public function show(Request $r, ChatRoom $room)
    {
        $me = $this->viewer($r);
        abort_unless($room->members->contains('personnel_id', $me->id), 403, 'شما عضو این گفتگو نیستید.');

        $room->load(['members.personnel']);
        $messages = $room->messages()->with(['sender', 'revisions', 'replyTo.sender'])
            ->orderBy('id')->limit(300)->get();

        // به‌روزرسانی آخرین بازدید
        $room->members()->where('personnel_id', $me->id)->update(['last_read_at' => now()]);

        $msgIds = $messages->pluck('id');

        return view('chat.room', [
            'me' => $me, 'room' => $room, 'messages' => $messages,
            'allPersonnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'myStars' => \App\Models\ChatMessageStar::myStars($me->id, $msgIds),   // ⭐ نشان‌شده‌های من
            'pinnedIds' => \App\Models\ChatMessageStar::pinnedIn($msgIds),          // 📌 سنجاق‌های گروه
        ]);
    }

    /** ⚡ شناسه آخرین پیام گفتگو — برای بروزرسانی زنده سبک (v5.21) */
    public function lastId(Request $r, ChatRoom $room)
    {
        $me = $this->viewer($r);
        abort_unless($room->members->contains('personnel_id', $me->id), 403);
        return response()->json(['last_id' => (int) ($room->messages()->max('id') ?? 0)]);
    }

    /** ⭐ ستاره/برداشتن ستاره پیام (شخصی) */
    public function toggleStar(Request $r, ChatMessage $message)
    {
        $me = $this->viewer($r);
        abort_unless($message->room && $message->room->members->contains('personnel_id', $me->id), 403);

        $existing = \App\Models\ChatMessageStar::where('message_id', $message->id)
            ->where('personnel_id', $me->id)->where('kind', 'star')->first();
        $existing ? $existing->delete()
                  : \App\Models\ChatMessageStar::create(['message_id' => $message->id, 'personnel_id' => $me->id, 'kind' => 'star']);

        return back()->with('ok', $existing ? 'ستاره برداشته شد.' : '⭐ پیام نشان شد.');
    }

    /** 📌 سنجاق/برداشتن سنجاق پیام در گروه (فقط مدیر گفتگو) */
    public function togglePin(Request $r, ChatMessage $message)
    {
        $me = $this->viewer($r);
        $room = $message->room;
        abort_unless($room && $this->canManageRoom($r, $room, $me), 403, 'فقط مدیر گفتگو می‌تواند پیام سنجاق کند.');

        $existing = \App\Models\ChatMessageStar::where('message_id', $message->id)->where('kind', 'pin')->first();
        $existing ? $existing->delete()
                  : \App\Models\ChatMessageStar::create(['message_id' => $message->id, 'personnel_id' => $me->id, 'kind' => 'pin']);

        return back()->with('ok', $existing ? 'سنجاق برداشته شد.' : '📌 پیام سنجاق شد.');
    }

    public function storeGroup(Request $r)
    {
        $me = $this->viewer($r);
        abort_unless($this->canCreateGroup($r), 403, 'فقط مدیران می‌توانند گروه گفتگو بسازند.');
        $r->validate(['name' => 'required|string|max:150', 'member_ids' => 'required|array|min:1']);
        $room = ChatRoom::create([
            'type' => 'group', 'name' => $r->name,
            'description' => $r->description, 'created_by' => $me->id,
        ]);
        $room->members()->create(['personnel_id' => $me->id, 'role' => 'owner']);
        foreach ($r->member_ids as $pid) {
            if ((int)$pid !== $me->id) {
                $room->members()->firstOrCreate(['personnel_id' => (int)$pid], ['role' => 'member']);
            }
        }
        return redirect()->route('chat.show', $room)->with('ok', 'گروه «' . $r->name . '» ساخته شد.');
    }

    public function startPrivate(Request $r)
    {
        $me = $this->viewer($r);
        $r->validate(['personnel_id' => 'required|exists:personnel,id']);
        $room = ChatRoom::privateBetween($me->id, (int)$r->personnel_id);
        return redirect()->route('chat.show', $room);
    }

    public function send(Request $r, ChatRoom $room)
    {
        $me = $this->viewer($r);
        abort_unless($room->members()->where('personnel_id', $me->id)->exists(), 403);
        /* 🛡 (v5.49) سخت‌گیری آپلود چت: سقف حجم از تنظیمات (file_chat_max_mb) +
         * بلاک پسوندهای اجرایی (php/phtml/…) — قبلاً هر فایلی بدون محدودیت مجاز بود */
        $maxKb = max(1, (int) \App\Http\Controllers\SettingsController::adv('file_chat_max_mb')) * 1024;
        $r->validate(['body' => 'nullable|string|max:4000', 'attachment' => "nullable|file|max:{$maxKb}"]);
        if ($r->hasFile('attachment')) {
            $ext = strtolower((string) $r->file('attachment')->getClientOriginalExtension());
            if (in_array($ext, ['php', 'php3', 'php4', 'php5', 'php7', 'phtml', 'phar', 'cgi', 'pl', 'sh', 'htaccess', 'exe', 'bat', 'com'])) {
                return back()->withErrors(['attachment' => 'این نوع فایل به دلایل امنیتی قابل ارسال نیست.']);
            }
        }
        if (!$r->filled('body') && !$r->hasFile('attachment')) {
            return back()->withErrors(['body' => 'متن پیام یا فایل الزامی است.']);
        }

        $data = ['sender_id' => $me->id, 'body' => $r->body, 'reply_to' => $r->reply_to];
        if ($r->hasFile('attachment')) {
            $file = $r->file('attachment');
            $settings = ChatSetting::get();
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
            $mime = $file->getMimeType() ?? '';
            // تشخیص نوع بر اساس mime + fallback با پسوند (برخی فرمت‌ها mime عمومی دارند)
            $kind = str_starts_with($mime, 'image/') ? 'image'
                : (str_starts_with($mime, 'video/') ? 'video'
                : (str_starts_with($mime, 'audio/') || $mime === 'application/ogg' ? 'audio' : 'file'));
            if ($kind === 'file') {
                if (in_array($ext, $settings->extFor('audio'))) $kind = 'audio';
                elseif (in_array($ext, $settings->extFor('video'))) $kind = 'video';
                elseif (in_array($ext, $settings->extFor('image'))) $kind = 'image';
            }
            // کنترل فرمت مجاز
            if (!in_array($ext, $settings->extFor($kind))) {
                return back()->withErrors(['attachment' => "فرمت «{$ext}» مجاز نیست. فرمت‌های مجاز " . ['image'=>'عکس','audio'=>'صوت','video'=>'ویدیو','file'=>'فایل'][$kind] . ': ' . implode('، ', $settings->extFor($kind))]);
            }
            // کنترل حجم مجاز
            $sizeKb = (int)ceil($file->getSize() / 1024);
            $maxKb = $settings->maxKbFor($kind);
            if ($sizeKb > $maxKb) {
                return back()->withErrors(['attachment' => 'حجم فایل (' . round($sizeKb/1024, 1) . 'MB) بیش از سقف مجاز ' . ['image'=>'عکس','audio'=>'صوت','video'=>'ویدیو','file'=>'فایل'][$kind] . ' (' . round($maxKb/1024, 1) . 'MB) است.']);
            }
            $data['attachment_path'] = $file->store('chat', 'public');
            $data['attachment_name'] = $file->getClientOriginalName();
            $data['attachment_type'] = $kind;
            $data['attachment_size_kb'] = $sizeKb;
            $data['attachment_mime'] = $mime;
        }
        $room->messages()->create($data);
        $room->touch();
        return redirect()->route('chat.show', $room);
    }

    /** ویرایش پیام — متن قبلی در تاریخچه حفظ و خط‌خورده نمایش داده می‌شود */
    public function edit(Request $r, ChatMessage $message)
    {
        $me = $this->viewer($r);
        abort_unless($message->sender_id === $me->id, 403, 'فقط فرستنده می‌تواند پیام را ویرایش کند.');
        $r->validate(['body' => 'required|string|max:4000']);
        $message->editBody($r->body);
        return back()->with('ok', 'پیام ویرایش شد — متن قبلی در تاریخچه حفظ شد.');
    }

    /** حذف نرم — پیام «حذف شده» نمایش داده می‌شود ولی داده باقی می‌ماند */
    public function delete(Request $r, ChatMessage $message)
    {
        $me = $this->viewer($r);
        abort_unless($message->sender_id === $me->id, 403);
        $message->update(['is_deleted' => true]);
        return back()->with('ok', 'پیام حذف شد (سابقه در دیتابیس حفظ است).');
    }

    /* ---------- مدیریت اعضای گروه ---------- */

    public function addMember(Request $r, ChatRoom $room)
    {
        $me = $this->viewer($r);
        abort_unless($room->type === 'group', 400);
        abort_unless($this->canManageRoom($r, $room, $me), 403, 'فقط مدیر گروه می‌تواند عضو اضافه کند.');
        $r->validate(['personnel_id' => 'required|exists:personnel,id']);
        $room->members()->firstOrCreate(['personnel_id' => (int)$r->personnel_id], ['role' => 'member']);
        return back()->with('ok', 'عضو جدید اضافه شد.');
    }

    public function removeMember(Request $r, ChatRoom $room, int $personnelId)
    {
        $me = $this->viewer($r);
        // خروج خودخواسته آزاد است؛ حذف دیگران فقط مدیر گروه/مدیر سامانه
        if ($personnelId !== $me->id) {
            abort_unless($this->canManageRoom($r, $room, $me), 403, 'فقط مدیر گروه می‌تواند عضو حذف کند.');
        }
        $room->members()->where('personnel_id', $personnelId)->delete();
        return back()->with('ok', $personnelId === $me->id ? 'از گروه خارج شدید.' : 'عضو از گروه حذف شد.');
    }

    /** تنظیمات آپلود چت — فقط مدیر */
    public function settings(Request $r)
    {
        abort_unless($r->user()?->hasPermission('users.manage') || $r->user()?->hasPermission('*'), 403);
        return view('chat.settings', ['s' => ChatSetting::get()]);
    }

    public function saveSettings(Request $r)
    {
        abort_unless($r->user()?->hasPermission('users.manage') || $r->user()?->hasPermission('*'), 403);
        $s = ChatSetting::get();
        $s->update([
            'max_image_kb' => max(64, (int)$r->input('max_image_kb', 5120)),
            'max_audio_kb' => max(64, (int)$r->input('max_audio_kb', 10240)),
            'max_video_kb' => max(64, (int)$r->input('max_video_kb', 30720)),
            'max_file_kb' => max(64, (int)$r->input('max_file_kb', 20480)),
            'allowed_image_ext' => $r->input('allowed_image_ext'),
            'allowed_audio_ext' => $r->input('allowed_audio_ext'),
            'allowed_video_ext' => $r->input('allowed_video_ext'),
            'allowed_file_ext' => $r->input('allowed_file_ext'),
            'voice_enabled' => $r->boolean('voice_enabled'),
        ]);
        return back()->with('ok', 'تنظیمات آپلود چت ذخیره شد.');
    }

    public function destroyRoom(Request $r, ChatRoom $room)
    {
        $me = $this->viewer($r);
        abort_unless($this->canManageRoom($r, $room, $me), 403, 'فقط مدیر گروه می‌تواند گفتگو را بایگانی کند.');
        $room->update(['active' => false]);
        return redirect()->route('chat.index')->with('ok', 'گفتگو بایگانی شد (پیام‌ها حفظ می‌شوند).');
    }
}
