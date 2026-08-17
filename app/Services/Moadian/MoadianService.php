<?php
namespace App\Services\Moadian;

use App\Models\AppSetting;
use App\Models\MoadianInvoice;
use App\Models\MoadianLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * سرویس اتصال به سامانه مودیان — طبق «دستورالعمل فنی نحوه اتصال به سامانه مودیان»
 * (intamedia.ir) و APIهای نسخه ۲ زیرسامانه جمع‌آوری و پردازش اطلاعات:
 *
 *   GET  {base}/nonce?timeToLive=30            چالش تصادفی (بدون احراز)
 *   GET  {base}/server-information             کلید عمومی سازمان + زمان سرور
 *   GET  {base}/fiscal-information?memoryId=…  اطلاعات حافظه مالیاتی و حد مجاز فروش
 *   POST {base}/invoice                        ارسال آرایه بسته‌های JWE (غیرهمگام)
 *   GET  {base}/inquiry-by-uid?uidList=…       استعلام وضعیت با شناسه ارسال
 *   GET  {base}/inquiry-by-reference-id?…      استعلام با رسید یکتای سازمان
 *
 * احراز هویت: JWS امضاشده {nonce, clientId} با RS256 در سرآیند Authorization: Bearer
 * ارسال صورتحساب: JSON → امضا JWS → رمز JWE (RSA-OAEP-256 + A256GCM) → بسته InvoicePacket
 *
 * حالت شبیه‌سازی: تا قبل از ثبت کلید خصوصی و شناسه یکتای واقعی، همه تبادل‌ها
 * به‌صورت آفلاین شبیه‌سازی می‌شوند تا جریان کاری قابل آموزش و آزمایش باشد.
 */
class MoadianService
{
    public const BASE_URL = 'https://tp.tax.gov.ir/requestsmanager/api/v2/';

    /* ---------- تنظیمات (AppSetting) ---------- */

    public static function settings(): array
    {
        return [
            'fiscal_id'     => (string) AppSetting::get('moadian_fiscal_id', ''),      // شناسه یکتای حافظه مالیاتی (۶ کاراکتر، مثل A123BC)
            'economic_code' => (string) AppSetting::get('moadian_economic_code', ''),  // شماره اقتصادی فروشنده (tins)
            'private_key'   => (string) AppSetting::get('moadian_private_key', ''),    // کلید خصوصی PEM
            'certificate'   => (string) AppSetting::get('moadian_certificate', ''),    // گواهی مرکز میانی (اختیاری در روش مستقیم بدون CSR)
            'base_url'      => (string) AppSetting::get('moadian_base_url', self::BASE_URL),
            'mode'          => (string) AppSetting::get('moadian_mode', 'simulate'),   // simulate | real
            'default_vat'   => (float) AppSetting::get('moadian_default_vat', 10),     // نرخ پیش‌فرض ارزش افزوده ٪
        ];
    }

    public static function isConfigured(): bool
    {
        $s = self::settings();
        return $s['fiscal_id'] !== '' && $s['private_key'] !== '';
    }

    public static function isReal(): bool
    {
        return self::settings()['mode'] === 'real' && self::isConfigured();
    }

    /** شناسه خدمت ۱۳ رقمی برای «حقوق و دستمزد» (قابل تنظیم در تنظیمات مودیان) */
    public static function payrollServiceId(): string
    {
        return (string) AppSetting::get('moadian_payroll_sstid', '1000000000019');
    }

    /* ---------- شماره منحصر به فرد مالیاتی (taxid) ---------- */

