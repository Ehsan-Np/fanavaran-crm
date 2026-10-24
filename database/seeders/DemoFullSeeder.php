<?php

namespace Database\Seeders;

use App\Models\Personnel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Morilog\Jalali\Jalalian;

/**
 * ═══════════════════════════════════════════════════════════════
 *  سیدر تکمیلی دمو — پوشش ۱۰۰٪ بخش‌های سامانه برای تست جامع
 * ═══════════════════════════════════════════════════════════════
 *  بخش‌هایی که در دموی پایه خالی/کم بودند را پر می‌کند:
 *  درخواست‌های وام/مساعده در گردش تایید، مرخصی‌های همه انواع قانونی،
 *  ماموریت با هزینه، تنخواه (شارژ + هزینه در همه وضعیت‌ها)، تسک‌ها،
 *  یادداشت‌ها، نامه رسمی سربرگ‌دار + امضا، کارتابل داخلی غنی،
 *  فاکتور معمولی/رسمی + زنجیره مودیان، گواهی اشتغال، تعمیرات دستگاه،
 *  کاردکس انبار، واریزی صیادان، ترددهای GPS (سالم + مشکوک)،
 *  گفتگوهای چت چندنفره، مشتریان و صورتجلسات حمل متعدد.
 *
 *  idempotent: اجرای دوباره داده تکراری نمی‌سازد (کلیدهای یکتا/شرط وجود).
 */
class DemoFullSeeder extends Seeder
{
    private int $jy;
    private int $jm;
    private $now;

    public function run(): void
    {
        $this->now = Jalalian::now();
        $this->jy = $this->now->getYear();
        $this->jm = $this->now->getMonth();

        $this->moneyRequests();
        $this->leaveAllTypes();
        $this->missions();
        $this->pettyCash();
        $this->tasksAndNotes();
        $this->officialLetters();
        $this->correspondence();
        $this->invoicesAndMoadian();
        $this->certificates();
        $this->machineRepairs();
        $this->warehouseKardex();
        $this->fishermanPayments();
        $this->gpsCheckins();
        $this->chatConversations();
        $this->customersAndShipments();
        $this->ntswOrders();
        $this->v518Showcase();   // 🚀 دموی امکانات v5.13 تا v5.18 (شرح وظایف/بانک/نرخ بازه‌ای/انبارگردانی/PM/قالب نامه/GL)
        $this->v521Showcase();   // 🏭 دموی v5.21: تولید/QC/چک/دارایی/ارزیابی/HSE/سرنخ/پیش‌فاکتور
        $this->v523Showcase();   // 💰 دموی v5.23: سایر سطوح مزدی با ماهیت مالیاتی متفاوت
        $this->v527Showcase();   // 🎯 دموی جامع v5.22 تا v5.26: QC کامل/چک‌لیست دستگاه/قطعات مشترک/اسناد فنی/بانک انواع مزایا/فرم نامنویسی/سرویس PM با اطلاع‌رسانی
        $this->v531Showcase();   // 💼 دموی v5.31: صورتحساب بانکی تنخواه با تفکیک نوع + هزینه سرجمع با ریز اقلام

        $this->command?->info('✓ DemoFullSeeder — دیتای کامل تست همه بخش‌ها ساخته شد.');
    }

    /* ═══════════ (v5.27) دموی جامع امکانات v5.22 تا v5.26 ═══════════ */
    /* ═══════════ (v5.31) دموی تنخواه پیشرفته: صورتحساب بانکی + هزینه سرجمع ═══════════ */
    private function v531Showcase(): void
    {
        $fund = \App\Models\PettyCashFund::first();
        if (!$fund) return;
        if (\App\Models\BankStatement::where('fund_id', $fund->id)->exists()) return; // idempotent

        $jy = $this->jy;
        $jm = max(1, $this->jm - 1); // ماه قبل — تراکنش‌های نمونه
        $mk = fn (int $d) => sprintf('%d/%02d/%02d', $jy, $jm, $d);

        $st = \App\Models\BankStatement::create([
            'bank_name' => 'بانک رفاه کارگران', 'holder_name' => $fund->holder->full_name ?? 'تنخواه‌دار',
            'account_no' => '12441740', 'account_type' => 'پس انداز',
            'from_jdate' => $mk(1), 'to_jdate' => $mk(28),
            'original_name' => 'صورتحساب-تنخواه-دمو.csv', 'format' => 'csv', 'fund_id' => $fund->id,
        ]);

        $samples = [
            // [روز, شرح, برداشت, واریز]
            [2, 'خرید ازپایانه بانک  به پرداخت ملت      ش·پ100001 — پمپ بنزین جاسک', 2500000, 0],
            [5, 'خرید ازپایانه بانک  پرداخت نوین آرین   ش·پ100002 — پمپ بنزین جاسک', 3000000, 0],
            [9, 'خرید ازپایانه بانک  به پرداخت ملت      ش·پ100003 — پمپ بنزین راهدار', 1800000, 0],
            [14, 'خرید ازپایانه بانک  آسان پرداخت        ش·پ100004 — جایگاه سوخت', 2200000, 0],
            [3, 'خرید ازپایانه بانک  تجارت الکترونیک    ش·پ100005 — ابزار یراق جاسک', 8500000, 0],
            [11, 'خرید اینترنتی از    پرداخت الکترونیک   ش·پ100006 — قطعات یدکی', 12400000, 0],
            [7, 'کارت          رفاه به ش·ک6037xxxxxxxx1234وکارمزد — پرداخت به کارگر فصلی', 5000000, 0],
            [16, 'پرداخت قبض       ش.پ200001 — قبض برق کارخانه', 7300000, 0],
            [20, 'انتقال  به حساب 354746224          تسویه با تامین‌کننده', 15000000, 0],
            [1, 'انتقال  از حساب 281304087          شارژ تنخواه از حسابداری', 0, 80000000],
        ];
        $rows = 0;
        foreach ($samples as $i => [$d, $desc, $wd, $dep]) {
            $jdate = $mk($d);
            $hash = hash('sha256', implode('|', [$st->account_no, $jdate, "0{$i}:30", "DM{$i}", $wd, $dep, $desc]));
            if (\App\Models\BankTransaction::where('dedup_hash', $hash)->exists()) continue;
            \App\Models\BankTransaction::create([
                'statement_id' => $st->id, 'row_no' => $i + 1, 'jdate' => $jdate,
                'time' => sprintf('%02d:30', 8 + $i),
                'date' => (new \Morilog\Jalali\Jalalian($jy, $jm, $d))->toCarbon()->toDateString(),
                'doc_no' => 'DM' . (1000 + $i), 'description' => $desc,
                'withdrawal' => $wd, 'deposit' => $dep, 'dedup_hash' => $hash, 'status' => 'pending',
                'txn_kind' => \App\Services\BankTxnClassifier::classify($desc, (float) $dep, (float) $wd),
            ]);
            $rows++;
        }
        $st->update(['rows_count' => $rows]);

        // هزینه سرجمع نمونه: ۴ خرید بنزین → یک هزینه «سوخت» با ریز اقلام
        $fuelTxns = $st->transactions()->where('description', 'like', '%بنزین%')
            ->orWhere(fn ($q) => $q->where('statement_id', $st->id)->where('description', 'like', '%سوخت%'))
            ->whereNull('expense_id')->where('withdrawal', '>', 0)->orderBy('date')->get();
        if ($fuelTxns->count() >= 2 && !$fund->expenses()->where('is_grouped', true)->exists()) {
            $total = (int) $fuelTxns->sum('withdrawal');
            $exp = $fund->expenses()->create([
                'title' => 'هزینه سوخت خودروهای کارخانه — ' . \App\Services\BankTxnClassifier::MONTHS[$jm],
                'category' => 'سوخت', 'amount' => $total,
                'date' => $fuelTxns->last()->date, 'jdate' => $fuelTxns->last()->jdate,
                'description' => "سرجمع {$fuelTxns->count()} خرید سوخت از صورتحساب بانکی (دمو v5.31)",
                'review_status' => 'approved', 'is_grouped' => true, 'items_count' => $fuelTxns->count(),
                'via' => 'bank_import',
            ]);
            foreach ($fuelTxns as $i => $t) {
                $exp->items()->create([
                    'jdate' => $t->jdate, 'time' => $t->time, 'description' => $t->description,
                    'amount' => (int) $t->withdrawal, 'txn_id' => $t->id, 'sort' => $i,
                ]);
                $t->update(['expense_id' => $exp->id, 'status' => 'linked', 'link_type' => 'pettycash', 'link_id' => $fund->id]);
            }
            $fund->recalcBalance();
        }
    }

