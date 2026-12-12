<?php
/**
 * إعادة بناء فهرس المساعد الذكي
 * ------------------------------------------------------------
 *   php install/rebuild-ai-index.php
 *
 * بيجمع المجالات والكورسات والوحدات والدروس والأمثلة والتمارين وأسئلة
 * الامتحانات واللغات والمسارات وأسئلة الموقع في جدول ai_documents،
 * فالمساعد يجاوب من كل المحتوى ده. الاستيراد بينادي نفس الدالة تلقائيًا.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/ai.php';
require_once __DIR__ . '/../includes/ai-index.php';

$started = microtime(true);
$counts  = ai_index_rebuild();

if (!$counts) {
    fwrite(STDERR, "فشلت إعادة بناء الفهرس. راجعي اللوج.\n");
    exit(1);
}

$total = array_sum($counts);
fwrite(STDOUT, "تم بناء الفهرس: {$total} مستند.\n");
$labels = array(
    'field' => 'مجالات', 'course' => 'كورسات', 'module' => 'وحدات', 'lesson' => 'دروس',
    'quiz' => 'أسئلة امتحانات', 'language' => 'لغات', 'career' => 'مسارات', 'faq' => 'أسئلة الموقع',
);
foreach ($labels as $kind => $label) {
    fwrite(STDOUT, '  ' . $label . ': ' . (isset($counts[$kind]) ? $counts[$kind] : 0) . "\n");
}
fwrite(STDOUT, 'الوقت: ' . round(microtime(true) - $started, 2) . " ثانية.\n");
