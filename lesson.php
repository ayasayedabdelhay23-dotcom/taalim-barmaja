<?php
/** صفحة الدرس: المحتوى + الفيديو + التمرين (العمليات 0.5 و0.6) */
require_once __DIR__ . '/includes/bootstrap.php';

$user   = current_user();
$id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$lesson = $id ? get_lesson($id) : null;

if (!$lesson) {
    http_response_code(404);
    $base = ''; $active = 'courses'; $page_title = 'الدرس مش موجود';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container"><div class="empty"><h3>الدرس ده مش موجود</h3><p>ممكن اللينك قديم أو الدرس اتشال.</p><a class="btn btn--primary btn--sm" href="courses.php">كل الكورسات</a></div></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete'])) {
    csrf_check();
    require_login();
    mark_lesson_complete($user['id'], $lesson['id']);
    set_flash('success', 'تمام! الدرس اتسجّل إنك خلّصتيه.');
    redirect('lesson.php?id=' . (int) $lesson['id']);
}

$lessons   = get_lessons($lesson['course_id']);
$done_ids  = completed_lesson_ids($user ? $user['id'] : null);
$is_done   = in_array((int) $lesson['id'], $done_ids, true);
$exercises = get_exercises($lesson['id']);
$objectives = array();
if (!empty($lesson['objectives'])) {
    $decoded = json_decode($lesson['objectives'], true);
    if (is_array($decoded)) {
        $objectives = $decoded;
    }
}
$best      = best_score($user ? $user['id'] : null, $lesson['id']);

$prev = null; $next = null;
foreach ($lessons as $index => $item) {
    if ((int) $item['id'] === (int) $lesson['id']) {
        $prev = isset($lessons[$index - 1]) ? $lessons[$index - 1] : null;
        $next = isset($lessons[$index + 1]) ? $lessons[$index + 1] : null;
        break;
    }
}

