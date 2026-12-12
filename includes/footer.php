</main>

<footer class="site-footer">
    <div class="container site-footer__inner">
        <div class="site-footer__brand">
            <strong>تعليم برمجة</strong>
            <p>دروس بايثون بالعربي، من أول سطر كود لحد أول مشروع.</p>
        </div>
        <div class="site-footer__links">
            <a href="<?php echo $base; ?>index.php">الرئيسية</a>
            <a href="<?php echo $base; ?>fields.php">المجالات</a>
            <a href="<?php echo $base; ?>courses.php">الكورسات</a>
            <a href="<?php echo $base; ?>languages.php">اللغات</a>
            <a href="<?php echo $base; ?>careers.php">المسارات الوظيفية</a>
            <a href="<?php echo $base; ?>ai-chat.php">المساعد الذكي</a>
            <a href="<?php echo $base; ?>signup.php">حساب جديد</a>
        </div>
        <div class="site-footer__meta">
            <p>© <?php echo date('Y'); ?> <?php echo e(SITE_NAME); ?>، كل الحقوق محفوظة.</p>
            <p class="muted">مشروع تخرّج مبني بـ PHP و MySQL و HTML و CSS.</p>
        </div>
    </div>
</footer>

<?php if (empty($hide_ai_widget)) { ?>
<div class="ai-widget" data-ai-widget>
    <button type="button" class="ai-widget__btn" data-ai-toggle aria-expanded="false"
            aria-controls="ai-widget-panel" aria-label="افتحي المساعد الذكي" title="المساعد الذكي">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 11.5a8.4 8.4 0 0 1-8.5 8.5 9 9 0 0 1-3.8-.8L3 21l1.8-5.2A8.4 8.4 0 0 1 4 11.5 8.5 8.5 0 0 1 12.5 3 8.5 8.5 0 0 1 21 11.5z"></path>
            <path d="M8.5 11.5h.01M12.5 11.5h.01M16.5 11.5h.01"></path>
        </svg>
        <span class="ai-widget__label">المساعد الذكي</span>
    </button>
    <div class="ai-widget__panel" id="ai-widget-panel" hidden data-ai-chat>
        <div class="ai-widget__head">
            <strong>مساعد تعليم برمجة</strong>
            <button type="button" class="ai-widget__close" data-ai-close aria-label="إغلاق">×</button>
        </div>
        <div class="ai-chat__log" data-ai-log>
            <div class="ai-msg ai-msg--bot">
                <p>اسأليني عن أي حاجة في دروس الموقع، وأنا هجاوب من المحتوى نفسه.</p>
            </div>
        </div>
        <form class="ai-chat__form" data-ai-form action="<?php echo $base; ?>ai-ask.php" method="post">
            <?php echo csrf_field(); ?>
            <label class="sr-only" for="ai-widget-question">سؤالك</label>
            <input type="text" id="ai-widget-question" name="question" maxlength="500" autocomplete="off" placeholder="اكتبي سؤالك..." required>
            <button class="btn btn--primary btn--sm" type="submit">إرسال</button>
        </form>
    </div>
</div>
<?php } ?>

<script src="<?php echo $base; ?>assets/js/app.js"></script>
</body>
</html>
