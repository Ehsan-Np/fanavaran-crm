<?php

namespace App\Services;

use App\Models\BankStatement;
use App\Models\PettyCashExpense;
use App\Models\PettyCashFund;
use Morilog\Jalali\Jalalian;

/**
 * ═══════════════════════════════════════════════════════════════
 *  📤 (v5.35) سرویس خروجی PDF و Excel همه بخش‌های تنخواه‌گردان
 * ═══════════════════════════════════════════════════════════════
 *  یک منبع واحد برای:
 *   - فهرست تنخواه‌ها (اطلاعات کلان + مانده‌ها)
 *   - دفتر هزینه‌های یک تنخواه (+ شارژها)
 *   - صورتحساب بانکی درون‌ریزی‌شده (با تفکیک نوع تراکنش)
 *   - ریز اقلام هزینه سرجمع
 *   - گزارش دوره‌ای (ماهانه/فصلی/سالانه)
 *
 *  Excel: PhpSpreadsheet با RTL + ستون متنی برای شماره‌ها (حفظ صفر ابتدایی)
 *  PDF:   mPDF با فونت XB Riyaz (قالب جدول‌محور — بدون flexbox)
 */
class PettyCashExportService
{
    /* ───────────────────────── ابزار مشترک ───────────────────────── */

    /** شیت جدید RTL با عنوان */
    private static function sheet(string $title): array
    {
        $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle(mb_substr($title, 0, 28));
        return [$ss, $sheet];
    }

