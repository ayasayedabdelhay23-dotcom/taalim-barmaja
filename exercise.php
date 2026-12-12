<?php
/** حل التمرين وتقييمه (العملية 0.6) */
require_once __DIR__ . '/includes/bootstrap.php';

$user      = current_user();
$lesson_id = isset($_GET['lesson_id']) ? (int) $_GET['lesson_id'] : 0;
$lesson    = $lesson_id ? get_lesson($lesson_id) : null;

if (!$lesson) {
    set_flash('error', 'التمرين مش موجود.');
    redirect('courses.php');
}

$exercises = get_exercises($lesson['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    require_login();

    $score = 0;
    $total = count($exercises);
    foreach ($exercises as $exercise) {
        $key = 'q' . $exercise['id'];
        if (isset($_POST[$key]) && (int) $_POST[$key] === (int) $exercise['correct_option']) {
            $score++;
        }
    }
    $resultId = save_exercise_result($user['id'], $lesson['id'], $score, $total);
    redirect('result.php?id=' . $resultId);
}

$base = ''; $active = 'courses'; $page_title = 'تمرين: ' . $lesson['title'];
require __DIR__ . '/includes/header.php';
?>
<div class="container" style="max-width: 820px;">
    <div class="lesson-hero">
        <div class="breadcrumb"><a href="lesson.php?id=<?php echo (int) $lesson['id']; ?>"><?php echo e($lesson['title']); ?></a> / التمرين</div>
        <h1>تمرين الدرس</h1>
        <div class="lesson-meta"><span><?php echo count($exercises); ?> أسئلة اختيار من متعدد</span><span>النجاح من 60%</span></div>
    </div>

    <?php if (!$exercises) { ?>
        <div class="empty"><h3>مفيش تمرين على الدرس ده لسه</h3><p>ارجعي للدرس أو كمّلي الدرس اللي بعده.</p><a class="btn btn--ghost btn--sm" href="lesson.php?id=<?php echo (int) $lesson['id']; ?>">رجوع للدرس</a></div>
    <?php } else { ?>
        <form method="post" action="exercise.php?lesson_id=<?php echo (int) $lesson['id']; ?>" class="quiz">
            <?php echo csrf_field(); ?>
            <?php foreach ($exercises as $i => $exercise) { ?>
                <div class="quiz__q">
                    <p class="quiz__title"><span class="quiz__num"><?php echo $i + 1; ?></span> <?php echo e($exercise['question']); ?></p>
                    <?php for ($o = 1; $o <= 4; $o++) { $val = $exercise['option_' . $o]; ?>
                        <label class="quiz__opt">
                            <input type="radio" name="q<?php echo (int) $exercise['id']; ?>" value="<?php echo $o; ?>" required>
                            <span><?php echo e($val); ?></span>
                        </label>
                    <?php } ?>
                </div>
            <?php } ?>
            <button class="btn btn--accent" type="submit">سلّمي الإجابات</button>
            <?php if (!$user) { ?><p class="muted" style="margin-top:12px;">لازم تسجّلي دخول عشان نحفظ نتيجتك.</p><?php } ?>
        </form>
    <?php } ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
