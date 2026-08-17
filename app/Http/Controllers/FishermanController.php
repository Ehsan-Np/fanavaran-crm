<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Fisherman;
use App\Services\ContactExcelService;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class FishermanController extends Controller
{
    /* ==================== صیادان ==================== */

    public function index(Request $r)
    {
        $q = Fisherman::withCount('records')->withSum('records', 'net_weight');
        if ($r->filled('search')) $q->where('name', 'like', '%' . $r->search . '%');
        return view('partners.fishermen', [
            'fishermen' => $q->orderBy('name')->paginate((int) \App\Services\Branding::get('pagination_per_page'))->withQueryString(),
        ]);
    }

    public function store(Request $r)
    {
        $data = $this->validatedFisherman($r);

        $dup = $this->findDuplicateFisherman($data);
        if ($dup) {
            return back()->withInput()->with('err',
                "⚠ صیاد تکراری: «{$dup->name}» قبلاً با همین مشخصات (تلفن/کد/نام) ثبت شده است. از دکمه ویرایش همان رکورد استفاده کنید.");
        }

        Fisherman::create($data);
        return back()->with('ok', 'صیاد ثبت شد.');
    }

    public function update(Request $r, Fisherman $fisherman)
    {
        $data = $this->validatedFisherman($r);

        $dup = $this->findDuplicateFisherman($data, $fisherman->id);
        if ($dup) return back()->with('err', "⚠ این تغییرات با صیاد «{$dup->name}» تداخل تکراری دارد.");

        $fisherman->update($data);
        return back()->with('ok', 'اطلاعات صیاد به‌روزرسانی شد.');
    }

    public function destroy(Fisherman $fisherman)
    {
        $fisherman->delete();
        return back()->with('ok', 'صیاد حذف شد.');
    }

    public function sms(Request $r, Fisherman $fisherman)
    {
        $r->validate(['message' => 'required|string|max:600', 'channels' => 'required|array|min:1']);
        NotificationService::send($r->channels, $r->message, [
            'type' => 'fisherman', 'id' => $fisherman->id,
            'name' => $fisherman->name, 'phone' => $fisherman->phone,
        ], auth()->id());
        return back()->with('ok', 'پیام برای ' . $fisherman->name . ' در صف ارسال قرار گرفت. (گزارش در بخش اطلاع‌رسانی)');
    }

    /* ----- اکسل صیادان ----- */

    public function templateFishermen()
    {
        $path = storage_path('app/fishermen_template.xlsx');
        ContactExcelService::fishermenTemplate($path);
        return response()->download($path, 'قالب-صیادان.xlsx');
    }

    public function importFishermen(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx,xls,csv']);
        $res = ContactExcelService::importFishermen($r->file('file')->getRealPath());
        $msg = "{$res['saved']} صیاد جدید ثبت و {$res['updated']} رکورد تکراری به‌روزرسانی شد (بدون ایجاد داده تکراری).";
        return back()->with('ok', $msg)->with('import_errors', $res['errors']);
    }

    public function exportFishermen()
    {
        $path = storage_path('app/fishermen_export.xlsx');
        ContactExcelService::exportFishermen($path);
        return response()->download($path, 'صیادان-' . \Morilog\Jalali\Jalalian::now()->format('Y-m-d') . '.xlsx');
    }

    /* ==================== رانندگان ==================== */

    public function drivers(Request $r)
    {
        $q = Driver::withCount('records')->withSum('records', 'net_weight');
        if ($r->filled('search')) $q->where(fn($w) => $w->where('name', 'like', '%' . $r->search . '%')->orWhere('plate', 'like', '%' . $r->search . '%'));
        return view('partners.drivers', [
            'drivers' => $q->orderBy('name')->paginate((int) \App\Services\Branding::get('pagination_per_page'))->withQueryString(),
        ]);
    }

    public function storeDriver(Request $r)
    {
        $data = $this->validatedDriver($r);

        $dup = $this->findDuplicateDriver($data);
        if ($dup) {
            return back()->withInput()->with('err',
                "⚠ راننده تکراری: «{$dup->name}» قبلاً با همین مشخصات (پلاک/تلفن/نام) ثبت شده است.");
        }

        Driver::create($data);
        return back()->with('ok', 'راننده ثبت شد.');
    }

    public function updateDriver(Request $r, Driver $driver)
    {
        $data = $this->validatedDriver($r);

        $dup = $this->findDuplicateDriver($data, $driver->id);
        if ($dup) return back()->with('err', "⚠ این تغییرات با راننده «{$dup->name}» تداخل تکراری دارد.");

        $driver->update($data);
        return back()->with('ok', 'اطلاعات راننده به‌روزرسانی شد.');
    }

    public function destroyDriver(Driver $driver)
    {
        $driver->delete();
        return back()->with('ok', 'راننده حذف شد.');
    }

    public function smsDriver(Request $r, Driver $driver)
    {
        $r->validate(['message' => 'required|string|max:600', 'channels' => 'required|array|min:1']);
        NotificationService::send($r->channels, $r->message, [
            'type' => 'driver', 'id' => $driver->id,
            'name' => $driver->name, 'phone' => $driver->phone,
        ], auth()->id());
        return back()->with('ok', 'پیام برای ' . $driver->name . ' در صف ارسال قرار گرفت.');
    }

    /* ----- اکسل رانندگان ----- */

    public function templateDrivers()
    {
        $path = storage_path('app/drivers_template.xlsx');
        ContactExcelService::driversTemplate($path);
        return response()->download($path, 'قالب-رانندگان.xlsx');
    }

    public function importDrivers(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx,xls,csv']);
        $res = ContactExcelService::importDrivers($r->file('file')->getRealPath());
        $msg = "{$res['saved']} راننده جدید ثبت و {$res['updated']} رکورد تکراری به‌روزرسانی شد (بدون ایجاد داده تکراری).";
        return back()->with('ok', $msg)->with('import_errors', $res['errors']);
    }

    public function exportDrivers()
    {
        $path = storage_path('app/drivers_export.xlsx');
        ContactExcelService::exportDrivers($path);
        return response()->download($path, 'رانندگان-' . \Morilog\Jalali\Jalalian::now()->format('Y-m-d') . '.xlsx');
    }

    /* ==================== helpers ==================== */

    private function validatedFisherman(Request $r): array
    {
        $data = $r->validate([
            'name' => 'required|string|max:150', 'code' => 'nullable|string|max:30',
            'phone' => 'nullable|string|max:15', 'bank_name' => 'nullable|string|max:50',
            'bank_account' => 'nullable|string|max:40', 'iban' => 'nullable|string|max:30',
            'default_price_per_kg' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);
        $data['phone'] = ContactExcelService::normalizePhone($data['phone'] ?? '') ?: null;
        $data['default_price_per_kg'] = (float) ($data['default_price_per_kg'] ?? 0);
        return $data;
    }

    private function findDuplicateFisherman(array $data, ?int $ignoreId = null): ?Fisherman
    {
        $q = Fisherman::query();
        if ($ignoreId) $q->where('id', '!=', $ignoreId);

        if (!empty($data['phone'])) {
            $hit = (clone $q)->where('phone', $data['phone'])->first();
            if ($hit) return $hit;
        }
        if (!empty($data['code'])) {
            $hit = (clone $q)->where('code', $data['code'])->first();
            if ($hit) return $hit;
        }
        $norm = ContactExcelService::normalizeName($data['name']);
        return (clone $q)->get()->first(fn ($f) => ContactExcelService::normalizeName($f->name) === $norm);
    }

    private function validatedDriver(Request $r): array
    {
        $data = $r->validate([
            'name' => 'required|string|max:150', 'code' => 'nullable|string|max:30',
            'plate' => 'nullable|string|max:30', 'phone' => 'nullable|string|max:15',
            'bank_name' => 'nullable|string|max:50', 'bank_account' => 'nullable|string|max:40',
            'iban' => 'nullable|string|max:30', 'notes' => 'nullable|string',
        ]);
        $data['phone'] = ContactExcelService::normalizePhone($data['phone'] ?? '') ?: null;
        return $data;
    }

    private function findDuplicateDriver(array $data, ?int $ignoreId = null): ?Driver
    {
        $q = Driver::query();
        if ($ignoreId) $q->where('id', '!=', $ignoreId);

        if (!empty($data['plate'])) {
            $hit = (clone $q)->where('plate', $data['plate'])->first();
            if ($hit) return $hit;
        }
        if (!empty($data['phone'])) {
            $hit = (clone $q)->where('phone', $data['phone'])->first();
            if ($hit) return $hit;
        }
        $norm = ContactExcelService::normalizeName($data['name']);
        return (clone $q)->get()->first(fn ($d) => ContactExcelService::normalizeName($d->name) === $norm);
    }
}
