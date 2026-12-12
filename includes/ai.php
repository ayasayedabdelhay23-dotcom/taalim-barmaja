<?php
/**
 * المساعد الذكي: قراءة الإعدادات، البحث في محتوى الكورسات، ونداء Gemini
 * -----------------------------------------------------------------------
 * كل حاجة هنا على السيرفر. المفتاح عمره ما بيرجع للمتصفح.
 */

/** إعدادات المساعد من includes/ai-config.php (ملف مش محفوظ في git). */
function ai_config()
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $path = __DIR__ . '/ai-config.php';
    $config = is_file($path) ? (array) require $path : array();
    return $config;
}

/** هل فيه مفتاح حقيقي؟ */
function ai_is_configured()
{
    $config = ai_config();
    $key    = isset($config['api_key']) ? trim((string) $config['api_key']) : '';
    return $key !== '' && strpos($key, 'PUT-YOUR') === false;
}

/** اسم الموديل */
function ai_model()
{
    $config = ai_config();
    return isset($config['model']) && $config['model'] ? (string) $config['model'] : 'gemini-2.0-flash';
}

/** كلمات وقف عربية/إنجليزية بسيطة بتتشال من السؤال قبل البحث. */
function ai_stopwords()
{
    return array(
        'ايه', 'إيه', 'اية', 'إية', 'هو', 'هي', 'هل', 'ازاي', 'إزاي', 'ليه', 'لماذا',
        'ايه', 'من', 'في', 'على', 'عن', 'الى', 'إلى', 'مع', 'ولا', 'او', 'أو', 'و',
        'the', 'a', 'an', 'is', 'are', 'what', 'how', 'why', 'to', 'of', 'in', 'and', 'or', 'do', 'does',
        'ممكن', 'عايز', 'عاوز', 'اريد', 'أريد', 'اشرح', 'اشرحلي', 'قولي', 'قولى', 'ازاى',
        'طريقة', 'عمل', 'يعني', 'يعنى', 'بتاع', 'بتاعة', 'ده', 'دي', 'هذا', 'هذه', 'كيف',
        'سؤال', 'أسئلة', 'اسئلة', 'تجربة', 'معلومة', 'معلومات', 'حاجة', 'حاجه', 'موضوع', 'مواضيع',
        'فيه', 'فيه', 'عندي', 'عندى', 'ليا', 'لي', 'انا', 'أنا', 'هنا', 'هناك',
        'بين', 'الـ', 'ال', 'امتى', 'إمتى', 'فين', 'كام', 'مين', 'ازاى', 'إزاى',
        'الفرق', 'فرق', 'بينهم', 'بينها', 'بيحصل', 'بتحصل', 'بحصل', 'بتاعة',
    );
}

/**
 * استخراج كلمات البحث من السؤال (بدون كلمات الوقف، ومن غير تكرار).
 */
function ai_keywords($question, $max = 8)
{
    $question = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', (string) $question);
    $words    = preg_split('/\s+/u', trim($question));
    $stop     = ai_stopwords();
    $out      = array();

    foreach ($words as $word) {
        $word = trim($word);
        if ($word === '' || preg_match_all('/./u', $word) < 2) {
            continue;
        }
        if (in_array($word, $stop, true)) {
            continue;
        }
        if (!in_array($word, $out, true)) {
            $out[] = $word;
        }
        if (count($out) >= $max) {
            break;
        }
    }

    return $out;
}

