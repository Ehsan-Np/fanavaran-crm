<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * نسخه 5.2 — بند ۲-۵ گزارش انطباق (مواد ۷ و ۱۰ ق.تجارت الکترونیکی):
 * امضای OTP «مکفی» است اما «امضای مطمئن» ماده ۱۰ نیست؛ برای اسناد سرنوشت‌ساز
 * (قرارداد کار و تسویه نهایی) اسکن نسخه فیزیکی امضاشده باید پیوست پرونده شود
 * تا در دعاوی، اصالت سند غیرقابل انکار باشد.
 */
return new class extends Migration
{
    public function up(): void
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

    public function down(): void
    {
        Schema::table('contracts', fn (Blueprint $t) => Schema::hasColumn('contracts', 'signed_scan_path') ? $t->dropColumn('signed_scan_path') : null);
        Schema::table('settlements', fn (Blueprint $t) => Schema::hasColumn('settlements', 'signed_scan_path') ? $t->dropColumn('signed_scan_path') : null);
    }
};
