<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Personnel;
use Illuminate\Http\Request;

/**
 * ═══════════════════════════════════════════════════════════════
 *  (v5.24) فرم نامنویسی بیمه تامین اجتماعی — پرسشنامه اولیه نامنویسی
 * ═══════════════════════════════════════════════════════════════
 *
 * بازسازی دقیق «پرسشنامه اولیه نامنویسی (فرم جمع‌آوری اطلاعات کلی بیمه‌شده —
 * فرم شماره یک)» سازمان تامین اجتماعی (tamin.ir/file/file/115100) با همان
 * ساختار بخش‌بندی رسمی:
 *   الف) نوع بیمه‌شده (اصلی/تبعی)
 *   ب) مشخصات هویتی (ردیف‌های ۱ تا ۱۳)
 *   ج) اطلاعات تکمیلی (تحصیلات/نشانی/کدپستی/تلفن/حساب بانکی)
 *   ز) مشخصات کارگاه محل اشتغال (ردیف‌های ۳۰ تا ۳۶)
 *   و) درخواست نامنویسی: امضا + اثر انگشت بیمه‌شده + مهر و امضای کارفرما
 *
 * ⚖ الزام سازمان (بخشنامه نامنویسی غیرحضوری): «فرم باید خوانا و بدون
 * قلم‌خوردگی توسط فرد تکمیل و حاوی امضاء و اثر انگشت بیمه‌شده باشد و
 * کارفرما ضمن تکمیل قسمت مربوطه، آن را امضاء و ممهور به مهر نماید.»
 *
 * دو حالت چاپ:
 *  ▸ خام (blank): بدون عکس/مهر/امضا — برای تکمیل و امضای دستی (قلم‌وکاغذ)
 *  ▸ دیجیتال (digital): عکس ۳×۴ + امضا و اثر انگشت ثبت‌شده پرسنل + مهر
 *    کارگاه به‌صورت تصویری درج می‌شود — خروجی چاپی حاوی همه ارکان الزامی
 *    سازمان (عکس/امضا/اثرانگشت/مهر) است و مانند نسخه اسکن‌شده در سامانه
 *    نامنویسی غیرحضوری کارفرما (eservices.tamin.ir) قابل بارگذاری است.
 */
class InsuranceEnrollmentController extends Controller
{
    /** کلیدهای تنظیمات کارگاه (اطلاعات ثابت فرم) */
    public const SETTING_KEYS = [
        'ins_workshop_code'   => 'شماره کارگاه (کد ۱۰ رقمی)',
        'ins_workshop_name'   => 'نام کارگاه',
        'ins_employer_name'   => 'نام کارفرما',
        'ins_employer_national' => 'شماره ملی کارفرما',            // (v5.26) فرم رسمی
        'ins_workshop_legal_id' => 'شناسه حقوقی کارگاه',           // (v5.26) فرم رسمی
        'ins_workshop_address'=> 'نشانی کارگاه',
        'ins_workshop_phone'  => 'تلفن کارگاه',
        'ins_branch_name'     => 'نام شعبه تامین اجتماعی',
        'ins_branch_code'     => 'کد شعبه',
    ];

    /** صفحه مدیریت: تنظیمات کارگاه + فهرست پرسنل با دکمه چاپ دو حالته */
    public function index(Request $r)
    {
        $settings = [];
        foreach (self::SETTING_KEYS as $k => $label) $settings[$k] = (string) AppSetting::get($k, '');
        $settings['ins_stamp_path'] = (string) AppSetting::get('ins_stamp_path', '');

        $q = Personnel::with(['department', 'jobTitle'])->orderByRaw('CAST(code AS INTEGER) ASC');
        if ($r->filled('search')) {
            $s = $r->search;
            $q->where(fn ($w) => $w->where('first_name', 'like', "%$s%")->orWhere('last_name', 'like', "%$s%")
                ->orWhere('code', 'like', "%$s%")->orWhere('national_code', 'like', "%$s%"));
        }

        return view('insurance-enrollment.index', [
            'settings' => $settings,
            'personnel' => $q->paginate(30)->withQueryString(),
        ]);
    }

