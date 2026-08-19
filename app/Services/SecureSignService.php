<?php

namespace App\Services;

use App\Models\SecureSignature;
use Illuminate\Support\Str;
use Morilog\Jalali\Jalalian;

/**
 * ═══════════════════════════════════════════════════════════════
 *  امضای مطمئن (v5.13) — ماده ۱۰ قانون تجارت الکترونیکی
 * ═══════════════════════════════════════════════════════════════
 *  شرایط ماده ۱۰ و پیاده‌سازی هرکدام:
 *   الف) نسبت به امضاکننده منحصربه‌فرد باشد ← جفت کلید RSA-2048
 *        اختصاصی هر کاربر (تولید و نگهداری در سرور، خصوصی رمزشده با APP_KEY)
 *   ب) هویت امضاکننده را معلوم کند ← کلید به حساب احرازشده کاربر گره
 *        خورده و گواهی داخلی شامل نام/کدملی صادر می‌شود
 *   ج) توسط امضاکننده یا تحت اراده انحصاری وی صادر شود ← امضا فقط
 *        پس از تایید مجدد رمز عبور کاربر انجام می‌شود
 *   د) به نحوی به داده‌پیام متصل شود که هر تغییری کشف‌پذیر باشد ←
 *        امضای RSA-SHA256 روی هش سند؛ هر تغییر سند = ابطال خودکار
 *
 *  ⚠ برای هم‌ارزی «قانونی کامل» با امضای مطمئن، گواهی از مراکز میانی
 *  دولتی (GICA) لازم است؛ این سرویس زیرساخت فنی معادل را فراهم می‌کند
 *  و فیلد cert_serial برای اتصال گواهی رسمی آماده است.
 */
class SecureSignService
{
    /** مسیر نگهداری کلیدهای کاربران (خارج از public) */
    private static function keyDir(): string
    {
        $dir = storage_path('app/secure-keys');
        if (!is_dir($dir)) { @mkdir($dir, 0700, true); @file_put_contents($dir . '/.htaccess', 'Deny from all'); }
        return $dir;
    }

    /** تولید (یا بازیابی) جفت کلید RSA-2048 کاربر — خصوصی رمزشده با APP_KEY */
    public static function ensureKeys(int $userId): array
    {
        $privPath = self::keyDir() . "/user-$userId.key.enc";
        $pubPath = self::keyDir() . "/user-$userId.pub";

        if (file_exists($privPath) && file_exists($pubPath)) {
            return ['private' => decrypt(file_get_contents($privPath)), 'public' => file_get_contents($pubPath)];
        }

        $res = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($res, $privateKey);
        $publicKey = openssl_pkey_get_details($res)['key'];

        file_put_contents($privPath, encrypt($privateKey));
        @chmod($privPath, 0600);
        file_put_contents($pubPath, $publicKey);
        return ['private' => $privateKey, 'public' => $publicKey];
    }

    /**
     * امضای مطمئن یک سند — پس از تایید رمز کاربر (شرط «ج» ماده ۱۰)
     * @param string $docContent  محتوای متعارف سند (canonical) که هش می‌شود
     */
    public static function sign($signable, string $docContent, \App\Models\User $user): SecureSignature
    {
        $keys = self::ensureKeys($user->id);
        $hash = hash('sha256', $docContent);

        openssl_sign($hash, $signature, $keys['private'], OPENSSL_ALGO_SHA256);

        return SecureSignature::create([
            'signable_type' => get_class($signable),
            'signable_id' => $signable->id,
            'user_id' => $user->id,
            'signer_name' => $user->name,
            'algorithm' => 'RSA-SHA256',
            'doc_hash' => $hash,
            'signature_b64' => base64_encode($signature),
            'jdatetime' => Jalalian::now()->format('Y/m/d H:i:s'),
            'token' => Str::random(48),
        ]);
    }

    /**
     * راستی‌آزمایی امضا در برابر «محتوای فعلی» سند:
     *  - سند تغییر کرده؟ (هش فعلی ≠ هش امضاشده) ← شرط «د»
     *  - امضا با کلید عمومی امضاکننده معتبر است؟
     */
    public static function verify(SecureSignature $sig, string $currentContent): array
    {
        $currentHash = hash('sha256', $currentContent);
        $docIntact = hash_equals($sig->doc_hash, $currentHash);

        $sigValid = false;
        $pubPath = self::keyDir() . "/user-{$sig->user_id}.pub";
        if (file_exists($pubPath)) {
            $sigValid = openssl_verify($sig->doc_hash, base64_decode($sig->signature_b64),
                file_get_contents($pubPath), OPENSSL_ALGO_SHA256) === 1;
        }

        return [
            'doc_intact' => $docIntact,     // سند دست‌نخورده است
            'sig_valid' => $sigValid,        // امضا از کلید امضاکننده است
            'revoked' => (bool) $sig->revoked,
            'overall' => $docIntact && $sigValid && !$sig->revoked,
        ];
    }

    /** محتوای متعارف اسناد پشتیبانی‌شده (برای هش پایدار) */
    public static function canonical($model): string
    {
        return match (get_class($model)) {
            \App\Models\Contract::class => implode('|', [
                'contract', $model->id, $model->personnel_id, $model->start_jdate ?? '',
                $model->end_jdate ?? '', $model->daily_wage ?? '', md5((string) $model->body),
            ]),
            \App\Models\Settlement::class => implode('|', [
                'settlement', $model->id, $model->personnel_id, $model->total_amount ?? '', $model->jdate ?? '',
            ]),
            \App\Models\Letter::class => implode('|', [
                'letter', $model->id, $model->letter_no, md5((string) $model->body),
            ]),
            \App\Models\Invoice::class => implode('|', [
                'invoice', $model->id, $model->invoice_no, $model->grand_total, $model->jdate,
            ]),
            default => get_class($model) . '|' . $model->id . '|' . md5(json_encode($model->getAttributes())),
        };
    }
}
