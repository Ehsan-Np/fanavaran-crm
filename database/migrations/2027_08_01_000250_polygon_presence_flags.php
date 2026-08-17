<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ۱) work_sites.polygon: محدوده چندضلعی کارخانه (آرایه نقاط lat/lng — رسم روی نقشه)
 * ۲) personnel.last_seen_at: وضعیت آنلاین اعضا در چت
 * ۳) gps_checkins: ضدتقلب (شناسه دستگاه + پرچم موارد مشکوک)
 */
return new class extends Migration
{
    public function up(): void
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

    public function down(): void
    {
        Schema::table('work_sites', fn (Blueprint $t) => Schema::hasColumn('work_sites', 'polygon') ? $t->dropColumn('polygon') : null);
        Schema::table('personnel', fn (Blueprint $t) => Schema::hasColumn('personnel', 'last_seen_at') ? $t->dropColumn('last_seen_at') : null);
        Schema::table('gps_checkins', function (Blueprint $t) {
            foreach (['device_id', 'flag_reason'] as $c) if (Schema::hasColumn('gps_checkins', $c)) $t->dropColumn($c);
        });
    }
};
