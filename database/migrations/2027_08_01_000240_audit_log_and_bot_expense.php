<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ۱) audit_logs: تاریخچه تغییرات رکوردها (چه کسی، چه چیزی، قبل/بعد)
 * ۲) petty_cash_expenses: فیلدهای ثبت از ربات (کانال + chat_id + وضعیت گفتگو)
 * ۳) bot_sessions: وضعیت گفتگوی مرحله‌ای ربات تنخواه (state machine)
 */
return new class extends Migration
{
    public function up(): void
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

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('bot_sessions');
        Schema::table('petty_cash_expenses', function (Blueprint $t) {
            if (Schema::hasColumn('petty_cash_expenses', 'via')) $t->dropColumn('via');
        });
    }
};
