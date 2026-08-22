<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * 🧪 مجموعه تست رگرسیون خودکار (v5.21) —
 * پیش از هر انتشار: php artisan test
 * روی دیتابیس دموی موجود اجرا می‌شود (بدون RefreshDatabase تا داده دمو حفظ شود).
 */
class CoreRegressionTest extends TestCase
{
    private function admin(): \App\Models\User
    {
        return \App\Models\User::where('mobile', '09024561001')->firstOrFail();
    }

    /** همه صفحات کلیدی GET باید 200 بدهند */
    public function test_all_key_pages_render(): void
    {
        $user = $this->admin();
        // پذیرش سیاست‌نامه برای عبور از میدل‌ور
        $user->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        $pages = [
            '/', '/personnel', '/payroll', '/invoices', '/moadian', '/shipments', '/weighbridge',
            '/ntsw', '/gl', '/bi', '/bankfinance', '/warehouse', '/machines', '/tasks', '/customers',
            '/correspondence', '/letters', '/chat', '/pettycash', '/jobdesc',
            '/production', '/cheques', '/financepro/reconcile', '/financepro/statements',
            '/financepro/assets', '/financepro/budgets', '/hrpro/reviews', '/hrpro/hse',
            '/hrpro/trainings', '/hrpro/orgchart', '/sales', '/sales/proformas', '/reports/builder',
            '/security', '/tv',
        ];
        foreach ($pages as $page) {
            $res = $this->actingAs($user)->get($page);
            $this->assertContains($res->status(), [200, 302], "صفحه {$page} خطا داد: {$res->status()}");
        }
    }

    /** موتور حقوق: مقادیر قانونی ۱۴۰۵ */
    public function test_payroll_settings_1405_legal_values(): void
    {
        $s = \App\Models\PayrollSetting::forYear(1405);
        $this->assertNotNull($s, 'تنظیمات ۱۴۰۵ موجود نیست');
        $this->assertEquals(5541850, (float) $s->min_daily_wage, 'حداقل مزد روزانه ۱۴۰۵');
        $this->assertEquals(5000000, (float) $s->marriage_allowance, 'حق تاهل ۱۴۰۵');
        $this->assertEquals(400000000, (float) ($s->tax_brackets[0]['up_to'] ?? 0), 'معافیت مالیات ماهانه ۱۴۰۵');
    }

    /** مالیات پلکانی: تطبیق رقم‌به‌رقم */
    public function test_tax_brackets_calculation(): void
    {
        $s = \App\Models\PayrollSetting::forYear(1405);
        $this->assertEquals(0, \App\Services\PayrollEngine::calcTax(350000000, $s->tax_brackets), 'زیر معافیت باید صفر باشد');
        $this->assertEquals(10000000, \App\Services\PayrollEngine::calcTax(500000000, $s->tax_brackets), '۵۰م تومان → ۱م تومان');
        $this->assertEquals(190000000, \App\Services\PayrollEngine::calcTax(1500000000, $s->tax_brackets), '۱۵۰م تومان → ۱۹م تومان');
    }

    /** حسابداری: سند نامتراز باید Exception بدهد */
    public function test_gl_rejects_unbalanced_entry(): void
    {
        \App\Services\GlService::seedAccounts(null);
        $this->expectException(\InvalidArgumentException::class);
        \App\Services\GlService::post('1405/01/01', 'تست نامتراز', [
            ['account_id' => \App\Services\GlService::acc('1101'), 'debit' => 1000, 'credit' => 0],
            ['account_id' => \App\Services\GlService::acc('4101'), 'debit' => 0, 'credit' => 900],
        ], 'test_unbalanced', random_int(1000000, 9999999));
    }

    /** تولید: راندمان و بهای تمام‌شده */
    public function test_production_yield_and_cost(): void
    {
        $batch = new \App\Models\ProductionBatch([
            'fish_input_kg' => 10000, 'fish_cost' => 1500000000,
            'labor_cost' => 200000000, 'energy_cost' => 100000000,
            'depreciation_cost' => 50000000, 'overhead_cost' => 0,
        ]);
        $batch->setRelation('outputs', collect([
            new \App\Models\ProductionOutput(['product' => 'fishmeal', 'quantity_kg' => 2200]),
            new \App\Models\ProductionOutput(['product' => 'fishoil', 'quantity_kg' => 500]),
        ]));
        $this->assertEquals(22.0, $batch->mealYield(), 'راندمان پودر ۲۲٪');
        $this->assertEquals(1850000000, $batch->totalCost(), 'جمع بهای تمام‌شده');
        $this->assertEquals(840909, $batch->costPerMealKg(), 'بهای هر کیلو پودر بدون کسر روغن');
    }

    /** QC: درجه‌بندی خودکار */
    public function test_qc_auto_grading(): void
    {
        $this->assertEquals('A', \App\Models\QcTest::autoGrade(66, 90));
        $this->assertEquals('B', \App\Models\QcTest::autoGrade(62, 110));
        $this->assertEquals('C', \App\Models\QcTest::autoGrade(55, null));
        $this->assertNull(\App\Models\QcTest::autoGrade(null, 100));
    }

