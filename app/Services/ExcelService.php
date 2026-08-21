<?php

namespace App\Services;

use App\Models\Payslip;
use App\Models\Personnel;
use Morilog\Jalali\Jalalian;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * سرویس تولید و خواندن فایل‌های اکسل (قالب‌ها و خروجی‌ها)
 */
class ExcelService
{
    /* ---------------------------------- قالب حضور و غیاب ---------------------------------- */
    public static function attendanceTemplate(string $savePath): void
    {
        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('حضور و غیاب');

        $headers = ['کد پرسنلی', 'کد ملی', 'نام و نام خانوادگی', 'تاریخ شمسی', 'نوع روز',
                    'ساعت ورود', 'ساعت خروج', 'خروج روز بعد', 'مرخصی ساعتی (دقیقه)', 'توضیحات'];
        $sheet->fromArray($headers, null, 'A1');

        // نمونه داده با شیفت‌های مختلف
        $samples = [
            // 12 ساعته روز - شیفت الف
            ['101', '2280000001', 'علی رضایی', '1405/05/01', 'کارکرد', '07:00', '19:00', 'خیر', 0, 'شیفت الف - ۱۲ ساعته روز'],
            // 12 ساعته شب - شیفت ب (خروج روز بعد => شب‌کاری)
            ['102', '2280000002', 'حسن محمدی', '1405/05/01', 'کارکرد', '19:00', '07:00', 'بله', 0, 'شیفت ب - ۱۲ ساعته شب'],
            ['102', '2280000002', 'حسن محمدی', '1405/05/02', 'استراحت', '', '', 'خیر', 0, 'استراحت پس از شب‌کاری'],
            // 48/48 - روز اول از ساعت 16
            ['103', '2280000003', 'رضا کریمی', '1405/05/01', 'کارکرد', '16:00', '00:00', 'بله', 0, 'شروع شیفت ۴۸ ساعته'],
            ['103', '2280000003', 'رضا کریمی', '1405/05/02', 'کارکرد', '00:00', '00:00', 'بله', 0, 'ادامه شیفت ۴۸ ساعته - تمام روز'],
            ['103', '2280000003', 'رضا کریمی', '1405/05/03', 'کارکرد', '00:00', '16:00', 'خیر', 0, 'پایان شیفت - تعویض ساعت ۱۶'],
            ['103', '2280000003', 'رضا کریمی', '1405/05/04', 'استراحت', '', '', 'خیر', 0, '۴۸ ساعت استراحت'],
            // اقماری 20/10
            ['104', '2280000004', 'مهدی احمدی', '1405/05/01', 'کارکرد', '07:00', '19:30', 'خیر', 0, 'اقماری - روز ۱ از ۲۰'],
            // گردشی 8 ساعته - هفته صبح/عصر/شب
            ['105', '2280000005', 'جواد نوری', '1405/05/01', 'کارکرد', '08:00', '16:00', 'خیر', 0, 'گردشی - هفته صبح'],
            ['106', '2280000006', 'سعید قاسمی', '1405/05/01', 'کارکرد', '16:00', '00:00', 'بله', 0, 'گردشی - هفته عصر'],
            ['107', '2280000007', 'امید عباسی', '1405/05/01', 'کارکرد', '00:00', '08:00', 'خیر', 0, 'گردشی - هفته شب'],
            // حالت‌های مرخصی و غیبت
            ['108', '2280000008', 'کاظم شریفی', '1405/05/01', 'مرخصی روزانه', '', '', 'خیر', 0, 'برگه مرخصی شماره ۱۲'],
            ['108', '2280000008', 'کاظم شریفی', '1405/05/02', 'مرخصی ساعتی', '07:00', '19:00', 'خیر', 120, '۲ ساعت مرخصی ساعتی'],
            ['109', '2280000009', 'ناصر یوسفی', '1405/05/01', 'غیبت', '', '', 'خیر', 0, 'عدم حضور بدون برگه مرخصی'],
            ['110', '2280000010', 'اکبر حیدری', '1405/05/02', 'ماموریت', '06:00', '15:00', 'خیر', 0, 'ماموریت شیراز'],
        ];
        $sheet->fromArray($samples, null, 'A2');

        self::styleHeader($sheet, 'A1:J1');
        foreach (range('A', 'J') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);

        (new Xlsx($ss))->save($savePath);
    }

