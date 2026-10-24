<?php

namespace App\Services;

use App\Models\BankAccount;
use App\Models\BankStatement;
use App\Models\BankTransaction;
use App\Services\ZohalService;
use Morilog\Jalali\Jalalian;

/**
 * 🏦 درون‌ریزی صورتحساب بانکی (قالب بانک رفاه — CSV / XLS / XLSX / PDF)
 *
 * ساختار فایل:
 *  - سربرگ: «نام مشتری / شماره حساب / نوع حساب / از تاریخ / تا تاریخ» (در یک سلول چندخطی یا خطوط PDF)
 *  - ردیف عنوان: ردیف | تاریخ | زمان | واریز | برداشت | شماره سند | شعبه | چک/فیش | شناسه واریز | توضیحات | موجودی | یادداشت
 *  - ردیف آخر: جمع کل
 *
 * همه فرمت‌ها اول از PersianFileConverter عبور می‌کنند (UTF-8 و فارسی تضمینی).
 * تطبیق خودکار «شماره حساب» سربرگ با دفتر حساب‌های بانکی اشخاص (bank_accounts).
 */
class BankStatementImportService
{
    /**
     * درون‌ریزی فایل و بازگرداندن صورتحساب ساخته‌شده
     * (v5.31) $opts:
     *   - fund_id: اتصال صورتحساب به تنخواه (درون‌ریزی تنخواه‌دار)
     *   - account_no: شماره حساب دستی — وقتی فایل شماره حساب ندارد «الزامی» است
     */
    public static function import(string $path, string $extension, string $originalName, ?int $userId = null, array $opts = []): BankStatement
    {
        $rows = PersianFileConverter::extractRows($path, $extension);
        if (count($rows) < 2) {
            throw new \RuntimeException('فایل خالی یا غیرقابل خواندن است.');
        }

        /* ── ۱) سربرگ: نام مشتری/شماره حساب/نوع/بازه ── */
        $meta = self::parseHeader($rows);

        /* (v5.31) شماره حساب: فایل → دستی؛ اگر هیچ‌کدام نبود، خطای روشن
         * تا تنخواه‌دار بداند صورت مالی به کدام حساب درون‌ریزی می‌شود */
        $accountNo = $meta['account'] ?? null;
        if (!$accountNo && !empty($opts['account_no'])) {
            $accountNo = PersianFileConverter::normalizeFa(trim((string) $opts['account_no']));
            $accountNo = preg_replace('/[^0-9]/', '', $accountNo) ?: null;
        }
        if (!$accountNo) {
            throw new \RuntimeException('این فایل «شماره حساب» ندارد — لطفاً شماره حسابی که صورتحساب متعلق به آن است را در فیلد «شماره حساب» وارد کنید تا مشخص شود گردش‌ها به کدام حساب درون‌ریزی می‌شوند.');
        }

        /* ── ۲) یافتن ردیف عنوان جدول — فرمت ۱ (ردیف/واریز/برداشت) یا فرمت ۲ (سند/بدهکار/بستانکار/سریال) ── */
        [$headerIdx, $colMap, $format] = self::findAnyHeaderRow($rows);
        if ($headerIdx === null) {
            throw new \RuntimeException('ردیف عنوان جدول در فایل پیدا نشد — ساختار فایل با هیچ‌یک از دو قالب پشتیبانی‌شده (گزارش گردش با ستون واریز/برداشت یا گزارش سند با ستون بدهکار/بستانکار/سریال) مطابقت ندارد.');
        }

        /* ── ۳) ساخت صورتحساب ──
         * 🛡 (v5.49) اتمیک: صورتحساب + همه تراکنش‌های آن «با هم» ثبت می‌شوند —
         * اگر وسط درون‌ریزی (فایل ۴۰۰ ردیفی) اتصال قطع شود، صورتحساب نیمه‌کاره
         * (که ضدتکرارها را هم اشغال می‌کند) باقی نمی‌ماند؛ می‌توان بدون پاکسازی دستی دوباره آپلود کرد. */
        return \Illuminate\Support\Facades\DB::transaction(function () use ($rows, $meta, $accountNo, $headerIdx, $colMap, $format, $originalName, $extension, $userId, $opts) {
        $statement = BankStatement::create([
            'bank_name'     => 'رفاه کارگران', // (v5.45) نام واحد نرمال — «بانک رفاه» و «رفاه» همین است
            'holder_name'   => $meta['holder'] ?? null,
            'account_no'    => $accountNo,
            'account_type'  => $meta['type'] ?? null,
            'from_jdate'    => $meta['from'] ?? null,
            'to_jdate'      => $meta['to'] ?? null,
            'original_name' => $originalName,
            'format'        => strtolower($extension),
            'imported_by'   => $userId,
            'fund_id'       => $opts['fund_id'] ?? null,   // (v5.31) صورتحساب تنخواه
        ]);

        /* تطبیق خودکار شماره حساب با دفتر حساب‌ها */
        if ($statement->account_no) {
            $acc = BankAccount::where('active', true)
                ->where(fn ($q) => $q->where('account_no', $statement->account_no)
                    ->orWhere('account_no', ltrim($statement->account_no, '0')))
                ->first();
            if ($acc) {
                $statement->update(['matched_owner_type' => $acc->owner_type, 'matched_owner_id' => $acc->owner_id]);
            }
        }

        /* ── ۴) ردیف‌های گردش ── */
        $count = 0;
        $dupes = 0;      // تکراری همین فرمت (هش یکسان)
        $crossDupes = 0; // (v5.32) تکراری بین‌فرمتی: تاریخ+مبلغ+سند/رهگیری در فایل قبلی با ساختار دیگر
        $rowSeq = 0;
        for ($i = $headerIdx + 1; $i < count($rows); $i++) {
            $cells = $rows[$i];
            $jdate = PersianFileConverter::toJdate($cells[$colMap['date']] ?? '');
            if (!$jdate) continue; // ردیف جمع کل یا خالی

            if ($format === 'v1') {
                $rowNo = PersianFileConverter::toAmount($cells[$colMap['row']] ?? '');
                if ($rowNo <= 0) continue;
                $withdrawal = PersianFileConverter::toAmount($cells[$colMap['withdrawal']] ?? '0');
                $deposit    = PersianFileConverter::toAmount($cells[$colMap['deposit']] ?? '0');
                $serialRaw  = null; // فرمت ۱ ستون سریال ندارد — از شرح استخراج می‌شود
            } else { // v2: تاریخ | شماره سند | شعبه عملگر | بدهکار | بستانکار | سریال | شرح سند
                $rowNo = ++$rowSeq;
                $withdrawal = PersianFileConverter::toAmount($cells[$colMap['withdrawal']] ?? '0'); // بدهکار = برداشت
                $deposit    = PersianFileConverter::toAmount($cells[$colMap['deposit']] ?? '0');    // بستانکار = واریز
                $serialRaw  = trim((string) ($cells[$colMap['serial']] ?? ''));
            }
            if ($withdrawal <= 0 && $deposit <= 0) continue;

            $docNo = trim((string) ($cells[$colMap['doc']] ?? ''));
            $desc  = trim((string) ($cells[$colMap['desc']] ?? ''));
            $time  = trim(PersianFileConverter::normalizeFa((string) ($cells[$colMap['time']] ?? '')));

            /* (v5.32) کلیدهای مغایرت‌گیری:
             * سریال = ستون سریال (فرمت ۲) یا استخراج ش·پ از شرح (هر دو فرمت) */
            $serial  = BankTxnClassifier::normKey($serialRaw) ?: BankTxnClassifier::extractSerial($desc);
            $docNorm = BankTxnClassifier::normKey($docNo);

            // لایه ۱ ضدتکرار: هش دقیق همین فرمت (آپلود دوباره همان فایل / فایل هم‌پوشان)
            $hash = hash('sha256', implode('|', [$statement->account_no, $jdate, $time, $docNo, $withdrawal, $deposit, $desc]));
            if (BankTransaction::where('dedup_hash', $hash)->exists()) { $dupes++; continue; }

            // لایه ۲ ضدتکرار (v5.32): مغایرت‌گیری بین‌فرمتی در لحظه —
            // تاریخ + مبلغ + جهت + (شماره رهگیری یا شماره سند) روی همه فایل‌های قبلی همین حساب
            if (BankTxnClassifier::findCrossDuplicate($statement->account_no, $jdate, (float) $withdrawal, (float) $deposit, $docNorm, $serial)) {
                $crossDupes++;
                continue;
            }

            $date = null;
            if (preg_match('#^(\d{4})/(\d{2})/(\d{2})$#', $jdate, $m)) {
                try { $date = (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon()->toDateString(); } catch (\Throwable) {}
            }

            BankTransaction::create([
                'statement_id' => $statement->id,
                'row_no'       => $rowNo,
                'jdate'        => $jdate,
                'time'         => $time ?: null,
                'date'         => $date,
                'doc_no'       => $docNo ?: null,
                'doc_norm'     => $docNorm,
                'serial'       => $serial,
                'branch'       => trim((string) ($cells[$colMap['branch']] ?? '')) ?: null,
                'cheque_no'    => trim((string) ($cells[$colMap['cheque']] ?? '')) ?: null,
                'deposit_id'   => trim((string) ($cells[$colMap['depositid']] ?? '')) ?: null,
                'description'  => $desc ?: null,
                'withdrawal'   => $withdrawal,
                'deposit'      => $deposit,
                'balance'      => PersianFileConverter::toAmount($cells[$colMap['balance']] ?? '') ?: null,
                'note'         => trim((string) ($cells[$colMap['note']] ?? '')) ?: null,
                'dedup_hash'   => $hash,
                'status'       => 'pending',
                // تفکیک خودکار نوع تراکنش از شرح: پوز/اینترنتی/کارت‌به‌کارت/انتقال/پایا/قبض/سود/کارمزد/...
                'txn_kind'     => BankTxnClassifier::classify($desc, (float) $deposit, (float) $withdrawal),
                // (v5.39) استخراج خودکار شماره کارت/شبا طرف مقابل از شرح — برای استعلام نام صاحب (زحل) و دفترچه مخاطبین
                'counterparty_no' => ZohalService::extractCounterpartyNumber($desc),
            ]);
            $count++;
        }

        $statement->update(['rows_count' => $count, 'dupes_count' => $dupes + $crossDupes, 'cross_dupes_count' => $crossDupes]);
        return $statement;
        }); // پایان تراکنش اتمیک v5.49
    }

    /** (v5.32) یافتن سربرگ هر دو فرمت: v1 (ردیف/واریز/برداشت) یا v2 (سند/بدهکار/بستانکار/سریال) */
    private static function findAnyHeaderRow(array $rows): array
    {
        [$idx, $map] = self::findHeaderRow($rows);
        if ($idx !== null) return [$idx, $map, 'v1'];

        foreach ($rows as $i => $row) {
            $joined = implode('|', array_map(fn ($c) => trim((string) $c), $row));
            if (str_contains($joined, 'تاریخ') && str_contains($joined, 'بدهکار') && str_contains($joined, 'بستانکار')) {
                $map = ['date' => null, 'doc' => null, 'branch' => null, 'withdrawal' => null,
                        'deposit' => null, 'serial' => null, 'desc' => null,
                        // ستون‌های ناموجود در فرمت ۲ → خارج از محدوده
                        'row' => 999, 'time' => 999, 'cheque' => 999, 'depositid' => 999, 'balance' => 999, 'note' => 999];
                foreach ($row as $ci => $title) {
                    $t = trim(str_replace("\u{FEFF}", '', (string) $title)); // حذف BOM ستون اول
                    if ($t === 'تاریخ') $map['date'] = $ci;
                    elseif (str_contains($t, 'شماره سند')) $map['doc'] = $ci;
                    elseif (str_contains($t, 'شعبه')) $map['branch'] = $ci;
                    elseif (str_contains($t, 'بدهکار')) $map['withdrawal'] = $ci;  // بدهکار = برداشت از حساب
                    elseif (str_contains($t, 'بستانکار')) $map['deposit'] = $ci;   // بستانکار = واریز به حساب
                    elseif (str_contains($t, 'سریال')) $map['serial'] = $ci;
                    elseif (str_contains($t, 'شرح')) $map['desc'] = $ci;
                }
                if ($map['date'] !== null && $map['withdrawal'] !== null && $map['deposit'] !== null) {
                    foreach ($map as $k => $v) if ($v === null) $map[$k] = 999;
                    return [$i, $map, 'v2'];
                }
            }
        }
        return [null, [], null];
    }

    /** استخراج سربرگ: نام مشتری، شماره حساب، نوع، بازه تاریخ */
    private static function parseHeader(array $rows): array
    {
        $meta = [];
        // سربرگ ممکن است در یک سلول چندخطی (CSV/Excel) یا چند خط PDF باشد — همه سلول‌های ۸ ردیف اول را جمع می‌کنیم
        $blob = '';
        foreach (array_slice($rows, 0, 8) as $row) {
            $blob .= implode("\n", array_map('strval', $row)) . "\n";
        }
        $blob = PersianFileConverter::normalizeFa($blob);

        if (preg_match('/نام\s*مشتر[یي]\s*:?\s*(.+)/u', $blob, $m)) $meta['holder'] = trim($m[1]);
        if (preg_match('/شماره\s*حساب\s*:?\s*([0-9]+)/u', $blob, $m)) $meta['account'] = trim($m[1]);
        if (preg_match('/نوع\s*حساب\s*:?\s*(.+)/u', $blob, $m)) $meta['type'] = trim($m[1]);
        if (preg_match('/از\s*تار[یي]خ\s*:?\s*([0-9\/]+)/u', $blob, $m)) $meta['from'] = PersianFileConverter::toJdate($m[1]);
        if (preg_match('/تا\s*تار[یي]خ\s*:?\s*([0-9\/]+)/u', $blob, $m)) $meta['to'] = PersianFileConverter::toJdate($m[1]);

        return $meta;
    }

    /** یافتن ردیف عنوان جدول و نگاشت ستون‌ها (کلیدواژه‌ای — مقاوم به جابجایی ستون) */
    private static function findHeaderRow(array $rows): array
    {
        foreach ($rows as $idx => $row) {
            $joined = implode('|', $row);
            if (str_contains($joined, 'ردیف') && str_contains($joined, 'تاریخ')
                && (str_contains($joined, 'واریز') || str_contains($joined, 'برداشت'))) {
                $map = ['row' => null, 'date' => null, 'time' => null, 'deposit' => null, 'withdrawal' => null,
                        'doc' => null, 'branch' => null, 'cheque' => null, 'depositid' => null,
                        'desc' => null, 'balance' => null, 'note' => null];
                foreach ($row as $ci => $title) {
                    $t = trim((string) $title);
                    if ($t === 'ردیف') $map['row'] = $ci;
                    elseif ($t === 'تاریخ') $map['date'] = $ci;
                    elseif ($t === 'زمان') $map['time'] = $ci;
                    elseif ($t === 'واریز') $map['deposit'] = $ci;
                    elseif ($t === 'برداشت') $map['withdrawal'] = $ci;
                    elseif (str_contains($t, 'شماره سند')) $map['doc'] = $ci;
                    elseif ($t === 'شعبه') $map['branch'] = $ci;
                    elseif (str_contains($t, 'چک')) $map['cheque'] = $ci;
                    elseif (str_contains($t, 'شناسه واریز')) $map['depositid'] = $ci;
                    elseif (str_contains($t, 'توضیحات')) $map['desc'] = $ci;
                    elseif (str_contains($t, 'موجودی')) $map['balance'] = $ci;
                    elseif (str_contains($t, 'یادداشت')) $map['note'] = $ci;
                }
                if ($map['row'] !== null && $map['date'] !== null && ($map['deposit'] !== null || $map['withdrawal'] !== null)) {
                    // ستون‌های پیدانشده را به ستونی خارج از محدوده اشاره می‌دهیم
                    foreach ($map as $k => $v) if ($v === null) $map[$k] = 999;
                    return [$idx, $map];
                }
            }
        }
        return [null, []];
    }
}