    private function v527Showcase(): void
    {
        $p1 = $this->p(0); $p2 = $this->p(1);
        if (!$p1) return;

        /* ── ① بانک انواع مزایای مزدی (v5.25) — کاشت پیش‌فرض + دو نوع اختصاصی کارخانه ── */
        \App\Models\AllowanceType::seedDefaults();
        \App\Models\AllowanceType::firstOrCreate(['title' => 'فوق‌العاده مناطق گرمسیر'], [
            'nature' => 'welfare', 'insurable' => false, 'default_amount' => 12000000,
            'active' => true, 'sort' => 90, 'note' => 'منطقه گرمسیری بندرجاسک — رفاهی، معاف مالیات (آرای دیوان عدالت اداری)']);
        \App\Models\AllowanceType::firstOrCreate(['title' => 'حق مسئولیت خط تولید'], [
            'nature' => 'job', 'insurable' => true, 'default_amount' => 20000000,
            'active' => true, 'sort' => 91, 'note' => 'مربوط به شغل — مشمول مالیات م۸۳']);

        /* ── ② آنالیز کامل QC پودر ماهی (v5.22) روی بچ موجود ── */
        $batch = \App\Models\ProductionBatch::first();
        if ($batch && !\App\Models\QcTest::where('batch_id', $batch->id)->whereNotNull('histamine_ppm')->exists()) {
            \App\Models\QcTest::create([
                'batch_id' => $batch->id, 'jdate' => $this->jdate(1),
                'protein_pct' => 66.8, 'moisture_pct' => 8.1, 'fat_pct' => 9.4, 'ash_pct' => 11.2,
                'sand_pct' => 1.1, 'fiber_pct' => 0.5, 'salt_pct' => 2.6, 'tvn' => 82,
                'histamine_ppm' => 310, 'ammonia_pct' => 0.28, 'ffa_pct' => 6.2, 'peroxide_meq' => 3.9,
                'antioxidant_ppm' => 420, 'digestibility_pct' => 92.3,
                'salmonella' => 'negative', 'enterobacteria' => '<10',
                'sample_no' => 'LAB-' . $this->jy . '-081', 'grade' => 'A',
                'tested_by' => $p2?->id, 'note' => 'آنالیز کامل آزمایشگاه — IFFO/FAO/BIS',
            ]);
        }

        /* ── ③ دستگاه: اسناد فنی + چک‌لیست هفتگی + قطعات مشترک + سرویس با اطلاع‌رسانی (v5.22) ── */
        $m1 = \App\Models\Machine::first();
        $m2 = \App\Models\Machine::skip(1)->first();
        $item = \App\Models\WarehouseItem::first();
        if ($m1 && !$m1->checklistItems()->exists()) {
            foreach (['بازدید تسمه‌ها و کشش آنها', 'کنترل نشتی روغن گیربکس', 'گریس‌کاری یاتاقان‌های اصلی', 'بررسی لرزش و صدای غیرعادی', 'کنترل دمای بدنه الکتروموتور'] as $i => $t) {
                $m1->checklistItems()->create(['title' => $t, 'sort' => $i + 1, 'active' => true]);
            }
        }
        if ($m1 && $item) {
            \App\Models\MachineItemLink::firstOrCreate(['machine_id' => $m1->id, 'warehouse_item_id' => $item->id], ['note' => 'قطعه اصلی خط']);
            if ($m2) \App\Models\MachineItemLink::firstOrCreate(['machine_id' => $m2->id, 'warehouse_item_id' => $item->id], ['note' => 'مشترک با دستگاه اول']);
        }
        if ($m1 && !\App\Models\MachineService::where('machine_id', $m1->id)->whereNotNull('notify_personnel_id')->exists()) {
            $svc = new \App\Models\MachineService(['machine_id' => $m1->id, 'title' => 'سرویس کامل فصلی + تعویض روغن',
                'interval_days' => 90, 'active' => true, 'notify_personnel_id' => $p2?->id, 'notify_days_before' => 5,
                'notes' => 'اطلاع‌رسانی خودکار پیامکی به نفر فنی — ۵ روز قبل از سررسید']);
            $svc->syncDates($this->jdate(85));
            $svc->save();
        }

        /* ── ④ اطلاعات کارگاه فرم نامنویسی بیمه (v5.24/v5.26) ── */
        if (!\App\Models\AppSetting::get('ins_workshop_code')) {
            \App\Models\AppSetting::set('ins_workshop_code', '0800012345');
            \App\Models\AppSetting::set('ins_workshop_name', 'کارخانه پودر و روغن ماهی فن آوران دریا');
            \App\Models\AppSetting::set('ins_employer_name', 'احسان نادری پناه');
            \App\Models\AppSetting::set('ins_employer_national', '3020372380');
            \App\Models\AppSetting::set('ins_workshop_legal_id', '14005678901');
            \App\Models\AppSetting::set('ins_workshop_address', 'هرمزگان، بندرجاسک، ناحیه صنعتی، قطعه ۱۲');
            \App\Models\AppSetting::set('ins_workshop_phone', '07642520000');
            \App\Models\AppSetting::set('ins_branch_name', 'شعبه بندرجاسک');
            \App\Models\AppSetting::set('ins_branch_code', '071');
        }

        /* ── ⑤ فیلدهای نامنویسی نمونه روی مدیر (v5.26) — فرم رسمی کامل تولید شود ── */
        if ($p1 && !$p1->blood_type) {
            $p1->update([
                'religion' => 'اسلام', 'religion_branch' => 'شیعه', 'blood_type' => 'O+',
                'issue_district' => 'مرکزی', 'birth_country' => 'ایران',
                'education_year' => '1395', 'education_field' => 'مهندسی صنایع',
                'province' => 'هرمزگان', 'city' => 'بندرجاسک', 'postal_code' => '7979113355',
                'landline' => '42520001', 'city_code' => '076', 'residence_since' => '1395/01/01',
                'bank_account_type' => 'قرض‌الحسنه پس‌انداز', 'bank_open_jdate' => '1398/03/10',
                'bank_branch_name' => 'شعبه مرکزی جاسک', 'bank_branch_code' => '1234',
                'contact1_json' => json_encode(['name' => 'علی', 'family' => 'محمدی', 'national' => '3020000001', 'mobile' => '09170000001', 'phone' => '42521111', 'address' => 'بندرجاسک، خیابان ساحلی'], JSON_UNESCAPED_UNICODE),
                'contact2_json' => json_encode(['name' => 'رضا', 'family' => 'احمدی', 'national' => '3020000002', 'mobile' => '09170000002'], JSON_UNESCAPED_UNICODE),
                'special_disease' => 'none', 'pre_employment_exam' => true,
            ]);
        }
    }

    /* ═══════════ دموی v5.21: تولید + مالی پیشرفته + HR + قیف فروش ═══════════ */
    /** (v5.23) دموی «سایر سطوح مزدی» — دو پرسنل با ردیف‌های اختصاصی و ماهیت مالیاتی متفاوت */
    private function v523Showcase(): void
    {
        if (\App\Models\PersonnelAllowance::count() > 0) return;
        $p1 = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->first();
        $p2 = \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->skip(1)->first();
        if ($p1) {
            \App\Models\PersonnelAllowance::create(['personnel_id' => $p1->id, 'title' => 'حق سرپرستی', 'amount' => 25000000, 'nature' => 'job', 'insurable' => true, 'active' => true, 'note' => 'سرپرست شیفت — مشمول مالیات م۸۳']);
            \App\Models\PersonnelAllowance::create(['personnel_id' => $p1->id, 'title' => 'ایاب و ذهاب', 'amount' => 9000000, 'nature' => 'welfare', 'insurable' => false, 'active' => true, 'note' => 'رفاهی — معاف مالیات (آرای دیوان عدالت اداری)']);
        }
        if ($p2) {
            \App\Models\PersonnelAllowance::create(['personnel_id' => $p2->id, 'title' => 'فوق‌العاده سختی کار', 'amount' => 18000000, 'nature' => 'job', 'insurable' => true, 'active' => true]);
            \App\Models\PersonnelAllowance::create(['personnel_id' => $p2->id, 'title' => 'کمک‌هزینه مهدکودک', 'amount' => 6000000, 'nature' => 'welfare', 'insurable' => false, 'active' => true]);
        }
    }