/** صيغ بديلة للكلمة عشان البحث يلقط «والسويتش» و«السويتش» و«سويتش». */
function ai_keyword_variants($word)
{
    $variants = array($word);
    $stripped = preg_replace('/^(و|ف|ب|ل)(?=ال)/u', '', $word);
    if ($stripped !== $word) {
        $variants[] = $stripped;
    }
    foreach (array($word, $stripped) as $base) {
        $noAl = preg_replace('/^ال/u', '', $base);
        if ($noAl !== $base && preg_match_all('/./u', $noAl) >= 3) {
            $variants[] = $noAl;
        }
    }

    // جمع الكلمة (المفرد في السؤال والجمع في عنوان الدرس والعكس)
    $plurals = array(
        'داله' => 'دوال', 'دالة' => 'دوال', 'قاعده' => 'قواعد', 'قاعدة' => 'قواعد',
        'شريحه' => 'شرائح', 'شريحة' => 'شرائح', 'مهمه' => 'مهام', 'مهمة' => 'مهام',
        'درس' => 'دروس', 'وحده' => 'وحدات', 'وحدة' => 'وحدات', 'مجلد' => 'مجلدات',
        'رساله' => 'رسائل', 'رسالة' => 'رسائل', 'خليه' => 'خلايا', 'خلية' => 'خلايا',
        'معادله' => 'معادلات', 'معادلة' => 'معادلات', 'بروتوكول' => 'بروتوكولات',
        'طبقه' => 'طبقات', 'طبقة' => 'طبقات', 'جدول' => 'جداول', 'استعلام' => 'استعلامات',
        'نموذج' => 'نماذج', 'تقرير' => 'تقارير', 'صيغه' => 'صيغ', 'صيغة' => 'صيغ',
        'حقل' => 'حقول', 'سجل' => 'سجلات', 'مسوده' => 'مسودات', 'مسودة' => 'مسودات',
        'موعد' => 'مواعيد', 'اجتماع' => 'اجتماعات', 'منفذ' => 'منافذ', 'بورت' => 'منافذ',
        'مرفق' => 'مرفقات', 'ملاحظه' => 'ملاحظات', 'ملاحظة' => 'ملاحظات',
        'مشروع' => 'مشاريع', 'تمارين' => 'تمرين', 'تمرين' => 'تمارين',
    );

    // كلمات عامية أو إنجليزية ليها نفس المعنى في المحتوى
    $synonyms = array(
        'باسورد' => array('كلمة مرور', 'كلمات المرور', 'password'),
        'password' => array('كلمة مرور', 'كلمات المرور'),
        'passwords' => array('كلمة مرور', 'كلمات المرور'),
        'هكر' => array('اختراق', 'هاكر', 'hacker'),
        'هاكر' => array('اختراق', 'hacker'),
        'فايروول' => array('جدار الحماية', 'firewall'),
        'فيروس' => array('فيروسات', 'برمجيات خبيثة', 'malware'),
        'مالوير' => array('برمجيات خبيثة', 'malware'),
        'انتي فيرس' => array('مكافحة الفيروسات', 'antivirus'),
        'الة' => array('الآلة', 'آلة'),
        'موديل' => array('نموذج', 'نماذج'),
        'ميكروكنترولر' => array('المتحكم الدقيق', 'متحكم دقيق', 'متحكم'),
        'متحكم' => array('المتحكم الدقيق', 'ميكروكنترولر'),
        'موديلات' => array('نماذج', 'نموذج'),
        'state' => array('الحالة', 'إدارة الحالة'),
        'widget' => array('عنصر واجهة', 'عناصر الواجهة'),
        'api' => array('واجهة برمجية', 'واجهات برمجية', 'واجهات api'),
        'crud' => array('إضافة وتعديل وحذف', 'إدارة البيانات'),
        'ai' => array('الذكاء الاصطناعي', 'ذكاء اصطناعي'),
        'ml' => array('تعلم الآلة', 'تعلم الة', 'machine learning'),
        'machine' => array('تعلم الآلة'),
        'overfitting' => array('التحيز', 'الإفراط في التدريب', 'حفظ البيانات'),
        'underfitting' => array('ضعف النموذج', 'عدم كفاية التدريب'),
    );

    // أسماء البرامج مكتوبة عربي في السؤال وإنجليزي في عناوين الدروس
    $pairs = array(
        'اوتلوك' => 'outlook', 'اكسل' => 'excel', 'اكسيل' => 'excel', 'وورد' => 'word',
        'بوربوينت' => 'powerpoint', 'اكسس' => 'access', 'بايثون' => 'python',
        'ويندوز' => 'windows', 'اردوينو' => 'arduino', 'فلاتر' => 'flutter', 'دارت' => 'dart',
        'اندرويد' => 'android', 'جافا' => 'java', 'جيت' => 'git', 'جيت هاب' => 'github',
        'لينكس' => 'linux', 'ماي إس كيو إل' => 'mysql', 'ماي اس كيو ال' => 'mysql',
        'رياكت' => 'react', 'بوتستراب' => 'bootstrap', 'تيرمينال' => 'terminal',
    );
    foreach (array($word, $stripped) as $base) {
        $bare = ai_normalize_arabic(preg_replace('/^ال/u', '', $base));
        if (!isset($pairs[$bare]) && !isset($plurals[$bare]) && !isset($synonyms[$bare])) {
            // الكلمات اللاتينية ممكن تيجي بحرف كبير (State)
            $bare = strtolower($bare);
        }
        if (isset($pairs[$bare])) {
            $variants[] = $pairs[$bare];
        }
        if (isset($plurals[$bare])) {
            $variants[] = $plurals[$bare];
        }
        if (isset($synonyms[$bare])) {
            foreach ($synonyms[$bare] as $synonym) {
                $variants[] = $synonym;
            }
        }
        // والعكس: لو الكلمة في السؤال جمع، جرّبي المفرد كمان
        foreach ($plurals as $single => $plural) {
            if ($bare === ai_normalize_arabic($plural)) {
                $variants[] = $single;
                break;
            }
        }
    }
    return array_values(array_unique(array_filter($variants, 'strlen')));
}

/**
 * هل الكلمة موجودة في النص؟ الكلمات اللاتينية بتتقارن بحدود كلمة عشان
 * «State» ما تتلقطش جوّه «Statements»، والعربي بيتقارن كسلسلة عادية.
 */
function ai_term_in($haystack, $needle)
{
    $haystack = (string) $haystack;
    $needle   = (string) $needle;
    if ($needle === '') {
        return false;
    }
    if (preg_match('/^[A-Za-z0-9]/', $needle)) {
        $pattern = '/(?<![A-Za-z0-9])' . preg_quote($needle, '/') . '(?![A-Za-z0-9])/i';
        return preg_match($pattern, $haystack) === 1;
    }
    return mb_stripos_safe($haystack, $needle) !== false;
}

/** كل صيغ البحث للسؤال (كل كلمة وصيغها). */
function ai_search_terms($question, $max = 8)
{
    $terms = array();
    foreach (ai_keywords($question, $max) as $word) {
        foreach (ai_keyword_variants($word) as $variant) {
            if (!in_array($variant, $terms, true)) {
                $terms[] = $variant;
            }
        }
    }
    return $terms;
}

/** تنظيف نص الدرس للعرض كمرجع (من غير HTML). */
function ai_plain_text($html)
{
    $text = preg_replace('/<(script|style)[^>]*>.*?<\/\1>/is', ' ', (string) $html);
    $text = preg_replace('/<\/(p|h1|h2|h3|li|blockquote|pre)>/i', " \n", $text);
    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $text = preg_replace('/[ \t]+/u', ' ', $text);
    $text = preg_replace('/\n{2,}/', "\n", $text);
    return trim($text);
}

/** مقتطف حوالين أول كلمة من كلمات البحث. */
function ai_excerpt($text, $keywords, $length = 700)
{
    $text  = (string) $text;
    $chars = preg_match_all('/./u', $text);
    if ($chars <= $length) {
        return $text;
    }

    $pos = false;
    foreach ($keywords as $word) {
        $at = mb_stripos_safe($text, $word);
        if ($at !== false) {
            $pos = $at;
            break;
        }
    }
    if ($pos === false) {
        $pos = 0;
    }

    $start = max(0, $pos - (int) ($length / 4));
    $slice = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
    $part  = implode('', array_slice($slice, $start, $length));
    $part = trim(preg_replace('/\s+/u', ' ', $part));
    return ($start > 0 ? '… ' : '') . $part . ' …';
}

