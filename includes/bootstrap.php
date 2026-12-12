<?php
/**
 * نقطة البداية لكل صفحة: الجلسة + الإعدادات + الدوال
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!file_exists(__DIR__ . '/../config.php')) {
    http_response_code(500);
    die('مفيش ملف config.php. انسخي config.sample.php لملف اسمه config.php وعدّلي بيانات قاعدة البيانات.');
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

/**
 * لو الحساب لازم يغيّر كلمة السر (أول دخول للمسؤول مثلًا)،
 * بنحوّله لصفحة تغيير كلمة السر قبل أي صفحة تانية.
 */
if (PHP_SAPI !== 'cli') {
    $currentScript = basename(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
    $allowed       = array('change-password.php', 'logout.php');
    $maybeUser     = current_user();

    if ($maybeUser && (int) $maybeUser['must_change_password'] === 1 && !in_array($currentScript, $allowed, true)) {
        $inAdmin = isset($_SERVER['SCRIPT_NAME']) && strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false;
        header('Location: ' . ($inAdmin ? '../' : '') . 'change-password.php');
        exit;
    }
}
