<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\ExpoVisitor;
use App\Models\Fisherman;
use App\Models\PartnerCompany;
use App\Models\Personnel;
use Morilog\Jalali\Jalalian;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * سرویس درون‌ریزی / برون‌بری اکسل برای همه بخش‌های «مخاطب‌دار» CRM
 * (پرسنل، صیادان، رانندگان، شرکت‌های همکار، مراجعین نمایشگاه)
 *
 * قواعد تشخیص تکراری (ضد داده تکراری):
 *  - پرسنل: کد ملی
 *  - صیادان: تلفن → کد فروشنده → نام نرمال‌شده
 *  - رانندگان: پلاک → تلفن → نام نرمال‌شده
 *  - شرکت‌های همکار: شناسه ملی → کد اقتصادی → نام نرمال‌شده
 *  - مراجعین نمایشگاه: موبایل → (نام کامل + نام شرکت)
 */
class ContactExcelService
{
    /* ================================================================
     |  ابزارهای مشترک
     * ================================================================ */

    /** نرمال‌سازی متن فارسی برای مقایسه (ي→ی، ك→ک، حذف فاصله‌های تکراری و نیم‌فاصله) */
    public static function normalizeName(?string $s): string
    {
        $s = (string) $s;
        $s = str_replace(['ي', 'ك', 'ۀ', 'ة'], ['ی', 'ک', 'ه', 'ه'], $s);
        $s = str_replace(["\u{200C}", "\u{200F}", "\u{200E}"], ' ', $s);
        $s = preg_replace('/\s+/u', ' ', trim($s));
        return mb_strtolower($s);
    }

    /** اصلاح حروف عربی به فارسی برای ذخیره تمیز (ي→ی، ك→ک) */
    public static function fixChars(?string $s): string
    {
        return str_replace(['ي', 'ك'], ['ی', 'ک'], trim((string) $s));
    }

    /** نرمال‌سازی شماره تلفن: ارقام فارسی→انگلیسی، حذف جداکننده‌ها، +98→0 */
    public static function normalizePhone(?string $p): string
    {
        $p = AttendanceImportService::normalizeDigits(trim((string) $p));
        $p = preg_replace('/[^\d+]/', '', $p);
        if (str_starts_with($p, '+98')) $p = '0' . substr($p, 3);
        elseif (str_starts_with($p, '98') && strlen($p) === 12) $p = '0' . substr($p, 2);
        elseif (strlen($p) === 10 && str_starts_with($p, '9')) $p = '0' . $p;
        return $p;
    }