/** بديل mb_stripos لو mbstring مش موجودة. */
function mb_stripos_safe($haystack, $needle)
{
    if (function_exists('mb_stripos')) {
        return mb_stripos($haystack, $needle, 0, 'UTF-8');
    }
    return stripos($haystack, $needle);
}

/**
 * البحث في محتوى الدروس.
 * الطريقة الأساسية: FULLTEXT على (title, summary, body).
 * لو ما رجعش نتيجة (أو الفهرس مش موجود): بحث LIKE بكلمات السؤال.
 * بترجع مصفوفة دروس فيها العنوان والكورس والمقتطف.
 */
function ai_search_lessons($question, $limit = 4)
{
    $terms = ai_search_terms($question);
    if (!$terms) {
        return array();
    }

    $results = array();
    $query   = implode(' ', array_slice($terms, 0, 10));

    // 1) بحث نصي كامل
    try {
        $stmt = db()->prepare('SELECT l.id, l.title, l.summary, l.body, c.name AS course_name, c.id AS course_id,
                                      MATCH (l.title, l.summary, l.body) AGAINST (?) AS score
                               FROM lessons l JOIN courses c ON c.id = l.course_id
                               WHERE l.is_published = 1 AND c.is_published = 1
                                 AND MATCH (l.title, l.summary, l.body) AGAINST (?)
                               ORDER BY score DESC
                               LIMIT ' . (int) ($limit * 3));
        $stmt->execute(array($query, $query));
        $results = $stmt->fetchAll();
    } catch (Exception $e) {
        $results = array();
    }

    // 2) بديل: LIKE بصيغ الكلمات
    if (!$results) {
        $conditions = array();
        $params     = array();
        foreach (array_slice($terms, 0, 8) as $term) {
            $conditions[] = '(l.title LIKE ? OR l.body LIKE ?)';
            $params[]     = '%' . $term . '%';
            $params[]     = '%' . $term . '%';
        }
        $sql = 'SELECT l.id, l.title, l.summary, l.body, c.name AS course_name, c.id AS course_id
                FROM lessons l JOIN courses c ON c.id = l.course_id
                WHERE l.is_published = 1 AND c.is_published = 1 AND (' . implode(' OR ', $conditions) . ')
                ORDER BY l.position ASC
                LIMIT ' . (int) ($limit * 3);
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll();
    }

    // 3) تحقق: لازم كلمة من السؤال تكون موجودة فعلًا في الدرس،
    //    عشان البحث النصي ميرجعش دروس مالهاش علاقة بكلمة عامة.
    $questionKeywords = ai_keywords($question);

    $lessons = array();
    foreach ($results as $row) {
        $plain = ai_plain_text($row['body']);
        $hay   = $row['title'] . ' ' . $plain;
        $hits  = 0;
        foreach ($terms as $term) {
            if (mb_stripos_safe($hay, $term) !== false) {
                $hits++;
            }
        }
        if ($hits === 0) {
            continue;
        }

        // كام كلمة مختلفة من كلمات السؤال نفسها موجودة في الدرس
        $kwHits = 0;
        foreach ($questionKeywords as $keyword) {
            foreach (ai_keyword_variants($keyword) as $variant) {
                if (mb_stripos_safe($hay, $variant) !== false) {
                    $kwHits++;
                    break;
                }
            }
        }

        $lessons[] = array(
            'id'        => (int) $row['id'],
            'title'     => $row['title'],
            'course'    => $row['course_name'],
            'course_id' => (int) $row['course_id'],
            'excerpt'   => ai_excerpt($plain, $terms, 700),
            'plain'     => $plain,
            'url'       => 'lesson.php?id=' . (int) $row['id'],
            'hits'      => $hits,
            'kw_hits'   => $kwHits,
        );
    }

    usort($lessons, function ($a, $b) {
        return $b['hits'] - $a['hits'];
    });

    return array_slice($lessons, 0, $limit);
}

/** بناء نص المرجع اللي بيتبعت للموديل (بحد أقصى للحجم). */
function ai_build_context($lessons, $max_chars = 6000)
{
    $parts = array();
    $used  = 0;

    foreach ($lessons as $index => $lesson) {
        $block = '[' . ($index + 1) . '] الكورس: ' . $lesson['course'] . ' — الدرس: ' . $lesson['title'] . "\n"
            . $lesson['excerpt'];
        $block = preg_replace('/\s+/u', ' ', $block);
        if ($used + strlen($block) > $max_chars) {
            break;
        }
        $parts[] = $block;
        $used   += strlen($block);
    }

    return implode("\n\n", $parts);
}

/** تعليمة النظام: يجاوب من المحتوى بس ويقول لو مش موجود. */
function ai_system_prompt()
{
    return "أنت مساعد داخل موقع تعليمي عربي اسمه «تعليم برمجة». بتجاوب على أسئلة الزوار بالاعتماد على مقتطفات من دروس الموقع اللي هتوصلك مع السؤال.\n"
        . "القواعد:\n"
        . "1) جاوب بالعربي المصري المبسط، وباختصار مفيد (٥ أسطر كحد أقصى غالبًا).\n"
        . "2) استخدم المعلومات الموجودة في المقتطفات بس. ممنوع تألّف أو تجيب معلومات من برة.\n"
        . "3) لو المقتطفات مش فيها إجابة كافية، قول بصراحة: «الموقع مش بيغطي النقطة دي لحد الآن» واقترح أقرب موضوع موجود في المقتطفات.\n"
        . "4) لو استخدمت درس معيّن، اذكر اسمه في آخر الإجابة في سطر يبدأ بـ «من الدروس:».\n"
        . "5) ممنوع تطلب أي بيانات شخصية من الزائر.";
}

/**
 * POST JSON عبر HTTPS. بيستخدم curl لو موجودة، وإلا stream context.
 * بترجع array('body' => string|false, 'status' => int, 'error' => string)
 */
/**
 * GET بسيط بيرجّع الجسم وكود الحالة (curl لو موجود، وإلا stream context).
 * مستخدم في فحص فيديوهات يوتيوب عبر oEmbed.
 */
function ai_http_get($url, $timeout = 15)
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => (int) $timeout,
            CURLOPT_SSL_VERIFYPEER => true,
        ));
        $body   = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error  = curl_error($ch);
        curl_close($ch);
        return array('body' => $body, 'status' => $status, 'error' => $error);
    }

    if (!ini_get('allow_url_fopen')) {
        return array('body' => false, 'status' => 0, 'error' => 'allow_url_fopen متوقف على السيرفر');
    }

    $context = stream_context_create(array(
        'http' => array('method' => 'GET', 'timeout' => (int) $timeout, 'ignore_errors' => true),
    ));
    $body   = @file_get_contents($url, false, $context);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $status = (int) $m[1];
    }
    return array('body' => $body, 'status' => $status, 'error' => $body === false ? 'فشل الاتصال' : '');
}

