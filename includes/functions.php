<?php
/**
 * دوال مساعدة بيستخدمها كل الموقع
 */

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect($path)
{
    header('Location: ' . $path);
    exit;
}

function current_user()
{
    static $user = null;
    static $loaded = false;
    if ($loaded) {
        return $user;
    }
    $loaded = true;

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, name, username, email, address, role, status, must_change_password, created_at FROM users WHERE id = ?');
    $stmt->execute(array($_SESSION['user_id']));
    $row = $stmt->fetch();

    if (!$row || $row['status'] !== 'active') {
        unset($_SESSION['user_id']);
        return null;
    }

    $user = $row;
    return $user;
}

function is_logged_in()
{
    return current_user() !== null;
}

function is_admin()
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

function require_login($login_url = 'login.php')
{
    if (!is_logged_in()) {
        set_flash('error', 'لازم تسجّلي دخول الأول عشان تكمّلي.');
        redirect($login_url);
    }
}

function require_admin($login_url = 'login.php')
{
    if (!is_admin()) {
        set_flash('error', 'الصفحة دي لمسؤول الموقع بس.');
        redirect($login_url);
    }
}

function set_flash($type, $text)
{
    $_SESSION['flash'] = array('type' => $type, 'text' => $text);
}

function take_flash()
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check()
{
    $sent = isset($_POST['csrf']) ? $_POST['csrf'] : '';
    if (!hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        die('الطلب مش صالح. راجعي الصفحة وحاولي تاني.');
    }
}

function level_label($level)
{
    $labels = array('beginner' => 'مبتدئ', 'intermediate' => 'متوسط', 'advanced' => 'متقدّم');
    return isset($labels[$level]) ? $labels[$level] : $level;
}

function duration_label($minutes)
{
    $minutes = (int) $minutes;
    if ($minutes < 60) {
        return $minutes . ' دقايق';
    }
    $hours = floor($minutes / 60);
    $rest  = $minutes % 60;
    return $rest ? $hours . ' ساعة و' . $rest . ' دقيقة' : $hours . ' ساعة';
}

/* ========== D2: الكورسات ========== */

function get_courses($only_published = true, $level = '')
{
    $sql = 'SELECT c.*, (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id AND l.is_published = 1) AS lessons_count
            FROM courses c WHERE 1 = 1';
    $params = array();

    if ($only_published) {
        $sql .= ' AND c.is_published = 1';
    }
    if ($level !== '') {
        $sql .= ' AND c.level = ?';
        $params[] = $level;
    }
    $sql .= ' ORDER BY c.id ASC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function get_course($id, $only_published = true)
{
    $sql = 'SELECT * FROM courses WHERE id = ?';
    if ($only_published) {
        $sql .= ' AND is_published = 1';
    }
    $stmt = db()->prepare($sql);
    $stmt->execute(array((int) $id));
    $course = $stmt->fetch();
    return $course ? $course : null;
}

/* ========== D3: الدروس ========== */

function get_lessons($course_id = 0, $only_published = true)
{
    $sql    = 'SELECT * FROM lessons WHERE 1 = 1';
    $params = array();

    if ($course_id) {
        $sql .= ' AND course_id = ?';
        $params[] = (int) $course_id;
    }
    if ($only_published) {
        $sql .= ' AND is_published = 1';
    }
    $sql .= ' ORDER BY course_id ASC, position ASC, id ASC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * تهريب نص الكود للعرض، مع تعليم المقاطع العربية بخط عربي.
 * الكود بيتعرض بخط أحادي المسافة، والخطوط دي بترسم الحروف العربية
 * متباعدة، فبنلف المقاطع العربية في span بخط الموقع العادي.
 */
function code_esc($text)
{
    $safe = e((string) $text);
    return preg_replace(
        '/[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]+(?:[ \x{00A0}]+[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]+)*/u',
        '<span class="ar">$0</span>',
        $safe
    );
}

/**
 * هل المثال كود فعلي ولا خطوات/بيانات بالعربي؟
 * الأمثلة اللي فيها عربي أكتر من اللاتيني بتتعرض كخطوات مقروءة،
 * مش بلوك كود غامق، عشان النص العربي يفضل واضح.
 */
function example_is_code($text)
{
    $latin  = preg_match_all('/[A-Za-z]/', (string) $text);
    $arabic = preg_match_all('/[\x{0600}-\x{06FF}]/u', (string) $text);
    return $arabic === 0 || $latin > $arabic;
}

/** نص خطوات/تمرين: تهريب + **عريض** + سطور */
function steps_html($text)
{
    $safe = e((string) $text);
    $safe = preg_replace('/^\*+$/mu', '', $safe);
    $safe = preg_replace('/\*\*(.+?)\*\*/su', '<strong>$1</strong>', $safe);
    return nl2br($safe);
}

/**
 * استخراج معرّف فيديو يوتيوب من لينك كامل أو من المعرّف نفسه.
 * بترجع null لو المدخل مش معرّف صالح.
 */
function youtube_id_from_input($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return null;
    }
    if (preg_match('/^[A-Za-z0-9_-]{11}$/', $value)) {
        return $value;
    }
    $patterns = array(
        '~youtu\.be/([A-Za-z0-9_-]{11})~',
        '~youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{11})~',
        '~youtube\.com/watch\?(?:.*&)?v=([A-Za-z0-9_-]{11})~',
        '~youtube\.com/shorts/([A-Za-z0-9_-]{11})~',
        '~youtube\.com/live/([A-Za-z0-9_-]{11})~',
    );
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $value, $m)) {
            return $m[1];
        }
    }
    return null;
}

