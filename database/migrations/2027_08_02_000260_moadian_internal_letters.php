<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * نسخه 4.8 —
 * ۱) نامه‌نگاری سازمانی داخلی (کارتابل): هر پرسنل می‌تواند به‌صورت سیستمی به
 *    مدیر/واحد/همکار نامه بزند، پاسخ بگیرد و نامه ارجاع شود.
 * ۲) سامانه مودیان (پایانه‌های فروشگاهی): صدور صورتحساب الکترونیکی، امضای
 *    دیجیتال JWS، رمزنگاری JWE، ارسال به سازمان امور مالیاتی، استعلام وضعیت،
 *    و صورتحساب‌های ارجاعی (اصلاحی/برگشت از فروش/ابطالی).
 */
return new class extends Migration
{
    public function up(): void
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

    public function down(): void
    {
        Schema::dropIfExists('moadian_logs');
        Schema::dropIfExists('moadian_invoice_items');
        Schema::dropIfExists('moadian_invoices');
        Schema::dropIfExists('internal_letter_recipients');
        Schema::dropIfExists('internal_letters');
    }
};
