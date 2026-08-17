<?php

namespace App\Services;

use App\Models\Fisherman;
use App\Models\FishermanPayment;
use App\Models\IncomingSms;
use App\Models\SmsMonitorSource;

/**
 * موتور پردازش پیامک‌های بانکی — ثبت خودکار واریزی صیادان
 *
 * ورودی‌ها (۳ مسیر):
 *  1. وب‌هوک خودکار: اپ کمکی روی گوشیِ مدیرعامل/ذیحساب (مثل SMS Forwarder یا Tasker)
 *     پیامک‌های بانکی را به آدرس /api/sms-webhook/{token} ارسال می‌کند — هر خط توکن اختصاصی دارد.
 *  2. چسباندن دستی: متن پیامک بانک در پنل paste می‌شود.
 *  3. ثبت کاملاً دستی واریزی.
 *
 * پارسر الگوهای پیامک بانک‌های اصلی ایران را پشتیبانی می‌کند:
 * ملی، ملت، صادرات، تجارت، سپه، رفاه، کشاورزی، پاسارگاد، سامان، پارسیان و الگوی عمومی.
 *
 * تطبیق صیاد: شماره حساب/کارت مقصد با شماره حساب ثبت‌شده صیادان مقایسه می‌شود؛
 * اگر auto_register فعال باشد، واریزی مستقیم ثبت می‌شود، وگرنه در صف «در انتظار بررسی» می‌ماند.
 */
class BankSmsParser
{
    /** پردازش یک پیامک دریافتی و در صورت امکان ثبت خودکار واریزی */
    public static function process(IncomingSms $sms): IncomingSms
    {
        $log = [];
        $body = self::normalize($sms->body);

        // 1) استخراج مبلغ
        $amount = self::extractAmount($body, $log);
        // 2) استخراج بانک، حساب، پیگیری، تاریخ و ساعت
        $bank = self::extractBank($body, $sms->sender);
        $account = self::extractAccount($body, $log);
        $reference = self::extractReference($body);
        [$jdate, $time] = self::extractDateTime($body);

        // فقط پیامک‌های «برداشت/انتقال» ملاک واریز به صیاد هستند (پول از حساب شرکت خارج می‌شود)
        $isWithdraw = self::isWithdrawal($body);
        if (!$isWithdraw && !self::isDeposit($body)) {
            $sms->update(['status' => 'ignored', 'parse_log' => 'پیامک بانکی تشخیص داده نشد (فاقد کلیدواژه برداشت/واریز)']);
            return $sms;
        }

        $sms->fill([
            'parsed_amount' => $amount,
            'parsed_bank' => $bank,
            'parsed_account' => $account,
            'parsed_reference' => $reference,
            'parsed_jdate' => $jdate,
            'parsed_time' => $time,
            'status' => $amount ? 'parsed' : 'failed',
            'parse_log' => implode(' | ', $log) ?: 'OK',
        ]);

        if (!$amount) { $sms->save(); return $sms; }

        // 3) تطبیق صیاد (اگر روی این خط فعال است)
        $source = $sms->source;
        if ($source && $source->auto_match) {
            $fisherman = self::matchFisherman($body, $account);
            if ($fisherman) {
                $sms->matched_fisherman_id = $fisherman->id;
                $sms->status = 'matched';

                // 4) ثبت خودکار (اگر روی این خط فعال است)
                if ($source->auto_register) {
                    self::register($sms, $fisherman);
                    $sms->status = 'registered';
                }
            }
        }
        $sms->save();
        return $sms;
    }

    /** ثبت واریزی از پیامک (خودکار یا پس از تایید دستی اپراتور) — با تشخیص تکراری */
    public static function register(IncomingSms $sms, Fisherman $fisherman): FishermanPayment
    {
        $jdate = $sms->parsed_jdate ?: \Morilog\Jalali\Jalalian::fromDateTime($sms->received_at)->format('Y/m/d');
        $date = self::jToGregorian($jdate) ?? $sms->received_at->toDateString();

        // تشخیص واریزی تکراری (شماره پیگیری یا ترکیب صیاد+مبلغ+تاریخ)
        $dup = FishermanReconcileService::findDuplicate(
            $fisherman->id, (float)$sms->parsed_amount, $sms->parsed_reference, $jdate
        );

        $payment = FishermanPayment::create([
            'fisherman_id' => $fisherman->id,
            'amount' => $sms->parsed_amount,
            'date' => $date, 'jdate' => $jdate,
            'time' => $sms->parsed_time,
            'bank_name' => $sms->parsed_bank,
            'account_no' => $sms->parsed_account,
            'reference_no' => $sms->parsed_reference,
            'source' => 'sms_auto',
            'incoming_sms_id' => $sms->id,
            'is_duplicate' => $dup !== null,
            'duplicate_of' => $dup?->id,
        ]);
        $sms->update(['status' => 'registered', 'matched_fisherman_id' => $fisherman->id]);
        return $payment;
    }

    /* ================= استخراج‌گرها ================= */

