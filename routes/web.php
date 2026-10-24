<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\FishermanFinanceController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\MoneyRequestController;
use App\Http\Controllers\ReconcileController;
use App\Http\Controllers\GpsAttendanceController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FishermanController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\MachineController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PersonnelController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WeighbridgeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::post('/dashboard/prefs', [DashboardController::class, 'savePrefs'])->name('dashboard.prefs'); // شخصی‌سازی ویجت‌ها
Route::get('/search', [\App\Http\Controllers\GlobalSearchController::class, 'search'])->name('global.search'); // 🔍 جستجوی سراسری

// ---------- پرسنل ----------
Route::prefix('personnel')->name('personnel.')->middleware('perm:personnel.view')->group(function () {
    Route::get('/', [PersonnelController::class, 'index'])->name('index');
    Route::get('/create', [PersonnelController::class, 'create'])->name('create');
    Route::post('/', [PersonnelController::class, 'store'])->name('store');
    Route::get('/template', [PersonnelController::class, 'template'])->name('template');
    Route::post('/import', [PersonnelController::class, 'import'])->name('import');
    Route::get('/export', [PersonnelController::class, 'export'])->name('export');
    Route::post('/bulk', [PersonnelController::class, 'bulkAction'])->name('bulk');
    Route::post('/{person}/signature', [PersonnelController::class, 'uploadSignature'])->name('signature');
    Route::post('/{person}/photo', [PersonnelController::class, 'uploadPhoto'])->name('photo');            // (v5.24) عکس ۳×۴
    Route::delete('/{person}/photo', [PersonnelController::class, 'deletePhoto'])->name('photo.delete');
    // 🗂 (v5.49) آرشیو مدارک پرسنلی — فایل خارج از public، دانلود فقط با مجوز
    Route::post('/{person}/documents', [PersonnelController::class, 'storeDocument'])->name('documents.store');
    Route::get('/{person}/documents/{document}', [PersonnelController::class, 'downloadDocument'])->name('documents.download');
    Route::delete('/{person}/documents/{document}', [PersonnelController::class, 'destroyDocument'])->middleware('act:personnel,delete')->name('documents.destroy');
    // (v5.25) بانک انواع مزایای مزدی — باید قبل از /{person} تعریف شود تا مسیر ثابت بلعیده نشود
    Route::get('/allowance-types', [PersonnelController::class, 'allowanceTypes'])->middleware('perm:payroll.manage')->name('allowance-types');
    Route::post('/allowance-types', [PersonnelController::class, 'storeAllowanceType'])->middleware('perm:payroll.manage')->name('allowance-types.store');
    Route::put('/allowance-types/{type}', [PersonnelController::class, 'updateAllowanceType'])->middleware('perm:payroll.manage')->name('allowance-types.update');
    Route::delete('/allowance-types/{type}', [PersonnelController::class, 'destroyAllowanceType'])->middleware('perm:payroll.manage')->name('allowance-types.destroy');
    Route::get('/{person}', [PersonnelController::class, 'show'])->name('show');
    Route::get('/{person}/edit', [PersonnelController::class, 'edit'])->name('edit');
    Route::put('/{person}', [PersonnelController::class, 'update'])->middleware('act:personnel,edit')->name('update');
    Route::delete('/{person}', [PersonnelController::class, 'destroy'])->middleware('act:personnel,delete')->name('destroy');
    Route::post('/{person}/shift', [PersonnelController::class, 'assignShift'])->name('assign-shift');
    // (v5.23) سایر سطوح مزدی — مزایای اختصاصی حقوق هر پرسنل (فقط با مجوز مدیریت حقوق)
    Route::post('/{person}/allowances', [PersonnelController::class, 'storeAllowance'])->middleware('perm:payroll.manage')->name('allowances.store');
    Route::put('/allowances/{allowance}', [PersonnelController::class, 'updateAllowance'])->middleware('perm:payroll.manage')->name('allowances.update');
    Route::delete('/allowances/{allowance}', [PersonnelController::class, 'destroyAllowance'])->middleware('perm:payroll.manage')->name('allowances.destroy');
});

// ---------- شیفت‌ها ----------
Route::prefix('shifts')->name('shifts.')->middleware('perm:attendance.view')->group(function () {
    Route::get('/', [ShiftController::class, 'index'])->name('index');
    Route::post('/', [ShiftController::class, 'store'])->name('store');
    Route::put('/{pattern}', [ShiftController::class, 'update'])->name('update');
    Route::delete('/{pattern}', [ShiftController::class, 'destroy'])->name('destroy');
});

// ---------- حضور و غیاب ----------
Route::prefix('attendance')->name('attendance.')->middleware('perm:attendance.view')->group(function () {
    Route::get('/', [AttendanceController::class, 'index'])->name('index');
    Route::post('/', [AttendanceController::class, 'store'])->name('store');
    Route::get('/template', [AttendanceController::class, 'template'])->name('template');
    Route::post('/import', [AttendanceController::class, 'import'])->name('import');
    Route::post('/import-company', [AttendanceController::class, 'importCompany'])->name('import-company');
    Route::get('/monthly/{person}', [AttendanceController::class, 'monthly'])->name('monthly');
    Route::delete('/{record}', [AttendanceController::class, 'destroy'])->name('destroy');
});

// ---------- تعطیلات ----------
Route::prefix('holidays')->name('holidays.')->middleware('perm:attendance.view')->group(function () {
    Route::get('/', [HolidayController::class, 'index'])->name('index');
    Route::post('/', [HolidayController::class, 'store'])->name('store');
    Route::post('/fetch-timeir', [HolidayController::class, 'fetchTimeIr'])->name('fetch-timeir');
    Route::post('/fetch-sources', [HolidayController::class, 'fetchSources'])->name('fetch-sources');
    Route::post('/rebuild-official', [HolidayController::class, 'rebuildOfficial'])->name('rebuild-official');
    Route::post('/import', [HolidayController::class, 'import'])->name('import');
    Route::post('/rest-day', [HolidayController::class, 'setRestDay'])->name('rest-day');   // (v5.24) تعطیل هفتگی قابل تنظیم (تبصره ۱ م۶۲)
    Route::put('/{holiday}', [HolidayController::class, 'update'])->name('update');
    Route::delete('/{holiday}', [HolidayController::class, 'destroy'])->name('destroy');
});

// ---------- حقوق و دستمزد ----------
/* ═══ (v5.24) فرم نامنویسی بیمه تامین اجتماعی — پرسشنامه اولیه فرم شماره یک ═══ */
Route::prefix('insurance-enrollment')->name('insurance-enrollment.')->middleware('perm:personnel.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\InsuranceEnrollmentController::class, 'index'])->name('index');
    Route::post('/settings', [\App\Http\Controllers\InsuranceEnrollmentController::class, 'saveSettings'])->middleware('perm:payroll.manage')->name('settings');
    Route::get('/{person}/print', [\App\Http\Controllers\InsuranceEnrollmentController::class, 'printForm'])->name('print');
});

Route::prefix('payroll')->name('payroll.')->middleware('perm:payroll.view')->group(function () {
    Route::get('/', [PayrollController::class, 'index'])->name('index');
    Route::post('/calculate', [PayrollController::class, 'calculate'])->name('calculate');
    Route::post('/retro', [PayrollController::class, 'retro'])->middleware('perm:payroll.manage')->name('retro'); // 💰 (v5.54) معوقات
    Route::post('/{payslip}/status', [PayrollController::class, 'setStatus'])->middleware('perm:payroll.manage')->name('slip-status');
    Route::post('/bulk-finalize', [PayrollController::class, 'bulkFinalize'])->middleware('perm:payroll.manage')->name('bulk-finalize');
    Route::post('/bulk-unfinalize', [PayrollController::class, 'bulkUnfinalize'])->middleware('perm:payroll.manage')->name('bulk-unfinalize');
    // 🤖💵 (v5.55) ارسال فیش حقوقی به ربات پیام‌رسان پرسنل — تکی و گروهی (فقط نهایی/پرداخت‌شده)
    Route::post('/send-bot-bulk', [PayrollController::class, 'sendBotBulk'])->middleware('perm:payroll.manage')->name('send-bot-bulk');
    Route::post('/{payslip}/send-bot', [PayrollController::class, 'sendBot'])->middleware('perm:payroll.manage')->name('send-bot');
    Route::delete('/{payslip}', [PayrollController::class, 'destroy'])->middleware(['perm:payroll.manage', 'act:payroll,delete'])->name('slip-destroy');
    Route::get('/export', [PayrollController::class, 'export'])->name('export');
    Route::get('/{payslip}/print', [PayrollController::class, 'printSlip'])->name('print');
    Route::post('/{payslip}/deduct-debt', [PayrollController::class, 'deductDebt'])->name('deduct-debt');
    /* ثبت امضای نسخه فیزیکی فیش حقوقی و فرم حضورغیاب (جایگزین امضای آنلاین) */
    Route::post('/{payslip}/physical-sign', [\App\Http\Controllers\PhysicalSignController::class, 'togglePayslip'])->name('physical-sign');
    /* توافق‌نامه کتبی کسر اقساط — ماده ۴۵ قانون کار */
    Route::get('/debt/{debt}/agreement', [PayrollController::class, 'debtAgreement'])->name('debt.agreement');
    Route::post('/debt/{debt}/agreement', [PayrollController::class, 'uploadDebtAgreement'])->name('debt.agreement.upload');
    Route::delete('/installment/{installment}', [PayrollController::class, 'removeInstallment'])->name('installment.remove');
    Route::post('/bulk-bonus', [PayrollController::class, 'bulkBonus'])->name('bulk-bonus');
    /* --- ارسال فیش‌ها به سامانه مودیان (تکی + گروهی) با شناسه پایدار ضدتکرار --- */
    Route::post('/moadian/bulk', [PayrollController::class, 'bulkSendSlipsToMoadian'])->middleware('perm:moadian.manage')->name('moadian.bulk');
    Route::post('/{payslip}/moadian', [PayrollController::class, 'sendSlipToMoadian'])->middleware('perm:moadian.manage')->name('moadian.send');
    Route::post('/{payslip}/moadian-cancel', [PayrollController::class, 'cancelSlipInMoadian'])->middleware('perm:moadian.manage')->name('moadian.cancel');
    Route::match(['get', 'post'], '/integrity', [PayrollController::class, 'integrity'])->name('integrity');
    Route::post('/{payslip}/deduction', [PayrollController::class, 'addDeduction'])->name('deduction.add');
    Route::delete('/deduction/{deduction}', [PayrollController::class, 'removeDeduction'])->name('deduction.remove');
    Route::get('/settings', [PayrollController::class, 'settings'])->name('settings');
    Route::post('/settings', [PayrollController::class, 'saveSettings'])->name('settings.save');
    /* --- گزارش‌های قانونی ماهانه: لیست بیمه + فهرست مالیات + کارت مرخصی --- */
    Route::get('/legal-reports', [\App\Http\Controllers\LegalReportController::class, 'index'])->name('legal');
    Route::post('/legal-reports/year-end-leave', [PayrollController::class, 'yearEndLeavePayout'])->name('legal.year-end-leave');
    Route::get('/legal-reports/insurance-disk', [\App\Http\Controllers\LegalReportController::class, 'downloadInsuranceDisk'])->name('legal.insurance-disk');
    Route::get('/legal-reports/insurance-print', [\App\Http\Controllers\LegalReportController::class, 'printInsuranceList'])->name('legal.insurance-print');
    Route::get('/legal-reports/quarterly', [\App\Http\Controllers\LegalReportController::class, 'quarterly'])->name('legal.quarterly');
    Route::get('/legal-reports/quarterly-excel', [\App\Http\Controllers\LegalReportController::class, 'quarterlyExcel'])->name('legal.quarterly-excel');
    Route::get('/legal-reports/tax-excel', [\App\Http\Controllers\LegalReportController::class, 'downloadTaxExcel'])->name('legal.tax-excel');
    Route::post('/legal-reports/workshop-code', [\App\Http\Controllers\LegalReportController::class, 'saveWorkshopCode'])->name('legal.workshop-code');
    /* --- کنترل قانونی حق اولاد (ماده ۸۶ تامین اجتماعی) --- */
    Route::get('/child-allowance', [\App\Http\Controllers\ChildAllowanceController::class, 'index'])->name('child-allowance');
    Route::post('/child-allowance/reminders', [\App\Http\Controllers\ChildAllowanceController::class, 'sendReminders'])->name('child-allowance.reminders');
    Route::post('/child-allowance/{child}/married', [\App\Http\Controllers\ChildAllowanceController::class, 'markMarried'])->name('child-allowance.married');
    Route::post('/child-allowance/{child}/checked', [\App\Http\Controllers\ChildAllowanceController::class, 'markChecked'])->name('child-allowance.checked');
    Route::post('/child-allowance/toggle-720', [\App\Http\Controllers\ChildAllowanceController::class, 'toggle720'])->name('child-allowance.toggle-720');
    Route::post('/child-allowance/{child}/student-cert', [\App\Http\Controllers\ChildAllowanceController::class, 'saveStudentCert'])->name('child-allowance.student-cert');
    Route::post('/child-allowance/{child}/recover', [\App\Http\Controllers\ChildAllowanceController::class, 'recoverOverpaid'])->name('child-allowance.recover');
    Route::get('/{payslip}', [PayrollController::class, 'show'])->name('show');
    Route::put('/{payslip}', [PayrollController::class, 'update'])->name('update');
});

/* ================= فاز ۲ — باسکول، صیادان، رانندگان ================= */

Route::prefix('weighbridge')->name('weighbridge.')->middleware('perm:weighbridge.view')->group(function () {
    Route::get('/', [WeighbridgeController::class, 'index'])->name('index');
    Route::post('/import', [WeighbridgeController::class, 'import'])->name('import');
    Route::get('/export', [WeighbridgeController::class, 'export'])->name('export');
    Route::post('/auto-assign', [WeighbridgeController::class, 'autoAssign'])->name('auto-assign');   // (v5.22) اتصال خودکار قبض‌ها به پروفایل صیاد/راننده
    Route::get('/{record}/print', [WeighbridgeController::class, 'printTicket'])->name('print');       // (v5.22) چاپ قبض تکی
    Route::put('/{record}', [WeighbridgeController::class, 'update'])->middleware('act:weighbridge,edit')->name('update');
    Route::delete('/{record}', [WeighbridgeController::class, 'destroy'])->middleware('act:weighbridge,delete')->name('destroy');
});

Route::prefix('fishermen')->name('fishermen.')->middleware('perm:fisherfinance.view')->group(function () {
    Route::get('/', [FishermanController::class, 'index'])->name('index');
    Route::post('/', [FishermanController::class, 'store'])->name('store');
    Route::get('/template', [FishermanController::class, 'templateFishermen'])->name('template');
    Route::post('/import', [FishermanController::class, 'importFishermen'])->name('import');
    Route::get('/export', [FishermanController::class, 'exportFishermen'])->name('export');
    Route::put('/{fisherman}', [FishermanController::class, 'update'])->middleware('act:fishermen,edit')->name('update');
    Route::delete('/{fisherman}', [FishermanController::class, 'destroy'])->middleware('act:fishermen,delete')->name('destroy');
    Route::post('/{fisherman}/sms', [FishermanController::class, 'sms'])->name('sms');
});

