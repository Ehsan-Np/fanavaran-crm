<?php

namespace App\Http\Controllers;

use App\Models\WeighbridgeRecord;
use App\Services\WeighbridgeImportService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class WeighbridgeController extends Controller
{
    public function index(Request $r)
    {
        $q = WeighbridgeRecord::with(['fisherman', 'driver', 'product']);

        if ($r->filled('direction')) $q->where('direction', $r->direction);
        if ($r->filled('fisherman_id')) $q->where('fisherman_id', $r->fisherman_id);
        if ($r->filled('driver_id')) $q->where('driver_id', $r->driver_id);
        if ($r->filled('product')) $q->where('product_name', 'like', '%' . $r->product . '%');
        if ($r->filled('payment')) $q->where('payment_method', $r->payment);
        if ($r->filled('search')) {
            $s = $r->search;
            $q->where(fn($w) => $w->where('ticket_no', 'like', "%$s%")
                ->orWhere('seller_name', 'like', "%$s%")->orWhere('driver_name', 'like', "%$s%")
                ->orWhere('truck_no', 'like', "%$s%"));
        }

        $stats = [
            'in_weight' => (clone $q)->where('direction', 'in')->sum('net_weight'),
            'out_weight' => (clone $q)->where('direction', 'out')->sum('net_weight'),
            'count' => (clone $q)->count(),
        ];

        return view('weighbridge.index', [
            'records' => $q->orderByDesc('date')->orderByDesc('ticket_no')->paginate((int) \App\Services\Branding::get('pagination_per_page'))->withQueryString(),
            'stats' => $stats,
            'fishermen' => \App\Models\Fisherman::orderBy('name')->get(['id', 'name']),
            'drivers' => \App\Models\Driver::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function import(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx,xls,csv,txt']);
        $res = WeighbridgeImportService::import($r->file('file')->getRealPath());
        return back()->with('ok', "{$res['saved']} قبض باسکول ثبت/به‌روزرسانی شد. صیادان و رانندگان جدید به صورت خودکار ساخته شدند.")
            ->with('import_errors', $res['errors']);
    }

    /** (v5.12) ویرایش کامل قبض باسکول */
    public function update(Request $r, WeighbridgeRecord $record)
    {
        $data = $r->validate([
            'ticket_no' => 'required|string|max:30',
            'jdate' => 'required|string|max:12',
            'time' => 'nullable|string|max:5',
            'direction' => 'required|in:in,out',
            'buyer' => 'nullable|string|max:180',
            'seller_name' => 'nullable|string|max:180',
            'driver_name' => 'nullable|string|max:150',
            'truck_no' => 'nullable|string|max:30',
            'product_name' => 'nullable|string|max:180',
            'gross_weight' => 'nullable|numeric|min:0',
            'truck_weight' => 'nullable|numeric|min:0',
            'net_weight' => 'nullable|numeric|min:0',
            'price_per_ton' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string|max:30',
            'destination' => 'nullable|string|max:180',
            'operator' => 'nullable|string|max:100',
        ], [], ['ticket_no' => 'شماره قبض', 'jdate' => 'تاریخ']);
        // تاریخ شمسی → میلادی
        $j = \App\Services\AttendanceImportService::normalizeDigits(trim($data['jdate']));
        if (preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', str_replace('-', '/', $j), $m)) {
            try {
                $data['date'] = (new \Morilog\Jalali\Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon()->toDateString();
                $data['jdate'] = sprintf('%d/%02d/%02d', $m[1], $m[2], $m[3]);
            } catch (\Throwable) {
                return back()->withErrors(['jdate' => 'تاریخ شمسی نامعتبر است.']);
            }
        } else {
            return back()->withErrors(['jdate' => 'تاریخ شمسی نامعتبر است (مثال: 1405/05/25).']);
        }
        // وزن خالص خودکار اگر خالی بود
        if (empty($data['net_weight']) && !empty($data['gross_weight']) && !empty($data['truck_weight'])) {
            $data['net_weight'] = max(0, (float)$data['gross_weight'] - (float)$data['truck_weight']);
        }
        $original = $record->getOriginal();
        $record->fill($data)->save();
        \App\Services\AuditLogger::updated($record, $original);
        return back()->with('ok', "قبض {$record->ticket_no} ویرایش شد.");
    }

    public function destroy(WeighbridgeRecord $record)
    {
        \App\Services\AuditLogger::deleted($record);
        $record->delete();
        return back()->with('ok', 'قبض حذف شد.');
    }

    public function export(Request $r)
    {
        $q = WeighbridgeRecord::with(['fisherman', 'driver']);
        if ($r->filled('direction')) $q->where('direction', $r->direction);
        $records = $q->orderBy('date')->get();

        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->fromArray(['شماره قبض','تاریخ','ساعت','نوع','فروشنده/صیاد','راننده','کامیون','کالا',
                           'وزن کل','وزن کامیون','وزن خالص','نحوه پرداخت','قابل پرداخت','متصدی'], null, 'A1');
        $row = 2;
        foreach ($records as $rec) {
            $sheet->fromArray([
                $rec->ticket_no, $rec->jdate, $rec->time,
                $rec->direction === 'in' ? 'ماهی ورودی' : 'محصول خروجی',
                $rec->seller_name, $rec->driver_name, $rec->truck_no, $rec->product_name,
                $rec->gross_weight, $rec->truck_weight, $rec->net_weight,
                $rec->payment_method, $rec->payable, $rec->operator,
            ], null, "A$row");
            $row++;
        }
        foreach (range('A', 'N') as $c) $sheet->getColumnDimension($c)->setAutoSize(true);
        $path = storage_path('app/weighbridge_export.xlsx');
        (new Xlsx($ss))->save($path);
        return response()->download($path, 'گزارش-باسکول.xlsx');
    }
}
