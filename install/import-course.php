<?php
/**
 * مستورد كورس من ملف JSON — صيغة المحتوى v1
 * ---------------------------------------------------------------
 * الاستخدام:
 *   php install/import-course.php install/samples/course-python-basics.json
 *   php install/import-course.php path/to/course-xxx.json --dry-run
 *   php install/import-course.php path/to/course-xxx.json --into=14 --rename
 *       مع --into: يغيّر اسم الكورس لاسم الملف بدل ما يسيب الاسم القديم.
 *   php install/import-course.php path/to/course-xxx.json --field=devops
 *       يحدد مجال الكورس بالقوة، بدل اللي مكتوب في الملف.
 *   php install/import-course.php path/to/course-xxx.json --into=12
 *       يستبدل محتوى كورس موجود (بالرقم أو السلاج أو الاسم) بدل ما يعمل كورس جديد،
 *       ويسيب اسم الكورس القديم زي ما هو. الدروس القديمة بتتشال (cascade).
 *
 * الملف بيقرا كورس كامل (وحدات + دروس + امتحان) وبيعمل الكورس في قاعدة البيانات
 * أو يحدّثه لو موجود بنفس الـ course_id. كل حاجة بتحصل في transaction واحدة،
 * فلو الملف فيه مشكلة مفيش حاجة بتتكتب.
 *
 * شكل الملف المتوقع (v1):
 * {
 *   "course_id": "python-basics",              *  سلاج إنجليزي ثابت
 *   "title_ar": "أساسيات البرمجة بلغة بايثون",  *
 *   "description_ar": "وصف قصير",              *
 *   "level": "مبتدئ",                          *  مبتدئ | متوسط | متقدم
 *   "language": "ar",
 *   "field_slug": "programming-basics",           المجال اللي الكورس بيتحط فيه
 *   "modules": [
 *     {
 *       "order": 1,
 *       "title_ar": "عنوان الوحدة",             *
 *       "lessons": [
 *         {
 *           "order": 1,
 *           "global_order": 1,                 *  ترتيب الدرس في الكورس كله
 *           "module_order": 1,
 *           "title_ar": "عنوان الدرس",         *
 *           "objectives_ar": ["هدف", "هدف"],       أهداف الدرس (تظهر في صدر الدرس)
 *           "body_ar": "نص عادي، \\n بين الفقرات، و`كود` بين علامتي backtick",
 *           "example_ar": "كود المثال",            بيتعرض داخل <pre><code>
 *           "exercise_ar": "نص التمرين",
 *           "word_count": 775,
 *           "youtube_id": "dQw4w9WgXcQ"      // اختياري: فيديو يوتيوب للدرس (لينك أو معرّف)
 *         }
 *       ]
 *     }
 *   ],
 *   "quiz": [
 *     {"order": 1, "question_ar": "سؤال", "options_ar": ["أ","ب","ج","د"],
 *      "correct_index": 1, "explanation_ar": "ليه الإجابة دي صح"}
 *   ]
 * }
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

/* ============ قراءة المدخلات ============ */

$args    = array_slice($argv, 1);
$dryRun  = in_array('--dry-run', $args, true);
$intoRef  = null;
$fieldRef = null;
$rename   = in_array('--rename', $args, true);
$path     = null;
foreach ($args as $arg) {
    if (strpos($arg, '--into=') === 0) {
        $intoRef = trim(substr($arg, 7));
        continue;
    }
    if (strpos($arg, '--field=') === 0) {
        $fieldRef = trim(substr($arg, 8));
        continue;
    }
    if (substr($arg, 0, 2) !== '--' && $path === null) {
        $path = $arg;
    }
}

