<?php
/**
 * ترقية قاعدة بيانات موجودة لمخطط المحتوى v1
 * -----------------------------------------------------------------
 *   php install/upgrade-content-v1.php
 *
 * بتضيف الأعمدة الجديدة بس، ولو موجودة بتتخطاها، فتقدر تشغّلها أكتر من مرة.
 * الأعمدة: lessons.objectives / example_code / exercise_text / youtube_id،
 *          courses.slug، course_quiz_questions.explanation.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/../includes/bootstrap.php';

$changes = array(
    array('lessons', 'objectives', "ALTER TABLE lessons ADD COLUMN objectives TEXT DEFAULT NULL AFTER body"),
    array('lessons', 'example_code', "ALTER TABLE lessons ADD COLUMN example_code MEDIUMTEXT DEFAULT NULL AFTER objectives"),
    array('lessons', 'exercise_text', "ALTER TABLE lessons ADD COLUMN exercise_text TEXT DEFAULT NULL AFTER example_code"),
    array('lessons', 'youtube_id', "ALTER TABLE lessons ADD COLUMN youtube_id VARCHAR(20) DEFAULT NULL AFTER video_path"),
    array('courses', 'slug', "ALTER TABLE courses ADD COLUMN slug VARCHAR(80) DEFAULT NULL AFTER name"),
    array('course_quiz_questions', 'explanation', "ALTER TABLE course_quiz_questions ADD COLUMN explanation VARCHAR(400) DEFAULT NULL AFTER correct_option"),
);

$indexCheck = db()->query("SHOW INDEX FROM courses WHERE Key_name = 'uq_courses_slug'")->fetch();
if (!$indexCheck) {
    $changes[] = array('courses', 'uq_courses_slug', 'ALTER TABLE courses ADD UNIQUE KEY uq_courses_slug (slug)');
}

$done = 0;
foreach ($changes as $change) {
    list($table, $column, $sql) = $change;
    $stmt = db()->prepare('SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $stmt->execute(array($table, $column));
    $exists = $stmt->fetch();
    if ($exists && (int) $exists['c'] > 0) {
        fwrite(STDOUT, "موجود بالفعل: {$table}.{$column}\n");
        continue;
    }
    db()->exec($sql);
    fwrite(STDOUT, "تمت الإضافة: {$table}.{$column}\n");
    $done++;
}

// جدول المساعد الذكي
db()->exec("CREATE TABLE IF NOT EXISTS ai_messages (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    session_id VARCHAR(64)  NOT NULL,
    user_id    INT UNSIGNED DEFAULT NULL,
    question   VARCHAR(500) NOT NULL,
    answer     TEXT DEFAULT NULL,
    sources    TEXT DEFAULT NULL,
    status     VARCHAR(20)  NOT NULL DEFAULT 'ok',
    reviewed   TINYINT(1)   NOT NULL DEFAULT 0,
    created_at DATETIME     NOT NULL,
    PRIMARY KEY (id),
    KEY idx_ai_status (status),
    KEY idx_ai_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
fwrite(STDOUT, "جدول ai_messages جاهز.\n");

// فهرس البحث النصي على الدروس (لو مش موجود)
$ft = db()->query("SHOW INDEX FROM lessons WHERE Key_name = 'ft_lessons'")->fetch();
if (!$ft) {
    try {
        db()->exec('ALTER TABLE lessons ADD FULLTEXT KEY ft_lessons (title, summary, body)');
        fwrite(STDOUT, "فهرس البحث النصي ft_lessons اتضاف.\n");
    } catch (Exception $e) {
        fwrite(STDERR, "تنبيه: مش قادر أضيف فهرس FULLTEXT ({$e->getMessage()}). البحث هيرجع للطريقة البديلة بـ LIKE.\n");
    }
} else {
    fwrite(STDOUT, "فهرس ft_lessons موجود بالفعل.\n");
}

db()->exec("CREATE TABLE IF NOT EXISTS ai_cache (
    question_hash CHAR(64) NOT NULL,
    question      VARCHAR(500) NOT NULL,
    answer        TEXT NOT NULL,
    sources       TEXT DEFAULT NULL,
    layer         VARCHAR(20) NOT NULL DEFAULT 'retrieval',
    hits          INT UNSIGNED NOT NULL DEFAULT 0,
    created_at    DATETIME NOT NULL,
    PRIMARY KEY (question_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
fwrite(STDOUT, "جدول ai_cache جاهز.\n");

db()->exec("CREATE TABLE IF NOT EXISTS ai_documents (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kind       VARCHAR(20)  NOT NULL,
    source_id  INT UNSIGNED DEFAULT NULL,
    course_id  INT UNSIGNED DEFAULT NULL,
    title      VARCHAR(200) NOT NULL,
    url        VARCHAR(200) NOT NULL,
    content    MEDIUMTEXT   NOT NULL,
    content_norm MEDIUMTEXT NOT NULL,
    updated_at DATETIME     NOT NULL,
    PRIMARY KEY (id),
    KEY idx_doc_kind (kind),
    FULLTEXT KEY ft_doc (content_norm)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
fwrite(STDOUT, "جدول ai_documents جاهز.\n");

db()->exec("CREATE TABLE IF NOT EXISTS site_faq (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    question     VARCHAR(300) NOT NULL,
    answer       TEXT NOT NULL,
    position     SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    updated_at   DATETIME NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
fwrite(STDOUT, "جدول site_faq جاهز.\n");

fwrite(STDOUT, "خلصت. {$done} تغيير جديد.\n");
