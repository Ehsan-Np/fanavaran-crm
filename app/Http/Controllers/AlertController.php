<?php

namespace App\Http\Controllers;

use App\Models\UserAlert;
use Illuminate\Http\Request;

/**
 * 🔔 مرکز اعلان داخلی (v5.49)
 *  - صفحه «اعلان‌های من»: فهرست کامل + خوانده/نخوانده + لینک مشاهده
 *  - شمارنده زنگوله: از لِی‌اوت خوانده می‌شود (AlertCenter::unreadCount)
 *  - تیک خواندن تکی/همه
 */
class AlertController extends Controller
{
    /** صفحه اعلان‌های من */
    public function index(Request $r)
    {
        $q = UserAlert::where('user_id', $r->user()->id)->orderByDesc('id');
        if ($r->input('filter') === 'unread') $q->whereNull('read_at');

        return view('alerts.index', [
            'alerts' => $q->paginate(30)->withQueryString(),
            'unread' => UserAlert::where('user_id', $r->user()->id)->whereNull('read_at')->count(),
            'filter' => $r->input('filter', 'all'),
        ]);
    }

    /** خواندن یک اعلان + هدایت به لینک آن (اگر دارد) */
    public function read(Request $r, UserAlert $alert)
    {
        abort_unless($alert->user_id === $r->user()->id, 403); // اعلان دیگران قابل خواندن نیست
        if (!$alert->read_at) $alert->update(['read_at' => now()]);
        if ($alert->url) return redirect($alert->url);
        return back();
    }

    /** خواندن همه اعلان‌ها */
    public function readAll(Request $r)
    {
        UserAlert::where('user_id', $r->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
        return back()->with('ok', 'همه اعلان‌ها خوانده‌شده علامت خوردند.');
    }

    /** حذف اعلان‌های خوانده‌شده (نظافت دستی) */
    public function clearRead(Request $r)
    {
        $n = UserAlert::where('user_id', $r->user()->id)->whereNotNull('read_at')->delete();
        return back()->with('ok', "{$n} اعلان خوانده‌شده حذف شد.");
    }

    /** شمارنده برای polling سبک (هر ۹۰ ثانیه از لِی‌اوت) — فقط JSON کوچک */
    public function count(Request $r)
    {
        return response()->json(['n' => \App\Services\AlertCenter::unreadCount($r->user()?->id)]);
    }
}
