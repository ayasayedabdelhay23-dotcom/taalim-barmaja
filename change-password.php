<?php
/**
 * تغيير كلمة السر
 * أول دخول لحساب مسؤول الموقع بيجبره يغيّر كلمة السر قبل أي صفحة تانية.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$user   = current_user();
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $current = isset($_POST['current_password']) ? $_POST['current_password'] : '';
    $new     = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->execute(array((int) $user['id']));
    $row = $stmt->fetch();

    if (!$row || !password_verify($current, $row['password_hash'])) {
        $errors[] = 'كلمة السر الحالية مش صح.';
    }
    if (strlen($new) < 10) {
        $errors[] = 'كلمة السر الجديدة لازم تكون 10 حروف أو أرقام على الأقل.';
    }
    if (!preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) {
        $errors[] = 'كلمة السر لازم تحتوي على حروف وأرقام.';
    }
    if ($new !== $confirm) {
        $errors[] = 'كلمة السر الجديدة والتأكيد مش زي بعض.';
    }
    if ($new !== '' && $current !== '' && $new === $current) {
        $errors[] = 'اختاري كلمة سر مختلفة عن القديمة.';
    }

    if (!$errors) {
        $update = db()->prepare('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?');
        $update->execute(array(password_hash($new, PASSWORD_DEFAULT), (int) $user['id']));

        set_flash('success', 'كلمة السر اتغيّرت.');
        redirect(is_admin() ? 'admin/index.php' : 'account.php');
    }
}

$base       = '';
$active     = '';
$page_title = 'تغيير كلمة السر';
require __DIR__ . '/includes/header.php';
?>
<div class="container auth-wrap">
    <div class="auth-card">
        <h1>تغيير كلمة السر</h1>
        <?php if ((int) $user['must_change_password'] === 1) { ?>
            <p class="muted">الحساب ده لسه بكلمة السر اللي اتحددت وقت التثبيت. غيّريها قبل ما تكمّلي.</p>
        <?php } else { ?>
            <p class="muted">اختاري كلمة سر جديدة قوية.</p>
        <?php } ?>

        <?php if ($errors) { ?>
            <div class="form-errors">
                <ul>
                    <?php foreach ($errors as $message) { ?>
                        <li><?php echo e($message); ?></li>
                    <?php } ?>
                </ul>
            </div>
        <?php } ?>

        <form method="post" action="change-password.php" novalidate>
            <?php echo csrf_field(); ?>

            <div class="field">
                <label for="current_password">كلمة السر الحالية</label>
                <input type="password" id="current_password" name="current_password" autocomplete="current-password" required dir="ltr">
            </div>
            <div class="field">
                <label for="new_password">كلمة السر الجديدة</label>
                <input type="password" id="new_password" name="new_password" autocomplete="new-password" required dir="ltr">
                <div class="hint">10 حروف أو أكتر، وفيها حروف وأرقام.</div>
            </div>
            <div class="field">
                <label for="confirm_password">تأكيد كلمة السر الجديدة</label>
                <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required dir="ltr">
            </div>

            <button class="btn btn--primary btn--block" type="submit">حفظ كلمة السر</button>
        </form>

        <p class="auth-foot"><a href="logout.php">تسجيل الخروج</a></p>
    </div>

    <div class="auth-side">
        <h2>كلمة سر قوية بتحمي المحتوى.</h2>
        <p>الحساب اللي بيقدر يضيف ويعدّل الكورسات والدروس هو أهم حساب في الموقع.</p>
        <ul class="auth-list">
            <li>10 حروف على الأقل</li>
            <li>حروف كبيرة وصغيرة وأرقام</li>
            <li>مش كلمة سر مستخدمة في موقع تاني</li>
        </ul>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