    private function v521Showcase(): void
    {
        $p1 = Personnel::orderByRaw('CAST(code AS INTEGER) ASC')->first();

        /* 🏭 بچ تولید نمونه کامل (شارژ + مرحله + خروجی + QC + هزینه + بسته) */
        if (\App\Models\ProductionBatch::count() === 0) {
            $rec = \App\Models\WeighbridgeRecord::where('direction', 'in')->first();
            if ($rec) {
                $batch = \App\Models\ProductionBatch::create([
                    'batch_no' => \App\Models\ProductionBatch::nextNo(),
                    'jdate' => $this->jdate(6), 'date' => now()->subDays(6)->toDateString(),
                    'status' => 'open', 'lot_token' => \App\Models\ProductionBatch::newToken(),
                    'created_by' => $p1?->id,
                ]);
                $rate = \App\Models\PricePeriod::resolve('fisherman', $rec->fisherman_id, (string) $rec->jdate) ?? 120000;
                \App\Models\ProductionBatchLoad::create(['batch_id' => $batch->id, 'weighbridge_record_id' => $rec->id,
                    'used_kg' => (float) $rec->net_weight, 'cost' => round((float) $rec->net_weight * $rate)]);
                $batch->update(['fish_input_kg' => (float) $rec->net_weight, 'fish_cost' => round((float) $rec->net_weight * $rate),
                    'labor_cost' => 150000000, 'energy_cost' => 80000000]);
                \App\Models\ProductionStage::create(['batch_id' => $batch->id, 'stage' => 'cook', 'start_time' => '07:00', 'end_time' => '09:30', 'temperature' => 95, 'operator_id' => $p1?->id]);
                \App\Models\ProductionStage::create(['batch_id' => $batch->id, 'stage' => 'press', 'start_time' => '09:30', 'end_time' => '11:00']);
                \App\Models\ProductionStage::create(['batch_id' => $batch->id, 'stage' => 'dry', 'start_time' => '11:00', 'end_time' => '15:00', 'temperature' => 80]);
                $wi = \App\Models\WarehouseItem::where('active', true)->first();
                \App\Models\ProductionOutput::create(['batch_id' => $batch->id, 'product' => 'fishmeal',
                    'quantity_kg' => round((float) $rec->net_weight * 0.22), 'packages' => (int) round((float) $rec->net_weight * 0.22 / 50), 'warehouse_item_id' => $wi?->id]);
                \App\Models\ProductionOutput::create(['batch_id' => $batch->id, 'product' => 'fishoil', 'quantity_kg' => round((float) $rec->net_weight * 0.05), 'packages' => 3]);
                \App\Models\QcTest::create(['batch_id' => $batch->id, 'jdate' => $this->jdate(5),
                    'protein_pct' => 66, 'moisture_pct' => 9, 'fat_pct' => 8.5, 'tvn' => 85, 'grade' => 'A', 'tested_by' => $p1?->id]);
                $batch->update(['status' => 'closed']);
            }
        }

        /* 🧾 چک نمونه (دریافتی نزد صندوق + پرداختی نزدیک سررسید) */
        if (\App\Models\Cheque::count() === 0) {
            \App\Models\Cheque::create(['kind' => 'received', 'cheque_no' => '453321', 'bank_name' => 'بانک ملت',
                'amount' => 850000000, 'due_jdate' => \Morilog\Jalali\Jalalian::fromCarbon(now()->addDays(20))->format('Y/m/d'),
                'due_date' => now()->addDays(20)->toDateString(), 'party_type' => 'customer', 'party_id' => \App\Models\Customer::first()?->id,
                'party_name' => \App\Models\Customer::first()?->name ?? 'مشتری', 'status' => 'portfolio', 'description' => 'بابت فاکتور فروش پودر']);
            \App\Models\Cheque::create(['kind' => 'issued', 'cheque_no' => '112890', 'bank_name' => 'بانک رفاه کارگران',
                'amount' => 400000000, 'due_jdate' => \Morilog\Jalali\Jalalian::fromCarbon(now()->addDays(5))->format('Y/m/d'),
                'due_date' => now()->addDays(5)->toDateString(), 'party_type' => 'supplier', 'party_id' => \App\Models\Supplier::first()?->id,
                'party_name' => \App\Models\Supplier::first()?->name ?? 'تامین‌کننده', 'status' => 'portfolio', 'description' => 'خرید کیسه و ملزومات']);
        }

        /* 🏗 دارایی ثابت + بودجه نمونه */
        if (\App\Models\FixedAsset::count() === 0) {
            \App\Models\FixedAsset::create(['name' => 'دیگ بخار ۱۲ تن', 'machine_id' => \App\Models\Machine::first()?->id,
                'cost' => 24000000000, 'salvage' => 0, 'useful_life_years' => 10, 'purchase_jdate' => '1400/01/15',
                'purchase_date' => '2021-04-04', 'active' => true]);
            \App\Models\FixedAsset::create(['name' => 'پرس مارپیچ اوکراینی', 'cost' => 8000000000, 'salvage' => 0,
                'useful_life_years' => 12, 'purchase_jdate' => '1401/03/01', 'purchase_date' => '2022-05-22', 'active' => true]);
        }
        if (\App\Models\Budget::count() === 0) {
            \App\Models\Budget::create(['year' => $this->jy, 'month' => null, 'gl_code' => '5105', 'amount' => 5000000000, 'note' => 'سقف سالانه هزینه‌های عمومی']);
            \App\Models\Budget::create(['year' => $this->jy, 'month' => $this->jm, 'gl_code' => '5104', 'amount' => 800000000, 'note' => 'سقف کرایه حمل ماه']);
        }

        /* 🎯 سرنخ فروش + پیش‌فاکتور نمونه */
        if (\App\Models\Lead::count() === 0) {
            $lead = \App\Models\Lead::create(['name' => 'شرکت خوراک دام و طیور کرمان', 'phone' => '03412345678', 'city' => 'کرمان',
                'source' => 'نمایشگاه', 'product_interest' => 'پودر ماهی ۶۵٪', 'status' => 'negotiation',
                'expected_value' => 8000000000, 'next_followup_jdate' => \Morilog\Jalali\Jalalian::fromCarbon(now()->addDays(3))->format('Y/m/d'),
                'assigned_to' => $p1?->id]);
            \App\Models\LeadActivity::create(['lead_id' => $lead->id, 'kind' => 'call', 'jdate' => $this->jdate(2) . ' 10:30',
                'note' => 'تماس اولیه — درخواست نمونه و آنالیز پروتئین. قرار شد پیش‌فاکتور ۱۰ تن ارسال شود.', 'by_personnel' => $p1?->id]);
            $pf = \App\Models\Proforma::create(['pf_no' => \App\Models\Proforma::nextNo(), 'lead_id' => $lead->id,
                'buyer_name' => $lead->name, 'jdate' => $this->jdate(1), 'validity_days' => 10, 'status' => 'sent',
                'public_token' => \App\Models\Proforma::newToken(), 'terms' => 'تحویل درب کارخانه — تسویه ۵۰٪ پیش‌پرداخت']);
            \App\Models\ProformaItem::create(['proforma_id' => $pf->id, 'title' => 'پودر ماهی ۶۵٪ درجه A', 'qty' => 10000, 'unit' => 'kg', 'fee' => 800000, 'total' => 8000000000]);
            $pf->recalc();
        }

        /* 🦺 HSE + آموزش نمونه */
        if (\App\Models\HseIncident::count() === 0) {
            \App\Models\HseIncident::create(['incident_no' => \App\Models\HseIncident::nextNo(), 'jdate' => $this->jdate(10),
                'time' => '11:20', 'kind' => 'near_miss', 'severity' => 'minor', 'location' => 'سالن خشک‌کن',
                'description' => 'لغزندگی کف سالن به‌دلیل نشتی روغن — بدون مصدوم', 'actions' => 'نظافت فوری + نصب تابلو هشدار + تعمیر نشتی',
                'status' => 'closed', 'reported_by' => $p1?->id]);
        }
        if (\App\Models\PersonnelTraining::count() === 0 && $p1) {
            \App\Models\PersonnelTraining::create(['personnel_id' => $p1->id, 'title' => 'اپراتوری دیگ بخار',
                'institute' => 'فنی و حرفه‌ای', 'cert_no' => 'TB-1403-458', 'issue_jdate' => '1403/02/15', 'expire_jdate' => '1406/02/15']);
        }

        /* ⭐ ارزیابی عملکرد نمونه */
        if (\App\Models\PerformanceReview::count() === 0) {
            $as = \App\Models\JobDescriptionAssignment::with('jobDescription.items')->first();
            if ($as) {
                $rv = \App\Models\PerformanceReview::create(['personnel_id' => $as->personnel_id,
                    'job_description_id' => $as->job_description_id, 'year' => $this->jy, 'period' => (string) $this->jm,
                    'status' => 'final', 'reviewer_id' => $p1?->id, 'jdate' => $this->jdate(3),
                    'bonus_suggestion' => 20000000, 'summary' => 'عملکرد مطلوب — پیشنهاد پاداش تولید']);
                foreach ($as->jobDescription->items as $item) {
                    \App\Models\PerformanceReviewItem::create(['review_id' => $rv->id, 'criterion' => $item->body, 'score' => 4, 'weight' => 1]);
                }
                $rv->recalcScore();
            }
        }
    }

