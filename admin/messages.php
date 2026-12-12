<?php
/** رسايل اتصل بنا */
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin('../login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_read'])) {
    csrf_check();
    $stmt = db()->prepare('UPDATE contact_messages SET is_read = 1 - is_read WHERE id = ?');
    $stmt->execute(array((int) $_POST['toggle_read']));
    redirect('messages.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_message'])) {
    csrf_check();
    $stmt = db()->prepare('DELETE FROM contact_messages WHERE id = ?');
    $stmt->execute(array((int) $_POST['delete_message']));
    set_flash('success', 'الرسالة اتحذفت.');
    redirect('messages.php');
}

$messages = db()->query('SELECT * FROM contact_messages ORDER BY is_read ASC, created_at DESC')->fetchAll();
$unread   = 0;
foreach ($messages as $row) { if (!(int) $row['is_read']) { $unread++; } }

$base = '../'; $active = 'admin'; $page_title = 'رسايل الموقع';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="admin-head">
        <div><h1>رسايل الموقع</h1><p><?php echo count($messages); ?> رسالة، <?php echo $unread; ?> غير مقروءة.</p></div>
        <a class="btn btn--ghost btn--sm" href="index.php">رجوع للوحة</a>
    </div>

    <?php if (!$messages) { ?>
        <div class="panel"><div style="padding: 26px 22px;"><p class="muted" style="margin:0;">مفيش رسايل لسه.</p></div></div>
    <?php } ?>

    <?php foreach ($messages as $row) { ?>
        <div class="panel message-card<?php echo (int) $row['is_read'] ? '' : ' message-card--new'; ?>">
            <div class="panel__head">
                <h2><?php echo e($row['subject']); ?></h2>
                <span class="muted"><?php echo e(date('d/m/Y H:i', strtotime($row['created_at']))); ?></span>
            </div>
            <div class="message-card__body">
                <p class="message-card__from">
                    <strong><?php echo e($row['name']); ?></strong>
                    <span dir="ltr"><?php echo e($row['email']); ?></span>
                    <?php if (!(int) $row['is_read']) { ?><span class="status-pill status-pill--off">جديدة</span><?php } ?>
                </p>
                <p><?php echo nl2br(e($row['message'])); ?></p>
                <div class="table__actions" style="justify-content: flex-start;">
                    <form method="post" action="messages.php">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="toggle_read" value="<?php echo (int) $row['id']; ?>">
                        <button class="link-btn" type="submit"><?php echo (int) $row['is_read'] ? 'علّميها كغير مقروءة' : 'علّميها كمقروءة'; ?></button>
                    </form>
                    <form method="post" action="messages.php" onsubmit="return confirm('حذف الرسالة؟');">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="delete_message" value="<?php echo (int) $row['id']; ?>">
                        <button class="link-btn link-btn--danger" type="submit">حذف</button>
                    </form>
                </div>
            </div>
        </div>
    <?php } ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
