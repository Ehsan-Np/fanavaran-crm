<?php

namespace App\Services;

use App\Models\Supplier;
use App\Models\Customer;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * اکسل خرید و تامین + مشتریان
 */
class ProcurementExcelService
{
    private static function newSheet(string $title): array
    {
        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle(mb_substr($title, 0, 31));
        return [$ss, $sheet];
    }

    private static function styleHeader($sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
    }

    /* ================= تامین‌کنندگان ================= */

    public static function suppliersTemplate(string $savePath): void
    {
        [$ss, $sheet] = self::newSheet('تامین‌کنندگان');
        $headers = ['نام فروشگاه/شخص/شرکت *', 'نوع (فروشگاه/شخص/شرکت)', 'شخص رابط', 'تلفن ثابت', 'موبایل',
            'شهر', 'آدرس', 'ساعت کاری', 'لینک نشان', 'لینک بلد', 'لینک گوگل‌مپ', 'وب‌سایت',
            'اطلاعات حساب/کارت', 'اقلام قابل تهیه (با ; جدا کنید)', 'توضیحات'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray([
            ['ابزار یراق جاسک', 'فروشگاه', 'حسین احمدی', '07642520000', '09171112233', 'بندرجاسک',
                'بلوار امام، جنب بانک ملی', 'شنبه تا پنجشنبه ۸ تا ۱۳ و ۱۶ تا ۲۱',
                'https://nshn.ir/abc123', 'https://balad.ir/p/xyz', 'https://maps.app.goo.gl/abc', '',
                '6037-9911-2233-4455 بانک ملی', 'پیچ و مهره; الکترود; تسمه B-44; بلبرینگ', 'تحویل فوری دارد'],
        ], null, 'A2');
        self::styleHeader($sheet, 'A1:O1');
        foreach (range(1, 15) as $ci) $sheet->getColumnDimensionByColumn($ci)->setAutoSize(true);
        (new Xlsx($ss))->save($savePath);
    }

    public static function importSuppliers(string $path): array
    {
        $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, true, false);
        $saved = 0; $updated = 0; $items = 0; $errors = [];
        $kindMap = ['فروشگاه' => 'store', 'شخص' => 'person', 'شرکت' => 'company'];

        foreach ($rows as $i => $row) {
            if ($i === 0) continue;
            $rowNum = $i + 1;
            $name = ContactExcelService::fixChars($row[0] ?? '');
            if ($name === '') continue;
            $mobile = ContactExcelService::normalizePhone($row[4] ?? '');

            try {
                $existing = null;
                if ($mobile !== '') $existing = Supplier::where('mobile', $mobile)->first();
                if (!$existing) {
                    $norm = ContactExcelService::normalizeName($name);
                    $existing = Supplier::all()->first(fn ($s) => ContactExcelService::normalizeName($s->name) === $norm);
                }

                $data = [
                    'name' => $name,
                    'kind' => $kindMap[trim((string) ($row[1] ?? ''))] ?? 'store',
                    'contact_person' => trim((string) ($row[2] ?? '')) ?: null,
                    'phone' => AttendanceImportService::normalizeDigits(trim((string) ($row[3] ?? ''))) ?: null,
                    'mobile' => $mobile ?: null,
                    'city' => trim((string) ($row[5] ?? '')) ?: null,
                    'address' => trim((string) ($row[6] ?? '')) ?: null,
                    'working_hours' => trim((string) ($row[7] ?? '')) ?: null,
                    'neshan_link' => trim((string) ($row[8] ?? '')) ?: null,
                    'balad_link' => trim((string) ($row[9] ?? '')) ?: null,
                    'google_link' => trim((string) ($row[10] ?? '')) ?: null,
                    'website' => trim((string) ($row[11] ?? '')) ?: null,
                    'bank_info' => trim((string) ($row[12] ?? '')) ?: null,
                    'notes' => trim((string) ($row[14] ?? '')) ?: null,
                ];

                if ($existing) {
                    $upd = array_filter($data, fn ($v) => $v !== null && $v !== '');
                    if (trim((string) ($row[1] ?? '')) === '') unset($upd['kind']);
                    $existing->update($upd);
                    $supplier = $existing; $updated++;
                } else {
                    $supplier = Supplier::create($data); $saved++;
                }

                // اقلام قابل تهیه — جدا شده با ; یا ،
                $itemsRaw = trim((string) ($row[13] ?? ''));
                if ($itemsRaw !== '') {
                    foreach (preg_split('/[;؛,،]+/u', $itemsRaw) as $itemName) {
                        $itemName = ContactExcelService::fixChars($itemName);
                        if ($itemName === '') continue;
                        $norm = ContactExcelService::normalizeName($itemName);
                        $exists = $supplier->items()->get()->first(fn ($it) => ContactExcelService::normalizeName($it->item_name) === $norm);
                        if (!$exists) { $supplier->items()->create(['item_name' => $itemName]); $items++; }
                    }
                }
            } catch (\Throwable $e) {
                $errors[] = "سطر $rowNum: " . $e->getMessage();
            }
        }
        return ['saved' => $saved, 'updated' => $updated, 'items' => $items, 'errors' => $errors];
    }

