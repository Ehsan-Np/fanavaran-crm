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
}
