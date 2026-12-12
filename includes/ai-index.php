<?php
/**
 * فهرس المساعد الذكي
 * ------------------------------------------------------------
 * بيجمع كل محتوى الموقع في جدول واحد (ai_documents) قابل للبحث:
 * المجالات، الكورسات، الوحدات، الدروس (نص + أهداف + مثال + تمرين)،
 * أسئلة الامتحانات بإجاباتها وتفسيرها، مرجع اللغات، المسارات الوظيفية،
 * وأسئلة الموقع الشائعة (site_faq).
 *
 * إعادة بناء الفهرس: php install/rebuild-ai-index.php
 * أو من لوحة الإدارة ← أسئلة المساعد الذكي ← «إعادة بناء الفهرس».
 * الاستيراد (import-course.php) بينادي إعادة البناء تلقائيًا.
 */

require_once __DIR__ . '/ai.php';

/** إعادة بناء الفهرس بالكامل. بترجع إحصائية لكل نوع. */
function ai_index_rebuild()
{
    $now    = date('Y-m-d H:i:s');
    $counts = array();

    db()->beginTransaction();
    try {
        db()->exec('DELETE FROM ai_documents');
        // المحتوى اتغير، فإجابات الكاش القديمة (ومصادرها) بقت غلط
        try {
            db()->exec('DELETE FROM ai_cache');
        } catch (Exception $cacheEx) {
            // لو الجدول مش موجود، مفيش حاجة نمسحها
        }
        $insert = db()->prepare('INSERT INTO ai_documents (kind, source_id, course_id, title, url, content, content_norm, updated_at)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)');

        $add = function ($kind, $sourceId, $courseId, $title, $url, $content) use ($insert, $now, &$counts) {
            $content = trim(preg_replace('/\s+/u', ' ', (string) $content));
            if ($content === '') {
                return;
            }
            $insert->execute(array($kind, $sourceId, $courseId, $title, $url, $content,
                ai_normalize_arabic($content), $now));
            $counts[$kind] = (isset($counts[$kind]) ? $counts[$kind] : 0) + 1;
        };

        // ---------- المجالات ----------
        $fields = db()->query('SELECT * FROM fields WHERE is_published = 1 ORDER BY position ASC')->fetchAll();
        foreach ($fields as $field) {
            $courses = db()->prepare('SELECT name, description FROM courses WHERE field_id = ? AND is_published = 1');
            $courses->execute(array((int) $field['id']));
            $courseNames = array();
            foreach ($courses->fetchAll() as $course) {
                $courseNames[] = $course['name'] . ': ' . $course['description'];
            }
            $add('field', (int) $field['id'], null, 'مجال ' . $field['name'],
                'field.php?slug=' . $field['slug'],
                $field['name'] . '. ' . $field['tagline'] . '. ' . $field['description']
                . ($courseNames ? ' الكورسات في المجال: ' . implode(' | ', $courseNames) : ''));
        }

        // ---------- الكورسات والوحدات ----------
        $courses = db()->query('SELECT * FROM courses WHERE is_published = 1 ORDER BY id ASC')->fetchAll();
        foreach ($courses as $course) {
            $modules = db()->prepare('SELECT * FROM modules WHERE course_id = ? ORDER BY position ASC');
            $modules->execute(array((int) $course['id']));
            $moduleRows = $modules->fetchAll();

            $parts = array();
            foreach ($moduleRows as $module) {
                $parts[] = $module['title'] . ' (' . $module['summary'] . ')';
            }
            $add('course', (int) $course['id'], (int) $course['id'], 'كورس ' . $course['name'],
                'course.php?id=' . (int) $course['id'],
                'كورس ' . $course['name'] . '، مستوى ' . $course['level'] . '. ' . $course['description']
                . ($parts ? ' الوحدات: ' . implode(' | ', $parts) : ''));

            foreach ($moduleRows as $module) {
                $lessons = db()->prepare('SELECT title FROM lessons WHERE module_id = ? AND is_published = 1 ORDER BY position ASC');
                $lessons->execute(array((int) $module['id']));
                $titles = array();
                foreach ($lessons->fetchAll() as $lesson) {
                    $titles[] = $lesson['title'];
                }
                $add('module', (int) $module['id'], (int) $course['id'],
                    'وحدة ' . $module['title'] . ' — ' . $course['name'],
                    'course.php?id=' . (int) $course['id'],
                    'وحدة «' . $module['title'] . '» في كورس «' . $course['name'] . '». ' . $module['summary']
                    . ($titles ? ' الدروس: ' . implode(' | ', $titles) : ''));
            }
        }

        // ---------- الدروس ----------
        $lessons = db()->query('SELECT l.*, c.name AS course_name FROM lessons l JOIN courses c ON c.id = l.course_id
                                WHERE l.is_published = 1 AND c.is_published = 1 ORDER BY l.course_id, l.position')->fetchAll();
        foreach ($lessons as $lesson) {
            $objectives = array();
            if (!empty($lesson['objectives'])) {
                $decoded = json_decode($lesson['objectives'], true);
                if (is_array($decoded)) {
                    $objectives = $decoded;
                }
            }
            $content = $lesson['title'] . '. ' . $lesson['summary'] . '. '
                . ($objectives ? 'أهداف الدرس: ' . implode(' | ', $objectives) . '. ' : '')
                . ai_plain_text($lesson['body']) . ' '
                . (!empty($lesson['example_code']) ? ' مثال عملي: ' . ai_plain_text($lesson['example_code']) . ' ' : '')
                . (!empty($lesson['exercise_text']) ? ' تمرين الدرس: ' . ai_plain_text($lesson['exercise_text']) : '');

            $add('lesson', (int) $lesson['id'], (int) $lesson['course_id'],
                'درس ' . $lesson['title'] . ' — ' . $lesson['course_name'],
                'lesson.php?id=' . (int) $lesson['id'], $content);
        }

        // ---------- أسئلة الامتحانات بإجاباتها ----------
        $quiz = db()->query('SELECT q.*, c.name AS course_name FROM course_quiz_questions q
                             JOIN courses c ON c.id = q.course_id ORDER BY q.course_id, q.position')->fetchAll();
        foreach ($quiz as $question) {
            $options = array();
            for ($i = 1; $i <= 4; $i++) {
                $options[] = ($i === (int) $question['correct_option'] ? '✔ ' : '') . $question['option_' . $i];
            }
            $add('quiz', (int) $question['id'], (int) $question['course_id'],
                'سؤال امتحان — ' . $question['course_name'],
                'course-quiz.php?course_id=' . (int) $question['course_id'],
                'سؤال من امتحان كورس «' . $question['course_name'] . '»: ' . $question['question']
                . ' الاختيارات: ' . implode(' | ', $options)
                . ' الإجابة الصحيحة: ' . $question['option_' . (int) $question['correct_option']]
                . (!empty($question['explanation']) ? ' التفسير: ' . $question['explanation'] : ''));
        }

        // ---------- مرجع اللغات ----------
        foreach (db()->query('SELECT * FROM languages ORDER BY position ASC')->fetchAll() as $language) {
            $add('language', (int) $language['id'], null, 'لغة ' . $language['name'], 'languages.php',
                'لغة البرمجة ' . $language['name'] . '، مستوى الصعوبة ' . $language['difficulty'] . '. '
                . $language['use_case'] . '. ' . $language['description']);
        }

        // ---------- المسارات الوظيفية ----------
        foreach (db()->query('SELECT * FROM career_paths ORDER BY position ASC')->fetchAll() as $career) {
            $add('career', (int) $career['id'], null, 'مسار ' . $career['title'], 'careers.php',
                'المسار الوظيفي «' . $career['title'] . '»: ' . $career['description']
                . ' خطوات المسار: ' . $career['steps']);
        }

        // ---------- أسئلة الموقع الشائعة ----------
        foreach (db()->query('SELECT * FROM site_faq WHERE is_published = 1 ORDER BY position ASC')->fetchAll() as $faq) {
            $add('faq', (int) $faq['id'], null, 'سؤال عن الموقع: ' . $faq['question'], 'about.php',
                $faq['question'] . ' ' . $faq['answer']);
        }

        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        error_log('ai_index_rebuild failed: ' . $e->getMessage());
        return array();
    }

    return $counts;
}

/** بحث في الفهرس. بترجع مستندات فيها أفضل الجمل. */
/** عنوان المستند من غير لاحقة « — اسم الكورس» عشان مطابقة العنوان تبقى دقيقة. */
function ai_doc_own_title($title)
{
    $parts = preg_split('/\s+—\s+/u', (string) $title);
    return isset($parts[0]) ? $parts[0] : (string) $title;
}

function ai_documents_search($question, $limit = 4, $topicFields = array())
{
    $terms = array_map('ai_normalize_arabic', ai_search_terms($question));
    if (!$terms) {
        return array();
    }
    $query = implode(' ', array_slice($terms, 0, 10));
    $rows  = array();

    try {
        $stmt = db()->prepare('SELECT id, kind, title, url, content, course_id, MATCH (content_norm) AGAINST (?) AS score
                               FROM ai_documents WHERE MATCH (content_norm) AGAINST (?)
                               ORDER BY score DESC LIMIT ' . (int) ($limit * 12));
        $stmt->execute(array($query, $query));
        $rows = $stmt->fetchAll();
    } catch (Exception $e) {
        $rows = array();
    }

    /* الدروس القصيرة (زي كورسات البذرة) بتاخد سكور FullText ضعيف وبتقع برة
       أول كذا نتيجة، فبنضم أي مستند عنوانه فيه كلمة من السؤال. */
    try {
        $byId = array();
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }
        // استعلام لكل كلمة على حدة: استعلام واحد بـ OR وLIMIT كان بيقطع
        // مستندات مهمة (زي صفحات الأسئلة) لما كلمة عامة تملأ أول النتايج.
        $titleStmt = db()->prepare('SELECT id, kind, title, url, content, course_id FROM ai_documents
                                    WHERE title LIKE ? LIMIT 10');
        // العنوان مخزّن بالشكل الأصلي (شهادة) مش المطبَّع (شهاده)، فبنبحث بالصيغتين
        $likeTerms = array_values(array_unique(array_merge(
            array_slice(ai_search_terms($question), 0, 10),
            array_slice($terms, 0, 10)
        )));
        foreach ($likeTerms as $term) {
            $titleStmt->execute(array('%' . $term . '%'));
            foreach ($titleStmt->fetchAll() as $row) {
                if (!isset($byId[(int) $row['id']])) {
                    $byId[(int) $row['id']] = $row;
                }
            }
        }
        $rows = array_values($byId);
    } catch (Exception $e) {
        // لو فشل الاستعلام الإضافي، بنكمل بالنتايج الأصلية
    }

    if (!$rows) {
        $conditions = array();
        $params     = array();
        foreach (array_slice($terms, 0, 8) as $term) {
            $conditions[] = '(title LIKE ? OR content_norm LIKE ?)';
            $params[]     = '%' . $term . '%';
            $params[]     = '%' . $term . '%';
        }
        $sql = 'SELECT id, kind, title, url, content, course_id FROM ai_documents
                WHERE (' . implode(' OR ', $conditions) . ') LIMIT ' . (int) ($limit * 6);
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
    }

    $keywords = ai_keywords($question);
    $docs     = array();

    /* مجال كل كورس: لو السؤال بيخص مجال معين (networking مثلاً)،
       دروس الكورسات اللي في المجال ده بتتفضّل. */
    $fieldByCourse = array();
    if ($topicFields) {
        try {
            $rowsField = db()->query('SELECT c.id, f.slug FROM courses c JOIN fields f ON f.id = c.field_id')->fetchAll();
            foreach ($rowsField as $rowField) {
                $fieldByCourse[(int) $rowField['id']] = (string) $rowField['slug'];
            }
        } catch (Exception $e) {
            $fieldByCourse = array();
        }
    }

    /* عدد المستندات اللي كلمة السؤال موجودة في عنوانها. الكلمة اللي في عنوان
       واحد بس (Flexbox) أهم من كلمة موجودة في عناوين كتير (CSS). */
    $titleDf = array();
    foreach ($keywords as $keyword) {
        $titleDf[$keyword] = 0;
        foreach ($rows as $row) {
            $ownTitle = ai_normalize_arabic(ai_doc_own_title($row['title']));
            foreach (ai_keyword_variants($keyword) as $variant) {
                if (ai_term_in($ownTitle, ai_normalize_arabic($variant))) {
                    $titleDf[$keyword]++;
                    break;
                }
            }
        }
    }

    // ترجيح حسب النوع: صفحات الموقع والكورسات أهم من درس عابر
    $boost = array('faq' => 2.5, 'career' => 1.2, 'course' => 0.4, 'field' => 0.4,
                   'module' => 0.4, 'language' => 0.4, 'lesson' => 0.4, 'quiz' => 0.4);

    // سؤال عن الموقع نفسه (شهادة، تسجيل، امتحان): صفحات الأسئلة أولى بالرد
    if (in_array('site', $topicFields, true)) {
        $boost['faq'] += 2.5;
    }

    foreach ($rows as $row) {
        $hay       = ai_normalize_arabic($row['title'] . ' ' . $row['content']);
        $titleHay  = ai_normalize_arabic(ai_doc_own_title($row['title']));
        $kwHits    = 0;
        $titleHits = 0;
        $titleScore = 0.0;
        $strongHits = 0;
        foreach ($keywords as $keyword) {
            $inTitle = false;
            $inHay   = false;
            foreach (ai_keyword_variants($keyword) as $variant) {
                $variant = ai_normalize_arabic($variant);
                if (!$inTitle && ai_term_in($titleHay, $variant)) {
                    $inTitle = true;
                }
                if (!$inHay && ai_term_in($hay, $variant)) {
                    $inHay = true;
                }
            }
            if ($inHay) {
                $kwHits++;
                // مصطلح مميز: لاتيني أو كلمة طويلة، مش كلمة عامة زي «شبكة»
                $chars = preg_match_all('/./u', $keyword);
                if (preg_match('/^[A-Za-z0-9]/', $keyword) || $chars >= 6) {
                    $strongHits++;
                }
            }
            if ($inTitle) {
                $titleHits++;
                $df = isset($titleDf[$keyword]) ? (int) $titleDf[$keyword] : 0;
                $titleScore += 3.0 / max(1, $df);
            }
        }
        if ($kwHits === 0) {
            continue;
        }

        /* سؤال تعريف («ايه هو كذا») يتفضّل له درس عنوانه تعريفي
           (ما هو / مقدمة / التعرف على / أساسيات) بدل مشروع أو تمرين. */
        $fieldBoost = 0;
        if ($fieldByCourse && !empty($row['course_id'])) {
            $docField = isset($fieldByCourse[(int) $row['course_id']]) ? $fieldByCourse[(int) $row['course_id']] : '';
            if ($docField !== '' && in_array($docField, $topicFields, true)) {
                $fieldBoost = 1.5;
            }
        }

        $defBoost = 0;
        if ($titleHits > 0
            && preg_match('/(ما هو|ما هي|ايه هو|ايه هي|إيه هو|إيه هي|what is)/u', (string) $question)
            && preg_match('/(ما هو|ما هي|مقدمة|التعرف|تعريف|أساسيات|اساسيات)/u', ai_doc_own_title($row['title']))) {
            $defBoost = 1.0;
        }

        $sentences = ai_best_sentences($row['content'], $terms);
        $docs[] = array(
            'id'        => (int) $row['id'],
            'kind'      => $row['kind'],
            'title'     => $row['title'],
            'url'       => $row['url'],
            'content'   => $row['content'],
            'sentences'  => $sentences,
            'kw_hits'    => $kwHits,
            'title_hits' => $titleHits,
            'strong_hits' => $strongHits,
            'weight'     => $kwHits + $titleScore + $defBoost + $fieldBoost + (isset($boost[$row['kind']]) ? $boost[$row['kind']] : 0),
        );
    }

    usort($docs, function ($a, $b) {
        if ($a['weight'] !== $b['weight']) {
            return ($b['weight'] > $a['weight']) ? 1 : -1;
        }
        // عند التعادل: كثافة الكلمات في المستند أهم من العدد الخام،
        // عشان درس طويل ميسحبش الترتيب لمجرد إنه طويل.
        $da = $a['sentences']['matches'] / max(1.0, strlen($a['content']) / 1000);
        $db = $b['sentences']['matches'] / max(1.0, strlen($b['content']) / 1000);
        if (abs($da - $db) > 0.01) {
            return ($db > $da) ? 1 : -1;
        }
        return $b['sentences']['matches'] - $a['sentences']['matches'];
    });

    return array_slice($docs, 0, $limit);
}

/** هل نتيجة البحث كفاية للإجابة من غير موديل؟ */
function ai_documents_are_good($docs)
{
    if (!$docs) {
        return false;
    }
    $top = $docs[0];
    if ($top['sentences']['matches'] === 0) {
        return false;
    }
    if ($top['kw_hits'] >= 2) {
        return true;
    }
    /* كلمة واحدة في السؤال وهي نفسها في عنوان الدرس = تطابق مقصود
       (مثال: «إيه هو الـ DNS؟» ← درس «خدمات الشبكة: DNS وDHCP»). */
    if ($top['kw_hits'] >= 1 && isset($top['title_hits']) && $top['title_hits'] >= 1
        && $top['sentences']['matches'] >= 2) {
        return true;
    }
    /* مصطلح مميز (لاتيني أو كلمة طويلة) موجود في المستند: كفاية،
       زي «Handshake» أو «VLAN». */
    if (isset($top['strong_hits']) && $top['strong_hits'] >= 1 && $top['sentences']['matches'] >= 1) {
        return true;
    }
    /* صفحات الأسئلة والمسارات عنوانها هو السؤال نفسه، فكلمة واحدة متطابقة
       في العنوان بتكفي (مثال: «شروط الشهادة» ← «كيف أحصل على شهادة؟»). */
    if (isset($top['title_hits']) && $top['title_hits'] >= 1
        && in_array($top['kind'], array('faq', 'career'), true)) {
        return true;
    }
    return false;
}

/**
 * الدروس وصفحات الأسئلة بتجاوب أحسن من مستندات «الكورس/الوحدة/المجال»
 * اللي محتواها بيانات تعريفية بس. فبنقدّمها في ترتيب الإجابة لو موجودة.
 */
function ai_documents_prefer_content($docs)
{
    if (!$docs) {
        return $docs;
    }
    $containers = array('course', 'module', 'field', 'quiz');
    $first      = array();
    $rest       = array();
    foreach ($docs as $doc) {
        if (in_array($doc['kind'], $containers, true)) {
            $rest[] = $doc;
        } else {
            $first[] = $doc;
        }
    }
    return array_merge($first, $rest);
}

/**
 * تطابق قوي: السؤال مالوش كلمة من ليكسيكون المجالات، بس الفهرس لقط
 * مستند بكلمات مفتاحية كتير. ده بيمنع إن محتوى جديد (كورس جديد) يتحسب
 * «برة الموضوع» لمجرد إن مفرداته لسه مش في الليكسيكون.
 */
function ai_documents_strong($docs)
{
    if (!$docs) {
        return false;
    }
    $top = $docs[0];
    return $top['kw_hits'] >= 3 && $top['sentences']['matches'] > 0;
}

/** صياغة الإجابة من أفضل مستند (مع مصدره). */
function ai_documents_answer($docs)
{
    $top  = $docs[0];
    $text = $top['sentences']['text'];
    if ($text === '') {
        $text = ai_excerpt($top['content'], array(), 500);
    }

    $answer = 'من ' . $top['title'] . ":\n" . $text;

    if (isset($docs[1]) && $docs[1]['sentences']['matches'] > 0 && strlen($text) < 520) {
        $second = $docs[1]['sentences']['text'];
        if ($second !== '') {
            $answer .= "\n\nومن " . $docs[1]['title'] . ":\n" . $second;
        }
    }

    return $answer;
}

/** مصادر للعرض مع لينك لكل مستند. */
function ai_documents_sources($docs)
{
    $sources = array();
    $seen    = array();
    foreach ($docs as $doc) {
        $key = $doc['title'] . '|' . $doc['url'];
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $sources[]  = array('title' => $doc['title'], 'course' => '', 'url' => $doc['url']);
    }
    return array_slice($sources, 0, 4);
}
