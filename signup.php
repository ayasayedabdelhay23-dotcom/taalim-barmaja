<?php
/**
 * إنشاء حساب جديد
 */
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('account.php');
}

$errors   = array();
$name     = '';
$email    = '';
$username = '';
$address  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name     = trim(isset($_POST['name']) ? $_POST['name'] : '');
    $email    = trim(isset($_POST['email']) ? $_POST['email'] : '');
    $username = trim(isset($_POST['username']) ? $_POST['username'] : '');
    $address  = trim(isset($_POST['address']) ? $_POST['address'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm  = isset($_POST['password_confirm']) ? $_POST['password_confirm'] : '';

    // التحقق من المدخلات
    if (!preg_match('/^[\p{L}\s]{3,60}$/u', $name)) {
        $errors['name'] = 'اكتبي اسمك (حروف بس، 3 حروف على الأقل).';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        $errors['username'] = 'اسم المستخدم 3 لـ 30 حرف إنجليزي أو رقم أو _ بدون مسافات.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'الإيميل مش صحيح.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'كلمة السر لازم تكون 8 حروف أو أرقام على الأقل.';
    } elseif ($password !== $confirm) {
        $errors['password_confirm'] = 'كلمة السر والتأكيد مش زي بعض.';
    }

    // الإيميل مستخدم قبل كده؟
    if (!isset($errors['email'])) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute(array($email));
        if ($stmt->fetch()) {
            $errors['email'] = 'الإيميل ده متسجّل قبل كده. جرّبي تسجّلي دخول.';
        }
    }

    if (!isset($errors['username'])) {
        $stmt = db()->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->execute(array($username));
        if ($stmt->fetch()) {
            $errors['username'] = 'اسم المستخدم ده محجوز، جرّبي اسم تاني.';
        }
    }

    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO users (name, username, email, password_hash, address, role, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute(array(
            $name,
            $username,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            $address !== '' ? $address : null,
            'student',
            'active',
            date('Y-m-d H:i:s'),
        ));

        $_SESSION['user_id'] = (int) db()->lastInsertId();
        set_flash('success', 'أهلاً ' . $name . '! حسابك جاهز، ابدأي من أول درس.');
        redirect('account.php');
    }
}

$base       = '';
$active     = '';
$page_title = 'حساب جديد';
require __DIR__ . '/includes/header.php';
?>

<div class="container auth-wrap">
    <div class="auth-card">
        <h1>اعمل حساب جديد</h1>
        <p class="muted">مجاناً، وبياخد 30 ثانية. تقدّمك في الدروس هيفضل محفوظ.</p>

        <?php if ($errors) { ?>
            <div class="form-errors">
                <ul>
                    <?php foreach ($errors as $message) { ?>
                        <li><?php echo e($message); ?></li>
                    <?php } ?>
                </ul>
            </div>
        <?php } ?>

        <form method="post" action="signup.php" novalidate>
            <?php echo csrf_field(); ?>

            <div class="field">
                <label for="name">الاسم</label>
                <input type="text" id="name" name="name" value="<?php echo e($name); ?>" autocomplete="name" required>
                <?php if (isset($errors['name'])) { ?><div class="field-error"><?php echo e($errors['name']); ?></div><?php } ?>
            </div>

            <div class="field">
                <label for="username">اسم المستخدم</label>
                <input type="text" id="username" name="username" value="<?php echo e($username); ?>" autocomplete="username" required dir="ltr">
                <div class="hint">حروف إنجليزي وأرقام، بدون مسافات.</div>
                <?php if (isset($errors['username'])) { ?><div class="field-error"><?php echo e($errors['username']); ?></div><?php } ?>
            </div>

            <div class="field">
                <label for="email">الإيميل</label>
                <input type="email" id="email" name="email" value="<?php echo e($email); ?>" autocomplete="email" required dir="ltr">
                <?php if (isset($errors['email'])) { ?><div class="field-error"><?php echo e($errors['email']); ?></div><?php } ?>
            </div>

            <div class="field">
                <label for="address">المدينة / العنوان (اختياري)</label>
                <input type="text" id="address" name="address" value="<?php echo e($address); ?>">
            </div>

            <div class="field">
                <label for="password">كلمة السر</label>
                <input type="password" id="password" name="password" autocomplete="new-password" required dir="ltr">
                <div class="hint">8 حروف أو أرقام على الأقل.</div>
                <?php if (isset($errors['password'])) { ?><div class="field-error"><?php echo e($errors['password']); ?></div><?php } ?>
            </div>

            <div class="field">
                <label for="password_confirm">تأكيد كلمة السر</label>
                <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required dir="ltr">
                <?php if (isset($errors['password_confirm'])) { ?><div class="field-error"><?php echo e($errors['password_confirm']); ?></div><?php } ?>
            </div>

            <button class="btn btn--primary btn--block" type="submit">إنشاء الحساب</button>
        </form>

        <p class="auth-foot">عندك حساب بالفعل؟ <a href="login.php">سجّلي دخول</a></p>
    </div>

    <div class="auth-side">
        <h2>حسابك بيخليك تكمّل من مكانك.</h2>
        <p>بدون حساب تقدر تقرا أي درس، بس أول ما تعملي حساب بنحفظ لك الدروس اللي خلّصتيها.</p>
        <ul class="auth-list">
            <li>تقدّمك في الكورس محفوظ في قاعدة البيانات</li>
            <li>علامة «تم» على كل درس خلّصتيه</li>
            <li>ترجعي في أي وقت وتكمّلي من نفس الدرس</li>
        </ul>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