function ai_http_post_json($url, $payload, $timeout = 20)
{
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $json,
            CURLOPT_HTTPHEADER     => array('Content-Type: application/json'),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => (int) $timeout,
            CURLOPT_SSL_VERIFYPEER => true,
        ));
        $body   = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error  = curl_error($ch);
        curl_close($ch);
        return array('body' => $body, 'status' => $status, 'error' => $error);
    }

    if (!ini_get('allow_url_fopen')) {
        return array('body' => false, 'status' => 0, 'error' => 'allow_url_fopen متوقف على السيرفر');
    }

    $context = stream_context_create(array(
        'http' => array(
            'method'        => 'POST',
            'header'        => "Content-Type: application/json\r\n",
            'content'       => $json,
            'timeout'       => (int) $timeout,
            'ignore_errors' => true,
        ),
    ));

    $body   = @file_get_contents($url, false, $context);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $status = (int) $m[1];
    }
    return array('body' => $body, 'status' => $status, 'error' => $body === false ? 'فشل الاتصال' : '');
}

/** اختبار مفتاح: نداء صغير جدًا وبيرجع رسالة عربية واضحة. */
function ai_test_key($key, $model = null)
{
    $key   = trim((string) $key);
    $model = $model ? $model : ai_model();

    if (!preg_match('/^AIza[0-9A-Za-z_\-]{35}$/', $key)) {
        return array('ok' => false, 'message' => 'شكل المفتاح مش صح: مفاتيح Google AI Studio بتبدأ بـ AIza وبعدها 35 حرف، يعني 39 حرف بالظبط.');
    }

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
        . rawurlencode($model) . ':generateContent?key=' . rawurlencode($key);

    $payload = array(
        'contents'         => array(array('role' => 'user', 'parts' => array(array('text' => 'اكتب كلمة: تم')))),
        'generationConfig' => array('maxOutputTokens' => 16, 'temperature' => 0),
    );

    $response = ai_http_post_json($url, $payload, 20);
    $body     = $response['body'];
    $status   = (int) $response['status'];

    if ($body === false) {
        return array('ok' => false, 'message' => 'مش قادر أتصل بـ Google من السيرفر: ' . $response['error'] . '. اتأكدي إن الاتصال بالإنترنت مفتوح على المستضافة.');
    }

    $data = json_decode($body, true);

    if ($status === 200 && isset($data['candidates'])) {
        return array('ok' => true, 'message' => 'تمام! المفتاح شغال والموديل «' . $model . '» بيرد على الطلبات.');
    }

    if ($status === 400 || $status === 403) {
        $reason = isset($data['error']['message']) ? (string) $data['error']['message'] : '';
        $lower  = strtolower($reason);
        if (strpos($lower, 'api key not valid') !== false || strpos($lower, 'api_key_invalid') !== false || strpos($lower, 'invalid api key') !== false) {
            return array('ok' => false, 'message' => 'جوجل رفضت المفتاح: المفتاح غلط أو اتشال أو لسه ما اتفعّلش. اعملي مفتاح جديد من Google AI Studio.');
        }
        if (strpos($lower, 'not found') !== false || strpos($lower, 'is not supported') !== false) {
            return array('ok' => false, 'message' => 'المفتاح شكله سليم بس الموديل «' . $model . '» مش متاح للحساب ده. جرّبي موديل تاني في includes/ai-config.php.');
        }
        return array('ok' => false, 'message' => 'جوجل رجّعت رفض (HTTP ' . $status . '): ' . $reason);
    }

    if ($status === 429) {
        return array('ok' => false, 'message' => 'المفتاح شغال بس تعدّينا حد الاستخدام المجاني دلوقتي (HTTP 429). استني دقيقة وجرّبي تاني.');
    }

    return array('ok' => false, 'message' => 'رد غير متوقع من جوجل (HTTP ' . $status . '). راجعي المفتاح أو جرّبي بعد شوية.');
}

/**
 * نداء Gemini REST. بيرجع array('ok' => bool, 'answer' => string, 'error' => string)
 */