Route::prefix('drivers')->name('drivers.')->middleware('perm:weighbridge.view')->group(function () {
    Route::get('/', [FishermanController::class, 'drivers'])->name('index');
    Route::post('/', [FishermanController::class, 'storeDriver'])->name('store');
    Route::get('/template', [FishermanController::class, 'templateDrivers'])->name('template');
    Route::post('/import', [FishermanController::class, 'importDrivers'])->name('import');
    Route::get('/export', [FishermanController::class, 'exportDrivers'])->name('export');
    Route::put('/{driver}', [FishermanController::class, 'updateDriver'])->middleware('act:drivers,edit')->name('update');
    Route::delete('/{driver}', [FishermanController::class, 'destroyDriver'])->middleware('act:drivers,delete')->name('destroy');
    Route::post('/{driver}/sms', [FishermanController::class, 'smsDriver'])->name('sms');
});

/* ================= شرکت‌های همکار ================= */

Route::prefix('companies')->name('companies.')->middleware('perm:sales.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\PartnerCompanyController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\PartnerCompanyController::class, 'store'])->name('store');
    Route::get('/template', [\App\Http\Controllers\PartnerCompanyController::class, 'template'])->name('template');
    Route::post('/import', [\App\Http\Controllers\PartnerCompanyController::class, 'import'])->name('import');
    Route::get('/export', [\App\Http\Controllers\PartnerCompanyController::class, 'export'])->name('export');
    Route::put('/{company}', [\App\Http\Controllers\PartnerCompanyController::class, 'update'])->middleware('act:companies,edit')->name('update');
    Route::delete('/{company}', [\App\Http\Controllers\PartnerCompanyController::class, 'destroy'])->middleware('act:companies,delete')->name('destroy');
    Route::post('/{company}/sms', [\App\Http\Controllers\PartnerCompanyController::class, 'sms'])->name('sms');
});

/* ================= مراجعین نمایشگاه ================= */

Route::prefix('expo')->name('expo.')->middleware('perm:sales.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\ExpoVisitorController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\ExpoVisitorController::class, 'store'])->name('store');
    Route::get('/template', [\App\Http\Controllers\ExpoVisitorController::class, 'template'])->name('template');
    Route::post('/import', [\App\Http\Controllers\ExpoVisitorController::class, 'import'])->name('import');
    Route::get('/export', [\App\Http\Controllers\ExpoVisitorController::class, 'export'])->name('export');
    Route::put('/{visitor}', [\App\Http\Controllers\ExpoVisitorController::class, 'update'])->middleware('act:expo,edit')->name('update');
    Route::delete('/{visitor}', [\App\Http\Controllers\ExpoVisitorController::class, 'destroy'])->middleware('act:expo,delete')->name('destroy');
    Route::post('/{visitor}/resend-sms', [\App\Http\Controllers\ExpoVisitorController::class, 'resendSms'])->name('resend-sms');
    Route::post('/{visitor}/joined', [\App\Http\Controllers\ExpoVisitorController::class, 'markJoined'])->name('joined');
    Route::post('/{visitor}/sms', [\App\Http\Controllers\ExpoVisitorController::class, 'sms'])->name('sms');
});

/* ================= خرید و تامین (تامین‌کنندگان) ================= */

Route::prefix('suppliers')->name('suppliers.')->middleware('perm:purchasing.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\SupplierController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\SupplierController::class, 'store'])->name('store');
    Route::get('/who-sells', [\App\Http\Controllers\SupplierController::class, 'whoSells'])->name('who-sells');
    Route::get('/template', [\App\Http\Controllers\SupplierController::class, 'template'])->name('template');
    Route::post('/import', [\App\Http\Controllers\SupplierController::class, 'import'])->name('import');
    Route::get('/export', [\App\Http\Controllers\SupplierController::class, 'export'])->name('export');
    Route::get('/{supplier}', [\App\Http\Controllers\SupplierController::class, 'show'])->name('show');
    Route::put('/{supplier}', [\App\Http\Controllers\SupplierController::class, 'update'])->middleware('act:suppliers,edit')->name('update');
    Route::delete('/{supplier}', [\App\Http\Controllers\SupplierController::class, 'destroy'])->middleware('act:suppliers,delete')->name('destroy');
    Route::post('/{supplier}/sms', [\App\Http\Controllers\SupplierController::class, 'sms'])->name('sms');
    Route::post('/{supplier}/items', [\App\Http\Controllers\SupplierController::class, 'storeItem'])->name('items.store');
});
Route::put('/supplier-items/{item}', [\App\Http\Controllers\SupplierController::class, 'updateItem'])->middleware('perm:purchasing.view')->name('suppliers.items.update');       // (v5.27 امنیتی)
Route::delete('/supplier-items/{item}', [\App\Http\Controllers\SupplierController::class, 'destroyItem'])->middleware('perm:purchasing.view')->name('suppliers.items.destroy'); // (v5.27 امنیتی)

/* ================= استخدام (فرم‌ساز + بانک رزومه) ================= */

/* ================= 📋 شرح وظایف پرسنل (v5.18) ================= */

Route::prefix('jobdesc')->name('jobdesc.')->group(function () {
    Route::get('/', [\App\Http\Controllers\JobDescriptionController::class, 'index'])->name('index');   // پرسنل عادی هم اسناد خودش را می‌بیند
    Route::post('/', [\App\Http\Controllers\JobDescriptionController::class, 'store'])->middleware('perm:personnel.view')->name('store');
    Route::get('/{jobdesc}', [\App\Http\Controllers\JobDescriptionController::class, 'show'])->middleware('perm:personnel.view')->name('show');
    Route::put('/{jobdesc}', [\App\Http\Controllers\JobDescriptionController::class, 'update'])->middleware('perm:personnel.view')->name('update');
    Route::delete('/{jobdesc}', [\App\Http\Controllers\JobDescriptionController::class, 'destroy'])->middleware('perm:personnel.view')->name('destroy');
    Route::post('/{jobdesc}/assign', [\App\Http\Controllers\JobDescriptionController::class, 'assign'])->middleware('perm:personnel.view')->name('assign');
    Route::post('/{jobdesc}/notify', [\App\Http\Controllers\JobDescriptionController::class, 'notify'])->middleware('perm:personnel.view')->name('notify');
    Route::get('/{jobdesc}/print', [\App\Http\Controllers\JobDescriptionController::class, 'printView'])->middleware('perm:personnel.view')->name('print');
});
// رویت عمومی با لینک اختصاصی (بدون ورود) + تاییدیه
Route::get('/jd/{token}', [\App\Http\Controllers\JobDescriptionController::class, 'publicView'])->name('jobdesc.public');
Route::post('/jd/{token}/ack', [\App\Http\Controllers\JobDescriptionController::class, 'ack'])->name('jobdesc.ack');

Route::prefix('recruitment')->name('recruitment.')->middleware('perm:personnel.manage')->group(function () {
    Route::get('/positions', [\App\Http\Controllers\RecruitmentController::class, 'positions'])->name('positions');
    Route::post('/positions', [\App\Http\Controllers\RecruitmentController::class, 'storePosition'])->name('positions.store');
    Route::get('/positions/{position}/edit', [\App\Http\Controllers\RecruitmentController::class, 'editPosition'])->name('positions.edit');
    Route::put('/positions/{position}', [\App\Http\Controllers\RecruitmentController::class, 'updatePosition'])->name('positions.update');
    Route::delete('/positions/{position}', [\App\Http\Controllers\RecruitmentController::class, 'destroyPosition'])->name('positions.destroy');
    Route::get('/positions/{position}/apply', [\App\Http\Controllers\RecruitmentController::class, 'applyForm'])->name('apply');
    Route::post('/positions/{position}/apply', [\App\Http\Controllers\RecruitmentController::class, 'storeApplication'])->name('apply.store');
    Route::get('/applications', [\App\Http\Controllers\RecruitmentController::class, 'applications'])->name('applications');
    Route::get('/applications/{application}', [\App\Http\Controllers\RecruitmentController::class, 'showApplication'])->name('applications.show');
    Route::put('/applications/{application}', [\App\Http\Controllers\RecruitmentController::class, 'updateApplication'])->name('applications.update');
    Route::delete('/applications/{application}', [\App\Http\Controllers\RecruitmentController::class, 'destroyApplication'])->name('applications.destroy');
    Route::post('/invite', [\App\Http\Controllers\RecruitmentController::class, 'invite'])->name('invite');
    Route::get('/applications/{application}/file/{key}', [\App\Http\Controllers\RecruitmentController::class, 'downloadFile'])->name('applications.file');
});

/* ================= مشتریان و صورتجلسات حمل ================= */

Route::prefix('customers')->name('customers.')->middleware('perm:sales.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\CustomerController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\CustomerController::class, 'store'])->name('store');
    Route::get('/template', [\App\Http\Controllers\CustomerController::class, 'template'])->name('template');
    Route::post('/import', [\App\Http\Controllers\CustomerController::class, 'import'])->name('import');
    Route::get('/export', [\App\Http\Controllers\CustomerController::class, 'export'])->name('export');
    Route::get('/{customer}', [\App\Http\Controllers\CustomerController::class, 'show'])->name('show'); // پرونده ۳۶۰ درجه
    Route::put('/{customer}', [\App\Http\Controllers\CustomerController::class, 'update'])->middleware('act:customers,edit')->name('update');
    Route::delete('/{customer}', [\App\Http\Controllers\CustomerController::class, 'destroy'])->middleware('act:customers,delete')->name('destroy');
    Route::post('/{customer}/sms', [\App\Http\Controllers\CustomerController::class, 'sms'])->name('sms');
});

Route::prefix('shipments')->name('shipments.')->middleware('perm:sales.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\ShipmentController::class, 'index'])->name('index');
    Route::get('/settings', [\App\Http\Controllers\ShipmentController::class, 'settings'])->name('settings');
    Route::post('/settings', [\App\Http\Controllers\ShipmentController::class, 'saveSettings'])->name('settings.save');
    Route::post('/', [\App\Http\Controllers\ShipmentController::class, 'store'])->name('store');
    Route::post('/from-weighbridge/{record}', [\App\Http\Controllers\ShipmentController::class, 'fromWeighbridge'])->name('from-weighbridge');
    Route::get('/{shipment}', [\App\Http\Controllers\ShipmentController::class, 'show'])->name('show');
    Route::put('/{shipment}', [\App\Http\Controllers\ShipmentController::class, 'update'])->middleware('act:shipments,edit')->name('update');
    Route::delete('/{shipment}', [\App\Http\Controllers\ShipmentController::class, 'destroy'])->middleware('act:shipments,delete')->name('destroy');
    Route::get('/{shipment}/print', [\App\Http\Controllers\ShipmentController::class, 'printView'])->name('print');
});

/* ================= داشبورد وضعیت ربات‌ها ================= */

Route::prefix('bot-status')->name('bot-status.')->middleware('perm:notifications.manage')->group(function () {
    Route::get('/', [\App\Http\Controllers\BotStatusController::class, 'index'])->name('index');
    Route::post('/set', [\App\Http\Controllers\BotStatusController::class, 'set'])->name('set');
    Route::delete('/{botStatus}', [\App\Http\Controllers\BotStatusController::class, 'destroy'])->name('destroy');
});

/* ================= فاز ۳ — دستگاه‌ها و تعمیرات ================= */

Route::prefix('machines')->name('machines.')->middleware('perm:machines.view')->group(function () {
    Route::get('/', [MachineController::class, 'index'])->name('index');
    Route::post('/', [MachineController::class, 'store'])->name('store');
    Route::get('/{machine}', [MachineController::class, 'show'])->name('show');
    Route::put('/{machine}', [MachineController::class, 'update'])->name('update');
    Route::delete('/{machine}', [MachineController::class, 'destroy'])->name('destroy');
    Route::post('/{machine}/copy', [MachineController::class, 'copy'])->name('copy');
    Route::post('/{machine}/groups', [MachineController::class, 'storeGroup'])->name('groups.store');
    Route::put('/groups/{group}', [MachineController::class, 'updateGroup'])->name('groups.update');
    Route::delete('/groups/{group}', [MachineController::class, 'destroyGroup'])->name('groups.destroy');
    Route::post('/groups/{group}/attributes', [MachineController::class, 'storeAttribute'])->name('attributes.store');
    Route::put('/attributes/{attribute}', [MachineController::class, 'updateAttribute'])->name('attributes.update');
    Route::delete('/attributes/{attribute}', [MachineController::class, 'destroyAttribute'])->name('attributes.destroy');
    Route::post('/{machine}/repairs', [MachineController::class, 'storeRepair'])->name('repairs.store');
    Route::put('/repairs/{repair}', [MachineController::class, 'updateRepair'])->name('repairs.update');
    Route::delete('/repairs/{repair}', [MachineController::class, 'destroyRepair'])->name('repairs.destroy');
    // سرویس دوره‌ای برنامه‌ریزی‌شده (PM)
    Route::post('/{machine}/services', [MachineController::class, 'storeService'])->name('services.store');
    Route::put('/services/{service}', [MachineController::class, 'updateService'])->name('services.update');
    Route::post('/services/{service}/done', [MachineController::class, 'doneService'])->name('services.done');
    Route::delete('/services/{service}', [MachineController::class, 'destroyService'])->name('services.destroy');
    // (v5.22) شناسنامه چاپی + فرم‌های خام + اسناد فنی + قطعات مشترک + چک‌لیست هفتگی
    Route::get('/{machine}/print', [MachineController::class, 'printProfile'])->name('print');
    Route::get('/{machine}/print-checklist', [MachineController::class, 'printChecklist'])->name('print-checklist');
    Route::get('/{machine}/print-repair-form', [MachineController::class, 'printRepairForm'])->name('print-repair-form');
    Route::post('/{machine}/documents', [MachineController::class, 'storeDocument'])->name('documents.store');
    Route::delete('/documents/{document}', [MachineController::class, 'destroyDocument'])->name('documents.destroy');
    Route::post('/{machine}/link-item', [MachineController::class, 'linkItem'])->name('link-item');
    Route::delete('/item-links/{link}', [MachineController::class, 'unlinkItem'])->name('unlink-item');
    Route::post('/{machine}/checklist', [MachineController::class, 'storeChecklistItem'])->name('checklist.store');
    Route::delete('/checklist/{item}', [MachineController::class, 'destroyChecklistItem'])->name('checklist.destroy');
});

/* ================= فاز ۴ — انبار ================= */

Route::prefix('warehouse')->name('warehouse.')->middleware('perm:warehouse.view')->group(function () {
    Route::get('/', [WarehouseController::class, 'index'])->name('index');
    Route::post('/', [WarehouseController::class, 'store'])->name('store');
    Route::get('/transactions', [WarehouseController::class, 'transactions'])->name('transactions');
    Route::get('/print-blank', [WarehouseController::class, 'printBlankForm'])->name('print-blank');   // (v5.22) فرم خام کاغذی موجودی
    Route::delete('/transactions/{transaction}', [WarehouseController::class, 'destroyTransaction'])->name('transactions.destroy');
    // چند انبار مجزا
    Route::post('/warehouses', [WarehouseController::class, 'storeWarehouse'])->name('warehouses.store');
    Route::put('/warehouses/{warehouse}', [WarehouseController::class, 'updateWarehouse'])->name('warehouses.update');
    Route::delete('/warehouses/{warehouse}', [WarehouseController::class, 'destroyWarehouse'])->name('warehouses.destroy');
    // انبارگردانی
    Route::get('/stocktakings', [WarehouseController::class, 'stocktakings'])->name('stocktakings');
    Route::post('/stocktakings', [WarehouseController::class, 'storeStocktaking'])->name('stocktakings.store');
    Route::get('/stocktakings/{stocktaking}', [WarehouseController::class, 'showStocktaking'])->name('stocktakings.show');
    Route::post('/stocktakings/{stocktaking}/counts', [WarehouseController::class, 'saveStocktakingCounts'])->name('stocktakings.counts');
    Route::post('/stocktakings/{stocktaking}/close', [WarehouseController::class, 'closeStocktaking'])->name('stocktakings.close');
    Route::get('/{item}', [WarehouseController::class, 'show'])->name('show');
    Route::put('/{item}', [WarehouseController::class, 'update'])->name('update');
    Route::delete('/{item}', [WarehouseController::class, 'destroy'])->name('destroy');
    Route::post('/{item}/transactions', [WarehouseController::class, 'storeTransaction'])->name('transactions.store');
});

