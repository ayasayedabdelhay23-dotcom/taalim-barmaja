<?php
/**
 * إعداد المساعد الذكي لأول مرة
 * ------------------------------------------------------------
 * بتكتب مفتاح Gemini مرة واحدة، وبتحفظه في includes/ai-config.php.
 * بعد الحفظ: امسحي الملف ده (setup-ai.php) من السيرفر.
 * لو الملف موجود بالفعل، الصفحة بترفض التعديل إلا لو اللينك فيه توكن
 * الملف اللي اتكتب وقت الإعداد.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
require_once __DIR__ . '/includes/ai.php';

$configPath = __DIR__ . '/includes/ai-config.php';
$exists     = is_file($configPath);
$saved      = $exists ? (array) require $configPath : array();
$savedToken = isset($saved['setup_token']) ? (string) $saved['setup_token'] : '';
$urlToken   = isset($_GET['token']) ? trim((string) $_GET['token']) : '';

$canEdit = !$exists || ($savedToken !== '' && hash_equals($savedToken, $urlToken));

$notice  = null;
$noticeType = 'info';
$testResult = null;

/* ---------------- المعالجة ---------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canEdit) {
    csrf_check();

    $action = isset($_POST['action']) ? (string) $_POST['action'] : 'save';
    $key    = isset($_POST['api_key']) ? trim((string) $_POST['api_key']) : '';
    $model  = isset($_POST['model']) ? trim((string) $_POST['model']) : '';
    $model  = $model !== '' ? $model : (isset($saved['model']) ? (string) $saved['model'] : 'gemini-2.0-flash');

    // لو الحقل فاضي في الاختبار، بنستخدم المفتاح المحفوظ
    $keyForTest = $key !== '' ? $key : (isset($saved['api_key']) ? (string) $saved['api_key'] : '');

    if ($action === 'test') {
        $testResult = ai_test_key($keyForTest, $model);
    } else {
        if (!preg_match('/^AIza[0-9A-Za-z_\-]{35}$/', $key)) {
            $notice = 'المفتاح شكله مش صح. مفاتيح Google AI Studio بتبدأ بـ AIza وبعدها 35 حرف (39 حرف بالظبط). انسخ المفتاح كامل من AI Studio وحاول تاني.';
            $noticeType = 'error';
        } else {
            $token = $savedToken !== '' ? $savedToken : bin2hex(random_bytes(16));
            $body  = "<?php\n"
                . "/**\n"
                . " * إعدادات المساعد الذكي (Gemini)\n"
                . " * الملف ده اتكتب من صفحة الإعداد، ومش بيتحفظ في git.\n"
                . " * لو حصلت مشكلة، امسحه وافتح setup-ai.php من جديد.\n"
                . " */\n"
                . "return array(\n"
                . "    'api_key'     => " . var_export($key, true) . ",\n"
                . "    'model'       => " . var_export($model, true) . ",\n"
                . "    'setup_token' => " . var_export($token, true) . ",\n"
                . ");\n";

            $written = @file_put_contents($configPath, $body, LOCK_EX);
            if ($written === false) {
                $notice = 'مش قادر أكتب الملف includes/ai-config.php. اتأكد إن فولدر includes قابل للكتابة من السيرفر.';
                $noticeType = 'error';
            } else {
                @chmod($configPath, 0600);
                $exists     = true;
                $saved      = (array) require $configPath;
                $savedToken = $token;
                $canEdit    = true;
                $notice = 'تم حفظ المفتاح في includes/ai-config.php بصلاحيات 600. ';
                $noticeType = 'success';
                $testResult = ai_test_key($key, $model);
            }
        }
    }
}

