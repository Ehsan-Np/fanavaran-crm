<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * نسخه 5.0 —
 * ۱) کمک‌هزینه غذا (پرداختی کارخانه به پرسنل) در فیش حقوقی — جزء مزایا
 * ۲) بانک شناسه کالا/خدمت ۱۳ رقمی (stuffid.tax.gov.ir) برای جستجو در فاکتور و مودیان
 * ۳) گواهی تحصیلی فرزند پسر بالای ۱۸ سال + رهگیری کنترل ۶ماهه (ماده ۸۶ ق.ت.ا)
 * ۴) بازپس‌گیری اضافه‌پرداخت حق اولاد از طریق دفتر بدهی
 * ۵) پذیرش سیاست‌نامه حریم خصوصی با امضای پیامکی (OTP) پیش از اولین ورود کاربران دارای دسترسی بالا
 * ۶) گواهی اشتغال به کار (درخواست پرسنل + صدور با شماره/QR)
 * ۷) تنظیمات اختصاصی صورتجلسه حمل (جدا از تنظیمات سراسری — با fallback)
 */
return new class extends Migration
{
    public function up(): void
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

    public function down(): void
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
};