    /** چک: روزهای سررسید */
    public function test_cheque_due_days(): void
    {
        $c = new \App\Models\Cheque(['due_date' => now()->addDays(5)->toDateString()]);
        $this->assertEquals(5, $c->daysToDue());
    }

    /** استهلاک خط مستقیم */
    public function test_fixed_asset_depreciation(): void
    {
        $a = new \App\Models\FixedAsset(['cost' => 1200000000, 'salvage' => 0, 'useful_life_years' => 10, 'accumulated' => 0]);
        $this->assertEquals(10000000, $a->monthlyDepreciation(), 'استهلاک ماهانه = بها ÷ ۱۲۰');
        $a->accumulated = 1195000000;
        $this->assertEquals(5000000, $a->monthlyDepreciation(), 'ماه آخر فقط باقیمانده');
    }

    /** TOTP: کد تولیدشده باید تایید شود */
    public function test_totp_roundtrip(): void
    {
        $secret = \App\Services\TotpService::generateSecret();
        $this->assertEquals(32, strlen($secret));
        // کد فعلی را با reflection حساب و verify می‌کنیم
        $ref = new \ReflectionMethod(\App\Services\TotpService::class, 'code');
        $code = $ref->invoke(null, $secret, (int) floor(time() / 30));
        $this->assertTrue(\App\Services\TotpService::verify($secret, $code));
        $this->assertFalse(\App\Services\TotpService::verify($secret, '000000'));
    }

    /** موتور UTF-8: تبدیل و نرمال‌سازی */
    public function test_persian_converter(): void
    {
        $this->assertEquals('علی ۱۲۳', str_replace(['1','2','3'], ['۱','۲','۳'], \App\Services\PersianFileConverter::normalizeFa('علي 123')));
        $this->assertEquals(3759000, \App\Services\PersianFileConverter::toAmount('3,759,000'));
        $this->assertEquals('1404/12/13', \App\Services\PersianFileConverter::toJdate('۱۴۰۴/۱۲/۱۳'));
        // Windows-1256 → UTF-8
        $cp = iconv('UTF-8', 'WINDOWS-1256//IGNORE', 'نام مشتري : تست');
        $out = \App\Services\PersianFileConverter::toUtf8($cp);
        $this->assertTrue(mb_check_encoding($out, 'UTF-8'));
        $this->assertStringContainsString('مشتری', $out); // ي → ی هم نرمال شده
    }

    /** نرخ بازه‌ای: اولویت شخصی بر گروهی */
    public function test_price_period_resolution(): void
    {
        \App\Models\PricePeriod::where('note', 'like', 'تست‌یونیت%')->delete();
        \App\Models\PricePeriod::create(['scope_type' => 'fisherman', 'scope_id' => null, 'from_jdate' => '1404/01/01', 'to_jdate' => '1404/02/31', 'price_per_kg' => 100000, 'note' => 'تست‌یونیت گروهی']);
        \App\Models\PricePeriod::create(['scope_type' => 'fisherman', 'scope_id' => 999888, 'from_jdate' => '1404/02/01', 'to_jdate' => '1404/02/31', 'price_per_kg' => 120000, 'note' => 'تست‌یونیت شخصی']);
        $this->assertEquals(100000, \App\Models\PricePeriod::resolve('fisherman', 999888, '1404/01/15'), 'فقط گروهی');
        $this->assertEquals(120000, \App\Models\PricePeriod::resolve('fisherman', 999888, '1404/02/15'), 'شخصی مقدم');
        $this->assertNull(\App\Models\PricePeriod::resolve('fisherman', 999888, '1399/05/01'), 'خارج همه بازه‌ها');
        \App\Models\PricePeriod::where('note', 'like', 'تست‌یونیت%')->delete();
    }

    /** API: ورود و توکن */
    public function test_api_login_and_me(): void
    {
        $res = $this->postJson('/api/v1/login', ['mobile' => '09024561001', 'password' => 'Demo@1234']);
        $res->assertStatus(200)->assertJsonStructure(['token', 'user']);
        $token = $res->json('token');
        $this->withHeader('Authorization', 'Bearer ' . $token)->getJson('/api/v1/me')->assertStatus(200);
        $this->withHeader('Authorization', 'Bearer ' . $token)->getJson('/api/v1/my/payslips')->assertStatus(200);
    }

