<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * ═══════════════════════════════════════════════════════════════
 *  دریافت خودکار پروکسی‌های تلگرام/واتساپ از مخازن گیت‌هاب (v5.6)
 * ═══════════════════════════════════════════════════════════════
 *  منابع (قابل افزودن از تنظیمات):
 *   - SoliSpirit/mtproto            → all_proxies.txt (لینک‌های t.me/proxy)
 *   - V2RAYCONFIGSPOOL/TELEGRAM_PROXY_SUB → telegram_proxy_no1..10.txt
 *   - Argh94/Proxy-List             → MTProto.txt + SOCKS5.txt + HTTPS.txt
 *   - Grim1313/mtproto-for-telegram → all_proxies.txt
 *   - proxygenerator1/ProxyGenerator→ telegramProxys.txt (t.me/socks)
 *
 *  ⚡ سیاست سرعت (پروژه کند نشود):
 *   ۱) هیچ دریافتی در مسیر درخواست کاربر انجام نمی‌شود — همه از کش خوانده می‌شود.
 *   ۲) بروزرسانی فقط دستی (دکمه) یا زمان‌بندی‌شده است؛ درخواست‌ها موازی (Http::pool)
 *      با timeout کوتاه ارسال می‌شوند.
 *   ۳) خروجی در AppSetting (پایدار) + Cache ذخیره می‌شود؛ TTL پیش‌فرض ۶ ساعت.
 *   ۴) تست سلامت TCP فقط روی نمونه کوچک (حداکثر ۳۰ پروکسی، مهلت ۲ ثانیه) اجرا می‌شود.
 */
class ProxyFetchService
{
    /** منابع پیش‌فرض: [برچسب => URL خام] */
    public const SOURCES = [
        'SoliSpirit/mtproto' => 'https://raw.githubusercontent.com/SoliSpirit/mtproto/master/all_proxies.txt',
        'V2RAYCONFIGSPOOL #1' => 'https://raw.githubusercontent.com/V2RAYCONFIGSPOOL/TELEGRAM_PROXY_SUB/main/telegram_proxy_no1.txt',
        'V2RAYCONFIGSPOOL #2' => 'https://raw.githubusercontent.com/V2RAYCONFIGSPOOL/TELEGRAM_PROXY_SUB/main/telegram_proxy_no2.txt',
        'Argh94/Proxy-List MTProto' => 'https://raw.githubusercontent.com/Argh94/Proxy-List/main/MTProto.txt',
        'Argh94/Proxy-List SOCKS5' => 'https://raw.githubusercontent.com/Argh94/Proxy-List/main/SOCKS5.txt',
        'Grim1313/mtproto' => 'https://raw.githubusercontent.com/Grim1313/mtproto-for-telegram/master/all_proxies.txt',
        'ProxyGenerator (socks)' => 'https://raw.githubusercontent.com/proxygenerator1/ProxyGenerator/main/telegramProxys.txt',
    ];

    public const CACHE_KEY = 'proxy_bank_v1';
    public const TTL_HOURS = 6;

