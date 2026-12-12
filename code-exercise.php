<?php
/**
 * تمرين الكود: الطالب يكتب كود، بيتنفّذ فعليًا على السيرفر، وبيتقارن بالنتيجة المتوقعة
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/runner.php';

$user      = current_user();
$lesson_id = isset($_GET['lesson_id']) ? (int) $_GET['lesson_id'] : 0;
$lesson    = $lesson_id ? get_lesson($lesson_id) : null;

if (!$lesson) {
    set_flash('error', 'الدرس مش موجود.');
    redirect('courses.php');
}

$exercises = get_code_exercises($lesson['id']);
$run       = null;   // نتيجة آخر تشغيل
$ranId     = 0;
$passed    = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    require_login();

    $exercise = get_code_exercise((int) ($_POST['exercise_id'] ?? 0));
    if (!$exercise || (int) $exercise['lesson_id'] !== (int) $lesson['id']) {
        set_flash('error', 'التمرين مش موجود.');
        redirect('code-exercise.php?lesson_id=' . (int) $lesson['id']);
    }

    $code = (string) ($_POST['code'] ?? '');
    $run  = run_code($exercise['language'], $code);
    $ranId = (int) $exercise['id'];

    if ($run['ok']) {
        $passed = output_matches($run['output'], $exercise['expected_output']);
        save_code_submission($user['id'], $exercise['id'], $code, $run['output'] . ($run['error'] !== '' ? "\n---\n" . $run['error'] : ''), $passed);

        if ($passed) {
            mark_lesson_complete($user['id'], $lesson['id']);
            set_flash('success', 'الكود اشتغل وطلع نفس النتيجة المطلوبة. الدرس اتسجّل مكتمل.');
        }
    }
}

$base = ''; $active = 'courses'; $page_title = 'تمرين كود: ' . $lesson['title'];
require __DIR__ . '/includes/header.php';
?>
<div class="container" style="max-width: 900px;">
    <div class="lesson-hero">
        <div class="breadcrumb">
            <a href="lesson.php?id=<?php echo (int) $lesson['id']; ?>"><?php echo e($lesson['title']); ?></a> / تمرين كود
        </div>
        <h1>تمرين كود</h1>
        <div class="lesson-meta">
            <span><?php echo count($exercises); ?> تمرين</span>
            <span>الكود بيتنفّذ فعليًا على السيرفر</span>
            <?php if ($user && lesson_code_done($user['id'], $lesson['id'])) { ?><span class="badge badge--done">تم ✓</span><?php } ?>
        </div>
    </div>

    <?php if (!$exercises) { ?>
        <div class="empty">
            <h3>مفيش تمرين كود على الدرس ده</h3>
            <p>ارجعي للدرس أو حلّي تمرين الاختيار من متعدد.</p>
            <a class="btn btn--ghost btn--sm" href="lesson.php?id=<?php echo (int) $lesson['id']; ?>">رجوع للدرس</a>
        </div>
    <?php } else { ?>
        <?php foreach ($exercises as $index => $exercise) { ?>
            <?php
            $done = $user ? code_passed($user['id'], $exercise['id']) : false;
            $codeValue = ($ranId === (int) $exercise['id'] && $run) ? (string) ($_POST['code'] ?? '') : $exercise['starter_code'];
            ?>
            <div class="code-ex">
                <div class="code-ex__head">
                    <span class="quiz__num"><?php echo $index + 1; ?></span>
                    <p><?php echo e($exercise['prompt']); ?></p>
                    <span class="badge<?php echo $done ? ' badge--done' : ''; ?>"><?php echo $done ? 'تم ✓' : strtoupper($exercise['language']); ?></span>
                </div>

                <form method="post" action="code-exercise.php?lesson_id=<?php echo (int) $lesson['id']; ?>">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="exercise_id" value="<?php echo (int) $exercise['id']; ?>">
                    <textarea class="code-input" name="code" spellcheck="false" dir="ltr"><?php echo e($codeValue); ?></textarea>
                    <div class="code-ex__actions">
                        <button class="btn btn--accent btn--sm" type="submit">شغّل الكود</button>
                        <span class="muted">النتيجة المتوقعة: <code dir="ltr"><?php echo e($exercise['expected_output']); ?></code></span>
                    </div>
                </form>

                <?php if ($ranId === (int) $exercise['id'] && $run) { ?>
                    <?php if (!$run['ok']) { ?>
                        <div class="run-box run-box--err">
                            <strong>مش ممكن التشغيل:</strong> <?php echo e($run['error']); ?>
                        </div>
                    <?php } else { ?>
                        <div class="run-box <?php echo $passed ? 'run-box--ok' : 'run-box--warn'; ?>">
                            <div class="run-box__head">
                                <strong><?php echo $passed ? 'النتيجة صح ✓' : 'النتيجة مش مطابقة'; ?></strong>
                                <span class="muted"><?php echo e($run['seconds']); ?> ثانية</span>
                            </div>
                            <pre class="run-output" dir="ltr"><?php echo e($run['output'] !== '' ? $run['output'] : '(مفيش مخرجات)'); ?></pre>
                            <?php if ($run['error'] !== '') { ?>
                                <pre class="run-error" dir="ltr"><?php echo e($run['error']); ?></pre>
                            <?php } ?>
                        </div>
                    <?php } ?>
                <?php } ?>
            </div>
        <?php } ?>

        <p class="muted" style="margin-top: 18px; font-size: 14px;">
            التشغيل بيتحدد بمهلة زمنية قصيرة، والكود بيشتغل في مجلد مؤقت بيتشال بعد كل محاولة.
        </p>
    <?php } ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
