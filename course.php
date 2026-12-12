<?php
/** صفحة الكورس: الدروس + الالتحاق (العملية 0.4) */
require_once __DIR__ . '/includes/bootstrap.php';

$user   = current_user();
$id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$course = $id ? get_course($id) : null;

if (!$course) {
    http_response_code(404);
    $base = ''; $active = 'courses'; $page_title = 'الكورس مش موجود';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container"><div class="empty"><h3>الكورس ده مش موجود</h3><p>ممكن اللينك قديم أو الكورس اتشال.</p><a class="btn btn--primary btn--sm" href="courses.php">كل الكورسات</a></div></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll'])) {
    csrf_check();
    require_login();
    enroll($user['id'], $course['id']);
    set_flash('success', 'اتسجلتي في الكورس. ابدأي من الدرس الأول.');
    redirect('course.php?id=' . (int) $course['id']);
}

$lessons  = get_lessons($course['id']);
$modules  = get_modules($course['id']);
$quiz     = get_course_quiz($course['id']);
$quizBest = $user ? best_course_quiz($user['id'], $course['id']) : null;
$progress = course_progress($user ? $user['id'] : null, $course['id']);
$enrolled = $user ? is_enrolled($user['id'], $course['id']) : false;
$done_ids = completed_lesson_ids($user ? $user['id'] : null);
$cert     = $user ? get_certificate($user['id'], $course['id']) : null;
$first    = $lessons ? $lessons[0] : null;

