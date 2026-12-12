<?php
/** إدارة حسابات المستخدمين (العملية 0.1) */
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin('../login.php');

$me = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user'])) {
    csrf_check();
    $uid = (int) $_POST['toggle_user'];
    if ($uid !== (int) $me['id']) {
        $stmt = db()->prepare('UPDATE users SET status = CASE WHEN status = ? THEN ? ELSE ? END WHERE id = ?');
        $stmt->execute(array('active', 'blocked', 'active', $uid));
        set_flash('success', 'حالة المستخدم اتغيّرت.');
    }
    redirect('users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    csrf_check();
    $uid = (int) $_POST['delete_user'];
    if ($uid !== (int) $me['id']) {
        $stmt = db()->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute(array($uid));
        set_flash('success', 'المستخدم اتحذف.');
    }
    redirect('users.php');
}

$users = db()->query('SELECT u.*, (SELECT COUNT(*) FROM enrollments e WHERE e.user_id = u.id) AS courses_count
                      FROM users u ORDER BY u.id ASC')->fetchAll();

$base = '../'; $active = 'admin'; $page_title = 'إدارة المستخدمين';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="admin-head">
        <div><h1>المستخدمون</h1><p><?php echo count($users); ?> حساب مسجّل في الموقع.</p></div>
        <a class="btn btn--ghost btn--sm" href="index.php">رجوع للكورسات</a>
    </div>
    <div class="panel">
        <table class="table">
            <thead><tr><th>#</th><th>الاسم</th><th class="table__hide-sm">اسم المستخدم</th><th class="table__hide-sm">الإيميل</th><th>الدور</th><th class="table__hide-sm">كورسات</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($users as $u) { ?>
                <tr>
                    <td><?php echo (int) $u['id']; ?></td>
                    <td class="table__title"><?php echo e($u['name']); ?></td>
                    <td class="table__hide-sm" dir="ltr"><?php echo e($u['username']); ?></td>
                    <td class="table__hide-sm" dir="ltr"><?php echo e($u['email']); ?></td>
                    <td><?php echo $u['role'] === 'admin' ? 'مسؤول' : 'طالب'; ?></td>
                    <td class="table__hide-sm"><?php echo (int) $u['courses_count']; ?></td>
                    <td><span class="status-pill status-pill--<?php echo $u['status'] === 'active' ? 'on' : 'off'; ?>"><?php echo $u['status'] === 'active' ? 'نشط' : 'موقوف'; ?></span></td>
                    <td>
                        <?php if ((int) $u['id'] !== (int) $me['id']) { ?>
                        <div class="table__actions">
                            <form method="post" action="users.php">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="toggle_user" value="<?php echo (int) $u['id']; ?>">
                                <button class="link-btn" type="submit"><?php echo $u['status'] === 'active' ? 'إيقاف' : 'تنشيط'; ?></button>
                            </form>
                            <form method="post" action="users.php" onsubmit="return confirm('حذف الحساب؟');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="delete_user" value="<?php echo (int) $u['id']; ?>">
                                <button class="link-btn link-btn--danger" type="submit">حذف</button>
                            </form>
                        </div>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