/* ================= فاز ۵ — اطلاع‌رسانی و امضای دیجیتال ================= */

Route::prefix('notifications')->name('notifications.')->middleware('perm:notifications.send')->group(function () {
    Route::get('/compose', [NotificationController::class, 'compose'])->name('compose');
    Route::post('/send', [NotificationController::class, 'send'])->name('send');
    Route::get('/log', [NotificationController::class, 'log'])->name('log');
    Route::get('/templates', [NotificationController::class, 'templates'])->name('templates');
    Route::post('/templates', [NotificationController::class, 'storeTemplate'])->name('templates.store');
    Route::delete('/templates/{template}', [NotificationController::class, 'destroyTemplate'])->name('templates.destroy');
    Route::get('/settings', [NotificationController::class, 'settings'])->name('settings');
    Route::post('/settings', [NotificationController::class, 'saveSettings'])->name('settings.save');
    Route::post('/test-sms', [NotificationController::class, 'testSms'])->name('test-sms'); // (v5.40) پیامک آزمایشی
    Route::get('/bots', [NotificationController::class, 'bots'])->name('bots');
    Route::post('/bots/invite', [NotificationController::class, 'inviteBots'])->name('bots.invite');
    Route::post('/bots/activation-sms', [NotificationController::class, 'sendActivationSms'])->name('bots.activation-sms'); // (v5.48) پیامک فعال‌سازی deep-link
    Route::put('/bots/{registration}', [NotificationController::class, 'updateBotStatus'])->name('bots.update');
});

Route::prefix('contracts')->name('contracts.')->middleware('perm:contracts.view')->group(function () {
    Route::get('/', [ContractController::class, 'index'])->name('index');
    Route::post('/', [ContractController::class, 'store'])->name('store');
    Route::put('/{contract}', [ContractController::class, 'update'])->name('update');
    Route::delete('/{contract}', [ContractController::class, 'destroy'])->name('destroy');
    /* امضای آنلاین قرارداد/فیش لغو شد — ثبت امضای نسخه فیزیکی با چک‌مارک */
    Route::post('/{contract}/physical-sign', [\App\Http\Controllers\PhysicalSignController::class, 'toggleContract'])->name('physical-sign');
    /* داور مرضی‌الطرفین + ضامنین قرارداد */
    Route::post('/{contract}/arbitrator', [ContractController::class, 'saveArbitrator'])->name('arbitrator');
    Route::post('/{contract}/guarantors', [ContractController::class, 'addGuarantor'])->name('guarantors.add');
    Route::delete('/guarantors/{guarantor}', [ContractController::class, 'removeGuarantor'])->name('guarantors.remove');
});

// صفحه عمومی امضا (بدون لاگین — لینک پیامکی)
Route::get('/sign/{token}', [ContractController::class, 'showSignPage'])->name('sign.show');
Route::post('/sign/{token}/otp', [ContractController::class, 'requestOtp'])->name('sign.otp');
Route::post('/sign/{token}/verify', [ContractController::class, 'verifyOtp'])->name('sign.verify');
Route::post('/sign/{token}/reject', [ContractController::class, 'rejectSign'])->name('sign.reject');

/* ================= فاز ۶ — گفتگو (چت گروهی و خصوصی) ================= */

Route::prefix('chat')->name('chat.')->middleware('module:chat')->group(function () {
    Route::get('/', [ChatController::class, 'index'])->name('index');
    Route::post('/group', [ChatController::class, 'storeGroup'])->name('group.store');
    Route::post('/private', [ChatController::class, 'startPrivate'])->name('private.start');
    Route::get('/{room}', [ChatController::class, 'show'])->name('show');
    Route::post('/{room}/send', [ChatController::class, 'send'])->name('send');
    Route::put('/messages/{message}', [ChatController::class, 'edit'])->name('message.edit');
    Route::delete('/messages/{message}', [ChatController::class, 'delete'])->name('message.delete');
    Route::post('/messages/{message}/star', [ChatController::class, 'toggleStar'])->name('message.star');   // ⭐ نشان شخصی
    Route::post('/messages/{message}/pin', [ChatController::class, 'togglePin'])->name('message.pin');      // 📌 سنجاق گروهی
    Route::post('/{room}/members', [ChatController::class, 'addMember'])->name('members.add');
    Route::delete('/{room}/members/{personnelId}', [ChatController::class, 'removeMember'])->name('members.remove');
    Route::delete('/{room}', [ChatController::class, 'destroyRoom'])->name('destroy');
});

/* ================= فاز ۶ — مدیریت تسک‌ها ================= */

Route::prefix('tasks')->name('tasks.')->middleware(['perm:tasks.own', 'module:tasks'])->group(function () {
    Route::get('/', [TaskController::class, 'index'])->name('index');
    Route::post('/', [TaskController::class, 'store'])->name('store');
    Route::get('/kanban', [TaskController::class, 'kanban'])->name('kanban');   // نمای کانبان
    Route::post('/checklist/{item}/toggle', [TaskController::class, 'toggleChecklist'])->name('checklist.toggle');
    Route::delete('/checklist/{item}', [TaskController::class, 'destroyChecklistItem'])->name('checklist.destroy');
    Route::get('/{task}', [TaskController::class, 'show'])->name('show');
    Route::put('/{task}', [TaskController::class, 'update'])->name('update');
    Route::delete('/{task}', [TaskController::class, 'destroy'])->name('destroy');
    Route::post('/{task}/updates', [TaskController::class, 'addUpdate'])->name('updates.store');
    Route::post('/{task}/checklist', [TaskController::class, 'addChecklistItem'])->name('checklist.store');
    Route::post('/{task}/remind', [TaskController::class, 'remind'])->name('remind');
});

/* ================= فاز ۷ — حضور مبتنی بر موقعیت (GPS/UTM) ================= */

Route::prefix('gps')->name('gps.')->middleware('module:gps')->group(function () {
    // مدیریت سایت‌های کاری/ژئوفنس و گزارش ترددها: فقط دارندگان attendance.view
    Route::middleware('perm:attendance.view')->group(function () {
        Route::get('/sites', [GpsAttendanceController::class, 'sites'])->name('sites');
        Route::post('/sites', [GpsAttendanceController::class, 'storeSite'])->name('sites.store');
        Route::put('/sites/{site}', [GpsAttendanceController::class, 'updateSite'])->name('sites.update');
        Route::delete('/sites/{site}', [GpsAttendanceController::class, 'destroySite'])->name('sites.destroy');
        Route::post('/sites/{site}/polygon', [GpsAttendanceController::class, 'savePolygon'])->name('sites.polygon');
        Route::post('/utm-convert', [GpsAttendanceController::class, 'utmConvert'])->name('utm-convert');
        Route::get('/log', [GpsAttendanceController::class, 'log'])->name('log');
    });
    // ثبت حضور: همه پرسنل دارای gps.checkin
    Route::middleware('perm:gps.checkin')->group(function () {
        Route::get('/checkin', [GpsAttendanceController::class, 'checkinPage'])->name('checkin');
        Route::post('/checkin', [GpsAttendanceController::class, 'checkin'])->name('checkin.store');
    });
});

/* ================= فاز ۸ — درخواست‌ها و گردش کار تایید ================= */

Route::prefix('requests')->name('requests.')->group(function () {
    // مساعده (جدا)
    Route::get('/advances', [MoneyRequestController::class, 'advances'])->name('advances');
    // وام (جدا)
    Route::get('/loans', [MoneyRequestController::class, 'loans'])->name('loans');
    Route::post('/money', [MoneyRequestController::class, 'store'])->name('money.store');
    Route::post('/money/{moneyRequest}/act', [MoneyRequestController::class, 'act'])->name('money.act');
    Route::put('/money/{moneyRequest}', [MoneyRequestController::class, 'update'])->name('money.update');       // (v5.22) ویرایش کامل
    Route::delete('/money/{moneyRequest}', [MoneyRequestController::class, 'destroy'])->name('money.destroy');
    // مرخصی با گردش کار (جدا)
    Route::get('/leaves', [MoneyRequestController::class, 'leaves'])->name('leaves');
    Route::get('/leaves/balance', [MoneyRequestController::class, 'leaveBalance'])->name('leaves.balance'); // 🧮 (v5.54) مانده زنده
    Route::post('/leaves', [MoneyRequestController::class, 'storeLeave'])->name('leaves.store');
    // 🔄 (v5.54) تعویض شیفت — ثبت توسط پرسنل، تایید سرپرست (requests.approve)
    Route::post('/shift-swaps', [MoneyRequestController::class, 'storeShiftSwap'])->name('shift-swaps.store');
    Route::post('/shift-swaps/{swap}/act', [MoneyRequestController::class, 'actShiftSwap'])->middleware('perm:requests.approve')->name('shift-swaps.act');
    Route::put('/leaves/{leave}', [MoneyRequestController::class, 'updateLeave'])->name('leaves.update');       // (v5.22) ویرایش کامل
    Route::post('/leaves/{leave}/act', [MoneyRequestController::class, 'actLeave'])->name('leaves.act');
    /* چاپ فرم‌های درخواست (A4 با گردش تایید و مبانی قانونی) */
    Route::get('/money/{moneyRequest}/print', [MoneyRequestController::class, 'printMoney'])->name('money.print');
    Route::get('/leaves/{leave}/print', [MoneyRequestController::class, 'printLeave'])->name('leaves.print');
    // تنظیم زنجیره‌های تایید (مدیر CRM)
    Route::get('/flows', [MoneyRequestController::class, 'flows'])->name('flows');
    Route::post('/flows', [MoneyRequestController::class, 'saveFlow'])->name('flows.save');
});

/* ================= پنل حسابداری — صف واریز ================= */

Route::prefix('finance')->name('finance.')->middleware('perm:finance.view')->group(function () {
    Route::get('/queue', [FinanceController::class, 'queue'])->name('queue');
    Route::post('/pay/{moneyRequest}', [FinanceController::class, 'pay'])->name('pay');
});

/* ================= مالی صیادان + مانیتور پیامک + آمار مقایسه‌ای ================= */

Route::prefix('fisherfinance')->name('fisherfinance.')->middleware('perm:fisherfinance.view')->group(function () {
    Route::get('/payments', [FishermanFinanceController::class, 'payments'])->name('payments');
    Route::post('/payments', [FishermanFinanceController::class, 'storePayment'])->name('payments.store');
    Route::delete('/payments/{payment}', [FishermanFinanceController::class, 'destroyPayment'])->name('payments.destroy');
    Route::get('/sms-monitor', [FishermanFinanceController::class, 'smsMonitor'])->name('sms');
    Route::post('/sms-sources', [FishermanFinanceController::class, 'storeSource'])->name('sms.sources.store');
    Route::put('/sms-sources/{source}', [FishermanFinanceController::class, 'updateSource'])->name('sms.sources.update');
    Route::delete('/sms-sources/{source}', [FishermanFinanceController::class, 'destroySource'])->name('sms.sources.destroy');
    Route::post('/sms-paste', [FishermanFinanceController::class, 'pasteSms'])->name('sms.paste');
    Route::post('/sms/{sms}/confirm', [FishermanFinanceController::class, 'confirmSms'])->name('sms.confirm');
    Route::post('/sms/{sms}/ignore', [FishermanFinanceController::class, 'ignoreSms'])->name('sms.ignore');
    Route::get('/compare', [FishermanFinanceController::class, 'compare'])->name('compare');
});

// وب‌هوک عمومی دریافت پیامک از اپ گوشی (بدون CSRF — با توکن اختصاصی)
Route::post('/api/sms-webhook/{token}', [FishermanFinanceController::class, 'webhook'])
    ->name('sms.webhook')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);

/* ═══ ⏱ (v5.53) تمدید دستی نشست — دکمه «تمدید» بنر هشدار بیکاری
 * (عبور این درخواست از میدل‌ور EnforceIdleTimeout خودش مهلت را از نو می‌کند) ═══ */
Route::post('/session/keepalive', function () {
    $idle = (int) \App\Http\Controllers\SettingsController::adv('sec_idle_minutes');
    return response()->json(['ok' => true, 'idle_minutes' => $idle, 'renewed_at' => now()->getTimestamp()]);
})->middleware('auth')->name('session.keepalive');

/* ═══ 🔔 (v5.49) مرکز اعلان داخلی — هر کاربر فقط اعلان‌های خودش ═══ */
Route::middleware('auth')->prefix('alerts')->name('alerts.')->group(function () {
    Route::get('/', [\App\Http\Controllers\AlertController::class, 'index'])->name('index');
    Route::get('/count', [\App\Http\Controllers\AlertController::class, 'count'])->name('count');
    Route::post('/read-all', [\App\Http\Controllers\AlertController::class, 'readAll'])->name('read-all');
    Route::post('/clear-read', [\App\Http\Controllers\AlertController::class, 'clearRead'])->name('clear-read');
    Route::post('/{alert}/read', [\App\Http\Controllers\AlertController::class, 'read'])->name('read');
});

/* ═══ بخش «من» — دسترسی هر پرسنل فقط به اسناد خودش ═══ */
Route::middleware('auth')->prefix('my')->name('my.')->group(function () {
    // قرارداد(های) من — فقط مشاهده و چاپ قرارداد خود شخص
    Route::get('/contracts', function () {
        $pid = auth()->user()->personnel_id;
        abort_unless($pid, 403, 'حساب شما به پرونده پرسنلی متصل نیست.');
        return view('my.contracts', [
            'contracts' => \App\Models\Contract::where('personnel_id', $pid)->orderByDesc('id')->get(),
        ]);
    })->name('contracts');
    Route::get('/contracts/{contract}/print', function (\App\Models\Contract $contract) {
        abort_unless($contract->personnel_id === auth()->user()->personnel_id
            || auth()->user()->hasPermission('contracts.view'), 403);
        return view('contracts.print', ['contract' => $contract->load('guarantors')]);
    })->name('contracts.print');
    // فیش‌های حقوقی من
    Route::get('/payslips', function () {
        $pid = auth()->user()->personnel_id;
        abort_unless($pid, 403, 'حساب شما به پرونده پرسنلی متصل نیست.');
        return view('my.payslips', [
            'slips' => \App\Models\Payslip::where('personnel_id', $pid)->orderByDesc('year')->orderByDesc('month')->get(),
        ]);
    })->name('payslips');
    Route::get('/payslips/{payslip}/print', function (\App\Models\Payslip $payslip) {
        abort_unless($payslip->personnel_id === auth()->user()->personnel_id
            || auth()->user()->hasPermission('payroll.view'), 403);
        return app(\App\Http\Controllers\PayrollController::class)->printSlip($payslip);
    })->name('payslips.print');
});

/* ربات ثبت هزینه تنخواه (تلگرام/بله/روبیکا) — فقط تنخواه‌داران ثبت‌شده */
Route::post('/api/petty-bot/{channel}/{token}', [\App\Http\Controllers\PettyCashBotController::class, 'webhook'])
    ->name('petty.bot.webhook')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);