if (!$path) {
    fwrite(STDERR, "الاستخدام: php install/import-course.php path/to/course.json [--dry-run]\n");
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

/* ============ أدوات مساعدة ============ */

/** سطر واحد: تهريب + كود بين backtick + **عريض** */
function content_inline($text)
{
    $parts = preg_split('/`([^`\n]+)`/u', (string) $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    $out   = '';
    foreach ($parts as $i => $part) {
        if ($i % 2 === 1) {
            $out .= '<code>' . code_esc($part) . '</code>';
        } else {
            $out .= htmlspecialchars($part, ENT_QUOTES, 'UTF-8');
        }
    }
    $out = preg_replace('/\*\*(.+?)\*\*/su', '<strong>$1</strong>', $out);
    return str_replace("\n", "<br>\n", $out);
}

/** نص عادي → HTML آمن: فقرات + عناوين فرعية + كود بين backtick. */
function content_to_html($text)
{
    $text  = str_replace(array("\r\n", "\r"), "\n", (string) $text);
    $paras = preg_split('/\n\s*\n/', trim($text));
    $html  = '';
    $headingStart = '/^(أولًا|ثانيًا|ثالثًا|رابعًا|خامسًا|سادسًا|سابعًا|ثامنًا|تاسعًا|عاشرًا|أولا|ثانيا|ثالثا|رابعا|خامسا|سادسا)\s*[:：]/u';

    foreach ($paras as $para) {
        $para = trim($para);
        if ($para === '' || preg_match('/^\*+$/', $para)) {
            continue;
        }

        // فقرة كلها عريضة = عنوان فرعي
        if (preg_match('/^\*\*(.+?)\*\*$/su', $para, $m)) {
            $html .= '<h3>' . content_inline($m[1]) . '</h3>' . "\n";
            continue;
        }

        // سطر قصير يبدأ بـ "أولًا:" ونحوه = عنوان فرعي
        $chars = preg_match_all('/./u', $para);
        if ($chars < 130 && preg_match($headingStart, $para)) {
            $html .= '<h3>' . content_inline($para) . '</h3>' . "\n";
            continue;
        }

        $html .= '<p>' . content_inline($para) . '</p>' . "\n";
    }

    return $html;
}

/** سطر وصفي قصير للقوايم من أول فقرة في الدرس. */
function derive_summary($text, $limit = 180)
{
    $first = trim(preg_split('/\n\s*\n/', trim((string) $text))[0]);
    $first = str_replace('`', '', $first);
    if (preg_match_all('/./u', $first) > $limit) {
        preg_match('/^.{0,' . (int) $limit . '}/u', $first, $cut);
        $first = preg_replace('/\s+\S*$/u', '', $cut[0]) . '…';
    }
    return $first;
}

/** تقدير مدة الدرس بالدقائق من عدد الكلمات (قراءة بطيئة + تطبيق). */
function estimate_minutes($words)
{
    $minutes = (int) round(max(0, (int) $words) / 110);
    return max(6, min(45, $minutes));
}

function count_words_ar($text)
{
    $text = trim(preg_replace('/\s+/u', ' ', (string) $text));
    return $text === '' ? 0 : count(preg_split('/\s+/u', $text));
}

/* ============ التحقق ============ */

$errors = array();

$courseIdSlug = isset($data['course_id']) ? trim((string) $data['course_id']) : '';
$title        = isset($data['title_ar']) ? trim((string) $data['title_ar']) : '';
$description  = isset($data['description_ar']) ? trim((string) $data['description_ar']) : '';

if ($courseIdSlug === '') {
    $errors[] = 'course_id مطلوب';
} elseif (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $courseIdSlug)) {
    $errors[] = 'course_id لازم يكون حروف إنجليزية صغيرة وأرقام وشرطات فقط، مثال: python-basics';
}
if ($title === '') {
    $errors[] = 'title_ar مطلوب';
}
if ($description === '') {
    $errors[] = 'description_ar مطلوب';
}
if (empty($data['modules']) || !is_array($data['modules'])) {
    $errors[] = 'modules مطلوبة (مصفوفة فيها وحدة واحدة على الأقل)';
}

$levelMap = array(
    'مبتدئ' => 'beginner', 'مبتدى' => 'beginner', 'beginner' => 'beginner',
    'متوسط' => 'intermediate', 'intermediate' => 'intermediate',
    'متقدم' => 'advanced', 'advanced' => 'advanced',
);
$levelRaw = isset($data['level']) ? trim((string) $data['level']) : 'مبتدئ';
$level    = isset($levelMap[$levelRaw]) ? $levelMap[$levelRaw] : null;
if ($level === null) {
    $errors[] = 'level لازم تكون مبتدئ أو متوسط أو متقدم';
}

$lessonTotal = 0;
$quizTotal   = 0;
$wordsTotal  = 0;
$minWords    = PHP_INT_MAX;
$objectivesTotal = 0;
$seenGlobal  = array();

foreach ((array) ($data['modules'] ?? array()) as $mi => $module) {
    if (empty($module['title_ar'])) {
        $errors[] = 'modules[' . $mi . '].title_ar مطلوب';
    }
    if (empty($module['lessons']) || !is_array($module['lessons'])) {
        $errors[] = 'modules[' . $mi . '].lessons مطلوبة';
        continue;
    }

    foreach ($module['lessons'] as $li => $lesson) {
        $where = 'modules[' . $mi . '].lessons[' . $li . ']';

        if (empty($lesson['title_ar'])) {
            $errors[] = $where . '.title_ar مطلوب';
        }
        if (empty($lesson['body_ar'])) {
            $errors[] = $where . '.body_ar مطلوب';
        }
        if (isset($lesson['global_order'])) {
            $g = (int) $lesson['global_order'];
            if ($g < 1) {
                $errors[] = $where . '.global_order لازم يكون 1 أو أكبر';
            } elseif (isset($seenGlobal[$g])) {
                $errors[] = $where . '.global_order مكرر (' . $g . ')';
            }
            $seenGlobal[$g] = true;
        }
        if (isset($lesson['objectives_ar']) && !is_array($lesson['objectives_ar'])) {
            $errors[] = $where . '.objectives_ar لازم تكون مصفوفة نصوص';
        }
        if (!empty($lesson['youtube_id']) && youtube_id_from_input($lesson['youtube_id']) === null) {
            $errors[] = $where . '.youtube_id مش معرّف يوتيوب صحيح';
        }

        $lessonTotal++;
        $words = count_words_ar(isset($lesson['body_ar']) ? $lesson['body_ar'] : '');
        $wordsTotal += $words;
        $minWords = min($minWords, $words);
        $objectivesTotal += isset($lesson['objectives_ar']) && is_array($lesson['objectives_ar']) ? count($lesson['objectives_ar']) : 0;
    }
}

foreach ((array) ($data['quiz'] ?? array()) as $qi => $question) {
    $where = 'quiz[' . $qi . ']';
    if (empty($question['question_ar'])) {
        $errors[] = $where . '.question_ar مطلوب';
    }
    if (empty($question['options_ar']) || !is_array($question['options_ar']) || count($question['options_ar']) !== 4) {
        $errors[] = $where . '.options_ar لازم تكون 4 اختيارات';
    }
    if (!isset($question['correct_index']) || (int) $question['correct_index'] < 0 || (int) $question['correct_index'] > 3) {
        $errors[] = $where . '.correct_index لازم يكون من 0 لـ 3';
    }
    $quizTotal++;
}

if ($lessonTotal === 0) {
    $errors[] = 'مفيش دروس في الملف';
}
if ($quizTotal === 0) {
    $errors[] = 'quiz مطلوبة (الامتحان النهائي للكورس)';
}

if ($errors) {
    fwrite(STDERR, "الملف فيه أخطاء:\n - " . implode("\n - ", array_slice($errors, 0, 30)) . "\n");
    exit(1);
}

/* ============ المجال ============ */

$fieldSlug = isset($data['field_slug']) ? trim((string) $data['field_slug']) : '';
// --field=<slug> بيغلب المجال اللي في الملف (لما المحتوى يقول web والكورس مكانه devops)
if ($fieldRef !== null && $fieldRef !== '') {
    $fieldSlug = $fieldRef;
}
$fieldId   = null;

// أسماء مجالات بتيجي من ملفات المحتوى ومش مطابقة لسلاجات الموقع
$fieldAliases = array(
    'programming-basics' => 'fundamentals',
    'programming'        => 'fundamentals',
    'ms-office'          => 'microsoft-office',
    'office'             => 'microsoft-office',
    'networking-basics'  => 'networking',
    'data-entry'         => 'data-entry',
    'web'                => 'frontend',
    'web-dev'            => 'frontend',
    'web-development'    => 'frontend',
    'html-css-js'        => 'frontend',
    'devops'             => 'devops',
    'linux'              => 'devops',
    'git'                => 'devops',
    'sql'                => 'databases',
    'sql-databases'      => 'databases',
    'database'           => 'databases',
    'mobile'             => 'mobile',
    'mobile-apps'        => 'mobile',
    'ai'                 => 'ai',
    'machine-learning'   => 'ai',
    'security'           => 'security',
    'cybersecurity'      => 'security',
);

if ($fieldSlug !== '') {
    $trySlugs = array($fieldSlug);
    if (isset($fieldAliases[$fieldSlug])) {
        $trySlugs[] = $fieldAliases[$fieldSlug];
    }
    foreach ($trySlugs as $try) {
        $stmt = db()->prepare('SELECT id FROM fields WHERE slug = ? LIMIT 1');
        $stmt->execute(array($try));
        $row = $stmt->fetch();
        if ($row) {
            $fieldId = (int) $row['id'];
            break;
        }
    }
    // محاولة أخيرة: أي مقطع في السلاج يطابق سلاج مجال موجود
    // (web-frontend ← frontend، sql-databases ← databases، mobile-apps ← mobile)
    if ($fieldId === null) {
        $tokens = preg_split('/[-_]/', strtolower($fieldSlug));
        foreach ($tokens as $token) {
            if ($token === '' || in_array($token, array('basics', 'intro', 'course', 'the', 'and', 'from'), true)) {
                continue;
            }
            $stmt = db()->prepare('SELECT id FROM fields WHERE slug = ? LIMIT 1');
            $stmt->execute(array($token));
            $row = $stmt->fetch();
            if ($row) {
                $fieldId = (int) $row['id'];
                fwrite(STDOUT, "المجال '{$fieldSlug}' اتحوّل للمجال الموجود '{$token}'.\n");
                break;
            }
        }
    }

    if ($fieldId === null) {
        fwrite(STDERR, "تنبيه: المجال '{$fieldSlug}' مش موجود في جدول fields، الكورس هيتضاف من غير مجال.\n");
    }
}

/* ============ معاينة ============ */

$avgWords = $lessonTotal ? (int) round($wordsTotal / $lessonTotal) : 0;

if ($dryRun) {
    fwrite(STDOUT, "معاينة فقط: «{$title}» ({$courseIdSlug})\n");
    fwrite(STDOUT, '  الوحدات: ' . count($data['modules']) . ' | الدروس: ' . $lessonTotal
        . ' | أسئلة الامتحان: ' . $quizTotal . "\n");
    fwrite(STDOUT, "  كلمات الشرح: {$wordsTotal} (متوسط {$avgWords} للدرس، أقل درس {$minWords})"
        . ' | أهداف الدرس: ' . $objectivesTotal . "\n");
    fwrite(STDOUT, '  المجال: ' . ($fieldId ? 'موجود' : 'مش موجود') . ' | المستوى: ' . $level . "\n");
    exit(0);
}

/* ============ الحفظ ============ */

$now = date('Y-m-d H:i:s');
db()->beginTransaction();

try {
    // الكورس: بحث بالـ course_id، وبعده بالاسم (كورسات قديمة اتزرعت من غير slug)
    $existing = false;
    $keepName = null;

    if ($intoRef !== null && $intoRef !== '') {
        // استبدال محتوى كورس محدد (بالرقم أو السلاج أو الاسم بالظبط)
        if (preg_match('/^\d+$/', $intoRef)) {
            $stmt = db()->prepare('SELECT id, name FROM courses WHERE id = ? LIMIT 1');
            $stmt->execute(array((int) $intoRef));
        } else {
            $stmt = db()->prepare('SELECT id, name FROM courses WHERE slug = ? OR name = ? LIMIT 1');
            $stmt->execute(array($intoRef, $intoRef));
        }
        $existing = $stmt->fetch();
        if (!$existing) {
            throw new RuntimeException("مفيش كورس بالمرجع ده: {$intoRef}");
        }
        // --rename: خُد اسم الكورس من الملف بدل الاسم القديم (لما العنوان القديم
        // مبقاش بيوصف المحتوى الجديد).
        $keepName = $rename ? null : $existing['name'];
    } else {
        $stmt = db()->prepare('SELECT id, name FROM courses WHERE slug = ? LIMIT 1');
        $stmt->execute(array($courseIdSlug));
        $existing = $stmt->fetch();

        if (!$existing) {
            $stmt = db()->prepare('SELECT id, name FROM courses WHERE name = ? LIMIT 1');
            $stmt->execute(array($title));
            $existing = $stmt->fetch();
        }
    }

    if ($existing) {
        $courseId = (int) $existing['id'];
        $oldLessons = db()->prepare('SELECT COUNT(*) FROM lessons WHERE course_id = ?');
        $oldLessons->execute(array($courseId));
        $oldCount = (int) $oldLessons->fetchColumn();

        $nameToKeep = $keepName !== null ? $keepName : $title;
        $update = db()->prepare('UPDATE courses SET slug = ?, name = ?, description = ?, level = ?, field_id = ?, is_published = 1 WHERE id = ?');
        $update->execute(array($courseIdSlug, $nameToKeep, $description, $level, $fieldId, $courseId));

        // الدروس بتمسح وبتتعاد، ونتايج الطلاب المرتبطة بيها بتتمسح معاها (cascade)
        db()->prepare('DELETE FROM lessons WHERE course_id = ?')->execute(array($courseId));
        db()->prepare('DELETE FROM modules WHERE course_id = ?')->execute(array($courseId));
        db()->prepare('DELETE FROM course_quiz_questions WHERE course_id = ?')->execute(array($courseId));
        fwrite(STDOUT, "تحديث الكورس الموجود رقم {$courseId} («{$nameToKeep}»)"
            . ($oldCount ? " — {$oldCount} درس قديم اتشال" : '') . "\n");
    } else {
        $insert = db()->prepare('INSERT INTO courses (field_id, slug, name, description, level, is_published, created_at) VALUES (?, ?, ?, ?, ?, 1, ?)');
        $insert->execute(array($fieldId, $courseIdSlug, $title, $description, $level, $now));
        $courseId = (int) db()->lastInsertId();
        fwrite(STDOUT, "إنشاء كورس جديد رقم {$courseId}\n");
    }

    $moduleStmt = db()->prepare('INSERT INTO modules (course_id, title, summary, position) VALUES (?, ?, ?, ?)');
    $lessonStmt = db()->prepare('INSERT INTO lessons
        (course_id, module_id, title, summary, body, objectives, example_code, exercise_text, youtube_id, duration_minutes, position, is_published, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)');
    $cQuizStmt  = db()->prepare('INSERT INTO course_quiz_questions
        (course_id, question, option_1, option_2, option_3, option_4, correct_option, explanation, position)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');

    $lessonsDone = 0;
    $globalFallback = 0;

    foreach ($data['modules'] as $moduleIndex => $module) {
        $moduleOrder = isset($module['order']) ? (int) $module['order'] : $moduleIndex + 1;
        $lessonCount = count($module['lessons']);

        $moduleStmt->execute(array(
            $courseId,
            $module['title_ar'],
            isset($module['summary_ar']) ? $module['summary_ar'] : $lessonCount . ' دروس في الوحدة',
            $moduleOrder,
        ));
        $moduleId = (int) db()->lastInsertId();

        foreach ($module['lessons'] as $lessonIndex => $lesson) {
            $globalFallback++;
            $globalOrder = isset($lesson['global_order']) ? (int) $lesson['global_order'] : $globalFallback;
            $objectives  = isset($lesson['objectives_ar']) && is_array($lesson['objectives_ar'])
                ? array_values(array_filter(array_map('trim', $lesson['objectives_ar']), 'strlen'))
                : array();

            $body = content_to_html($lesson['body_ar']);

            $lessonStmt->execute(array(
                $courseId,
                $moduleId,
                $lesson['title_ar'],
                derive_summary($lesson['body_ar']),
                $body,
                $objectives ? json_encode($objectives, JSON_UNESCAPED_UNICODE) : null,
                isset($lesson['example_ar']) ? trim((string) $lesson['example_ar']) : null,
                isset($lesson['exercise_ar']) ? trim((string) $lesson['exercise_ar']) : null,
                !empty($lesson['youtube_id']) ? youtube_id_from_input($lesson['youtube_id']) : null,
                estimate_minutes(isset($lesson['word_count']) ? $lesson['word_count'] : count_words_ar($lesson['body_ar'])),
                $globalOrder,
                $now,
                $now,
            ));
            $lessonsDone++;
        }
    }

    $quizDone = 0;
    foreach ((array) $data['quiz'] as $qi => $question) {
        $options = array_values($question['options_ar']);
        $cQuizStmt->execute(array(
            $courseId,
            $question['question_ar'],
            $options[0], $options[1], $options[2], $options[3],
            ((int) $question['correct_index']) + 1,
            isset($question['explanation_ar']) ? trim((string) $question['explanation_ar']) : null,
            isset($question['order']) ? (int) $question['order'] : $qi + 1,
        ));
        $quizDone++;
    }

    db()->commit();
} catch (Exception $e) {
    db()->rollBack();
    fwrite(STDERR, "فشل الاستيراد، ومفيش حاجة اتكتبت: " . $e->getMessage() . "\n");
    exit(1);
}

// تحديث فهرس المساعد الذكي تلقائيًا بعد الاستيراد (فشل الفهرس ما يوقفش الاستيراد)
require_once __DIR__ . '/../includes/ai.php';
require_once __DIR__ . '/../includes/ai-index.php';
try {
    $indexCounts = ai_index_rebuild();
    $indexTotal  = array_sum($indexCounts);
    fwrite(STDOUT, "فهرس المساعد الذكي اتحدّث: {$indexTotal} مستند.\n");
} catch (Throwable $e) {
    fwrite(STDERR, "تنبيه: الكورس اتستورد بس فهرس المساعد ما اتحدّثش (" . $e->getMessage() . "). شغّلي install/rebuild-ai-index.php.\n");
}

fwrite(STDOUT, "تم: {$lessonsDone} درس في " . count($data['modules']) . " وحدة، و{$quizDone} سؤال امتحان.\n");
fwrite(STDOUT, "كلمات الشرح: {$wordsTotal} (متوسط {$avgWords} للدرس).\n");
fwrite(STDOUT, "صفحة الكورس: course.php?id={$courseId}\n");