    /** (v5.23) موتور مالیات: معافیت مزایای رفاهی طبق آرای هیات عمومی دیوان عدالت اداری */
    public function test_tax_engine_welfare_exemption(): void
    {
        $brackets = [
            ['up_to' => 400000000, 'rate' => 0],
            ['up_to' => 800000000, 'rate' => 0.10],
            ['up_to' => null, 'rate' => 0.15],
        ];
        $earnings = [
            'monthly_wage' => 500000000,      // مشمول
            'overtime' => 50000000,           // مشمول
            'reward' => 20000000,             // پاداش موردی — مشمول (بودجه اخیر + دادنامه ۷۰۸۱۸۹)
            'housing' => 30000000,            // رفاهی — معاف
            'grocery' => 22000000,            // رفاهی — معاف
            'child_allowance' => 16625550,    // رفاهی — معاف
            'marriage_allowance' => 5000000,  // رفاهی — معاف
            'production_bonus' => 10000000,   // پاداش افزایش تولید — رفاهی/انگیزه‌ای (دادنامه ۱۱۸۵) — معاف
        ];
        $insurance = 40000000;

        // ① حالت قانونی (پیش‌فرض): رفاهیات + بیمه از مشمول خارج می‌شوند
        $r = \App\Services\TaxEngine::compute($earnings, $insurance, $brackets, true);
        // مشمول = (500+50+20)م − 40م بیمه = 530م | رفاهیات معاف = 83.62555م
        $this->assertEquals(530000000, $r['taxable'], 'مشمول = مزد+اضافه‌کار+پاداش − بیمه');
        $this->assertEquals(83625550, $r['exempt_welfare'], 'جمع رفاهیات معاف');
        // مالیات: پله صفر تا 400م + 130م × ۱۰٪ = 13م
        $this->assertEquals(13000000, $r['tax'], 'مالیات پلکانی روی مشمول');

        // ② حالت محافظه‌کارانه (کلید خاموش): فقط حق اولاد و بیمه معاف
        $r2 = \App\Services\TaxEngine::compute($earnings, $insurance, $brackets, false);
        $total = array_sum($earnings);
        $this->assertEquals($total - 16625550 - $insurance, $r2['taxable']);
        $this->assertTrue($r2['tax'] > $r['tax'], 'حالت محافظه‌کارانه مالیات بیشتری کسر می‌کند');

        // ③ تفکیک در breakdown: پاداش موردی مشمول، پاداش تولید معاف
        $this->assertArrayHasKey('reward', $r['breakdown']['taxable']);
        $this->assertArrayHasKey('production_bonus', $r['breakdown']['welfare']);
    }

    /** (v5.24) راستی‌آزمایی صریح: پاداش افزایش تولید معاف از مالیات است (تبصره ۳ م۳۶ ق.کار + دادنامه ۱۱۸۵) */
    public function test_production_bonus_is_tax_exempt(): void
    {
        $brackets = [['up_to' => 400000000, 'rate' => 0], ['up_to' => null, 'rate' => 0.10]];
        // فقط مزد + پاداش تولید — بدون بیمه برای ایزوله‌کردن اثر
        $withBonus = \App\Services\TaxEngine::compute(['monthly_wage' => 500000000, 'production_bonus' => 80000000], 0, $brackets, true);
        $noBonus   = \App\Services\TaxEngine::compute(['monthly_wage' => 500000000], 0, $brackets, true);
        // مالیات با و بدون پاداش تولید باید «دقیقاً یکسان» باشد = پاداش تولید کاملاً معاف
        $this->assertEquals($noBonus['tax'], $withBonus['tax'], 'پاداش افزایش تولید نباید مالیات را تغییر دهد');
        $this->assertEquals(80000000, $withBonus['exempt_welfare']);
        $this->assertEquals(500000000, $withBonus['taxable'], 'مشمول = فقط مزد');
        // در فیش واقعی هم: production_bonus داخل tax_exempt_welfare می‌نشیند
        $p = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->first();
        $slip = \App\Services\PayrollEngine::calculate($p, 1405, 5, ['production_bonus' => 12345000]);
        $this->assertTrue((int) $slip->tax_exempt_welfare >= 12345000, 'پاداش تولید فیش باید در رفاهیات معاف باشد');
        \App\Services\PayrollEngine::calculate($p, 1405, 5, ['production_bonus' => 0]); // بازگردانی
    }

    /** (v5.25) بانک انواع مزایای مزدی: کاشت اولیه، ویرایش با اعمال گروهی، حذف امن */
    public function test_allowance_type_bank(): void
    {
        \App\Models\AllowanceType::query()->delete();
        // کاشت اولیه از الگوهای v5.23
        \App\Models\AllowanceType::seedDefaults();
        $this->assertEquals(count(\App\Models\PersonnelAllowance::PRESETS), \App\Models\AllowanceType::count());
        $this->assertGreaterThan(0, \App\Models\AllowanceType::options()->count());

        // نوع جدید + اتصال دو ردیف پرسنلی
        $type = \App\Models\AllowanceType::create(['title' => 'نوع تست یونیت', 'nature' => 'job', 'insurable' => true, 'default_amount' => 7000000, 'active' => true, 'sort' => 99]);
        $p = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->first();
        \App\Models\PersonnelAllowance::where('personnel_id', $p->id)->delete();
        $a1 = \App\Models\PersonnelAllowance::create(['personnel_id' => $p->id, 'title' => 'نوع تست یونیت', 'amount' => 7000000, 'nature' => 'job', 'insurable' => true, 'active' => true, 'allowance_type_id' => $type->id]);
        $a2 = \App\Models\PersonnelAllowance::create(['personnel_id' => $p->id, 'title' => 'نوع تست یونیت', 'amount' => 9000000, 'nature' => 'job', 'insurable' => true, 'active' => true, 'allowance_type_id' => $type->id]);

        // اعمال گروهی ویرایش نوع (شبیه‌سازی propagate کنترلر): عنوان/ماهیت/بیمه منتقل، مبلغ فردی حفظ
        $type->update(['title' => 'نوع تست ویرایش‌شده', 'nature' => 'welfare', 'insurable' => false]);
        $type->allowances()->update(['title' => $type->title, 'nature' => $type->nature, 'insurable' => $type->insurable]);
        $a1->refresh(); $a2->refresh();
        $this->assertEquals('نوع تست ویرایش‌شده', $a1->title);
        $this->assertEquals('welfare', $a2->nature, 'ماهیت جدید باید منتقل شود');
        $this->assertFalse($a1->insurable);
        $this->assertEquals(7000000, (int) $a1->amount, 'مبلغ فردی نباید تغییر کند');
        $this->assertEquals(9000000, (int) $a2->amount);

        // حذف امن: نوعِ دارای اتصال نباید حذف شود (کنترلر غیرفعال می‌کند) — اینجا رفتار مدل
        $this->assertEquals(2, $type->allowances()->count());

        // پاکسازی
        \App\Models\PersonnelAllowance::where('personnel_id', $p->id)->delete();
        $type->delete();
        \App\Services\PayrollEngine::calculate($p, 1405, 5);
    }

