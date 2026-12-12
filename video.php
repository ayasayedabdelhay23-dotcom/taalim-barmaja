<?php
/**
 * تقديم ملف الفيديو المحمي
 * الملفات بتتخزن في storage/videos (ممنوع الوصول المباشر لها بـ .htaccess)،
 * والصفحة دي هي اللي بتبثها بعد التحقق من تسجيل الدخول.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$lesson = $id ? get_lesson($id) : null;

if (!$lesson || empty($lesson['video_path'])) {
    http_response_code(404);
    exit('الفيديو مش موجود.');
}

require_login();
$user = current_user();
if (!is_admin() && !is_enrolled($user['id'], $lesson['course_id'])) {
    http_response_code(403);
    exit('الفيديو متاح للمسجلين في الكورس.');
}

$path = VIDEO_DIR . '/' . basename($lesson['video_path']);
if (!is_file($path)) {
    http_response_code(404);
    exit('الملف مش موجود على السيرفر.');
}

$size = filesize($path);
$start = 0;
$end   = $size - 1;

if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
    if ($m[1] !== '') { $start = (int) $m[1]; }
    if ($m[2] !== '') { $end = (int) $m[2]; }
    if ($start > $end || $start >= $size) {
        header('Content-Range: bytes */' . $size);
        http_response_code(416);
        exit;
    }
    http_response_code(206);
    header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
}

header('Content-Type: video/mp4');
header('Accept-Ranges: bytes');
header('Content-Length: ' . ($end - $start + 1));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');

$fp = fopen($path, 'rb');
fseek($fp, $start);
$remaining = $end - $start + 1;
while ($remaining > 0 && !feof($fp)) {
    $chunk = fread($fp, min(65536, $remaining));
    if ($chunk === false) { break; }
    echo $chunk;
    $remaining -= strlen($chunk);
}
fclose($fp);
exit;
