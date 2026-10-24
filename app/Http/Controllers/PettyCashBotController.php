<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\BotSession;
use App\Models\Personnel;
use App\Models\PettyCashExpense;
use App\Models\PettyCashFund;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Morilog\Jalali\Jalalian;

/**
 * ═══════════════════════════════════════════════════════════════
 *  ربات ثبت هزینه تنخواه — تلگرام / بله / روبیکا
 * ═══════════════════════════════════════════════════════════════
 *
 *  Webhook: POST /api/petty-bot/{channel}/{token}
 *   - channel: telegram | bale | rubika
 *   - token: کلید امنیتی وبهوک (AppSetting: petty_bot_webhook_token)
 *
 *  کنترل دسترسی سخت‌گیرانه:
 *   ۱) chat_id فرستنده باید در bot_registrations همان کانال ثبت شده باشد
 *      (عضویت از منوی «اطلاع‌رسانی ← عضویت ربات‌ها» انجام می‌شود)
 *   ۲) پرسنلِ متصل باید کاربر فعال با نقش دارای مجوز pettycash باشد
 *   ۳) باید «صندوق تنخواه فعال» به نام همان پرسنل وجود داشته باشد
 *   در غیر این صورت: پیام «شما تنخواه‌دار نیستید» و هیچ گزینه‌ای فعال نمی‌شود.
 *
 *  گفتگوی مرحله‌ای (مطابق فیلدهای سامانه):
 *   /start یا «ثبت هزینه» → مبلغ (ریال) → شرح/علت هزینه → تاریخ و ساعت
 *   (پیش‌فرض: همین الان — یا ورود دستی 1405/05/26 14:30) → عکس رسید
 *   (اختیاری — «رد شدن») → تایید نهایی → ثبت در petty_cash_expenses
 *   با وضعیت «در انتظار بررسی» + کسر از مانده صندوق + audit log.
 */