function get_lesson($id, $only_published = true)
{
    $sql = 'SELECT l.*, c.name AS course_name, c.level AS course_level
            FROM lessons l JOIN courses c ON c.id = l.course_id
            WHERE l.id = ?';
    if ($only_published) {
        $sql .= ' AND l.is_published = 1 AND c.is_published = 1';
    }
    $stmt = db()->prepare($sql);
    $stmt->execute(array((int) $id));
    $lesson = $stmt->fetch();
    return $lesson ? $lesson : null;
}

/* ========== D4: تسجيل الطلاب والتقدّم ========== */

function is_enrolled($user_id, $course_id)
{
    if (!$user_id) {
        return false;
    }
    $stmt = db()->prepare('SELECT 1 FROM enrollments WHERE user_id = ? AND course_id = ?');
    $stmt->execute(array((int) $user_id, (int) $course_id));
    return (bool) $stmt->fetchColumn();
}

function enroll($user_id, $course_id)
{
    if (is_enrolled($user_id, $course_id)) {
        return;
    }
    $stmt = db()->prepare('INSERT INTO enrollments (user_id, course_id, enrolled_at) VALUES (?, ?, ?)');
    $stmt->execute(array((int) $user_id, (int) $course_id, date('Y-m-d H:i:s')));
}

