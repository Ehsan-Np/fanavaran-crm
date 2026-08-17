<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\Fisherman;
use App\Models\Product;
use App\Models\WeighbridgeRecord;
use Morilog\Jalali\Jalalian;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * ایمپورت خروجی نرم‌افزار باسکول — دقیقاً مطابق فایل «02 - Gozaresh Buskool.csv»
 *
 * ستون‌ها (به ترتیب فایل نمونه):
 * 0 شماره قبض | 1 شماره قرارداد | 2 تاريخ | 3 ساعت | 4 خريدار | 5 کد فروشنده | 6 نام فروشنده
 * 7 کد کاميون | 8 شماره کاميون | 9 نام راننده | 10 کد کالا | 11 نام کالا | 12 بهاي هر تن
 * 13 مقصد | 14 توضيحات | 15 وزن کل | 16 وزن کاميون | 17 وزن کالا | 18 نحوه پرداخت
 * 19 قيمت کالا | 20 کرايه حمل/حق توزین | 21 بهاي کل | 22 عوارض | 23 تخفيف | 24 قابل پرداخت
 * 25 متصدي فروش | 26 تعداد چاپ | 27 عوارض ارزش افزوده | 28 ماليات ارزش افزوده
 * 29 زمان وزن پر | 30 زمان وزن خالي
 */
class WeighbridgeImportService
{
    /** کالاهایی که «ورودی» هستند (ماهی) — بقیه محصول خروجی محسوب می‌شوند */
    public const RAW_FISH_KEYWORDS = ['ساردین', 'مخلوط', 'شسته', 'ماهی', 'پره', 'کیلکا', 'متو'];
    public const OUTPUT_KEYWORDS = ['پودر', 'کود', 'روغن'];

    public static function import(string $path): array
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($ext === 'csv') {
            $rows = array_map('str_getcsv', file($path));
        } else {
            $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, true, false);
        }

        $saved = 0; $skipped = 0; $errors = [];

        foreach ($rows as $i => $row) {
            if ($i === 0) continue; // سطر عنوان
            $rowNum = $i + 1;
            $ticket = trim((string)($row[0] ?? ''));
            if ($ticket === '' || !is_numeric(AttendanceImportService::normalizeDigits($ticket))) continue;

            try {
                $jdate = AttendanceImportService::normalizeDigits(trim((string)($row[2] ?? '')));
                if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $jdate, $m)) {
                    $errors[] = "سطر $rowNum: تاریخ نامعتبر «{$jdate}»"; continue;
                }
                $date = (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon();

                // ----- صیاد (فروشنده) -----
                $sellerCode = trim((string)($row[5] ?? ''));
                $sellerName = trim((string)($row[6] ?? ''));
                $fisherman = null;
                if ($sellerName !== '' && !in_array($sellerName, ['متفرقه', '-'])) {
                    $fisherman = Fisherman::firstOrCreate(
                        ['name' => $sellerName],
                        ['code' => ($sellerCode !== '' && $sellerCode !== '0') ? $sellerCode : null]
                    );
                    if ($fisherman->code === null && $sellerCode !== '' && $sellerCode !== '0') {
                        $fisherman->update(['code' => $sellerCode]);
                    }
                }

                // ----- راننده -----
                $driverName = trim((string)($row[9] ?? ''));
                $truckNo = trim((string)($row[8] ?? ''));
                $truckCode = trim((string)($row[7] ?? ''));
                $driver = null;
                if ($driverName !== '' && !in_array($driverName, ['متفرقه', 'خودش', '-'])) {
                    $driver = Driver::firstOrCreate(
                        ['name' => $driverName],
                        ['plate' => $truckNo ?: null, 'code' => ($truckCode !== '' && $truckCode !== '0') ? $truckCode : null]
                    );
                    if (!$driver->plate && $truckNo) $driver->update(['plate' => $truckNo]);
                }

                // ----- کالا و جهت (ورودی/خروجی) -----
                $productName = trim((string)($row[11] ?? ''));
                $productCode = trim((string)($row[10] ?? ''));
                $direction = self::detectDirection($productName);
                $product = null;
                if ($productName !== '') {
                    $product = Product::firstOrCreate(
                        ['name' => $productName],
                        ['code' => $productCode ?: null, 'type' => $direction === 'in' ? 'raw_fish' : 'output']
                    );
                }

                WeighbridgeRecord::updateOrCreate(
                    ['ticket_no' => $ticket, 'date' => $date->toDateString()],
                    [
                        'contract_no' => trim((string)($row[1] ?? '')) ?: null,
                        'jdate' => $jdate,
                        'time' => trim((string)($row[3] ?? '')) ?: null,
                        'direction' => $direction,
                        'buyer' => trim((string)($row[4] ?? '')) ?: null,
                        'fisherman_id' => $fisherman?->id,
                        'seller_name' => $sellerName ?: null,
                        'driver_id' => $driver?->id,
                        'driver_name' => $driverName ?: null,
                        'truck_no' => $truckNo ?: null,
                        'product_id' => $product?->id,
                        'product_name' => $productName ?: null,
                        'price_per_ton' => self::num($row[12] ?? 0),
                        'destination' => trim((string)($row[13] ?? '')) ?: null,
                        'notes' => trim((string)($row[14] ?? '')) ?: null,
                        'gross_weight' => self::num($row[15] ?? 0),
                        'truck_weight' => self::num($row[16] ?? 0),
                        'net_weight' => self::num($row[17] ?? 0),
                        'payment_method' => trim((string)($row[18] ?? '')) ?: null,
                        'goods_price' => self::num($row[19] ?? 0),
                        'freight' => self::num($row[20] ?? 0),
                        'total_price' => self::num($row[21] ?? 0),
                        'tolls' => self::num($row[22] ?? 0),
                        'discount' => self::num($row[23] ?? 0),
                        'payable' => self::num($row[24] ?? 0),
                        'operator' => trim((string)($row[25] ?? '')) ?: null,
                        'vat' => self::num($row[28] ?? 0),
                        'full_weigh_time' => trim((string)($row[29] ?? '')) ?: null,
                        'empty_weigh_time' => trim((string)($row[30] ?? '')) ?: null,
                    ]
                );
                $saved++;
            } catch (\Throwable $e) {
                $errors[] = "سطر $rowNum: " . $e->getMessage();
            }
        }
        return ['saved' => $saved, 'skipped' => $skipped, 'errors' => $errors];
    }

    public static function detectDirection(string $productName): string
    {
        foreach (self::OUTPUT_KEYWORDS as $kw) {
            if (mb_strpos($productName, $kw) !== false) return 'out';
        }
        return 'in'; // پیش‌فرض: ماهی ورودی (مطابق فایل نمونه شما همه ورودی هستند)
    }

    private static function num($v): float
    {
        $v = AttendanceImportService::normalizeDigits(trim((string)$v));
        $v = str_replace([',', ' '], '', $v);
        return is_numeric($v) ? (float)$v : 0;
    }
}