/* تاریخچه تغییرات رکوردها (Audit Trail) */
Route::get('/audit/{type}/{id}', function (string $type, int $id) {
    $map = [
        'expense' => \App\Models\PettyCashExpense::class,
        'attendance' => \App\Models\AttendanceRecord::class,
        'shift-override' => \App\Models\ShiftOverride::class,
        'shift-assignment' => \App\Models\ShiftAssignment::class,
        'debt' => \App\Models\PersonnelDebt::class,
        'payslip' => \App\Models\Payslip::class,
        // (v5.45) تاریخچه کامل همه اجزای تنخواه — لاگ دائمی هر اقدام
        'fund' => \App\Models\PettyCashFund::class,
        'charge' => \App\Models\PettyCashCharge::class,
        'statement' => \App\Models\BankStatement::class,
        'txn' => \App\Models\BankTransaction::class,
        'contact' => \App\Models\PettyCashContact::class,
        'contact-number' => \App\Models\PettyCashContactNumber::class,
        'bank-account' => \App\Models\BankAccount::class,
    ];
    abort_unless(isset($map[$type]), 404);
    // (v5.27 امنیتی) تاریخچه رکوردهای حساس فقط با مجوز ماژول مربوطه
    $permMap = ['expense' => 'finance.view', 'attendance' => 'attendance.view', 'shift-override' => 'attendance.view',
                'shift-assignment' => 'attendance.view', 'debt' => 'payroll.view', 'payslip' => 'payroll.view',
                'fund' => 'pettycash.own', 'charge' => 'pettycash.own', 'statement' => 'pettycash.own',
                'txn' => 'pettycash.own', 'contact' => 'pettycash.own', 'contact-number' => 'pettycash.own',
                'bank-account' => 'pettycash.own'];
    abort_unless(request()->user()?->hasPermission($permMap[$type]), 403, 'مجوز مشاهده تاریخچه این رکورد را ندارید.');
    $model = $map[$type]::findOrFail($id);
    return view('audit.history', [
        'model' => $model, 'type' => $type,
        'logs' => \App\Services\AuditLogger::historyFor($model),
    ]);
})->middleware('auth')->name('audit.history');

/* ================= احراز هویت OTP ================= */

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login/otp', [AuthController::class, 'sendOtp'])->name('login.otp');
    Route::post('/login/password', [AuthController::class, 'loginPassword'])->name('login.password');
    Route::get('/login/verify', [AuthController::class, 'showVerify'])->name('login.verify');
    Route::post('/login/verify', [AuthController::class, 'verifyOtp'])->name('login.verify.post');
    /* 📝 (v5.48) ثبت‌نام پرسنل با تعیین رمز — فعال‌سازی پس از تایید مدیر */
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware(['auth', 'perm:users.manage'])->group(function () {
    Route::get('/users', [AuthController::class, 'users'])->name('users.index');
    Route::put('/users/{user}', [AuthController::class, 'updateUser'])->name('users.update');
    Route::put('/users/{user}/profile', [AuthController::class, 'editUser'])->middleware('act:users,edit')->name('users.edit-profile');
    Route::delete('/users/{user}', [AuthController::class, 'deleteUser'])->middleware('act:users,delete')->name('users.destroy');
    /* مدیریت نقش‌ها و سطوح دسترسی با چک‌مارک */
    Route::get('/roles', [\App\Http\Controllers\RoleController::class, 'index'])->name('roles.index');
    Route::post('/roles', [\App\Http\Controllers\RoleController::class, 'store'])->name('roles.store');
    /* (v5.28) پیش‌فرض‌های کارخانه: ساخت نقش‌های استاندارد + بازنشانی + تخصیص خودکار نقش کاربران */
    Route::post('/roles/seed-defaults', [\App\Http\Controllers\RoleController::class, 'seedDefaults'])->name('roles.seed-defaults');
    Route::post('/roles/auto-assign', [\App\Http\Controllers\RoleController::class, 'autoAssign'])->name('roles.auto-assign');
    Route::post('/roles/{role}/reset', [\App\Http\Controllers\RoleController::class, 'resetRole'])->name('roles.reset');
    Route::put('/roles/{role}', [\App\Http\Controllers\RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{role}', [\App\Http\Controllers\RoleController::class, 'destroy'])->name('roles.destroy');
});

/* ================= مغایرت‌گیری مالی صیادان ================= */

/* ================= 🏦 مالی بانکی یکپارچه (v5.17) ================= */

Route::prefix('bankfinance')->name('bankfinance.')->middleware('perm:finance.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\BankFinanceController::class, 'index'])->name('index');
    Route::post('/import', [\App\Http\Controllers\BankFinanceController::class, 'import'])->name('import');
    // دفتر حساب‌های بانکی اشخاص (چند حساب از چند بانک)
    Route::get('/accounts', [\App\Http\Controllers\BankFinanceController::class, 'accounts'])->name('accounts');
    Route::post('/accounts', [\App\Http\Controllers\BankFinanceController::class, 'storeAccount'])->name('accounts.store');
    Route::put('/accounts/{account}', [\App\Http\Controllers\BankFinanceController::class, 'updateAccount'])->name('accounts.update');
    Route::delete('/accounts/{account}', [\App\Http\Controllers\BankFinanceController::class, 'destroyAccount'])->name('accounts.destroy');
    // موضوعات گردش (قابل ایجاد/ویرایش)
    Route::get('/topics', [\App\Http\Controllers\BankFinanceController::class, 'topics'])->name('topics');
    Route::post('/topics', [\App\Http\Controllers\BankFinanceController::class, 'storeTopic'])->name('topics.store');
    Route::put('/topics/{topic}', [\App\Http\Controllers\BankFinanceController::class, 'updateTopic'])->name('topics.update');
    Route::delete('/topics/{topic}', [\App\Http\Controllers\BankFinanceController::class, 'destroyTopic'])->name('topics.destroy');
    // گردش‌ها
    Route::get('/{statement}', [\App\Http\Controllers\BankFinanceController::class, 'show'])->name('show');
    Route::delete('/{statement}', [\App\Http\Controllers\BankFinanceController::class, 'destroy'])->middleware('act:finance,delete')->name('destroy');
    Route::get('/{statement}/export', [\App\Http\Controllers\BankFinanceController::class, 'exportTxns'])->name('export');
    Route::post('/{statement}/purge-excluded', [\App\Http\Controllers\BankFinanceController::class, 'purgeExcluded'])->name('purge');
    Route::put('/txns/{txn}', [\App\Http\Controllers\BankFinanceController::class, 'updateTxn'])->name('txn.update');
    Route::delete('/txns/{txn}', [\App\Http\Controllers\BankFinanceController::class, 'destroyTxn'])->name('txn.destroy');
    Route::post('/txns/{txn}/link', [\App\Http\Controllers\BankFinanceController::class, 'linkTxn'])->name('txn.link');
    Route::post('/txns/{txn}/exclude', [\App\Http\Controllers\BankFinanceController::class, 'excludeTxn'])->name('txn.exclude');
});

/* ================= 💰 صورتحساب یکپارچه صیاد/راننده (v5.17) ================= */

Route::prefix('partyfinance')->name('partyfinance.')->middleware('perm:fisherfinance.view')->group(function () {
    Route::get('/prices', [\App\Http\Controllers\PartyFinanceController::class, 'pricePeriods'])->name('prices');
    Route::post('/prices', [\App\Http\Controllers\PartyFinanceController::class, 'storePricePeriod'])->name('prices.store');
    Route::put('/prices/{period}', [\App\Http\Controllers\PartyFinanceController::class, 'updatePricePeriod'])->name('prices.update');
    Route::delete('/prices/{period}', [\App\Http\Controllers\PartyFinanceController::class, 'destroyPricePeriod'])->name('prices.destroy');
    Route::post('/komati/{fisherman}', [\App\Http\Controllers\PartyFinanceController::class, 'saveKomati'])->name('komati');
    Route::post('/driver-rate/{driver}', [\App\Http\Controllers\PartyFinanceController::class, 'saveDriverRate'])->name('driverrate');
    Route::post('/adjustments', [\App\Http\Controllers\PartyFinanceController::class, 'storeAdjustment'])->name('adjust.store');
    Route::delete('/adjustments/{adjustment}', [\App\Http\Controllers\PartyFinanceController::class, 'destroyAdjustment'])->name('adjust.destroy');
    Route::post('/driver-payments', [\App\Http\Controllers\PartyFinanceController::class, 'storeDriverPayment'])->name('driverpay.store');
    Route::delete('/driver-payments/{payment}', [\App\Http\Controllers\PartyFinanceController::class, 'destroyDriverPayment'])->name('driverpay.destroy');
    Route::get('/{type}/{id}', [\App\Http\Controllers\PartyFinanceController::class, 'statement'])->name('statement');
    Route::get('/{type}/{id}/print', [\App\Http\Controllers\PartyFinanceController::class, 'printStatement'])->name('print');
    Route::post('/{type}/{id}/gl', [\App\Http\Controllers\PartyFinanceController::class, 'postStatementGl'])->name('gl');
});

Route::prefix('fisherfinance')->name('fisherfinance.')->middleware('perm:fisherfinance.view')->group(function () {
    Route::get('/statement', [ReconcileController::class, 'statement'])->name('statement');
    Route::put('/rate/{fisherman}', [ReconcileController::class, 'updateRate'])->name('rate.update');
    Route::get('/monthly', [ReconcileController::class, 'monthly'])->name('monthly');
    Route::post('/monthly/send', [ReconcileController::class, 'sendMonthly'])->name('monthly.send');
    Route::get('/annual', [ReconcileController::class, 'annual'])->name('annual');                       // گزارش سالانه تجمیعی
    Route::get('/settlement/{fisherman}/print', [ReconcileController::class, 'settlementPrint'])->name('settlement.print'); // تسویه چاپی
    Route::post('/scan-duplicates', [ReconcileController::class, 'scanDuplicates'])->name('scan-duplicates');
});

/* ================= نامه‌نگاری اداری ================= */

Route::prefix('letters')->name('letters.')->middleware('perm:letters.view')->group(function () {
    Route::get('/', [LetterController::class, 'index'])->name('index');
    Route::post('/', [LetterController::class, 'store'])->name('store');
    Route::post('/incoming', [LetterController::class, 'storeIncoming'])->name('incoming.store');   // دبیرخانه وارده
    Route::post('/{letter}/followup-done', [LetterController::class, 'followupDone'])->name('followup.done'); // بستن پیگیری
    Route::get('/letterheads', [LetterController::class, 'letterheads'])->name('letterheads');
    Route::post('/letterheads', [LetterController::class, 'storeLetterhead'])->name('letterheads.store');
    Route::put('/letterheads/{letterhead}', [LetterController::class, 'updateLetterhead'])->name('letterheads.update');
    Route::delete('/letterheads/{letterhead}', [LetterController::class, 'destroyLetterhead'])->name('letterheads.destroy');
    Route::get('/letterheads/{letterhead}/calibrate', [LetterController::class, 'calibrate'])->name('letterheads.calibrate');
    Route::get('/signatures', [LetterController::class, 'signatures'])->name('signatures');
    Route::post('/signatures', [LetterController::class, 'storeSignature'])->name('signatures.store');
    Route::put('/signatures/{signature}', [LetterController::class, 'updateSignature'])->name('signatures.update');
    Route::delete('/signatures/{signature}', [LetterController::class, 'destroySignature'])->name('signatures.destroy');
    Route::get('/{letter}', [LetterController::class, 'show'])->name('show');
    Route::put('/{letter}', [LetterController::class, 'update'])->name('update');
    Route::delete('/{letter}', [LetterController::class, 'destroy'])->name('destroy');
    Route::post('/{letter}/submit', [LetterController::class, 'submitForApproval'])->name('submit');
    Route::post('/{letter}/approve', [LetterController::class, 'approve'])->name('approve');
    Route::get('/{letter}/print', [LetterController::class, 'printView'])->name('print');
});

// مشاهده عمومی نامه با اسکن بارکد QR — بدون نیاز به ورود به سامانه
Route::get('/l/{token}', [LetterController::class, 'publicView'])->name('letters.public');

/* ================= نامه‌نگاری سازمانی داخلی (کارتابل) ================= */

Route::prefix('correspondence')->name('correspondence.')->middleware('perm:correspondence.own')->group(function () {
    Route::get('/', [\App\Http\Controllers\InternalLetterController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\InternalLetterController::class, 'store'])->name('store');
    // قالب‌های آماده نامه (قبل از مسیرهای {letter} تا تداخل نکند)
    Route::get('/templates', [\App\Http\Controllers\InternalLetterController::class, 'templates'])->name('templates');
    Route::post('/templates', [\App\Http\Controllers\InternalLetterController::class, 'storeTemplate'])->name('templates.store');
    Route::put('/templates/{template}', [\App\Http\Controllers\InternalLetterController::class, 'updateTemplate'])->name('templates.update');
    Route::delete('/templates/{template}', [\App\Http\Controllers\InternalLetterController::class, 'destroyTemplate'])->name('templates.destroy');
    // پیش‌نویس‌ها
    Route::get('/{letter}/draft', [\App\Http\Controllers\InternalLetterController::class, 'editDraft'])->name('draft.edit');
    Route::put('/{letter}/draft', [\App\Http\Controllers\InternalLetterController::class, 'update'])->name('draft.update');
    Route::delete('/{letter}/draft', [\App\Http\Controllers\InternalLetterController::class, 'destroyDraft'])->name('draft.destroy');
    Route::get('/{letter}', [\App\Http\Controllers\InternalLetterController::class, 'show'])->name('show');
    Route::post('/{letter}/reply', [\App\Http\Controllers\InternalLetterController::class, 'reply'])->name('reply');
    Route::post('/{letter}/refer', [\App\Http\Controllers\InternalLetterController::class, 'refer'])->name('refer');
    Route::post('/{letter}/action', [\App\Http\Controllers\InternalLetterController::class, 'markActionDone'])->name('action');
    Route::post('/{letter}/close', [\App\Http\Controllers\InternalLetterController::class, 'close'])->name('close');
    Route::post('/{letter}/archive', [\App\Http\Controllers\InternalLetterController::class, 'archive'])->name('archive');
    Route::post('/{letter}/sign', [\App\Http\Controllers\InternalLetterController::class, 'sign'])->name('sign');
    Route::get('/{letter}/print', [\App\Http\Controllers\InternalLetterController::class, 'printView'])->name('print');
});

/* ================= فاکتور فروش (معمولی + رسمی) ================= */

Route::prefix('invoices')->name('invoices.')->middleware('perm:invoices.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\InvoiceController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\InvoiceController::class, 'store'])->middleware('perm:invoices.manage')->name('store');
    Route::post('/bulk-moadian', [\App\Http\Controllers\InvoiceController::class, 'bulkSendToMoadian'])->middleware('perm:moadian.manage')->name('bulk-moadian');
    Route::get('/{invoice}', [\App\Http\Controllers\InvoiceController::class, 'show'])->name('show');
    Route::put('/{invoice}', [\App\Http\Controllers\InvoiceController::class, 'update'])->middleware(['perm:invoices.manage', 'act:invoices,edit'])->name('update');
    Route::delete('/{invoice}', [\App\Http\Controllers\InvoiceController::class, 'destroy'])->middleware(['perm:invoices.manage', 'act:invoices,delete'])->name('destroy');
    Route::post('/{invoice}/status', [\App\Http\Controllers\InvoiceController::class, 'setStatus'])->middleware('perm:invoices.manage')->name('status');
    Route::post('/{invoice}/moadian', [\App\Http\Controllers\InvoiceController::class, 'sendToMoadian'])->middleware('perm:moadian.manage')->name('moadian');
    Route::post('/{invoice}/moadian-cancel', [\App\Http\Controllers\InvoiceController::class, 'cancelInMoadian'])->middleware('perm:moadian.manage')->name('moadian-cancel');
    Route::get('/{invoice}/print', [\App\Http\Controllers\InvoiceController::class, 'printView'])->name('print');
});

