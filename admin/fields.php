<?php
/** إدارة مجالات البرمجة */
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin('../login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_field'])) {
    csrf_check();
    $fid   = (int) ($_POST['field_id'] ?? 0);
    $name  = trim($_POST['name'] ?? '');
    $slug  = trim($_POST['slug'] ?? '');
    $tag   = trim($_POST['tagline'] ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $icon  = trim($_POST['icon'] ?? '');
    $pos   = (int) ($_POST['position'] ?? 1);
    $pub   = isset($_POST['is_published']) ? 1 : 0;

    if ($slug === '' && $name !== '') {
        $slug = 'field-' . substr(md5($name . microtime()), 0, 6);
    }
    if (!preg_match('/^[a-z0-9\-]{2,80}$/', $slug)) {
        set_flash('error', 'الـ slug لازم حروف إنجليزي صغيرة وأرقام وشرطات بس.');
        redirect('fields.php');
    }
    if ($name === '' || $tag === '' || $desc === '') {
        set_flash('error', 'املأي الاسم والوصف المختصر والوصف.');
        redirect('fields.php');
    }

    if ($fid) {
        $stmt = db()->prepare('UPDATE fields SET name = ?, slug = ?, tagline = ?, description = ?, icon = ?, position = ?, is_published = ? WHERE id = ?');
        $stmt->execute(array($name, $slug, $tag, $desc, $icon, $pos, $pub, $fid));
        set_flash('success', 'المجال اتحدّث.');
    } else {
        $stmt = db()->prepare('INSERT INTO fields (name, slug, tagline, description, icon, position, is_published, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute(array($name, $slug, $tag, $desc, $icon, $pos, $pub, date('Y-m-d H:i:s')));
        set_flash('success', 'المجال الجديد اتضاف.');
    }
    redirect('fields.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_field'])) {
    csrf_check();
    $stmt = db()->prepare('DELETE FROM fields WHERE id = ?');
    $stmt->execute(array((int) $_POST['delete_field']));
    set_flash('success', 'المجال اتحذف.');
    redirect('fields.php');
}

$edit   = isset($_GET['edit']) ? get_field((int) $_GET['edit']) : null;
$fields = get_fields(false);

$base = '../'; $active = 'admin'; $page_title = 'إدارة المجالات';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="admin-head">
        <div><h1>مجالات البرمجة</h1><p><?php echo count($fields); ?> مجال في الكتالوج.</p></div>
        <a class="btn btn--ghost btn--sm" href="index.php">رجوع للكورسات</a>
    </div>

    <div class="panel">
        <div class="panel__head"><h2>المجالات</h2></div>
        <table class="table">
            <thead><tr><th>#</th><th>المجال</th><th class="table__hide-sm">slug</th><th class="table__hide-sm">كورسات</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($fields as $field) { ?>
                <tr>
                    <td><?php echo (int) $field['position']; ?></td>
                    <td class="table__title"><a href="../field.php?slug=<?php echo e($field['slug']); ?>"><?php echo e($field['name']); ?></a></td>
                    <td class="table__hide-sm" dir="ltr"><?php echo e($field['slug']); ?></td>
                    <td class="table__hide-sm"><?php echo (int) $field['courses_count']; ?></td>
                    <td><span class="status-pill status-pill--<?php echo (int) $field['is_published'] === 1 ? 'on' : 'off'; ?>"><?php echo (int) $field['is_published'] === 1 ? 'منشور' : 'مسودة'; ?></span></td>
                    <td>
                        <div class="table__actions">
                            <a class="link-btn" href="fields.php?edit=<?php echo (int) $field['id']; ?>">تعديل</a>
                            <form method="post" action="fields.php" onsubmit="return confirm('حذف المجال؟ الكورسات هتفضل موجودة من غير مجال.');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="delete_field" value="<?php echo (int) $field['id']; ?>">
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
        <div class="panel__head"><h2><?php echo $edit ? 'تعديل مجال' : 'إضافة مجال'; ?></h2></div>
        <form class="admin-form" method="post" action="fields.php">
            <?php echo csrf_field(); ?>
            <?php if ($edit) { ?><input type="hidden" name="field_id" value="<?php echo (int) $edit['id']; ?>"><?php } ?>
            <div class="form-row">
                <div class="field">
                    <label for="name">اسم المجال</label>
                    <input type="text" id="name" name="name" value="<?php echo $edit ? e($edit['name']) : ''; ?>" required>
                </div>
                <div class="field">
                    <label for="slug">slug (لينك المجال)</label>
                    <input type="text" id="slug" name="slug" value="<?php echo $edit ? e($edit['slug']) : ''; ?>" dir="ltr" placeholder="data-science">
                </div>
            </div>
            <div class="field">
                <label for="tagline">وصف مختصر</label>
                <input type="text" id="tagline" name="tagline" value="<?php echo $edit ? e($edit['tagline']) : ''; ?>" required>
            </div>
            <div class="field">
                <label for="description">الوصف</label>
                <input type="text" id="description" name="description" value="<?php echo $edit ? e($edit['description']) : ''; ?>" required>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="icon">أيقونة (نص قصير)</label>
                    <input type="text" id="icon" name="icon" value="<?php echo $edit ? e($edit['icon']) : ''; ?>" dir="ltr" placeholder="DB">
                </div>
                <div class="field">
                    <label for="position">الترتيب</label>
                    <input type="number" id="position" name="position" min="1" value="<?php echo $edit ? (int) $edit['position'] : count($fields) + 1; ?>">
                </div>
            </div>
            <div class="field">
                <label style="display:flex; align-items:center; gap:8px;">
                    <input type="checkbox" name="is_published" value="1" style="width:auto;"<?php echo (!$edit || (int) $edit['is_published'] === 1) ? ' checked' : ''; ?>>
                    منشور
                </label>
            </div>
            <div class="form-actions">
                <button class="btn btn--primary" type="submit" name="save_field" value="1"><?php echo $edit ? 'حفظ التعديلات' : 'إضافة المجال'; ?></button>
                <?php if ($edit) { ?><a class="btn btn--ghost" href="fields.php">إلغاء</a><?php } ?>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
