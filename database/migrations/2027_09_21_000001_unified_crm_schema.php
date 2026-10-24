<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ═══════════════════════════════════════════════════════════════
 *  اسکیمای واحد سامانه CRM فن آوران دریا (v5.7)
 * ═══════════════════════════════════════════════════════════════
 *  همه ۱۱ مایگریشن قبلی در این «یک» فایل ادغام شده‌اند (درخواست
 *  کارفرما — کاهش خطا و سادگی نگهداری).
 *
 *  سازگاری کامل با نصب‌های قدیمی:
 *  هر بخش فقط وقتی اجرا می‌شود که مایگریشن قدیمیِ هم‌نامش قبلاً در
 *  جدول migrations ثبت نشده باشد؛ بنابراین:
 *   - نصب تازه: همه بخش‌ها به ترتیب اجرا می‌شوند.
 *   - ارتقاء از هر نسخه قبلی: فقط بخش‌های غایب اجرا می‌شوند.
 *  علاوه بر این، همه create ها گارد hasTable و ستون‌های افزودنی
 *  گارد hasColumn دارند (idempotent).
 */
return new class extends Migration
{
    /** نگاشت بخش → نام مایگریشن قدیمی (برای تشخیص اجراشده‌ها) */
    private const LEGACY = [
        'CreateFullCrmSchema' => '2026_01_01_000001_create_full_crm_schema',
        'AuditLogAndBotExpense' => '2027_08_01_000240_audit_log_and_bot_expense',
        'PolygonPresenceFlags' => '2027_08_01_000250_polygon_presence_flags',
        'MoadianInternalLetters' => '2027_08_02_000260_moadian_internal_letters',
        'InvoicesAndMoadianDispatch' => '2027_08_03_000270_invoices_and_moadian_dispatch',
        'V50FoodAllowanceStuffidsShipmentPrivacy' => '2027_08_04_000280_v50_food_allowance_stuffids_shipment_privacy',
        'V51LegalCompliance' => '2027_08_05_000290_v51_legal_compliance',
        'V52MediaSecurityAndFixes' => '2027_08_06_000300_v52_media_security_and_fixes',
        'V52SignedScanAttachments' => '2027_08_06_000310_v52_signed_scan_attachments',
        'V55LetterViewsAndSigns' => '2027_08_07_000320_v55_letter_views_and_signs',
        'V56BankPayrollLetters' => '2027_08_08_000330_v56_bank_payroll_letters',
    ];

    /** نام فایل‌های unified نسخه‌های قبلی — اگر ثبت شده باشند یعنی همه بخش‌های آن نسخه اجرا شده‌اند */
    private const PRIOR_UNIFIED = ['2027_08_09_000001_unified_crm_schema', '2027_08_10_000001_unified_crm_schema', '2027_08_11_000001_unified_crm_schema', '2027_08_12_000001_unified_crm_schema', '2027_08_13_000001_unified_crm_schema', '2027_08_14_000001_unified_crm_schema', '2027_08_15_000001_unified_crm_schema', '2027_08_16_000001_unified_crm_schema', '2027_08_17_000001_unified_crm_schema', '2027_08_18_000001_unified_crm_schema', '2027_08_19_000001_unified_crm_schema', '2027_08_20_000001_unified_crm_schema', '2027_08_21_000001_unified_crm_schema', '2027_08_22_000001_unified_crm_schema', '2027_08_23_000001_unified_crm_schema', '2027_08_24_000001_unified_crm_schema', '2027_08_25_000001_unified_crm_schema', '2027_08_26_000001_unified_crm_schema', '2027_08_27_000001_unified_crm_schema', '2027_08_28_000001_unified_crm_schema', '2027_08_29_000001_unified_crm_schema', '2027_08_30_000001_unified_crm_schema', '2027_08_31_000001_unified_crm_schema', '2027_09_01_000001_unified_crm_schema', '2027_09_02_000001_unified_crm_schema', '2027_09_03_000001_unified_crm_schema', '2027_09_04_000001_unified_crm_schema', '2027_09_05_000001_unified_crm_schema', '2027_09_06_000001_unified_crm_schema', '2027_09_07_000001_unified_crm_schema', '2027_09_08_000001_unified_crm_schema', '2027_09_09_000001_unified_crm_schema', '2027_09_10_000001_unified_crm_schema', '2027_09_11_000001_unified_crm_schema', '2027_09_12_000001_unified_crm_schema', '2027_09_13_000001_unified_crm_schema', '2027_09_14_000001_unified_crm_schema', '2027_09_15_000001_unified_crm_schema', '2027_09_16_000001_unified_crm_schema', '2027_09_17_000001_unified_crm_schema', '2027_09_18_000001_unified_crm_schema', '2027_09_19_000001_unified_crm_schema', '2027_09_20_000001_unified_crm_schema'];

    /** آیا این بخش قبلاً (به هر شکلی) اجرا شده است؟ */
    private function legacyRan(string $section): bool
    {
        try {
            if (DB::table('migrations')->where('migration', self::LEGACY[$section])->exists()) return true;
            // نصب‌شده با فایل unified قبلی (v5.7): همه بخش‌های آن نسخه اجرا شده‌اند
            return DB::table('migrations')->whereIn('migration', self::PRIOR_UNIFIED)->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    public function up(): void
    {
        if (!$this->legacyRan('CreateFullCrmSchema')) $this->upCreateFullCrmSchema();
        if (!$this->legacyRan('AuditLogAndBotExpense')) $this->upAuditLogAndBotExpense();
        if (!$this->legacyRan('PolygonPresenceFlags')) $this->upPolygonPresenceFlags();
        if (!$this->legacyRan('MoadianInternalLetters')) $this->upMoadianInternalLetters();
        if (!$this->legacyRan('InvoicesAndMoadianDispatch')) $this->upInvoicesAndMoadianDispatch();
        if (!$this->legacyRan('V50FoodAllowanceStuffidsShipmentPrivacy')) $this->upV50FoodAllowanceStuffidsShipmentPrivacy();
        if (!$this->legacyRan('V51LegalCompliance')) $this->upV51LegalCompliance();
        if (!$this->legacyRan('V52MediaSecurityAndFixes')) $this->upV52MediaSecurityAndFixes();
        if (!$this->legacyRan('V52SignedScanAttachments')) $this->upV52SignedScanAttachments();
        if (!$this->legacyRan('V55LetterViewsAndSigns')) $this->upV55LetterViewsAndSigns();
        if (!$this->legacyRan('V56BankPayrollLetters')) $this->upV56BankPayrollLetters();
        $this->upNtswTradeModule();    // 🌐 ماژول سامانه جامع تجارت v5.8 (گارد hasTable — همیشه امن)
        $this->upNtswComplianceV510(); // 🌐 تکمیل انطباق NTSW v5.10 (پروفرما/فروشنده خارجی/تجارت داخلی/رفع تعهد)
        $this->upV512Compliance();     // ⚖ v5.12: مشاغل سخت + بیمه غذا + تایید مالیات + صندوق گفتگو (گاردشده)
        $this->upV513Enterprise();     // 🏢 v5.13: چندشرکتی + حسابداری دوبل + امضای مطمئن + کارگزاری NTSW
        $this->upV514AttendanceSessions(); // ⏱ v5.14: چندین ورود/خروج در روز (مرخصی ساعتی)
        $this->upV516FullFeatures();   // 🚀 v5.16: بارکد فاکتور + نامه‌نگاری کامل + انبار/مشتری/تسک/PM/صیاد/چت/جستجو (گاردشده)
        $this->upV517BankFinance();    // 🏦 v5.17: درون‌ریزی صورتحساب بانکی + نرخ بازه‌ای + کماطی + مالی راننده (گاردشده)
        $this->upV518JobDescriptions();// 📋 v5.18: شرح وظایف پرسنل با نسخه‌بندی و ابلاغ (گاردشده)
        $this->upV521Enterprise();     // 🏭 v5.21: تولید/QC/بهای تمام‌شده + چک + تطبیق بانکی + استهلاک + بودجه + ارزیابی + HSE + آموزش + قیف فروش + گزارش‌ساز + 2FA (گاردشده)
        $this->upV522Enhancements();   // 🛠 v5.22: نامه بانکی انتخابی + بارکد فرم‌ها + تاریخچه رویت درخواست‌ها + مرخصی↔حضورغیاب + آنالیز کامل QC + قطعات مشترک دستگاه‌ها + توکن صورتحساب طرف حساب (گاردشده)
        $this->upV523WageLevelsAndTax();// 💰 v5.23: سایر سطوح مزدی هر پرسنل + معافیت مالیاتی مزایای رفاهی طبق آرای دیوان عدالت اداری (گاردشده)
        $this->upV525AllowanceTypes(); // 🗂 v5.25: بانک انواع مزایای مزدی قابل مدیریت (جایگزین الگوهای ثابت — گاردشده)
        $this->upV526TaminForm();      // 🪪 v5.26: فیلدهای کامل فرم رسمی نامنویسی متمرکز تامین اجتماعی روی پرونده پرسنل (گاردشده)
        $this->upV531PettyPro();       // 💼 v5.31: تنخواه پیشرفته — ایمپورت بانکی تنخواه + تفکیک نوع تراکنش + هزینه سرجمع با ریز اقلام (گاردشده)
        $this->upV538PettyReview();    // ✅ v5.38: گردش بازبینی تنخواه — بازبین پیش‌فرض تنخواه + بازبین تعیین‌شده هر هزینه (گاردشده)
        $this->upV539ContactsZohal();  // 👥 v5.39: دفترچه مخاطبین تنخواه + دسته‌بندی واریزها + استعلام زحل (گاردشده)
        $this->upV541ChargeReconcile();// ⚖ v5.41: مغایرت‌گیری شارژ دفتری ↔ واریز بانکی + پروفایل مخاطب (گاردشده)
        $this->upV545UnifyBankNames(); // 🏦 v5.45: یکسان‌سازی نام بانک — «رفاه/بانک رفاه» = «رفاه کارگران» (idempotent)
        $this->upV546PettySuite();     // 🚀 v5.46: بستن دوره + الگوهای هزینه + هشدار + GL + OCR (گاردشده)
        $this->upV548AuthBots();       // 🔐 v5.48: ثبت‌نام پرسنل + توکن فعال‌سازی خودکار ربات‌ها (گاردشده)
        $this->upV549AlertsDocs();     // 🔔 v5.49: مرکز اعلان داخلی + آرشیو مدارک پرسنلی (گاردشده)
        $this->upV554HrSuite();        // 🏭 v5.54: استراحت م۵۳ + ارفاق تاخیر + تعویض شیفت + معوقات + سرپرست پویا + KPI (گاردشده)
        $this->upV555Suite();          // 🚀 v5.55-5.57: فیش به ربات + iCal شیفت + ابلاغیه با تایید خواندن + نشست‌های فعال (گاردشده)
        $this->upPerformanceIndexes(); // ⚡ ایندکس‌های کارایی v5.7 (همیشه — idempotent)
    }

    /* ═══════════ v555-v557 — فیش به ربات + iCal + ابلاغیه + نشست‌های فعال ═══════════ */
    private function upV555Suite(): void
    {
        /* ① ردپای ارسال فیش حقوقی به ربات پیام‌رسان پرسنل — ضد ارسال تکراری */
        Schema::table('payslips', function (Blueprint $t) {
            if (!Schema::hasColumn('payslips', 'bot_sent_at')) $t->timestamp('bot_sent_at')->nullable();
        });

        /* ② توکن شخصی تقویم iCal شیفت‌ها — لینک ics قابل افزودن به تقویم گوشی (بدون لاگین، فقط با توکن) */
        Schema::table('personnel', function (Blueprint $t) {
            if (!Schema::hasColumn('personnel', 'ical_token')) $t->string('ical_token', 64)->nullable()->index();
        });

        /* ③ ابلاغیه رسمی با تایید خواندن (Read-Confirm) — سند اثبات ابلاغ (آیین‌نامه انضباطی، بخشنامه و …) */
        if (!Schema::hasTable('announcements')) Schema::create('announcements', function (Blueprint $t) {
            $t->id();
            $t->string('title', 200);
            $t->text('body');
            $t->string('jdate', 10);                          // تاریخ صدور شمسی
            $t->unsignedBigInteger('created_by')->nullable(); // کاربر صادرکننده
            $t->string('audience', 12)->default('all');       // all | department | list
            $t->unsignedBigInteger('department_id')->nullable();
            $t->text('personnel_ids')->nullable();            // فهرست انتخابی: ',5,8,12,' (برای LIKE سازگار SQLite/MySQL)
            $t->boolean('require_confirm')->default(true);    // نیازمند «خواندم و مطلع شدم»
            $t->string('deadline_jdate', 10)->nullable();     // مهلت تایید (اختیاری — فقط نمایشی/گزارشی)
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->index(['active', 'require_confirm']);
        });

        /* ④ رسید خواندن/تایید هر پرسنل — read_at = مشاهده، confirmed_at = تایید صریح «مطلع شدم» */
        if (!Schema::hasTable('announcement_reads')) Schema::create('announcement_reads', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('announcement_id')->index();
            $t->unsignedBigInteger('personnel_id')->index();
            $t->timestamp('read_at')->nullable();
            $t->timestamp('confirmed_at')->nullable();
            $t->string('confirm_ip', 45)->nullable();         // ردپای حقوقی تایید
            $t->timestamps();
            $t->unique(['announcement_id', 'personnel_id']);
        });

        /* ⑤ نشست‌های فعال کاربران — نمایش «چه کسی از کجا وارد است» + قطع تکی هر دستگاه
         * (درایور نشست file است؛ این جدول آینه سبک نشست‌هاست و kill = حذف فایل نشست از سرور) */
        if (!Schema::hasTable('user_sessions')) Schema::create('user_sessions', function (Blueprint $t) {
            $t->id();
            $t->string('sid', 100)->unique();                 // شناسه نشست Laravel (نام فایل نشست)
            $t->unsignedBigInteger('user_id')->index();
            $t->string('ip', 45)->nullable();
            $t->string('agent', 255)->nullable();
            $t->timestamp('login_at')->nullable();
            $t->timestamp('last_seen')->nullable()->index();
            $t->timestamps();
        });
    }

    /* ═══════════ v554 — مجموعه HR صنعتی ═══════════ */
    private function upV554HrSuite(): void
    {
        /* ① سرپرست مستقیم هر پرسنل — برای چارت پویا و زنجیره تایید داینامیک */
        Schema::table('personnel', function (Blueprint $t) {
            if (!Schema::hasColumn('personnel', 'supervisor_id')) $t->unsignedBigInteger('supervisor_id')->nullable()->index();
        });

        /* ② ارفاق تاخیر (Grace) به تفکیک واحد — ۰ = استفاده از پیش‌فرض سراسری تنظیمات */
        Schema::table('departments', function (Blueprint $t) {
            if (!Schema::hasColumn('departments', 'grace_in_minutes')) $t->unsignedSmallInteger('grace_in_minutes')->default(0);
        });

        /* ③ کاردکس تاخیر: تاخیر خام همیشه ثبت (شفافیت) — کسر کار فقط مازاد بر ارفاق */
        Schema::table('attendance_records', function (Blueprint $t) {
            if (!Schema::hasColumn('attendance_records', 'late_minutes')) $t->unsignedSmallInteger('late_minutes')->default(0);
            if (!Schema::hasColumn('attendance_records', 'penalty_minutes')) $t->unsignedSmallInteger('penalty_minutes')->default(0);
        });

        /* ④ زنجیره تایید داینامیک: مرحله «سرپرست مستقیم» به‌جای شخص ثابت */
        Schema::table('approval_flow_steps', function (Blueprint $t) {
            if (!Schema::hasColumn('approval_flow_steps', 'dynamic_supervisor')) $t->boolean('dynamic_supervisor')->default(false);
        });

        /* ⑤ استعلاجی بیش از ۳ روز — پرچم ارجاع منابع انسانی (م۷۴ + دیسکت بیمه) */
        Schema::table('leave_requests', function (Blueprint $t) {
            if (!Schema::hasColumn('leave_requests', 'sick_over3')) $t->boolean('sick_over3')->default(false);
        });

        /* ⑥ معوقات حقوقی + ضریب KPI روی فیش */
        Schema::table('payslips', function (Blueprint $t) {
            if (!Schema::hasColumn('payslips', 'retro_pay')) $t->decimal('retro_pay', 18, 0)->default(0);
            if (!Schema::hasColumn('payslips', 'retro_note')) $t->text('retro_note')->nullable();
            if (!Schema::hasColumn('payslips', 'kpi_factor')) $t->decimal('kpi_factor', 5, 2)->nullable();
        });

        /* ⑦ تعویض شیفت با تایید سرپرست — بدون دست‌زدن به موتور حقوق */
        if (!Schema::hasTable('shift_swaps')) Schema::create('shift_swaps', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('requester_id')->index();   // درخواست‌دهنده
            $t->unsignedBigInteger('target_id')->index();      // همکار هم‌رده
            $t->date('date');
            $t->string('jdate', 10);
            $t->string('status', 12)->default('pending');      // pending | approved | rejected
            $t->unsignedBigInteger('approver_id')->nullable(); // سرپرست تاییدکننده
            $t->string('note', 300)->nullable();
            $t->string('reject_reason', 300)->nullable();
            $t->timestamp('acted_at')->nullable();
            $t->timestamps();
        });
    }

    /* ═══════════ v549 — مرکز اعلان داخلی 🔔 + آرشیو مدارک پرسنلی 🗂 ═══════════ */
    private function upV549AlertsDocs(): void
    {
        /* ① اعلان‌های داخل‌سامانه‌ای: مکمل پیامک/ربات — اگر درگاه پیامک قطع/تمام باشد
         * کاربر داخل سامانه از رویدادها (درخواست معطل، تایید هزینه، سررسید چک و …) باخبر می‌شود */
        if (!Schema::hasTable('user_alerts')) Schema::create('user_alerts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();     // گیرنده
            $t->string('kind', 20)->default('info');        // info | success | warning | danger
            $t->string('title', 200);                       // عنوان کوتاه اعلان
            $t->text('body')->nullable();                   // متن کامل (اختیاری)
            $t->string('url', 500)->nullable();             // لینک «مشاهده» داخل سامانه
            $t->string('event_key', 120)->nullable();       // کلید ضدتکرار (مثل cheque-due:12:1405/07/03)
            $t->string('jdt', 20);                          // زمان شمسی خوانا 1405/07/01 14:30
            $t->timestamp('read_at')->nullable();           // NULL = خوانده‌نشده
            $t->timestamps();
            $t->index(['user_id', 'read_at']);
            $t->index('event_key');
        });

        /* ② آرشیو مدارک پرسنلی: پوشه دیجیتال هر پرسنل (شناسنامه/مدرک/گواهینامه/…)
         * فایل‌ها خارج از دیسک عمومی (storage/app/personnel-docs) — دانلود فقط با مجوز personnel.view */
        if (!Schema::hasTable('personnel_documents')) Schema::create('personnel_documents', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('personnel_id')->index();
            $t->string('title', 200);                       // عنوان مدرک
            $t->string('doc_type', 60)->nullable();         // شناسنامه | کارت ملی | مدرک تحصیلی | گواهینامه | قرارداد | سایر
            $t->string('file_path', 500);                   // مسیر نسبی داخل storage/app
            $t->string('original_name', 255)->nullable();
            $t->unsignedBigInteger('size_bytes')->default(0);
            $t->string('expire_jdate', 12)->nullable();     // تاریخ انقضا شمسی (گواهینامه‌ها) — برای یادآور
            $t->unsignedBigInteger('uploaded_by')->nullable();
            $t->timestamps();
        });
    }

    /* ═══════════ v548 — ثبت‌نام پرسنل با رمز + فعال‌سازی خودکار ربات‌ها ═══════════ */
    private function upV548AuthBots(): void
    {
        /* توکن یکتای فعال‌سازی ربات هر پرسنل: پرسنل با لینک deep-link (start=TOKEN)
         * وارد ربات می‌شود و وبهوک، chat_id او را «خودکار» ثبت می‌کند (بدون ثبت دستی chat_id) */
        Schema::table('bot_registrations', function (Blueprint $t) {
            if (!Schema::hasColumn('bot_registrations', 'activation_token')) $t->string('activation_token', 64)->nullable()->index();
        });
        /* درخواست ثبت‌نام: شماره‌ای که هنوز کاربر نشده + انتخاب رمز توسط خود پرسنل */
        Schema::table('users', function (Blueprint $t) {
            if (!Schema::hasColumn('users', 'registered_via')) $t->string('registered_via', 20)->nullable(); // self | admin | otp
        });
    }

    /* ═══════════ v546 — مجموعه کامل تنخواه: بستن دوره + الگوها + هشدار + GL ═══════════ */
    private function upV546PettySuite(): void
    {
        /* 🔒 دوره‌های بسته‌شده تنخواه (تسویه ماهانه/فصلی/سالانه) — رکوردهای دوره بسته قفل می‌شوند */
        if (!Schema::hasTable('petty_cash_periods')) {
            Schema::create('petty_cash_periods', function (Blueprint $t) {
                $t->id();
                $t->foreignId('fund_id')->constrained('petty_cash_funds')->cascadeOnDelete();
                $t->string('period_key', 10)->index();       // «1404/05» ماه | «1404-Q2» فصل | «1404» سال
                $t->string('period_label', 60);              // «مرداد ۱۴۰۴»
                $t->string('from_jdate', 10);                // ابتدای دوره
                $t->string('to_jdate', 10);                  // انتهای دوره
                $t->decimal('opening_balance', 18, 0)->default(0);  // مانده ابتدای دوره (انتقالی)
                $t->decimal('total_charges', 18, 0)->default(0);    // جمع شارژهای دوره
                $t->decimal('total_expenses', 18, 0)->default(0);   // جمع هزینه‌های معتبر دوره
                $t->decimal('closing_balance', 18, 0)->default(0);  // مانده انتقالی به دوره بعد
                $t->unsignedInteger('expenses_count')->default(0);
                $t->unsignedInteger('charges_count')->default(0);
                $t->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('closed_at')->nullable();
                $t->text('notes')->nullable();
                $t->timestamps();
                $t->unique(['fund_id', 'period_key'], 'pcp_fund_period_unique');
            });
        }

        /* 📋 الگوهای هزینه تکرارشونده — یک کلیک ثبت با دسته/مخاطب از پیش تنظیم */
        if (!Schema::hasTable('petty_cash_templates')) {
            Schema::create('petty_cash_templates', function (Blueprint $t) {
                $t->id();
                $t->foreignId('fund_id')->constrained('petty_cash_funds')->cascadeOnDelete();
                $t->string('title', 200);                    // «بنزین هفتگی وانت»
                $t->string('category', 60)->nullable();
                $t->decimal('amount', 18, 0)->default(0);    // مبلغ پیش‌فرض (قابل اصلاح هنگام ثبت)
                $t->unsignedBigInteger('contact_id')->nullable(); // مخاطب پیش‌فرض
                $t->string('description', 500)->nullable();
                $t->unsignedInteger('use_count')->default(0);// شمار استفاده (مرتب‌سازی پرکاربردها)
                $t->boolean('active')->default(true);
                $t->timestamps();
            });
        }

        /* 🔔 تنظیمات هشدار هر تنخواه + قفل دوره روی رکوردها */
        Schema::table('petty_cash_funds', function (Blueprint $t) {
            if (!Schema::hasColumn('petty_cash_funds', 'alert_low_balance')) $t->decimal('alert_low_balance', 18, 0)->default(0);  // هشدار مانده کمتر از (۰=خاموش)
            if (!Schema::hasColumn('petty_cash_funds', 'alert_pending_days')) $t->unsignedSmallInteger('alert_pending_days')->default(0); // هشدار هزینه در انتظار بیش از N روز (۰=خاموش)
            if (!Schema::hasColumn('petty_cash_funds', 'last_alert_at')) $t->timestamp('last_alert_at')->nullable();               // ضد اسپم هشدار
        });
        Schema::table('petty_cash_expenses', function (Blueprint $t) {
            if (!Schema::hasColumn('petty_cash_expenses', 'period_id')) $t->unsignedBigInteger('period_id')->nullable()->index();  // عضو دوره بسته (قفل)
            if (!Schema::hasColumn('petty_cash_expenses', 'gl_entry_id')) $t->unsignedBigInteger('gl_entry_id')->nullable()->index(); // سند حسابداری صادرشده
        });
        Schema::table('petty_cash_charges', function (Blueprint $t) {
            if (!Schema::hasColumn('petty_cash_charges', 'period_id')) $t->unsignedBigInteger('period_id')->nullable()->index();
        });
    }

    /* ═══════════ v545 — یکسان‌سازی نام بانک: رفاه/بانک رفاه/بانک رفاه کارگران → «رفاه کارگران» ═══════════ */
    private function upV545UnifyBankNames(): void
    {
        // idempotent — روی همه جدول‌های دارای bank_name؛ نصب‌های موجود هم پاک می‌شوند
        $variants = ['رفاه', 'بانک رفاه', 'بانک رفاه کارگران'];
        foreach (['bank_statements', 'bank_accounts', 'petty_cash_contact_numbers'] as $table) {
            try {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'bank_name')) {
                    DB::table($table)->whereIn('bank_name', $variants)->update(['bank_name' => 'رفاه کارگران']);
                }
            } catch (\Throwable) {
                // جدول هنوز ساخته نشده (نصب تازه) — بی‌خطر
            }
        }
    }

    /* ═══════════ v541 — مغایرت‌گیری شارژ تنخواه ↔ واریز بانکی ═══════════ */
    private function upV541ChargeReconcile(): void
    {
        /* اتصال دوطرفه شارژ دفتری ↔ تراکنش واریزی بانکی (تطبیق خودکار یا دستی) */
        Schema::table('petty_cash_charges', function (Blueprint $t) {
            if (!Schema::hasColumn('petty_cash_charges', 'txn_id')) $t->unsignedBigInteger('txn_id')->nullable()->index();      // تراکنش بانکی متناظر
            if (!Schema::hasColumn('petty_cash_charges', 'matched_at')) $t->timestamp('matched_at')->nullable();                 // زمان تطبیق
            if (!Schema::hasColumn('petty_cash_charges', 'match_type')) $t->string('match_type', 10)->nullable();               // auto | manual
        });
    }

    /* ═══════════ v539 — دفترچه مخاطبین تنخواه + دسته‌بندی واریزها + استعلام کارت/شبا (زحل) ═══════════ */
    private function upV539ContactsZohal(): void
    {
        /* 👥 دفترچه مخاطبین تنخواه — دو نوع:
         *   payer    = واریزکننده به حساب من (حقوق/تنخواه/مساعده/قرض/...)
         *   receiver = دریافت‌کننده پول از من (کارت‌به‌کارت/انتقال به دیگران)
         * هر مخاطب می‌تواند چند شماره کارت/شبا داشته باشد (جدول جدا) */
        if (!Schema::hasTable('petty_cash_contacts')) {
            Schema::create('petty_cash_contacts', function (Blueprint $t) {
                $t->id();
                $t->foreignId('fund_id')->constrained('petty_cash_funds')->cascadeOnDelete();
                $t->string('kind', 10)->index();               // payer | receiver | both
                $t->string('name', 150);                       // نام و نام خانوادگی مخاطب
                $t->string('relation', 100)->nullable();       // نسبت/سمت (حسابدار شرکت، دوست، فروشنده و...)
                $t->string('mobile', 15)->nullable();
                $t->text('notes')->nullable();
                $t->timestamps();
            });
        }

        /* 💳 شماره‌های کارت/شبا/حساب هر مخاطب + نتیجه استعلام زحل */
        if (!Schema::hasTable('petty_cash_contact_numbers')) {
            Schema::create('petty_cash_contact_numbers', function (Blueprint $t) {
                $t->id();
                $t->foreignId('contact_id')->nullable()->constrained('petty_cash_contacts')->nullOnDelete();
                $t->foreignId('fund_id')->constrained('petty_cash_funds')->cascadeOnDelete();
                $t->string('number_type', 10)->index();        // card | iban | account
                $t->string('number', 34)->index();             // ۱۶ رقم کارت / IR+۲۴ رقم شبا / شماره حساب
                $t->string('owner_name', 150)->nullable();     // نام صاحب — دستی یا از استعلام زحل
                $t->string('bank_name', 80)->nullable();       // نام بانک (از استعلام یا پیش‌شماره کارت)
                $t->string('inquiry_status', 12)->default('none'); // none | pending | ok | failed
                $t->string('inquiry_message', 300)->nullable();// پیام خطای استعلام (در صورت شکست)
                $t->timestamp('inquired_at')->nullable();      // زمان آخرین استعلام موفق
                $t->timestamps();
                $t->unique(['fund_id', 'number_type', 'number'], 'pcn_fund_number_unique');
            });
        }

        /* تراکنش بانکی: دسته‌بندی واریز + توضیح کاربر + مخاطب طرف تراکنش + شماره کارت/شبا طرف مقابل */
        Schema::table('bank_transactions', function (Blueprint $t) {
            if (!Schema::hasColumn('bank_transactions', 'deposit_category')) $t->string('deposit_category', 30)->nullable()->index(); // حقوق | تنخواه | مساعده | قرض | ...
            if (!Schema::hasColumn('bank_transactions', 'user_note')) $t->string('user_note', 500)->nullable();                       // توضیحات کاربر روی تراکنش (واریز/برداشت)
            if (!Schema::hasColumn('bank_transactions', 'contact_id')) $t->unsignedBigInteger('contact_id')->nullable()->index();     // مخاطب طرف تراکنش (واریزکننده/دریافت‌کننده)
            if (!Schema::hasColumn('bank_transactions', 'counterparty_no')) $t->string('counterparty_no', 34)->nullable()->index();   // شماره کارت/شبا طرف مقابل (استخراج از شرح)
            if (!Schema::hasColumn('bank_transactions', 'counterparty_name')) $t->string('counterparty_name', 150)->nullable();       // نام صاحب شماره کارت/شبا (از استعلام زحل یا دفترچه)
        });
    }

    /* ═══════════ v538 — گردش بازبینی تنخواه: بازبین پیش‌فرض (مدیر) + ارجاع بازبینی ═══════════ */
    private function upV538PettyReview(): void
    {
        /* بازبین پیش‌فرض تنخواه: هزینه‌های جدید خودکار به او ارجاع می‌شوند (مثلاً مدیر/مدیرعامل)
         * سپس قابل ارجاع به افراد دیگر (حسابدار، مدیرعامل، ...) است */
        Schema::table('petty_cash_funds', function (Blueprint $t) {
            if (!Schema::hasColumn('petty_cash_funds', 'default_reviewer_id')) $t->unsignedBigInteger('default_reviewer_id')->nullable()->index();
        });

        /* بازبین تعیین‌شده فعلی هر هزینه (reviewer_id) — جدا از reviewed_by (کسی که عملاً تایید/رد کرد) */
        Schema::table('petty_cash_expenses', function (Blueprint $t) {
            if (!Schema::hasColumn('petty_cash_expenses', 'reviewer_id')) $t->unsignedBigInteger('reviewer_id')->nullable()->index();
        });
    }

    /* ═══════════ v531 — تنخواه پیشرفته: ایمپورت بانکی + تفکیک نوع + هزینه سرجمع ═══════════ */
    private function upV531PettyPro(): void
    {
        /* صورتحساب بانکی متصل به تنخواه (fund_id) — درون‌ریزی مستقیم تنخواه‌دار */
        Schema::table('bank_statements', function (Blueprint $t) {
            if (!Schema::hasColumn('bank_statements', 'fund_id')) $t->unsignedBigInteger('fund_id')->nullable()->index(); // تنخواه مربوطه
            if (!Schema::hasColumn('bank_statements', 'dupes_count')) $t->unsignedInteger('dupes_count')->default(0);      // تعداد تراکنش تکراری حذف‌شده
            if (!Schema::hasColumn('bank_statements', 'cross_dupes_count')) $t->unsignedInteger('cross_dupes_count')->default(0); // (v5.32) تکراری بین‌فرمتی (مغایرت‌گیری)
        });

        /* نوع تراکنش (تفکیک خودکار از شرح) + اتصال به هزینه سرجمع تنخواه
         * (v5.32) serial/doc_norm: کلیدهای مغایرت‌گیری بین‌فرمتی | label: عنوان هزینه‌کرد دلخواه کاربر */
        Schema::table('bank_transactions', function (Blueprint $t) {
            if (!Schema::hasColumn('bank_transactions', 'txn_kind')) $t->string('txn_kind', 20)->nullable()->index();     // pos | online | card_to_card | transfer_in | ...
            if (!Schema::hasColumn('bank_transactions', 'expense_id')) $t->unsignedBigInteger('expense_id')->nullable()->index(); // هزینه سرجمع تنخواه
            if (!Schema::hasColumn('bank_transactions', 'serial')) $t->string('serial', 30)->nullable()->index();          // شماره رهگیری/سریال (ستون یا ش·پ استخراجی از شرح)
            if (!Schema::hasColumn('bank_transactions', 'doc_norm')) $t->string('doc_norm', 30)->nullable()->index();      // شماره سند نرمال (بدون صفر ابتدایی) — کلید مغایرت‌گیری
            if (!Schema::hasColumn('bank_transactions', 'label')) $t->string('label', 200)->nullable();                    // عنوان هزینه‌کرد دلخواه تنخواه‌دار
        });

        /* هزینه سرجمع: پرچم + تعداد اقلام */
        Schema::table('petty_cash_expenses', function (Blueprint $t) {
            if (!Schema::hasColumn('petty_cash_expenses', 'is_grouped')) $t->boolean('is_grouped')->default(false);   // هزینه سرجمع چند قلم
            if (!Schema::hasColumn('petty_cash_expenses', 'items_count')) $t->unsignedInteger('items_count')->default(0);
        });

        /* ریز اقلام هزینه سرجمع (لیست جداگانه قابل چاپ و ضمیمه) */
        if (!Schema::hasTable('petty_cash_expense_items')) {
            Schema::create('petty_cash_expense_items', function (Blueprint $t) {
                $t->id();
                $t->foreignId('expense_id')->constrained('petty_cash_expenses')->cascadeOnDelete();
                $t->string('jdate', 10);                     // تاریخ شمسی قلم
                $t->string('time', 8)->nullable();           // ساعت (از گردش بانکی)
                $t->string('description', 400)->nullable();  // شرح قلم (از شرح تراکنش/فایل)
                $t->decimal('amount', 15, 0)->default(0);    // مبلغ قلم (ریال)
                $t->unsignedBigInteger('txn_id')->nullable()->index(); // گردش بانکی مبدا (در سرجمع تراکنش‌ها)
                $t->unsignedSmallInteger('sort')->default(0);
                $t->timestamps();
            });
        }
    }

    /* ═══════════ v526 — فیلدهای فرم «پرسشنامه شناسائی و نامنویسی متمرکز مخاطبان» تامین اجتماعی ═══════════ */
    private function upV526TaminForm(): void
    {
        /* همه اقلام اطلاعاتی فرم رسمی (پیوست شماره یک) که در پرونده پرسنل نبود:
         * دین/مذهب، گروه خونی، تحصیلات (سال اخذ/رشته)، اقامت (استان/شهر/کدپستی/
         * تلفن ثابت/ایمیل/تاریخ شروع سکونت)، بانک (نوع حساب/تاریخ افتتاح/نام و کد شعبه)،
         * دو نفر آشنا، بیماری خاص، سابقه بیمه‌ای گذشته (JSON) */
        Schema::table('personnel', function (Blueprint $t) {
            // هویتی تکمیلی
            if (!Schema::hasColumn('personnel', 'religion'))        $t->string('religion', 30)->nullable();        // دین (پیش‌فرض اسلام)
            if (!Schema::hasColumn('personnel', 'religion_branch')) $t->string('religion_branch', 30)->nullable(); // مذهب (شیعه/سنی/...)
            if (!Schema::hasColumn('personnel', 'blood_type'))      $t->string('blood_type', 5)->nullable();       // گروه خونی
            if (!Schema::hasColumn('personnel', 'issue_district'))  $t->string('issue_district', 80)->nullable();  // بخش صدور شناسنامه
            if (!Schema::hasColumn('personnel', 'birth_country'))   $t->string('birth_country', 60)->nullable();   // کشور محل تولد (پیش‌فرض ایران)
            // تحصیلی
            if (!Schema::hasColumn('personnel', 'education_year'))  $t->string('education_year', 4)->nullable();   // سال اخذ مدرک
            if (!Schema::hasColumn('personnel', 'education_field')) $t->string('education_field', 100)->nullable();// رشته تحصیلی
            // اقامت
            if (!Schema::hasColumn('personnel', 'province'))        $t->string('province', 60)->nullable();        // استان
            if (!Schema::hasColumn('personnel', 'city'))            $t->string('city', 60)->nullable();            // شهر
            if (!Schema::hasColumn('personnel', 'postal_code'))     $t->string('postal_code', 10)->nullable();     // کد پستی ۱۰ رقمی
            if (!Schema::hasColumn('personnel', 'landline'))        $t->string('landline', 15)->nullable();        // تلفن ثابت
            if (!Schema::hasColumn('personnel', 'city_code'))       $t->string('city_code', 5)->nullable();        // کد شهر
            if (!Schema::hasColumn('personnel', 'email'))           $t->string('email', 120)->nullable();          // نشانی الکترونیکی
            if (!Schema::hasColumn('personnel', 'residence_since')) $t->string('residence_since', 10)->nullable(); // تاریخ شروع سکونت (شمسی)
            // بانکی تکمیلی
            if (!Schema::hasColumn('personnel', 'bank_account_type'))   $t->string('bank_account_type', 30)->nullable();  // نوع حساب
            if (!Schema::hasColumn('personnel', 'bank_open_jdate'))     $t->string('bank_open_jdate', 10)->nullable();    // تاریخ افتتاح
            if (!Schema::hasColumn('personnel', 'bank_branch_name'))    $t->string('bank_branch_name', 100)->nullable();  // نام شعبه
            if (!Schema::hasColumn('personnel', 'bank_branch_code'))    $t->string('bank_branch_code', 10)->nullable();   // کد شعبه
            // آشنایان (دو نفر — الزام فرم)
            if (!Schema::hasColumn('personnel', 'contact1_json')) $t->text('contact1_json')->nullable(); // {name,family,national,phone,mobile,ins_no,address}
            if (!Schema::hasColumn('personnel', 'contact2_json')) $t->text('contact2_json')->nullable();
            // بیماری خاص
            if (!Schema::hasColumn('personnel', 'special_disease'))       $t->string('special_disease', 20)->nullable();  // none|thalassemia|hemophilia|renal
            if (!Schema::hasColumn('personnel', 'special_disease_since')) $t->string('special_disease_since', 10)->nullable();
            // سابقه بیمه‌ای گذشته (جدول اظهارات صفحه دوم فرم) — [{type,ins_no,workshop,code,from,to,job,branch,province}]
            if (!Schema::hasColumn('personnel', 'past_insurance_json')) $t->text('past_insurance_json')->nullable();
            // معاینات قبل از استخدام (تاییدیه کارفرما)
            if (!Schema::hasColumn('personnel', 'pre_employment_exam')) $t->boolean('pre_employment_exam')->nullable();
        });

        // اطلاعات کارفرمای فرم: شماره ملی کارفرما + شناسه حقوقی کارگاه (تنظیمات AppSetting — بدون نیاز به جدول)
    }

    /* ═══════════ v525 — بانک انواع مزایای مزدی (قابل افزودن/ویرایش/غیرفعال‌سازی توسط مدیر) ═══════════ */
    private function upV525AllowanceTypes(): void
    {
        /* هر «گزینه» سطح مزدی یک رکورد قابل مدیریت است — به‌جای الگوهای ثابت کد.
         * ویرایش نوع می‌تواند (به انتخاب مدیر) به ردیف‌های موجود پرسنل هم منتقل شود. */
        if (!Schema::hasTable('allowance_types')) Schema::create('allowance_types', function (Blueprint $t) {
            $t->id();
            $t->string('title', 150)->unique();               // عنوان: حق سرپرستی، ایاب و ذهاب...
            $t->string('nature', 12)->default('welfare');     // welfare رفاهی (معاف مالیات) | job شغلی (مشمول)
            $t->boolean('insurable')->default(true);          // پیش‌فرض مشمول بیمه (م۳۰ ق.ت.ا)
            $t->decimal('default_amount', 15, 0)->default(0); // مبلغ پیشنهادی ماهانه (۰ = بدون پیش‌فرض)
            $t->boolean('active')->default(true);             // غیرفعال = در فهرست انتخاب نمی‌آید (سابقه می‌ماند)
            $t->unsignedSmallInteger('sort')->default(0);
            $t->string('note', 300)->nullable();              // مبنای قانونی/توضیح مدیر
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        // اتصال اختیاری ردیف پرسنل به نوع (برای «اعمال گروهی ویرایش نوع» و گزارش‌گیری)
        Schema::table('personnel_allowances', function (Blueprint $t) {
            if (!Schema::hasColumn('personnel_allowances', 'allowance_type_id')) {
                $t->foreignId('allowance_type_id')->nullable()->constrained('allowance_types')->nullOnDelete();
            }
        });
    }

    private function downV525AllowanceTypes(): void
    {
        Schema::dropIfExists('allowance_types');
    }

    /* ═══════════ v523 — سایر سطوح مزدی اختصاصی هر پرسنل + موتور مالیات منطبق با آرای دیوان عدالت اداری ═══════════ */
    private function upV523WageLevelsAndTax(): void
    {
        /* ① «سایر سطوح مزدی» — مزایای اختصاصی حقوق هر پرسنل (ماده ۳۶ ق.کار):
         *    هر پرسنل می‌تواند بی‌نهایت ردیف مزایای ماهانه با شرایط متفاوت داشته باشد.
         *    برای هر ردیف، ماهیت مالیاتی/بیمه‌ای جداگانه مشخص می‌شود:
         *    - nature=welfare  → مزایای رفاهی/انگیزشی «به تبع شاغل» — معاف از مالیات حقوق
         *      (آرای هیات عمومی دیوان عدالت اداری: ۶۰۱ مورخ ۸۹/۱۲/۹، اصلاحی ۷۳ مورخ ۹۸/۱/۲۷،
         *       ۱۹۵۶-۱۹۵۷ مورخ ۹۹/۱۲/۱۹، ۱۱۸۵ مورخ ۱۴۰۱/۶/۲۹، ۱۰۶۵۴۱۱ مورخ ۱۴۰۳/۵/۹،
         *       ۷۰۸۱۸۹ مورخ ۱۴۰۴/۳/۲۰ و ۸۷۶۵۴۶ مورخ ۱۴۰۵/۴/۹ + بخشنامه ۲۰۰/۱۴۰۳/۳۹)
         *    - nature=job      → مزایای «مربوط به شغل» ماده ۸۳ ق.م.م — مشمول مالیات
         */
        if (!Schema::hasTable('personnel_allowances')) Schema::create('personnel_allowances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->string('title', 150);                          // عنوان: حق سرپرستی، فوق‌العاده سختی کار، ایاب و ذهاب...
            $t->decimal('amount', 15, 0)->default(0);          // مبلغ ماهانه (ریال)
            $t->string('nature', 12)->default('welfare');      // welfare رفاهی/انگیزشی (معاف مالیات) | job مربوط به شغل (مشمول)
            $t->boolean('insurable')->default(true);           // مشمول کسر حق بیمه؟ (م۳۰ ق.ت.ا — نقدی مستمر)
            $t->boolean('active')->default(true);              // فعال؟ (تعلیق بدون حذف سابقه)
            $t->string('from_jdate', 10)->nullable();          // شروع اعتبار (خالی = همیشه)
            $t->string('to_jdate', 10)->nullable();            // پایان اعتبار (خالی = تا اطلاع ثانوی)
            $t->string('note', 300)->nullable();               // مبنای پرداخت/توضیح
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['personnel_id', 'active'], 'idx_pallow_person_active');
        });

        /* ② ستون‌های جدید فیش: جمع سطوح مزدی + تفکیک شفاف مشمول/معاف مالیات
         *    (برای فهرست مالیات ماده ۸۶ و شفافیت رقم‌به‌رقم فیش) */
        Schema::table('payslips', function (Blueprint $t) {
            if (!Schema::hasColumn('payslips', 'extra_allowances'))      $t->decimal('extra_allowances', 15, 0)->default(0);      // جمع «سایر سطوح مزدی» ماه
            if (!Schema::hasColumn('payslips', 'extra_allowances_json')) $t->text('extra_allowances_json')->nullable();           // ریز ردیف‌ها (اسنپ‌شات JSON)
            if (!Schema::hasColumn('payslips', 'taxable_income'))        $t->decimal('taxable_income', 15, 0)->default(0);        // درآمد مشمول مالیات (پس از کسر رفاهیات معاف)
            if (!Schema::hasColumn('payslips', 'tax_exempt_welfare'))    $t->decimal('tax_exempt_welfare', 15, 0)->default(0);    // جمع مزایای رفاهی معاف (مستند آرای دیوان)
        });

        /* ③ کلید سیاست مالیاتی در تنظیمات سال حقوق:
         *    welfare_tax_exempt = معافیت مزایای رفاهی طبق آرای دیوان (پیش‌فرض روشن — قانونی) */
        Schema::table('payroll_settings', function (Blueprint $t) {
            if (!Schema::hasColumn('payroll_settings', 'welfare_tax_exempt')) $t->boolean('welfare_tax_exempt')->default(true);
        });
    }

    private function downV523WageLevelsAndTax(): void
    {
        Schema::dropIfExists('personnel_allowances');
    }

    /* ═══════════ v522 — بهبودهای عملیاتی: نامه بانکی انتخابی، بارکد فرم‌ها، تاریخچه رویت، مرخصی↔حضورغیاب، آنالیز QC، قطعات مشترک ═══════════ */
    private function upV522Enhancements(): void
    {
        /* ① نامه بانکی: ثبت اینکه هر پرسنل در کدام نامه‌ها آمده + امکان نامه برای «تعداد مشخصی از پرسنل»
         *    (حذف قید unique(year,month) لازم نیست — نامه‌های بعدی همان ماه با scope=custom مجازند) */
        Schema::table('bank_payroll_letters', function (Blueprint $t) {
            if (!Schema::hasColumn('bank_payroll_letters', 'scope')) {
                $t->string('scope', 12)->default('all');      // all = همه پرسنل ماه | custom = انتخابی
            }
        });

        /* ② بارکد اختصاصی فرم‌های چاپی: توکن عمومی روی درخواست‌های مرخصی/مساعده/وام */
        Schema::table('leave_requests', function (Blueprint $t) {
            if (!Schema::hasColumn('leave_requests', 'public_token')) $t->string('public_token', 64)->nullable()->unique();
            if (!Schema::hasColumn('leave_requests', 'shift_title'))  $t->string('shift_title', 100)->nullable();   // شیفت انتخابی کاربر در روز مرخصی
            if (!Schema::hasColumn('leave_requests', 'shift_hours'))  $t->string('shift_hours', 40)->nullable();    // ساعت کاری شیفت (مثل 07:00-19:00)
            if (!Schema::hasColumn('leave_requests', 'attendance_synced_at')) $t->timestamp('attendance_synced_at')->nullable(); // زمان درج در جدول حضورغیاب
            // اسنپ‌شات هویتی برای «تطابق نام و کد ملی» هنگام درج مرخصی در حضورغیاب (ضد تداخل ثبتِ نیابتی مدیران)
            if (!Schema::hasColumn('leave_requests', 'snap_full_name'))     $t->string('snap_full_name', 180)->nullable();
            if (!Schema::hasColumn('leave_requests', 'snap_national_code')) $t->string('snap_national_code', 10)->nullable();
        });
        Schema::table('money_requests', function (Blueprint $t) {
            if (!Schema::hasColumn('money_requests', 'public_token')) $t->string('public_token', 64)->nullable()->unique();
        });

        /* ③ تاریخچه رویت درخواست‌ها — چه کسی، چه زمانی، کدام درخواست را دید */
        if (!Schema::hasTable('request_views')) Schema::create('request_views', function (Blueprint $t) {
            $t->id();
            $t->string('viewable_type', 30);               // leave_request | money_request
            $t->unsignedBigInteger('viewable_id');
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('jdt', 20);                         // شمسی خوانا 1405/05/29 14:30
            $t->timestamp('viewed_at')->useCurrent();
            $t->index(['viewable_type', 'viewable_id'], 'idx_reqview_viewable');
        });

        /* ④ آنالیز کامل پودر ماهی (بر پایه IFFO/FAO/استاندارد ملی): فیلدهای تکمیلی روی qc_tests */
        Schema::table('qc_tests', function (Blueprint $t) {
            if (!Schema::hasColumn('qc_tests', 'ash_pct'))        $t->decimal('ash_pct', 5, 2)->nullable();        // خاکستر
            if (!Schema::hasColumn('qc_tests', 'sand_pct'))       $t->decimal('sand_pct', 5, 2)->nullable();       // خاکستر نامحلول در اسید (شن)
            if (!Schema::hasColumn('qc_tests', 'fiber_pct'))      $t->decimal('fiber_pct', 5, 2)->nullable();      // فیبر خام
            if (!Schema::hasColumn('qc_tests', 'histamine_ppm'))  $t->decimal('histamine_ppm', 8, 1)->nullable();  // هیستامین ppm
            if (!Schema::hasColumn('qc_tests', 'digestibility_pct')) $t->decimal('digestibility_pct', 5, 2)->nullable(); // هضم‌پذیری پپسین
            if (!Schema::hasColumn('qc_tests', 'ammonia_pct'))    $t->decimal('ammonia_pct', 5, 2)->nullable();    // ازت آمونیاکی
            if (!Schema::hasColumn('qc_tests', 'peroxide_meq'))   $t->decimal('peroxide_meq', 6, 1)->nullable();   // عدد پراکسید روغن meq/kg
            if (!Schema::hasColumn('qc_tests', 'antioxidant_ppm'))$t->decimal('antioxidant_ppm', 8, 1)->nullable();// آنتی‌اکسیدان (اتوکسی‌کوئین) ppm
            if (!Schema::hasColumn('qc_tests', 'salmonella'))     $t->string('salmonella', 12)->nullable();        // negative | positive
            if (!Schema::hasColumn('qc_tests', 'enterobacteria')) $t->string('enterobacteria', 30)->nullable();    // cfu/g
            if (!Schema::hasColumn('qc_tests', 'sample_no'))      $t->string('sample_no', 40)->nullable();         // شماره نمونه آزمایشگاه
        });

        /* ⑤ قطعات مشترک: هر قلم انبار می‌تواند به چند دستگاه متصل باشد */
        if (!Schema::hasTable('machine_item_links')) Schema::create('machine_item_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('machine_id')->constrained('machines')->cascadeOnDelete();
            $t->foreignId('warehouse_item_id')->constrained('warehouse_items')->cascadeOnDelete();
            $t->string('note', 200)->nullable();           // محل نصب/کاربرد در این دستگاه
            $t->timestamps();
            $t->unique(['machine_id', 'warehouse_item_id'], 'mil_machine_item_unique');
        });

        /* ⑥ چک‌لیست هفتگی دستگاه‌ها */
        if (!Schema::hasTable('machine_checklist_items')) Schema::create('machine_checklist_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('machine_id')->constrained('machines')->cascadeOnDelete();
            $t->string('title', 250);                      // شرح آیتم کنترلی هفتگی
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        /* ⑥ب اسناد فنی دستگاه: نقشه طراحی/ساخت، کاتالوگ، دفترچه و هر جزئیات فنی */
        if (!Schema::hasTable('machine_documents')) Schema::create('machine_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('machine_id')->constrained('machines')->cascadeOnDelete();
            $t->string('kind', 20)->default('other');      // drawing نقشه | catalog کاتالوگ | manual دفترچه | cert گواهی | other
            $t->string('title', 200);
            $t->string('path', 300);                       // مسیر فایل (فقط با Media::url سرو می‌شود)
            $t->string('original_name', 200)->nullable();
            $t->unsignedBigInteger('size_bytes')->default(0);
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        /* ⑥ج اطلاع‌رسانی خودکار سرویس دوره‌ای به نفر فنی (پیامک/پیام‌رسان) */
        Schema::table('machine_services', function (Blueprint $t) {
            if (!Schema::hasColumn('machine_services', 'notify_personnel_id')) {
                $t->foreignId('notify_personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
            }
            if (!Schema::hasColumn('machine_services', 'notify_days_before')) $t->unsignedTinyInteger('notify_days_before')->default(3);
            if (!Schema::hasColumn('machine_services', 'last_notified_jdate')) $t->string('last_notified_jdate', 12)->nullable();
        });

        /* ⑦الف حذف قید «هر ماه فقط یک نامه بانکی» — برای نامه‌های انتخابی چند نامه در ماه مجاز است */
        try { Schema::table('bank_payroll_letters', fn (Blueprint $t) => $t->dropUnique('bank_payroll_letters_year_month_unique')); } catch (\Throwable) {}

        /* ⑦ صورتحساب آنلاین صیاد/راننده: توکن عمومی */
        Schema::table('fishermen', function (Blueprint $t) {
            if (!Schema::hasColumn('fishermen', 'public_token')) $t->string('public_token', 64)->nullable()->unique();
        });
        Schema::table('drivers', function (Blueprint $t) {
            if (!Schema::hasColumn('drivers', 'public_token')) $t->string('public_token', 64)->nullable()->unique();
        });
    }

    private function downV522Enhancements(): void
    {
        Schema::dropIfExists('machine_checklist_items');
        Schema::dropIfExists('machine_item_links');
        Schema::dropIfExists('request_views');
    }

    /* ═══════════ v521 — ارتقای Enterprise: تولید، مالی پیشرفته، HR تکمیلی، قیف فروش ═══════════ */
    private function upV521Enterprise(): void
    {
        /* ══════ ① تولید کارخانه: بچ → مراحل → خروجی + QC + بهای تمام‌شده + ردیابی Lot ══════ */
        if (!Schema::hasTable('production_batches')) Schema::create('production_batches', function (Blueprint $t) {
            $t->id();
            $t->string('batch_no', 30)->unique();          // شماره بچ/Lot: LOT-1405-0001
            $t->string('jdate', 12);                       // تاریخ شروع (شمسی)
            $t->date('date');
            $t->string('status', 15)->default('open');     // open در جریان | closed بسته (خروجی نهایی ثبت شد)
            $t->decimal('fish_input_kg', 14, 2)->default(0);   // جمع ماهی شارژشده (از قبض‌های باسکول)
            $t->decimal('fish_cost', 18, 0)->default(0);       // بهای ماهی (از باسکول/نرخ صیاد)
            $t->decimal('labor_cost', 18, 0)->default(0);      // سهم دستمزد (خودکار از حقوق ماه ÷ بچ‌ها یا دستی)
            $t->decimal('energy_cost', 18, 0)->default(0);     // انرژی (برق/گازوئیل — دستی)
            $t->decimal('depreciation_cost', 18, 0)->default(0);// سهم استهلاک (خودکار از ماژول اموال یا دستی)
            $t->decimal('overhead_cost', 18, 0)->default(0);   // سربار سایر
            $t->string('lot_token', 64)->unique();         // توکن ردیابی عمومی /lot/{token}
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('personnel')->nullOnDelete();
            $t->foreignId('gl_entry_id')->nullable();      // سند حسابداری بهای تمام‌شده
            $t->timestamps();
            $t->index(['status', 'date']);
        });

        // قبض‌های باسکول شارژشده به هر بچ (اتصال «ماهی ورودی» به تولید)
        if (!Schema::hasTable('production_batch_loads')) Schema::create('production_batch_loads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_id')->constrained('production_batches')->cascadeOnDelete();
            $t->foreignId('weighbridge_record_id')->constrained('weighbridge_records')->cascadeOnDelete();
            $t->decimal('used_kg', 14, 2);                 // وزن استفاده‌شده از این قبض (ممکن است بخشی باشد)
            $t->decimal('cost', 18, 0)->default(0);        // بهای این سهم (payable قبض یا وزن×نرخ صیاد)
            $t->timestamps();
            $t->unique(['batch_id', 'weighbridge_record_id'], 'pbl_batch_record_unique');
        });

        // مراحل فرآیند: شارژ → پخت → پرس → خشک‌کن → آسیاب/بسته‌بندی
        if (!Schema::hasTable('production_stages')) Schema::create('production_stages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_id')->constrained('production_batches')->cascadeOnDelete();
            $t->string('stage', 20);                       // charge | cook | press | dry | mill | pack
            $t->string('start_time', 8)->nullable();       // HH:MM
            $t->string('end_time', 8)->nullable();
            $t->foreignId('machine_id')->nullable()->constrained('machines')->nullOnDelete();
            $t->foreignId('operator_id')->nullable()->constrained('personnel')->nullOnDelete();
            $t->decimal('temperature', 6, 1)->nullable();  // دما (پخت/خشک‌کن)
            $t->string('note', 500)->nullable();
            $t->timestamps();
        });

        // خروجی‌های بچ: پودر (کیسه) و روغن (بشکه/کیلو) — متصل به انبار
        if (!Schema::hasTable('production_outputs')) Schema::create('production_outputs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_id')->constrained('production_batches')->cascadeOnDelete();
            $t->string('product', 20);                     // fishmeal پودر | fishoil روغن | other
            $t->decimal('quantity_kg', 14, 2);             // وزن خالص خروجی
            $t->unsignedInteger('packages')->default(0);   // تعداد کیسه/بشکه
            $t->foreignId('warehouse_item_id')->nullable()->constrained('warehouse_items')->nullOnDelete(); // ورود خودکار به انبار
            $t->unsignedBigInteger('stock_txn_id')->nullable(); // تراکنش انبار ساخته‌شده
            $t->timestamps();
        });

        // کنترل کیفیت: آزمایش هر بچ
        if (!Schema::hasTable('qc_tests')) Schema::create('qc_tests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_id')->constrained('production_batches')->cascadeOnDelete();
            $t->string('jdate', 12);
            $t->decimal('protein_pct', 5, 2)->nullable();  // درصد پروتئین (عامل اصلی قیمت)
            $t->decimal('moisture_pct', 5, 2)->nullable(); // رطوبت
            $t->decimal('fat_pct', 5, 2)->nullable();      // چربی
            $t->decimal('tvn', 6, 1)->nullable();          // TVN (تازگی — mg/100g)
            $t->decimal('salt_pct', 5, 2)->nullable();     // نمک
            $t->decimal('ffa_pct', 5, 2)->nullable();      // اسید چرب آزاد روغن
            $t->string('grade', 5)->nullable();            // درجه نهایی: A | B | C (خودکار از پروتئین/TVN + قابل‌ویرایش)
            $t->foreignId('tested_by')->nullable()->constrained('personnel')->nullOnDelete();
            $t->string('note', 500)->nullable();
            $t->timestamps();
        });

        /* ══════ ② مدیریت چک (دریافتی/پرداختی) ══════ */
        if (!Schema::hasTable('cheques')) Schema::create('cheques', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 10);                        // received دریافتی | issued پرداختی
            $t->string('cheque_no', 40);                   // شماره چک
            $t->string('sayad_no', 20)->nullable();        // شناسه صیادی ۱۶ رقمی
            $t->string('bank_name', 100);
            $t->string('branch', 100)->nullable();
            $t->string('account_no', 40)->nullable();
            $t->decimal('amount', 18, 0);
            $t->string('issue_jdate', 12)->nullable();     // تاریخ صدور
            $t->string('due_jdate', 12);                   // تاریخ سررسید (شمسی)
            $t->date('due_date')->nullable();              // میلادی برای هشدار سررسید
            $t->string('party_type', 20)->nullable();      // customer | supplier | fisherman | driver | personnel | other
            $t->unsignedBigInteger('party_id')->nullable();
            $t->string('party_name', 200);                 // نام طرف (اسنپ‌شات)
            $t->string('status', 15)->default('portfolio');// portfolio نزد صندوق | deposited واگذار به بانک | cleared وصول | bounced برگشتی | spent خرج‌شده | returned عودت
            $t->string('description', 500)->nullable();
            $t->foreignId('gl_entry_id')->nullable();      // سند ثبت اولیه
            $t->foreignId('clear_gl_entry_id')->nullable();// سند وصول/پاس
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['kind', 'status']);
            $t->index('due_date');
        });

        // تاریخچه تغییر وضعیت چک (رهگیری کامل)
        if (!Schema::hasTable('cheque_events')) Schema::create('cheque_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cheque_id')->constrained('cheques')->cascadeOnDelete();
            $t->string('from_status', 15)->nullable();
            $t->string('to_status', 15);
            $t->string('jdate', 20);
            $t->string('note', 300)->nullable();
            $t->foreignId('by_user')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        /* ══════ ③ تطبیق بانکی: اتصال گردش بانک به سند حسابداری ══════ */
        Schema::table('bank_transactions', function (Blueprint $t) {
            if (!Schema::hasColumn('bank_transactions', 'reconciled_at')) $t->timestamp('reconciled_at')->nullable();
            if (!Schema::hasColumn('bank_transactions', 'reconciled_entry_id')) $t->unsignedBigInteger('reconciled_entry_id')->nullable();
        });
        Schema::table('gl_entries', function (Blueprint $t) {
            if (!Schema::hasColumn('gl_entries', 'bank_reconciled_at')) $t->timestamp('bank_reconciled_at')->nullable();
        });

        /* ══════ ④ اموال و استهلاک (م۱۴۹ ق.م.م) ══════ */
        if (!Schema::hasTable('fixed_assets')) Schema::create('fixed_assets', function (Blueprint $t) {
            $t->id();
            $t->string('name', 200);
            $t->foreignId('machine_id')->nullable()->constrained('machines')->nullOnDelete(); // اتصال به شناسنامه دستگاه
            $t->decimal('cost', 18, 0);                    // بهای تمام‌شده تحصیل
            $t->decimal('salvage', 18, 0)->default(0);     // ارزش اسقاط
            $t->unsignedSmallInteger('useful_life_years'); // عمر مفید (جدول استهلاکات م۱۴۹)
            $t->string('purchase_jdate', 12);
            $t->date('purchase_date')->nullable();
            $t->decimal('accumulated', 18, 0)->default(0); // استهلاک انباشته تاکنون
            $t->boolean('active')->default(true);
            $t->string('note', 300)->nullable();
            $t->timestamps();
        });
        if (!Schema::hasTable('depreciation_runs')) Schema::create('depreciation_runs', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year');              // سال شمسی
            $t->unsignedTinyInteger('month');
            $t->decimal('total_amount', 18, 0);
            $t->foreignId('gl_entry_id')->nullable();
            $t->text('details')->nullable();               // JSON ریز هر دارایی
            $t->timestamps();
            $t->unique(['year', 'month']);
        });

        /* ══════ ⑤ بودجه‌بندی سرفصل‌ها ══════ */
        if (!Schema::hasTable('budgets')) Schema::create('budgets', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year');
            $t->unsignedTinyInteger('month')->nullable();  // null = بودجه سالانه
            $t->string('gl_code', 10);                     // سرفصل معین
            $t->decimal('amount', 18, 0);                  // سقف بودجه
            $t->string('note', 200)->nullable();
            $t->timestamps();
            $t->unique(['year', 'month', 'gl_code']);
        });

        /* ══════ ⑥ ارزیابی عملکرد (بر اساس شرح وظایف) ══════ */
        if (!Schema::hasTable('performance_reviews')) Schema::create('performance_reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->foreignId('job_description_id')->nullable()->constrained('job_descriptions')->nullOnDelete();
            $t->unsignedSmallInteger('year');
            $t->string('period', 10);                      // ماه «5» یا فصل «Q2» یا «سالانه»
            $t->string('status', 15)->default('draft');    // draft | final
            $t->decimal('total_score', 5, 2)->default(0);  // میانگین وزنی ۰ تا ۵
            $t->decimal('bonus_suggestion', 18, 0)->default(0); // پیشنهاد پاداش (اتصال به پاداش تولید)
            $t->foreignId('reviewer_id')->nullable()->constrained('personnel')->nullOnDelete();
            $t->string('jdate', 12);
            $t->text('summary')->nullable();
            $t->timestamps();
            $t->unique(['personnel_id', 'year', 'period'], 'perf_person_period_unique');
        });
        if (!Schema::hasTable('performance_review_items')) Schema::create('performance_review_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('review_id')->constrained('performance_reviews')->cascadeOnDelete();
            $t->string('criterion', 300);                  // معیار (بند شرح وظایف یا معیار عمومی)
            $t->decimal('score', 3, 1);                    // نمره ۰ تا ۵
            $t->decimal('weight', 4, 1)->default(1);       // وزن
            $t->string('note', 300)->nullable();
            $t->timestamps();
        });

        /* ══════ ⑦ HSE: حوادث کار + تجهیزات حفاظت فردی ══════ */
        if (!Schema::hasTable('hse_incidents')) Schema::create('hse_incidents', function (Blueprint $t) {
            $t->id();
            $t->string('incident_no', 20)->unique();       // HSE-1405-0001
            $t->string('jdate', 12);
            $t->string('time', 8)->nullable();
            $t->string('kind', 20);                        // injury حادثه جرحی | near_miss شبه‌حادثه | property خسارت اموال | fire حریق
            $t->string('severity', 15)->default('minor');  // minor | moderate | severe | fatal
            $t->foreignId('personnel_id')->nullable()->constrained('personnel')->nullOnDelete(); // مصدوم
            $t->string('location', 200)->nullable();
            $t->text('description');
            $t->unsignedSmallInteger('days_lost')->default(0);  // روزهای ازکارافتادگی
            $t->boolean('reported_ta')->default(false);    // گزارش به تامین اجتماعی (م۶۵ — مهلت ۳ روز!)
            $t->string('reported_ta_jdate', 12)->nullable();
            $t->text('actions')->nullable();               // اقدامات اصلاحی
            $t->string('status', 15)->default('open');     // open | closed
            $t->foreignId('reported_by')->nullable()->constrained('personnel')->nullOnDelete();
            $t->timestamps();
        });
        if (!Schema::hasTable('ppe_issues')) Schema::create('ppe_issues', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->string('item', 150);                       // کلاه/کفش/دستکش/ماسک/گوشی...
            $t->unsignedSmallInteger('qty')->default(1);
            $t->string('issue_jdate', 12);
            $t->string('expire_jdate', 12)->nullable();    // تعویض بعدی
            $t->string('note', 200)->nullable();
            $t->timestamps();
        });

        /* ══════ ⑧ آموزش و گواهینامه‌های پرسنل ══════ */
        if (!Schema::hasTable('personnel_trainings')) Schema::create('personnel_trainings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->string('title', 200);                      // دوره: اپراتوری دیگ بخار، اطفاء حریق...
            $t->string('institute', 200)->nullable();
            $t->string('cert_no', 60)->nullable();
            $t->string('issue_jdate', 12)->nullable();
            $t->string('expire_jdate', 12)->nullable();    // انقضا (یادآور خودکار)
            $t->string('file_path')->nullable();           // اسکن گواهینامه
            $t->timestamps();
        });

        /* ══════ ⑨ قیف فروش: سرنخ → پیگیری → پیش‌فاکتور → فاکتور ══════ */
        if (!Schema::hasTable('leads')) Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->string('name', 200);                       // نام شخص/شرکت
            $t->string('phone', 20)->nullable();
            $t->string('city', 100)->nullable();
            $t->string('source', 50)->nullable();          // معرفی/نمایشگاه/سایت/تماس سرد...
            $t->string('product_interest', 200)->nullable();// پودر ۶۰٪ / روغن...
            $t->string('status', 20)->default('new');      // new | contacted | negotiation | proforma | won | lost
            $t->decimal('expected_value', 18, 0)->default(0);
            $t->string('next_followup_jdate', 12)->nullable(); // یادآور پیگیری بعدی
            $t->foreignId('assigned_to')->nullable()->constrained('personnel')->nullOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete(); // پس از برد
            $t->string('lost_reason', 300)->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['status', 'next_followup_jdate']);
        });
        if (!Schema::hasTable('lead_activities')) Schema::create('lead_activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $t->string('kind', 20)->default('call');       // call | meeting | message | note
            $t->string('jdate', 20);
            $t->text('note');
            $t->foreignId('by_personnel')->nullable()->constrained('personnel')->nullOnDelete();
            $t->timestamps();
        });
        if (!Schema::hasTable('proformas')) Schema::create('proformas', function (Blueprint $t) {
            $t->id();
            $t->string('pf_no', 30)->unique();             // PF-1405-0001
            $t->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->string('buyer_name', 200);
            $t->string('jdate', 12);
            $t->unsignedSmallInteger('validity_days')->default(7); // اعتبار پیشنهاد
            $t->decimal('total', 18, 0)->default(0);
            $t->string('status', 15)->default('draft');    // draft | sent | accepted | expired | converted
            $t->foreignId('invoice_id')->nullable();       // فاکتور تبدیل‌شده
            $t->string('public_token', 64)->unique();
            $t->text('terms')->nullable();
            $t->timestamps();
        });
        if (!Schema::hasTable('proforma_items')) Schema::create('proforma_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('proforma_id')->constrained('proformas')->cascadeOnDelete();
            $t->string('title', 300);
            $t->decimal('qty', 12, 2);
            $t->string('unit', 30)->default('kg');
            $t->decimal('fee', 18, 0);
            $t->decimal('total', 18, 0);
            $t->timestamps();
        });

        /* ══════ ⑩ گزارش‌ساز دلخواه ══════ */
        if (!Schema::hasTable('saved_reports')) Schema::create('saved_reports', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('module', 40);                      // personnel | invoices | weighbridge | payslips | cheques | leads ...
            $t->text('columns');                           // JSON ستون‌های انتخابی
            $t->text('filters')->nullable();               // JSON فیلترها
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        /* ══════ ⑪ 2FA و نشست‌ها ══════ */
        Schema::table('users', function (Blueprint $t) {
            if (!Schema::hasColumn('users', 'totp_secret')) $t->string('totp_secret', 64)->nullable();     // کلید TOTP (رمزشده)
            if (!Schema::hasColumn('users', 'totp_enabled')) $t->boolean('totp_enabled')->default(false);  // ورود دومرحله‌ای
            if (!Schema::hasColumn('users', 'session_epoch')) $t->unsignedInteger('session_epoch')->default(1); // خروج از همه دستگاه‌ها
        });
    }

    /* ═══════════ v518 — شرح وظایف: سند وظایف + تخصیص + ابلاغ + تاییدیه ═══════════ */
    private function upV518JobDescriptions(): void
    {
        /* سند شرح وظایف (برای یک مسئولیت/سِمت) */
        if (!Schema::hasTable('job_descriptions')) Schema::create('job_descriptions', function (Blueprint $t) {
            $t->id();
            $t->string('title');                            // عنوان مسئولیت: اپراتور دیگ بخار، مسئول باسکول...
            $t->text('summary')->nullable();                // شرح کلی مسئولیت
            $t->unsignedInteger('version')->default(1);     // شماره نسخه — با هر بروزرسانی +۱
            $t->string('jdate', 20);                        // تاریخ تدوین (شمسی)
            $t->string('updated_jdate', 20)->nullable();    // تاریخ آخرین بروزرسانی (شمسی)
            $t->string('status', 15)->default('active');    // active | archived
            $t->foreignId('created_by')->nullable()->constrained('personnel')->nullOnDelete();
            $t->timestamps();
        });

        /* بندهای وظایف (هر سند چند بند) */
        if (!Schema::hasTable('job_description_items')) Schema::create('job_description_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('job_description_id')->constrained('job_descriptions')->cascadeOnDelete();
            $t->text('body');                               // متن بند وظیفه
            $t->string('category', 60)->nullable();         // دسته: روزانه/هفتگی/ایمنی/گزارش‌دهی...
            $t->integer('sort')->default(0);
            $t->timestamps();
        });

        /* تخصیص به پرسنل (با تیک چندنفره) + ابلاغ + تاییدیه مطالعه */
        if (!Schema::hasTable('job_description_assignments')) Schema::create('job_description_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('job_description_id')->constrained('job_descriptions')->cascadeOnDelete();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->unsignedInteger('notified_version')->default(0);   // آخرین نسخه‌ای که به او ابلاغ شده
            $t->timestamp('notified_at')->nullable();              // زمان آخرین ابلاغ
            $t->unsignedInteger('acked_version')->default(0);      // آخرین نسخه‌ای که رویت/تایید کرده
            $t->timestamp('acked_at')->nullable();                 // زمان تاییدیه
            $t->string('ack_token', 64)->unique();                 // لینک اختصاصی رویت (بدون نیاز به ورود)
            $t->timestamps();
            $t->unique(['job_description_id', 'personnel_id'], 'jd_assign_doc_person_unique'); // نام صریح کوتاه — نام پیش‌فرض لاراول ۶۶ کاراکتر می‌شد و MySQL (سقف ۶۴) خطای 1059 می‌داد
        });

        /* 🩹 ترمیم نصب‌های نیمه‌کاره v5.18: اگر جدول با خطای 1059 وسط ساخت رها شده،
         * جدول هست ولی ایندکس یکتا ندارد — اینجا با نام کوتاه اضافه می‌شود (خطای تکراری نادیده). */
        if (Schema::hasTable('job_description_assignments')) {
            try {
                Schema::table('job_description_assignments', function (Blueprint $t) {
                    $t->unique(['job_description_id', 'personnel_id'], 'jd_assign_doc_person_unique');
                });
            } catch (\Throwable) {
                // ایندکس از قبل موجود است — نصب سالم
            }
        }

        /* تاریخچه نسخه‌های سند (متن کامل هر نسخه برای استناد) */
        if (!Schema::hasTable('job_description_revisions')) Schema::create('job_description_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('job_description_id')->constrained('job_descriptions')->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->string('jdate', 20);                        // تاریخ این نسخه (شمسی)
            $t->text('snapshot');                           // JSON کامل: عنوان + شرح + بندها
            $t->string('change_note', 500)->nullable();     // شرح تغییرات این نسخه
            $t->foreignId('changed_by')->nullable()->constrained('personnel')->nullOnDelete();
            $t->timestamps();
        });
    }

    /* ═══════════ v517 — مالی بانکی یکپارچه: درون‌ریزی صورتحساب + نرخ بازه‌ای + کماطی + راننده ═══════════ */
    private function upV517BankFinance(): void
    {
        /* ---------- ① شماره حساب‌های متعدد هر شخص (پرسنل/صیاد/راننده/مشتری/تامین‌کننده/شرکت) ---------- */
        if (!Schema::hasTable('bank_accounts')) Schema::create('bank_accounts', function (Blueprint $t) {
            $t->id();
            $t->string('owner_type', 20);                  // personnel | fisherman | driver | customer | supplier | company
            $t->unsignedBigInteger('owner_id');
            $t->string('bank_name', 100);                  // نام بانک: رفاه، ملی، ملت...
            $t->string('account_no', 40)->nullable();      // شماره حساب
            $t->string('iban', 34)->nullable();            // شبا
            $t->string('card_no', 20)->nullable();         // شماره کارت
            $t->string('title', 150)->nullable();          // عنوان دلخواه: حساب حقوق، حساب شخصی...
            $t->boolean('is_default')->default(false);     // حساب پیش‌فرض واریز
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->index(['owner_type', 'owner_id']);
            $t->index('account_no');
        });

        /* ---------- ② صورتحساب‌های بانکی درون‌ریزی‌شده ---------- */
        if (!Schema::hasTable('bank_statements')) Schema::create('bank_statements', function (Blueprint $t) {
            $t->id();
            $t->string('bank_name', 100)->default('بانک رفاه کارگران');
            $t->string('holder_name')->nullable();         // «نام مشتری» از سربرگ فایل
            $t->string('account_no', 40)->nullable();      // شماره حساب از سربرگ فایل
            $t->string('account_type', 60)->nullable();    // نوع حساب
            $t->string('from_jdate', 12)->nullable();      // از تاریخ
            $t->string('to_jdate', 12)->nullable();        // تا تاریخ
            $t->string('original_name');                   // نام فایل آپلودی
            $t->string('format', 10);                      // csv | xls | xlsx | pdf
            $t->string('matched_owner_type', 20)->nullable(); // تطبیق خودکار با bank_accounts
            $t->unsignedBigInteger('matched_owner_id')->nullable();
            $t->unsignedInteger('rows_count')->default(0);
            $t->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        /* ---------- ③ گردش‌های بانکی (هر ردیف فایل) ---------- */
        if (!Schema::hasTable('bank_transactions')) Schema::create('bank_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('statement_id')->constrained('bank_statements')->cascadeOnDelete();
            $t->unsignedInteger('row_no')->default(0);     // ردیف
            $t->string('jdate', 12)->nullable();           // تاریخ شمسی
            $t->string('time', 8)->nullable();             // زمان
            $t->date('date')->nullable();                  // میلادی (برای مرتب‌سازی)
            $t->string('doc_no', 40)->nullable();          // شماره سند
            $t->string('branch', 20)->nullable();          // شعبه
            $t->string('cheque_no', 40)->nullable();       // چک/فیش
            $t->string('deposit_id', 60)->nullable();      // شناسه واریز
            $t->text('description')->nullable();           // توضیحات
            $t->decimal('withdrawal', 18, 0)->default(0);  // برداشت (ریال)
            $t->decimal('deposit', 18, 0)->default(0);     // واریز (ریال)
            $t->decimal('balance', 18, 0)->nullable();     // موجودی
            $t->string('note', 300)->nullable();           // یادداشت کاربر
            $t->string('dedup_hash', 64)->index();         // ضدتکرار درون‌ریزی
            /* طبقه‌بندی و اتصال */
            $t->string('status', 15)->default('pending');  // pending بررسی‌نشده | linked متصل | excluded غیرمرتبط با شرکت
            $t->string('link_type', 20)->nullable();       // fisherman | driver | personnel | pettycash | purchase | other
            $t->unsignedBigInteger('link_id')->nullable(); // شناسه طرف متصل
            $t->unsignedBigInteger('topic_id')->nullable();// موضوع (bank_txn_topics)
            $t->unsignedBigInteger('gl_entry_id')->nullable(); // سند حسابداری صادرشده
            $t->unsignedBigInteger('fisherman_payment_id')->nullable(); // واریزی صیاد ساخته‌شده
            $t->unsignedBigInteger('driver_payment_id')->nullable();    // واریزی راننده ساخته‌شده
            $t->timestamps();
            $t->index(['statement_id', 'status']);
            $t->index(['link_type', 'link_id']);
        });

        /* ---------- ④ موضوعات گردش (قابل ایجاد/ویرایش توسط کاربر) ---------- */
        if (!Schema::hasTable('bank_txn_topics')) Schema::create('bank_txn_topics', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);                       // پیش‌پرداخت ماهی، کرایه حمل، مساعده...
            $t->string('link_type', 20)->nullable();       // مخصوص کدام نوع طرف (null = عمومی)
            $t->string('gl_code', 10)->nullable();         // حساب معین حسابداری (بدهکار هزینه/دریافتنی)
            $t->boolean('active')->default(true);
            $t->integer('sort')->default(0);
            $t->timestamps();
        });

        /* ---------- ⑤ نرخ‌های بازه‌ای (صیاد: خرید ماهی | راننده: کرایه حمل) ---------- */
        if (!Schema::hasTable('price_periods')) Schema::create('price_periods', function (Blueprint $t) {
            $t->id();
            $t->string('scope_type', 15);                  // fisherman | driver
            $t->unsignedBigInteger('scope_id')->nullable();// null = گروهی (همه)
            $t->string('from_jdate', 12);                  // شروع بازه (شمسی)
            $t->string('to_jdate', 12);                    // پایان بازه (شمسی)
            $t->decimal('price_per_kg', 15, 2);            // نرخ هر کیلو (ریال)
            $t->string('note', 200)->nullable();
            $t->timestamps();
            $t->index(['scope_type', 'scope_id']);
        });

        /* ---------- ⑥ پاداش/کسور دستی صورتحساب (صیاد و راننده) ---------- */
        if (!Schema::hasTable('party_adjustments')) Schema::create('party_adjustments', function (Blueprint $t) {
            $t->id();
            $t->string('party_type', 15);                  // fisherman | driver
            $t->unsignedBigInteger('party_id');
            $t->string('kind', 15)->default('bonus');      // bonus پاداش | deduction کسر
            $t->string('jdate', 12);
            $t->decimal('amount', 18, 0);
            $t->string('note', 300)->nullable();
            $t->timestamps();
            $t->index(['party_type', 'party_id']);
        });

        /* ---------- ⑦ واریزی‌های راننده (مشابه واریزی صیاد) ---------- */
        if (!Schema::hasTable('driver_payments')) Schema::create('driver_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();
            $t->decimal('amount', 18, 0);
            $t->date('date');
            $t->string('jdate', 12);
            $t->string('bank_name', 100)->nullable();
            $t->string('reference_no', 60)->nullable();
            $t->string('source', 20)->default('manual');   // manual | bank_import
            $t->string('notes', 300)->nullable();
            $t->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        /* ---------- ⑧ کماطی صیاد + نرخ پیش‌فرض کرایه راننده ---------- */
        Schema::table('fishermen', function (Blueprint $t) {
            if (!Schema::hasColumn('fishermen', 'komati_enabled')) $t->boolean('komati_enabled')->default(false);        // فعال‌سازی دستمزد کماطی
            if (!Schema::hasColumn('fishermen', 'komati_per_kg')) $t->decimal('komati_per_kg', 15, 2)->default(0);       // نرخ کماطی هر کیلو (ریال)
        });
        Schema::table('drivers', function (Blueprint $t) {
            if (!Schema::hasColumn('drivers', 'default_freight_per_kg')) $t->decimal('default_freight_per_kg', 15, 2)->default(0); // نرخ پیش‌فرض کرایه هر کیلو
        });

        /* ---------- ⑨ اتصال هزینه تنخواه به طرف (صیاد/راننده/پرسنل/خرید) ---------- */
        Schema::table('petty_cash_expenses', function (Blueprint $t) {
            if (!Schema::hasColumn('petty_cash_expenses', 'link_type')) $t->string('link_type', 20)->nullable();   // fisherman | driver | personnel | purchase
            if (!Schema::hasColumn('petty_cash_expenses', 'link_id')) $t->unsignedBigInteger('link_id')->nullable();
            if (!Schema::hasColumn('petty_cash_expenses', 'topic_id')) $t->unsignedBigInteger('topic_id')->nullable(); // موضوع مشترک با گردش بانکی
        });
    }

    /* ═══════════ v516 — تکمیل جامع: نامه‌نگاری، انبار، تسک، PM، چت، فاکتور ═══════════ */
    private function upV516FullFeatures(): void
    {
        /* ---------- ① نامه داخلی: پیش‌نویس + مهلت ارجاع + پیگیری اقدام ---------- */
        Schema::table('internal_letters', function (Blueprint $t) {
            if (!Schema::hasColumn('internal_letters', 'is_draft')) $t->boolean('is_draft')->default(false);          // پیش‌نویس (هنوز ارسال نشده)
        });
        Schema::table('internal_letter_recipients', function (Blueprint $t) {
            if (!Schema::hasColumn('internal_letter_recipients', 'due_jdate')) $t->string('due_jdate', 10)->nullable();     // مهلت اقدام ارجاع (شمسی)
            if (!Schema::hasColumn('internal_letter_recipients', 'action_status')) $t->string('action_status', 20)->nullable(); // pending | done — پیگیری اقدام ارجاع
            if (!Schema::hasColumn('internal_letter_recipients', 'action_note')) $t->string('action_note', 500)->nullable();     // شرح اقدام انجام‌شده
            if (!Schema::hasColumn('internal_letter_recipients', 'action_at')) $t->timestamp('action_at')->nullable();      // زمان اعلام اقدام
        });

        /* ---------- ② پیوست‌های چندگانه نامه (داخلی + رسمی) ---------- */
        if (!Schema::hasTable('letter_attachments')) Schema::create('letter_attachments', function (Blueprint $t) {
            $t->id();
            $t->string('letter_type', 40);                 // internal | official — نوع نامه
            $t->unsignedBigInteger('letter_id');           // شناسه نامه
            $t->string('path');                            // مسیر فایل
            $t->string('original_name');                   // نام اصلی فایل
            $t->unsignedInteger('size_kb')->default(0);    // حجم (KB)
            $t->timestamps();
            $t->index(['letter_type', 'letter_id']);
        });

        /* ---------- ③ قالب‌های آماده نامه داخلی ---------- */
        if (!Schema::hasTable('letter_templates')) Schema::create('letter_templates', function (Blueprint $t) {
            $t->id();
            $t->string('title');                           // عنوان قالب: درخواست مرخصی...
            $t->string('scope', 20)->default('internal');  // internal | official
            $t->string('category', 30)->default('request');
            $t->string('subject')->nullable();             // موضوع پیش‌فرض
            $t->text('body');                              // متن قالب
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        /* ---------- ④ نامه رسمی: دبیرخانه وارده + زنجیره + رونوشت + امضای دوم + پیگیری ---------- */
        Schema::table('letters', function (Blueprint $t) {
            if (!Schema::hasColumn('letters', 'direction')) $t->string('direction', 10)->default('out');       // out صادره | in وارده
            if (!Schema::hasColumn('letters', 'incoming_no')) $t->string('incoming_no')->nullable();           // شماره وارده (اندیکاتور دبیرخانه)
            if (!Schema::hasColumn('letters', 'external_no')) $t->string('external_no')->nullable();           // شماره نامه طرف مقابل
            if (!Schema::hasColumn('letters', 'external_jdate')) $t->string('external_jdate', 12)->nullable(); // تاریخ نامه طرف مقابل
            if (!Schema::hasColumn('letters', 'scan_path')) $t->string('scan_path')->nullable();               // اسکن نامه وارده
            if (!Schema::hasColumn('letters', 'party_type')) $t->string('party_type', 20)->nullable();         // customer | supplier | partner | other — نوع طرف مکاتبه
            if (!Schema::hasColumn('letters', 'party_id')) $t->unsignedBigInteger('party_id')->nullable();     // شناسه طرف مکاتبه
            if (!Schema::hasColumn('letters', 'ref_type')) $t->string('ref_type', 12)->nullable();             // reply پاسخ | atf عطف | peyro پیرو
            if (!Schema::hasColumn('letters', 'ref_letter_id')) $t->unsignedBigInteger('ref_letter_id')->nullable(); // نامه مرجع زنجیره
            if (!Schema::hasColumn('letters', 'cc_names')) $t->text('cc_names')->nullable();                   // رونوشت‌ها (هر خط یک نام)
            if (!Schema::hasColumn('letters', 'signature2_id')) $t->unsignedBigInteger('signature2_id')->nullable(); // امضاکننده دوم
            if (!Schema::hasColumn('letters', 'followup_days')) $t->unsignedSmallInteger('followup_days')->default(0); // یادآوری پیگیری پس از n روز (۰ = ندارد)
            if (!Schema::hasColumn('letters', 'followup_done_at')) $t->timestamp('followup_done_at')->nullable();      // پاسخ رسید / پیگیری بسته شد
            if (!Schema::hasColumn('letters', 'dossier')) $t->string('dossier', 100)->nullable();              // پرونده موضوعی (طبقه‌بندی)
        });

        /* ---------- ⑤ فاکتور: تضمین یکتایی بارکد (public_token) ---------- */
        // ستون از قبل هست؛ فقط برای رکوردهای قدیمیِ بدون توکن، در Seeder/Controller تولید می‌شود.

        /* ---------- ⑥ انبار: چند انبار + انبارگردانی ---------- */
        if (!Schema::hasTable('warehouses')) Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->string('name');                            // نام انبار: انبار مرکزی، انبار قطعات...
            $t->string('location')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::table('warehouse_items', function (Blueprint $t) {
            if (!Schema::hasColumn('warehouse_items', 'warehouse_id')) $t->unsignedBigInteger('warehouse_id')->nullable(); // انبار محل نگهداری
            if (!Schema::hasColumn('warehouse_items', 'reorder_point')) $t->decimal('reorder_point', 12, 2)->default(0);   // نقطه سفارش
        });
        if (!Schema::hasTable('stocktakings')) Schema::create('stocktakings', function (Blueprint $t) {
            $t->id();
            $t->string('title');                           // عنوان انبارگردانی
            $t->unsignedBigInteger('warehouse_id')->nullable();
            $t->string('jdate', 12);                       // تاریخ شمسی
            $t->string('status', 15)->default('open');     // open | closed
            $t->foreignId('created_by')->nullable()->constrained('personnel')->nullOnDelete();
            $t->timestamps();
        });
        if (!Schema::hasTable('stocktaking_lines')) Schema::create('stocktaking_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stocktaking_id')->constrained('stocktakings')->cascadeOnDelete();
            $t->foreignId('item_id')->constrained('warehouse_items')->cascadeOnDelete();
            $t->decimal('system_qty', 12, 2)->default(0);  // موجودی سیستمی هنگام شمارش
            $t->decimal('counted_qty', 12, 2)->nullable(); // شمارش فیزیکی
            $t->string('note', 300)->nullable();
            $t->timestamps();
            $t->unique(['stocktaking_id', 'item_id']);
        });

        /* ---------- ⑦ تسک: چک‌لیست زیرکار + تکرارشونده ---------- */
        if (!Schema::hasTable('task_checklist_items')) Schema::create('task_checklist_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $t->string('title', 300);
            $t->boolean('is_done')->default(false);
            $t->integer('sort')->default(0);
            $t->timestamps();
        });
        Schema::table('tasks', function (Blueprint $t) {
            if (!Schema::hasColumn('tasks', 'repeat_interval')) $t->string('repeat_interval', 15)->nullable(); // daily | weekly | monthly — تکرارشونده
        });

        /* ---------- ⑧ دستگاه‌ها: سرویس دوره‌ای (PM) ---------- */
        if (!Schema::hasTable('machine_services')) Schema::create('machine_services', function (Blueprint $t) {
            $t->id();
            $t->foreignId('machine_id')->constrained('machines')->cascadeOnDelete();
            $t->string('title');                           // شرح سرویس: تعویض روغن، فیلتر...
            $t->unsignedSmallInteger('interval_days');     // بازه تکرار (روز)
            $t->date('last_done')->nullable();             // آخرین انجام
            $t->string('last_done_jdate', 12)->nullable();
            $t->date('next_due')->nullable();              // سررسید بعدی
            $t->string('next_due_jdate', 12)->nullable();
            $t->text('notes')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        /* ---------- ⑨ چت: پین/ستاره پیام ---------- */
        if (!Schema::hasTable('chat_message_stars')) Schema::create('chat_message_stars', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('message_id');
            $t->unsignedBigInteger('personnel_id');
            $t->string('kind', 10)->default('star');       // star ستاره شخصی | pin سنجاق گروهی
            $t->timestamps();
            $t->unique(['message_id', 'personnel_id', 'kind']);
        });

        /* ---------- ⑩ داشبورد: ترجیحات ویجت هر کاربر ---------- */
        Schema::table('users', function (Blueprint $t) {
            if (!Schema::hasColumn('users', 'dashboard_prefs')) $t->text('dashboard_prefs')->nullable(); // JSON ویجت‌های فعال/غیرفعال
        });
    }

    /* ═══════════ v514 — بازه‌های چندگانه ورود/خروج روزانه ═══════════ */
    private function upV514AttendanceSessions(): void
    {
        // ورود/خروج‌های متعدد یک روز (مرخصی ساعتی وسط شیفت، ماموریت ساعتی...)
        if (!Schema::hasTable('attendance_sessions')) {
            Schema::create('attendance_sessions', function (Blueprint $t) {
                $t->id();
                $t->foreignId('attendance_record_id')->constrained('attendance_records')->cascadeOnDelete();
                $t->unsignedTinyInteger('seq')->default(1);   // بازه ۱، ۲، ۳...
                $t->time('in_time')->nullable();
                $t->time('out_time')->nullable();
                $t->boolean('out_next_day')->default(false);
                $t->string('gap_reason', 30)->nullable();     // hourly_leave|mission|break|other — علت فاصله تا بازه بعد
                $t->string('note', 200)->nullable();
                $t->unique(['attendance_record_id', 'seq']);
            });
        }
    }

    private function downV514AttendanceSessions(): void
    {
        Schema::dropIfExists('attendance_sessions');
    }

    /* ═══════════ v513 — چندشرکتی + حسابداری دوبل + امضای مطمئن + کارگزاری ═══════════ */
    private function upV513Enterprise(): void
    {
        // ── دفاتر / شرکت‌ها (چنددفتری) ──
        if (!Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $t) {
                $t->id();
                $t->string('name', 150);                     // نام نمایشی: فن آوران دریا
                $t->string('legal_name', 200)->nullable();   // نام ثبتی کامل
                $t->string('national_id', 14)->nullable();   // شناسه ملی شرکت
                $t->string('economic_code', 20)->nullable();
                $t->string('logo_path')->nullable();
                $t->boolean('active')->default(true);
                $t->timestamps();
            });
        }
        // ستون company_id روی داده‌های تجاری کلیدی (تفکیک دفاتر)
        foreach (['invoices', 'shipment_reports', 'ntsw_orders', 'ntsw_domestic_docs', 'customer_threads', 'bank_payroll_letters'] as $tbl) {
            if (Schema::hasTable($tbl) && !Schema::hasColumn($tbl, 'company_id')) {
                Schema::table($tbl, fn (Blueprint $t) => $t->unsignedBigInteger('company_id')->nullable()->index());
            }
        }

        // ── حسابداری دوبل ساده ──
        if (!Schema::hasTable('gl_accounts')) {
            Schema::create('gl_accounts', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('company_id')->nullable()->index();
                $t->string('code', 12);                      // کدینگ: 1101، 5101...
                $t->string('name', 150);
                $t->string('type', 12);                      // asset|liability|equity|income|expense
                $t->boolean('active')->default(true);
                $t->unique(['company_id', 'code']);
            });
        }
        if (!Schema::hasTable('gl_entries')) {
            Schema::create('gl_entries', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('company_id')->nullable()->index();
                $t->unsignedInteger('no');                   // شماره سند
                $t->string('jdate', 10);
                $t->date('date');
                $t->string('memo', 300)->nullable();         // شرح سند
                $t->string('source_type', 60)->nullable();   // منبع خودکار (Payslip/Invoice/...)
                $t->unsignedBigInteger('source_id')->nullable();
                $t->string('status', 10)->default('posted'); // draft|posted
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->index(['source_type', 'source_id']);
            });
        }
        if (!Schema::hasTable('gl_lines')) {
            Schema::create('gl_lines', function (Blueprint $t) {
                $t->id();
                $t->foreignId('entry_id')->constrained('gl_entries')->cascadeOnDelete();
                $t->foreignId('account_id')->constrained('gl_accounts')->cascadeOnDelete();
                $t->string('description', 300)->nullable();
                $t->decimal('debit', 18, 0)->default(0);     // بدهکار (ریال)
                $t->decimal('credit', 18, 0)->default(0);    // بستانکار (ریال)
            });
        }

        // ── امضای مطمئن (زیرساخت کلید عمومی داخلی + گواهی خارجی) ──
        if (!Schema::hasTable('secure_signatures')) {
            Schema::create('secure_signatures', function (Blueprint $t) {
                $t->id();
                $t->string('signable_type', 60);
                $t->unsignedBigInteger('signable_id');
                $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('signer_name', 150);
                $t->string('algorithm', 30)->default('RSA-SHA256');
                $t->string('doc_hash', 64);                  // SHA-256 سند در لحظه امضا
                $t->text('signature_b64');                   // امضای دیجیتال باینری (base64)
                $t->string('cert_serial', 64)->nullable();   // سریال گواهی (در صورت گواهی رسمی)
                $t->string('jdatetime', 20);
                $t->string('token', 64)->unique();           // اصالت‌سنجی عمومی /v/{token}
                $t->boolean('revoked')->default(false);
                $t->timestamp('created_at')->useCurrent();
                $t->index(['signable_type', 'signable_id']);
            });
        }

        // ── لاگ کارگزاری NTSW ──
        if (!Schema::hasTable('ntsw_api_logs')) {
            Schema::create('ntsw_api_logs', function (Blueprint $t) {
                $t->id();
                $t->string('action', 60);
                $t->text('request_body')->nullable();
                $t->text('response_body')->nullable();
                $t->unsignedSmallInteger('http_status')->default(0);
                $t->boolean('ok')->default(false);
                $t->timestamp('created_at')->useCurrent();
            });
        }
    }

    private function downV513Enterprise(): void
    {
        Schema::dropIfExists('ntsw_api_logs');
        Schema::dropIfExists('secure_signatures');
        Schema::dropIfExists('gl_lines');
        Schema::dropIfExists('gl_entries');
        Schema::dropIfExists('gl_accounts');
        Schema::dropIfExists('companies');
    }

    /* ═══════════ v512 — انطباق تکمیلی + صندوق گفتگوی مشتریان ═══════════ */
    private function upV512Compliance(): void
    {
        // پرچم مشاغل سخت و زیان‌آور (ماده ۷۶ ق.تامین اجتماعی)
        if (Schema::hasTable('personnel') && !Schema::hasColumn('personnel', 'hard_job')) {
            Schema::table('personnel', function (Blueprint $t) {
                $t->boolean('hard_job')->default(false);          // شغل سخت و زیان‌آور (رای کمیته استانی)
                $t->string('hard_job_note', 200)->nullable();     // شماره/تاریخ رای کمیته
            });
        }
        // تنظیمات حقوق: بیمه‌پذیری کمک‌هزینه غذای نقدی + تایید جدول مالیات سال
        if (Schema::hasTable('payroll_settings')) {
            Schema::table('payroll_settings', function (Blueprint $t) {
                if (!Schema::hasColumn('payroll_settings', 'food_allowance_insurable')) $t->boolean('food_allowance_insurable')->default(false);
                if (!Schema::hasColumn('payroll_settings', 'tax_table_confirmed')) $t->boolean('tax_table_confirmed')->default(false);
            });
        }
        // صندوق گفتگوی مشتریان (جایگزین داخلی Chatwoot)
        if (!Schema::hasTable('customer_threads')) {
            Schema::create('customer_threads', function (Blueprint $t) {
                $t->id();
                $t->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $t->string('subject', 200);
                $t->string('guest_name', 150)->nullable();        // مهمان بدون پرونده مشتری
                $t->string('guest_phone', 20)->nullable();
                $t->string('token', 64)->unique();                // لینک عمومی گفتگو برای مشتری
                $t->string('status', 15)->default('open');        // open | closed
                $t->foreignId('assigned_to')->nullable()->constrained('personnel')->nullOnDelete();
                $t->timestamp('last_message_at')->nullable();
                $t->timestamps();
                $t->index(['status', 'last_message_at']);
            });
        }
        if (!Schema::hasTable('customer_thread_messages')) {
            Schema::create('customer_thread_messages', function (Blueprint $t) {
                $t->id();
                $t->foreignId('thread_id')->constrained('customer_threads')->cascadeOnDelete();
                $t->string('sender_type', 10)->default('staff');  // staff | customer
                $t->foreignId('personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
                $t->text('body');
                $t->timestamp('read_at')->nullable();             // خوانده‌شدن توسط طرف مقابل
                $t->timestamps();
            });
        }
    }

    private function downV512Compliance(): void
    {
        Schema::dropIfExists('customer_thread_messages');
        Schema::dropIfExists('customer_threads');
    }

    /* ═══════════ v58 — ماژول سامانه جامع تجارت (NTSW) ═══════════ */
    private function upNtswTradeModule(): void
    {
        // پرونده‌های ثبت سفارش / صادرات — گردش کار کامل NTSW
        if (!Schema::hasTable('ntsw_orders')) {
            Schema::create('ntsw_orders', function (Blueprint $t) {
                $t->id();
                $t->string('file_no', 30)->unique();          // شماره پرونده داخلی: NT-1405-0001
                $t->string('order_no', 20)->nullable();       // شماره ۸ رقمی ثبت سفارش NTSW
                $t->string('kind', 10)->default('import');    // import | export
                // گردش کار: draft→submitted→licensing→approved→currency→customs→cleared→closed | canceled
                $t->string('status', 20)->default('draft');
                $t->string('goods_summary', 300);             // شرح کلی کالا
                $t->string('hs_code', 12)->nullable();        // کد تعرفه اصلی
                $t->string('origin_country', 80)->nullable(); // کشور مبدا/مقصد
                $t->string('currency', 10)->default('EUR');
                $t->decimal('total_value', 18, 2)->default(0); // ارزش ارزی
                $t->string('currency_source', 20)->nullable(); // nima|bank|personal|export_revenue
                $t->string('operating_bank', 120)->nullable(); // بانک عامل
                $t->string('target_customs', 120)->nullable(); // گمرک مقصد/مبدا
                $t->string('register_jdate', 10)->nullable();  // تاریخ ثبت سفارش
                $t->string('expire_jdate', 10)->nullable();    // انقضای اعتبار ثبت سفارش
                $t->unsignedTinyInteger('extensions')->default(0); // دفعات تمدید
                $t->text('notes')->nullable();
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->index(['kind', 'status']);
            });
        }

        // اقلام پرونده (اتصال به بانک شناسه کالای ۱۳ رقمی موجود)
        if (!Schema::hasTable('ntsw_order_items')) {
            Schema::create('ntsw_order_items', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained('ntsw_orders')->cascadeOnDelete();
                $t->string('title', 250);
                $t->string('hs_code', 12)->nullable();
                $t->string('stuff_code', 13)->nullable();     // شناسه کالای ۱۳ رقمی
                $t->decimal('qty', 15, 3)->default(1);
                $t->string('unit', 30)->nullable();
                $t->decimal('unit_price', 18, 2)->default(0); // ارزی
                $t->decimal('total_price', 18, 2)->default(0);
            });
        }

        // مجوزهای پرونده (سازمان‌های همجوار: بهداشت/دامپزشکی/استاندارد/انرژی اتمی...)
        if (!Schema::hasTable('ntsw_licenses')) {
            Schema::create('ntsw_licenses', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained('ntsw_orders')->cascadeOnDelete();
                $t->string('title', 150);                     // نوع مجوز
                $t->string('authority', 150)->nullable();     // سازمان صادرکننده
                $t->string('number', 60)->nullable();
                $t->string('issue_jdate', 10)->nullable();
                $t->string('expire_jdate', 10)->nullable();
                $t->string('status', 15)->default('pending'); // pending|issued|rejected|expired
                $t->text('notes')->nullable();
            });
        }

        // عملیات ارزی (تخصیص/تامین/حواله — نیما/بانکی/اشخاص)
        if (!Schema::hasTable('ntsw_currency_ops')) {
            Schema::create('ntsw_currency_ops', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained('ntsw_orders')->cascadeOnDelete();
                $t->string('kind', 15)->default('allocation'); // allocation|purchase|transfer
                $t->decimal('amount', 18, 2)->default(0);
                $t->string('currency', 10)->default('EUR');
                $t->decimal('rate', 15, 0)->default(0);        // نرخ ریالی
                $t->string('bank', 150)->nullable();           // بانک/صرافی
                $t->string('ref_no', 60)->nullable();          // شماره مرجع/حواله
                $t->string('jdate', 10)->nullable();
                $t->string('status', 15)->default('pending');  // pending|done|failed
                $t->text('notes')->nullable();
            });
        }

        // عملیات گمرکی (اظهار/کوتاژ/پرداخت حقوق ورودی/ترخیص)
        if (!Schema::hasTable('ntsw_customs_ops')) {
            Schema::create('ntsw_customs_ops', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained('ntsw_orders')->cascadeOnDelete();
                $t->string('cottage_no', 30)->nullable();      // شماره کوتاژ اظهارنامه
                $t->string('customs_name', 120)->nullable();
                $t->string('declare_jdate', 10)->nullable();
                $t->string('status', 15)->default('declared'); // declared|assessed|paid|cleared
                $t->decimal('duties_amount', 15, 0)->default(0); // حقوق ورودی و عوارض (ریال)
                $t->text('notes')->nullable();
            });
        }
    }

    /* ═══ v5.10 — تکمیل انطباق NTSW: پروفرما، فروشنده خارجی، تجارت داخلی، رفع تعهد ═══ */
    private function upNtswComplianceV510(): void
    {
        // ستون‌های جدید پرونده: پروفرما + فروشنده خارجی + رفع تعهد ارزی
        if (Schema::hasTable('ntsw_orders')) {
            Schema::table('ntsw_orders', function (Blueprint $t) {
                if (!Schema::hasColumn('ntsw_orders', 'proforma_no'))      $t->string('proforma_no', 40)->nullable();      // شماره پیش‌فاکتور (پروفرما)
                if (!Schema::hasColumn('ntsw_orders', 'proforma_jdate'))   $t->string('proforma_jdate', 10)->nullable();   // تاریخ پروفرما
                if (!Schema::hasColumn('ntsw_orders', 'seller_name'))      $t->string('seller_name', 180)->nullable();     // فروشنده خارجی
                if (!Schema::hasColumn('ntsw_orders', 'seller_id_ntsw'))   $t->string('seller_id_ntsw', 10)->nullable();   // شناسه ۱۰ رقمی فروشنده خارجی NTSW
                if (!Schema::hasColumn('ntsw_orders', 'seller_country'))   $t->string('seller_country', 80)->nullable();
                if (!Schema::hasColumn('ntsw_orders', 'incoterm'))         $t->string('incoterm', 10)->nullable();         // FOB/CFR/CIF/EXW...
                if (!Schema::hasColumn('ntsw_orders', 'commitment_settled'))     $t->boolean('commitment_settled')->default(false); // رفع تعهد ارزی انجام شد
                if (!Schema::hasColumn('ntsw_orders', 'commitment_settled_jdate')) $t->string('commitment_settled_jdate', 10)->nullable();
                if (!Schema::hasColumn('ntsw_orders', 'commitment_deadline_jdate')) $t->string('commitment_deadline_jdate', 10)->nullable(); // مهلت رفع تعهد
            });
        }

        // تجارت داخلی NTSW: فاکتور الکترونیکی / انتقال مالکیت / انتقال مکان
        if (!Schema::hasTable('ntsw_domestic_docs')) {
            Schema::create('ntsw_domestic_docs', function (Blueprint $t) {
                $t->id();
                $t->string('doc_no', 30)->unique();           // شماره داخلی: TD-1405-0001
                $t->string('kind', 20)->default('sale_invoice'); // sale_invoice | ownership_transfer | location_transfer | purchase_confirm
                $t->string('ntsw_ref', 40)->nullable();       // کد رهگیری سند در سامانه تجارت داخلی
                $t->string('party_name', 180)->nullable();    // طرف معامله (خریدار/فروشنده داخلی)
                $t->string('party_national_id', 14)->nullable();
                $t->string('goods_desc', 300);
                $t->string('stuff_code', 13)->nullable();     // شناسه کالای ۱۳ رقمی
                $t->decimal('qty', 15, 3)->default(0);
                $t->string('unit', 30)->nullable();
                $t->decimal('amount', 18, 0)->default(0);     // مبلغ ریالی
                $t->string('warehouse', 150)->nullable();     // انبار مبدا/مقصد (سامانه جامع انبارها)
                $t->string('jdate', 10)->nullable();
                $t->string('status', 15)->default('draft');   // draft | registered | confirmed | rejected
                $t->text('notes')->nullable();
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->index(['kind', 'status']);
            });
        }
    }

    private function downNtswComplianceV510(): void
    {
        Schema::dropIfExists('ntsw_domestic_docs');
    }

    private function downNtswTradeModule(): void
    {
        Schema::dropIfExists('ntsw_customs_ops');
        Schema::dropIfExists('ntsw_currency_ops');
        Schema::dropIfExists('ntsw_licenses');
        Schema::dropIfExists('ntsw_order_items');
        Schema::dropIfExists('ntsw_orders');
    }

    /** ⚡ ایندکس‌های کارایی (v5.7) — شتاب کوئری‌های پرتکرار گزارش‌ها و کارتابل */
    private function upPerformanceIndexes(): void
    {
        $mk = function (string $table, array $cols, string $name) {
            if (!Schema::hasTable($table)) return;
            try { Schema::table($table, fn (Blueprint $t) => $t->index($cols, $name)); }
            catch (\Throwable) { /* ایندکس از قبل موجود است */ }
        };
        $mk('notification_logs', ['created_at'], 'idx_notif_created');
        $mk('attendance_records', ['date'], 'idx_att_date');
        $mk('weighbridge_records', ['direction', 'date'], 'idx_wb_dir_date');
        $mk('internal_letter_recipients', ['personnel_id', 'read_at'], 'idx_ilr_person_read');
        $mk('tasks', ['assigned_to', 'status'], 'idx_task_assignee_status');
        $mk('payslips', ['year', 'month'], 'idx_payslip_period');
        $mk('audit_logs', ['created_at'], 'idx_audit_created');
        $mk('gps_checkins', ['created_at'], 'idx_gps_created');
    }

    public function down(): void
    {
        Schema::dropIfExists('user_sessions');            // v5.57
        Schema::dropIfExists('announcement_reads');       // v5.56
        Schema::dropIfExists('announcements');            // v5.56
        Schema::dropIfExists('shift_swaps');              // v5.54
        Schema::dropIfExists('user_alerts');              // v5.49
        Schema::dropIfExists('personnel_documents');      // v5.49
        Schema::dropIfExists('petty_cash_expense_items'); // v5.31
        $this->downV521Enterprise();
        $this->downV518JobDescriptions();
        $this->downV517BankFinance();
        $this->downV516FullFeatures();
        $this->downV514AttendanceSessions();
        $this->downV513Enterprise();
        $this->downV512Compliance();
        $this->downNtswComplianceV510();
        $this->downNtswTradeModule();
        $this->downV56BankPayrollLetters();
        $this->downV55LetterViewsAndSigns();
        $this->downV52SignedScanAttachments();
        $this->downV52MediaSecurityAndFixes();
        $this->downV51LegalCompliance();
        $this->downV50FoodAllowanceStuffidsShipmentPrivacy();
        $this->downInvoicesAndMoadianDispatch();
        $this->downMoadianInternalLetters();
        $this->downPolygonPresenceFlags();
        $this->downAuditLogAndBotExpense();
        $this->downCreateFullCrmSchema();
    }

    private function downV521Enterprise(): void
    {
        foreach (['saved_reports','proforma_items','proformas','lead_activities','leads','personnel_trainings','ppe_issues','hse_incidents','performance_review_items','performance_reviews','budgets','depreciation_runs','fixed_assets','cheque_events','cheques','qc_tests','production_outputs','production_stages','production_batch_loads','production_batches'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }

    private function downV518JobDescriptions(): void
    {
        Schema::dropIfExists('job_description_revisions');
        Schema::dropIfExists('job_description_assignments');
        Schema::dropIfExists('job_description_items');
        Schema::dropIfExists('job_descriptions');
    }

    private function downV517BankFinance(): void
    {
        Schema::dropIfExists('driver_payments');
        Schema::dropIfExists('party_adjustments');
        Schema::dropIfExists('price_periods');
        Schema::dropIfExists('bank_txn_topics');
        Schema::dropIfExists('bank_transactions');
        Schema::dropIfExists('bank_statements');
        Schema::dropIfExists('bank_accounts');
    }

    private function downV516FullFeatures(): void
    {
        Schema::dropIfExists('chat_message_stars');
        Schema::dropIfExists('machine_services');
        Schema::dropIfExists('task_checklist_items');
        Schema::dropIfExists('stocktaking_lines');
        Schema::dropIfExists('stocktakings');
        Schema::dropIfExists('warehouses');
        Schema::dropIfExists('letter_templates');
        Schema::dropIfExists('letter_attachments');
    }

    /* ═══════════ 2026_01_01_000001_create_full_crm_schema ═══════════ */
    private function upCreateFullCrmSchema(): void
    {
        // ── گارد بروزرسانی: دیتابیس کامل موجود → هیچ تغییری لازم نیست ──
        if (Schema::hasTable('payroll_settings') && Schema::hasColumn('payroll_settings', 'wage_basis')
            && Schema::hasTable('contract_guarantors')) {
            return;
        }

        /* ════════ 2014_10_12_000000_create_users_table.php ════════ */

        if (!Schema::hasTable('users')) Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        /* ════════ 2014_10_12_100000_create_password_reset_tokens_table.php ════════ */

        if (!Schema::hasTable('password_reset_tokens')) Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        /* ════════ 2014_10_12_200000_create_cache_jobs_sessions.php ════════ */

        if (!Schema::hasTable('cache')) {
            if (!Schema::hasTable('cache')) Schema::create('cache', function (Blueprint $t) {
                $t->string('key')->primary();
                $t->mediumText('value');
                $t->integer('expiration');
            });
            if (!Schema::hasTable('cache_locks')) Schema::create('cache_locks', function (Blueprint $t) {
                $t->string('key')->primary();
                $t->string('owner');
                $t->integer('expiration');
            });
        }
        if (!Schema::hasTable('jobs')) {
            if (!Schema::hasTable('jobs')) Schema::create('jobs', function (Blueprint $t) {
                $t->id();
                $t->string('queue')->index();
                $t->longText('payload');
                $t->unsignedTinyInteger('attempts');
                $t->unsignedInteger('reserved_at')->nullable();
                $t->unsignedInteger('available_at');
                $t->unsignedInteger('created_at');
            });
        }
        if (!Schema::hasTable('sessions')) {
            if (!Schema::hasTable('sessions')) Schema::create('sessions', function (Blueprint $t) {
                $t->string('id')->primary();
                $t->foreignId('user_id')->nullable()->index();
                $t->string('ip_address', 45)->nullable();
                $t->text('user_agent')->nullable();
                $t->longText('payload');
                $t->integer('last_activity')->index();
            });
        }

        /* ════════ 2019_08_19_000000_create_failed_jobs_table.php ════════ */

        if (!Schema::hasTable('failed_jobs')) Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });

        /* ════════ 2019_12_14_000001_create_personal_access_tokens_table.php ════════ */

        if (!Schema::hasTable('personal_access_tokens')) Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        /* ════════ 2026_01_01_000010_create_crm_core_tables.php ════════ */

        // ---------- واحدهای سازمانی ----------
        if (!Schema::hasTable('departments')) Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('code')->nullable();
            $t->text('description')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        // ---------- عناوین شغلی (با زیرمجموعه) ----------
        if (!Schema::hasTable('job_titles')) Schema::create('job_titles', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->foreignId('parent_id')->nullable()->constrained('job_titles')->nullOnDelete();
            $t->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $t->text('description')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        // ---------- الگوهای شیفت ----------
        if (!Schema::hasTable('shift_patterns')) Schema::create('shift_patterns', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('code')->unique();
            // fixed | cycle_12_24 | cycle_48_48 | offshore_20_10 | rotating_8h | custom
            $t->string('type');
            $t->json('config')->nullable();
            $t->text('description')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        // ---------- پرسنل ----------
        if (!Schema::hasTable('personnel')) Schema::create('personnel', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();                    // کد پرسنلی
            $t->string('first_name');
            $t->string('last_name');
            $t->string('father_name')->nullable();
            $t->string('national_code', 10)->unique();
            $t->string('id_number')->nullable();             // شماره شناسنامه
            $t->string('id_serial')->nullable();             // سریال شناسنامه
            $t->string('national_card_serial')->nullable();  // سریال کارت ملی
            $t->date('birth_date')->nullable();
            $t->string('birth_place')->nullable();
            $t->string('issue_place')->nullable();           // محل صدور
            $t->string('gender')->default('male');           // male|female
            $t->string('marital_status')->default('single'); // single|married|divorced|widowed
            $t->date('marriage_date')->nullable();
            $t->boolean('has_no_children')->default(false);
            $t->string('insurance_number')->nullable();      // شماره بیمه تامین اجتماعی
            $t->string('phone')->nullable();
            $t->string('emergency_phone')->nullable();
            $t->text('address')->nullable();
            $t->string('bank_name')->nullable();
            $t->string('bank_account')->nullable();
            $t->string('iban')->nullable();
            $t->date('hire_date')->nullable();               // شروع به کار
            $t->date('termination_date')->nullable();
            $t->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('job_title_id')->nullable()->constrained()->nullOnDelete();
            $t->string('education')->nullable();
            $t->string('military_status')->nullable();
            $t->boolean('is_local')->default(true);          // بومی / غیربومی
            $t->string('photo_path')->nullable();
            $t->decimal('base_daily_wage', 15, 0)->nullable();   // دستمزد روزانه توافقی
            $t->decimal('seniority_daily', 15, 0)->default(0);   // پایه سنوات روزانه
            $t->decimal('attraction_allowance', 15, 0)->default(0); // حق جذب ماهانه
            $t->text('notes')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        // ---------- بستگان (همسر / فرزند) ----------
        if (!Schema::hasTable('personnel_dependents')) Schema::create('personnel_dependents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->string('relation'); // spouse | child
            $t->string('full_name');
            $t->string('national_code', 10)->nullable();
            $t->date('birth_date')->nullable();
            $t->string('gender')->nullable();
            $t->boolean('is_student')->default(false);
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        // ---------- تخصیص شیفت ----------
        if (!Schema::hasTable('shift_assignments')) Schema::create('shift_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->foreignId('shift_pattern_id')->constrained('shift_patterns')->cascadeOnDelete();
            $t->string('team')->nullable();   // الف | ب | پ | 1 | 2 ...
            $t->date('start_date');
            $t->date('end_date')->nullable();
            $t->timestamps();
        });

        // ---------- حضور و غیاب ----------
        if (!Schema::hasTable('attendance_records')) Schema::create('attendance_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->date('date');            // میلادی (برای محاسبات)
            $t->string('jdate', 10);     // شمسی 1405/04/01
            // work | absence | daily_leave | hourly_leave | mission | holiday | rest | sick_leave
            $t->string('day_type')->default('work');
            $t->time('check_in')->nullable();
            $t->time('check_out')->nullable();
            $t->boolean('check_out_next_day')->default(false);
            $t->integer('worked_minutes')->default(0);
            $t->integer('night_minutes')->default(0);      // 22:00 تا 06:00
            $t->integer('overtime_minutes')->default(0);
            $t->integer('friday_minutes')->default(0);
            $t->integer('holiday_minutes')->default(0);    // تعطیل‌کاری رسمی
            $t->integer('hourly_leave_minutes')->default(0);
            $t->text('note')->nullable();
            $t->string('source')->default('manual');       // manual | import | gps
            $t->timestamps();
            $t->unique(['personnel_id', 'date']);
        });

        // ---------- درخواست مرخصی ----------
        if (!Schema::hasTable('leave_requests')) Schema::create('leave_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->string('type');           // daily | hourly | sick
            $t->date('from_date');
            $t->date('to_date')->nullable();
            $t->time('from_time')->nullable();
            $t->time('to_time')->nullable();
            $t->text('reason')->nullable();
            $t->string('status')->default('pending'); // pending|approved|rejected
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
        });

        // ---------- تعطیلات رسمی ----------
        if (!Schema::hasTable('holidays')) Schema::create('holidays', function (Blueprint $t) {
            $t->id();
            $t->date('date')->unique();
            $t->string('jdate', 10);
            $t->string('title')->nullable();
            $t->string('source')->default('manual'); // time.ir | manual | excel
            $t->timestamps();
        });

        // ---------- تنظیمات حقوق (سالانه - قانون کار) ----------
        if (!Schema::hasTable('payroll_settings')) Schema::create('payroll_settings', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year')->unique();     // سال شمسی
            $t->decimal('min_daily_wage', 15, 0)->default(0);       // حداقل دستمزد روزانه
            $t->decimal('housing_allowance', 15, 0)->default(0);    // حق مسکن ماهانه
            $t->decimal('grocery_allowance', 15, 0)->default(0);    // بن کارگری ماهانه
            $t->decimal('child_allowance_per_child', 15, 0)->default(0); // حق اولاد هر فرزند
            $t->decimal('marriage_allowance', 15, 0)->default(0);   // حق تاهل (توافقی)
            $t->decimal('seniority_daily_default', 15, 0)->default(0);  // پایه سنوات پیش‌فرض
            $t->decimal('overtime_factor', 5, 2)->default(1.40);
            $t->decimal('night_factor', 5, 2)->default(0.35);
            $t->decimal('friday_factor', 5, 2)->default(0.40);
            $t->decimal('holiday_factor', 5, 2)->default(1.40);
            $t->decimal('shift_morning_evening', 5, 2)->default(0.10);      // نوبت‌کاری صبح‌وعصر
            $t->decimal('shift_three_rotation', 5, 2)->default(0.15);       // صبح/عصر/شب
            $t->decimal('shift_night_included', 5, 2)->default(0.225);      // صبح‌وشب یا عصروشب
            $t->decimal('insurance_worker_rate', 5, 4)->default(0.07);
            $t->decimal('monthly_legal_hours', 6, 2)->default(220);
            $t->json('tax_brackets')->nullable();  // پلکان مالیات ماهانه (ریال)
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        // ---------- فیش حقوقی ----------
        if (!Schema::hasTable('payslips')) Schema::create('payslips', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->unsignedSmallInteger('year');
            $t->unsignedTinyInteger('month');
            $t->decimal('work_days', 5, 2)->default(0);
            $t->decimal('daily_wage', 15, 0)->default(0);
            $t->decimal('seniority_base', 15, 0)->default(0);
            $t->decimal('monthly_wage', 15, 0)->default(0);
            $t->decimal('marriage_allowance', 15, 0)->default(0);
            $t->unsignedTinyInteger('child_count')->default(0);
            $t->decimal('child_allowance', 15, 0)->default(0);
            $t->decimal('housing_allowance', 15, 0)->default(0);
            $t->decimal('grocery_allowance', 15, 0)->default(0);
            $t->decimal('overtime_hours', 7, 2)->default(0);
            $t->decimal('overtime_amount', 15, 0)->default(0);
            $t->decimal('friday_hours', 7, 2)->default(0);
            $t->decimal('friday_amount', 15, 0)->default(0);
            $t->decimal('night_hours', 7, 2)->default(0);
            $t->decimal('night_amount', 15, 0)->default(0);
            $t->decimal('holiday_hours', 7, 2)->default(0);
            $t->decimal('holiday_amount', 15, 0)->default(0);
            $t->string('shift_type')->nullable();           // نوع نوبت‌کاری
            $t->decimal('shift_amount', 15, 0)->default(0);
            $t->decimal('unused_leave_days', 5, 2)->default(0);
            $t->decimal('unused_leave_amount', 15, 0)->default(0);
            $t->decimal('production_bonus', 15, 0)->default(0);   // پاداش افزایش تولید
            $t->decimal('reward', 15, 0)->default(0);             // پاداش
            $t->decimal('attraction_allowance', 15, 0)->default(0); // حق جذب
            $t->decimal('insurance_deduction', 15, 0)->default(0);
            $t->decimal('tax_deduction', 15, 0)->default(0);
            $t->decimal('absence_deduction', 15, 0)->default(0);  // کسری کار
            $t->decimal('loan_installment', 15, 0)->default(0);
            $t->decimal('advance', 15, 0)->default(0);            // مساعده
            $t->decimal('food_cost', 15, 0)->default(0);
            $t->decimal('dorm_rent', 15, 0)->default(0);          // اجاره پانسیون
            $t->decimal('supplementary_insurance', 15, 0)->default(0);
            $t->decimal('misc_deduction', 15, 0)->default(0);
            $t->decimal('total_earnings', 15, 0)->default(0);
            $t->decimal('total_deductions', 15, 0)->default(0);
            $t->decimal('net_pay', 15, 0)->default(0);
            $t->string('status')->default('draft'); // draft|final|paid
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->unique(['personnel_id', 'year', 'month']);
        });

        // ---------- فیلدهای تکمیلی کاربران ----------
        Schema::table('users', function (Blueprint $t) {
            $t->string('mobile')->nullable()->unique();
            $t->string('role')->default('staff'); // admin | manager | hr | staff
            $t->foreignId('personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
        });

        /* ════════ 2026_02_01_000020_create_phase2_to_5_tables.php ════════ */

        /* ================= فاز ۲ — باسکول، صیادان، رانندگان ================= */

        if (!Schema::hasTable('fishermen')) Schema::create('fishermen', function (Blueprint $t) {
            $t->id();
            $t->string('code')->nullable();          // کد فروشنده در نرم‌افزار باسکول
            $t->string('name');
            $t->string('phone')->nullable();
            $t->string('bank_name')->nullable();
            $t->string('bank_account')->nullable();
            $t->string('iban')->nullable();
            $t->text('notes')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        if (!Schema::hasTable('drivers')) Schema::create('drivers', function (Blueprint $t) {
            $t->id();
            $t->string('code')->nullable();          // کد کامیون در نرم‌افزار باسکول
            $t->string('name');
            $t->string('plate')->nullable();         // شماره پلاک
            $t->string('phone')->nullable();
            $t->string('bank_name')->nullable();
            $t->string('bank_account')->nullable();
            $t->string('iban')->nullable();
            $t->text('notes')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        if (!Schema::hasTable('products')) Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('code')->nullable();          // کد کالا در باسکول
            $t->string('name');
            $t->string('type');                      // raw_fish (ورودی) | output (خروجی)
            $t->string('unit')->default('kg');
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        if (!Schema::hasTable('weighbridge_records')) Schema::create('weighbridge_records', function (Blueprint $t) {
            $t->id();
            $t->string('ticket_no');                 // شماره قبض
            $t->string('contract_no')->nullable();   // شماره قرارداد
            $t->date('date');                        // میلادی
            $t->string('jdate', 10);                 // شمسی
            $t->string('time', 5)->nullable();
            $t->string('direction');                 // in (ماهی ورودی) | out (فروش محصول)
            $t->string('buyer')->nullable();         // خریدار
            $t->foreignId('fisherman_id')->nullable()->constrained('fishermen')->nullOnDelete();
            $t->string('seller_name')->nullable();   // نام فروشنده (متن خام)
            $t->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $t->string('driver_name')->nullable();
            $t->string('truck_no')->nullable();      // شماره کامیون
            $t->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $t->string('product_name')->nullable();
            $t->decimal('price_per_ton', 15, 0)->default(0);
            $t->string('destination')->nullable();
            $t->decimal('gross_weight', 12, 0)->default(0);   // وزن کل
            $t->decimal('truck_weight', 12, 0)->default(0);   // وزن کامیون
            $t->decimal('net_weight', 12, 0)->default(0);     // وزن کالا
            $t->string('payment_method')->nullable();         // نقدی | اعتباری
            $t->decimal('goods_price', 15, 0)->default(0);
            $t->decimal('freight', 15, 0)->default(0);        // کرایه حمل/حق توزین
            $t->decimal('total_price', 15, 0)->default(0);
            $t->decimal('tolls', 15, 0)->default(0);          // عوارض
            $t->decimal('discount', 15, 0)->default(0);
            $t->decimal('payable', 15, 0)->default(0);
            $t->string('operator')->nullable();               // متصدی فروش
            $t->decimal('vat', 15, 0)->default(0);
            $t->string('full_weigh_time')->nullable();        // زمان وزن پر
            $t->string('empty_weigh_time')->nullable();       // زمان وزن خالی
            $t->text('notes')->nullable();
            $t->string('settle_status')->default('unsettled'); // unsettled | settled تسویه
            $t->timestamps();
            $t->unique(['ticket_no', 'date']);
        });

        /* ================= فاز ۳ — دستگاه‌ها و تعمیرات ================= */

        if (!Schema::hasTable('machines')) Schema::create('machines', function (Blueprint $t) {
            $t->id();
            $t->string('name');                      // ژنراتور برق، دیگ بخار 12 تن...
            $t->string('code')->nullable();
            $t->string('category')->nullable();      // دسته‌بندی
            $t->string('location')->nullable();      // محل استقرار
            $t->string('status')->default('active'); // active | repairing | inactive
            $t->text('description')->nullable();
            $t->string('photo_path')->nullable();
            $t->timestamps();
        });

        // فیلدهای داینامیک: هر دستگاه چند «گروه مشخصات» دارد (مثلاً خورشیدی، بلبرینگ)
        // و هر گروه چند «فیلد جزئیات» (تعداد دندانه، قطر، ...)
        if (!Schema::hasTable('machine_attribute_groups')) Schema::create('machine_attribute_groups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('machine_id')->constrained()->cascadeOnDelete();
            $t->string('title');                     // مثلاً: خورشیدی
            $t->integer('sort')->default(0);
            $t->timestamps();
        });

        if (!Schema::hasTable('machine_attributes')) Schema::create('machine_attributes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('group_id')->constrained('machine_attribute_groups')->cascadeOnDelete();
            $t->string('title');                     // مثلاً: تعداد دندانه
            $t->string('value')->nullable();         // مثلاً: 42
            $t->string('unit')->nullable();          // میلی‌متر، عدد...
            $t->integer('sort')->default(0);
            $t->timestamps();
        });

        if (!Schema::hasTable('machine_repairs')) Schema::create('machine_repairs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('machine_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->string('jdate', 10);
            $t->string('title');
            $t->text('description')->nullable();
            $t->foreignId('technician_id')->nullable()->constrained('personnel')->nullOnDelete(); // تعمیرکار
            $t->string('reported_by')->nullable();   // ثبت‌کننده کاغذی
            $t->decimal('cost', 15, 0)->default(0);
            $t->integer('downtime_minutes')->default(0);  // مدت توقف دستگاه
            $t->string('quality_rating')->nullable();     // عالی/خوب/متوسط/ضعیف — مبنای پاداش
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        /* ================= فاز ۴ — انبار ================= */

        if (!Schema::hasTable('warehouse_categories')) Schema::create('warehouse_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->timestamps();
        });

        if (!Schema::hasTable('warehouse_items')) Schema::create('warehouse_items', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();            // کد کالا
            $t->string('name');
            $t->foreignId('category_id')->nullable()->constrained('warehouse_categories')->nullOnDelete();
            $t->string('unit')->default('عدد');
            $t->string('photo_path')->nullable();
            $t->string('warehouse_location')->nullable(); // محل قرارگیری در انبار
            $t->string('shelf_no')->nullable();           // شماره قفسه
            $t->decimal('min_stock', 12, 2)->default(0);  // حداقل موجودی (هشدار)
            $t->decimal('stock', 12, 2)->default(0);      // موجودی فعلی (کش)
            $t->text('storage_notes')->nullable();        // شرایط نگهداری
            $t->text('notes')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        if (!Schema::hasTable('stock_transactions')) Schema::create('stock_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained('warehouse_items')->cascadeOnDelete();
            $t->string('type');                      // in (ورود) | out (مصرف/خروج) | adjust (اصلاح)
            $t->decimal('quantity', 12, 2);
            $t->date('date');
            $t->string('jdate', 10);
            $t->foreignId('taken_by')->nullable()->constrained('personnel')->nullOnDelete();  // چه کسی برداشت
            $t->foreignId('machine_id')->nullable()->constrained('machines')->nullOnDelete(); // برای کدام دستگاه
            $t->foreignId('repair_id')->nullable()->constrained('machine_repairs')->nullOnDelete(); // مرتبط با کدام تعمیر
            $t->string('old_part_fate')->nullable(); // returned (تحویل انبار) | scrapped (اسقاط) | kept (نگهداری) | none
            $t->string('old_part_location')->nullable(); // محل نگهداری قطعه داغی
            $t->string('supplier')->nullable();      // تامین‌کننده (برای ورود)
            $t->decimal('unit_price', 15, 0)->default(0);
            $t->text('notes')->nullable();
            $t->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        /* ================= فاز ۵ — اطلاع‌رسانی، پیامک، امضای دیجیتال ================= */

        if (!Schema::hasTable('app_settings')) Schema::create('app_settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });

        if (!Schema::hasTable('message_templates')) Schema::create('message_templates', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();             // salary_paid, insurance_paid, contract_otp...
            $t->string('title');
            $t->text('body');                        // با متغیرهای {name} {month} {amount} {code} {link}
            $t->timestamps();
        });

        if (!Schema::hasTable('notifications_log')) Schema::create('notifications_log', function (Blueprint $t) {
            $t->id();
            $t->string('recipient_type');            // personnel | fisherman | driver | manual
            $t->unsignedBigInteger('recipient_id')->nullable();
            $t->string('recipient_name')->nullable();
            $t->string('phone')->nullable();
            $t->string('channel');                   // kavenegar | mellipayamak | bale | telegram | rubika
            $t->text('message');
            $t->string('status')->default('pending'); // pending | sent | delivered | seen | failed | simulated
            $t->text('provider_response')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('seen_at')->nullable();
            $t->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        if (!Schema::hasTable('contracts')) Schema::create('contracts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->string('title');                     // قرارداد کار موقت...
            $t->string('contract_no')->nullable();
            $t->text('body');                        // متن کامل قرارداد
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->decimal('monthly_wage', 15, 0)->default(0);
            $t->string('status')->default('draft');  // draft | sent | signed | rejected | expired
            $t->timestamps();
        });

        // درخواست امضا — چندریختی: قرارداد، فیش حقوقی، درخواست مرخصی
        if (!Schema::hasTable('signature_requests')) Schema::create('signature_requests', function (Blueprint $t) {
            $t->id();
            $t->string('signable_type');             // contract | payslip | leave_request
            $t->unsignedBigInteger('signable_id');
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->string('token', 64)->unique();       // لینک عمومی امضا
            $t->string('otp_code', 6)->nullable();
            $t->timestamp('otp_expires_at')->nullable();
            $t->unsignedTinyInteger('otp_attempts')->default(0);
            $t->string('status')->default('pending'); // pending | signed | rejected | expired
            $t->timestamp('signed_at')->nullable();
            $t->string('signed_ip')->nullable();
            $t->string('signed_phone')->nullable();
            $t->timestamps();
            $t->index(['signable_type', 'signable_id']);
        });

        // وضعیت عضویت پرسنل در ربات‌ها
        if (!Schema::hasTable('bot_registrations')) Schema::create('bot_registrations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->string('channel');                   // bale | telegram | rubika
            $t->string('chat_id')->nullable();       // شناسه چت پس از ثبت‌نام
            $t->string('status')->default('invited'); // invited | registered | blocked
            $t->timestamp('invited_at')->nullable();
            $t->timestamp('registered_at')->nullable();
            $t->timestamps();
            $t->unique(['personnel_id', 'channel']);
        });

        /* ════════ 2026_03_01_000030_create_phase6_7_tables.php ════════ */

        /* ================= فاز ۶ — گفتگو (چت گروهی و خصوصی) ================= */

        if (!Schema::hasTable('chat_rooms')) Schema::create('chat_rooms', function (Blueprint $t) {
            $t->id();
            $t->string('type');                      // group | private
            $t->string('name')->nullable();          // نام گروه (برای خصوصی null)
            $t->text('description')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('personnel')->nullOnDelete();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        if (!Schema::hasTable('chat_room_members')) Schema::create('chat_room_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('room_id')->constrained('chat_rooms')->cascadeOnDelete();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->string('role')->default('member');   // owner | admin | member
            $t->timestamp('last_read_at')->nullable();
            $t->timestamps();
            $t->unique(['room_id', 'personnel_id']);
        });

        if (!Schema::hasTable('chat_messages')) Schema::create('chat_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('room_id')->constrained('chat_rooms')->cascadeOnDelete();
            $t->foreignId('sender_id')->constrained('personnel')->cascadeOnDelete();
            $t->text('body')->nullable();
            $t->string('attachment_path')->nullable();   // عکس / فیلم / فایل
            $t->string('attachment_name')->nullable();
            $t->string('attachment_type')->nullable();   // image | video | file
            $t->foreignId('reply_to')->nullable()->constrained('chat_messages')->nullOnDelete();
            $t->boolean('is_edited')->default(false);
            $t->boolean('is_deleted')->default(false);   // حذف نرم — متن حفظ می‌شود
            $t->timestamps();
            $t->index(['room_id', 'created_at']);
        });

        // تاریخچه ویرایش پیام — متن قبلی همیشه حفظ می‌شود (خط‌خورده نمایش داده می‌شود)
        if (!Schema::hasTable('chat_message_revisions')) Schema::create('chat_message_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('message_id')->constrained('chat_messages')->cascadeOnDelete();
            $t->text('old_body');
            $t->timestamp('edited_at')->useCurrent();
            $t->timestamps();
        });

        /* ================= فاز ۶ — مدیریت تسک‌ها ================= */

        if (!Schema::hasTable('tasks')) Schema::create('tasks', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->text('description')->nullable();
            $t->foreignId('assigned_to')->constrained('personnel')->cascadeOnDelete();   // مسئول انجام
            $t->foreignId('assigned_by')->nullable()->constrained('personnel')->nullOnDelete(); // تفویض‌کننده (مدیرعامل و...)
            $t->string('priority')->default('normal');   // low | normal | high | urgent
            $t->string('status')->default('todo');       // todo | in_progress | waiting | done | canceled
            $t->date('due_date')->nullable();
            $t->string('due_jdate', 10)->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
        });

        // به‌روزرسانی‌های پیگیری تسک (گزارش وضعیت توسط مسئول)
        if (!Schema::hasTable('task_updates')) Schema::create('task_updates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $t->foreignId('personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
            $t->string('kind')->default('progress');     // progress | status_change | reminder | reply
            $t->text('body')->nullable();
            $t->string('old_status')->nullable();
            $t->string('new_status')->nullable();
            $t->timestamps();
        });

        /* ================= فاز ۷ — حضور مبتنی بر موقعیت (ژئوفنس) ================= */

        // سایت‌های کاری: کارخانه بندرجاسک، دفتر شیراز و...
        if (!Schema::hasTable('work_sites')) Schema::create('work_sites', function (Blueprint $t) {
            $t->id();
            $t->string('name');                      // کارخانه بندرجاسک
            $t->decimal('latitude', 10, 7);
            $t->decimal('longitude', 10, 7);
            $t->unsignedInteger('radius_m')->default(250);  // شعاع مجاز به متر
            $t->string('utm_zone')->nullable();      // زون UTM (مثلاً 40R)
            $t->decimal('utm_easting', 12, 2)->nullable();
            $t->decimal('utm_northing', 12, 2)->nullable();
            $t->text('address')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        // ثبت ورود/خروج GPS
        if (!Schema::hasTable('gps_checkins')) Schema::create('gps_checkins', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->foreignId('work_site_id')->nullable()->constrained('work_sites')->nullOnDelete();
            $t->string('kind');                      // in | out
            $t->decimal('latitude', 10, 7);
            $t->decimal('longitude', 10, 7);
            $t->decimal('accuracy_m', 8, 2)->nullable();  // دقت GPS
            $t->decimal('distance_m', 10, 2)->nullable(); // فاصله از مرکز سایت
            $t->boolean('inside_fence')->default(false);
            $t->string('status')->default('accepted');    // accepted | rejected | manual_review
            $t->date('date');
            $t->string('jdate', 10);
            $t->time('time');
            $t->string('device_info')->nullable();
            $t->text('note')->nullable();
            $t->timestamps();
            $t->index(['personnel_id', 'date']);
        });

        /* ════════ 2026_04_01_000040_create_requests_finance_tables.php ════════ */

        /* ================= گردش کار تایید (قابل تنظیم توسط مدیر CRM) ================= */

        // زنجیره تایید برای هر نوع درخواست — جداگانه: leave | advance | loan
        if (!Schema::hasTable('approval_flows')) Schema::create('approval_flows', function (Blueprint $t) {
            $t->id();
            $t->string('request_type')->unique();    // leave | advance | loan
            $t->string('name');                      // مثلاً: گردش تایید مرخصی
            $t->boolean('active')->default(true);
            $t->boolean('auto_refer_finance')->default(false); // پس از تایید نهایی به حسابداری ارجاع شود؟
            $t->timestamps();
        });

        // مراحل هر زنجیره — ترتیب + تاییدکننده مشخص
        if (!Schema::hasTable('approval_flow_steps')) Schema::create('approval_flow_steps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('flow_id')->constrained('approval_flows')->cascadeOnDelete();
            $t->unsignedTinyInteger('step_order');   // 1، 2، 3...
            $t->string('title');                     // سرپرست گروه / مسئول نیروی انسانی / مدیرعامل
            $t->foreignId('approver_id')->constrained('personnel')->cascadeOnDelete(); // شخص تاییدکننده
            $t->timestamps();
            $t->unique(['flow_id', 'step_order']);
        });

        /* ================= درخواست‌های مالی (مساعده و وام — جداگانه) ================= */

        if (!Schema::hasTable('money_requests')) Schema::create('money_requests', function (Blueprint $t) {
            $t->id();
            $t->string('type');                      // advance (مساعده) | loan (وام)
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->decimal('amount', 15, 0);
            $t->unsignedSmallInteger('installments')->nullable(); // تعداد اقساط (فقط وام)
            $t->text('reason')->nullable();
            $t->date('request_date');
            $t->string('request_jdate', 10);
            // pending → in_approval → approved | rejected → referred_finance → paid
            $t->string('status')->default('pending');
            $t->unsignedTinyInteger('current_step')->default(1);
            // اطلاعات واریز توسط حسابداری
            $t->foreignId('paid_by')->nullable()->constrained('personnel')->nullOnDelete();
            $t->timestamp('paid_at')->nullable();
            $t->string('paid_jdate', 10)->nullable();
            $t->decimal('paid_amount', 15, 0)->nullable();
            $t->string('receipt_path')->nullable();      // رسید واریز (عکس)
            $t->string('payment_reference')->nullable(); // شماره پیگیری
            $t->text('finance_note')->nullable();
            $t->timestamps();
        });

        // تاریخچه اقدامات تایید — چندریختی برای money_request و leave_request
        if (!Schema::hasTable('request_approvals')) Schema::create('request_approvals', function (Blueprint $t) {
            $t->id();
            $t->string('approvable_type');           // money_request | leave_request
            $t->unsignedBigInteger('approvable_id');
            $t->unsignedTinyInteger('step_order');
            $t->string('step_title');
            $t->foreignId('approver_id')->constrained('personnel')->cascadeOnDelete();
            $t->string('action');                    // approved | rejected
            $t->text('comment')->nullable();
            $t->timestamp('acted_at')->useCurrent();
            $t->timestamps();
            $t->index(['approvable_type', 'approvable_id']);
        });

        // فیلدهای گردش کار روی درخواست مرخصی موجود
        Schema::table('leave_requests', function (Blueprint $t) {
            $t->unsignedTinyInteger('current_step')->default(1);
            $t->string('flow_status')->default('pending'); // pending | in_approval | approved | rejected
        });

        /* ================= واریزی صیادان + ثبت خودکار از پیامک بانکی ================= */

        if (!Schema::hasTable('fisherman_payments')) Schema::create('fisherman_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('fisherman_id')->nullable()->constrained('fishermen')->nullOnDelete();
            $t->decimal('amount', 15, 0);
            $t->date('date');
            $t->string('jdate', 10);
            $t->string('time', 8)->nullable();
            $t->string('bank_name')->nullable();
            $t->string('account_no')->nullable();     // حساب مبدا/مقصد از پیامک
            $t->string('reference_no')->nullable();   // شماره پیگیری
            $t->string('source')->default('manual');  // manual | sms_auto | sms_paste
            $t->foreignId('incoming_sms_id')->nullable(); // پیوند به پیامک منبع
            $t->text('notes')->nullable();
            $t->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        // شماره‌های مانیتورشده: پیامک‌های بانکی چه کسانی خوانده شود (مدیرعامل/ذیحساب/حسابدار...)
        if (!Schema::hasTable('sms_monitor_sources')) Schema::create('sms_monitor_sources', function (Blueprint $t) {
            $t->id();
            $t->string('owner_name');                // مدیرعامل، ذیحساب...
            $t->string('phone');                     // شماره خط مانیتورشده
            $t->string('api_token', 64)->unique();   // توکن وب‌هوک اختصاصی این خط
            $t->boolean('active')->default(true);    // فعال/غیرفعال‌سازی کامل
            $t->boolean('auto_match')->default(true);// تطبیق خودکار صیاد
            $t->boolean('auto_register')->default(false); // ثبت خودکار بدون نیاز به تایید دستی
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        // صندوق پیامک‌های دریافتی (خام + نتیجه پردازش)
        if (!Schema::hasTable('incoming_sms')) Schema::create('incoming_sms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('source_id')->nullable()->constrained('sms_monitor_sources')->nullOnDelete();
            $t->string('sender')->nullable();        // سرشماره بانک
            $t->text('body');                        // متن خام پیامک
            $t->timestamp('received_at')->useCurrent();
            // parsed | matched | registered | ignored | failed | pending_review
            $t->string('status')->default('pending_review');
            $t->decimal('parsed_amount', 15, 0)->nullable();
            $t->string('parsed_bank')->nullable();
            $t->string('parsed_account')->nullable();
            $t->string('parsed_reference')->nullable();
            $t->string('parsed_jdate', 10)->nullable();
            $t->string('parsed_time', 8)->nullable();
            $t->foreignId('matched_fisherman_id')->nullable()->constrained('fishermen')->nullOnDelete();
            $t->text('parse_log')->nullable();
            $t->timestamps();
        });

        /* ════════ 2026_05_01_000050_create_auth_letters_reconcile_tables.php ════════ */

        /* ================= احراز هویت OTP و سطوح دسترسی ================= */

        Schema::table('users', function (Blueprint $t) {
            $t->string('otp_code', 6)->nullable();
            $t->timestamp('otp_expires_at')->nullable();
            $t->unsignedTinyInteger('otp_attempts')->default(0);
            $t->timestamp('mobile_verified_at')->nullable();
            $t->boolean('is_active')->default(true);
        });

        // نقش‌ها و مجوزها (سبک و بدون وابستگی خارجی)
        if (!Schema::hasTable('roles')) Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();     // admin | ceo | hr | finance | supervisor | staff
            $t->string('name');
            $t->json('permissions')->nullable(); // ['personnel.view', 'payroll.*', ...]
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
        });

        /* ================= مغایرت‌گیری مالی صیادان ================= */

        // نرخ خرید ماهی هر صیاد (برای محاسبه ارزش بار وقتی قیمت در باسکول صفر است)
        Schema::table('fishermen', function (Blueprint $t) {
            $t->decimal('default_price_per_kg', 15, 0)->default(0); // نرخ پیش‌فرض هر کیلو (ریال)
        });

        // ایندکس یکتای نرم برای تشخیص واریزی تکراری
        Schema::table('fisherman_payments', function (Blueprint $t) {
            $t->boolean('is_duplicate')->default(false);
            $t->foreignId('duplicate_of')->nullable()->constrained('fisherman_payments')->nullOnDelete();
        });

        /* ================= نامه‌نگاری اداری ================= */

        // قالب‌های سربرگ (A4 / A5) با مختصات میلی‌متری نواحی چاپ
        if (!Schema::hasTable('letterheads')) Schema::create('letterheads', function (Blueprint $t) {
            $t->id();
            $t->string('name');                       // سربرگ اصلی شرکت
            $t->string('paper_size');                 // A4 | A5
            $t->string('image_path')->nullable();     // اسکن سربرگ (فقط برای پیش‌نمایش)
            // مختصات میلی‌متری — برای چاپ دقیق روی سربرگ از پیش چاپ‌شده
            $t->decimal('number_x', 6, 1)->default(160); // محل شماره نامه
            $t->decimal('number_y', 6, 1)->default(28);
            $t->decimal('date_x', 6, 1)->default(160);   // محل تاریخ
            $t->decimal('date_y', 6, 1)->default(35);
            $t->decimal('attachment_x', 6, 1)->default(160); // محل «پیوست»
            $t->decimal('attachment_y', 6, 1)->default(42);
            $t->decimal('body_top', 6, 1)->default(55);   // شروع متن از بالا
            $t->decimal('body_right', 6, 1)->default(20); // حاشیه راست
            $t->decimal('body_left', 6, 1)->default(20);  // حاشیه چپ
            $t->decimal('body_bottom', 6, 1)->default(40);// حاشیه پایین (پاورقی سربرگ)
            $t->decimal('signature_y', 6, 1)->default(0); // 0 = بلافاصله بعد از متن
            $t->decimal('qr_x', 6, 1)->default(15);       // محل بارکد QR
            $t->decimal('qr_y', 6, 1)->default(260);
            $t->decimal('qr_size', 5, 1)->default(18);    // اندازه QR به میلی‌متر
            $t->decimal('font_size', 4, 1)->default(14);  // pt
            $t->decimal('line_height', 4, 2)->default(2); // ضریب فاصله خطوط
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        // امضاهای دیجیتال ثبت‌شده (تصویر امضای اشخاص مجاز)
        if (!Schema::hasTable('signatures')) Schema::create('signatures', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->string('title');                      // مدیرعامل، مدیر کارخانه...
            $t->string('image_path');                 // تصویر امضا (PNG شفاف)
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        // نامه‌های اداری
        if (!Schema::hasTable('letters')) Schema::create('letters', function (Blueprint $t) {
            $t->id();
            $t->string('letter_no')->unique();        // شماره نامه: 1405/001
            $t->string('subject');                    // موضوع
            $t->string('recipient');                  // گیرنده: جناب آقای ... / شرکت ...
            $t->text('body');                         // متن نامه
            $t->string('attachment_note')->nullable();// «دارد / ندارد»
            $t->foreignId('letterhead_id')->constrained('letterheads');
            $t->foreignId('signature_id')->nullable()->constrained('signatures')->nullOnDelete();
            $t->foreignId('created_by_personnel')->nullable()->constrained('personnel')->nullOnDelete();
            $t->date('date');
            $t->string('jdate', 10);
            // draft → pending_approval → approved | rejected
            $t->string('status')->default('draft');
            $t->foreignId('approved_by')->nullable()->constrained('personnel')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->text('approval_note')->nullable();
            $t->string('public_token', 64)->unique(); // مشاهده عمومی با اسکن QR
            $t->string('verify_hash', 64)->nullable();// هش صحت‌سنجی محتوا
            $t->timestamps();
        });

        /* ════════ 2026_06_01_000060_create_backups_and_password_login.php ════════ */

        /* ---------- ورود با رمز عبور ---------- */
        Schema::table('users', function (Blueprint $t) {
            // password از قبل هست؛ فقط سوییچ روش ورود هر کاربر
            $t->boolean('password_enabled')->default(false);  // آیا ورود با رمز فعال است؟
            $t->boolean('otp_enabled')->default(true);        // آیا ورود با OTP فعال است؟
        });

        /* ---------- سیستم بک‌آپ ---------- */
        if (!Schema::hasTable('backups')) Schema::create('backups', function (Blueprint $t) {
            $t->id();
            $t->string('filename');
            $t->string('disk_path');                 // مسیر روی دیسک
            $t->unsignedBigInteger('size_bytes')->default(0);
            $t->string('trigger');                   // manual | daily | weekly | monthly | yearly
            $t->string('status')->default('pending'); // pending | building | completed | sent | downloaded | deleted | failed
            $t->json('contents')->nullable();        // چه چیزهایی داخل بک‌آپ است
            $t->string('checksum', 64)->nullable();  // SHA-256 فایل
            $t->string('download_token', 64)->nullable()->unique(); // لینک دانلود امن
            $t->json('sent_channels')->nullable();   // نتیجه ارسال به هر ربات
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('downloaded_at')->nullable();
            $t->timestamp('deleted_at_ts')->nullable();
            $t->text('log')->nullable();
            $t->timestamps();
        });

        if (!Schema::hasTable('backup_settings')) Schema::create('backup_settings', function (Blueprint $t) {
            $t->id();
            $t->boolean('auto_enabled')->default(false);
            $t->boolean('daily_enabled')->default(false);
            $t->string('daily_time', 5)->default('02:00');
            $t->boolean('weekly_enabled')->default(false);
            $t->unsignedTinyInteger('weekly_day')->default(5);   // 5 = جمعه (Carbon)
            $t->boolean('monthly_enabled')->default(false);
            $t->unsignedTinyInteger('monthly_jday')->default(1); // روز شمسی ماه
            $t->boolean('yearly_enabled')->default(false);
            $t->unsignedTinyInteger('yearly_jmonth')->default(1);
            $t->unsignedTinyInteger('yearly_jday')->default(1);
            $t->json('channels')->nullable();        // ['bale','telegram','rubika']
            $t->unsignedInteger('keep_count')->default(10); // حداکثر تعداد نگهداری
            $t->boolean('delete_after_download')->default(true);
            $t->timestamps();
        });

        /* ════════ 2026_07_01_000070_create_multirole_pettycash.php ════════ */

        /* ================= چند نقش برای هر کاربر ================= */
        if (!Schema::hasTable('role_user')) Schema::create('role_user', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'role_id']);
        });

        /* ================= تنخواه‌گردان ================= */

        // تنخواه: هر تنخواه‌دار یک یا چند تنخواه فعال دارد
        if (!Schema::hasTable('petty_cash_funds')) Schema::create('petty_cash_funds', function (Blueprint $t) {
            $t->id();
            $t->string('name');                          // تنخواه کارخانه جاسک
            $t->foreignId('holder_id')->constrained('personnel')->cascadeOnDelete(); // تنخواه‌دار
            $t->decimal('ceiling', 15, 0)->default(0);   // سقف تنخواه (ریال)
            $t->decimal('balance', 15, 0)->default(0);   // مانده فعلی (کش)
            $t->string('status')->default('active');     // active | closed
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        // شارژ تنخواه توسط حسابداری
        if (!Schema::hasTable('petty_cash_charges')) Schema::create('petty_cash_charges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('fund_id')->constrained('petty_cash_funds')->cascadeOnDelete();
            $t->decimal('amount', 15, 0);
            $t->date('date');
            $t->string('jdate', 10);
            $t->string('payment_reference')->nullable(); // شماره پیگیری واریز
            $t->string('receipt_path')->nullable();      // رسید واریز شارژ
            $t->foreignId('charged_by')->nullable()->constrained('personnel')->nullOnDelete(); // حسابدار
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        // هزینه‌های ثبت‌شده توسط تنخواه‌دار
        if (!Schema::hasTable('petty_cash_expenses')) Schema::create('petty_cash_expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('fund_id')->constrained('petty_cash_funds')->cascadeOnDelete();
            $t->string('title');                         // خرید تسمه B-44
            $t->string('category')->nullable();          // قطعات / ملزومات / حمل / سوخت / پذیرایی / متفرقه
            $t->decimal('amount', 15, 0);
            $t->date('date');
            $t->string('jdate', 10);
            $t->string('vendor')->nullable();            // فروشنده
            $t->string('invoice_no')->nullable();        // شماره فاکتور
            $t->string('receipt_path')->nullable();      // عکس فاکتور/رسید
            $t->foreignId('machine_id')->nullable()->constrained('machines')->nullOnDelete(); // مرتبط با کدام دستگاه
            $t->text('description')->nullable();
            // گردش بررسی حسابداری: pending → approved | rejected
            $t->string('review_status')->default('pending');
            $t->foreignId('reviewed_by')->nullable()->constrained('personnel')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->text('review_note')->nullable();         // دلیل رد یا توضیح تایید
            $t->timestamps();
        });

        /* ════════ 2026_08_01_000080_add_team_offset_to_assignments.php ════════ */

        Schema::table('shift_assignments', function (Blueprint $t) {
            // آفست چرخش تیم نسبت به تاریخ مبدا:
            // cycle_12_24: 0=صبحِ مبدا 1=شبِ مبدا 2=استراحتِ مبدا (صبح روز بعد)
            // rotating_8h: 0=هفته صبح 1=هفته عصر 2=هفته شب
            // offshore/48-48: جابجایی روز شروع چرخه
            $t->integer('team_offset')->default(0);
            // تاریخ مبدای اختصاصی این تخصیص (بر config الگو مقدم است)
            $t->date('anchor_date')->nullable();
        });

        /* ════════ 2026_09_01_000090_create_missions_contract_templates.php ════════ */

        /* ================= ماموریت‌های کاری ================= */

        if (!Schema::hasTable('missions')) Schema::create('missions', function (Blueprint $t) {
            $t->id();
            $t->string('title');                          // عنوان ماموریت
            $t->text('objective')->nullable();            // شرح هدف و فعالیت موردنظر
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();   // مامور
            $t->foreignId('assigned_by')->nullable()->constrained('personnel')->nullOnDelete(); // صادرکننده (مدیرعامل)
            $t->string('origin')->nullable();             // مبدا
            $t->string('destination');                    // مقصد
            $t->date('start_date');
            $t->string('start_jdate', 10);
            $t->date('end_date');
            $t->string('end_jdate', 10);
            $t->string('start_time', 5)->nullable();      // ساعت حضور در محل
            $t->string('vehicle')->nullable();            // وسیله: خودرو شرکت | خودرو شخصی | اتوبوس | قطار | هواپیما
            $t->string('vehicle_plate')->nullable();      // پلاک خودرو
            $t->decimal('daily_allowance', 15, 0)->default(0);  // فوق‌العاده ماموریت روزانه (ریال)
            $t->decimal('advance_amount', 15, 0)->default(0);   // تنخواه/علی‌الحساب ماموریت
            $t->boolean('accommodation_provided')->default(false); // اسکان توسط شرکت
            // pending → accepted | declined → in_progress → report_submitted → completed | cancelled
            $t->string('status')->default('pending');
            $t->timestamp('accepted_at')->nullable();
            $t->text('decline_reason')->nullable();
            $t->text('final_report')->nullable();         // گزارش پایانی مامور
            $t->timestamp('report_at')->nullable();
            $t->foreignId('closed_by')->nullable()->constrained('personnel')->nullOnDelete(); // تاییدکننده نهایی
            $t->timestamp('closed_at')->nullable();
            $t->text('close_note')->nullable();           // ارزیابی مدیر از ماموریت
            $t->timestamps();
        });

        // تمدید زمان ماموریت
        if (!Schema::hasTable('mission_extensions')) Schema::create('mission_extensions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mission_id')->constrained()->cascadeOnDelete();
            $t->date('new_end_date');
            $t->string('new_end_jdate', 10);
            $t->text('reason');
            $t->string('status')->default('pending');     // pending | approved | rejected
            $t->foreignId('decided_by')->nullable()->constrained('personnel')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->text('decision_note')->nullable();
            $t->timestamps();
        });

        // گزارش روند انجام کار (تایم‌لاین)
        if (!Schema::hasTable('mission_logs')) Schema::create('mission_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mission_id')->constrained()->cascadeOnDelete();
            $t->foreignId('personnel_id')->nullable()->constrained('personnel')->nullOnDelete();
            $t->string('kind')->default('progress');      // progress | status | note
            $t->text('body');
            $t->string('attachment_path')->nullable();    // عکس/سند ضمیمه
            $t->timestamps();
        });

        // هزینه‌های ماموریت با جزئیات کامل
        if (!Schema::hasTable('mission_expenses')) Schema::create('mission_expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mission_id')->constrained()->cascadeOnDelete();
            $t->string('category');       // بنزین | خودرو | تعمیرات خودرو | اجاره خانه/اقامت | اداری | غذا | بلیط | عوارض/پارکینگ | حمل بار | متفرقه
            $t->string('title');
            $t->decimal('amount', 15, 0);
            $t->date('date');
            $t->string('jdate', 10);
            $t->string('vendor')->nullable();             // فروشنده / محل هزینه
            $t->string('invoice_no')->nullable();
            $t->decimal('odometer_km', 10, 1)->nullable();    // کیلومتر خودرو (بنزین/تعمیر)
            $t->decimal('fuel_liters', 8, 2)->nullable();     // لیتر سوخت
            $t->string('receipt_path')->nullable();       // عکس فاکتور
            $t->text('description')->nullable();
            $t->string('review_status')->default('pending'); // pending | approved | rejected
            $t->foreignId('reviewed_by')->nullable()->constrained('personnel')->nullOnDelete();
            $t->text('review_note')->nullable();
            $t->timestamps();
        });

        /* ================= قالب‌های قرارداد ================= */

        if (!Schema::hasTable('contract_templates')) Schema::create('contract_templates', function (Blueprint $t) {
            $t->id();
            $t->string('name');                           // قرارداد کار با مدت موقت
            $t->longText('body');                         // HTML با متغیرهای {نام} {کد_ملی} ...
            $t->boolean('is_default')->default(false);
            $t->timestamps();
        });

        Schema::table('contracts', function (Blueprint $t) {
            $t->foreignId('template_id')->nullable()->constrained('contract_templates')->nullOnDelete();
            $t->boolean('is_html')->default(false);       // متن HTML (ویرایشگر جدید) یا ساده (قدیمی)
        });

        /* ════════ 2026_10_01_000100_add_has_dependents_to_personnel.php ════════ */

        Schema::table('personnel', function (Blueprint $t) {
            // برای «جدا شده» و «همسر فوت شده»: آیا دارای فرزند تحت تکفل است؟
            // null = پرسیده نشده (مجرد/متاهل) | true = دارد | false = ندارد
            $t->boolean('has_dependent_children')->nullable();
        });

        /* ════════ 2026_11_01_000110_create_notes_todos_approval_chat.php ════════ */

        /* ================= تایید حساب توسط مدیر (سامانه خصوصی) ================= */
        Schema::table('users', function (Blueprint $t) {
            // pending = در انتظار تایید مدیر | approved = تایید شده | blocked = مسدود
            $t->string('approval_status')->default('pending');
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
        });

        /* ================= یادداشت‌ها و ToDoList ================= */
        if (!Schema::hasTable('notes')) Schema::create('notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete(); // صاحب یادداشت
            $t->string('title');
            $t->longText('body')->nullable();
            $t->string('color', 20)->default('yellow');   // yellow | blue | green | pink | purple
            $t->boolean('is_pinned')->default(false);
            $t->boolean('is_archived')->default(false);
            $t->timestamps();
        });

        if (!Schema::hasTable('todos')) Schema::create('todos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete(); // صاحب
            $t->string('title');
            $t->text('description')->nullable();
            $t->string('priority')->default('normal');    // low | normal | high | urgent
            $t->string('category')->nullable();           // کاری | شخصی | خرید | پیگیری | جلسه ...
            $t->date('due_date')->nullable();
            $t->string('due_jdate', 10)->nullable();
            $t->string('due_time', 5)->nullable();
            $t->boolean('is_done')->default(false);
            $t->timestamp('done_at')->nullable();
            // یادآوری از طریق ربات‌ها/پیامک
            $t->boolean('remind')->default(false);
            $t->string('remind_jdate', 10)->nullable();
            $t->string('remind_time', 5)->nullable();
            $t->timestamp('remind_at')->nullable();       // میلادی محاسبه‌شده
            $t->json('remind_channels')->nullable();      // ['kavenegar','bale','telegram','rubika']
            $t->timestamp('reminded_at')->nullable();     // آیا ارسال شده؟
            $t->string('repeat')->default('none');        // none | daily | weekly | monthly
            $t->integer('sort')->default(0);
            $t->timestamps();
        });

        // چک‌لیست زیرمجموعه هر تسک
        if (!Schema::hasTable('todo_items')) Schema::create('todo_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('todo_id')->constrained('todos')->cascadeOnDelete();
            $t->string('title');
            $t->boolean('is_done')->default(false);
            $t->integer('sort')->default(0);
            $t->timestamps();
        });

        /* ================= تنظیمات آپلود چت (کنترل حجم و فرمت) ================= */
        if (!Schema::hasTable('chat_settings')) Schema::create('chat_settings', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('max_image_kb')->default(5120);    // 5MB
            $t->unsignedInteger('max_audio_kb')->default(10240);   // 10MB
            $t->unsignedInteger('max_video_kb')->default(30720);   // 30MB
            $t->unsignedInteger('max_file_kb')->default(20480);    // 20MB
            $t->text('allowed_image_ext')->nullable();   // jpg,jpeg,png,webp,gif
            $t->text('allowed_audio_ext')->nullable();   // mp3,ogg,m4a,wav,aac,opus
            $t->text('allowed_video_ext')->nullable();   // mp4,webm,mov,3gp
            $t->text('allowed_file_ext')->nullable();    // pdf,doc,docx,xls,xlsx,zip,txt,csv
            $t->boolean('voice_enabled')->default(true); // ضبط پیام صوتی
            $t->timestamps();
        });

        // فیلد نوع دقیق‌تر پیوست + مدت صوت
        Schema::table('chat_messages', function (Blueprint $t) {
            $t->unsignedInteger('attachment_size_kb')->nullable();
            $t->string('attachment_mime')->nullable();
        });

        /* ════════ 2026_12_01_000120_add_employment_medical_military.php ════════ */

        Schema::table('personnel', function (Blueprint $t) {
            // ترک کار / اخراج
            $t->string('termination_type')->nullable();   // resigned (ترک کار) | fired (اخراج) | retired | contract_end
            $t->text('termination_reason')->nullable();

            // طب کار
            $t->string('medical_status')->default('unknown'); // unknown | has | missing
            $t->date('medical_expire_date')->nullable();      // تاریخ انقضای طب کار
            $t->string('medical_file')->nullable();           // مدرک/مستند طب کار
            $t->text('medical_notes')->nullable();

            // خدمت سربازی (military_status متنی از قبل هست — دقیق‌ترش می‌کنیم)
            $t->string('military_served')->default('unknown'); // unknown | served | exempt | not_served
            $t->string('military_file')->nullable();           // عکس کارت پایان خدمت / معافیت
        });

        // سوابق اشتغال (چند دوره کاری: استخدام → ترک → استخدام مجدد)
        if (!Schema::hasTable('employment_records')) Schema::create('employment_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->date('start_date');
            $t->string('start_jdate', 10);
            $t->date('end_date')->nullable();
            $t->string('end_jdate', 10)->nullable();
            $t->string('end_type')->nullable();          // resigned | fired | retired | contract_end
            $t->text('end_reason')->nullable();
            $t->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        // فیلدهای عیدی/سنوات در فیش حقوقی
        Schema::table('payslips', function (Blueprint $t) {
            $t->decimal('eydi_amount', 15, 0)->default(0);       // عیدی و پاداش سالانه (سهم ماه)
            $t->decimal('severance_amount', 15, 0)->default(0);  // حق سنوات (سهم ماه)
        });

        /* ════════ 2027_01_01_000130_create_expo_visitors_partner_companies.php ════════ */

        /* ---------- مراجعین غرفه نمایشگاه ---------- */
        if (!Schema::hasTable('expo_visitors')) {
            if (!Schema::hasTable('expo_visitors')) Schema::create('expo_visitors', function (Blueprint $t) {
                $t->id();
                $t->string('first_name', 100);
                $t->string('last_name', 100);
                $t->string('position', 120)->nullable();       // سمت
                $t->string('company_name', 180)->nullable();   // نام شرکت
                $t->string('business_field', 180)->nullable(); // حوزه فعالیت
                $t->string('phone', 15)->nullable()->index();  // موبایل (کلید تشخیص تکراری)
                $t->string('email', 120)->nullable();
                $t->string('city', 100)->nullable();
                $t->string('expo_name', 180)->nullable();      // نام نمایشگاه / رویداد
                $t->date('visit_date')->nullable();            // تاریخ مراجعه
                $t->text('notes')->nullable();
                // وضعیت پیامک خوش‌آمد اولیه
                $t->string('welcome_sms_status', 20)->nullable(); // sent / simulated / failed
                $t->timestamp('welcome_sms_at')->nullable();
                // عضویت ربات‌های اطلاع‌رسانی
                $t->boolean('bale_joined')->default(false);
                $t->boolean('telegram_joined')->default(false);
                $t->boolean('rubika_joined')->default(false);
                $t->string('bale_chat_id', 60)->nullable();
                $t->string('telegram_chat_id', 60)->nullable();
                $t->string('rubika_chat_id', 60)->nullable();
                $t->timestamp('bot_welcome_at')->nullable();   // زمان ارسال خوش‌آمد پس از عضویت
                $t->foreignId('created_by')->nullable();
                $t->timestamps();
            });
        }

        /* ---------- شرکت‌های همکار ---------- */
        if (!Schema::hasTable('partner_companies')) {
            if (!Schema::hasTable('partner_companies')) Schema::create('partner_companies', function (Blueprint $t) {
                $t->id();
                $t->string('name', 180)->index();              // نام شرکت (کلید تشخیص تکراری)
                $t->string('business_field', 180)->nullable(); // حوزه فعالیت
                $t->string('contact_person', 150)->nullable(); // شخص رابط
                $t->string('contact_position', 120)->nullable();
                $t->string('phone', 20)->nullable();           // تلفن ثابت
                $t->string('mobile', 15)->nullable()->index(); // موبایل رابط
                $t->string('email', 120)->nullable();
                $t->string('website', 180)->nullable();
                $t->string('city', 100)->nullable();
                $t->text('address')->nullable();
                $t->string('economic_code', 30)->nullable();   // کد اقتصادی
                $t->string('national_id', 20)->nullable();     // شناسه ملی شرکت
                $t->string('relation_type', 40)->nullable();   // نوع همکاری: مشتری/تامین‌کننده/حمل/سایر
                $t->boolean('active')->default(true);
                $t->text('notes')->nullable();
                $t->timestamps();
            });
        }

        /* ════════ 2027_02_01_000140_create_procurement_recruitment_customers_bots.php ════════ */

        /* ---------- تامین‌کنندگان (فروشگاه‌ها / اشخاص / شرکت‌ها) ---------- */
        if (!Schema::hasTable('suppliers')) {
            if (!Schema::hasTable('suppliers')) Schema::create('suppliers', function (Blueprint $t) {
                $t->id();
                $t->string('name', 180)->index();              // نام فروشگاه/شخص/شرکت
                $t->string('kind', 20)->default('store');      // store / person / company
                $t->string('contact_person', 150)->nullable(); // شخص رابط
                $t->string('phone', 20)->nullable();           // تلفن ثابت
                $t->string('mobile', 15)->nullable()->index();
                $t->string('city', 100)->nullable();
                $t->text('address')->nullable();
                $t->string('working_hours', 180)->nullable();  // ساعت کاری مثلا: شنبه تا پنجشنبه ۸ تا ۲۱
                $t->string('neshan_link', 500)->nullable();    // لینک نقشه نشان
                $t->string('balad_link', 500)->nullable();     // لینک نقشه بلد
                $t->string('google_link', 500)->nullable();    // لینک گوگل مپ
                $t->string('website', 180)->nullable();
                $t->string('bank_info', 200)->nullable();      // حساب/کارت برای واریز
                $t->boolean('active')->default(true);
                $t->text('notes')->nullable();
                $t->timestamps();
            });
        }

        /* ---------- اقلام قابل تهیه از هر تامین‌کننده ---------- */
        if (!Schema::hasTable('supplier_items')) {
            if (!Schema::hasTable('supplier_items')) Schema::create('supplier_items', function (Blueprint $t) {
                $t->id();
                $t->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
                $t->string('item_name', 180);                  // چه چیزی از او تهیه می‌کنیم
                $t->string('category', 100)->nullable();       // دسته: قطعات، ابزار، مواد مصرفی...
                $t->string('unit', 30)->nullable();            // واحد: عدد، کیلو، متر...
                $t->unsignedBigInteger('last_price')->nullable(); // آخرین قیمت (ریال)
                $t->date('last_purchase_date')->nullable();
                $t->string('quality_note', 200)->nullable();   // کیفیت/برند
                $t->text('notes')->nullable();
                $t->timestamps();
            });
        }

        /* ---------- موقعیت‌های شغلی (فرم‌ساز استخدام) ---------- */
        if (!Schema::hasTable('job_positions')) {
            if (!Schema::hasTable('job_positions')) Schema::create('job_positions', function (Blueprint $t) {
                $t->id();
                $t->string('title', 150);
                $t->text('description')->nullable();
                $t->json('form_schema')->nullable();           // فیلدهای فرم به‌صورت JSON
                $t->boolean('active')->default(true);
                $t->boolean('is_public')->default(true);       // نمایش در صفحه عمومی درخواست همکاری
                $t->timestamps();
            });
        }

        /* ---------- رزومه‌ها / درخواست‌های همکاری ---------- */
        if (!Schema::hasTable('job_applications')) {
            if (!Schema::hasTable('job_applications')) Schema::create('job_applications', function (Blueprint $t) {
                $t->id();
                $t->foreignId('job_position_id')->constrained('job_positions')->cascadeOnDelete();
                $t->string('first_name', 100);
                $t->string('last_name', 100);
                $t->string('phone', 15)->nullable()->index();
                $t->string('national_code', 10)->nullable()->index();
                $t->string('city', 100)->nullable();
                $t->json('answers')->nullable();               // پاسخ فیلدهای فرم‌ساز
                $t->string('status', 20)->default('new');      // new/reviewed/shortlisted/invited/hired/rejected
                $t->unsignedTinyInteger('rating')->nullable(); // امتیاز ۱-۵
                $t->string('source', 20)->default('panel');    // panel / public
                $t->text('admin_notes')->nullable();
                $t->timestamp('invited_at')->nullable();       // آخرین پیام دعوت به همکاری
                $t->timestamps();
            });
        }

        /* ---------- مشتریان ---------- */
        if (!Schema::hasTable('customers')) {
            if (!Schema::hasTable('customers')) Schema::create('customers', function (Blueprint $t) {
                $t->id();
                $t->string('name', 180)->index();              // نام شخص یا شرکت
                $t->string('company_name', 180)->nullable();
                $t->string('business_field', 180)->nullable();
                $t->string('economic_code', 30)->nullable();
                $t->string('national_id', 20)->nullable();     // شناسه ملی شرکت یا کد ملی شخص
                $t->string('phone', 20)->nullable();
                $t->string('mobile', 15)->nullable()->index();
                $t->string('email', 120)->nullable();
                $t->string('city', 100)->nullable();
                $t->text('address')->nullable();
                $t->boolean('active')->default(true);
                $t->text('notes')->nullable();
                $t->timestamps();
            });
        }

        /* ---------- صورتجلسات حمل ---------- */
        if (!Schema::hasTable('shipment_reports')) {
            if (!Schema::hasTable('shipment_reports')) Schema::create('shipment_reports', function (Blueprint $t) {
                $t->id();
                $t->string('number', 30)->unique();            // شماره سریال صورتجلسه
                $t->foreignId('customer_id')->constrained('customers');
                $t->date('ship_date');
                $t->string('product_name', 180);               // مثلاً: پودر ماهی ۶۵٪
                $t->decimal('weight_kg', 12, 2)->nullable();   // وزن خالص
                $t->unsignedInteger('bags_count')->nullable(); // تعداد کیسه
                $t->unsignedBigInteger('unit_price')->nullable();  // فی (ریال)
                $t->unsignedBigInteger('total_price')->nullable(); // مبلغ کل
                $t->string('vehicle_plate', 30)->nullable();
                $t->string('driver_name', 150)->nullable();
                $t->string('driver_phone', 15)->nullable();
                $t->foreignId('driver_id')->nullable();        // اتصال اختیاری به رانندگان
                $t->string('origin', 180)->default('کارخانه فن آوران دریا — بندرجاسک');
                $t->string('destination', 200)->nullable();
                $t->string('receiver_name', 150)->nullable();  // تحویل‌گیرنده بار
                $t->text('description')->nullable();
                $t->string('token', 64)->unique();             // لینک عمومی + QR
                $t->string('hash', 64)->nullable();            // هش ضدجعل
                $t->foreignId('created_by')->nullable();
                $t->timestamps();
            });
        }

        /* ---------- وضعیت ربات‌ها برای همه مخاطبین (polymorphic) ---------- */
        if (!Schema::hasTable('bot_statuses')) {
            if (!Schema::hasTable('bot_statuses')) Schema::create('bot_statuses', function (Blueprint $t) {
                $t->id();
                $t->string('subject_type', 40);   // personnel/fisherman/driver/partner_company/expo_visitor/customer/supplier
                $t->unsignedBigInteger('subject_id');
                $t->string('channel', 20);        // bale / telegram / rubika
                $t->string('chat_id', 60)->nullable();
                $t->string('status', 20)->default('invited'); // invited / active / stopped
                $t->timestamp('invited_at')->nullable();
                $t->timestamp('activated_at')->nullable();
                $t->timestamp('stopped_at')->nullable();
                $t->timestamp('stop_notified_at')->nullable(); // زمان پیامک هشدار غیرفعال‌سازی
                $t->timestamps();
                $t->unique(['subject_type', 'subject_id', 'channel']);
            });
        }

        /* ════════ 2027_03_01_000150_create_system_updates.php ════════ */

        if (!Schema::hasTable('system_updates')) {
            if (!Schema::hasTable('system_updates')) Schema::create('system_updates', function (Blueprint $t) {
                $t->id();
                $t->string('url', 600);                       // لینک مستقیم فایل ZIP
                $t->string('filename', 190)->nullable();      // نام فایل دانلودشده
                $t->unsignedBigInteger('size_bytes')->nullable();
                $t->string('sha256', 64)->nullable();
                $t->string('status', 20)->default('downloading');
                // downloading / downloaded / applying / completed / failed
                $t->text('log')->nullable();                  // گزارش مرحله‌به‌مرحله
                $t->string('version_before', 20)->nullable();
                $t->string('version_after', 20)->nullable();
                $t->foreignId('backup_id')->nullable();       // بک‌آپ خودکار پیش از اعمال
                $t->foreignId('started_by')->nullable();
                $t->timestamp('applied_at')->nullable();
                $t->timestamps();
            });
        }

        /* ════════ 2027_04_01_000160_create_insurance_histories.php ════════ */

        /* ---------- سطرهای سوابق بیمه (هر سطر = یک سال × یک کارگاه × یک نوع سابقه) ---------- */
        if (!Schema::hasTable('insurance_histories')) {
            if (!Schema::hasTable('insurance_histories')) Schema::create('insurance_histories', function (Blueprint $t) {
                $t->id();
                $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
                $t->unsignedSmallInteger('jyear');            // سال شمسی مثلاً 1399
                $t->string('record_type', 60)->default('لیست'); // نوع سابقه: لیست / سوابق مدت سربازی/جبهه / ناشی از بازرسی ...
                $t->string('branch_name', 100)->nullable();   // نام شعبه
                $t->string('workshop_code', 20)->nullable();  // شماره کارگاه
                $t->string('workshop_name', 180)->nullable(); // نام کارگاه
                // کارکرد ۱۲ ماه (روز) — فروردین تا اسفند
                for ($m = 1; $m <= 12; $m++) {
                    $t->unsignedTinyInteger('m' . $m)->default(0);
                }
                $t->unsignedSmallInteger('total_days')->default(0); // جمع روزهای سال
                $t->boolean('counted')->default(true);        // در محاسبه سنوات لحاظ شود؟ (سربازی = خیر)
                $t->string('source', 20)->default('manual');  // manual / pdf / excel
                $t->timestamps();
                $t->index(['personnel_id', 'jyear']);
            });
        }

        /* ---------- تنظیمات سنوات per-personnel ---------- */
        if (!Schema::hasColumn('personnel', 'seniority_base_days')) {
            Schema::table('personnel', function (Blueprint $t) {
                // روزهای کارکرد تاییدشده خارج از جدول سوابق (اصلاح دستی مدیر)
                $t->integer('seniority_adjust_days')->default(0);
                $t->integer('seniority_base_days')->default(0); // کش جمع روزهای بیمه (بازمحاسبه خودکار)
                $t->text('seniority_notes')->nullable();
            });
        }

        /* ════════ 2027_05_01_000170_create_shift_overrides_payslip_deductions.php ════════ */

        /* ---------- ویرایش دستی شیفت یک روز خاص ---------- */
        if (!Schema::hasTable('shift_overrides')) {
            if (!Schema::hasTable('shift_overrides')) Schema::create('shift_overrides', function (Blueprint $t) {
                $t->id();
                $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
                $t->date('date');
                $t->string('jdate', 10);
                $t->string('label', 20);          // صبح / شب / عصر / استراحت / مرخصی
                $t->string('start_time', 5)->nullable();
                $t->string('end_time', 5)->nullable();
                $t->boolean('crosses_midnight')->default(false);
                $t->string('note', 200)->nullable();
                $t->foreignId('created_by')->nullable();
                $t->timestamps();
                $t->unique(['personnel_id', 'date']);
            });
        }

        /* ---------- کسورات دستی فیش ---------- */
        if (!Schema::hasTable('payslip_deductions')) {
            if (!Schema::hasTable('payslip_deductions')) Schema::create('payslip_deductions', function (Blueprint $t) {
                $t->id();
                $t->foreignId('payslip_id')->constrained('payslips')->cascadeOnDelete();
                $t->string('title', 150);          // عنوان کسر: جریمه، بدهی، کسر غذا...
                $t->unsignedBigInteger('amount');  // ریال
                $t->string('note', 300)->nullable();
                $t->foreignId('created_by')->nullable();
                $t->timestamps();
            });
        }
        if (!Schema::hasColumn('payslips', 'manual_deductions')) {
            Schema::table('payslips', function (Blueprint $t) {
                $t->unsignedBigInteger('manual_deductions')->default(0); // جمع کسورات دستی
            });
        }

        /* ════════ 2027_06_01_000180_create_loans_settlement_signature.php ════════ */

        /* ---------- دفتر بدهی پرسنل (وام و مساعده پرداخت‌شده) ---------- */
        if (!Schema::hasTable('personnel_debts')) {
            if (!Schema::hasTable('personnel_debts')) Schema::create('personnel_debts', function (Blueprint $t) {
                $t->id();
                $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
                $t->foreignId('money_request_id')->nullable();  // اتصال به درخواست وام/مساعده
                $t->string('kind', 20);                         // loan / advance
                $t->unsignedBigInteger('principal');            // مبلغ دریافتی (ریال)
                $t->unsignedBigInteger('remaining');            // مانده بدهی
                $t->unsignedBigInteger('monthly_installment')->default(0); // قسط پیشنهادی ماهانه
                $t->date('received_date');                      // تاریخ دریافت
                $t->string('received_jdate', 10);
                $t->string('status', 20)->default('open');      // open / settled
                $t->text('notes')->nullable();
                $t->timestamps();
            });
        }

        /* ---------- اقساط کسرشده از فیش‌ها ---------- */
        if (!Schema::hasTable('debt_installments')) {
            if (!Schema::hasTable('debt_installments')) Schema::create('debt_installments', function (Blueprint $t) {
                $t->id();
                $t->foreignId('personnel_debt_id')->constrained('personnel_debts')->cascadeOnDelete();
                $t->foreignId('payslip_id')->nullable();
                $t->unsignedSmallInteger('jyear');
                $t->unsignedTinyInteger('jmonth');
                $t->unsignedBigInteger('amount');
                $t->unsignedBigInteger('remaining_after'); // مانده پس از این کسر
                $t->timestamps();
            });
        }

        /* ---------- فیش تسویه حساب پایان قرارداد ---------- */
        if (!Schema::hasTable('settlements')) {
            if (!Schema::hasTable('settlements')) Schema::create('settlements', function (Blueprint $t) {
                $t->id();
                $t->string('number', 30)->unique();            // شماره تصفیه
                $t->foreignId('personnel_id')->constrained('personnel');
                $t->string('decree_no', 30)->nullable();       // شماره حکم
                $t->string('contract_type', 40)->nullable();   // نوع قرارداد
                $t->string('period_start', 10)->nullable();    // تاریخ شروع دوره (شمسی)
                $t->string('period_end', 10)->nullable();      // تاریخ پایان دوره
                $t->unsignedInteger('worked_days')->default(0);// کارکرد دوره (روز)
                $t->unsignedBigInteger('last_daily_wage')->default(0);
                $t->unsignedTinyInteger('child_count')->default(0);
                $t->json('claims')->nullable();                // مطالبات: [{title, count, amount, note}]
                $t->json('deductions')->nullable();            // کسورات: [{title, count, amount, note}]
                $t->unsignedBigInteger('total_claims')->default(0);
                $t->unsignedBigInteger('total_deductions')->default(0);
                $t->bigInteger('net_amount')->default(0);      // خالص تسویه (می‌تواند منفی باشد)
                $t->string('employer_name', 150)->nullable();  // نام کارفرما در متن اقرار
                $t->text('statement')->nullable();             // متن اقرارنامه (قابل ویرایش)
                $t->string('status', 20)->default('draft');    // draft / final / signed
                $t->string('token', 64)->unique()->nullable(); // امضای آنلاین
                $t->foreignId('created_by')->nullable();
                $t->timestamps();
            });
        }

        /* ---------- تصویر امضا و اثر انگشت پرسنل ---------- */
        if (!Schema::hasColumn('personnel', 'signature_image')) {
            Schema::table('personnel', function (Blueprint $t) {
                $t->string('signature_image')->nullable();     // تصویر امضای دست‌نویس
                $t->string('fingerprint_image')->nullable();   // تصویر اثر انگشت
            });
        }

        /* ---------- ثبت امضای دیجیتال روی اسناد (OTP + مهر تصویر امضا) ---------- */
        if (!Schema::hasColumn('signature_requests', 'stamped_signature')) {
            Schema::table('signature_requests', function (Blueprint $t) {
                $t->boolean('stamped_signature')->default(false); // امضای تصویری مهر شد؟
                $t->boolean('stamped_fingerprint')->default(false);
            });
        }

        /* ════════ 2027_06_01_000190_add_note_to_debt_installments.php ════════ */

        if (Schema::hasTable('debt_installments') && !Schema::hasColumn('debt_installments', 'note')) {
            Schema::table('debt_installments', function (Blueprint $t) {
                $t->string('note', 200)->nullable(); // مثلاً: «به تصمیم مدیریت، قسط این ماه کسر نشد»
            });
        }

        /* ════════ 2027_06_01_000200_child_allowance_legal_fields.php ════════ */

        Schema::table('personnel_dependents', function (Blueprint $t) {
            if (!Schema::hasColumn('personnel_dependents', 'marital_status')) {
                $t->string('marital_status', 20)->nullable();   // single / married (برای فرزند دختر)
            }
            if (!Schema::hasColumn('personnel_dependents', 'marriage_date_j')) {
                $t->string('marriage_date_j', 10)->nullable();  // تاریخ ازدواج (شمسی)
            }
            if (!Schema::hasColumn('personnel_dependents', 'is_disabled')) {
                $t->boolean('is_disabled')->default(false);     // ازکارافتاده — کمیسیون ماده ۹۱
            }
            if (!Schema::hasColumn('personnel_dependents', 'last_id_check_j')) {
                $t->string('last_id_check_j', 10)->nullable();  // آخرین ارائه شناسنامه (شمسی)
            }
            if (!Schema::hasColumn('personnel_dependents', 'last_reminder_at')) {
                $t->timestamp('last_reminder_at')->nullable();  // آخرین پیامک یادآوری ۶ماهه
            }
        });

        Schema::table('payslips', function (Blueprint $t) {
            if (!Schema::hasColumn('payslips', 'child_allowance_details')) {
                $t->text('child_allowance_details')->nullable(); // JSON ریز فرزندان مشمول/غیرمشمول
            }
        });

        /* ════════ 2027_07_01_000210_legal_compliance_fields.php ════════ */

        Schema::table('payroll_settings', function (Blueprint $t) {
            if (!Schema::hasColumn('payroll_settings', 'insurance_daily_cap')) {
                $t->unsignedBigInteger('insurance_daily_cap')->default(0); // 0 = بدون سقف؛ معمولاً ۷×حداقل روزانه
            }
            if (!Schema::hasColumn('payroll_settings', 'pay_night_for_shift_workers')) {
                // ماده ۵۸: ۳۵٪ شب‌کاری فقط برای غیرنوبتی — پیش‌فرض false (منطبق با قانون)
                // true = ادامه رویه قبلی کارگاه به‌عنوان مزایای توافقی مازاد (عرف مساعدتر)
                $t->boolean('pay_night_for_shift_workers')->default(false);
            }
            if (!Schema::hasColumn('payroll_settings', 'monthly_leave_payout')) {
                // مواد ۶۶ و ۷۱: بازخرید مرخصی فقط هنگام خاتمه — پیش‌فرض false (ذخیره در کارت مرخصی)
                $t->boolean('monthly_leave_payout')->default(false);
            }
        });

        Schema::table('personnel_debts', function (Blueprint $t) {
            if (!Schema::hasColumn('personnel_debts', 'agreement_path')) {
                $t->string('agreement_path')->nullable(); // اسکن توافق‌نامه کتبی کسر اقساط (ماده ۴۵)
            }
            if (!Schema::hasColumn('personnel_debts', 'agreement_signed_at')) {
                $t->timestamp('agreement_signed_at')->nullable(); // امضای پیامکی توافق‌نامه
            }
        });

        Schema::table('personnel', function (Blueprint $t) {
            if (!Schema::hasColumn('personnel', 'gps_consent_at')) {
                $t->timestamp('gps_consent_at')->nullable(); // رضایت‌نامه ثبت موقعیت هنگام ورود/خروج
            }
        });

        if (!Schema::hasTable('leave_balances')) {
            if (!Schema::hasTable('leave_balances')) Schema::create('leave_balances', function (Blueprint $t) {
                $t->id();
                $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
                $t->unsignedSmallInteger('jyear');
                $t->decimal('entitled_days', 5, 2)->default(30);   // استحقاق سالانه (ماده ۶۴: یک ماه)
                $t->decimal('used_days', 5, 2)->default(0);        // استفاده‌شده
                $t->decimal('carried_days', 5, 2)->default(0);     // ذخیره از سال قبل (سقف ۹ روز — ماده ۶۶)
                $t->decimal('payout_days', 5, 2)->default(0);      // بازخریدشده (فقط تسویه — ماده ۷۱)
                $t->text('notes')->nullable();
                $t->timestamps();
                $t->unique(['personnel_id', 'jyear']);
            });
        }

        /* ════════ 2027_07_01_000220_physical_signature_and_shift_law.php ════════ */

        Schema::table('contracts', function (Blueprint $t) {
            if (!Schema::hasColumn('contracts', 'physical_signed')) {
                $t->boolean('physical_signed')->default(false);      // نسخه فیزیکی امضا شد؟
                $t->string('physical_signed_at', 10)->nullable();    // تاریخ شمسی تایید
                $t->string('physical_signed_by', 100)->nullable();   // ثبت‌کننده
            }
        });

        Schema::table('settlements', function (Blueprint $t) {
            if (!Schema::hasColumn('settlements', 'physical_signed')) {
                $t->boolean('physical_signed')->default(false);
                $t->string('physical_signed_at', 10)->nullable();
                $t->string('physical_signed_by', 100)->nullable();
            }
        });

        Schema::table('payslips', function (Blueprint $t) {
            if (!Schema::hasColumn('payslips', 'physical_signed')) {
                $t->boolean('physical_signed')->default(false);       // فیش حقوقی کاغذی امضا شد
                $t->string('physical_signed_at', 10)->nullable();
                $t->boolean('attendance_signed')->default(false);     // فرم حضورغیاب ماه امضا شد
                $t->string('attendance_signed_at', 10)->nullable();
            }
        });

        Schema::table('leave_requests', function (Blueprint $t) {
            if (!Schema::hasColumn('leave_requests', 'attachment_path')) {
                $t->string('attachment_path')->nullable(); // گواهی پزشکی استعلاجی و...
            }
        });

        /* ════════ 2027_07_01_000230_hourly_wage_arbitrator_guarantors.php ════════ */

        Schema::table('payroll_settings', function (Blueprint $t) {
            if (!Schema::hasColumn('payroll_settings', 'wage_basis')) {
                $t->string('wage_basis', 10)->default('hours'); // hours | monthly
            }
        });

        Schema::table('contracts', function (Blueprint $t) {
            if (!Schema::hasColumn('contracts', 'arbitrator_name')) {
                $t->string('arbitrator_name', 120)->nullable();       // نام داور مرضی‌الطرفین
                $t->string('arbitrator_national', 20)->nullable();    // کد ملی داور
                $t->string('arbitrator_phone', 20)->nullable();
                $t->string('arbitrator_address', 300)->nullable();
                $t->text('arbitrator_notes')->nullable();             // شرح شرط داوری
            }
        });

        if (!Schema::hasTable('contract_guarantors')) {
            if (!Schema::hasTable('contract_guarantors')) Schema::create('contract_guarantors', function (Blueprint $t) {
                $t->id();
                $t->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
                $t->string('full_name', 120);
                $t->string('father_name', 100)->nullable();
                $t->string('national_code', 20)->nullable();
                $t->string('phone', 20)->nullable();
                $t->string('relation', 60)->nullable();        // نسبت با پرسنل
                $t->string('job', 100)->nullable();
                $t->string('address', 300)->nullable();
                $t->string('guarantee_type', 30)->nullable();  // cheque | promissory | property | other
                $t->string('doc_number', 60)->nullable();      // شماره چک/سفته
                $t->string('bank_name', 80)->nullable();
                $t->unsignedBigInteger('amount')->default(0);  // مبلغ تضمین (ریال)
                $t->text('notes')->nullable();
                $t->timestamps();
            });
        }

        Schema::table('payslips', function (Blueprint $t) {
            if (!Schema::hasColumn('payslips', 'normal_hours')) {
                $t->decimal('normal_hours', 7, 2)->default(0);        // ساعات عادی کارکرد
                $t->decimal('paid_leave_days', 5, 2)->default(0);     // مرخصی استحقاقی با مزد این ماه
                $t->decimal('excess_leave_days', 5, 2)->default(0);   // مرخصی مازاد (بدون حقوق)
                $t->decimal('excess_leave_deduction', 15, 0)->default(0);
                $t->string('wage_basis', 10)->nullable();             // مبنای این فیش (شفافیت)
            }
        });
    }

    private function downCreateFullCrmSchema(): void
    {
        /* 2027_07_01_000230_hourly_wage_arbitrator_guarantors.php */

        Schema::dropIfExists('contract_guarantors');
        Schema::table('payroll_settings', function (Blueprint $t) {
            if (Schema::hasColumn('payroll_settings', 'wage_basis')) $t->dropColumn('wage_basis');
        });
        Schema::table('contracts', function (Blueprint $t) {
            foreach (['arbitrator_name', 'arbitrator_national', 'arbitrator_phone', 'arbitrator_address', 'arbitrator_notes'] as $c) {
                if (Schema::hasColumn('contracts', $c)) $t->dropColumn($c);
            }
        });
        Schema::table('payslips', function (Blueprint $t) {
            foreach (['normal_hours', 'paid_leave_days', 'excess_leave_days', 'excess_leave_deduction', 'wage_basis'] as $c) {
                if (Schema::hasColumn('payslips', $c)) $t->dropColumn($c);
            }
        });

        /* 2027_07_01_000220_physical_signature_and_shift_law.php */

        Schema::table('contracts', function (Blueprint $t) {
            foreach (['physical_signed', 'physical_signed_at', 'physical_signed_by'] as $c) {
                if (Schema::hasColumn('contracts', $c)) $t->dropColumn($c);
            }
        });
        Schema::table('settlements', function (Blueprint $t) {
            foreach (['physical_signed', 'physical_signed_at', 'physical_signed_by'] as $c) {
                if (Schema::hasColumn('settlements', $c)) $t->dropColumn($c);
            }
        });
        Schema::table('payslips', function (Blueprint $t) {
            foreach (['physical_signed', 'physical_signed_at', 'attendance_signed', 'attendance_signed_at'] as $c) {
                if (Schema::hasColumn('payslips', $c)) $t->dropColumn($c);
            }
        });
        Schema::table('leave_requests', function (Blueprint $t) {
            if (Schema::hasColumn('leave_requests', 'attachment_path')) $t->dropColumn('attachment_path');
        });

        /* 2027_07_01_000210_legal_compliance_fields.php */

        Schema::dropIfExists('leave_balances');
        Schema::table('payroll_settings', function (Blueprint $t) {
            foreach (['insurance_daily_cap', 'pay_night_for_shift_workers', 'monthly_leave_payout'] as $c) {
                if (Schema::hasColumn('payroll_settings', $c)) $t->dropColumn($c);
            }
        });
        Schema::table('personnel_debts', function (Blueprint $t) {
            foreach (['agreement_path', 'agreement_signed_at'] as $c) {
                if (Schema::hasColumn('personnel_debts', $c)) $t->dropColumn($c);
            }
        });
        Schema::table('personnel', function (Blueprint $t) {
            if (Schema::hasColumn('personnel', 'gps_consent_at')) $t->dropColumn('gps_consent_at');
        });

        /* 2027_06_01_000200_child_allowance_legal_fields.php */

        Schema::table('personnel_dependents', function (Blueprint $t) {
            foreach (['marital_status', 'marriage_date_j', 'is_disabled', 'last_id_check_j', 'last_reminder_at'] as $c) {
                if (Schema::hasColumn('personnel_dependents', $c)) $t->dropColumn($c);
            }
        });
        Schema::table('payslips', function (Blueprint $t) {
            if (Schema::hasColumn('payslips', 'child_allowance_details')) $t->dropColumn('child_allowance_details');
        });

        /* 2027_06_01_000190_add_note_to_debt_installments.php */

        if (Schema::hasColumn('debt_installments', 'note')) {
            Schema::table('debt_installments', function (Blueprint $t) {
                $t->dropColumn('note');
            });
        }

        /* 2027_06_01_000180_create_loans_settlement_signature.php */

        Schema::dropIfExists('debt_installments');
        Schema::dropIfExists('personnel_debts');
        Schema::dropIfExists('settlements');
        Schema::table('personnel', fn (Blueprint $t) => $t->dropColumn(['signature_image', 'fingerprint_image']));
        Schema::table('signature_requests', fn (Blueprint $t) => $t->dropColumn(['stamped_signature', 'stamped_fingerprint']));

        /* 2027_05_01_000170_create_shift_overrides_payslip_deductions.php */

        Schema::dropIfExists('shift_overrides');
        Schema::dropIfExists('payslip_deductions');
        Schema::table('payslips', fn (Blueprint $t) => $t->dropColumn('manual_deductions'));

        /* 2027_04_01_000160_create_insurance_histories.php */

        Schema::dropIfExists('insurance_histories');
        Schema::table('personnel', function (Blueprint $t) {
            $t->dropColumn(['seniority_adjust_days', 'seniority_base_days', 'seniority_notes']);
        });

        /* 2027_03_01_000150_create_system_updates.php */

        Schema::dropIfExists('system_updates');

        /* 2027_02_01_000140_create_procurement_recruitment_customers_bots.php */

        Schema::dropIfExists('bot_statuses');
        Schema::dropIfExists('shipment_reports');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('job_positions');
        Schema::dropIfExists('supplier_items');
        Schema::dropIfExists('suppliers');

        /* 2027_01_01_000130_create_expo_visitors_partner_companies.php */

        Schema::dropIfExists('expo_visitors');
        Schema::dropIfExists('partner_companies');

        /* 2026_12_01_000120_add_employment_medical_military.php */

        Schema::table('payslips', function (Blueprint $t) {
            $t->dropColumn(['eydi_amount', 'severance_amount']);
        });
        Schema::dropIfExists('employment_records');
        Schema::table('personnel', function (Blueprint $t) {
            $t->dropColumn(['termination_type', 'termination_reason', 'medical_status', 'medical_expire_date',
                'medical_file', 'medical_notes', 'military_served', 'military_file']);
        });

        /* 2026_11_01_000110_create_notes_todos_approval_chat.php */

        Schema::table('chat_messages', function (Blueprint $t) {
            $t->dropColumn(['attachment_size_kb', 'attachment_mime']);
        });
        Schema::dropIfExists('chat_settings');
        Schema::dropIfExists('todo_items');
        Schema::dropIfExists('todos');
        Schema::dropIfExists('notes');
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['approval_status', 'approved_by', 'approved_at']);
        });

        /* 2026_10_01_000100_add_has_dependents_to_personnel.php */

        Schema::table('personnel', function (Blueprint $t) {
            $t->dropColumn('has_dependent_children');
        });

        /* 2026_09_01_000090_create_missions_contract_templates.php */

        Schema::table('contracts', function (Blueprint $t) {
            $t->dropColumn(['template_id', 'is_html']);
        });
        Schema::dropIfExists('contract_templates');
        Schema::dropIfExists('mission_expenses');
        Schema::dropIfExists('mission_logs');
        Schema::dropIfExists('mission_extensions');
        Schema::dropIfExists('missions');

        /* 2026_08_01_000080_add_team_offset_to_assignments.php */

        Schema::table('shift_assignments', function (Blueprint $t) {
            $t->dropColumn(['team_offset', 'anchor_date']);
        });

        /* 2026_07_01_000070_create_multirole_pettycash.php */

        Schema::dropIfExists('petty_cash_expenses');
        Schema::dropIfExists('petty_cash_charges');
        Schema::dropIfExists('petty_cash_funds');
        Schema::dropIfExists('role_user');

        /* 2026_06_01_000060_create_backups_and_password_login.php */

        Schema::dropIfExists('backup_settings');
        Schema::dropIfExists('backups');
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['password_enabled', 'otp_enabled']);
        });

        /* 2026_05_01_000050_create_auth_letters_reconcile_tables.php */

        Schema::dropIfExists('letters');
        Schema::dropIfExists('signatures');
        Schema::dropIfExists('letterheads');
        Schema::table('fisherman_payments', function (Blueprint $t) {
            $t->dropColumn(['is_duplicate', 'duplicate_of']);
        });
        Schema::table('fishermen', function (Blueprint $t) {
            $t->dropColumn('default_price_per_kg');
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['otp_code', 'otp_expires_at', 'otp_attempts', 'mobile_verified_at', 'is_active', 'role_id']);
        });
        Schema::dropIfExists('roles');

        /* 2026_04_01_000040_create_requests_finance_tables.php */

        Schema::table('leave_requests', function (Blueprint $t) {
            $t->dropColumn(['current_step', 'flow_status']);
        });
        foreach (['incoming_sms','sms_monitor_sources','fisherman_payments',
                  'request_approvals','money_requests','approval_flow_steps','approval_flows'] as $tbl) {
            Schema::dropIfExists($tbl);
        }

        /* 2026_03_01_000030_create_phase6_7_tables.php */

        foreach (['gps_checkins','work_sites','task_updates','tasks','chat_message_revisions',
                  'chat_messages','chat_room_members','chat_rooms'] as $tbl) {
            Schema::dropIfExists($tbl);
        }

        /* 2026_02_01_000020_create_phase2_to_5_tables.php */

        foreach (['bot_registrations','signature_requests','contracts','notifications_log',
                  'message_templates','app_settings','stock_transactions','warehouse_items',
                  'warehouse_categories','machine_repairs','machine_attributes',
                  'machine_attribute_groups','machines','weighbridge_records','products',
                  'drivers','fishermen'] as $tbl) {
            Schema::dropIfExists($tbl);
        }

        /* 2026_01_01_000010_create_crm_core_tables.php */

        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['mobile', 'role', 'personnel_id']);
        });
        foreach (['payslips','payroll_settings','holidays','leave_requests','attendance_records',
                  'shift_assignments','personnel_dependents','personnel','shift_patterns',
                  'job_titles','departments'] as $tbl) {
            Schema::dropIfExists($tbl);
        }

        /* 2019_12_14_000001_create_personal_access_tokens_table.php */
 Schema::dropIfExists('personal_access_tokens');

        /* 2019_08_19_000000_create_failed_jobs_table.php */
 Schema::dropIfExists('failed_jobs');

        /* 2014_10_12_200000_create_cache_jobs_sessions.php */

        Schema::dropIfExists('sessions');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');

        /* 2014_10_12_100000_create_password_reset_tokens_table.php */
 Schema::dropIfExists('password_reset_tokens');

        /* 2014_10_12_000000_create_users_table.php */
 Schema::dropIfExists('users');
    }

    /* ═══════════ 2027_08_01_000240_audit_log_and_bot_expense ═══════════ */
    private function upAuditLogAndBotExpense(): void
    {
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $t) {
                $t->id();
                $t->string('model_type', 120);            // مثل App\Models\PettyCashExpense
                $t->unsignedBigInteger('model_id');
                $t->string('action', 20);                 // created / updated / deleted
                $t->json('changes')->nullable();          // {field: {from, to, label}}
                $t->unsignedBigInteger('user_id')->nullable();
                $t->string('user_name', 120)->nullable(); // نام ثبت‌کننده (حتی اگر کاربر حذف شود)
                $t->string('via', 30)->default('web');    // web / telegram / bale / rubika / system
                $t->string('ip', 45)->nullable();
                $t->timestamps();
                $t->index(['model_type', 'model_id']);
            });
        }

        Schema::table('petty_cash_expenses', function (Blueprint $t) {
            if (!Schema::hasColumn('petty_cash_expenses', 'via')) {
                $t->string('via', 30)->default('web');    // web / telegram / bale / rubika
            }
        });

        if (!Schema::hasTable('bot_sessions')) {
            Schema::create('bot_sessions', function (Blueprint $t) {
                $t->id();
                $t->string('channel', 20);                // telegram / bale / rubika
                $t->string('chat_id', 60);
                $t->foreignId('personnel_id')->nullable();
                $t->string('state', 40)->default('idle'); // idle/awaiting_amount/awaiting_reason/awaiting_date/awaiting_receipt/confirm
                $t->json('data')->nullable();             // داده‌های جمع‌شده مرحله‌به‌مرحله
                $t->timestamps();
                $t->unique(['channel', 'chat_id']);
            });
        }
    }

    private function downAuditLogAndBotExpense(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('bot_sessions');
        Schema::table('petty_cash_expenses', function (Blueprint $t) {
            if (Schema::hasColumn('petty_cash_expenses', 'via')) $t->dropColumn('via');
        });
    }

    /* ═══════════ 2027_08_01_000250_polygon_presence_flags ═══════════ */
    private function upPolygonPresenceFlags(): void
    {
        Schema::table('work_sites', function (Blueprint $t) {
            if (!Schema::hasColumn('work_sites', 'polygon')) {
                $t->json('polygon')->nullable(); // [[lat,lng],...] حداقل ۳ نقطه
            }
        });
        Schema::table('personnel', function (Blueprint $t) {
            if (!Schema::hasColumn('personnel', 'last_seen_at')) {
                $t->timestamp('last_seen_at')->nullable();
            }
        });
        Schema::table('gps_checkins', function (Blueprint $t) {
            if (!Schema::hasColumn('gps_checkins', 'device_id')) {
                $t->string('device_id', 64)->nullable();   // اثرانگشت دستگاه (ضدتقلب)
                $t->string('flag_reason', 300)->nullable(); // دلایل مشکوک بودن (دقت پایین/دستگاه مشترک/سرعت غیرممکن)
            }
        });
    }

    private function downPolygonPresenceFlags(): void
    {
        Schema::table('work_sites', fn (Blueprint $t) => Schema::hasColumn('work_sites', 'polygon') ? $t->dropColumn('polygon') : null);
        Schema::table('personnel', fn (Blueprint $t) => Schema::hasColumn('personnel', 'last_seen_at') ? $t->dropColumn('last_seen_at') : null);
        Schema::table('gps_checkins', function (Blueprint $t) {
            foreach (['device_id', 'flag_reason'] as $c) if (Schema::hasColumn('gps_checkins', $c)) $t->dropColumn($c);
        });
    }

    /* ═══════════ 2027_08_02_000260_moadian_internal_letters ═══════════ */
    private function upMoadianInternalLetters(): void
    {
        /* ---------- نامه‌های داخلی ---------- */
        if (!Schema::hasTable('internal_letters')) Schema::create('internal_letters', function (Blueprint $t) {
            $t->id();
            $t->string('indicator_no')->unique();          // شماره اندیکاتور داخلی: د-1405-0001
            $t->string('subject');                         // موضوع
            $t->text('body');                              // متن نامه
            $t->string('category', 30)->default('request');// request درخواست | report گزارش | coordination هماهنگی | other سایر
            $t->string('priority', 20)->default('normal'); // normal عادی | urgent فوری | instant آنی
            $t->foreignId('from_personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('internal_letters')->nullOnDelete(); // زنجیره پاسخ
            $t->string('attachment_path')->nullable();     // پیوست (فایل)
            $t->string('status', 20)->default('open');     // open باز | closed مختومه
            $t->string('jdate', 20);                       // تاریخ شمسی ثبت
            $t->timestamps();
        });

        if (!Schema::hasTable('internal_letter_recipients')) Schema::create('internal_letter_recipients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('letter_id')->constrained('internal_letters')->cascadeOnDelete();
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->string('kind', 10)->default('to');         // to گیرنده | cc رونوشت | ref ارجاع
            $t->foreignId('referred_by')->nullable()->constrained('personnel')->nullOnDelete(); // ارجاع‌دهنده
            $t->string('ref_note', 500)->nullable();       // یادداشت ارجاع (دستور اقدام)
            $t->timestamp('read_at')->nullable();          // زمان خوانده‌شدن
            $t->timestamp('archived_at')->nullable();      // بایگانی شخصی
            $t->timestamps();
            $t->unique(['letter_id', 'personnel_id', 'kind']);
        });

        /* ---------- سامانه مودیان: صورتحساب الکترونیکی ---------- */
        if (!Schema::hasTable('moadian_invoices')) Schema::create('moadian_invoices', function (Blueprint $t) {
            $t->id();
            /* هویت صورتحساب */
            $t->string('inno', 10)->nullable();            // سریال داخلی صورتحساب حافظه مالیاتی (۱۰ رقم hex)
            $t->string('taxid', 22)->nullable()->index();  // شماره منحصر به فرد مالیاتی (۲۲ کاراکتر + Verhoeff)
            $t->string('irtaxid', 22)->nullable();         // شماره مالیاتی صورتحساب مرجع (اصلاحی/برگشتی/ابطالی)
            $t->foreignId('reference_invoice_id')->nullable()->constrained('moadian_invoices')->nullOnDelete();
            /* نوع/الگو/موضوع طبق دستورالعمل صدور صورتحساب */
            $t->unsignedTinyInteger('inty')->default(1);   // نوع صورتحساب: ۱ با خریدار مشخص | ۲ بدون خریدار
            $t->unsignedTinyInteger('inp')->default(1);    // الگو: ۱ فروش | ۲ ارز | ۳ طلا | ۴ پیمانکاری | ۷ صادرات ...
            $t->unsignedTinyInteger('ins')->default(1);    // موضوع: ۱ اصلی | ۲ اصلاحی | ۳ ابطالی | ۴ برگشت از فروش
            $t->unsignedTinyInteger('setm')->default(1);   // روش تسویه: ۱ نقد | ۲ نسیه | ۳ نقد/نسیه
            $t->dateTime('indatim');                       // تاریخ و زمان صدور
            $t->string('jdate', 20);                       // تاریخ شمسی صدور
            /* خریدار (اسنپ‌شات؛ قابل انتخاب از دفتر مشتریان) */
            $t->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->string('buyer_name')->nullable();
            $t->unsignedTinyInteger('tob')->nullable();    // نوع خریدار: ۱ حقیقی | ۲ حقوقی | ۳ مشارکت مدنی | ۴ اتباع
            $t->string('bid', 20)->nullable();             // کد ملی / شناسه ملی خریدار
            $t->string('tinb', 20)->nullable();            // شماره اقتصادی خریدار
            $t->string('bpc', 15)->nullable();             // کدپستی خریدار
            /* جمع‌ها (ریال) */
            $t->decimal('tprdis', 20, 2)->default(0);      // جمع مبلغ قبل از تخفیف
            $t->decimal('tdis', 20, 2)->default(0);        // جمع تخفیف
            $t->decimal('tadis', 20, 2)->default(0);       // جمع پس از تخفیف
            $t->decimal('tvam', 20, 2)->default(0);        // جمع مالیات بر ارزش افزوده
            $t->decimal('tbill', 20, 2)->default(0);       // جمع کل صورتحساب
            $t->decimal('cap', 20, 2)->default(0);         // مبلغ نقدی
            $t->decimal('insp', 20, 2)->default(0);        // مبلغ نسیه
            $t->json('payments')->nullable();              // اطلاعات پرداخت (اختیاری)
            /* چرخه ارسال به سازمان */
            $t->string('status', 20)->default('draft');    // draft پیش‌نویس | sent ارسال‌شده | confirmed تایید | failed خطا
            $t->string('uid', 40)->nullable();             // شناسه یکتای ارسال (uuid)
            $t->string('reference_number', 60)->nullable();// رسید یکتای دریافت سازمان
            $t->string('moadian_status', 30)->nullable();  // PENDING / IN_PROGRESS / SUCCESS / FAILED
            $t->text('moadian_message')->nullable();       // خطاها/پیام سازمان (JSON)
            $t->boolean('simulated')->default(false);      // ارسال در حالت شبیه‌سازی؟
            $t->timestamp('sent_at')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('personnel')->nullOnDelete();
            $t->timestamps();
        });

        if (!Schema::hasTable('moadian_invoice_items')) Schema::create('moadian_invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained('moadian_invoices')->cascadeOnDelete();
            $t->string('sstid', 13);                       // شناسه کالا/خدمت ۱۳ رقمی (stuffid.tax.gov.ir)
            $t->string('sstt');                            // شرح کالا/خدمت
            $t->string('mu', 8)->default('164');           // کد واحد سنجش (۱۶۴ = کیلوگرم)
            $t->decimal('am', 20, 4)->default(1);          // مقدار/تعداد
            $t->decimal('fee', 20, 2)->default(0);         // مبلغ واحد (ریال)
            $t->decimal('prdis', 20, 2)->default(0);       // مبلغ قبل از تخفیف = am × fee
            $t->decimal('dis', 20, 2)->default(0);         // تخفیف ردیف
            $t->decimal('adis', 20, 2)->default(0);        // پس از تخفیف
            $t->decimal('vra', 6, 2)->default(10);         // نرخ ارزش افزوده ٪
            $t->decimal('vam', 20, 2)->default(0);         // مبلغ ارزش افزوده
            $t->decimal('tsstam', 20, 2)->default(0);      // جمع ردیف = adis + vam
            $t->timestamps();
        });

        if (!Schema::hasTable('moadian_logs')) Schema::create('moadian_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->nullable()->constrained('moadian_invoices')->nullOnDelete();
            $t->string('action', 60);                      // nonce / token / server-info / send / inquiry / ...
            $t->text('request')->nullable();               // خلاصه درخواست (بدون کلید خصوصی)
            $t->text('response')->nullable();              // پاسخ سرور
            $t->boolean('success')->default(false);
            $t->boolean('simulated')->default(false);
            $t->string('user_name')->nullable();
            $t->timestamps();
        });

        /* ---------- افزودن مجوز کارتابل به نقش‌های موجود (نصب‌های قبلی) ---------- */
        foreach (DB::table('roles')->whereIn('key', ['staff', 'pettycash', 'supervisor', 'hr'])->get() as $role) {
            $perms = json_decode($role->permissions, true) ?: [];
            if (!in_array('*', $perms) && !in_array('correspondence.own', $perms)) {
                $perms[] = 'correspondence.own';
                DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($perms)]);
            }
        }
    }

    private function downMoadianInternalLetters(): void
    {
        Schema::dropIfExists('moadian_logs');
        Schema::dropIfExists('moadian_invoice_items');
        Schema::dropIfExists('moadian_invoices');
        Schema::dropIfExists('internal_letter_recipients');
        Schema::dropIfExists('internal_letters');
    }

    /* ═══════════ 2027_08_03_000270_invoices_and_moadian_dispatch ═══════════ */
    private function upInvoicesAndMoadianDispatch(): void
    {
        /* ---------- فاکتور فروش ---------- */
        if (!Schema::hasTable('invoices')) Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 10)->default('normal');       // normal معمولی | official رسمی
            $t->string('invoice_no', 30)->unique();          // F-1405-0001 / R-1405-0001
            $t->date('date');
            $t->string('jdate', 20);                         // تاریخ شمسی
            /* خریدار (اسنپ‌شات + لینک اختیاری به دفتر مشتریان) */
            $t->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->string('buyer_name')->nullable();
            $t->unsignedTinyInteger('tob')->nullable();      // ۱ حقیقی | ۲ حقوقی
            $t->string('bid', 20)->nullable();               // کد/شناسه ملی
            $t->string('tinb', 20)->nullable();              // شماره اقتصادی
            $t->string('bpc', 15)->nullable();               // کدپستی
            $t->string('buyer_phone', 20)->nullable();
            $t->string('buyer_address', 500)->nullable();
            /* مالی */
            $t->unsignedTinyInteger('setm')->default(1);     // ۱ نقد | ۲ نسیه | ۳ نقد/نسیه
            $t->decimal('total_sum', 20, 2)->default(0);     // جمع قبل تخفیف
            $t->decimal('total_discount', 20, 2)->default(0);
            $t->decimal('total_after_discount', 20, 2)->default(0);
            $t->decimal('total_vat', 20, 2)->default(0);     // ارزش افزوده (معمولی: اختیاری)
            $t->decimal('shipping_cost', 20, 2)->default(0); // هزینه حمل/سایر
            $t->decimal('grand_total', 20, 2)->default(0);   // مبلغ نهایی
            $t->decimal('prepaid', 20, 2)->default(0);       // پیش‌پرداخت
            $t->text('terms')->nullable();                   // توضیحات/شرایط فاکتور
            $t->string('status', 15)->default('issued');     // issued صادرشده | paid تسویه‌شده | void باطل
            $t->string('public_token', 64)->unique();        // مشاهده عمومی/QR
            $t->foreignId('created_by')->nullable()->constrained('personnel')->nullOnDelete();
            $t->timestamps();
        });

        if (!Schema::hasTable('invoice_items')) Schema::create('invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $t->string('sstid', 13)->nullable();             // شناسه کالا (رسمی: الزامی)
            $t->string('title', 250);                        // شرح کالا/خدمت
            $t->string('mu', 8)->default('164');             // واحد سنجش
            $t->decimal('qty', 20, 4)->default(1);
            $t->decimal('fee', 20, 2)->default(0);           // فی
            $t->decimal('prdis', 20, 2)->default(0);         // قبل تخفیف
            $t->decimal('dis', 20, 2)->default(0);           // تخفیف
            $t->decimal('adis', 20, 2)->default(0);          // پس از تخفیف
            $t->decimal('vra', 6, 2)->default(0);            // نرخ ارزش افزوده ٪
            $t->decimal('vam', 20, 2)->default(0);           // مبلغ ارزش افزوده
            $t->decimal('total', 20, 2)->default(0);         // جمع ردیف
            $t->timestamps();
        });

        /* ---------- شناسه ارسال پایدار مودیان (پلی‌مورفیک) ---------- */
        if (!Schema::hasTable('moadian_dispatches')) Schema::create('moadian_dispatches', function (Blueprint $t) {
            $t->id();
            $t->string('source_type', 120);                  // App\Models\Invoice | App\Models\Payslip | ...
            $t->unsignedBigInteger('source_id');
            $t->uuid('dispatch_key')->unique();              // شناسه اختصاصی دائمی — هرگز تغییر نمی‌کند
            $t->foreignId('moadian_invoice_id')->nullable()->constrained('moadian_invoices')->nullOnDelete(); // آخرین سند مودیان زنجیره
            $t->string('content_hash', 64)->nullable();      // SHA-256 محتوای آخرین ارسال موفق
            /* none هنوز نرفته | sent ارسال‌شده | modified ویرایش پس از ارسال (نیازمند اصلاحیه) | cancelled ابطال‌شده */
            $t->string('status', 20)->default('none');
            $t->unsignedInteger('send_count')->default(0);   // تعداد ارسال‌های زنجیره (اصلی+اصلاحی‌ها)
            $t->timestamp('last_sent_at')->nullable();
            $t->string('note', 500)->nullable();
            $t->timestamps();
            $t->unique(['source_type', 'source_id']);        // ⛔ هر سند فقط «یک» شناسه — ضمانت دیتابیسی عدم تکرار
        });

        /* ---------- ارتباط سند مودیان با مبدا (برای رهگیری) ---------- */
        Schema::table('moadian_invoices', function (Blueprint $t) {
            if (!Schema::hasColumn('moadian_invoices', 'source_type')) {
                $t->string('source_type', 120)->nullable();
                $t->unsignedBigInteger('source_id')->nullable();
                $t->uuid('dispatch_key')->nullable();        // برای پیگیری زنجیره در سازمان
            }
        });

        /* ---------- مجوز فاکتورها برای نقش‌های دارای دسترسی کامل قبلی ---------- */
        foreach (DB::table('roles')->whereIn('key', ['hr'])->get() as $role) {
            $perms = json_decode($role->permissions, true) ?: [];
            if (!in_array('*', $perms) && !in_array('invoices.view', $perms)) {
                $perms[] = 'invoices.view';
                DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($perms)]);
            }
        }
    }

    private function downInvoicesAndMoadianDispatch(): void
    {
        Schema::table('moadian_invoices', function (Blueprint $t) {
            foreach (['source_type', 'source_id', 'dispatch_key'] as $c) {
                if (Schema::hasColumn('moadian_invoices', $c)) $t->dropColumn($c);
            }
        });
        Schema::dropIfExists('moadian_dispatches');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }

    /* ═══════════ 2027_08_04_000280_v50_food_allowance_stuffids_shipment_privacy ═══════════ */
    private function upV50FoodAllowanceStuffidsShipmentPrivacy(): void
    {
        /* ---------- ۱) کمک‌هزینه غذا در فیش ---------- */
        Schema::table('payslips', function (Blueprint $t) {
            if (!Schema::hasColumn('payslips', 'food_allowance')) {
                $t->decimal('food_allowance', 18, 0)->default(0); // مزایا: کمک‌هزینه غذای پرداختی کارخانه
            }
        });

        /* ---------- ۲) بانک شناسه کالا/خدمت ---------- */
        if (!Schema::hasTable('stuff_ids')) Schema::create('stuff_ids', function (Blueprint $t) {
            $t->id();
            $t->string('code', 13)->unique();     // شناسه ۱۳ رقمی
            $t->string('title', 300);             // شرح کالا/خدمت
            $t->string('vat_rate', 10)->nullable(); // نرخ ارزش افزوده اعلامی
            $t->string('unit', 60)->nullable();   // واحد سنجش پیشنهادی
            $t->string('source', 20)->default('manual'); // manual | import | api
            $t->timestamps();
        });

        /* ---------- ۳) گواهی تحصیلی/کنترل فرزندان ---------- */
        Schema::table('personnel_dependents', function (Blueprint $t) {
            if (!Schema::hasColumn('personnel_dependents', 'student_cert_expire_j')) {
                $t->string('student_cert_expire_j', 10)->nullable(); // اعتبار گواهی اشتغال به تحصیل (شمسی)
                $t->string('student_cert_file')->nullable();         // فایل گواهی تحصیلی
                $t->string('disability_cert_file')->nullable();      // گواهی ازکارافتادگی کمیسیون ماده ۹۱
            }
        });

        /* ---------- ۵) پذیرش سیاست‌نامه حریم خصوصی ---------- */
        Schema::table('users', function (Blueprint $t) {
            if (!Schema::hasColumn('users', 'privacy_accepted_at')) {
                $t->timestamp('privacy_accepted_at')->nullable();
                $t->string('privacy_accept_ip', 45)->nullable();
                $t->string('privacy_otp', 10)->nullable();          // کد پیامکی امضای سیاست‌نامه
                $t->timestamp('privacy_otp_expires_at')->nullable();
            }
        });

        /* ---------- ۶) گواهی اشتغال به کار ---------- */
        if (!Schema::hasTable('employment_certificates')) Schema::create('employment_certificates', function (Blueprint $t) {
            $t->id();
            $t->string('cert_no', 30)->unique();                    // شماره گواهی: گ-1405-0001
            $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $t->string('purpose', 40);                              // bank_loan | guarantee | embassy | rental | insurance | other
            $t->string('purpose_note', 300)->nullable();            // شرح تکمیلی هدف
            $t->string('addressed_to', 200);                        // خطاب به: بانک ملت شعبه ...
            $t->boolean('include_salary')->default(false);          // درج حقوق در گواهی؟
            $t->boolean('include_insurance')->default(true);        // درج سابقه بیمه؟
            $t->string('validity_months', 5)->default('1');         // مدت اعتبار (ماه)
            $t->string('status', 20)->default('pending');           // pending | approved | rejected | issued
            $t->text('reject_reason')->nullable();
            $t->foreignId('approved_by')->nullable()->constrained('personnel')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->string('jdate', 20);                                // تاریخ درخواست شمسی
            $t->string('issue_jdate', 20)->nullable();              // تاریخ صدور شمسی
            $t->string('public_token', 64)->unique();               // اصالت‌سنجی با QR
            $t->timestamps();
        });

        /* ---------- ۷) shipment_reports: فیلدهای فرم کامل فرادانه ---------- */
        Schema::table('shipment_reports', function (Blueprint $t) {
            if (!Schema::hasColumn('shipment_reports', 'load_time')) {
                $t->string('load_time', 8)->nullable();             // زمان بارگیری 16:58
                $t->string('vehicle_type', 60)->nullable();         // نوع خودرو: تریلی لبه‌دار
                $t->string('waybill_no', 40)->nullable();           // شماره بارنامه
                $t->decimal('freight_cost', 18, 0)->nullable();     // کرایه قابل پرداخت
                $t->string('weighbridge_no', 30)->nullable();       // شماره قبض باسکول
                $t->string('order_by', 120)->nullable();            // طی سفارش: آقای دکتر عرب
                $t->string('order_phone', 20)->nullable();          // تلفن سفارش‌دهنده
                $t->decimal('goods_value', 18, 0)->nullable();      // ارزش کالا (ریال)
            }
        });

        /* نکته: تنظیمات اختصاصی صورتجلسه حمل (shipment_*) در app_settings ذخیره
           می‌شوند — key-value موجود؛ نیازی به جدول جدید نیست. */
    }

    private function downV50FoodAllowanceStuffidsShipmentPrivacy(): void
    {
        Schema::dropIfExists('employment_certificates');
        Schema::dropIfExists('stuff_ids');
        Schema::table('payslips', fn (Blueprint $t) => Schema::hasColumn('payslips', 'food_allowance') ? $t->dropColumn('food_allowance') : null);
        Schema::table('users', function (Blueprint $t) {
            foreach (['privacy_accepted_at', 'privacy_accept_ip', 'privacy_otp', 'privacy_otp_expires_at'] as $c) {
                if (Schema::hasColumn('users', $c)) $t->dropColumn($c);
            }
        });
    }

    /* ═══════════ 2027_08_05_000290_v51_legal_compliance ═══════════ */
    private function upV51LegalCompliance(): void
    {
        Schema::table('payroll_settings', function (Blueprint $t) {
            if (!Schema::hasColumn('payroll_settings', 'sick_pay_policy')) {
                // none = عدم پرداخت (قانونی — غرامت با تامین اجتماعی)
                // first3 = پرداخت ۳ روز اول سرپایی توسط کارفرما (رویه مساعدتر برخی کارگاه‌ها)
                // full = پرداخت کامل توسط کارفرما (مساعدتر از قانون — ماده ۸ ق.کار)
                $t->string('sick_pay_policy', 10)->default('none');
                // legal = فقط مازاد بر ۴۴ ساعت هفته/ماه اضافه‌کار است (ماده ۵۷)
                // agreed4 = هر روزِ ۱۲ساعته = ۸ عادی + ۴ اضافه‌کار توافقی (رویه مرسوم کارگاه)
                $t->string('shift1224_ot_policy', 10)->default('legal');
                $t->boolean('daily_ot_warning')->default(true); // هشدار تبصره م۵۹
            }
        });

        Schema::table('attendance_records', function (Blueprint $t) {
            if (!Schema::hasColumn('attendance_records', 'ot_over4_flag')) {
                $t->boolean('ot_over4_flag')->default(false); // اضافه‌کار روز > ۴ ساعت (تبصره م۵۹)
            }
        });

        Schema::table('payslips', function (Blueprint $t) {
            if (!Schema::hasColumn('payslips', 'sick_paid_days')) {
                $t->decimal('sick_paid_days', 5, 2)->default(0);   // روزهای استعلاجی پرداختی کارفرما (تکمیلی)
                $t->decimal('sick_pay_amount', 18, 0)->default(0); // کمک‌هزینه استعلاجی (تکمیلی — برچسب شفاف)
                $t->unsignedTinyInteger('ot_over4_days')->default(0); // شمار روزهای اضافه‌کار > ۴ ساعت (تبصره م۵۹)
            }
        });

        Schema::table('users', function (Blueprint $t) {
            if (!Schema::hasColumn('users', 'failed_logins')) {
                $t->unsignedTinyInteger('failed_logins')->default(0);
                $t->timestamp('locked_until')->nullable();
                $t->timestamp('last_login_at')->nullable();
                $t->string('last_login_ip', 45)->nullable();
            }
        });
    }

    private function downV51LegalCompliance(): void
    {
        Schema::table('payroll_settings', function (Blueprint $t) {
            foreach (['sick_pay_policy', 'shift1224_ot_policy', 'daily_ot_warning'] as $c) {
                if (Schema::hasColumn('payroll_settings', $c)) $t->dropColumn($c);
            }
        });
        Schema::table('attendance_records', fn (Blueprint $t) => Schema::hasColumn('attendance_records', 'ot_over4_flag') ? $t->dropColumn('ot_over4_flag') : null);
        Schema::table('users', function (Blueprint $t) {
            foreach (['failed_logins', 'locked_until', 'last_login_at', 'last_login_ip'] as $c) {
                if (Schema::hasColumn('users', $c)) $t->dropColumn($c);
            }
        });
    }

    /* ═══════════ 2027_08_06_000300_v52_media_security_and_fixes ═══════════ */
    private function upV52MediaSecurityAndFixes(): void
    {
        /* ۱) دفاع لایه دوم: منع دسترسی مستقیم وب به پوشه‌های حساس */
        try {
            \App\Services\Media::writeDenyHtaccess();
        } catch (\Throwable $e) {
            \Log::warning('media htaccess failed: ' . $e->getMessage());
        }

        /* ۲) انتقال بیومتریک (امضا/اثرانگشت پرسنل) به خارج از دیسک عمومی */
        try {
            $dest = storage_path('app/biometric');
            if (!is_dir($dest)) @mkdir($dest, 0750, true);
            @file_put_contents($dest . '/.htaccess', "Require all denied\n");

            foreach (\Illuminate\Support\Facades\DB::table('personnel')
                ->where(fn ($q) => $q->whereNotNull('signature_image')->orWhereNotNull('fingerprint_image'))
                ->get(['id', 'signature_image', 'fingerprint_image']) as $p) {
                $upd = [];
                foreach (['signature_image', 'fingerprint_image'] as $col) {
                    $old = (string) $p->{$col};
                    if ($old === '' || str_starts_with($old, 'biometric/')) continue;
                    $src = storage_path('app/public/' . $old);
                    if (!is_file($src)) continue;
                    $new = 'biometric/' . basename($old);
                    if (@rename($src, storage_path('app/' . $new))) $upd[$col] = $new;
                }
                if ($upd) \Illuminate\Support\Facades\DB::table('personnel')->where('id', $p->id)->update($upd);
            }
        } catch (\Throwable $e) {
            \Log::warning('biometric move failed: ' . $e->getMessage());
        }

        /* ۳) پیوست واقعی نامه رسمی */
        Schema::table('letters', function (Blueprint $t) {
            if (!Schema::hasColumn('letters', 'attachment_path')) {
                $t->string('attachment_path')->nullable();
            }
        });
    }

    private function downV52MediaSecurityAndFixes(): void
    {
        Schema::table('letters', fn (Blueprint $t) => Schema::hasColumn('letters', 'attachment_path') ? $t->dropColumn('attachment_path') : null);
    }

    /* ═══════════ 2027_08_06_000310_v52_signed_scan_attachments ═══════════ */
    private function upV52SignedScanAttachments(): void
    {
        Schema::table('contracts', function (Blueprint $t) {
            if (!Schema::hasColumn('contracts', 'signed_scan_path')) {
                $t->string('signed_scan_path')->nullable(); // اسکن نسخه فیزیکی امضاشده
            }
        });
        Schema::table('settlements', function (Blueprint $t) {
            if (!Schema::hasColumn('settlements', 'signed_scan_path')) {
                $t->string('signed_scan_path')->nullable();
            }
        });
    }

    private function downV52SignedScanAttachments(): void
    {
        Schema::table('contracts', fn (Blueprint $t) => Schema::hasColumn('contracts', 'signed_scan_path') ? $t->dropColumn('signed_scan_path') : null);
        Schema::table('settlements', fn (Blueprint $t) => Schema::hasColumn('settlements', 'signed_scan_path') ? $t->dropColumn('signed_scan_path') : null);
    }

    /* ═══════════ 2027_08_07_000320_v55_letter_views_and_signs ═══════════ */
    private function upV55LetterViewsAndSigns(): void
    {
        if (!Schema::hasTable('letter_views')) {
            Schema::create('letter_views', function (Blueprint $t) {
                $t->id();
                $t->string('viewable_type');   // InternalLetter | Letter
                $t->unsignedBigInteger('viewable_id');
                $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
                $t->unsignedInteger('views_count')->default(1);      // چند بار دیده
                $t->timestamp('first_viewed_at')->useCurrent();                    // اولین بازدید
                $t->timestamp('last_viewed_at')->useCurrent();                     // آخرین بازدید
                $t->string('first_viewed_jdt', 20)->nullable();      // شمسی خوانا
                $t->string('last_viewed_jdt', 20)->nullable();
                $t->unique(['viewable_type', 'viewable_id', 'personnel_id'], 'letter_views_unique');
            });
        }

        if (!Schema::hasTable('internal_letter_signatures')) {
            Schema::create('internal_letter_signatures', function (Blueprint $t) {
                $t->id();
                $t->foreignId('letter_id')->constrained('internal_letters')->cascadeOnDelete();
                $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
                $t->string('sign_hash', 64);          // SHA-256(متن نامه + امضاکننده + زمان + کلید برنامه)
                $t->string('jdatetime', 20);          // تاریخ/ساعت شمسی امضا
                $t->timestamp('signed_at')->useCurrent();
                $t->unique(['letter_id', 'personnel_id']);
            });
        }
    }

    private function downV55LetterViewsAndSigns(): void
    {
        Schema::dropIfExists('internal_letter_signatures');
        Schema::dropIfExists('letter_views');
    }

    /* ═══════════ 2027_08_08_000330_v56_bank_payroll_letters ═══════════ */
    private function upV56BankPayrollLetters(): void
    {
        if (!Schema::hasTable('bank_payroll_letters')) {
            Schema::create('bank_payroll_letters', function (Blueprint $t) {
                $t->id();
                $t->string('letter_no', 30)->unique();       // ب-1405-0001
                $t->unsignedSmallInteger('year');            // سال حقوق
                $t->unsignedTinyInteger('month');            // ماه حقوق
                $t->string('jdate', 10);                     // تاریخ نامه (شمسی)
                $t->string('pay_jdate', 10)->nullable();     // تاریخ برداشت/واریز درخواستی
                $t->string('bank_name', 120);                // نام بانک
                $t->string('bank_branch', 120)->nullable();  // شعبه
                $t->string('requester_name', 150);           // نام درخواست‌دهنده (صاحب امضا)
                $t->string('account_no', 40);                // شماره حساب شرکت (برداشت)
                $t->string('pay_title', 120);                // عنوان پرداخت: «حقوق مرداد ماه ۱۴۰۵»
                $t->boolean('show_sign_hr')->default(true);       // امضای منابع انسانی
                $t->boolean('show_sign_accounting')->default(true); // امضای حسابداری
                $t->boolean('show_sign_ceo')->default(true);      // امضا و مهر مدیرعامل
                $t->string('token', 64)->unique();           // نسخه آنلاین با بارکد اختصاصی
                $t->string('status')->default('draft');      // draft | sent | paid
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->unique(['year', 'month']);               // هر ماه یک نامه (بارکد اختصاصی ماه)
            });
        }

        if (!Schema::hasTable('bank_payroll_letter_items')) {
            Schema::create('bank_payroll_letter_items', function (Blueprint $t) {
                $t->id();
                $t->foreignId('letter_id')->constrained('bank_payroll_letters')->cascadeOnDelete();
                $t->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
                $t->foreignId('payslip_id')->nullable()->constrained('payslips')->nullOnDelete();
                $t->string('full_name', 180);                // اسنپ‌شات (اگر پرسنل بعداً ویرایش شد، نامه ثابت بماند)
                $t->string('father_name', 120)->nullable();
                $t->string('national_code', 10)->nullable();
                $t->string('bank_account', 60)->nullable();  // شماره حساب/شبا پرسنل
                $t->decimal('amount', 15, 0)->default(0);    // خالص پرداختی (ریال)
                $t->boolean('paid')->default(false);         // حقوق پرداخت شد؟
                $t->timestamp('paid_at')->nullable();
                $t->string('paid_jdt', 20)->nullable();      // شمسی خوانا
                $t->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
                $t->unique(['letter_id', 'personnel_id']);
            });
        }
    }

    private function downV56BankPayrollLetters(): void
    {
        Schema::dropIfExists('bank_payroll_letter_items');
        Schema::dropIfExists('bank_payroll_letters');
    }
};