    /* ═══════════ دموی جامع امکانات نسخه‌های ۵.۱۳ تا ۵.۱۸ ═══════════ */
    private function v518Showcase(): void
    {
        $p1 = Personnel::orderByRaw('CAST(code AS INTEGER) ASC')->first();
        $fisher = \App\Models\Fisherman::first();
        $driver = \App\Models\Driver::first();

        /* ── 📋 شرح وظایف (v5.18): ۳ سند با تخصیص و ابلاغ ── */
        if (\App\Models\JobDescription::count() === 0) {
            $docs = [
                ['اپراتور دیگ بخار', 'راهبری ایمن دیگ بخار ۱۲ تن کارخانه', [
                    ['روزانه', 'بازدید فشار و دمای دیگ در ابتدای هر شیفت و ثبت در دفتر'],
                    ['روزانه', 'کنترل سطح آب و عملکرد پمپ تغذیه'],
                    ['هفتگی', 'بلودان و تخلیه رسوب مطابق دستورالعمل'],
                    ['ایمنی', 'استفاده کامل از تجهیزات حفاظت فردی'],
                    ['گزارش‌دهی', 'اعلام فوری هرگونه نشتی یا صدای غیرعادی به سرپرست فنی'],
                ]],
                ['مسئول باسکول', 'ثبت دقیق توزین ورودی/خروجی و صدور قبض', [
                    ['روزانه', 'کالیبراسیون صفر باسکول در شروع کار'],
                    ['روزانه', 'ثبت کامل مشخصات خودرو، راننده و صیاد در قبض'],
                    ['روزانه', 'توزین پر و خالی هر خودرو و ثبت وزن خالص'],
                    ['گزارش‌دهی', 'ارسال جمع تناژ روزانه به مدیر بازرگانی'],
                ]],
                ['انباردار', 'مدیریت ورود/خروج کالا و کاردکس', [
                    ['روزانه', 'ثبت همه ورود و خروج‌ها در سامانه (کاردکس)'],
                    ['هفتگی', 'کنترل اقلام زیر حداقل موجودی و اعلام نقطه سفارش'],
                    ['ماهانه', 'مشارکت در انبارگردانی و شمارش فیزیکی'],
                ]],
            ];
            foreach ($docs as $di => [$title, $summary, $items]) {
                $doc = \App\Models\JobDescription::create([
                    'title' => $title, 'summary' => $summary, 'version' => 1,
                    'jdate' => $this->jdate(20 + $di * 5), 'status' => 'active',
                    'created_by' => $p1?->id,
                ]);
                foreach ($items as $s => [$cat, $body]) {
                    \App\Models\JobDescriptionItem::create(['job_description_id' => $doc->id, 'body' => $body, 'category' => $cat, 'sort' => $s]);
                }
                \App\Models\JobDescriptionRevision::create([
                    'job_description_id' => $doc->id, 'version' => 1, 'jdate' => $doc->jdate,
                    'snapshot' => $doc->fresh()->load('items')->snapshot(), 'change_note' => 'تدوین اولیه', 'changed_by' => $p1?->id,
                ]);
                // تخصیص به ۲ نفر + ابلاغ + یک نفر رویت کرده
                foreach (Personnel::where('status', 'active')->skip(2 + $di * 2)->take(2)->get() as $k => $pp) {
                    \App\Models\JobDescriptionAssignment::create([
                        'job_description_id' => $doc->id, 'personnel_id' => $pp->id,
                        'notified_version' => 1, 'notified_at' => now()->subDays(3),
                        'acked_version' => $k === 0 ? 1 : 0, 'acked_at' => $k === 0 ? now()->subDays(2) : null,
                        'ack_token' => \App\Models\JobDescriptionAssignment::newToken(),
                    ]);
                }
            }
        }

        /* ── 💳 حساب‌های بانکی اشخاص (v5.17) ── */
        if (\App\Models\BankAccount::count() === 0) {
            if ($p1) \App\Models\BankAccount::create(['owner_type' => 'personnel', 'owner_id' => $p1->id,
                'bank_name' => 'بانک رفاه کارگران', 'account_no' => '12441740', 'title' => 'حساب حقوق', 'is_default' => true, 'active' => true]);
            if ($fisher) \App\Models\BankAccount::create(['owner_type' => 'fisherman', 'owner_id' => $fisher->id,
                'bank_name' => 'بانک ملی', 'account_no' => '0110254789', 'iban' => 'IR120170000000110254789', 'is_default' => true, 'active' => true]);
            if ($driver) \App\Models\BankAccount::create(['owner_type' => 'driver', 'owner_id' => $driver->id,
                'bank_name' => 'بانک ملت', 'card_no' => '6104337812345678', 'title' => 'کارت کرایه', 'is_default' => true, 'active' => true]);
        }
        \App\Models\BankTxnTopic::seedDefaults();

        /* ── 💹 نرخ‌های بازه‌ای (v5.17) ── */
        if (\App\Models\PricePeriod::count() === 0) {
            \App\Models\PricePeriod::create(['scope_type' => 'fisherman', 'scope_id' => null,
                'from_jdate' => $this->jy . '/01/01', 'to_jdate' => $this->jy . '/06/31',
                'price_per_kg' => 150000, 'note' => 'نرخ گروهی نیمه اول سال']);
            \App\Models\PricePeriod::create(['scope_type' => 'fisherman', 'scope_id' => null,
                'from_jdate' => ($this->jy - 1) . '/01/01', 'to_jdate' => ($this->jy - 1) . '/12/29',
                'price_per_kg' => 120000, 'note' => 'نرخ گروهی سال قبل (پوشش قبض‌های دمو)']);
            if ($fisher) \App\Models\PricePeriod::create(['scope_type' => 'fisherman', 'scope_id' => $fisher->id,
                'from_jdate' => $this->jy . '/04/01', 'to_jdate' => $this->jy . '/06/31',
                'price_per_kg' => 165000, 'note' => 'توافق شخصی تابستان']);
            \App\Models\PricePeriod::create(['scope_type' => 'driver', 'scope_id' => null,
                'from_jdate' => $this->jy . '/01/01', 'to_jdate' => $this->jy . '/12/29',
                'price_per_kg' => 9000, 'note' => 'کرایه گروهی سال جاری']);
        }
        // کماطی نمونه + پاداش
        if ($fisher && !$fisher->komati_enabled) {
            $fisher->update(['komati_enabled' => true, 'komati_per_kg' => 20000]);
            \App\Models\PartyAdjustment::firstOrCreate(
                ['party_type' => 'fisherman', 'party_id' => $fisher->id, 'kind' => 'bonus', 'jdate' => $this->jdate(10)],
                ['amount' => 50000000, 'note' => 'پاداش فصل صید']);
        }
        if ($driver && (float) $driver->default_freight_per_kg == 0) {
            $driver->update(['default_freight_per_kg' => 9000]);
            \App\Models\DriverPayment::firstOrCreate(
                ['driver_id' => $driver->id, 'reference_no' => 'DEMO-DRV-1'],
                ['amount' => 120000000, 'date' => now()->subDays(9)->toDateString(), 'jdate' => $this->jdate(9),
                 'bank_name' => 'بانک ملت', 'source' => 'manual', 'notes' => 'علی‌الحساب کرایه']);
        }

        /* ── 🏬 انبارگردانی نمونه (v5.16) ── */
        if (\App\Models\Stocktaking::count() === 0 && \App\Models\WarehouseItem::count() > 0) {
            $st = \App\Models\Stocktaking::create(['title' => 'انبارگردانی نمونه پایان فصل',
                'jdate' => $this->jdate(5), 'status' => 'closed', 'created_by' => $p1?->id]);
            foreach (\App\Models\WarehouseItem::take(5)->get() as $it) {
                \App\Models\StocktakingLine::create(['stocktaking_id' => $st->id, 'item_id' => $it->id,
                    'system_qty' => $it->stock, 'counted_qty' => $it->stock, 'note' => null]);
            }
        }

        /* ── 🔧 سرویس دوره‌ای PM بیشتر (v5.16) ── */
        if (\App\Models\MachineService::count() < 3) {
            foreach (\App\Models\Machine::skip(1)->take(2)->get() as $mi => $m) {
                $svc = new \App\Models\MachineService(['machine_id' => $m->id,
                    'title' => $mi === 0 ? 'گریس‌کاری یاتاقان‌ها' : 'سرویس فیلتر هوا',
                    'interval_days' => $mi === 0 ? 30 : 60, 'active' => true]);
                $svc->syncDates($this->jdate(25));
                $svc->save();
            }
        }

        /* ── 📄 قالب‌های نامه بیشتر (v5.16) ── */
        if (\App\Models\LetterTemplate::count() < 3) {
            \App\Models\LetterTemplate::firstOrCreate(['title' => 'گزارش روزانه تولید'],
                ['scope' => 'internal', 'category' => 'report', 'subject' => 'گزارش تولید مورخ ...',
                 'body' => "با سلام و احترام؛\nگزارش تولید امروز به شرح زیر است:\n- تناژ ماهی ورودی: ... کیلوگرم\n- پودر تولیدی: ... کیسه\n- روغن تولیدی: ... بشکه\n- توقفات: ...", 'active' => true]);
            \App\Models\LetterTemplate::firstOrCreate(['title' => 'درخواست خرید قطعه'],
                ['scope' => 'internal', 'category' => 'request', 'subject' => 'درخواست خرید قطعه/ملزومات',
                 'body' => "با سلام و احترام؛\nخواهشمند است نسبت به خرید اقلام زیر اقدام فرمایید:\n۱. ...\n۲. ...\nعلت نیاز: ...", 'active' => true]);
        }
    }

