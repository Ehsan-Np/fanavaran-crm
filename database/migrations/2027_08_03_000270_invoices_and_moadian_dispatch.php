<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * نسخه 4.9 —
 * ۱) فاکتور فروش (معمولی + رسمی) با لوگو، اقلام، تخفیف، ارزش افزوده و چاپ
 * ۲) «شناسه ارسال پایدار مودیان» (moadian_dispatches):
 *    هر سندِ قابل ارسال (فاکتور، فیش حقوقی، ...) دقیقاً یک شناسه اختصاصی
 *    UUID می‌گیرد که با ویرایش هرگز عوض نمی‌شود ← جلوگیری قطعی از ثبت تکراری.
 *    اثر انگشت محتوا (SHA-256) نگه داشته می‌شود؛ اگر سند بعد از ارسال ویرایش
 *    شود، ارسال بعدی به‌صورت خودکار «صورتحساب اصلاحی» با شماره مرجع قبلی
 *    صادر می‌کند و ابطال سند، «صورتحساب ابطالی» می‌فرستد.
 */
return new class extends Migration
{
    public function up(): void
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

    public function down(): void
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
};