class PettyCashBotController extends Controller
{
    public function webhook(Request $r, string $channel, string $token)
    {
        // ── امنیت وبهوک
        if (!in_array($channel, ['telegram', 'bale', 'rubika'])) return response()->json(['ok' => false], 404);
        $expected = (string) AppSetting::get('petty_bot_webhook_token', '');
        if ($expected === '' || !hash_equals($expected, $token)) return response()->json(['ok' => false], 403);
        // (v5.45) سوییچ مدیریتی: ربات از «تنخواه‌گردان ← ربات ثبت هزینه» قابل خاموش/روشن است
        if (AppSetting::get('petty_bot_enabled', '1') !== '1') return response()->json(['ok' => true, 'disabled' => true]);

        /* ── استخراج پیام — ساختار هر کانال (v5.50: ممیزی دقیق سه کانال):
         *  تلگرام/بله:  { message: { chat:{id}, text, photo[], document, caption } }
         *  روبیکا v3:   { update: { type:"NewMessage", chat_id:"b0...", new_message:{ message_id, text, file{file_id}, sender_id } } }
         *  ⭐ باگ رفع‌شده: chat_id روبیکا داخل update است نه new_message —
         *  کد قبلی برای روبیکا chat_id خالی می‌گرفت و فعال‌سازی/گفتگو بی‌صدا رها می‌شد. */
        $u = $r->all();
        $msg = $u['message'] ?? $u['update']['new_message'] ?? null;
        if (!$msg) return response()->json(['ok' => true]); // آپدیت غیرپیامی

        $chatId = (string) ($msg['chat']['id'] ?? $msg['chat_id'] ?? $u['update']['chat_id'] ?? '');
        $text = trim((string) ($msg['text'] ?? $msg['caption'] ?? ''));
        $photo = $msg['photo'] ?? null;                       // آرایه سایزها (تلگرام/بله)
        $document = $msg['document'] ?? null;                 // سند (تلگرام/بله)
        $rubikaFile = $msg['file'] ?? $msg['file_inline'] ?? null; // فایل روبیکا (file_id)
        if ($chatId === '') return response()->json(['ok' => true]);

        /* 🔑 (v5.48) فعال‌سازی خودکار با deep-link: «/start TOKEN» از پیامک تایید حساب —
         * chat_id پرسنل بدون هیچ ثبت دستی، خودکار registered می‌شود (برای «همه» پرسنل، نه فقط تنخواه‌دار) */
        if (preg_match('/^\/start[ _]+([a-z0-9]{16,64})$/i', $text, $mTok)) {
            $activated = \App\Services\BotActivationService::activateByToken($channel, $mTok[1], $chatId);
            if ($activated) {
                $this->send($channel, $chatId,
                    "✅ {$activated->full_name} عزیز، ربات اطلاع‌رسانی شرکت فن آوران دریا برای شما فعال شد.\n"
                    . "از این پس اطلاعیه‌ها، فیش حقوقی و پیام‌های سامانه همین‌جا برای شما ارسال می‌شود.\n"
                    . 'اگر تنخواه‌دار هستید، با فرستادن «ثبت هزینه» می‌توانید هزینه ثبت کنید.');
            } else {
                $this->send($channel, $chatId, '⛔ لینک فعال‌سازی نامعتبر یا منقضی است — از مدیر سامانه لینک جدید بخواهید.');
            }
            return response()->json(['ok' => true]);
        }

        // ── احراز هویت: فقط تنخواه‌دارِ ثبت‌شده
        $reg = \App\Models\BotRegistration::where('channel', $channel)
            ->where('chat_id', $chatId)->where('status', 'registered')->first();
        $person = $reg ? Personnel::find($reg->personnel_id) : null;
        $fund = $person ? PettyCashFund::where('holder_id', $person->id)->first() : null;
        $user = $person ? \App\Models\User::where('personnel_id', $person->id)->where('is_active', true)->first() : null;
        $hasPerm = $user && ($user->hasPermission('pettycash.own') || $user->hasPermission('pettycash.view'));

        if (!$person || !$fund || !$hasPerm) {
            /* (v5.48) پرسنل فعال‌شده ولی غیرتنخواه‌دار: پیام مودبانه — عضویتش برای دریافت اطلاعیه‌ها معتبر است */
            if ($person) {
                $this->send($channel, $chatId,
                    "سلام {$person->first_name} عزیز 👋\nعضویت شما در ربات فعال است و اطلاعیه‌های شرکت همین‌جا برایتان ارسال می‌شود.\n"
                    . (!$fund ? 'بخش «ثبت هزینه» ویژه تنخواه‌داران است و برای شما فعال نیست.' : 'حساب کاربری شما مجوز تنخواه ندارد.'));
            } else {
                $this->send($channel, $chatId,
                    "⛔ شماره شما هنوز در ربات فعال نشده است.\n"
                    . 'روی لینک فعال‌سازی که برایتان پیامک شده بزنید، یا از مدیر سامانه بخواهید از «تنخواه‌گردان ← ربات ثبت هزینه» برایتان پیامک فعال‌سازی بفرستد.');
            }
            return response()->json(['ok' => true]);
        }

        $session = BotSession::firstOrCreate(
            ['channel' => $channel, 'chat_id' => $chatId],
            ['personnel_id' => $person->id, 'state' => 'idle', 'data' => []]
        );
        $session->personnel_id = $person->id;
        $data = $session->data ?? [];

        // ── دستورات سراسری
        if (in_array($text, ['/cancel', 'انصراف', 'لغو'])) {
            $session->update(['state' => 'idle', 'data' => []]);
            $this->send($channel, $chatId, '❌ عملیات لغو شد. برای شروع دوباره «ثبت هزینه» را بفرستید.');
            return response()->json(['ok' => true]);
        }
        if (in_array($text, ['/balance', 'مانده', 'موجودی'])) {
            $this->send($channel, $chatId, "💼 صندوق: {$fund->name}\nمانده فعلی: " . number_format((float) $fund->balance) . ' ریال');
            return response()->json(['ok' => true]);
        }

        switch ($session->state) {
            case 'idle':
                if (in_array($text, ['/start', 'start', 'ثبت هزینه', '/expense', 'هزینه'])) {
                    $session->update(['state' => 'awaiting_amount', 'data' => []]);
                    $this->send($channel, $chatId,
                        "👋 سلام {$person->first_name} عزیز — ثبت هزینه تنخواه «{$fund->name}»\n"
                        . 'مانده فعلی: ' . number_format((float) $fund->balance) . " ریال\n\n"
                        . "1️⃣ مبلغ هزینه را به «ریال» بفرستید (فقط عدد):\n"
                        . "مثال: 2500000\n\nدر هر مرحله «انصراف» = لغو | «مانده» = موجودی");
                } else {
                    $this->send($channel, $chatId,
                        "🤖 ربات تنخواه {$fund->name}\n«ثبت هزینه» = ثبت هزینه جدید | «مانده» = موجودی صندوق");
                }
                break;

            case 'awaiting_amount':
                $amount = (int) preg_replace('/\D/', '', $this->faDigits($text));
                if ($amount < 1000) {
                    $this->send($channel, $chatId, '⚠ مبلغ نامعتبر است — فقط عدد به ریال بفرستید (حداقل ۱٬۰۰۰ ریال). مثال: 2500000');
                    break;
                }
                $data['amount'] = $amount;
                $session->update(['state' => 'awaiting_reason', 'data' => $data]);
                $this->send($channel, $chatId,
                    '✓ مبلغ: ' . number_format($amount) . " ریال\n\n2️⃣ علت/شرح هزینه را بنویسید:\nمثال: خرید تسمه دستگاه بالابر ۲ / کارت به کارت به فروشگاه احمدی");
                break;

            case 'awaiting_reason':
                if (mb_strlen($text) < 3) {
                    $this->send($channel, $chatId, '⚠ شرح هزینه خیلی کوتاه است — لطفاً علت هزینه را کامل بنویسید.');
                    break;
                }
                $data['title'] = mb_strimwidth($text, 0, 150, '…');
                $data['description'] = $text;
                $session->update(['state' => 'awaiting_date', 'data' => $data]);
                $this->send($channel, $chatId,
                    "✓ شرح ثبت شد.\n\n3️⃣ تاریخ و ساعت هزینه؟\n"
                    . "▸ «الان» = همین لحظه (" . Jalalian::now()->format('Y/m/d H:i') . ")\n"
                    . "▸ یا تاریخ شمسی بفرستید: 1405/05/26 یا 1405/05/26 14:30");
                break;

            case 'awaiting_date':
                $jdate = null; $time = null;
                if (in_array($text, ['الان', 'now', 'همین الان'])) {
                    $jdate = Jalalian::now()->format('Y/m/d');
                    $time = Jalalian::now()->format('H:i');
                } else {
                    $t = $this->faDigits($text);
                    if (preg_match('#^(1[34]\d{2}/\d{1,2}/\d{1,2})(?:\s+(\d{1,2}:\d{2}))?$#u', trim($t), $m)) {
                        $jdate = $m[1]; $time = $m[2] ?? null;
                        try { Jalalian::fromFormat('Y/m/d', $jdate); } catch (\Throwable) { $jdate = null; }
                    }
                }
                if (!$jdate) {
                    $this->send($channel, $chatId, "⚠ تاریخ نامعتبر — «الان» یا فرمت 1405/05/26 (با ساعت اختیاری: 1405/05/26 14:30)");
                    break;
                }
                $data['jdate'] = $jdate; $data['time'] = $time;
                $session->update(['state' => 'awaiting_receipt', 'data' => $data]);
                $this->send($channel, $chatId,
                    "✓ تاریخ: {$jdate}" . ($time ? " ساعت {$time}" : '') . "\n\n4️⃣ عکس رسید/فاکتور را بفرستید 📷\n(اگر رسید ندارید بنویسید: «رد شدن»)");
                break;

            case 'awaiting_receipt':
                $receiptPath = null;
                $fileId = null;
                if ($photo && is_array($photo)) $fileId = end($photo)['file_id'] ?? null;
                elseif ($document) $fileId = $document['file_id'] ?? null;
                elseif ($rubikaFile && is_array($rubikaFile)) $fileId = $rubikaFile['file_id'] ?? null; // (v5.50) رسید روبیکا

                if ($fileId) {
                    $receiptPath = $this->downloadBotFile($channel, $fileId);
                    if (!$receiptPath) {
                        $this->send($channel, $chatId, '⚠ دریافت فایل ناموفق بود — دوباره بفرستید یا «رد شدن».');
                        break;
                    }
                    $data['receipt_path'] = $receiptPath;
                } elseif (!in_array($text, ['رد شدن', 'رد', 'skip', 'بدون رسید'])) {
                    $this->send($channel, $chatId, '📷 عکس رسید را بفرستید یا بنویسید «رد شدن».');
                    break;
                }

                $session->update(['state' => 'confirm', 'data' => $data]);
                $this->send($channel, $chatId,
                    "📋 خلاصه هزینه — لطفاً تایید کنید:\n"
                    . '▸ مبلغ: ' . number_format($data['amount']) . " ریال\n"
                    . "▸ شرح: {$data['title']}\n"
                    . "▸ تاریخ: {$data['jdate']}" . (!empty($data['time']) ? " {$data['time']}" : '') . "\n"
                    . '▸ رسید: ' . (isset($data['receipt_path']) ? 'پیوست شد ✓' : 'ندارد') . "\n"
                    . '▸ صندوق: ' . $fund->name . ' (مانده: ' . number_format((float) $fund->balance) . " ریال)\n\n"
                    . "✅ «تایید» = ثبت نهایی | ❌ «انصراف» = لغو");
                break;

            case 'confirm':
                if (!in_array($text, ['تایید', 'بله', 'ok', 'تأیید', '/confirm'])) {
                    $this->send($channel, $chatId, '«تایید» برای ثبت نهایی یا «انصراف» برای لغو.');
                    break;
                }
                try {
                    $date = Jalalian::fromFormat('Y/m/d', $data['jdate'])->toCarbon();
                    if (!empty($data['time'])) { [$h, $mn] = explode(':', $data['time']); $date->setTime((int) $h, (int) $mn); }
                } catch (\Throwable) { $date = now(); }

                $expense = PettyCashExpense::create([
                    'fund_id' => $fund->id,
                    'title' => $data['title'],
                    'category' => 'سایر',
                    'amount' => $data['amount'],
                    'date' => $date,
                    'jdate' => $data['jdate'] . (!empty($data['time']) ? ' ' . $data['time'] : ''),
                    'description' => $data['description'] . "\n(ثبت از ربات " . AuditLogger::viaLabel($channel) . ')',
                    'receipt_path' => $data['receipt_path'] ?? null,
                    'review_status' => 'pending',
                    'via' => $channel,
                ]);
                $fund->recalcBalance();
                AuditLogger::created($expense, $channel);

                $session->update(['state' => 'idle', 'data' => []]);
                $this->send($channel, $chatId,
                    "✅ هزینه #{$expense->id} ثبت شد و در «صف بررسی حسابداری» قرار گرفت.\n"
                    . 'مانده جدید صندوق: ' . number_format((float) $fund->fresh()->balance) . " ریال\n"
                    . 'برای هزینه بعدی: «ثبت هزینه»');

                // 🔔 اطلاع حسابداری
                \App\Services\ManagementNotifier::notify(
                    'هزینه تنخواه جدید از ربات',
                    "تنخواه‌دار: {$person->full_name}\nمبلغ: " . number_format($data['amount']) . " ریال — {$data['title']}\n"
                    . "تاریخ: {$data['jdate']} | کانال: " . AuditLogger::viaLabel($channel) . "\nدر انتظار بررسی حسابداری."
                );
                break;
        }

        return response()->json(['ok' => true]);
    }

