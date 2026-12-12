<?php
/**
 * تسجيل الدخول
 */
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'account.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email    = trim(isset($_POST['email']) ? $_POST['email'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($email === '' || $password === '') {
        $error = 'اكتب الإيميل وكلمة السر.';
    } else {
        $stmt = db()->prepare('SELECT id, name, password_hash, role, must_change_password FROM users WHERE email = ?');
        $stmt->execute(array($email));
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // نبدأ جلسة جديدة بعد الدخول (حماية من Session Fixation)
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];

            if ((int) $user['must_change_password'] === 1) {
                set_flash('info', 'أول دخول للحساب: غيّري كلمة السر الأول.');
                redirect('change-password.php');
            }

            set_flash('success', 'أهلاً بيك تاني يا ' . $user['name'] . '!');
            redirect($user['role'] === 'admin' ? 'admin/index.php' : 'account.php');
        }

        $error = 'الإيميل أو كلمة السر مش صح.';
    }
}

$base       = '';
$active     = '';
$page_title = 'تسجيل الدخول';
require __DIR__ . '/includes/header.php';
?>

<div class="container auth-wrap">
    <div class="auth-card">
        <h1>تسجيل الدخول</h1>
        <p class="muted">ادخل عشان تكمّل من الدرس اللي وقفت عنده.</p>

        <?php if ($error !== '') { ?>
            <div class="form-errors"><?php echo e($error); ?></div>
        <?php } ?>

        <form method="post" action="login.php" novalidate>
            <?php echo csrf_field(); ?>

            <div class="field">
                <label for="email">الإيميل</label>
                <input type="email" id="email" name="email" value="<?php echo e($email); ?>" autocomplete="email" required dir="ltr">
            </div>

            <div class="field">
                <label for="password">كلمة السر</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required dir="ltr">
            </div>

            <button class="btn btn--primary btn--block" type="submit">دخول</button>
        </form>

        <p class="auth-foot">لسه معندكش حساب؟ <a href="signup.php">اعمل حساب جديد</a></p>
    </div>

    <div class="auth-side">
        <h2>أهلاً بيك تاني.</h2>
        <p>كل درس بتخلّصه بيتسجّل في حسابك، عشان تعرف إنت وصلت لفين في الكورس.</p>
        <ul class="auth-list">
            <li>كمّل من أول درس لسه مخلصتوش</li>
            <li>شوف نسبة إنجازك في الكورس</li>
            <li>تقدّمك محفوظ في قاعدة بيانات الموقع</li>
        </ul>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
