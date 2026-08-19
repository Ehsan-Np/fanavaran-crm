<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\Request;

/**
 * ═══════════════════════════════════════════════════════════════
 *  مدیریت نقش‌ها و سطوح دسترسی — با چک‌مارک
 * ═══════════════════════════════════════════════════════════════
 *  مدیر سامانه می‌تواند برای هر نقش، دسترسی به هر بخش را با تیک
 *  فعال/غیرفعال کند و نقش‌های جدید با ترکیب دلخواه بسازد.
 */
class RoleController extends Controller
{
    /** فهرست کامل مجوزها — گروه‌بندی‌شده برای نمایش چک‌مارکی */
    public const PERMISSIONS = [
        'منابع انسانی' => [
            'personnel.view' => 'مشاهده پرسنل',
            'personnel.manage' => 'مدیریت پرسنل (ثبت/ویرایش/استخدام)',
            'attendance.view' => 'حضورغیاب، شیفت‌ها، تقویم و GPS مدیریتی',
            'gps.checkin' => 'ثبت حضور GPS (شخصی)',
        ],
        'حقوق و مالی' => [
            'payroll.view' => 'مشاهده حقوق، سنوات، عیدی، تسویه',
            'payroll.manage' => 'محاسبه/ویرایش فیش و تنظیمات حقوق',
            'finance.view' => 'صف واریز حسابداری',
            'finance.manage' => 'ثبت واریز و عملیات مالی',
            'moadian.view' => 'مشاهده صورتحساب‌های سامانه مودیان',
            'moadian.manage' => 'صدور و ارسال صورتحساب به سامانه مودیان',
            'invoices.view' => 'مشاهده فاکتورهای فروش',
            'invoices.manage' => 'صدور و ویرایش فاکتور فروش',
            'pettycash.own' => 'تنخواه شخصی (وب + ربات)',
            'pettycash.manage' => 'مدیریت همه تنخواه‌ها',
        ],
        'قراردادها و اسناد' => [
            'contracts.own' => 'مشاهده قرارداد و فیش خودش',
            'contracts.view' => 'مشاهده همه قراردادها',
            'contracts.manage' => 'ایجاد/ویرایش قراردادها و قالب‌ها',
            'letters.view' => 'مشاهده نامه‌ها',
            'letters.manage' => 'مدیریت نامه‌ها، سربرگ و امضاها',
            'correspondence.own' => 'کارتابل نامه‌های داخلی (ثبت درخواست سیستمی)',
        ],
        'درخواست‌ها' => [
            'requests.own' => 'ثبت درخواست شخصی (مرخصی/وام/مساعده)',
            'requests.approve' => 'تایید/رد درخواست‌ها',
            'requests.manage' => 'مدیریت گردش‌های تایید',
        ],
        'بازرگانی و تولید' => [
            'weighbridge.view' => 'گزارش باسکول و رانندگان',
            'fisherfinance.view' => 'مالی صیادان',
            'commerce.view' => 'مشتریان، تامین، حمل، نمایشگاه',
            'machines.view' => 'دستگاه‌ها و تعمیرات',
            'warehouse.view' => 'انبار و کاردکس',
            'missions.view' => 'ماموریت‌های کاری',
        ],
        'ارتباطات' => [
            'chat.own' => 'گفتگوی آنلاین (چت)',
            'notifications.send' => 'ارسال پیام/پیامک',
            'notifications.manage' => 'مدیریت ربات‌ها و درگاه‌ها',
            'tasks.own' => 'تسک‌های خودش',
            'tasks.manage' => 'مدیریت همه تسک‌ها',
        ],
        'سیستم' => [
            'system.manage' => 'تنظیمات، بک‌آپ، بروزرسانی',
            'users.manage' => 'مدیریت کاربران و نقش‌ها',
        ],
    ];

