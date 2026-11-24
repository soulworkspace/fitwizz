<?php
/**
 * Fitwizz Pro PDF Engine Diagnostic, Installer & Generator (v2 - Multi-Node Detection)
 * Path: /home/deqqzhrg/public_html/fitwizz/public/newnpm.php
 * ⚠️ تنبيه أمني: احذف هذا الملف فور الانتهاء من الفحص والتجربة.
 */

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');
set_time_limit(300);

$baseDir        = dirname(__DIR__); // /home/deqqzhrg/public_html/fitwizz
$publicDir      = __DIR__;
$vendorAutoload = $baseDir . '/vendor/autoload.php';

function logStep(string $title, string $status, string $details = ''): void {
    $colors = ['OK' => '#16a34a', 'WARN' => '#d97706', 'ERR' => '#dc2626', 'INFO' => '#2563eb'];
    $color  = $colors[$status] ?? '#333';
    echo "<div style='margin-bottom:10px; padding:10px; border-right:4px solid {$color}; background:#f8fafc; font-family:monospace; direction:ltr;'>";
    echo "<strong style='color:{$color}'>[{$status}] {$title}</strong>";
    if ($details !== '') {
        echo "<pre style='margin:5px 0 0; white-space:pre-wrap; font-size:12px; color:#1e293b;'>" . htmlspecialchars($details) . "</pre>";
    }
    echo "</div>";
    @ob_flush();
    @flush();
}

function scanAllNodeBinaries(): array {
    $userHome = '/home/deqqzhrg';
    $patterns = [
        $userHome . '/nodevenv/*/*/bin/node',
        $userHome . '/nodevenv/*/*/*/bin/node',
        $userHome . '/.nvm/versions/node/*/bin/node',
        '/opt/alt/alt-nodejs*/root/usr/bin/node',
        '/opt/cpanel/ea-nodejs*/bin/node',
        '/usr/local/bin/node',
        '/usr/bin/node',
    ];

    $found = [];
    foreach ($patterns as $pattern) {
        $matches = glob($pattern) ?: [$pattern];
        foreach ($matches as $bin) {
            if (is_file($bin) && is_executable($bin)) {
                $verRaw = trim((string) @shell_exec(escapeshellarg($bin) . ' -v 2>/dev/null'));
                $major  = 0;
                if (preg_match('/^v(\d+)\./', $verRaw, $m)) {
                    $major = (int) $m[1];
                }
                $npm = dirname($bin) . '/npm';
                $found[$bin] = [
                    'node'    => $bin,
                    'npm'     => (is_file($npm) && is_executable($npm)) ? $npm : '',
                    'version' => $verRaw ?: 'unknown',
                    'major'   => $major,
                ];
            }
        }
    }

    // ترتيب تنازلي حسب رقم الإصدار الرئيسي (الأحدث أولاً)
    usort($found, static fn(array $a, array $b): int => $b['major'] <=> $a['major']);
    return $found;
}

echo "<!DOCTYPE html><html lang='ar'><head><meta charset='UTF-8'><title>Fitwizz PDF Engine Setup v2</title></head><body style='max-width:900px; margin:20px auto; padding:15px; font-family:sans-serif;'>";
echo "<h2>🛠️ تشخيص وتشغيل محرّك PDF لمشروع Fitwizz (v2)</h2>";

// 1. فحص الصلاحيات
$disabledFuncs = array_map('trim', explode(',', (string) ini_get('disable_functions')));
$canExec       = function_exists('shell_exec') && !in_array('shell_exec', $disabledFuncs, true);
$canProcOpen   = function_exists('proc_open') && !in_array('proc_open', $disabledFuncs, true);

if (!$canProcOpen || !$canExec) {
    logStep('فحص صلاحيات النظام', 'ERR', 'دالة proc_open أو shell_exec معطلة على الاستضافة. يجب استخدام mPDF أو DomPDF.');
    exit("</body></html>");
}
logStep('فحص صلاحيات النظام (proc_open & shell_exec)', 'OK', 'متاحة وتعمل بشكل سليم.');

// 2. فحص Composer Autoload
if (!file_exists($vendorAutoload)) {
    logStep('مجلد Vendor', 'ERR', "لم يتم العثور على {$vendorAutoload}");
    exit("</body></html>");
}
require_once $vendorAutoload;
logStep('Composer Autoload', 'OK', $vendorAutoload);

// 3. مسح شامل لجميع إصدارات Node.js المتوفرة على السيرفر
$allNodes = scanAllNodeBinaries();
$selectedNode = $allNodes[0] ?? null;