    /* ---------------------------------- قالب پرسنل ---------------------------------- */
    public static function personnelTemplate(string $savePath): void
    {
        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('پرسنل');

        $headers = ['کد پرسنلی', 'نام', 'نام خانوادگی', 'نام پدر', 'کد ملی', 'شماره شناسنامه',
                    'سریال کارت ملی', 'تاریخ تولد (شمسی)', 'محل تولد', 'جنسیت', 'وضعیت تاهل',
                    'تاریخ ازدواج (شمسی)', 'شماره بیمه', 'موبایل', 'شماره حساب', 'شبا',
                    'تاریخ استخدام (شمسی)', 'واحد', 'عنوان شغلی', 'بومی/غیربومی',
                    'دستمزد روزانه (ریال)', 'حق جذب ماهانه (ریال)'];
        $sheet->fromArray($headers, null, 'A1');

        $samples = [
            ['101','علی','رضایی','محمد','2280000001','1234','1A2B3C','1370/02/15','شیراز','مرد','متاهل','1395/06/01','0012345678','09170000001','12345678','IR000000000000000000000001','1400/01/15','تولید','اپراتور شیفت تولید','بومی','3500000','0'],
            ['102','حسن','محمدی','رضا','2280000002','5678','','1368/11/03','جاسک','مرد','مجرد','','0012345679','09170000002','23456789','','1399/07/01','تولید','اپراتور شیفت تولید','بومی','3500000','0'],
        ];
        $sheet->fromArray($samples, null, 'A2');
        self::styleHeader($sheet, 'A1:V1');
        foreach (range('A', 'V') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);
        (new Xlsx($ss))->save($savePath);
    }

    /* ---------------------------------- ایمپورت پرسنل ---------------------------------- */
    public static function importPersonnel(string $path): array
    {
        $rows = PersianFileConverter::sheetRows($path);   // 🔤 موتور تبدیل فارسی UTF-8
        $saved = 0; $errors = [];
        $marital = ['مجرد'=>'single','متاهل'=>'married','جدا شده'=>'divorced','همسر فوت شده'=>'widowed','همسر فوتی'=>'widowed'];

        foreach ($rows as $i => $row) {
            if ($i === 0) continue;
            $rowNum = $i + 1;
            $code = trim((string)($row[0] ?? ''));
            $nc = AttendanceImportService::normalizeDigits(trim((string)($row[4] ?? '')));
            if ($code === '' && $nc === '') continue;
            if (strlen($nc) !== 10) { $errors[] = "سطر $rowNum: کد ملی نامعتبر «{$nc}»"; continue; }

            try {
                $dept = null; $jt = null;
                if (!empty($row[17])) $dept = \App\Models\Department::firstOrCreate(['name' => trim($row[17])]);
                if (!empty($row[18])) $jt = \App\Models\JobTitle::firstOrCreate(['name' => trim($row[18])], ['department_id' => $dept?->id]);

                Personnel::updateOrCreate(
                    ['national_code' => $nc],
                    [
                        'code' => $code ?: $nc,
                        'first_name' => trim((string)$row[1]),
                        'last_name' => trim((string)$row[2]),
                        'father_name' => trim((string)($row[3] ?? '')) ?: null,
                        'id_number' => trim((string)($row[5] ?? '')) ?: null,
                        'national_card_serial' => trim((string)($row[6] ?? '')) ?: null,
                        'birth_date' => self::jToG($row[7] ?? null),
                        'birth_place' => trim((string)($row[8] ?? '')) ?: null,
                        'gender' => (trim((string)($row[9] ?? '')) === 'زن') ? 'female' : 'male',
                        'marital_status' => $marital[trim((string)($row[10] ?? ''))] ?? 'single',
                        'marriage_date' => self::jToG($row[11] ?? null),
                        // شماره بیمه: ارقام نرمال؛ صفرهای ابتدایی حفظ می‌شود (متن) و تطبیق‌ها عددی انجام می‌شود
                        'insurance_number' => AttendanceImportService::normalizeDigits(trim((string)($row[12] ?? ''))) ?: null,
                        'phone' => AttendanceImportService::normalizeDigits(trim((string)($row[13] ?? ''))) ?: null,
                        'bank_account' => AttendanceImportService::normalizeDigits(trim((string)($row[14] ?? ''))) ?: null,
                        'iban' => trim((string)($row[15] ?? '')) ?: null,
                        'hire_date' => self::jToG($row[16] ?? null),
                        'department_id' => $dept?->id,
                        'job_title_id' => $jt?->id,
                        'is_local' => trim((string)($row[19] ?? '')) !== 'غیربومی',
                        'base_daily_wage' => (float)AttendanceImportService::normalizeDigits((string)($row[20] ?? 0)) ?: null,
                        'attraction_allowance' => (float)AttendanceImportService::normalizeDigits((string)($row[21] ?? 0)),
                    ]
                );
                $saved++;
            } catch (\Throwable $e) {
                $errors[] = "سطر $rowNum: " . $e->getMessage();
            }
        }

        // 👥 برای «همه» پرسنل درون‌ریزی‌شده حساب کاربری واقعی ساخته می‌شود (نه فقط چند نفر خاص)
        $users = self::ensureUsersForAllPersonnel();

        return ['saved' => $saved, 'errors' => $errors, 'users_created' => $users];
    }

