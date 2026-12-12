<?php
/** إدارة تمارين الكود لكل درس */
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin('../login.php');

$lesson_id = isset($_GET['lesson_id']) ? (int) $_GET['lesson_id'] : 0;
$lesson    = $lesson_id ? get_lesson($lesson_id, false) : null;

if (!$lesson) {
    set_flash('error', 'اختاري درس الأول.');
    redirect('lessons.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_code_exercise'])) {
    csrf_check();
    $eid      = (int) ($_POST['exercise_id'] ?? 0);
    $prompt   = trim($_POST['prompt'] ?? '');
    $language = ($_POST['language'] ?? 'python') === 'php' ? 'php' : 'python';
    $starter  = (string) ($_POST['starter_code'] ?? '');
    $expected = trim($_POST['expected_output'] ?? '');
    $position = (int) ($_POST['position'] ?? 1);

    if ($prompt === '' || $expected === '') {
        set_flash('error', 'اكتبي نص التمرين والنتيجة المتوقعة.');
        redirect('code-exercises.php?lesson_id=' . $lesson_id);
    }

    if ($eid) {
        $stmt = db()->prepare('UPDATE code_exercises SET prompt = ?, language = ?, starter_code = ?, expected_output = ?, position = ? WHERE id = ?');
        $stmt->execute(array($prompt, $language, $starter, $expected, $position, $eid));
        set_flash('success', 'التمرين اتحدّث.');
    } else {
        $stmt = db()->prepare('INSERT INTO code_exercises (lesson_id, prompt, language, starter_code, expected_output, position) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute(array($lesson_id, $prompt, $language, $starter, $expected, $position));
        set_flash('success', 'التمرين اتضاف.');
    }
    redirect('code-exercises.php?lesson_id=' . $lesson_id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_exercise'])) {
    csrf_check();
    $stmt = db()->prepare('DELETE FROM code_exercises WHERE id = ?');
    $stmt->execute(array((int) $_POST['delete_exercise']));
    set_flash('success', 'التمرين اتحذف.');
    redirect('code-exercises.php?lesson_id=' . $lesson_id);
}

$edit      = isset($_GET['edit']) ? get_code_exercise((int) $_GET['edit']) : null;
$exercises = get_code_exercises($lesson_id);

$base = '../'; $active = 'admin'; $page_title = 'تمارين الكود';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="admin-head">
        <div>
            <h1>تمارين الكود</h1>
            <p><?php echo e($lesson['title']); ?> · <?php echo count($exercises); ?> تمرين</p>
        </div>
        <a class="btn btn--ghost btn--sm" href="lessons.php?course_id=<?php echo (int) $lesson['course_id']; ?>">رجوع للدروس</a>
    </div>

    <div class="panel">
        <div class="panel__head"><h2>التمارين</h2></div>
        <?php if (!$exercises) { ?>
            <div style="padding: 22px;"><p class="muted" style="margin:0;">مفيش تمارين كود على الدرس ده.</p></div>
        <?php } else { ?>
            <table class="table">
                <thead><tr><th>#</th><th>التمرين</th><th class="table__hide-sm">اللغة</th><th class="table__hide-sm">المخرجات المتوقعة</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($exercises as $exercise) { ?>
                    <tr>
                        <td><?php echo (int) $exercise['position']; ?></td>
                        <td class="table__title"><?php echo e($exercise['prompt']); ?></td>
                        <td class="table__hide-sm" dir="ltr"><?php echo e($exercise['language']); ?></td>
                        <td class="table__hide-sm" dir="ltr"><code><?php echo e($exercise['expected_output']); ?></code></td>
                        <td>
                            <div class="table__actions">
                                <a class="link-btn" href="code-exercises.php?lesson_id=<?php echo (int) $lesson_id; ?>&edit=<?php echo (int) $exercise['id']; ?>">تعديل</a>
                                <form method="post" action="code-exercises.php?lesson_id=<?php echo (int) $lesson_id; ?>" onsubmit="return confirm('حذف التمرين؟');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="delete_exercise" value="<?php echo (int) $exercise['id']; ?>">
                                    <button class="link-btn link-btn--danger" type="submit">حذف</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        <?php } ?>
    </div>

    <div class="panel">
        <div class="panel__head"><h2><?php echo $edit ? 'تعديل تمرين' : 'إضافة تمرين'; ?></h2></div>
        <form class="admin-form" method="post" action="code-exercises.php?lesson_id=<?php echo (int) $lesson_id; ?>">
            <?php echo csrf_field(); ?>
            <?php if ($edit) { ?><input type="hidden" name="exercise_id" value="<?php echo (int) $edit['id']; ?>"><?php } ?>

            <div class="field">
                <label for="prompt">نص التمرين</label>
                <input type="text" id="prompt" name="prompt" value="<?php echo $edit ? e($edit['prompt']) : ''; ?>" required>
            </div>

            <div class="form-row">
                <div class="field">
                    <label for="language">اللغة</label>
                    <select id="language" name="language">
                        <option value="python"<?php echo ($edit && $edit['language'] === 'python') ? ' selected' : ''; ?>>Python</option>
                        <option value="php"<?php echo ($edit && $edit['language'] === 'php') ? ' selected' : ''; ?>>PHP</option>
                    </select>
                </div>
                <div class="field">
                    <label for="position">الترتيب</label>
                    <input type="number" id="position" name="position" min="1" value="<?php echo $edit ? (int) $edit['position'] : count($exercises) + 1; ?>">
                </div>
            </div>

            <div class="field">
                <label for="starter_code">الكود الابتدائي</label>
                <textarea id="starter_code" name="starter_code" dir="ltr" style="min-height: 140px; font-family: monospace;"><?php echo $edit ? e($edit['starter_code']) : "print(\"مرحبا\")"; ?></textarea>
            </div>

            <div class="field">
                <label for="expected_output">المخرجات المتوقعة</label>
                <input type="text" id="expected_output" name="expected_output" value="<?php echo $edit ? e($edit['expected_output']) : ''; ?>" dir="ltr" required>
                <div class="hint">بتتقارن مع مخرجات الكود بعد التنفيذ، من غير حساسية للمسافات في آخر السطر.</div>
            </div>

            <div class="form-actions">
                <button class="btn btn--primary" type="submit" name="save_code_exercise" value="1"><?php echo $edit ? 'حفظ التعديلات' : 'إضافة التمرين'; ?></button>
                <?php if ($edit) { ?><a class="btn btn--ghost" href="code-exercises.php?lesson_id=<?php echo (int) $lesson_id; ?>">إلغاء</a><?php } ?>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
