<?php

/**
 * FITWISE - Storage Symlink Generator
 * Path: /home/deqqzhrg/public_html/fitwizz/public/addlinkstorage.php
 */

$SECRET_TOKEN = 'fitwizz2026';

// التحقق من مفتاح الأمان
if (!isset($_GET['key']) || $_GET['key'] !== $SECRET_TOKEN) {
    http_response_code(403);
    die('<div style="font-family:sans-serif;text-align:center;padding:50px;background:#0f172a;color:#ef4444;height:100vh;">
            <h2>403 - غير مصرح بالدخول</h2>
            <p style="color:#cbd5e1;">افتح الرابط مع الرمز: <code>?key=fitwizz2026</code></p>
         </div>');
}

// الحذف الذاتي عند الطلب
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    if (@unlink(__FILE__)) {
        die('<div style="font-family:sans-serif;text-align:center;padding:50px;background:#0f172a;color:#10b981;height:100vh;">
                <h2>✓ تم حذف addlinkstorage.php بنجاح!</h2>
                <p><a href="/fitwizz" style="color:#38bdf8;">العودة إلى منصة FITWISE</a></p>
             </div>');
    } else {
        die('تعذر الحذف التلقائي، احذف الملف يدوياً من File Manager.');
    }
}

$basePath   = realpath(__DIR__ . '/..');
$targetPath = $basePath . '/storage/app/public';
$linkPath   = __DIR__ . '/storage';

$status  = false;
$message = '';

// 1. التأكد من وجود مجلد storage/app/public
if (!is_dir($targetPath)) {
    @mkdir($targetPath, 0775, true);
}
@chmod($targetPath, 0755);

// 2. إزالة أي مجلد أو رابط قديم في public/storage
if (is_link($linkPath)) {
    @unlink($linkPath);
} elseif (is_dir($linkPath)) {
    // إذا كان مجلداً عادياً فارغاً يتم حذفه، أما إذا كان فيه ملفات فنحذر المستخدم
    $files = array_diff(scandir($linkPath), ['.', '..']);
    if (empty($files)) {
        @rmdir($linkPath);
    } else {
        $message = 'يوجد مجلد حقيقي غير فارغ باسم public/storage. يرجى إعادة تسميته أو حذفه من File Manager أولاً.';
    }
}

// 3. إنشاء الرابط الرمزي (Symlink)
if (empty($message)) {
    if (function_exists('symlink') && @symlink($targetPath, $linkPath)) {
        $status  = true;
        $message = 'تم إنشاء رابط التخزين (Storage Symlink) بنجاح!';
    } else {
        $message = 'دالة symlink() معطلة في إعدادات PHP على الاستضافة، أو تعذر الإنشاء بسبب الصلاحيات.';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>ربط مجلد التخزين - FITWISE</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background: #0b1120;
            color: #f8fafc;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .card {
            background: #111827;
            border: 1px solid #1e293b;
            border-radius: 16px;
            padding: 30px;
            max-width: 600px;
            width: 100%;
            text-align: center;
        }
        .status {
            font-size: 20px;
            font-weight: 700;
            color: <?= $status ? '#10b981' : '#ef4444' ?>;
            margin-bottom: 12px;
        }
        .paths {
            background: #0f172a;
            padding: 14px;
            border-radius: 10px;
            font-size: 13px;
            color: #94a3b8;
            direction: ltr;
            text-align: left;
            margin: 18px 0;
            word-break: break-all;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            margin: 6px;
        }
        .btn-blue { background: #0284c7; color: #fff; }
        .btn-red  { background: #dc2626; color: #fff; }
    </style>
</head>
<body>
    <div class="card">
        <div class="status"><?= $status ? '✅ ' : '❌ ' ?><?= htmlspecialchars($message) ?></div>
        <div class="paths">
            <strong>Link:</strong> <?= htmlspecialchars($linkPath) ?><br>
            <strong>Target:</strong> <?= htmlspecialchars($targetPath) ?>
        </div>
        <div>
            <a href="/fitwizz" class="btn btn-blue">فتح الموقع</a>
            <a href="?key=<?= urlencode($SECRET_TOKEN) ?>&action=delete" class="btn btn-red">حذف هذا الملف الآن</a>
        </div>
    </div>
</body>
</html>