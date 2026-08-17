<?php
namespace App\Services\Moadian;

use App\Models\Invoice;
use App\Models\MoadianDispatch;
use App\Models\MoadianInvoice;
use App\Models\MoadianInvoiceItem;
use App\Models\Payslip;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Morilog\Jalali\Jalalian;

/**
 * ═══════════════════════════════════════════════════════════════
 *  توزیع‌کننده ارسال به سامانه مودیان (تکی + گروهی) — ضد تکرار
 * ═══════════════════════════════════════════════════════════════
 *
 *  قواعد طلایی (خواسته کارفرما):
 *  ۱) هر سند (فاکتور رسمی / فیش حقوقی / ...) یک «شناسه اختصاصی دائمی»
 *     (dispatch_key) دارد که با ویرایش هرگز عوض نمی‌شود.
 *     کلید یکتای دیتابیس (source_type, source_id) ثبتِ دوباره را ناممکن می‌کند.
 *  ۲) هر سند فقط «یک‌بار» به‌عنوان صورتحساب اصلی در سازمان ثبت می‌شود.
 *     ارسال مجدد بدون تغییر محتوا ⇦ رد می‌شود («بدون تغییر — نیازی به ارسال نیست»).
 *  ۳) اگر سند «پس از ارسال» ویرایش شود (تشخیص با اثر انگشت SHA-256 محتوا)،
 *     ارسال بعدی به‌طور خودکار «صورتحساب اصلاحی» (ins=2) با شماره مالیاتی
 *     مرجع (irtaxid) صادر می‌کند — نه سند اصلی تکراری.
 *  ۴) ابطال سند ⇦ «صورتحساب ابطالی» (ins=3) مطابق آخرین سند زنجیره.
 *  ۵) اگر آخرین ارسال «خطا» خورده و محتوا عوض نشده ⇦ همان سند قبلی با
 *     retry دوباره می‌رود (سریال جدید نمی‌سوزد، سند تکراری ساخته نمی‌شود).
 */
class MoadianDispatcher
{
    /* ═══════════ اثر انگشت محتوا (تشخیص ویرایش) ═══════════ */

