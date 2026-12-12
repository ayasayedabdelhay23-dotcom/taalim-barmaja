<?php
/**
 * تعبئة كتالوج المجالات (مجالات + كورسات + دروس + لغات + مسارات) — للتطوير بس
 * -------------------------------------------------
 * من سطر الأوامر فقط:
 *   php install/catalog-seed.php
 *
 * الملف بيعمل حاجتين:
 *   1. يضيف عمود courses.field_id لو مش موجود (ترقية قاعدة بيانات قديمة).
 *   2. يعبّي المجالات والكورسات والدروس واللغات والمسارات لو مش موجودة.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/../includes/bootstrap.php';

if (!defined('APP_ENV') || APP_ENV !== 'development') {
    fwrite(STDERR, "التعبئة التجريبية متاحة في بيئة التطوير بس (APP_ENV = development).\n");
    exit(1);
}

$data = require __DIR__ . '/catalog-data.php';
$now  = date('Y-m-d H:i:s');

// ترقية: عمود field_id في courses
$columns = db()->query("SHOW COLUMNS FROM courses LIKE 'field_id'")->fetchAll();
if (!$columns) {
    db()->exec('ALTER TABLE courses ADD COLUMN field_id INT UNSIGNED DEFAULT NULL AFTER id');
    fwrite(STDOUT, "تمت إضافة العمود courses.field_id\n");
}

$existingFields = (int) db()->query('SELECT COUNT(*) FROM fields')->fetchColumn();
if ($existingFields > 0) {
    fwrite(STDOUT, "المجالات موجودة بالفعل ({$existingFields}). مش محتاج تشغّل الملف تاني.\n");
    exit(0);
}

$fieldStmt = db()->prepare('INSERT INTO fields (name, slug, tagline, description, icon, position, is_published, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, 1, ?)');
$courseStmt = db()->prepare('INSERT INTO courses (field_id, name, description, level, is_published, created_at)
                             VALUES (?, ?, ?, ?, 1, ?)');
$lessonStmt = db()->prepare('INSERT INTO lessons (course_id, title, summary, video_url, body, duration_minutes, position, is_published, created_at, updated_at)
                             VALUES (?, ?, ?, NULL, ?, ?, ?, 1, ?, ?)');

$fieldsCount = 0;
$coursesCount = 0;
$lessonsCount = 0;

foreach ($data['fields'] as $field) {
    $fieldStmt->execute(array(
        $field['name'],
        $field['slug'],
        $field['tagline'],
        $field['description'],
        $field['icon'],
        (int) $field['position'],
        $now,
    ));
    $fieldId = (int) db()->lastInsertId();
    $fieldsCount++;

    foreach ($field['courses'] as $course) {
        $courseStmt->execute(array($fieldId, $course['name'], $course['description'], $course['level'], $now));
        $courseId = (int) db()->lastInsertId();
        $coursesCount++;

        $position = 1;
        foreach ($course['lessons'] as $lesson) {
            $lessonStmt->execute(array(
                $courseId,
                $lesson['title'],
                $lesson['summary'],
                $lesson['body'],
                (int) $lesson['duration'],
                $position,
                $now,
                $now,
            ));
            $position++;
            $lessonsCount++;
        }
    }
}

// اللغات
$languageStmt = db()->prepare('INSERT INTO languages (name, slug, difficulty, use_case, description, position)
                               VALUES (?, ?, ?, ?, ?, ?)');
$position = 1;
foreach ($data['languages'] as $language) {
    $languageStmt->execute(array(
        $language['name'],
        $language['slug'],
        $language['difficulty'],
        $language['use_case'],
        $language['description'],
        $position++,
    ));
}

// المسارات الوظيفية
$careerStmt = db()->prepare('INSERT INTO career_paths (title, slug, description, steps, position)
                             VALUES (?, ?, ?, ?, ?)');
$position = 1;
foreach ($data['careers'] as $career) {
    $careerStmt->execute(array($career['title'], $career['slug'], $career['description'], $career['steps'], $position++));
}

// الكورسات القديمة (بايثون) تتربط بمجال أساسيات البرمجة
$fundamentals = db()->query("SELECT id FROM fields WHERE slug = 'fundamentals'")->fetch();
if ($fundamentals) {
    $attach = db()->prepare('UPDATE courses SET field_id = ? WHERE field_id IS NULL');
    $attach->execute(array((int) $fundamentals['id']));
}

fwrite(STDOUT, "تم: {$fieldsCount} مجال، و{$coursesCount} كورس، و{$lessonsCount} درس، و" . count($data['languages']) . " لغة، و" . count($data['careers']) . " مسار وظيفي.\n");
