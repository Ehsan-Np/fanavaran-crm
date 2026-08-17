<?php

namespace Database\Seeders;

use App\Models\ApprovalFlow;
use App\Models\Personnel;
use App\Models\PettyCashFund;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * تنظیم گردش‌های تایید دمو — دقیقاً طبق چارت سازمانی اعلامی:
 *
 * مرخصی:   درخواست‌دهنده ← احسان نادری پناه (منابع انسانی) ← آرش ابراهیم پور (مدیر تولید) ← اطلاع نتیجه
 * مساعده:  درخواست‌دهنده ← احسان نادری پناه ← آرش ابراهیم پور ← واحد مالی (سمانه کشت کار) برای واریز
 * وام:     همان مسیر مساعده
 *
 * + تنخواه نمونه + چند نقشه: احسان = مدیر CRM + تنخواه‌دار
 */
class DemoFlowSeeder extends Seeder
{
    public function run(): void
    {
        $ehsan = Personnel::where('national_code', '3020372380')->first();   // احسان نادری پناه
        $arash = Personnel::where('national_code', '2295357098')->first();   // آرش ابراهیم پور
        $samaneh = Personnel::where('national_code', '2433171520')->first(); // سمانه کشت کار

        if (!$ehsan || !$arash || !$samaneh) {
            $this->command?->error('پرسنل دمو یافت نشدند — ابتدا RealDataSeeder را اجرا کنید.');
            return;
        }

        /* ---------- گردش مرخصی: احسان ← آرش (بدون حسابداری) ---------- */
        $leave = ApprovalFlow::updateOrCreate(
            ['request_type' => 'leave'],
            ['name' => 'گردش تایید مرخصی', 'active' => true, 'auto_refer_finance' => false]
        );
        $leave->steps()->delete();
        $leave->steps()->createMany([
            ['step_order' => 1, 'title' => 'مسئول نیروی انسانی', 'approver_id' => $ehsan->id],
            ['step_order' => 2, 'title' => 'مدیر تولید (تایید نهایی)', 'approver_id' => $arash->id],
        ]);

        /* ---------- گردش مساعده: احسان ← آرش ← ارجاع خودکار به مالی ---------- */
        foreach (['advance', 'loan'] as $type) {
            $flow = ApprovalFlow::updateOrCreate(
                ['request_type' => $type],
                ['name' => 'گردش تایید ' . ApprovalFlow::typeLabel($type), 'active' => true, 'auto_refer_finance' => true]
            );
            $flow->steps()->delete();
            $flow->steps()->createMany([
                ['step_order' => 1, 'title' => 'مسئول نیروی انسانی', 'approver_id' => $ehsan->id],
                ['step_order' => 2, 'title' => 'مدیر تولید', 'approver_id' => $arash->id],
            ]);
        }

        /* ---------- حساب‌های کاربری با نقش‌های درست ---------- */
        $roleAdmin = Role::where('key', 'admin')->first();
        $roleCeo = Role::where('key', 'ceo')->first();
        $roleFinance = Role::where('key', 'finance')->first();
        $rolePetty = Role::where('key', 'pettycash')->first();
        $roleStaff = Role::where('key', 'staff')->first();

        // آرش ابراهیم پور — مدیر (تاییدکننده نهایی)
        $uArash = User::updateOrCreate(
            ['mobile' => $arash->phone],
            ['name' => $arash->full_name, 'email' => 'arash@fanavaran-darya.local',
             'password' => 'Demo@1234', 'password_enabled' => true, 'otp_enabled' => true,
             'personnel_id' => $arash->id, 'role_id' => $roleCeo?->id,
             'mobile_verified_at' => now(), 'is_active' => true, 'approval_status' => 'approved']
        );

        // سمانه کشت کار — واحد مالی (صف واریز + تنخواه + بررسی هزینه‌ها)
        $uSamaneh = User::updateOrCreate(
            ['mobile' => $samaneh->phone],
            ['name' => $samaneh->full_name, 'email' => 'samaneh@fanavaran-darya.local',
             'password' => 'Demo@1234', 'password_enabled' => true, 'otp_enabled' => true,
             'personnel_id' => $samaneh->id, 'role_id' => $roleFinance?->id,
             'mobile_verified_at' => now(), 'is_active' => true, 'approval_status' => 'approved']
        );

        // احسان — چند نقشه: مدیر CRM (اصلی) + تنخواه‌دار (اضافی)
        $uEhsan = User::where('mobile', $ehsan->phone)->first();
        if ($uEhsan && $rolePetty) {
            $uEhsan->update(['role_id' => $roleAdmin?->id]);
            $uEhsan->roles()->syncWithoutDetaching([$rolePetty->id]);
        }

        // یک کارگر ساده برای تست درخواست (یوسف دمی زاده)
        $yousef = Personnel::where('national_code', '3031515900')->first();
        if ($yousef) {
            User::updateOrCreate(
                ['mobile' => $yousef->phone],
                ['name' => $yousef->full_name, 'email' => 'yousef@fanavaran-darya.local',
                 'password' => 'Demo@1234', 'password_enabled' => true, 'otp_enabled' => true,
                 'personnel_id' => $yousef->id, 'role_id' => $roleStaff?->id,
                 'mobile_verified_at' => now(), 'is_active' => true, 'approval_status' => 'approved']
            );
        }

        /* ---------- تنخواه نمونه: احسان تنخواه‌دار کارخانه ---------- */
        PettyCashFund::firstOrCreate(
            ['name' => 'تنخواه کارخانه بندرجاسک'],
            ['holder_id' => $ehsan->id, 'ceiling' => 200000000,
             'notes' => 'تنخواه‌دار: مسئول نیروی انسانی (نقش دوم) — هزینه‌های جاری کارخانه']
        );
    }
}
