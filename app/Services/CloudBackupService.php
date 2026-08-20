<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Backup;

/**
 * ☁️ آپلود بک‌آپ به فضای ابری سازگار با S3 (آروان‌کلاد / لیارا / پارس‌پک) —
 * پیاده‌سازی مستقیم AWS Signature V4 با cURL (بدون وابستگی جدید — مناسب هاست اشتراکی).
 *
 * تنظیمات (تنظیمات ← بک‌آپ): cloud_endpoint / cloud_bucket / cloud_key / cloud_secret / cloud_enabled
 */
class CloudBackupService
{
    public static function isConfigured(): bool
    {
        return AppSetting::get('backup_cloud_enabled', '0') === '1'
            && AppSetting::get('backup_cloud_endpoint') && AppSetting::get('backup_cloud_bucket')
            && AppSetting::get('backup_cloud_key') && AppSetting::get('backup_cloud_secret');
    }

    /** آپلود فایل بک‌آپ — خروجی: [ok, message] */
    public static function upload(Backup $backup): array
    {
        if (!self::isConfigured()) return [false, 'تنظیمات ابری کامل نیست.'];
        $path = storage_path('app/' . $backup->disk_path);
        if (!is_file($path)) return [false, 'فایل بک‌آپ یافت نشد.'];

        $endpoint = rtrim((string) AppSetting::get('backup_cloud_endpoint'), '/'); // مثل https://s3.ir-thr-at1.arvanstorage.ir
        $bucket   = (string) AppSetting::get('backup_cloud_bucket');
        $key      = (string) AppSetting::get('backup_cloud_key');
        $secret   = (string) AppSetting::get('backup_cloud_secret');
        $region   = (string) (AppSetting::get('backup_cloud_region') ?: 'us-east-1');
        $object   = 'crm-backups/' . $backup->filename;

        $host = parse_url($endpoint, PHP_URL_HOST);
        $url = "{$endpoint}/{$bucket}/{$object}";
        $payloadHash = hash_file('sha256', $path);
        $amzDate = gmdate('Ymd\THis\Z');
        $date = gmdate('Ymd');

        // AWS SigV4
        $canonicalHeaders = "host:{$host}\nx-amz-content-sha256:{$payloadHash}\nx-amz-date:{$amzDate}\n";
        $signedHeaders = 'host;x-amz-content-sha256;x-amz-date';
        $canonicalRequest = "PUT\n/{$bucket}/{$object}\n\n{$canonicalHeaders}\n{$signedHeaders}\n{$payloadHash}";
        $scope = "{$date}/{$region}/s3/aws4_request";
        $stringToSign = "AWS4-HMAC-SHA256\n{$amzDate}\n{$scope}\n" . hash('sha256', $canonicalRequest);
        $kSigning = hash_hmac('sha256', 'aws4_request',
            hash_hmac('sha256', 's3', hash_hmac('sha256', $region, hash_hmac('sha256', $date, 'AWS4' . $secret, true), true), true), true);
        $signature = hash_hmac('sha256', $stringToSign, $kSigning);
        $auth = "AWS4-HMAC-SHA256 Credential={$key}/{$scope}, SignedHeaders={$signedHeaders}, Signature={$signature}";

        $fh = fopen($path, 'rb');
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_PUT => true, CURLOPT_INFILE => $fh, CURLOPT_INFILESIZE => filesize($path),
            CURLOPT_HTTPHEADER => ["Host: {$host}", "x-amz-content-sha256: {$payloadHash}", "x-amz-date: {$amzDate}", "Authorization: {$auth}"],
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 300,
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        fclose($fh);

        if ($code >= 200 && $code < 300) {
            $backup->update(['log' => trim(($backup->log ?? '') . "\n☁️ آپلود ابری موفق: {$object}")]);
            return [true, "آپلود ابری موفق ({$object})"];
        }
        return [false, "خطای آپلود ابری: HTTP {$code} " . ($err ?: substr((string) $res, 0, 150))];
    }
}
