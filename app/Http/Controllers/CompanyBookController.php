<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;

/**
 * چنددفتری / چندشرکتی (v5.13) —
 * تعریف شرکت‌های متعدد (فن آوران دریا، فرادانه و...) و سوییچ «دفتر فعال»
 * از هدر سامانه؛ داده‌های تجاری جدید (فاکتور/صورتجلسه/NTSW/گفتگو/نامه بانکی)
 * با company_id دفتر فعال ثبت و فهرست‌ها بر همان اساس فیلتر می‌شوند.
 * «شرکت اصلی» = company_id تهی (سازگار کامل با همه داده‌های قبلی).
 */
class CompanyBookController extends Controller
{
    public function index()
    {
        return view('companies-book.index', [
            'companies' => Company::orderBy('id')->get(),
            'activeId' => Company::currentId(),
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:150',
            'legal_name' => 'nullable|string|max:200',
            'national_id' => 'nullable|string|max:14',
            'economic_code' => 'nullable|string|max:20',
        ], [], ['name' => 'نام شرکت']);
        $c = Company::create($d);
        \App\Services\AuditLogger::created($c);
        return back()->with('ok', "شرکت «{$c->name}» تعریف شد — از بالای صفحه می‌توانید دفتر فعال را عوض کنید.");
    }

    public function update(Request $r, Company $company)
    {
        $d = $r->validate([
            'name' => 'required|string|max:150',
            'legal_name' => 'nullable|string|max:200',
            'national_id' => 'nullable|string|max:14',
            'economic_code' => 'nullable|string|max:20',
            'active' => 'nullable|boolean',
        ]);
        $d['active'] = $r->boolean('active');
        $company->update($d);
        return back()->with('ok', 'شرکت ویرایش شد.');
    }

    public function destroy(Company $company)
    {
        // محافظ: اگر داده‌ای به این شرکت متصل است حذف نشود
        foreach (['invoices', 'shipment_reports', 'ntsw_orders', 'ntsw_domestic_docs', 'bank_payroll_letters'] as $tbl) {
            if (\Schema::hasColumn($tbl, 'company_id') && \DB::table($tbl)->where('company_id', $company->id)->exists()) {
                return back()->with('err', "این شرکت داده ثبت‌شده دارد ($tbl) — ابتدا داده‌ها را منتقل یا حذف کنید.");
            }
        }
        if (session('active_company_id') == $company->id) session()->forget('active_company_id');
        $company->delete();
        return back()->with('ok', 'شرکت حذف شد.');
    }

    /** سوییچ دفتر فعال جلسه */
    public function switch(Request $r)
    {
        $id = $r->input('company_id');
        if ($id === '' || $id === null || $id === '0') {
            session()->forget('active_company_id');
            return back()->with('ok', 'دفتر فعال: شرکت اصلی.');
        }
        $c = Company::where('active', 1)->findOrFail((int) $id);
        session(['active_company_id' => $c->id]);
        return back()->with('ok', "دفتر فعال: {$c->name} — اسناد جدید به نام این شرکت ثبت می‌شوند.");
    }
}