$base = ''; $active = 'courses'; $page_title = $lesson['title'];
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <div class="lesson-hero">
        <div class="breadcrumb">
            <a href="index.php">الرئيسية</a> /
            <a href="courses.php">الكورسات</a> /
            <a href="course.php?id=<?php echo (int) $lesson['course_id']; ?>"><?php echo e($lesson['course_name']); ?></a> /
            الدرس <?php echo (int) $lesson['position']; ?>
        </div>
        <h1><?php echo e($lesson['title']); ?></h1>
        <div class="lesson-meta">
            <span class="badge<?php echo $lesson['course_level'] === 'intermediate' ? ' badge--mid' : ''; ?>"><?php echo e(level_label($lesson['course_level'])); ?></span>
            <span>⏱ <?php echo e(duration_label($lesson['duration_minutes'])); ?></span>
            <?php if ($exercises) { ?><span>📝 <?php echo count($exercises); ?> سؤال تمرين</span><?php } ?>
            <?php if ($is_done) { ?><span class="badge badge--done">تم ✓</span><?php } ?>
        </div>
    </div>
    <div class="lesson-layout">
        <article class="prose">
            <?php if (!empty($lesson['youtube_id'])) { ?>
                <div class="video-box">
                    <p class="muted" style="margin:0 0 10px;">شرح الدرس بالفيديو:</p>
                    <div class="video-embed">
                        <iframe src="https://www.youtube-nocookie.com/embed/<?php echo e($lesson['youtube_id']); ?>"
                                title="فيديو شرح: <?php echo e($lesson['title']); ?>"
                                width="560" height="315" allowfullscreen
                                allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; web-share"
                                referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    </div>
                </div>
            <?php } ?>
            <?php if (!empty($lesson['video_path'])) { ?>
                <div class="video-box">
                    <p class="muted" style="margin:0 0 10px;">شرح الدرس بالفيديو:</p>
                    <?php if ($user && (is_admin() || is_enrolled($user['id'], $lesson['course_id']))) { ?>
                        <video class="video-player" controls preload="metadata" src="video.php?id=<?php echo (int) $lesson['id']; ?>"></video>
                    <?php } else { ?>
                        <p class="muted" style="margin:0;">الفيديو متاح للمسجلين في الكورس. <a href="login.php">سجّلي دخول</a> أو <a href="course.php?id=<?php echo (int) $lesson['course_id']; ?>">التحقي بالكورس</a>.</p>
                    <?php } ?>
                </div>
            <?php } elseif (!empty($lesson['video_url'])) { ?>
                <div class="video-box">
                    <p class="muted" style="margin:0 0 8px;">شرح الدرس بالفيديو:</p>
                    <a class="btn btn--ghost btn--sm" href="<?php echo e($lesson['video_url']); ?>" target="_blank" rel="noopener">شغّل الفيديو</a>
                </div>
            <?php } ?>
            <?php if ($objectives) { ?>
                <div class="objectives">
                    <h2 class="objectives__title">في نهاية الدرس هتكون قادرة على</h2>
                    <ul>
                        <?php foreach ($objectives as $objective) { ?>
                            <li><?php echo e($objective); ?></li>
                        <?php } ?>
                    </ul>
                </div>
            <?php } ?>
            <?php echo $lesson['body']; ?>
            <?php if (!empty($lesson['example_code'])) { ?>
                <?php if (example_is_code($lesson['example_code'])) { ?>
                    <div class="code-block">
                        <div class="code-block__head">
                            <span>مثال عملي</span>
                            <span class="code-block__hint">جرّبيه في صفحة تمارين الكود</span>
                        </div>
                        <pre><code id="example-code" dir="ltr"><?php echo code_esc($lesson['example_code']); ?></code></pre>
                    </div>
                <?php } else { ?>
                    <div class="example-steps">
                        <h2 class="example-steps__title">مثال عملي خطوة بخطوة</h2>
                        <?php foreach (preg_split('/\n\s*\n/', trim($lesson['example_code'])) as $para) { ?>
                            <p><?php echo steps_html($para); ?></p>
                        <?php } ?>
                    </div>
                <?php } ?>
            <?php } ?>
            <?php if (!empty($lesson['exercise_text'])) { ?>
                <div class="exercise-box">
                    <h2 class="exercise-box__title">تمرين الدرس</h2>
                    <?php foreach (preg_split('/\n\s*\n/', trim($lesson['exercise_text'])) as $para) { ?>
                        <p><?php echo steps_html($para); ?></p>
                    <?php } ?>
                </div>
            <?php } ?>
            <div class="lesson-actions">
                <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                    <?php if ($is_done) { ?>
                        <span class="done-flag">✓ خلّصتي الدرس ده</span>
                    <?php } elseif ($user) { ?>
                        <form method="post" action="lesson.php?id=<?php echo (int) $lesson['id']; ?>">
                            <?php echo csrf_field(); ?>
                            <button class="btn btn--accent" type="submit" name="complete" value="1">علّم الدرس كـ مكتمل</button>
                        </form>
                    <?php } else { ?>
                        <a class="btn btn--accent" href="login.php">سجّلي دخول عشان تحفظي تقدمك</a>
                    <?php } ?>
                    <?php if ($exercises) { ?>
                        <a class="btn btn--primary" href="exercise.php?lesson_id=<?php echo (int) $lesson['id']; ?>"><?php echo $best ? 'أعيدي التمرين' : 'حل التمرين'; ?></a>
                    <?php } ?>
                    <?php $codeExercises = get_code_exercises($lesson['id']); ?>
                    <?php if ($codeExercises) { ?>
                        <a class="btn btn--primary" href="code-exercise.php?lesson_id=<?php echo (int) $lesson['id']; ?>">اكتبي كود</a>
                    <?php } ?>
                </div>
                <div class="lesson-pager">
                    <?php if ($prev) { ?>
                        <a class="pager-link" href="lesson.php?id=<?php echo (int) $prev['id']; ?>"><span>الدرس السابق →</span><strong><?php echo e($prev['title']); ?></strong></a>
                    <?php } ?>
                    <?php if ($next) { ?>
                        <a class="pager-link" href="lesson.php?id=<?php echo (int) $next['id']; ?>"><span>← الدرس التالي</span><strong><?php echo e($next['title']); ?></strong></a>
                    <?php } ?>
                </div>
            </div>
        </article>
        <aside class="lesson-aside">
            <div class="aside-card">
                <h3>دروس الكورس</h3>
                <ul class="aside-list">
                    <?php foreach ($lessons as $item) { ?>
                        <li>
                            <a class="<?php echo (int) $item['id'] === (int) $lesson['id'] ? 'is-current' : ''; ?>" href="lesson.php?id=<?php echo (int) $item['id']; ?>">
                                <span class="idx"><?php echo str_pad((string) $item['position'], 2, '0', STR_PAD_LEFT); ?></span>
                                <span><?php echo e($item['title']); ?></span>
                            </a>
                        </li>
                    <?php } ?>
                </ul>
                <?php if ($user) { $p = course_progress($user['id'], $lesson['course_id']); ?>
                    <div class="aside-progress">خلّصتي <?php echo (int) $p['done']; ?> من <?php echo (int) $p['total']; ?> درس في الكورس</div>
                <?php } ?>
            </div>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