    /** دانلود فایل رسید از سرور ربات و ذخیره در storage
     * (v5.50) پوشش کامل سه کانال:
     *  تلگرام/بله: getFile → file_path → /file/bot{token}/{path}
     *  روبیکا v3:  POST /getFile {file_id} → download_url مستقیم */
    private function downloadBotFile(string $channel, string $fileId): ?string
    {
        try {
            $token = AppSetting::get($channel . '_bot_token');
            if (!$token) return null;

            if ($channel === 'rubika') {
                $api = \App\Services\NotificationService::apiBase('rubika');
                $info = Http::timeout(20)->post("{$api}/v3/{$token}/getFile", ['file_id' => $fileId])->json();
                $url = $info['data']['download_url'] ?? $info['download_url'] ?? null;
                if (!$url) return null;
                $content = Http::timeout(30)->get($url)->body();
                $ext = strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION)) ?: 'jpg';
            } else {
                $api = \App\Services\NotificationService::apiBase($channel);
                $info = Http::timeout(20)->get("{$api}/bot{$token}/getFile", ['file_id' => $fileId])->json();
                $path = $info['result']['file_path'] ?? null;
                if (!$path) return null;
                $content = Http::timeout(30)->get("{$api}/file/bot{$token}/{$path}")->body();
                $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg';
            }
            if (!$content) return null;
            // 🛡 فقط پسوندهای تصویری/سند امن — فایل اجرایی هرگز ذخیره نمی‌شود
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'])) $ext = 'jpg';
            $rel = 'receipts/bot-' . $channel . '-' . time() . '-' . substr(md5($fileId), 0, 8) . '.' . $ext;
            \Storage::disk('public')->put($rel, $content);
            return $rel;
        } catch (\Throwable $e) {
            \Log::warning('bot file download failed: ' . $e->getMessage());
            return null;
        }
    }

    /** ارسال پیام به کاربر در کانال مربوطه */
    private function send(string $channel, string $chatId, string $text): void
    {
        \App\Services\NotificationService::send([$channel], $text, [
            'chat_id_telegram' => $chatId, 'chat_id_bale' => $chatId, 'chat_id_rubika' => $chatId,
            'name' => 'bot-user', 'phone' => null,
        ], null);
    }

    private function faDigits(string $s): string
    {
        return str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], $s);
    }
}