    private function p(int $skip = 0): ?Personnel
    {
        return Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->skip($skip)->first();
    }

    private function jdate(int $daysAgo = 0): string
    {
        return Jalalian::fromCarbon(now()->subDays($daysAgo))->format('Y/m/d');
    }

    /* ═══ ۱) درخواست‌های وام/مساعده در همه وضعیت‌های گردش ═══ */
    private function moneyRequests(): void
    {
        if (\App\Models\MoneyRequest::count() > 0) return;
        $rows = [
            // [skip پرسنل, نوع, مبلغ, اقساط, وضعیت, علت]
            [4, 'loan', 300_000_000, 10, 'pending', 'خرید لوازم منزل — در انتظار شروع گردش تایید'],
            [7, 'loan', 500_000_000, 12, 'in_approval', 'ودیعه مسکن'],
            [9, 'advance', 80_000_000, 1, 'approved', 'هزینه درمان — تاییدشده، در صف واریز'],
            [11, 'advance', 50_000_000, 1, 'referred_finance', 'شهریه دانشگاه فرزند'],
            [13, 'loan', 200_000_000, 6, 'rejected', 'درخواست دوم در همان سال — رد شد'],
            [15, 'advance', 60_000_000, 1, 'paid', 'تعمیر خودرو — واریزشده'],
        ];
        foreach ($rows as [$skip, $type, $amount, $inst, $status, $reason]) {
            $p = $this->p($skip);
            if (!$p) continue;
            $req = \App\Models\MoneyRequest::create([
                'type' => $type, 'personnel_id' => $p->id, 'amount' => $amount,
                'installments' => $inst, 'reason' => $reason,
                'request_date' => now()->subDays(20 - $skip)->toDateString(),
                'request_jdate' => $this->jdate(20 - $skip),
                'status' => $status, 'current_step' => $status === 'in_approval' ? 1 : 0,
            ]);
            if ($status === 'paid') {
                $req->update([
                    'paid_at' => now()->subDays(3), 'paid_jdate' => $this->jdate(3),
                    'paid_amount' => $amount, 'payment_reference' => 'FT-14050500' . $req->id,
                    'finance_note' => 'واریز به شبای ثبت‌شده پرونده',
                ]);
            }
        }
    }

    /* ═══ ۲) مرخصی‌های همه انواع قانونی (م۷۳/۷۴/جوانی جمعیت) ═══ */
    private function leaveAllTypes(): void
    {
        if (\App\Models\LeaveRequest::count() >= 8) return;
        $rows = [
            [3, 'daily', 'سفر خانوادگی', 'approved', 5, 3],
            [5, 'hourly', 'مراجعه به بانک', 'approved', 2, 2],
            [6, 'sick', 'سرماخوردگی — گواهی پزشک پیوست', 'approved', 8, 6],
            [8, 'marriage', 'ازدواج دائم — ۳ روز با مزد (ماده ۷۳)', 'approved', 12, 10],
            [10, 'bereavement', 'فوت پدر — ۳ روز با مزد (ماده ۷۳)', 'approved', 15, 13],
            [12, 'paternity', 'تولد فرزند (ق. جوانی جمعیت)', 'in_approval', 1, 0],
            [14, 'unpaid', 'امور شخصی — بدون حقوق (ماده ۷۲)', 'pending', 0, 0],
        ];
        foreach ($rows as [$skip, $type, $reason, $status, $fromAgo, $toAgo]) {
            $p = $this->p($skip);
            if (!$p) continue;
            \App\Models\LeaveRequest::firstOrCreate(
                ['personnel_id' => $p->id, 'type' => $type],
                [
                    'from_date' => now()->subDays($fromAgo)->toDateString(),
                    'to_date' => now()->subDays($toAgo)->toDateString(),
                    'from_time' => $type === 'hourly' ? '10:00' : null,
                    'to_time' => $type === 'hourly' ? '12:30' : null,
                    'reason' => $reason, 'status' => $status,
                    'flow_status' => $status, 'current_step' => $status === 'in_approval' ? 1 : 0,
                ]
            );
        }
    }

    /* ═══ ۳) ماموریت کاری با هزینه‌ها ═══ */
    private function missions(): void
    {
        if (\App\Models\Mission::count() > 0) return;
        $p = $this->p(2);
        $boss = $this->p(0);
        if (!$p || !$boss) return;

        $m = \App\Models\Mission::create([
            'title' => 'پیگیری قرارداد فروش — شهرکرد',
            'objective' => 'جلسه با شرکت فرادانه، تحویل نمونه پودر ماهی و توافق قیمت محموله جدید',
            'personnel_id' => $p->id, 'assigned_by' => $boss->id,
            'origin' => 'کارخانه بندرجاسک', 'destination' => 'شهرکرد — شهرک صنعتی',
            'start_date' => now()->subDays(6)->toDateString(), 'start_jdate' => $this->jdate(6),
            'end_date' => now()->subDays(4)->toDateString(), 'end_jdate' => $this->jdate(4),
            'start_time' => '06:30', 'vehicle' => 'خودرو شرکت', 'vehicle_plate' => '63ن594-84',
            'daily_allowance' => 15_000_000, 'advance_amount' => 50_000_000,
            'accommodation_provided' => false, 'status' => 'reported',
            'accepted_at' => now()->subDays(6),
            'final_report' => 'جلسه برگزار شد؛ توافق ۲۷ تن پودر با فی ۹۱۸,۰۰۰ ریال. صورتجلسه حمل صادر گردید.',
            'report_at' => now()->subDays(3),
        ]);
        foreach ([
            ['fuel', 'سوخت رفت و برگشت', 18_000_000, 'approved'],
            ['food', 'غذا — ۳ روز', 9_000_000, 'approved'],
            ['lodging', 'اقامت مهمان‌پذیر — ۲ شب', 24_000_000, 'pending'],
        ] as [$cat, $title, $amount, $review]) {
            \App\Models\MissionExpense::create([
                'mission_id' => $m->id, 'category' => $cat, 'title' => $title,
                'amount' => $amount, 'date' => now()->subDays(5)->toDateString(),
                'jdate' => $this->jdate(5), 'review_status' => $review,
            ]);
        }
        $m2 = \App\Models\Mission::create([
            'title' => 'خرید قطعات یدکی — بندرعباس',
            'objective' => 'خرید بلبرینگ و تسمه برای خط تولید ۲',
            'personnel_id' => $this->p(16)->id, 'assigned_by' => $boss->id,
            'origin' => 'کارخانه بندرجاسک', 'destination' => 'بندرعباس',
            'start_date' => now()->addDays(2)->toDateString(), 'start_jdate' => Jalalian::fromCarbon(now()->addDays(2))->format('Y/m/d'),
            'end_date' => now()->addDays(3)->toDateString(), 'end_jdate' => Jalalian::fromCarbon(now()->addDays(3))->format('Y/m/d'),
            'daily_allowance' => 12_000_000, 'status' => 'assigned',
        ]);
    }

    /* ═══ ۴) تنخواه: شارژ + هزینه‌ها در همه وضعیت‌ها ═══ */
    private function pettyCash(): void
    {
        $fund = \App\Models\PettyCashFund::first();
        if (!$fund || $fund->expenses()->count() > 0) return;

        \App\Models\PettyCashCharge::create([
            'fund_id' => $fund->id, 'amount' => 200_000_000,
            'date' => now()->subDays(15)->toDateString(), 'jdate' => $this->jdate(15),
            'payment_reference' => 'FT-1405-CHG-001', 'charged_by' => $this->p(0)?->id,
            'notes' => 'شارژ اولیه ماه',
        ]);
        foreach ([
            ['خرید ملزومات دفتری', 'اداری', 4_500_000, 'approved', 12, 'web'],
            ['تعویض روغن خودرو شرکت', 'نقلیه', 12_000_000, 'approved', 9, 'web'],
            ['پذیرایی جلسه مشتری فرادانه', 'پذیرایی', 6_800_000, 'pending', 4, 'telegram'],
            ['خرید ابزار دستی کارگاه', 'فنی', 15_500_000, 'pending', 2, 'bale'],
            ['فاکتور بدون تاریخ معتبر', 'متفرقه', 3_000_000, 'rejected', 7, 'web'],
        ] as [$title, $cat, $amount, $review, $ago, $via]) {
            \App\Models\PettyCashExpense::create([
                'fund_id' => $fund->id, 'title' => $title, 'category' => $cat,
                'amount' => $amount, 'date' => now()->subDays($ago)->toDateString(),
                'jdate' => $this->jdate($ago), 'vendor' => 'فروشگاه محلی جاسک',
                'invoice_no' => 'F-' . rand(1000, 9999), 'review_status' => $review,
                'review_note' => $review === 'rejected' ? 'فاکتور معتبر نیست — ماده ۱۴۷ ق.م.م' : null,
                'via' => $via,
            ]);
        }
        $fund->recalcBalance();
    }

