<?php

namespace Database\Seeders;

use App\Models\ChatRoom;
use App\Models\Customer;
use App\Models\Holiday;
use App\Models\PartnerCompany;
use App\Models\Personnel;
use App\Models\Supplier;
use App\Models\WorkSite;
use Illuminate\Database\Seeder;
use Morilog\Jalali\Jalalian;

/**
 * ═══════════════════════════════════════════════════════════════
 *  سیدر جامع محتوای دمو — اجرای کامل پس از نصب (گزینه ویزارد)
 * ═══════════════════════════════════════════════════════════════
 *  همه‌چیز را یکجا می‌سازد:
 *   ۱) RealDataSeeder  → ۲۷ پرسنل واقعی + ۲۴ دستگاه + شیفت‌های الف/ب/پ
 *   ۲) DemoFlowSeeder  → گردش‌های تایید + حساب‌های دمو + چند نقشه + تنخواه
 *   ۳) باسکول          → ۳۰ قبض واقعی از CSV (صیادان و رانندگان خودکار ساخته می‌شوند)
 *   ۴) حضور و غیاب     → کارکرد ماهانه نمونه از CSV
 *   ۵) گروه‌های چت     → شیفت الف/ب/پ + مدیران کارخانه
 *   ۶) سایت‌های GPS    → کارخانه بندرجاسک + دفتر شیراز
 *   ۷) مشتری/شرکت همکار/تامین‌کننده نمونه + صورتجلسه حمل نمونه
 *   ۸) انبار نمونه + تعطیلات رسمی نمونه
 *
 *  همه با firstOrCreate/updateOrCreate — اجرای دوباره داده تکراری نمی‌سازد.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        /* ---------- ۱) پرسنل و دستگاه‌های واقعی ---------- */
        (new RealDataSeeder())->setContainer($this->container ?? app())->run();

        /* ---------- ۲) گردش‌های تایید + حساب‌های دمو ---------- */
        (new DemoFlowSeeder())->setContainer($this->container ?? app())->run();

        /* ---------- ۳) باسکول: ۳۰ قبض واقعی ---------- */
        $this->seedWeighbridge();

        /* ---------- ۴) حضور و غیاب: کارکرد کامل ماه جاری در DemoShowcaseSeeder ساخته می‌شود ---------- */

        /* ---------- ۵) گروه‌های چت ---------- */
        $this->seedChatRooms();

        /* ---------- ۶) سایت‌های کاری GPS ---------- */
        $this->seedWorkSites();

        /* ---------- ۷) بازرگانی: مشتری، شرکت همکار، تامین‌کننده، صورتجلسه ---------- */
        $this->seedCommerce();

        /* ---------- ۸) انبار و تعطیلات ---------- */
        $this->seedWarehouse();
        $this->seedHolidays();

        /* ---------- ۹) سوابق بیمه تامین اجتماعی (فایل واقعی احسان) ---------- */
        $this->seedInsuranceHistory();

        /* ---------- ۱۰) نمایش کامل فازهای اخیر ----------
         * کارکرد ماه جاری (چرخش ۱۲/۲۴ + اداری) + فیش حقوقی ساعتی همه پرسنل
         * + وام/مساعده با قسط + قرارداد با داور و ضامنین + مرخصی‌ها
         * + پرسنل ترک‌کار با تسویه خودکار */
        (new DemoShowcaseSeeder())->setContainer($this->container ?? app())->run();

        /* ---------- ۱۱) پوشش کامل بخش‌های باقی‌مانده برای تست جامع ----------
         * وام/مساعده در گردش، همه انواع مرخصی قانونی، ماموریت + هزینه،
         * تنخواه (شارژ/هزینه‌ها)، تسک/یادداشت، نامه رسمی + امضا، کارتابل غنی،
         * فاکتور + زنجیره مودیان، گواهی اشتغال، تعمیرات، کاردکس، واریزی صیادان،
         * ترددهای GPS (سالم/مشکوک)، گفتگوهای چت، مشتریان و صورتجلسات متعدد */
        (new DemoFullSeeder())->setContainer($this->container ?? app())->run();
    }

    /* ================= سوابق بیمه (سنوات) ================= */

    private function seedInsuranceHistory(): void
    {
        if (\App\Models\InsuranceHistory::count() > 0) return;

        // نام کارگاه شرکت — مبنای تطبیق خودکار «لحاظ در سنوات»
        \App\Models\AppSetting::set('company_workshop_name', 'شرکت فن آوران دریا');
        // شماره کارگاه‌های شرکت (از گزارش واقعی تامین اجتماعی): کارخانه + دفتر
        \App\Models\AppSetting::set('company_workshop_code', '7633400001,9000490073');

        $pdf = database_path('demo/insurance-ehsan.pdf');
        if (!file_exists($pdf)) return;

        try {
            $raw = \App\Services\SeniorityService::rawText($pdf);
            $identity = \App\Services\SeniorityService::extractIdentity($raw);
            [$person] = \App\Services\SeniorityService::matchPersonnel($identity);
            if (!$person) return;

            $res = \App\Services\SeniorityService::extractFromPdf($pdf);
            if (empty($res['rows'])) return;

            $saved = \App\Services\SeniorityService::saveRows($person, $res['rows'], 'pdf');
            if (!$person->insurance_number && $identity['insurance_number']) {
                $person->update(['insurance_number' => $identity['insurance_number']]);
            }
            $this->command?->info('سوابق بیمه دمو (احسان): ' . ($saved['saved'] + $saved['updated']) . ' سال از گزارش رسمی تامین اجتماعی ثبت شد.');
        } catch (\Throwable $e) {
            $this->command?->warn('سوابق بیمه دمو: ' . $e->getMessage());
        }
    }

    /* ================= باسکول ================= */

    private function seedWeighbridge(): void
    {
        if (\App\Models\WeighbridgeRecord::count() > 0) return; // قبلاً ایمپورت شده

        $csv = database_path('demo/weighbridge-demo.csv');
        if (!file_exists($csv)) return;

        try {
            $res = \App\Services\WeighbridgeImportService::import($csv);
            $this->command?->info('باسکول دمو: ' . ($res['saved'] ?? 0) . ' قبض ایمپورت شد.');
        } catch (\Throwable $e) {
            $this->command?->warn('باسکول دمو: ' . $e->getMessage());
        }
    }

    /* ================= حضور و غیاب ================= */

    private function seedAttendance(): void
    {
        if (\App\Models\AttendanceRecord::count() > 0) return;

        // ۱۰ روز اخیر برای پرسنل شیفتی — چرخش صحیح 12/24 طبق تیم الف/ب/پ
        $assignments = \App\Models\ShiftAssignment::with('personnel')->get();
        if ($assignments->isEmpty()) return;

        $saved = 0;
        foreach ($assignments->take(9) as $asg) {
            if (!$asg->personnel) continue;
            for ($d = 10; $d >= 1; $d--) {
                $date = now()->subDays($d);
                // چرخش 12/24: هر تیم ۱۲ساعت صبح، ۱۲ساعت شب، ۲۴ساعت استراحت
                $slot = ($date->diffInDays(now()->subDays(30)) * 2 + ($d % 2)) % 3;
                $team = ['الف' => 0, 'ب' => 1, 'پ' => 2][$asg->team] ?? 0;
                $phase = ($slot - $team + 3) % 3; // 0=صبح 1=شب 2=استراحت

                if ($phase === 2) continue; // استراحت — رکورد نمی‌خواهد
                $isNight = $phase === 1;

                \App\Models\AttendanceRecord::firstOrCreate(
                    ['personnel_id' => $asg->personnel_id, 'date' => $date->toDateString()],
                    [
                        'jdate' => Jalalian::fromCarbon($date)->format('Y/m/d'),
                        'day_type' => 'work',
                        'check_in' => $isNight ? '19:00' : '07:00',
                        'check_out' => $isNight ? '07:00' : '19:00',
                        'check_out_next_day' => $isNight,
                        'worked_minutes' => 720,
                        'night_minutes' => $isNight ? 480 : 0,
                        'source' => 'demo',
                    ]
                );
                $saved++;
            }
        }
        $this->command?->info("حضورغیاب دمو: $saved رکورد ۱۰ روز اخیر (چرخش 12/24) ساخته شد.");
    }

    /* ================= گروه‌های چت ================= */

    private function seedChatRooms(): void
    {
        $ehsan = Personnel::where('national_code', '3020372380')->first();
        if (!$ehsan) return;

        $groups = [
            'گروه شیفت الف' => ['team' => 'الف'],
            'گروه شیفت ب' => ['team' => 'ب'],
            'گروه شیفت پ' => ['team' => 'پ'],
            'گروه مدیران کارخانه' => ['managers' => true],
        ];

        foreach ($groups as $name => $cfg) {
            $room = ChatRoom::firstOrCreate(
                ['name' => $name, 'type' => 'group'],
                ['created_by' => $ehsan->id, 'active' => true]
            );
            // سازنده عضو شود
            $room->members()->firstOrCreate(['personnel_id' => $ehsan->id], ['role' => 'owner']);

            if (isset($cfg['team'])) {
                $ids = \App\Models\ShiftAssignment::where('team', $cfg['team'])->pluck('personnel_id');
                foreach ($ids as $pid) {
                    $room->members()->firstOrCreate(['personnel_id' => $pid], ['role' => 'member']);
                }
            }
            if (isset($cfg['managers'])) {
                foreach (['2295357098', '2433171520', '3020372380'] as $nc) { // آرش، سمانه، احسان
                    $p = Personnel::where('national_code', $nc)->first();
                    if ($p) $room->members()->firstOrCreate(['personnel_id' => $p->id], ['role' => $nc === '3020372380' ? 'owner' : 'member']);
                }
            }
        }
        $this->command?->info('گروه‌های چت دمو ساخته شد.');
    }

    /* ================= سایت‌های GPS ================= */

    private function seedWorkSites(): void
    {
        WorkSite::firstOrCreate(
            ['name' => 'کارخانه بندرجاسک'],
            ['latitude' => 25.6446, 'longitude' => 57.7745, 'radius_m' => 400,
             'utm_zone' => '40R', 'utm_easting' => 577743, 'utm_northing' => 2836470,
             'address' => 'بندرجاسک — سایت کارخانه پودر و روغن ماهی', 'active' => true]
        );
        WorkSite::firstOrCreate(
            ['name' => 'دفتر مرکزی شیراز'],
            ['latitude' => 29.5918, 'longitude' => 52.5837, 'radius_m' => 200,
             'address' => 'شیراز — دفتر اداری', 'active' => true]
        );
    }

    /* ================= بازرگانی ================= */

    private function seedCommerce(): void
    {
        // مشتری نمونه
        $customer = Customer::firstOrCreate(
            ['name' => 'خوراک‌سازان جنوب'],
            ['company_name' => 'خوراک‌سازان جنوب', 'business_field' => 'تولید خوراک آبزیان',
             'mobile' => '09173000001', 'phone' => '07132220000', 'city' => 'شیراز',
             'address' => 'شیراز، شهرک صنعتی بزرگ', 'notes' => 'خریدار پودر ماهی ۶۵٪ — مشتری دمو']
        );

        // صورتجلسه حمل نمونه
        if (\App\Models\ShipmentReport::count() === 0) {
            $driver = \App\Models\Driver::first();
            $s = \App\Models\ShipmentReport::create([
                'number' => \App\Models\ShipmentReport::nextNumber(),
                'customer_id' => $customer->id,
                'ship_date' => now()->subDays(3),
                'product_name' => 'پودر ماهی ۶۵٪ پروتئین',
                'weight_kg' => 24000, 'bags_count' => 960,
                'unit_price' => 850000, 'total_price' => 24000 * 850000,
                'driver_id' => $driver?->id, 'driver_name' => $driver->name ?? 'راننده نمونه',
                'driver_phone' => $driver->phone ?? null, 'vehicle_plate' => $driver->plate ?? null,
                'destination' => 'شیراز — شهرک صنعتی بزرگ', 'receiver_name' => 'رضا کاظمی',
                'description' => 'صورتجلسه نمونه دمو — با اسکن QR نسخه آنلاین را ببینید.',
                'token' => \Illuminate\Support\Str::random(48),
            ]);
            $s->update(['hash' => $s->computeHash()]);
        }

        // شرکت همکار نمونه
        PartnerCompany::firstOrCreate(
            ['name' => 'حمل و نقل ساحل جنوب'],
            ['business_field' => 'باربری و حمل جاده‌ای', 'relation_type' => 'transport',
             'contact_person' => 'ماشاءالله رئیسی', 'mobile' => '09173000002',
             'city' => 'بندرعباس', 'active' => true, 'notes' => 'شرکت همکار دمو']
        );

        // تامین‌کننده نمونه با اقلام
        $sup = Supplier::firstOrCreate(
            ['name' => 'ابزار یراق جاسک'],
            ['kind' => 'store', 'contact_person' => 'حسین احمدی', 'phone' => '07642520000',
             'mobile' => '09171112233', 'city' => 'بندرجاسک',
             'address' => 'بلوار امام، جنب بانک ملی',
             'working_hours' => 'شنبه تا پنجشنبه ۸ تا ۱۳ و ۱۶ تا ۲۱',
             'google_link' => 'https://maps.app.goo.gl/demo', 'active' => true,
             'notes' => 'تامین‌کننده دمو — قطعات و ابزار']
        );
        foreach ([
            ['تسمه B-44', 'قطعات', 'عدد', 850000],
            ['الکترود ۶۰۱۳', 'جوشکاری', 'بسته', 4200000],
            ['بلبرینگ 6205', 'قطعات', 'عدد', 1250000],
        ] as [$item, $cat, $unit, $price]) {
            $sup->items()->firstOrCreate(['item_name' => $item], [
                'category' => $cat, 'unit' => $unit, 'last_price' => $price,
                'last_purchase_date' => now()->subDays(20),
            ]);
        }

        // مراجع نمایشگاه نمونه
        \App\Models\ExpoVisitor::firstOrCreate(
            ['phone' => '09173000005'],
            ['first_name' => 'مهدی', 'last_name' => 'کریمی', 'position' => 'مدیر خرید',
             'company_name' => 'خوراک‌سازان جنوب', 'business_field' => 'خوراک آبزیان',
             'city' => 'شیراز', 'expo_name' => 'نمایشگاه شیلات تهران',
             'visit_date' => now()->subDays(10), 'notes' => 'علاقه‌مند به پودر ماهی ۶۵٪ — مراجع دمو']
        );

        $this->command?->info('داده‌های بازرگانی دمو ساخته شد.');
    }

    /* ================= انبار ================= */

    private function seedWarehouse(): void
    {
        // firstOrCreate — اجرای دوباره داده تکراری نمی‌سازد

        // انبار مطابق قطعات واقعی دستگاه‌های فایل «اطلاعات دستگاه ها»:
        // همه تسمه‌ها و زنجیرهای مصرفی خط تولید + قطعات برق (کنتاکتور/بی‌متال) + مصرفی عمومی
        $cats = [
            'تسمه (مطابق دستگاه‌های خط تولید)' => [
                ['BLT-B44', 'تسمه B-44 (بالابر ۱ و خشک‌کن ۱)', 'عدد', 12, 4],
                ['BLT-B53', 'تسمه B-53 (خشک‌کن ۲)', 'عدد', 8, 4],
                ['BLT-B57', 'تسمه B-57 (خشک‌کن ۳)', 'عدد', 8, 4],
                ['BLT-B61', 'تسمه B-61 (خشک‌کن ۴)', 'عدد', 8, 4],
                ['BLT-B66', 'تسمه B-66 (پخت ایرانی)', 'عدد', 6, 3],
                ['BLT-B92', 'تسمه B-92 (آسیاب)', 'عدد', 6, 3],
                ['BLT-A50', 'تسمه A-50 (پمپ باد)', 'عدد', 4, 2],
                ['BLT-C84', 'تسمه C-84 (پرس ایرانی)', 'عدد', 6, 3],
                ['BLT-C51L', 'تسمه C-51Li (بچ ۱)', 'عدد', 4, 2],
                ['BLT-C84L', 'تسمه C-84Li (بچ ۲)', 'عدد', 4, 2],
                ['BLT-C98', 'تسمه C-98 (بچ ۳)', 'عدد', 4, 2],
            ],
            'زنجیر (مطابق دستگاه‌های خط تولید)' => [
                ['CHN-80', 'زنجیر ۸۰ (بالابرهای ۴/۶/۷/۸/۹)', 'متر', 20, 6],
                ['CHN-100', 'زنجیر ۱۰۰ (بالابرهای ۲/۳/۵)', 'متر', 15, 5],
                ['CHN-120', 'زنجیر ۱۲۰ (بالابر ۱)', 'متر', 10, 4],
                ['CHN-140', 'زنجیر ۱۴۰ (خشک‌کن ۱ و ۴)', 'متر', 10, 4],
                ['CHN-160', 'زنجیر ۱۶۰ (خشک‌کن ۲ و ۳)', 'متر', 10, 4],
                ['CHN-160D', 'زنجیر ۱۶۰ دوبل (بچ ۱)', 'متر', 8, 3],
                ['CHN-200D', 'زنجیر ۲۰۰ دوبل (بچ ۲ و ۳)', 'متر', 8, 3],
            ],
            'برق صنعتی (مطابق تابلو دستگاه‌ها)' => [
                ['ELC-CNT25', 'کنتاکتور 25A', 'عدد', 4, 2],
                ['ELC-CNT32', 'کنتاکتور 32A', 'عدد', 5, 2],
                ['ELC-CNT40', 'کنتاکتور 40A', 'عدد', 4, 2],
                ['ELC-CNT65', 'کنتاکتور 65A (بچ ۱ / آسیاب)', 'عدد', 2, 1],
                ['ELC-CNT80', 'کنتاکتور 80A (بچ ۳)', 'عدد', 2, 1],
                ['ELC-CNT95', 'کنتاکتور 95A (بچ ۲)', 'عدد', 2, 1],
                ['ELC-BM1218', 'بی‌متال 12-18', 'عدد', 6, 2],
                ['ELC-BM1725', 'بی‌متال 17-25', 'عدد', 6, 2],
                ['ELC-BM2332', 'بی‌متال 23-32 (بالابر متحرک)', 'عدد', 2, 1],
                ['ELC-BM80125', 'بی‌متال 80-125 (بچ ۲)', 'عدد', 2, 1],
            ],
            'قطعات مکانیکی' => [
                ['MEC-BRG6205', 'بلبرینگ 6205', 'عدد', 10, 4],
                ['MEC-BRG6308', 'بلبرینگ 6308', 'عدد', 6, 3],
                ['MEC-SHAFT49', 'شافت ۴.۹ سانتی (پرس ایرانی)', 'عدد', 2, 1],
                ['MEC-GRS', 'گریس صنعتی (چک‌لیست هفتگی)', 'کیلو', 40, 10],
                ['MEC-OIL90', 'روغن گیربکس ۹۰', 'لیتر', 60, 20],
            ],
            'مصرفی عمومی' => [
                ['CON-ELC6013', 'الکترود ۶۰۱۳', 'بسته', 15, 5],
                ['CON-BAG25', 'کیسه ۲۵ کیلویی پودر ماهی', 'عدد', 2000, 500],
                ['CON-GLV', 'دستکش کار', 'جفت', 50, 15],
            ],
        ];

        foreach ($cats as $catName => $items) {
            $cat = \App\Models\WarehouseCategory::firstOrCreate(['name' => $catName]);
            foreach ($items as [$code, $name, $unit, $stock, $min]) {
                \App\Models\WarehouseItem::firstOrCreate(
                    ['code' => $code],
                    ['name' => $name, 'category_id' => $cat->id,
                     'unit' => $unit, 'stock' => $stock, 'min_stock' => $min]
                );
            }
        }
        $this->command?->info('انبار دمو ساخته شد.');
    }

    /* ================= تعطیلات ================= */

    private function seedHolidays(): void
    {
        // تعطیلات رسمی کامل ۱۳۸۰ تا ۱۴۰۵ — شمسی ثابت + قمری (تبدیل تقویم)
        if (\App\Models\Holiday::count() > 500) return; // قبلاً تولید شده
        $res = \App\Services\IranHolidayService::seedRange(1380, 1405, 'demo');
        $total = array_sum($res);
        $this->command?->info("تعطیلات رسمی ۱۳۸۰ تا ۱۴۰۵: $total مورد (شمسی + قمری) ثبت شد.");
    }
}