    /** (v5.27 امنیتی) گردش تایید: هویت تاییدکننده از حساب لاگین‌شده — جعل approver_id بی‌اثر
     *  + حریم خصوصی: پرسنل عادی فقط درخواست‌های خودش را می‌بیند */
    public function test_approval_actor_and_privacy(): void
    {
        // زنجیره تایید مرخصی: باید تاییدکننده مرحله ۱ مشخص باشد
        $flow = \App\Models\ApprovalFlow::for('leave');
        $this->assertNotNull($flow);
        $step1 = $flow->steps->firstWhere('step_order', 1);
        $this->assertNotNull($step1);

        // کاربر عادی (پرسنلی که تاییدکننده نیست و مدیر نیست) بسازیم
        $stranger = \App\Models\Personnel::where('status', 'active')
            ->whereNotIn('id', $flow->steps->pluck('approver_id'))
            ->orderByRaw('CAST(code AS INTEGER) DESC')->first();
        $this->assertNotNull($stranger);
        $strangerUser = \App\Models\User::where('personnel_id', $stranger->id)->first();
        $this->assertNotNull($strangerUser, 'همه پرسنل باید حساب کاربری داشته باشند');

        // درخواست مرخصی از طرف پرسنل دیگری که تاییدکننده هم نیست (تا نامش در «مسیر تایید» نیاید)
        $owner = \App\Models\Personnel::where('status', 'active')
            ->whereNotIn('id', $flow->steps->pluck('approver_id'))
            ->where('id', '!=', $stranger->id)
            ->orderByRaw('CAST(code AS INTEGER) ASC')->first();
        $this->assertNotNull($owner);
        $leave = \App\Models\LeaveRequest::create([
            'personnel_id' => $owner->id, 'type' => 'daily',
            'from_date' => now()->addDays(3)->toDateString(), 'status' => 'pending',
            'flow_status' => 'in_approval', 'current_step' => 1,
            'snap_full_name' => $owner->full_name, 'snap_national_code' => $owner->national_code,
        ]);

        // ① غریبه با جعل approver_id در POST نمی‌تواند تایید کند (فیلد اصلاً خوانده نمی‌شود)
        $res = $this->actingAs($strangerUser)
            ->post(route('requests.leaves.act', $leave), ['approver_id' => $step1->approver_id, 'action' => 'approved']);
        $leave->refresh();
        $this->assertEquals('in_approval', $leave->flow_status, 'جعل approver_id نباید کارگر باشد — درخواست هنوز در جریان');
        $this->assertEquals(1, (int) $leave->current_step, 'مرحله نباید جلو برود');

        // ② حریم خصوصی: غریبه در فهرست مرخصی‌ها فقط مال خودش را می‌بیند
        // (نام‌ها در دراپ‌داون فرم ثبت هستند؛ ملاک، داده‌ی جدول درخواست‌هاست)
        $page = $this->actingAs($strangerUser)->get(route('requests.leaves'));
        $page->assertStatus(200);
        $listed = $page->viewData('requests');
        $this->assertFalse(collect($listed->items())->contains('id', $leave->id),
            'درخواست پرسنل دیگر نباید در فهرست کاربر عادی باشد');
        $this->assertTrue(collect($listed->items())->every(fn ($x) => $x->personnel_id === $stranger->id),
            'فهرست کاربر عادی فقط درخواست‌های خودش را دارد');

        $leave->delete();
    }

