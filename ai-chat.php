<?php
/** صفحة المساعد الذكي */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/ai.php';

$base = ''; $active = 'ai'; $page_title = 'المساعد الذكي';
$hide_ai_widget = true; // الصفحة نفسها شات، مش محتاجة الويدجت
require __DIR__ . '/includes/header.php';
?>
<div class="container container--narrow">
    <div class="ai-page">
        <div class="ai-page__head">
            <span class="ai-page__badge">مساعد الموقع</span>
            <h1>اسألي أي سؤال عن محتوى الكورسات</h1>
            <p class="muted">المساعد بيجاوب من دروس الموقع نفسها. لو الموضوع مش موجود في الكورسات، هيقولك بصراحة.</p>
        </div>

        <?php if (!ai_is_configured() && is_admin()) { ?>
            <div class="ai-notice" role="status">
                المساعد شغال من محتوى الموقع. مفتاح Gemini (الطبقة التانية) لسه مش متضاف في
                <code>includes/ai-config.php</code>؛ أول ما يتضاف هتشتغل الإجابات اللي بتحتاج موديل.
            </div>
        <?php } ?>

        <div class="ai-chat" data-ai-chat>
            <div class="ai-chat__log" data-ai-log>
                <div class="ai-msg ai-msg--bot">
                    <p>أهلاً! أنا مساعد تعليم برمجة. اسأليني عن أي حاجة في دروس الموقع، زي «إيه هو المتغير في بايثون؟» أو «إزاي أعمل جدول في Excel؟».</p>
                </div>
            </div>

            <form class="ai-chat__form" data-ai-form action="ai-ask.php" method="post">
                <?php echo csrf_field(); ?>
                <label class="sr-only" for="ai-question">سؤالك</label>
                <input type="text" id="ai-question" name="question" maxlength="500" autocomplete="off"
                       placeholder="اكتبي سؤالك هنا..." required>
                <button class="btn btn--primary" type="submit">اسألي</button>
            </form>
            <p class="ai-chat__hint muted">
                المساعد ده للأسئلة عن الكورسات ومجالات الموقع بس (برمجة، مايكروسوفت، إدخال بيانات، شبكات، دعم فني).
                الأسئلة اللي بتحتاج موديل خارجي محدودة بـ ٨ أسئلة كل ١٠ دقايق.
            </p>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