    /** هش SHA-256 از فیلدهای موثر مالیاتی سند — تغییر هش = سند ویرایش شده */
    public static function contentHash(Model $source): string
    {
        if ($source instanceof Invoice) {
            $data = [
                'buyer' => [$source->buyer_name, $source->tob, $source->bid, $source->tinb, $source->bpc],
                'setm'  => (int) $source->setm,
                'date'  => (string) $source->jdate,
                'ship'  => (float) $source->shipping_cost,
                'items' => $source->items()->orderBy('id')->get()
                    ->map(fn ($i) => [$i->sstid, $i->title, $i->mu, (float) $i->qty, (float) $i->fee, (float) $i->dis, (float) $i->vra])
                    ->all(),
            ];
        } elseif ($source instanceof Payslip) {
            $data = [
                'p' => $source->personnel_id, 'y' => $source->year, 'm' => $source->month,
                'earn' => (float) $source->total_earnings,
                'ded'  => (float) $source->total_deductions,
                'net'  => (float) $source->net_pay,
                'rows' => [
                    (float) $source->monthly_wage, (float) $source->overtime_amount, (float) $source->night_amount,
                    (float) $source->shift_amount, (float) $source->housing_allowance, (float) $source->grocery_allowance,
                    (float) $source->child_allowance, (float) $source->production_bonus, (float) $source->reward,
                    (float) $source->attraction_allowance, (float) $source->friday_amount, (float) $source->holiday_amount,
                    (float) $source->unused_leave_amount, (float) $source->eydi_amount, (float) $source->severance_amount,
                ],
            ];
        } else {
            $data = $source->getAttributes();
            unset($data['created_at'], $data['updated_at']);
        }

        return hash('sha256', json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    /** بروزرسانی وضعیت شناسه پس از ویرایش سند (فراخوانی از کنترلرها) */
    public static function refreshStatus(Model $source): void
    {
        $d = MoadianDispatch::where('source_type', get_class($source))->where('source_id', $source->getKey())->first();
        if (!$d || $d->status === 'none' || $d->status === 'cancelled') return;
        $current = self::contentHash($source);
        if ($d->content_hash && $current !== $d->content_hash && $d->status === 'sent') {
            $d->update(['status' => 'modified', 'note' => 'سند پس از ارسال ویرایش شده — ارسال بعدی، اصلاحیه صادر می‌کند.']);
        } elseif ($d->status === 'modified' && $current === $d->content_hash) {
            $d->update(['status' => 'sent', 'note' => 'محتوا به حالت ارسال‌شده برگشت.']);
        }
    }

    /* ═══════════ اعتبارسنجی پیش از ارسال (کنترل کامل اطلاعات) ═══════════ */

    /** @return array<string> فهرست ایرادها؛ خالی = آماده ارسال */
    public static function validate(Model $source): array
    {
        $errors = [];

        if ($source instanceof Invoice) {
            if ($source->kind !== 'official') $errors[] = 'فقط فاکتور «رسمی» قابل ارسال به سامانه مودیان است.';
            if ($source->status === 'void')   $errors[] = 'فاکتور باطل‌شده قابل ارسال نیست (برای ابطال در سازمان از دکمه ابطال استفاده کنید).';
            if (!$source->items()->count())   $errors[] = 'فاکتور بدون ردیف کالا/خدمت است.';
            foreach ($source->items as $i => $it) {
                if (!preg_match('/^\d{13}$/', (string) $it->sstid)) {
                    $errors[] = 'ردیف ' . ($i + 1) . ' («' . $it->title . '»): شناسه کالا/خدمت ۱۳ رقمی الزامی است.';
                }
            }
            if ($source->buyer_name && !$source->bid && !$source->tinb) {
                $errors[] = 'برای خریدار مشخص، کد/شناسه ملی یا شماره اقتصادی الزامی است (یا خریدار را خالی بگذارید تا نوع ۲ ارسال شود).';
            }
        } elseif ($source instanceof Payslip) {
            if ((float) $source->net_pay <= 0) $errors[] = 'فیش با خالص پرداختی صفر قابل ارسال نیست.';
            if (!$source->personnel)           $errors[] = 'پرسنل فیش یافت نشد.';
            elseif (!$source->personnel->national_code) $errors[] = 'کد ملی پرسنل ثبت نشده است (الزامی برای خریدار حقیقی).';
        }

        return $errors;
    }

    /* ═══════════ ارسال تکی (هسته) ═══════════ */

    /**
     * ارسال یک سند به سامانه مودیان با تمام قواعد ضدتکرار.
     * @return array{ok:bool, action?:string, message:string}
     */
    public static function send(Model $source): array
    {
        $errors = self::validate($source);
        if ($errors) return ['ok' => false, 'message' => implode(' | ', $errors)];

        $dispatch = MoadianDispatch::for($source);
        $hash = self::contentHash($source);

        /* ── حالت ۱: ابطال‌شده — ارسال ممنوع ── */
        if ($dispatch->status === 'cancelled') {
            return ['ok' => false, 'message' => 'این سند در سازمان ابطال شده و قابل ارسال مجدد نیست (سند جدید صادر کنید).'];
        }

        /* ── حالت ۲: قبلاً ارسال‌شده و بدون تغییر — جلوگیری از تکرار ── */
        $lastDoc = $dispatch->moadian;
        if ($dispatch->status === 'sent' && $dispatch->content_hash === $hash
            && $lastDoc && in_array($lastDoc->status, ['sent', 'confirmed'])) {
            return ['ok' => false, 'message' => "بدون تغییر از آخرین ارسال — برای جلوگیری از ثبت تکراری، ارسال مجدد انجام نشد. (شماره مالیاتی: {$lastDoc->taxid})"];
        }

        /* ── حالت ۳: آخرین ارسال خطا خورده و محتوا همان است — retry همان سند ── */
        if ($lastDoc && $lastDoc->status === 'failed' && $dispatch->content_hash === $hash) {
            $res = MoadianService::sendInvoice($lastDoc, true);
            if ($res['ok']) {
                $dispatch->update(['status' => 'sent', 'last_sent_at' => now(), 'note' => 'ارسال مجدد (retry) سند خطادار موفق شد.']);
            }
            return ['ok' => $res['ok'], 'action' => 'retry',
                    'message' => $res['ok'] ? 'ارسال مجدد سند خطادار موفق شد.' : ('ارسال مجدد ناموفق: ' . ($res['error'] ?? ''))];
        }

        /* ── حالت ۴: اولین ارسال ⇦ سند اصلی | ویرایش پس از ارسال ⇦ اصلاحیه ── */
        $isCorrective = $dispatch->send_count > 0 && $lastDoc && $lastDoc->taxid
            && in_array($lastDoc->status, ['sent', 'confirmed']);

        $doc = self::buildMoadianInvoice($source, $dispatch, $isCorrective ? $lastDoc : null);
        $res = MoadianService::sendInvoice($doc);

        if (!$res['ok']) {
            // سند ساخته شد ولی ارسال خطا خورد — دفعه بعد retry همین سند (حالت ۳)
            $dispatch->update([
                'moadian_invoice_id' => $doc->id,
                'content_hash' => $hash,
                'note' => 'ارسال ناموفق — با دکمه ارسال، همین سند دوباره تلاش می‌شود.',
            ]);
            return ['ok' => false, 'message' => 'ارسال ناموفق: ' . ($res['error'] ?? '')];
        }

        $dispatch->update([
            'moadian_invoice_id' => $doc->id,
            'content_hash' => $hash,
            'status' => 'sent',
            'send_count' => $dispatch->send_count + 1,
            'last_sent_at' => now(),
            'note' => $isCorrective ? "اصلاحیه با مرجع {$lastDoc->taxid} ارسال شد." : 'سند اصلی ارسال شد.',
        ]);
        AuditLogger::created($doc);

        $action = $isCorrective ? 'corrective' : 'original';
        $label = $isCorrective ? 'صورتحساب اصلاحی' : 'صورتحساب اصلی';
        return ['ok' => true, 'action' => $action,
                'message' => "{$label} با موفقیت ارسال شد — شماره مالیاتی: " . $doc->fresh()->taxid];
    }

    /* ═══════════ ابطال در سازمان ═══════════ */

    public static function cancel(Model $source): array
    {
        $dispatch = MoadianDispatch::where('source_type', get_class($source))->where('source_id', $source->getKey())->first();
        $lastDoc = $dispatch?->moadian;

        if (!$dispatch || !$lastDoc || !$lastDoc->taxid || !in_array($lastDoc->status, ['sent', 'confirmed'])) {
            return ['ok' => false, 'message' => 'این سند هنوز در سازمان ثبت نشده که ابطال شود.'];
        }
        if ($dispatch->status === 'cancelled') {
            return ['ok' => false, 'message' => 'این سند قبلاً ابطال شده است.'];
        }

        // ابطالی: عیناً مطابق آخرین سند زنجیره + شماره مرجع
        $void = $lastDoc->replicate(['taxid', 'inno', 'uid', 'reference_number', 'moadian_status', 'moadian_message', 'sent_at', 'simulated']);
        $void->ins = 3;
        $void->irtaxid = $lastDoc->taxid;
        $void->reference_invoice_id = $lastDoc->id;
        $void->status = 'draft';
        $void->indatim = now();
        $void->jdate = Jalalian::now()->format('Y/m/d');
        $void->save();
        foreach ($lastDoc->items as $it) {
            $row = $it->replicate();
            $row->invoice_id = $void->id;
            $row->save();
        }
        $void->recalcTotals();

        $res = MoadianService::sendInvoice($void);
        if (!$res['ok']) return ['ok' => false, 'message' => 'ارسال ابطالی ناموفق: ' . ($res['error'] ?? '')];

        $dispatch->update([
            'moadian_invoice_id' => $void->id,
            'status' => 'cancelled',
            'send_count' => $dispatch->send_count + 1,
            'last_sent_at' => now(),
            'note' => "ابطالی با مرجع {$lastDoc->taxid} ثبت شد.",
        ]);
        return ['ok' => true, 'message' => 'صورتحساب ابطالی در سازمان ثبت شد — شماره: ' . $void->fresh()->taxid];
    }

    /* ═══════════ ارسال گروهی ═══════════ */

    /**
     * @param iterable<Model> $sources
     * @return array{sent:int, corrective:int, skipped:int, failed:int, details:array}
     */
    public static function sendBulk(iterable $sources): array
    {
        $out = ['sent' => 0, 'corrective' => 0, 'skipped' => 0, 'failed' => 0, 'details' => []];
        foreach ($sources as $source) {
            $label = self::sourceLabel($source);
            $res = self::send($source);
            if ($res['ok']) {
                ($res['action'] ?? '') === 'corrective' ? $out['corrective']++ : $out['sent']++;
            } elseif (str_contains($res['message'], 'بدون تغییر')) {
                $out['skipped']++;
            } else {
                $out['failed']++;
            }
            $out['details'][] = ['label' => $label, 'ok' => $res['ok'], 'message' => $res['message']];
        }
        return $out;
    }

    public static function sourceLabel(Model $source): string
    {
        if ($source instanceof Invoice) return 'فاکتور ' . $source->invoice_no;
        if ($source instanceof Payslip) {
            return 'فیش ' . ($source->personnel->full_name ?? '') . ' — ' . Payslip::monthName($source->month) . ' ' . $source->year;
        }
        return class_basename($source) . '#' . $source->getKey();
    }

    /* ═══════════ ساخت سند مودیان از مبدا ═══════════ */

    private static function buildMoadianInvoice(Model $source, MoadianDispatch $dispatch, ?MoadianInvoice $reference): MoadianInvoice
    {
        $base = [
            'ins'       => $reference ? 2 : 1,
            'irtaxid'   => $reference?->taxid,
            'reference_invoice_id' => $reference?->id,
            'indatim'   => now(),
            'jdate'     => Jalalian::now()->format('Y/m/d'),
            'status'    => 'draft',
            'source_type' => get_class($source),
            'source_id' => $source->getKey(),
            'dispatch_key' => $dispatch->dispatch_key,
            'created_by' => optional(auth()->user())->personnel_id,
        ];

        if ($source instanceof Invoice) {
            $doc = MoadianInvoice::create($base + [
                'inty' => $source->buyer_name ? 1 : 2,   // با/بدون خریدار مشخص
                'inp'  => 1,
                'setm' => (int) $source->setm,
                'customer_id' => $source->customer_id,
                'buyer_name'  => $source->buyer_name,
                'tob'  => $source->tob,
                'bid'  => $source->bid,
                'tinb' => $source->tinb,
                'bpc'  => $source->bpc,
                'notes' => 'مبدا: فاکتور ' . $source->invoice_no . ' | شناسه ارسال: ' . $dispatch->dispatch_key,
            ]);
            foreach ($source->items as $it) {
                $row = new MoadianInvoiceItem([
                    'invoice_id' => $doc->id,
                    'sstid' => $it->sstid, 'sstt' => $it->title, 'mu' => $it->mu,
                    'am' => (float) $it->qty, 'fee' => (float) $it->fee,
                    'dis' => (float) $it->dis, 'vra' => (float) $it->vra,
                ]);
                $row->computeAmounts();
                $row->save();
            }
        } elseif ($source instanceof Payslip) {
            $p = $source->personnel;
            $doc = MoadianInvoice::create($base + [
                'inty' => 1,
                'inp'  => 1,
                'setm' => 1,
                'buyer_name' => $p->full_name,
                'tob'  => 1,                              // حقیقی
                'bid'  => $p->national_code,
                'notes' => 'مبدا: فیش حقوقی ' . Payslip::monthName($source->month) . ' ' . $source->year
                    . ' — ' . $p->full_name . ' | شناسه ارسال: ' . $dispatch->dispatch_key,
            ]);
            // حقوق و دستمزد: خدمت معاف از ارزش افزوده (نرخ صفر)
            $row = new MoadianInvoiceItem([
                'invoice_id' => $doc->id,
                'sstid' => MoadianService::payrollServiceId(),
                'sstt'  => 'حقوق و دستمزد ' . Payslip::monthName($source->month) . ' ' . $source->year . ' — ' . $p->full_name,
                'mu'    => '1685',                        // خدمت
                'am'    => 1,
                'fee'   => (float) $source->net_pay,
                'dis'   => 0,
                'vra'   => 0,
            ]);
            $row->computeAmounts();
            $row->save();
        } else {
            throw new \InvalidArgumentException('نوع سند برای ارسال به مودیان پشتیبانی نمی‌شود: ' . get_class($source));
        }

        $doc->recalcTotals();
        $doc->load('items');
        return $doc;
    }
}
