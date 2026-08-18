<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * نسخه ۵.۶ — «نامه بانکی واریز حقوق»:
 * فرم رسمی ارائه به بانک برای برداشت از حساب شرکت و واریز حقوق پرسنل
 * + رهگیری پرداخت تکی/گروهی هر ردیف + بارکد اختصاصی هر ماه + نسخه آنلاین عمومی
 */
return new class extends Migration
{
    public function up(): void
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

    public function down(): void
    {
        Schema::dropIfExists('bank_payroll_letter_items');
        Schema::dropIfExists('bank_payroll_letters');
    }
};
