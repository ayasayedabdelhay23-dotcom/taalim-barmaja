<?php
/** لوحة مسؤول الموقع: إحصائيات + إدارة الكورسات (العملية 0.2) */
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin('../login.php');

// حفظ كورس (إضافة أو تعديل)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_course'])) {
    csrf_check();
    $cid   = (int) (isset($_POST['course_id']) ? $_POST['course_id'] : 0);
    $name  = trim(isset($_POST['name']) ? $_POST['name'] : '');
    $desc  = trim(isset($_POST['description']) ? $_POST['description'] : '');
    $level = isset($_POST['level']) ? $_POST['level'] : 'beginner';
    $fieldId = (int) (isset($_POST['field_id']) ? $_POST['field_id'] : 0);

    if ($name !== '' && $desc !== '' && in_array($level, array('beginner', 'intermediate', 'advanced'), true)) {
        if ($cid) {
            $stmt = db()->prepare('UPDATE courses SET name = ?, description = ?, level = ?, field_id = ? WHERE id = ?');
            $stmt->execute(array($name, $desc, $level, $fieldId ? $fieldId : null, $cid));
            set_flash('success', 'الكورس اتحدّث.');
        } else {
            $stmt = db()->prepare('INSERT INTO courses (field_id, name, description, level, is_published, created_at) VALUES (?, ?, ?, ?, 1, ?)');
            $stmt->execute(array($fieldId ? $fieldId : null, $name, $desc, $level, date('Y-m-d H:i:s')));
            set_flash('success', 'الكورس الجديد اتضاف.');
        }
    } else {
        set_flash('error', 'املأي اسم الكورس والوصف.');
    }
    redirect('index.php');
}

// حذف كورس
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_course'])) {
    csrf_check();
    $stmt = db()->prepare('DELETE FROM courses WHERE id = ?');
    $stmt->execute(array((int) $_POST['delete_course']));
    set_flash('success', 'الكورس اتحذف مع دروسه.');
    redirect('index.php');
}

$edit   = null;
if (isset($_GET['edit'])) {
    $edit = get_course((int) $_GET['edit'], false);
}

