<?php
/** عن الموقع */
require_once __DIR__ . '/includes/bootstrap.php';

$fields  = get_fields();
$courses = get_courses();
$lessons = get_lessons();

$base = ''; $active = 'about'; $page_title = 'عن الموقع';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <div class="lesson-hero">
        <h1>عن الموقع</h1>
        <p class="hero__lead" style="margin-top: 14px;">منصة عربية لتعلّم البرمجة من الصفر، بترتيب واضح: مجال، كورس، درس، تمرين، وشهادة.</p>
    </div>

    <div class="prose" style="max-width: 760px;">
        <h2>ليه الموقع ده موجود؟</h2>
        <p>اللي بيبدأ يتعلم برمجة بيلاقي مشكلتين: مش عارف يبدأ منين، وبيتشتت بين مصادر كتير. الموقع بيحل الاتنين: كل مجال له مسار مرتب، والدروس بتتابع بعضها بالترتيب.</p>

        <h2>إيه اللي بيميزه؟</h2>
        <ul>
            <li>كل مجال صفحة مستقلة فيها دروسه الحقيقية، مش مجرد أسماء.</li>
            <li>كل درس فيه شرح وكود وتمرين، ومش بتنتقلي للي بعده غير لما تفهمه.</li>
            <li>تقدّمك محفوظ في حسابك، والتمارين بتتصحح تلقائيًا.</li>
            <li>في آخر كل كورس شهادة إتمام بكود.</li>
        </ul>

        <h2>الأرقام</h2>
        <div class="stat-grid" style="margin: 18px 0 24px;">
            <div class="stat-card"><span class="stat-card__num"><?php echo count($fields); ?></span><span class="stat-card__label">مجال</span></div>
            <div class="stat-card"><span class="stat-card__num"><?php echo count($courses); ?></span><span class="stat-card__label">كورس</span></div>
            <div class="stat-card"><span class="stat-card__num"><?php echo count($lessons); ?></span><span class="stat-card__label">درس</span></div>
            <div class="stat-card"><span class="stat-card__num"><?php echo count(get_languages()); ?></span><span class="stat-card__label">لغة في المرجع</span></div>
        </div>

        <h2>إزاي بيتم بناؤه؟</h2>
        <p>الموقع نفسه مشروع تعلّم: مبني بـ PHP و MySQL و HTML و CSS، بجلسات دخول آمنة، وكلمات سر متشفّرة، وحماية من CSRF و SQL Injection. مفيش أي مكتبات خارجية.</p>

        <blockquote>أحسن طريقة تتعلم برمجة إنك تبدأ وتكمّل، مش إنك تختار اللغة المثالية.</blockquote>

        <p><a class="btn btn--accent btn--sm" href="fields.php">ابدأ من المجالات</a>
           <a class="btn btn--ghost btn--sm" href="contact.php">تواصل معانا</a></p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
