<?php

namespace App\Http\Controllers;

use App\Models\SystemUpdate;
use App\Services\UpdateService;
use Illuminate\Http\Request;

/**
 * بروزرسانی آنلاین سامانه با لینک مستقیم ZIP
 */
class UpdateController extends Controller
{
    public function index()
    {
        return view('updates.index', [
            'updates' => SystemUpdate::orderByDesc('id')->limit(20)->get(),
            'currentVersion' => UpdateService::currentVersion(),
            'pending' => SystemUpdate::where('status', 'downloaded')->latest('id')->first(),
            'maxSizeMb' => round(UpdateService::MAX_SIZE / 1048576),
        ]);
    }

    /** مرحله ۱: دانلود از لینک */
    public function download(Request $r)
    {
        $r->validate([
            'url' => 'required|url|max:600',
        ], [], ['url' => 'لینک فایل ZIP']);

        $url = trim($r->url);
        if (!preg_match('#^https?://#i', $url)) {
            return back()->with('err', 'لینک باید با http:// یا https:// شروع شود.');
        }

        // جلوگیری از اجرای هم‌زمان دو بروزرسانی
        if (SystemUpdate::whereIn('status', ['downloading', 'applying'])->where('created_at', '>', now()->subMinutes(15))->exists()) {
            return back()->with('err', 'یک بروزرسانی در حال اجراست — چند دقیقه صبر کنید.');
        }

        $update = SystemUpdate::create(['url' => $url, 'started_by' => $r->user()?->id]);
        $ok = UpdateService::download($update);

        return $ok
            ? redirect()->route('updates.index')->with('ok', 'فایل بروزرسانی دانلود و اعتبارسنجی شد ✓ — حالا «اعمال بروزرسانی» را بزنید.')
            : redirect()->route('updates.index')->with('err', 'دانلود ناموفق بود — گزارش را در جدول پایین ببینید.');
    }

    /** مرحله ۲: اعمال بروزرسانی (با تایید صریح) */
    public function apply(Request $r, SystemUpdate $update)
    {
        if ($update->status !== 'downloaded') {
            return back()->with('err', 'این بروزرسانی در وضعیت قابل اعمال نیست.');
        }
        if (!$r->boolean('confirm')) {
            return back()->with('err', 'برای اعمال بروزرسانی باید تیک تایید را بزنید.');
        }

        @set_time_limit(600);
        $ok = UpdateService::apply($update);

        return $ok
            ? redirect()->route('updates.index')->with('ok', '🎉 سامانه با موفقیت به نسخه جدید بروزرسانی شد. داده‌های شما دست‌نخورده است.')
            : redirect()->route('updates.index')->with('err', 'اعمال بروزرسانی ناموفق بود — گزارش را ببینید. بک‌آپ خودکار در بخش بک‌آپ‌گیری موجود است.');
    }

    /** حذف رکورد/فایل بروزرسانی */
    public function destroy(SystemUpdate $update)
    {
        if ($update->filename) @unlink($update->filePath());
        $update->delete();
        return back()->with('ok', 'رکورد بروزرسانی حذف شد.');
    }

    /** مشاهده گزارش کامل یک بروزرسانی */
    public function log(SystemUpdate $update)
    {
        return response($update->log ?: 'بدون گزارش', 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
