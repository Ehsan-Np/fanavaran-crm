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
{{-- 🎨 (v5.50) استایل سراسری Tailwind — فایل ایستا، بدون CDN، فونت وزیرمتن محلی
     رنگ‌های برندینگ به‌صورت CSS Variable تزریق می‌شوند تا «تنظیمات ← رنگ‌بندی» بدون rebuild کار کند --}}
<style>
  :root {
    --navy: {{ \App\Services\Branding::get('color_primary') }};
    --navy-dark: {{ \App\Services\Branding::get('color_primary_dark') }};
    --navy-light: #2c5282;
    --accent: {{ \App\Services\Branding::get('color_accent') }};
    --bg: {{ \App\Services\Branding::get('color_bg') }};
    --card: #ffffff; --border: #e2e8f0; --text: #1a202c; --muted: #718096;
    --green: #276749; --red: #c53030;
  }
</style>
<link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v={{ \App\Services\Version::current() }}">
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
      <a href="{{ route('alerts.index') }}" class="{{ request()->routeIs('alerts.*') ? 'active' : '' }}">🔔 اعلان‌های من</a>
      <a href="{{ route('announcements.index') }}" class="{{ request()->routeIs('announcements.*') ? 'active' : '' }}">📢 ابلاغیه‌ها</a>
      @php
        /* 👥 (v5.56) «تیم من» فقط برای سرپرست‌ها — یک exists ایندکس‌دار ارزان */
        try {
          $hasTeam = auth()->user()?->personnel_id
            && \App\Models\Personnel::where('supervisor_id', auth()->user()->personnel_id)->where('status', 'active')->exists();
        } catch (\Throwable $e) { $hasTeam = false; }
      @endphp
      @if($hasTeam)
      <a href="{{ route('team.index') }}" class="{{ request()->routeIs('team.*') ? 'active' : '' }}">👥 تیم من (سرپرستی)</a>
      @endif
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
            ['hrpro.hse', 'hrpro.hse', '🦺 HSE — ایمنی و حوادث', 'personnel.view'],
            ['shifts.index', 'shifts.*', '🕐 الگوهای شیفت', 'attendance.view'],
            ['roster.index', 'roster.*', '📆 جدول شیفت‌بندی ماهانه', 'attendance.view'],
            ['attendance.index', 'attendance.*', '📋 حضور و غیاب', 'attendance.view'],
            ['holidays.index', 'holidays.*', '📅 تقویم و تعطیلات', 'attendance.view'],
            ['insurance-enrollment.index', 'insurance-enrollment.*', '🪪 فرم نامنویسی بیمه ت.اجتماعی', 'personnel.view'],
            ['contracts.index', 'contracts.index|contracts.show', '📝 قراردادهای کار و امضا', 'contracts.view'],
            ['contracts.templates', 'contracts.templates', '📑 قالب‌های قرارداد', 'contracts.manage'],
            ['gps.checkin', 'gps.checkin', '📍 ثبت حضور GPS', 'gps.checkin'],
            ['gps.sites', 'gps.sites', '🗺 سایت‌های کاری (ژئوفنس)', 'attendance.view'],
            ['gps.log', 'gps.log', '🛰 گزارش ترددهای GPS', 'attendance.view'],
            ['recruitment.positions', 'recruitment.positions*', '💼 استخدام — موقعیت‌ها', 'personnel.manage'],
            ['recruitment.applications', 'recruitment.applications*', '📋 بانک رزومه‌ها', 'personnel.manage'],
          ]],
          /* (v5.36) تفکیک «حقوق و مالی» شلوغ به دو گروه تخصصی: حقوق و دستمزد | حسابداری و مالی */
          ['id' => 'fin', 'icon' => '💰', 'title' => 'حقوق و دستمزد', 'items' => [
            ['payroll.index', 'payroll.index|payroll.show', '💰 حقوق و دستمزد', 'payroll.view'],
            ['payroll.settings', 'payroll.settings', '⚙️ تنظیمات حقوق', 'payroll.manage'],
            ['personnel.allowance-types', 'personnel.allowance-types', '🗂 بانک انواع مزایای مزدی', 'payroll.manage'],
            ['payroll.child-allowance', 'payroll.child-allowance', '👶 کنترل حق اولاد (ماده ۸۶)', 'payroll.view'],
            ['payroll.legal', 'payroll.legal', '🏛 گزارش‌های قانونی (بیمه/مالیات)', 'payroll.view'],
            ['bankletter.index', 'bankletter.*', '🏦 نامه بانکی واریز حقوق', 'payroll.view'],
            ['payroll.integrity', 'payroll.integrity', '🛡 سلامت مالی (یکپارچگی)', 'payroll.view'],
            ['eydi.index', 'eydi.*', '🎁 عیدی و حق سنوات', 'payroll.view'],
            ['seniority.index', 'seniority.*', '💼 سنوات (سوابق بیمه)', 'payroll.view'],
            ['settlements.index', 'settlements.*', '🧾 فیش تسویه حساب', 'payroll.view'],
          ]],
          ['id' => 'acc', 'icon' => '📒', 'title' => 'حسابداری و مالی', 'items' => [
            ['gl.index', 'gl.*', '📒 دفتر روزنامه و کل', 'finance.view'],
            ['finance.queue', 'finance.*', '🧾 صف واریز حسابداری', 'finance.view'],
            ['bankfinance.index', 'bankfinance.*', '🏦 صورتحساب بانکی شرکت', 'finance.view'],
            ['cheques.index', 'cheques.*', '🧾 مدیریت چک‌ها', 'finance.view'],
            ['financepro.reconcile', 'financepro.reconcile', '🔄 تطبیق بانکی (مغایرت‌گیری)', 'finance.view'],
            ['financepro.statements', 'financepro.statements', '📈 سود و زیان + ترازنامه', 'finance.view'],
            ['financepro.assets', 'financepro.assets', '🏗 اموال و استهلاک (م۱۴۹)', 'finance.view'],
            ['financepro.budgets', 'financepro.budgets', '💰 بودجه‌بندی سرفصل‌ها', 'finance.view'],
            ['executive.index', 'executive.*', '🏛 داشبورد مدیرعامل', 'finance.view'],
            ['bi.index', 'bi.*', '📈 هوش تجاری و پیش‌بینی', 'finance.view'],
          ]],
          ['id' => 'req', 'icon' => '🔀', 'title' => 'درخواست‌ها و گردش کار', 'items' => [
            ['requests.leaves', 'requests.leaves', '🏖 درخواست مرخصی', 'requests.own'],
            ['requests.advances', 'requests.advances', '💵 درخواست مساعده', 'requests.own'],
            ['requests.loans', 'requests.loans', '🏦 درخواست وام', 'requests.own'],
            ['requests.flows', 'requests.flows', '🔀 گردش‌های تایید', 'requests.manage'],
            ['missions.index', 'missions.*', '🚗 ماموریت‌های کاری', 'missions.view'],
          ]],
          /* (v5.35) تنخواه‌گردان — گروه مستقل با همه زیربخش‌ها */
          ['id' => 'petty', 'icon' => '💼', 'title' => 'تنخواه‌گردان', 'items' => [
            ['pettycash.dashboard', 'pettycash.dashboard', '📊 داشبورد تنخواه', 'pettycash.own'],
            ['pettycash.index', 'pettycash.index', '💼 تنخواه‌های ثبت‌شده', 'pettycash.own'],
            ['pettycash.hub.import', 'pettycash.hub.import', '📥 درون‌ریزی صورتحساب بانکی', 'pettycash.own'],
            ['pettycash.hub.statements', 'pettycash.hub.statements|pettycash.statement', '🏦 صورتحساب‌های بانکی', 'pettycash.own'],
            ['pettycash.ledger', 'pettycash.ledger|pettycash.ledger.month', '🗂 آرشیو تفکیکی سال / حساب / ماه', 'pettycash.own'],
            ['pettycash.hub.expenses', 'pettycash.hub.expenses', '💸 هزینه‌های تنخواه', 'pettycash.own'],
            ['pettycash.hub.contacts', 'pettycash.hub.contacts|pettycash.contacts', '👥 دفترچه مخاطبین', 'pettycash.own'],
            ['pettycash.hub.reports', 'pettycash.hub.reports|pettycash.report', '📊 گزارش‌های دوره‌ای', 'pettycash.own'],
            ['pettycash.hub.exports', 'pettycash.hub.exports', '📤 خروجی PDF / Excel', 'pettycash.own'],
            ['pettycash.bot-settings', 'pettycash.bot-settings', '🤖 ربات ثبت هزینه (پیام‌رسان)', 'pettycash.manage'],
          ]],
          /* نسخه ۵.۵: تفکیک «باسکول و بازرگانی» به ۳ گروه مستقل و خلوت */
          ['id' => 'scale', 'icon' => '⚖️', 'title' => 'باسکول و توزین', 'items' => [
            ['weighbridge.index', 'weighbridge.*', '⚖️ گزارش باسکول', 'weighbridge.view'],
            ['drivers.index', 'drivers.*', '🚛 رانندگان', 'weighbridge.view'],
            ['fisherfinance.compare', 'fisherfinance.compare', '📈 آمار مقایسه‌ای تناژ', 'fisherfinance.view'],
          ]],
          ['id' => 'prod', 'icon' => '🏭', 'title' => 'تولید کارخانه', 'items' => [
            ['production.index', 'production.*', '🏭 بچ‌های تولید و راندمان', 'production.view'],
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
            ['ntsw.index', 'ntsw.index|ntsw.show', '🌐 سامانه جامع تجارت (NTSW)', 'sales.view'],
            ['ntsw.domestic.index', 'ntsw.domestic.*', '🏪 تجارت داخلی NTSW', 'sales.view'],
            ['sales.index', 'sales.index|sales.show', '🎯 قیف فروش (سرنخ‌ها)', 'sales.view'],
            ['sales.proformas', 'sales.proformas*', '📄 پیش‌فاکتورها', 'sales.view'],
            ['customers.index', 'customers.*', '🛒 مشتریان', 'sales.view'],
            ['cthreads.index', 'cthreads.*', '💬 صندوق گفتگوی مشتریان', 'sales.view'],
            ['shipments.index', 'shipments.*', '🚚 صورتجلسات حمل', 'sales.view'],
            ['companies.index', 'companies.*', '🏢 شرکت‌های همکار', 'sales.view'],
            ['expo.index', 'expo.*', '🎪 مراجعین نمایشگاه', 'sales.view'],
            ['suppliers.index', 'suppliers.*', '🛠 خرید و تامین', 'purchasing.view'],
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
            ['payroll.legal.quarterly', 'payroll.legal.quarterly', '🧾 معاملات فصلی م۱۶۹ + VAT', 'payroll.view'],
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
            ['health.index', 'health.*', '🩺 سلامت سامانه و نشست‌ها', 'system.manage'],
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
        {{-- 🔔 (v5.49) زنگوله اعلان داخلی — شمارنده نخوانده + polling سبک ۹۰ ثانیه‌ای --}}
        @php $__alertUnread = \App\Services\AlertCenter::unreadCount(auth()->id()); @endphp
        <a href="{{ route('alerts.index') }}" id="bellLink" title="اعلان‌های من"
           style="position:relative;text-decoration:none;font-size:19px;line-height:1">🔔
          <span id="bellCount" style="{{ $__alertUnread ? '' : 'display:none;' }}position:absolute;top:-7px;left:-9px;background:#c0392b;color:#fff;border-radius:10px;font-size:10.5px;padding:0 5px;min-width:16px;text-align:center">{{ $__alertUnread > 99 ? '99+' : $__alertUnread }}</span>
        </a>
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
      {{-- 📢 (v5.56) بنر ابلاغیه‌های تاییدنشده — تا وقتی «خواندم» نزده، بالای همه صفحه‌ها می‌ماند --}}
      @if(!request()->routeIs('announcements.*'))
        @php $pendingAnn = \App\Models\Announcement::pendingConfirmCount(auth()->user()?->personnel); @endphp
        @if($pendingAnn > 0)
        <div class="alert" style="background:#fdf3e3;border:1px solid #e9c46a;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
          <span>📢 <b>{{ $pendingAnn }}</b> ابلاغیه رسمی در انتظار تایید «خواندم و مطلع شدم» شماست.</span>
          <a href="{{ route('announcements.index') }}" class="btn btn-sm btn-gold">مطالعه و تایید</a>
        </div>
        @endif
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

/* 🔔 (v5.49) بروزرسانی شمارنده اعلان — polling سبک ۹۰ ثانیه‌ای (فقط یک JSON چند بایتی) */
(function () {
  var bell = document.getElementById('bellCount');
  var link = document.getElementById('bellLink');
  if (!bell || !link) return;
  function refresh() {
    fetch('{{ route('alerts.count') }}', { headers: { 'Accept': 'application/json' } })
      .then(function (r) {
        // ⏱ (v5.53) نشست منقضی (میدل‌ور بیکاری 401 می‌دهد) → هدایت به ورود
        if (r.status === 401 || r.status === 419) { window.location.href = '{{ route('login') }}'; return null; }
        return r.ok ? r.json() : null;
      })
      .then(function (d) {
        if (!d) return;
        if (d.n > 0) { bell.textContent = d.n > 99 ? '99+' : d.n; bell.style.display = ''; }
        else { bell.style.display = 'none'; }
      }).catch(function () {});
  }
  setInterval(refresh, 90000);
})();

/* ⏱ (v5.53) بنر هشدار مهلت بیکاری نشست — هماهنگ با میدل‌ور سرور:
 *  ▸ سرور فقط «درخواست‌های واقعی» را تمدید می‌کند؛ این تایمر سمت کاربر از لحظه
 *    بارگذاری صفحه می‌شمارد (= آخرین درخواست واقعی همین صفحه است).
 *  ▸ ۲ دقیقه مانده به انقضا: بنر «تمدید نشست» — کلیک روی آن keepalive می‌زند
 *    (درخواست واقعی → سرور تمدید می‌کند) و شمارش از نو شروع می‌شود.
 *  ▸ پس از انقضا: هدایت خودکار به صفحه ورود (سرور هم نشست را باطل کرده است). */
@auth
(function () {
  var idleMin = {{ (int) \App\Http\Controllers\SettingsController::adv('sec_idle_minutes') }};
  if (idleMin <= 0) return;
  var startTs = Date.now();
  var warnAt = Math.max(30, idleMin * 60 - 120) * 1000; // ۲ دقیقه قبل (حداقل ۳۰ ثانیه بعد از لود)
  var dieAt = idleMin * 60 * 1000;
  var banner = null, timerEl = null;

  function makeBanner() {
    banner = document.createElement('div');
    banner.setAttribute('dir', 'rtl');
    banner.style.cssText = 'position:fixed;bottom:16px;right:16px;left:16px;max-width:480px;margin-inline-start:auto;z-index:9999;' +
      'background:#7b3f00;color:#fff;border-radius:12px;padding:14px 18px;box-shadow:0 10px 30px rgba(0,0,0,.35);' +
      'display:flex;gap:12px;align-items:center;font-size:13.5px;line-height:1.8';
    banner.innerHTML = '<span style="font-size:22px">⏱</span><div style="flex:1">نشست شما به دلیل بی‌فعالیتی تا <b id="idleCountdown">۲:۰۰</b> دیگر بسته می‌شود.' +
      '<div style="font-size:11.5px;opacity:.85">با «تمدید نشست» یا باز کردن هر صفحه، زمان از نو شروع می‌شود.</div></div>' +
      '<button type="button" id="idleExtendBtn" style="background:#fff;color:#7b3f00;border:0;border-radius:8px;padding:10px 16px;font-weight:800;cursor:pointer;font-family:inherit;min-height:42px">تمدید نشست</button>';
    document.body.appendChild(banner);
    timerEl = document.getElementById('idleCountdown');
    document.getElementById('idleExtendBtn').onclick = function () {
      fetch('{{ route('session.keepalive') }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
      }).then(function (r) {
        if (r.ok) { startTs = Date.now(); banner.remove(); banner = null; }
        else { window.location.href = '{{ route('login') }}'; }
      }).catch(function () {});
    };
  }

  setInterval(function () {
    var elapsed = Date.now() - startTs;
    if (elapsed >= dieAt) {
      window.location.href = '{{ route('login') }}'; // سرور هم نشست را باطل کرده — پیام در صفحه ورود
      return;
    }
    if (elapsed >= warnAt) {
      if (!banner) makeBanner();
      var left = Math.max(0, Math.round((dieAt - elapsed) / 1000));
      if (timerEl) timerEl.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
    }
  }, 5000);
})();
@endauth
</script>
</body>
</html>
