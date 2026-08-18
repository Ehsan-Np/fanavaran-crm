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
            'cfg' => self::shipmentSettings(), // تنظیمات اختصاصی با fallback خودکار
        ]);
    }

    /**
     * نسخه آنلاین عمومی با اسکن QR — بدون لاگین
     * (نسخه ۵.۵) دقیقاً «عین نسخه چاپی مخصوص گیرنده» با همان جدول‌ها و همه توضیحات
     * نمایش داده می‌شود + نوار اصالت‌سنجی SHA-256 در بالای صفحه.
     */
    public function publicView(string $token)
    {
        $shipment = ShipmentReport::where('token', $token)->firstOrFail();
        $valid = $shipment->hash === $shipment->computeHash();
        return view('shipments.print', [
            'shipment' => $shipment->load('customer'),
            'copies'   => ['buyer' => ShipmentReport::COPIES['buyer']], // عیناً نسخه گیرنده
            'qr'       => $this->qrDataUri($shipment),
            'cfg'      => self::shipmentSettings(),
            'public'   => true,
            'valid'    => $valid,
        ]);
    }

    /**
     * (نسخه ۵.۵) صدور صورتجلسه حمل از قبض باسکول فروش (direction=out) —
     * هماهنگی کامل بخش توزین با بازرگانی: وزن، محصول، راننده، کامیون، قیمت و
     * شماره قبض باسکول به‌صورت خودکار از رکورد توزین منتقل می‌شود.
     */
    public function fromWeighbridge(Request $r, \App\Models\WeighbridgeRecord $record)
    {
        abort_if($record->direction !== 'out', 422, 'فقط برای قبض‌های فروش/خروجی (محصول) می‌توان صورتجلسه حمل صادر کرد.');

        // جلوگیری از صدور تکراری برای یک قبض
        $dup = ShipmentReport::where('weighbridge_no', $record->ticket_no)->first();
        if ($dup) {
            return redirect()->route('shipments.show', $dup)
                ->with('err', "برای قبض باسکول {$record->ticket_no} قبلاً صورتجلسه {$dup->number} صادر شده است.");
        }

        // مشتری: تطبیق با نام خریدار قبض؛ اگر نبود ساخته می‌شود
        $buyerName = trim((string) ($record->buyer ?: 'خریدار قبض ' . $record->ticket_no));
        $customer = Customer::where('name', $buyerName)
            ->orWhere('company_name', $buyerName)->first()
            ?: Customer::create(['name' => $buyerName, 'notes' => 'ایجاد خودکار از قبض باسکول ' . $record->ticket_no]);

        $net = (float) $record->net_weight;
        $unitPrice = $record->price_per_ton > 0 ? (int) round($record->price_per_ton / 1000) : null; // ریال بر کیلو
        $total = $record->goods_price > 0 ? (int) $record->goods_price
            : ($unitPrice && $net ? (int) round($unitPrice * $net) : null);

        $shipment = ShipmentReport::create([
            'number'         => ShipmentReport::nextNumber(),
            'token'          => Str::random(48),
            'created_by'     => $r->user()?->id,
            'customer_id'    => $customer->id,
            'ship_date'      => $record->date,
            'product_name'   => $record->product_name ?: 'محصول',
            'weight_kg'      => $net ?: null,
            'unit_price'     => $unitPrice,
            'total_price'    => $total,
            'driver_name'    => $record->driver->name ?? $record->driver_name,
            'driver_phone'   => $record->driver->phone ?? null,
            'vehicle_plate'  => $record->truck_no,
            'weighbridge_no' => $record->ticket_no,
            'origin'         => self::shipmentSetting('shipment_origin_address'),
            'destination'    => $record->destination,
            'load_time'      => $record->time,
            'description'    => "صادرشده از قبض باسکول {$record->ticket_no} — " . ($record->payment_method ?: ''),
        ]);
        $shipment->update(['hash' => $shipment->computeHash()]);

        return redirect()->route('shipments.show', $shipment)
            ->with('ok', "صورتجلسه {$shipment->number} از قبض باسکول {$record->ticket_no} صادر شد — اطلاعات توزین به‌صورت خودکار منتقل شد؛ در صورت نیاز تکمیل/ویرایش کنید.");
    }

    /* ================= تنظیمات اختصاصی صورتجلسه حمل =================
     * سیاست: اطلاعات سربرگ صورتجلسه (نام شرکت، آدرس مبدا، تلفن‌ها، ایمیل و...)
     * جدا از تنظیمات سراسری سامانه قابل شخصی‌سازی است؛ اگر فیلدی خالی بماند،
     * به‌صورت خودکار از تنظیمات پیش‌فرض پروژه (Branding/AppSetting) خوانده می‌شود. */

    /** کلیدهای قابل شخصی‌سازی + مقدار پیش‌فرض (fallback) از تنظیمات پروژه */
    public static function shipmentDefaults(): array
    {
        $b = fn (string $k) => \App\Services\Branding::get($k);
        return [
            'shipment_company_name'   => trim($b('company_name') . ' ' . $b('company_type')),
            'shipment_origin_address' => 'استان هرمزگان، شهرستان بندرجاسک، کیلومتر ۱۵ جاده جاسک به چابهار، کارخانه پودر و روغن ماهی فن آوران دریا',
            'shipment_factory_phone'  => (string) \App\Models\AppSetting::get('company_phone', ''),
            'shipment_factory_fax'    => '',
            'shipment_office_phone'   => '',
            'shipment_ceo_phone'      => '',
            'shipment_email'          => '',
            'shipment_website'        => (string) \App\Models\AppSetting::get('company_website', ''),
            'shipment_doc_title'      => 'صورتجلسه حمل کالا',
            'shipment_validity_note'  => 'نسخه الکترونیکی این صورتجلسه (قابل مشاهده با اسکن بارکد) بدون مهر شرکت معتبر می‌باشد؛ نسخه فیزیکی (کاغذی) صورتجلسه فقط با مهر شرکت معتبر است.',
            'shipment_terms'          => "۱. حمل‌کننده (راننده) متعهد گردیده است کالای تحویل‌گرفته را عیناً نزد خود امانت تلقی نموده و در صورت بروز هرگونه خسارت یا دیرکرد در تحویل، موارد را به فرستنده یا گیرنده اطلاع دهد.\n۲. حمل‌کننده (راننده) متعهد گردیده است کالای مورد نظر را از مواردی نظیر مرطوب‌شدن و یا پارگی، به‌وسیله چادر یا پوشش نایلونی محافظت نماید و در غیر این صورت کلیه خسارت وارده به عهده بیمه‌گذار یا شخص حمل‌کننده می‌باشد.\n۳. گیرنده موظف است زمان تحویل کالا را کتباً به فرستنده اعلام نماید.\n۴. گیرنده موظف است وزن و مقدار درج‌شده در قسمت کالای فوق را بررسی و تحویل گیرد؛ در صورت هرگونه مغایرت یا خسارت، به عهده حمل‌کننده (راننده) می‌باشد.",
        ];
    }

    /** خواندن تنظیم اختصاصی؛ اگر خالی بود ⇦ پیش‌فرض پروژه */
    public static function shipmentSetting(string $key): string
    {
        $custom = trim((string) \App\Models\AppSetting::get($key, ''));
        return $custom !== '' ? $custom : (self::shipmentDefaults()[$key] ?? '');
    }

    /** همه تنظیمات نهایی (برای چاپ) */
    public static function shipmentSettings(): array
    {
        $out = [];
        foreach (array_keys(self::shipmentDefaults()) as $k) $out[$k] = self::shipmentSetting($k);
        return $out;
    }

    /** صفحه تنظیمات اختصاصی صورتجلسه حمل */
    public function settings()
    {
        $keys = array_keys(self::shipmentDefaults());
        $saved = [];
        foreach ($keys as $k) $saved[$k] = (string) \App\Models\AppSetting::get($k, '');
        return view('shipments.settings', [
            'saved' => $saved,
            'defaults' => self::shipmentDefaults(),
        ]);
    }

    public function saveSettings(Request $r)
    {
        foreach (array_keys(self::shipmentDefaults()) as $k) {
            \App\Models\AppSetting::set($k, trim((string) $r->input($k, '')));
        }
        return back()->with('ok', 'تنظیمات اختصاصی صورتجلسه حمل ذخیره شد — فیلدهای خالی به‌صورت خودکار از تنظیمات پروژه خوانده می‌شوند.');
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
            /* فیلدهای فرم کامل صورتجلسه (نمونه فرادانه) */
            'load_time' => 'nullable|string|max:8',
            'vehicle_type' => 'nullable|string|max:60',
            'waybill_no' => 'nullable|string|max:40',
            'freight_cost' => 'nullable|numeric|min:0',
            'weighbridge_no' => 'nullable|string|max:30',
            'order_by' => 'nullable|string|max:120',
            'order_phone' => 'nullable|string|max:20',
            'goods_value' => 'nullable|numeric|min:0',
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
        // مبدا پیش‌فرض: از تنظیمات اختصاصی صورتجلسه حمل (با fallback به تنظیمات سراسری)
        $data['origin'] = ($data['origin'] ?? null) ?: self::shipmentSetting('shipment_origin_address');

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