    /**
     * ساخت شماره ۲۲ کاراکتری:
     *   شناسه حافظه (۶) + روز از مبدا Epoch به هگز (۵) + سریال داخلی به هگز (۱۰) + رقم کنترلی Verhoeff (۱)
     * رقم کنترلی روی معادل دهدهی (حروف شناسه → کد اسکی) محاسبه می‌شود.
     */
    public static function buildTaxId(string $fiscalId, \DateTimeInterface $date, int $serial): string
    {
        $days = (int) floor($date->getTimestamp() / 86400);
        $hexDays   = str_pad(dechex($days), 5, '0', STR_PAD_LEFT);
        $hexSerial = str_pad(dechex($serial), 10, '0', STR_PAD_LEFT);

        // معادل دهدهی برای رقم کنترلی
        $numericClient = '';
        foreach (str_split(strtoupper($fiscalId)) as $ch) {
            $numericClient .= ctype_digit($ch) ? $ch : (string) ord($ch);
        }
        $decimal = $numericClient . str_pad($days, 6, '0', STR_PAD_LEFT) . str_pad($serial, 12, '0', STR_PAD_LEFT);
        $check = VerhoeffService::checksum($decimal);

        return strtoupper($fiscalId . $hexDays . $hexSerial) . $check;
    }

    /** سریال داخلی بعدی حافظه مالیاتی (یکتا در کل عمر حافظه) */
    public static function nextSerial(): int
    {
        return (int) AppSetting::get('moadian_last_serial', 0) + 1;
    }

    public static function commitSerial(int $serial): void
    {
        AppSetting::set('moadian_last_serial', $serial);
    }

    /* ---------- ساخت JSON صورتحساب طبق قالب INVOICE.V01 ---------- */

    public static function invoicePayload(MoadianInvoice $inv): array
    {
        $s = self::settings();
        $header = [
            'taxid'    => $inv->taxid,
            'indatim'  => $inv->indatim->getTimestamp() * 1000, // میلی‌ثانیه از مبدا
            'indati2m' => ($inv->created_at ?? now())->getTimestamp() * 1000,
            'inty'     => (int) $inv->inty,
            'inno'     => $inv->inno,
            'irtaxid'  => $inv->irtaxid ?: null,
            'inp'      => (int) $inv->inp,
            'ins'      => (int) $inv->ins,
            'tins'     => $s['economic_code'],
            'tob'      => $inv->tob ? (int) $inv->tob : null,
            'bid'      => $inv->bid ?: null,
            'tinb'     => $inv->tinb ?: null,
            'bpc'      => $inv->bpc ?: null,
            'tprdis'   => (float) $inv->tprdis,
            'tdis'     => (float) $inv->tdis,
            'tadis'    => (float) $inv->tadis,
            'tvam'     => (float) $inv->tvam,
            'todam'    => 0,
            'tbill'    => (float) $inv->tbill,
            'setm'     => (int) $inv->setm,
            'cap'      => (float) $inv->cap,
            'insp'     => (float) $inv->insp,
            'tvop'     => 0,
            'tax17'    => 0,
        ];

        $body = $inv->items->map(fn ($it) => [
            'sstid'  => $it->sstid,
            'sstt'   => $it->sstt,
            'am'     => (float) $it->am,
            'mu'     => $it->mu,
            'fee'    => (float) $it->fee,
            'prdis'  => (float) $it->prdis,
            'dis'    => (float) $it->dis,
            'adis'   => (float) $it->adis,
            'vra'    => (float) $it->vra,
            'vam'    => (float) $it->vam,
            'tsstam' => (float) $it->tsstam,
        ])->values()->all();

        $payments = [];
        if ((int) $inv->setm !== 2 && (float) $inv->cap > 0) {
            $payments[] = ['pmt' => 1, 'pv' => (float) $inv->cap]; // نقد
        }

        return ['header' => $header, 'body' => $body, 'payments' => $payments];
    }

    /* ---------- تبادل HTTP با سازمان ---------- */

    private static function crypto(): MoadianCrypto
    {
        $s = self::settings();
        return new MoadianCrypto($s['private_key'], $s['certificate']);
    }

    private static function log(?int $invoiceId, string $action, $request, $response, bool $success, bool $simulated): void
    {
        try {
            MoadianLog::create([
                'invoice_id' => $invoiceId,
                'action'     => $action,
                'request'    => is_string($request) ? $request : json_encode($request, JSON_UNESCAPED_UNICODE),
                'response'   => is_string($response) ? $response : json_encode($response, JSON_UNESCAPED_UNICODE),
                'success'    => $success,
                'simulated'  => $simulated,
                'user_name'  => optional(optional(auth()->user())->personnel)->full_name ?? 'سیستم',
            ]);
        } catch (\Throwable) {
        }
    }

