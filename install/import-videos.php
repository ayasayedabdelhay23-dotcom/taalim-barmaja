<?php
/**
 * ضبط فيديوهات يوتيوب على دروس موجودة
 * -----------------------------------------------------------------
 *   php install/import-videos.php path/to/videos.json
 *   php install/import-videos.php path/to/videos.json --dry-run
 *
 * بيقبل شكلين من الملفات:
 *
 * 1) قايمة مسطحة (زي ملف الفيديوهات اللي جاي من البحث):
 *    [
 *      {"course_id": "python-basics", "lesson_global_order": 1,
 *       "video_id": "-93P0Tlz7AY", "lesson_title": "...", "title": "..."}
 *    ]
 *
 * 2) ملف لكورس واحد:
 *    {"course_id": "python-basics",
 *     "videos": [{"global_order": 1, "youtube_id": "..."}, {"global_order": 3, "clear": true}]}
 *
 * المطابقة على course_id + ترتيب الدرس في الكورس بس، مش على عنوان الدرس.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$args   = array_slice($argv, 1);
$dryRun = in_array('--dry-run', $args, true);
$path   = null;
foreach ($args as $arg) {
    if (substr($arg, 0, 2) !== '--') {
        $path = $arg;
        break;
    }
}

if (!$path) {
    fwrite(STDERR, "الاستخدام: php install/import-videos.php path/to/videos.json [--dry-run]\n");
    exit(1);
}
if (!is_file($path)) {
    fwrite(STDERR, "الملف مش موجود: {$path}\n");
    exit(1);
}

require_once __DIR__ . '/../includes/bootstrap.php';

$data = json_decode(file_get_contents($path), true);
if (!is_array($data)) {
    fwrite(STDERR, "الملف مش JSON صالح: " . json_last_error_msg() . "\n");
    exit(1);
}

/* ---------- توحيد الشكلين لقايمة واحدة ---------- */

$entries = array();

$isList = array_keys($data) === range(0, count($data) - 1);

if ($isList) {
    foreach ($data as $item) {
        $entries[] = array(
            'course' => isset($item['course_id']) ? trim((string) $item['course_id']) : '',
            'order'  => isset($item['lesson_global_order']) ? (int) $item['lesson_global_order']
                : (isset($item['global_order']) ? (int) $item['global_order'] : 0),
            'video'  => isset($item['video_id']) ? $item['video_id']
                : (isset($item['youtube_id']) ? $item['youtube_id'] : ''),
            'clear'  => !empty($item['clear']),
            'label'  => isset($item['lesson_title']) ? (string) $item['lesson_title'] : '',
        );
    }
} else {
    $courseSlug = isset($data['course_id']) ? trim((string) $data['course_id']) : '';
    if ($courseSlug === '') {
        fwrite(STDERR, "course_id مطلوب في الملف.\n");
        exit(1);
    }
    $videos = isset($data['videos']) && is_array($data['videos']) ? $data['videos'] : array();
    foreach ($videos as $item) {
        $entries[] = array(
            'course' => $courseSlug,
            'order'  => isset($item['global_order']) ? (int) $item['global_order'] : 0,
            'video'  => isset($item['youtube_id']) ? $item['youtube_id'] : '',
            'clear'  => !empty($item['clear']),
            'label'  => '',
        );
    }
}

if (!$entries) {
    fwrite(STDERR, "مفيش فيديوهات في الملف.\n");
    exit(1);
}

/* ---------- التحقق وبناء الخطة ---------- */

$errors  = array();
$plan    = array();
$courses = array();
$skipped = array();

