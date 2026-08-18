<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ═══════════════════════════════════════════════════════════════════
 *  مایگریشن یکپارچه نهایی — کل ساختار دیتابیس CRM فن آوران دریا
 * ═══════════════════════════════════════════════════════════════════
 *
 *  این فایل ترکیب ۲۸ مایگریشن مرحله‌ای پروژه است تا نصب تازه فقط با
 *  «یک» مایگریشن انجام شود و نگهداری ساختار ساده باشد.
 *
 *  سازگاری با نصب‌های موجود (بروزرسانی):
 *  اگر جدیدترین ستون ساختار (payroll_settings.wage_basis — آخرین مایگریشن
 *  قبل از ترکیب) موجود باشد یعنی دیتابیس کامل است → کل فایل بدون تغییر
 *  رد می‌شود و داده‌های کاربری دست‌نخورده می‌مانند.
 */
return new class extends Migration
{
    public function up(): void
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

    public function down(): void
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
};