    /**
     * 👥 ساخت حساب کاربری برای همه پرسنل فعالِ بدون حساب —
     * ورود: شماره موبایل (یا کد ملی اگر موبایل ندارد) + رمز اولیه Demo@1234 (قابل تغییر توسط خود شخص).
     * حساب‌های موجود دست نمی‌خورند. خروجی: تعداد حساب ساخته‌شده.
     */
    public static function ensureUsersForAllPersonnel(): int
    {
        $created = 0;

        $withUser = \App\Models\User::whereNotNull('personnel_id')->pluck('personnel_id')->all();
        foreach (Personnel::with('jobTitle.department', 'department')->whereNotIn('id', $withUser)->get() as $p) {
            // شناسه ورود: موبایل؛ اگر ندارد کد ملی (یکتا و واقعی خود شخص)
            $login = $p->phone ?: $p->national_code;
            if (!$login) continue;
            if (\App\Models\User::where('mobile', $login)->exists()) continue;

            \App\Models\User::create([
                'name'               => $p->full_name,
                'email'              => 'user' . $p->id . '@fanavaran-darya.local',
                'mobile'             => $login,
                'password'           => 'Demo@1234',
                'password_enabled'   => true,
                'otp_enabled'        => true,
                'personnel_id'       => $p->id,
                // (v5.28) نقش پیش‌فرض خودکار از عنوان شغلی/واحد سازمانی (admin/ceo هرگز خودکار نمی‌شود)
                'role_id'            => \App\Services\RoleDefaults::roleForPersonnel($p)?->id,
                'mobile_verified_at' => now(),
                'is_active'          => $p->status === 'active',
                'approval_status'    => 'approved',
            ]);
            $created++;
        }
        return $created;
    }

    private static function jToG($v): ?string
    {
        $v = AttendanceImportService::normalizeDigits(trim((string)$v));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $v, $m)) return null;
        try { return (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon()->toDateString(); }
        catch (\Throwable) { return null; }
    }

    /* ---------------------------------- خروجی اکسل حقوق ---------------------------------- */
    public static function exportPayroll(int $year, int $month, string $savePath): void
    {
        $slips = Payslip::with('personnel.jobTitle')->where('year', $year)->where('month', $month)->get();

        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('حقوق ' . Payslip::monthName($month));

        $sheet->setCellValue('A1', 'شرکت فن آوران دریا — لیست حقوق و دستمزد ' . Payslip::monthName($month) . ' ' . $year);
        $sheet->mergeCells('A1:AB1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headers = ['کد پرسنلی','نام و نام خانوادگی','کد ملی','سمت','کارکرد (روز)','دستمزد روزانه','پایه سنوات',
            'دستمزد ماهیانه','حق تاهل','تعداد اولاد','حق اولاد','حق مسکن','بن کارگری',
            'اضافه‌کاری (ساعت)','مبلغ اضافه‌کاری','جمعه‌کاری (ساعت)','مبلغ جمعه‌کاری',
            'شب‌کاری (ساعت)','مبلغ شب‌کاری','تعطیل‌کاری (ساعت)','مبلغ تعطیل‌کاری',
            'نوبت‌کاری','مرخصی استفاده‌نشده','پاداش تولید','حق جذب','جمع حقوق و مزایا',
            'بیمه سهم کارگر','مالیات','قسط وام','مساعده','بیمه تکمیلی','جمع کسورات','خالص پرداختی'];
        $sheet->fromArray($headers, null, 'A2');

        $r = 3;
        foreach ($slips as $s) {
            $sheet->fromArray([
                $s->personnel->code, $s->personnel->full_name, $s->personnel->national_code,
                $s->personnel->jobTitle->name ?? '', $s->work_days, $s->daily_wage, $s->seniority_base,
                $s->monthly_wage, $s->marriage_allowance, $s->child_count, $s->child_allowance,
                $s->housing_allowance, $s->grocery_allowance,
                $s->overtime_hours, $s->overtime_amount, $s->friday_hours, $s->friday_amount,
                $s->night_hours, $s->night_amount, $s->holiday_hours, $s->holiday_amount,
                $s->shift_amount, $s->unused_leave_amount, $s->production_bonus, $s->attraction_allowance,
                $s->total_earnings, $s->insurance_deduction, $s->tax_deduction, $s->loan_installment,
                $s->advance, $s->supplementary_insurance, $s->total_deductions, $s->net_pay,
            ], null, "A$r");
            $r++;
        }

        self::styleHeader($sheet, 'A2:AG2');
        foreach (range(1, 33) as $ci) {
            $sheet->getColumnDimensionByColumn($ci)->setAutoSize(true);
        }
        $sheet->getStyle("E3:AG$r")->getNumberFormat()->setFormatCode('#,##0');

        (new Xlsx($ss))->save($savePath);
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
}
