<?php
/**
 * نسخة نموذجية من ملف الإعدادات.
 * انسخي الملف ده لملف اسمه config.php، وعدّلي القيم.
 * ملف config.php مش بيتحفظ في الـ git (فيه بيانات الاتصال).
 */

// بيئة التشغيل: development على جهازك، production على السيرفر
define('APP_ENV', 'production');

// بيانات قاعدة البيانات
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'taalim_barmaja');
define('DB_USER', 'taalim_user');
define('DB_PASS', 'اكتبي-كلمة-سر-قوية-هنا');
define('DB_CHARSET', 'utf8mb4');

// تشغيل تمارين الكود (شوفي includes/runner.php للحدود)
define('EXEC_ENABLED', false);
define('EXEC_TIMEOUT', 5);

// رفع الفيديو
define('VIDEO_MAX_MB', 60);
define('VIDEO_DIR', __DIR__ . '/storage/videos');

// إعدادات عامة
define('SITE_NAME', 'تعليم برمجة');
define('SITE_TAGLINE', 'تعلّم البرمجة من الصفر، بالعربي وبطريقة بسيطة');