    /** دریافت nonce — بدون احراز هویت */
    public static function getNonce(): array
    {
        $s = self::settings();
        if (!self::isReal()) {
            $nonce = (string) Str::uuid();
            self::log(null, 'nonce', 'GET nonce?timeToLive=30', ['nonce' => $nonce, 'simulated' => true], true, true);
            return ['ok' => true, 'nonce' => $nonce];
        }
        try {
            $resp = Http::timeout(30)->get($s['base_url'] . 'nonce', ['timeToLive' => 30]);
            $data = $resp->json();
            $ok = $resp->successful() && isset($data['nonce']);
            self::log(null, 'nonce', 'GET nonce?timeToLive=30', $resp->body(), $ok, false);
            return $ok ? ['ok' => true, 'nonce' => $data['nonce']] : ['ok' => false, 'error' => 'پاسخ نامعتبر nonce: ' . $resp->status()];
        } catch (\Throwable $e) {
            self::log(null, 'nonce', 'GET nonce', $e->getMessage(), false, false);
            return ['ok' => false, 'error' => 'خطای اتصال به سرور سازمان: ' . $e->getMessage()];
        }
    }

    /** توکن احراز هویت (JWS از {nonce, clientId}) */
    public static function getAuthToken(): array
    {
        $s = self::settings();
        $nonce = self::getNonce();
        if (!$nonce['ok']) return $nonce;

        try {
            $token = self::crypto()->signJws(['nonce' => $nonce['nonce'], 'clientId' => $s['fiscal_id']]);
            return ['ok' => true, 'token' => $token];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** دریافت اطلاعات سرور (کلید عمومی سازمان) — با کش ۲۴ ساعته */
    public static function getServerInfo(bool $fresh = false): array
    {
        $cached = AppSetting::get('moadian_server_info');
        if (!$fresh && $cached) {
            $data = json_decode($cached, true);
            if (($data['cached_at'] ?? 0) > time() - 86400) return ['ok' => true, 'data' => $data];
        }

        if (!self::isReal()) {
            // شبیه‌سازی: جفت‌کلید محلی برای آزمایش کامل چرخه رمزنگاری
            $data = self::simulatedServerInfo();
            AppSetting::set('moadian_server_info', json_encode($data));
            self::log(null, 'server-info', 'GET server-information', ['simulated' => true, 'keyId' => $data['publicKeys'][0]['id']], true, true);
            return ['ok' => true, 'data' => $data];
        }

        $auth = self::getAuthToken();
        if (!$auth['ok']) return $auth;

        try {
            $s = self::settings();
            $resp = Http::timeout(30)->withToken($auth['token'])->get($s['base_url'] . 'server-information');
            $data = $resp->json();
            $ok = $resp->successful() && isset($data['publicKeys'][0]['key']);
            self::log(null, 'server-info', 'GET server-information', $resp->body(), $ok, false);
            if (!$ok) return ['ok' => false, 'error' => 'دریافت کلید عمومی سازمان ناموفق: HTTP ' . $resp->status()];
            $data['cached_at'] = time();
            AppSetting::set('moadian_server_info', json_encode($data));
            return ['ok' => true, 'data' => $data];
        } catch (\Throwable $e) {
            self::log(null, 'server-info', 'GET server-information', $e->getMessage(), false, false);
            return ['ok' => false, 'error' => 'خطای اتصال: ' . $e->getMessage()];
        }
    }

    /** جفت‌کلید شبیه‌سازی سرور (ثابت در طول عمر نصب) */
    private static function simulatedServerInfo(): array
    {
        $pub = AppSetting::get('moadian_sim_server_pub');
        if (!$pub) {
            $res = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            $details = openssl_pkey_get_details($res);
            $pub = $details['key'];
            openssl_pkey_export($res, $priv);
            AppSetting::set('moadian_sim_server_pub', $pub);
            AppSetting::set('moadian_sim_server_priv', $priv);
        }
        $der = preg_replace('/-----[^-]+-----|\s+/', '', $pub);
        return [
            'serverTime' => time() * 1000,
            'publicKeys' => [['key' => $der, 'id' => 'sim-key-1', 'algorithm' => 'RSA', 'purpose' => 0]],
            'cached_at'  => time(),
        ];
    }

    /** استعلام اطلاعات حافظه مالیاتی مودی */
    public static function getFiscalInfo(): array
    {
        $s = self::settings();
        if (!self::isReal()) {
            $data = [
                'nameTrade'     => AppSetting::get('company_name', 'شرکت فن آوران دریا'),
                'fiscalStatus'  => 'ACTIVE',
                'economicCode'  => $s['economic_code'] ?: '—',
                'saleThreshold' => 'نامحدود (شبیه‌سازی)',
            ];
            self::log(null, 'fiscal-info', 'GET fiscal-information', $data, true, true);
            return ['ok' => true, 'data' => $data, 'simulated' => true];
        }
        $auth = self::getAuthToken();
        if (!$auth['ok']) return $auth;
        try {
            $resp = Http::timeout(30)->withToken($auth['token'])
                ->get($s['base_url'] . 'fiscal-information', ['memoryId' => $s['fiscal_id']]);
            $ok = $resp->successful();
            self::log(null, 'fiscal-info', 'GET fiscal-information?memoryId=' . $s['fiscal_id'], $resp->body(), $ok, false);
            return $ok ? ['ok' => true, 'data' => $resp->json()] : ['ok' => false, 'error' => 'HTTP ' . $resp->status() . ' — ' . $resp->body()];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'خطای اتصال: ' . $e->getMessage()];
        }
    }

    /**
     * ارسال صورتحساب (غیرهمگام) — امضا + رمز + بسته InvoicePacket
     * خروجی: uid (شناسه یکتای ارسال) و referenceNumber (رسید سازمان)
     */
    public static function sendInvoice(MoadianInvoice $inv, bool $retry = false): array
    {
        $s = self::settings();

        if (!self::isConfigured() && $s['mode'] === 'real') {
            return ['ok' => false, 'error' => 'ابتدا شناسه یکتای حافظه مالیاتی و کلید خصوصی را در تنظیمات مودیان ثبت کنید.'];
        }

        /* ۱) شماره مالیاتی و سریال (فقط بار اول) */
        if (!$inv->taxid) {
            $serial = self::nextSerial();
            $inv->inno  = strtoupper(str_pad(dechex($serial), 10, '0', STR_PAD_LEFT));
            $inv->taxid = self::buildTaxId($s['fiscal_id'] ?: 'SIM123', $inv->indatim, $serial);
            $inv->save();
            self::commitSerial($serial);
        }

        /* ۲) payload کامل صورتحساب */
        $inv->load('items');
        $payload = self::invoicePayload($inv);
        $uid = (string) Str::uuid();

        if (!self::isReal()) {
            /* شبیه‌سازی کامل چرخه: امضا و رمز واقعی انجام می‌شود اگر کلید موجود باشد */
            $simNote = 'شبیه‌سازی — بسته ساخته، امضا و رمز شد ولی به سرور سازمان ارسال نشد.';
            try {
                if ($s['private_key'] !== '') {
                    $crypto = self::crypto();
                    $jws = $crypto->signJws($payload);
                    $info = self::getServerInfo();
                    if ($info['ok']) {
                        $key = $info['data']['publicKeys'][0];
                        $crypto->encryptJwe($jws, $key['key'], $key['id']); // صحت چرخه رمزنگاری
                        $simNote = 'شبیه‌سازی — امضای JWS و رمزنگاری JWE با موفقیت انجام شد (بدون ارسال واقعی).';
                    }
                }
            } catch (\Throwable $e) {
                $simNote = 'شبیه‌سازی — هشدار رمزنگاری: ' . $e->getMessage();
            }

            $inv->update([
                'status' => 'confirmed', 'uid' => $uid,
                'reference_number' => 'SIM-' . strtoupper(Str::random(12)),
                'moadian_status' => 'SUCCESS', 'moadian_message' => $simNote,
                'simulated' => true, 'sent_at' => now(),
            ]);
            self::log($inv->id, 'send', ['uid' => $uid, 'taxid' => $inv->taxid, 'payload' => $payload], $simNote, true, true);
            return ['ok' => true, 'uid' => $uid, 'simulated' => true, 'message' => $simNote];
        }

        /* ---------- ارسال واقعی ---------- */
        try {
            $crypto = self::crypto();

            // امضای صورتحساب
            $jws = $crypto->signJws($payload);

            // کلید عمومی سازمان
            $info = self::getServerInfo();
            if (!$info['ok']) return $info;
            $key = $info['data']['publicKeys'][0];

            // رمزنگاری
            $jwe = $crypto->encryptJwe($jws, $key['key'], $key['id']);

            // توکن و ارسال
            $auth = self::getAuthToken();
            if (!$auth['ok']) return $auth;

            $packet = [[
                'payload' => $jwe,
                'header'  => ['requestTraceId' => $uid, 'fiscalId' => $s['fiscal_id']],
            ]];

            $resp = Http::timeout(60)->withToken($auth['token'])
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($s['base_url'] . 'invoice', $packet);

            $data = $resp->json();
            $ok = $resp->successful();
            self::log($inv->id, 'send', ['uid' => $uid, 'taxid' => $inv->taxid, 'retry' => $retry], $resp->body(), $ok, false);

            if (!$ok) {
                $inv->update(['status' => 'failed', 'moadian_status' => 'FAILED', 'moadian_message' => 'HTTP ' . $resp->status() . ' — ' . $resp->body()]);
                return ['ok' => false, 'error' => 'ارسال ناموفق: HTTP ' . $resp->status()];
            }

            $result = $data['result'][0] ?? $data[0] ?? [];
            $inv->update([
                'status' => 'sent', 'uid' => $result['uid'] ?? $uid,
                'reference_number' => $result['referenceNumber'] ?? null,
                'moadian_status' => 'PENDING',
                'moadian_message' => 'در صف رسیدگی سازمان — با دکمه «استعلام وضعیت» پیگیری کنید.',
                'simulated' => false, 'sent_at' => now(),
            ]);
            return ['ok' => true, 'uid' => $inv->uid, 'reference' => $inv->reference_number];
        } catch (\Throwable $e) {
            self::log($inv->id, 'send', ['uid' => $uid], $e->getMessage(), false, false);
            $inv->update(['status' => 'failed', 'moadian_status' => 'FAILED', 'moadian_message' => $e->getMessage()]);
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** استعلام وضعیت صورتحساب ارسال‌شده */
    public static function inquiry(MoadianInvoice $inv): array
    {
        $s = self::settings();
        if (!$inv->uid) return ['ok' => false, 'error' => 'این صورتحساب هنوز ارسال نشده است.'];

        if ($inv->simulated || !self::isReal()) {
            $status = 'SUCCESS';
            $inv->update(['moadian_status' => $status, 'status' => 'confirmed']);
            self::log($inv->id, 'inquiry', ['uid' => $inv->uid], ['status' => $status, 'simulated' => true], true, true);
            return ['ok' => true, 'status' => $status, 'simulated' => true];
        }

        $auth = self::getAuthToken();
        if (!$auth['ok']) return $auth;

        try {
            $resp = Http::timeout(30)->withToken($auth['token'])->get($s['base_url'] . 'inquiry-by-uid', [
                'uidList'  => $inv->uid,
                'fiscalId' => $s['fiscal_id'],
            ]);
            $data = $resp->json();
            $ok = $resp->successful();
            self::log($inv->id, 'inquiry', ['uid' => $inv->uid], $resp->body(), $ok, false);
            if (!$ok) return ['ok' => false, 'error' => 'HTTP ' . $resp->status()];

            $row = $data[0] ?? ($data['result'][0] ?? []);
            $status = strtoupper($row['status'] ?? 'PENDING');
            $detail = json_encode($row['data'] ?? [], JSON_UNESCAPED_UNICODE);

            $map = ['SUCCESS' => 'confirmed', 'FAILED' => 'failed', 'PENDING' => 'sent', 'IN_PROGRESS' => 'sent'];
            $inv->update([
                'moadian_status'  => $status,
                'status'          => $map[$status] ?? 'sent',
                'moadian_message' => $detail,
                'reference_number' => $row['referenceNumber'] ?? $inv->reference_number,
            ]);
            return ['ok' => true, 'status' => $status, 'detail' => $detail];
        } catch (\Throwable $e) {
            self::log($inv->id, 'inquiry', ['uid' => $inv->uid], $e->getMessage(), false, false);
            return ['ok' => false, 'error' => 'خطای اتصال: ' . $e->getMessage()];
        }
    }

    /** آزمون کامل اتصال (برای صفحه تنظیمات) */
    public static function testConnection(): array
    {
        $steps = [];
        $s = self::settings();

        // ۱) کلید خصوصی
        if ($s['private_key'] !== '') {
            $v = MoadianCrypto::validateKeyPair($s['private_key']);
            $steps[] = ['name' => 'اعتبارسنجی کلید خصوصی', 'ok' => $v['ok'], 'msg' => $v['msg']];
            if (!$v['ok']) return ['steps' => $steps];
        } else {
            $steps[] = ['name' => 'اعتبارسنجی کلید خصوصی', 'ok' => false, 'msg' => 'کلید خصوصی ثبت نشده است.'];
            if ($s['mode'] === 'real') return ['steps' => $steps];
        }

        // ۲) nonce
        $n = self::getNonce();
        $steps[] = ['name' => 'دریافت چالش تصادفی (nonce)', 'ok' => $n['ok'], 'msg' => $n['ok'] ? ('nonce: ' . substr($n['nonce'], 0, 13) . '…') : $n['error']];
        if (!$n['ok']) return ['steps' => $steps];

        // ۳) توکن
        if ($s['private_key'] !== '') {
            $t = self::getAuthToken();
            $steps[] = ['name' => 'ساخت توکن احراز هویت (JWS/RS256)', 'ok' => $t['ok'], 'msg' => $t['ok'] ? 'توکن امضا شد (' . strlen($t['token']) . ' کاراکتر)' : $t['error']];
            if (!$t['ok']) return ['steps' => $steps];
        }

        // ۴) اطلاعات سرور
        $i = self::getServerInfo(true);
        $steps[] = ['name' => 'دریافت کلید عمومی سازمان', 'ok' => $i['ok'], 'msg' => $i['ok'] ? ('شناسه کلید: ' . ($i['data']['publicKeys'][0]['id'] ?? '—')) : $i['error']];
        if (!$i['ok']) return ['steps' => $steps];

        // ۵) چرخه رمزنگاری
        if ($s['private_key'] !== '') {
            try {
                $crypto = self::crypto();
                $jws = $crypto->signJws(['test' => 'سلام', 'ts' => time()]);
                $key = $i['data']['publicKeys'][0];
                $jwe = $crypto->encryptJwe($jws, $key['key'], $key['id']);
                $steps[] = ['name' => 'چرخه کامل امضا JWS + رمز JWE', 'ok' => true, 'msg' => 'بسته آزمایشی با موفقیت امضا و رمز شد (' . strlen($jwe) . ' کاراکتر).'];
            } catch (\Throwable $e) {
                $steps[] = ['name' => 'چرخه کامل امضا JWS + رمز JWE', 'ok' => false, 'msg' => $e->getMessage()];
            }
        }

        // ۶) حافظه مالیاتی
        $f = self::getFiscalInfo();
        $steps[] = ['name' => 'استعلام حافظه مالیاتی', 'ok' => $f['ok'], 'msg' => $f['ok'] ? ('نام تجاری: ' . ($f['data']['nameTrade'] ?? '—') . ' | وضعیت: ' . ($f['data']['fiscalStatus'] ?? '—')) : $f['error']];

        return ['steps' => $steps];
    }
}
