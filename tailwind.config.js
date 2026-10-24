/** پیکربندی Tailwind CSS — سامانه CRM فن آوران دریا (v5.50)
 *  - تمام‌RTL: از خصوصیات منطقی (ms/me/ps/pe) در کلاس‌ها استفاده می‌شود
 *  - رنگ‌ها از CSS Variable برندینگ سامانه خوانده می‌شوند تا «تنظیمات ← رنگ‌ها» کار کند
 *  - خروجی: فایل ایستا public/assets/css/app.css — بدون هیچ CDN و بدون نیاز به node روی هاست
 */
module.exports = {
  content: [
    './resources/views/**/*.blade.php',
    './app/Http/Controllers/**/*.php',
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['Vazirmatn', 'Vazir', 'Tahoma', 'sans-serif'],
      },
      colors: {
        navy: 'var(--navy)',
        'navy-dark': 'var(--navy-dark)',
        'navy-light': 'var(--navy-light)',
        accent: 'var(--accent)',
        muted: 'var(--muted)',
        line: 'var(--border)',
      },
      fontSize: {
        '2xs': ['11px', '1.6'],
      },
    },
  },
  corePlugins: {
    preflight: true,
  },
  plugins: [],
};
