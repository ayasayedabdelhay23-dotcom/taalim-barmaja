<?php
/**
 * فحص كل فيديوهات الدروس من سطر الأوامر.
 *   php install/check-videos.php            فحص الكل وطباعة المشاكل
 *   php install/check-videos.php --batch=25  دفعة محددة بس
 * بيرجّع كود خروج 1 لو فيه فيديو مشكلة.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/video-check.php';

$batch = 0;
foreach (array_slice($argv, 1) as $arg) {
    if (strpos($arg, '--batch=') === 0) {
        $batch = (int) substr($arg, 8);
    }
}

$total = 0;
if ($batch > 0) {
    $total = video_check_batch($batch);
} else {
    // لحد ما يخلص اللي ما اتفحصش (بس بحد أقصى عشان ما يعلقش)
    for ($i = 0; $i < 20; $i++) {
        $summary = video_check_summary();
        if ($summary['unchecked'] === 0) {
            break;
        }
        $total += video_check_batch(min(25, $summary['unchecked']));
    }
}

$summary  = video_check_summary();
$problems = video_check_problems();

fwrite(STDOUT, 'اتفحص ' . $total . " فيديو\n");
fwrite(STDOUT, 'الإجمالي: ' . $summary['total']
    . ' | سليم: ' . $summary['ok']
    . ' | مشكلة: ' . $summary['broken']
    . ' | خطأ اتصال: ' . $summary['errored']
    . ' | لسه: ' . $summary['unchecked'] . "\n");

if ($problems) {
    fwrite(STDOUT, "\nالمشاكل:\n");
    foreach ($problems as $p) {
        fwrite(STDOUT, '  [' . $p['status'] . '] ' . $p['course_name'] . ' #' . $p['position']
            . ' — ' . $p['lesson_title'] . ' — ' . $p['youtube_id']
            . ' (lesson.php?id=' . $p['lesson_id'] . ")\n");
    }
    exit(1);
}

fwrite(STDOUT, "مفيش مشاكل.\n");
exit(0);