foreach ($entries as $i => $entry) {
    $where = '[' . $i . ']';
    if ($entry['course'] === '') {
        $errors[] = $where . ' course_id مطلوب';
        continue;
    }
    if ($entry['order'] < 1) {
        $errors[] = $where . ' ترتيب الدرس (lesson_global_order) مطلوب';
        continue;
    }

    if (!isset($courses[$entry['course']])) {
        $stmt = db()->prepare('SELECT id, name FROM courses WHERE slug = ? LIMIT 1');
        $stmt->execute(array($entry['course']));
        $row = $stmt->fetch();
        $courses[$entry['course']] = $row ? $row : null;
    }
    $course = $courses[$entry['course']];
    if (!$course) {
        $errors[] = $where . ': مفيش كورس بالـ course_id «' . $entry['course'] . '»';
        continue;
    }

    $stmt = db()->prepare('SELECT id, title FROM lessons WHERE course_id = ? AND position = ? LIMIT 1');
    $stmt->execute(array((int) $course['id'], $entry['order']));
    $lesson = $stmt->fetch();
    if (!$lesson) {
        $errors[] = $where . ': مفيش درس بترتيب ' . $entry['order'] . ' في كورس ' . $entry['course'];
        continue;
    }

    $ytId = null;
    if (!$entry['clear']) {
        // صف فاضي (الخانة لسه ما اتملتش) بيتخطى بدل ما يوقف الملف كله،
        // عشان ينفع نبعت دفعة فيديوهات ناقصة ونكملها بعدين.
        if (trim((string) $entry['video']) === '') {
            $skipped[] = $entry['course'] . ' #' . $entry['order'];
            continue;
        }
        $ytId = youtube_id_from_input($entry['video']);
        if ($ytId === null) {
            $errors[] = $where . ': معرّف اليوتيوب مش صحيح (' . (string) $entry['video'] . ')';
            continue;
        }
    }

    $plan[] = array(
        'course'    => $entry['course'],
        'lesson_id' => (int) $lesson['id'],
        'order'     => $entry['order'],
        'title'     => $lesson['title'],
        'youtube'   => $ytId,
    );
}

if ($errors) {
    fwrite(STDERR, "الملف فيه أخطاء:\n - " . implode("\n - ", array_slice($errors, 0, 30)) . "\n");
    exit(1);
}

if ($skipped) {
    fwrite(STDOUT, 'اتخطى ' . count($skipped) . ' درس من غير فيديو (الخانة فاضية): '
        . implode('، ', array_slice($skipped, 0, 12)) . (count($skipped) > 12 ? '…' : '') . "\n");
}

if (!$plan) {
    fwrite(STDERR, "مفيش ولا فيديو جاهز في الملف.\n");
    exit(1);
}

if ($dryRun) {
    fwrite(STDOUT, 'معاينة فقط: ' . count($plan) . " درس في " . count($courses) . " كورس\n");
    foreach ($plan as $row) {
        fwrite(STDOUT, '  ' . $row['course'] . ' #' . $row['order'] . ': '
            . ($row['youtube'] ? $row['youtube'] : '(مسح الفيديو)') . ' — ' . $row['title'] . "\n");
    }
    exit(0);
}

/* ---------- الحفظ ---------- */

db()->beginTransaction();
try {
    $update = db()->prepare('UPDATE lessons SET youtube_id = ?, updated_at = ? WHERE id = ?');
    $now    = date('Y-m-d H:i:s');
    foreach ($plan as $row) {
        $update->execute(array($row['youtube'], $now, $row['lesson_id']));
    }
    db()->commit();
} catch (Exception $e) {
    db()->rollBack();
    fwrite(STDERR, "فشل التحديث، ومفيش حاجة اتغيرت: " . $e->getMessage() . "\n");
    exit(1);
}

$perCourse = array();
foreach ($plan as $row) {
    $perCourse[$row['course']] = (isset($perCourse[$row['course']]) ? $perCourse[$row['course']] : 0) + 1;
}
$summary = array();
foreach ($perCourse as $slug => $count) {
    $summary[] = $slug . ': ' . $count;
}
fwrite(STDOUT, 'تم: ' . count($plan) . ' درس اتظبط (' . implode(' | ', $summary) . ").\n");