function completed_lesson_ids($user_id)
{
    if (!$user_id) {
        return array();
    }
    $stmt = db()->prepare('SELECT lesson_id FROM lesson_progress WHERE user_id = ?');
    $stmt->execute(array((int) $user_id));
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function mark_lesson_complete($user_id, $lesson_id)
{
    $stmt = db()->prepare('SELECT 1 FROM lesson_progress WHERE user_id = ? AND lesson_id = ?');
    $stmt->execute(array((int) $user_id, (int) $lesson_id));
    if (!$stmt->fetchColumn()) {
        $insert = db()->prepare('INSERT INTO lesson_progress (user_id, lesson_id, completed_at) VALUES (?, ?, ?)');
        $insert->execute(array((int) $user_id, (int) $lesson_id, date('Y-m-d H:i:s')));
    }
}

function course_progress($user_id, $course_id)
{
    $lessons = get_lessons($course_id);
    $total   = count($lessons);
    $done    = 0;

    if ($user_id) {
        $ids = completed_lesson_ids($user_id);
        foreach ($lessons as $lesson) {
            if (in_array((int) $lesson['id'], $ids, true)) {
                $done++;
            }
        }
    }

    return array(
        'total'   => $total,
        'done'    => $done,
        'percent' => $total ? (int) round(($done / $total) * 100) : 0,
    );
}

function my_courses($user_id)
{
    $stmt = db()->prepare('SELECT c.*, en.enrolled_at FROM enrollments en
                           JOIN courses c ON c.id = en.course_id
                           WHERE en.user_id = ? ORDER BY en.enrolled_at DESC');
    $stmt->execute(array((int) $user_id));
    return $stmt->fetchAll();
}

/* ========== D5: التمارين والنتائج ========== */

function get_exercises($lesson_id)
{
    $stmt = db()->prepare('SELECT * FROM exercises WHERE lesson_id = ? ORDER BY id ASC');
    $stmt->execute(array((int) $lesson_id));
    return $stmt->fetchAll();
}

function save_exercise_result($user_id, $lesson_id, $score, $total)
{
    $stmt = db()->prepare('INSERT INTO exercise_results (user_id, lesson_id, score, total, taken_at) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute(array((int) $user_id, (int) $lesson_id, (int) $score, (int) $total, date('Y-m-d H:i:s')));
    return (int) db()->lastInsertId();
}

function best_score($user_id, $lesson_id)
{
    if (!$user_id) {
        return null;
    }
    $stmt = db()->prepare('SELECT score, total, taken_at FROM exercise_results
                           WHERE user_id = ? AND lesson_id = ?
                           ORDER BY score DESC, id DESC LIMIT 1');
    $stmt->execute(array((int) $user_id, (int) $lesson_id));
    $row = $stmt->fetch();
    return $row ? $row : null;
}

function my_results($user_id, $limit = 20)
{
    $stmt = db()->prepare('SELECT r.*, l.title, c.name AS course_name
                           FROM exercise_results r
                           JOIN lessons l ON l.id = r.lesson_id
                           JOIN courses c ON c.id = l.course_id
                           WHERE r.user_id = ? ORDER BY r.taken_at DESC LIMIT ' . (int) $limit);
    $stmt->execute(array((int) $user_id));
    return $stmt->fetchAll();
}

function course_completed($user_id, $course_id)
{
    if (!$user_id) {
        return false;
    }
    $lessons = get_lessons($course_id);
    if (!$lessons) {
        return false;
    }
    $done = completed_lesson_ids($user_id);

    foreach ($lessons as $lesson) {
        if (!in_array((int) $lesson['id'], $done, true)) {
            return false;
        }
        if (get_exercises($lesson['id'])) {
            $best = best_score($user_id, $lesson['id']);
            if (!$best || ((int) $best['score'] / max(1, (int) $best['total'])) < 0.6) {
                return false;
            }
        }
    }

    return true;
}

/* ========== D6: الشهادات ========== */

function get_certificate($user_id, $course_id)
{
    $stmt = db()->prepare('SELECT * FROM certificates WHERE user_id = ? AND course_id = ?');
    $stmt->execute(array((int) $user_id, (int) $course_id));
    $row = $stmt->fetch();
    return $row ? $row : null;
}

function get_certificate_by_code($code)
{
    $stmt = db()->prepare('SELECT ce.*, u.name AS student_name, c.name AS course_name, c.level
                           FROM certificates ce
                           JOIN users u ON u.id = ce.user_id
                           JOIN courses c ON c.id = ce.course_id
                           WHERE ce.code = ?');
    $stmt->execute(array($code));
    $row = $stmt->fetch();
    return $row ? $row : null;
}

function issue_certificate($user_id, $course_id)
{
    $existing = get_certificate($user_id, $course_id);
    if ($existing) {
        return $existing;
    }
    if (!course_completed($user_id, $course_id)) {
        return null;
    }

    $code = 'TB-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $stmt = db()->prepare('INSERT INTO certificates (user_id, course_id, code, issued_at) VALUES (?, ?, ?, ?)');
    $stmt->execute(array((int) $user_id, (int) $course_id, $code, date('Y-m-d H:i:s')));

    return get_certificate($user_id, $course_id);
}

/* ========== كتالوج المجالات ========== */

function get_fields($only_published = true)
{
    $sql = 'SELECT f.*,
                   (SELECT COUNT(*) FROM courses c WHERE c.field_id = f.id AND c.is_published = 1) AS courses_count,
                   (SELECT COUNT(*) FROM lessons l JOIN courses c2 ON c2.id = l.course_id
                     WHERE c2.field_id = f.id AND l.is_published = 1) AS lessons_count
            FROM fields f';
    if ($only_published) {
        $sql .= ' WHERE f.is_published = 1';
    }
    $sql .= ' ORDER BY f.position ASC, f.id ASC';
    return db()->query($sql)->fetchAll();
}

function get_field($id)
{
    $stmt = db()->prepare('SELECT * FROM fields WHERE id = ?');
    $stmt->execute(array((int) $id));
    $row = $stmt->fetch();
    return $row ? $row : null;
}

function get_field_by_slug($slug)
{
    $stmt = db()->prepare('SELECT * FROM fields WHERE slug = ? AND is_published = 1');
    $stmt->execute(array($slug));
    $row = $stmt->fetch();
    return $row ? $row : null;
}

function get_field_courses($field_id, $only_published = true)
{
    $sql = 'SELECT c.*, (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id AND l.is_published = 1) AS lessons_count
            FROM courses c WHERE c.field_id = ?';
    if ($only_published) {
        $sql .= ' AND c.is_published = 1';
    }
    $sql .= ' ORDER BY c.id ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute(array((int) $field_id));
    return $stmt->fetchAll();
}

function get_field_lessons($field_id)
{
    $sql = 'SELECT l.*, c.name AS course_name, c.level AS course_level
            FROM lessons l JOIN courses c ON c.id = l.course_id
            WHERE c.field_id = ? AND l.is_published = 1 AND c.is_published = 1
            ORDER BY c.id ASC, l.position ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute(array((int) $field_id));
    return $stmt->fetchAll();
}

function get_languages()
{
    return db()->query('SELECT * FROM languages ORDER BY position ASC, id ASC')->fetchAll();
}

function get_careers()
{
    return db()->query('SELECT * FROM career_paths ORDER BY position ASC, id ASC')->fetchAll();
}

// بحث شامل: مجالات + كورسات + دروس
function search_catalog($term, $limit = 40)
{
    $like = '%' . $term . '%';
    $out  = array('fields' => array(), 'courses' => array(), 'lessons' => array(), 'languages' => array());

    $stmt = db()->prepare('SELECT * FROM fields WHERE is_published = 1 AND (name LIKE ? OR description LIKE ? OR tagline LIKE ?) ORDER BY position ASC LIMIT ' . (int) $limit);
    $stmt->execute(array($like, $like, $like));
    $out['fields'] = $stmt->fetchAll();

    $stmt = db()->prepare('SELECT c.*, f.name AS field_name, f.slug AS field_slug
                           FROM courses c LEFT JOIN fields f ON f.id = c.field_id
                           WHERE c.is_published = 1 AND (c.name LIKE ? OR c.description LIKE ?)
                           ORDER BY c.id ASC LIMIT ' . (int) $limit);
    $stmt->execute(array($like, $like));
    $out['courses'] = $stmt->fetchAll();

    $stmt = db()->prepare('SELECT l.*, c.name AS course_name, f.name AS field_name, f.slug AS field_slug
                           FROM lessons l JOIN courses c ON c.id = l.course_id
                           LEFT JOIN fields f ON f.id = c.field_id
                           WHERE l.is_published = 1 AND (l.title LIKE ? OR l.summary LIKE ?)
                           ORDER BY l.course_id ASC, l.position ASC LIMIT ' . (int) $limit);
    $stmt->execute(array($like, $like));
    $out['lessons'] = $stmt->fetchAll();

    $stmt = db()->prepare('SELECT * FROM languages WHERE name LIKE ? OR use_case LIKE ? OR description LIKE ? ORDER BY position ASC LIMIT ' . (int) $limit);
    $stmt->execute(array($like, $like, $like));
    $out['languages'] = $stmt->fetchAll();

    return $out;
}

/* ========== D9/D10: تمارين الكود ========== */

function get_code_exercises($lesson_id)
{
    $stmt = db()->prepare('SELECT * FROM code_exercises WHERE lesson_id = ? ORDER BY position ASC, id ASC');
    $stmt->execute(array((int) $lesson_id));
    return $stmt->fetchAll();
}

function get_code_exercise($id)
{
    $stmt = db()->prepare('SELECT * FROM code_exercises WHERE id = ?');
    $stmt->execute(array((int) $id));
    $row = $stmt->fetch();
    return $row ? $row : null;
}

function save_code_submission($user_id, $exercise_id, $code, $output, $passed)
{
    $stmt = db()->prepare('INSERT INTO code_submissions (user_id, code_exercise_id, code, output, passed, created_at)
                           VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute(array((int) $user_id, (int) $exercise_id, $code, $output, $passed ? 1 : 0, date('Y-m-d H:i:s')));
    return (int) db()->lastInsertId();
}

function code_passed($user_id, $exercise_id)
{
    if (!$user_id) {
        return false;
    }
    $stmt = db()->prepare('SELECT 1 FROM code_submissions WHERE user_id = ? AND code_exercise_id = ? AND passed = 1 LIMIT 1');
    $stmt->execute(array((int) $user_id, (int) $exercise_id));
    return (bool) $stmt->fetchColumn();
}

function lesson_code_done($user_id, $lesson_id)
{
    $exercises = get_code_exercises($lesson_id);
    if (!$exercises) {
        return null;
    }
    foreach ($exercises as $exercise) {
        if (!code_passed($user_id, $exercise['id'])) {
            return false;
        }
    }
    return true;
}

/* ========== D12/D13: وحدات الكورس وامتحان آخر الكورس ========== */

function get_modules($course_id)
{
    $stmt = db()->prepare('SELECT * FROM modules WHERE course_id = ? ORDER BY position ASC, id ASC');
    $stmt->execute(array((int) $course_id));
    return $stmt->fetchAll();
}

function get_course_quiz($course_id)
{
    $stmt = db()->prepare('SELECT * FROM course_quiz_questions WHERE course_id = ? ORDER BY position ASC, id ASC');
    $stmt->execute(array((int) $course_id));
    return $stmt->fetchAll();
}

function save_course_quiz_result($user_id, $course_id, $score, $total)
{
    $stmt = db()->prepare('INSERT INTO course_quiz_results (user_id, course_id, score, total, taken_at) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute(array((int) $user_id, (int) $course_id, (int) $score, (int) $total, date('Y-m-d H:i:s')));
    return (int) db()->lastInsertId();
}

function best_course_quiz($user_id, $course_id)
{
    if (!$user_id) {
        return null;
    }
    $stmt = db()->prepare('SELECT score, total, taken_at FROM course_quiz_results
                           WHERE user_id = ? AND course_id = ?
                           ORDER BY score DESC, id DESC LIMIT 1');
    $stmt->execute(array((int) $user_id, (int) $course_id));
    $row = $stmt->fetch();
    return $row ? $row : null;
}