    /** خواندن بانک پروکسی از کش/تنظیمات — هرگز درخواست شبکه نمی‌زند (سرعت) */
    public static function bank(): array
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached)) return $cached;

        $stored = \App\Models\AppSetting::get('proxy_bank_json', '');
        $data = $stored ? json_decode($stored, true) : null;
        if (is_array($data)) {
            Cache::put(self::CACHE_KEY, $data, now()->addHours(self::TTL_HOURS));
            return $data;
        }
        return ['mtproto' => [], 'socks' => [], 'fetched_at' => null, 'fetched_jdt' => null, 'sources' => []];
    }

    /**
     * بروزرسانی بانک از همه مخازن — موازی با timeout کوتاه.
     * فقط از دکمه «بروزرسانی» یا کرون صدا زده می‌شود (نه مسیر عادی کاربر).
     */
    public static function refresh(bool $healthCheck = true): array
    {
        $urls = self::sourceList();

        // دریافت موازی همه منابع (حداکثر ~۱۲ ثانیه کل)
        $responses = Http::pool(function ($pool) use ($urls) {
            $reqs = [];
            foreach ($urls as $label => $url) {
                $reqs[] = $pool->as($label)->timeout(12)->connectTimeout(6)->get($url);
            }
            return $reqs;
        });

        $mtproto = []; $socks = []; $sourceStats = [];
        foreach ($urls as $label => $url) {
            $resp = $responses[$label] ?? null;
            $ok = $resp && !($resp instanceof \Throwable) && $resp->successful();
            $count = 0;
            if ($ok) {
                foreach (preg_split('/\r\n|\n|\r/', $resp->body()) as $line) {
                    $line = trim($line);
                    if ($line === '' || str_starts_with($line, '#')) continue;
                    $p = self::parseLine($line);
                    if (!$p) continue;
                    if ($p['type'] === 'mtproto') { $mtproto[$p['key']] = $p; $count++; }
                    elseif ($p['type'] === 'socks') { $socks[$p['key']] = $p; $count++; }
                }
            }
            $sourceStats[] = ['label' => $label, 'ok' => $ok, 'count' => $count];
        }

        $mtproto = array_values($mtproto);
        $socks = array_values($socks);

        // تست سلامت سبک: فقط نمونه کوچک تصادفی، TCP connect با مهلت ۲ ثانیه
        if ($healthCheck) {
            $mtproto = self::rankByHealth($mtproto, 20);
            $socks = self::rankByHealth($socks, 10);
        }

        $data = [
            'mtproto' => array_slice($mtproto, 0, 300),
            'socks' => array_slice($socks, 0, 150),
            'fetched_at' => now()->toDateTimeString(),
            'fetched_jdt' => \Morilog\Jalali\Jalalian::now()->format('Y/m/d H:i'),
            'sources' => $sourceStats,
        ];

        \App\Models\AppSetting::set('proxy_bank_json', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        Cache::put(self::CACHE_KEY, $data, now()->addHours(self::TTL_HOURS));
        return $data;
    }

    /** منابع نهایی: پیش‌فرض + منابع سفارشی کاربر (هر خط یک URL خام) */
    public static function sourceList(): array
    {
        $urls = self::SOURCES;
        $custom = trim((string) \App\Models\AppSetting::get('proxy_custom_sources', ''));
        if ($custom !== '') {
            foreach (preg_split('/\r\n|\n|\r/', $custom) as $i => $line) {
                $line = trim($line);
                if ($line !== '' && preg_match('#^https?://#', $line)) $urls['سفارشی ' . ($i + 1)] = $line;
            }
        }
        return $urls;
    }

    /**
     * تجزیه یک خط پروکسی — پشتیبانی از:
     *  https://t.me/proxy?server=..&port=..&secret=..   | tg://proxy?...
     *  https://t.me/socks?server=..&port=..             | tg://socks?...
     *  socks5://ip:port  |  ip:port
     */
    public static function parseLine(string $line): ?array
    {
        // MTProto: t.me/proxy یا tg://proxy
        if (preg_match('#(?:t\.me/proxy|tg://proxy)\?([^\s]+)#i', $line, $m)) {
            parse_str(html_entity_decode($m[1]), $q);
            $server = trim((string) ($q['server'] ?? ''));
            $port = (int) ($q['port'] ?? 0);
            $secret = trim((string) ($q['secret'] ?? ''));
            if ($server === '' || $port < 1 || $secret === '') return null;
            return [
                'type' => 'mtproto', 'server' => $server, 'port' => $port, 'secret' => $secret,
                'key' => "$server:$port",
                'tg_link' => "https://t.me/proxy?server={$server}&port={$port}&secret={$secret}",
            ];
        }
        // SOCKS تلگرام: t.me/socks
        if (preg_match('#(?:t\.me/socks|tg://socks)\?([^\s]+)#i', $line, $m)) {
            parse_str(html_entity_decode($m[1]), $q);
            $server = trim((string) ($q['server'] ?? ''));
            $port = (int) ($q['port'] ?? 0);
            if ($server === '' || $port < 1) return null;
            return [
                'type' => 'socks', 'server' => $server, 'port' => $port,
                'key' => "$server:$port",
                'tg_link' => "https://t.me/socks?server={$server}&port={$port}",
                'uri' => "socks5://{$server}:{$port}",
            ];
        }
        // socks5://ip:port یا ip:port خام
        if (preg_match('#^(?:socks5?://)?(\d{1,3}(?:\.\d{1,3}){3}|[a-z0-9.\-]+\.[a-z]{2,}):(\d{2,5})$#i', $line, $m)) {
            $server = $m[1]; $port = (int) $m[2];
            if ($port < 1) return null;
            return [
                'type' => 'socks', 'server' => $server, 'port' => $port,
                'key' => "$server:$port",
                'tg_link' => "https://t.me/socks?server={$server}&port={$port}",
                'uri' => "socks5://{$server}:{$port}",
            ];
        }
        return null;
    }

    /**
     * رتبه‌بندی با تست سلامت سبک: TCP connect روی نمونه کوچک —
     * سالم‌ها اول لیست (بقیه بدون تست پشت سرشان می‌مانند)
     */
    public static function rankByHealth(array $proxies, int $sample = 20): array
    {
        if (count($proxies) <= 1) return $proxies;
        $sampleItems = array_slice($proxies, 0, min($sample, 30));
        $alive = []; $dead = []; $checkedKeys = [];

        foreach ($sampleItems as $p) {
            $checkedKeys[$p['key']] = true;
            $fp = @fsockopen($p['server'], $p['port'], $errno, $errstr, 2.0);
            if ($fp) {
                fclose($fp);
                $p['alive'] = true;
                $alive[] = $p;
            } else {
                $p['alive'] = false;
                $dead[] = $p;
            }
        }

        $rest = array_values(array_filter($proxies, fn ($p) => !isset($checkedKeys[$p['key']])));
        return array_merge($alive, $rest, $dead);
    }
}
