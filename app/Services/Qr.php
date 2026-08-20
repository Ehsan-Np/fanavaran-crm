<?php

namespace App\Services;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * (v5.22) تولید بارکد QR سراسری برای فرم‌های چاپی —
 * هر فرم قابل چاپ (مرخصی/مساعده/وام/شناسنامه دستگاه/چک‌لیست/...) یک لینک
 * انحصاری آنلاین دارد که با اسکن بارکد بدون لاگین قابل رویت است.
 */
class Qr
{
    /** بارکد به‌صورت data URI (بدون نیاز به فایل/CDN — مناسب چاپ آفلاین) */
    public static function dataUri(string $url, int $scale = 4): string
    {
        $options = new QROptions(['outputBase64' => true, 'scale' => $scale, 'quietzoneSize' => 1]);
        return (new QRCode($options))->render($url);
    }
}