function ai_ask_gemini($question, $context)
{
    $config = ai_config();
    $key    = isset($config['api_key']) ? trim((string) $config['api_key']) : '';

    if (!ai_is_configured()) {
        return array('ok' => false, 'error' => 'missing_key');
    }

    $payload = array(
        'system_instruction' => array(
            'parts' => array(array('text' => ai_system_prompt())),
        ),
        'contents' => array(
            array(
                'role'  => 'user',
                'parts' => array(array('text' => "مقتطفات من دروس الموقع:\n\n" . $context . "\n\nسؤال الزائر: " . $question)),
            ),
        ),
        'generationConfig' => array(
            'temperature'     => 0.2,
            'maxOutputTokens' => 800,
        ),
    );

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
        . rawurlencode(ai_model()) . ':generateContent?key=' . rawurlencode($key);

    $response = ai_http_post_json($url, $payload, 25);
    $raw      = $response['body'];
    $status   = $response['status'];
    $err      = $response['error'];

    if ($raw === false) {
        error_log('Gemini curl error: ' . $err);
        return array('ok' => false, 'error' => 'network');
    }
    if ($status !== 200) {
        error_log('Gemini HTTP ' . $status . ': ' . substr((string) $raw, 0, 400));
        return array('ok' => false, 'error' => 'api_' . $status);
    }

    $data = json_decode($raw, true);
    $text = '';
    if (isset($data['candidates'][0]['content']['parts'])) {
        foreach ($data['candidates'][0]['content']['parts'] as $part) {
            if (isset($part['text'])) {
                $text .= $part['text'];
            }
        }
    }
    $text = trim($text);

    if ($text === '') {
        return array('ok' => false, 'error' => 'empty');
    }

    return array('ok' => true, 'answer' => $text);
}

/** رسايل عربية واضحة لأخطاء المساعد. */
function ai_error_message($error)
{
    if ($error === 'missing_key') {
        return 'المساعد الذكي مش متظبط على السيرفر لسه: مفتاح Gemini مش موجود في includes/ai-config.php. المستضافة لازم تضيف المفتاح عشان الشات يشتغل.';
    }
    if ($error === 'network') {
        return 'مش قادر أوصل لخدمة الذكاء الاصطناعي دلوقتي. جرّبي تاني بعد شوية.';
    }
    if ($error === 'rate_limited') {
        return 'بترسلي أسئلة كتير بسرعة. استني شوية وجرّبي تاني.';
    }
    if ($error === 'empty') {
        return 'الموديل رجّع رد فاضي. جرّبي تعيدي صياغة السؤال.';
    }
    return 'حصلت مشكلة مؤقتة في المساعد الذكي. جرّبي تاني بعد شوية.';
}


/* ===================== الطبقة الأولى: إجابة من المحتوى ===================== */

/**
 * توحيد الحروف العربية: الهمزات والألف والياء والتاء المربوطة والتشكيل والتطويل.
 * بيخلي «أسجّل» و«اسجل» و«إسجل» كلمة واحدة في البحث.
 */
function ai_normalize_arabic($text)
{
    $text = (string) $text;
    $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u', '', $text);
    $text = str_replace("\u{0640}", '', $text);
    $text = preg_replace('/[أإآٱ]/u', 'ا', $text);
    $text = preg_replace('/ى/u', 'ي', $text);
    $text = preg_replace('/ة/u', 'ه', $text);
    $text = preg_replace('/ؤ/u', 'و', $text);
    $text = preg_replace('/ئ/u', 'ي', $text);
    return $text;
}

/** توحيد شكل السؤال لعمل مفتاح الكاش. */
function ai_normalize_question($question)
{
    $q = trim((string) $question);
    $q = ai_normalize_arabic($q);
    $q = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $q);
    $q = preg_replace('/\s+/u', ' ', $q);
    return trim(function_exists('mb_strtolower') ? mb_strtolower($q, 'UTF-8') : strtolower($q));
}

/** مفتاح الكاش للسؤال. */
function ai_question_hash($question)
{
    return hash('sha256', ai_normalize_question($question));
}

/** قراءة إجابة محفوظة. */
function ai_cache_get($hash)
{
    try {
        $stmt = db()->prepare('SELECT answer, sources, layer FROM ai_cache WHERE question_hash = ? LIMIT 1');
        $stmt->execute(array($hash));
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        db()->prepare('UPDATE ai_cache SET hits = hits + 1 WHERE question_hash = ?')->execute(array($hash));
        return array(
            'answer'  => $row['answer'],
            'sources' => $row['sources'] ? json_decode($row['sources'], true) : array(),
            'layer'   => $row['layer'],
        );
    } catch (Exception $e) {
        return null;
    }
}