    /** ردیف سربرگ پررنگ */
    private static function header($sheet, int $row, array $cols): void
    {
        foreach ($cols as $i => $label) {
            $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1) . $row;
            $sheet->setCellValue($cell, $label);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $sheet->getStyle($cell)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('EEF4FB');
        }
    }

    /** پاسخ دانلود Excel */
    private static function xlsxResponse(\PhpOffice\PhpSpreadsheet\Spreadsheet $ss, string $filename)
    {
        $path = tempnam(sys_get_temp_dir(), 'pcx') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss))->save($path);
        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    /** پاسخ دانلود PDF از HTML جدول‌محور */
    private static function pdfResponse(string $html, string $filename, string $orientation = 'P')
    {
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8', 'format' => $orientation === 'L' ? 'A4-L' : 'A4',
            'margin_top' => 10, 'margin_bottom' => 10, 'margin_left' => 8, 'margin_right' => 8,
            'default_font' => 'xbriyaz',
            'directionality' => 'rtl',
            'autoScriptToLang' => true, 'autoLangToFont' => true,
            'tempDir' => storage_path('app/mpdf-tmp'),
        ]);
        $mpdf->WriteHTML($html);
        return response($mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename*=UTF-8\'\'' . rawurlencode($filename),
        ]);
    }

    /** قالب پایه HTML برای PDF های تنخواه (جدول‌محور — سازگار mPDF) */
    private static function pdfShell(string $title, string $meta, string $body): string
    {
        $company = Branding::get('company_name') . ' ' . Branding::get('company_type');
        $now = Jalalian::now()->format('Y/m/d H:i');
        return '<html lang="fa" dir="rtl"><head><meta charset="utf-8"><style>
            body { font-family: xbriyaz; font-size: 11pt; color: #1a2332; }
            table { width: 100%; border-collapse: collapse; font-size: 9.5pt; }
            th { background: #1e3a5f; color: #fff; padding: 5px 6px; border: 1px solid #475569; font-weight: bold; }
            td { border: 1px solid #94a3b8; padding: 4px 6px; }
            .h-title { font-size: 14pt; font-weight: bold; color: #1e3a5f; text-align: center; padding: 4px 0; }
            .h-meta { font-size: 9pt; color: #475569; text-align: center; padding-bottom: 8px; }
            .sum td { background: #fffbe8; font-weight: bold; }
            .num { direction: ltr; text-align: left; }
            .foot { font-size: 8pt; color: #64748b; text-align: center; padding-top: 8px; }
        </style></head><body>'
        . '<div class="h-title">' . e($company) . ' — ' . e($title) . '</div>'
        . '<div class="h-meta">' . $meta . '</div>'
        . $body
        . '<div class="foot">تولیدشده توسط سامانه CRM فن آوران دریا — ' . $now . '</div>'
        . '</body></html>';
    }

    /* ───────────────── ۱) فهرست تنخواه‌ها (اطلاعات کلان) ───────────────── */

    public static function fundsData(): array
    {
        return PettyCashFund::with('holder')->withCount('expenses')->get()->map(fn ($f) => [
            'name' => $f->name,
            'holder' => $f->holder->full_name ?? '—',
            'ceiling' => (int) $f->ceiling,
            'balance' => (int) $f->balance,
            'charges' => (int) $f->charges()->sum('amount'),
            'expenses_sum' => (int) $f->expenses()->where('review_status', '!=', 'rejected')->sum('amount'),
            'expenses_count' => $f->expenses_count,
            'pending' => $f->expenses()->where('review_status', 'pending')->count(),
            'status' => $f->status === 'active' ? 'فعال' : 'بسته',
        ])->all();
    }

    public static function fundsExcel()
    {
        [$ss, $sheet] = self::sheet('تنخواه‌ها');
        self::header($sheet, 1, ['ردیف', 'نام تنخواه', 'تنخواه‌دار', 'سقف (ریال)', 'مانده (ریال)', 'جمع شارژها', 'جمع هزینه‌ها', 'تعداد هزینه', 'در انتظار بررسی', 'وضعیت']);
        $row = 2;
        foreach (self::fundsData() as $i => $d) {
            $sheet->fromArray([$i + 1, $d['name'], $d['holder'], $d['ceiling'], $d['balance'], $d['charges'], $d['expenses_sum'], $d['expenses_count'], $d['pending'], $d['status']], null, "A{$row}");
            $row++;
        }
        foreach (['D', 'E', 'F', 'G'] as $c) $sheet->getStyle("{$c}2:{$c}{$row}")->getNumberFormat()->setFormatCode('#,##0');
        foreach (range('A', 'J') as $c) $sheet->getColumnDimension($c)->setAutoSize(true);
        return self::xlsxResponse($ss, 'تنخواه‌ها-' . Jalalian::now()->format('Y-m-d') . '.xlsx');
    }

    public static function fundsPdf()
    {
        $rows = '';
        $sumBal = $sumExp = 0;
        foreach (self::fundsData() as $i => $d) {
            $sumBal += $d['balance'];
            $sumExp += $d['expenses_sum'];
            $rows .= '<tr><td>' . ($i + 1) . '</td><td>' . e($d['name']) . '</td><td>' . e($d['holder']) . '</td>'
                . '<td class="num">' . number_format($d['ceiling']) . '</td><td class="num">' . number_format($d['balance']) . '</td>'
                . '<td class="num">' . number_format($d['charges']) . '</td><td class="num">' . number_format($d['expenses_sum']) . '</td>'
                . '<td>' . $d['expenses_count'] . '</td><td>' . $d['pending'] . '</td><td>' . $d['status'] . '</td></tr>';
        }
        $body = '<table><tr><th>ردیف</th><th>نام تنخواه</th><th>تنخواه‌دار</th><th>سقف</th><th>مانده</th><th>جمع شارژ</th><th>جمع هزینه</th><th>تعداد</th><th>در انتظار</th><th>وضعیت</th></tr>'
            . $rows
            . '<tr class="sum"><td colspan="4">جمع کل</td><td class="num">' . number_format($sumBal) . '</td><td></td><td class="num">' . number_format($sumExp) . '</td><td colspan="3"></td></tr></table>';
        return self::pdfResponse(
            self::pdfShell('فهرست تنخواه‌گردان‌ها', 'همه تنخواه‌های ثبت‌شده — مبالغ به ریال', $body),
            'تنخواه‌ها-' . Jalalian::now()->format('Y-m-d') . '.pdf', 'L');
    }

    /* ───────────────── ۲) دفتر هزینه‌ها و شارژهای یک تنخواه ───────────────── */

    public static function fundExcel(PettyCashFund $fund)
    {
        $fund->load('holder', 'charges.chargedBy', 'expenses.reviewer');
        [$ss, $sheet] = self::sheet('دفتر هزینه‌ها');

        $sheet->setCellValue('A1', "دفتر تنخواه «{$fund->name}» — تنخواه‌دار: " . ($fund->holder->full_name ?? '—')
            . " | مانده: " . number_format((float) $fund->balance) . " ریال");
        $sheet->mergeCells('A1:I1');
        $sheet->getStyle('A1')->getFont()->setBold(true);

        self::header($sheet, 2, ['ردیف', 'تاریخ', 'شرح', 'دسته', 'مبلغ (ریال)', 'فروشنده', 'شماره فاکتور', 'وضعیت بررسی', 'بررسی‌کننده']);
        $row = 3;
        $i = 0;
        foreach ($fund->expenses()->orderBy('date')->get() as $e) {
            $sheet->fromArray([
                ++$i, $e->jdate,
                $e->title . ($e->is_grouped ? " (سرجمع {$e->items_count} قلم)" : ''),
                $e->category ?: '—', (int) $e->amount, $e->vendor ?: '—', $e->invoice_no ?: '—',
                PettyCashExpense::statusLabel($e->review_status), $e->reviewer->full_name ?? '—',
            ], null, "A{$row}");
            $row++;
        }
        $sheet->setCellValue("D{$row}", 'جمع هزینه‌ها');
        $sheet->setCellValue("E{$row}", (int) $fund->expenses()->where('review_status', '!=', 'rejected')->sum('amount'));
        $sheet->getStyle("D{$row}:E{$row}")->getFont()->setBold(true);
        $sheet->getStyle("E3:E{$row}")->getNumberFormat()->setFormatCode('#,##0');

        // شیت دوم: شارژها
        $s2 = $ss->createSheet();
        $s2->setRightToLeft(true);
        $s2->setTitle('شارژها');
        self::header($s2, 1, ['ردیف', 'تاریخ', 'مبلغ (ریال)', 'شماره پیگیری', 'ثبت‌کننده', 'توضیح']);
        $row2 = 2;
        $j = 0;
        foreach ($fund->charges()->orderBy('date')->get() as $c) {
            $s2->fromArray([++$j, $c->jdate, (int) $c->amount, $c->payment_reference ?: '—', $c->chargedBy->full_name ?? '—', $c->notes ?: '—'], null, "A{$row2}");
            $row2++;
        }
        $s2->setCellValue("B{$row2}", 'جمع شارژها');
        $s2->setCellValue("C{$row2}", (int) $fund->charges()->sum('amount'));
        $s2->getStyle("B{$row2}:C{$row2}")->getFont()->setBold(true);
        $s2->getStyle("C2:C{$row2}")->getNumberFormat()->setFormatCode('#,##0');
        foreach (range('A', 'I') as $c) { $sheet->getColumnDimension($c)->setAutoSize(true); }
        foreach (range('A', 'F') as $c) { $s2->getColumnDimension($c)->setAutoSize(true); }
        $ss->setActiveSheetIndex(0);
        return self::xlsxResponse($ss, "دفتر-تنخواه-{$fund->id}-" . Jalalian::now()->format('Y-m-d') . '.xlsx');
    }

    public static function fundPdf(PettyCashFund $fund)
    {
        $fund->load('holder');
        $rows = '';
        $i = 0;
        foreach ($fund->expenses()->orderBy('date')->get() as $e) {
            $rows .= '<tr><td>' . ++$i . '</td><td>' . $e->jdate . '</td>'
                . '<td>' . e($e->title) . ($e->is_grouped ? ' <b>(سرجمع ' . $e->items_count . ' قلم)</b>' : '') . '</td>'
                . '<td>' . e($e->category ?: '—') . '</td><td class="num">' . number_format((float) $e->amount) . '</td>'
                . '<td>' . e(PettyCashExpense::statusLabel($e->review_status)) . '</td></tr>';
        }
        $sumExp = (int) $fund->expenses()->where('review_status', '!=', 'rejected')->sum('amount');
        $sumChg = (int) $fund->charges()->sum('amount');
        $body = '<table><tr><th>ردیف</th><th>تاریخ</th><th>شرح هزینه</th><th>دسته</th><th>مبلغ (ریال)</th><th>وضعیت</th></tr>'
            . $rows
            . '<tr class="sum"><td colspan="4">جمع هزینه‌های معتبر — ' . e(Money::rialWords($sumExp)) . '</td><td class="num">' . number_format($sumExp) . '</td><td></td></tr></table>'
            . '<br><table><tr class="sum"><td>جمع شارژها: <span class="num">' . number_format($sumChg) . '</span> ریال</td>'
            . '<td>مانده فعلی: <span class="num">' . number_format((float) $fund->balance) . '</span> ریال</td></tr></table>';
        return self::pdfResponse(
            self::pdfShell('دفتر تنخواه «' . $fund->name . '»',
                'تنخواه‌دار: ' . e($fund->holder->full_name ?? '—') . ' | سقف: ' . number_format((float) $fund->ceiling) . ' ریال', $body),
            "دفتر-تنخواه-{$fund->id}.pdf");
    }

    /* ───────────────── ۳) صورتحساب بانکی (با تفکیک نوع) ───────────────── */

    public static function statementExcel(PettyCashFund $fund, BankStatement $statement)
    {
        [$ss, $sheet] = self::sheet('صورتحساب بانکی');
        $sheet->setCellValue('A1', "صورتحساب {$statement->bank_name} — حساب {$statement->account_no} | تنخواه: {$fund->name} | فایل: {$statement->original_name}");
        $sheet->mergeCells('A1:J1');
        $sheet->getStyle('A1')->getFont()->setBold(true);

        self::header($sheet, 2, ['ردیف', 'تاریخ', 'زمان', 'نوع تراکنش', 'شرح بانک', 'عنوان هزینه‌کرد', 'واریز (ریال)', 'برداشت (ریال)', 'شماره سند', 'شماره رهگیری']);
        $row = 3;
        $i = 0;
        foreach ($statement->transactions()->orderBy('date')->orderBy('time')->get() as $t) {
            $sheet->fromArray([++$i, $t->jdate, $t->time ?: '—', BankTxnClassifier::label($t->txn_kind), $t->description, $t->label ?: '—', (int) $t->deposit, (int) $t->withdrawal], null, "A{$row}");
            $sheet->getCell("I{$row}")->setValueExplicit((string) ($t->doc_no ?: '—'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->getCell("J{$row}")->setValueExplicit((string) ($t->serial ?: '—'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $row++;
        }
        $sheet->setCellValue("F{$row}", 'جمع');
        $sheet->setCellValue("G{$row}", (int) $statement->transactions()->sum('deposit'));
        $sheet->setCellValue("H{$row}", (int) $statement->transactions()->sum('withdrawal'));
        $sheet->getStyle("F{$row}:H{$row}")->getFont()->setBold(true);
        foreach (['G', 'H'] as $c) $sheet->getStyle("{$c}3:{$c}{$row}")->getNumberFormat()->setFormatCode('#,##0');

        // شیت دوم: خلاصه تفکیک انواع
        $s2 = $ss->createSheet();
        $s2->setRightToLeft(true);
        $s2->setTitle('تفکیک انواع');
        self::header($s2, 1, ['نوع تراکنش', 'تعداد', 'جمع واریز (ریال)', 'جمع برداشت (ریال)']);
        $row2 = 2;
        $byKind = $statement->transactions()->get()->groupBy('txn_kind');
        foreach ($byKind as $kind => $g) {
            $s2->fromArray([BankTxnClassifier::label($kind), $g->count(), (int) $g->sum('deposit'), (int) $g->sum('withdrawal')], null, "A{$row2}");
            $row2++;
        }
        foreach (['C', 'D'] as $c) $s2->getStyle("{$c}2:{$c}{$row2}")->getNumberFormat()->setFormatCode('#,##0');
        foreach (range('A', 'J') as $c) $sheet->getColumnDimension($c)->setAutoSize(true);
        foreach (range('A', 'D') as $c) $s2->getColumnDimension($c)->setAutoSize(true);
        $ss->setActiveSheetIndex(0);
        return self::xlsxResponse($ss, "صورتحساب-بانکی-{$statement->id}.xlsx");
    }

    public static function statementPdf(PettyCashFund $fund, BankStatement $statement)
    {
        $rows = '';
        $i = 0;
        foreach ($statement->transactions()->orderBy('date')->orderBy('time')->get() as $t) {
            $rows .= '<tr><td>' . ++$i . '</td><td>' . $t->jdate . '</td>'
                . '<td>' . e(BankTxnClassifier::label($t->txn_kind)) . '</td>'
                . '<td>' . e(mb_substr((string) ($t->label ?: $t->description), 0, 55)) . '</td>'
                . '<td class="num">' . ((float) $t->deposit > 0 ? number_format((float) $t->deposit) : '—') . '</td>'
                . '<td class="num">' . ((float) $t->withdrawal > 0 ? number_format((float) $t->withdrawal) : '—') . '</td>'
                . '<td class="num">' . e($t->serial ?: ($t->doc_norm ?: '—')) . '</td></tr>';
        }
        $body = '<table><tr><th>ردیف</th><th>تاریخ</th><th>نوع</th><th>شرح / عنوان هزینه‌کرد</th><th>واریز</th><th>برداشت</th><th>رهگیری/سند</th></tr>'
            . $rows
            . '<tr class="sum"><td colspan="4">جمع (' . $i . ' تراکنش)</td>'
            . '<td class="num">' . number_format((int) $statement->transactions()->sum('deposit')) . '</td>'
            . '<td class="num">' . number_format((int) $statement->transactions()->sum('withdrawal')) . '</td><td></td></tr></table>';
        return self::pdfResponse(
            self::pdfShell('صورتحساب بانکی — حساب ' . $statement->account_no,
                'تنخواه: ' . e($fund->name) . ' | بازه: ' . ($statement->from_jdate ?: '—') . ' تا ' . ($statement->to_jdate ?: '—') . ' | مبالغ به ریال', $body),
            "صورتحساب-بانکی-{$statement->id}.pdf", 'L');
    }

    /* ───────────────── ۴) ریز اقلام هزینه سرجمع ───────────────── */

    public static function expenseItemsExcel(PettyCashExpense $expense)
    {
        $expense->load('items', 'fund.holder');
        [$ss, $sheet] = self::sheet('ریز اقلام');
        $sheet->setCellValue('A1', "ریز اقلام هزینه سرجمع «{$expense->title}» — تنخواه: " . ($expense->fund->name ?? '—')
            . ' | ' . Money::rialWords($expense->amount));
        $sheet->mergeCells('A1:E1');
        $sheet->getStyle('A1')->getFont()->setBold(true);
        self::header($sheet, 2, ['ردیف', 'تاریخ', 'ساعت', 'شرح قلم', 'مبلغ (ریال)']);
        $row = 3;
        foreach ($expense->items as $i => $item) {
            $sheet->fromArray([$i + 1, $item->jdate, $item->time ?: '—', $item->description, (int) $item->amount], null, "A{$row}");
            $row++;
        }
        $sheet->setCellValue("D{$row}", "جمع {$expense->items->count()} قلم");
        $sheet->setCellValue("E{$row}", (int) $expense->amount);
        $sheet->getStyle("D{$row}:E{$row}")->getFont()->setBold(true);
        $sheet->getStyle("E3:E{$row}")->getNumberFormat()->setFormatCode('#,##0');
        foreach (range('A', 'E') as $c) $sheet->getColumnDimension($c)->setAutoSize(true);
        return self::xlsxResponse($ss, "ریز-اقلام-هزینه-{$expense->id}.xlsx");
    }

    public static function expenseItemsPdf(PettyCashExpense $expense)
    {
        $expense->load('items', 'fund.holder');
        $rows = '';
        foreach ($expense->items as $i => $item) {
            $rows .= '<tr><td>' . ($i + 1) . '</td><td>' . $item->jdate . '</td><td class="num">' . ($item->time ?: '—') . '</td>'
                . '<td>' . e($item->description) . '</td><td class="num">' . number_format((float) $item->amount) . '</td></tr>';
        }
        $body = '<table><tr><th>ردیف</th><th>تاریخ</th><th>ساعت</th><th>شرح قلم</th><th>مبلغ (ریال)</th></tr>'
            . $rows
            . '<tr class="sum"><td colspan="4">جمع ' . $expense->items->count() . ' قلم — ' . e(Money::rialWords($expense->amount)) . '</td>'
            . '<td class="num">' . number_format((float) $expense->amount) . '</td></tr></table>';
        return self::pdfResponse(
            self::pdfShell('ریز اقلام هزینه سرجمع — ' . $expense->title,
                'تنخواه: ' . e($expense->fund->name ?? '—') . ' | تنخواه‌دار: ' . e($expense->fund->holder->full_name ?? '—')
                . ' | وضعیت: ' . PettyCashExpense::statusLabel($expense->review_status), $body),
            "ریز-اقلام-هزینه-{$expense->id}.pdf");
    }

    /* ───────────────── ۵) گزارش دوره‌ای (ماهانه/فصلی/سالانه) ───────────────── */

    /** باکت‌بندی مشترک با PettyCashController::report */
    public static function reportBuckets(PettyCashFund $fund, string $mode): array
    {
        $txns = \App\Models\BankTransaction::whereHas('statement', fn ($q) => $q->where('fund_id', $fund->id))
            ->get(['id', 'jdate', 'txn_kind', 'deposit', 'withdrawal']);
        $buckets = [];
        foreach ($txns as $t) {
            $jm = BankTxnClassifier::jmonth($t->jdate);
            if (!$jm) continue;
            $key = match ($mode) {
                'quarter' => $jm['year'] . '-Q' . $jm['quarter'],
                'year' => (string) $jm['year'],
                default => $jm['key'],
            };
            $label = match ($mode) {
                'quarter' => BankTxnClassifier::QUARTERS[$jm['quarter']] . ' ' . $jm['year'],
                'year' => 'سال ' . $jm['year'],
                default => $jm['label'],
            };
            if (!isset($buckets[$key])) $buckets[$key] = ['label' => $label, 'deposit' => 0, 'withdrawal' => 0, 'count' => 0, 'kinds' => []];
            $buckets[$key]['deposit'] += (int) $t->deposit;
            $buckets[$key]['withdrawal'] += (int) $t->withdrawal;
            $buckets[$key]['count']++;
            $k = $t->txn_kind ?: 'withdraw';
            if (!isset($buckets[$key]['kinds'][$k])) $buckets[$key]['kinds'][$k] = ['count' => 0, 'deposit' => 0, 'withdrawal' => 0];
            $buckets[$key]['kinds'][$k]['count']++;
            $buckets[$key]['kinds'][$k]['deposit'] += (int) $t->deposit;
            $buckets[$key]['kinds'][$k]['withdrawal'] += (int) $t->withdrawal;
        }
        ksort($buckets);
        return $buckets;
    }

    private const MODE_LABEL = ['month' => 'ماهانه', 'quarter' => 'سه‌ماهه (فصلی)', 'year' => 'سالانه'];

    public static function reportExcel(PettyCashFund $fund, string $mode)
    {
        $buckets = self::reportBuckets($fund, $mode);
        [$ss, $sheet] = self::sheet('گزارش دوره‌ای');
        $sheet->setCellValue('A1', 'گزارش ' . (self::MODE_LABEL[$mode] ?? $mode) . " تنخواه «{$fund->name}» — مبالغ به ریال");
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->getFont()->setBold(true);
        self::header($sheet, 2, ['دوره', 'نوع تراکنش', 'تعداد', 'واریز (ریال)', 'برداشت (ریال)', 'سهم از برداشت دوره']);
        $row = 3;
        foreach ($buckets as $b) {
            // ردیف جمع دوره
            $sheet->fromArray([$b['label'], '— جمع دوره —', $b['count'], $b['deposit'], $b['withdrawal'], '100%'], null, "A{$row}");
            $sheet->getStyle("A{$row}:F{$row}")->getFont()->setBold(true);
            $row++;
            foreach (collect($b['kinds'])->sortByDesc('withdrawal') as $kind => $s) {
                $pct = $b['withdrawal'] > 0 ? round($s['withdrawal'] * 100 / $b['withdrawal']) : 0;
                $sheet->fromArray(['', BankTxnClassifier::label($kind), $s['count'], $s['deposit'], $s['withdrawal'], $pct . '%'], null, "A{$row}");
                $row++;
            }
        }
        foreach (['D', 'E'] as $c) $sheet->getStyle("{$c}3:{$c}{$row}")->getNumberFormat()->setFormatCode('#,##0');
        foreach (range('A', 'F') as $c) $sheet->getColumnDimension($c)->setAutoSize(true);
        return self::xlsxResponse($ss, "گزارش-{$mode}-تنخواه-{$fund->id}.xlsx");
    }

    public static function reportPdf(PettyCashFund $fund, string $mode)
    {
        $buckets = self::reportBuckets($fund, $mode);
        $body = '';
        foreach ($buckets as $b) {
            $rows = '';
            foreach (collect($b['kinds'])->sortByDesc('withdrawal') as $kind => $s) {
                $pct = $b['withdrawal'] > 0 ? round($s['withdrawal'] * 100 / $b['withdrawal']) : 0;
                $rows .= '<tr><td>' . e(BankTxnClassifier::label($kind)) . '</td><td>' . $s['count'] . '</td>'
                    . '<td class="num">' . ($s['deposit'] ? number_format($s['deposit']) : '—') . '</td>'
                    . '<td class="num">' . ($s['withdrawal'] ? number_format($s['withdrawal']) : '—') . '</td>'
                    . '<td>' . ($s['withdrawal'] > 0 ? $pct . '٪' : '—') . '</td></tr>';
            }
            $body .= '<div class="h-title" style="font-size:11pt; text-align:right; padding-top:8px">📆 ' . e($b['label'])
                . ' — ' . $b['count'] . ' تراکنش | واریز: ' . number_format($b['deposit']) . ' | برداشت: ' . number_format($b['withdrawal']) . ' ریال</div>'
                . '<table><tr><th>نوع تراکنش</th><th>تعداد</th><th>واریز</th><th>برداشت</th><th>سهم</th></tr>' . $rows . '</table>';
        }
        if ($body === '') $body = '<div style="text-align:center; padding:20px">هنوز صورتحساب بانکی درون‌ریزی نشده است.</div>';
        return self::pdfResponse(
            self::pdfShell('گزارش ' . (self::MODE_LABEL[$mode] ?? $mode) . ' تنخواه «' . $fund->name . '»',
                'تفکیک انواع تراکنش در هر دوره — مبالغ به ریال', $body),
            "گزارش-{$mode}-تنخواه-{$fund->id}.pdf");
    }
}
