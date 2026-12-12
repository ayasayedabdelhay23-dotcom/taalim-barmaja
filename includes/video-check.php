<?php
/**
 * فحص فيديوهات الدروس
 * ------------------------------------------------------------
 * بيستخدم oEmbed بتاع يوتيوب (مجاني، من غير مفتاح) عشان يعرف الفيديو
 * لسه موجود ومتاح للتضمين ولا لأ. الفيديو اللي اتحذف أو اتحول لخاص
 * بيرجع 404، واللي صاحبه قافل التضمين بيرجع 401.
 *
 * النتيجة بتتخزن في جدول video_checks عشان الصفحة تفتح بسرعة، والفحص
 * بيتم على دفعات (batch) عشان ما يعلّقش على استضافة بطيئة.
 */
require_once __DIR__ . '/ai.php';

/** التأكد إن جدول الفحص موجود (بيتعمل تلقائيًا، مفيش خطوة يدوية). */
function video_checks_table()
{
    static $done = false;
    if ($done) {
        return;
    }
    db()->exec('CREATE TABLE IF NOT EXISTS video_checks (
        lesson_id INT UNSIGNED NOT NULL PRIMARY KEY,
        youtube_id VARCHAR(20) NOT NULL,
        status VARCHAR(20) NOT NULL,
        http_code SMALLINT NOT NULL DEFAULT 0,
        checked_at DATETIME NOT NULL,
        KEY idx_checked (checked_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    $done = true;
}

/** استخراج معرّف يوتيوب من نص (لينك كامل أو المعرّف نفسه). */
function video_check_id($input)
{
    $input = trim((string) $input);
    if ($input === '') {
        return null;
    }
    if (preg_match('~^[A-Za-z0-9_-]{11}$~', $input)) {
        return $input;
    }
    if (preg_match('~(?:v=|/embed/|youtu\.be/|/shorts/)([A-Za-z0-9_-]{11})~', $input, $m)) {
        return $m[1];
    }
    return null;
}

/**
 * فحص فيديو واحد عبر oEmbed.
 * بيرجّع: ok | missing (اتحذف/مش موجود) | no_embed (التضمين مقفول) | error (مشكلة شبكة)
 */
function video_check_one($youtubeId)
{
    $url = 'https://www.youtube.com/oembed?url=' . rawurlencode('https://www.youtube.com/watch?v=' . $youtubeId)
        . '&format=json';
    $res = ai_http_get($url, 12);

    if ($res['status'] === 200) {
        $data = json_decode((string) $res['body'], true);
        return array('status' => is_array($data) && !empty($data['title']) ? 'ok' : 'error', 'http' => 200);
    }
    if ($res['status'] === 404 || $res['status'] === 400) {
        return array('status' => 'missing', 'http' => $res['status']);
    }
    if ($res['status'] === 401 || $res['status'] === 403) {
        return array('status' => 'no_embed', 'http' => $res['status']);
    }
    return array('status' => 'error', 'http' => (int) $res['status']);
}

/** فحص دفعة من الدروس اللي عليها فيديو. بيرجّع عدد اللي اتفحص. */
function video_check_batch($limit = 20)
{
    video_checks_table();
    $limit = max(1, min(100, (int) $limit));

    // الأقدم فحصًا (أو اللي ما اتفحصش) الأول
    $rows = db()->query('SELECT l.id, l.youtube_id FROM lessons l
        LEFT JOIN video_checks vc ON vc.lesson_id = l.id
        WHERE l.youtube_id IS NOT NULL AND l.youtube_id <> \'\'
        ORDER BY (vc.checked_at IS NULL) DESC, vc.checked_at ASC
        LIMIT ' . $limit)->fetchAll();

    $now  = date('Y-m-d H:i:s');
    $stmt = db()->prepare('INSERT INTO video_checks (lesson_id, youtube_id, status, http_code, checked_at)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE youtube_id = VALUES(youtube_id), status = VALUES(status),
        http_code = VALUES(http_code), checked_at = VALUES(checked_at)');

    $count = 0;
    foreach ($rows as $row) {
        $id = video_check_id($row['youtube_id']);
        if ($id === null) {
            $stmt->execute(array((int) $row['id'], (string) $row['youtube_id'], 'bad_id', 0, $now));
            $count++;
            continue;
        }
        $result = video_check_one($id);
        $stmt->execute(array((int) $row['id'], $id, $result['status'], $result['http'], $now));
        $count++;
    }
    return $count;
}

/** ملخص الحالة لكل الدروس اللي عليها فيديو. */
function video_check_summary()
{
    video_checks_table();
    $sql = 'SELECT
        COUNT(*) AS total,
        SUM(vc.lesson_id IS NULL) AS unchecked,
        SUM(vc.status = \'ok\') AS ok,
        SUM(vc.status IN (\'missing\', \'no_embed\', \'bad_id\')) AS broken,
        SUM(vc.status = \'error\') AS errored
        FROM lessons l LEFT JOIN video_checks vc ON vc.lesson_id = l.id
        WHERE l.youtube_id IS NOT NULL AND l.youtube_id <> \'\'';
    $row = db()->query($sql)->fetch();
    return array(
        'total'     => (int) $row['total'],
        'unchecked' => (int) $row['unchecked'],
        'ok'        => (int) $row['ok'],
        'broken'    => (int) $row['broken'],
        'errored'   => (int) $row['errored'],
    );
}

/** الفيديوهات المشكلة، مع الدرس والكورس. */
function video_check_problems()
{
    video_checks_table();
    $sql = 'SELECT l.id AS lesson_id, l.title AS lesson_title, l.position, l.youtube_id,
                   c.name AS course_name, c.id AS course_id,
                   vc.status, vc.http_code, vc.checked_at
            FROM lessons l
            JOIN courses c ON c.id = l.course_id
            JOIN video_checks vc ON vc.lesson_id = l.id
            WHERE vc.status IN (\'missing\', \'no_embed\', \'bad_id\', \'error\')
            ORDER BY vc.checked_at DESC, c.name ASC, l.position ASC';
    return db()->query($sql)->fetchAll();
}
