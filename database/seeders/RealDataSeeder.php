<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\JobTitle;
use App\Models\Machine;
use App\Models\Personnel;
use App\Models\Role;
use App\Models\ShiftPattern;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Morilog\Jalali\Jalalian;

/**
 * دموی واقعی — داده‌های فایل «اطلاعات پرسنل.csv» و «اطلاعات دستگاه ها.pdf»
 * ۲۷ پرسنل واقعی (شیفت‌های الف/ب/پ) + ۲۴ دستگاه با مشخصات فنی کامل
 * اجرای اختیاری: php artisan db:seed --class=RealDataSeeder --force
 */
class RealDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPersonnel();
        $this->seedMachines();
    }

    private function seedPersonnel(): void
    {
        $dept = fn($n) => Department::firstOrCreate(['name' => $n])->id;
        $title = function ($name, $deptName, $parent = null) {
            return JobTitle::firstOrCreate(['name' => $name], [
                'department_id' => Department::firstOrCreate(['name' => $deptName])->id,
                'parent_id' => $parent,
            ])->id;
        };

        $rows = [
            ['1', 'آرش', 'ابراهیم پور', 'جلیل', null, 'married', 2, '2295357098', '860', '1355/03/07', 'شیراز', 'شیراز', 'مدیر تولید', 'تولید', '09125137318', null],
            ['2', 'سید مرتضی', 'رفیعی', 'محمد', null, 'married', 2, '2295969166', '792', '1340/08/14', 'شیراز', 'شیراز', 'مدیر تولید', 'تولید', '09171895310', null],
            ['3', 'اکبر', 'دریاگرد', 'اسحق', null, 'married', 4, '3469954933', '3', '1365/01/01', 'بندرجاسک', 'بندرجاسک', 'جوشکار', 'فنی و تعمیرات', '09173652037', null],
            ['4', 'سمانه', 'کشت کار', 'نواز', null, 'married', 0, '2433171520', '267', '1365/08/20', 'شیراز', 'شیراز', 'حسابدار', 'حسابداری', '09221785255', null],
            ['5', 'حوراء', 'اشرفی', null, null, 'married', 2, '0000000005', null, null, null, null, null, 'اداری', null, null],
            ['6', 'احسان', 'نادری پناه', 'دادخدا', '12441740', 'single', 0, '3020372380', '-', '1374/08/22', 'جیرفت', 'جیرفت', 'مسئول نیرو انسانی', 'منابع انسانی', '09024561001', null],
            ['7', 'محمدحسن', 'نادری پناه', 'دادخدا', '281607369', 'married', 0, '3020237408', '-', '1371/07/22', 'جیرفت', 'جیرفت', 'مسئول خرید ماهی', 'واحد خرید', '09178933376', null],
            ['8', 'وحید', 'فریدونی', 'عبدالرسول', '79612301', 'divorced', 2, '2372426788', '1', '1363/01/09', 'نورآباد ممسنی', 'کازرون', 'سرپرست تولید', 'تولید', '09935473646', null],
            ['9', 'مهران', 'ارجمند', 'مرادبخش', '366932299', 'single', 0, '3460162223', '-', '1380/01/01', null, null, 'سرپرست فنی', 'فنی و تعمیرات', '09939489648', null],
            ['10', 'مراد', 'بنانج', 'فولاد', '381734602', 'married', 4, '3460016876', '-', '1368/06/20', null, null, 'سرپرست فنی', 'فنی و تعمیرات', '09032122760', null],
            ['11', 'احمد', 'آراسته', 'محمد', '82268137', 'married', 3, '3469992487', '12', '1365/11/10', null, null, 'سرپرست فنی', 'فنی و تعمیرات', '09176259742', null],
            ['12', 'علی', 'کریمکی', 'کیدی', '157950104', 'married', 4, '3469608709', '85', '1352/06/12', 'بندرجاسک', 'بندرجاسک', 'نگهبان', 'انتظامات (نگهبانی)', '09900658470', null],
            ['13', 'حسین', 'کریمکی', 'مقبول', '214506477', 'single', 0, '3460012021', '-', '1368/10/08', 'بندرجاسک', 'بندرجاسک', 'نگهبان', 'انتظامات (نگهبانی)', '09172814941', null],
            ['14', 'مجید', 'نظری خواه', 'علی', '370158854', 'single', 0, '3030145417', '14066', '1358/08/01', 'جیرفت', 'جیرفت', 'سرپرست شیفت الف', 'تولید', '09014665611', 'الف'],
            ['15', 'یوسف', 'دمی زاده', 'اسمعیل', '4030618', 'divorced', 2, '3031515900', '26', '1360/12/10', 'جیرفت', 'جیرفت', 'کارگر ساده', 'تولید', '09372611634', 'الف'],
            ['16', 'مرادبخش', 'ارجمند', 'خدابخش', '5887252', 'married', 5, '3469562091', '-', '1351/03/10', null, null, 'کارگر ساده', 'تولید', '09011078329', 'الف'],
            ['17', 'حسن', 'نظری', 'علی', '224415797', 'married', 2, '3469966362', '-', '1367/04/12', null, null, 'کارگر ساده', 'تولید', '09396506256', 'الف'],
            ['18', 'محمد', 'نام نوا', 'اسماعیل', '208815211', 'married', 4, '3469667527', '24', '1356/05/10', null, null, 'کارگر ساده', 'تولید', '09164178841', 'الف'],
            ['19', 'عبدالله', 'زحمت پیشه', 'فیض اله', '204146902', 'married', 5, '3469992525', '16', '1359/08/20', null, null, 'سرپرست شیفت ب', 'تولید', '09179784829', 'ب'],
            ['20', 'علی', 'نظری', 'عظیم', '229783030', 'married', 3, '3469966753', '7', '1365/06/01', null, null, 'کارگر ساده', 'تولید', '09174976733', 'ب'],
            ['21', 'مصطفی', 'کوپشی', 'خداداد', null, 'single', 0, '3460176016', null, '1381/01/24', null, null, 'کارگر ساده', 'تولید', '09164357607', 'ب'],
            ['22', 'دادرحیم', 'سیف اللهی', 'پیشی', null, 'married', 4, '5860002408', null, '1365/09/04', null, null, 'کارگر ساده', 'تولید', '09179469630', 'ب'],
            ['23', 'حامد', 'نظری', 'محتاج', '76897370', 'married', 3, '3460036222', '-', '1369/10/14', null, null, 'سرپرست شیفت پ', 'تولید', '09170325236', 'پ'],
            ['24', 'مراد', 'دلداری', 'دادک', '377746400', 'married', 1, '3460147857', null, '1377/09/20', null, null, 'کارگر ساده', 'تولید', '09179783341', 'پ'],
            ['25', 'علی', 'نظری', 'عثمان', '301791971', 'married', 5, '3469992797', null, '1365/07/14', null, null, 'کارگر ساده', 'تولید', '09308183960', 'پ'],
            ['26', 'عثمان', 'آراسته', 'یوسف', '396101100', 'married', 3, '5860011490', '-', '1370/09/05', null, null, 'کارگر ساده', 'تولید', '09164325691', 'پ'],
            ['27', 'مراد', 'جنت پژوه', 'پیربخش', '364287238', 'married', 1, '3460240180', null, '1380/10/20', null, null, 'کارگر ساده', 'تولید', '09933317233', 'پ'],
        ];

        $parentSupervisor = $title('سرپرست تولید', 'تولید');
        $pattern12 = ShiftPattern::where('type', 'cycle_12_24')->first();
        $anchor = Jalalian::now()->getDay() > 1
            ? (new Jalalian(Jalalian::now()->getYear(), Jalalian::now()->getMonth(), 1))->toCarbon()
            : now()->startOfDay();
        $teamOffsets = ['الف' => 0, 'ب' => 1, 'پ' => 2];

        foreach ($rows as $r) {
            [$code, $fn, $ln, $father, $account, $marital, $children, $nc, $idNo, $birth, $birthPlace, $issuePlace, $job, $deptName, $phone, $team] = $r;
            $parent = ($job && str_contains($job, 'سرپرست شیفت')) ? $parentSupervisor : null;
            $p = Personnel::updateOrCreate(
                ['national_code' => $nc],
                [
                    'code' => $code, 'first_name' => $fn, 'last_name' => $ln, 'father_name' => $father,
                    'bank_name' => $account ? 'رفاه' : null, 'bank_account' => $account,
                    'marital_status' => $marital,
                    'has_no_children' => $marital === 'married' && (int)$children === 0,
                    'id_number' => ($idNo && $idNo !== '-') ? $idNo : null,
                    'birth_date' => $this->jToG($birth),
                    'birth_place' => $birthPlace, 'issue_place' => $issuePlace,
                    'gender' => in_array($fn, ['سمانه', 'حوراء']) ? 'female' : 'male',
                    'department_id' => $dept($deptName),
                    'job_title_id' => $job ? $title($job, $deptName, $parent) : null,
                    'phone' => $phone,
                    'is_local' => in_array($birthPlace, ['بندرجاسک']),
                    'hire_date' => $this->jToG('1403/01/15'),
                    'base_daily_wage' => 5541850,
                    'status' => 'active',
                ]
            );
            if ($marital === 'married' && (int)$children > 0 && $p->children()->count() === 0) {
                for ($i = 1; $i <= (int)$children; $i++) {
                    // دمو: جنسیت و تولد متنوع تا سناریوهای قانونی ماده ۸۶ قابل مشاهده باشد
                    // (پسر زیر/بالای ۱۸، دختر مجرد نیازمند کنترل ۶ماهه و ...)
                    $isBoy = ($p->id + $i) % 2 === 1;
                    $ageYears = 4 + (($p->id * 3 + $i * 7) % 18); // ۴ تا ۲۱ سال
                    $p->dependents()->create([
                        'relation' => 'child',
                        'full_name' => "فرزند {$i} {$ln}",
                        'gender' => $isBoy ? 'male' : 'female',
                        'birth_date' => now()->subYears($ageYears)->subDays(($p->id * 11 + $i * 37) % 330)->toDateString(),
                        'is_student' => !$isBoy ? false : ($ageYears >= 18 && $i % 2 === 0), // بعضی پسران ۱۸+ دانشجو
                        'marital_status' => $isBoy ? null : 'single',
                    ]);
                }
            }
            if ($team && $pattern12 && !$p->shiftAssignments()->exists()) {
                $p->shiftAssignments()->create([
                    'shift_pattern_id' => $pattern12->id, 'team' => $team,
                    'start_date' => $anchor, 'anchor_date' => $anchor,
                    'team_offset' => $teamOffsets[$team] ?? 0,
                ]);
            }
        }

        // حساب ادمین دمو (احسان) با رمز Demo@1234
        $ehsan = Personnel::where('national_code', '3020372380')->first();
        if ($ehsan) {
            User::updateOrCreate(
                ['mobile' => $ehsan->phone],
                ['name' => $ehsan->full_name, 'email' => 'admin@fanavaran-darya.local',
                 'password' => Hash::make('Demo@1234'), 'password_enabled' => true, 'otp_enabled' => true,
                 'personnel_id' => $ehsan->id, 'role_id' => Role::where('key', 'admin')->first()?->id,
                 'mobile_verified_at' => now(), 'is_active' => true, 'approval_status' => 'approved']
            );
        }
    }

    private function seedMachines(): void
    {
        $machines = [
            ['بالابر 1 (از استخر به بچ 1 و 2)', 'ELV-01', '120', 'B-44', '10', '20', null, '32', '17-25', '4KwH'],
            ['بالابر 2 (از بچ 2 به بچ 3)', 'ELV-02', '100', 'ندارد', null, null, null, '32', '17-25', '3KwH'],
            ['بالابر 3 (از استخر به پخت ایرانی و اوکراین)', 'ELV-03', '100', 'ندارد', null, null, null, '25', '9-13', null],
            ['بالابر 4 (کف سالن به بچ)', 'ELV-04', '80', 'ندارد', null, null, null, '25', '12-18', null],
            ['بالابر 5 (خشک کن 3 به 4)', 'ELV-05', '100', 'ندارد', null, null, null, '40', '12-18', '3KwH', 'موتور ۶۳ دور (طبق یادداشت فایل)'],
            ['بالابر 6 (خشک کن 1 به 2)', 'ELV-06', '80', 'ندارد', null, null, null, '25', '6-13', null],
            ['بالابر 7 (خشک کن 2 به 3)', 'ELV-07', '80', 'ندارد', null, null, null, '25', '12-18', '2.2KwH', 'موتور ۶۳ دور (طبق یادداشت فایل)'],
            ['بالابر 8 (پرس ایرانی به خشک کن 1)', 'ELV-08', '80', 'ندارد', null, null, null, '18', '6-13', null],
            ['بالابر 9 (بونکر به اوکراین)', 'ELV-09', '80', 'ندارد', null, null, null, '18', '12-18', null],
            ['بالابر متحرک', 'ELV-MOB', null, null, null, null, null, '40', '23-32', null],
            ['پخت اوکراین', 'COOK-UKR', null, null, null, null, null, '32', '17-25', null],
            ['خشک کن اوکراین', 'DRY-UKR', null, null, null, null, null, '25', '17-25', null],
            ['پخت ایرانی', 'COOK-IR', null, 'B-66', '9.5', '29.5', null, '25', '12-18', null],
            ['پرس ایرانی', 'PRESS-IR', null, 'C-84', '13.5', '30', '4.9', '32', '15-22', null],
            ['خشک کن 1', 'DRY-01', '140', 'B-44', '10.5', '21', null, '25', '12-18', null],
            ['خشک کن 2', 'DRY-02', '160', 'B-53', '13.5', '24', null, '32', '17-25', null],
            ['خشک کن 3', 'DRY-03', '160', 'B-57', '13.8 (14)', '29.5', null, '32', '17-25', null],
            ['خشک کن 4', 'DRY-04', '140', 'B-61', '20', '27.5', null, '40', '12-18 و 17-25', null],
            ['بچ 1', 'BATCH-01', '160 D', 'C-51Li', '14', null, null, '65', '80-93', null],
            ['بچ 2', 'BATCH-02', '200 D', 'C-84Li', '14', '20', null, '95', '80-125', null],
            ['بچ 3', 'BATCH-03', '200 D', 'C-98', null, null, null, '80', '63-80', null],
            ['آسیاب', 'MILL-01', null, 'B-92', null, null, null, '65', '7-50', null],
            ['بالابر آسیاب', 'ELV-MILL', null, null, null, null, null, '36', '10-16', null],
            ['پمپ باد', 'AIRPUMP', null, 'A-50', null, null, null, null, null, null],
        ];
        $fields = ['زنجیر', 'تسمه', 'پولی موتور', 'پولی گیربکس', 'قطر شافت', 'کنتاکتور', 'بی متال', 'قدرت موتور'];

        foreach ($machines as $m) {
            $name = $m[0]; $code = $m[1];
            $isElv = str_starts_with($code, 'ELV');
            $machine = Machine::updateOrCreate(
                ['code' => $code],
                ['name' => $name,
                 'category' => $isElv ? 'حمل و نقل' : 'تولید',
                 'location' => 'سالن تولید', 'status' => 'active',
                 'description' => 'ثبت‌شده از فایل «اطلاعات دستگاه ها» — چک‌لیست هفتگی: گریس‌کاری، روغن گیربکس، موتور، بلبرینگ، زنجیر' . (isset($m[10]) ? ' | ' . $m[10] : '')]
            );
            if ($machine->groups()->count() === 0) {
                $group = $machine->groups()->create(['title' => 'مشخصات فنی (انتقال قدرت و برق)', 'sort' => 1]);
                foreach ($fields as $i => $fieldName) {
                    $value = $m[$i + 2] ?? null;
                    if ($value === null || $value === '') continue;
                    $unit = match ($fieldName) {
                        'پولی موتور', 'پولی گیربکس', 'قطر شافت' => 'cm',
                        'کنتاکتور', 'بی متال' => 'A',
                        default => '',
                    };
                    $group->attributes_()->create(['title' => $fieldName, 'value' => $value, 'unit' => $unit, 'sort' => $i]);
                }
            }
        }
    }

    private function jToG(?string $j): ?string
    {
        if (!$j) return null;
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) return null;
        try { return (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon()->toDateString(); }
        catch (\Throwable) { return null; }
    }
}