    /* ═══ ۵) تسک‌ها + یادداشت‌ها ═══ */
    private function tasksAndNotes(): void
    {
        if (\App\Models\Task::count() === 0) {
            foreach ([
                ['پیگیری لیست بیمه مرداد', 'ارسال DSKKAR به شعبه تا پایان ماه (ماده ۳۹ ق.ت.ا)', 5, 1, 'high', 'in_progress'],
                ['سرویس دوره‌ای خشک‌کن ۲', 'تعویض یاتاقان طبق برنامه PM', 16, 2, 'medium', 'todo'],
                ['تمدید بیمه‌نامه آتش‌سوزی انبار', 'استعلام از ۳ شرکت بیمه', 3, 0, 'high', 'todo'],
                ['بایگانی توافق‌نامه‌های م۴۵', 'اسکن و پیوست به پرونده بدهی‌ها', 1, 0, 'low', 'done'],
            ] as [$title, $desc, $toSkip, $bySkip, $prio, $status]) {
                \App\Models\Task::create([
                    'title' => $title, 'description' => $desc,
                    'assigned_to' => $this->p($toSkip)?->id, 'assigned_by' => $this->p($bySkip)?->id,
                    'priority' => $prio, 'status' => $status,
                    'due_date' => now()->addDays(rand(1, 10))->toDateString(),
                    'due_jdate' => Jalalian::fromCarbon(now()->addDays(3))->format('Y/m/d'),
                    'completed_at' => $status === 'done' ? now()->subDay() : null,
                ]);
            }
        }
        if (\App\Models\Note::count() === 0) {
            foreach ([
                [5, 'شماره‌های ضروری', "اداره کار جاسک: 076-4252\nشعبه تامین اجتماعی: 076-4257", 'yellow', true],
                [5, 'یادآوری قرارداد فرادانه', 'سررسید تحویل محموله دوم: ۱۵ ماه بعد', 'blue', false],
            ] as [$skip, $title, $body, $color, $pin]) {
                \App\Models\Note::create([
                    'personnel_id' => $this->p($skip)?->id, 'title' => $title,
                    'body' => $body, 'color' => $color, 'is_pinned' => $pin,
                ]);
            }
        }
    }

    /* ═══ ۶) نامه رسمی سربرگ‌دار + امضای دیجیتال ═══ */
    private function officialLetters(): void
    {
        if (\App\Models\Letter::count() > 0) return;
        $lh = \App\Models\Letterhead::first();
        if (!$lh) return;

        // امضای مدیرعامل (بدون فایل تصویر — ثبت رکورد)
        $sig = \App\Models\Signature::firstOrCreate(
            ['personnel_id' => $this->p(0)?->id, 'title' => 'مدیرعامل'],
            ['image_path' => 'signatures/demo-sign.png', 'active' => true]
        );

        $l1 = \App\Models\Letter::create([
            'letter_no' => $this->jy . '/001',
            'subject' => 'اعلام آمادگی فروش پودر ماهی — سه‌ماهه پاییز',
            'recipient' => 'شرکت خوراک دام و طیور فرادانه — جناب آقای دکتر عرب',
            'body' => "با سلام و احترام؛\nپیرو مذاکرات جلسه مورخ اخیر، بدین‌وسیله آمادگی این شرکت برای تامین ماهانه ۵۰ تن پودر ماهی ساردین درجه یک (پروتئین ۶۵٪) اعلام می‌گردد. خواهشمند است برنامه تحویل سه‌ماهه را جهت هماهنگی حمل ابلاغ فرمایید.",
            'attachment_note' => 'آنالیز آزمایشگاهی — ۲ برگ',
            'letterhead_id' => $lh->id, 'signature_id' => $sig->id,
            'created_by_personnel' => $this->p(5)?->id,
            'date' => now()->subDays(4)->toDateString(), 'jdate' => $this->jdate(4),
            'status' => 'approved', 'approved_by' => $this->p(0)?->id, 'approved_at' => now()->subDays(4),
            'public_token' => Str::random(48),
        ]);
        $l1->update(['verify_hash' => hash('sha256', $l1->id . $l1->subject . $l1->body)]);

        \App\Models\Letter::create([
            'letter_no' => $this->jy . '/002',
            'subject' => 'درخواست استعلام قیمت کیسه بسته‌بندی',
            'recipient' => 'شرکت کیسه‌بافی خلیج فارس',
            'body' => "با سلام؛\nخواهشمند است قیمت ۱۰,۰۰۰ عدد کیسه پلی‌پروپیلن ۵۰ کیلویی با چاپ دورنگ را اعلام فرمایید.",
            'attachment_note' => 'ندارد',
            'letterhead_id' => $lh->id, 'created_by_personnel' => $this->p(7)?->id,
            'date' => now()->subDay()->toDateString(), 'jdate' => $this->jdate(1),
            'status' => 'pending_approval', 'public_token' => Str::random(48),
        ]);
    }

    /* ═══ ۷) کارتابل داخلی غنی‌تر (پاسخ + ارجاع + رونوشت) ═══ */
    private function correspondence(): void
    {
        if (\App\Models\InternalLetter::count() >= 4) return;
        $sender = $this->p(9);
        $to = $this->p(1);
        $cc = $this->p(5);
        if (!$sender || !$to) return;

        $root = \App\Models\InternalLetter::create([
            'indicator_no' => \App\Models\InternalLetter::nextIndicator(),
            'subject' => 'گزارش افت فشار بویلر خط ۱',
            'body' => "با سلام؛\nفشار بویلر خط ۱ از دیروز حدود ۱۵٪ افت داشته است. درخواست بازدید فوری تیم فنی را دارم.",
            'category' => 'report', 'priority' => 'urgent',
            'from_personnel_id' => $sender->id,
            'jdate' => $this->now->format('Y/m/d H:i'),
        ]);
        \App\Models\InternalLetterRecipient::create(['letter_id' => $root->id, 'personnel_id' => $to->id, 'kind' => 'to', 'read_at' => now()]);
        if ($cc) \App\Models\InternalLetterRecipient::create(['letter_id' => $root->id, 'personnel_id' => $cc->id, 'kind' => 'cc']);
        \App\Models\InternalLetterRecipient::create([
            'letter_id' => $root->id, 'personnel_id' => $this->p(16)->id, 'kind' => 'ref',
            'referred_by' => $to->id, 'ref_note' => 'بازدید و اعلام نتیجه تا فردا ظهر',
        ]);
        $reply = \App\Models\InternalLetter::create([
            'indicator_no' => \App\Models\InternalLetter::nextIndicator(),
            'subject' => 'پاسخ: گزارش افت فشار بویلر خط ۱',
            'body' => 'بازدید انجام شد — نشتی از شیر اطمینان است؛ قطعه سفارش داده شد و فردا تعویض می‌شود.',
            'category' => 'report', 'priority' => 'urgent',
            'from_personnel_id' => $this->p(16)->id, 'parent_id' => $root->id,
            'jdate' => $this->now->format('Y/m/d H:i'),
        ]);
        \App\Models\InternalLetterRecipient::create(['letter_id' => $reply->id, 'personnel_id' => $sender->id, 'kind' => 'to']);
    }