/** حفظ إجابة ناجحة في الكاش (الأخطاء مش بتتحفظ). */
function ai_cache_put($hash, $question, $answer, $sources, $layer)
{
    try {
        $stmt = db()->prepare('INSERT INTO ai_cache (question_hash, question, answer, sources, layer, hits, created_at)
                               VALUES (?, ?, ?, ?, ?, 0, ?)
                               ON DUPLICATE KEY UPDATE answer = VALUES(answer), sources = VALUES(sources),
                                                       layer = VALUES(layer), created_at = VALUES(created_at)');
        $stmt->execute(array(
            $hash,
            $question,
            $answer,
            $sources ? json_encode($sources, JSON_UNESCAPED_UNICODE) : null,
            $layer,
            date('Y-m-d H:i:s'),
        ));
    } catch (Exception $e) {
        error_log('ai_cache_put failed: ' . $e->getMessage());
    }
}

/** تقسيم النص لجمل. */
function ai_sentences($text)
{
    $text = preg_replace('/\s+/u', ' ', (string) $text);
    $parts = preg_split('/(?<=[.!؟?؛])\s+/u', $text);
    return array_values(array_filter(array_map('trim', $parts), function ($s) {
        return preg_match_all('/./u', $s) > 25;
    }));
}

/**
 * أفضل الجمل من درس معيّن: الجمل اللي فيها كلمات السؤال.
 * بترجع array('text' => string, 'matches' => int)
 */
function ai_best_sentences($plain, $terms, $max = 4, $maxChars = 800)
{
    $sentences = ai_sentences($plain);
    $scored    = array();

    foreach ($sentences as $index => $sentence) {
        $score  = 0;
        $needle = ai_normalize_arabic($sentence);
        foreach ($terms as $term) {
            if (ai_term_in($needle, ai_normalize_arabic($term))) {
                $score++;
            }
        }
        if ($score > 0) {
            $scored[] = array('index' => $index, 'score' => $score, 'text' => $sentence);
        }
    }

    usort($scored, function ($a, $b) {
        if ($a['score'] === $b['score']) {
            return $a['index'] - $b['index'];
        }
        return $b['score'] - $a['score'];
    });

    $picked = array();
    $chars  = 0;
    foreach ($scored as $item) {
        if (count($picked) >= $max) {
            break;
        }
        if ($chars + strlen($item['text']) > $maxChars) {
            continue;
        }
        $picked[] = $item;
        $chars   += strlen($item['text']);
    }

    usort($picked, function ($a, $b) {
        return $a['index'] - $b['index'];
    });

    $text = implode(' ', array_map(function ($item) {
        return $item['text'];
    }, $picked));

    return array('text' => $text, 'matches' => count($scored));
}

/**
 * هل المحتوى كفاية للإجابة من غير موديل؟
 * الشرط: أفضل درس فيه كلمتين من السؤال على الأقل، وفيه جملة واحدة على الأقل فيها الكلمات.
 */
function ai_retrieval_is_good($lessons)
{
    if (!$lessons) {
        return false;
    }
    $top = $lessons[0];
    if (!isset($top['kw_hits']) || $top['kw_hits'] < 2) {
        return false;
    }
    return !empty($top['sentences']) && $top['sentences']['matches'] > 0;
}

/**
 * تجهيز الدروس: استخراج أفضل الجمل من كل درس.
 */
function ai_prepare_lessons($lessons, $terms)
{
    $prepared = array();
    foreach ($lessons as $lesson) {
        $plain = isset($lesson['plain']) ? $lesson['plain'] : '';
        if ($plain === '') {
            continue;
        }
        $lesson['sentences'] = ai_best_sentences($plain, $terms);
        $prepared[] = $lesson;
    }
    return $prepared;
}

/**
 * إجابة الطبقة الأولى: مقتطف حقيقي من الدرس + اسم الدرس والكورس.
 */
function ai_retrieval_answer($lessons)
{
    $top   = $lessons[0];
    $text  = $top['sentences']['text'];
    $extra = '';

    if (isset($lessons[1]) && $lessons[1]['sentences']['matches'] > 0 && strlen($text) < 500) {
        $second = $lessons[1]['sentences']['text'];
        if ($second !== '') {
            $extra = "\n\nوفي درس «" . $lessons[1]['title'] . "» في كورس «" . $lessons[1]['course'] . "»:\n" . $second;
        }
    }

    return 'من درس «' . $top['title'] . '» في كورس «' . $top['course'] . "»:\n" . $text . $extra;
}

/** رسالة صريحة لما المحتوى مش مغطي السؤال. */
function ai_not_covered_message($lessons)
{
    $message = 'الكورسات مش مغطية السؤال ده لحد الآن، ومفيش إجابة موثوقة أقدر أقدمها من محتوى الموقع.';
    if ($lessons) {
        $titles = array();
        foreach (array_slice($lessons, 0, 2) as $lesson) {
            $titles[] = '«' . $lesson['title'] . '»';
        }
        $message .= "\n\nأقرب حاجة موجودة في الموقع: " . implode(' و', $titles) . '. جرّبي تسألي عن موضوع من الدروس دي.';
    } else {
        $message .= "\n\nجرّبي تسألي عن موضوع من مواضيع الكورسات: أساسيات البرمجة، Excel، إدخال البيانات، أو الشبكات.";
    }
    return $message;
}


/* ===================== حدود الموضوع: الموقع مش مساعد عام ===================== */

/** كلمات كل مجال على الموقع، عربي وإنجليزي. */
function ai_domain_lexicon()
{
    return array(
        'fundamentals' => array(
            'برمجة', 'برمجيات', 'كود', 'أكواد', 'اكواد', 'بايثون', 'بايثون', 'متغير', 'متغيرات',
            'دالة', 'دوال', 'حلقة', 'حلقات', 'شرط', 'شروط', 'قائمة', 'قوايم', 'مصفوفة', 'خوارزمية',
            'programming', 'program', 'code', 'python', 'variable', 'function', 'loop', 'list',
            'syntax', 'compiler', 'interpreter', 'algorithm', 'debug', 'bug',
            'if', 'else', 'elif', 'while', 'print', 'string', 'integer', 'float', 'boolean', 'array',
            'json', 'api', 'html', 'css', 'sql', 'database', 'php', 'javascript', 'java', 'c++',
        ),
        'microsoft-office' => array(
            'excel', 'إكسل', 'اكسل', 'word', 'وورد', 'powerpoint', 'باوربوينت', 'access', 'outlook',
            'office', 'مايكروسوفت', 'شيت', 'sheet', 'خلية', 'خلايا', 'معادلة', 'معادلات', 'دالة sum',
            'pivot', 'جدول محوري', 'فرز', 'تصفية', 'تنسيق شرطي', 'سلايد', 'عرض تقديمي', 'اكسس', 'أوتلوك',
            // مفردات الكورسات نفسها (Outlook/Word/PowerPoint) عشان سؤال زي «البريد الوارد» يتعرف إنه من المحتوى
            'بريد', 'بريد إلكتروني', 'بريد الكتروني', 'ايميل', 'إيميل', 'رسالة', 'رسايل', 'رسائل', 'صندوق بريد',
            'وارد', 'الوارد', 'مرسلة', 'المرسلة', 'مهملات', 'المهملات', 'أرشيف', 'ارشيف', 'مسودة', 'مسودات',
            'مرفق', 'مرفقات', 'موعد', 'مواعيد', 'تقويم', 'اجتماع', 'اجتماعات', 'مهمة', 'مهام', 'تذكير',
            'رد', 'إعادة توجيه', 'تحويل الرسالة', 'قاعدة', 'قواعد', 'مجلد', 'مجلدات',
            'مستند', 'مستندات', 'فقرة', 'تنسيق النص', 'قالب', 'قوالب', 'شرائح', 'شريحة', 'انتقالات',
            'أنيميشن', 'انيميشن', 'جداول', 'رسوم بيانية', 'نموذج', 'نماذج', 'استعلام', 'استعلامات',
            'أرشفة', 'ارشفه', 'أرشيف', 'حذف', 'مسح', 'تراجع', 'علاقات', 'مفاتيح', 'فهرس', 'فهارس',
            'استيراد', 'تصدير', 'تقارير', 'تقرير', 'ماكرو', 'وحدات ماكرو', 'دالات', 'صيغ', 'صيغة',
            'تنسيق', 'خطوط', 'ألوان', 'الوان', 'ثيم', 'ثيمات', 'عرض الشرائح', 'ملاحظات', 'طباعة',
            'مشروع', 'مشاريع', 'تدريب', 'تمارين عملية', 'مستند نصي', 'تخطيط', 'شريط الأدوات',
        ),
        'data-entry' => array(
            'إدخال البيانات', 'ادخال البيانات', 'إدخال', 'ادخال', 'data entry', 'تنسيق البيانات',
            'مراجعة البيانات', 'سجلات', 'قاعدة بيانات', 'اكتب بيانات', 'دقة البيانات', 'تحقق',
        ),
        'networking' => array(
            'شبكة', 'شبكات', 'network', 'lan', 'wan', 'ip', 'router', 'راوتر', 'سويتش', 'switch',
            'dns', 'dhcp', 'subnet', 'قناع', 'بروتوكول', 'tcp', 'udp', 'wifi', 'واي فاي', 'كابل',
            'ethernet', 'ping', 'packet', 'حزمة', 'access point', 'handshake', 'مصافحة',
            'arp', 'icmp', 'mac', 'بوابة', 'بوابة افتراضية', 'gateway', 'vlan', 'ccna',
            'subnet mask', 'قناع الشبكة', 'منافذ', 'بورت', 'traceroute', 'nslookup',
            'ipconfig', 'dhcp', 'dns', 'بروتوكولات', 'طبقات', 'حزم', 'عنوان ip',
        ),
        'databases' => array(
            'قاعدة بيانات', 'قواعد بيانات', 'sql', 'mysql', 'جدول', 'جداول', 'مفتاح أساسي',
            'مفتاح خارجي', 'primary key', 'foreign key', 'select', 'insert', 'update', 'delete',
            'join', 'where', 'group by', 'having', 'استعلام', 'استعلامات', 'علاقة', 'علاقات',
            'حقل', 'حقول', 'سجل', 'سجلات', 'فهرس', 'فهارس', 'تطبيع', 'normalization', 'erd',
        ),
        'frontend' => array(
            'html', 'css', 'javascript', 'js', 'flexbox', 'grid', 'dom', 'صفحة ويب', 'واجهة',
            'responsive', 'متجاوب', 'bootstrap', 'react', 'div', 'class', 'id', 'نموذج إدخال',
        ),
        'devops' => array(
            'git', 'github', 'commit', 'branch', 'merge', 'conflict', 'repository', 'مستودع',
            'linux', 'terminal', 'سيرفر', 'نشر', 'deploy', 'docker', 'أوامر', 'push', 'pull',
            'clone', 'fork', 'ssh',
        ),
        'mobile' => array(
            'موبايل', 'تطبيق موبايل', 'تطبيقات الموبايل', 'flutter', 'dart', 'android', 'ios',
            'apk', 'widget', 'شاشة', 'شاشات', 'state', 'react native', 'swift', 'kotlin',
            'تطبيق', 'تخزين محلي', 'تخزين البيانات',
        ),
        'ai' => array(
            'ذكاء اصطناعي', 'تعلم الآلة', 'تعلم الة', 'machine learning', 'ml', 'ai', 'موديل',
            'نموذج تصنيف', 'scikit', 'scikit-learn', 'pandas', 'تدريب الموديل', 'تصنيف', 'انحدار',
            'شبكات عصبية', 'neural', 'بيانات تدريب', 'overfitting', 'underfitting',
            'تحيز', 'التحيز', 'classification', 'regression', 'confusion matrix', 'f1',
            'features', 'feature', 'نموذج تنبؤ', 'تنبؤ', 'تقييم النموذج',
        ),
        'backend' => array(
            'باك اند', 'backend', 'سيرفر', 'server', 'php', 'mysql', 'api', 'crud', 'session',
            'جلسات', 'تسجيل الدخول', 'login', 'rest', 'json api', 'pdo',
        ),
        'algorithms' => array(
            'خوارزمية', 'خوارزميات', 'algorithm', 'big o', 'تعقيد', 'بحث ثنائي', 'binary search',
            'هياكل البيانات', 'data structure', 'ترتيب', 'sorting', 'مصفوفة', 'stack', 'queue',
        ),
        'embedded' => array(
            'ميكروكنترولر', 'متحكم', 'اردوينو', 'arduino', 'iot', 'إنترنت الأشياء', 'انترنت الاشياء',
            'حساس', 'sensor', 'embedded', 'raspberry',
        ),
        'desktop' => array(
            'سطح المكتب', 'desktop', 'tkinter', 'pyqt', 'windows forms', 'winforms', 'نافذة تطبيق',
        ),
        'fullstack' => array(
            'فول ستاك', 'fullstack', 'full stack', 'من الفورم لقاعدة البيانات',
        ),
        'security' => array(
            'أمن', 'امن', 'سيبراني', 'سايبر', 'cyber', 'security', 'اختراق', 'هاكر', 'hacker',
            'تهديد', 'تهديدات', 'فيروس', 'فيروسات', 'برمجيات خبيثة', 'malware', 'ransomware',
            'تصيد', 'phishing', 'هندسة اجتماعية', 'باسورد', 'password', 'كلمة مرور', 'كلمات المرور',
            'تشفير', 'encryption', 'جدار حماية', 'firewall', 'مصادقة', '2fa', 'mfa',
            'خصوصية', 'privacy', 'نسخ احتياطي', 'backup', 'استجابة للحوادث', 'incident',
        ),
        'it' => array(
            'دعم فني', 'صيانة', 'it support', 'helpdesk', 'تذكرة', 'تذاكر', 'ticket', 'ويندوز',
            'windows', 'سيرفر', 'server', 'نظام تشغيل', 'active directory', 'طابعة', 'printer',
            'أعطال', 'اعطال', 'هاردوير', 'hardware', 'نسخ احتياطي', 'backup', 'مستخدم', 'صلاحيات',
        ),
    );
}

/**
 * المجالات اللي السؤال بيخصها (سلاجات).
 * بترجع مصفوفة فاضية لو السؤال مالوش علاقة بالموقع.
 */
function ai_topic_fields($question)
{
    $normalized = ai_normalize_question($question);
    $found      = array();

    /* مطابقة بالكلمة كاملة مش بالسلسلة: كلمة زي «رد» كانت بتتلقط جوّه
       «باسورد»، فالسؤال يتحسب عن مايكروسوفت أوفيس وهو مش عنها. */
    $tokens = preg_split('/\s+/u', trim($normalized));
    $bare   = array();
    foreach ($tokens as $token) {
        $token = preg_replace('/^(و|ف|ب|ل|ك)(?=ال)/u', '', $token);
        $token = preg_replace('/^ال/u', '', $token);
        if ($token !== '') {
            $bare[] = $token;
        }
    }

    $hasWord = function ($word) use ($bare, $normalized) {
        $word = ai_normalize_question($word);
        if ($word === '') {
            return false;
        }
        if (strpos($word, ' ') !== false) {
            return preg_match('/(?<![\p{L}])' . preg_quote($word, '/') . '(?![\p{L}])/u', $normalized) === 1;
        }
        $word = preg_replace('/^(و|ف|ب|ل|ك)(?=ال)/u', '', $word);
        $word = preg_replace('/^ال/u', '', $word);
        return in_array($word, $bare, true);
    };

    // كلمات عن الموقع والكورسات نفسه: دي جزء من موضوع الموقع
    $siteWords = array('كورس', 'كورسات', 'درس', 'دروس', 'امتحان', 'اختبار', 'شهادة', 'تمرين',
        'تمارين', 'الموقع', 'تسجيل', 'حساب', 'محتوى', 'منهج', 'مسار', 'مجال', 'تعلم');

    foreach ($siteWords as $word) {
        if ($hasWord($word)) {
            // «الموقع» مش مجال: علامة إن السؤال عن الموقع نفسه، من غير ترجيح مجال
            $found[] = 'site';
            break;
        }
    }

    foreach (ai_domain_lexicon() as $slug => $words) {
        foreach ($words as $word) {
            if ($hasWord($word)) {
                $found[] = $slug;
                break;
            }
        }
    }

    return array_values(array_unique($found));
}

/**
 * هل السؤال من محتوى الموقع حتى لو مفيش كلمة من ليكسيكون المجالات؟
 * لازم كلمة من السؤال تكون في عنوان المستند الأول، عشان سؤال زي
 * «معاد صلاة الفجر في القاهرة» ميتحسبش سؤال عن Access لمجرد إن «القاهرة»
 * مذكورة في مثال.
 */
function ai_documents_in_scope($docs)
{
    if (!$docs) {
        return false;
    }
    $top = $docs[0];
    if (!isset($top['title_hits']) || $top['title_hits'] < 1) {
        return false;
    }
    return ai_documents_are_good($docs) || ai_documents_strong($docs);
}

/** روابط المجالات اللي بتظهر في رسالة الأسئلة برة الموضوع. */
function ai_field_links($slugs)
{
    if (!$slugs) {
        $slugs = array('fundamentals', 'microsoft-office', 'networking');
    }
    $slugs = array_slice($slugs, 0, 3);

    $placeholders = implode(',', array_fill(0, count($slugs), '?'));
    $stmt = db()->prepare("SELECT name, slug FROM fields WHERE slug IN ({$placeholders}) AND is_published = 1");
    $stmt->execute($slugs);
    $rows = $stmt->fetchAll();

    $links = array();
    foreach ($rows as $row) {
        $links[] = array(
            'title'  => $row['name'],
            'course' => '',
            'url'    => 'field.php?slug=' . $row['slug'],
        );
    }
    return $links;
}

/** رسالة ثابتة للأسئلة اللي برة موضوع الموقع. */
function ai_off_topic_message()
{
    return 'المساعد ده بيجاوب على أسئلة الكورسات والمجالات اللي على الموقع بس: البرمجة، كورسات مايكروسوفت، '
        . 'إدخال البيانات، الشبكات، والدعم الفني. تقدر تسألني عن أي موضوع من دول وأنا أجاوبك من محتوى الدروس.';
}

/** تسجيل السؤال في قاعدة البيانات (لرصد الثغرات في المحتوى). */
function ai_log($session_id, $user_id, $question, $answer, $sources, $status)
{
    try {
        $stmt = db()->prepare('INSERT INTO ai_messages (session_id, user_id, question, answer, sources, status, created_at)
                               VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute(array(
            (string) $session_id,
            $user_id ? (int) $user_id : null,
            $question,
            $answer,
            $sources ? json_encode($sources, JSON_UNESCAPED_UNICODE) : null,
            $status,
            date('Y-m-d H:i:s'),
        ));
        return (int) db()->lastInsertId();
    } catch (Exception $e) {
        error_log('ai_log failed: ' . $e->getMessage());
        return 0;
    }
}