// نمای عمومی فاکتور با لینک/QR — بدون نیاز به ورود
Route::get('/f/{token}', [\App\Http\Controllers\InvoiceController::class, 'publicView'])->name('invoices.public');

/* ================= پذیرش سیاست‌نامه حریم خصوصی (امضای پیامکی) ================= */

Route::middleware('auth')->group(function () {
    Route::get('/privacy-acceptance', [\App\Http\Controllers\PrivacyAcceptanceController::class, 'show'])->name('privacy.acceptance');
    Route::post('/privacy-acceptance/otp', [\App\Http\Controllers\PrivacyAcceptanceController::class, 'sendOtp'])->name('privacy.acceptance.otp');
    Route::post('/privacy-acceptance/verify', [\App\Http\Controllers\PrivacyAcceptanceController::class, 'verify'])->name('privacy.acceptance.verify');
});

/* ================= گواهی اشتغال به کار (ماده ۱۸۷ ق.کار) ================= */

Route::prefix('certificates')->name('certificates.')->middleware('auth')->group(function () {
    Route::get('/', [\App\Http\Controllers\EmploymentCertificateController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\EmploymentCertificateController::class, 'store'])->name('store');
    Route::post('/{certificate}/approve', [\App\Http\Controllers\EmploymentCertificateController::class, 'approve'])->name('approve');
    Route::post('/{certificate}/reject', [\App\Http\Controllers\EmploymentCertificateController::class, 'reject'])->name('reject');
    Route::get('/{certificate}/print', [\App\Http\Controllers\EmploymentCertificateController::class, 'printView'])->name('print');
});

// اصالت‌سنجی عمومی گواهی اشتغال با QR — بدون ورود
Route::get('/c/{token}', [\App\Http\Controllers\EmploymentCertificateController::class, 'publicView'])->name('certificates.public');

/* ================= بانک شناسه کالا/خدمت (stuffid.tax.gov.ir) ================= */

Route::prefix('stuff-ids')->name('stuffids.')->middleware('perm:invoices.view')->group(function () {
    Route::get('/search', [\App\Http\Controllers\StuffIdController::class, 'search'])->name('search');
    Route::get('/export-excel', [\App\Http\Controllers\StuffIdController::class, 'exportExcel'])->name('export');
    Route::post('/refresh', [\App\Http\Controllers\StuffIdController::class, 'refresh'])->middleware('perm:moadian.manage')->name('refresh');
    Route::post('/import', [\App\Http\Controllers\StuffIdController::class, 'import'])->middleware('perm:moadian.manage')->name('import');
});

/* ================= سامانه مودیان — صورتحساب الکترونیکی ================= */

Route::prefix('moadian')->name('moadian.')->middleware('perm:moadian.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\MoadianController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\MoadianController::class, 'store'])->middleware('perm:moadian.manage')->name('store');
    Route::get('/settings', [\App\Http\Controllers\MoadianController::class, 'settings'])->middleware('perm:moadian.manage')->name('settings');
    Route::post('/settings', [\App\Http\Controllers\MoadianController::class, 'saveSettings'])->middleware('perm:moadian.manage')->name('settings.save');
    Route::post('/test-connection', [\App\Http\Controllers\MoadianController::class, 'testConnection'])->middleware('perm:moadian.manage')->name('test');
    Route::get('/{invoice}', [\App\Http\Controllers\MoadianController::class, 'show'])->name('show');
    Route::put('/{invoice}', [\App\Http\Controllers\MoadianController::class, 'update'])->middleware(['act:moadian,edit', 'perm:moadian.manage'])->name('update');
    Route::delete('/{invoice}', [\App\Http\Controllers\MoadianController::class, 'destroy'])->middleware(['act:moadian,delete', 'perm:moadian.manage'])->name('destroy');
    Route::post('/{invoice}/send', [\App\Http\Controllers\MoadianController::class, 'send'])->middleware('perm:moadian.manage')->name('send');
    Route::post('/{invoice}/inquiry', [\App\Http\Controllers\MoadianController::class, 'inquiry'])->name('inquiry');
    Route::post('/{invoice}/referral', [\App\Http\Controllers\MoadianController::class, 'createReferral'])->middleware('perm:moadian.manage')->name('referral');
    Route::get('/{invoice}/print', [\App\Http\Controllers\MoadianController::class, 'printView'])->name('print');
});

// نسخه آنلاین صورتجلسه حمل با اسکن QR — بدون نیاز به ورود
Route::get('/s/{token}', [\App\Http\Controllers\ShipmentController::class, 'publicView'])->name('shipments.public');

/* ================= نامه بانکی واریز حقوق (v5.6) ================= */

Route::prefix('bank-letters')->name('bankletter.')->middleware('perm:payroll.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\BankPayrollLetterController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\BankPayrollLetterController::class, 'store'])->middleware('perm:payroll.manage')->name('store');
    Route::get('/{letter}', [\App\Http\Controllers\BankPayrollLetterController::class, 'show'])->name('show');
    Route::put('/{letter}', [\App\Http\Controllers\BankPayrollLetterController::class, 'update'])->middleware(['act:bankletter,edit', 'perm:payroll.manage'])->name('update');
    Route::delete('/{letter}', [\App\Http\Controllers\BankPayrollLetterController::class, 'destroy'])->middleware(['act:bankletter,delete', 'perm:payroll.manage'])->name('destroy');
    Route::get('/{letter}/print', [\App\Http\Controllers\BankPayrollLetterController::class, 'printView'])->name('print');
    Route::get('/{letter}/excel', [\App\Http\Controllers\BankPayrollLetterController::class, 'exportExcel'])->name('excel');  // (v5.26) خروجی اکسل
    Route::get('/{letter}/pdf', [\App\Http\Controllers\BankPayrollLetterController::class, 'exportPdf'])->name('pdf');        // (v5.26) دانلود PDF
    Route::post('/{letter}/sent', [\App\Http\Controllers\BankPayrollLetterController::class, 'markSent'])->middleware('perm:payroll.manage')->name('sent');
    Route::post('/{letter}/pay-all', [\App\Http\Controllers\BankPayrollLetterController::class, 'payAll'])->middleware('perm:payroll.manage')->name('pay-all');
    Route::post('/items/{item}/pay', [\App\Http\Controllers\BankPayrollLetterController::class, 'payItem'])->middleware('perm:payroll.manage')->name('pay-item');
});

// نسخه آنلاین عمومی نامه بانکی با اسکن بارکد اختصاصی ماه — بدون لاگین
Route::get('/b/{token}', [\App\Http\Controllers\BankPayrollLetterController::class, 'publicView'])->name('bankletter.public');

/* ═══ (v5.22) نسخه آنلاین عمومی فرم‌های چاپی با بارکد اختصاصی — بدون لاگین ═══ */
Route::get('/frm/leave/{token}', [MoneyRequestController::class, 'publicLeaveForm'])->name('public.leave-form');
Route::get('/frm/money/{token}', [MoneyRequestController::class, 'publicMoneyForm'])->name('public.money-form');
Route::get('/pf/{token}', [\App\Http\Controllers\PartyFinanceController::class, 'publicStatement'])->name('public.party-statement'); // صورتحساب آنلاین صیاد/راننده

/* ================= سامانه جامع تجارت — NTSW (v5.8) ================= */

Route::prefix('ntsw')->name('ntsw.')->middleware('perm:sales.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\NtswController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\NtswController::class, 'store'])->name('store');
    Route::get('/{order}', [\App\Http\Controllers\NtswController::class, 'show'])->name('show');
    Route::put('/{order}', [\App\Http\Controllers\NtswController::class, 'update'])->middleware('act:ntsw,edit')->name('update');
    Route::delete('/{order}', [\App\Http\Controllers\NtswController::class, 'destroy'])->middleware('act:ntsw,delete')->name('destroy');
    Route::post('/{order}/status', [\App\Http\Controllers\NtswController::class, 'setStatus'])->name('status');
    Route::post('/{order}/extend', [\App\Http\Controllers\NtswController::class, 'extend'])->name('extend');
    Route::post('/{order}/items', [\App\Http\Controllers\NtswController::class, 'addItem'])->name('items.add');
    Route::delete('/{order}/items/{item}', [\App\Http\Controllers\NtswController::class, 'removeItem'])->name('items.remove');
    Route::post('/{order}/licenses', [\App\Http\Controllers\NtswController::class, 'addLicense'])->name('licenses.add');
    Route::put('/{order}/licenses/{license}', [\App\Http\Controllers\NtswController::class, 'updateLicense'])->name('licenses.update');
    Route::delete('/{order}/licenses/{license}', [\App\Http\Controllers\NtswController::class, 'removeLicense'])->name('licenses.remove');
    Route::post('/{order}/currency', [\App\Http\Controllers\NtswController::class, 'addCurrencyOp'])->name('currency.add');
    Route::delete('/{order}/currency/{op}', [\App\Http\Controllers\NtswController::class, 'removeCurrencyOp'])->name('currency.remove');
    Route::post('/{order}/customs', [\App\Http\Controllers\NtswController::class, 'addCustomsOp'])->name('customs.add');
    Route::delete('/{order}/customs/{op}', [\App\Http\Controllers\NtswController::class, 'removeCustomsOp'])->name('customs.remove');
    Route::post('/{order}/settle-commitment', [\App\Http\Controllers\NtswController::class, 'settleCommitment'])->name('settle');
    Route::post('/{order}/sync-api', [\App\Http\Controllers\NtswController::class, 'syncApi'])->name('sync-api');
    Route::get('/api/settings', [\App\Http\Controllers\NtswController::class, 'apiSettings'])->middleware('perm:system.manage')->name('api-settings');
    Route::post('/api/settings', [\App\Http\Controllers\NtswController::class, 'saveApiSettings'])->middleware('perm:system.manage')->name('api-settings.save');
});

// تجارت داخلی NTSW (v5.10) — فاکتور الکترونیکی/انتقال مالکیت/انتقال مکان
Route::prefix('ntsw-domestic')->name('ntsw.domestic.')->middleware('perm:sales.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\NtswController::class, 'domestic'])->name('index');
    Route::post('/', [\App\Http\Controllers\NtswController::class, 'storeDomestic'])->name('store');
    Route::put('/{doc}/status', [\App\Http\Controllers\NtswController::class, 'updateDomesticStatus'])->name('status');
    Route::delete('/{doc}', [\App\Http\Controllers\NtswController::class, 'destroyDomestic'])->name('destroy');
});

/* ================= حسابداری دوبل (v5.13) ================= */

Route::prefix('gl')->name('gl.')->middleware('perm:finance.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\GlController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\GlController::class, 'store'])->name('store');
    Route::post('/post-payroll', [\App\Http\Controllers\GlController::class, 'postPayroll'])->name('post-payroll');
    Route::post('/post-accrual', [\App\Http\Controllers\GlController::class, 'postAccrual'])->name('post-accrual'); // 🧮 (v5.54) تعهدی عیدی/سنوات
    Route::post('/post-invoices', [\App\Http\Controllers\GlController::class, 'postInvoices'])->name('post-invoices');
    Route::get('/trial', [\App\Http\Controllers\GlController::class, 'trial'])->name('trial');
    Route::get('/profit-loss', [\App\Http\Controllers\GlController::class, 'profitLoss'])->name('profit-loss'); // 📈 (v5.49)
    Route::get('/ledger/{account}', [\App\Http\Controllers\GlController::class, 'ledger'])->name('ledger');
    Route::get('/export-journal', [\App\Http\Controllers\GlController::class, 'exportJournal'])->name('export-journal');
    Route::delete('/{entry}', [\App\Http\Controllers\GlController::class, 'destroy'])->middleware('act:gl,delete')->name('destroy');
});

/* ================= امضای مطمئن (v5.13) ================= */

Route::prefix('secure-sign')->name('securesign.')->middleware('auth')->group(function () {
    Route::get('/', [\App\Http\Controllers\SecureSignController::class, 'index'])->name('index');
    Route::post('/keys', [\App\Http\Controllers\SecureSignController::class, 'generateKeys'])->name('keys');
    Route::post('/sign', [\App\Http\Controllers\SecureSignController::class, 'sign'])->name('sign');
    Route::post('/{sig}/revoke', [\App\Http\Controllers\SecureSignController::class, 'revoke'])->name('revoke');
});
// اصالت‌سنجی عمومی امضای مطمئن — بدون لاگین
Route::get('/v/{token}', [\App\Http\Controllers\SecureSignController::class, 'publicVerify'])->name('securesign.verify');

/* ================= 🏛 داشبورد مدیرعامل (v5.49) ================= */

Route::get('/executive', [\App\Http\Controllers\ExecutiveController::class, 'index'])->middleware('perm:finance.view')->name('executive.index');
// ☀️ (v5.55) ارسال دستی/آزمایشی خلاصه صبحگاهی مدیرعامل
Route::post('/executive/digest', [\App\Http\Controllers\ExecutiveController::class, 'sendDigest'])->middleware('perm:finance.view')->name('executive.digest');

/* ═══ 👥 (v5.56) داشبورد سرپرست «تیم من» — زیرمجموعه‌های مستقیم چارت (بدون داده مزدی) ═══ */
Route::get('/team', [\App\Http\Controllers\TeamController::class, 'index'])->middleware('auth')->name('team.index');

/* ═══ 📢 (v5.56) ابلاغیه رسمی با تایید خواندن (Read-Confirm) ═══ */
Route::prefix('announcements')->name('announcements.')->middleware('auth')->group(function () {
    Route::get('/', [\App\Http\Controllers\AnnouncementController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\AnnouncementController::class, 'store'])->middleware('perm:personnel.manage')->name('store');
    Route::get('/{announcement}', [\App\Http\Controllers\AnnouncementController::class, 'show'])->name('show');
    Route::post('/{announcement}/confirm', [\App\Http\Controllers\AnnouncementController::class, 'confirm'])->name('confirm');
    Route::post('/{announcement}/remind', [\App\Http\Controllers\AnnouncementController::class, 'remind'])->middleware('perm:personnel.manage')->name('remind');
    Route::post('/{announcement}/toggle', [\App\Http\Controllers\AnnouncementController::class, 'toggle'])->middleware('perm:personnel.manage')->name('toggle');
});

/* ═══ 🩺 (v5.57) سلامت سامانه + نشست‌های فعال با قطع تکی ═══ */
Route::prefix('health')->name('health.')->middleware(['auth', 'perm:system.manage'])->group(function () {
    Route::get('/', [\App\Http\Controllers\HealthController::class, 'index'])->name('index');
    Route::post('/sessions/{usession}/kill', [\App\Http\Controllers\HealthController::class, 'killSession'])->name('kill-session');
});
// قطع نشست‌های «خود» کاربر از صفحه امنیت حساب — بدون نیاز به مجوز مدیریتی
Route::post('/security/sessions/{usession}/kill', [\App\Http\Controllers\HealthController::class, 'killOwnSession'])
    ->middleware('auth')->name('security.kill-session');

/* ═══ 📅 (v5.55) تقویم iCal شیفت‌ها — لینک توکن‌دار شخصی (بدون لاگین؛ تقویم گوشی کوکی ندارد) ═══ */
Route::get('/ical/{token}', [\App\Http\Controllers\IcalController::class, 'shifts'])->name('ical.shifts');
Route::post('/profile/ical-reset', [\App\Http\Controllers\IcalController::class, 'reset'])->middleware('auth')->name('profile.ical-reset');

/* ================= هوش تجاری (v5.13) ================= */

Route::get('/bi', [\App\Http\Controllers\BiController::class, 'index'])->middleware('perm:finance.view')->name('bi.index');