$base = ''; $active = 'courses'; $page_title = $course['name'];
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <div class="lesson-hero">
        <div class="breadcrumb"><a href="index.php">الرئيسية</a> / <a href="courses.php">الكورسات</a> / <?php echo e($course['name']); ?></div>
        <h1><?php echo e($course['name']); ?></h1>
        <div class="lesson-meta">
            <span class="badge<?php echo $course['level'] === 'intermediate' ? ' badge--mid' : ($course['level'] === 'advanced' ? ' badge--adv' : ''); ?>"><?php echo e(level_label($course['level'])); ?></span>
            <span><?php echo count($lessons); ?> درس</span>
            <?php if ($enrolled) { ?><span class="badge badge--done">مسجّلة في الكورس</span><?php } ?>
        </div>
        <p class="hero__lead" style="margin-top: 14px;"><?php echo e($course['description']); ?></p>
        <div class="hero__actions">
            <?php if ($enrolled) { ?>
                <?php if ($first) { ?><a class="btn btn--accent" href="lesson.php?id=<?php echo (int) $first['id']; ?>">ابدأي الدرس الأول</a><?php } ?>
            <?php } elseif ($user) { ?>
                <form method="post" action="course.php?id=<?php echo (int) $course['id']; ?>">
                    <?php echo csrf_field(); ?>
                    <button class="btn btn--accent" type="submit" name="enroll" value="1">التحقي بالكورس</button>
                </form>
            <?php } else { ?>
                <a class="btn btn--accent" href="login.php">سجّلي دخول عشان تلتحقي</a>
            <?php } ?>
            <?php if ($cert) { ?><a class="btn btn--ghost" href="certificate.php?code=<?php echo e($cert['code']); ?>">شهادة إتمام الكورس</a><?php } ?>
        </div>
        <?php if ($enrolled) { ?>
            <div class="progress-bar" style="max-width: 420px;"><span style="width: <?php echo (int) $progress['percent']; ?>%"></span></div>
            <p class="muted" style="margin: 8px 0 0;">خلّصتي <?php echo (int) $progress['done']; ?> من <?php echo (int) $progress['total']; ?> درس (<?php echo (int) $progress['percent']; ?>%).</p>
        <?php } ?>
    </div>
    <div class="lesson-layout">
        <div>
            <h2 style="font-size: 22px; margin-bottom: 16px;">دروس الكورس</h2>
            <?php if ($modules) { ?>
                <?php foreach ($modules as $module) { ?>
                    <div class="module-block">
                        <div class="module-block__head">
                            <h3><?php echo e($module['title']); ?></h3>
                            <p class="muted"><?php echo e($module['summary']); ?></p>
                        </div>
                        <?php foreach ($lessons as $lesson) { ?>
                            <?php if ((int) $lesson['module_id'] !== (int) $module['id']) { continue; } ?>
                            <?php
                            $is_done  = in_array((int) $lesson['id'], $done_ids, true);
                            $best     = best_score($user ? $user['id'] : null, $lesson['id']);
                            $has_ex   = count(get_exercises($lesson['id'])) > 0;
                            $has_code = count(get_code_exercises($lesson['id'])) > 0;
                            ?>
                            <div class="lesson-row">
                                <span class="lesson-row__num"><?php echo (int) $lesson['position']; ?></span>
                                <div class="lesson-row__main">
                                    <a href="lesson.php?id=<?php echo (int) $lesson['id']; ?>"><strong><?php echo e($lesson['title']); ?></strong></a>
                                    <span class="muted"><?php echo e(duration_label($lesson['duration_minutes'])); ?><?php echo $has_ex ? ' · تمرين' : ''; ?><?php echo $has_code ? ' · كود' : ''; ?></span>
                                </div>
                                <div class="lesson-row__side">
                                    <?php if ($is_done) { ?><span class="badge badge--done">تم ✓</span><?php } ?>
                                    <?php if ($best) { ?><span class="badge"><?php echo (int) $best['score']; ?>/<?php echo (int) $best['total']; ?></span><?php } ?>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            <?php } else { ?>
                <div class="lesson-list">
                    <?php foreach ($lessons as $index => $lesson) { ?>
                        <?php
                        $is_done = in_array((int) $lesson['id'], $done_ids, true);
                        $best    = best_score($user ? $user['id'] : null, $lesson['id']);
                        $has_ex  = count(get_exercises($lesson['id'])) > 0;
                        ?>
                        <div class="lesson-row">
                            <span class="lesson-row__num"><?php echo $index + 1; ?></span>
                            <div class="lesson-row__main">
                                <a href="lesson.php?id=<?php echo (int) $lesson['id']; ?>"><strong><?php echo e($lesson['title']); ?></strong></a>
                                <span class="muted"><?php echo e(duration_label($lesson['duration_minutes'])); ?><?php echo $has_ex ? ' · فيه تمرين' : ''; ?></span>
                            </div>
                            <div class="lesson-row__side">
                                <?php if ($is_done) { ?><span class="badge badge--done">تم ✓</span><?php } ?>
                                <?php if ($best) { ?><span class="badge"><?php echo (int) $best['score']; ?>/<?php echo (int) $best['total']; ?></span><?php } ?>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>

            <?php if ($quiz) { ?>
                <div class="quiz-cta">
                    <div>
                        <h3>امتحان آخر الكورس</h3>
                        <p class="muted" style="margin:0;"><?php echo count($quiz); ?> أسئلة على الكورس كله، والنجاح من 60%.</p>
                    </div>
                    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                        <?php if ($quizBest) { ?>
                            <span class="badge badge--done">أفضل نتيجة <?php echo (int) $quizBest['score']; ?>/<?php echo (int) $quizBest['total']; ?></span>
                        <?php } ?>
                        <a class="btn btn--accent btn--sm" href="course-quiz.php?course_id=<?php echo (int) $course['id']; ?>">ابدأي الامتحان</a>
                    </div>
                </div>
            <?php } ?>
            </div>
        </div>
        <aside class="lesson-aside">
            <div class="aside-card">
                <h3>إيه اللي بتحتاجه</h3>
                <ul class="aside-list">
                    <li><span>جهاز عليه بايثون مثبّت</span></li>
                    <li><span>متابعة الدروس بالترتيب</span></li>
                    <li><span>حل تمرين كل درس للتحقق من الفهم</span></li>
                </ul>
                <div class="aside-progress">الكورس بيمنحك شهادة إتمام بعد ما تخلّصي كل الدروس وتنجحي في التمارين.</div>
            </div>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
