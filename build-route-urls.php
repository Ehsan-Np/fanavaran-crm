<?php
/* ابزار توسعه (v5.51): ساخت فهرست URL همه مسیرهای GET پارامتردار با ID واقعی دمو
 * — با Reflection نوع مدل هر پارامتر پیدا و اولین رکورد جایگزین می‌شود.
 * خروجی: هر خط «URL» (فقط مسیرهایی که رکورد واقعی دارند) */
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$skipPrefix = ['api/', '_', 'sanctum', 'install', 'logout', 'update/', 'backup-download'];
$out = [];
foreach (app('router')->getRoutes() as $route) {
    if (!in_array('GET', $route->methods())) continue;
    $uri = $route->uri();
    if (!str_contains($uri, '{')) continue;
    foreach ($skipPrefix as $p) if (str_starts_with($uri, $p)) continue 2;
    $action = $route->getActionName();
    if ($action === 'Closure') {
        // مسیرهای کلوژری: فقط الگوهای شناخته‌شده
        preg_match_all('/\{(\w+)\??\}/', $uri, $m);
        $vals = [];
        $skip = false;
        foreach ($m[1] as $param) {
            $vals[$param] = match ($param) {
                'type' => 'expense', 'id' => \App\Models\PettyCashExpense::min('id') ?: 1,
                default => null,
            };
            if ($vals[$param] === null) { $skip = true; break; } // قابل‌حدس نیست — رد
        }
        if ($skip) continue;
        $u = $uri;
        foreach ($vals as $k => $v) $u = preg_replace('/\{' . $k . '\??\}/', $v, $u);
        $out[] = $u;
        continue;
    }
    [$class, $method] = explode('@', $action) + [null, null];
    if (!$class || !$method || !class_exists($class)) continue;
    try { $ref = new ReflectionMethod($class, $method); } catch (\Throwable) { continue; }

    preg_match_all('/\{(\w+)\??\}/', $uri, $m);
    $params = $m[1];
    $vals = [];
    foreach ($params as $param) {
        $modelClass = null;
        foreach ($ref->getParameters() as $rp) {
            if ($rp->getName() !== $param) continue;
            $t = $rp->getType();
            if ($t && !$t->isBuiltin() && is_subclass_of($t->getName(), Illuminate\Database\Eloquent\Model::class)) {
                $modelClass = $t->getName();
            }
            break;
        }
        if ($modelClass) {
            $id = $modelClass::query()->min((new $modelClass)->getKeyName());
            if (!$id) continue 2; // مدل بدون رکورد دمو — قابل تست نیست
            $vals[$param] = $id;
        } else {
            // پارامتر اسکالر: حدس‌های امن
            $vals[$param] = match ($param) {
                'year' => 1405, 'month' => 5, 'channel' => 'telegram',
                'token' => 'x', 'jdate' => '1405/05/01', 'part' => 1,
                default => 1,
            };
        }
    }
    $u = $uri;
    foreach ($vals as $k => $v) $u = preg_replace('/\{' . $k . '\??\}/', (string) $v, $u);
    if (str_contains($u, '{')) continue;
    $out[] = $u;
}
echo implode("\n", array_unique($out)) . "\n";
