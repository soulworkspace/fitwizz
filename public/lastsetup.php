<?php

/**
 * FITWISE - Full Production Deployment & Setup Script
 * Path: /home/deqqzhrg/public_html/fitwizz/public/lastsetup.php
 */

// 1. إعدادات الحماية والوقت
$SECRET_TOKEN = 'fitwizz2026'; // كلمة المرور لتشغيل السكربت
@set_time_limit(300);
@ini_set('memory_limit', '512M');
error_reporting(E_ALL);
ini_set('display_errors', '1');

// التحقق من رمز الأمان في الرابط (?key=fitwizz2026)
if (!isset($_GET['key']) || $_GET['key'] !== $SECRET_TOKEN) {
    http_response_code(403);
    die('<div style="font-family:sans-serif;text-align:center;padding:50px;background:#0f172a;color:#f8fafc;height:100vh;">
            <h2 style="color:#ef4444;">403 - غير مصرح بالدخول</h2>
            <p>أضف رمز الأمان في الرابط: <code>?key=fitwizz2026</code></p>
         </div>');
}

// 2. الحذف الذاتي عند الطلب (?key=fitwizz2026&action=self_destruct)
if (isset($_GET['action']) && $_GET['action'] === 'self_destruct') {
    if (@unlink(__FILE__)) {
        die('<div style="font-family:sans-serif;text-align:center;padding:50px;background:#0f172a;color:#10b981;height:100vh;">
                <h2>✓ تم حذف ملف التهيئة بنجاح من السيرفر!</h2>
                <p><a href="/fitwizz" style="color:#38bdf8;">الانتقال إلى منصة FITWISE</a></p>
             </div>');
    } else {
        die('<div style="font-family:sans-serif;text-align:center;padding:50px;background:#0f172a;color:#ef4444;height:100vh;">
                <h2>تعذر الحذف التلقائي، يرجى حذف الملف يدوياً من File Manager.</h2>
             </div>');
    }
}

$basePath = realpath(__DIR__ . '/..');
$publicPath = __DIR__;
$logs = [];

function addLog(string $step, bool $status, string $details = ''): void
{
    global $logs;
    $logs[] = [
        'step' => $step,
        'status' => $status,
        'details' => $details,
    ];
}

// 3. فحص متطلبات السيرفر
$phpOk = version_compare(PHP_VERSION, '8.2.0', '>=');
addLog('فحص إصدار PHP (' . PHP_VERSION . ')', $phpOk, $phpOk ? 'متوافق مع Laravel 11' : 'يتطلب PHP 8.2 أو أحدث');

$requiredExts = ['pdo', 'pdo_sqlite', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'bcmath', 'fileinfo'];
$missingExts = array_filter($requiredExts, fn($ext) => !extension_loaded($ext));
addLog('فحص إضافات PHP الأساسية', empty($missingExts), empty($missingExts) ? 'جميع الإضافات مفعلة' : 'مفقود: ' . implode(', ', $missingExts));

// 4. إنشاء المجلدات الضرورية وضبط الصلاحيات
$dirs = [
    $basePath . '/storage/app/public',
    $basePath . '/storage/framework/cache/data',
    $basePath . '/storage/framework/sessions',
    $basePath . '/storage/framework/views',
    $basePath . '/storage/logs',
    $basePath . '/bootstrap/cache',
    $basePath . '/database',
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    @chmod($dir, 0775);
}
addLog('تهيئة مجلدات Storage و Cache وضبط الصلاحيات (775)', is_writable($basePath . '/storage'), 'المسار: ' . $basePath . '/storage');

// 5. تجهيز ملف .env وضبط APP_URL
$envPath = $basePath . '/.env';
$envExamplePath = $basePath . '/.env.example';

if (!file_exists($envPath) && file_exists($envExamplePath)) {
    copy($envExamplePath, $envPath);
    addLog('نسخ .env.example إلى .env', true, 'تم إنشاء ملف البيئة');
}

if (file_exists($envPath)) {
    $envContent = file_get_contents($envPath);
    $replacements = [
        '/^APP_ENV=.*/m' => 'APP_ENV=production',
        '/^APP_DEBUG=.*/m' => 'APP_DEBUG=false',
        '/^APP_URL=.*/m' => 'APP_URL=https://ilyasmaidi.com/fitwizz',
    ];
    foreach ($replacements as $pattern => $replacement) {
        if (preg_match($pattern, $envContent)) {
            $envContent = preg_replace($pattern, $replacement, $envContent);
        } else {
            $envContent .= "\n" . $replacement;
        }
    }
    file_put_contents($envPath, $envContent);
    addLog('تحديث إعدادات الإنتاج في ملف .env', true, 'APP_URL=https://ilyasmaidi.com/fitwizz');
} else {
    addLog('ملف .env غير موجود', false, 'يرجى التأكد من وجود .env.example في المجلد الرئيسي');
}

// 6. إنشاء ملف قاعدة بيانات SQLite إذا كان الاتصال sqlite
$sqlitePath = $basePath . '/database/database.sqlite';
if (file_exists($envPath) && str_contains(file_get_contents($envPath), 'DB_CONNECTION=sqlite')) {
    if (!file_exists($sqlitePath)) {
        @touch($sqlitePath);
    }
    @chmod($sqlitePath, 0664);
    addLog('تهيئة قاعدة بيانات SQLite', file_exists($sqlitePath), $sqlitePath);
}

// 7. تحميل نواة Laravel وتشغيل أوامر Artisan
try {
    require $basePath . '/vendor/autoload.php';
    $app = require_once $basePath . '/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();

    // توليد مفتاح التطبيق إذا كان فارغاً
    if (empty(config('app.key'))) {
        $kernel->call('key:generate', ['--force' => true]);
        addLog('توليد APP_KEY جديد', true, trim($kernel->output()));
    } else {
        addLog('التحقق من APP_KEY', true, 'المفتاح موجود مسبقاً');
    }

    // تنظيف الكاش القديم أولاً
    $kernel->call('optimize:clear');
    addLog('تنظيف الكاش القديم (optimize:clear)', true, trim($kernel->output()));

    // تشغيل الترحيلات والبيانات الأولية (Seeders)
    $mode = $_GET['db'] ?? 'migrate'; // ?db=fresh لإعادة البناء من الصفر
    if ($mode === 'fresh') {
        $kernel->call('migrate:fresh', ['--seed' => true, '--force' => true]);
        addLog('إعادة بناء قاعدة البيانات بالكامل مع Seeders (migrate:fresh --seed)', true, nl2br(trim($kernel->output())));
    } else {
        $kernel->call('migrate', ['--force' => true]);
        addLog('تشغيل ترحيلات قاعدة البيانات (migrate)', true, nl2br(trim($kernel->output())));

        $kernel->call('db:seed', ['--force' => true]);
        addLog('حقن البيانات الأولية (db:seed)', true, nl2br(trim($kernel->output())));
    }

    // ربط مجلد التخزين (Storage Link) يدوياً
    $targetStorage = $basePath . '/storage/app/public';
    $linkStorage = $publicPath . '/storage';
    if (file_exists($linkStorage) || is_link($linkStorage)) {
        @unlink($linkStorage);
    }
    $symlinkCreated = @symlink($targetStorage, $linkStorage);
    if (!$symlinkCreated) {
        $kernel->call('storage:link', ['--force' => true]);
        $symlinkCreated = file_exists($linkStorage);
    }
    addLog('ربط مجلد الصور والملفات (storage:link)', $symlinkCreated, $linkStorage . ' -> ' . $targetStorage);

    // تحديث أصول Filament v3 و Laravel
    $kernel->call('filament:upgrade');
    addLog('تحديث ونشر ملفات Filament v3', true, trim($kernel->output()));

    $kernel->call('vendor:publish', ['--tag' => 'laravel-assets', '--force' => true]);
    addLog('نشر أصول Laravel (vendor:publish)', true, trim($kernel->output()));

    // إعادة بناء الكاش للإنتاج
    $kernel->call('config:cache');
    $kernel->call('route:cache');
    $kernel->call('view:cache');
    $kernel->call('icons:cache'); // خاص بأيقونات Blade/Filament
    addLog('تفعيل كاش الإنتاج (Config, Route, View, Icons)', true, 'تم تسريع التطبيق لبيئة الإنتاج');

} catch (\Throwable $e) {
    addLog('خطأ أثناء تنفيذ أوامر Laravel', false, $e->getMessage() . '<br><small>' . $e->getFile() . ':' . $e->getLine() . '</small>');
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FITWISE - تهيئة النظام الكاملة</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background: #0b1120;
            color: #e2e8f0;
            margin: 0;
            padding: 30px 15px;
        }
        .container {
            max-width: 850px;
            margin: 0 auto;
            background: #111827;
            border: 1px solid #1e293b;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #1e293b;
            padding-bottom: 18px;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .header h1 {
            margin: 0;
            font-size: 22px;
            color: #38bdf8;
        }
        .badge {
            background: #1e293b;
            color: #94a3b8;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 13px;
        }
        .log-item {
            background: #0f172a;
            border-right: 4px solid #10b981;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 12px;
        }
        .log-item.error {
            border-right-color: #ef4444;
            background: #1f1218;
        }
        .log-title {
            font-weight: 700;
            font-size: 15px;
            display: flex;
            justify-content: space-between;
        }
        .log-details {
            font-size: 13px;
            color: #94a3b8;
            margin-top: 6px;
            direction: ltr;
            text-align: left;
            word-break: break-all;
        }
        .actions {
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid #1e293b;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 12px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            display: inline-block;
            transition: 0.2s;
        }
        .btn-primary { background: #0284c7; color: #fff; }
        .btn-primary:hover { background: #0369a1; }
        .btn-warning { background: #d97706; color: #fff; }
        .btn-warning:hover { background: #b45309; }
        .btn-danger { background: #dc2626; color: #fff; margin-right: auto; }
        .btn-danger:hover { background: #b91c1c; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>تقرير تهيئة ونشر منصة FITWISE</h1>
        <span class="badge">Laravel 11 + Filament 3.3</span>
    </div>

    <?php foreach ($logs as $log): ?>
        <div class="log-item <?= $log['status'] ? '' : 'error' ?>">
            <div class="log-title">
                <span><?= $log['status'] ? '✅' : '❌' ?> <?= htmlspecialchars($log['step']) ?></span>
                <span><?= $log['status'] ? 'ناجح' : 'فشل' ?></span>
            </div>
            <?php if (!empty($log['details'])): ?>
                <div class="log-details"><?= $log['details'] ?></div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <div class="actions">
        <a href="/fitwizz" target="_blank" class="btn btn-primary">فتح الموقع الرئيسي</a>
        <a href="/fitwizz/admin" target="_blank" class="btn btn-primary">فتح لوحة تحكم Filament</a>
        <a href="?key=<?= urlencode($SECRET_TOKEN) ?>&db=fresh" onclick="return confirm('سيتم مسح جميع الجداول وإعادة زراعتها من الصفر، هل أنت متأكد؟')" class="btn btn-warning">إعادة بناء القاعدة (Fresh + Seed)</a>
        <a href="?key=<?= urlencode($SECRET_TOKEN) ?>&action=self_destruct" class="btn btn-danger">حذف هذا الملف فوراً (تأمين السيرفر)</a>
    </div>
</div>
</body>
</html>