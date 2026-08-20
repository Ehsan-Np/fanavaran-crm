<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="{{ \App\Services\Branding::get('color_primary') }}">
<title>@yield('title', 'داشبورد') | CRM {{ \App\Services\Branding::get('company_name') }}</title>
<link rel="icon" type="image/png" href="{{ \App\Services\Branding::faviconUrl() }}">
{{-- PWA: نصب روی صفحه اصلی گوشی (v5.16) --}}
<link rel="manifest" href="/manifest.webmanifest">
<link rel="apple-touch-icon" href="/pwa-icon-192.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="CRM دریا">
<style>
  @font-face { font-family: 'Vazir'; src: local('Vazirmatn'), local('Tahoma'); }
  :root {
    --navy: {{ \App\Services\Branding::get('color_primary') }}; --navy-dark: {{ \App\Services\Branding::get('color_primary_dark') }}; --navy-light: #2c5282;
    --accent: {{ \App\Services\Branding::get('color_accent') }}; --bg: {{ \App\Services\Branding::get('color_bg') }}; --card: #ffffff; --border: #e2e8f0;
    --text: #1a202c; --muted: #718096; --green: #276749; --red: #c53030;
  }
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Vazirmatn, Vazir, Tahoma, sans-serif; }
  body { background: var(--bg); color: var(--text); font-size: 14px; }
  /* آیکون‌های ایموجی (🗄🗑 و...) با فونت رنگی سیستم و اندازه یکنواخت رندر شوند */
  .emoji, .icon-emoji { font-family: "Segoe UI Emoji", "Noto Color Emoji", "Apple Color Emoji", sans-serif; font-size: 1.15em; line-height: 1; vertical-align: -0.1em; }
  button .emoji { font-size: 1.2em; }
  .layout { display: flex; min-height: 100vh; }

  /* ---------- Sidebar ---------- */
  .sidebar { width: 250px; background: var(--navy); color: #fff; flex-shrink: 0; display: flex; flex-direction: column; }
  .brand { padding: 22px 20px; border-bottom: 1px solid rgba(255,255,255,.12); }
  .brand h1 { font-size: 17px; font-weight: 700; }
  .brand span { font-size: 11px; color: #a7bcd6; display: block; margin-top: 4px; }
  .nav { padding: 12px 0; flex: 1; }
  .nav a { display: flex; align-items: center; gap: 10px; padding: 11px 20px; color: #cbd8e8; text-decoration: none; font-size: 13.5px; border-right: 3px solid transparent; transition: all .15s; }
  .nav a:hover { background: rgba(255,255,255,.06); color: #fff; }
  .nav a.active { background: rgba(255,255,255,.1); color: #fff; border-right-color: var(--accent); }
  .nav .sep { padding: 14px 20px 6px; font-size: 11px; color: #7d93af; letter-spacing: .5px; }
  /* ═══ منوی آبشاری (آکاردئونی) ═══ */
  .nav details { border-bottom: 1px solid rgba(255,255,255,.04); }
  .nav summary { display: flex; align-items: center; gap: 10px; padding: 12px 20px; color: #dbe6f3; font-size: 13.5px; font-weight: 700; cursor: pointer; list-style: none; user-select: none; transition: all .15s; }
  .nav summary::-webkit-details-marker { display: none; }
  .nav summary:hover { background: rgba(255,255,255,.06); color: #fff; }
  .nav summary .chev { margin-right: auto; font-size: 10px; color: #7d93af; transition: transform .2s; }
  .nav details[open] summary .chev { transform: rotate(90deg); }
  .nav details[open] summary { color: #fff; background: rgba(255,255,255,.04); }
  .nav details .sub { background: rgba(0,0,0,.14); }
  .nav details .sub a { padding: 9px 20px 9px 14px; padding-right: 34px; font-size: 12.5px; }
  .nav details.has-active summary { color: var(--accent); }
  .sidebar .foot { padding: 14px 20px; font-size: 11px; color: #7d93af; border-top: 1px solid rgba(255,255,255,.12); }

  /* ---------- Main ---------- */
  .main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
  .topbar { background: var(--card); border-bottom: 1px solid var(--border); padding: 14px 26px; display: flex; justify-content: space-between; align-items: center; }
  .topbar h2 { font-size: 16px; color: var(--navy); }
  .topbar .date { font-size: 12.5px; color: var(--muted); }
  .content { padding: 24px 26px; }

  /* ---------- Components ---------- */
  .card { background: var(--card); border: 1px solid var(--border); border-radius: 8px; margin-bottom: 20px; }
  .card-h { padding: 14px 18px; border-bottom: 1px solid var(--border); font-weight: 700; font-size: 14px; color: var(--navy); display: flex; justify-content: space-between; align-items: center; }
  .card-b { padding: 18px; }
  .grid { display: grid; gap: 14px; }
  .g4 { grid-template-columns: repeat(4, 1fr); } .g3 { grid-template-columns: repeat(3, 1fr); } .g2 { grid-template-columns: repeat(2, 1fr); }
  @media (max-width: 1100px) { .g4 { grid-template-columns: repeat(2,1fr); } .g3 { grid-template-columns: 1fr; } }

  .stat { background: var(--card); border: 1px solid var(--border); border-radius: 8px; padding: 18px; }
  .stat .num { font-size: 26px; font-weight: 800; color: var(--navy); }
  .stat .lbl { font-size: 12.5px; color: var(--muted); margin-top: 4px; }
  .stat.gold { border-top: 3px solid var(--accent); }

  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  th { background: #f8fafc; color: var(--navy); font-weight: 700; padding: 10px 12px; border-bottom: 2px solid var(--border); text-align: right; white-space: nowrap; }
  td { padding: 9px 12px; border-bottom: 1px solid var(--border); }
  tr:hover td { background: #fafbfd; }

  .btn { display: inline-block; padding: 8px 18px; border-radius: 6px; border: none; cursor: pointer; font-size: 13px; text-decoration: none; font-family: inherit; }
  .btn-primary { background: var(--navy); color: #fff; } .btn-primary:hover { background: var(--navy-light); }
  .btn-gold { background: var(--accent); color: #1a202c; font-weight: 700; }
  .btn-outline { background: #fff; border: 1px solid var(--border); color: var(--navy); }
  .btn-danger { background: #fff; border: 1px solid #feb2b2; color: var(--red); }
  .btn-sm { padding: 5px 12px; font-size: 12px; }

  label { display: block; font-size: 12.5px; color: var(--muted); margin-bottom: 5px; font-weight: 600; }
  input, select, textarea { width: 100%; padding: 9px 12px; border: 1px solid var(--border); border-radius: 6px; font-family: inherit; font-size: 13px; background: #fff; }
  /* (v5.14) راست‌چین کامل selectها و گزینه‌ها در همه مرورگرها — رفع خالی‌ماندن سمت راست منوی آبشاری */
  select { direction: rtl; text-align: right; text-align-last: right; }
  select option { direction: rtl; text-align: right; }
  /* (v5.22) رفع سراسری مشکل نمایش منوهای کشویی:
     ① ظاهر بومی مرورگر با فلش اختصاصی RTL جایگزین می‌شود (iOS/Safari گاهی متن را می‌بُرید)
     ② حداقل ارتفاع لمسی و رنگ پس‌زمینه صریح برای حالت تاریک اندروید
     ③ گزینه‌ها با پس‌زمینه سفید و متن تیره — رفع «گزینه نامرئی» در برخی مرورگرها */
  select {
    -webkit-appearance: none; -moz-appearance: none; appearance: none;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' fill='none' stroke='%23475569' stroke-width='2' stroke-linecap='round'/%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: left 12px center; background-size: 12px 8px;
    padding-left: 32px; min-height: 38px; color: #0f172a; cursor: pointer;
  }
  select option { background: #fff; color: #0f172a; }
  select:disabled { opacity: .55; cursor: not-allowed; }
  input:focus, select:focus, textarea:focus { outline: 2px solid rgba(30,58,95,.25); border-color: var(--navy); }
  .frm { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
  .frm .full { grid-column: 1 / -1; }
  @media (max-width: 900px) { .frm { grid-template-columns: 1fr; } }

  .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 600; }
  .b-green { background: #e6f4ea; color: var(--green); } .b-red { background: #fde8e8; color: var(--red); }
  .b-blue { background: #e8f0fb; color: var(--navy-light); } .b-gray { background: #edf2f7; color: var(--muted); }
  .b-gold { background: #faf3d9; color: #8a6d0b; }

  .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 18px; font-size: 13.5px; }
  .alert-ok { background: #e6f4ea; color: var(--green); border: 1px solid #b7dfc2; }
  .alert-err { background: #fde8e8; color: var(--red); border: 1px solid #f5b5b5; }

  .money { font-variant-numeric: tabular-nums; direction: ltr; text-align: left; }
  .pagination { display: flex; gap: 6px; margin-top: 14px; flex-wrap: wrap; } 
  .pagination a, .pagination span { padding: 6px 12px; border: 1px solid var(--border); border-radius: 5px; text-decoration: none; color: var(--navy); font-size: 13px;}
  .toolbar { display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; }

  /* ---------- جدول‌های اسکرول‌پذیر (همه جدول‌ها خودکار wrap می‌شوند) ---------- */
  .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; max-width: 100%; }
  .table-wrap table { min-width: max-content; }

  /* ---------- هدر موبایل و دکمه همبرگری ---------- */
  .mtop { display: none; }
  .backdrop { display: none; }

  /* ═══════════════════ RESPONSIVE — تبلت ═══════════════════ */
  @media (max-width: 1280px) {
    .sidebar { width: 225px; }
    .content { padding: 18px 16px; }
    .topbar { padding: 12px 16px; }
  }

  /* ═══════════════════ RESPONSIVE — موبایل و تبلت کوچک ═══════════════════ */
  @media (max-width: 1024px) {
    body { font-size: 13.5px; }

    /* سایدبار → کشویی از راست (off-canvas) */
    .layout { display: block; }
    .sidebar {
      position: fixed; top: 0; right: 0; bottom: 0; z-index: 90;
      width: min(300px, 85vw); height: 100dvh;
      transform: translateX(100%); transition: transform .25s ease;
      overflow-y: auto; overscroll-behavior: contain; box-shadow: -8px 0 32px rgba(0,0,0,.35);
    }
    body.menu-open .sidebar { transform: translateX(0); }
    .sidebar .nav { overflow-y: visible; }
    .nav a { padding: 13px 20px; font-size: 14px; min-height: 44px; } /* هدف لمسی ≥44px */

    .backdrop {
      display: block; position: fixed; inset: 0; z-index: 80;
      background: rgba(10,20,35,.55); opacity: 0; pointer-events: none; transition: opacity .25s;
    }
    body.menu-open .backdrop { opacity: 1; pointer-events: auto; }
    body.menu-open { overflow: hidden; }

    /* هدر موبایل ثابت */
    .mtop {
      display: flex; position: sticky; top: 0; z-index: 70;
      background: var(--navy); color: #fff; padding: 10px 14px;
      align-items: center; gap: 12px; box-shadow: 0 2px 10px rgba(0,0,0,.18);
    }
    .mtop .burger {
      background: rgba(255,255,255,.12); border: none; color: #fff; border-radius: 8px;
      width: 42px; height: 42px; font-size: 20px; cursor: pointer; flex-shrink: 0;
      display: flex; align-items: center; justify-content: center;
    }
    .mtop img { width: 34px; height: 34px; object-fit: contain; }
    .mtop .t { flex: 1; min-width: 0; }
    .mtop .t b { display: block; font-size: 13.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .mtop .t small { font-size: 10px; color: #a7bcd6; }

    .topbar { position: static; }
    .topbar h2 { font-size: 15px; }
    .topbar .date { display: none; } /* تاریخ در فوتر منو هست */

    .main { min-height: calc(100dvh - 62px); }
    .content { padding: 12px 10px 32px; }

    /* گرید‌ها و چیدمان دو ستونه ← تک‌ستونه (بازنویسی style های inline) */
    .grid.g2, .grid.g3 { grid-template-columns: 1fr !important; }
    .grid.g4, .g4 { grid-template-columns: repeat(2, 1fr) !important; } /* آمار: ۲ در ردیف */
    .frm { grid-template-columns: 1fr !important; }

    /* (v5.6) پوشش کامل: هر گرید ستون-ثابت px (مثل 380px 1fr یا 1fr 400px)
       در تبلت/موبایل تک‌ستونه می‌شود — بدون دست‌زدن به گریدهای auto-fill */
    div[style*="px 1fr"], div[style*="1fr 300px"], div[style*="1fr 320px"],
    div[style*="1fr 340px"], div[style*="1fr 360px"], div[style*="1fr 380px"],
    div[style*="1fr 400px"], div[style*="1fr 420px"] { grid-template-columns: 1fr !important; }

    .card { border-radius: 10px; margin-bottom: 14px; }
    .card-h { padding: 12px 14px; font-size: 13.5px; flex-wrap: wrap; gap: 8px; }
    .card-b { padding: 13px; }

    /* دکمه‌ها: هدف لمسی بزرگ‌تر */
    .btn { padding: 10px 16px; min-height: 42px; display: inline-flex; align-items: center; justify-content: center; }
    .btn-sm { padding: 8px 12px; min-height: 38px; font-size: 12px; }
    .toolbar { gap: 8px; }
    .toolbar > * { flex: 1 1 auto; }
    .toolbar form { width: 100%; }

    /* جلوگیری از زوم خودکار iOS: فونت ورودی ≥16px */
    input, select, textarea { font-size: 16px; padding: 11px 13px; min-height: 44px; border-radius: 8px; }
    textarea { min-height: 80px; }
    label { font-size: 12px; }
    input[type="checkbox"], input[type="radio"] { min-height: auto; width: 20px; height: 20px; }
    input[type="color"] { min-height: 44px; }
    input[type="file"] { min-height: auto; font-size: 13px; }

    th, td { padding: 10px 10px; font-size: 12.5px; }

    /* (v5.6) هر جدول داخل بدنه کارت: اسکرول افقی نرم به‌جای بیرون‌زدگی از صفحه */
    .card-b { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .card-b > table { min-width: max-content; }

    .stat { padding: 13px; }
    .stat .num { font-size: 21px; }
    .stat .lbl { font-size: 11px; }

    .alert { font-size: 13px; padding: 11px 13px; }
    .badge { font-size: 11px; }

    /* (v5.6) هر عنصر با width ثابت inline (مودال/کارت/ورودی) در موبایل از صفحه بیرون نمی‌زند */
    .card[style*="width:"], form[style*="width:"], div[style*="max-width:"] > .card { max-width: 100% !important; }
    input[style*="width:"], select[style*="width:"] { max-width: 100%; }
    img { max-width: 100%; height: auto; }
  }

  /* ═══════════════════ RESPONSIVE — موبایل کوچک ═══════════════════ */
  @media (max-width: 600px) {
    .grid.g4, .g4 { grid-template-columns: 1fr 1fr !important; gap: 8px !important; }

    /* ردیف‌های فرم دوستونه inline ← تک‌ستونه (فقط الگوهای فرم، نه تقویم‌ها) */
    div[style*="1fr 1fr"], div[style*="2fr 1fr"], div[style*="1fr 2fr"],
    div[style*="360px 1fr"], div[style*="380px 1fr"], div[style*="400px 1fr"],
    div[style*="420px 1fr"], div[style*="430px 1fr"], div[style*="440px 1fr"], div[style*="460px 1fr"],
    div[style*="1fr 300px"], div[style*="1fr 360px"], div[style*="1fr 380px"],
    div[style*="1fr 400px"], div[style*="1fr 420px"], div[style*="30px 2fr"] {
      grid-template-columns: 1fr !important;
    }
    div[style*="repeat(3"], div[style*="repeat(4"], div[style*="repeat(5"] {
      grid-template-columns: repeat(2, 1fr) !important;
    }

    /* مودال‌ها: تمام‌عرض با اسکرول داخلی */
    div[id$="Modal"] { align-items: flex-start !important; padding: 12px 0; overflow-y: auto !important; }
    div[id$="Modal"] > .card { width: 94vw !important; max-width: 94vw !important; margin: 8px auto !important; max-height: none; }

    /* جدول‌ها فشرده‌تر */
    th, td { padding: 8px 8px; font-size: 12px; }
    .btn-sm { padding: 7px 10px; min-height: 36px; font-size: 11.5px; }

    /* فرم‌های جستجوی card-h در موبایل تمام‌عرض */
    .card-h form { display: flex !important; flex-wrap: wrap; gap: 6px; width: 100%; }
    .card-h form input, .card-h form select { width: 100% !important; min-width: 0 !important; }
    .card-h form button { flex: 1; }

    /* iframe و تصاویر */
    img, video, iframe { max-width: 100%; height: auto; }
    pre { max-width: 100%; overflow-x: auto; }
  }

  /* چاپ: هدر موبایل و سایدبار حذف */
  @media print {
    .mtop, .sidebar, .backdrop, .topbar { display: none !important; }
    .content { padding: 0; }
  }
</style>
</head>
<body>
{{-- هدر موبایل (فقط زیر 1024px دیده می‌شود) --}}
<header class="mtop">
  <button type="button" class="burger" onclick="toggleMenu()" aria-label="منو">☰</button>
  @if(\App\Services\Branding::get('sidebar_show_logo') === '1')
  <img src="{{ \App\Services\Branding::logoUrl('icon') }}" alt="لوگو">
  @endif
  <div class="t">
    <b>@yield('title', 'داشبورد')</b>
    <small>{{ \App\Services\Branding::get('company_name') }} — {{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</small>
  </div>
  <a href="{{ route('global.search') }}" style="color:#fff;font-size:18px;text-decoration:none;padding:4px 8px" title="جستجوی سراسری">🔍</a>
</header>
<div class="backdrop" onclick="toggleMenu(false)"></div>

<div class="layout">
  <aside class="sidebar">
    <div class="brand" style="display:flex;gap:10px;align-items:center">
      @if(\App\Services\Branding::get('sidebar_show_logo') === '1')
      <img src="{{ \App\Services\Branding::logoUrl('icon') }}" alt="لوگو" style="width:44px;height:44px;object-fit:contain;flex-shrink:0">
      @endif
      <div>
        <h1 style="font-size:15px">{{ \App\Services\Branding::get('company_name') }}</h1>
        <span>{{ \App\Services\Branding::get('system_title') }}</span>
      </div>
    </div>
    <nav class="nav">
      <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">📊 داشبورد</a>
      <a href="{{ route('chat.index') }}" class="{{ request()->routeIs('chat.index') || request()->routeIs('chat.show') ? 'active' : '' }}" style="background:linear-gradient(90deg,rgba(201,162,39,.14),transparent);border-radius:8px">💬 گفتگوی آنلاین (چت)</a>
      <a href="{{ route('notes.index') }}" class="{{ request()->routeIs('notes.*') ? 'active' : '' }}">📝 کارهای روزانه و یادداشت‌ها</a>
      <a href="{{ route('my.contracts') }}" class="{{ request()->routeIs('my.contracts*') ? 'active' : '' }}">📄 قراردادهای من</a>
      <a href="{{ route('my.payslips') }}" class="{{ request()->routeIs('my.payslips*') ? 'active' : '' }}">💵 فیش‌های حقوقی من</a>
      <a href="{{ route('certificates.index') }}" class="{{ request()->routeIs('certificates.*') ? 'active' : '' }}">📜 گواهی اشتغال به کار</a>

      @php
        /* هر آیتم: [route, pattern, label, permission]
           آیتم فقط وقتی نمایش داده می‌شود که کاربر مجوزش را داشته باشد.
           admin (*) همه را می‌بیند. */
        $menuGroups = [
          ['id' => 'hr', 'icon' => '👥', 'title' => 'منابع انسانی', 'items' => [
            ['personnel.index', 'personnel.*', '👥 پرسنل', 'personnel.view'],
            ['jobdesc.index', 'jobdesc.*', '📋 شرح وظایف', null],
            ['hrpro.reviews', 'hrpro.reviews*', '⭐ ارزیابی عملکرد', 'personnel.view'],
            ['hrpro.trainings', 'hrpro.trainings', '🎓 آموزش و گواهینامه‌ها', 'personnel.view'],
            ['hrpro.orgchart', 'hrpro.orgchart', '🗂 چارت سازمانی', 'personnel.view'],
            ['shifts.index', 'shifts.*', '🕐 الگوهای شیفت', 'attendance.view'],
            ['roster.index', 'roster.*', '📆 جدول شیفت‌بندی ماهانه', 'attendance.view'],
            ['attendance.index', 'attendance.*', '📋 حضور و غیاب', 'attendance.view'],
            ['holidays.index', 'holidays.*', '📅 تقویم و تعطیلات', 'attendance.view'],
            ['insurance-enrollment.index', 'insurance-enrollment.*', '🪪 فرم نامنویسی بیمه ت.اجتماعی', 'personnel.view'],
            ['gps.checkin', 'gps.checkin', '📍 ثبت حضور GPS', 'gps.checkin'],
            ['gps.sites', 'gps.sites', '🗺 سایت‌های کاری (ژئوفنس)', 'attendance.view'],
            ['gps.log', 'gps.log', '🛰 گزارش ترددهای GPS', 'attendance.view'],
            ['recruitment.positions', 'recruitment.positions*', '💼 استخدام — موقعیت‌ها', 'personnel.manage'],
            ['recruitment.applications', 'recruitment.applications*', '📋 بانک رزومه‌ها', 'personnel.manage'],
          ]],
          ['id' => 'fin', 'icon' => '💰', 'title' => 'حقوق و مالی', 'items' => [
            ['payroll.index', 'payroll.index|payroll.show', '💰 حقوق و دستمزد', 'payroll.view'],
            ['payroll.settings', 'payroll.settings', '⚙️ تنظیمات حقوق', 'payroll.manage'],
            ['personnel.allowance-types', 'personnel.allowance-types', '🗂 بانک انواع مزایای مزدی', 'payroll.manage'],
            ['payroll.child-allowance', 'payroll.child-allowance', '👶 کنترل حق اولاد (ماده ۸۶)', 'payroll.view'],
            ['payroll.legal', 'payroll.legal', '🏛 گزارش‌های قانونی (بیمه/مالیات)', 'payroll.view'],
            ['payroll.legal.quarterly', 'payroll.legal.quarterly', '🧾 معاملات فصلی م۱۶۹ + VAT', 'payroll.view'],
            ['gl.index', 'gl.*', '📒 حسابداری (دفتر روزنامه/کل)', 'finance.view'],
            ['bankfinance.index', 'bankfinance.*', '🏦 درون‌ریزی صورتحساب بانکی', 'finance.view'],
            ['cheques.index', 'cheques.*', '🧾 مدیریت چک‌ها', 'finance.view'],
            ['financepro.reconcile', 'financepro.reconcile', '🔄 تطبیق بانکی (مغایرت‌گیری)', 'finance.view'],
            ['financepro.statements', 'financepro.statements', '📈 سود و زیان + ترازنامه', 'finance.view'],
            ['financepro.assets', 'financepro.assets', '🏗 اموال و استهلاک (م۱۴۹)', 'finance.view'],
            ['financepro.budgets', 'financepro.budgets', '💰 بودجه‌بندی سرفصل‌ها', 'finance.view'],
            ['bi.index', 'bi.*', '📈 هوش تجاری و پیش‌بینی', 'finance.view'],
            ['bankletter.index', 'bankletter.*', '🏦 نامه بانکی واریز حقوق', 'payroll.view'],
            ['payroll.integrity', 'payroll.integrity', '🛡 سلامت مالی (یکپارچگی)', 'payroll.view'],
            ['eydi.index', 'eydi.*', '🎁 عیدی و حق سنوات', 'payroll.view'],
            ['seniority.index', 'seniority.*', '💼 سنوات (سوابق بیمه)', 'payroll.view'],
            ['settlements.index', 'settlements.*', '🧾 فیش تسویه حساب', 'payroll.view'],
            ['contracts.index', 'contracts.index|contracts.show', '📝 قراردادها و امضا', 'contracts.view'],
            ['contracts.templates', 'contracts.templates', '📑 قالب‌های قرارداد', 'contracts.manage'],
            ['missions.index', 'missions.*', '🚗 ماموریت‌های کاری', 'missions.view'],
          ]],
          ['id' => 'req', 'icon' => '🔀', 'title' => 'درخواست‌ها و گردش کار', 'items' => [
            ['requests.leaves', 'requests.leaves', '🏖 درخواست مرخصی', 'requests.own'],
            ['requests.advances', 'requests.advances', '💵 درخواست مساعده', 'requests.own'],
            ['requests.loans', 'requests.loans', '🏦 درخواست وام', 'requests.own'],
            ['requests.flows', 'requests.flows', '🔀 گردش‌های تایید', 'requests.manage'],
            ['finance.queue', 'finance.*', '🧾 صف واریز حسابداری', 'finance.view'],
            ['pettycash.index', 'pettycash.*', '💼 تنخواه‌گردان', 'pettycash.own'],
          ]],
          /* نسخه ۵.۵: تفکیک «باسکول و بازرگانی» به ۳ گروه مستقل و خلوت */
          ['id' => 'scale', 'icon' => '⚖️', 'title' => 'باسکول و توزین', 'items' => [
            ['weighbridge.index', 'weighbridge.*', '⚖️ گزارش باسکول', 'weighbridge.view'],
            ['drivers.index', 'drivers.*', '🚛 رانندگان', 'weighbridge.view'],
            ['fisherfinance.compare', 'fisherfinance.compare', '📈 آمار مقایسه‌ای تناژ', 'fisherfinance.view'],
          ]],
          ['id' => 'prod', 'icon' => '🏭', 'title' => 'تولید کارخانه', 'items' => [
            ['production.index', 'production.*', '🏭 بچ‌های تولید و راندمان', 'commerce.view'],
            ['hrpro.hse', 'hrpro.hse', '🦺 HSE — ایمنی و حوادث', 'personnel.view'],
            ['tv.index', 'tv.*', '📺 داشبورد TV سالن', null],
          ]],
          ['id' => 'fisher', 'icon' => '🎣', 'title' => 'صیادان و پرداخت‌ها', 'items' => [
            ['fishermen.index', 'fishermen.*', '🎣 صیادان', 'fisherfinance.view'],
            ['fisherfinance.payments', 'fisherfinance.payments', '💰 واریزی صیادان', 'fisherfinance.view'],
            ['fisherfinance.sms', 'fisherfinance.sms', '📲 مانیتور پیامک بانکی', 'fisherfinance.view'],
            ['fisherfinance.statement', 'fisherfinance.statement', '🧮 صورتحساب معلق صیاد', 'fisherfinance.view'],
            ['fisherfinance.monthly', 'fisherfinance.monthly', '📊 بستانکاری ماهانه', 'fisherfinance.view'],
            ['fisherfinance.annual', 'fisherfinance.annual', '📆 گزارش سالانه + تسویه چاپی', 'fisherfinance.view'],
            ['partyfinance.prices', 'partyfinance.*', '💹 نرخ‌های بازه‌ای (ماهی/کرایه)', 'fisherfinance.view'],
          ]],
          ['id' => 'biz', 'icon' => '🛒', 'title' => 'بازرگانی و فروش', 'items' => [
            ['ntsw.index', 'ntsw.index|ntsw.show', '🌐 سامانه جامع تجارت (NTSW)', 'commerce.view'],
            ['ntsw.domestic.index', 'ntsw.domestic.*', '🏪 تجارت داخلی NTSW', 'commerce.view'],
            ['sales.index', 'sales.index|sales.show', '🎯 قیف فروش (سرنخ‌ها)', 'commerce.view'],
            ['sales.proformas', 'sales.proformas*', '📄 پیش‌فاکتورها', 'commerce.view'],
            ['customers.index', 'customers.*', '🛒 مشتریان', 'commerce.view'],
            ['cthreads.index', 'cthreads.*', '💬 صندوق گفتگوی مشتریان', 'commerce.view'],
            ['shipments.index', 'shipments.*', '🚚 صورتجلسات حمل', 'commerce.view'],
            ['companies.index', 'companies.*', '🏢 شرکت‌های همکار', 'commerce.view'],
            ['expo.index', 'expo.*', '🎪 مراجعین نمایشگاه', 'commerce.view'],
            ['suppliers.index', 'suppliers.*', '🛠 خرید و تامین', 'commerce.view'],
          ]],
          ['id' => 'letters', 'icon' => '✉️', 'title' => 'نامه‌نگاری اداری', 'items' => [
            ['correspondence.index', 'correspondence.*', '📥 کارتابل نامه‌های داخلی', 'correspondence.own'],
            ['letters.index', 'letters.index|letters.show', '✉️ نامه‌های رسمی (سربرگ‌دار)', 'letters.view'],
            ['letters.letterheads', 'letters.letterheads', '📄 سربرگ‌ها و مختصات چاپ', 'letters.manage'],
            ['letters.signatures', 'letters.signatures', '🖋 امضاهای دیجیتال', 'letters.manage'],
            ['securesign.index', 'securesign.*', '🔏 امضای مطمئن (م۱۰)', null],
          ]],
          ['id' => 'moadian', 'icon' => '🧾', 'title' => 'فاکتور و سامانه مودیان', 'items' => [
            ['invoices.index', 'invoices.*', '🧾 فاکتورهای فروش (معمولی/رسمی)', 'invoices.view'],
            ['moadian.index', 'moadian.index|moadian.show', '📡 صورتحساب‌های الکترونیکی مودیان', 'moadian.view'],
            ['moadian.settings', 'moadian.settings', '🔐 تنظیمات اتصال و کلیدها', 'moadian.manage'],
          ]],
          ['id' => 'tech', 'icon' => '🏭', 'title' => 'فنی و انبار', 'items' => [
            ['machines.index', 'machines.*', '🏭 دستگاه‌ها و تعمیرات', 'machines.view'],
            ['warehouse.index', 'warehouse.index|warehouse.show', '📦 انبار', 'warehouse.view'],
            ['warehouse.transactions', 'warehouse.transactions', '📑 کاردکس انبار', 'warehouse.view'],
          ]],
          ['id' => 'notif', 'icon' => '📨', 'title' => 'اطلاع‌رسانی', 'items' => [
            ['messengers.index', 'messengers.*', '🌐 پیام‌رسان‌ها (وب + پروکسی)', null],
            ['notifications.compose', 'notifications.compose', '📨 ارسال پیام', 'notifications.send'],
            ['notifications.log', 'notifications.log', '📊 گزارش ارسال‌ها', 'notifications.send'],
            ['notifications.bots', 'notifications.bots', '🤖 عضویت ربات‌ها', 'notifications.manage'],
            ['bot-status.index', 'bot-status.*', '📡 وضعیت ربات‌ها', 'notifications.manage'],
            ['notifications.templates', 'notifications.templates', '📄 قالب‌های پیام', 'notifications.manage'],
            ['notifications.settings', 'notifications.settings', '🔌 درگاه‌های ارسال', 'notifications.manage'],
          ]],
          ['id' => 'collab', 'icon' => '✅', 'title' => 'همکاری و تسک‌ها', 'items' => [
            ['tasks.index', 'tasks.*', '✅ مدیریت تسک‌ها', 'tasks.own'],
            ['chat.settings', 'chat.settings', '🎛 تنظیمات آپلود چت', 'system.manage'],
          ]],
          ['id' => 'sys', 'icon' => '⚙️', 'title' => 'سیستم', 'items' => [
            ['companybook.index', 'companybook.*', '🏢 چنددفتری (شرکت‌ها)', 'system.manage'],
            ['datastores.index', 'datastores.*', '🗄 دیتابیس‌های جانبی', 'system.manage'],
            ['roles.index', 'roles.*', '🔐 نقش‌ها و سطوح دسترسی', 'users.manage'],
            ['settings.index', 'settings.*', '🎨 تنظیمات و شخصی‌سازی', 'system.manage'],
            ['backups.index', 'backups.*', '🗄️ بک‌آپ‌گیری', 'system.manage'],
            ['updates.index', 'updates.*', '⬆ بروزرسانی سامانه', 'system.manage'],
            ['reports.builder', 'reports.*', '📊 گزارش‌ساز دلخواه', null],
            ['security.index', 'security.*', '🔐 امنیت حساب (2FA)', null],
            ['profile', 'profile', '👤 پروفایل و رمز عبور', null],
          ]],
        ];

        /* فیلتر بر اساس مجوز کاربر: آیتم بدون مجوز حذف؛ گروه خالی حذف */
        $userCan = fn ($perm) => $perm === null || (auth()->check() && auth()->user()->hasPermission($perm));
        $menuGroups = collect($menuGroups)->map(function ($g) use ($userCan) {
            $g['items'] = array_values(array_filter($g['items'], fn ($it) => $userCan($it[3] ?? null)));
            return $g;
        })->filter(fn ($g) => count($g['items']))->values()->all();
      @endphp

      @foreach($menuGroups as $g)
        @php
          $groupActive = false;
          foreach ($g['items'] as [$rt, $pattern, $label]) { /* perm در ایندکس ۳ */
            foreach (explode('|', $pattern) as $pat) {
              if (request()->routeIs($pat)) { $groupActive = true; break 2; }
            }
          }
        @endphp
        <details class="{{ $groupActive ? 'has-active' : '' }}" @if($groupActive) open @endif data-menu="{{ $g['id'] }}">
          <summary>{{ $g['icon'] }} {{ $g['title'] }} <span class="chev">◀</span></summary>
          <div class="sub">
            @foreach($g['items'] as [$rt, $pattern, $label])
              @php
                $isActive = false;
                foreach (explode('|', $pattern) as $pat) { if (request()->routeIs($pat)) { $isActive = true; break; } }
              @endphp
              <a href="{{ route($rt) }}" class="{{ $isActive ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
          </div>
        </details>
      @endforeach
    </nav>
    <div class="foot">
      @auth
        <div style="margin-bottom:8px">👤 {{ auth()->user()->name }} <span style="opacity:.7">({{ auth()->user()->roleRef->name ?? 'بدون نقش' }})</span></div>
        @if(auth()->user()->hasPermission('users.manage'))
          <a href="{{ route('users.index') }}" style="color:#c9a227;text-decoration:none;font-size:11px">🔐 مدیریت کاربران</a> ·
        @endif
        <form method="POST" action="{{ route('logout') }}" style="display:inline">
          @csrf<button style="background:none;border:none;color:#a7bcd6;cursor:pointer;font-size:11px;font-family:inherit">خروج ↩</button>
        </form>
      @else
        <a href="{{ route('login') }}" style="color:#c9a227;text-decoration:none">ورود به سامانه ←</a>
      @endauth
      <div style="margin-top:8px;padding-top:8px;border-top:1px solid rgba(255,255,255,.08);font-size:10.5px;color:#7d93af">
        <a href="{{ route('settings.changelog') }}" style="color:#7d93af;text-decoration:none" title="مشاهده تغییرات این نسخه">CRM {{ \App\Services\Branding::get('company_name') }} — {{ \App\Services\Version::label() }}</a>
      </div>
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <h2>@yield('title', 'داشبورد')
        @php $__activeCo = \App\Models\Company::currentId() ? \App\Models\Company::find(\App\Models\Company::currentId()) : null; @endphp
        @if($__activeCo)
          <a href="{{ route('companybook.index') }}" class="badge b-gold" style="font-size:11px;text-decoration:none;margin-right:8px" title="دفتر فعال — برای تغییر کلیک کنید">🏢 {{ $__activeCo->name }}</a>
        @endif
      </h2>
      <span style="display:flex;gap:10px;align-items:center">
        {{-- 🔍 جستجوی سراسری --}}
        <form method="GET" action="{{ route('global.search') }}" style="display:flex;gap:4px" class="global-search">
          <input name="q" value="{{ request()->routeIs('global.search') ? request('q') : '' }}" placeholder="🔍 جستجوی سراسری..." style="width:180px;padding:7px 10px;font-size:12px">
        </form>
        <span class="date">امروز: {{ \Morilog\Jalali\Jalalian::now()->format('%A، %d %B %Y') }}@if(\App\Services\Branding::get('date_show_gregorian') === '1') <span style="color:var(--muted);font-size:11px;direction:ltr;display:inline-block">({{ now()->format('Y-m-d') }})</span>@endif</span>
      </span>
    </header>
    <main class="content">
      @if(session('ok'))<div class="alert alert-ok">✓ {{ session('ok') }}</div>@endif
      @if(session('err'))<div class="alert alert-err">✗ {{ session('err') }}</div>@endif
      @if($errors->any())
        <div class="alert alert-err">@foreach($errors->all() as $e)<div>✗ {{ $e }}</div>@endforeach</div>
      @endif
      @if(session('import_errors') && count(session('import_errors')))
        <div class="alert alert-err"><strong>خطاهای ایمپورت:</strong>
          @foreach(session('import_errors') as $e)<div>• {{ $e }}</div>@endforeach
        </div>
      @endif
      @yield('content')
    </main>
  </div>
</div>

<script>
/* ---------- منوی موبایل ---------- */
function toggleMenu(force) {
  const open = force !== undefined ? force : !document.body.classList.contains('menu-open');
  document.body.classList.toggle('menu-open', open);
}
/* بستن منو با Escape */
document.addEventListener('keydown', e => { if (e.key === 'Escape') toggleMenu(false); });

/* ---------- اسکرول خودکار به آیتم فعال منو (موبایل) ---------- */
document.addEventListener('DOMContentLoaded', () => {
  const active = document.querySelector('.sidebar .nav a.active');
  if (active && window.innerWidth <= 1024) active.scrollIntoView({ block: 'center' });

  /* حافظه باز/بسته بودن گروه‌های منو (localStorage) — گروه صفحه فعال همیشه باز */
  document.querySelectorAll('.sidebar .nav details[data-menu]').forEach(d => {
    const key = 'menu-open-' + d.dataset.menu;
    if (!d.classList.contains('has-active')) {
      const saved = localStorage.getItem(key);
      if (saved === '1') d.setAttribute('open', '');
      else if (saved === '0') d.removeAttribute('open');
    }
    d.querySelector('summary').addEventListener('click', () => {
      setTimeout(() => localStorage.setItem(key, d.hasAttribute('open') ? '1' : '0'), 50);
    });
  });

  /* بستن منو پس از انتخاب لینک (موبایل) */
  document.querySelectorAll('.sidebar .nav a').forEach(a =>
    a.addEventListener('click', () => { if (window.innerWidth <= 1024) toggleMenu(false); }));

  /* کشیدن (swipe) از لبه راست برای باز کردن منو + سوایپ برای بستن */
  let touchX = null, touchY = null;
  document.addEventListener('touchstart', e => {
    touchX = e.touches[0].clientX; touchY = e.touches[0].clientY;
  }, { passive: true });
  document.addEventListener('touchend', e => {
    if (touchX === null) return;
    const dx = e.changedTouches[0].clientX - touchX;
    const dy = Math.abs(e.changedTouches[0].clientY - touchY);
    const w = window.innerWidth;
    if (w <= 1024 && dy < 60) {
      /* سوایپ به چپ از لبه راست صفحه → باز کردن منو (RTL) */
      if (dx < -70 && touchX > w - 30 && !document.body.classList.contains('menu-open')) toggleMenu(true);
      /* سوایپ به راست روی منوی باز → بستن */
      if (dx > 70 && document.body.classList.contains('menu-open')) toggleMenu(false);
    }
    touchX = null;
  }, { passive: true });

  /* ---------- همه جدول‌ها را در ظرف اسکرول‌پذیر بپیچ (واکنشگرایی خودکار) ---------- */
  document.querySelectorAll('.content table').forEach(t => {
    if (t.closest('.table-wrap') || t.closest('.no-wrap')) return;
    const wrap = document.createElement('div');
    wrap.className = 'table-wrap';
    t.parentNode.insertBefore(wrap, t);
    wrap.appendChild(t);
  });
});

/* PWA: ثبت Service Worker — نصب سامانه روی صفحه اصلی گوشی (فقط HTTPS/localhost) */
if ('serviceWorker' in navigator) {
  window.addEventListener('load', function () {
    navigator.serviceWorker.register('/sw.js').catch(function () {});
  });
}
</script>
</body>
</html>
