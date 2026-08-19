<?php

namespace App\Services;

use App\Models\BankAccount;
use App\Models\BankStatement;
use App\Models\BankTransaction;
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
    /** درون‌ریزی فایل و بازگرداندن صورتحساب ساخته‌شده */
    public static function import(string $path, string $extension, string $originalName, ?int $userId = null): BankStatement
    {
        $rows = PersianFileConverter::extractRows($path, $extension);
        if (count($rows) < 2) {
            throw new \RuntimeException('فایل خالی یا غیرقابل خواندن است.');
        }

        /* ── ۱) سربرگ: نام مشتری/شماره حساب/نوع/بازه ── */
        $meta = self::parseHeader($rows);

        /* ── ۲) یافتن ردیف عنوان جدول ── */
        [$headerIdx, $colMap] = self::findHeaderRow($rows);
        if ($headerIdx === null) {
            throw new \RuntimeException('ردیف عنوان جدول (ردیف/تاریخ/واریز/برداشت/توضیحات) در فایل پیدا نشد — ساختار فایل با قالب بانک رفاه مطابقت ندارد.');
        }

        /* ── ۳) ساخت صورتحساب ── */
        $statement = BankStatement::create([
            'bank_name'     => 'بانک رفاه کارگران',
            'holder_name'   => $meta['holder'] ?? null,
            'account_no'    => $meta['account'] ?? null,
            'account_type'  => $meta['type'] ?? null,
            'from_jdate'    => $meta['from'] ?? null,
            'to_jdate'      => $meta['to'] ?? null,
            'original_name' => $originalName,
            'format'        => strtolower($extension),
            'imported_by'   => $userId,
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
        for ($i = $headerIdx + 1; $i < count($rows); $i++) {
            $cells = $rows[$i];
            $rowNo = PersianFileConverter::toAmount($cells[$colMap['row']] ?? '');
            $jdate = PersianFileConverter::toJdate($cells[$colMap['date']] ?? '');
            // ردیف جمع کل یا خالی
            if (!$jdate || $rowNo <= 0) continue;

            $withdrawal = PersianFileConverter::toAmount($cells[$colMap['withdrawal']] ?? '0');
            $deposit    = PersianFileConverter::toAmount($cells[$colMap['deposit']] ?? '0');
            $docNo      = trim((string) ($cells[$colMap['doc']] ?? ''));
            $desc       = trim((string) ($cells[$colMap['desc']] ?? ''));
            $time       = trim(PersianFileConverter::normalizeFa((string) ($cells[$colMap['time']] ?? '')));

            // هش ضدتکرار: حساب + تاریخ + زمان + سند + مبالغ
            $hash = hash('sha256', implode('|', [$statement->account_no, $jdate, $time, $docNo, $withdrawal, $deposit, $desc]));
            if (BankTransaction::where('dedup_hash', $hash)->exists()) continue;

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
            ]);
            $count++;
        }

        $statement->update(['rows_count' => $count]);
        return $statement;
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
