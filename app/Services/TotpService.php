<?php

namespace App\Services;

/**
 * 🔐 TOTP (RFC 6238) — ورود دومرحله‌ای بدون وابستگی خارجی
 * سازگار با Google Authenticator / Aegis / FreeOTP — گام ۳۰ ثانیه، ۶ رقم، SHA1
 */
class TotpService
{
    private const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** تولید کلید محرمانه جدید (Base32 — ۳۲ کاراکتر) */
    public static function generateSecret(): string
    {
        $s = '';
        for ($i = 0; $i < 32; $i++) $s .= self::BASE32[random_int(0, 31)];
        return $s;
    }

    /** آدرس otpauth برای QR (اسکن در اپ Authenticator) */
    public static function uri(string $secret, string $account, string $issuer = 'Fanavaran CRM'): string
    {
        return 'otpauth://totp/' . rawurlencode($issuer . ':' . $account)
            . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer) . '&algorithm=SHA1&digits=6&period=30';
    }

    /** اعتبارسنجی کد ۶ رقمی — با پنجره ±۱ گام (انحراف ساعت) */
    public static function verify(string $secret, string $code, int $window = 1): bool
    {
        $code = preg_replace('/\D/', '', PersianFileConverter::normalizeFa($code));
        if (strlen($code) !== 6) return false;
        $counter = (int) floor(time() / 30);
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals(self::code($secret, $counter + $i), $code)) return true;
        }
        return false;
    }

    /** محاسبه کد TOTP برای یک شمارنده */
    private static function code(string $secret, int $counter): string
    {
        $key = self::base32Decode($secret);
        $bin = pack('N*', 0) . pack('N*', $counter);
        $hash = hash_hmac('sha1', $bin, $key, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $value = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        ) % 1000000;
        return str_pad((string) $value, 6, '0', STR_PAD_LEFT);
    }

    private static function base32Decode(string $b32): string
    {
        $b32 = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $b32));
        $bits = '';
        foreach (str_split($b32) as $c) {
            $bits .= str_pad(decbin(strpos(self::BASE32, $c)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) $out .= chr(bindec($byte));
        }
        return $out;
    }
}
