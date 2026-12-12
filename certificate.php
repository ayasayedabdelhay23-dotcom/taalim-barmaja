<?php
/** شهادة إتمام الكورس (العملية 0.7) */
require_once __DIR__ . '/includes/bootstrap.php';

$code = isset($_GET['code']) ? trim($_GET['code']) : '';
$cert = $code !== '' ? get_certificate_by_code($code) : null;

$base = ''; $active = 'account'; $page_title = 'شهادة إتمام';
require __DIR__ . '/includes/header.php';

if (!$cert) {
    echo '<section class="section"><div class="container"><div class="empty"><h3>الشهادة مش موجودة</h3><p>اتأكد من كود الشهادة.</p><a class="btn btn--primary btn--sm" href="account.php">حسابي</a></div></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
?>
<div class="container" style="max-width: 900px;">
    <div class="certificate">
        <div class="certificate__inner">
            <p class="certificate__brand">تعليم برمجة</p>
            <h1 class="certificate__title">شهادة إتمام كورس</h1>
            <p class="certificate__text">تشهد المنصة بأن</p>
            <p class="certificate__name"><?php echo e($cert['student_name']); ?></p>
            <p class="certificate__text">قد أتمّ بنجاح كورس</p>
            <p class="certificate__course"><?php echo e($cert['course_name']); ?></p>
            <p class="certificate__text">المستوى: <?php echo e(level_label($cert['level'])); ?></p>
            <div class="certificate__foot">
                <span>كود الشهادة: <strong dir="ltr"><?php echo e($cert['code']); ?></strong></span>
                <span>تاريخ الإصدار: <?php echo e(date('d/m/Y', strtotime($cert['issued_at']))); ?></span>
            </div>
        </div>
    </div>
    <div style="display:flex; gap:10px; margin-top:18px; flex-wrap:wrap;">
        <a class="btn btn--ghost btn--sm" href="account.php">رجوع لحسابي</a>
        <button class="btn btn--primary btn--sm" type="button" onclick="window.print()">طباعة / حفظ PDF</button>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
