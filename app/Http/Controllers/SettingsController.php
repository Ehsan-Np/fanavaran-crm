<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Services\Branding;
use Illuminate\Http\Request;

/**
 * پنل تنظیمات و شخصی‌سازی جامع سامانه
 *  - هویت شرکت (نام، شعار، نوع)
 *  - لوگوها (علامت / کامل / چاپ / فاوآیکن) با آپلود اختصاصی
 *  - رنگ‌بندی کامل رابط کاربری
 *  - اطلاعات تماس برای چاپ‌ها
 *  - تنظیمات سیستمی (نمایش، صفحه‌بندی، امضای پیامک)
 */
class SettingsController extends Controller
{
    public function index()
    {
        return view('settings.index', [
            'brand' => Branding::all(),
            'defaults' => Branding::DEFAULTS,
            'isCustom' => [
                'logo_icon' => Branding::isCustom('logo_icon'),
                'logo_full' => Branding::isCustom('logo_full'),
                'logo_print' => Branding::isCustom('logo_print'),
                'favicon' => Branding::isCustom('favicon'),
            ],
        ]);
    }

    /** ذخیره هویت و متن‌ها */
    public function saveIdentity(Request $r)
    {
        $r->validate([
            'company_name' => 'required|string|max:120',
            'company_type' => 'nullable|string|max:60',
            'company_slogan' => 'nullable|string|max:150',
            'system_title' => 'nullable|string|max:120',
            'company_address_factory' => 'nullable|string|max:200',
            'company_address_office' => 'nullable|string|max:200',
            'company_phone' => 'nullable|string|max:40',
            'company_website' => 'nullable|string|max:190',
            'sms_footer' => 'nullable|string|max:80',
        ]);
        foreach (['company_name', 'company_type', 'company_slogan', 'system_title',
                  'company_address_factory', 'company_address_office', 'company_phone',
                  'company_website', 'sms_footer'] as $k) {
            Branding::set($k, (string) $r->input($k, ''));
        }
        // همگام‌سازی وب‌سایت با کلید قدیمی (پیامک نمایشگاه)
        if ($r->filled('company_website')) AppSetting::set('company_website', $r->company_website);

        return back()->with('ok', 'هویت شرکت ذخیره شد.');
    }

    /** آپلود لوگوها */
    public function saveLogos(Request $r)
    {
        $r->validate([
            'logo_icon' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096',
            'logo_full' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096',
            'logo_print' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096',
            'favicon' => 'nullable|image|mimes:png,ico,jpg,jpeg|max:1024',
        ]);

        $saved = [];
        foreach (['logo_icon' => 512, 'logo_full' => 1400, 'logo_print' => 512, 'favicon' => 64] as $field => $maxW) {
            if (!$r->hasFile($field)) continue;
            $file = $r->file($field);
            $dir = storage_path('app/public/branding');
            if (!is_dir($dir)) mkdir($dir, 0775, true);

            $name = $field . '-' . time() . '.png';
            $this->resizeToPng($file->getRealPath(), $dir . '/' . $name, $maxW);
            Branding::set($field, 'branding/' . $name);
            $saved[] = $field;
        }

        return back()->with('ok', $saved
            ? 'لوگوهای جدید ذخیره شد: ' . implode('، ', $saved) . ' ✓ (اگر فاوآیکن دیده نشد، کش مرورگر را پاک کنید)'
            : 'فایلی انتخاب نشده بود.');
    }

    /** بازگشت به لوگوی پیش‌فرض */
    public function resetLogo(Request $r)
    {
        $r->validate(['which' => 'required|in:logo_icon,logo_full,logo_print,favicon']);
        Branding::set($r->which, ''); // خالی = پیش‌فرض
        return back()->with('ok', 'به لوگوی پیش‌فرض شرکت بازگشت.');
    }

    /** ذخیره رنگ‌بندی */
    public function saveColors(Request $r)
    {
        $r->validate([
            'color_primary' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'color_primary_dark' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'color_accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'color_bg' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        foreach (['color_primary', 'color_primary_dark', 'color_accent', 'color_bg'] as $k) {
            Branding::set($k, $r->input($k));
        }
        return back()->with('ok', 'رنگ‌بندی سامانه ذخیره شد.');
    }

    /** بازگشت رنگ‌ها به پیش‌فرض */
    public function resetColors()
    {
        foreach (['color_primary', 'color_primary_dark', 'color_accent', 'color_bg'] as $k) {
            Branding::set($k, '');
        }
        return back()->with('ok', 'رنگ‌بندی به حالت پیش‌فرض بازگشت.');
    }

    /** تنظیمات سیستمی */
    public function saveSystem(Request $r)
    {
        $r->validate(['pagination_per_page' => 'required|integer|min:10|max:200']);
        Branding::set('sidebar_show_logo', $r->boolean('sidebar_show_logo') ? '1' : '0');
        Branding::set('login_show_logo', $r->boolean('login_show_logo') ? '1' : '0');
        Branding::set('print_show_logo', $r->boolean('print_show_logo') ? '1' : '0');
        Branding::set('date_show_gregorian', $r->boolean('date_show_gregorian') ? '1' : '0');
        Branding::set('pagination_per_page', (string) $r->pagination_per_page);
        return back()->with('ok', 'تنظیمات سیستمی ذخیره شد.');
    }

    /* ---------------- helpers ---------------- */

    /** تبدیل/کوچک‌سازی تصویر به PNG با حفظ شفافیت */
    private function resizeToPng(string $src, string $dst, int $maxW): void
    {
        $info = getimagesize($src);
        $img = match ($info['mime'] ?? '') {
            'image/png' => imagecreatefrompng($src),
            'image/jpeg' => imagecreatefromjpeg($src),
            'image/webp' => imagecreatefromwebp($src),
            default => imagecreatefromstring(file_get_contents($src)),
        };
        $w = imagesx($img); $h = imagesy($img);
        $scale = min(1, $maxW / $w);
        $nw = max(1, (int) round($w * $scale)); $nh = max(1, (int) round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagepng($out, $dst, 8);
        imagedestroy($img);
        imagedestroy($out);
    }
}
