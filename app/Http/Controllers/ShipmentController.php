<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Driver;
use App\Models\ShipmentReport;
use App\Services\ContactExcelService;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * صورتجلسات حمل — ۳ نسخه (حسابداری/کارخانه/خریدار) + QR + نسخه آنلاین ضدجعل
 */
class ShipmentController extends Controller
{
    public function index(Request $r)
    {
        $q = ShipmentReport::with('customer');
        if ($r->filled('search')) {
            $s = trim($r->search);
            $q->where(fn ($w) => $w->where('number', 'like', "%$s%")->orWhere('product_name', 'like', "%$s%")
                ->orWhere('driver_name', 'like', "%$s%")->orWhere('vehicle_plate', 'like', "%$s%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$s%")));
        }
        if ($r->filled('customer_id')) $q->where('customer_id', $r->customer_id);

        return view('shipments.index', [
            'shipments' => $q->orderByDesc('id')->paginate((int) \App\Services\Branding::get('pagination_per_page'))->withQueryString(),
            'customers' => Customer::orderBy('name')->get(),
            'drivers' => Driver::orderBy('name')->get(),
            'nextNumber' => ShipmentReport::nextNumber(),
        ]);
    }

    public function store(Request $r)
    {
        $data = $this->validated($r);
        $data['number'] = ShipmentReport::nextNumber();
        $data['token'] = Str::random(48);
        $data['created_by'] = $r->user()?->id;

        $shipment = ShipmentReport::create($data);
        $shipment->update(['hash' => $shipment->computeHash()]);

        return redirect()->route('shipments.show', $shipment)
            ->with('ok', "صورتجلسه حمل {$shipment->number} صادر شد — سه نسخه چاپی آماده است.");
    }

    public function show(ShipmentReport $shipment)
    {
        return view('shipments.show', [
            'shipment' => $shipment->load('customer'),
            'copies' => ShipmentReport::COPIES,
        ]);
    }

    public function update(Request $r, ShipmentReport $shipment)
    {
        $data = $this->validated($r);
        $shipment->update($data);
        $shipment->update(['hash' => $shipment->computeHash()]); // هش با داده جدید
        return back()->with('ok', 'صورتجلسه به‌روزرسانی شد (هش امنیتی از نو محاسبه شد).');
    }

    public function destroy(ShipmentReport $shipment)
    {
        $shipment->delete();
        return redirect()->route('shipments.index')->with('ok', 'صورتجلسه حذف شد.');
    }

    /** چاپ ۳ نسخه — یا نسخه انتخابی */
    public function printView(Request $r, ShipmentReport $shipment)
    {
        $copy = $r->query('copy'); // accounting|factory|buyer|null=هر سه
        $copies = $copy && isset(ShipmentReport::COPIES[$copy])
            ? [$copy => ShipmentReport::COPIES[$copy]]
            : ShipmentReport::COPIES;

        return view('shipments.print', [
            'shipment' => $shipment->load('customer'),
            'copies' => $copies,
            'qr' => $this->qrDataUri($shipment),
        ]);
    }

    /** نسخه آنلاین عمومی با اسکن QR — بدون لاگین */
    public function publicView(string $token)
    {
        $shipment = ShipmentReport::where('token', $token)->firstOrFail();
        $valid = $shipment->hash === $shipment->computeHash();
        return view('shipments.public', [
            'shipment' => $shipment->load('customer'),
            'valid' => $valid,
        ]);
    }

    /* ---------------- helpers ---------------- */

    private function validated(Request $r): array
    {
        $data = $r->validate([
            'customer_id' => 'required|exists:customers,id',
            'ship_date' => 'required|string|max:12',
            'product_name' => 'required|string|max:180',
            'weight_kg' => 'nullable|numeric|min:0',
            'bags_count' => 'nullable|integer|min:0',
            'unit_price' => 'nullable|numeric|min:0',
            'total_price' => 'nullable|numeric|min:0',
            'vehicle_plate' => 'nullable|string|max:30',
            'driver_id' => 'nullable|exists:drivers,id',
            'driver_name' => 'nullable|string|max:150',
            'driver_phone' => 'nullable|string|max:15',
            'origin' => 'nullable|string|max:180',
            'destination' => 'nullable|string|max:200',
            'receiver_name' => 'nullable|string|max:150',
            'description' => 'nullable|string',
        ]);

        // تاریخ شمسی → میلادی
        $g = $this->jToG($data['ship_date']);
        if (!$g) {
            throw \Illuminate\Validation\ValidationException::withMessages(['ship_date' => 'تاریخ حمل نامعتبر است (مثال: 1405/05/25).']);
        }
        $data['ship_date'] = $g;

        // اگر راننده از لیست انتخاب شد، نام و تلفن را از آن بردار
        if (!empty($data['driver_id'])) {
            $d = Driver::find($data['driver_id']);
            if ($d) {
                $data['driver_name'] = $data['driver_name'] ?: $d->name;
                $data['driver_phone'] = $data['driver_phone'] ?: $d->phone;
                $data['vehicle_plate'] = $data['vehicle_plate'] ?: $d->plate;
            }
        }
        $data['driver_phone'] = ContactExcelService::normalizePhone($data['driver_phone'] ?? '') ?: null;
        $data['origin'] = ($data['origin'] ?? null) ?: 'کارخانه فن آوران دریا — بندرجاسک';

        // محاسبه خودکار مبلغ کل
        if (empty($data['total_price']) && !empty($data['unit_price']) && !empty($data['weight_kg'])) {
            $data['total_price'] = (int) round($data['unit_price'] * $data['weight_kg']);
        }
        return $data;
    }

    private function qrDataUri(ShipmentReport $shipment): string
    {
        $url = route('shipments.public', $shipment->token);
        $options = new QROptions(['outputBase64' => true, 'scale' => 4, 'quietzoneSize' => 1]);
        return (new QRCode($options))->render($url);
    }

    private function jToG(?string $j): ?string
    {
        $j = \App\Services\AttendanceImportService::normalizeDigits(trim((string) $j));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) return null;
        try { return (new \Morilog\Jalali\Jalalian((int) $m[1], (int) $m[2], (int) $m[3]))->toCarbon()->toDateString(); }
        catch (\Throwable) { return null; }
    }
}
