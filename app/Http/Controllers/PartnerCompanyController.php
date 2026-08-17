<?php

namespace App\Http\Controllers;

use App\Models\PartnerCompany;
use App\Services\ContactExcelService;
use App\Services\NotificationService;
use Illuminate\Http\Request;

/**
 * شرکت‌های همکار — ثبت/ویرایش با تشخیص تکراری + درون‌ریزی/برون‌بری اکسل
 */
class PartnerCompanyController extends Controller
{
    public function index(Request $r)
    {
        $q = PartnerCompany::query();
        if ($r->filled('search')) {
            $s = trim($r->search);
            $q->where(function ($w) use ($s) {
                $w->where('name', 'like', "%$s%")->orWhere('contact_person', 'like', "%$s%")
                  ->orWhere('business_field', 'like', "%$s%")->orWhere('city', 'like', "%$s%")
                  ->orWhere('mobile', 'like', "%$s%");
            });
        }
        if ($r->filled('relation_type')) $q->where('relation_type', $r->relation_type);

        return view('partners.companies', [
            'companies' => $q->orderBy('name')->paginate((int) \App\Services\Branding::get('pagination_per_page'))->withQueryString(),
            'relationTypes' => PartnerCompany::RELATION_TYPES,
        ]);
    }

    public function store(Request $r)
    {
        $data = $this->validated($r);

        $dup = $this->findDuplicate($data);
        if ($dup) {
            return back()->withInput()->with('err',
                "⚠ شرکت تکراری: «{$dup->name}» قبلاً ثبت شده است (ردیف #{$dup->id}). از ویرایش همان رکورد استفاده کنید.");
        }

        PartnerCompany::create($data);
        return back()->with('ok', 'شرکت همکار ثبت شد.');
    }

    public function update(Request $r, PartnerCompany $company)
    {
        $data = $this->validated($r);

        $dup = $this->findDuplicate($data, $company->id);
        if ($dup) return back()->with('err', "⚠ این تغییرات با شرکت «{$dup->name}» (ردیف #{$dup->id}) تداخل تکراری دارد.");

        $company->update($data);
        return back()->with('ok', 'اطلاعات شرکت به‌روزرسانی شد.');
    }

    public function destroy(PartnerCompany $company)
    {
        $company->delete();
        return back()->with('ok', 'شرکت حذف شد.');
    }

    public function sms(Request $r, PartnerCompany $company)
    {
        $r->validate(['message' => 'required|string|max:600', 'channels' => 'required|array|min:1']);
        NotificationService::send($r->channels, $r->message, [
            'type' => 'partner_company', 'id' => $company->id,
            'name' => $company->contact_person ?: $company->name, 'phone' => $company->mobile,
        ], $r->user()?->id);
        return back()->with('ok', 'پیام برای ' . $company->name . ' در صف ارسال قرار گرفت.');
    }

    /* ---------------- اکسل ---------------- */

    public function template()
    {
        $path = storage_path('app/companies_template.xlsx');
        ContactExcelService::companiesTemplate($path);
        return response()->download($path, 'قالب-شرکت‌های-همکار.xlsx');
    }

    public function import(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx,xls,csv']);
        $res = ContactExcelService::importCompanies($r->file('file')->getRealPath());
        $msg = "{$res['saved']} شرکت جدید ثبت و {$res['updated']} رکورد تکراری به‌روزرسانی شد (بدون ایجاد داده تکراری).";
        return back()->with('ok', $msg)->with('import_errors', $res['errors']);
    }

    public function export()
    {
        $path = storage_path('app/companies_export.xlsx');
        ContactExcelService::exportCompanies($path);
        return response()->download($path, 'شرکت‌های-همکار-' . \Morilog\Jalali\Jalalian::now()->format('Y-m-d') . '.xlsx');
    }

    /* ---------------- helpers ---------------- */

    private function validated(Request $r): array
    {
        $data = $r->validate([
            'name' => 'required|string|max:180',
            'business_field' => 'nullable|string|max:180',
            'relation_type' => 'nullable|in:' . implode(',', array_keys(PartnerCompany::RELATION_TYPES)),
            'contact_person' => 'nullable|string|max:150',
            'contact_position' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:20',
            'mobile' => 'nullable|string|max:15',
            'email' => 'nullable|email|max:120',
            'website' => 'nullable|string|max:180',
            'city' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'economic_code' => 'nullable|string|max:30',
            'national_id' => 'nullable|string|max:20',
            'active' => 'nullable|boolean',
            'notes' => 'nullable|string',
        ]);
        $data['mobile'] = ContactExcelService::normalizePhone($data['mobile'] ?? '') ?: null;
        $data['active'] = $r->boolean('active', true);
        return $data;
    }

    private function findDuplicate(array $data, ?int $ignoreId = null): ?PartnerCompany
    {
        $q = PartnerCompany::query();
        if ($ignoreId) $q->where('id', '!=', $ignoreId);

        if (!empty($data['national_id'])) {
            $hit = (clone $q)->where('national_id', $data['national_id'])->first();
            if ($hit) return $hit;
        }
        if (!empty($data['economic_code'])) {
            $hit = (clone $q)->where('economic_code', $data['economic_code'])->first();
            if ($hit) return $hit;
        }
        $norm = ContactExcelService::normalizeName($data['name']);
        return (clone $q)->get()->first(fn ($c) => ContactExcelService::normalizeName($c->name) === $norm);
    }
}