    /* ═══ ۸) فاکتورها + زنجیره کامل مودیان ═══ */
    private function invoicesAndMoadian(): void
    {
        if (\App\Models\Invoice::count() >= 6) return;
        $customer = \App\Models\Customer::first();
        // برای ارسال به مودیان، خریدار مشخص باید شماره اقتصادی/شناسه ملی داشته باشد
        if ($customer && !$customer->economic_code) {
            $customer->update(['economic_code' => '14002233445', 'national_id' => '10102030405']);
            $customer->refresh();
        }

        // فاکتور رسمی ارسال‌شده به مودیان (شبیه‌سازی)
        $inv1 = $this->makeInvoice('official', $customer, [
            ['2710000123456', 'پودر ماهی ۶۵٪ پروتئین', '164', 27230, 918000, 0, 10],
        ], 'issued');
        if ($inv1 && !$inv1->dispatch()->exists()) {
            \App\Services\Moadian\MoadianDispatcher::send($inv1);
        }

        // فاکتور رسمی ویرایش‌شده (نیازمند اصلاحیه — برای تست چرخه)
        $inv2 = $this->makeInvoice('official', $customer, [
            ['2710000765432', 'روغن ماهی صنعتی', '164', 5000, 800000, 100000000, 10],
        ], 'issued');
        if ($inv2 && !$inv2->dispatch()->exists()) {
            \App\Services\Moadian\MoadianDispatcher::send($inv2);
            $item = $inv2->items()->first();
            $item->qty = 4500;
            $item->computeAmounts();
            $item->save();
            $inv2->recalcTotals();
            \App\Services\Moadian\MoadianDispatcher::refreshStatus($inv2);
        }

        // فاکتور معمولی تسویه‌شده + پیش‌نویس رسمی
        $this->makeInvoice('normal', null, [
            [null, 'روغن ماهی — بشکه ۲۰ لیتری', '1639', 8, 15_000_000, 2_000_000, 0],
        ], 'paid', 'آقای احمدی — خرده‌فروشی');
        $this->makeInvoice('official', $customer, [
            ['2300001234567', 'خوراک آبزیان', '164', 12000, 350000, 0, 1],
        ], 'issued');
    }

    private function makeInvoice(string $kind, $customer, array $items, string $status, ?string $buyerName = null): ?\App\Models\Invoice
    {
        $inv = \App\Models\Invoice::create([
            'kind' => $kind, 'invoice_no' => \App\Models\Invoice::nextNumber($kind),
            'date' => now()->subDays(rand(1, 8))->toDateString(), 'jdate' => $this->jdate(rand(1, 8)),
            'customer_id' => $customer?->id,
            'buyer_name' => $buyerName ?? ($customer ? ($customer->company_name ?: $customer->name) : null),
            'tob' => $customer ? 2 : 1, 'tinb' => $customer?->economic_code, 'bid' => $customer?->national_id,
            'buyer_phone' => $customer?->mobile ?: '09131815285',
            'buyer_address' => $customer?->address,
            'setm' => 1, 'status' => $status,
            'terms' => 'اعتبار قیمت: ۱۰ روز — تسویه نقدی هنگام بارگیری',
            'public_token' => \App\Models\Invoice::newToken(),
            'created_by' => $this->p(5)?->id,
        ]);
        foreach ($items as [$sstid, $title, $mu, $qty, $fee, $dis, $vra]) {
            $item = new \App\Models\InvoiceItem([
                'invoice_id' => $inv->id, 'sstid' => $sstid, 'title' => $title,
                'mu' => $mu, 'qty' => $qty, 'fee' => $fee, 'dis' => $dis, 'vra' => $vra,
            ]);
            $item->computeAmounts();
            $item->save();
        }
        $inv->recalcTotals();
        return $inv;
    }

    /* ═══ ۹) گواهی اشتغال در وضعیت‌های مختلف ═══ */
    private function certificates(): void
    {
        if (\App\Models\EmploymentCertificate::count() > 0) return;
        foreach ([
            [6, 'bank_loan', 'بانک ملت — شعبه مرکزی شیراز', true, 'issued'],
            [11, 'embassy', 'سفارت عمان — بخش روادید', false, 'pending'],
            [18, 'guarantee', 'بانک صادرات — شعبه جاسک', true, 'rejected'],
        ] as [$skip, $purpose, $addressed, $salary, $status]) {
            $p = $this->p($skip);
            if (!$p) continue;
            $cert = \App\Models\EmploymentCertificate::create([
                'cert_no' => \App\Models\EmploymentCertificate::nextNumber(),
                'personnel_id' => $p->id, 'purpose' => $purpose,
                'addressed_to' => $addressed, 'include_salary' => $salary,
                'include_insurance' => true, 'validity_months' => '2',
                'status' => $status, 'jdate' => $this->jdate(rand(2, 9)),
                'public_token' => \App\Models\EmploymentCertificate::newToken(),
                'reject_reason' => $status === 'rejected' ? 'قرارداد جاری کمتر از ۶ ماه اعتبار دارد' : null,
            ]);
            if ($status === 'issued') {
                $cert->update([
                    'approved_by' => $this->p(0)?->id, 'approved_at' => now()->subDays(2),
                    'issue_jdate' => $this->jdate(2),
                ]);
            }
        }
    }

    /* ═══ ۱۰) تعمیرات دستگاه‌ها ═══ */
    private function machineRepairs(): void
    {
        if (\App\Models\MachineRepair::count() > 0) return;
        $machines = \App\Models\Machine::limit(3)->get();
        $tech = $this->p(16);
        foreach ($machines as $i => $m) {
            \App\Models\MachineRepair::create([
                'machine_id' => $m->id,
                'date' => now()->subDays(10 - $i * 3)->toDateString(),
                'jdate' => $this->jdate(10 - $i * 3),
                'title' => ['تعویض یاتاقان اصلی', 'سرویس گیربکس + روغن', 'تعمیر تابلو برق'][$i],
                'description' => 'طبق برنامه نگهداری پیشگیرانه (PM) انجام شد.',
                'technician_id' => $tech?->id, 'reported_by' => $this->p(1)?->id,
                'cost' => [45_000_000, 18_000_000, 22_000_000][$i],
                'downtime_minutes' => [240, 90, 150][$i],
                'quality_rating' => 5 - $i,
            ]);
        }
    }

    /* ═══ ۱۱) کاردکس انبار (ورود/خروج) ═══ */
    private function warehouseKardex(): void
    {
        if (\App\Models\StockTransaction::count() > 0) return;
        $items = \App\Models\WarehouseItem::limit(4)->get();
        $machine = \App\Models\Machine::first();
        foreach ($items as $i => $item) {
            \App\Models\StockTransaction::create([
                'item_id' => $item->id, 'type' => 'in', 'quantity' => 20 + $i * 5,
                'date' => now()->subDays(12)->toDateString(), 'jdate' => $this->jdate(12),
                'supplier' => 'بازرگانی قطعات جنوب', 'unit_price' => 5_000_000 + $i * 1_000_000,
                'registered_by' => $this->p(19)?->id, 'notes' => 'خرید دوره‌ای',
            ]);
            \App\Models\StockTransaction::create([
                'item_id' => $item->id, 'type' => 'out', 'quantity' => 2 + $i,
                'date' => now()->subDays(5)->toDateString(), 'jdate' => $this->jdate(5),
                'taken_by' => $this->p(16)?->id, 'machine_id' => $machine?->id,
                'old_part_fate' => $i % 2 ? 'اسقاط' : 'قابل تعمیر',
                'registered_by' => $this->p(19)?->id,
            ]);
        }
    }

    /* ═══ ۱۲) واریزی صیادان ═══ */
    private function fishermanPayments(): void
    {
        if (\App\Models\FishermanPayment::count() > 0) return;
        $fishermen = \App\Models\Fisherman::limit(5)->get();
        foreach ($fishermen as $i => $f) {
            \App\Models\FishermanPayment::create([
                'fisherman_id' => $f->id, 'amount' => (500 + $i * 150) * 1_000_000,
                'date' => now()->subDays(8 - $i)->toDateString(), 'jdate' => $this->jdate(8 - $i),
                'time' => sprintf('%02d:%02d', 9 + $i, 15 * $i % 60),
                'bank_name' => ['ملت', 'ملی', 'صادرات', 'تجارت', 'ملت'][$i],
                'reference_no' => 'FT-' . (140500100 + $i),
                'source' => $i < 3 ? 'sms' : 'manual',
                'registered_by' => $this->p(5)?->id,
            ]);
        }
    }

    /* ═══ ۱۳) ترددهای GPS (سالم + مشکوک برای تست ضدتقلب) ═══ */
    private function gpsCheckins(): void
    {
        if (\App\Models\GpsCheckin::count() > 0) return;
        $site = \App\Models\WorkSite::first();
        if (!$site) return;
        $lat = (float) $site->latitude;
        $lng = (float) $site->longitude;

        foreach (range(0, 5) as $i) {
            $p = $this->p($i + 8);
            if (!$p) continue;
            // ورود سالم داخل محدوده
            \App\Models\GpsCheckin::create([
                'personnel_id' => $p->id, 'work_site_id' => $site->id, 'kind' => 'in',
                'latitude' => $lat + 0.0002 * $i, 'longitude' => $lng + 0.0001 * $i,
                'accuracy_m' => 8 + $i, 'distance_m' => 20 + $i * 5, 'inside_fence' => 1,
                'status' => 'ok', 'date' => now()->toDateString(),
                'jdate' => $this->jdate(0), 'time' => sprintf('06:%02d', 30 + $i),
                'device_id' => 'dev-' . $p->id,
            ]);
        }
        // نمونه مشکوک: دقت پایین + دستگاه مشترک
        $p1 = $this->p(20);
        if ($p1) {
            \App\Models\GpsCheckin::create([
                'personnel_id' => $p1->id, 'work_site_id' => $site->id, 'kind' => 'in',
                'latitude' => $lat, 'longitude' => $lng, 'accuracy_m' => 250,
                'distance_m' => 30, 'inside_fence' => 1, 'status' => 'flagged',
                'flag_reason' => 'دقت GPS پایین (۲۵۰ متر — بیش از آستانه ۱۰۰)',
                'date' => now()->toDateString(), 'jdate' => $this->jdate(0),
                'time' => '06:45', 'device_id' => 'dev-' . $this->p(8)?->id,
            ]);
        }
    }