    /** (v5.26) خانه‌های حرف‌به‌حرف فرم نامنویسی: متن در خانه‌ها + خط تیره در خانه‌های خالی */
    public function test_insurance_form_boxes(): void
    {
        $b = \App\Http\Controllers\InsuranceEnrollmentController::boxes('احسان', 8);
        // ۵ حرف پر + ۳ خانه خط تیره
        $this->assertEquals(5, substr_count($b, '<span class="bx">ا') + substr_count($b, '<span class="bx">ح') + substr_count($b, '<span class="bx">س') + substr_count($b, '<span class="bx">ن'));
        $this->assertEquals(3, substr_count($b, '<i>—</i>'), 'خانه‌های خالی باید خط تیره باشند');
        // نام خانوادگی دو بخشی: فاصله حذف می‌شود (ن ا د ر ی پ ن ا ه)
        $b2 = \App\Http\Controllers\InsuranceEnrollmentController::boxes('نادری پناه', 12);
        $this->assertEquals(3, substr_count($b2, '<i>—</i>'), '۹ حرف + ۳ خط تیره');
        $this->assertStringNotContainsString('<span class="bx"> </span>', $b2, 'فاصله نباید خانه بگیرد');
        // عدد LTR
        $b3 = \App\Http\Controllers\InsuranceEnrollmentController::boxes('3020372380', 10, true);
        $this->assertStringContainsString('bxrow ltr', $b3);
        $this->assertEquals(0, substr_count($b3, '<i>—</i>'), 'کد ملی ۱۰ رقمی همه خانه‌ها را پر می‌کند');
        // متن خالی = همه خط تیره
        $b4 = \App\Http\Controllers\InsuranceEnrollmentController::boxes('', 6);
        $this->assertEquals(6, substr_count($b4, '<i>—</i>'));
    }

    /** (v5.24) تقویم کاری: تعطیل هفتگی قابل تنظیم (تبصره ۱ م۶۲) */
    public function test_work_calendar_rest_day(): void
    {
        // پیش‌فرض: جمعه
        \App\Models\AppSetting::set('weekly_rest_day', '');
        $ref = new \ReflectionProperty(\App\Services\WorkCalendar::class, 'cache');
        $ref->setValue(null, null);
        $this->assertEquals(\Carbon\Carbon::FRIDAY, \App\Services\WorkCalendar::restDay());
        $this->assertEquals('جمعه', \App\Services\WorkCalendar::restDayName());
        $this->assertFalse(\App\Services\WorkCalendar::isCustomized());
        // تغییر به پنجشنبه (سناریوی قطعی برق)
        \App\Services\WorkCalendar::setRestDay(\Carbon\Carbon::THURSDAY);
        $this->assertEquals('پنجشنبه', \App\Services\WorkCalendar::restDayName());
        $this->assertTrue(\App\Services\WorkCalendar::isCustomized());
        $thu = \Carbon\Carbon::parse('2026-08-20'); // پنجشنبه
        $fri = \Carbon\Carbon::parse('2026-08-21'); // جمعه
        $this->assertTrue(\App\Services\WorkCalendar::isRestDay($thu), 'پنجشنبه باید تعطیل هفتگی باشد');
        $this->assertFalse(\App\Services\WorkCalendar::isRestDay($fri), 'جمعه دیگر تعطیل هفتگی نیست');
        // موظفی ماه هم باید تغییر کند (پنجشنبه‌ها حذف، جمعه‌ها اضافه می‌شوند)
        $hoursThu = \App\Services\PayrollEngine::legalMonthlyHours(1405, 5);
        \App\Services\WorkCalendar::setRestDay(\Carbon\Carbon::FRIDAY); // بازگردانی
        $this->assertEquals(\Carbon\Carbon::FRIDAY, \App\Services\WorkCalendar::restDay());
        $this->assertGreaterThan(0, $hoursThu);
    }

    /** (v5.23) سایر سطوح مزدی: اعتبار زمانی + اثر ماهیت مالیاتی در فیش */
    public function test_personnel_allowances_in_payroll(): void
    {
        $p = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->first();
        $this->assertNotNull($p);
        \App\Models\PersonnelAllowance::where('personnel_id', $p->id)->delete();

        // دو ردیف: یکی رفاهی معاف، یکی شغلی مشمول + یک ردیف منقضی‌شده که نباید بیاید
        \App\Models\PersonnelAllowance::create(['personnel_id' => $p->id, 'title' => 'ایاب و ذهاب تست', 'amount' => 8000000, 'nature' => 'welfare', 'insurable' => false, 'active' => true]);
        \App\Models\PersonnelAllowance::create(['personnel_id' => $p->id, 'title' => 'حق سرپرستی تست', 'amount' => 12000000, 'nature' => 'job', 'insurable' => true, 'active' => true]);
        \App\Models\PersonnelAllowance::create(['personnel_id' => $p->id, 'title' => 'منقضی تست', 'amount' => 99000000, 'nature' => 'job', 'insurable' => true, 'active' => true, 'to_jdate' => '1400/01/01']);

        $valid = \App\Models\PersonnelAllowance::forMonth($p->id, 1405, 5);
        $this->assertCount(2, $valid, 'ردیف منقضی نباید در ماه جاری بیاید');
        $this->assertEquals(20000000, $valid->sum('amount'));

        // محاسبه فیش: باید هر دو ردیف در درآمد و تفکیک مالیاتی منعکس شوند
        $slip = \App\Services\PayrollEngine::calculate($p, 1405, 5);
        $this->assertEquals(20000000, (int) $slip->extra_allowances, 'جمع سطوح مزدی در فیش');
        $rows = json_decode($slip->extra_allowances_json, true);
        $this->assertCount(2, $rows);
        $this->assertTrue((int) $slip->tax_exempt_welfare >= 8000000, 'ایاب‌وذهاب رفاهی باید داخل رفاهیات معاف باشد');
        $this->assertEquals((int) $slip->total_earnings - (int) $slip->total_deductions, (int) $slip->net_pay);

        \App\Models\PersonnelAllowance::where('personnel_id', $p->id)->delete();
        \App\Services\PayrollEngine::calculate($p, 1405, 5); // بازگردانی فیش بدون ردیف تست
    }