if (!empty($allNodes)) {
    $listText = "جميع الإصدارات المكتشفة على الخادم:\n";
    foreach ($allNodes as $item) {
        $listText .= "- {$item['version']} => {$item['node']}\n";
    }
    $listText .= "\nالمختار تلقائياً: {$selectedNode['version']} ({$selectedNode['node']})";
    
    $status = ($selectedNode['major'] >= 20) ? 'OK' : 'WARN';
    logStep('اكتشاف Node.js & NPM', $status, $listText);

    if ($selectedNode['major'] < 20) {
        logStep(
            'تحذير توافق الإصدار',
            'ERR',
            "أحدث إصدار Node متوفر حالياً هو {$selectedNode['version']}، بينما Puppeteer الحديث يتطلب Node 22 أو 20.\n" .
            "الحل 1: افتح cPanel -> Setup Node.js App وأنشئ تطبيقاً بإصدار Node 22.\n" .
            "الحل 2: تثبيت إصدار أقدم من puppeteer متوافق مع Node لديك عبر Terminal أو الزر أدناه."
        );
    }
} else {
    logStep('اكتشاف Node.js & NPM', 'ERR', 'لم يتم العثور على أي إصدار Node.js على الخادم.');
}

// 4. تنفيذ التثبيت عند الطلب (?install=1)
if (isset($_GET['install']) && $_GET['install'] === '1' && $selectedNode) {
    logStep('بدء عملية التثبيت باستخدام ' . $selectedNode['version'], 'INFO', 'يرجى الانتظار حتى يكتمل تحميل Puppeteer و Chrome...');
    
    $nodeBinDir = dirname($selectedNode['node']);
    $envPrefix  = "export PATH={$nodeBinDir}:/usr/local/bin:/usr/bin:/bin; export HOME=/home/deqqzhrg; export PUPPETEER_CACHE_DIR=/home/deqqzhrg/.cache/puppeteer; ";

    // اختيار إصدار puppeteer مناسب لإصدار Node
    $puppeteerPkg = ($selectedNode['major'] >= 22) ? 'puppeteer' : (($selectedNode['major'] >= 18) ? 'puppeteer@^22.0.0' : 'puppeteer@^19.0.0');

    if ($selectedNode['npm']) {
        $cmdNpm = $envPrefix . "cd " . escapeshellarg($baseDir) . " && " . escapeshellarg($selectedNode['npm']) . " install {$puppeteerPkg} 2>&1";
        $outNpm = shell_exec($cmdNpm);
        logStep("نتيجة تثبيت ({$puppeteerPkg})", 'INFO', (string) $outNpm);
    }
}

// 5. اختبار توليد ملف PDF عبر Browsershot
$outputPdf = $publicDir . '/test_fitwizz.pdf';
$htmlContent = '
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; padding: 30px; color: #1e293b; }
        .box { border: 2px solid #2563eb; border-radius: 8px; padding: 20px; background: #eff6ff; }
    </style>
</head>
<body>
    <div class="box">
        <h1>اختبار محرك PDF - Fitwizz</h1>
        <p>تم التوليد بنجاح عبر Node ' . htmlspecialchars($selectedNode['version'] ?? '') . ' بتاريخ: ' . date('Y-m-d H:i:s') . '</p>
    </div>
</body>
</html>';

$pdfGenerated = false;

if (class_exists(\Spatie\Browsershot\Browsershot::class) && $selectedNode && $selectedNode['major'] >= 16) {
    try {
        $nodeBinDir = dirname($selectedNode['node']);
        $browsershot = \Spatie\Browsershot\Browsershot::html($htmlContent)
            ->setNodeBinary($selectedNode['node'])
            ->setIncludePath('$PATH:' . $nodeBinDir)
            ->noSandbox()
            ->addChromiumArguments([
                'disable-dev-shm-usage',
                'disable-gpu',
                'single-process',
                'no-zygote'
            ])
            ->format('A4')
            ->margins(10, 10, 10, 10)
            ->setEnvironmentOptions([
                'PATH' => $nodeBinDir . ':/usr/local/bin:/usr/bin:/bin',
                'HOME' => '/home/deqqzhrg',
                'PUPPETEER_CACHE_DIR' => '/home/deqqzhrg/.cache/puppeteer'
            ]);

        if ($selectedNode['npm']) {
            $browsershot->setNpmBinary($selectedNode['npm']);
        }

        $browsershot->save($outputPdf);

        if (file_exists($outputPdf) && filesize($outputPdf) > 0) {
            $pdfGenerated = true;
            logStep('التوليد عبر Browsershot (Chrome)', 'OK', "تم إنشاء الملف بنجاح! الحجم: " . round(filesize($outputPdf) / 1024, 2) . " KB");
        }
    } catch (\Throwable $e) {
        logStep('فشل التشغيل عبر Browsershot', 'ERR', $e->getMessage());
    }
}

echo "<hr style='margin:20px 0;'>";
if ($pdfGenerated) {
    echo "<a href='test_fitwizz.pdf?t=" . time() . "' target='_blank' style='display:inline-block; padding:12px 20px; background:#16a34a; color:#fff; text-decoration:none; border-radius:6px; font-weight:bold;'>📄 فتح ملف الـ PDF الناتج</a> ";
}
if ($selectedNode) {
    echo "<a href='?install=1' style='display:inline-block; padding:12px 20px; background:#2563eb; color:#fff; text-decoration:none; border-radius:6px; font-weight:bold;'>⚙️ تثبيت Puppeteer المتوافق مع {$selectedNode['version']}</a>";
}
echo "</body></html>";