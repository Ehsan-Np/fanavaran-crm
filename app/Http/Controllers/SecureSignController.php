<?php

namespace App\Http\Controllers;

use App\Models\SecureSignature;
use App\Services\SecureSignService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * امضای مطمئن (v5.13) — امضای RSA اسناد پرریسک (قرارداد/تسویه/نامه/فاکتور)
 * با تایید مجدد رمز (شرط اراده انحصاری م۱۰) + اصالت‌سنجی عمومی /v/{token}
 */
class SecureSignController extends Controller
{
    /** نگاشت نوع سند مجاز → کلاس مدل */
    private const SIGNABLES = [
        'contract' => \App\Models\Contract::class,
        'settlement' => \App\Models\Settlement::class,
        'letter' => \App\Models\Letter::class,
        'invoice' => \App\Models\Invoice::class,
    ];

    /** صفحه مدیریت امضاهای مطمئن + کلید من */
    public function index(Request $r)
    {
        $sigs = SecureSignature::with('user')->orderByDesc('id')->paginate(25);
        $hasKeys = file_exists(storage_path('app/secure-keys/user-' . $r->user()->id . '.pub'));
        return view('secure-sign.index', ['sigs' => $sigs, 'hasKeys' => $hasKeys]);
    }

    /** تولید جفت کلید شخصی */
    public function generateKeys(Request $r)
    {
        SecureSignService::ensureKeys($r->user()->id);
        return back()->with('ok', 'جفت کلید RSA-2048 شخصی شما ساخته شد — کلید خصوصی رمزنگاری‌شده در سرور نگهداری می‌شود.');
    }

    /** امضای یک سند — با تایید مجدد رمز عبور */
    public function sign(Request $r)
    {
        $r->validate([
            'signable' => 'required|in:' . implode(',', array_keys(self::SIGNABLES)),
            'signable_id' => 'required|integer',
            'password' => 'required|string',
        ], [], ['password' => 'رمز عبور']);

        // شرط «ج» ماده ۱۰: احراز اراده انحصاری با رمز
        if (!Hash::check($r->password, $r->user()->password)) {
            return back()->with('err', 'رمز عبور برای تایید امضا صحیح نیست.');
        }

        $class = self::SIGNABLES[$r->signable];
        $model = $class::findOrFail($r->signable_id);

        // ضدتکرار: هر کاربر هر سند را یک بار
        $dup = SecureSignature::where('signable_type', $class)->where('signable_id', $model->id)
            ->where('user_id', $r->user()->id)->where('revoked', false)->first();
        if ($dup) return back()->with('err', 'شما قبلاً این سند را با امضای مطمئن امضا کرده‌اید.');

        $sig = SecureSignService::sign($model, SecureSignService::canonical($model), $r->user());
        \App\Services\AuditLogger::created($sig);

        return back()->with('ok', "سند با امضای مطمئن RSA-SHA256 امضا شد — کد اصالت‌سنجی: " . substr($sig->token, 0, 12) . '…');
    }

    /** ابطال امضا (فقط خود امضاکننده یا مدیر) */
    public function revoke(Request $r, SecureSignature $sig)
    {
        abort_unless($sig->user_id === $r->user()->id || $r->user()->hasPermission('*'), 403);
        $sig->update(['revoked' => true]);
        return back()->with('ok', 'امضا ابطال شد.');
    }

    /** اصالت‌سنجی عمومی — بدون لاگین */
    public function publicVerify(string $token)
    {
        $sig = SecureSignature::where('token', $token)->firstOrFail();
        $model = null;
        try { $model = $sig->signable_type::find($sig->signable_id); } catch (\Throwable) {}
        $result = $model
            ? SecureSignService::verify($sig, SecureSignService::canonical($model))
            : ['doc_intact' => false, 'sig_valid' => false, 'revoked' => (bool) $sig->revoked, 'overall' => false];

        return view('secure-sign.verify', ['sig' => $sig, 'result' => $result, 'docExists' => (bool) $model]);
    }
}
