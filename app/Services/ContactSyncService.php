<?php

namespace App\Services;

use App\Models\BankTransaction;
use App\Models\PettyCashContact;
use App\Models\PettyCashContactNumber;
use App\Models\PettyCashFund;

/**
 * 👥 (v5.41) همگام‌سازی خودکار دفترچه مخاطبین تنخواه
 *
 * سه کار اصلی:
 *  ۱) collect: استخراج همه شماره‌های کارت/شبا/حساب طرف مقابل از تراکنش‌های
 *     صورتحساب‌های تنخواه → ثبت در دفترچه (بی‌نام‌ها در «انتظار استعلام»)
 *  ۲) autoCreateContacts: هر شماره‌ای که «نام صاحب» دارد (از استعلام زحل، دفترچه
 *     یا ثبت دستی) ولی هنوز مخاطب ندارد → ساخت/اتصال خودکار مخاطب هم‌نام
 *     + اتصال همه تراکنش‌های همان شماره به مخاطب
 *  ۳) mergeByName: همه شماره‌های هم‌نام (پس از استعلام) زیر «یک مخاطب اصلی»
 *     جمع می‌شوند تا تمام مراودات مالی یک شخص یک‌جا باشد و فقط حساب‌ها تفکیک باشند.
 */
class ContactSyncService
{
    /** نرمال‌سازی نام برای تطبیق (حذف فاصله‌های تکراری/نیم‌فاصله/ی-ک عربی) */
    public static function normName(?string $name): string
    {
        $n = trim((string) $name);
        $n = str_replace(["\u{200C}", 'ي', 'ك'], [' ', 'ی', 'ک'], $n);
        return preg_replace('/\s+/u', ' ', $n);
    }

    /** جهت مخاطب از تراکنش‌ها: واریز به من = payer | دریافت از من = receiver | هر دو = both */
    private static function kindFromTxns(int $fundId, string $number): string
    {
        $q = BankTransaction::whereHas('statement', fn ($s) => $s->where('fund_id', $fundId))
            ->where('counterparty_no', $number);
        $hasIn = (clone $q)->where('deposit', '>', 0)->exists();
        $hasOut = (clone $q)->where('withdrawal', '>', 0)->exists();
        if ($hasIn && $hasOut) return 'both';
        if ($hasIn) return 'payer';
        return 'receiver';
    }

    /**
     * گام ۱ — جمع‌آوری شماره‌های طرف مقابل از همه تراکنش‌های تنخواه به دفترچه.
     * @return int تعداد شماره جدید
     */
    public static function collect(PettyCashFund $fund): int
    {
        $found = 0;
        BankTransaction::whereHas('statement', fn ($q) => $q->where('fund_id', $fund->id))
            ->whereNotNull('counterparty_no')->distinct()->pluck('counterparty_no')
            ->each(function ($num) use ($fund, &$found) {
                $type = ZohalService::detectType($num);
                if (!$type) return;
                $exists = PettyCashContactNumber::where('fund_id', $fund->id)
                    ->where('number_type', $type)->where('number', $num)->exists();
                if (!$exists) {
                    PettyCashContactNumber::create([
                        'fund_id' => $fund->id, 'number_type' => $type, 'number' => $num,
                        'bank_name' => $type === 'card' ? ZohalService::bankFromCard($num)
                            : ($type === 'iban' ? ZohalService::bankFromIban($num) : null),
                    ]);
                    $found++;
                }
            });
        return $found;
    }