/* ================= چنددفتری (v5.13) ================= */

Route::prefix('company-books')->name('companybook.')->middleware('perm:system.manage')->group(function () {
    Route::get('/', [\App\Http\Controllers\CompanyBookController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\CompanyBookController::class, 'store'])->name('store');
    Route::put('/{company}', [\App\Http\Controllers\CompanyBookController::class, 'update'])->name('update');
    Route::delete('/{company}', [\App\Http\Controllers\CompanyBookController::class, 'destroy'])->name('destroy');
});
Route::post('/company-books/switch', [\App\Http\Controllers\CompanyBookController::class, 'switch'])->middleware('auth')->name('companybook.switch');

/* ================= دیتابیس‌های جانبی (v5.13) ================= */

Route::prefix('datastores')->name('datastores.')->middleware('perm:system.manage')->group(function () {
    Route::get('/', [\App\Http\Controllers\DataStoreController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\DataStoreController::class, 'store'])->name('store');
    Route::delete('/{key}', [\App\Http\Controllers\DataStoreController::class, 'destroy'])->name('destroy');
    Route::post('/assign', [\App\Http\Controllers\DataStoreController::class, 'assign'])->name('assign');
});

/* ================= صندوق گفتگوی مشتریان (v5.12) ================= */

Route::prefix('customer-threads')->name('cthreads.')->middleware('perm:sales.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\CustomerThreadController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\CustomerThreadController::class, 'store'])->name('store');
    Route::get('/{thread}', [\App\Http\Controllers\CustomerThreadController::class, 'show'])->name('show');
    Route::post('/{thread}/reply', [\App\Http\Controllers\CustomerThreadController::class, 'reply'])->name('reply');
    Route::post('/{thread}/status', [\App\Http\Controllers\CustomerThreadController::class, 'setStatus'])->name('status');
    Route::post('/{thread}/assign', [\App\Http\Controllers\CustomerThreadController::class, 'assign'])->name('assign');
    Route::delete('/{thread}', [\App\Http\Controllers\CustomerThreadController::class, 'destroy'])->middleware('act:customers,delete')->name('destroy');
});

// گفتگوی عمومی مشتری با توکن — بدون لاگین
Route::get('/t/{token}', [\App\Http\Controllers\CustomerThreadController::class, 'publicView'])->name('cthreads.public');
Route::post('/t/{token}/reply', [\App\Http\Controllers\CustomerThreadController::class, 'publicReply'])->name('cthreads.public-reply');

/* ================= مرکز پیام‌رسان‌ها + بانک پروکسی (v5.6) ================= */

Route::prefix('messengers')->name('messengers.')->middleware(['auth', 'module:messengers'])->group(function () {
    Route::get('/', [\App\Http\Controllers\MessengerHubController::class, 'index'])->name('index');
    Route::post('/refresh-proxies', [\App\Http\Controllers\MessengerHubController::class, 'refreshProxies'])->name('refresh-proxies');
    Route::post('/sources', [\App\Http\Controllers\MessengerHubController::class, 'saveSources'])->middleware('perm:system.manage')->name('save-sources');
    Route::get('/proxies.json', [\App\Http\Controllers\MessengerHubController::class, 'proxiesJson'])->name('proxies-json');
});

// فرم عمومی درخواست همکاری (استخدام) — بدون نیاز به ورود
Route::get('/jobs/{position}', [\App\Http\Controllers\RecruitmentController::class, 'publicForm'])->name('jobs.public');
Route::post('/jobs/{position}', [\App\Http\Controllers\RecruitmentController::class, 'publicStore'])->name('jobs.public.store');


/* ================= پروفایل و تغییر رمز ================= */

Route::middleware('auth')->group(function () {
    Route::get('/profile', [\App\Http\Controllers\AuthController::class, 'showProfile'])->name('profile');
    Route::post('/profile/password', [\App\Http\Controllers\AuthController::class, 'updatePassword'])->name('profile.password');
});

/* ================= بک‌آپ ================= */

Route::prefix('backups')->name('backups.')->middleware(['auth', 'perm:system.manage'])->group(function () {
    Route::get('/', [\App\Http\Controllers\BackupController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\BackupController::class, 'create'])->name('create');
    Route::post('/settings', [\App\Http\Controllers\BackupController::class, 'saveSettings'])->name('settings');
    Route::post('/{backup}/send', [\App\Http\Controllers\BackupController::class, 'send'])->name('send');
    Route::post('/{backup}/confirm-download', [\App\Http\Controllers\BackupController::class, 'confirmDownload'])->name('confirm');
    Route::post('/{backup}/verify', [\App\Http\Controllers\BackupController::class, 'verifyBackup'])->name('verify');   // ♻️ (v5.49) راستی‌آزمایی سلامت
    Route::post('/{backup}/restore', [\App\Http\Controllers\BackupController::class, 'restore'])->name('restore');      // ♻️ (v5.49) بازیابی با رمز مدیر
    Route::delete('/{backup}', [\App\Http\Controllers\BackupController::class, 'destroy'])->name('destroy');
});
// دانلود بک‌آپ با توکن امن (لینک داخل ربات — بدون لاگین)
Route::get('/backup-download/{token}', [\App\Http\Controllers\BackupController::class, 'download'])->name('backups.download');

/* ================= تنظیمات و شخصی‌سازی ================= */

// سرو امن فایل‌های پیوست (گواهی پزشکی و...) — فقط با لاگین
/* ═══ سرو امن فایل‌های آپلودی (رفع ایراد بخش ۴ گزارش انطباق) ═══
 * پرونده پزشکی/نظام‌وظیفه/بیومتریک/رسیدها دیگر با لینک مستقیم عمومی سرو
 * نمی‌شوند؛ این مسیر با احراز هویت + کنترل مجوز پوشه (Media::FOLDER_PERMS)
 * فایل را برمی‌گرداند و پوشه‌های فوق‌حساس .htaccess منع مستقیم دارند. */
Route::get('/media/{encoded}', function (string $encoded) {
    $rel = \App\Services\Media::decode($encoded);
    abort_if(!$rel, 404);
    abort_unless(\App\Services\Media::authorized($rel, request()->user()), 403,
        'دسترسی به این فایل نیازمند مجوز است (حفاظت داده‌های شخصی — ماده ۱۷ ق.جرایم رایانه‌ای).');
    $path = \App\Services\Media::absolutePath($rel);
    abort_unless(is_file($path), 404);
    return response()->file($path);
})->middleware('auth')->name('media.file');

Route::get('/storage-file/{encoded}', function (string $encoded) {
    $rel = base64_decode($encoded, true);
    // ضد Path Traversal: فقط پوشه‌های مجاز
    if (!$rel || str_contains($rel, '..') || !preg_match('#^(leave-attachments|debt-agreements)/#', $rel)) abort(404);
    $path = storage_path('app/' . $rel);
    if (!is_file($path)) abort(404);
    return response()->file($path);
})->middleware('auth')->name('storage.file');

// سرو فایل‌های برندینگ بدون نیاز به symlink (برای هاست‌هایی که storage:link بسته است)
Route::get('/storage/branding/{file}', function (string $file) {
    abort_if(str_contains($file, '..') || str_contains($file, '/'), 404);
    $path = storage_path('app/public/branding/' . $file);
    abort_unless(file_exists($path), 404);
    return response()->file($path, ['Cache-Control' => 'public, max-age=86400']);
})->where('file', '[A-Za-z0-9._-]+')->name('branding.file');

/* ═══ (v5.30) جایگزین کامل symlink استوریج — مخصوص هاست‌های اشتراکی ═══
 * روی بسیاری از هاست‌ها ساخت symlink بسته است یا پس از انتقال پروژه
 * (تغییر مسیر خانه) symlink مطلقِ public/storage می‌شکند؛ نتیجه: لوگوها،
 * سربرگ‌ها، امضاها و عکس‌های انبار لود نمی‌شوند.
 * این مسیر فقط وقتی فعال می‌شود که فایل فیزیکی (symlink سالم) وجود نداشته
 * باشد (قانون !-f در public/.htaccess) و فقط «پوشه‌های عمومی» استوریج را
 * سرو می‌کند — پوشه‌های حساس (پزشکی/بیومتریک/رسیدها و ...) طبق قبل فقط
 * از مسیر امن /media با احراز هویت و مجوز سرو می‌شوند. */
Route::get('/storage/{path}', function (string $path) {
    // ضد Path Traversal + وایت‌لیست پوشه‌های عمومی (همان‌هایی که symlink عمومی می‌کرد)
    abort_if(str_contains($path, '..'), 404);
    abort_unless(preg_match('#^(branding|letterheads|signatures|warehouse|trainings)/[A-Za-z0-9._/-]+$#u', $path), 404);
    $full = storage_path('app/public/' . $path);
    abort_unless(is_file($full), 404);
    return response()->file($full, ['Cache-Control' => 'public, max-age=86400']);
})->where('path', '.*')->name('storage.public');

Route::prefix('settings')->name('settings.')->middleware(['auth', 'perm:system.manage'])->group(function () {
    Route::get('/', [\App\Http\Controllers\SettingsController::class, 'index'])->name('index');
    Route::post('/identity', [\App\Http\Controllers\SettingsController::class, 'saveIdentity'])->name('identity');
    Route::post('/logos', [\App\Http\Controllers\SettingsController::class, 'saveLogos'])->name('logos');
    Route::post('/logo-reset', [\App\Http\Controllers\SettingsController::class, 'resetLogo'])->name('logo.reset');
    Route::post('/colors', [\App\Http\Controllers\SettingsController::class, 'saveColors'])->name('colors');
    Route::post('/colors-reset', [\App\Http\Controllers\SettingsController::class, 'resetColors'])->name('colors.reset');
    Route::post('/system', [\App\Http\Controllers\SettingsController::class, 'saveSystem'])->name('system');
    Route::post('/advanced', [\App\Http\Controllers\SettingsController::class, 'saveAdvanced'])->name('advanced');
    Route::post('/department-grace', [\App\Http\Controllers\SettingsController::class, 'saveDepartmentGrace'])->name('department-grace'); // 🏭 (v5.54)
    Route::post('/zohal', [\App\Http\Controllers\SettingsController::class, 'saveZohal'])->name('zohal'); // (v5.39) توکن استعلام زحل
    /* سیاست‌نامه حریم خصوصی + تعهدنامه محرمانگی (چاپی) */
    Route::get('/privacy-policy', fn () => view('settings.privacy-policy'))->name('privacy');
    /* تغییرات نسخه (Changelog) — نمایش تاریخچه کامل نسخه‌ها */
    Route::get('/changelog', fn () => view('settings.changelog'))->name('changelog');
});

/* ================= بروزرسانی آنلاین سامانه (لینک ZIP) ================= */

Route::prefix('updates')->name('updates.')->middleware(['auth', 'perm:system.manage'])->group(function () {
    Route::get('/', [\App\Http\Controllers\UpdateController::class, 'index'])->name('index');
    Route::post('/download', [\App\Http\Controllers\UpdateController::class, 'download'])->name('download');
    Route::post('/{update}/apply', [\App\Http\Controllers\UpdateController::class, 'apply'])->name('apply');
    Route::get('/{update}/log', [\App\Http\Controllers\UpdateController::class, 'log'])->name('log');
    Route::delete('/{update}', [\App\Http\Controllers\UpdateController::class, 'destroy'])->name('destroy');
});

/* ================= تنخواه‌گردان ================= */