$base = ''; $active = 'ai'; $page_title = 'إعداد المساعد الذكي';
require __DIR__ . '/includes/header.php';
?>
<div class="container container--narrow">
    <div class="setup-page">
        <h1>إعداد المساعد الذكي</h1>

        <?php if (!$canEdit) { ?>
            <div class="ai-notice" role="status">
                <strong>الإعداد متم بالفعل.</strong>
                <p>فيه مفتاح محفوظ بالفعل على السيرفر، والصفحة دي مش هتغيّره. لو محتاج تغيّر المفتاح، افتح اللينك اللي فيه التوكن اللي ظهر وقت الإعداد، أو امسح <code>includes/ai-config.php</code> من السيرفر وابدأ من جديد.</p>
            </div>
        <?php } else { ?>

            <?php if ($notice) { ?>
                <div class="flash flash--<?php echo $noticeType === 'error' ? 'error' : ($noticeType === 'success' ? 'success' : 'info'); ?>" role="status">
                    <?php echo e($notice); ?>
                    <?php if ($noticeType === 'success') { ?>
                        <br><strong>مهم:</strong> امسح الملف <code>setup-ai.php</code> من السيرفر دلوقتي. طول ما هو موجود، أي حد يعرف اللينك يقدر يغيّر الإعدادات.
                    <?php } ?>
                </div>
            <?php } ?>

            <div class="setup-card">
                <h2>المفتاح بيجي منين؟</h2>
                <ol>
                    <li>افتح <a href="https://aistudio.google.com/app/apikey" target="_blank" rel="noopener">Google AI Studio</a> وسجّل دخول بحساب Google.</li>
                    <li>اضغط <strong>Create API key</strong>. الخطة المجانية كفاية للبداية ومش بتحتاج كارت بنكي.</li>
                    <li>انسخ المفتاح (بيبدأ بـ <code>AIza</code>) والصقه في الخانة اللي تحت.</li>
                </ol>
                <p class="muted">المفتاح بيتحفظ على السيرفر بس، ومش بيظهر في الصفحة ولا بيتبعت للمتصفح.</p>
            </div>

            <form method="post" action="setup-ai.php<?php echo $urlToken !== '' ? '?token=' . e($urlToken) : ''; ?>" class="setup-form">
                <?php echo csrf_field(); ?>
                <div class="field">
                    <label for="api_key">مفتاح Gemini API</label>
                    <input type="password" id="api_key" name="api_key" dir="ltr" autocomplete="off" spellcheck="false"
                           placeholder="AIza..." <?php echo $exists ? '' : 'required'; ?>>
                    <?php if ($exists) { ?>
                        <div class="hint">فيه مفتاح محفوظ بالفعل. سيبه فاضي لو مش عايز تغيّره.</div>
                    <?php } ?>
                </div>
                <div class="field">
                    <label for="model">الموديل</label>
                    <input type="text" id="model" name="model" dir="ltr"
                           value="<?php echo e(isset($saved['model']) ? $saved['model'] : 'gemini-2.0-flash'); ?>">
                    <div class="hint">الافتراضي <code>gemini-2.0-flash</code>. لو جوجل قالت إنه مش متاح، جرّب <code>gemini-1.5-flash</code>.</div>
                </div>

                <div class="setup-actions">
                    <button class="btn btn--primary" type="submit" name="action" value="save">حفظ المفتاح</button>
                    <button class="btn btn--ghost" type="submit" name="action" value="test">اختبار الاتصال</button>
                </div>
            </form>

            <?php if ($testResult) { ?>
                <div class="flash flash--<?php echo $testResult['ok'] ? 'success' : 'error'; ?>" role="status">
                    <strong><?php echo $testResult['ok'] ? 'الاتصال ناجح' : 'الاتصال مش ناجح'; ?>:</strong>
                    <?php echo e($testResult['message']); ?>
                </div>
            <?php } ?>

            <?php if ($exists && $savedToken !== '') { ?>
                <div class="setup-card setup-card--token">
                    <h2>لينك التعديل بعدين</h2>
                    <p>احفظ اللينك ده لو حبيت تبدّل المفتاح بعدين. من غيره الصفحة دي مش هتسمح بالتعديل:</p>
                    <code class="setup-token">setup-ai.php?token=<?php echo e($savedToken); ?></code>
                </div>
            <?php } ?>
        <?php } ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