    /** ذخیره اطلاعات کارگاه + مهر کارفرما (تصویر) */
    public function saveSettings(Request $r)
    {
        $r->validate([
            'ins_workshop_code' => 'required|string|max:20',
            'ins_workshop_name' => 'required|string|max:180',
            'ins_employer_name' => 'required|string|max:150',
            'ins_employer_national' => 'nullable|string|max:11',
            'ins_workshop_legal_id' => 'nullable|string|max:14',
            'ins_workshop_address' => 'nullable|string|max:400',
            'ins_workshop_phone' => 'nullable|string|max:20',
            'ins_branch_name' => 'nullable|string|max:120',
            'ins_branch_code' => 'nullable|string|max:10',
            'stamp' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ], [], ['ins_workshop_code' => 'شماره کارگاه', 'ins_workshop_name' => 'نام کارگاه',
                'ins_employer_name' => 'نام کارفرما', 'stamp' => 'تصویر مهر کارفرما']);

        foreach (array_keys(self::SETTING_KEYS) as $k) {
            AppSetting::set($k, (string) $r->input($k, ''));
        }
        // مهر کارفرما — خارج از دیسک عمومی (سند حساس)؛ سرو فقط از /media با مجوز
        if ($r->hasFile('stamp')) {
            $old = (string) AppSetting::get('ins_stamp_path', '');
            if ($old) @unlink(storage_path('app/' . $old));
            AppSetting::set('ins_stamp_path', $r->file('stamp')->store('biometric', 'local'));
        }
        return back()->with('ok', 'اطلاعات کارگاه برای فرم نامنویسی بیمه ذخیره شد — حالا برای هر پرسنل با یک کلیک فرم چاپ کنید.');
    }

    /**
     * چاپ فرم نامنویسی یک پرسنل.
     * mode=blank  → فرم خام (بدون عکس/مهر/امضا — امضای دستی)
     * mode=digital → با عکس ۳×۴ + امضا/اثرانگشت ثبت‌شده + مهر کارگاه (دیجیتال)
     */
    public function printForm(Request $r, Personnel $person)
    {
        $mode = $r->input('mode', 'blank') === 'digital' ? 'digital' : 'blank';
        $person->load(['department', 'jobTitle']);

        $ws = [];
        foreach (array_keys(self::SETTING_KEYS) as $k) $ws[$k] = (string) AppSetting::get($k, '');
        $ws['stamp_path'] = (string) AppSetting::get('ins_stamp_path', '');

        // در حالت دیجیتال، ارکان الزامی سازمان باید موجود باشند — هشدار شفاف
        $missing = [];
        if ($mode === 'digital') {
            if (!$person->photo_path) $missing[] = 'عکس پرسنلی ۳×۴ (از پروفایل پرسنل بارگذاری کنید)';
            if (!$person->signature_image) $missing[] = 'تصویر امضای پرسنل (پروفایل ← نمونه امضا)';
            if (!$person->fingerprint_image) $missing[] = 'تصویر اثر انگشت پرسنل (الزام سازمان برای بیمه‌شده اصلی)';
            if (!$ws['stamp_path']) $missing[] = 'تصویر مهر کارفرما (تنظیمات فرم نامنویسی)';
        }

        return view('insurance-enrollment.print', [
            'p' => $person,
            'ws' => $ws,
            'mode' => $mode,
            'missing' => $missing,
        ]);
    }

    /**
     * (v5.26) تولید خانه‌های حرف‌به‌حرف فرم رسمی — متن در خانه‌ها، خانه‌های خالی «خط تیره»:
     *  boxes('احسان', 15) → [ا][ح][س][ا][ن][—][—]...[—]
     * برای اعداد (کد ملی/کدپستی/حساب) رقم‌به‌رقم؛ فاصله‌ی وسط نام خانوادگی حذف می‌شود
     * (مطابق الگوی درخواستی: «ن ا د ر ی پ ن ا ه»).
     */
    public static function boxes(?string $text, int $count, bool $ltr = false): string
    {
        $text = trim((string) $text);
        $chars = [];
        if ($text !== '') {
            // حذف فاصله‌ها — هر حرف یک خانه
            $clean = preg_replace('/\s+/u', '', $text);
            $chars = preg_split('//u', $clean, -1, PREG_SPLIT_NO_EMPTY);
        }
        $cells = '';
        for ($i = 0; $i < $count; $i++) {
            $ch = $chars[$i] ?? null;
            $cells .= '<span class="bx">' . ($ch !== null ? e($ch) : '<i>—</i>') . '</span>';
        }
        // اگر متن بلندتر از تعداد خانه بود، از آخر بریده می‌شود (ظرفیت فرم رسمی)
        return '<span class="bxrow' . ($ltr ? ' ltr' : '') . '">' . $cells . '</span>';
    }
}