    private static function jToG($v): ?string
    {
        $v = AttendanceImportService::normalizeDigits(trim((string) $v));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $v, $m)) return null;
        try { return (new Jalalian((int) $m[1], (int) $m[2], (int) $m[3]))->toCarbon()->toDateString(); }
        catch (\Throwable) { return null; }
    }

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

    private static function autoSize($sheet, int $cols): void
    {
        foreach (range(1, $cols) as $ci) $sheet->getColumnDimensionByColumn($ci)->setAutoSize(true);
    }

    private static function readRows(string $path): array
    {
        return IOFactory::load($path)->getActiveSheet()->toArray(null, true, true, false);
    }

    /* ================================================================
     |  ۱) پرسنل — برون‌بری کامل
     * ================================================================ */

    public static function exportPersonnel(string $savePath, ?array $onlyIds = null): void
    {
        [$ss, $sheet] = self::newSheet('پرسنل');
        $headers = ['کد پرسنلی', 'نام', 'نام خانوادگی', 'نام پدر', 'کد ملی', 'شماره شناسنامه',
            'سریال کارت ملی', 'تاریخ تولد (شمسی)', 'محل تولد', 'جنسیت', 'وضعیت تاهل',
            'تاریخ ازدواج (شمسی)', 'شماره بیمه', 'موبایل', 'تلفن اضطراری', 'آدرس',
            'نام بانک', 'شماره حساب', 'شبا', 'تاریخ استخدام (شمسی)', 'واحد', 'عنوان شغلی',
            'تحصیلات', 'بومی/غیربومی', 'دستمزد روزانه (ریال)', 'پایه سنوات روزانه (ریال)',
            'حق جذب ماهانه (ریال)', 'وضعیت', 'توضیحات'];
        $sheet->fromArray($headers, null, 'A1');

        $marital = ['single' => 'مجرد', 'married' => 'متاهل', 'divorced' => 'جدا شده', 'widowed' => 'همسر فوت شده'];
        $status = ['active' => 'فعال', 'inactive' => 'غیرفعال', 'terminated' => 'ترک کار'];
        $r = 2;
        $q = Personnel::with(['department', 'jobTitle'])->orderByRaw('CAST(code AS INTEGER) ASC');
        if ($onlyIds) $q->whereIn('id', $onlyIds);
        foreach ($q->get() as $p) {
            $sheet->fromArray([
                $p->code, $p->first_name, $p->last_name, $p->father_name, $p->national_code,
                $p->id_number, $p->national_card_serial,
                $p->birth_date ? Jalalian::fromCarbon($p->birth_date)->format('Y/m/d') : '',
                $p->birth_place, $p->gender === 'female' ? 'زن' : 'مرد',
                $marital[$p->marital_status] ?? '',
                $p->marriage_date ? Jalalian::fromCarbon($p->marriage_date)->format('Y/m/d') : '',
                $p->insurance_number, $p->phone, $p->emergency_phone, $p->address,
                $p->bank_name, $p->bank_account, $p->iban,
                $p->hire_date ? Jalalian::fromCarbon($p->hire_date)->format('Y/m/d') : '',
                $p->department->name ?? '', $p->jobTitle->name ?? '',
                $p->education, $p->is_local ? 'بومی' : 'غیربومی',
                $p->base_daily_wage, $p->seniority_daily, $p->attraction_allowance,
                $status[$p->status] ?? $p->status, $p->notes,
            ], null, "A$r");
            $r++;
        }
        // ستون‌های متنی حساس (کد ملی، حساب، شبا، موبایل) به‌صورت متن
        $last = max($r - 1, 2);
        foreach (['E', 'N', 'O', 'R', 'S'] as $col) {
            $sheet->getStyle($col . '2:' . $col . $last)->getNumberFormat()->setFormatCode('@');
        }
        self::styleHeader($sheet, 'A1:AC1');
        self::autoSize($sheet, 29);
        (new Xlsx($ss))->save($savePath);
    }

    /* ================================================================
     |  ۲) صیادان — قالب / درون‌ریزی / برون‌بری
     * ================================================================ */

    public static function fishermenTemplate(string $savePath): void
    {
        [$ss, $sheet] = self::newSheet('صیادان');
        $headers = ['کد فروشنده (باسکول)', 'نام و نام خانوادگی *', 'شماره تلفن', 'نام بانک',
            'شماره حساب', 'شماره شبا', 'قیمت پیش‌فرض هر کیلو (ریال)', 'توضیحات'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray([
            ['201', 'علی شهدادی', '09170000021', 'ملی', '0101234567', 'IR120170000000101234567001', '85000', 'صیاد لنج بندرجاسک'],
            ['202', 'مرتضی گرگیج', '09170000022', 'صادرات', '0209876543', '', '', ''],
        ], null, 'A2');
        self::styleHeader($sheet, 'A1:H1');
        self::autoSize($sheet, 8);
        (new Xlsx($ss))->save($savePath);
    }

    public static function importFishermen(string $path): array
    {
        $rows = self::readRows($path);
        $saved = 0; $updated = 0; $skipped = 0; $errors = [];

        foreach ($rows as $i => $row) {
            if ($i === 0) continue;
            $rowNum = $i + 1;
            $name = self::fixChars($row[1] ?? '');
            if ($name === '') { continue; }
            $code = AttendanceImportService::normalizeDigits(trim((string) ($row[0] ?? '')));
            $phone = self::normalizePhone($row[2] ?? '');

            try {
                // تشخیص تکراری: تلفن → کد → نام نرمال‌شده
                $existing = null;
                if ($phone !== '') $existing = Fisherman::where('phone', $phone)->first();
                if (!$existing && $code !== '') $existing = Fisherman::where('code', $code)->first();
                if (!$existing) {
                    $norm = self::normalizeName($name);
                    $existing = Fisherman::all()->first(fn ($f) => self::normalizeName($f->name) === $norm);
                }

                $data = [
                    'name' => $name,
                    'code' => $code ?: null,
                    'phone' => $phone ?: null,
                    'bank_name' => trim((string) ($row[3] ?? '')) ?: null,
                    'bank_account' => AttendanceImportService::normalizeDigits(trim((string) ($row[4] ?? ''))) ?: null,
                    'iban' => strtoupper(AttendanceImportService::normalizeDigits(trim((string) ($row[5] ?? '')))) ?: null,
                    'default_price_per_kg' => (float) AttendanceImportService::normalizeDigits((string) ($row[6] ?? 0)),
                    'notes' => trim((string) ($row[7] ?? '')) ?: null,
                ];

                if ($existing) {
                    // به‌روزرسانی فقط فیلدهای پرشده جدید (خالی‌ها دست نمی‌خورند)
                    $existing->update(array_filter($data, fn ($v) => $v !== null && $v !== '' && $v !== 0.0));
                    $updated++;
                } else {
                    Fisherman::create($data);
                    $saved++;
                }
            } catch (\Throwable $e) {
                $errors[] = "سطر $rowNum: " . $e->getMessage();
            }
        }
        return ['saved' => $saved, 'updated' => $updated, 'skipped' => $skipped, 'errors' => $errors];
    }

    public static function exportFishermen(string $savePath): void
    {
        [$ss, $sheet] = self::newSheet('صیادان');
        $headers = ['کد فروشنده', 'نام و نام خانوادگی', 'شماره تلفن', 'نام بانک', 'شماره حساب',
            'شماره شبا', 'قیمت پیش‌فرض هر کیلو (ریال)', 'تعداد بار', 'جمع وزن خالص (kg)', 'توضیحات'];
        $sheet->fromArray($headers, null, 'A1');
        $r = 2;
        foreach (Fisherman::withCount('records')->withSum('records', 'net_weight')->orderBy('name')->get() as $f) {
            $sheet->fromArray([
                $f->code, $f->name, $f->phone, $f->bank_name, $f->bank_account, $f->iban,
                $f->default_price_per_kg, $f->records_count, $f->records_sum_net_weight ?? 0, $f->notes,
            ], null, "A$r");
            $r++;
        }
        $last = max($r - 1, 2);
        foreach (['C', 'E', 'F'] as $col) $sheet->getStyle($col . '2:' . $col . $last)->getNumberFormat()->setFormatCode('@');
        self::styleHeader($sheet, 'A1:J1');
        self::autoSize($sheet, 10);
        (new Xlsx($ss))->save($savePath);
    }

    /* ================================================================
     |  ۳) رانندگان — قالب / درون‌ریزی / برون‌بری
     * ================================================================ */

    public static function driversTemplate(string $savePath): void
    {
        [$ss, $sheet] = self::newSheet('رانندگان');
        $headers = ['کد راننده', 'نام و نام خانوادگی *', 'شماره پلاک', 'شماره تلفن', 'نام بانک',
            'شماره حساب', 'شماره شبا', 'توضیحات'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray([
            ['301', 'حمید رستمی', '63ع415-88', '09170000031', 'تجارت', '0301112223', '', 'کامیون خاور'],
        ], null, 'A2');
        self::styleHeader($sheet, 'A1:H1');
        self::autoSize($sheet, 8);
        (new Xlsx($ss))->save($savePath);
    }

    public static function importDrivers(string $path): array
    {
        $rows = self::readRows($path);
        $saved = 0; $updated = 0; $errors = [];

        foreach ($rows as $i => $row) {
            if ($i === 0) continue;
            $rowNum = $i + 1;
            $name = self::fixChars($row[1] ?? '');
            if ($name === '') continue;
            $code = AttendanceImportService::normalizeDigits(trim((string) ($row[0] ?? '')));
            $plate = AttendanceImportService::normalizeDigits(trim((string) ($row[2] ?? '')));
            $phone = self::normalizePhone($row[3] ?? '');

            try {
                // تشخیص تکراری: پلاک → تلفن → نام نرمال‌شده
                $existing = null;
                if ($plate !== '') $existing = Driver::where('plate', $plate)->first();
                if (!$existing && $phone !== '') $existing = Driver::where('phone', $phone)->first();
                if (!$existing) {
                    $norm = self::normalizeName($name);
                    $existing = Driver::all()->first(fn ($d) => self::normalizeName($d->name) === $norm);
                }

                $data = [
                    'name' => $name, 'code' => $code ?: null, 'plate' => $plate ?: null,
                    'phone' => $phone ?: null,
                    'bank_name' => trim((string) ($row[4] ?? '')) ?: null,
                    'bank_account' => AttendanceImportService::normalizeDigits(trim((string) ($row[5] ?? ''))) ?: null,
                    'iban' => strtoupper(AttendanceImportService::normalizeDigits(trim((string) ($row[6] ?? '')))) ?: null,
                    'notes' => trim((string) ($row[7] ?? '')) ?: null,
                ];

                if ($existing) { $existing->update(array_filter($data, fn ($v) => $v !== null && $v !== '')); $updated++; }
                else { Driver::create($data); $saved++; }
            } catch (\Throwable $e) {
                $errors[] = "سطر $rowNum: " . $e->getMessage();
            }
        }
        return ['saved' => $saved, 'updated' => $updated, 'errors' => $errors];
    }

    public static function exportDrivers(string $savePath): void
    {
        [$ss, $sheet] = self::newSheet('رانندگان');
        $headers = ['کد راننده', 'نام و نام خانوادگی', 'شماره پلاک', 'شماره تلفن', 'نام بانک',
            'شماره حساب', 'شماره شبا', 'توضیحات'];
        $sheet->fromArray($headers, null, 'A1');
        $r = 2;
        foreach (Driver::orderBy('name')->get() as $d) {
            $sheet->fromArray([$d->code, $d->name, $d->plate, $d->phone, $d->bank_name,
                $d->bank_account, $d->iban, $d->notes], null, "A$r");
            $r++;
        }
        $last = max($r - 1, 2);
        foreach (['D', 'F', 'G'] as $col) $sheet->getStyle($col . '2:' . $col . $last)->getNumberFormat()->setFormatCode('@');
        self::styleHeader($sheet, 'A1:H1');
        self::autoSize($sheet, 8);
        (new Xlsx($ss))->save($savePath);
    }

    /* ================================================================
     |  ۴) شرکت‌های همکار — قالب / درون‌ریزی / برون‌بری
     * ================================================================ */

    public static function companiesTemplate(string $savePath): void
    {
        [$ss, $sheet] = self::newSheet('شرکت‌های همکار');
        $headers = ['نام شرکت *', 'حوزه فعالیت', 'نوع همکاری', 'شخص رابط', 'سمت رابط',
            'تلفن ثابت', 'موبایل رابط', 'ایمیل', 'وب‌سایت', 'شهر', 'آدرس',
            'کد اقتصادی', 'شناسه ملی', 'وضعیت', 'توضیحات'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray([
            ['خوراک‌سازان جنوب', 'تولید خوراک آبزیان', 'مشتری', 'رضا کاظمی', 'مدیر بازرگانی',
                '07132220000', '09173000001', 'info@example.ir', 'https://example.ir', 'شیراز',
                'شیراز، شهرک صنعتی بزرگ', '411000000000', '10861000000', 'فعال', 'خریدار پودر ماهی'],
        ], null, 'A2');
        self::styleHeader($sheet, 'A1:O1');
        self::autoSize($sheet, 15);
        (new Xlsx($ss))->save($savePath);
    }

    public static function importCompanies(string $path): array
    {
        $rows = self::readRows($path);
        $saved = 0; $updated = 0; $errors = [];
        $relMap = array_flip(PartnerCompany::RELATION_TYPES); // فارسی → کلید

        foreach ($rows as $i => $row) {
            if ($i === 0) continue;
            $rowNum = $i + 1;
            $name = self::fixChars($row[0] ?? '');
            if ($name === '') continue;
            $eco = AttendanceImportService::normalizeDigits(trim((string) ($row[11] ?? '')));
            $nid = AttendanceImportService::normalizeDigits(trim((string) ($row[12] ?? '')));

            try {
                // تشخیص تکراری: شناسه ملی → کد اقتصادی → نام نرمال‌شده
                $existing = null;
                if ($nid !== '') $existing = PartnerCompany::where('national_id', $nid)->first();
                if (!$existing && $eco !== '') $existing = PartnerCompany::where('economic_code', $eco)->first();
                if (!$existing) {
                    $norm = self::normalizeName($name);
                    $existing = PartnerCompany::all()->first(fn ($c) => self::normalizeName($c->name) === $norm);
                }

                $relRaw = trim((string) ($row[2] ?? ''));
                $data = [
                    'name' => $name,
                    'business_field' => trim((string) ($row[1] ?? '')) ?: null,
                    'relation_type' => $relMap[$relRaw] ?? 'other',
                    'contact_person' => trim((string) ($row[3] ?? '')) ?: null,
                    'contact_position' => trim((string) ($row[4] ?? '')) ?: null,
                    'phone' => AttendanceImportService::normalizeDigits(trim((string) ($row[5] ?? ''))) ?: null,
                    'mobile' => self::normalizePhone($row[6] ?? '') ?: null,
                    'email' => trim((string) ($row[7] ?? '')) ?: null,
                    'website' => trim((string) ($row[8] ?? '')) ?: null,
                    'city' => trim((string) ($row[9] ?? '')) ?: null,
                    'address' => trim((string) ($row[10] ?? '')) ?: null,
                    'economic_code' => $eco ?: null,
                    'national_id' => $nid ?: null,
                    'active' => trim((string) ($row[13] ?? '')) !== 'غیرفعال',
                    'notes' => trim((string) ($row[14] ?? '')) ?: null,
                ];

                if ($existing) {
                    $upd = array_filter($data, fn ($v) => $v !== null && $v !== '');
                    if ($relRaw === '') unset($upd['relation_type']);          // نوع خالی → دست نزن
                    if (trim((string) ($row[13] ?? '')) === '') unset($upd['active']); // وضعیت خالی → دست نزن
                    $existing->update($upd);
                    $updated++;
                } else { PartnerCompany::create($data); $saved++; }
            } catch (\Throwable $e) {
                $errors[] = "سطر $rowNum: " . $e->getMessage();
            }
        }
        return ['saved' => $saved, 'updated' => $updated, 'errors' => $errors];
    }

    public static function exportCompanies(string $savePath): void
    {
        [$ss, $sheet] = self::newSheet('شرکت‌های همکار');
        $headers = ['نام شرکت', 'حوزه فعالیت', 'نوع همکاری', 'شخص رابط', 'سمت رابط',
            'تلفن ثابت', 'موبایل رابط', 'ایمیل', 'وب‌سایت', 'شهر', 'آدرس',
            'کد اقتصادی', 'شناسه ملی', 'وضعیت', 'توضیحات'];
        $sheet->fromArray($headers, null, 'A1');
        $r = 2;
        foreach (PartnerCompany::orderBy('name')->get() as $c) {
            $sheet->fromArray([
                $c->name, $c->business_field, $c->relation_label, $c->contact_person,
                $c->contact_position, $c->phone, $c->mobile, $c->email, $c->website, $c->city,
                $c->address, $c->economic_code, $c->national_id,
                $c->active ? 'فعال' : 'غیرفعال', $c->notes,
            ], null, "A$r");
            $r++;
        }
        $last = max($r - 1, 2);
        foreach (['F', 'G', 'L', 'M'] as $col) $sheet->getStyle($col . '2:' . $col . $last)->getNumberFormat()->setFormatCode('@');
        self::styleHeader($sheet, 'A1:O1');
        self::autoSize($sheet, 15);
        (new Xlsx($ss))->save($savePath);
    }

    /* ================================================================
     |  ۵) مراجعین نمایشگاه — قالب / درون‌ریزی / برون‌بری
     * ================================================================ */

    public static function expoTemplate(string $savePath): void
    {
        [$ss, $sheet] = self::newSheet('مراجعین نمایشگاه');
        $headers = ['نام *', 'نام خانوادگی *', 'سمت', 'نام شرکت', 'حوزه فعالیت',
            'موبایل', 'ایمیل', 'شهر', 'نام نمایشگاه', 'تاریخ مراجعه (شمسی)', 'توضیحات'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray([
            ['مهدی', 'کریمی', 'مدیر خرید', 'خوراک‌سازان جنوب', 'خوراک آبزیان',
                '09173000005', 'm.karimi@example.ir', 'شیراز', 'نمایشگاه شیلات تهران ۱۴۰۵', '1405/07/12', 'علاقه‌مند به پودر ماهی ۶۵٪'],
        ], null, 'A2');
        self::styleHeader($sheet, 'A1:K1');
        self::autoSize($sheet, 11);
        (new Xlsx($ss))->save($savePath);
    }

    public static function importExpoVisitors(string $path, ?int $userId = null): array
    {
        $rows = self::readRows($path);
        $saved = 0; $updated = 0; $errors = [];

        foreach ($rows as $i => $row) {
            if ($i === 0) continue;
            $rowNum = $i + 1;
            $first = self::fixChars($row[0] ?? '');
            $last = self::fixChars($row[1] ?? '');
            if ($first === '' && $last === '') continue;
            $phone = self::normalizePhone($row[5] ?? '');
            $company = trim((string) ($row[3] ?? ''));

            try {
                // تشخیص تکراری: موبایل → (نام کامل + شرکت)
                $existing = null;
                if ($phone !== '') $existing = ExpoVisitor::where('phone', $phone)->first();
                if (!$existing) {
                    $normName = self::normalizeName($first . ' ' . $last);
                    $normCo = self::normalizeName($company);
                    $existing = ExpoVisitor::all()->first(fn ($v) =>
                        self::normalizeName($v->first_name . ' ' . $v->last_name) === $normName
                        && self::normalizeName($v->company_name) === $normCo);
                }

                $data = [
                    'first_name' => $first, 'last_name' => $last,
                    'position' => trim((string) ($row[2] ?? '')) ?: null,
                    'company_name' => $company ?: null,
                    'business_field' => trim((string) ($row[4] ?? '')) ?: null,
                    'phone' => $phone ?: null,
                    'email' => trim((string) ($row[6] ?? '')) ?: null,
                    'city' => trim((string) ($row[7] ?? '')) ?: null,
                    'expo_name' => trim((string) ($row[8] ?? '')) ?: null,
                    'visit_date' => self::jToG($row[9] ?? null),
                    'notes' => trim((string) ($row[10] ?? '')) ?: null,
                ];

                if ($existing) { $existing->update(array_filter($data, fn ($v) => $v !== null && $v !== '')); $updated++; }
                else { $data['created_by'] = $userId; ExpoVisitor::create($data); $saved++; }
            } catch (\Throwable $e) {
                $errors[] = "سطر $rowNum: " . $e->getMessage();
            }
        }
        return ['saved' => $saved, 'updated' => $updated, 'errors' => $errors];
    }

    public static function exportExpoVisitors(string $savePath): void
    {
        [$ss, $sheet] = self::newSheet('مراجعین نمایشگاه');
        $headers = ['نام', 'نام خانوادگی', 'سمت', 'نام شرکت', 'حوزه فعالیت', 'موبایل', 'ایمیل',
            'شهر', 'نام نمایشگاه', 'تاریخ مراجعه (شمسی)', 'پیامک خوش‌آمد', 'عضو بله',
            'عضو تلگرام', 'عضو روبیکا', 'توضیحات'];
        $sheet->fromArray($headers, null, 'A1');
        $smsMap = ['sent' => 'ارسال شد', 'simulated' => 'شبیه‌سازی', 'failed' => 'ناموفق'];
        $r = 2;
        foreach (ExpoVisitor::orderByDesc('id')->get() as $v) {
            $sheet->fromArray([
                $v->first_name, $v->last_name, $v->position, $v->company_name, $v->business_field,
                $v->phone, $v->email, $v->city, $v->expo_name, $v->visit_date_jalali,
                $smsMap[$v->welcome_sms_status] ?? '—',
                $v->bale_joined ? 'بله' : 'خیر', $v->telegram_joined ? 'بله' : 'خیر',
                $v->rubika_joined ? 'بله' : 'خیر', $v->notes,
            ], null, "A$r");
            $r++;
        }
        $sheet->getStyle('F2:F' . max($r - 1, 2))->getNumberFormat()->setFormatCode('@');
        self::styleHeader($sheet, 'A1:O1');
        self::autoSize($sheet, 15);
        (new Xlsx($ss))->save($savePath);
    }
}
