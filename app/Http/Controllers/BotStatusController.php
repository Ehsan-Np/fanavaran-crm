<?php

namespace App\Http\Controllers;

use App\Models\BotStatus;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\ExpoVisitor;
use App\Models\Fisherman;
use App\Models\PartnerCompany;
use App\Models\Personnel;
use App\Models\Supplier;
use App\Services\BotStatusService;
use Illuminate\Http\Request;

/**
 * داشبورد وضعیت ربات‌های اطلاع‌رسانی — همه مخاطبین (پرسنل/صیاد/راننده/شرکت/نمایشگاه/مشتری/تامین‌کننده)
 */
class BotStatusController extends Controller
{
    public function index(Request $r)
    {
        $q = BotStatus::query();
        if ($r->filled('channel')) $q->where('channel', $r->channel);
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('type')) $q->where('subject_type', $r->type);

        $rows = $q->orderByDesc('updated_at')->paginate(50)->withQueryString();

        return view('notifications.bot-status', [
            'rows' => $rows,
            'stats' => BotStatusService::stats(),
            'channels' => BotStatus::CHANNELS,
            'types' => BotStatus::SUBJECT_TYPES,
            'statuses' => BotStatus::STATUSES,
            'subjects' => $this->subjectsForPicker(),
        ]);
    }

    /** ثبت/تغییر دستی وضعیت (تا زمان راه‌اندازی webhook خودکار) */
    public function set(Request $r)
    {
        $r->validate([
            'subject_type' => 'required|in:' . implode(',', array_keys(BotStatus::SUBJECT_TYPES)),
            'subject_id' => 'required|integer',
            'channel' => 'required|in:bale,telegram,rubika',
            'status' => 'required|in:invited,active,stopped',
            'chat_id' => 'nullable|string|max:60',
        ]);

        $type = $r->subject_type; $id = (int) $r->subject_id; $ch = $r->channel;

        $bs = match ($r->status) {
            'active' => BotStatusService::activated($type, $id, $ch, $r->chat_id),
            'stopped' => BotStatusService::stopped($type, $id, $ch, $r->boolean('notify_sms', true)),
            default => BotStatusService::invited($type, $id, $ch),
        };

        // همگام‌سازی با فیلدهای قدیمی مراجعین نمایشگاه
        if ($type === 'expo_visitor' && ($v = ExpoVisitor::find($id))) {
            $v->update([
                $ch . '_joined' => $bs->status === 'active',
                $ch . '_chat_id' => $bs->chat_id ?: $v->{$ch . '_chat_id'},
            ]);
        }

        $msg = match ($r->status) {
            'active' => 'وضعیت «فعال» ثبت شد.',
            'stopped' => 'وضعیت «متوقف» ثبت شد' . ($r->boolean('notify_sms', true) ? ' و پیامک هشدار فعال‌سازی مجدد ارسال گردید.' : '.'),
            default => 'وضعیت «دعوت‌شده» ثبت شد.',
        };
        return back()->with('ok', $msg);
    }

    public function destroy(BotStatus $botStatus)
    {
        $botStatus->delete();
        return back()->with('ok', 'رکورد وضعیت ربات حذف شد.');
    }

    /** فهرست مخاطبین برای انتخاب در فرم ثبت دستی */
    private function subjectsForPicker(): array
    {
        return [
            'personnel' => Personnel::where('status', 'active')->orderBy('first_name')->get()
                ->map(fn ($p) => ['id' => $p->id, 'name' => $p->full_name . ' (' . ($p->phone ?: 'بدون تلفن') . ')'])->values(),
            'fisherman' => Fisherman::orderBy('name')->get()
                ->map(fn ($f) => ['id' => $f->id, 'name' => $f->name . ' (' . ($f->phone ?: 'بدون تلفن') . ')'])->values(),
            'driver' => Driver::orderBy('name')->get()
                ->map(fn ($d) => ['id' => $d->id, 'name' => $d->name . ' (' . ($d->phone ?: 'بدون تلفن') . ')'])->values(),
            'partner_company' => PartnerCompany::orderBy('name')->get()
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name . ' (' . ($c->mobile ?: 'بدون موبایل') . ')'])->values(),
            'expo_visitor' => ExpoVisitor::orderByDesc('id')->get()
                ->map(fn ($v) => ['id' => $v->id, 'name' => $v->full_name . ' (' . ($v->phone ?: 'بدون تلفن') . ')'])->values(),
            'customer' => Customer::orderBy('name')->get()
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name . ' (' . ($c->mobile ?: 'بدون موبایل') . ')'])->values(),
            'supplier' => Supplier::orderBy('name')->get()
                ->map(fn ($s) => ['id' => $s->id, 'name' => $s->name . ' (' . ($s->mobile ?: 'بدون موبایل') . ')'])->values(),
        ];
    }
}
