<?php
namespace App\Services\Moadian;

use phpseclib3\Crypt\PublicKeyLoader;
use phpseclib3\Crypt\RSA;

/**
 * رمزنگاری سامانه مودیان طبق «دستورالعمل فنی نحوه اتصال به سامانه مودیان» (intamedia.ir):
 *
 *  ۱) امضای JWS (RFC 7515) با الگوریتم RS256:
 *     Header شامل x5c (زنجیره گواهی)، sigT (زمان امضا ISO-8601 UTC)،
 *     crit:["sigT"] و cty:"text/plain"
 *  ۲) رمزنگاری JWE (RFC 7516):
 *     alg = RSA-OAEP-256 (رمز کلید متقارن با کلید عمومی ۲۰۴۸/۴۰۹۶ بیتی سازمان)
 *     enc = A256GCM (رمز محتوا با AES-256-GCM، IV=96بیت، Tag=128بیت، AAD=هدر محافظت‌شده)
 */
class MoadianCrypto
{
    private string $privateKeyPem;
    private string $certificatePem;

    public function __construct(string $privateKeyPem, string $certificatePem = '')
    {
        $this->privateKeyPem = $privateKeyPem;
        $this->certificatePem = $certificatePem;
    }

    /* ---------- ابزار Base64URL ---------- */

    public static function b64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function b64urlDecode(string $data): string
    {
        $pad = strlen($data) % 4;
        if ($pad) $data .= str_repeat('=', 4 - $pad);
        return base64_decode(strtr($data, '-_', '+/'));
    }

    /** استخراج DER گواهی از PEM برای فیلد x5c */
    private function certX5c(): ?string
    {
        if (trim($this->certificatePem) === '') return null;
        $clean = preg_replace('/-----(BEGIN|END)[^-]+-----|\s+/', '', $this->certificatePem);
        return $clean ?: null;
    }

    /**
     * تولید JWS امضاشده با RS256
     * @param array $payload بدنه (مثلاً {nonce, clientId} برای توکن یا JSON کامل صورتحساب)
     */
    public function signJws(array $payload): string
    {
        $header = ['alg' => 'RS256', 'typ' => 'jose'];
        if ($x5c = $this->certX5c()) $header['x5c'] = [$x5c];
        $header['sigT'] = gmdate('Y-m-d\TH:i:s\Z'); // زمان امضا — ISO-8601 UTC
        $header['crit'] = ['sigT'];
        $header['cty']  = 'text/plain';

        $p = self::b64url(json_encode($header, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $b = self::b64url(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $key = openssl_pkey_get_private($this->privateKeyPem);
        if (!$key) throw new \RuntimeException('کلید خصوصی نامعتبر است — فایل PEM را بررسی کنید.');

        $signature = '';
        if (!openssl_sign($p . '.' . $b, $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('امضای دیجیتال ناموفق بود.');
        }

        return $p . '.' . $b . '.' . self::b64url($signature);
    }

    /**
     * رمزنگاری JWE: بسته صورتحساب امضاشده (JWS) با کلید عمومی سازمان رمز می‌شود.
     *
     * @param string $jws        صورتحساب امضاشده
     * @param string $serverPublicKey کلید عمومی سازمان (Base64 DER — از server-information)
     * @param string $keyId      شناسه کلید عمومی سازمان (kid)
     */
    public function encryptJwe(string $jws, string $serverPublicKey, string $keyId): string
    {
        // ۱) هدر محافظت‌شده
        $header = ['alg' => 'RSA-OAEP-256', 'enc' => 'A256GCM', 'kid' => $keyId];
        $protected = self::b64url(json_encode($header, JSON_UNESCAPED_SLASHES));

        // ۲) کلید متقارن ۲۵۶ بیتی (CEK) و IV ۹۶ بیتی
        $cek = random_bytes(32);
        $iv  = random_bytes(12);

        // ۳) رمز CEK با RSA-OAEP-SHA256 (کلید عمومی سازمان)
        $pem = $serverPublicKey;
        if (!str_contains($pem, 'BEGIN')) {
            $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split($serverPublicKey, 64, "\n") . "-----END PUBLIC KEY-----\n";
        }
        $rsa = PublicKeyLoader::loadPublicKey($pem)
            ->withPadding(RSA::ENCRYPTION_OAEP)
            ->withHash('sha256')
            ->withMGFHash('sha256');
        $encryptedKey = $rsa->encrypt($cek);

        // ۴) AAD = بایت‌های ASCII هدر محافظت‌شده (طبق RFC 7516)
        $aad = $protected;

        // ۵) رمز محتوا با AES-256-GCM
        $tag = '';
        $ciphertext = openssl_encrypt($jws, 'aes-256-gcm', $cek, OPENSSL_RAW_DATA, $iv, $tag, $aad, 16);
        if ($ciphertext === false) throw new \RuntimeException('رمزنگاری AES-GCM ناموفق بود.');

        // ۶) قالب فشرده JWE
        return implode('.', [
            $protected,
            self::b64url($encryptedKey),
            self::b64url($iv),
            self::b64url($ciphertext),
            self::b64url($tag),
        ]);
    }

    /** اعتبارسنجی سریع جفت کلید (بدون اتصال به سرور) */
    public static function validateKeyPair(string $privatePem): array
    {
        $key = @openssl_pkey_get_private($privatePem);
        if (!$key) return ['ok' => false, 'msg' => 'کلید خصوصی قابل خواندن نیست (قالب PEM نامعتبر).'];
        $details = openssl_pkey_get_details($key);
        $bits = $details['bits'] ?? 0;
        if (($details['type'] ?? -1) !== OPENSSL_KEYTYPE_RSA) {
            return ['ok' => false, 'msg' => 'کلید باید از نوع RSA باشد.'];
        }
        if ($bits < 2048) {
            return ['ok' => false, 'msg' => "طول کلید {$bits} بیت است — حداقل ۲۰۴۸ بیت الزامی است."];
        }
        return ['ok' => true, 'msg' => "کلید RSA {$bits} بیتی معتبر است."];
    }
}