Route::prefix('pettycash')->name('pettycash.')->middleware('auth')->group(function () {
    Route::get('/{fund}/print', [\App\Http\Controllers\PettyCashController::class, 'printStatement'])->name('print');
    Route::get('/', [\App\Http\Controllers\PettyCashController::class, 'index'])->name('index');
    Route::post('/funds', [\App\Http\Controllers\PettyCashController::class, 'storeFund'])->name('funds.store');
    /* (v5.38) ویرایش/حذف کامل همه بخش‌های تنخواه: تنخواه، شارژ، تخصیص تراکنش، هزینه سرجمع، ارجاع بازبینی */
    Route::put('/funds/{fund}', [\App\Http\Controllers\PettyCashController::class, 'updateFund'])->name('funds.update');
    Route::delete('/funds/{fund}', [\App\Http\Controllers\PettyCashController::class, 'destroyFund'])->name('funds.destroy');
    Route::put('/charges/{charge}', [\App\Http\Controllers\PettyCashController::class, 'updateCharge'])->name('charges.update');
    Route::delete('/charges/{charge}', [\App\Http\Controllers\PettyCashController::class, 'destroyCharge'])->name('charges.destroy');
    Route::post('/txns/{txn}/detach', [\App\Http\Controllers\PettyCashController::class, 'detachTxn'])->name('txn.detach');
    /* (v5.39) دسته‌بندی واریزها + دفترچه مخاطبین (واریزکننده/دریافت‌کننده) + استعلام کارت/شبا زحل */
    Route::post('/txns/{txn}/classify', [\App\Http\Controllers\PettyCashController::class, 'classifyTxn'])->name('txn.classify');
    Route::get('/hub/contacts', [\App\Http\Controllers\PettyCashController::class, 'hubContacts'])->name('hub.contacts'); // (v5.40) ⚠ مسیر ثابت قبل از /{fund}/contacts
    Route::get('/{fund}/contacts', [\App\Http\Controllers\PettyCashController::class, 'contacts'])->name('contacts');
    Route::get('/{fund}/contacts/{contact}', [\App\Http\Controllers\PettyCashController::class, 'showContact'])->name('contacts.show'); // (v5.41) پروفایل مخاطب
    Route::post('/{fund}/contacts', [\App\Http\Controllers\PettyCashController::class, 'storeContact'])->name('contacts.store');
    /* ⚖ (v5.41) مغایرت‌گیری شارژ دفتری ↔ واریز بانکی */
    Route::get('/{fund}/reconcile', [\App\Http\Controllers\PettyCashController::class, 'reconcile'])->name('reconcile');
    Route::post('/{fund}/reconcile/auto', [\App\Http\Controllers\PettyCashController::class, 'reconcileAuto'])->name('reconcile.auto');
    Route::post('/{fund}/reconcile/match', [\App\Http\Controllers\PettyCashController::class, 'reconcileMatch'])->name('reconcile.match');
    Route::post('/{fund}/reconcile/unmatch/{charge}', [\App\Http\Controllers\PettyCashController::class, 'reconcileUnmatch'])->name('reconcile.unmatch');
    Route::post('/{fund}/reconcile/create-charge', [\App\Http\Controllers\PettyCashController::class, 'reconcileCreateCharge'])->name('reconcile.create-charge');
    Route::put('/{fund}/contacts/{contact}', [\App\Http\Controllers\PettyCashController::class, 'updateContact'])->name('contacts.update');
    Route::delete('/{fund}/contacts/{contact}', [\App\Http\Controllers\PettyCashController::class, 'destroyContact'])->name('contacts.destroy');
    Route::post('/{fund}/contact-numbers', [\App\Http\Controllers\PettyCashController::class, 'storeContactNumber'])->name('contact-numbers.store');
    Route::put('/{fund}/contact-numbers/{number}', [\App\Http\Controllers\PettyCashController::class, 'updateContactNumber'])->name('contact-numbers.update');
    Route::delete('/{fund}/contact-numbers/{number}', [\App\Http\Controllers\PettyCashController::class, 'destroyContactNumber'])->name('contact-numbers.destroy');
    Route::post('/{fund}/collect-numbers', [\App\Http\Controllers\PettyCashController::class, 'collectNumbers'])->name('collect-numbers');
    Route::post('/{fund}/inquire-numbers', [\App\Http\Controllers\PettyCashController::class, 'inquireNumbers'])->name('inquire-numbers');
    Route::put('/expenses/{expense}/grouped', [\App\Http\Controllers\PettyCashController::class, 'updateGroupedExpense'])->name('expenses.grouped.update');
    Route::post('/expenses/{expense}/assign-reviewer', [\App\Http\Controllers\PettyCashController::class, 'assignReviewer'])->name('expenses.assign-reviewer');
    /* (v5.31) تنخواه پیشرفته: درون‌ریزی صورتحساب بانکی + تفکیک نوع + هزینه سرجمع + گزارش دوره‌ای
     * ⚠ مسیرهای ثابت پیش از /{fund} تعریف می‌شوند */
    Route::get('/expenses/{expense}/items-print', [\App\Http\Controllers\PettyCashController::class, 'printExpenseItems'])->name('expenses.items-print');
    /* 🧾 (v5.44) مشاهده و ویرایش دقیق ریز اقلام هزینه در دفتر هزینه‌ها */
    Route::get('/expenses/{expense}/items', [\App\Http\Controllers\PettyCashController::class, 'expenseItems'])->name('expenses.items');
    Route::post('/expenses/{expense}/items', [\App\Http\Controllers\PettyCashController::class, 'storeExpenseItem'])->name('expenses.items.store');
    Route::put('/expenses/{expense}/items/{item}', [\App\Http\Controllers\PettyCashController::class, 'updateExpenseItem'])->name('expenses.items.update');
    Route::delete('/expenses/{expense}/items/{item}', [\App\Http\Controllers\PettyCashController::class, 'destroyExpenseItem'])->name('expenses.items.destroy');
    /* (v5.35) هاب تنخواه — صفحات مستقل منو (مسیرهای ثابت پیش از /{fund}) */
    Route::get('/hub/import', [\App\Http\Controllers\PettyCashController::class, 'hubImport'])->name('hub.import');
    Route::post('/hub/import', [\App\Http\Controllers\PettyCashController::class, 'quickImport'])->name('hub.import.store'); // (v5.37) آپلود بدون نیاز به تنخواه قبلی
    Route::get('/hub/statements', [\App\Http\Controllers\PettyCashController::class, 'hubStatements'])->name('hub.statements');
    Route::post('/hub/statements/bulk-destroy', [\App\Http\Controllers\PettyCashController::class, 'bulkDestroyStatements'])->name('hub.statements.bulk-destroy'); // (v5.42) حذف گروهی
    /* 🗂 (v5.43) آرشیو تفکیکی گردش حساب: سال ← شماره حساب ← ماه شمسی (مسیرهای ثابت قبل از /{fund}) */
    Route::get('/ledger', [\App\Http\Controllers\PettyCashController::class, 'ledger'])->name('ledger');
    Route::get('/ledger/{jyear}/{jmonth}/{account}', [\App\Http\Controllers\PettyCashController::class, 'ledgerMonth'])
        ->whereNumber('jyear')->whereNumber('jmonth')->name('ledger.month');
    Route::get('/hub/expenses', [\App\Http\Controllers\PettyCashController::class, 'hubExpenses'])->name('hub.expenses');
    Route::get('/hub/reports', [\App\Http\Controllers\PettyCashController::class, 'hubReports'])->name('hub.reports');
    Route::get('/hub/exports', [\App\Http\Controllers\PettyCashController::class, 'hubExports'])->name('hub.exports');
    /* 🤖 (v5.45) مدیریت ربات ثبت هزینه از بخش تنخواه (مسیر ثابت قبل از /{fund}) */
    Route::get('/bot-settings', [\App\Http\Controllers\PettyCashController::class, 'botSettings'])->name('bot-settings');
    Route::post('/bot-settings', [\App\Http\Controllers\PettyCashController::class, 'saveBotSettings'])->name('bot-settings.save');
    /* 🚀 (v5.46) داشبورد + هشدار + سند GL + دوره‌ها + الگوها + OCR + خروجی حسابداری */
    Route::get('/dashboard', [\App\Http\Controllers\PettyCashController::class, 'dashboard'])->name('dashboard');
    Route::post('/run-alerts', [\App\Http\Controllers\PettyCashController::class, 'runAlerts'])->name('run-alerts');
    Route::post('/expenses/{expense}/post-gl', [\App\Http\Controllers\PettyCashController::class, 'postExpenseGl'])->name('expenses.post-gl');
    Route::get('/{fund}/periods', [\App\Http\Controllers\PettyCashController::class, 'periods'])->name('periods');
    Route::post('/{fund}/periods/close', [\App\Http\Controllers\PettyCashController::class, 'closePeriod'])->name('periods.close');
    Route::post('/{fund}/periods/{period}/reopen', [\App\Http\Controllers\PettyCashController::class, 'reopenPeriod'])->name('periods.reopen');
    Route::get('/{fund}/periods/{period}/print', [\App\Http\Controllers\PettyCashController::class, 'printPeriod'])->name('periods.print');
    Route::get('/{fund}/templates', [\App\Http\Controllers\PettyCashController::class, 'templates'])->name('templates');
    Route::post('/{fund}/templates', [\App\Http\Controllers\PettyCashController::class, 'storeTemplate'])->name('templates.store');
    Route::put('/{fund}/templates/{template}', [\App\Http\Controllers\PettyCashController::class, 'updateTemplate'])->name('templates.update');
    Route::delete('/{fund}/templates/{template}', [\App\Http\Controllers\PettyCashController::class, 'destroyTemplate'])->name('templates.destroy');
    Route::post('/{fund}/templates/{template}/use', [\App\Http\Controllers\PettyCashController::class, 'useTemplate'])->name('templates.use');
    Route::post('/{fund}/ocr-receipt', [\App\Http\Controllers\PettyCashController::class, 'ocrReceipt'])->name('ocr-receipt');
    Route::get('/{fund}/export-accounting', [\App\Http\Controllers\PettyCashController::class, 'exportAccounting'])->name('export-accounting');
    /* (v5.35) خروجی PDF/Excel همه بخش‌های تنخواه — format: xlsx | pdf */
    Route::get('/export/{format}', [\App\Http\Controllers\PettyCashController::class, 'exportFunds'])->whereIn('format', ['xlsx', 'pdf'])->name('export.funds');
    Route::get('/expenses/{expense}/items-export/{format}', [\App\Http\Controllers\PettyCashController::class, 'exportExpenseItems'])->whereIn('format', ['xlsx', 'pdf'])->name('expenses.items-export');
    Route::get('/{fund}/export/{format}', [\App\Http\Controllers\PettyCashController::class, 'exportFund'])->whereIn('format', ['xlsx', 'pdf'])->name('export.fund');
    Route::get('/{fund}/report-export/{format}', [\App\Http\Controllers\PettyCashController::class, 'exportReport'])->whereIn('format', ['xlsx', 'pdf'])->name('export.report');
    Route::get('/{fund}/statements/{statement}/export/{format}', [\App\Http\Controllers\PettyCashController::class, 'exportStatement'])->whereIn('format', ['xlsx', 'pdf'])->name('export.statement');
    /* (v5.32) دفتر حساب‌های بانکی تنخواه + عنوان هزینه‌کرد تراکنش */
    Route::post('/txns/{txn}/label', [\App\Http\Controllers\PettyCashController::class, 'labelTxn'])->name('txn.label');
    Route::post('/{fund}/accounts', [\App\Http\Controllers\PettyCashController::class, 'storeAccount'])->name('accounts.store');
    Route::delete('/{fund}/accounts/{account}', [\App\Http\Controllers\PettyCashController::class, 'destroyAccount'])->name('accounts.destroy');
    Route::get('/{fund}/report', [\App\Http\Controllers\PettyCashController::class, 'report'])->name('report');
    Route::post('/{fund}/import-statement', [\App\Http\Controllers\PettyCashController::class, 'importStatement'])->name('import-statement');
    Route::get('/{fund}/statements/{statement}', [\App\Http\Controllers\PettyCashController::class, 'statement'])->name('statement');
    Route::delete('/{fund}/statements/{statement}', [\App\Http\Controllers\PettyCashController::class, 'destroyStatement'])->name('statement.destroy');
    /* (v5.42) ویرایش صورتحساب + استخراج مخاطبین با یک دکمه */
    Route::put('/{fund}/statements/{statement}', [\App\Http\Controllers\PettyCashController::class, 'updateStatement'])->name('statement.update');
    Route::post('/{fund}/statements/{statement}/extract-contacts', [\App\Http\Controllers\PettyCashController::class, 'extractContacts'])->name('statement.extract-contacts');
    Route::post('/{fund}/grouped-expense', [\App\Http\Controllers\PettyCashController::class, 'storeGroupedExpense'])->name('grouped-expense');
    Route::post('/{fund}/attach-txns', [\App\Http\Controllers\PettyCashController::class, 'attachTxns'])->name('attach-txns'); // (v5.38) افزودن تراکنش به هزینه سرجمع موجود
    Route::put('/{fund}/accounts/{account}', [\App\Http\Controllers\PettyCashController::class, 'updateAccount'])->name('accounts.update'); // (v5.38)
    Route::get('/{fund}', [\App\Http\Controllers\PettyCashController::class, 'show'])->name('show');
    Route::post('/{fund}/charge', [\App\Http\Controllers\PettyCashController::class, 'charge'])->name('charge');
    Route::post('/{fund}/expenses', [\App\Http\Controllers\PettyCashController::class, 'storeExpense'])->name('expenses.store');
    Route::post('/expenses/{expense}/review', [\App\Http\Controllers\PettyCashController::class, 'reviewExpense'])->name('expenses.review');
    Route::put('/expenses/{expense}', [\App\Http\Controllers\PettyCashController::class, 'updateExpense'])->name('expenses.update');
    Route::delete('/expenses/{expense}', [\App\Http\Controllers\PettyCashController::class, 'destroyExpense'])->name('expenses.destroy');
});

/* ================= جدول شیفت‌بندی ماهانه (Roster) ================= */

Route::prefix('roster')->name('roster.')->middleware(['auth', 'perm:attendance.view'])->group(function () {
    Route::post('/team-colors', [\App\Http\Controllers\RosterController::class, 'saveTeamColors'])->name('team-colors');
    Route::post('/override', [\App\Http\Controllers\RosterController::class, 'overrideShift'])->name('override');
    Route::get('/', [\App\Http\Controllers\RosterController::class, 'index'])->name('index');
    Route::post('/assign', [\App\Http\Controllers\RosterController::class, 'assign'])->name('assign');
    Route::post('/attendance', [\App\Http\Controllers\RosterController::class, 'attendance'])->name('attendance');
});

/* ================= ماموریت‌های کاری ================= */

Route::prefix('missions')->name('missions.')->middleware(['auth', 'perm:missions.view'])->group(function () {
    Route::get('/', [\App\Http\Controllers\MissionController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\MissionController::class, 'store'])->name('store');
    Route::get('/{mission}', [\App\Http\Controllers\MissionController::class, 'show'])->name('show');
    Route::get('/{mission}/print', function (\App\Models\Mission $mission) {
        return view('missions.print', ['mission' => $mission->load('personnel.jobTitle', 'assigner', 'expenses')]);
    })->name('print');
    Route::delete('/{mission}', [\App\Http\Controllers\MissionController::class, 'destroy'])->name('destroy');
    Route::post('/{mission}/respond', [\App\Http\Controllers\MissionController::class, 'respond'])->name('respond');
    Route::post('/{mission}/start', [\App\Http\Controllers\MissionController::class, 'start'])->name('start');
    Route::post('/{mission}/logs', [\App\Http\Controllers\MissionController::class, 'addLog'])->name('logs.store');
    Route::post('/{mission}/expenses', [\App\Http\Controllers\MissionController::class, 'addExpense'])->name('expenses.store');
    Route::post('/expenses/{expense}/review', [\App\Http\Controllers\MissionController::class, 'reviewExpense'])->name('expenses.review');
    Route::post('/{mission}/extend', [\App\Http\Controllers\MissionController::class, 'requestExtension'])->name('extend');
    Route::post('/extensions/{extension}/decide', [\App\Http\Controllers\MissionController::class, 'decideExtension'])->name('extensions.decide');
    Route::post('/{mission}/report', [\App\Http\Controllers\MissionController::class, 'submitReport'])->name('report');
    Route::post('/{mission}/close', [\App\Http\Controllers\MissionController::class, 'close'])->name('close');
});

/* ================= قالب‌ها و ویرایشگر قرارداد ================= */

Route::prefix('contracts')->name('contracts.')->middleware('perm:contracts.view')->group(function () {
    Route::get('/templates', [\App\Http\Controllers\ContractController::class, 'templates'])->name('templates');
    Route::post('/templates', [\App\Http\Controllers\ContractController::class, 'storeTemplate'])->name('templates.store');
    Route::delete('/templates/{template}', [\App\Http\Controllers\ContractController::class, 'destroyTemplate'])->name('templates.destroy');
    Route::post('/templates/preview', [\App\Http\Controllers\ContractController::class, 'previewTemplate'])->name('templates.preview');
    Route::get('/{contract}/edit', [\App\Http\Controllers\ContractController::class, 'show'])->name('show');
    Route::get('/{contract}/print', [\App\Http\Controllers\ContractController::class, 'printView'])->name('print');
});

/* ================= یادداشت‌ها و ToDoList ================= */

Route::prefix('notes')->name('notes.')->middleware('auth')->group(function () {
    Route::get('/', [\App\Http\Controllers\NoteController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\NoteController::class, 'storeNote'])->name('store');
    Route::put('/{note}', [\App\Http\Controllers\NoteController::class, 'updateNote'])->name('update');
    Route::post('/{note}/pin', [\App\Http\Controllers\NoteController::class, 'togglePin'])->name('pin');
    Route::post('/{note}/archive', [\App\Http\Controllers\NoteController::class, 'archiveNote'])->name('archive');
    Route::delete('/{note}', [\App\Http\Controllers\NoteController::class, 'destroyNote'])->name('destroy');
    Route::post('/todos', [\App\Http\Controllers\NoteController::class, 'storeTodo'])->name('todos.store');
    Route::post('/todos/{todo}/toggle', [\App\Http\Controllers\NoteController::class, 'toggleTodo'])->name('todos.toggle');
    Route::delete('/todos/{todo}', [\App\Http\Controllers\NoteController::class, 'destroyTodo'])->name('todos.destroy');
    Route::post('/items/{item}/toggle', [\App\Http\Controllers\NoteController::class, 'toggleItem'])->name('items.toggle');
});

/* ================= پیامک خوش‌آمد پرسنل + تنظیمات چت ================= */

Route::post('/personnel/{person}/welcome', [\App\Http\Controllers\PersonnelController::class, 'sendWelcome'])
    ->name('personnel.welcome')->middleware(['auth', 'perm:personnel.manage']); // (v5.27 امنیتی)
Route::get('/chat-settings', [\App\Http\Controllers\ChatController::class, 'settings'])->name('chat.settings')->middleware('auth');
Route::post('/chat-settings', [\App\Http\Controllers\ChatController::class, 'saveSettings'])->name('chat.settings.save')->middleware('auth');

/* ================= اشتغال، طب کار، سربازی، عیدی ================= */

/* (v5.27 امنیتی) عملیات اشتغال/طب کار/سربازی = تغییر پرونده پرسنلی → مجوز personnel.manage
 * گزارش عیدی و سنوات = داده حقوقی همه پرسنل → مجوز payroll.view */