    public static function exportSuppliers(string $savePath): void
    {
        [$ss, $sheet] = self::newSheet('تامین‌کنندگان');
        $headers = ['نام', 'نوع', 'شخص رابط', 'تلفن ثابت', 'موبایل', 'شهر', 'آدرس', 'ساعت کاری',
            'لینک نشان', 'لینک بلد', 'لینک گوگل‌مپ', 'وب‌سایت', 'اطلاعات حساب', 'اقلام قابل تهیه', 'وضعیت', 'توضیحات'];
        $sheet->fromArray($headers, null, 'A1');
        $r = 2;
        foreach (Supplier::with('items')->orderBy('name')->get() as $s) {
            $sheet->fromArray([
                $s->name, $s->kind_label, $s->contact_person, $s->phone, $s->mobile, $s->city,
                $s->address, $s->working_hours, $s->neshan_link, $s->balad_link, $s->google_link,
                $s->website, $s->bank_info,
                $s->items->pluck('item_name')->implode('; '),
                $s->active ? 'فعال' : 'غیرفعال', $s->notes,
            ], null, "A$r");
            $r++;
        }
        $last = max($r - 1, 2);
        foreach (['D', 'E'] as $col) $sheet->getStyle($col . '2:' . $col . $last)->getNumberFormat()->setFormatCode('@');
        self::styleHeader($sheet, 'A1:P1');
        foreach (range(1, 16) as $ci) $sheet->getColumnDimensionByColumn($ci)->setAutoSize(true);
        (new Xlsx($ss))->save($savePath);
    }

    /* ================= مشتریان ================= */

    public static function customersTemplate(string $savePath): void
    {
        [$ss, $sheet] = self::newSheet('مشتریان');
        $headers = ['نام شخص/شرکت *', 'نام شرکت', 'حوزه فعالیت', 'کد اقتصادی', 'شناسه/کد ملی',
            'تلفن ثابت', 'موبایل', 'ایمیل', 'شهر', 'آدرس', 'توضیحات'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray([
            ['خوراک‌سازان جنوب', 'خوراک‌سازان جنوب', 'تولید خوراک آبزیان', '411000000000', '10861000000',
                '07132220000', '09173000001', 'info@example.ir', 'شیراز', 'شهرک صنعتی بزرگ شیراز', 'خریدار پودر ماهی ۶۵٪'],
        ], null, 'A2');
        self::styleHeader($sheet, 'A1:K1');
        foreach (range(1, 11) as $ci) $sheet->getColumnDimensionByColumn($ci)->setAutoSize(true);
        (new Xlsx($ss))->save($savePath);
    }

    public static function importCustomers(string $path): array
    {
        $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, true, false);
        $saved = 0; $updated = 0; $errors = [];

        foreach ($rows as $i => $row) {
            if ($i === 0) continue;
            $rowNum = $i + 1;
            $name = ContactExcelService::fixChars($row[0] ?? '');
            if ($name === '') continue;
            $mobile = ContactExcelService::normalizePhone($row[6] ?? '');
            $nid = AttendanceImportService::normalizeDigits(trim((string) ($row[4] ?? '')));

            try {
                $existing = null;
                if ($nid !== '') $existing = Customer::where('national_id', $nid)->first();
                if (!$existing && $mobile !== '') $existing = Customer::where('mobile', $mobile)->first();
                if (!$existing) {
                    $norm = ContactExcelService::normalizeName($name);
                    $existing = Customer::all()->first(fn ($c) => ContactExcelService::normalizeName($c->name) === $norm);
                }

                $data = [
                    'name' => $name,
                    'company_name' => ContactExcelService::fixChars($row[1] ?? '') ?: null,
                    'business_field' => trim((string) ($row[2] ?? '')) ?: null,
                    'economic_code' => AttendanceImportService::normalizeDigits(trim((string) ($row[3] ?? ''))) ?: null,
                    'national_id' => $nid ?: null,
                    'phone' => AttendanceImportService::normalizeDigits(trim((string) ($row[5] ?? ''))) ?: null,
                    'mobile' => $mobile ?: null,
                    'email' => trim((string) ($row[7] ?? '')) ?: null,
                    'city' => trim((string) ($row[8] ?? '')) ?: null,
                    'address' => trim((string) ($row[9] ?? '')) ?: null,
                    'notes' => trim((string) ($row[10] ?? '')) ?: null,
                ];

                if ($existing) { $existing->update(array_filter($data, fn ($v) => $v !== null && $v !== '')); $updated++; }
                else { Customer::create($data); $saved++; }
            } catch (\Throwable $e) {
                $errors[] = "سطر $rowNum: " . $e->getMessage();
            }
        }
        return ['saved' => $saved, 'updated' => $updated, 'errors' => $errors];
    }

    public static function exportCustomers(string $savePath): void
    {
        [$ss, $sheet] = self::newSheet('مشتریان');
        $headers = ['نام', 'نام شرکت', 'حوزه فعالیت', 'کد اقتصادی', 'شناسه/کد ملی', 'تلفن ثابت',
            'موبایل', 'ایمیل', 'شهر', 'آدرس', 'تعداد صورتجلسات حمل', 'وضعیت', 'توضیحات'];
        $sheet->fromArray($headers, null, 'A1');
        $r = 2;
        foreach (Customer::withCount('shipments')->orderBy('name')->get() as $c) {
            $sheet->fromArray([
                $c->name, $c->company_name, $c->business_field, $c->economic_code, $c->national_id,
                $c->phone, $c->mobile, $c->email, $c->city, $c->address,
                $c->shipments_count, $c->active ? 'فعال' : 'غیرفعال', $c->notes,
            ], null, "A$r");
            $r++;
        }
        $last = max($r - 1, 2);
        foreach (['D', 'E', 'F', 'G'] as $col) $sheet->getStyle($col . '2:' . $col . $last)->getNumberFormat()->setFormatCode('@');
        self::styleHeader($sheet, 'A1:M1');
        foreach (range(1, 13) as $ci) $sheet->getColumnDimensionByColumn($ci)->setAutoSize(true);
        (new Xlsx($ss))->save($savePath);
    }
}
