<?php
/**
 * واجهة المساعد الذكي (JSON)
 * ------------------------------------------------------------
 * بيجاوب من فهرس الموقع (ai_documents): مجالات، كورسات، وحدات، دروس،
 * أمثلة وتمارين، أسئلة امتحانات بإجاباتها، لغات، مسارات، وأسئلة الموقع.
 *
 * الطبقة الأولى: إجابة من المحتوى نفسه (بدون أي نداء، مفيش حد للاستخدام).
 * الطبقة الثانية: Gemini لو المحتوى مش كفاية (بحد ٨ أسئلة كل ١٠ دقايق).
 * برة موضوع الموقع: رد ثابت بروابط المجالات، من غير أي نداء.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/ai.php';
require_once __DIR__ . '/includes/ai-index.php';

header('Content-Type: application/json; charset=utf-8');

function ai_json($data, $code = 200)
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ai_json(array('ok' => false, 'message' => 'استخدمي POST بس.'), 405);
}

csrf_check();

$user      = current_user();
$sessionId = session_id();
$userId    = $user ? (int) $user['id'] : 0;
$question  = isset($_POST['question']) ? trim((string) $_POST['question']) : '';

if ($question === '' || preg_match_all('/./u', $question) < 3) {
    ai_json(array('ok' => false, 'message' => 'اكتبي سؤال أوضح شوية.'));
}
if (preg_match_all('/./u', $question) > 500) {
    $question = implode('', array_slice(preg_split('//u', $question, -1, PREG_SPLIT_NO_EMPTY), 0, 500));
}

/* ---------- الكاش ---------- */

$hash   = ai_question_hash($question);
$cached = ai_cache_get($hash);
if ($cached) {
    ai_log($sessionId, $userId, $question, $cached['answer'], $cached['sources'], 'cached_' . $cached['layer']);
    ai_json(array(
        'ok'            => true,
        'answer'        => $cached['answer'],
        'sources'       => $cached['sources'],
        'sources_label' => $cached['layer'] === 'off_topic' ? 'المجالات:' : 'المصادر:',
        'layer'         => $cached['layer'],
        'cached'        => true,
    ));
}

/* ---------- حدود الموضوع ---------- */

$topicFields = ai_topic_fields($question);

/* البحث في الفهرس بيحصل قبل بوابة «برة الموضوع»: لو السؤال مش لاقي كلمة
   في ليكسيكون المجالات بس الفهرس عنده تطابق قوي، يبقى السؤال من المحتوى. */
$docs    = ai_documents_prefer_content(ai_documents_search($question, 4, $topicFields));
$sources = ai_documents_sources($docs);

if (!$topicFields && !ai_documents_in_scope($docs)) {
    $offTopic   = ai_off_topic_message();
    $fieldLinks = ai_field_links(array());
    ai_cache_put($hash, $question, $offTopic, $fieldLinks, 'off_topic');
    ai_log($sessionId, $userId, $question, $offTopic, $fieldLinks, 'off_topic');
    ai_json(array(
        'ok'            => true,
        'answer'        => $offTopic,
        'sources'       => $fieldLinks,
        'sources_label' => 'المجالات:',
        'layer'         => 'off_topic',
    ));
}

/* ---------- الطبقة الأولى: البحث في فهرس الموقع ---------- */

if (ai_documents_are_good($docs)) {
    $answer = ai_documents_answer($docs);
    ai_cache_put($hash, $question, $answer, $sources, 'retrieval');
    ai_log($sessionId, $userId, $question, $answer, $sources, 'retrieval');
    ai_json(array(
        'ok'            => true,
        'answer'        => $answer,
        'sources'       => $sources,
        'sources_label' => 'المصادر:',
        'layer'         => 'retrieval',
    ));
}

/* ---------- الطبقة الثانية: Gemini ---------- */

$notCovered = ai_not_covered_message($docs);

if (!ai_is_configured()) {
    ai_log($sessionId, $userId, $question, $notCovered, $sources, 'unanswered');
    ai_json(array(
        'ok'            => true,
        'answer'        => $notCovered,
        'sources'       => $sources,
        'sources_label' => 'المصادر:',
        'layer'         => 'unanswered',
    ));
}

$now   = time();
$asked = isset($_SESSION['ai_asked']) && is_array($_SESSION['ai_asked']) ? $_SESSION['ai_asked'] : array();
$asked = array_values(array_filter($asked, function ($ts) use ($now) {
    return $ts > $now - 600;
}));

if (count($asked) >= 8) {
    ai_log($sessionId, $userId, $question, $notCovered, $sources, 'rate_limited');
    ai_json(array(
        'ok'            => true,
        'answer'        => "وصلتي لحد الأسئلة المسموح بيها في الوقت الحالي. هجاوبك من المحتوى اللي عندي:\n\n" . $notCovered,
        'sources'       => $sources,
        'sources_label' => 'المصادر:',
        'layer'         => 'rate_limited',
    ));
}
$asked[] = $now;
$_SESSION['ai_asked'] = $asked;

$contextParts = array();
$used         = 0;
foreach ($docs as $index => $doc) {
    $block = '[' . ($index + 1) . '] ' . $doc['title'] . "\n" . $doc['sentences']['text'];
    if ($block === '' || $used + strlen($block) > 6000) {
        continue;
    }
    $contextParts[] = $block;
    $used          += strlen($block);
}
$context = implode("\n\n", $contextParts);

$result = ai_ask_gemini($question, $context);

if ($result['ok']) {
    ai_cache_put($hash, $question, $result['answer'], $sources, 'ai');
    ai_log($sessionId, $userId, $question, $result['answer'], $sources, 'ai');
    ai_json(array(
        'ok'            => true,
        'answer'        => $result['answer'],
        'sources'       => $sources,
        'sources_label' => 'المصادر:',
        'layer'         => 'ai',
    ));
}

ai_log($sessionId, $userId, $question, $notCovered, $sources, 'unanswered');
ai_json(array(
    'ok'            => true,
    'answer'        => $notCovered,
    'sources'       => $sources,
    'sources_label' => 'المصادر:',
    'layer'         => 'unanswered',
));