    /* ═══ ۱۴) گفتگوهای چت غنی‌تر ═══ */
    private function chatConversations(): void
    {
        if (\App\Models\ChatMessage::count() >= 6) return;
        $room = \App\Models\ChatRoom::where('type', 'group')->first() ?: \App\Models\ChatRoom::first();
        if (!$room) return;
        $msgs = [
            [1, 'سلام به همه — لطفاً گزارش تولید دیروز رو تا ظهر بفرستید.'],
            [9, 'خط ۱: ۱۸ تن پودر، خط ۲: ۱۲ تن. جزئیات در فرم روزانه ثبت شد.'],
            [16, 'بویلر خط ۱ افت فشار داشت که رفع شد — گزارش کامل در کارتابل.'],
            [1, 'ممنون. جلسه هماهنگی فردا ساعت ۱۰ دفتر کارخانه.'],
            [5, 'لیست بیمه مرداد آماده ارسال است ✅'],
        ];
        foreach ($msgs as $i => [$skip, $body]) {
            $p = $this->p($skip);
            if (!$p) continue;
            \App\Models\ChatMessage::create([
                'room_id' => $room->id, 'sender_id' => $p->id,
                'body' => $body, 'created_at' => now()->subMinutes(90 - $i * 15),
            ]);
        }
    }

    /* ═══ ۱۵) مشتریان و صورتجلسات حمل بیشتر ═══ */
    private function customersAndShipments(): void
    {
        $customers = [
            ['فرادانه', 'شرکت خوراک دام و طیور فرادانه', 'خوراک دام', '14003778990', 'شهرکرد، شهرک صنعتی، انتهای خیابان کوشش غربی', '09131815285'],
            ['هوورراش', 'شرکت هوورراش جنوب', 'آبزی‌پروری', '14007766554', 'بندرعباس، بلوار امام خمینی', '09173612244'],
            ['خوراک طلایی', 'تعاونی خوراک طلایی کرمان', 'خوراک طیور', '14005544332', 'کرمان، جاده تهران، کیلومتر ۵', '09133411567'],
        ];
        foreach ($customers as [$name, $company, $field, $eco, $addr, $mobile]) {
            \App\Models\Customer::firstOrCreate(['name' => $name], [
                'company_name' => $company, 'business_field' => $field,
                'economic_code' => $eco, 'address' => $addr, 'mobile' => $mobile,
                'city' => explode('،', $addr)[0], 'active' => 1,
            ]);
        }

        if (\App\Models\ShipmentReport::count() >= 3) return;
        $driver = \App\Models\Driver::first();
        foreach ([
            ['هوورراش', 'پودر ماهی ساردین درجه یک', 24500, 630, 905000, 'بندرعباس، بلوار امام خمینی', 5],
            ['خوراک طلایی', 'روغن ماهی صنعتی', 8200, 41, 780000, 'کرمان، جاده تهران کیلومتر ۵', 2],
        ] as [$custName, $product, $kg, $bags, $fee, $dest, $ago]) {
            $cust = \App\Models\Customer::where('name', $custName)->first();
            if (!$cust) continue;
            $s = \App\Models\ShipmentReport::create([
                'number' => \App\Models\ShipmentReport::nextNumber(),
                'customer_id' => $cust->id,
                'ship_date' => now()->subDays($ago)->toDateString(),
                'product_name' => $product, 'weight_kg' => $kg, 'bags_count' => $bags,
                'unit_price' => $fee, 'total_price' => (int) ($kg * $fee),
                'vehicle_plate' => $driver?->plate ?: '98979-54',
                'driver_name' => $driver?->name ?: 'حسین علی کارگر',
                'driver_phone' => $driver?->phone ?: '09134182360',
                'origin' => 'کارخانه فن آوران دریا — بندرجاسک', 'destination' => $dest,
                'receiver_name' => 'انباردار شرکت', 'load_time' => '16:30',
                'vehicle_type' => 'تریلی لبه‌دار', 'weighbridge_no' => (string) rand(6000, 7000),
                'goods_value' => (int) ($kg * $fee), 'order_by' => 'واحد بازرگانی',
                'token' => Str::random(48),
            ]);
            $s->update(['hash' => $s->computeHash()]);
        }
    }

    /* ═══ سامانه جامع تجارت (v5.8): ۲ پرونده دمو با چرخه کامل ═══ */
    private function ntswOrders(): void
    {
        if (\App\Models\NtswOrder::count() > 0) return; // idempotent

        // پرونده ۱: واردات آنزیم خوراک — چرخه کامل تا ترخیص
        $o1 = \App\Models\NtswOrder::create([
            'file_no' => \App\Models\NtswOrder::nextFileNo(), 'kind' => 'import',
            'order_no' => '14051234', 'status' => 'cleared',
            'goods_summary' => 'آنزیم و مکمل خوراک آبزیان — ۲۰ تن', 'hs_code' => '23099090',
            'origin_country' => 'امارات متحده عربی', 'currency' => 'EUR', 'total_value' => 30000,
            'currency_source' => 'nima', 'operating_bank' => 'بانک ملی ایران',
            'target_customs' => 'شهید رجایی', 'register_jdate' => $this->jy . '/03/10',
            'expire_jdate' => $this->jy . '/09/10', 'created_by' => 1,
        ]);
        \App\Models\NtswOrderItem::create(['order_id' => $o1->id, 'title' => 'آنزیم فیتاز خوراک آبزیان',
            'hs_code' => '23099090', 'qty' => 20, 'unit' => 'تن', 'unit_price' => 1500, 'total_price' => 30000]);
        \App\Models\NtswLicense::create(['order_id' => $o1->id, 'title' => 'مجوز دامپزشکی (IVO)',
            'authority' => 'سازمان دامپزشکی کشور', 'number' => 'IVO-99812', 'issue_jdate' => $this->jy . '/03/25', 'status' => 'issued']);
        \App\Models\NtswCurrencyOp::create(['order_id' => $o1->id, 'kind' => 'allocation', 'amount' => 30000,
            'currency' => 'EUR', 'rate' => 680000, 'bank' => 'بانک ملی ایران', 'ref_no' => 'AL-99120', 'jdate' => $this->jy . '/04/08', 'status' => 'done']);
        \App\Models\NtswCustomsOp::create(['order_id' => $o1->id, 'cottage_no' => '1405678',
            'customs_name' => 'شهید رجایی', 'declare_jdate' => $this->jy . '/05/02', 'status' => 'cleared', 'duties_amount' => 1250000000]);

        // پرونده ۲: صادرات پودر ماهی — در مرحله مجوز، با مهلت نزدیک (تست هشدار انقضا)
        $near = Jalalian::now()->addDays(15)->format('Y/m/d');
        $o2 = \App\Models\NtswOrder::create([
            'file_no' => \App\Models\NtswOrder::nextFileNo(), 'kind' => 'export', 'status' => 'licensing',
            'goods_summary' => 'پودر ماهی ۶۵٪ پروتئین — ۵۰ تن (صادرات به عمان)', 'hs_code' => '23012000',
            'origin_country' => 'عمان', 'currency' => 'USD', 'total_value' => 77500,
            'currency_source' => 'export_revenue', 'target_customs' => 'شهید باهنر',
            'register_jdate' => Jalalian::now()->subDays(20)->format('Y/m/d'), 'expire_jdate' => $near, 'created_by' => 1,
        ]);
        \App\Models\NtswOrderItem::create(['order_id' => $o2->id, 'title' => 'پودر ماهی ۶۵٪ پروتئین',
            'hs_code' => '23012000', 'qty' => 50, 'unit' => 'تن', 'unit_price' => 1550, 'total_price' => 77500]);
        \App\Models\NtswLicense::create(['order_id' => $o2->id, 'title' => 'گواهی بهداشتی صادراتی (Health Cert.)',
            'authority' => 'سازمان دامپزشکی کشور', 'status' => 'pending']);
        \App\Models\NtswLicense::create(['order_id' => $o2->id, 'title' => 'گواهی استاندارد (ISIRI)',
            'authority' => 'سازمان ملی استاندارد', 'status' => 'issued', 'number' => 'STD-77120']);
    }
}