Route::middleware(['auth', 'perm:personnel.manage'])->group(function () {
    Route::post('/personnel/{person}/terminate', [\App\Http\Controllers\EmploymentController::class, 'terminate'])->name('personnel.terminate');
    Route::get('/personnel/{person}/resignation', fn (\App\Models\Personnel $person) => view('personnel.resignation', ['person' => $person->load('jobTitle', 'department')]))->name('personnel.resignation');
    Route::post('/personnel/{person}/rehire', [\App\Http\Controllers\EmploymentController::class, 'rehire'])->name('personnel.rehire');
    Route::post('/personnel/{person}/medical', [\App\Http\Controllers\EmploymentController::class, 'updateMedical'])->name('personnel.medical');
    Route::post('/personnel/{person}/military', [\App\Http\Controllers\EmploymentController::class, 'updateMilitary'])->name('personnel.military');
});
Route::middleware(['auth', 'perm:payroll.view'])->group(function () {
    Route::get('/eydi', [\App\Http\Controllers\EmploymentController::class, 'eydi'])->name('eydi.index');
    Route::get('/eydi/export', [\App\Http\Controllers\EmploymentController::class, 'eydiExport'])->name('eydi.export');
});

/* ================= فیش تسویه حساب پایان قرارداد ================= */

Route::prefix('settlements')->name('settlements.')->middleware(['auth', 'perm:payroll.view'])->group(function () {
    Route::get('/', [\App\Http\Controllers\SettlementController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\SettlementController::class, 'store'])->name('store');
    Route::get('/{settlement}', [\App\Http\Controllers\SettlementController::class, 'show'])->name('show');
    Route::put('/{settlement}', [\App\Http\Controllers\SettlementController::class, 'update'])->name('update');
    Route::delete('/{settlement}', [\App\Http\Controllers\SettlementController::class, 'destroy'])->name('destroy');
    Route::get('/{settlement}/print', [\App\Http\Controllers\SettlementController::class, 'printView'])->name('print');
    Route::get('/{settlement}/agreement', [\App\Http\Controllers\SettlementController::class, 'printAgreement'])->name('agreement'); // 📜 (v5.54) توافق‌نامه عدم ادعا
    Route::get('/{settlement}/work-certificate', [\App\Http\Controllers\SettlementController::class, 'workCertificate'])->name('work-certificate');
    Route::get('/{settlement}/unemployment-letter', [\App\Http\Controllers\SettlementController::class, 'unemploymentLetter'])->name('unemployment-letter');
    /* امضای آنلاین تسویه لغو شد — ثبت امضای نسخه فیزیکی با چک‌مارک */
    Route::post('/{settlement}/physical-sign', [\App\Http\Controllers\PhysicalSignController::class, 'toggleSettlement'])->name('physical-sign');
});

/* ================= سنوات (سوابق بیمه تامین اجتماعی) ================= */

Route::prefix('seniority')->name('seniority.')->middleware(['auth', 'perm:payroll.view'])->group(function () {
    Route::get('/', [\App\Http\Controllers\SeniorityController::class, 'index'])->name('index');
    Route::post('/workshop', [\App\Http\Controllers\SeniorityController::class, 'saveWorkshop'])->name('workshop');
    Route::post('/rematch', [\App\Http\Controllers\SeniorityController::class, 'rematchAll'])->name('rematch');
    Route::post('/bulk-upload', [\App\Http\Controllers\SeniorityController::class, 'bulkUpload'])->name('bulk');
    Route::get('/export', [\App\Http\Controllers\SeniorityController::class, 'export'])->name('export');
    Route::get('/{person}', [\App\Http\Controllers\SeniorityController::class, 'show'])->name('show');
    Route::post('/{person}/upload', [\App\Http\Controllers\SeniorityController::class, 'upload'])->name('upload');
    Route::post('/{person}/row', [\App\Http\Controllers\SeniorityController::class, 'storeRow'])->name('row.store');
    Route::post('/{person}/adjust', [\App\Http\Controllers\SeniorityController::class, 'saveAdjust'])->name('adjust');
    Route::put('/row/{history}', [\App\Http\Controllers\SeniorityController::class, 'updateRow'])->name('row.update');
    Route::delete('/row/{history}', [\App\Http\Controllers\SeniorityController::class, 'destroyRow'])->name('row.destroy');
    Route::post('/row/{history}/toggle', [\App\Http\Controllers\SeniorityController::class, 'toggleCounted'])->name('toggle');
});

/* ═══════════════ 🏭 نسخه 5.21 — ماژول‌های Enterprise ═══════════════ */

/* ── تولید کارخانه (بچ/QC/بهای تمام‌شده/ردیابی) ── */
Route::prefix('production')->name('production.')->middleware('perm:production.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\ProductionController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\ProductionController::class, 'store'])->name('store');
    Route::get('/{batch}', [\App\Http\Controllers\ProductionController::class, 'show'])->name('show');
    Route::delete('/{batch}', [\App\Http\Controllers\ProductionController::class, 'destroy'])->middleware('act:commerce,delete')->name('destroy');
    Route::post('/{batch}/loads', [\App\Http\Controllers\ProductionController::class, 'addLoad'])->name('loads.add');
    Route::delete('/{batch}/loads/{load}', [\App\Http\Controllers\ProductionController::class, 'removeLoad'])->name('loads.remove');
    Route::post('/{batch}/stages', [\App\Http\Controllers\ProductionController::class, 'addStage'])->name('stages.add');
    Route::delete('/{batch}/stages/{stage}', [\App\Http\Controllers\ProductionController::class, 'destroyStage'])->name('stages.destroy');
    Route::post('/{batch}/outputs', [\App\Http\Controllers\ProductionController::class, 'addOutput'])->name('outputs.add');
    Route::delete('/{batch}/outputs/{output}', [\App\Http\Controllers\ProductionController::class, 'destroyOutput'])->name('outputs.destroy');
    Route::post('/{batch}/qc', [\App\Http\Controllers\ProductionController::class, 'addQc'])->name('qc.add');
    Route::delete('/{batch}/qc/{qc}', [\App\Http\Controllers\ProductionController::class, 'destroyQc'])->name('qc.destroy');
    Route::post('/{batch}/costs', [\App\Http\Controllers\ProductionController::class, 'saveCosts'])->name('costs');
    Route::get('/{batch}/suggest-costs', [\App\Http\Controllers\ProductionController::class, 'suggestCosts'])->name('costs.suggest');
    Route::post('/{batch}/close', [\App\Http\Controllers\ProductionController::class, 'close'])->name('close');
    Route::post('/{batch}/reopen', [\App\Http\Controllers\ProductionController::class, 'reopen'])->name('reopen');
    Route::get('/{batch}/label', [\App\Http\Controllers\ProductionController::class, 'label'])->name('label');
});
// ردیابی عمومی Lot با اسکن QR کیسه (بدون ورود)
Route::get('/lot/{token}', [\App\Http\Controllers\ProductionController::class, 'publicLot'])->name('production.lot');

/* ── مدیریت چک ── */
Route::prefix('cheques')->name('cheques.')->middleware('perm:finance.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\ChequeController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\ChequeController::class, 'store'])->name('store');
    Route::get('/export', [\App\Http\Controllers\ChequeController::class, 'export'])->name('export');
    Route::put('/{cheque}', [\App\Http\Controllers\ChequeController::class, 'update'])->middleware('act:finance,edit')->name('update');
    Route::delete('/{cheque}', [\App\Http\Controllers\ChequeController::class, 'destroy'])->middleware('act:finance,delete')->name('destroy');
    Route::post('/{cheque}/status', [\App\Http\Controllers\ChequeController::class, 'setStatus'])->name('status');
});

/* ── مالی پیشرفته: تطبیق بانکی + صورت‌های مالی + اموال + بودجه ── */
Route::prefix('financepro')->name('financepro.')->middleware('perm:finance.view')->group(function () {
    Route::get('/reconcile', [\App\Http\Controllers\FinanceProController::class, 'reconcile'])->name('reconcile');
    Route::post('/reconcile/auto', [\App\Http\Controllers\FinanceProController::class, 'autoReconcile'])->name('reconcile.auto');
    Route::post('/reconcile/manual', [\App\Http\Controllers\FinanceProController::class, 'manualReconcile'])->name('reconcile.manual');
    Route::post('/reconcile/{txn}/undo', [\App\Http\Controllers\FinanceProController::class, 'unreconcile'])->name('reconcile.undo');
    Route::get('/statements', [\App\Http\Controllers\FinanceProController::class, 'statements'])->name('statements');
    Route::get('/assets', [\App\Http\Controllers\FinanceProController::class, 'assets'])->name('assets');
    Route::post('/assets', [\App\Http\Controllers\FinanceProController::class, 'storeAsset'])->name('assets.store');
    Route::put('/assets/{asset}', [\App\Http\Controllers\FinanceProController::class, 'updateAsset'])->name('assets.update');
    Route::delete('/assets/{asset}', [\App\Http\Controllers\FinanceProController::class, 'destroyAsset'])->name('assets.destroy');
    Route::post('/depreciation/run', [\App\Http\Controllers\FinanceProController::class, 'runDepreciation'])->name('depreciation.run');
    Route::get('/budgets', [\App\Http\Controllers\FinanceProController::class, 'budgets'])->name('budgets');
    Route::post('/budgets', [\App\Http\Controllers\FinanceProController::class, 'storeBudget'])->name('budgets.store');
    Route::delete('/budgets/{budget}', [\App\Http\Controllers\FinanceProController::class, 'destroyBudget'])->name('budgets.destroy');
});

/* ── HR پیشرفته: ارزیابی عملکرد + HSE + آموزش + چارت ── */
Route::prefix('hrpro')->name('hrpro.')->middleware('perm:personnel.view')->group(function () {
    Route::get('/reviews', [\App\Http\Controllers\HrProController::class, 'reviews'])->name('reviews');
    Route::post('/reviews', [\App\Http\Controllers\HrProController::class, 'storeReview'])->name('reviews.store');
    Route::get('/reviews/{review}', [\App\Http\Controllers\HrProController::class, 'showReview'])->name('reviews.show');
    Route::post('/reviews/{review}/scores', [\App\Http\Controllers\HrProController::class, 'saveScores'])->name('reviews.scores');
    Route::post('/reviews/{review}/finalize', [\App\Http\Controllers\HrProController::class, 'finalizeReview'])->name('reviews.finalize');
    Route::delete('/reviews/{review}', [\App\Http\Controllers\HrProController::class, 'destroyReview'])->name('reviews.destroy');
    Route::get('/hse', [\App\Http\Controllers\HrProController::class, 'hse'])->name('hse');
    Route::post('/hse', [\App\Http\Controllers\HrProController::class, 'storeIncident'])->name('hse.store');
    Route::post('/hse/{incident}/ta-reported', [\App\Http\Controllers\HrProController::class, 'markTaReported'])->name('hse.ta');
    Route::post('/hse/{incident}/close', [\App\Http\Controllers\HrProController::class, 'closeIncident'])->name('hse.close');
    Route::delete('/hse/{incident}', [\App\Http\Controllers\HrProController::class, 'destroyIncident'])->name('hse.destroy');
    Route::post('/ppe', [\App\Http\Controllers\HrProController::class, 'storePpe'])->name('ppe.store');
    Route::delete('/ppe/{ppe}', [\App\Http\Controllers\HrProController::class, 'destroyPpe'])->name('ppe.destroy');
    Route::get('/trainings', [\App\Http\Controllers\HrProController::class, 'trainings'])->name('trainings');
    Route::post('/trainings', [\App\Http\Controllers\HrProController::class, 'storeTraining'])->name('trainings.store');
    Route::delete('/trainings/{training}', [\App\Http\Controllers\HrProController::class, 'destroyTraining'])->name('trainings.destroy');
    Route::get('/orgchart', [\App\Http\Controllers\HrProController::class, 'orgChart'])->name('orgchart');
    Route::post('/orgchart/{person}/supervisor', [\App\Http\Controllers\HrProController::class, 'setSupervisor'])->middleware('perm:personnel.manage')->name('orgchart.supervisor'); // 🌳 (v5.54)
});

/* ── قیف فروش: سرنخ + پیش‌فاکتور ── */
Route::prefix('sales')->name('sales.')->middleware('perm:sales.view')->group(function () {
    Route::get('/', [\App\Http\Controllers\SalesFunnelController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\SalesFunnelController::class, 'store'])->name('store');
    Route::get('/proformas', [\App\Http\Controllers\SalesFunnelController::class, 'proformas'])->name('proformas');
    Route::post('/proformas', [\App\Http\Controllers\SalesFunnelController::class, 'storeProforma'])->name('proformas.store');
    Route::post('/proformas/{proforma}/status', [\App\Http\Controllers\SalesFunnelController::class, 'setProformaStatus'])->name('proformas.status');
    Route::post('/proformas/{proforma}/convert', [\App\Http\Controllers\SalesFunnelController::class, 'convertProforma'])->name('proformas.convert');
    Route::delete('/proformas/{proforma}', [\App\Http\Controllers\SalesFunnelController::class, 'destroyProforma'])->name('proformas.destroy');
    Route::get('/proformas/{proforma}/print', [\App\Http\Controllers\SalesFunnelController::class, 'printProforma'])->name('proformas.print');
    Route::get('/{lead}', [\App\Http\Controllers\SalesFunnelController::class, 'show'])->name('show');
    Route::put('/{lead}', [\App\Http\Controllers\SalesFunnelController::class, 'update'])->name('update');
    Route::delete('/{lead}', [\App\Http\Controllers\SalesFunnelController::class, 'destroy'])->middleware('act:commerce,delete')->name('destroy');
    Route::post('/{lead}/activities', [\App\Http\Controllers\SalesFunnelController::class, 'addActivity'])->name('activities.add');
});

/* ── گزارش‌ساز دلخواه ── */
Route::prefix('reports')->name('reports.')->group(function () {
    Route::get('/builder', [\App\Http\Controllers\ReportBuilderController::class, 'index'])->name('builder');
    Route::get('/builder/export', [\App\Http\Controllers\ReportBuilderController::class, 'export'])->name('builder.export');
    Route::post('/builder/save', [\App\Http\Controllers\ReportBuilderController::class, 'save'])->name('builder.save');
    Route::get('/saved/{report}', [\App\Http\Controllers\ReportBuilderController::class, 'open'])->name('saved.open');
    Route::delete('/saved/{report}', [\App\Http\Controllers\ReportBuilderController::class, 'destroySaved'])->name('saved.destroy');
});

/* ── داشبورد TV کارخانه ── */
Route::get('/tv', [\App\Http\Controllers\FactoryTvController::class, 'index'])->name('tv.index');
Route::get('/tv/data', [\App\Http\Controllers\FactoryTvController::class, 'data'])->name('tv.data');

/* ── امنیت: 2FA + خروج همه دستگاه‌ها ── */
Route::prefix('security')->name('security.')->group(function () {
    Route::get('/', [\App\Http\Controllers\SecurityController::class, 'index'])->name('index');
    Route::post('/2fa/enable', [\App\Http\Controllers\SecurityController::class, 'enable'])->name('enable');
    Route::post('/2fa/disable', [\App\Http\Controllers\SecurityController::class, 'disable'])->name('disable');
    Route::post('/logout-all', [\App\Http\Controllers\SecurityController::class, 'logoutAll'])->name('logout-all');
});
Route::get('/login/2fa', [\App\Http\Controllers\SecurityController::class, 'challenge'])->name('security.challenge');
Route::post('/login/2fa', [\App\Http\Controllers\SecurityController::class, 'verifyChallenge'])->name('security.challenge.verify');

/* ── چت: شناسه آخرین پیام (بروزرسانی زنده) ── */
Route::get('/chat/{room}/last-id', [\App\Http\Controllers\ChatController::class, 'lastId'])->middleware('module:chat')->name('chat.lastid');
