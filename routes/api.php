<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 🌐 REST API نسخه ۱ (v5.21) — با توکن Sanctum
|--------------------------------------------------------------------------
| ورود: POST /api/v1/login {mobile, password} → token
| همه مسیرهای دیگر: هدر Authorization: Bearer {token}
| مجوزها همان نقش‌های وب هستند (hasPermission)
| این API پیش‌نیاز اپ موبایل آینده و اتصال سیستم‌های جانبی است.
*/

Route::prefix('v1')->group(function () {

    /* ── ورود و دریافت توکن ── */
    Route::post('/login', function (Request $r) {
        $r->validate(['mobile' => 'required|string', 'password' => 'required|string', 'device' => 'nullable|string|max:60']);
        $mobile = \App\Services\ContactExcelService::normalizePhone($r->mobile) ?: $r->mobile;
        $user = \App\Models\User::where('mobile', $mobile)->first();
        if (!$user || !\Illuminate\Support\Facades\Hash::check($r->password, $user->password) || !$user->is_active) {
            return response()->json(['message' => 'نام کاربری یا رمز عبور نادرست است.'], 401);
        }
        if ($user->totp_enabled) {
            return response()->json(['message' => 'برای حساب‌های دارای ورود دومرحله‌ای، توکن API را از «تنظیمات ← امنیت» در وب بسازید.'], 403);
        }
        $token = $user->createToken($r->input('device', 'api'));
        return response()->json([
            'token' => $token->plainTextToken,
            'user'  => ['id' => $user->id, 'name' => $user->name, 'mobile' => $user->mobile, 'personnel_id' => $user->personnel_id],
        ]);
    })->middleware('throttle:10,1');

    /* ── مسیرهای محافظت‌شده ── */
    Route::middleware('auth:sanctum')->group(function () {

        Route::get('/me', fn (Request $r) => response()->json([
            'user' => $r->user()->only(['id', 'name', 'mobile', 'personnel_id']),
            'permissions_sample' => ['personnel.view' => $r->user()->hasPermission('personnel.view'), 'finance.view' => $r->user()->hasPermission('finance.view')],
        ]));

        Route::post('/logout', function (Request $r) {
            $r->user()->currentAccessToken()->delete();
            return response()->json(['message' => 'خارج شدید.']);
        });

        /* فیش حقوقی من */
        Route::get('/my/payslips', function (Request $r) {
            abort_unless($r->user()->personnel_id, 404);
            return \App\Models\Payslip::where('personnel_id', $r->user()->personnel_id)
                ->orderByDesc('year')->orderByDesc('month')->take(12)
                ->get(['year', 'month', 'work_days', 'total_earnings', 'insurance_deduction', 'tax_deduction', 'net_pay', 'status']);
        });

        /* مانده مرخصی من */
        Route::get('/my/leave', function (Request $r) {
            abort_unless($r->user()->personnel_id, 404);
            $jy = \Morilog\Jalali\Jalalian::now()->getYear();
            $card = \App\Models\LeaveBalance::where('personnel_id', $r->user()->personnel_id)->where('jyear', $jy)->first();
            return response()->json(['year' => $jy, 'used' => (float) ($card->used_days ?? 0), 'carried' => (float) ($card->carried_days ?? 0)]);
        });

        /* پرسنل (فقط با مجوز) */
        Route::get('/personnel', function (Request $r) {
            abort_unless($r->user()->hasPermission('personnel.view'), 403);
            return \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')
                ->get(['id', 'code', 'first_name', 'last_name', 'phone']);
        });

        /* فاکتورها */
        Route::get('/invoices', function (Request $r) {
            abort_unless($r->user()->hasPermission('invoices.view'), 403);
            return \App\Models\Invoice::orderByDesc('id')->take(50)
                ->get(['id', 'invoice_no', 'jdate', 'kind', 'buyer_name', 'grand_total', 'status']);
        });

        /* باسکول امروز/ماه */
        Route::get('/weighbridge/summary', function (Request $r) {
            abort_unless($r->user()->hasPermission('weighbridge.view'), 403);
            $today = now()->toDateString();
            $mp = \Morilog\Jalali\Jalalian::now()->format('Y/m');
            return response()->json([
                'today_kg' => (float) \App\Models\WeighbridgeRecord::where('direction', 'in')->whereDate('date', $today)->sum('net_weight'),
                'month_kg' => (float) \App\Models\WeighbridgeRecord::where('direction', 'in')->where('jdate', 'like', $mp . '%')->sum('net_weight'),
            ]);
        });

        /* بچ‌های تولید */
        Route::get('/production/batches', function (Request $r) {
            abort_unless($r->user()->hasPermission('production.view'), 403);
            return \App\Models\ProductionBatch::orderByDesc('id')->take(30)->get()
                ->map(fn ($b) => ['batch_no' => $b->batch_no, 'jdate' => $b->jdate, 'status' => $b->status,
                    'fish_kg' => (float) $b->fish_input_kg, 'meal_kg' => $b->mealKg(), 'yield' => $b->mealYield()]);
        });

        /* چک‌های نزدیک سررسید */
        Route::get('/cheques/due', function (Request $r) {
            abort_unless($r->user()->hasPermission('finance.view'), 403);
            return \App\Models\Cheque::dueSoon(14)->map(fn ($c) => [
                'cheque_no' => $c->cheque_no, 'kind' => $c->kindLabel(), 'amount' => (float) $c->amount,
                'due' => $c->due_jdate, 'party' => $c->party_name, 'days' => $c->daysToDue()]);
        });

        /* ثبت حضور GPS از اپ */
        Route::post('/gps/checkin', function (Request $r) {
            abort_unless($r->user()->personnel_id, 404);
            $r->validate(['lat' => 'required|numeric', 'lng' => 'required|numeric', 'accuracy' => 'nullable|numeric']);
            // از همان منطق کنترلر وب استفاده می‌شود — اینجا فقط ثبت ساده با علامت API
            $now = \Morilog\Jalali\Jalalian::now();
            $rec = \App\Models\GpsCheckin::create([
                'personnel_id' => $r->user()->personnel_id,
                'latitude' => $r->lat, 'longitude' => $r->lng, 'accuracy_m' => $r->accuracy,
                'kind' => 'in', 'status' => 'pending', 'inside_fence' => false,
                'date' => now()->toDateString(), 'jdate' => $now->format('Y/m/d'), 'time' => $now->format('H:i'),
                'device_info' => 'API/' . substr((string) $r->userAgent(), 0, 100),
            ]);
            return response()->json(['message' => 'حضور ثبت شد.', 'id' => $rec->id], 201);
        });
    });
});