    /** (v5.28) سطوح دسترسی پیش‌فرض نقش‌ها: پایه + حوزه کاری + عدم دسترسی متقاطع + نگاشت شغلی */
    public function test_role_defaults_and_access_matrix(): void
    {
        // ۱) ساخت نقش‌های استاندارد (idempotent)
        \App\Services\RoleDefaults::seed();
        foreach (array_keys(\App\Services\RoleDefaults::ROLES) as $key) {
            $this->assertNotNull(\App\Models\Role::where('key', $key)->first(), "نقش استاندارد {$key} ساخته نشده");
        }

        // ۲) امکانات پایه در همه نقش‌های غیرستاره‌دار
        foreach (['hr', 'purchasing', 'sales', 'technical', 'warehouse', 'operator', 'scale', 'staff'] as $key) {
            $role = \App\Models\Role::where('key', $key)->first();
            foreach (\App\Services\RoleDefaults::BASE as $perm) {
                $this->assertTrue($role->can($perm), "نقش {$key} باید مجوز پایه {$perm} را داشته باشد");
            }
        }

        // ۳) ماتریس دسترسی/عدم دسترسی حوزه‌ای
        $matrix = [
            'finance'    => [['payroll.manage', 'finance.view', 'moadian.manage', 'invoices.manage', 'pettycash.manage'], ['system.manage', 'users.manage', 'personnel.manage', 'machines.view']],
            'hr'         => [['personnel.manage', 'attendance.view', 'requests.manage', 'contracts.manage'], ['payroll.manage', 'finance.view', 'system.manage', 'warehouse.view']],
            'purchasing' => [['purchasing.view', 'warehouse.view', 'weighbridge.view'], ['sales.view', 'payroll.view', 'personnel.view', 'finance.view']],
            'sales'      => [['sales.view', 'invoices.manage', 'moadian.view', 'production.view'], ['purchasing.view', 'payroll.view', 'personnel.view', 'system.manage']],
            'technical'  => [['machines.view', 'warehouse.view', 'purchasing.view'], ['sales.view', 'payroll.view', 'finance.view', 'personnel.view']],
            'warehouse'  => [['warehouse.view', 'purchasing.view'], ['machines.view', 'sales.view', 'payroll.view', 'personnel.view']],
            'operator'   => [['production.view', 'machines.view'], ['warehouse.view', 'sales.view', 'payroll.view', 'finance.view']],
            'scale'      => [['weighbridge.view'], ['fisherfinance.view', 'sales.view', 'warehouse.view', 'payroll.view']],
            'staff'      => [['requests.own', 'chat.own'], ['personnel.view', 'payroll.view', 'warehouse.view', 'machines.view', 'weighbridge.view']],
        ];
        foreach ($matrix as $key => [$allow, $deny]) {
            $role = \App\Models\Role::where('key', $key)->first();
            foreach ($allow as $perm) $this->assertTrue($role->can($perm), "نقش {$key} باید {$perm} داشته باشد");
            foreach ($deny as $perm) $this->assertFalse($role->can($perm), "نقش {$key} نباید {$perm} داشته باشد");
        }

        // ۴) سازگاری نقش قدیمی: commerce.view چترِ سه حوزه جدید
        $legacy = new \App\Models\Role(['key' => 'legacy-test', 'permissions' => ['commerce.view']]);
        foreach (['sales.view', 'purchasing.view', 'production.view'] as $perm) {
            $this->assertTrue($legacy->can($perm), "نقش قدیمی با commerce.view باید {$perm} را ببیند");
        }

        // ۵) نگاشت عنوان شغلی ← نقش (بدون ارتقای خودکار به ceo/admin)
        $mk = fn (string $title) => tap(new \App\Models\Personnel(), function ($p) use ($title) {
            $p->setRelation('jobTitle', new \App\Models\JobTitle(['name' => $title]));
        });
        $this->assertEquals('finance', \App\Services\RoleDefaults::keyForPersonnel($mk('حسابدار')));
        $this->assertEquals('purchasing', \App\Services\RoleDefaults::keyForPersonnel($mk('مسئول خرید ماهی')));
        $this->assertEquals('operator', \App\Services\RoleDefaults::keyForPersonnel($mk('اپراتور شیفت تولید')));
        $this->assertEquals('supervisor', \App\Services\RoleDefaults::keyForPersonnel($mk('سرپرست فنی'))); // «سرپرست» مقدم بر «فنی» — اختیار تایید دارد
        $this->assertEquals('technical', \App\Services\RoleDefaults::keyForPersonnel($mk('پرسنل فنی')));
        $this->assertEquals('hr', \App\Services\RoleDefaults::keyForPersonnel($mk('مسئول نیرو انسانی')));
        $this->assertEquals('scale', \App\Services\RoleDefaults::keyForPersonnel($mk('متصدی باسکول')));
        $this->assertEquals('staff', \App\Services\RoleDefaults::keyForPersonnel($mk('مدیرعامل')), 'ceo هرگز خودکار داده نمی‌شود');
        $this->assertEquals('staff', \App\Services\RoleDefaults::keyForPersonnel($mk('کارگر ساده')));

        // ۶) دسترسی HTTP واقعی: کاربر با نقش انباردار — انبار ۲۰۰، حقوق ۴۰۳
        $per = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) DESC')->first();
        $user = \App\Models\User::where('personnel_id', $per->id)->first();
        $this->assertNotNull($user, 'کاربر تست یافت نشد');
        $origRole = $user->role_id;
        $user->forceFill(['privacy_accepted_at' => now(), 'role_id' => \App\Models\Role::where('key', 'warehouse')->first()->id])->saveQuietly();
        $user->refresh();
        $this->assertEquals(200, $this->actingAs($user)->get('/warehouse')->status(), 'انباردار باید انبار را ببیند');
        $this->assertEquals(200, $this->actingAs($user)->get('/suppliers')->status(), 'انباردار باید تامین را ببیند');
        $this->assertEquals(403, $this->actingAs($user)->get('/payroll')->status(), 'انباردار نباید حقوق را ببیند');
        $this->assertEquals(403, $this->actingAs($user)->get('/personnel')->status(), 'انباردار نباید پرسنل را ببیند');
        $this->assertEquals(403, $this->actingAs($user)->get('/customers')->status(), 'انباردار نباید مشتریان را ببیند');
        $this->assertEquals(200, $this->actingAs($user)->get('/requests/leaves')->status(), 'درخواست شخصی پایه است');
        $user->forceFill(['role_id' => $origRole])->saveQuietly();
    }

    /** (v5.29) سپر NULL→پیش‌فرض ستون: ثبت رکورد جدید با فیلدهای خالی فرم نباید 500 بدهد */
    public function test_schema_defaults_shield_on_empty_fields(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        /* ۱) ثبت پرسنل مثل مرورگر واقعی: فیلدهای عددی «حاضر ولی خالی» (NULL پس از ConvertEmptyStringsToNull) */
        \App\Models\Personnel::where('code', '9901')->delete();
        $res = $this->actingAs($admin)->post('/personnel', [
            'code' => '9901', 'first_name' => 'تست', 'last_name' => 'سپر پیش‌فرض',
            'national_code' => '9999999901', 'gender' => 'male', 'marital_status' => 'single',
            'status' => 'active',
            // فیلدهای خالی فرم — قبلاً باعث SQLSTATE 23000 (seniority_daily cannot be null) می‌شدند
            'seniority_daily' => null, 'attraction_allowance' => null, 'base_daily_wage' => null,
        ]);
        $this->assertContains($res->status(), [302], 'ثبت پرسنل با فیلدهای خالی باید موفق باشد نه 500');
        $p = \App\Models\Personnel::where('code', '9901')->first();
        $this->assertNotNull($p, 'پرسنل ساخته نشد');
        $this->assertEquals(0, (float) $p->seniority_daily, 'خالی = پیش‌فرض صفر جدول');
        $this->assertEquals(0, (float) $p->attraction_allowance);
        $this->assertNull($p->base_daily_wage, 'ستون nullable باید NULL بماند');

        /* ۲) سرویس SchemaDefaults: خواندن پیش‌فرض‌های ستون‌ها */
        $defs = \App\Services\SchemaDefaults::notNullDefaults('personnel');
        $this->assertArrayHasKey('seniority_daily', $defs);
        $this->assertArrayHasKey('status', $defs);
        $this->assertEquals('active', $defs['status'], 'پیش‌فرض متنی باید بدون کوت برگردد');

        /* ۳) مدل مستقیم هم محافظت شود (مسیرهای import/سیدر) */
        $item = \App\Models\WarehouseItem::create(['code' => 'TST-NULL', 'name' => 'کالای تست سپر', 'unit' => null, 'min_stock' => null]);
        $this->assertEquals(0, (float) $item->fresh()->min_stock);
        $this->assertNotNull($item->fresh()->unit);
        $item->delete();

        $p->delete();
    }

    /** (v5.29) صفحه کاربران: فرم‌های معتبر HTML5 — ذخیره نقش/ویرایش مشخصات/حذف کاربر کار می‌کند */
    public function test_users_page_edit_and_delete(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        /* ۰) ساختار صفحه: هر کاربر یک فرم updU + کنترل‌های متصل با attribute form (نه فرم شکسته داخل tr) */
        $page = $this->actingAs($admin)->get('/users');
        $page->assertStatus(200);
        $html = $page->getContent();
        $this->assertStringContainsString('id="updU', $html, 'فرم ذخیره هر کاربر باید وجود داشته باشد');
        $this->assertStringContainsString('form="updU', $html, 'کنترل‌ها باید با attribute form متصل باشند');
        $this->assertDoesNotMatchRegularExpression('/<\/td>\s*<form(?![^>]*users\.destroy)(?![^>]*id=)/', $html, 'فرم نامعتبر بین سلول‌های جدول نباید باشد');

        /* ۱) کاربر آزمایشی */
        $per = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) DESC')->first();
        $victim = \App\Models\User::create([
            'name' => 'کاربر تست حذف', 'email' => 'deltest@fanavaran-darya.local', 'mobile' => '09990000001',
            'password' => 'Demo@1234', 'password_enabled' => true, 'otp_enabled' => true,
            'personnel_id' => null, 'role_id' => \App\Models\Role::where('key', 'staff')->first()->id,
            'is_active' => true, 'approval_status' => 'approved', 'mobile_verified_at' => now(),
        ]);

        /* ۲) ذخیره تنظیمات (نقش/وضعیت/روش ورود) */
        $opRole = \App\Models\Role::where('key', 'operator')->first();
        $res = $this->actingAs($admin)->put(route('users.update', $victim), [
            'role_id' => $opRole->id, 'approval_status' => 'approved',
            'password_enabled' => '1', 'is_active' => '1',
        ]);
        $res->assertStatus(302);
        $victim->refresh();
        $this->assertEquals($opRole->id, $victim->role_id, 'نقش باید ذخیره شود');
        $this->assertFalse((bool) $victim->otp_enabled, 'چک‌باکس برداشته‌شده باید خاموش شود');

        /* ۳) ویرایش مشخصات (نام/موبایل) */
        $res = $this->actingAs($admin)->put(route('users.edit-profile', $victim), [
            'name' => 'نام ویرایش‌شده تست', 'mobile' => '09990000002',
        ]);
        $res->assertStatus(302);
        $victim->refresh();
        $this->assertEquals('نام ویرایش‌شده تست', $victim->name);
        $this->assertEquals('09990000002', $victim->mobile);

        /* ۴) حذف کاربر */
        $res = $this->actingAs($admin)->delete(route('users.destroy', $victim));
        $res->assertStatus(302);
        $this->assertNull(\App\Models\User::find($victim->id), 'کاربر باید حذف شده باشد');

        /* ۵) گارد: حذف خودم ممنوع */
        $res = $this->actingAs($admin)->delete(route('users.destroy', $admin));
        $this->assertEquals(422, $res->status(), 'کاربر نباید بتواند خودش را حذف کند');
    }

    /** (v5.30) سازگاری هاست اشتراکی: htaccess بدون Options + گارد PHP + سرو استوریج بدون symlink */
    public function test_shared_hosting_compatibility(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        /* ۱) هیچ .htaccess قابل‌رایت (ریشه/public) نباید دستور Options داشته باشد —
         * روی هاست‌هایی که AllowOverride آنها شامل Options نیست، این دستور = خطای 500 قطعی */
        foreach ([base_path('.htaccess'), public_path('.htaccess')] as $ht) {
            $this->assertFileExists($ht);
            $this->assertDoesNotMatchRegularExpression('/^\s*Options\s/mi', file_get_contents($ht),
                basename(dirname($ht)) . '/.htaccess نباید دستور Options داشته باشد (خطای 500 هاست سخت‌گیر)');
        }

        /* ۲) فایل‌های ورودی (index.php / install.php) باید با سینتکس PHP قدیمی «پارس» شوند
         * تا گارد نسخه فرصت نمایش پیام فارسی پیدا کند — توکن‌های PHP 8 ممنوع */
        foreach ([public_path('index.php'), public_path('install.php')] as $f) {
            $src = file_get_contents($f);
            $this->assertDoesNotMatchRegularExpression('/\?->|\bmatch\s*\(|\bfn\s*\(|str_starts_with|str_contains|str_ends_with|\benum\s/u',
                preg_replace('#/\*.*?\*/#s', '', $src), basename($f) . ' باید روی PHP قدیمی پارس شود (گارد نسخه)');
            $this->assertStringContainsString("version_compare(PHP_VERSION, '8.1.0', '<')", $src, basename($f) . ' باید گارد نسخه PHP داشته باشد');
        }

        /* ۳) سرو استوریج عمومی بدون symlink: whitelist مجاز و پوشه حساس مسدود */
        @mkdir(storage_path('app/public/branding'), 0775, true);
        file_put_contents(storage_path('app/public/branding/t-test.png'), 'PNGDATA');
        $this->get('/storage/branding/t-test.png')->assertStatus(200);       // عمومی — بدون لاگین

        @mkdir(storage_path('app/public/warehouse'), 0775, true);
        file_put_contents(storage_path('app/public/warehouse/t-item.jpg'), 'JPG');
        $this->actingAs($admin)->get('/storage/warehouse/t-item.jpg')->assertStatus(200);

        @mkdir(storage_path('app/public/medical'), 0775, true);
        file_put_contents(storage_path('app/public/medical/t-secret.pdf'), 'SECRET');
        $this->actingAs($admin)->get('/storage/medical/t-secret.pdf')->assertStatus(404); // خارج از whitelist
        $this->actingAs($admin)->get('/storage/branding/../medical/t-secret.pdf')->assertStatus(404); // ضد traversal

        @unlink(storage_path('app/public/branding/t-test.png'));
        @unlink(storage_path('app/public/warehouse/t-item.jpg'));
        @unlink(storage_path('app/public/medical/t-secret.pdf'));
        @rmdir(storage_path('app/public/medical'));
    }
}
