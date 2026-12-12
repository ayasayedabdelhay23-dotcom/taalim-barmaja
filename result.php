<?php
/** نتيجة التمرين */
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$user = current_user();
$id   = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = db()->prepare('SELECT r.*, l.title, l.course_id, l.position FROM exercise_results r
                       JOIN lessons l ON l.id = r.lesson_id
                       WHERE r.id = ? AND r.user_id = ?');
$stmt->execute(array($id, (int) $user['id']));
$result = $stmt->fetch();

if (!$result) {
    set_flash('error', 'النتيجة مش موجودة.');
    redirect('account.php');
}

$percent = $result['total'] ? (int) round(($result['score'] / $result['total']) * 100) : 0;
$passed  = $percent >= 60;
$cert    = issue_certificate($user['id'], $result['course_id']);

$base = ''; $active = 'account'; $page_title = 'نتيجة التمرين';
require __DIR__ . '/includes/header.php';
?>
<div class="container" style="max-width: 760px;">
    <div class="lesson-hero">
        <div class="breadcrumb"><a href="account.php">حسابي</a> / نتيجة التمرين</div>
        <h1>نتيجة تمرين: <?php echo e($result['title']); ?></h1>
    </div>

    <div class="account-grid">
        <div class="account-card">
            <h2>درجتك</h2>
            <p class="big"><?php echo (int) $result['score']; ?> / <?php echo (int) $result['total']; ?></p>
            <div class="progress-bar"><span style="width: <?php echo $percent; ?>%"></span></div>
            <p class="muted"><?php echo $percent; ?>%</p>
            <p><?php if ($passed) { ?><span class="badge badge--done">ناجح ✓</span><?php } else { ?><span class="status-pill status-pill--off">التمرين محتاج إعادة</span><?php } ?></p>
        </div>
        <div class="account-card">
            <h2>الخطوة اللي بعدها</h2>
            <?php if ($cert) { ?>
                <p>مبروك! خلّصت الكورس كله، وشهادتك جاهزة.</p>
                <a class="btn btn--accent btn--sm" href="certificate.php?code=<?php echo e($cert['code']); ?>">شوف الشهادة</a>
            <?php } else { ?>
                <p>كمّل الدروس الباقية وحل تمارينها، وأول ما تخلّص الكورس شهادتك بتتولد تلقائيًا.</p>
            <?php } ?>
            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:10px;">
                <a class="btn btn--ghost btn--sm" href="lesson.php?id=<?php echo (int) $result['lesson_id']; ?>">رجوع للدرس</a>
                <a class="btn btn--ghost btn--sm" href="exercise.php?lesson_id=<?php echo (int) $result['lesson_id']; ?>">إعادة التمرين</a>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
