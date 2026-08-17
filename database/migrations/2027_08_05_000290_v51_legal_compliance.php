<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * نسخه 5.1 — بستهٔ انطباق قانونی کامل (بر اساس گزارش انطباق قانونی):
 *
 * ۱) payroll_settings:
 *    - sick_pay_policy: سیاست پرداخت ایام استعلاجی (ماده ۷۴ ق.کار + ماده ۶۲ ق.ت.ا —
 *      غرامت دستمزد با تامین اجتماعی است؛ پرداخت کارفرما اختیاری/تکمیلی)
 *    - shift1224_ot_policy: رویه اضافه‌کار شیفت ۱۲/۲۴ (تحلیل حقوقی در PayrollEngine)
 *    - daily_ot_warning: هشدار سقف ۴ ساعت اضافه‌کار روزانه (تبصره ماده ۵۹)
 * ۲) attendance_records.ot_over4_flag: پرچم روز دارای اضافه‌کار بیش از ۴ ساعت
 * ۳) users: شمارنده تلاش ناموفق + قفل موقت (ماده ۱ ق.جرایم رایانه‌ای — تدابیر امنیتی)
 * ۴) app_settings: دوره نگهداری داده GPS (gps_retention_months)
 */
return new class extends Migration
{
    public function up(): void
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

    public function down(): void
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
};