$courses  = get_courses(false);
$students = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$lessonsN = (int) db()->query('SELECT COUNT(*) FROM lessons')->fetchColumn();
$enrollN  = (int) db()->query('SELECT COUNT(*) FROM enrollments')->fetchColumn();
$attempts = (int) db()->query('SELECT COUNT(*) FROM exercise_results')->fetchColumn();
$certsN   = (int) db()->query('SELECT COUNT(*) FROM certificates')->fetchColumn();
$byCourse = db()->query('SELECT c.name, (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS en,
                         (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS ls
                         FROM courses c ORDER BY c.id')->fetchAll();

$base = '../'; $active = 'admin'; $page_title = 'لوحة الإدارة';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="admin-head">
        <div>
            <h1>لوحة الإدارة</h1>
            <p>إدارة الكورسات والدروس والمستخدمين، وتقارير استخدام الموقع.</p>
        </div>
        <a class="btn btn--ghost btn--sm" href="fields.php">إدارة المجالات</a>
        <a class="btn btn--ghost btn--sm" href="lessons.php">إدارة الدروس</a>
        <a class="btn btn--ghost btn--sm" href="users.php">إدارة المستخدمين</a>
        <a class="btn btn--ghost btn--sm" href="messages.php">رسايل الموقع</a>
        <a class="btn btn--ghost btn--sm" href="ai-gaps.php">أسئلة المساعد الذكي</a>
        <a class="btn btn--ghost btn--sm" href="faq.php">أسئلة الموقع والفهرس</a>
        <a class="btn btn--ghost btn--sm" href="videos.php">فحص فيديوهات الدروس</a>
        <a class="btn btn--ghost btn--sm" href="export.php?format=print">تصدير التقرير</a>
    </div>

    <div class="stat-grid">
        <div class="stat-card"><span class="stat-card__num"><?php echo count($courses); ?></span><span class="stat-card__label">كورس</span></div>
        <div class="stat-card"><span class="stat-card__num"><?php echo $lessonsN; ?></span><span class="stat-card__label">درس</span></div>
        <div class="stat-card"><span class="stat-card__num"><?php echo $students; ?></span><span class="stat-card__label">طالب</span></div>
        <div class="stat-card"><span class="stat-card__num"><?php echo $enrollN; ?></span><span class="stat-card__label">التحاق بكورس</span></div>
        <div class="stat-card"><span class="stat-card__num"><?php echo $attempts; ?></span><span class="stat-card__label">تمرين محلول</span></div>
        <div class="stat-card"><span class="stat-card__num"><?php echo $certsN; ?></span><span class="stat-card__label">شهادة صادرة</span></div>
    </div>

    <div class="panel">
        <div class="panel__head"><h2>الكورسات</h2><span class="muted"><?php echo count($courses); ?> كورس</span></div>
        <table class="table">
            <thead><tr><th>#</th><th>اسم الكورس</th><th class="table__hide-sm">المستوى</th><th class="table__hide-sm">الدروس</th><th class="table__hide-sm">ملتحقين</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($courses as $course) { ?>
                <tr>
                    <td><?php echo (int) $course['id']; ?></td>
                    <td class="table__title"><?php echo e($course['name']); ?></td>
                    <td class="table__hide-sm"><?php echo e(level_label($course['level'])); ?></td>
                    <td class="table__hide-sm"><?php echo (int) $course['lessons_count']; ?></td>
                    <td class="table__hide-sm"><?php
                        foreach ($byCourse as $row) { if ($row['name'] === $course['name']) { echo (int) $row['en']; } }
                    ?></td>
                    <td>
                        <div class="table__actions">
                            <a class="link-btn" href="lessons.php?course_id=<?php echo (int) $course['id']; ?>">الدروس</a>
                            <a class="link-btn" href="index.php?edit=<?php echo (int) $course['id']; ?>">تعديل</a>
                            <form method="post" action="index.php" onsubmit="return confirm('حذف الكورس ودروسه؟');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="delete_course" value="<?php echo (int) $course['id']; ?>">
                                <button class="link-btn link-btn--danger" type="submit">حذف</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <div class="panel">
        <div class="panel__head"><h2><?php echo $edit ? 'تعديل كورس' : 'إضافة كورس جديد'; ?></h2></div>
        <form class="admin-form" method="post" action="index.php">
            <?php echo csrf_field(); ?>
            <?php if ($edit) { ?><input type="hidden" name="course_id" value="<?php echo (int) $edit['id']; ?>"><?php } ?>
            <div class="field">
                <label for="name">اسم الكورس</label>
                <input type="text" id="name" name="name" value="<?php echo $edit ? e($edit['name']) : ''; ?>" required>
            </div>
            <div class="field">
                <label for="description">الوصف</label>
                <input type="text" id="description" name="description" value="<?php echo $edit ? e($edit['description']) : ''; ?>" required>
            </div>
            <div class="field">
                <label for="field_id">المجال</label>
                <select id="field_id" name="field_id">
                    <option value="0">بدون مجال</option>
                    <?php foreach (get_fields(false) as $f) { ?>
                        <option value="<?php echo (int) $f['id']; ?>"<?php echo ($edit && (int) $edit['field_id'] === (int) $f['id']) ? ' selected' : ''; ?>><?php echo e($f['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="field">
                <label for="level">المستوى</label>
                <select id="level" name="level">
                    <option value="beginner"<?php echo ($edit && $edit['level'] === 'beginner') ? ' selected' : ''; ?>>مبتدئ</option>
                    <option value="intermediate"<?php echo ($edit && $edit['level'] === 'intermediate') ? ' selected' : ''; ?>>متوسط</option>
                    <option value="advanced"<?php echo ($edit && $edit['level'] === 'advanced') ? ' selected' : ''; ?>>متقدّم</option>
                </select>
            </div>
            <div class="form-actions">
                <button class="btn btn--primary" type="submit" name="save_course" value="1"><?php echo $edit ? 'حفظ التعديلات' : 'إضافة الكورس'; ?></button>
                <?php if ($edit) { ?><a class="btn btn--ghost" href="index.php">إلغاء</a><?php } ?>
            </div>
        </form>
    </div>

    <div class="panel">
        <div class="panel__head"><h2>تقرير الاستخدام</h2><span class="muted">حسب الكورس</span></div>
        <table class="table">
            <thead><tr><th>الكورس</th><th>عدد الدروس</th><th>عدد الملتحقين</th></tr></thead>
            <tbody>
            <?php foreach ($byCourse as $row) { ?>
                <tr><td class="table__title"><?php echo e($row['name']); ?></td><td><?php echo (int) $row['ls']; ?></td><td><?php echo (int) $row['en']; ?></td></tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
