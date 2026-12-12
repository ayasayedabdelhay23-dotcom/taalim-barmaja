<?php
/** اتصل بنا: الفورم بيحفظ الرسالة في قاعدة البيانات */
require_once __DIR__ . '/includes/bootstrap.php';

$errors = array();
$user   = current_user();
$name   = $user ? $user['name'] : '';
$email   = $user ? $user['email'] : '';
$subject = '';
$message = '';
$sent    = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $honey   = trim($_POST['website'] ?? '');   // فخ للبوتات

    if ($honey !== '') {
        $errors[] = 'مش قادرين نستقبل الرسالة.';
    }
    if (!preg_match('/^[\p{L}\s]{2,80}$/u', $name)) {
        $errors[] = 'اكتبي اسمك (حروف بس).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'الإيميل مش صحيح.';
    }
    if (strlen($subject) < 3) {
        $errors[] = 'اكتبي موضوع الرسالة.';
    }
    if (strlen($message) < 10) {
        $errors[] = 'الرسالة قصيرة جدًا.';
    }

    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO contact_messages (name, email, subject, message, is_read, created_at) VALUES (?, ?, ?, ?, 0, ?)');
        $stmt->execute(array($name, $email, $subject, $message, date('Y-m-d H:i:s')));
        set_flash('success', 'وصلتنا رسالتك. هنجاوبك على الإيميل.');
        redirect('contact.php');
    }
}

$base = ''; $active = 'about'; $page_title = 'اتصل بنا';
require __DIR__ . '/includes/header.php';
?>
<div class="container auth-wrap">
    <div class="auth-card">
        <h1>اتصل بنا</h1>
        <p class="muted">عندك سؤال أو اقتراح؟ اكتبيه وهنرد عليك.</p>

        <?php if ($errors) { ?>
            <div class="form-errors"><ul>
                <?php foreach ($errors as $message_error) { ?><li><?php echo e($message_error); ?></li><?php } ?>
            </ul></div>
        <?php } ?>

        <form method="post" action="contact.php" novalidate>
            <?php echo csrf_field(); ?>
            <div class="field">
                <label for="name">الاسم</label>
                <input type="text" id="name" name="name" value="<?php echo e($name); ?>" required>
            </div>
            <div class="field">
                <label for="email">الإيميل</label>
                <input type="email" id="email" name="email" value="<?php echo e($email); ?>" dir="ltr" required>
            </div>
            <div class="field">
                <label for="subject">الموضوع</label>
                <input type="text" id="subject" name="subject" value="<?php echo e($subject); ?>" required>
            </div>
            <div class="field">
                <label for="message">الرسالة</label>
                <textarea id="message" name="message" style="min-height: 150px;" required><?php echo e($message); ?></textarea>
            </div>
            <div class="field" style="position:absolute; inset-inline-start:-9999px;" aria-hidden="true">
                <label for="website">موقعك</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>
            <button class="btn btn--primary btn--block" type="submit">إرسال الرسالة</button>
        </form>
    </div>

    <div class="auth-side">
        <h2>إحنا هنا.</h2>
        <p>كل رسالة بتوصل بتتسجّل، وبنراجعها بانتظام.</p>
        <ul class="auth-list">
            <li>سؤال عن محتوى أو ترتيب الدروس</li>
            <li>اقتراح مجال أو درس جديد</li>
            <li>مشكلة تقنية في الموقع</li>
        </ul>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
