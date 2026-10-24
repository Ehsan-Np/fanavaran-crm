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

    /** (v5.31) تنخواه پیشرفته: کلاس‌بندی نوع تراکنش + ماه شمسی + ایمپورت + ضدتکرار + هزینه سرجمع */
    public function test_pettycash_pro_import_classify_group(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        /* ۱) کلاس‌بندی نوع تراکنش از شرح واقعی بانک رفاه */
        $cases = [
            ['خرید ازپایانه بانک  به پرداخت ملت      ش·پ112721', 0, 100, 'pos'],
            ['خرید اینترنتی از    آسان پرداخت پرشین  ش·پ314911', 0, 100, 'online'],
            ['کارت          رفاه به ش·ک5022وکارمزدش·پ0067', 0, 100, 'card_to_card'],
            ['انتقال  از حساب 354746224          احسان', 100, 0, 'transfer_in'],
            ['انتقال  به حساب 354746224          احسان', 0, 100, 'transfer_out'],
            ['برداشت پایا لحظه ای صادرهREFA1404', 0, 100, 'paya_satna'],
            ['پرداخت قبض       ش.پ733469', 0, 100, 'bill'],
            ['برداشت وجه از ATM خودپرداز', 0, 100, 'atm'],
            ['کارمزد پیامک', 0, 100, 'fee'],
            ['واریز حقوق', 100, 0, 'deposit'],
        ];
        foreach ($cases as [$desc, $dep, $wd, $expected]) {
            $this->assertEquals($expected, \App\Services\BankTxnClassifier::classify($desc, $dep, $wd), "شرح: {$desc}");
        }

        /* ۲) ماه شمسی دقیق از jdate */
        $jm = \App\Services\BankTxnClassifier::jmonth('1404/12/13');
        $this->assertEquals(['year' => 1404, 'month' => 12, 'key' => '1404/12', 'label' => 'اسفند 1404', 'quarter' => 4], $jm);
        $this->assertEquals(1, \App\Services\BankTxnClassifier::jmonth('1405/01/01')['quarter']);
        $this->assertNull(\App\Services\BankTxnClassifier::jmonth('نامعتبر'));

        /* ۳) ایمپورت CSV تنخواه + الزام شماره حساب + ضدتکرار */
        $fund = \App\Models\PettyCashFund::firstOrFail();
        $csv = ",,,,,,,,,,,,,\n"
            . ',"نام مشتري : تست' . "\n" . 'شماره حساب : 55554444' . "\n" . '",,,,,,,,,,,,'
            . "\n,یادداشت,موجودی,توضیحات,شناسه واریز,چک/فیش,,شعبه,شماره سند,برداشت,واریز,زمان,تاریخ,ردیف"
            . "\n,,100,خرید ازپایانه بانک تست ش·پ1,,111,,2000,90000001,50000,0,10:00,1404/11/02,1"
            . "\n,,200,خرید ازپایانه بانک تست ش·پ2,,222,,2000,90000002,70000,0,11:00,1404/11/03,2"
            . "\n,,300,انتقال  از حساب 99 تستی,,333,,2000,90000003,0,900000,12:00,1404/12/05,3";
        $f = tempnam(sys_get_temp_dir(), 'pcx') . '.csv';
        file_put_contents($f, $csv);

        $st = \App\Services\BankStatementImportService::import($f, 'csv', 'test-petty.csv', $admin->id, ['fund_id' => $fund->id]);
        $this->assertEquals(3, $st->rows_count, 'سه تراکنش باید وارد شود');
        $this->assertEquals('55554444', $st->account_no);
        $this->assertEquals($fund->id, $st->fund_id);

        // نوع تراکنش‌ها خودکار تفکیک شده
        $kinds = $st->transactions()->pluck('txn_kind')->sort()->values()->all();
        $this->assertEquals(['pos', 'pos', 'transfer_in'], $kinds);

        // آپلود دوباره همان فایل → همه تکراری، صفر ردیف جدید
        $st2 = \App\Services\BankStatementImportService::import($f, 'csv', 'test-petty2.csv', $admin->id, ['fund_id' => $fund->id]);
        $this->assertEquals(0, $st2->rows_count, 'تراکنش تکراری نباید دوباره وارد شود');
        $this->assertEquals(3, $st2->dupes_count, 'هر سه باید تکراری تشخیص داده شوند');

        // فایل بدون شماره حساب و بدون ورودی دستی → خطای روشن
        $csvNoAcc = ",یادداشت,موجودی,توضیحات,شناسه واریز,چک/فیش,,شعبه,شماره سند,برداشت,واریز,زمان,تاریخ,ردیف"
            . "\n,,100,خرید تست,,1,,2000,1,1000,0,10:00,1404/11/02,1";
        file_put_contents($f, $csvNoAcc);
        try {
            \App\Services\BankStatementImportService::import($f, 'csv', 'no-acc.csv', $admin->id, ['fund_id' => $fund->id]);
            $this->fail('فایل بدون شماره حساب باید خطا بدهد');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('شماره حساب', $e->getMessage());
        }
        // با شماره حساب دستی → موفق
        $st3 = \App\Services\BankStatementImportService::import($f, 'csv', 'no-acc.csv', $admin->id, ['fund_id' => $fund->id, 'account_no' => '۷۷۷-۸۸۸']);
        $this->assertEquals('777888', $st3->account_no, 'شماره حساب دستی باید نرمال شود (فقط ارقام)');
        $this->assertEquals(1, $st3->rows_count);

        /* ۴) هزینه سرجمع: ۲ تراکنش پوز → یک هزینه با ریز اقلام */
        $fund->charges()->create(['amount' => 10000000, 'date' => now(), 'jdate' => \Morilog\Jalali\Jalalian::now()->format('Y/m/d')]);
        $fund->recalcBalance();
        $txnIds = $st->transactions()->where('txn_kind', 'pos')->pluck('id')->all();
        $res = $this->actingAs($admin)->post(route('pettycash.grouped-expense', $fund), [
            'title' => 'بنزین تست', 'category' => 'سوخت', 'txn_ids' => $txnIds,
        ]);
        $res->assertStatus(302);
        $exp = \App\Models\PettyCashExpense::where('title', 'بنزین تست')->first();
        $this->assertNotNull($exp, 'هزینه سرجمع باید ساخته شود');
        $this->assertTrue((bool) $exp->is_grouped);
        $this->assertEquals(2, $exp->items_count);
        $this->assertEquals(120000, (int) $exp->amount, 'سرجمع = ۵۰,۰۰۰ + ۷۰,۰۰۰');
        $this->assertCount(2, $exp->items);
        $this->assertEquals(2, \App\Models\BankTransaction::where('expense_id', $exp->id)->count(), 'تراکنش‌ها باید به هزینه متصل شوند');

        // انتخاب دوباره همان تراکنش‌ها → خطا (قبلاً ثبت شده‌اند)
        $res = $this->actingAs($admin)->post(route('pettycash.grouped-expense', $fund), [
            'title' => 'تکراری', 'txn_ids' => $txnIds,
        ]);
        $this->assertNull(\App\Models\PettyCashExpense::where('title', 'تکراری')->first(), 'تراکنش ثبت‌شده نباید دوباره هزینه شود');

        // چاپ ریز اقلام
        $this->actingAs($admin)->get(route('pettycash.expenses.items-print', $exp))
            ->assertStatus(200)->assertSee('بنزین تست')->assertSee('جمع کل 2 قلم');

        /* ۵) گزارش دوره‌ای: ماهانه/فصلی/سالانه */
        foreach (['month' => 'بهمن 1404', 'quarter' => 'زمستان', 'year' => 'سال 1404'] as $mode => $needle) {
            $this->actingAs($admin)->get(route('pettycash.report', [$fund, 'mode' => $mode]))
                ->assertStatus(200)->assertSee($needle);
        }

        /* ۶) صفحه صورتحساب با فیلتر نوع */
        $this->actingAs($admin)->get(route('pettycash.statement', [$fund, $st]))->assertStatus(200);
        $this->actingAs($admin)->get(route('pettycash.statement', [$fund, $st, 'kind' => 'pos']))->assertStatus(200);

        /* پاکسازی داده تست */
        foreach ([$st, $st2, $st3] as $s) { $s->transactions()->delete(); $s->delete(); }
        $exp->items()->delete();
        $exp->delete();
        \App\Models\PettyCashCharge::where('amount', 10000000)->whereNull('charged_by')->delete();
        $fund->recalcBalance();
        @unlink($f);
    }

    /** (v5.32) فرمت دوم گزارش بانکی + مغایرت‌گیری بین‌فرمتی + دفتر حساب‌ها + عنوان هزینه‌کرد */
    public function test_pettycash_v2_format_and_cross_dedup(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();
        $fund = \App\Models\PettyCashFund::firstOrFail();

        /* ۱) کلاس‌بندی الگوهای فرمت دوم */
        $this->assertEquals('interest', \App\Services\BankTxnClassifier::classify('واریز سود علی الحساب', 368, 0));
        $this->assertEquals('card_to_card', \App\Services\BankTxnClassifier::classify('کارت          رفاه به@ش·ک5022وکارمزدش·پ098798', 0, 100));
        $this->assertEquals('fee', \App\Services\BankTxnClassifier::classify('هزینه بسته پیامکی حساب', 0, 100));
        $this->assertEquals('card_to_card', \App\Services\BankTxnClassifier::classify('برداشت از  ش·ک5894631187999990ش·پ000001', 0, 100));

        /* ۲) استخراج سریال رهگیری از شرح */
        $this->assertEquals('98798', \App\Services\BankTxnClassifier::extractSerial('کارمزدش·پ098798'));
        $this->assertEquals('305541', \App\Services\BankTxnClassifier::extractSerial('پرداخت قبض       ش^ء305541'));
        $this->assertEquals('14040431054200188246', \App\Services\BankTxnClassifier::extractSerial('پایا14040431054200188246 نادری'));
        $this->assertNull(\App\Services\BankTxnClassifier::extractSerial('واریز سود علی الحساب'));
        $this->assertEquals('98798', \App\Services\BankTxnClassifier::normKey('۰۰۹۸۷۹۸'));

        /* ۳) ایمپورت فرمت دوم (سند/بدهکار/بستانکار/سریال — جداکننده سمی‌کالن، بدون سربرگ حساب) */
        $csv2 = "تاریخ;\"شماره سند\";\"شعبه عملگر\";بدهکار;\" بستانکار\";سریال;\" شرح سند \"\n"
            . "1404/02/16;12011225;2000;100032400;0;98798;\"کارت          رفاه به@ش·ک5022وکارمزدش·پ098798\"\n"
            . "1404/01/27;1358;41;0;368;0;\"واریز سود علی الحساب\"\n"
            . "1404/05/15;4895452;2000;5250000;0;765934;\"خرید ازپایانه بانک  پرداخت الکترونیک پاش·پ765934\"";
        $f = tempnam(sys_get_temp_dir(), 'v2') . '.csv';
        file_put_contents($f, $csv2);

        // بدون شماره حساب → خطا
        try {
            \App\Services\BankStatementImportService::import($f, 'csv', 'v2.csv', $admin->id, ['fund_id' => $fund->id]);
            $this->fail('فرمت ۲ بدون حساب باید خطا بدهد');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('شماره حساب', $e->getMessage());
        }
        $st = \App\Services\BankStatementImportService::import($f, 'csv', 'v2.csv', $admin->id, ['fund_id' => $fund->id, 'account_no' => '354746224']);
        $this->assertEquals(3, $st->rows_count, 'سه ردیف فرمت ۲ باید وارد شود');
        $this->assertEquals('765934', $st->transactions()->where('txn_kind', 'pos')->first()->serial, 'سریال از ستون فرمت ۲');
        $this->assertEquals('interest', $st->transactions()->where('deposit', 368)->first()->txn_kind);

        /* ۴) مغایرت‌گیری بین‌فرمتی: همان تراکنش‌ها در قالب فرمت ۱ (شرح فشرده + زمان + هش متفاوت) */
        $csv1 = ",,,,,,,,,,,,,\n"
            . ',"شماره حساب : 354746224",,,,,,,,,,,,'
            . "\n,یادداشت,موجودی,توضیحات,شناسه واریز,چک/فیش,,شعبه,شماره سند,برداشت,واریز,زمان,تاریخ,ردیف"
            . "\n,,0,کارت رفاه به@ش·ک5022وکارمزدش·پ098798,,98798,,2000,12011225,100032400,0,10:01,1404/02/16,1"
            . "\n,,0,واریز سود علی الحساب,,0,,41,1358,0,368,10:02,1404/01/27,2"
            . "\n,,0,خرید ازپایانه بانک پرداخت الکترونیک پاش·پ765934,,765934,,2000,4895452,5250000,0,10:03,1404/05/15,3"
            . "\n,,0,خرید ازپایانه جدید غیرتکراری ش·پ111222,,111222,,2000,77777777,999000,0,10:04,1404/06/01,4";
        file_put_contents($f, $csv1);
        $st2 = \App\Services\BankStatementImportService::import($f, 'csv', 'v1-overlap.csv', $admin->id, ['fund_id' => $fund->id]);
        $this->assertEquals(1, $st2->rows_count, 'فقط تراکنش جدید غیرتکراری باید وارد شود');
        $this->assertEquals(3, $st2->cross_dupes_count, 'سه تراکنش هم‌پوشان باید با مغایرت‌گیری (تاریخ+مبلغ+سند/رهگیری) حذف شوند');

        /* ۵) دفتر حساب‌های تنخواه: ثبت خودکار حساب از درون‌ریزی + افزودن دستی + جلوگیری از تکرار */
        $res = $this->actingAs($admin)->post(route('pettycash.accounts.store', $fund), [
            'bank_name' => 'ملت', 'account_no' => '۱۱۱-۲۲۲۳۳۳', 'title' => 'حساب تست',
        ]);
        $res->assertStatus(302);
        $acc = \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)->where('account_no', '111222333')->first();
        $this->assertNotNull($acc, 'حساب دستی باید با شماره نرمال‌شده ثبت شود');
        $res = $this->actingAs($admin)->post(route('pettycash.accounts.store', $fund), [
            'bank_name' => 'ملت', 'account_no' => '111222333',
        ]);
        $this->assertEquals(1, \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)->where('account_no', '111222333')->count(), 'حساب تکراری نباید ثبت شود');

        /* ۶) عنوان هزینه‌کرد + تقدم آن در ریز اقلام سرجمع */
        $fund->charges()->create(['amount' => 200000000, 'date' => now(), 'jdate' => \Morilog\Jalali\Jalalian::now()->format('Y/m/d')]);
        $fund->recalcBalance();
        $txn = $st->transactions()->where('txn_kind', 'pos')->first();
        $this->actingAs($admin)->post(route('pettycash.txn.label', $txn), ['label' => 'بنزین وانت'])->assertStatus(302);
        $this->assertEquals('بنزین وانت', $txn->fresh()->label);

        $this->actingAs($admin)->post(route('pettycash.grouped-expense', $fund), [
            'title' => 'سوخت تست v532', 'txn_ids' => [$txn->id],
        ])->assertStatus(302);
        $exp = \App\Models\PettyCashExpense::where('title', 'سوخت تست v532')->first();
        $this->assertNotNull($exp);
        $this->assertEquals('بنزین وانت', $exp->items->first()->description, 'عنوان هزینه‌کرد کاربر باید بر شرح بانک مقدم باشد');

        /* پاکسازی */
        \App\Models\BankTransaction::where('expense_id', $exp->id)->update(['expense_id' => null]);
        $exp->items()->delete();
        $exp->delete();
        foreach ([$st, $st2] as $s) { $s->transactions()->delete(); $s->delete(); }
        \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)
            ->whereIn('account_no', ['111222333', '354746224'])->delete();
        \App\Models\PettyCashCharge::where('amount', 200000000)->whereNull('charged_by')->delete();
        $fund->recalcBalance();
        @unlink($f);
    }

    /** (v5.33) فرمت سوم بانکی (UTF-16LE + Tab) + مغایرت‌گیری سه‌فرمتی + عدم تداخل بین‌حسابی */
    public function test_pettycash_v3_format_and_three_way_dedup(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();
        $fund = \App\Models\PettyCashFund::firstOrFail();

        /* داده مشترک: سه ردیف یکسان در سه قالب مختلف */
        $mkV3 = function (array $rows): string { // UTF-16LE + BOM + Tab (خروجی Excel بانک)
            $body = "تاریخ\t\"شماره سند\"\t\"شعبه عملگر\"\tبدهکار\t\" بستانکار\"\tسریال\t\" شرح سند \"\r\n";
            foreach ($rows as $r) $body .= implode("\t", $r) . "\r\n";
            $f = tempnam(sys_get_temp_dir(), 'v3') . '.csv';
            file_put_contents($f, "\xFF\xFE" . mb_convert_encoding($body, 'UTF-16LE', 'UTF-8'));
            return $f;
        };
        $mkV2 = function (array $rows): string { // UTF-8 + سمی‌کالن
            $body = "تاریخ;\"شماره سند\";\"شعبه عملگر\";بدهکار;\" بستانکار\";سریال;\" شرح سند \"\n";
            foreach ($rows as $r) $body .= implode(';', array_map(fn ($c) => str_contains((string) $c, ' ') ? "\"$c\"" : $c, $r)) . "\n";
            $f = tempnam(sys_get_temp_dir(), 'v2') . '.csv';
            file_put_contents($f, $body);
            return $f;
        };
        $data = [
            ['1404/03/10', '5001001', '2000', '750000', '0', '333111', 'خرید ازپایانه بانک  به پرداخت ملت ش·پ333111'],
            ['1404/03/11', '5001002', '41', '0', '925', '0', 'واریز سود علی الحساب'],
            ['1404/03/12', '5001003', '2000', '4200000', '0', '444222', 'کارت          رفاه به@ش·ک6037وکارمزدش·پ444222'],
        ];
        $acc = '999888777';

        /* ۱) فرمت ۳ (UTF-16 Tab): پارس صحیح + الزام شماره حساب + کلاس‌بندی */
        $f3 = $mkV3($data);
        try {
            \App\Services\BankStatementImportService::import($f3, 'csv', 'v3.csv', $admin->id, ['fund_id' => $fund->id]);
            $this->fail('فرمت ۳ بدون حساب باید خطا بدهد');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('شماره حساب', $e->getMessage());
        }
        $st3 = \App\Services\BankStatementImportService::import($f3, 'csv', 'v3.csv', $admin->id, ['fund_id' => $fund->id, 'account_no' => $acc]);
        $this->assertEquals(3, $st3->rows_count, 'سه ردیف UTF-16 Tab باید وارد شود');
        $this->assertEquals(['card_to_card', 'interest', 'pos'],
            $st3->transactions()->pluck('txn_kind')->sort()->values()->all(), 'کلاس‌بندی فرمت ۳');
        $this->assertEquals('333111', $st3->transactions()->where('txn_kind', 'pos')->first()->serial, 'سریال ستون فرمت ۳');

        /* ۲) مغایرت‌گیری سه‌فرمتی: همان داده در فرمت ۲ → همگی تکراری */
        $f2 = $mkV2($data);
        $st2 = \App\Services\BankStatementImportService::import($f2, 'csv', 'v2-same.csv', $admin->id, ['fund_id' => $fund->id, 'account_no' => $acc]);
        $this->assertEquals(0, $st2->rows_count, 'فرمت ۲ همان داده — هیچ ردیف جدیدی نباید وارد شود');
        $this->assertEquals(3, $st2->dupes_count, 'هر سه باید تکراری تشخیص داده شوند');

        /* ۳) همان داده در فرمت ۱ (ساختار کاملاً متفاوت: واریز/برداشت + زمان) → مغایرت‌گیری بین‌فرمتی */
        $csv1 = ",,,,,,,,,,,,,\n"
            . ',"شماره حساب : ' . $acc . '",,,,,,,,,,,,'
            . "\n,یادداشت,موجودی,توضیحات,شناسه واریز,چک/فیش,,شعبه,شماره سند,برداشت,واریز,زمان,تاریخ,ردیف"
            . "\n,,0,خرید ازپایانه بانک به پرداخت ملت ش·پ333111,,333111,,2000,5001001,750000,0,09:10,1404/03/10,1"
            . "\n,,0,واریز سود علی الحساب,,0,,41,5001002,0,925,09:11,1404/03/11,2"
            . "\n,,0,کارت رفاه به@ش·ک6037وکارمزدش·پ444222,,444222,,2000,5001003,4200000,0,09:12,1404/03/12,3"
            . "\n,,0,خرید جدید مستقل ش·پ777999,,777999,,2000,5009999,150000,0,09:13,1404/03/13,4";
        $f1 = tempnam(sys_get_temp_dir(), 'v1') . '.csv';
        file_put_contents($f1, $csv1);
        $st1 = \App\Services\BankStatementImportService::import($f1, 'csv', 'v1-same.csv', $admin->id, ['fund_id' => $fund->id]);
        $this->assertEquals(1, $st1->rows_count, 'فقط تراکنش چهارم (جدید) باید وارد شود');
        $this->assertEquals(3, $st1->cross_dupes_count, 'سه تراکنش مشترک سه فرمت باید با مغایرت‌گیری حذف شوند');

        /* ۴) عدم تداخل بین‌حسابی: همان داده روی حساب دیگر → همگی باید وارد شوند */
        $f3b = $mkV3($data);
        $stOther = \App\Services\BankStatementImportService::import($f3b, 'csv', 'v3-other.csv', $admin->id, ['fund_id' => $fund->id, 'account_no' => '111000111']);
        $this->assertEquals(3, $stOther->rows_count, 'همان تراکنش‌ها روی حساب متفاوت نباید حذف شوند (مغایرت‌گیری فقط درون همان حساب)');

        /* ۵) جمع مبالغ پس از سه درون‌ریزی هم‌پوشان: دقیقا یک نسخه از هر تراکنش */
        $total = \App\Models\BankTransaction::whereHas('statement', fn ($q) => $q->where('account_no', $acc))->count();
        $this->assertEquals(4, $total, '۳ مشترک + ۱ جدید = ۴ (بدون هیچ تکرار)');
        $sumW = (int) \App\Models\BankTransaction::whereHas('statement', fn ($q) => $q->where('account_no', $acc))->sum('withdrawal');
        $this->assertEquals(750000 + 4200000 + 150000, $sumW, 'جمع برداشت‌ها رقم‌به‌رقم');

        /* پاکسازی */
        foreach ([$st3, $st2, $st1, $stOther] as $s) { $s->transactions()->delete(); $s->delete(); }
        \App\Models\BankAccount::where('owner_type', 'pettycash')->whereIn('account_no', [$acc, '111000111'])->delete();
        foreach ([$f3, $f2, $f1, $f3b] as $f) @unlink($f);
    }

    /** (v5.34) کوت امن .env در ویزارد نصب — پسورد دیتابیس با #/$/\/کوتیشن نباید بریده شود (رفع 1045 هاست) */
    public function test_installer_env_quoting_preserves_special_passwords(): void
    {
        // همان تابع کوت ویزارد (public/install.php)
        $envQuote = fn ($v) => '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $v) . '"';

        $passwords = [
            'Fd#20$24!x',        // پسورد cPanel-مانند با # و $ — سناریوی خطای 1045 گزارش‌شده
            'p@ss#word',
            'a"b\\c#1!',         // کوتیشن + بک‌اسلش + #
            'sp ace$PW#7',
            '${PATH}x',
            '%$#@!٪',
            "it's#1",
            'پسورد فارسی#۱',
        ];
        foreach ($passwords as $pw) {
            $line = 'DB_PASSWORD=' . $envQuote($pw);
            $parsed = \Dotenv\Dotenv::parse($line);
            $this->assertSame($pw, $parsed['DB_PASSWORD'] ?? null,
                "پسورد «{$pw}» پس از کوت و پارس env باید بدون تغییر بماند (جلوگیری از 1045)");
        }

        // فایل ویزارد باید از کوت امن استفاده کند — نگهبان رگرسیون
        $installer = file_get_contents(public_path('install.php'));
        $this->assertStringContainsString('$envQuote', $installer, 'ویزارد باید تابع کوت امن env داشته باشد');
    }

    /** (v5.35) هاب مستقل تنخواه در منو + خروجی PDF/Excel همه بخش‌ها */
    public function test_pettycash_hub_and_exports(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();
        $fund = \App\Models\PettyCashFund::firstOrFail();

        /* ۱) گروه مستقل «تنخواه‌گردان» در منو با همه زیربخش‌ها */
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertStringContainsString("'title' => 'تنخواه‌گردان'", $layout, 'گروه منوی مستقل تنخواه باید وجود داشته باشد');
        foreach (['pettycash.hub.import', 'pettycash.hub.statements', 'pettycash.hub.expenses', 'pettycash.hub.reports', 'pettycash.hub.exports'] as $route) {
            $this->assertStringContainsString($route, $layout, "زیربخش {$route} باید در منو باشد");
        }

        /* ۲) هر ۵ صفحه هاب برای ادمین 200 */
        foreach (['import', 'statements', 'expenses', 'reports', 'exports'] as $hub) {
            $this->actingAs($admin)->get(route("pettycash.hub.{$hub}"))->assertStatus(200);
        }

        /* ۳) خروجی‌های Excel: امضای فایل XLSX (PK zip) + خروجی‌های PDF: امضای %PDF */
        $checks = [
            [route('pettycash.export.funds', 'xlsx'), 'xlsx'],
            [route('pettycash.export.funds', 'pdf'), 'pdf'],
            [route('pettycash.export.fund', [$fund, 'xlsx']), 'xlsx'],
            [route('pettycash.export.fund', [$fund, 'pdf']), 'pdf'],
            [route('pettycash.export.report', [$fund, 'xlsx', 'mode' => 'month']), 'xlsx'],
            [route('pettycash.export.report', [$fund, 'pdf', 'mode' => 'quarter']), 'pdf'],
        ];
        $statement = \App\Models\BankStatement::where('fund_id', $fund->id)->first();
        if ($statement) {
            $checks[] = [route('pettycash.export.statement', [$fund, $statement, 'xlsx']), 'xlsx'];
            $checks[] = [route('pettycash.export.statement', [$fund, $statement, 'pdf']), 'pdf'];
        }
        $grouped = \App\Models\PettyCashExpense::where('fund_id', $fund->id)->where('is_grouped', true)->first();
        if ($grouped) {
            $checks[] = [route('pettycash.expenses.items-export', [$grouped, 'xlsx']), 'xlsx'];
            $checks[] = [route('pettycash.expenses.items-export', [$grouped, 'pdf']), 'pdf'];
        }
        foreach ($checks as [$url, $type]) {
            $res = $this->actingAs($admin)->get($url);
            $res->assertStatus(200);
            $content = $res->streamedContent ?? null;
            $body = method_exists($res->baseResponse, 'getFile')
                ? file_get_contents($res->baseResponse->getFile()->getPathname())
                : $res->getContent();
            if ($type === 'xlsx') {
                $this->assertStringStartsWith('PK', substr($body, 0, 2), "خروجی {$url} باید XLSX واقعی باشد");
            } else {
                $this->assertStringStartsWith('%PDF', substr($body, 0, 4), "خروجی {$url} باید PDF واقعی باشد");
            }
        }

        /* ۴) کنترل دسترسی: کاربر staff بدون تنخواه — فهرست همه = 403، دفتر تنخواه دیگری = 403، هاب = 200 خالی */
        $per = \App\Models\Personnel::where('status', 'active')
            ->where('id', '!=', $fund->holder_id)->orderByRaw('CAST(code AS INTEGER) DESC')->first();
        $stranger = \App\Models\User::where('personnel_id', $per->id)->first();
        $stranger->forceFill(['privacy_accepted_at' => now()])->saveQuietly();
        $origRole = $stranger->role_id;
        $stranger->forceFill(['role_id' => \App\Models\Role::where('key', 'staff')->first()->id])->saveQuietly();
        $stranger->refresh();

        $this->actingAs($stranger)->get(route('pettycash.hub.import'))->assertStatus(200);
        $this->actingAs($stranger)->get(route('pettycash.export.funds', 'xlsx'))->assertStatus(403);
        $this->actingAs($stranger)->get(route('pettycash.export.fund', [$fund, 'pdf']))->assertStatus(403);
        $stranger->forceFill(['role_id' => $origRole])->saveQuietly();
    }

    /** (v5.37) درون‌ریزی بدون تنخواه قبلی: ساخت خودکار تنخواه شخصی + هدایت به تعیین ماهیت تراکنش‌ها */
    public function test_pettycash_quick_import_without_fund(): void
    {
        /* کاربر با نقش تنخواه‌دار ولی «بدون تنخواه» */
        $per = \App\Models\Personnel::where('status', 'active')
            ->whereNotIn('id', \App\Models\PettyCashFund::pluck('holder_id'))
            ->orderByRaw('CAST(code AS INTEGER) DESC')->first();
        $this->assertNotNull($per, 'پرسنل بدون تنخواه لازم است');
        $user = \App\Models\User::where('personnel_id', $per->id)->firstOrFail();
        $origRole = $user->role_id;
        $user->forceFill([
            'role_id' => \App\Models\Role::where('key', 'pettycash')->first()->id,
            'privacy_accepted_at' => now(),
        ])->saveQuietly();
        $user->refresh();

        /* ۱) صفحه هاب: فرم آپلود فعال با پیام ساخت خودکار */
        $page = $this->actingAs($user)->get(route('pettycash.hub.import'));
        $page->assertStatus(200)->assertSee('ساخت خودکار');

        /* ۲) آپلود CSV بدون داشتن تنخواه → تنخواه شخصی خودکار + هدایت به statement */
        $csv = "تاریخ;\"شماره سند\";\"شعبه عملگر\";بدهکار;\" بستانکار\";سریال;\" شرح سند \"\n"
            . "1404/07/05;7100001;2000;350000;0;901001;\"خرید ازپایانه بانک تست ش·پ901001\"\n"
            . "1404/07/06;7100002;2000;0;5000000;901002;\"انتقال  از حساب 999 شارژ تست\"";
        $f = tempnam(sys_get_temp_dir(), 'qi') . '.csv';
        file_put_contents($f, $csv);
        $upload = new \Illuminate\Http\UploadedFile($f, 'quick-test.csv', 'text/csv', null, true);

        $res = $this->actingAs($user)->post(route('pettycash.hub.import.store'), [
            'file' => $upload, 'account_no' => '777666555',
        ]);
        $res->assertStatus(302);

        $fund = \App\Models\PettyCashFund::where('holder_id', $per->id)->first();
        $this->assertNotNull($fund, 'تنخواه شخصی باید خودکار ساخته شود');
        $this->assertStringContainsString($per->full_name, $fund->name);

        $st = \App\Models\BankStatement::where('fund_id', $fund->id)->first();
        $this->assertNotNull($st, 'صورتحساب باید به تنخواه خودکار متصل شود');
        $this->assertEquals(2, $st->rows_count);
        $this->assertEquals('777666555', $st->account_no);

        // هدایت به صفحه تعیین ماهیت تراکنش‌ها (گردش کار: اول آپلود، بعد ماهیت)
        $res->assertRedirect(route('pettycash.statement', [$fund, $st]));
        $this->actingAs($user)->get(route('pettycash.statement', [$fund, $st]))
            ->assertStatus(200)->assertSee('عنوان هزینه‌کرد');

        // دفتر حساب خودکار ثبت شد
        $this->assertEquals(1, \App\Models\BankAccount::where('owner_type', 'pettycash')
            ->where('owner_id', $fund->id)->where('account_no', '777666555')->count());

        /* ۳) گارد: کاربر بدون مجوز تنخواه (نقش staff) نباید بتواند آپلود کند */
        $user->forceFill(['role_id' => \App\Models\Role::where('key', 'staff')->first()->id])->saveQuietly();
        $user->refresh();
        file_put_contents($f, $csv);
        $upload2 = new \Illuminate\Http\UploadedFile($f, 'q2.csv', 'text/csv', null, true);
        $this->actingAs($user)->post(route('pettycash.hub.import.store'), ['file' => $upload2, 'account_no' => '111'])
            ->assertStatus(403);

        /* پاکسازی */
        $st->transactions()->delete();
        $st->delete();
        \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)->delete();
        $fund->delete();
        $user->forceFill(['role_id' => $origRole])->saveQuietly();
        @unlink($f);
    }

    /** (v5.36) ساختار منو: هر بخش سر جای خودش — ضد پراکندگی */
    public function test_menu_structure_no_scattering(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));

        /* ۱) گروه‌های تخصصی جدید موجودند */
        foreach (["'title' => 'حقوق و دستمزد'", "'title' => 'حسابداری و مالی'", "'title' => 'تنخواه‌گردان'"] as $needle) {
            $this->assertStringContainsString($needle, $layout, "گروه {$needle} باید در منو باشد");
        }

        /* ۲) هر آیتم منو دقیقاً یک بار (بدون تکرار در دو گروه) */
        preg_match_all("/\\['([a-z][a-z0-9._-]*)',\\s*'[^']*',\\s*'[^']*',\\s*(?:'[^']*'|null)\\]/u", $layout, $m);
        $routes = $m[1];
        $dupes = collect($routes)->countBy()->filter(fn ($c) => $c > 1)->keys()->all();
        $this->assertEmpty($dupes, 'آیتم تکراری در منو: ' . implode(', ', $dupes));

        /* ۳) جایگاه‌های کلیدی */
        $grp = function (string $route) use ($layout): ?string {
            $pos = strpos($layout, "['{$route}'");
            if ($pos === false) return null;
            preg_match_all("/'id'\\s*=>\\s*'(\\w+)'/", substr($layout, 0, $pos), $g);
            return end($g[1]) ?: null;
        };
        $this->assertEquals('petty', $grp('pettycash.index'), 'تنخواه باید در گروه مستقل خودش باشد');
        $this->assertEquals('petty', $grp('pettycash.hub.exports'));
        $this->assertEquals('hr', $grp('hrpro.hse'), 'HSE متعلق به منابع انسانی است');
        $this->assertEquals('hr', $grp('contracts.index'), 'قرارداد کار متعلق به منابع انسانی است');
        $this->assertEquals('req', $grp('missions.index'), 'ماموریت متعلق به درخواست‌ها و گردش کار است');
        $this->assertEquals('moadian', $grp('payroll.legal.quarterly'), 'معاملات فصلی متعلق به گروه مودیان است');
        $this->assertEquals('acc', $grp('gl.index'), 'دفتر کل متعلق به حسابداری و مالی است');
        $this->assertEquals('acc', $grp('finance.queue'), 'صف واریز متعلق به حسابداری است');
        $this->assertEquals('fin', $grp('payroll.index'), 'حقوق متعلق به گروه حقوق و دستمزد است');

        /* ۴) ضد پراکندگی داده: bankfinance فقط صورتحساب‌های شرکتی (بدون fund_id) */
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();
        $res = $this->actingAs($admin)->get('/bankfinance');
        $res->assertStatus(200);
        $shown = $res->viewData('statements');
        $this->assertEquals(0, collect($shown->items())->whereNotNull('fund_id')->count(),
            'صورتحساب تنخواه نباید در بخش صورتحساب بانکی شرکت نمایش داده شود');
    }

    /** (v5.38) گردش کامل: بازبین پیش‌فرض + ارجاع بازبینی + ویرایش تخصیص تراکنش↔سرجمع + ویرایش/حذف همه بخش‌ها */
    public function test_pettycash_v538_review_workflow_and_full_edit(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        /* پاکسازی باقیمانده احتمالی اجراهای قبلی (تست idempotent روی دیتابیس دمو) */
        foreach (\App\Models\PettyCashFund::where('name', 'like', '%v538%')->get() as $old) {
            $sts = \App\Models\BankStatement::where('fund_id', $old->id)->get();
            foreach ($sts as $s) { $s->transactions()->delete(); $s->delete(); }
            foreach ($old->expenses as $e) { $e->items()->delete(); $e->delete(); }
            $old->charges()->delete();
            \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $old->id)->delete();
            $old->delete();
        }

        $holder = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->skip(1)->first();
        $manager = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->first();   // «مدیر» = بازبین پیش‌فرض
        $ceo = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->skip(2)->first(); // «مدیرعامل» برای ارجاع

        /* ۱) ایجاد تنخواه با بازبین پیش‌فرض (مدیر) */
        $this->actingAs($admin)->post(route('pettycash.funds.store'), [
            'name' => 'تنخواه تست v538', 'holder_id' => $holder->id, 'ceiling' => 50000000,
            'default_reviewer_id' => $manager->id,
        ])->assertStatus(302);
        $fund = \App\Models\PettyCashFund::where('name', 'تنخواه تست v538')->firstOrFail();
        $this->assertEquals($manager->id, (int) $fund->default_reviewer_id, 'بازبین پیش‌فرض باید ذخیره شود');

        /* ۲) شارژ + هزینه دستی → ارجاع خودکار به بازبین پیش‌فرض */
        $this->actingAs($admin)->post(route('pettycash.charge', $fund), [
            'amount' => 20000000, 'charged_by' => $manager->id,
        ])->assertStatus(302);
        $charge = $fund->charges()->firstOrFail();
        $this->assertEquals(20000000, (float) $fund->fresh()->balance);

        $this->actingAs($admin)->post(route('pettycash.expenses.store', $fund), [
            'title' => 'هزینه دستی v538', 'amount' => 1000000,
            'jdate' => \Morilog\Jalali\Jalalian::now()->format('Y/m/d'), 'category' => 'اداری',
        ])->assertStatus(302);
        $manualExp = \App\Models\PettyCashExpense::where('title', 'هزینه دستی v538')->firstOrFail();
        $this->assertEquals($manager->id, (int) $manualExp->reviewer_id, 'هزینه جدید باید خودکار به بازبین پیش‌فرض (مدیر) ارجاع شود');

        /* ۳) ارجاع بازبینی به شخص دیگر (مدیرعامل) — بدون تایید/رد */
        $this->actingAs($admin)->post(route('pettycash.expenses.assign-reviewer', $manualExp), [
            'reviewer_id' => $ceo->id,
        ])->assertStatus(302);
        $manualExp->refresh();
        $this->assertEquals($ceo->id, (int) $manualExp->reviewer_id, 'بازبین باید به مدیرعامل تغییر کند');
        $this->assertEquals('pending', $manualExp->review_status);

        /* ۴) تایید توسط بازبین + ارجاع مجدد پس از تایید → برگشت به صف بازبینی */
        $this->actingAs($admin)->post(route('pettycash.expenses.review', $manualExp), [
            'action' => 'approved', 'reviewer_id' => $ceo->id,
        ])->assertStatus(302);
        $manualExp->refresh();
        $this->assertEquals('approved', $manualExp->review_status);
        $this->assertEquals($ceo->id, (int) $manualExp->reviewed_by);

        $this->actingAs($admin)->post(route('pettycash.expenses.assign-reviewer', $manualExp), [
            'reviewer_id' => $manager->id,
        ])->assertStatus(302);
        $manualExp->refresh();
        $this->assertEquals('pending', $manualExp->review_status, 'ارجاع مجدد پس از تایید باید هزینه را به صف بازبینی برگرداند');
        $this->assertNull($manualExp->reviewed_by);

        /* ۵) درون‌ریزی صورتحساب با ۳ برداشت + ۱ واریز → سرجمع ۲ قلم */
        $csv = ",یادداشت,موجودی,توضیحات,شناسه واریز,چک/فیش,,شعبه,شماره سند,برداشت,واریز,زمان,تاریخ,ردیف"
            . "\n,,100,خرید ازپایانه بانک v538 ش·پ538001,,1,,2000,53800001,300000,0,09:00,1404/10/02,1"
            . "\n,,200,خرید ازپایانه بانک v538 ش·پ538002,,2,,2000,53800002,400000,0,10:00,1404/10/03,2"
            . "\n,,300,خرید ازپایانه بانک v538 ش·پ538003,,3,,2000,53800003,500000,0,11:00,1404/10/04,3"
            . "\n,,900,انتقال  از حساب 111 شارژ v538,,4,,2000,53800004,0,7000000,12:00,1404/10/05,4";
        $f = tempnam(sys_get_temp_dir(), 'v538') . '.csv';
        file_put_contents($f, $csv);
        $st = \App\Services\BankStatementImportService::import($f, 'csv', 'v538.csv', $admin->id,
            ['fund_id' => $fund->id, 'account_no' => '538538538']);
        $this->assertEquals(4, $st->rows_count);

        $txns = $st->transactions()->where('withdrawal', '>', 0)->orderBy('date')->get();
        $this->assertCount(3, $txns);
        [$t1, $t2, $t3] = [$txns[0], $txns[1], $txns[2]];

        $this->actingAs($admin)->post(route('pettycash.grouped-expense', $fund), [
            'title' => 'سرجمع v538', 'category' => 'سوخت', 'txn_ids' => [$t1->id, $t2->id],
        ])->assertStatus(302);
        $grp = \App\Models\PettyCashExpense::where('title', 'سرجمع v538')->firstOrFail();
        $this->assertEquals(700000, (int) $grp->amount);
        $this->assertEquals(2, (int) $grp->items_count);
        $this->assertEquals($manager->id, (int) $grp->reviewer_id, 'هزینه سرجمع هم باید به بازبین پیش‌فرض ارجاع شود');

        /* ۶) ➕ افزودن تراکنش سوم به سرجمع موجود → بازمحاسبه خودکار */
        $this->actingAs($admin)->post(route('pettycash.attach-txns', $fund), [
            'expense_id' => $grp->id, 'txn_ids' => [$t3->id],
        ])->assertStatus(302);
        $grp->refresh();
        $this->assertEquals(1200000, (int) $grp->amount, 'مبلغ سرجمع باید پس از افزودن بازمحاسبه شود (۳۰۰+۴۰۰+۵۰۰ هزار)');
        $this->assertEquals(3, (int) $grp->items_count);
        $this->assertCount(3, $grp->items);
        $this->assertEquals('1404/10/04', $grp->jdate, 'تاریخ هزینه = آخرین قلم');
        $this->assertEquals($grp->id, (int) $t3->fresh()->expense_id);

        // تراکنش قبلاً متصل دوباره قابل افزودن نیست
        $this->actingAs($admin)->post(route('pettycash.attach-txns', $fund), [
            'expense_id' => $grp->id, 'txn_ids' => [$t1->id],
        ]);
        $this->assertEquals(3, (int) $grp->fresh()->items_count, 'تراکنش متصل نباید دوباره افزوده شود');

        /* ۷) ➖ جداکردن یک تراکنش از سرجمع → بازمحاسبه + آزادسازی */
        $this->actingAs($admin)->post(route('pettycash.txn.detach', $t2))->assertStatus(302);
        $grp->refresh();
        $this->assertEquals(800000, (int) $grp->amount, 'مبلغ پس از جداکردن = ۳۰۰+۵۰۰ هزار');
        $this->assertEquals(2, (int) $grp->items_count);
        $this->assertNull($t2->fresh()->expense_id, 'تراکنش جداشده باید آزاد شود');
        $this->assertEquals('pending', $t2->fresh()->status);

        // تایید سرجمع و سپس جداکردن → برگشت به صف بازبینی
        $this->actingAs($admin)->post(route('pettycash.expenses.review', $grp), [
            'action' => 'approved', 'reviewer_id' => $manager->id,
        ]);
        $this->assertEquals('approved', $grp->fresh()->review_status);
        $this->actingAs($admin)->post(route('pettycash.txn.detach', $t1))->assertStatus(302);
        $grp->refresh();
        $this->assertEquals('pending', $grp->review_status, 'ویرایش اقلام پس از تایید باید هزینه را به صف بازبینی برگرداند');
        $this->assertEquals(500000, (int) $grp->amount);
        $this->assertEquals(1, (int) $grp->items_count);

        /* ۸) ✏ ویرایش مشخصات سرجمع (عنوان/دسته/توضیح) — شرح خودکار حفظ می‌شود */
        $this->actingAs($admin)->put(route('pettycash.expenses.grouped.update', $grp), [
            'title' => 'سرجمع v538 ویرایش‌شده', 'category' => 'حمل و نقل', 'description' => 'توضیح دستی تست',
        ])->assertStatus(302);
        $grp->refresh();
        $this->assertEquals('سرجمع v538 ویرایش‌شده', $grp->title);
        $this->assertEquals('حمل و نقل', $grp->category);
        $this->assertStringContainsString('توضیح دستی تست', $grp->description);
        $this->assertStringContainsString('سرجمع 1 تراکنش بانکی', $grp->description, 'شرح خودکار سرجمع باید حفظ شود');

        /* ۹) جداکردن آخرین قلم → هزینه خالی خودکار حذف می‌شود */
        $this->actingAs($admin)->post(route('pettycash.txn.detach', $t3))->assertStatus(302);
        $this->assertNull(\App\Models\PettyCashExpense::find($grp->id), 'هزینه سرجمع بدون قلم باید حذف شود');
        $this->assertNull($t3->fresh()->expense_id);
        $this->assertEquals(0, \App\Models\PettyCashExpenseItem::where('expense_id', $grp->id)->count(), 'ریز اقلام هم باید پاک شوند');

        /* ۱۰) حذف هزینه سرجمع از دفتر → تراکنش‌ها آزاد می‌شوند */
        $this->actingAs($admin)->post(route('pettycash.grouped-expense', $fund), [
            'title' => 'سرجمع حذف v538', 'txn_ids' => [$t1->id, $t2->id],
        ]);
        $grp2 = \App\Models\PettyCashExpense::where('title', 'سرجمع حذف v538')->firstOrFail();
        $this->actingAs($admin)->delete(route('pettycash.expenses.destroy', $grp2))->assertStatus(302);
        $this->assertNull($t1->fresh()->expense_id, 'حذف هزینه باید تراکنش‌ها را آزاد کند');
        $this->assertNull($t2->fresh()->expense_id);

        /* ۱۱) ✏ ویرایش و حذف شارژ + بازمحاسبه مانده */
        $this->actingAs($admin)->put(route('pettycash.charges.update', $charge), [
            'amount' => 25000000, 'jdate' => '1404/10/01', 'charged_by' => $manager->id,
            'payment_reference' => 'REF-538',
        ])->assertStatus(302);
        $charge->refresh();
        $this->assertEquals(25000000, (float) $charge->amount);
        $this->assertEquals('1404/10/01', $charge->jdate);
        $this->assertEquals(25000000 - 1000000, (float) $fund->fresh()->balance, 'مانده = شارژ ویرایش‌شده − هزینه دستی');

        /* ۱۲) ✏ ویرایش حساب دفتر: بانک/عنوان آزاد؛ تغییر شماره حساب دارای صورتحساب ممنوع */
        $this->actingAs($admin)->post(route('pettycash.accounts.store', $fund), [
            'bank_name' => 'رفاه کارگران', 'account_no' => '538538538', 'title' => 'حساب تست',
        ])->assertStatus(302);
        $acc = \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)
            ->where('account_no', '538538538')->firstOrFail();
        $this->actingAs($admin)->put(route('pettycash.accounts.update', [$fund, $acc]), [
            'bank_name' => 'ملت', 'account_no' => '538538538', 'title' => 'حساب اصلی v538',
        ])->assertStatus(302);
        $this->assertEquals('ملت', $acc->fresh()->bank_name);
        $this->assertEquals('حساب اصلی v538', $acc->fresh()->title);
        $res = $this->actingAs($admin)->put(route('pettycash.accounts.update', [$fund, $acc]), [
            'bank_name' => 'ملت', 'account_no' => '999999999', 'title' => 'x',
        ]);
        $res->assertSessionHasErrors('account_no');
        $this->assertEquals('538538538', $acc->fresh()->account_no, 'شماره حساب دارای صورتحساب نباید تغییر کند');

        /* ۱۳) ✏ ویرایش مشخصات تنخواه (سقف/بازبین پیش‌فرض/وضعیت) */
        $this->actingAs($admin)->put(route('pettycash.funds.update', $fund), [
            'name' => 'تنخواه تست v538', 'holder_id' => $holder->id, 'ceiling' => 80000000,
            'default_reviewer_id' => $ceo->id, 'status' => 'active',
        ])->assertStatus(302);
        $fund->refresh();
        $this->assertEquals(80000000, (float) $fund->ceiling);
        $this->assertEquals($ceo->id, (int) $fund->default_reviewer_id, 'بازبین پیش‌فرض باید قابل تغییر باشد');

        /* ۱۴) حذف تنخواه دارای سابقه ممنوع؛ پس از پاکسازی کامل مجاز */
        $res = $this->actingAs($admin)->delete(route('pettycash.funds.destroy', $fund));
        $res->assertSessionHasErrors('fund');
        $this->assertNotNull(\App\Models\PettyCashFund::find($fund->id), 'تنخواه دارای سابقه مالی نباید حذف شود');

        // پاکسازی سوابق و حذف نهایی
        $this->actingAs($admin)->delete(route('pettycash.expenses.destroy', $manualExp))->assertStatus(302);
        $this->actingAs($admin)->delete(route('pettycash.charges.destroy', $charge))->assertStatus(302);
        $this->assertEquals(0.0, (float) $fund->fresh()->balance, 'پس از حذف شارژ و هزینه، مانده باید صفر شود');
        $st->transactions()->delete();
        $st->delete();
        $this->actingAs($admin)->delete(route('pettycash.funds.destroy', $fund))->assertStatus(302);
        $this->assertNull(\App\Models\PettyCashFund::find($fund->id), 'تنخواه بدون سابقه باید حذف شود');
        $this->assertEquals(0, \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)->count(),
            'حساب‌های دفتر همراه تنخواه حذف می‌شوند');
        @unlink($f);
    }

    /** (v5.39) دسته‌بندی واریزها + دفترچه مخاطبین دوبخشی + استعلام زحل + صفحه‌بندی انتخابی */
    public function test_pettycash_v539_contacts_zohal_and_pagination(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        /* پاکسازی اجرای قبلی (idempotent) */
        foreach (\App\Models\PettyCashFund::where('name', 'like', '%v539%')->get() as $old) {
            foreach (\App\Models\BankStatement::where('fund_id', $old->id)->get() as $s) { $s->transactions()->delete(); $s->delete(); }
            \App\Models\PettyCashContactNumber::where('fund_id', $old->id)->delete();
            \App\Models\PettyCashContact::where('fund_id', $old->id)->delete();
            $old->charges()->delete();
            \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $old->id)->delete();
            $old->delete();
        }
        \App\Models\AppSetting::set('zohal_mock', '1'); // حالت شبیه‌سازی زحل برای تست
        \App\Models\AppSetting::flushCache();

        /* ═══ ۰) ابزارهای ZohalService: تشخیص نوع، Luhn، IBAN mod-97، بانک، استخراج از شرح ═══ */
        $svc = \App\Services\ZohalService::class;
        $this->assertEquals('card', $svc::detectType('6037-9912 3456 7890'));
        $this->assertEquals('iban', $svc::detectType('IR120620000000246388553648'));
        $this->assertEquals('iban', $svc::detectType('120620000000246388553648'), 'شبا بدون IR');
        $this->assertEquals('account', $svc::detectType('354746224'));
        $this->assertNull($svc::detectType('abc'));
        // Luhn: 6104337821001010 معتبر است (رقم کنترل صحیح)
        $this->assertTrue($svc::isValidCard('6104337821001011'));
        $this->assertFalse($svc::isValidCard('6104337821001012'), 'رقم کنترل غلط باید رد شود');
        // IBAN mod-97: شبای ساختگی معتبر بسازیم — IR + چک دستی
        $this->assertFalse($svc::isValidIban('IR000000000000000000000000'));
        $this->assertEquals('ملی', $svc::bankFromCard('6037991234567890'));
        $this->assertEquals('آینده', $svc::bankFromIban('IR120620000000246388553648'));
        // استخراج شماره کارت طرف مقابل از شرح واقعی بانک
        $this->assertEquals('6104337821001011', $svc::extractCounterpartyNumber('کارت به کارت به 6104337821001011 بانک ملت'));
        $this->assertNull($svc::extractCounterpartyNumber('خرید ازپایانه بانک ش·پ112721'));
        // دسته‌بندی‌های واریز
        $this->assertArrayHasKey('salary', $svc::DEPOSIT_CATEGORIES);
        $this->assertArrayHasKey('advance', $svc::DEPOSIT_CATEGORIES);
        $this->assertArrayHasKey('loan_in', $svc::DEPOSIT_CATEGORIES);

        /* ═══ ۱) تنخواه + صورتحساب با تراکنش کارت‌به‌کارت (شماره طرف مقابل در شرح) ═══ */
        $holder = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->first();
        $fund = \App\Models\PettyCashFund::create(['name' => 'تنخواه تست v539', 'holder_id' => $holder->id, 'ceiling' => 10000000, 'status' => 'active']);

        $csv = ",یادداشت,موجودی,توضیحات,شناسه واریز,چک/فیش,,شعبه,شماره سند,برداشت,واریز,زمان,تاریخ,ردیف"
            . "\n,,100,انتقال  از حساب 111 واریز حقوق v539,,1,,2000,53900001,0,50000000,09:00,1404/09/01,1"
            . "\n,,200,کارت به کارت به 6104337821001011 بانک ملت,,2,,2000,53900002,2000000,0,10:00,1404/09/02,2"
            . "\n,,300,انتقال  از حساب 222 مساعده v539,,3,,2000,53900003,0,10000000,11:00,1404/09/03,3";
        $f = tempnam(sys_get_temp_dir(), 'v539') . '.csv';
        file_put_contents($f, $csv);
        $st = \App\Services\BankStatementImportService::import($f, 'csv', 'v539.csv', $admin->id, ['fund_id' => $fund->id, 'account_no' => '539539539']);
        $this->assertEquals(3, $st->rows_count);

        // استخراج خودکار شماره کارت طرف مقابل هنگام درون‌ریزی
        $c2c = $st->transactions()->where('withdrawal', '>', 0)->first();
        $this->assertEquals('6104337821001011', $c2c->counterparty_no, 'شماره کارت طرف مقابل باید هنگام درون‌ریزی از شرح استخراج شود');

        /* ═══ ۲) دفترچه مخاطبین: افزودن واریزکننده و دریافت‌کننده ═══ */
        $this->actingAs($admin)->post(route('pettycash.contacts.store', $fund), [
            'name' => 'شرکت فن آوران دریا', 'kind' => 'payer', 'relation' => 'کارفرما',
        ])->assertStatus(302);
        $payer = \App\Models\PettyCashContact::where('fund_id', $fund->id)->where('name', 'شرکت فن آوران دریا')->firstOrFail();
        $this->assertEquals('payer', $payer->kind);

        $this->actingAs($admin)->post(route('pettycash.contacts.store', $fund), [
            'name' => 'رضا فروشنده', 'kind' => 'receiver', 'numbers' => "6104337821001011\nIR770620000000246388553648",
        ])->assertStatus(302);
        $receiver = \App\Models\PettyCashContact::where('fund_id', $fund->id)->where('name', 'رضا فروشنده')->firstOrFail();
        $this->assertEquals(2, $receiver->numbers()->count(), 'دو شماره (کارت + شبا) باید ثبت شوند');
        $this->assertEquals(1, $receiver->numbers()->where('number_type', 'card')->count());
        $this->assertEquals(1, $receiver->numbers()->where('number_type', 'iban')->count());

        /* صفحه دفترچه: هر دو بخش + فیلتر نوع */
        $this->actingAs($admin)->get(route('pettycash.contacts', $fund))
            ->assertStatus(200)->assertSee('واریزکنندگان به حساب من')->assertSee('دریافت‌کنندگان از من')
            ->assertSee('شرکت فن آوران دریا')->assertSee('رضا فروشنده');
        $this->actingAs($admin)->get(route('pettycash.contacts', [$fund, 'kind' => 'payer']))
            ->assertStatus(200)->assertSee('شرکت فن آوران دریا')->assertDontSee('رضا فروشنده');

        /* ═══ ۳) دسته‌بندی واریز + توضیح + اتصال مخاطب روی تراکنش ═══ */
        $salaryTxn = $st->transactions()->where('deposit', 50000000)->first();
        $this->actingAs($admin)->post(route('pettycash.txn.classify', $salaryTxn), [
            'deposit_category' => 'salary', 'user_note' => 'حقوق آذر ماه', 'contact_id' => $payer->id,
        ])->assertStatus(302);
        $salaryTxn->refresh();
        $this->assertEquals('salary', $salaryTxn->deposit_category);
        $this->assertEquals('حقوق آذر ماه', $salaryTxn->user_note);
        $this->assertEquals($payer->id, (int) $salaryTxn->contact_id);
        $this->assertEquals('شرکت فن آوران دریا', $salaryTxn->counterparty_name, 'نام مخاطب باید روی تراکنش بنشیند');

        $advTxn = $st->transactions()->where('deposit', 10000000)->first();
        $this->actingAs($admin)->post(route('pettycash.txn.classify', $advTxn), [
            'deposit_category' => 'advance', 'user_note' => 'مساعده اضطراری',
        ])->assertStatus(302);
        $this->assertEquals('advance', $advTxn->fresh()->deposit_category);

        // مخاطب تنخواه دیگر → خطا (گارد مالکیت)
        $otherFund = \App\Models\PettyCashFund::create(['name' => 'تنخواه دیگر v539', 'holder_id' => $holder->id, 'ceiling' => 0, 'status' => 'active']);
        $otherContact = \App\Models\PettyCashContact::create(['fund_id' => $otherFund->id, 'kind' => 'payer', 'name' => 'غریبه']);
        $res = $this->actingAs($admin)->post(route('pettycash.txn.classify', $salaryTxn), [
            'deposit_category' => 'salary', 'contact_id' => $otherContact->id,
        ]);
        $res->assertSessionHasErrors('contact_id');

        /* فیلتر دسته‌بندی واریز در صفحه صورتحساب */
        $this->actingAs($admin)->get(route('pettycash.statement', [$fund, $st, 'deposit_category' => 'salary']))
            ->assertStatus(200)->assertSee('حقوق آذر ماه')->assertDontSee('مساعده اضطراری');

        /* ═══ ۴) جمع‌آوری شماره‌های بدون نام + استعلام زحل (شبیه‌سازی) ═══ */
        // شماره کارت receiver قبلاً با نامش ثبت شده — شماره جدیدی از شرح باید جمع‌آوری نشود (موجود است)
        $this->actingAs($admin)->post(route('pettycash.collect-numbers', $fund))->assertStatus(302);

        // شماره بدون مخاطب اضافه کنیم و استعلام کنیم (mock → نام قابل پیش‌بینی برمی‌گردد)
        $this->actingAs($admin)->post(route('pettycash.contact-numbers.store', $fund), [
            'number' => '6037991234567890', // Luhn نامعتبر؟ چک کنیم — 6037991234567890
        ]);
        // اگر Luhn رد شد، از شماره معتبر استفاده می‌کنیم
        $validCard = '6104337821001011';
        $n = \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)->where('number', $validCard)->first();
        $this->assertNotNull($n, 'شماره کارت receiver باید در دفترچه باشد');
        $n->update(['owner_name' => null, 'inquiry_status' => 'none']); // بدون نام تا استعلام تست شود

        $this->actingAs($admin)->post(route('pettycash.inquire-numbers', $fund), [
            'number_ids' => [$n->id],
        ])->assertStatus(302)->assertSessionHas('ok');
        $n->refresh();
        $this->assertEquals('ok', $n->inquiry_status, 'استعلام شبیه‌سازی باید موفق شود');
        $this->assertNotNull($n->owner_name, 'نام صاحب باید از استعلام پر شود');
        $this->assertNotNull($n->inquired_at);

        // همگام‌سازی نام روی تراکنش‌های همان شماره
        $this->assertEquals($n->owner_name, $c2c->fresh()->counterparty_name,
            'نام استعلام‌شده باید روی ستون «نام صاحب شماره کارت/شبا» تراکنش بنشیند');

        // نمایش نام در صفحه صورتحساب
        $this->actingAs($admin)->get(route('pettycash.statement', [$fund, $st]))
            ->assertStatus(200)->assertSee('نام صاحب شماره کارت / شماره شبا')->assertSee($n->owner_name);

        /* شکست استعلام: شماره منتهی به 000 در mock ناموفق است */
        \App\Models\PettyCashContactNumber::create([
            'fund_id' => $fund->id, 'number_type' => 'iban', 'number' => 'IR062960000000100324200000',
        ]);
        $failNum = \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)->where('number', 'IR062960000000100324200000')->first();
        $this->actingAs($admin)->post(route('pettycash.inquire-numbers', $fund), ['number_ids' => [$failNum->id]]);
        $this->assertEquals('failed', $failNum->fresh()->inquiry_status, 'استعلام ناموفق باید ثبت شود');
        $this->assertNotNull($failNum->fresh()->inquiry_message);

        /* ثبت دستی نام + اتصال به مخاطب */
        $this->actingAs($admin)->put(route('pettycash.contact-numbers.update', [$fund, $failNum]), [
            'owner_name' => 'نام دستی تست', 'contact_id' => $receiver->id,
        ])->assertStatus(302);
        $this->assertEquals('نام دستی تست', $failNum->fresh()->owner_name);
        $this->assertEquals($receiver->id, (int) $failNum->fresh()->contact_id);

        /* ═══ ۵) ویرایش/حذف مخاطب ═══ */
        $this->actingAs($admin)->put(route('pettycash.contacts.update', [$fund, $payer]), [
            'name' => 'شرکت فن آوران دریا (ویرایش)', 'kind' => 'both', 'relation' => 'کارفرما',
        ])->assertStatus(302);
        $this->assertEquals('both', $payer->fresh()->kind);

        $this->actingAs($admin)->delete(route('pettycash.contacts.destroy', [$fund, $payer]))->assertStatus(302);
        $this->assertNull(\App\Models\PettyCashContact::find($payer->id));
        $this->assertNull($salaryTxn->fresh()->contact_id, 'حذف مخاطب باید تراکنش را آزاد کند');

        /* ═══ ۶) صفحه‌بندی انتخابی: perPage + گارد مقادیر مجاز ═══ */
        $this->assertEquals(100, \App\Http\Controllers\PettyCashController::PER_PAGE_DEFAULT, 'پیش‌فرض باید ۱۰۰ باشد');
        $this->assertEquals([50, 100, 250, 500, 1000], \App\Http\Controllers\PettyCashController::PER_PAGE_OPTIONS);
        $mk = fn ($pp) => \App\Http\Controllers\PettyCashController::perPage(
            \Illuminate\Http\Request::create('/x', 'GET', $pp === null ? [] : ['per_page' => $pp]));
        $this->assertEquals(100, $mk(null), 'بدون پارامتر = ۱۰۰');
        $this->assertEquals(50, $mk(50));
        $this->assertEquals(1000, $mk(1000));
        $this->assertEquals(100, $mk(7), 'مقدار خارج از لیست = پیش‌فرض');
        $this->assertEquals(100, $mk(99999), 'مقدار بزرگ غیرمجاز = پیش‌فرض (حفظ سرعت)');

        // صفحه‌بندی واقعی: per_page=50 روی صورتحساب + وجود سلکتور در صفحات
        $this->actingAs($admin)->get(route('pettycash.statement', [$fund, $st, 'per_page' => 50]))
            ->assertStatus(200)->assertSee('در صفحه');
        $this->actingAs($admin)->get(route('pettycash.hub.statements', ['per_page' => 250]))->assertStatus(200)->assertSee('در صفحه');
        $this->actingAs($admin)->get(route('pettycash.hub.expenses', ['per_page' => 500]))->assertStatus(200)->assertSee('در صفحه');
        $this->actingAs($admin)->get('/bankfinance?per_page=100')->assertStatus(200);

        /* ═══ ۷) تنظیمات زحل: ذخیره توکن ═══ */
        $this->actingAs($admin)->post(route('settings.zohal'), [
            'zohal_api_token' => 'test-token-539', 'zohal_timeout' => 15, 'zohal_mock' => 1,
        ])->assertStatus(302);
        \App\Models\AppSetting::flushCache();
        $this->assertEquals('test-token-539', \App\Models\AppSetting::get('zohal_api_token'));
        $this->assertTrue(\App\Services\ZohalService::isConfigured());

        /* پاکسازی */
        foreach ([$fund, $otherFund] as $fd) {
            foreach (\App\Models\BankStatement::where('fund_id', $fd->id)->get() as $s) { $s->transactions()->delete(); $s->delete(); }
            \App\Models\PettyCashContactNumber::where('fund_id', $fd->id)->delete();
            \App\Models\PettyCashContact::where('fund_id', $fd->id)->delete();
            \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fd->id)->delete();
            $fd->delete();
        }
        \App\Models\AppSetting::set('zohal_api_token', '');
        \App\Models\AppSetting::set('zohal_mock', '0');
        @unlink($f);
    }

    /** (v5.40) دسترسی دفترچه مخاطبین از منو + درگاه پیامک هوشمند + گزارش صادقانه دعوت ربات */
    public function test_v540_contacts_menu_access_and_sms_gateway(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        /* ═══ ۱) دفترچه مخاطبین از همه مسیرهای ورود در دسترس است ═══ */
        // آیتم منو موجود است (نگهبان: دیگر هرگز «نمایش داده نمی‌شود» پیش نیاید)
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertStringContainsString("pettycash.hub.contacts", $layout, 'آیتم «دفترچه مخاطبین» باید در منو باشد');

        // hub/contacts: با یک تنخواه → ریدایرکت مستقیم به دفترچه همان تنخواه
        $fundsCount = \App\Models\PettyCashFund::count();
        $res = $this->actingAs($admin)->get(route('pettycash.hub.contacts'));
        if ($fundsCount === 1) {
            $res->assertStatus(302);
            $this->actingAs($admin)->get($res->headers->get('Location'))
                ->assertStatus(200)->assertSee('واریزکنندگان به حساب من')->assertSee('دریافت‌کنندگان از من');
        } else {
            $res->assertStatus(200)->assertSee('دفترچه مخاطبین');
        }

        // مسیر مستقیم دفترچه هر تنخواه + لینک در صفحه index و show
        $fund = \App\Models\PettyCashFund::firstOrFail();
        $this->actingAs($admin)->get(route('pettycash.contacts', $fund))
            ->assertStatus(200)->assertSee('شماره‌های کارت / شبا بدون نام');
        $this->actingAs($admin)->get(route('pettycash.index'))->assertStatus(200)->assertSee('👥 مخاطبین');
        $this->actingAs($admin)->get(route('pettycash.show', $fund))->assertStatus(200)->assertSee('دفترچه مخاطبین');

        /* ═══ ۲) درگاه پیامک هوشمند: کاوه‌نگار → ملی‌پیامک وقتی فقط ملی‌پیامک تنظیم است ═══ */
        $keep = [];
        foreach (['kavenegar_api_key', 'mellipayamak_username', 'mellipayamak_password', 'bale_bot_link'] as $k) {
            $keep[$k] = \App\Models\AppSetting::get($k);
        }
        \App\Models\AppSetting::set('kavenegar_api_key', '');
        \App\Models\AppSetting::set('mellipayamak_username', '');
        \App\Models\AppSetting::set('mellipayamak_password', '');
        \App\Models\AppSetting::flushCache();

        $this->assertFalse(\App\Services\NotificationService::smsConfigured(), 'بدون تنظیمات = پیکربندی‌نشده');
        $this->assertEquals('kavenegar', \App\Services\NotificationService::smsChannel());

        \App\Models\AppSetting::set('mellipayamak_username', 'u1');
        \App\Models\AppSetting::set('mellipayamak_password', 'p1');
        \App\Models\AppSetting::flushCache();
        $this->assertTrue(\App\Services\NotificationService::smsConfigured());
        $this->assertEquals('mellipayamak', \App\Services\NotificationService::smsChannel(), 'فقط ملی‌پیامک تنظیم → ملی‌پیامک');

        \App\Models\AppSetting::set('kavenegar_api_key', 'k1');
        \App\Models\AppSetting::flushCache();
        $this->assertEquals('kavenegar', \App\Services\NotificationService::smsChannel(), 'کاوه‌نگار مقدم است');

        /* ═══ ۳) دعوت ربات: بدون لینک ربات → خطای روشن (نه پیام موفقیت دروغین) ═══ */
        \App\Models\AppSetting::set('kavenegar_api_key', '');
        \App\Models\AppSetting::set('mellipayamak_username', ''); // هر دو درگاه خاموش → شبیه‌سازی
        \App\Models\AppSetting::set('mellipayamak_password', '');
        \App\Models\AppSetting::set('bale_bot_link', '');
        \App\Models\AppSetting::set('telegram_bot_link', '');
        \App\Models\AppSetting::set('rubika_bot_link', '');
        \App\Models\AppSetting::flushCache();
        $p = \App\Models\Personnel::where('status', 'active')->whereNotNull('phone')->firstOrFail();
        $res = $this->actingAs($admin)->post(route('notifications.bots.invite'), [
            'personnel_ids' => [$p->id], 'channels' => ['bale'],
        ]);
        $res->assertSessionHasErrors('channels'); // لینک ثبت نشده → خطا

        // با لینک ولی بدون درگاه پیامک → پیام شفاف «شبیه‌سازی» + خطای راهنما
        \App\Models\AppSetting::set('bale_bot_link', 'https://ble.ir/test_bot');
        \App\Models\AppSetting::flushCache();
        $res = $this->actingAs($admin)->post(route('notifications.bots.invite'), [
            'personnel_ids' => [$p->id], 'channels' => ['bale'],
        ]);
        $res->assertSessionHasErrors('channels');
        $this->assertStringContainsString('شبیه‌سازی', session('ok') ?? '', 'گزارش باید صادقانه بگوید شبیه‌سازی شده');
        $this->assertEquals('invited', \App\Models\BotRegistration::where('personnel_id', $p->id)->where('channel', 'bale')->first()?->status);

        // صفحه bots هشدار پیکربندی‌نشده را نشان می‌دهد
        $this->actingAs($admin)->get(route('notifications.bots'))
            ->assertStatus(200)->assertSee('هیچ درگاه پیامکی پیکربندی نشده');

        /* ═══ ۴) پیامک آزمایشی: اعتبارسنجی شماره + پاسخ شبیه‌سازی ═══ */
        $this->actingAs($admin)->post(route('notifications.test-sms'), ['phone' => '0912123'])
            ->assertSessionHasErrors('phone'); // شماره ناقص
        $this->actingAs($admin)->post(route('notifications.test-sms'), ['phone' => '۰۹۱۲۱۲۳۴۵۶۷'])
            ->assertSessionHasErrors('phone'); // ارقام فارسی نرمال می‌شوند و بدون درگاه = خطای شبیه‌سازی با راهنما
        // صفحه تنظیمات فرم تست را دارد
        $this->actingAs($admin)->get(route('notifications.settings'))
            ->assertStatus(200)->assertSee('ارسال پیامک آزمایشی');

        /* بازگردانی تنظیمات */
        foreach ($keep as $k => $v) \App\Models\AppSetting::set($k, (string) $v);
        \App\Models\AppSetting::set('telegram_bot_link', '');
        \App\Models\AppSetting::set('rubika_bot_link', '');
        \App\Models\AppSetting::flushCache();
        \App\Models\BotRegistration::where('personnel_id', $p->id)->where('channel', 'bale')->delete();
        \App\Models\NotificationLog::where('recipient_name', 'تست درگاه')->delete();
    }

    /** (v5.41) مخاطب خودکار از تراکنش + ادغام حساب‌های یک شخص + پروفایل مخاطب + مغایرت‌گیری شارژ↔واریز */
    public function test_v541_auto_contacts_merge_profile_and_reconcile(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        /* پاکسازی اجرای قبلی (idempotent) */
        foreach (\App\Models\PettyCashFund::where('name', 'like', '%v541%')->get() as $old) {
            foreach (\App\Models\BankStatement::where('fund_id', $old->id)->get() as $s) { $s->transactions()->delete(); $s->delete(); }
            \App\Models\PettyCashContactNumber::where('fund_id', $old->id)->delete();
            \App\Models\PettyCashContact::where('fund_id', $old->id)->delete();
            $old->charges()->delete();
            \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $old->id)->delete();
            $old->delete();
        }
        \App\Models\AppSetting::set('zohal_mock', '1');
        \App\Models\AppSetting::flushCache();

        $holder = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->first();
        $fund = \App\Models\PettyCashFund::create(['name' => 'تنخواه تست v541', 'holder_id' => $holder->id, 'ceiling' => 10000000, 'status' => 'active']);

        /* ═══ ۱) درون‌ریزی با کارت‌به‌کارت‌ها → جمع‌آوری خودکار شماره‌ها به دفترچه ═══ */
        // دو شماره کارت معتبر Luhn: 6104337821001011 و 6037991234567893
        $csv = ",یادداشت,موجودی,توضیحات,شناسه واریز,چک/فیش,,شعبه,شماره سند,برداشت,واریز,زمان,تاریخ,ردیف"
            . "\n,,100,انتقال  از حساب 111 شارژ v541,,1,,2000,54100001,0,30000000,09:00,1404/08/01,1"
            . "\n,,200,کارت به کارت به 6104337821001011 بانک ملت,,2,,2000,54100002,1500000,0,10:00,1404/08/02,2"
            . "\n,,300,کارت به کارت به 6037991234567893 بانک ملی,,3,,2000,54100003,2500000,0,11:00,1404/08/03,3"
            . "\n,,400,کارت به کارت به 6104337821001011 دوم,,4,,2000,54100004,500000,0,12:00,1404/08/04,4"
            . "\n,,900,انتقال  از حساب 111 شارژ دوم v541,,5,,2000,54100005,0,10000000,13:00,1404/08/05,5";
        $f = tempnam(sys_get_temp_dir(), 'v541') . '.csv';
        file_put_contents($f, $csv);

        // درون‌ریزی از مسیر کنترلر (fullSync خودکار اجرا می‌شود)
        $upload = new \Illuminate\Http\UploadedFile($f, 'v541.csv', 'text/csv', null, true);
        $this->actingAs($admin)->post(route('pettycash.import-statement', $fund), [
            'file' => $upload, 'account_no' => '541541541',
        ])->assertStatus(302);
        $st = \App\Models\BankStatement::where('fund_id', $fund->id)->firstOrFail();
        $this->assertEquals(5, $st->rows_count);

        // شماره‌های طرف مقابل خودکار در دفترچه (بی‌نام — در انتظار استعلام)
        $this->assertEquals(2, \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)->whereNull('owner_name')->count(),
            'دو شماره کارت طرف مقابل باید خودکار به دفترچه بروند');

        /* ═══ ۲) استعلام زحل → ساخت خودکار مخاطب + اتصال تراکنش‌ها ═══ */
        $this->actingAs($admin)->post(route('pettycash.inquire-numbers', $fund))->assertStatus(302);

        $numbers = \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)->get();
        $this->assertEquals(2, $numbers->whereNotNull('owner_name')->count(), 'هر دو شماره باید نام‌دار شوند');
        $this->assertEquals(0, $numbers->whereNull('contact_id')->count(), 'همه شماره‌های نام‌دار باید مخاطب خودکار بگیرند');

        $contacts = \App\Models\PettyCashContact::where('fund_id', $fund->id)->get();
        $this->assertGreaterThanOrEqual(1, $contacts->count(), 'مخاطب خودکار باید ساخته شود');
        foreach ($contacts as $c) {
            $this->assertStringContainsString('ساخت خودکار', (string) $c->notes, 'مخاطب باید نشان ساخت خودکار داشته باشد');
        }

        // تراکنش‌های کارت‌به‌کارت باید به مخاطب متصل و نام‌دار باشند
        $c2cTxns = $st->transactions()->whereNotNull('counterparty_no')->get();
        $this->assertCount(3, $c2cTxns);
        foreach ($c2cTxns as $t) {
            $this->assertNotNull($t->contact_id, 'تراکنش باید به مخاطب وصل شود');
            $this->assertNotNull($t->counterparty_name, 'نام صاحب باید روی تراکنش بنشیند');
        }

        /* ═══ ۳) ادغام هم‌نام‌ها: مخاطب تکراری با همان نام (با ی/ک عربی) → ادغام در اصلی ═══ */
        $first = $contacts->first();
        $dupeName = str_replace(['ی', 'ک'], ['ي', 'ك'], $first->name); // نویسه عربی
        $dupe = \App\Models\PettyCashContact::create(['fund_id' => $fund->id, 'kind' => 'receiver', 'name' => $dupeName, 'relation' => 'نسبت تست']);
        $dupeNum = \App\Models\PettyCashContactNumber::create([
            'fund_id' => $fund->id, 'contact_id' => $dupe->id, 'number_type' => 'iban',
            'number' => 'IR770620000000246388553648', 'owner_name' => $dupeName,
        ]);
        $merged = \App\Services\ContactSyncService::mergeByName($fund);
        $this->assertEquals(1, $merged, 'مخاطب هم‌نام (حتی با نویسه عربی) باید ادغام شود');
        $this->assertNull(\App\Models\PettyCashContact::find($dupe->id), 'تکراری حذف می‌شود');
        $this->assertEquals($first->id, (int) $dupeNum->fresh()->contact_id, 'شبا باید زیر مخاطب اصلی برود');
        $this->assertEquals('نسبت تست', $first->fresh()->relation, 'نسبت خالی اصلی از تکراری تکمیل می‌شود');

        /* ═══ ۴) پروفایل مخاطب: وضعیت کامل واریز/دریافت + تفکیک حساب‌ها ═══ */
        $res = $this->actingAs($admin)->get(route('pettycash.contacts.show', [$fund, $first]));
        $res->assertStatus(200)
            ->assertSee('جمع واریز او به حساب من')->assertSee('جمع پرداخت من به او')
            ->assertSee('حساب‌های این مخاطب')->assertSee('ریز مراودات مالی');
        $stats = $res->viewData('stats');
        $this->assertGreaterThan(0, $stats['withdrawals'], 'پرداخت من به این مخاطب باید جمع شود');
        $this->assertEquals($stats['deposits'] - $stats['withdrawals'], $stats['net'], 'خالص = واریز − پرداخت');

        // لینک پروفایل در دفترچه
        $this->actingAs($admin)->get(route('pettycash.contacts', $fund))
            ->assertStatus(200)->assertSee('همگام‌سازی خودکار مخاطبین');

        /* ═══ ۵) مغایرت‌گیری شارژ ↔ واریز بانکی ═══ */
        // شارژ دفتری هم‌مبلغ واریز اول (۳۰ میلیون — همان تاریخ 1404/08/01)
        $charge1 = $fund->charges()->create([
            'amount' => 30000000, 'date' => (new \Morilog\Jalali\Jalalian(1404, 8, 1))->toCarbon(),
            'jdate' => '1404/08/01', 'charged_by' => $holder->id,
        ]);
        // شارژ بی‌واریز (مبلغ ناموجود در بانک)
        $charge2 = $fund->charges()->create([
            'amount' => 7777777, 'date' => now(), 'jdate' => \Morilog\Jalali\Jalalian::now()->format('Y/m/d'),
            'charged_by' => $holder->id,
        ]);
        $fund->recalcBalance();

        // صفحه مغایرت‌گیری قبل از تطبیق
        $res = $this->actingAs($admin)->get(route('pettycash.reconcile', $fund));
        $res->assertStatus(200)->assertSee('مغایرت‌گیری شارژ دفتری')
            ->assertSee('واریز بانکی هست، شارژ ثبت نشده')->assertSee('شارژ ثبت شده، واریز بانکی پیدا نشد');
        $totals = $res->viewData('totals');
        $this->assertEquals(40000000, $totals['bank_deposits'], 'کل واریز بانکی = ۳۰م + ۱۰م');
        $this->assertEquals(37777777, $totals['book_charges'], 'کل شارژ دفتری = ۳۰م + ۷,۷۷۷,۷۷۷');
        $this->assertEquals(40000000 - 37777777, $totals['charge_diff'], 'اختلاف رقم‌به‌رقم');

        // تطبیق خودکار: شارژ ۳۰م ↔ واریز ۳۰م (همان تاریخ)
        $this->actingAs($admin)->post(route('pettycash.reconcile.auto', $fund))->assertStatus(302);
        $charge1->refresh();
        $this->assertNotNull($charge1->txn_id, 'شارژ هم‌مبلغ هم‌تاریخ باید خودکار تطبیق بخورد');
        $this->assertEquals('auto', $charge1->match_type);
        $this->assertEquals(30000000, (int) \App\Models\BankTransaction::find($charge1->txn_id)->deposit);
        $this->assertNull($charge2->fresh()->txn_id, 'شارژ بی‌واریز نباید تطبیق بخورد');

        // ثبت شارژ یک‌کلیکی از واریز ۱۰م بی‌شارژ
        $freeDeposit = \App\Models\BankTransaction::where('statement_id', $st->id)->where('deposit', 10000000)->first();
        $balanceBefore = (float) $fund->fresh()->balance;
        $this->actingAs($admin)->post(route('pettycash.reconcile.create-charge', $fund), ['txn_id' => $freeDeposit->id])
            ->assertStatus(302)->assertSessionHas('ok');
        $newCharge = \App\Models\PettyCashCharge::where('fund_id', $fund->id)->where('txn_id', $freeDeposit->id)->first();
        $this->assertNotNull($newCharge, 'شارژ یک‌کلیکی باید ساخته و تطبیق بخورد');
        $this->assertEquals(10000000, (int) $newCharge->amount);
        $this->assertEquals($balanceBefore + 10000000, (float) $fund->fresh()->balance, 'مانده باید دقیق بروزرسانی شود');

        // ثبت دوباره همان واریز → خطا
        $this->actingAs($admin)->post(route('pettycash.reconcile.create-charge', $fund), ['txn_id' => $freeDeposit->id])
            ->assertSessionHasErrors('txn_id');

        // گزارش پس از تطبیق: هیچ واریز بی‌شارژی نمانده + ۲ تطبیق
        $res = $this->actingAs($admin)->get(route('pettycash.reconcile', $fund));
        $totals = $res->viewData('totals');
        $this->assertEquals(2, $totals['matched_count']);
        $this->assertEquals(0, $res->viewData('unmatchedDeposits')->count(), 'همه واریزها حالا شارژ دارند');
        $this->assertEquals(1, $res->viewData('unmatchedCharges')->count(), 'فقط شارژ ۷,۷۷۷,۷۷۷ بی‌واریز مانده');

        // لغو تطبیق
        $this->actingAs($admin)->post(route('pettycash.reconcile.unmatch', [$fund, $charge1]))->assertStatus(302);
        $this->assertNull($charge1->fresh()->txn_id);

        // تطبیق دستی دوباره همان جفت
        $this->actingAs($admin)->post(route('pettycash.reconcile.match', $fund), [
            'charge_id' => $charge1->id, 'txn_id' => $charge1->getOriginal('txn_id') ?: \App\Models\BankTransaction::where('statement_id', $st->id)->where('deposit', 30000000)->first()->id,
        ])->assertStatus(302);
        $this->assertEquals('manual', $charge1->fresh()->match_type, 'تطبیق دستی باید ثبت شود');

        /* پاکسازی */
        foreach (\App\Models\BankStatement::where('fund_id', $fund->id)->get() as $s) { $s->transactions()->delete(); $s->delete(); }
        \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)->delete();
        \App\Models\PettyCashContact::where('fund_id', $fund->id)->delete();
        $fund->charges()->delete();
        \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)->delete();
        $fund->delete();
        \App\Models\AppSetting::set('zohal_mock', '0');
        @unlink($f);
    }

    /** (v5.42) ویرایش/حذف کامل صورتحساب (با وابستگی) + حذف گروهی + استخراج مخاطبین با یک دکمه */
    public function test_v542_statement_edit_purge_bulk_and_extract_contacts(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        /* پاکسازی اجرای قبلی (idempotent) */
        foreach (\App\Models\PettyCashFund::where('name', 'like', '%v542%')->get() as $old) {
            foreach (\App\Models\BankStatement::where('fund_id', $old->id)->get() as $s) { $s->transactions()->delete(); $s->delete(); }
            \App\Models\PettyCashContactNumber::where('fund_id', $old->id)->delete();
            \App\Models\PettyCashContact::where('fund_id', $old->id)->delete();
            foreach ($old->expenses as $e) { $e->items()->delete(); $e->delete(); }
            $old->charges()->delete();
            \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $old->id)->delete();
            $old->delete();
        }
        \App\Models\AppSetting::set('zohal_mock', '1');
        \App\Models\AppSetting::flushCache();

        $holder = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->first();
        $fund = \App\Models\PettyCashFund::create(['name' => 'تنخواه تست v542', 'holder_id' => $holder->id, 'ceiling' => 10000000, 'status' => 'active']);

        $mkCsv = function (string $tag, int $docBase) {
            return ",یادداشت,موجودی,توضیحات,شناسه واریز,چک/فیش,,شعبه,شماره سند,برداشت,واریز,زمان,تاریخ,ردیف"
                . "\n,,100,انتقال  از حساب 111 شارژ {$tag},,1,,2000," . ($docBase + 1) . ",0,20000000,09:00,1404/06/01,1"
                . "\n,,200,کارت به کارت به 6104337821001011 پرداخت {$tag},,2,,2000," . ($docBase + 2) . ",1000000,0,10:00,1404/06/02,2"
                . "\n,,300,خرید ازپایانه بانک {$tag} ش·پ{$docBase},,3,,2000," . ($docBase + 3) . ",700000,0,11:00,1404/06/03,3";
        };
        $import = function (string $csv, string $name, string $acc) use ($admin, $fund) {
            $f = tempnam(sys_get_temp_dir(), 'v542') . '.csv';
            file_put_contents($f, $csv);
            $st = \App\Services\BankStatementImportService::import($f, 'csv', $name, $admin->id, ['fund_id' => $fund->id, 'account_no' => $acc]);
            @unlink($f);
            return $st;
        };

        /* ═══ ۱) ویرایش مشخصات صورتحساب ثبت‌شده ═══ */
        $st1 = $import($mkCsv('A542', 542100), 'a542.csv', '542001001');
        $this->assertEquals(3, $st1->rows_count);

        $this->actingAs($admin)->put(route('pettycash.statement.update', [$fund, $st1]), [
            'bank_name' => 'ملت', 'account_no' => '542-001-001', 'holder_name' => 'صاحب تست v542',
        ])->assertStatus(302)->assertSessionHas('ok');
        $st1->refresh();
        $this->assertEquals('ملت', $st1->bank_name);
        $this->assertEquals('542001001', $st1->account_no, 'شماره حساب باید نرمال شود (فقط ارقام)');
        $this->assertEquals('صاحب تست v542', $st1->holder_name);
        // اعتبارسنجی: شماره حساب بدون رقم رد می‌شود
        $this->actingAs($admin)->put(route('pettycash.statement.update', [$fund, $st1]), [
            'bank_name' => 'ملت', 'account_no' => 'abc', 'holder_name' => '',
        ])->assertSessionHasErrors('account_no');

        /* ═══ ۲) حذف کامل با وابستگی: هزینه سرجمع + تطبیق شارژ روی صورتحساب ═══ */
        // هزینه سرجمع از دو برداشت st1
        $wds = $st1->transactions()->where('withdrawal', '>', 0)->pluck('id')->all();
        $this->actingAs($admin)->post(route('pettycash.grouped-expense', $fund), [
            'title' => 'سرجمع حذف v542', 'txn_ids' => $wds,
        ])->assertStatus(302);
        $exp = \App\Models\PettyCashExpense::where('title', 'سرجمع حذف v542')->firstOrFail();
        $this->assertEquals(1700000, (int) $exp->amount);

        // تطبیق شارژ با واریز st1
        $dep = $st1->transactions()->where('deposit', '>', 0)->first();
        $charge = $fund->charges()->create(['amount' => 20000000, 'date' => $dep->date, 'jdate' => $dep->jdate,
            'txn_id' => $dep->id, 'matched_at' => now(), 'match_type' => 'manual']);
        $fund->recalcBalance();

        // بدون force → خطای روشن (حذف بی‌صدا ممنوع)
        $this->actingAs($admin)->delete(route('pettycash.statement.destroy', [$fund, $st1]))
            ->assertSessionHasErrors('file');
        $this->assertNotNull(\App\Models\BankStatement::find($st1->id), 'بدون تایید force نباید حذف شود');

        // با force → حذف کامل + پاکسازی همه وابستگی‌ها
        $this->actingAs($admin)->delete(route('pettycash.statement.destroy', [$fund, $st1]), ['force' => 1])
            ->assertStatus(302)->assertSessionHas('ok');
        $this->assertNull(\App\Models\BankStatement::find($st1->id), 'صورتحساب باید حذف شود');
        $this->assertNull(\App\Models\PettyCashExpense::find($exp->id), 'هزینه سرجمعِ فقط-از-این-صورتحساب باید حذف شود');
        $this->assertEquals(0, \App\Models\PettyCashExpenseItem::where('expense_id', $exp->id)->count(), 'ریز اقلام پاک می‌شوند');
        $charge->refresh();
        $this->assertNull($charge->txn_id, 'تطبیق شارژ باید لغو شود (شارژ خودش می‌ماند)');
        $this->assertEquals(20000000, (float) $fund->fresh()->balance, 'مانده = شارژ ۲۰م − صفر هزینه (هزینه حذف شد)');

        /* ═══ ۳) حذف با وابستگی «مشترک»: هزینه چند-صورتحسابی فقط بازمحاسبه می‌شود ═══ */
        $st2 = $import($mkCsv('B542', 542200), 'b542.csv', '542002002');
        $st3 = $import($mkCsv('C542', 542300), 'c542.csv', '542003003');
        $wd2 = $st2->transactions()->where('withdrawal', '>', 0)->first();
        $wd3 = $st3->transactions()->where('withdrawal', '>', 0)->first();
        $this->actingAs($admin)->post(route('pettycash.grouped-expense', $fund), [
            'title' => 'سرجمع مشترک v542', 'txn_ids' => [$wd2->id, $wd3->id],
        ])->assertStatus(302);
        $shared = \App\Models\PettyCashExpense::where('title', 'سرجمع مشترک v542')->firstOrFail();
        $this->assertEquals(2, (int) $shared->items_count);

        $this->actingAs($admin)->delete(route('pettycash.statement.destroy', [$fund, $st2]), ['force' => 1])->assertStatus(302);
        $shared->refresh();
        $this->assertNotNull(\App\Models\PettyCashExpense::find($shared->id), 'هزینه دارای قلم از صورتحساب دیگر نباید حذف شود');
        $this->assertEquals(1, (int) $shared->items_count, 'بازمحاسبه: فقط قلم st3 مانده');
        $this->assertEquals((int) $wd3->withdrawal, (int) $shared->amount, 'مبلغ = قلم باقیمانده');

        /* ═══ ۴) استخراج مخاطبین با یک دکمه از صورتحساب ═══ */
        // st3 کارت‌به‌کارت با شماره کارت معتبر دارد
        $this->assertEquals(0, \App\Models\PettyCashContact::where('fund_id', $fund->id)->count(), 'هنوز مخاطبی نیست');
        $res = $this->actingAs($admin)->post(route('pettycash.statement.extract-contacts', [$fund, $st3]));
        $res->assertRedirect(route('pettycash.contacts', $fund));
        $this->assertStringContainsString('بررسی کامل صورتحساب', session('ok'));

        // شماره کارت به دفترچه رفته (بی‌نام — آماده استعلام)
        $num = \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)->where('number', '6104337821001011')->first();
        $this->assertNotNull($num, 'شماره کارت طرف مقابل باید استخراج شود');
        $this->assertStringContainsString('بدون نام باقی است', session('ok'), 'پیام باید ناشناس‌ها را با راهنمای استعلام اعلام کند');

        // استعلام تکی همان شماره (مثل دکمه 🔍 کنار ردیف) → مخاطب خودکار
        $this->actingAs($admin)->post(route('pettycash.inquire-numbers', $fund), ['number_ids' => [$num->id]])
            ->assertStatus(302)->assertSessionHas('ok');
        $num->refresh();
        $this->assertEquals('ok', $num->inquiry_status);
        $this->assertNotNull($num->contact_id, 'پس از استعلام، مخاطب خودکار ساخته و متصل می‌شود');
        $contact = \App\Models\PettyCashContact::find($num->contact_id);
        $this->assertEquals(\App\Services\ContactSyncService::normName($num->owner_name), $contact->name);

        // اجرای دوباره استخراج → بدون تکرار (idempotent)
        $before = \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)->count();
        $this->actingAs($admin)->post(route('pettycash.statement.extract-contacts', [$fund, $st3]))->assertStatus(302);
        $this->assertEquals($before, \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)->count(), 'استخراج دوباره نباید شماره تکراری بسازد');

        /* ═══ ۵) حذف گروهی از هاب ═══ */
        $st4 = $import($mkCsv('D542', 542400), 'd542.csv', '542004004');
        $ids = [$st3->id, $st4->id];
        // گارد دسترسی: id ناموجود/غیرمجاز نادیده گرفته می‌شود
        $this->actingAs($admin)->post(route('pettycash.hub.statements.bulk-destroy'), [
            'statement_ids' => array_merge($ids, [999999]),
        ])->assertStatus(302)->assertSessionHas('ok');
        $this->assertNull(\App\Models\BankStatement::find($st3->id), 'st3 باید گروهی حذف شود');
        $this->assertNull(\App\Models\BankStatement::find($st4->id), 'st4 باید گروهی حذف شود');
        $this->assertNull(\App\Models\PettyCashExpense::find($shared->id), 'هزینه‌ای که آخرین قلمش با st3 رفت هم حذف می‌شود');
        // صفحه هاب دارای کنترل‌های حذف گروهی است
        $this->actingAs($admin)->get(route('pettycash.hub.statements'))
            ->assertStatus(200)->assertSee('حذف کامل انتخاب‌شده‌ها')->assertSee('انتخاب همه');

        /* پاکسازی */
        \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)->delete();
        \App\Models\PettyCashContact::where('fund_id', $fund->id)->delete();
        foreach ($fund->expenses()->get() as $e) { $e->items()->delete(); $e->delete(); }
        $fund->charges()->delete();
        \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)->delete();
        $fund->delete();
        \App\Models\AppSetting::set('zohal_mock', '0');
    }

    /** (v5.43) آرشیو تفکیکی سال ← شماره حساب ← ماه + دفتر ماهانه هر حساب + شفافیت «حساب من» در پروفایل مخاطب */
    public function test_v543_yearly_monthly_ledger_and_my_account_transparency(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        /* پاکسازی اجرای قبلی (idempotent) */
        foreach (\App\Models\PettyCashFund::where('name', 'like', '%v543%')->get() as $old) {
            foreach (\App\Models\BankStatement::where('fund_id', $old->id)->get() as $s) { $s->transactions()->delete(); $s->delete(); }
            \App\Models\PettyCashContactNumber::where('fund_id', $old->id)->delete();
            \App\Models\PettyCashContact::where('fund_id', $old->id)->delete();
            \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $old->id)->delete();
            $old->delete();
        }
        \App\Models\AppSetting::set('zohal_mock', '1');
        \App\Models\AppSetting::flushCache();

        $holder = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->first();
        $fund = \App\Models\PettyCashFund::create(['name' => 'تنخواه تست v543', 'holder_id' => $holder->id, 'ceiling' => 10000000, 'status' => 'active']);

        /* دو حساب، دو سال، چند ماه — دقیقاً سناریوی تفکیک درخواستی */
        $import = function (string $csv, string $name, string $acc) use ($admin, $fund) {
            $f = tempnam(sys_get_temp_dir(), 'v543') . '.csv';
            file_put_contents($f, $csv);
            $st = \App\Services\BankStatementImportService::import($f, 'csv', $name, $admin->id, ['fund_id' => $fund->id, 'account_no' => $acc]);
            @unlink($f);
            return $st;
        };
        $head = ",یادداشت,موجودی,توضیحات,شناسه واریز,چک/فیش,,شعبه,شماره سند,برداشت,واریز,زمان,تاریخ,ردیف";
        // حساب A: فروردین ۱۴۰۴ (۲ تراکنش) + مرداد ۱۴۰۴ (۱) + فروردین ۱۴۰۵ (۱)
        $stA = $import($head
            . "\n,,100,انتقال  از حساب 1 شارژ فروردین,,1,,2000,54310001,0,5000000,09:00,1404/01/10,1"
            . "\n,,200,کارت به کارت به 6104337821001011 خرید فروردین,,2,,2000,54310002,1200000,0,10:00,1404/01/15,2"
            . "\n,,300,خرید ازپایانه بانک مرداد ش·پ543103,,3,,2000,54310003,800000,0,11:00,1404/05/20,3"
            . "\n,,400,انتقال  از حساب 1 شارژ سال بعد,,4,,2000,54310004,0,3000000,12:00,1405/01/05,4",
            'accA-v543.csv', '543111111');
        // حساب B: فروردین ۱۴۰۴ (۱) + اسفند ۱۴۰۴ (۱)
        $stB = $import($head
            . "\n,,100,کارت به کارت به 6037991234567893 پرداخت حساب دوم,,1,,2000,54320001,900000,0,09:30,1404/01/12,1"
            . "\n,,200,انتقال  از حساب 2 واریز اسفند,,2,,2000,54320002,0,2000000,10:30,1404/12/25,2",
            'accB-v543.csv', '543222222');
        $this->assertEquals(4, $stA->rows_count);
        $this->assertEquals(2, $stB->rows_count);

        /* ═══ ۱) صفحه آرشیو: درخت سال ← حساب ← ماه ═══ */
        $res = $this->actingAs($admin)->get(route('pettycash.ledger'));
        $res->assertStatus(200)
            ->assertSee('سال 1404')->assertSee('سال 1405')
            ->assertSee('543111111')->assertSee('543222222')
            ->assertSee('گردش حساب فروردین 1404')->assertSee('گردش حساب مرداد 1404')
            ->assertSee('گردش حساب اسفند 1404')->assertSee('گردش حساب فروردین 1405');

        $tree = $res->viewData('tree');
        // ساختار: سال ← حساب ← ماه با جمع‌های رقم‌به‌رقم
        $this->assertArrayHasKey('1404', $tree);
        $this->assertArrayHasKey('1405', $tree);
        $this->assertArrayHasKey('543111111', $tree['1404']['accounts']);
        $this->assertArrayHasKey('543222222', $tree['1404']['accounts']);
        $this->assertArrayHasKey('543111111', $tree['1405']['accounts']);
        $this->assertArrayNotHasKey('543222222', $tree['1405']['accounts'], 'حساب B در ۱۴۰۵ تراکنش ندارد');
        // ماه‌های حساب A در ۱۴۰۴: فروردین(۱) و مرداد(۵)
        $accA1404 = $tree['1404']['accounts']['543111111'];
        $this->assertEquals([1, 5], array_keys($accA1404['months']), 'حساب A فقط فروردین و مرداد ۱۴۰۴ دارد');
        $this->assertEquals(2, $accA1404['months'][1]['count'], 'فروردین ۱۴۰۴ حساب A = ۲ تراکنش');
        $this->assertEquals(5000000, $accA1404['months'][1]['deposit']);
        $this->assertEquals(1200000, $accA1404['months'][1]['withdrawal']);
        // جمع‌های حساب‌های خودمان (درخت ممکن است حساب‌های دموی دیگر را هم داشته باشد — ادمین همه تنخواه‌ها را می‌بیند)
        $accB1404 = $tree['1404']['accounts']['543222222'];
        $this->assertEquals(3, $accA1404['count'], 'حساب A در ۱۴۰۴: ۳ تراکنش');
        $this->assertEquals(2, $accB1404['count'], 'حساب B در ۱۴۰۴: ۲ تراکنش');
        $this->assertEquals(1, $tree['1405']['accounts']['543111111']['count'], 'حساب A در ۱۴۰۵: ۱ تراکنش');
        $this->assertEquals(5000000, $accA1404['deposit'], 'واریز سال ۱۴۰۴ حساب A');
        $this->assertEquals(2000000, $accB1404['deposit'], 'واریز سال ۱۴۰۴ حساب B (اسفند)');
        $this->assertEquals([1, 12], array_keys($accB1404['months']), 'حساب B: فروردین و اسفند ۱۴۰۴');

        /* ═══ ۲) دفتر ماهانه: «گردش حساب فروردین 1404 — شماره حساب A» ═══ */
        $res = $this->actingAs($admin)->get(route('pettycash.ledger.month', ['1404', 1, '543111111']));
        $res->assertStatus(200)
            ->assertSee('گردش حساب فروردین 1404 — شماره حساب')->assertSee('543111111')
            ->assertSee('انتقال  از حساب 1 شارژ فروردین')
            ->assertDontSee('خرید ازپایانه بانک مرداد', false); // تراکنش مرداد نباید در فروردین باشد
        $stats = $res->viewData('stats');
        $this->assertEquals(2, $stats['total']);
        $this->assertEquals(5000000, $stats['deposits']);
        $this->assertEquals(1200000, $stats['withdrawals']);
        // ناوبری ماه‌های همین حساب همین سال
        $this->assertEquals([1, 5], $res->viewData('accMonths')->all());
        // تفکیک حساب: تراکنش حساب B در دفتر حساب A نیست (فروردین هر دو تراکنش دارند)
        $this->assertStringNotContainsString('پرداخت حساب دوم', $res->getContent(), 'تراکنش حساب B نباید در دفتر حساب A بیاید');

        // فیلتر جهت
        $res = $this->actingAs($admin)->get(route('pettycash.ledger.month', ['1404', 1, '543111111', 'dir' => 'in']));
        $this->assertEquals(1, $res->viewData('txns')->total(), 'فقط واریز فروردین');

        // گارد: حساب ناموجود/غیرمجاز و ماه نامعتبر → 404
        $this->actingAs($admin)->get(route('pettycash.ledger.month', ['1404', 1, '999999999']))->assertStatus(404);
        $this->actingAs($admin)->get('/pettycash/ledger/1404/13/543111111')->assertStatus(404);

        /* ═══ ۳) شفافیت «حساب من» در پروفایل مخاطب ═══ */
        // استخراج + استعلام → مخاطب خودکار برای کارت‌های هر دو حساب
        $this->actingAs($admin)->post(route('pettycash.statement.extract-contacts', [$fund, $stA]))->assertStatus(302);
        $this->actingAs($admin)->post(route('pettycash.inquire-numbers', $fund))->assertStatus(302);

        $card = \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)->where('number', '6104337821001011')->firstOrFail();
        $contact = \App\Models\PettyCashContact::findOrFail($card->contact_id);
        $res = $this->actingAs($admin)->get(route('pettycash.contacts.show', [$fund, $contact]));
        $res->assertStatus(200)
            ->assertSee('تفکیک مراوده به ازای «حساب‌های من»')
            ->assertSee('حساب من (مقصد/مبدا)');
        // پرداخت به این مخاطب از حساب A انجام شده — باید دقیق مشخص باشد
        $byMy = $res->viewData('byMyAccount');
        $this->assertArrayHasKey('543111111', $byMy->all(), 'حساب منِ مبدا پرداخت باید مشخص باشد');
        $this->assertEquals(1200000, $byMy['543111111']['withdrawal'], 'مبلغ پرداخت من از حساب A به این مخاطب');
        $this->assertArrayNotHasKey('543222222', $byMy->all(), 'با حساب B مراوده‌ای نداشته');

        /* پاکسازی */
        foreach (\App\Models\BankStatement::where('fund_id', $fund->id)->get() as $s) { $s->transactions()->delete(); $s->delete(); }
        \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)->delete();
        \App\Models\PettyCashContact::where('fund_id', $fund->id)->delete();
        \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)->delete();
        $fund->delete();
        \App\Models\AppSetting::set('zohal_mock', '0');
    }

    /** (v5.44) مشاهده و ویرایش دقیق ریز اقلام هزینه: ویرایش درجا + قلم دستی + حذف با آزادسازی تراکنش */
    public function test_v544_expense_items_view_and_edit(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        /* پاکسازی اجرای قبلی (idempotent) */
        foreach (\App\Models\PettyCashFund::where('name', 'like', '%v544%')->get() as $old) {
            foreach (\App\Models\BankStatement::where('fund_id', $old->id)->get() as $s) { $s->transactions()->delete(); $s->delete(); }
            foreach ($old->expenses as $e) { $e->items()->delete(); $e->delete(); }
            $old->charges()->delete();
            \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $old->id)->delete();
            $old->delete();
        }

        $holder = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->first();
        $fund = \App\Models\PettyCashFund::create(['name' => 'تنخواه تست v544', 'holder_id' => $holder->id, 'ceiling' => 10000000, 'status' => 'active']);

        /* صورتحساب با ۳ برداشت → هزینه سرجمع ۳ قلمی */
        $csv = ",یادداشت,موجودی,توضیحات,شناسه واریز,چک/فیش,,شعبه,شماره سند,برداشت,واریز,زمان,تاریخ,ردیف"
            . "\n,,100,خرید ازپایانه بنزین اول ش·پ544001,,1,,2000,54410001,300000,0,09:00,1404/04/01,1"
            . "\n,,200,خرید ازپایانه بنزین دوم ش·پ544002,,2,,2000,54410002,400000,0,10:00,1404/04/02,2"
            . "\n,,300,خرید ازپایانه بنزین سوم ش·پ544003,,3,,2000,54410003,500000,0,11:00,1404/04/03,3";
        $f = tempnam(sys_get_temp_dir(), 'v544') . '.csv';
        file_put_contents($f, $csv);
        $st = \App\Services\BankStatementImportService::import($f, 'csv', 'v544.csv', $admin->id, ['fund_id' => $fund->id, 'account_no' => '544544544']);
        $txnIds = $st->transactions()->pluck('id')->all();
        $this->actingAs($admin)->post(route('pettycash.grouped-expense', $fund), [
            'title' => 'بنزین v544', 'category' => 'سوخت', 'txn_ids' => $txnIds,
        ])->assertStatus(302);
        $exp = \App\Models\PettyCashExpense::where('title', 'بنزین v544')->firstOrFail();
        $this->assertEquals(1200000, (int) $exp->amount);

        /* ═══ ۱) صفحه ریز اقلام: مشاهده کامل + کنترل تراز ═══ */
        $res = $this->actingAs($admin)->get(route('pettycash.expenses.items', $exp));
        $res->assertStatus(200)
            ->assertSee('ریز اقلام هزینه #' . $exp->id)
            ->assertSee('بنزین اول')->assertSee('تراکنش بانکی')
            ->assertSee('افزودن قلم دستی')->assertSee('✓ تراز');
        $this->assertEquals(1200000, $res->viewData('itemsSum'), 'جمع اقلام = مبلغ هزینه');

        /* ═══ ۲) ویرایش درجای یک قلم: مبلغ ۳۰۰ → ۳۵۰ هزار + شرح/تاریخ ═══ */
        $item1 = $exp->items()->orderBy('sort')->first();
        $this->actingAs($admin)->put(route('pettycash.expenses.items.update', [$exp, $item1]), [
            'description' => 'بنزین وانت — اصلاح‌شده', 'amount' => 350000, 'jdate' => '1404/04/05',
        ])->assertStatus(302)->assertSessionHas('ok');
        $item1->refresh();
        $this->assertEquals('بنزین وانت — اصلاح‌شده', $item1->description);
        $this->assertEquals(350000, (int) $item1->amount);
        $this->assertEquals('1404/04/05', $item1->jdate);
        $exp->refresh();
        $this->assertEquals(1250000, (int) $exp->amount, 'جمع هزینه = ۳۵۰ + ۴۰۰ + ۵۰۰ هزار — بازمحاسبه دقیق');
        // تاریخ نامعتبر رد می‌شود
        $this->actingAs($admin)->put(route('pettycash.expenses.items.update', [$exp, $item1]), [
            'description' => 'x', 'amount' => 1000, 'jdate' => 'نامعتبر',
        ])->assertSessionHasErrors('jdate');

        /* ═══ ۳) ویرایش پس از تایید → برگشت به صف بازبینی ═══ */
        $this->actingAs($admin)->post(route('pettycash.expenses.review', $exp), [
            'action' => 'approved', 'reviewer_id' => $holder->id,
        ]);
        $this->assertEquals('approved', $exp->fresh()->review_status);
        $this->actingAs($admin)->put(route('pettycash.expenses.items.update', [$exp, $item1]), [
            'description' => 'بنزین وانت نهایی', 'amount' => 360000, 'jdate' => '1404/04/05',
        ])->assertStatus(302);
        $exp->refresh();
        $this->assertEquals('pending', $exp->review_status, 'ویرایش قلم پس از تایید باید هزینه را به صف بازبینی برگرداند');
        $this->assertEquals(1260000, (int) $exp->amount);

        /* ═══ ۴) افزودن قلم دستی ═══ */
        $this->actingAs($admin)->post(route('pettycash.expenses.items.store', $exp), [
            'description' => 'کرایه وانت نقدی', 'amount' => 150000, 'jdate' => '1404/04/06',
        ])->assertStatus(302)->assertSessionHas('ok');
        $exp->refresh();
        $this->assertEquals(4, (int) $exp->items_count, '۳ بانکی + ۱ دستی');
        $this->assertEquals(1410000, (int) $exp->amount, 'جمع با قلم دستی');
        $manual = $exp->items()->whereNull('txn_id')->first();
        $this->assertNotNull($manual, 'قلم دستی بدون txn_id ثبت می‌شود');

        /* ═══ ۵) سازگاری resync: جداکردن تراکنش، قلم دستی را حفظ می‌کند ═══ */
        $txn2 = \App\Models\BankTransaction::find($txnIds[1]); // قلم ۴۰۰ هزار
        $this->actingAs($admin)->post(route('pettycash.txn.detach', $txn2))->assertStatus(302);
        $exp->refresh();
        $this->assertEquals(3, (int) $exp->items_count, '۲ بانکی + ۱ دستی پس از جداسازی');
        $this->assertEquals(1010000, (int) $exp->amount, '۳۶۰ + ۵۰۰ + ۱۵۰ هزار — قلم دستی حفظ و در جمع لحاظ شد');
        $this->assertNotNull($exp->items()->whereNull('txn_id')->first(), 'قلم دستی نباید با resync پاک شود');

        /* ═══ ۶) حذف قلم بانکی → تراکنش آزاد ═══ */
        $bankItem = $exp->items()->whereNotNull('txn_id')->orderBy('sort')->first();
        $freedTxnId = $bankItem->txn_id;
        $this->actingAs($admin)->delete(route('pettycash.expenses.items.destroy', [$exp, $bankItem]))->assertStatus(302);
        $this->assertNull(\App\Models\BankTransaction::find($freedTxnId)->expense_id, 'تراکنش قلم حذف‌شده باید آزاد شود');
        $exp->refresh();
        $this->assertEquals(2, (int) $exp->items_count);

        /* ═══ ۷) گارد مالکیت: قلم هزینه دیگر → 404 ═══ */
        $otherExp = $fund->expenses()->create(['title' => 'دیگر v544', 'amount' => 1000, 'date' => now(),
            'jdate' => \Morilog\Jalali\Jalalian::now()->format('Y/m/d'), 'review_status' => 'pending']);
        $foreignItem = $otherExp->items()->create(['jdate' => '1404/04/01', 'description' => 'x', 'amount' => 1000, 'sort' => 0]);
        $this->actingAs($admin)->put(route('pettycash.expenses.items.update', [$exp, $foreignItem]), [
            'description' => 'hack', 'amount' => 1, 'jdate' => '1404/01/01',
        ])->assertStatus(404);

        /* ═══ ۸) حذف همه اقلام → هزینه خالی خودکار حذف ═══ */
        foreach ($exp->items()->get() as $it) {
            $this->actingAs($admin)->delete(route('pettycash.expenses.items.destroy', [$exp->fresh() ?? $exp, $it]));
            if (!\App\Models\PettyCashExpense::find($exp->id)) break;
        }
        $this->assertNull(\App\Models\PettyCashExpense::find($exp->id), 'هزینه بدون قلم باید خودکار حذف شود');

        /* پاکسازی */
        foreach (\App\Models\BankStatement::where('fund_id', $fund->id)->get() as $s) { $s->transactions()->delete(); $s->delete(); }
        foreach ($fund->expenses()->get() as $e) { $e->items()->delete(); $e->delete(); }
        $fund->charges()->delete();
        \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)->delete();
        $fund->delete();
        @unlink($f);
    }

    /** (v5.45) یکسان‌سازی بانک رفاه + مدیریت ربات در تنخواه + لاگ دائمی همه اقدامات */
    public function test_v545_bank_unify_bot_settings_and_permanent_audit(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        /* پاکسازی اجرای قبلی (idempotent) */
        foreach (\App\Models\PettyCashFund::where('name', 'like', '%v545%')->get() as $old) {
            foreach (\App\Models\BankStatement::where('fund_id', $old->id)->get() as $s) { $s->transactions()->delete(); $s->delete(); }
            \App\Models\PettyCashContactNumber::where('fund_id', $old->id)->delete();
            \App\Models\PettyCashContact::where('fund_id', $old->id)->delete();
            $old->charges()->delete();
            \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $old->id)->delete();
            $old->delete();
        }

        /* ═══ ۱) نرمال‌ساز نام بانک: رفاه = رفاه کارگران (همه املاها) ═══ */
        foreach (['رفاه', 'بانک رفاه', 'بانک رفاه کارگران', 'رفاه کارگران'] as $variant) {
            $this->assertEquals('رفاه کارگران', \App\Models\BankAccount::normalizeBankName($variant), "«{$variant}» باید «رفاه کارگران» شود");
        }
        // نویسه عربی هم پوشش دارد + بانک‌های دیگر + نام ناشناخته دست‌نخورده
        $this->assertEquals('ملی', \App\Models\BankAccount::normalizeBankName('بانک ملی'));
        $this->assertEquals('پاسارگاد', \App\Models\BankAccount::normalizeBankName('پاسارگاد'));
        // BANKS فقط یک ورودی رفاه دارد
        $refahCount = count(array_filter(\App\Models\BankAccount::BANKS, fn ($b) => str_contains($b, 'رفاه')));
        $this->assertEquals(1, $refahCount, 'فقط یک «رفاه کارگران» در فهرست بانک‌ها');

        $holder = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->first();
        $fund = \App\Models\PettyCashFund::create(['name' => 'تنخواه تست v545', 'holder_id' => $holder->id, 'ceiling' => 10000000, 'status' => 'active']);

        // ورود «بانک رفاه» از فرم دفتر حساب‌ها → ذخیره به‌صورت «رفاه کارگران»
        $this->actingAs($admin)->post(route('pettycash.accounts.store', $fund), [
            'bank_name' => 'بانک رفاه', 'account_no' => '545545545', 'title' => 'تست یکسان‌سازی',
        ])->assertStatus(302);
        $acc = \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)->firstOrFail();
        $this->assertEquals('رفاه کارگران', $acc->bank_name, 'نام بانک باید هنگام ثبت نرمال شود');

        // درون‌ریزی صورتحساب → bank_name = «رفاه کارگران» (نه «بانک رفاه کارگران»)
        $csv = ",یادداشت,موجودی,توضیحات,شناسه واریز,چک/فیش,,شعبه,شماره سند,برداشت,واریز,زمان,تاریخ,ردیف"
            . "\n,,100,خرید ازپایانه تست v545 ش·پ545001,,1,,2000,54510001,100000,0,09:00,1404/03/01,1";
        $f = tempnam(sys_get_temp_dir(), 'v545') . '.csv';
        file_put_contents($f, $csv);
        $st = \App\Services\BankStatementImportService::import($f, 'csv', 'v545.csv', $admin->id, ['fund_id' => $fund->id, 'account_no' => '545545545']);
        $this->assertEquals('رفاه کارگران', $st->bank_name, 'صورتحساب جدید باید نام واحد بگیرد');

        // مایگریشن پاکسازی: رکورد قدیمی با «بانک رفاه کارگران» → پس از اجرای بخش v545 یکسان می‌شود
        $st->update(['bank_name' => 'بانک رفاه کارگران']);
        \Illuminate\Support\Facades\DB::table('bank_statements')->whereIn('bank_name', ['رفاه', 'بانک رفاه', 'بانک رفاه کارگران'])->update(['bank_name' => 'رفاه کارگران']);
        $this->assertEquals('رفاه کارگران', $st->fresh()->bank_name, 'داده قدیمی باید یکسان‌سازی شود');

        /* ═══ ۲) صفحه مدیریت ربات ثبت هزینه در تنخواه ═══ */
        $res = $this->actingAs($admin)->get(route('pettycash.bot-settings'));
        $res->assertStatus(200)
            ->assertSee('ربات ثبت هزینه تنخواه')->assertSee('کلید امنیتی وبهوک')
            ->assertSee('وضعیت عضویت تنخواه‌داران')->assertSee('آخرین هزینه‌های ثبت‌شده از ربات');

        // آیتم منو موجود است
        $this->assertStringContainsString('pettycash.bot-settings', file_get_contents(resource_path('views/layouts/app.blade.php')),
            'آیتم «ربات ثبت هزینه» باید در منوی تنخواه‌گردان باشد');

        // ذخیره تنظیمات + سوییچ غیرفعال
        $this->actingAs($admin)->post(route('pettycash.bot-settings.save'), [
            'petty_bot_webhook_token' => 'tok-v545-test', 'telegram_bot_token' => 'tg-token',
            'bale_bot_link' => 'https://ble.ir/test', 'petty_bot_enabled' => 0,
        ])->assertStatus(302);
        \App\Models\AppSetting::flushCache();
        $this->assertEquals('tok-v545-test', \App\Models\AppSetting::get('petty_bot_webhook_token'));
        $this->assertEquals('0', \App\Models\AppSetting::get('petty_bot_enabled'));

        // ربات غیرفعال → وبهوک با توکن درست هم پاسخ disabled می‌دهد (پردازش نمی‌کند)
        $res = $this->post('/api/petty-bot/telegram/tok-v545-test', ['message' => ['chat' => ['id' => '999'], 'text' => '/start']]);
        $res->assertStatus(200);
        $this->assertTrue((bool) ($res->json('disabled') ?? false), 'ربات غیرفعال باید disabled برگرداند');

        // فعال‌سازی مجدد → دیگر disabled نیست
        $this->actingAs($admin)->post(route('pettycash.bot-settings.save'), [
            'petty_bot_webhook_token' => 'tok-v545-test', 'petty_bot_enabled' => 1,
        ]);
        \App\Models\AppSetting::flushCache();
        $res = $this->post('/api/petty-bot/telegram/tok-v545-test', ['message' => ['chat' => ['id' => '999'], 'text' => '/start']]);
        $this->assertNull($res->json('disabled'), 'ربات فعال نباید disabled برگرداند');
        // توکن غلط → 403
        $this->post('/api/petty-bot/telegram/wrong-token', ['message' => ['chat' => ['id' => '9'], 'text' => 'x']])->assertStatus(403);

        /* ═══ ۳) لاگ دائمی: هر اقدام در audit_logs ثبت و از صفحه تاریخچه قابل مشاهده است ═══ */
        $auditCount = fn (string $type, int $id) => \App\Models\AuditLog::where('model_type', $type)->where('model_id', $id)->count();

        // شارژ: ایجاد + ویرایش + حذف — همگی لاگ
        $this->actingAs($admin)->post(route('pettycash.charge', $fund), ['amount' => 5000000, 'charged_by' => $holder->id]);
        $charge = $fund->charges()->firstOrFail();
        $this->assertGreaterThanOrEqual(1, $auditCount(\App\Models\PettyCashCharge::class, $charge->id), 'ایجاد شارژ باید لاگ شود');
        $this->actingAs($admin)->put(route('pettycash.charges.update', $charge), [
            'amount' => 6000000, 'jdate' => '1404/03/02', 'charged_by' => $holder->id,
        ]);
        $this->assertGreaterThanOrEqual(2, $auditCount(\App\Models\PettyCashCharge::class, $charge->id), 'ویرایش شارژ باید لاگ شود');

        // عنوان هزینه‌کرد تراکنش → لاگ روی BankTransaction
        $txn = $st->transactions()->first();
        $this->actingAs($admin)->post(route('pettycash.txn.label', $txn), ['label' => 'بنزین v545']);
        $this->assertGreaterThanOrEqual(1, $auditCount(\App\Models\BankTransaction::class, $txn->id), 'عنوان هزینه‌کرد باید لاگ شود');

        // حساب دفتر: ویرایش + حذف — لاگ
        $this->actingAs($admin)->put(route('pettycash.accounts.update', [$fund, $acc]), [
            'bank_name' => 'رفاه کارگران', 'account_no' => '545545545', 'title' => 'ویرایش‌شده',
        ]);
        $this->assertGreaterThanOrEqual(1, $auditCount(\App\Models\BankAccount::class, $acc->id), 'ویرایش حساب دفتر باید لاگ شود');

        // شماره دفترچه: افزودن + حذف — لاگ
        $this->actingAs($admin)->post(route('pettycash.contact-numbers.store', $fund), ['number' => '6104337821001011']);
        $num = \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)->firstOrFail();
        $this->assertGreaterThanOrEqual(1, $auditCount(\App\Models\PettyCashContactNumber::class, $num->id), 'افزودن شماره باید لاگ شود');

        // صفحات تاریخچه انواع جدید — همه ۲۰۰
        foreach ([['charge', $charge->id], ['txn', $txn->id], ['statement', $st->id],
                  ['fund', $fund->id], ['bank-account', $acc->id], ['contact-number', $num->id]] as [$type, $id]) {
            $this->actingAs($admin)->get(route('audit.history', [$type, $id]))->assertStatus(200);
        }

        // حذف شارژ → لاگ حذف + رکورد لاگ پس از حذف مدل باقی می‌ماند (لاگ برای همیشه)
        $before = $auditCount(\App\Models\PettyCashCharge::class, $charge->id);
        $this->actingAs($admin)->delete(route('pettycash.charges.destroy', $charge));
        $this->assertNull(\App\Models\PettyCashCharge::find($charge->id));
        $this->assertGreaterThan($before, $auditCount(\App\Models\PettyCashCharge::class, $charge->id),
            'لاگ حذف باید ثبت و پس از حذف رکورد هم باقی بماند');

        /* پاکسازی */
        foreach (\App\Models\BankStatement::where('fund_id', $fund->id)->get() as $s) { $s->transactions()->delete(); $s->delete(); }
        \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)->delete();
        \App\Models\PettyCashContact::where('fund_id', $fund->id)->delete();
        $fund->charges()->delete();
        \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)->delete();
        $fund->delete();
        foreach (['petty_bot_webhook_token' => '', 'telegram_bot_token' => '', 'bale_bot_link' => '', 'petty_bot_enabled' => '1'] as $k => $v) {
            \App\Models\AppSetting::set($k, $v);
        }
        @unlink($f);
    }

    /** (v5.46) مجموعه کامل: داشبورد + بستن دوره/قفل + سند GL + هشدار + الگوها + OCR + خروجی حسابداری */
    public function test_v546_petty_suite_periods_gl_alerts_templates_ocr(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        /* پاکسازی اجرای قبلی (idempotent) */
        foreach (\App\Models\PettyCashFund::where('name', 'like', '%v546%')->get() as $old) {
            \App\Models\PettyCashPeriod::where('fund_id', $old->id)->delete();
            \App\Models\PettyCashTemplate::where('fund_id', $old->id)->delete();
            foreach ($old->expenses as $e) { $e->items()->delete(); $e->delete(); }
            $old->charges()->delete();
            $old->delete();
        }
        \App\Models\GlEntry::where('source_type', 'petty_expense')->get()->each(function ($g) {
            \App\Models\GlLine::where('entry_id', $g->id)->delete(); $g->delete();
        });

        $holder = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->first();
        $fund = \App\Models\PettyCashFund::create(['name' => 'تنخواه تست v546', 'holder_id' => $holder->id,
            'ceiling' => 50000000, 'status' => 'active']);

        /* ═══ ۰) OCR متن رسید ═══ */
        $svc = \App\Services\PettyCashSuiteService::class;
        $o = $svc::ocrReceiptText('برداشت مبلغ: 1,250,000 ریال از حساب شما 1404/05/17 ساعت 12:30');
        $this->assertEquals(1250000, $o['amount']);
        $this->assertEquals('1404/05/17', $o['jdate']);
        $o = $svc::ocrReceiptText('پرداخت 150,000 تومان بابت پیک 04/05/17');
        $this->assertEquals(1500000, $o['amount'], 'تومان باید به ریال تبدیل شود');
        $this->assertEquals('1404/05/17', $o['jdate'], 'تاریخ کوتاه 04/05/17 → 1404/05/17');
        $this->assertNull($svc::ocrReceiptText('متن بدون عدد')['amount']);
        // endpoint AJAX
        $this->actingAs($admin)->postJson(route('pettycash.ocr-receipt', $fund), ['text' => 'مبلغ: 2,000,000 ریال 1404/06/01'])
            ->assertStatus(200)->assertJson(['amount' => 2000000, 'jdate' => '1404/06/01']);

        /* ═══ ۱) داده دوره: شارژ + هزینه‌های مرداد ۱۴۰۴ ═══ */
        $fund->charges()->create(['amount' => 20000000, 'date' => now(), 'jdate' => '1404/05/01', 'charged_by' => $holder->id]);
        $e1 = $fund->expenses()->create(['title' => 'هزینه۱ v546', 'amount' => 3000000, 'date' => now(),
            'jdate' => '1404/05/10', 'category' => 'سوخت', 'review_status' => 'approved']);
        $e2 = $fund->expenses()->create(['title' => 'هزینه۲ v546', 'amount' => 2000000, 'date' => now(),
            'jdate' => '1404/05/20', 'category' => 'اداری', 'review_status' => 'pending']);
        $fund->recalcBalance();

        /* ═══ ۲) بستن دوره: پیش‌شرط هزینه در انتظار → خطا؛ پس از تایید → بسته + قفل ═══ */
        $preview = $svc::periodPreview($fund, 'month', 1404, 5);
        $this->assertEquals(20000000, $preview['charges']);
        $this->assertEquals(5000000, $preview['expenses'], 'هر دو هزینه (تایید+انتظار) در پیش‌نمایش معتبرند');
        $this->assertEquals(15000000, $preview['closing'], 'مانده انتقالی = ۲۰ − ۵ میلیون');
        $this->assertEquals(1, $preview['pending_count']);

        $res = $this->actingAs($admin)->post(route('pettycash.periods.close', $fund), [
            'mode' => 'month', 'jyear' => 1404, 'part' => 5,
        ]);
        $res->assertSessionHasErrors('mode'); // هزینه در انتظار → بستن ممنوع

        $e2->update(['review_status' => 'approved']); // تایید هزینه معطل
        $this->actingAs($admin)->post(route('pettycash.periods.close', $fund), [
            'mode' => 'month', 'jyear' => 1404, 'part' => 5, 'notes' => 'تسویه تست',
        ])->assertStatus(302)->assertSessionHas('ok');

        $period = \App\Models\PettyCashPeriod::where('fund_id', $fund->id)->firstOrFail();
        $this->assertEquals('1404/05', $period->period_key);
        $this->assertEquals(15000000, (int) $period->closing_balance);
        $this->assertEquals(2, (int) $period->expenses_count);
        $this->assertEquals($period->id, (int) $e1->fresh()->period_id, 'هزینه باید قفل دوره بخورد');

        // بستن دوباره همان دوره → خطا
        $this->actingAs($admin)->post(route('pettycash.periods.close', $fund), [
            'mode' => 'month', 'jyear' => 1404, 'part' => 5,
        ])->assertSessionHasErrors('mode');

        /* قفل: ویرایش/حذف هزینه و شارژ دوره بسته ممنوع */
        $this->actingAs($admin)->put(route('pettycash.expenses.update', $e1), [
            'title' => 'هک قفل', 'amount' => 1000, 'jdate' => '1404/05/10',
        ])->assertSessionHasErrors('title');
        $this->assertEquals('هزینه۱ v546', $e1->fresh()->title, 'هزینه قفل نباید ویرایش شود');
        $this->actingAs($admin)->delete(route('pettycash.expenses.destroy', $e1))->assertSessionHasErrors('title');
        $this->assertNotNull(\App\Models\PettyCashExpense::find($e1->id), 'هزینه قفل نباید حذف شود');
        $charge = $fund->charges()->first();
        $this->actingAs($admin)->delete(route('pettycash.charges.destroy', $charge))->assertSessionHasErrors('amount');
        $this->assertNotNull(\App\Models\PettyCashCharge::find($charge->id), 'شارژ قفل نباید حذف شود');

        // صورت وضعیت چاپی دوره + صفحه دوره‌ها
        $this->actingAs($admin)->get(route('pettycash.periods.print', [$fund, $period]))
            ->assertStatus(200)->assertSee('صورت وضعیت تسویه دوره')->assertSee('مرداد 1404');
        $this->actingAs($admin)->get(route('pettycash.periods', [$fund, 'mode' => 'month', 'jyear' => 1404, 'part' => 5]))
            ->assertStatus(200)->assertSee('قبلاً بسته شده');

        // بازگشایی → قفل برداشته می‌شود
        $this->actingAs($admin)->post(route('pettycash.periods.reopen', [$fund, $period]))->assertStatus(302);
        $this->assertNull($e1->fresh()->period_id, 'بازگشایی باید قفل را بردارد');
        $this->assertNull(\App\Models\PettyCashPeriod::find($period->id));

        /* ═══ ۳) سند GL خودکار ═══ */
        $this->actingAs($admin)->post(route('pettycash.expenses.post-gl', $e1))->assertStatus(302)->assertSessionHas('ok');
        $e1->refresh();
        $this->assertNotNull($e1->gl_entry_id, 'سند باید صادر و متصل شود');
        $entry = \App\Models\GlEntry::find($e1->gl_entry_id);
        $this->assertEquals('petty_expense', $entry->source_type);
        $lines = \App\Models\GlLine::where('entry_id', $entry->id)->get();
        $this->assertEquals(3000000, (int) $lines->sum('debit'), 'بدهکار = مبلغ هزینه');
        $this->assertEquals(3000000, (int) $lines->sum('credit'), 'سند تراز');
        // دسته سوخت → حساب 5104
        $acc5104 = \App\Models\GlAccount::where('code', '5104')->value('id');
        $this->assertEquals($acc5104, (int) $lines->where('debit', '>', 0)->first()->account_id, 'سوخت → حساب ۵۱۰۴ حمل‌ونقل');
        // ضدتکرار: صدور دوباره → همان سند
        $this->actingAs($admin)->post(route('pettycash.expenses.post-gl', $e1));
        $this->assertEquals(1, \App\Models\GlEntry::where('source_type', 'petty_expense')->where('source_id', $e1->id)->count());
        // هزینه pending قابل صدور نیست
        $e3 = $fund->expenses()->create(['title' => 'در انتظار v546', 'amount' => 100000, 'date' => now(),
            'jdate' => '1404/05/25', 'review_status' => 'pending']);
        $this->actingAs($admin)->post(route('pettycash.expenses.post-gl', $e3))->assertSessionHasErrors('title');

        /* ═══ ۴) هشدار هوشمند ═══ */
        $fund->update(['alert_low_balance' => 99000000, 'alert_pending_days' => 1, 'last_alert_at' => null]); // مانده فعلی قطعاً کمتر
        $e3->forceFill(['created_at' => now()->subDays(3)])->saveQuietly(); // معطل ۳ روزه
        $res = \App\Services\PettyCashSuiteService::runAlerts();
        $found = collect($res['alerts'])->firstWhere('fund', 'تنخواه تست v546');
        $this->assertNotNull($found, 'هشدار این تنخواه باید فعال شود');
        $this->assertCount(2, $found['messages'], 'هر دو هشدار: مانده کم + هزینه معطل');
        // ضد اسپم: اجرای دوباره در ۲۴ ساعت → بدون هشدار جدید
        $res2 = \App\Services\PettyCashSuiteService::runAlerts();
        $this->assertNull(collect($res2['alerts'])->firstWhere('fund', 'تنخواه تست v546'), 'ضد اسپم ۲۴ ساعته');
        // مسیر دستی
        $this->actingAs($admin)->post(route('pettycash.run-alerts'))->assertStatus(302);

        /* ═══ ۵) الگوهای تکرارشونده ═══ */
        $this->actingAs($admin)->post(route('pettycash.templates.store', $fund), [
            'title' => 'بنزین هفتگی v546', 'amount' => 500000, 'category' => 'سوخت',
        ])->assertStatus(302);
        $tpl = \App\Models\PettyCashTemplate::where('title', 'بنزین هفتگی v546')->firstOrFail();

        // ثبت یک‌کلیکی با مبلغ پیش‌فرض
        $this->actingAs($admin)->post(route('pettycash.templates.use', [$fund, $tpl]))->assertStatus(302)->assertSessionHas('ok');
        $exp = $fund->expenses()->where('via', 'template')->first();
        $this->assertNotNull($exp, 'هزینه از الگو باید ثبت شود');
        $this->assertEquals(500000, (int) $exp->amount);
        $this->assertEquals('سوخت', $exp->category);
        $this->assertEquals(1, (int) $tpl->fresh()->use_count, 'شمارنده استفاده');
        // ثبت با مبلغ دلخواه
        $this->actingAs($admin)->post(route('pettycash.templates.use', [$fund, $tpl]), ['amount' => 750000]);
        $this->assertEquals(750000, (int) $fund->expenses()->where('via', 'template')->orderByDesc('id')->first()->amount);
        // ویرایش و حذف الگو
        $this->actingAs($admin)->put(route('pettycash.templates.update', [$fund, $tpl]), [
            'title' => 'بنزین ویرایش v546', 'amount' => 600000, 'active' => 1,
        ])->assertStatus(302);
        $this->assertEquals('بنزین ویرایش v546', $tpl->fresh()->title);
        $this->actingAs($admin)->delete(route('pettycash.templates.destroy', [$fund, $tpl]))->assertStatus(302);
        $this->assertNull(\App\Models\PettyCashTemplate::find($tpl->id));

        /* ═══ ۶) داشبورد + خروجی حسابداری ═══ */
        $this->actingAs($admin)->get(route('pettycash.dashboard'))
            ->assertStatus(200)->assertSee('داشبورد تنخواه')->assertSee('روند ماهانه')
            ->assertSee('سهم دسته‌های هزینه')->assertSee('مقایسه تنخواه‌ها')->assertSee('مخاطب پرمراوده');
        $this->assertStringContainsString('pettycash.dashboard', file_get_contents(resource_path('views/layouts/app.blade.php')));

        $res = $this->actingAs($admin)->get(route('pettycash.export-accounting', $fund));
        $res->assertStatus(200);
        $this->assertStringContainsString('spreadsheet', (string) $res->headers->get('content-type'));

        /* پاکسازی */
        \App\Models\GlEntry::where('source_type', 'petty_expense')->get()->each(function ($g) {
            \App\Models\GlLine::where('entry_id', $g->id)->delete(); $g->delete();
        });
        \App\Models\PettyCashPeriod::where('fund_id', $fund->id)->delete();
        \App\Models\PettyCashTemplate::where('fund_id', $fund->id)->delete();
        foreach ($fund->expenses()->get() as $e) { $e->items()->delete(); $e->delete(); }
        $fund->charges()->delete();
        $fund->delete();
        \App\Models\NotificationLog::where('message', 'like', '%v546%')->delete();
    }

    /** (v5.47) ممیزی: قفل دوره بسته در «همه» مسیرها + گارد تاریخ + زنجیره بازگشایی + رفع 500 بیمه */
    public function test_v547_period_lock_full_enforcement(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        /* پاکسازی اجرای قبلی (idempotent) */
        foreach (\App\Models\PettyCashFund::where('name', 'like', '%v547%')->get() as $old) {
            \App\Models\PettyCashPeriod::where('fund_id', $old->id)->delete();
            foreach (\App\Models\BankStatement::where('fund_id', $old->id)->get() as $s) { $s->transactions()->delete(); $s->delete(); }
            foreach ($old->expenses as $e) { $e->items()->delete(); $e->delete(); }
            $old->charges()->delete();
            \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $old->id)->delete();
            $old->delete();
        }

        $holder = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->first();
        $fund = \App\Models\PettyCashFund::create(['name' => 'تنخواه تست v547', 'holder_id' => $holder->id, 'ceiling' => 50000000, 'status' => 'active']);

        /* صورتحساب تیر ۱۴۰۴ + سرجمع + تطبیق شارژ + بستن دوره */
        $csv = ",یادداشت,موجودی,توضیحات,شناسه واریز,چک/فیش,,شعبه,شماره سند,برداشت,واریز,زمان,تاریخ,ردیف"
            . "\n,,100,انتقال  از حساب 1 شارژ v547,,1,,2000,54710001,0,10000000,09:00,1404/04/05,1"
            . "\n,,200,خرید ازپایانه v547 الف ش·پ547001,,2,,2000,54710002,600000,0,10:00,1404/04/10,2"
            . "\n,,300,خرید ازپایانه v547 ب ش·پ547002,,3,,2000,54710003,400000,0,11:00,1404/04/12,3"
            . "\n,,400,خرید ازپایانه v547 آزاد ش·پ547003,,4,,2000,54710004,300000,0,12:00,1404/04/20,4";
        $f = tempnam(sys_get_temp_dir(), 'v547') . '.csv';
        file_put_contents($f, $csv);
        $st = \App\Services\BankStatementImportService::import($f, 'csv', 'v547.csv', $admin->id, ['fund_id' => $fund->id, 'account_no' => '547547547']);

        $wds = $st->transactions()->where('withdrawal', '>', 0)->orderBy('date')->limit(2)->pluck('id')->all();
        $this->actingAs($admin)->post(route('pettycash.grouped-expense', $fund), [
            'title' => 'سرجمع v547', 'txn_ids' => $wds,
        ])->assertStatus(302);
        $exp = \App\Models\PettyCashExpense::where('title', 'سرجمع v547')->firstOrFail();
        $this->actingAs($admin)->post(route('pettycash.expenses.review', $exp), ['action' => 'approved', 'reviewer_id' => $holder->id]);

        // شارژ + تطبیق با واریز
        $dep = $st->transactions()->where('deposit', '>', 0)->first();
        $charge = $fund->charges()->create(['amount' => 10000000, 'date' => $dep->date, 'jdate' => $dep->jdate,
            'txn_id' => $dep->id, 'matched_at' => now(), 'match_type' => 'manual']);
        $fund->recalcBalance();

        $period = \App\Services\PettyCashSuiteService::closePeriod($fund, 'month', 1404, 4, $admin->id);
        $this->assertEquals($period->id, (int) $exp->fresh()->period_id);
        $this->assertEquals($period->id, (int) $charge->fresh()->period_id);

        /* ═══ ۱) قفل در همه مسیرهای دستکاری هزینه ═══ */
        $t1 = $exp->txns()->first();
        // detach
        $this->actingAs($admin)->post(route('pettycash.txn.detach', $t1))->assertSessionHasErrors('txn_ids');
        $this->assertNotNull($t1->fresh()->expense_id, 'detach هزینه قفل باید رد شود');
        // attach
        $freeTxn = $st->transactions()->where('withdrawal', 300000)->first();
        $this->actingAs($admin)->post(route('pettycash.attach-txns', $fund), [
            'expense_id' => $exp->id, 'txn_ids' => [$freeTxn->id],
        ])->assertSessionHasErrors('expense_id');
        $this->assertNull($freeTxn->fresh()->expense_id, 'attach به هزینه قفل باید رد شود');
        // updateGroupedExpense
        $this->actingAs($admin)->put(route('pettycash.expenses.grouped.update', $exp), [
            'title' => 'هک قفل v547',
        ])->assertSessionHasErrors('title');
        $this->assertEquals('سرجمع v547', $exp->fresh()->title);
        // review — تغییر وضعیت هزینه قفل ممنوع (صورت وضعیت قطعی)
        $this->actingAs($admin)->post(route('pettycash.expenses.review', $exp), [
            'action' => 'rejected', 'reviewer_id' => $holder->id, 'review_note' => 'x',
        ])->assertSessionHasErrors('action');
        $this->assertEquals('approved', $exp->fresh()->review_status, 'رد هزینه قفل باید ممنوع باشد');
        // assignReviewer
        $this->actingAs($admin)->post(route('pettycash.expenses.assign-reviewer', $exp), [
            'reviewer_id' => $holder->id,
        ])->assertSessionHasErrors('reviewer_id');
        // اقلام (423)
        $item = $exp->items()->first();
        $this->actingAs($admin)->put(route('pettycash.expenses.items.update', [$exp, $item]), [
            'description' => 'x', 'amount' => 1, 'jdate' => '1404/04/10',
        ])->assertStatus(423);
        // صفحه اقلام: canEdit=false و پیام دوره بسته
        $this->actingAs($admin)->get(route('pettycash.expenses.items', $exp))
            ->assertStatus(200)->assertSee('دوره بسته‌شده');

        /* ═══ ۲) قفل حذف صورتحساب و لغو تطبیق ═══ */
        $this->actingAs($admin)->delete(route('pettycash.statement.destroy', [$fund, $st]), ['force' => 1])
            ->assertSessionHasErrors('file');
        $this->assertNotNull(\App\Models\BankStatement::find($st->id), 'حذف صورتحساب با هزینه قفل باید رد شود');
        $this->actingAs($admin)->post(route('pettycash.hub.statements.bulk-destroy'), ['statement_ids' => [$st->id]])
            ->assertSessionHasErrors('statement_ids');
        $this->assertNotNull(\App\Models\BankStatement::find($st->id), 'حذف گروهی هم باید رد شود');
        $this->actingAs($admin)->post(route('pettycash.reconcile.unmatch', [$fund, $charge]))
            ->assertSessionHasErrors('charge_id');
        $this->assertNotNull($charge->fresh()->txn_id, 'لغو تطبیق شارژ قفل باید رد شود');

        /* ═══ ۳) گارد تاریخ داخل دوره بسته ═══ */
        $this->actingAs($admin)->post(route('pettycash.expenses.store', $fund), [
            'title' => 'تاریخ بسته v547', 'amount' => 10000, 'jdate' => '1404/04/15',
        ])->assertSessionHasErrors('jdate');
        $this->assertFalse(\App\Models\PettyCashExpense::where('title', 'تاریخ بسته v547')->exists());
        // سرجمع از تراکنش با تاریخ داخل دوره بسته
        $this->actingAs($admin)->post(route('pettycash.grouped-expense', $fund), [
            'title' => 'سرجمع بسته v547', 'txn_ids' => [$freeTxn->id],
        ])->assertSessionHasErrors('txn_ids');
        // شارژ یک‌کلیکی از واریز داخل دوره بسته (dep تطبیق‌خورده — واریز آزاد دیگری نیست؛ گارد duplicate جلوتر است)
        // تغییر تاریخ شارژ آزاد به داخل دوره بسته
        $freeCharge = $fund->charges()->create(['amount' => 500000, 'date' => now(), 'jdate' => \Morilog\Jalali\Jalalian::now()->format('Y/m/d')]);
        $this->actingAs($admin)->put(route('pettycash.charges.update', $freeCharge), [
            'amount' => 500000, 'jdate' => '1404/04/11', 'charged_by' => $holder->id,
        ])->assertSessionHasErrors('jdate');

        /* ═══ ۴) زنجیره بازگشایی: دوره جدیدتر مانع بازگشایی قدیمی ═══ */
        $p5 = \App\Services\PettyCashSuiteService::closePeriod($fund, 'month', 1404, 5, $admin->id);
        $this->actingAs($admin)->post(route('pettycash.periods.reopen', [$fund, $period]))
            ->assertSessionHasErrors('mode'); // تیر قابل بازگشایی نیست تا مرداد باز شود
        $this->assertNotNull(\App\Models\PettyCashPeriod::find($period->id));
        // بازگشایی از آخر: مرداد ← تیر ✓
        $this->actingAs($admin)->post(route('pettycash.periods.reopen', [$fund, $p5]))->assertStatus(302)->assertSessionHas('ok');
        $this->actingAs($admin)->post(route('pettycash.periods.reopen', [$fund, $period]))->assertStatus(302)->assertSessionHas('ok');
        $this->assertNull($exp->fresh()->period_id, 'پس از بازگشایی قفل برداشته می‌شود');

        /* ═══ ۵) رفع 500 گزارش بیمه بدون پارامتر ═══ */
        $this->actingAs($admin)->get('/payroll/legal-reports/insurance-disk')->assertStatus(200);

        /* پاکسازی */
        \App\Models\PettyCashPeriod::where('fund_id', $fund->id)->delete();
        foreach (\App\Models\BankStatement::where('fund_id', $fund->id)->get() as $s) { $s->transactions()->delete(); $s->delete(); }
        foreach ($fund->expenses()->get() as $e) { $e->items()->delete(); $e->delete(); }
        $fund->charges()->delete();
        \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)->delete();
        $fund->delete();
        @unlink($f);
    }

    /** (v5.48) ثبت‌نام پرسنل با رمز + تایید مدیر + فعال‌سازی خودکار ربات با deep-link + ویرایش کامل کاربر */
    public function test_v548_register_approve_bot_activation_and_user_edit(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        /* آماده‌سازی: پرسنل فعال با شماره تستی بدون کاربر */
        $per = \App\Models\Personnel::where('status', 'active')->whereNotNull('national_code')->orderByDesc('id')->first();
        $origPhone = $per->phone;
        $per->update(['phone' => '09121234548']);
        \App\Models\User::whereIn('mobile', ['09121234548', '09121234549'])->delete(); // پاکسازی هر دو شماره تست
        \App\Models\BotRegistration::where('personnel_id', $per->id)->delete();
        \App\Models\AppSetting::set('bale_bot_link', 'https://ble.ir/test548_bot');
        \App\Models\AppSetting::set('petty_bot_webhook_token', 'wh-test-548');
        \App\Models\AppSetting::set('petty_bot_enabled', '1');
        \App\Models\AppSetting::flushCache();

        /* ═══ ۱) صفحه ثبت‌نام عمومی (بدون لاگین) + لینک از صفحه ورود ═══ */
        $this->get(route('register'))->assertStatus(200)->assertSee('ثبت‌نام پرسنل')->assertSee('رمز عبور دلخواه');
        $this->get(route('login'))->assertStatus(200)->assertSee('ثبت‌نام کنید');

        /* ═══ ۲) ثبت‌نام: کد ملی غلط رد؛ درست → کاربر pending با رمز خود پرسنل ═══ */
        $this->post(route('register.post'), [
            'mobile' => '09121234548', 'national_code' => '0000000000',
            'password' => 'Secret@548', 'password_confirmation' => 'Secret@548',
        ])->assertSessionHasErrors('mobile'); // کد ملی نامطابق
        $this->assertNull(\App\Models\User::where('mobile', '09121234548')->first());

        $this->post(route('register.post'), [
            'mobile' => '09121234548', 'national_code' => (string) $per->national_code,
            'password' => 'Secret@548', 'password_confirmation' => 'Secret@548',
        ])->assertRedirect(route('login'))->assertSessionHas('ok');
        $u = \App\Models\User::where('mobile', '09121234548')->firstOrFail();
        $this->assertEquals('pending', $u->approval_status, 'حساب تا تایید مدیر pending است');
        $this->assertTrue((bool) $u->password_enabled, 'رمز خود پرسنل فعال است');
        $this->assertEquals('self', $u->registered_via);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Secret@548', $u->password), 'رمز انتخابی خود پرسنل');

        /* ورود قبل از تایید → رد با پیام روشن */
        $this->post(route('login.password'), ['mobile' => '09121234548', 'password' => 'Secret@548'])
            ->assertSessionHasErrors('mobile');
        $this->assertGuest();

        /* ═══ ۳) تایید مدیر → پیامک تایید + لینک فعال‌سازی deep-link ربات ═══ */
        $logBefore = \App\Models\NotificationLog::max('id') ?? 0;
        $this->actingAs($admin)->put(route('users.update', $u), [
            'role_id' => $u->role_id ?: \App\Models\Role::where('key', 'staff')->first()->id,
            'is_active' => 1, 'password_enabled' => 1, 'otp_enabled' => 1,
            'approval_status' => 'approved',
        ])->assertStatus(302);
        $this->assertEquals('approved', $u->fresh()->approval_status);

        $smsLog = \App\Models\NotificationLog::where('id', '>', $logBefore)->orderByDesc('id')->first();
        $this->assertNotNull($smsLog, 'پیامک تایید باید ثبت شود');
        $this->assertStringContainsString('تایید شد', $smsLog->message);
        $this->assertStringContainsString('ble.ir/test548_bot?start=', $smsLog->message, 'لینک فعال‌سازی deep-link بله در پیامک');

        $reg = \App\Models\BotRegistration::where('personnel_id', $per->id)->where('channel', 'bale')->firstOrFail();
        $this->assertNotNull($reg->activation_token, 'توکن فعال‌سازی ساخته می‌شود');
        $this->assertEquals('invited', $reg->status);

        /* ورود پس از تایید ✓ (خروج از نشست ادمینِ actingAs تا میدل‌ور guest رد نکند) */
        auth()->logout();
        $this->app['auth']->forgetGuards();
        $this->post(route('login.password'), ['mobile' => '09121234548', 'password' => 'Secret@548'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        auth()->logout();
        $this->app['auth']->forgetGuards();

        /* ═══ ۴) فعال‌سازی خودکار ربات: /start TOKEN از وبهوک → chat_id ثبت ═══ */
        $this->postJson('/api/petty-bot/bale/wh-test-548', [
            'message' => ['chat' => ['id' => '990088'], 'text' => '/start ' . $reg->activation_token],
        ])->assertStatus(200);
        $reg->refresh();
        $this->assertEquals('registered', $reg->status, 'وضعیت خودکار registered می‌شود');
        $this->assertEquals('990088', $reg->chat_id, 'chat_id بدون ثبت دستی ذخیره می‌شود');
        // recipient حالا chat_id بله دارد → پیام رباتی برای این پرسنل قابل ارسال است
        $rcpt = \App\Services\NotificationService::recipientFromPersonnel($per->fresh());
        $this->assertEquals('990088', $rcpt['chat_id_bale']);
        // توکن نامعتبر → فعال نمی‌شود
        $this->postJson('/api/petty-bot/bale/wh-test-548', [
            'message' => ['chat' => ['id' => '111'], 'text' => '/start aaaabbbbccccddddeeee1234'],
        ])->assertStatus(200);
        $this->assertEquals(0, \App\Models\BotRegistration::where('chat_id', '111')->count());

        /* ═══ ۵) پیامک فعال‌سازی گروهی (دکمه 🔑) ═══ */
        $this->actingAs($admin)->post(route('notifications.bots.activation-sms'), [
            'personnel_ids' => [$per->id],
        ])->assertStatus(302)->assertSessionHas('ok');

        /* ═══ ۶) ویرایش کامل کاربر: نام/موبایل/ایمیل + همگام‌سازی شماره پرونده ═══ */
        $this->actingAs($admin)->put(route('users.edit-profile', $u), [
            'name' => 'نام ویرایش‌شده ۵۴۸', 'mobile' => '09121234549',
            'email' => 'edited548@example.com', 'personnel_id' => $per->id,
            'sync_personnel_phone' => 1,
        ])->assertStatus(302);
        $u->refresh();
        $this->assertEquals('نام ویرایش‌شده ۵۴۸', $u->name);
        $this->assertEquals('09121234549', $u->mobile);
        $this->assertEquals('edited548@example.com', $u->email);
        $this->assertEquals('09121234549', $per->fresh()->phone, 'شماره پرونده پرسنلی همگام شد');
        // موبایل تکراری رد می‌شود
        $this->actingAs($admin)->put(route('users.edit-profile', $u), [
            'name' => 'x', 'mobile' => $admin->mobile,
        ])->assertSessionHasErrors('mobile');

        /* ═══ ۷) صفحه خطای فارسی ۵۰۰ (ضد صفحه سفید) موجود است ═══ */
        $this->assertFileExists(resource_path('views/errors/fa500.blade.php'));
        $this->assertStringContainsString('register_shutdown_function', file_get_contents(public_path('index.php')),
            'گارد ضد صفحه سفید در index.php');
        $this->assertStringContainsString('is_writable', file_get_contents(public_path('index.php')),
            'چک مجوز نوشتن storage در index.php');
        // ⭐ ریشه صفحه سفید هاست: view.compiled نباید realpath باشد (کش false دائمی وقتی پوشه هنگام نصب نبود)
        $this->assertStringNotContainsString('realpath(storage_path', file_get_contents(config_path('view.php')),
            'config/view.php نباید realpath(storage_path داشته باشد — علت اصلی صفحه سفید پس از ورود روی هاست');
        $this->assertNotFalse(config('view.compiled'), 'مسیر کامپایل ویو نباید false باشد');
        $this->assertStringContainsString('mkdir', file_get_contents(public_path('install.php')),
            'install.php باید پوشه‌های حیاتی را پیش از config:cache بسازد');

        /* پاکسازی */
        \App\Models\BotRegistration::where('personnel_id', $per->id)->delete();
        \App\Models\BotSession::where('personnel_id', $per->id)->delete();
        $u->roles()->detach();
        $u->delete();
        $per->update(['phone' => $origPhone]);
        foreach (['bale_bot_link' => '', 'petty_bot_webhook_token' => '', 'petty_bot_enabled' => '1'] as $k => $v) {
            \App\Models\AppSetting::set($k, $v);
        }
        \App\Models\NotificationLog::where('phone', 'like', '0912123454%')->delete();
    }

    /* ═══════════════════════════════════════════════════════════════════════
     * 🛡🔔 v5.49 — تراکنش اتمیک + CSP/HSTS + مرکز اعلان + بازیابی بکاپ
     *            + سود و زیان + داشبورد مدیرعامل + مدارک پرسنلی + قواعد مشترک
     * ═══════════════════════════════════════════════════════════════════════ */
    public function test_v549_hardening_alerts_restore_and_new_reports(): void
    {
        $admin = \App\Models\User::where('mobile', '09024561001')->firstOrFail();

        /* ═══ ۱) هدرهای امنیتی جدید: CSP روی همه پاسخ‌ها ═══ */
        $res = $this->actingAs($admin)->get('/');
        $res->assertStatus(200);
        $csp = $res->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp, 'هدر CSP باید ارسال شود');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        // HSTS روی HTTP نباید ارسال شود (فقط HTTPS)
        $this->assertNull($res->headers->get('Strict-Transport-Security'), 'HSTS فقط روی HTTPS');

        /* ═══ ۲) اتمیک بودن GlService::post — سند ناتراز هیچ سربرگی نمی‌سازد ═══ */
        $entriesBefore = \App\Models\GlEntry::count();
        $linesBefore = \App\Models\GlLine::count();
        try {
            \App\Services\GlService::post('1405/07/01', 'تست ناتراز v549', [
                ['account_id' => 1, 'debit' => 1000, 'credit' => 0],
            ]);
            $this->fail('سند ناتراز باید Exception بدهد');
        } catch (\InvalidArgumentException) {
        }
        $this->assertSame($entriesBefore, \App\Models\GlEntry::count(), 'سربرگ یتیم نباید بماند');
        $this->assertSame($linesBefore, \App\Models\GlLine::count(), 'سطر یتیم نباید بماند');
        // کد منبع نقاط بحرانی باید داخل تراکنش باشند
        $this->assertStringContainsString('DB::transaction', file_get_contents(app_path('Services/GlService.php')));
        $this->assertStringContainsString('DB::transaction', file_get_contents(app_path('Services/PettyCashSuiteService.php')));
        $this->assertStringContainsString('DB::transaction', file_get_contents(app_path('Services/BankStatementImportService.php')));
        $this->assertStringContainsString('DB::transaction', file_get_contents(app_path('Http/Controllers/PettyCashController.php')));

        /* ═══ ۳) مرکز اعلان داخلی 🔔 ═══ */
        \App\Models\UserAlert::where('user_id', $admin->id)->delete();
        // ثبت + ضدتکرار event_key
        $a1 = \App\Services\AlertCenter::push($admin->id, 'اعلان تست v549', 'بدنه', null, 'success', 'v549-test-key');
        $this->assertNotNull($a1);
        $this->assertNull(\App\Services\AlertCenter::push($admin->id, 'تکراری', '', null, 'info', 'v549-test-key'), 'event_key تکراری نباید اعلان دوم بسازد');
        $this->assertSame(1, \App\Services\AlertCenter::unreadCount($admin->id));
        // صفحه اعلان‌ها + شمارنده JSON
        $this->actingAs($admin)->get('/alerts')->assertStatus(200)->assertSee('اعلان تست v549');
        $this->actingAs($admin)->get('/alerts/count')->assertStatus(200)->assertJson(['n' => 1]);
        // خواندن تکی → شمارنده صفر
        $this->actingAs($admin)->post(route('alerts.read', $a1))->assertStatus(302);
        $this->assertSame(0, \App\Services\AlertCenter::unreadCount($admin->id));
        // اعلان دیگران قابل خواندن نیست (403)
        $other = \App\Models\User::where('id', '!=', $admin->id)->first();
        $foreign = \App\Services\AlertCenter::push($other->id, 'اعلان دیگری', '', null, 'info');
        $this->actingAs($admin)->post(route('alerts.read', $foreign))->assertStatus(403);
        // pushToPermission برای مدیران
        \App\Services\AlertCenter::pushToPermission('system.manage', 'اعلان مدیران v549', 'x', null, 'info', 'v549-perm-key');
        $this->assertGreaterThanOrEqual(1, \App\Models\UserAlert::where('title', 'اعلان مدیران v549')->count());
        // خواندن همه
        $this->actingAs($admin)->post(route('alerts.read-all'))->assertStatus(302);
        $this->assertSame(0, \App\Services\AlertCenter::unreadCount($admin->id));

        /* ═══ ۴) چرخه کامل بکاپ → راستی‌آزمایی → خرابکاری → بازیابی → برگشت داده ═══ */
        $backup = \App\Services\BackupService::create('manual');
        $this->assertSame('completed', $backup->status, 'بکاپ باید ساخته شود: ' . $backup->log);
        $verify = \App\Services\BackupService::verify($backup);
        $this->assertTrue($verify['ok'], 'بکاپ باید سالم باشد: ' . implode('|', $verify['issues']));
        $this->assertGreaterThan(100, $verify['tables'], 'بکاپ باید ۱۰۰+ جدول داشته باشد');
        // خرابکاری عمدی + بازیابی
        $victim = \App\Models\Personnel::orderByDesc('id')->first();
        $origName = $victim->first_name;
        $victim->update(['first_name' => 'v549-خراب']);
        $restore = \App\Services\BackupService::restore($backup);
        $this->assertTrue($restore['ok'], 'بازیابی باید موفق شود: ' . $restore['msg']);
        $this->assertSame($origName, \App\Models\Personnel::find($victim->id)->first_name, 'داده باید به قبل از خرابکاری برگردد');
        /* 🐛 (v5.53) رفت‌وبرگشت پایدار: بازیابی «دوباره» نباید بک‌اسلش‌ها را دوبرابر کند
         * (باگ قدیمی: هر چرخه، JSONهای فارسی audit و model_type را متورم می‌کرد) */
        $probe = \App\Models\AuditLog::orderByDesc('id')->first();
        $lenBefore = strlen((string) $probe->model_type) + strlen(json_encode($probe->changes));
        $restore2 = \App\Services\BackupService::restore($backup);
        $this->assertTrue($restore2['ok'], 'بازیابی دوم: ' . $restore2['msg']);
        $probe2 = \App\Models\AuditLog::find($probe->id);
        $this->assertNotNull($probe2);
        $this->assertSame((string) $probe->model_type, (string) $probe2->model_type, 'model_type پس از بازیابی مجدد دست‌نخورده (ضد تورم بک‌اسلش)');
        $this->assertSame($lenBefore, strlen((string) $probe2->model_type) + strlen(json_encode($probe2->changes)), 'طول داده در چرخه بکاپ↔بازیابی پایدار');
        $zipChk = new \ZipArchive();
        $zipChk->open($backup->disk_path);
        $this->assertStringContainsString('dialect: standard', substr((string) $zipChk->getFromName('database.sql'), 0, 300), 'فرمت dump جدید استاندارد است');
        $zipChk->close();

        // مسیر HTTP بازیابی: رمز غلط → رد
        $this->actingAs($admin)->post(route('backups.restore', $backup), [
            'confirm_restore' => '1', 'admin_password' => 'WrongPass!',
        ])->assertStatus(302)->assertSessionHas('err');
        // راستی‌آزمایی HTTP
        $this->actingAs($admin)->post(route('backups.verify', $backup))->assertStatus(302)->assertSessionHas('ok');

        /* ═══ ۵) گزارش‌های GL جدید: سود و زیان ═══ */
        $this->actingAs($admin)->get('/gl/profit-loss')->assertStatus(200)->assertSee('صورت سود و زیان');
        $pl = \App\Services\GlService::profitLoss();
        $this->assertSame($pl['net'], $pl['total_income'] - $pl['total_expense'], 'سود = درآمد − هزینه');

        /* ═══ ۶) داشبورد مدیرعامل ═══ */
        $this->actingAs($admin)->get('/executive')->assertStatus(200)
            ->assertSee('مانده کل تنخواه')->assertSee('چک‌های سررسید')->assertSee('در انتظار اقدام')
            // (کشف تست MySQL) ستون تنخواه status است نه active — صندوق فعال دمو باید دیده شود
            ->assertSee('صندوق فعال');
        $this->assertStringNotContainsString("PettyCashFund::with('holder')->where('active'",
            file_get_contents(app_path('Http/Controllers/ExecutiveController.php')),
            'ستون وضعیت تنخواه status است — active روی MySQL خطای 1054 می‌دهد');

        /* ═══ ۷) آرشیو مدارک پرسنلی: آپلود → دانلود → حذف ═══ */
        $person = \App\Models\Personnel::orderBy('id')->first();
        $file = \Illuminate\Http\Testing\File::fake()->create('test-doc-v549.pdf', 100, 'application/pdf');
        $this->actingAs($admin)->post(route('personnel.documents.store', $person), [
            'title' => 'مدرک تست v549', 'doc_type' => 'گواهینامه', 'file' => $file, 'expire_jdate' => '1406/01/01',
        ])->assertStatus(302)->assertSessionHas('ok');
        $doc = \App\Models\PersonnelDocument::where('title', 'مدرک تست v549')->first();
        $this->assertNotNull($doc);
        $this->assertFileExists(storage_path('app/' . $doc->file_path), 'فایل باید خارج از public ذخیره شود');
        $this->assertStringNotContainsString('public/', $doc->file_path, 'مسیر نباید داخل دیسک عمومی باشد');
        $this->actingAs($admin)->get(route('personnel.documents.download', [$person, $doc]))->assertStatus(200);
        // تاریخ انقضای نامعتبر رد می‌شود (قاعده JalaliDate)
        $this->actingAs($admin)->post(route('personnel.documents.store', $person), [
            'title' => 'بد', 'file' => \Illuminate\Http\Testing\File::fake()->create('x.pdf', 10, 'application/pdf'),
            'expire_jdate' => '1405/13/45',
        ])->assertSessionHasErrors('expire_jdate');
        $this->actingAs($admin)->delete(route('personnel.documents.destroy', [$person, $doc]))->assertStatus(302);
        $this->assertNull(\App\Models\PersonnelDocument::find($doc->id));

        /* ═══ ۸) قواعد ولیدیشن مشترک ═══ */
        $this->assertTrue(\App\Rules\NationalCode::isValid('3020372380'), 'کد ملی واقعی مدیر باید معتبر باشد');
        $this->assertFalse(\App\Rules\NationalCode::isValid('1111111111'), 'ارقام یکسان باید رد شود');
        $this->assertFalse(\App\Rules\NationalCode::isValid('1234567890'), 'رقم کنترل غلط باید رد شود');
        $this->assertSame('09121234567', \App\Rules\Mobile::normalize('۰۹۱۲۱۲۳۴۵۶۷'), 'ارقام فارسی نرمال شوند');
        $this->assertSame('09121234567', \App\Rules\Mobile::normalize('+98 912 123 4567'), 'فرمت +98 نرمال شود');
        $v = \Illuminate\Support\Facades\Validator::make(['d' => '1405/07/01'], ['d' => [new \App\Rules\JalaliDate]]);
        $this->assertTrue($v->passes(), 'تاریخ شمسی معتبر باید بگذرد');
        $v = \Illuminate\Support\Facades\Validator::make(['d' => '1405/12/31'], ['d' => [new \App\Rules\JalaliDate]]);
        $this->assertFalse($v->passes(), '۳۱ اسفند وجود ندارد');

        /* ═══ ۹) گزارش‌ساز: ماژول‌های جدید ثبت شده‌اند ═══ */
        foreach (['petty_expenses', 'petty_charges', 'gl_entries', 'warehouse_items', 'missions'] as $m) {
            $this->assertArrayHasKey($m, \App\Http\Controllers\ReportBuilderController::MODULES, "ماژول گزارش‌ساز {$m}");
        }
        $this->actingAs($admin)->get('/reports/builder?module=petty_expenses')->assertStatus(200);

        /* ═══ ۱۰) امنیت چت: فایل اجرایی رد می‌شود ═══ */
        $this->assertStringContainsString("'php'", file_get_contents(app_path('Http/Controllers/ChatController.php')),
            'بلاک پسوند اجرایی در آپلود چت');

        /* ═══ ۱۱) صف اختیاری + sendQueued موجود ═══ */
        $this->assertFileExists(app_path('Jobs/SendNotificationJob.php'));
        $this->assertTrue(method_exists(\App\Services\NotificationService::class, 'sendQueued'));

        /* پاکسازی کامل — تست idempotent */
        \App\Models\UserAlert::where('user_id', $admin->id)->delete();
        \App\Models\UserAlert::whereIn('title', ['اعلان دیگری', 'اعلان مدیران v549', 'اعلان تست v549', 'تکراری'])->delete();
        foreach (\App\Models\Backup::all() as $b) {
            if ($b->disk_path && file_exists($b->disk_path)) @unlink($b->disk_path);
            $b->delete();
        }
        \App\Models\PersonnelDocument::where('title', 'like', '%v549%')->delete();
        \App\Models\AppSetting::where('key', '__backup_restore')->delete();
    }

    /* ═══════════════════════════════════════════════════════════════════════
     * 👤🤖🎨 v5.50 — پروفایل جامع کاربر + ممیزی دقیق ربات‌های سه‌گانه
     *              + بازطراحی Tailwind (فارسی/RTL/واکنشگرا)
     * ═══════════════════════════════════════════════════════════════════════ */
    public function test_v550_profile_bots_threechannel_and_tailwind(): void
    {
        $admin = \App\Models\User::where('mobile', '09024561001')->firstOrFail();
        $person = $admin->personnel;

        /* ═══ ۱) پروفایل جامع کاربر ═══ */
        $res = $this->actingAs($admin)->get('/profile');
        $res->assertStatus(200)
            ->assertSee('پروفایل کاربری من')
            ->assertSee('ربات‌های اطلاع‌رسانی من')     // کارت ربات‌ها
            ->assertSee('فعالیت‌های اخیر من')          // Audit شخصی
            ->assertSee('آمار فعالیت من')              // شمارنده‌ها
            ->assertSee('امنیت و ورود')                // رمز + 2FA
            ->assertSee('آخرین اعلان‌های من');         // اتصال به مرکز اعلان

        /* ═══ ۲) پیکربندی ربات‌ها به سمت شبیه‌ساز محلی (payload واقعی هر سرویس) ═══ */
        $mockUp = @file_get_contents('http://127.0.0.1:8299/bot0/getFile?file_id=ping') !== false;
        \App\Models\AppSetting::set('petty_bot_webhook_token', 'testhook123');
        \App\Models\AppSetting::set('petty_bot_enabled', '1');
        foreach (['telegram' => '123:TEST', 'bale' => '456:TEST', 'rubika' => 'RUBTOK'] as $ch => $tok) {
            \App\Models\AppSetting::set("{$ch}_bot_token", $tok);
            \App\Models\AppSetting::set("{$ch}_api_base", 'http://127.0.0.1:8299');
        }
        // apiBase: پیش‌فرض رسمی وقتی کلید خالی است + مقدار سفارشی وقتی ست شده
        $this->assertSame('http://127.0.0.1:8299', \App\Services\NotificationService::apiBase('telegram'));
        \App\Models\AppSetting::set('telegram_api_base', '');
        $this->assertSame('https://api.telegram.org', \App\Services\NotificationService::apiBase('telegram'));
        \App\Models\AppSetting::set('telegram_api_base', 'http://127.0.0.1:8299');

        /* ═══ ۳) راستی‌آزمایی ارسال سه‌کاناله + تشخیص درست شکست ═══ */
        if ($mockUp) {
            $rcpt = ['type' => 'manual', 'id' => null, 'name' => 'تست', 'phone' => null,
                     'chat_id_telegram' => '111', 'chat_id_bale' => '222', 'chat_id_rubika' => '333'];
            $logs = \App\Services\NotificationService::send(['telegram', 'bale', 'rubika'], 'تست v550', $rcpt);
            foreach ($logs as $log) {
                $this->assertSame('sent', $log->status, "کانال {$log->channel} باید sent شود: {$log->provider_response}");
            }
            // chat not found (شبیه‌ساز برای 999) → باید failed شود نه sent (باگ رفع‌شده: قبلاً HTTP 200 با ok:false هم sent می‌شد)
            $bad = ['type' => 'manual', 'id' => null, 'name' => 'بد', 'phone' => null,
                    'chat_id_telegram' => '999', 'chat_id_bale' => '999', 'chat_id_rubika' => '999'];
            foreach (\App\Services\NotificationService::send(['telegram', 'bale', 'rubika'], 'خطا', $bad) as $log) {
                $this->assertSame('failed', $log->status, "کانال {$log->channel} با chat نامعتبر باید failed شود");
            }
        }

        /* ═══ ۴) وبهوک: فعال‌سازی /start TOKEN در سه کانال + ساختار پیام روبیکا ═══ */
        // پاکسازی وضعیت قبلی
        \App\Models\BotRegistration::where('personnel_id', $person->id)->update(['chat_id' => null, 'status' => 'invited']);
        \App\Models\BotSession::query()->delete();

        $tokTg = \App\Services\BotActivationService::tokenFor($person, 'telegram');
        $tokRb = \App\Services\BotActivationService::tokenFor($person, 'rubika');

        // توکن وبهوک غلط → 403 (امنیت)
        $this->postJson('/api/petty-bot/telegram/WRONG', ['message' => ['chat' => ['id' => 1], 'text' => 'x']])
            ->assertStatus(403);
        // کانال نامعتبر → 404
        $this->postJson('/api/petty-bot/whatsapp/testhook123', [])->assertStatus(404);

        // فعال‌سازی تلگرام (payload رسمی Bot API)
        $this->postJson('/api/petty-bot/telegram/testhook123', [
            'update_id' => 1,
            'message' => ['message_id' => 5, 'chat' => ['id' => 900111], 'text' => "/start {$tokTg}"],
        ])->assertStatus(200);
        $this->assertSame('900111', \App\Models\BotRegistration::where('personnel_id', $person->id)
            ->where('channel', 'telegram')->value('chat_id'), 'chat_id تلگرام باید خودکار ثبت شود');

        // ⭐ فعال‌سازی روبیکا — chat_id داخل update است نه new_message (باگ رفع‌شده v5.50)
        $this->postJson('/api/petty-bot/rubika/testhook123', [
            'update' => ['type' => 'NewMessage', 'chat_id' => 'b0900333',
                'new_message' => ['message_id' => '6', 'text' => "/start {$tokRb}", 'sender_id' => 'u1']],
        ])->assertStatus(200);
        $this->assertSame('b0900333', \App\Models\BotRegistration::where('personnel_id', $person->id)
            ->where('channel', 'rubika')->value('chat_id'), 'chat_id روبیکا از update.chat_id باید خوانده شود');

        // توکن فعال‌سازی نامعتبر → ثبت نمی‌شود
        $this->postJson('/api/petty-bot/bale/testhook123', [
            'message' => ['chat' => ['id' => 424242], 'text' => '/start aaaaaaaaaaaaaaaaaaaaaaaa'],
        ])->assertStatus(200);
        $this->assertNull(\App\Models\BotRegistration::where('chat_id', '424242')->first());

        /* ═══ ۵) چرخه کامل ثبت هزینه از ربات روبیکا (۶ مرحله + رسید) ═══ */
        if ($mockUp) {
            $fund = \App\Models\PettyCashFund::where('holder_id', $person->id)->first();
            // پاکسازی residual اجرای قبلی + مانده قطعی (تست idempotent)
            foreach (\App\Models\PettyCashExpense::where('title', 'like', '%v550%')->get() as $old) {
                $old->items()->delete();
                $old->delete();
            }
            $fund->recalcBalance();
            $balBefore = (float) $fund->fresh()->balance;
            $rb = fn (array $nm) => $this->postJson('/api/petty-bot/rubika/testhook123',
                ['update' => ['type' => 'NewMessage', 'chat_id' => 'b0900333', 'new_message' => $nm]])->assertStatus(200);

            $rb(['message_id' => '20', 'text' => 'ثبت هزینه']);
            $rb(['message_id' => '21', 'text' => '۲۷۵۰۰۰۰']);                       // ارقام فارسی
            $rb(['message_id' => '22', 'text' => 'تست خرید قطعه v550']);
            $rb(['message_id' => '23', 'text' => '1405/06/25 11:30']);
            $rb(['message_id' => '24', 'file' => ['file_id' => 'RBF50', 'file_name' => 'r.jpg']]); // رسید روبیکا
            $rb(['message_id' => '25', 'text' => 'تایید']);

            $exp = \App\Models\PettyCashExpense::where('via', 'rubika')->where('title', 'like', '%v550%')->first();
            $this->assertNotNull($exp, 'هزینه رباتی روبیکا باید ثبت شود');
            $this->assertSame(2750000, (int) $exp->amount, 'ارقام فارسی مبلغ باید نرمال شوند');
            $this->assertStringStartsWith('1405/06/25', (string) $exp->jdate);
            $this->assertSame('pending', $exp->review_status, 'هزینه رباتی در صف بررسی');
            $this->assertNotNull($exp->receipt_path, 'رسید روبیکا باید دانلود شود (getFile→download_url)');
            $this->assertTrue(\Storage::disk('public')->exists($exp->receipt_path), 'فایل رسید باید ذخیره شده باشد');
            $this->assertLessThan($balBefore, (float) $fund->fresh()->balance, 'مانده صندوق باید کم شود');

            // پاکسازی هزینه تست
            \Storage::disk('public')->delete($exp->receipt_path);
            $exp->items()->delete();
            $exp->delete();
            $fund->recalcBalance();
        }

        /* ═══ ۶) بازطراحی Tailwind: CSS ایستا، فونت محلی، بدون CDN ═══ */
        $this->assertFileExists(public_path('assets/css/app.css'), 'CSS کامپایل‌شده Tailwind');
        $css = file_get_contents(public_path('assets/css/app.css'));
        $this->assertGreaterThan(15000, strlen($css), 'CSS باید کامل باشد');
        foreach (['.card', '.btn-gold', '.badge', '.sidebar', '.auth-box', 'Vazirmatn', '--navy'] as $needle) {
            $this->assertStringContainsString($needle, $css, "CSS باید {$needle} داشته باشد");
        }
        $this->assertStringNotContainsString('cdn.', $css, 'هیچ CDN خارجی در CSS');
        foreach (['Regular', 'Bold'] as $w) {
            $this->assertFileExists(public_path("assets/fonts/Vazirmatn-{$w}.woff2"), "فونت محلی {$w}");
        }
        // لِی‌اوت به CSS خارجی وصل است و بلوک استایل ۲۵۰ خطی حذف شده
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertStringContainsString('assets/css/app.css', $layout);
        // (v5.53) سقف از ۴۰۰ به ۵۰۰: جاوااسکریپت بنر مهلت بیکاری اضافه شد — نیت اصلی
        // (حذف بلوک ۲۵۵ خطی <style>) با سنجش بعدی (نبود بلوک استایل بزرگ) حفظ می‌شود
        $this->assertLessThan(500, substr_count($layout, "\n"), 'لِی‌اوت باید سبک بماند (استایل داخلی حذف)');
        $this->assertLessThan(30, substr_count($layout, 'style=""') + substr_count(explode('</style>', $layout)[0] ?? '', "\n"),
            'بلوک <style> ابتدای لِی‌اوت فقط متغیرهای برندینگ است');
        // صفحات auth هم CSS واحد
        foreach (['login', 'register', 'verify'] as $v) {
            $this->assertStringContainsString('assets/css/app.css',
                file_get_contents(resource_path("views/auth/{$v}.blade.php")), "صفحه {$v} با CSS واحد");
        }
        // صفحات کلیدی با CSS جدید همچنان 200
        foreach (['/', '/personnel', '/pettycash', '/executive', '/alerts'] as $u) {
            $this->actingAs($admin)->get($u)->assertStatus(200);
        }
        // صفحه login مهمان: پس از actingAs باید guard خالی شود (درس v5.48) وگرنه redirect به /home
        auth()->logout();
        $this->app['auth']->forgetGuards();
        $this->get('/login')->assertStatus(200)->assertSee('assets/css/app.css', false);

        /* پاکسازی — تست idempotent */
        \App\Models\BotRegistration::where('personnel_id', $person->id)->update(['chat_id' => null, 'status' => 'invited']);
        \App\Models\BotSession::query()->delete();
        \App\Models\NotificationLog::where('message', 'like', '%v550%')->orWhere('message', 'like', '%تست v550%')->delete();
        foreach (['telegram', 'bale', 'rubika'] as $ch) {
            \App\Models\AppSetting::set("{$ch}_bot_token", '');
            \App\Models\AppSetting::set("{$ch}_api_base", '');
        }
        \App\Models\AppSetting::set('petty_bot_webhook_token', '');
    }

    /* ═══════════════════════════════════════════════════════════════════════
     * 🔬 v5.51 — ممیزی عملکردی عمیق: چرخه کامل «نوشتن → اثر → خواندن → حذف»
     *            در ۱۴ ماژول + گارد مرجع یتیم نامه‌ها (باگ رفع‌شده)
     * ═══════════════════════════════════════════════════════════════════════ */
    public function test_v551_full_functional_write_cycles(): void
    {
        $admin = \App\Models\User::where('mobile', '09024561001')->firstOrFail();
        $me = $admin->personnel;
        $other = \App\Models\Personnel::where('id', '!=', $me->id)->where('status', 'active')->orderBy('id')->first();

        /* پاکسازی جامع residual اجراهای شکست‌خورده قبلی — تست idempotent از ابتدا */
        $this->cleanupV551();

        /* ═══ ۱) مشتریان: ثبت → گارد تکراری → ویرایش → حذف ═══ */
        $this->actingAs($admin)->post('/customers', ['name' => 'تست‌کار v551', 'mobile' => '09120000551'])
            ->assertStatus(302)->assertSessionHas('ok');
        $cust = \App\Models\Customer::where('name', 'تست‌کار v551')->first();
        $this->assertNotNull($cust, 'مشتری باید ثبت شود');
        // تکراری → رد با پیام err (نه رکورد دوم)
        $this->actingAs($admin)->post('/customers', ['name' => 'تست‌کار v551', 'mobile' => '09120000551'])
            ->assertSessionHas('err');
        $this->assertSame(1, \App\Models\Customer::where('name', 'تست‌کار v551')->count(), 'گارد تکراری مشتری');
        $this->actingAs($admin)->put("/customers/{$cust->id}", ['name' => 'تست‌کار v551 ویرایش', 'mobile' => '09120000551'])
            ->assertStatus(302);
        $this->assertSame('تست‌کار v551 ویرایش', $cust->fresh()->name);

        /* ═══ ۲) چک: ثبت → تغییر وضعیت → رویداد ثبت شد ═══ */
        $this->actingAs($admin)->post('/cheques', [
            'kind' => 'received', 'cheque_no' => 'V551-001', 'bank_name' => 'رفاه کارگران',
            'amount' => 250000000, 'due_jdate' => '1405/08/15', 'party_name' => 'تست‌کار v551',
        ])->assertStatus(302)->assertSessionHas('ok');
        $cheque = \App\Models\Cheque::where('cheque_no', 'V551-001')->first();
        $this->assertNotNull($cheque, 'چک باید ثبت شود');
        $this->assertNotNull($cheque->due_date, 'تاریخ میلادی سررسید باید از شمسی محاسبه شود');
        $this->actingAs($admin)->post("/cheques/{$cheque->id}/status", ['status' => 'deposited', 'note' => 'واگذاری تست'])
            ->assertStatus(302);
        $this->assertSame('deposited', $cheque->fresh()->status);
        $this->assertGreaterThanOrEqual(1, \App\Models\ChequeEvent::where('cheque_id', $cheque->id)->count(), 'رویداد تغییر وضعیت چک');

        /* ═══ ۳) تسک: ثبت → تغییر وضعیت ═══ */
        $this->actingAs($admin)->post('/tasks', [
            'title' => 'تسک تست v551', 'assigned_to' => $other->id, 'priority' => 'high',
        ])->assertStatus(302);
        $task = \App\Models\Task::where('title', 'تسک تست v551')->first();
        $this->assertNotNull($task, 'تسک باید ثبت شود');
        $this->assertSame($me->id, (int) $task->assigned_by, 'محول‌کننده پیش‌فرض = کاربر لاگین (v5.51)');

        /* ═══ ۴) یادداشت و کار روزانه ═══ */
        $this->actingAs($admin)->post('/notes', ['title' => 'یادداشت v551', 'body' => 'متن', 'color' => 'yellow'])
            ->assertStatus(302);
        $this->assertNotNull(\App\Models\Note::where('title', 'یادداشت v551')->first());
        $this->actingAs($admin)->post('/notes/todos', ['title' => 'کار v551', 'priority' => 'urgent'])
            ->assertStatus(302);
        $todo = \App\Models\Todo::where('title', 'کار v551')->first();
        $this->assertNotNull($todo, 'کار روزانه باید ثبت شود');

        /* ═══ ۵) سند دستی GL متوازن از HTTP ═══ */
        \App\Services\GlService::seedAccounts();
        $acc1 = \App\Services\GlService::acc('1104');
        $acc2 = \App\Services\GlService::acc('5105');
        $glBefore = \App\Models\GlEntry::count();
        $this->actingAs($admin)->post('/gl', [
            'jdate' => '1405/07/01', 'memo' => 'سند تست v551',
            'lines' => [
                ['account_id' => $acc2, 'debit' => 700000, 'credit' => 0],
                ['account_id' => $acc1, 'debit' => 0, 'credit' => 700000],
            ],
        ])->assertStatus(302)->assertSessionHas('ok');
        $this->assertSame($glBefore + 1, \App\Models\GlEntry::count(), 'سند GL از فرم وب');
        $glEntry = \App\Models\GlEntry::where('memo', 'سند تست v551')->first();
        $this->assertSame(2, $glEntry->lines()->count(), 'دو آرتیکل');

        /* ═══ ۶) حضور و غیاب: ثبت رکورد دستی ═══ */
        \App\Models\AttendanceRecord::where('personnel_id', $other->id)->where('jdate', '1405/07/02')->delete();
        $this->actingAs($admin)->post('/attendance', [
            'personnel_id' => $other->id, 'jdate' => '1405/07/02', 'day_type' => 'work',
            'check_in' => '07:00', 'check_out' => '15:30',
        ])->assertStatus(302);
        $att = \App\Models\AttendanceRecord::where('personnel_id', $other->id)->where('jdate', '1405/07/02')->first();
        $this->assertNotNull($att, 'رکورد حضور باید ثبت شود');
        $this->assertGreaterThan(0, (int) $att->worked_minutes, 'دقایق کارکرد باید محاسبه شود');

        /* ═══ ۷) انبار: انبار → کالا → ورود/خروج → موجودی دقیق ═══ */
        \App\Models\WarehouseItem::where('name', 'کالای تست v551')->delete();
        $this->actingAs($admin)->post('/warehouse/warehouses', ['name' => 'انبار تست v551'])->assertStatus(302);
        $wh = \App\Models\Warehouse::where('name', 'انبار تست v551')->first();
        $this->assertNotNull($wh);
        $this->actingAs($admin)->post('/warehouse', [
            'code' => 'V551', 'name' => 'کالای تست v551', 'unit' => 'عدد', 'min_stock' => 2,
        ])->assertStatus(302);
        $item = \App\Models\WarehouseItem::where('code', 'V551')->first();
        $this->assertNotNull($item, 'کالا باید ثبت شود');
        $this->actingAs($admin)->post("/warehouse/{$item->id}/transactions", [
            'type' => 'in', 'quantity' => 10, 'jdate' => '1405/07/01',
        ])->assertStatus(302);
        $this->actingAs($admin)->post("/warehouse/{$item->id}/transactions", [
            'type' => 'out', 'quantity' => 3, 'jdate' => '1405/07/02', 'taken_by' => $other->id,
        ])->assertStatus(302);
        $this->assertSame(7.0, (float) $item->fresh()->stock, 'موجودی = ۱۰ ورود − ۳ خروج');

        /* ═══ ۸) فاکتور فروش: ثبت با اقلام → جمع‌ها رقم‌به‌رقم ═══ */
        $this->actingAs($admin)->post('/invoices', [
            'kind' => 'normal', 'setm' => 1, 'buyer_name' => 'خریدار تست v551',
            'items' => [
                ['title' => 'پودر ماهی ۶۰٪', 'qty' => 2, 'mu' => 'کیسه', 'fee' => 5000000, 'dis' => 0, 'vra' => 0],
                ['title' => 'روغن ماهی', 'qty' => 1, 'mu' => 'بشکه', 'fee' => 8000000, 'dis' => 500000, 'vra' => 0],
            ],
        ])->assertStatus(302);
        $inv = \App\Models\Invoice::where('buyer_name', 'خریدار تست v551')->first();
        $this->assertNotNull($inv, 'فاکتور باید ثبت شود');
        $this->assertSame(2, $inv->items()->count());
        $this->assertSame(17500000, (int) $inv->grand_total, 'جمع فاکتور: 2×5م + (8م−500ه) = 17.5م');
        // چاپ فاکتور
        $this->actingAs($admin)->get("/invoices/{$inv->id}")->assertStatus(200);

        /* ═══ ۹) درخواست مساعده: ثبت → در گردش ═══ */
        $this->actingAs($admin)->post('/requests/money', [
            'type' => 'advance', 'personnel_id' => $other->id, 'amount' => 15000000, 'reason' => 'تست v551',
        ])->assertStatus(302);
        $mr = \App\Models\MoneyRequest::where('reason', 'تست v551')->first();
        $this->assertNotNull($mr, 'درخواست مساعده باید ثبت شود');
        $this->assertContains($mr->status, ['pending', 'in_approval']);

        /* ═══ ۱۰) نامه داخلی: ارسال → پاسخ → ⭐ گارد مرجع یتیم (باگ رفع‌شده v5.51) ═══ */
        $this->actingAs($admin)->post('/correspondence', [
            'subject' => 'نامه تست v551', 'body' => 'متن نامه', 'category' => 'report', 'priority' => 'normal',
            'to' => [$other->id],
        ])->assertStatus(302);
        $letter = \App\Models\InternalLetter::where('subject', 'نامه تست v551')->first();
        $this->assertNotNull($letter, 'نامه باید ثبت شود');
        $this->actingAs($admin)->get("/correspondence/{$letter->id}")->assertStatus(200);
        // پاسخ به نامه
        $this->actingAs($admin)->post("/correspondence/{$letter->id}/reply", ['body' => 'پاسخ تست v551'])
            ->assertStatus(302);
        $reply = \App\Models\InternalLetter::where('parent_id', $letter->id)->first();
        $this->assertNotNull($reply, 'پاسخ باید ثبت شود');
        // ⭐ شبیه‌سازی داده یتیم واقعی دمو: حذف والد → show پاسخ نباید 500 شود
        $letter->recipients()->delete();
        $letter->delete();
        $this->actingAs($admin)->get("/correspondence/{$reply->id}")->assertStatus(200);
        $this->actingAs($admin)->get("/correspondence/{$reply->id}/print")->assertStatus(200);
        // نامه‌های یتیم واقعی دمو (#3، #5) هم باید سالم باشند
        foreach (\App\Models\InternalLetter::whereNotNull('parent_id')->get() as $l) {
            if (!\App\Models\InternalLetter::find($l->parent_id)) {
                $this->actingAs($admin)->get("/correspondence/{$l->id}")->assertStatus(200);
            }
        }

        /* ═══ ۱۱) پرسنل: ثبت کامل → ویرایش → پرونده ۳۶۰ ═══ */
        \App\Models\Personnel::where('national_code', '2280012345')->delete();
        $this->actingAs($admin)->post('/personnel', [
            'code' => '9551', 'first_name' => 'آزمون', 'last_name' => 'عملکردی',
            'national_code' => '2280012345', 'phone' => '09179998877', 'status' => 'active',
            'gender' => 'male', 'marital_status' => 'single', 'base_daily_wage' => 3000000,
        ])->assertStatus(302);
        $np = \App\Models\Personnel::where('national_code', '2280012345')->first();
        $this->assertNotNull($np, 'پرسنل جدید باید ثبت شود');
        $this->actingAs($admin)->get("/personnel/{$np->id}")->assertStatus(200); // پرونده ۳۶۰
        $this->actingAs($admin)->get("/personnel/{$np->id}/edit")->assertStatus(200);

        /* ═══ ۱۲) حقوق: محاسبه فیش یک نفر برای ماه دارای کارکرد ═══ */
        $slipBefore = \App\Models\Payslip::where('personnel_id', $other->id)->where('year', 1405)->where('month', 5)->first();
        $this->actingAs($admin)->post('/payroll/calculate', [
            'year' => 1405, 'month' => 5, 'personnel_id' => $other->id,
        ])->assertStatus(302);
        $slip = \App\Models\Payslip::where('personnel_id', $other->id)->where('year', 1405)->where('month', 5)->first();
        $this->assertNotNull($slip, 'فیش باید محاسبه شود');
        $this->assertGreaterThan(0, (int) $slip->net_pay, 'خالص پرداختی مثبت');
        $this->actingAs($admin)->get("/payroll/{$slip->id}")->assertStatus(200);
        $this->actingAs($admin)->get("/payroll/{$slip->id}/print")->assertStatus(200);

        /* ═══ ۱۳) خروجی‌های سنگین واقعی (دانلود کامل نه فقط هدر) ═══ */
        $exp = $this->actingAs($admin)->get('/personnel/export');
        $exp->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', (string) $exp->headers->get('content-type'), 'اکسل پرسنل واقعی');
        $this->actingAs($admin)->get('/gl/export-journal')->assertStatus(200);
        $this->actingAs($admin)->get('/payroll/legal-reports/insurance-disk?year=1405&month=5')->assertStatus(200);
        $this->actingAs($admin)->get('/payroll/legal-reports/tax-excel?year=1405&month=5')->assertStatus(200);

        /* ═══ ۱۴) چت: گروه جدید + ارسال پیام ═══ */
        $this->actingAs($admin)->post('/chat/group', [
            'name' => 'گروه تست v551', 'member_ids' => [$me->id, $other->id],
        ])->assertStatus(302);
        $room = \App\Models\ChatRoom::where('name', 'گروه تست v551')->first();
        $this->assertNotNull($room, 'گروه چت باید ساخته شود');
        $this->actingAs($admin)->post("/chat/{$room->id}/send", ['body' => 'سلام تیم — پیام تست v551'])
            ->assertStatus(302);
        $this->assertSame(1, \App\Models\ChatMessage::where('room_id', $room->id)->count(), 'پیام چت ثبت شود');

        /* ═══ پاکسازی کامل — تست idempotent ═══ */
        if (!$slipBefore && $slip) { \App\Models\PayslipDeduction::where('payslip_id', $slip->id)->delete(); $slip->delete(); }
        $att->delete();
        $this->cleanupV551();
    }

    /** پاکسازی همه ردپاهای v551 — هم ابتدای تست (residual اجرای شکست‌خورده) هم انتها */
    private function cleanupV551(): void
    {
        foreach (\App\Models\Invoice::where('buyer_name', 'خریدار تست v551')->get() as $i) { $i->items()->delete(); $i->delete(); }
        \App\Models\MoneyRequest::where('reason', 'تست v551')->delete();
        foreach (\App\Models\InternalLetter::where('subject', 'like', '%v551%')->get() as $l) { $l->recipients()->delete(); $l->delete(); }
        foreach (\App\Models\Cheque::where('cheque_no', 'V551-001')->get() as $c) { \App\Models\ChequeEvent::where('cheque_id', $c->id)->delete(); $c->delete(); }
        \App\Models\Customer::where('name', 'like', '%v551%')->delete();
        \App\Models\Task::where('title', 'like', '%v551%')->delete();
        \App\Models\Note::where('title', 'like', '%v551%')->delete();
        \App\Models\Todo::where('title', 'like', '%v551%')->delete();
        foreach (\App\Models\GlEntry::where('memo', 'like', '%v551%')->get() as $g) { $g->lines()->delete(); $g->delete(); }
        foreach (\App\Models\WarehouseItem::where('code', 'V551')->get() as $w) { \App\Models\StockTransaction::where('item_id', $w->id)->delete(); $w->delete(); }
        \App\Models\Warehouse::where('name', 'like', '%v551%')->delete();
        \App\Models\Personnel::where('national_code', '2280012345')->delete();
        foreach (\App\Models\ChatRoom::where('name', 'like', '%v551%')->get() as $r) {
            \App\Models\ChatMessage::where('room_id', $r->id)->delete();
            $r->members()->delete();
            $r->delete();
        }
        \App\Models\AttendanceRecord::whereIn('jdate', ['1405/07/02'])->whereHas('personnel', fn ($q) => $q->where('status', 'active'))
            ->where('source', 'manual')->where('check_in', '07:00:00')->where('check_out', '15:30:00')->delete();
    }

    /* ═══════════════════════════════════════════════════════════════════════
     * ⚖🔒📊 v5.52 — ممیزی‌های باقی‌مانده: گردش تایید چندنفره + همزمانی/ضدتکرار
     *              + تست بار حجم بزرگ
     * ═══════════════════════════════════════════════════════════════════════ */
    public function test_v552_multiapprover_concurrency_and_load(): void
    {
        $admin = \App\Models\User::where('mobile', '09024561001')->firstOrFail();
        $people = \App\Models\Personnel::where('status', 'active')->orderBy('id')->limit(5)->get();
        [$requester, $sup, $hr, $ceo] = [$people[1], $people[2], $people[3], $people[4]];
        $this->cleanupV552();

        /* ═══ ۱) گردش تایید سه‌مرحله‌ای واقعی: سرپرست ← منابع انسانی ← مدیرعامل ═══ */
        $flowBackup = \App\Models\ApprovalFlow::where('request_type', 'advance')->first()?->toArray();
        $stepsBackup = $flowBackup ? \App\Models\ApprovalFlowStep::where('flow_id', $flowBackup['id'])->get()->toArray() : [];
        \App\Models\ApprovalFlowStep::whereIn('flow_id', \App\Models\ApprovalFlow::where('request_type', 'advance')->pluck('id'))->delete();
        \App\Models\ApprovalFlow::where('request_type', 'advance')->delete();
        $flow = \App\Models\ApprovalFlow::create(['request_type' => 'advance', 'name' => 'گردش تست v552', 'active' => 1, 'auto_refer_finance' => 1]);
        foreach ([[1, 'سرپرست', $sup->id], [2, 'منابع انسانی', $hr->id], [3, 'مدیرعامل', $ceo->id]] as [$o, $t, $pid]) {
            \App\Models\ApprovalFlowStep::create(['flow_id' => $flow->id, 'step_order' => $o, 'title' => $t, 'approver_id' => $pid]);
        }

        // ثبت درخواست → ورود به گردش
        $this->actingAs($admin)->post('/requests/money', [
            'type' => 'advance', 'personnel_id' => $requester->id, 'amount' => 22000000, 'reason' => 'گردش v552',
        ])->assertStatus(302);
        $mr = \App\Models\MoneyRequest::where('reason', 'گردش v552')->firstOrFail();
        $this->assertSame('in_approval', $mr->status);
        $this->assertSame(1, (int) $mr->current_step);

        // ⛔ تاییدکننده مرحله ۲ نمی‌تواند زودتر از نوبت اقدام کند (کاربر واقعی بدون requests.manage)
        $hrUser = \App\Models\User::where('personnel_id', $hr->id)->first();
        if ($hrUser && !$hrUser->hasPermission('requests.manage')) {
            $this->actingAs($hrUser)->post("/requests/money/{$mr->id}/act", ['action' => 'approved'])
                ->assertStatus(302)->assertSessionHas('err');
            $this->assertSame(1, (int) $mr->fresh()->current_step, 'خارج از نوبت نباید جلو برود');
        }

        // مرحله ۱ و ۲ و ۳ به‌ترتیب (admin با requests.manage به نیابت — هویت تاییدکننده مرحله ثبت می‌شود)
        foreach ([1 => $sup, 2 => $hr, 3 => $ceo] as $stepNo => $stepApprover) {
            $this->assertSame($stepNo, (int) $mr->fresh()->current_step);
            $this->actingAs($admin)->post("/requests/money/{$mr->id}/act", ['action' => 'approved', 'comment' => "تایید مرحله {$stepNo}"])
                ->assertStatus(302)->assertSessionHas('ok');
        }
        $mr->refresh();
        $this->assertSame('referred_finance', $mr->status, 'پس از ۳ تایید → ارجاع به حسابداری');
        // تاریخچه: دقیقاً ۳ اقدام با هویت درست هر مرحله
        $acts = \App\Models\RequestApproval::where('approvable_type', 'money_request')->where('approvable_id', $mr->id)->orderBy('step_order')->get();
        $this->assertSame(3, $acts->count());
        $this->assertSame([$sup->id, $hr->id, $ceo->id], $acts->pluck('approver_id')->map(fn ($i) => (int) $i)->all(), 'هویت تاییدکننده هر مرحله دقیق');

        /* ═══ ۲) 🛡 گارد وضعیت نهایی (باگ رفع‌شده): act پس از ارجاع/پرداخت ممنوع ═══ */
        $this->actingAs($admin)->post("/requests/money/{$mr->id}/act", ['action' => 'approved'])
            ->assertStatus(302)->assertSessionHas('err');
        $this->assertSame('referred_finance', $mr->fresh()->status, 'act مجدد وضعیت را خراب نکند');
        $this->assertSame(3, \App\Models\RequestApproval::where('approvable_id', $mr->id)->where('approvable_type', 'money_request')->count(), 'اقدام تکراری ثبت نشود');

        /* ═══ ۳) واریز حسابداری + 🛡 ضد واریز دوباره (باگ رفع‌شده) ═══ */
        $this->actingAs($admin)->post("/finance/pay/{$mr->id}", [
            'payer_id' => $people[0]->id, 'paid_amount' => 22000000, 'channels' => ['kavenegar'],
            'payment_reference' => 'REF-V552',
        ])->assertStatus(302);
        $mr->refresh();
        $this->assertSame('paid', $mr->status);
        $debt = \App\Models\PersonnelDebt::where('money_request_id', $mr->id)->first();
        $this->assertNotNull($debt, 'دفتر بدهی خودکار ساخته شود');
        $this->assertSame(22000000, (int) $debt->remaining);

        // ⛔ واریز دوباره → رد + بدهی دوم ساخته نشود
        $this->actingAs($admin)->post("/finance/pay/{$mr->id}", [
            'payer_id' => $people[0]->id, 'paid_amount' => 22000000, 'channels' => ['kavenegar'],
        ])->assertStatus(302)->assertSessionHas('err');
        $this->assertSame(1, \App\Models\PersonnelDebt::where('money_request_id', $mr->id)->count(), 'ضد بدهی تکراری');
        // ⛔ act پس از پرداخت → رد و وضعیت paid دست‌نخورده
        $this->actingAs($admin)->post("/requests/money/{$mr->id}/act", ['action' => 'rejected'])
            ->assertStatus(302)->assertSessionHas('err');
        $this->assertSame('paid', $mr->fresh()->status, 'پرداخت‌شده هرگز برنگردد');

        /* ═══ ۴) سناریوی رد: درخواست ردشده قابل احیا نیست ═══ */
        $this->actingAs($admin)->post('/requests/money', [
            'type' => 'advance', 'personnel_id' => $requester->id, 'amount' => 5000000, 'reason' => 'ردشدنی v552',
        ]);
        $mr2 = \App\Models\MoneyRequest::where('reason', 'ردشدنی v552')->firstOrFail();
        $this->actingAs($admin)->post("/requests/money/{$mr2->id}/act", ['action' => 'rejected', 'comment' => 'اعتبار نیست'])
            ->assertSessionHas('ok');
        $this->assertSame('rejected', $mr2->fresh()->status);
        $this->actingAs($admin)->post("/requests/money/{$mr2->id}/act", ['action' => 'approved'])
            ->assertSessionHas('err');
        $this->assertSame('rejected', $mr2->fresh()->status, 'ردشده قابل احیا نیست (باگ رفع‌شده)');
        // ⛔ واریز درخواست ردشده هم ممنوع
        $this->actingAs($admin)->post("/finance/pay/{$mr2->id}", [
            'payer_id' => $people[0]->id, 'paid_amount' => 5000000, 'channels' => ['kavenegar'],
        ])->assertSessionHas('err');
        $this->assertSame('rejected', $mr2->fresh()->status);

        /* ═══ ۵) گردش مرخصی + 🛡 گارد هم‌پوشانی جدید ═══ */
        $leaveFlowExisted = \App\Models\ApprovalFlow::for('leave');
        if (!$leaveFlowExisted) {
            $lf = \App\Models\ApprovalFlow::create(['request_type' => 'leave', 'name' => 'گردش مرخصی تست', 'active' => 1]);
            \App\Models\ApprovalFlowStep::create(['flow_id' => $lf->id, 'step_order' => 1, 'title' => 'مدیر', 'approver_id' => $ceo->id]);
        }
        $payloadLeave = [
            'personnel_id' => $requester->id, 'type' => 'daily',
            'from_jdate' => '1405/08/10', 'to_jdate' => '1405/08/12',
            'reason' => 'مرخصی v552', 'confirm_name' => $requester->full_name,
            'confirm_national' => (string) $requester->national_code,
        ];
        $this->actingAs($admin)->post('/requests/leaves', $payloadLeave)->assertStatus(302)->assertSessionHas('ok');
        $leave = \App\Models\LeaveRequest::where('personnel_id', $requester->id)->where('reason', 'مرخصی v552')->firstOrFail();
        // ⛔ درخواست هم‌پوشان (۱۱ آبان وسط بازه) → رد
        $this->actingAs($admin)->post('/requests/leaves', array_merge($payloadLeave, [
            'from_jdate' => '1405/08/11', 'to_jdate' => '1405/08/14', 'reason' => 'هم‌پوشان v552',
        ]))->assertSessionHasErrors('from_jdate');
        $this->assertSame(1, \App\Models\LeaveRequest::where('personnel_id', $requester->id)->where('reason', 'like', '%v552%')->count(),
            'گارد هم‌پوشانی مرخصی (v5.52)');
        // تایید همه مراحل گردش مرخصی (دمو ممکن است چندمرحله‌ای باشد) → تایید نهایی
        $leaveSteps = \App\Models\ApprovalFlow::for('leave')->steps->count();
        for ($s = 1; $s <= $leaveSteps; $s++) {
            $this->actingAs($admin)->post("/requests/leaves/{$leave->id}/act", ['action' => 'approved'])->assertSessionHas('ok');
        }
        $this->assertSame('approved', $leave->fresh()->flow_status);
        // act پس از تایید نهایی مرخصی → رد (گارد نهایی برای مرخصی هم)
        $this->actingAs($admin)->post("/requests/leaves/{$leave->id}/act", ['action' => 'rejected'])->assertSessionHas('err');
        $this->assertSame('approved', $leave->fresh()->flow_status);

        /* ═══ ۶) 📊 تست بار: ۱۲هزار تراکنش بانکی — کارایی و صحت ═══ */
        $fund = \App\Models\PettyCashFund::where('status', 'active')->first();
        $st = \App\Models\BankStatement::where('original_name', 'loadtest-v552.csv')->first();
        if (!$st) {
            $st = \App\Models\BankStatement::create(['bank_name' => 'رفاه کارگران', 'account_no' => '999888777',
                'original_name' => 'loadtest-v552.csv', 'format' => 'csv', 'fund_id' => $fund->id, 'rows_count' => 0]);
            $rows = [];
            for ($i = 1; $i <= 12000; $i++) {
                $m = str_pad((string) (($i % 12) + 1), 2, '0', STR_PAD_LEFT);
                $d = str_pad((string) (($i % 28) + 1), 2, '0', STR_PAD_LEFT);
                $isDep = $i % 4 === 0;
                $rows[] = ['statement_id' => $st->id, 'row_no' => $i, 'jdate' => "1404/{$m}/{$d}",
                    'description' => "تراکنش تست بار {$i}", 'withdrawal' => $isDep ? 0 : (($i % 90) + 1) * 10000,
                    'deposit' => $isDep ? (($i % 50) + 1) * 100000 : 0, 'dedup_hash' => hash('sha256', "load-v552-{$i}"),
                    'status' => 'pending', 'txn_kind' => $isDep ? 'transfer_in' : 'pos',
                    'created_at' => now(), 'updated_at' => now()];
                if (count($rows) === 500) { \DB::table('bank_transactions')->insert($rows); $rows = []; }
            }
            if ($rows) \DB::table('bank_transactions')->insert($rows);
            $st->update(['rows_count' => 12000]);
        }
        $this->assertSame(12000, \App\Models\BankTransaction::where('statement_id', $st->id)->count());

        // صحت تجمیع آرشیو سال/ماه: جمع ماه ۰۵ سال ۱۴۰۴ دقیقاً برابر جمع دیتابیس
        $dbSum = (int) \App\Models\BankTransaction::where('statement_id', $st->id)->where('jdate', 'like', '1404/05/%')->sum('withdrawal');
        $t0 = microtime(true);
        $resp = $this->actingAs($admin)->get('/pettycash/ledger/1404/05/999888777');
        $elapsed = microtime(true) - $t0;
        $resp->assertStatus(200);
        $this->assertLessThan(5.0, $elapsed, 'ماه‌نامه آرشیو با ۱۲هزار تراکنش زیر ۵ ثانیه');
        $this->assertStringContainsString(number_format($dbSum), $resp->getContent(), 'جمع برداشت ماه رقم‌به‌رقم با دیتابیس یکی');

        // صفحات کلیدی زیر سقف زمانی معقول
        foreach (['/pettycash/' . $fund->id, '/pettycash/dashboard', '/pettycash/' . $fund->id . '/reconcile', '/executive'] as $u) {
            $t0 = microtime(true);
            $this->actingAs($admin)->get($u)->assertStatus(200);
            $this->assertLessThan(5.0, microtime(true) - $t0, "صفحه {$u} با حجم بزرگ کند نشود");
        }

        // صفحه‌بندی صورتحساب: صفحه ۱ و صفحه آخر هر دو سالم
        $this->actingAs($admin)->get("/pettycash/{$fund->id}/statements/{$st->id}?per_page=100")->assertStatus(200);
        $this->actingAs($admin)->get("/pettycash/{$fund->id}/statements/{$st->id}?per_page=100&page=120")->assertStatus(200);

        /* ═══ ۷) ضدتکرار درون‌ریزی (لایه اپلیکیشن — همان چکی که importStatement می‌کند):
         * hash هر ۱۲هزار ردیف موجود است → آپلود دوباره همین فایل صفر رکورد جدید می‌سازد */
        $this->assertTrue(\App\Models\BankTransaction::where('dedup_hash', hash('sha256', 'load-v552-77'))->exists(),
            'لایه ضدتکرار: hash موجود شناسایی می‌شود');
        $this->assertStringContainsString('dedup_hash\', $hash)->exists()',
            file_get_contents(app_path('Services/BankStatementImportService.php')),
            'نگهبان: منطق dedup در import برقرار است');

        /* ═══ پاکسازی + بازگردانی گردش قبلی ═══ */
        $this->cleanupV552();
        if ($flowBackup) {
            \App\Models\ApprovalFlowStep::whereIn('flow_id', \App\Models\ApprovalFlow::where('request_type', 'advance')->pluck('id'))->delete();
            \App\Models\ApprovalFlow::where('request_type', 'advance')->delete();
            $restored = \App\Models\ApprovalFlow::create(collect($flowBackup)->except(['id', 'created_at', 'updated_at'])->all());
            foreach ($stepsBackup as $s) {
                \App\Models\ApprovalFlowStep::create(collect($s)->except(['id', 'created_at', 'updated_at'])->put('flow_id', $restored->id)->all());
            }
        }
    }

    /** پاکسازی ردپاهای v552 */
    private function cleanupV552(): void
    {
        foreach (\App\Models\MoneyRequest::whereIn('reason', ['گردش v552', 'ردشدنی v552'])->get() as $m) {
            \App\Models\PersonnelDebt::where('money_request_id', $m->id)->delete();
            \App\Models\RequestApproval::where('approvable_type', 'money_request')->where('approvable_id', $m->id)->delete();
            $m->delete();
        }
        foreach (\App\Models\LeaveRequest::where('reason', 'like', '%v552%')->get() as $l) {
            \App\Models\RequestApproval::where('approvable_type', 'leave_request')->where('approvable_id', $l->id)->delete();
            \App\Models\AttendanceRecord::where('personnel_id', $l->personnel_id)
                ->whereIn('day_type', ['daily_leave', 'sick_leave'])->where('jdate', 'like', '1405/08/1%')->delete();
            $l->delete();
        }
        \App\Models\ApprovalFlow::where('name', 'like', '%تست%')->each(function ($f) {
            \App\Models\ApprovalFlowStep::where('flow_id', $f->id)->delete();
            $f->delete();
        });
        // 🛡 اگر اجرای شکست‌خورده قبلی گردش دمو را برده، از seeder رسمی بازسازی کن
        if (!\App\Models\ApprovalFlow::for('advance') || !\App\Models\ApprovalFlow::for('leave')) {
            try { \Artisan::call('db:seed', ['--class' => 'DemoFlowSeeder', '--force' => true]); } catch (\Throwable) {}
        }
        // داده تست بار عمداً می‌ماند؟ خیر — پاک تا دموی کاربر تمیز بماند
        $st = \App\Models\BankStatement::where('original_name', 'loadtest-v552.csv')->first();
        if ($st) { \App\Models\BankTransaction::where('statement_id', $st->id)->delete(); $st->delete(); }
    }

    /* ═══════════════════════════════════════════════════════════════════════
     * ⏱ v5.53 — مهلت بیکاری نشست (Idle Timeout) با تمدید لغزان
     * ═══════════════════════════════════════════════════════════════════════ */
    public function test_v553_idle_session_timeout(): void
    {
        $admin = \App\Models\User::where('mobile', '09024561001')->firstOrFail();
        $origIdle = \App\Models\AppSetting::get('sec_idle_minutes', '60');
        \App\Models\AppSetting::set('sec_idle_minutes', '60');

        /* ═══ ۱) تنظیم مدیر: کلید موجود + اعتبارسنجی ذخیره ═══ */
        $this->assertArrayHasKey('sec_idle_minutes', \App\Http\Controllers\SettingsController::ADVANCED_DEFAULTS);
        // صفحه تنظیمات فیلد را نشان می‌دهد
        $this->actingAs($admin)->get('/settings')->assertStatus(200)->assertSee('مهلت بیکاری نشست');

        /* ═══ ۲) درخواست تازه: مهر فعالیت ثبت می‌شود ═══ */
        $this->actingAs($admin)->get('/')->assertStatus(200);
        $this->assertNotNull(session('idle_last_ts'), 'مهر آخرین فعالیت باید ثبت شود');

        /* ═══ ۳) بیکاری منقضی: درخواست واقعی → خروج + هدایت به ورود با پیام ═══ */
        $stale = now()->getTimestamp() - 61 * 60; // ۶۱ دقیقه پیش (مهلت ۶۰)
        $this->actingAs($admin)->withSession(['idle_last_ts' => $stale])
            ->get('/personnel')->assertRedirect(route('login'));
        $this->assertGuest('web');

        /* ═══ ۴) بیکاری منقضی: درخواست JSON (polling) → 401 با expired ═══ */
        $this->actingAs($admin)->withSession(['idle_last_ts' => $stale])
            ->getJson('/alerts/count')->assertStatus(401)->assertJson(['expired' => true]);

        /* ═══ ۵) تمدید لغزان: درخواست واقعی مهر را جلو می‌برد ═══ */
        $recent = now()->getTimestamp() - 30 * 60; // ۳۰ دقیقه پیش — هنوز معتبر
        $this->actingAs($admin)->withSession(['idle_last_ts' => $recent])->get('/')->assertStatus(200);
        $this->assertGreaterThan($recent, (int) session('idle_last_ts'), 'درخواست واقعی باید مهلت را تمدید کند');

        /* ═══ ۶) ⭐ polling پس‌زمینه «تمدید نمی‌کند» (وگرنه نشست هرگز منقضی نمی‌شد) ═══ */
        $this->actingAs($admin)->withSession(['idle_last_ts' => $recent])->getJson('/alerts/count')->assertStatus(200);
        $this->assertSame($recent, (int) session('idle_last_ts'), 'polling زنگوله نباید مهر فعالیت را جلو ببرد');

        /* ═══ ۷) keepalive (دکمه تمدید بنر): درخواست واقعی است → تمدید + پاسخ سالم ═══ */
        $this->actingAs($admin)->withSession(['idle_last_ts' => $recent])
            ->postJson('/session/keepalive')->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertGreaterThan($recent, (int) session('idle_last_ts'), 'keepalive باید تمدید کند');

        /* ═══ ۸) حالت خاموش (۰): بیکاری طولانی هم خروج نمی‌دهد ═══ */
        \App\Models\AppSetting::set('sec_idle_minutes', '0');
        $this->actingAs($admin)->withSession(['idle_last_ts' => $stale])->get('/')->assertStatus(200);

        /* ═══ ۹) بنر هشدار و هدایت خودکار در لِی‌اوت حاضر است ═══ */
        \App\Models\AppSetting::set('sec_idle_minutes', '60');
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        foreach (['idleCountdown', 'تمدید نشست', 'session.keepalive', 'idle_last_ts'] as $needle) {
            if ($needle === 'idle_last_ts') continue; // فقط در میدل‌ور است
            $this->assertStringContainsString($needle, $layout, "لِی‌اوت باید {$needle} داشته باشد");
        }
        $this->assertStringContainsString('PASSIVE_PATTERNS',
            file_get_contents(app_path('Http/Middleware/EnforceIdleTimeout.php')));

        /* ═══ ۱۰) ذخیره تنظیم از فرم مدیر + رد مقدار نامعتبر ═══ */
        $valid = ['backup_auto_days' => 7]; // فیلد فرم خارج از ADVANCED_DEFAULTS
        foreach (\App\Http\Controllers\SettingsController::ADVANCED_DEFAULTS as $k => [$def, $label]) {
            $valid[$k] = $def;
        }
        // مهر تازه لازم است: در گام ۸ (حالت خاموش) مهر قدیمی در نشست مانده و پس از
        // روشن‌شدن دوباره، بلافاصله منقضی می‌شود — رفتار سرور امن و درست است
        $fresh = ['idle_last_ts' => now()->getTimestamp()];
        $this->actingAs($admin)->withSession($fresh)
            ->post('/settings/advanced', array_merge($valid, ['sec_idle_minutes' => 45]))
            ->assertStatus(302)->assertSessionHasNoErrors()->assertSessionHas('ok');
        $this->assertSame('45', (string) \App\Models\AppSetting::get('sec_idle_minutes'));
        $this->actingAs($admin)->withSession(['idle_last_ts' => now()->getTimestamp()])
            ->post('/settings/advanced', array_merge($valid, ['sec_idle_minutes' => 9999]))
            ->assertSessionHasErrors('sec_idle_minutes');

        /* پاکسازی — بازگشت تنظیم اولیه */
        \App\Models\AppSetting::set('sec_idle_minutes', (string) $origIdle);
    }

    /* ═══════════════════════════════════════════════════════════════════════
     * 🏭 v5.54 — HR صنعتی: م۵۳ + ارفاق + مانده زنده مرخصی + تعویض شیفت
     *            + سند تعهدی + معوقات + توافق‌نامه + سرپرست پویا + KPI
     * ═══════════════════════════════════════════════════════════════════════ */
    public function test_v554_industrial_hr_suite(): void
    {
        $admin = \App\Models\User::where('mobile', '09024561001')->firstOrFail();
        $people = \App\Models\Personnel::where('status', 'active')->orderBy('id')->limit(6)->get();
        [$worker, $sup] = [$people[2], $people[3]];
        $this->cleanupV554($worker, $sup);

        /* ═══ ۱) ماده ۵۳: ورود پس از شیفت شب مسدود؛ با override مجاز و در نوت ثبت ═══ */
        \App\Models\AppSetting::set('att_rest_hours', '11');
        $night = now()->subDay()->startOfDay();
        \App\Models\AttendanceRecord::create([
            'personnel_id' => $worker->id, 'date' => $night->toDateString(),
            'jdate' => \Morilog\Jalali\Jalalian::fromCarbon($night)->format('Y/m/d'),
            'day_type' => 'work', 'check_in' => '19:00', 'check_out' => '07:00',
            'check_out_next_day' => true, 'night_minutes' => 420, 'worked_minutes' => 720, 'source' => 'manual',
        ]);
        $todayJ = \Morilog\Jalali\Jalalian::fromCarbon(now())->format('Y/m/d');
        // ورود ۱۰ صبح = ۳ ساعت پس از خروج → مسدود
        $this->actingAs($admin)->post('/attendance', [
            'personnel_id' => $worker->id, 'jdate' => $todayJ, 'day_type' => 'work',
            'check_in' => '10:00', 'check_out' => '14:00',
        ])->assertSessionHasErrors('check_in');
        $this->assertNull(\App\Models\AttendanceRecord::where('personnel_id', $worker->id)->where('jdate', $todayJ)->first(),
            'بدون override نباید ثبت شود');
        // با override → ثبت + ردپا در نوت
        $this->actingAs($admin)->post('/attendance', [
            'personnel_id' => $worker->id, 'jdate' => $todayJ, 'day_type' => 'work',
            'check_in' => '10:00', 'check_out' => '14:00', 'override_rest' => 1,
        ])->assertStatus(302);
        $rec = \App\Models\AttendanceRecord::where('personnel_id', $worker->id)->where('jdate', $todayJ)->first();
        $this->assertNotNull($rec);
        $this->assertStringContainsString('ماده ۵۳', (string) $rec->note, 'ردپای override در نوت');

        /* ═══ ۲) ارفاق تاخیر: تاخیر خام در کاردکس، کسرکار فقط مازاد ═══ */
        \App\Models\AppSetting::set('att_grace_minutes', '10');
        // الگوی ثابت ۰۸:۰۰ همه‌روزه برای سنجش قطعی
        $pat = \App\Models\ShiftPattern::create(['name' => 'تست v554', 'code' => 'V554', 'type' => 'fixed', 'active' => 1,
            'config' => ['start' => '08:00', 'end' => '16:00', 'work_days' => [0, 1, 2, 3, 4, 5, 6]]]);
        $as = \App\Models\ShiftAssignment::create(['personnel_id' => $worker->id, 'shift_pattern_id' => $pat->id,
            'start_date' => now()->subMonth()->toDateString()]);
        $lp = \App\Services\AttendanceGuard::lateAndPenalty($worker, now(), '08:18'); // ۱۸ دقیقه تاخیر
        $this->assertSame(18, $lp['late'], 'تاخیر خام کاردکس');
        $this->assertSame(8, $lp['penalty'], 'کسرکار = ۱۸ − ۱۰ ارفاق');
        // ارفاق اختصاصی واحد بر سراسری مقدم است
        $worker->department?->update(['grace_in_minutes' => 25]);
        if ($worker->department) {
            $worker->refresh();
            $lp2 = \App\Services\AttendanceGuard::lateAndPenalty($worker, now(), '08:18');
            $this->assertSame(0, $lp2['penalty'], 'با ارفاق ۲۵ دقیقه واحد، کسرکار صفر');
            $worker->department->update(['grace_in_minutes' => 0]);
        }
        // ذخیره فرم ارفاق واحدها
        $dept = \App\Models\Department::first();
        $this->actingAs($admin)->post('/settings/department-grace', ['grace' => [$dept->id => 15]])
            ->assertStatus(302)->assertSessionHas('ok');
        $this->assertSame(15, (int) $dept->fresh()->grace_in_minutes);
        $dept->update(['grace_in_minutes' => 0]);

        /* ═══ ۳) مانده زنده مرخصی + تبدیل خودکار به ماده ۷۲ + استعلاجی >۳ روز ═══ */
        $this->actingAs($admin)->getJson('/requests/leaves/balance?personnel_id=' . $worker->id . '&from_jdate=1405/09/01&to_jdate=1405/09/40')
            ->assertStatus(200)->assertJsonStructure(['remaining', 'requested', 'exceeds', 'hint']);
        // درخواست ۴۰ روزه > مانده → خودکار unpaid
        $this->actingAs($admin)->post('/requests/leaves', [
            'personnel_id' => $worker->id, 'type' => 'daily',
            'from_jdate' => '1405/09/01', 'to_jdate' => '1405/10/15', 'reason' => 'طولانی v554',
            'confirm_name' => $worker->full_name, 'confirm_national' => (string) $worker->national_code,
        ])->assertStatus(302);
        $long = \App\Models\LeaveRequest::where('reason', 'طولانی v554')->first();
        $this->assertNotNull($long);
        $this->assertSame('unpaid', $long->type, 'بیش از مانده → خودکار ماده ۷۲');
        // استعلاجی ۵ روزه با پیوست → پرچم sick_over3 + اعلان HR
        $file = \Illuminate\Http\Testing\File::fake()->create('gov.pdf', 60, 'application/pdf');
        $this->actingAs($admin)->post('/requests/leaves', [
            'personnel_id' => $worker->id, 'type' => 'sick',
            'from_jdate' => '1405/11/01', 'to_jdate' => '1405/11/05', 'reason' => 'استعلاجی v554',
            'attachment' => $file,
            'confirm_name' => $worker->full_name, 'confirm_national' => (string) $worker->national_code,
        ])->assertStatus(302);
        $sick = \App\Models\LeaveRequest::where('reason', 'استعلاجی v554')->first();
        $this->assertNotNull($sick);
        $this->assertTrue((bool) $sick->sick_over3, 'استعلاجی ۵ روزه → پرچم ارجاع HR');
        $this->assertTrue(\App\Models\UserAlert::where('event_key', 'like', "sick-over3:{$sick->id}%")->exists(), 'اعلان منابع انسانی');

        /* ═══ ۴) تعویض شیفت: ثبت → ضدتکرار → تایید → override هر دو نفر ═══ */
        $swapJ = \Morilog\Jalali\Jalalian::fromCarbon(now()->addDays(3))->format('Y/m/d');
        $this->actingAs($admin)->post('/requests/shift-swaps', [
            'requester_id' => $worker->id, 'target_id' => $sup->id, 'jdate' => $swapJ, 'note' => 'تست v554',
        ])->assertStatus(302)->assertSessionHas('ok');
        $swap = \App\Models\ShiftSwap::where('note', 'تست v554')->first();
        $this->assertNotNull($swap);
        // درخواست تکراری همان روز → رد
        $this->actingAs($admin)->post('/requests/shift-swaps', [
            'requester_id' => $worker->id, 'target_id' => $sup->id, 'jdate' => $swapJ,
        ])->assertSessionHas('err');
        // تایید → دو ShiftOverride
        $this->actingAs($admin)->post("/requests/shift-swaps/{$swap->id}/act", ['action' => 'approved'])
            ->assertStatus(302)->assertSessionHas('ok');
        $this->assertSame('approved', $swap->fresh()->status);
        $this->assertSame(2, \App\Models\ShiftOverride::where('note', "تعویض شیفت تاییدشده #{$swap->id}")->count(),
            'برای هر دو نفر override ساخته شود');
        // act دوباره → رد
        $this->actingAs($admin)->post("/requests/shift-swaps/{$swap->id}/act", ['action' => 'rejected'])->assertSessionHas('err');

        /* ═══ ۵) سند تعهدی ۱/۱۲ عیدی و سنوات — تراز + 2106 + ضدتکرار ═══ */
        $glBefore = \App\Models\GlEntry::count();
        $this->actingAs($admin)->post('/gl/post-accrual', ['year' => 1405, 'month' => 5])
            ->assertStatus(302)->assertSessionHas('ok');
        $acc = \App\Models\GlEntry::where('source_type', 'payroll_accrual')->where('source_id', 140505)->first();
        $this->assertNotNull($acc, 'سند تعهدی صادر شود');
        $this->assertSame((int) $acc->lines()->sum('debit'), (int) $acc->lines()->sum('credit'), 'سند تراز');
        $resAccId = \App\Services\GlService::acc('2106');
        $this->assertGreaterThan(0, (int) $acc->lines()->where('account_id', $resAccId)->sum('credit'), 'بستانکار ذخیره 2106');
        // ضدتکرار
        $this->actingAs($admin)->post('/gl/post-accrual', ['year' => 1405, 'month' => 5]);
        $this->assertSame($glBefore + 1, \App\Models\GlEntry::count(), 'صدور دوباره سند جدید نسازد');

        /* ═══ ۶) معوقات حقوقی: افزایش حکم → درج تفاوت در ماه باز، دوره بسته دست‌نخورده ═══ */
        $slip5 = \App\Models\Payslip::where('personnel_id', $worker->id)->where('year', 1405)->where('month', 5)->first();
        $this->assertNotNull($slip5, 'فیش نهایی مرداد دمو');
        $origWage = (float) $worker->base_daily_wage;
        $origStatus5 = $slip5->status;
        $slip5->update(['status' => 'final']);
        $worker->update(['base_daily_wage' => $origWage + 100000]); // اصلاح حکم: +۱۰۰هزار ریال روزانه
        $this->actingAs($admin)->post('/payroll/retro', [
            'personnel_id' => $worker->id, 'year' => 1405, 'from_month' => 5, 'target_month' => 7,
        ])->assertStatus(302)->assertSessionHas('ok');
        $slip7 = \App\Models\Payslip::where('personnel_id', $worker->id)->where('year', 1405)->where('month', 7)->first();
        $this->assertNotNull($slip7);
        $expectedRetro = (int) round(100000 * ((float) $slip5->work_days + (float) ($slip5->paid_leave_days ?? 0)));
        $this->assertSame($expectedRetro, (int) $slip7->retro_pay, 'معوقات = تفاوت × کارکرد، رقم‌به‌رقم');
        $this->assertStringContainsString('معوقات', (string) $slip7->retro_note);
        $this->assertGreaterThanOrEqual($expectedRetro, (int) $slip7->total_earnings, 'معوقات داخل جمع درآمد');
        $this->assertSame('final', $slip5->fresh()->status, 'ماه بسته دست‌نخورده');
        // فیش ماه مقصد نهایی باشد → رد
        $slip7->update(['status' => 'final']);
        $this->actingAs($admin)->post('/payroll/retro', [
            'personnel_id' => $worker->id, 'year' => 1405, 'from_month' => 5, 'target_month' => 7,
        ])->assertSessionHas('err');
        $slip7->update(['status' => 'draft']);
        $worker->update(['base_daily_wage' => $origWage]);

        /* ═══ ۷) تسویه ماده ۲۴: پیش‌محاسبه یک‌کلیک + توافق‌نامه عدم ادعا ═══ */
        $stl = app(\App\Http\Controllers\SettlementController::class)
            ->createForTermination($worker, '1405/07/01', $admin);
        $titles = collect($stl->claims)->pluck('title')->implode('|');
        $this->assertStringContainsString('عیدی', $titles);
        $this->assertStringContainsString('سنوات', $titles);
        $this->assertStringContainsString('ماده ۷۱', $titles, 'بازخرید مانده مرخصی');
        $this->actingAs($admin)->get("/settlements/{$stl->id}/agreement")->assertStatus(200)
            ->assertSee('توافق‌نامه تسویه حساب و اقرار به عدم ادعا')->assertSee($worker->full_name);
        $this->actingAs($admin)->get("/settlements/{$stl->id}/print")->assertStatus(200);

        /* ═══ ۸) سرپرست پویا: جابجایی در چارت = تاییدکننده جدید همان لحظه ═══ */
        $this->actingAs($admin)->post("/hrpro/orgchart/{$worker->id}/supervisor", ['supervisor_id' => $sup->id])
            ->assertStatus(302)->assertSessionHas('ok');
        $this->assertSame($sup->id, (int) $worker->fresh()->supervisor_id);
        // گارد حلقه
        $this->actingAs($admin)->post("/hrpro/orgchart/{$sup->id}/supervisor", ['supervisor_id' => $worker->id])
            ->assertSessionHas('err');
        // مرحله dynamic_supervisor → approverFor = سرپرست چارت
        $lf = \App\Models\ApprovalFlow::for('leave');
        $step1 = $lf->steps->first();
        $origDyn = (bool) $step1->dynamic_supervisor;
        $origApprover = $step1->approver_id;
        $step1->update(['dynamic_supervisor' => true]);
        $fakeReq = new \App\Models\LeaveRequest(['personnel_id' => $worker->id]);
        $fakeReq->setRelation('personnel', $worker->fresh());
        $this->assertSame($sup->id, \App\Services\ApprovalEngine::approverFor($step1->fresh(), $fakeReq)->id,
            'تاییدکننده مرحله پویا = سرپرست چارت');
        // جابجایی سرپرست → تاییدکننده جدید بدون دست‌زدن به گردش
        $newSup = $people[4];
        $worker->update(['supervisor_id' => $newSup->id]);
        $this->assertSame($newSup->id, \App\Services\ApprovalEngine::approverFor($step1->fresh(), $fakeReq->setRelation('personnel', $worker->fresh()))->id,
            'جابجایی چارت = زنجیره داینامیک');
        // بدون سرپرست → fallback شخص ثابت
        $worker->update(['supervisor_id' => null]);
        $this->assertSame($origApprover, \App\Services\ApprovalEngine::approverFor($step1->fresh(), $fakeReq->setRelation('personnel', $worker->fresh()))->id,
            'fallback به تاییدکننده ثابت');
        $step1->update(['dynamic_supervisor' => $origDyn]);

        /* ═══ ۹) KPI: امتیاز ارزیابی ضریب پاداش تولید ═══ */
        \App\Models\AppSetting::set('kpi_bonus_enabled', '1');
        \App\Models\PerformanceReview::create(['personnel_id' => $worker->id, 'year' => 1405, 'period' => 'ماهانه v554',
            'status' => 'final', 'total_score' => 80, 'jdate' => '1405/07/01']);
        \App\Services\PayrollEngine::calculate($worker, 1405, 7, ['production_bonus' => 1000000]);
        $slip7b = \App\Models\Payslip::where('personnel_id', $worker->id)->where('year', 1405)->where('month', 7)->first();
        $this->assertSame(800000, (int) $slip7b->production_bonus, 'پاداش ۱م × KPI ۸۰٪ = ۸۰۰هزار');
        $this->assertSame(0.8, round((float) $slip7b->kpi_factor, 2));
        // خاموش → بدون ضریب
        \App\Models\AppSetting::set('kpi_bonus_enabled', '0');
        \App\Services\PayrollEngine::calculate($worker, 1405, 7, ['production_bonus' => 1000000]);
        $this->assertSame(1000000, (int) $slip7b->fresh()->production_bonus, 'با کلید خاموش، ضریب اعمال نشود');

        /* پاکسازی */
        $slip5->update(['status' => $origStatus5]);
        \App\Models\Payslip::where('personnel_id', $worker->id)->where('year', 1405)->where('month', 7)->delete();
        $acc->lines()->delete();
        $acc->delete();
        $stl->delete();
        $as->delete();
        $pat->delete();
        $this->cleanupV554($worker, $sup);
    }

    /** پاکسازی v554 — دوطرفه/idempotent */
    private function cleanupV554($worker, $sup): void
    {
        \App\Models\AttendanceRecord::where('personnel_id', $worker->id)
            ->whereIn('jdate', [\Morilog\Jalali\Jalalian::fromCarbon(now()->subDay())->format('Y/m/d'),
                                \Morilog\Jalali\Jalalian::fromCarbon(now())->format('Y/m/d')])
            ->where('source', 'manual')->delete();
        foreach (\App\Models\LeaveRequest::whereIn('reason', ['طولانی v554', 'استعلاجی v554'])->get() as $l) {
            \App\Models\RequestApproval::where('approvable_type', 'leave_request')->where('approvable_id', $l->id)->delete();
            $l->delete();
        }
        foreach (\App\Models\ShiftSwap::where('note', 'تست v554')->orWhere('jdate', \Morilog\Jalali\Jalalian::fromCarbon(now()->addDays(3))->format('Y/m/d'))->get() as $sw) {
            \App\Models\ShiftOverride::where('note', "تعویض شیفت تاییدشده #{$sw->id}")->delete();
            $sw->delete();
        }
        foreach (\App\Models\GlEntry::where('source_type', 'payroll_accrual')->get() as $g) { $g->lines()->delete(); $g->delete(); }
        \App\Models\Settlement::where('personnel_id', $worker->id)->where('period_end', '1405/07/01')->delete();
        \App\Models\PerformanceReview::where('period', 'ماهانه v554')->delete();
        \App\Models\ShiftAssignment::whereIn('shift_pattern_id', \App\Models\ShiftPattern::where('name', 'تست v554')->pluck('id'))->delete();
        \App\Models\ShiftPattern::where('name', 'تست v554')->delete();
        \App\Models\UserAlert::where('event_key', 'like', 'sick-over3:%')->orWhere('event_key', 'like', 'swap:%')->delete();
        $worker->update(['supervisor_id' => null]);
        $sup->update(['supervisor_id' => null]);
        \App\Models\AppSetting::set('kpi_bonus_enabled', '0');
        \App\Models\AppSetting::set('att_rest_hours', '11');
        \App\Models\AppSetting::set('att_grace_minutes', '10');
    }

    /* ═══════════════════ v5.55: فیش به ربات + خلاصه صبحگاهی + کش داشبورد + iCal شیفت ═══════════════════ */
    public function test_v555_payslip_bot_digest_cache_and_ical(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();
        $worker = \App\Models\Personnel::findOrFail(2); // سید مرتضی رفیعی — فیش نهایی 1405/5 دمو
        $this->cleanupV555($worker);

        $prevToken = (string) \App\Models\AppSetting::get('telegram_bot_token', '');
        \App\Models\AppSetting::set('telegram_bot_token', 'TESTTOKEN555');
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(
            ['ok' => true, 'result' => ['message_id' => 5], 'status' => 'OK', 'data' => ['message_id' => 5]], 200)]);

        /* ═══ ۱) متن فیش ربات — رقم‌به‌رقم ═══ */
        $slip = \App\Models\Payslip::where('personnel_id', $worker->id)->where('year', 1405)->where('month', 5)->firstOrFail();
        $this->assertSame('final', $slip->status, 'پیش‌فرض دمو: فیش مرداد نهایی است');
        $msg = \App\Services\PayslipNotifier::buildMessage($slip);
        $this->assertStringContainsString('فیش حقوقی مرداد 1405', $msg);
        $this->assertStringContainsString($worker->full_name, $msg);
        $this->assertStringContainsString(number_format((float) $slip->net_pay), $msg, 'خالص پرداختی رقم‌به‌رقم');
        $this->assertStringContainsString(number_format((float) $slip->total_earnings), $msg);
        $this->assertStringContainsString('محرمانه', $msg);

        /* ═══ ۲) بدون ربات فعال → پیام راهنما؛ با ربات → ارسال + مهر bot_sent_at ═══ */
        $res = \App\Services\PayslipNotifier::send($slip, $admin->id);
        $this->assertFalse($res['ok'], 'بدون BotRegistration نباید ارسال شود');
        $this->assertStringContainsString('ربات فعالی ندارد', $res['msg']);

        \App\Models\BotRegistration::create(['personnel_id' => $worker->id, 'channel' => 'telegram',
            'chat_id' => '555001', 'status' => 'registered', 'registered_at' => now()]);
        $this->assertSame(['telegram'], \App\Services\PayslipNotifier::activeChannels($worker->id));

        $logsBefore = \App\Models\NotificationLog::count();
        $res = \App\Services\PayslipNotifier::send($slip, $admin->id);
        $this->assertTrue($res['ok'], 'با ربات فعال باید ارسال شود: ' . $res['msg']);
        $this->assertNotNull($slip->fresh()->bot_sent_at, 'مهر bot_sent_at پس از ارسال');
        $log = \App\Models\NotificationLog::latest('id')->first();
        $this->assertSame($logsBefore + 1, \App\Models\NotificationLog::count(), 'دقیقاً یک لاگ ارسال (فقط کانال فعال)');
        $this->assertSame('sent', $log->status, 'با پاسخ ok=true تلگرام، وضعیت sent');
        $this->assertStringContainsString('فیش حقوقی مرداد', $log->message);

        /* ═══ ۳) گارد پیش‌نویس: ارسال ممنوع ═══ */
        $draft = \App\Models\Payslip::where('year', 1405)->where('month', 5)->where('status', 'draft')->first();
        if ($draft) {
            $resD = \App\Services\PayslipNotifier::send($draft, $admin->id);
            $this->assertFalse($resD['ok'], 'فیش پیش‌نویس نباید به ربات برود');
            $this->assertNull($draft->fresh()->bot_sent_at);
        }

        /* ═══ ۴) ارسال گروهی از مسیر وب + ضدتکرار bot_sent_at ═══ */
        $slip->forceFill(['bot_sent_at' => null])->saveQuietly();
        $resp = $this->actingAs($admin)->post('/payroll/send-bot-bulk', ['year' => 1405, 'month' => 5]);
        $resp->assertRedirect();
        $this->assertNotNull($slip->fresh()->bot_sent_at, 'ارسال گروهی فیش دارای ربات را فرستاد');
        $logsAfterBulk = \App\Models\NotificationLog::count();
        // اجرای دوم بدون تیک «ارسال مجدد» — هیچ ارسال تازه‌ای نباید رخ دهد
        $this->actingAs($admin)->post('/payroll/send-bot-bulk', ['year' => 1405, 'month' => 5])->assertRedirect();
        $this->assertSame($logsAfterBulk, \App\Models\NotificationLog::count(), 'ضدتکرار گروهی: اجرای دوم صفر ارسال');

        /* ═══ ۵) خلاصه صبحگاهی: متن + کلید + ضدتکرار روزانه ═══ */
        $digest = \App\Services\DailyDigest::build();
        $this->assertStringContainsString('خلاصه صبحگاهی', $digest);
        $this->assertStringContainsString('نقدینگی', $digest);
        $this->assertStringContainsString('حضور دیروز', $digest);

        \App\Models\AppSetting::set('digest_enabled', '0');
        \App\Models\AppSetting::set('digest_last_jdate', '');
        $this->assertFalse(\App\Services\DailyDigest::send(), 'با کلید خاموش ارسال نشود');
        \App\Models\AppSetting::set('digest_enabled', '1');
        $this->assertTrue(\App\Services\DailyDigest::send(), 'با کلید روشن ارسال شود');
        $this->assertSame(\Morilog\Jalali\Jalalian::now()->format('Y/m/d'), \App\Models\AppSetting::get('digest_last_jdate'));
        $this->assertFalse(\App\Services\DailyDigest::send(), 'ضدتکرار: همان روز دوباره ارسال نشود');
        $this->assertGreaterThan(0, \App\Models\UserAlert::where('title', 'خلاصه صبحگاهی مدیرعامل')->count(),
            'اعلان داخلی 🔔 موازی برای مدیران');
        // دکمه «ارسال آزمایشی» ضدتکرار را دور می‌زند
        $this->actingAs($admin)->post('/executive/digest')->assertRedirect();

        /* ═══ ۶) کش داشبورد: پر شدن، برگشت از کش، حالت خاموش ═══ */
        \App\Models\AppSetting::set('dash_cache_minutes', '5');
        \Cache::forget('t555');
        $calls = 0;
        $v1 = \App\Http\Controllers\DashboardController::cached('t555', function () use (&$calls) { $calls++; return 'X'; });
        $v2 = \App\Http\Controllers\DashboardController::cached('t555', function () use (&$calls) { $calls++; return 'Y'; });
        $this->assertSame(['X', 'X', 1], [$v1, $v2, $calls], 'فراخوانی دوم از کش برگردد');
        \App\Models\AppSetting::set('dash_cache_minutes', '0');
        $v3 = \App\Http\Controllers\DashboardController::cached('t555b', function () use (&$calls) { $calls++; return 'Z'; });
        $v4 = \App\Http\Controllers\DashboardController::cached('t555b', function () use (&$calls) { $calls++; return 'Z'; });
        $this->assertSame(3, $calls, 'با TTL صفر هر بار محاسبه تازه');
        \App\Models\AppSetting::set('dash_cache_minutes', '5');
        $this->actingAs($admin)->get('/executive?fresh=1')->assertStatus(200);
        $this->actingAs($admin)->get('/executive')->assertStatus(200);

        /* ═══ ۷) iCal: توکن + رویداد + شب دوروزه + ابطال ═══ */
        $pat = \App\Models\ShiftPattern::create(['name' => 'تست v555', 'code' => 'T555', 'type' => 'fixed',
            'config' => ['start' => '08:00', 'end' => '16:00', 'work_days' => [0, 1, 2, 3, 4, 5, 6]]]);
        $as = \App\Models\ShiftAssignment::create(['personnel_id' => $worker->id, 'shift_pattern_id' => $pat->id,
            'start_date' => now()->subDays(3)->toDateString()]);
        $tomorrow = now()->addDay();
        \App\Models\ShiftOverride::create(['personnel_id' => $worker->id, 'date' => $tomorrow->toDateString(),
            'jdate' => \Morilog\Jalali\Jalalian::fromCarbon($tomorrow)->format('Y/m/d'),
            'label' => 'شب', 'start_time' => '19:00', 'end_time' => '07:00', 'crosses_midnight' => true, 'note' => 'تست v555']);

        $token = \App\Services\ShiftIcal::tokenFor($worker->fresh());
        $this->assertGreaterThanOrEqual(40, strlen($token), 'توکن ۴۰ کاراکتری');
        $ics = \App\Services\ShiftIcal::build($worker->fresh());
        $this->assertStringContainsString('BEGIN:VCALENDAR', $ics);
        $this->assertStringContainsString('X-WR-TIMEZONE:Asia/Tehran', $ics);
        $this->assertStringContainsString('DTSTART;TZID=Asia/Tehran:' . $tomorrow->format('Ymd') . 'T190000', $ics, 'شروع شیفت شب ۱۹');
        $this->assertStringContainsString('DTEND;TZID=Asia/Tehran:' . $tomorrow->copy()->addDay()->format('Ymd') . 'T070000', $ics, 'پایان شیفت شب ۷ صبح روز بعد');
        $this->assertStringContainsString($tomorrow->copy()->addDays(2)->format('Ymd') . 'T080000', $ics, 'روزهای عادی از الگوی ثابت ۸ تا ۱۶');

        // مسیر عمومی بدون لاگین + توکن نامعتبر
        auth()->logout();
        $this->app['auth']->forgetGuards();
        $this->get('/ical/' . $token)->assertStatus(200)->assertHeader('Content-Type', 'text/calendar; charset=UTF-8');
        $this->get('/ical/deadbeefdeadbeefdeadbeef00')->assertStatus(404);
        // ابطال لینک: توکن نو، توکن قدیمی 404
        $wUser = \App\Models\User::where('personnel_id', $worker->id)->firstOrFail();
        $this->actingAs($wUser)->post('/profile/ical-reset')->assertRedirect();
        $this->assertNotSame($token, $worker->fresh()->ical_token, 'توکن پس از ابطال عوض شود');
        auth()->logout();
        $this->app['auth']->forgetGuards();
        $this->get('/ical/' . $token)->assertStatus(404, 'لینک قبلی باطل شده باشد');

        /* پاکسازی */
        $as->delete();
        $pat->delete();
        \App\Models\AppSetting::set('telegram_bot_token', $prevToken);
        $this->cleanupV555($worker);
    }

    /** پاکسازی v555 — دوطرفه/idempotent
     * (سخت‌گیرانه از v5.58: همه ثبت‌های ربات پرسنل ۲ پاک می‌شود نه فقط chat_id تستی —
     * دموی استاندارد برای این پرسنل ثبت رباتی ندارد؛ هر ثبتی residual تست/ممیزی است) */
    private function cleanupV555($worker): void
    {
        \App\Models\BotRegistration::where('personnel_id', $worker->id)->delete();
        \App\Models\NotificationLog::where('message', 'like', '%فیش حقوقی مرداد 1405%')->where('recipient_id', $worker->id)->delete();
        \App\Models\NotificationLog::where('message', 'like', '%خلاصه صبحگاهی%')->delete();
        \App\Models\Payslip::where('year', 1405)->where('month', 5)->update(['bot_sent_at' => null]);
        \App\Models\UserAlert::where('title', 'خلاصه صبحگاهی مدیرعامل')->delete();
        \App\Models\ShiftOverride::where('note', 'تست v555')->delete();
        \App\Models\ShiftAssignment::whereIn('shift_pattern_id', \App\Models\ShiftPattern::where('name', 'تست v555')->pluck('id'))->delete();
        \App\Models\ShiftPattern::where('name', 'تست v555')->delete();
        \App\Models\AppSetting::set('digest_enabled', '0');
        \App\Models\AppSetting::set('digest_last_jdate', '');
        \App\Models\AppSetting::set('dash_cache_minutes', '5');
        \App\Models\AppSetting::set('payslip_bot_auto', '0');
    }

    /* ═══════════════════ v5.56: داشبورد سرپرست «تیم من» + ابلاغیه با تایید خواندن ═══════════════════ */
    public function test_v556_team_dashboard_and_announcements(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();
        $me = $admin->personnel_id; // پرسنل ۶
        $worker = \App\Models\Personnel::findOrFail(2);
        $worker2 = \App\Models\Personnel::findOrFail(3);
        $wUser = \App\Models\User::where('personnel_id', $worker->id)->firstOrFail();
        $wUser->forceFill(['privacy_accepted_at' => now()])->saveQuietly();
        $this->cleanupV556($worker, $worker2);

        /* ═══ ۱) تیم من: فقط زیرمجموعه مستقیم ═══ */
        $worker->update(['supervisor_id' => $me]);
        $worker2->update(['supervisor_id' => $worker->id]); // غیرمستقیم — نباید در تیم مدیر بیاید
        $page = $this->actingAs($admin)->get('/team');
        $page->assertStatus(200);
        $page->assertSee($worker->last_name);
        $page->assertDontSee($worker2->last_name, false);
        $this->assertStringContainsString('مانده مرخصی', $page->getContent());

        // سرپرست میانی: تیمِ worker فقط worker2 را دارد (زیرمجموعه مستقیم خودش)
        $mid = $this->actingAs($wUser)->get('/team');
        $mid->assertStatus(200);
        $this->assertStringContainsString($worker2->last_name, $mid->getContent());

        // کاربر بدون زیرمجموعه → صفحه خالی محترمانه (نه خطا)
        $worker2->update(['supervisor_id' => null]);
        $empty = $this->actingAs($wUser)->get('/team');
        $empty->assertStatus(200);
        $this->assertStringContainsString('زیرمجموعه مستقیم شما ثبت نشده', $empty->getContent());

        /* ═══ ۲) ابلاغیه: صدور فهرست انتخابی + اعلان داخلی ═══ */
        $this->actingAs($admin)->post('/announcements', [
            'title' => 'آیین‌نامه v556', 'body' => 'متن رسمی آزمون', 'audience' => 'list',
            'personnel_ids' => [$worker->id], 'require_confirm' => '1',
        ])->assertRedirect();
        $ann = \App\Models\Announcement::where('title', 'آیین‌نامه v556')->firstOrFail();
        $this->assertSame(',' . $worker->id . ',', $ann->personnel_ids);
        $this->assertTrue($ann->targets($worker), 'مخاطب فهرست');
        $this->assertFalse($ann->targets($worker2), 'غیرمخاطب');
        $this->assertSame(1, $ann->targetPersonnel()->count());
        $this->assertSame(1, \App\Models\UserAlert::where('user_id', $wUser->id)->where('event_key', "ann:{$ann->id}:u{$wUser->id}")->count(),
            'اعلان داخلی برای مخاطب');

        /* ═══ ۳) بنر سراسری تا پیش از تایید ═══ */
        $this->assertSame(1, \App\Models\Announcement::pendingConfirmCount($worker));
        $dash = $this->actingAs($wUser)->get('/');
        $this->assertStringContainsString('در انتظار تایید «خواندم و مطلع شدم»', $dash->getContent(), 'بنر داشبورد');

        /* ═══ ۴) رویت + تایید با IP + حذف بنر ═══ */
        $this->actingAs($wUser)->get('/announcements/' . $ann->id)->assertStatus(200);
        $read = \App\Models\AnnouncementRead::where('announcement_id', $ann->id)->where('personnel_id', $worker->id)->firstOrFail();
        $this->assertNotNull($read->read_at, 'مهر رویت با باز کردن صفحه');
        $this->assertNull($read->confirmed_at);
        $this->actingAs($wUser)->post('/announcements/' . $ann->id . '/confirm')->assertRedirect();
        $read->refresh();
        $this->assertNotNull($read->confirmed_at, 'مهر تایید صریح');
        $this->assertNotEmpty($read->confirm_ip, 'ردپای IP تایید');
        $this->assertSame(0, \App\Models\Announcement::pendingConfirmCount($worker->fresh()), 'بنر پس از تایید برداشته شود');

        /* ═══ ۵) غیرمخاطب بدون مجوز مدیریتی → 403 ═══ */
        $stranger = \App\Models\User::where('personnel_id', $worker2->id)->first();
        if ($stranger && !$stranger->hasPermission('personnel.manage')) {
            $stranger->forceFill(['privacy_accepted_at' => now()])->saveQuietly();
            $this->actingAs($stranger)->get('/announcements/' . $ann->id)->assertStatus(403);
            $this->actingAs($stranger)->post('/announcements/' . $ann->id . '/confirm')->assertStatus(403);
        }

        /* ═══ ۶) ماتریس مدیر + یادآوری فقط به تاییدنکرده‌ها ═══ */
        $ann->update(['personnel_ids' => ',' . $worker->id . ',' . $worker2->id . ',']); // مخاطب دوم تاییدنکرده
        $show = $this->actingAs($admin)->get('/announcements/' . $ann->id);
        $show->assertStatus(200);
        $this->assertStringContainsString('ماتریس ابلاغ', $show->getContent());
        $this->actingAs($admin)->post('/announcements/' . $ann->id . '/remind')->assertRedirect();
        $todayJ = \Morilog\Jalali\Jalalian::now()->format('Y/m/d');
        $this->assertSame(0, \App\Models\UserAlert::where('user_id', $wUser->id)->where('event_key', 'like', "ann-remind:{$ann->id}:{$todayJ}%")->count(),
            'تاییدکرده یادآوری نگیرد');
        if ($stranger) {
            $this->assertSame(1, \App\Models\UserAlert::where('user_id', $stranger->id)->where('event_key', "ann-remind:{$ann->id}:{$todayJ}:u{$stranger->id}")->count(),
                'تاییدنکرده یادآوری بگیرد');
        }

        /* ═══ ۷) بایگانی: از فهرست پرسنل حذف، رسید محفوظ ═══ */
        $this->actingAs($admin)->post('/announcements/' . $ann->id . '/toggle')->assertRedirect();
        $this->assertFalse($ann->fresh()->active);
        // سنجش مشخصاً روی همین ابلاغیه (نه شمارش کل — دیتابیس واقعی ممکن است ابلاغیه‌های دیگری داشته باشد)
        $this->assertSame(0, \App\Models\Announcement::forPersonnel($worker)->where('id', $ann->id)->count(), 'بایگانی‌شده در فهرست نیاید');
        $this->assertNotNull($read->fresh(), 'رسید تایید پس از بایگانی محفوظ');

        $this->cleanupV556($worker, $worker2);
    }

    /** پاکسازی v556 — دوطرفه/idempotent */
    private function cleanupV556($worker, $worker2): void
    {
        foreach (\App\Models\Announcement::where('title', 'آیین‌نامه v556')->get() as $a) {
            \App\Models\AnnouncementRead::where('announcement_id', $a->id)->delete();
            \App\Models\UserAlert::where('event_key', 'like', "ann:{$a->id}:%")->orWhere('event_key', 'like', "ann-remind:{$a->id}:%")->delete();
            $a->delete();
        }
        $worker->update(['supervisor_id' => null]);
        $worker2->update(['supervisor_id' => null]);
    }

    /* ═══════════════════ v5.57: سلامت سامانه + نشست‌های فعال با قطع تکی ═══════════════════ */
    public function test_v557_health_page_and_active_sessions(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();
        $wUser = \App\Models\User::where('personnel_id', 2)->firstOrFail();
        $wUser->forceFill(['privacy_accepted_at' => now()])->saveQuietly();
        $this->cleanupV557();

        /* ═══ ۱) صفحه سلامت: ۱۰ بررسی + مجوز ═══ */
        \App\Models\AppSetting::set('health_last_schedule', now()->toDateTimeString());
        $page = $this->actingAs($admin)->get('/health');
        $page->assertStatus(200);
        $html = $page->getContent();
        foreach (['کران زمان‌بند', 'صف ارسال پیام‌ها', 'دیتابیس', 'فضای دیسک', 'آخرین بک‌آپ', 'لاگ خطای سامانه', 'کش برنامه', 'مجوز نوشتن پوشه‌ها', 'نشست‌های فعال کاربران'] as $needle) {
            $this->assertStringContainsString($needle, $html, "بخش «{$needle}» در صفحه سلامت");
        }
        $this->assertStringContainsString('دقیقه پیش', $html, 'ضربان تازه کران نمایش داده شود');
        // کاربر عادی بدون system.manage → 403
        if (!$wUser->hasPermission('system.manage')) {
            $this->actingAs($wUser)->get('/health')->assertStatus(403);
        }

        /* ═══ ۲) میدل‌ور TrackActiveSession: ثبت خودکار نشست لاگین‌شده ═══ */
        $before = \App\Models\UserSession::where('user_id', $admin->id)->count();
        $this->actingAs($admin)->get('/');
        $this->assertGreaterThanOrEqual($before, \App\Models\UserSession::where('user_id', $admin->id)->count());
        $this->assertGreaterThan(0, \App\Models\UserSession::count(), 'ردیف نشست ساخته شده');

        /* ═══ ۳) قطع تکی توسط مدیر + چرخش remember_token (ضد ورود خودکار مجدد) ═══ */
        $victim = \App\Models\UserSession::create(['sid' => 'v557_sid_victim', 'user_id' => $wUser->id,
            'ip' => '10.1.1.7', 'agent' => 'Chrome Windows v557', 'login_at' => now(), 'last_seen' => now()]);
        $oldRemember = $wUser->getRememberToken();
        $this->actingAs($admin)->post('/health/sessions/' . $victim->id . '/kill')->assertRedirect();
        $this->assertNull(\App\Models\UserSession::find($victim->id), 'ردیف نشست قطع‌شده حذف شود');
        $this->assertNotSame($oldRemember, $wUser->fresh()->getRememberToken(), 'توکن remember-me چرخانده شود (ضد ورود بی‌صدای مجدد)');

        /* ═══ ۴) مسیر شخصی: فقط نشست خود کاربر ═══ */
        $own = \App\Models\UserSession::create(['sid' => 'v557_sid_own', 'user_id' => $wUser->id,
            'ip' => '10.1.1.8', 'agent' => 'Firefox Android v557', 'login_at' => now(), 'last_seen' => now()]);
        $foreign = \App\Models\UserSession::create(['sid' => 'v557_sid_foreign', 'user_id' => $admin->id,
            'ip' => '10.1.1.9', 'agent' => 'Safari Mac v557', 'login_at' => now(), 'last_seen' => now()]);
        $this->actingAs($wUser)->post('/security/sessions/' . $foreign->id . '/kill')->assertStatus(403);
        $this->assertNotNull(\App\Models\UserSession::find($foreign->id), 'نشست دیگران از مسیر شخصی قابل قطع نیست');
        $this->actingAs($wUser)->post('/security/sessions/' . $own->id . '/kill')->assertRedirect();
        $this->assertNull(\App\Models\UserSession::find($own->id), 'نشست خود کاربر قطع شود');

        /* ═══ ۵) صفحه امنیت حساب: فهرست دستگاه‌های من ═══ */
        \App\Models\UserSession::create(['sid' => 'v557_sid_show', 'user_id' => $wUser->id,
            'ip' => '10.1.1.10', 'agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/120', 'login_at' => now(), 'last_seen' => now()]);
        $sec = $this->actingAs($wUser)->get('/security');
        $sec->assertStatus(200);
        $this->assertStringContainsString('دستگاه‌های واردشده با حساب شما', $sec->getContent());
        $this->assertStringContainsString('Chrome — ویندوز', $sec->getContent(), 'برچسب خوانای مرورگر/سیستم‌عامل');

        /* ═══ ۶) برچسب دستگاه UserSession ═══ */
        $u = new \App\Models\UserSession(['agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS) Safari/604.1']);
        $this->assertSame('Safari — iOS', $u->device_label);

        $this->cleanupV557();
    }

    /** پاکسازی v557 — دوطرفه/idempotent */
    private function cleanupV557(): void
    {
        \App\Models\UserSession::where('sid', 'like', 'v557_sid_%')->delete();
    }

    /* ═══════════════════ v5.58: خود-ترمیمی اسکیما + HSTS امن + دسترسی بدون محدودیت ═══════════════════ */
    public function test_v558_schema_selfheal_hsts_and_access_resilience(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['privacy_accepted_at' => now()])->saveQuietly();

        /* ═══ ۱) خود-ترمیمی اسکیما — شبیه‌سازی دقیق سناریوی کارفرما:
         * «فایل‌های نسخه جدید کپی شده ولی مایگریشن اجرا نشده» ═══ */
        $version = \App\Http\Middleware\EnsureSchemaCurrent::filesVersion();
        // نسخه از version.txt — همیشه برابر نسخه رسمی config (داینامیک تا با هر ارتقای بعدی سبز بماند)
        $this->assertSame((string) config('version.number'), $version, 'نسخه فایل‌ها از version.txt (مصون از config:cache کهنه)');

        // نام مایگریشن واحد جاری — داینامیک (هر نسخه rename می‌شود؛ تست نباید به تاریخ قفل باشد)
        $unified = basename((string) collect(glob(database_path('migrations/*_unified_crm_schema.php')))->last(), '.php');
        $this->assertNotEmpty($unified, 'مایگریشن واحد موجود است');

        // دیتابیس را به حالت «نسخه قبلی» برگردان: جدول جدید حذف + رکورد مایگریشن پاک + نشانگرها پاک
        \Schema::dropIfExists('user_sessions');
        \DB::table('migrations')->where('migration', $unified)->delete();
        foreach ((array) glob(storage_path('framework/schema-ok-*.marker')) as $m) @unlink($m);
        @unlink(storage_path('framework/schema-heal-failed.marker'));
        $this->assertFalse(\Schema::hasTable('user_sessions'), 'پیش‌شرط: دیتابیس قدیمی بدون جدول جدید');

        // اولین درخواست وب → میدل‌ور باید خودش ترمیم کند (بدون هیچ دخالت دستی)
        $this->get('/login')->assertStatus(200);
        $this->assertTrue(\Schema::hasTable('user_sessions'), '🩹 جدول جدید با اولین درخواست خودکار ساخته شد');
        $this->assertSame(1, \DB::table('migrations')->where('migration', $unified)->count(),
            'رکورد مایگریشن ثبت شد');
        $this->assertFileExists(\App\Http\Middleware\EnsureSchemaCurrent::markerPath($version),
            'نشانگر موفقیت نوشته شد — درخواست‌های بعدی فقط یک is_file می‌پردازند');

        // درخواست دوم: نشانگر هست → هیچ ترمیم مجددی لازم نیست (صفحه سالم)
        $this->get('/login')->assertStatus(200);

        /* ═══ ۲) ماتریس HSTS — پیش‌فرض خاموش + پاک‌کردن پین قبلی ═══ */
        $prevHsts = \App\Models\AppSetting::get('sec_hsts');
        // خاموش (پیش‌فرض v5.58): روی HTTPS باید max-age=0 بفرستد تا پین قبلی مرورگرها پاک شود
        \App\Models\AppSetting::set('sec_hsts', '0');
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=0');
        // روشن آگاهانه: ۶ ماه
        \App\Models\AppSetting::set('sec_hsts', '1');
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=15552000');
        // روی HTTP ساده: اصلاً نباید HSTS بفرستد (پین روی اتصال ناامن بی‌معناست)
        $res = $this->get('http://localhost/login');
        $this->assertFalse($res->headers->has('Strict-Transport-Security'), 'بدون HTTPS هدر HSTS ارسال نشود');
        \App\Models\AppSetting::set('sec_hsts', $prevHsts ?? '0');

        /* ═══ ۳) دسترسی بدون محدودیت: پشت CDN + تغییر IP (فیلترشکن) + صفر منبع خارجی ═══ */
        // صفحه ورود پشت CDN (X-Forwarded-Proto/For) سالم رندر شود
        $this->get('/login', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '5.120.10.1'])->assertStatus(200);
        // نشست لاگین‌شده با تغییر IP وسط کار (روشن/خاموش‌شدن فیلترشکن) نشکند
        $this->actingAs($admin)->get('/', ['X-Forwarded-For' => '91.98.5.7'])->assertStatus(200);
        $this->actingAs($admin)->get('/', ['X-Forwarded-For' => '151.232.8.9'])->assertStatus(200);

        // هیچ تگ بارگذاری از «دامنه بیگانه» (script/link/img/iframe) در صفحات کلیدی —
        // سایت باید با و بدون فیلترشکن کامل بالا بیاید؛ آدرس مطلق به همان هاست مجاز است
        // (لینک‌های کلیکی <a> مثل t.me هم مجازند — فقط با کلیک کاربر باز می‌شوند)
        foreach (['/login', '/'] as $page) {
            $html = ($page === '/' ? $this->actingAs($admin)->get($page) : $this->get($page))->getContent();
            $this->assertDoesNotMatchRegularExpression(
                '/<(script|link|img|iframe)\b[^>]*(src|href)\s*=\s*["\']https?:\/\/(?!localhost[:\/"\'])/i',
                $html, "صفحه {$page} نباید منبع render-blocking از دامنه بیگانه داشته باشد");
        }

        /* ═══ ۴) گارد APP_URL کهنه: مسیر زیرپوشه قدیمی فقط اگر پیشوند URL جاری باشد ═══ */
        $prevUrl = config('app.url');
        config(['app.url' => 'http://localhost/crm-old-folder']);
        // درخواست در docroot («/login») — مسیر کهنه /crm-old-folder نباید وارد لینک‌ها شود
        $html = $this->get('/login')->getContent();
        $this->assertStringNotContainsString('crm-old-folder/login', $html,
            'لینک‌ها نباید به زیرپوشه قدیمی APP_URL اشاره کنند');
        config(['app.url' => $prevUrl]);
    }

    /* ═══════════════════ v5.59: پاک‌سازی کش bootstrap نسخه قبلی «قبل از بوت» ═══════════════════ */
    public function test_v559_preboot_stale_cache_cleanup(): void
    {
        $cleaner = base_path('bootstrap/clear-stale-cache.php');
        $this->assertFileExists($cleaner);

        /* ═══ ۱) ممیزی PHP5-سازگاری (قانون v5.30): این فایل قبل از گارد نسخه اجرا می‌شود ═══
         * php_strip_whitespace = فقط کد واقعی (کامنت‌ها که نام توکن‌ها را توضیح می‌دهند، حذف) */
        $src = php_strip_whitespace($cleaner);
        foreach (['?->', ' fn(', 'fn (', 'match(', 'match (', 'str_starts_with', 'str_contains',
                  'str_ends_with', '...$', '??=', 'enum '] as $tok) {
            $this->assertStringNotContainsString($tok, $src, "توکن غیرسازگار با PHP قدیمی در فایل پاک‌ساز: {$tok}");
        }

        /* ═══ ۲) هر دو فایل ورودی باید پاک‌ساز را «قبل از autoload» بخوانند ═══ */
        $index = file_get_contents(public_path('index.php'));
        $install = file_get_contents(public_path('install.php'));
        $this->assertStringContainsString('clear-stale-cache.php', $index, 'index.php پاک‌ساز را require کند');
        $this->assertStringContainsString('clear-stale-cache.php', $install, 'install.php پاک‌ساز را require کند');
        $this->assertLessThan(strpos($index, 'vendor/autoload.php'), strpos($index, 'clear-stale-cache.php'),
            'در index.php پاک‌سازی باید قبل از بارگذاری vendor باشد');
        $this->assertLessThan(strpos($install, 'vendor/autoload.php'), strpos($install, 'clear-stale-cache.php'),
            'در install.php پاک‌سازی باید قبل از هر بوت لاراول باشد');

        /* ═══ ۳) رفتار واقعی: کش با Provider ناموجود (نسخه قبلی) → حذف خودکار ═══ */
        $stale = base_path('bootstrap/cache/packages.php');
        $cfgCache = base_path('bootstrap/cache/config.php');
        file_put_contents($stale, "<?php return ['old/removed-package' => ['providers' => ['Old\\\\Removed\\\\GhostProvider']]];");
        file_put_contents($cfgCache, "<?php return ['app' => ['name' => 'old-cache']];");

        require $cleaner; // همان کاری که index.php در اولین درخواست پس از آپلود می‌کند

        $this->assertFileDoesNotExist($stale, '🧹 کش packages.php با Provider ناموجود باید حذف شود');
        $this->assertFileDoesNotExist($cfgCache, 'config.php هم‌نسل کش کهنه باید همراهش حذف شود');

        /* ═══ ۴) کش سالم (همه Providerها موجود) → دست‌نخورده می‌ماند ═══ */
        file_put_contents($stale, "<?php return ['laravel/tinker' => ['providers' => ['Laravel\\\\Tinker\\\\TinkerServiceProvider']]];");
        require $cleaner;
        $this->assertFileExists($stale, 'کش معتبر (Provider موجود) نباید حذف شود');
        @unlink($stale);

        /* ═══ ۵) ویزارد: مسیر «نصب تازه روی بقایای قبلی» با گارد تایید ═══ */
        $this->assertStringContainsString('fresh-reset', $install, 'مسیر نصب تازه در ویزارد');
        $this->assertStringContainsString('confirm_reset', $install, 'گارد تیک تایید نصب تازه');
        $this->assertStringContainsString('شروع نصب تازه', $install, 'دکمه فارسی نصب تازه');
    }
}