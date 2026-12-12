<?php
/** امتحان آخر الكورس */
require_once __DIR__ . '/includes/bootstrap.php';

$user      = current_user();
$course_id = isset($_GET['course_id']) ? (int) $_GET['course_id'] : 0;
$course    = $course_id ? get_course($course_id) : null;

if (!$course) {
    set_flash('error', 'الكورس مش موجود.');
    redirect('courses.php');
}

$questions = get_course_quiz($course['id']);
$result    = null;
$percent   = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    require_login();

    $score = 0;
    foreach ($questions as $question) {
        $key = 'q' . $question['id'];
        if (isset($_POST[$key]) && (int) $_POST[$key] === (int) $question['correct_option']) {
            $score++;
        }
    }
    $total    = count($questions);
    $percent  = $total ? (int) round(($score / $total) * 100) : 0;
    save_course_quiz_result($user['id'], $course['id'], $score, $total);
    $result = array('score' => $score, 'total' => $total, 'percent' => $percent);

    if ($percent >= 60) {
        $cert = issue_certificate($user['id'], $course['id']);
        if ($cert) {
            set_flash('success', 'مبروك! نجحتي في الامتحان وشهادتك جاهزة.');
        } else {
            set_flash('success', 'نجحتي في الامتحان. كمّلي الدروس والتمارين عشان تستحقي الشهادة.');
        }
    }
}

$base = ''; $active = 'courses'; $page_title = 'امتحان: ' . $course['name'];
require __DIR__ . '/includes/header.php';
?>
<div class="container" style="max-width: 860px;">
    <div class="lesson-hero">
        <div class="breadcrumb"><a href="course.php?id=<?php echo (int) $course['id']; ?>"><?php echo e($course['name']); ?></a> / امتحان الكورس</div>
        <h1>امتحان آخر الكورس</h1>
        <div class="lesson-meta">
            <span><?php echo count($questions); ?> أسئلة</span>
            <span>النجاح من 60%</span>
        </div>
    </div>

    <?php if ($result) { ?>
        <div class="account-card" style="margin-bottom: 22px;">
            <h2>نتيجتك</h2>
            <p class="big"><?php echo (int) $result['score']; ?> / <?php echo (int) $result['total']; ?></p>
            <div class="progress-bar"><span style="width: <?php echo (int) $percent; ?>%"></span></div>
            <p class="muted"><?php echo (int) $percent; ?>%</p>
            <p>
                <?php if ($percent >= 60) { ?>
                    <span class="badge badge--done">ناجحة ✓</span>
                <?php } else { ?>
                    <span class="status-pill status-pill--off">محتاجة إعادة</span>
                <?php } ?>
            </p>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <a class="btn btn--ghost btn--sm" href="course-quiz.php?course_id=<?php echo (int) $course['id']; ?>">إعادة الامتحان</a>
                <a class="btn btn--ghost btn--sm" href="course.php?id=<?php echo (int) $course['id']; ?>">رجوع للكورس</a>
            </div>
        </div>
    <?php } ?>

    <?php if ($result) { ?>
        <h2 class="quiz-review__title">مراجعة الإجابات</h2>
        <div class="quiz-review">
            <?php foreach ($questions as $i => $question) { ?>
                <?php
                $given   = isset($_POST['q' . $question['id']]) ? (int) $_POST['q' . $question['id']] : 0;
                $correct = (int) $question['correct_option'];
                $right   = $given === $correct;
                ?>
                <div class="quiz-review__item<?php echo $right ? ' is-right' : ' is-wrong'; ?>">
                    <p class="quiz-review__q"><span class="quiz__num"><?php echo $i + 1; ?></span> <?php echo e($question['question']); ?></p>
                    <p class="quiz-review__line"><strong>إجابتك:</strong> <?php echo $given ? e($question['option_' . $given]) : 'مفيش إجابة'; ?> <?php echo $right ? '<span class="badge badge--done">صح ✓</span>' : '<span class="badge badge--off">غلط</span>'; ?></p>
                    <?php if (!$right) { ?>
                        <p class="quiz-review__line"><strong>الإجابة الصح:</strong> <?php echo e($question['option_' . $correct]); ?></p>
                    <?php } ?>
                    <?php if (!empty($question['explanation'])) { ?>
                        <p class="quiz-review__why"><?php echo e($question['explanation']); ?></p>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    <?php } ?>

    <?php if (!$questions) { ?>
        <div class="empty"><h3>مفيش امتحان على الكورس ده لسه</h3><p>الامتحان بيتضاف أول ما الكورس يكتمل.</p></div>
    <?php } elseif (!$result) { ?>
        <form method="post" action="course-quiz.php?course_id=<?php echo (int) $course['id']; ?>" class="quiz">
            <?php echo csrf_field(); ?>
            <?php foreach ($questions as $i => $question) { ?>
                <div class="quiz__q">
                    <p class="quiz__title"><span class="quiz__num"><?php echo $i + 1; ?></span> <?php echo e($question['question']); ?></p>
                    <?php for ($o = 1; $o <= 4; $o++) { ?>
                        <label class="quiz__opt">
                            <input type="radio" name="q<?php echo (int) $question['id']; ?>" value="<?php echo $o; ?>" required>
                            <span><?php echo e($question['option_' . $o]); ?></span>
                        </label>
                    <?php } ?>
                </div>
            <?php } ?>
            <button class="btn btn--accent" type="submit">سلّمي الامتحان</button>
            <?php if (!$user) { ?><p class="muted" style="margin-top:12px;">لازم تسجّلي دخول عشان نصحح ونحفظ نتيجتك.</p><?php } ?>
        </form>
    <?php } ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