    /** (v5.12) ماژول‌هایی که ویرایش/حذفشان به‌ازای هر نقش قابل خاموش/روشن است */
    public const EDIT_DELETE_MODULES = [
        'invoices'    => 'فاکتورهای فروش',
        'moadian'     => 'صورتحساب‌های مودیان',
        'shipments'   => 'صورتجلسات حمل',
        'weighbridge' => 'قبض‌های باسکول',
        'customers'   => 'مشتریان',
        'companies'   => 'شرکت‌های همکار/خریدار',
        'fishermen'   => 'صیادان',
        'drivers'     => 'رانندگان',
        'suppliers'   => 'خرید و تامین',
        'expo'        => 'مراجعین نمایشگاه',
        'personnel'   => 'پرونده‌های پرسنلی',
        'users'       => 'کاربران سامانه',
        'bankletter'  => 'نامه‌های بانکی حقوق',
        'ntsw'        => 'پرونده‌های تجارت خارجی',
    ];

    public function index()
    {
        return view('roles.index', [
            'roles' => Role::withCount('users')->orderBy('id')->get(),
            'permissionGroups' => self::PERMISSIONS,
            'editDeleteModules' => self::EDIT_DELETE_MODULES,
        ]);
    }

    public function store(Request $r)
    {
        $r->validate([
            'name' => 'required|string|max:80',
            'key' => 'required|string|max:40|alpha_dash|unique:roles,key',
            'permissions' => 'nullable|array',
        ], [], ['name' => 'نام نقش', 'key' => 'کلید انگلیسی', 'permissions' => 'دسترسی‌ها']);

        Role::create([
            'key' => $r->key,
            'name' => $r->name,
            'permissions' => $r->boolean('full_access') ? ['*'] : array_values((array) $r->input('permissions', [])),
        ]);
        return back()->with('ok', 'نقش «' . $r->name . '» ساخته شد.');
    }

    public function update(Request $r, Role $role)
    {
        $r->validate(['name' => 'required|string|max:80', 'permissions' => 'nullable|array']);

        // گارد: نقش admin همیشه دسترسی کامل می‌ماند (قفل نشدن مدیر پشت در)
        if ($role->key === 'admin') {
            $role->update(['name' => $r->name, 'permissions' => ['*']]);
            return back()->with('ok', 'نقش مدیر همیشه دسترسی کامل دارد — فقط نام به‌روزرسانی شد.');
        }

        $perms = $r->boolean('full_access') ? ['*'] : array_values((array) $r->input('permissions', []));

        /* (v5.12) کلیدهای خاموش‌کردن ویرایش/حذف هر ماژول:
         * چک‌باکس «مجاز» ارسال نشود ← منع صریح '!module.action' به مجوزها اضافه می‌شود.
         * (رفتار پیش‌فرض مجاز است؛ فقط منع‌ها ذخیره می‌شوند تا نقش‌ها ساده بمانند) */
        $allowedEdit = (array) $r->input('allow_edit', []);
        $allowedDelete = (array) $r->input('allow_delete', []);
        foreach (array_keys(self::EDIT_DELETE_MODULES) as $module) {
            if (!in_array($module, $allowedEdit)) $perms[] = '!' . $module . '.edit';
            if (!in_array($module, $allowedDelete)) $perms[] = '!' . $module . '.delete';
        }
        $perms = array_values(array_unique($perms));
        $role->update(['name' => $r->name, 'permissions' => $perms]);
        return back()->with('ok', 'دسترسی‌های نقش «' . $role->name . '» به‌روزرسانی شد — از ورود بعدی کاربرانِ این نقش اعمال می‌شود.');
    }

    public function destroy(Role $role)
    {
        if (in_array($role->key, ['admin', 'staff'])) {
            return back()->with('err', 'نقش‌های پایه (مدیر / پرسنل) قابل حذف نیستند.');
        }
        if ($role->users()->count() > 0) {
            return back()->with('err', 'ابتدا کاربرانِ این نقش را به نقش دیگری منتقل کنید (' . $role->users()->count() . ' کاربر).');
        }
        $role->delete();
        return back()->with('ok', 'نقش حذف شد.');
    }
}