    /**
     * گام ۲ — ساخت/اتصال خودکار مخاطب برای هر شماره دارای نام ولی بدون مخاطب
     * + اتصال تراکنش‌های همان شماره به مخاطب.
     * @return array{created:int, linked:int, txns:int}
     */
    public static function autoCreateContacts(PettyCashFund $fund): array
    {
        $created = 0; $linked = 0; $txnsLinked = 0;

        $numbers = PettyCashContactNumber::where('fund_id', $fund->id)
            ->whereNull('contact_id')->whereNotNull('owner_name')->get();

        foreach ($numbers as $n) {
            $name = self::normName($n->owner_name);
            if ($name === '') continue;

            // مخاطب هم‌نام موجود؟ (تجمیع همه حساب‌های یک شخص زیر یک مخاطب)
            $contact = PettyCashContact::where('fund_id', $fund->id)->get()
                ->first(fn ($c) => self::normName($c->name) === $name);

            if (!$contact) {
                $contact = PettyCashContact::create([
                    'fund_id' => $fund->id,
                    'kind' => self::kindFromTxns($fund->id, $n->number),
                    'name' => $name,
                    'notes' => 'ساخت خودکار از ' . ($n->inquiry_status === 'ok' ? 'استعلام زحل' : 'شماره دارای نام') . ' (v5.41)',
                ]);
                $created++;
            } else {
                // جهت مخاطب موجود در صورت نیاز به both ارتقا می‌یابد
                $newKind = self::kindFromTxns($fund->id, $n->number);
                if ($contact->kind !== 'both' && $newKind !== $contact->kind) {
                    $contact->update(['kind' => 'both']);
                }
                $linked++;
            }

            $n->update(['contact_id' => $contact->id]);

            // اتصال تراکنش‌های همین شماره به مخاطب + نام روی تراکنش
            $txnsLinked += BankTransaction::whereHas('statement', fn ($q) => $q->where('fund_id', $fund->id))
                ->where('counterparty_no', $n->number)
                ->whereNull('contact_id')
                ->update(['contact_id' => $contact->id, 'counterparty_name' => $contact->name]);
        }

        return ['created' => $created, 'linked' => $linked, 'txns' => $txnsLinked];
    }

    /**
     * گام ۳ — ادغام مخاطبین هم‌نام (پس از استعلام‌ها ممکن است چند مخاطب با یک نام ساخته شده باشد):
     * قدیمی‌ترین مخاطب = «حساب اصلی»؛ شماره‌ها و تراکنش‌های بقیه به او منتقل و رکوردهای تکراری حذف می‌شوند.
     * @return int تعداد مخاطب ادغام‌شده (حذف‌شده)
     */
    public static function mergeByName(PettyCashFund $fund): int
    {
        $merged = 0;
        $groups = PettyCashContact::where('fund_id', $fund->id)->orderBy('id')->get()
            ->groupBy(fn ($c) => self::normName($c->name))
            ->filter(fn ($g) => $g->count() > 1);

        foreach ($groups as $group) {
            $primary = $group->first(); // قدیمی‌ترین = اصلی
            foreach ($group->slice(1) as $dupe) {
                PettyCashContactNumber::where('contact_id', $dupe->id)->update(['contact_id' => $primary->id]);
                BankTransaction::where('contact_id', $dupe->id)->update(['contact_id' => $primary->id]);
                // جهت اصلی در صورت تفاوت به both ارتقا می‌یابد
                if ($primary->kind !== 'both' && $dupe->kind !== $primary->kind) {
                    $primary->update(['kind' => 'both']);
                }
                // نسبت/موبایل/یادداشت خالی اصلی از تکراری تکمیل می‌شود
                $primary->update([
                    'relation' => $primary->relation ?: $dupe->relation,
                    'mobile' => $primary->mobile ?: $dupe->mobile,
                ]);
                $dupe->delete();
                $merged++;
            }
        }
        return $merged;
    }

    /** اجرای کامل هر سه گام — خروجی برای پیام کاربر */
    public static function fullSync(PettyCashFund $fund): array
    {
        $collected = self::collect($fund);
        $auto = self::autoCreateContacts($fund);
        $merged = self::mergeByName($fund);
        return ['collected' => $collected, 'created' => $auto['created'], 'linked' => $auto['linked'],
                'txns' => $auto['txns'], 'merged' => $merged];
    }
}