    public static function normalize(string $s): string
    {
        $s = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹','٠','١','٢','٣','٤','٥','٦','٧','٨','٩'],
                         ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'], $s);
        return str_replace(['،', '٬'], ',', $s);
    }

    private static function extractAmount(string $body, array &$log): ?float
    {
        // الگوها: «مبلغ: 12,500,000 ریال» / «برداشت 12500000» / «12,500,000-» / «انتقال 1,200,000 تومان»
        $patterns = [
            '/(?:مبلغ|برداشت|واریز|انتقال|خرید)\s*:?\s*([\d,]+)\s*(ریال|تومان)?/u',
            '/([\d,]{4,})\s*(ریال|تومان)/u',
            '/([\d,]{5,})\s*[-−]/u',
        ];
        foreach ($patterns as $p) {
            if (preg_match($p, $body, $m)) {
                $amount = (float)str_replace(',', '', $m[1]);
                if (($m[2] ?? '') === 'تومان') $amount *= 10; // تبدیل به ریال
                if ($amount >= 1000) { $log[] = 'مبلغ از الگو استخراج شد'; return $amount; }
            }
        }
        $log[] = 'مبلغ یافت نشد';
        return null;
    }

    private static function extractBank(string $body, ?string $sender): ?string
    {
        $banks = ['ملی' => 'بانک ملی', 'ملت' => 'بانک ملت', 'صادرات' => 'بانک صادرات', 'تجارت' => 'بانک تجارت',
                  'سپه' => 'بانک سپه', 'رفاه' => 'بانک رفاه', 'کشاورزی' => 'بانک کشاورزی', 'پاسارگاد' => 'بانک پاسارگاد',
                  'سامان' => 'بانک سامان', 'پارسیان' => 'بانک پارسیان', 'مسکن' => 'بانک مسکن', 'پست بانک' => 'پست بانک'];
        foreach ($banks as $kw => $name) {
            if (mb_strpos($body, $kw) !== false || ($sender && mb_strpos($sender, $kw) !== false)) return $name;
        }
        return null;
    }

    private static function extractAccount(string $body, array &$log): ?string
    {
        // حساب: «حساب 0102334455» / «کارت 6037-99...» / «به حساب/کارت ...»
        if (preg_match('/(?:حساب|سپرده)\s*:?\s*([\d*]{6,20})/u', $body, $m)) return $m[1];
        if (preg_match('/(?:کارت)\s*:?\s*([\d*\-]{8,20})/u', $body, $m)) return str_replace('-', '', $m[1]);
        $log[] = 'شماره حساب یافت نشد';
        return null;
    }

    private static function extractReference(string $body): ?string
    {
        if (preg_match('/(?:پیگیری|مرجع|سند|ارجاع)\s*:?\s*(\d{4,20})/u', $body, $m)) return $m[1];
        return null;
    }

    private static function extractDateTime(string $body): array
    {
        $jdate = null; $time = null;
        if (preg_match('#(\d{2,4})/(\d{1,2})/(\d{1,2})#', $body, $m)) {
            $y = (int)$m[1]; if ($y < 100) $y += 1400;
            $jdate = sprintf('%04d/%02d/%02d', $y, (int)$m[2], (int)$m[3]);
        }
        if (preg_match('/(\d{1,2}):(\d{2})(?::(\d{2}))?/', $body, $m)) {
            $time = sprintf('%02d:%02d', (int)$m[1], (int)$m[2]);
        }
        return [$jdate, $time];
    }

    private static function isWithdrawal(string $body): bool
    {
        foreach (['برداشت', 'انتقال', 'خرید', 'کسر', 'پرداخت', '-'] as $kw) {
            if (mb_strpos($body, $kw) !== false) return true;
        }
        return false;
    }

    private static function isDeposit(string $body): bool
    {
        foreach (['واریز', 'افزایش', '+'] as $kw) {
            if (mb_strpos($body, $kw) !== false) return true;
        }
        return false;
    }

    /** تطبیق صیاد: اول با شماره حساب/کارت، بعد با نام داخل متن پیامک */
    public static function matchFisherman(string $body, ?string $account): ?Fisherman
    {
        if ($account) {
            $clean = str_replace('*', '', $account);
            if (strlen($clean) >= 6) {
                $f = Fisherman::where('bank_account', 'like', '%' . substr($clean, -6) . '%')->first();
                if ($f) return $f;
                $f = Fisherman::whereNotNull('bank_account')->get()
                    ->first(fn($x) => $x->bank_account && str_contains($account, substr($x->bank_account, -4)));
                if ($f) return $f;
            }
        }
        // تطبیق نام (برخی بانک‌ها نام گیرنده را در پیامک انتقال می‌آورند)
        foreach (Fisherman::where('active', 1)->get() as $f) {
            if (mb_strlen($f->name) >= 5 && mb_strpos($body, $f->name) !== false) return $f;
        }
        return null;
    }

    private static function jToGregorian(string $jdate): ?string
    {
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $jdate, $m)) return null;
        try { return (new \Morilog\Jalali\Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon()->toDateString(); }
        catch (\Throwable) { return null; }
    }
}
