<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * نسخه ۵.۵ —
 *  ۱) رهگیری دقیق بازدید نامه‌ها (چه کسی، چند بار، اولین/آخرین بازدید با تاریخ و ساعت)
 *     به‌صورت پلی‌مورفیک برای نامه داخلی (کارتابل) و نامه رسمی سربرگ‌دار
 *  ۲) امضای الکترونیک نامه‌های داخلی (ثبت نام کامل + تاریخ/ساعت + اثر انگشت دیجیتال SHA-256)
 */
return new class extends Migration
{
    public function up(): void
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

    public function down(): void
    {
        Schema::dropIfExists('internal_letter_signatures');
        Schema::dropIfExists('letter_views');
    }
};
