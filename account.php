<?php
/** حساب الطالب: كورساته، تقدّمه، نتائج التمارين، شهاداته */
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$user    = current_user();
$courses = my_courses($user['id']);
$results = my_results($user['id'], 10);

$certs = array();
foreach ($courses as $course) {
    $cert = get_certificate($user['id'], $course['id']);
    if ($cert) { $certs[] = array('cert' => $cert, 'course' => $course); }
}

$base = ''; $active = 'account'; $page_title = 'حسابي';
require __DIR__ . '/includes/header.php';
?>
<section class="section section--tight">
    <div class="container">
        <div class="admin-head">
            <div>
                <h1>أهلاً <?php echo e($user['name']); ?> 👋</h1>
                <p>كورساتك وتقدّمك ونتائج تمارينك في مكان واحد.</p>
            </div>
            <a class="btn btn--accent" href="courses.php">تصفّحي الكورسات</a>
        </div>

        <div class="account-grid">
            <div class="account-card">
                <h2>بيانات الحساب</h2>
                <p><strong>الاسم:</strong> <?php echo e($user['name']); ?></p>
                <p><strong>اسم المستخدم:</strong> <span dir="ltr"><?php echo e($user['username']); ?></span></p>
                <p><strong>الإيميل:</strong> <span dir="ltr"><?php echo e($user['email']); ?></span></p>
                <p><strong>عضو معانا من:</strong> <?php echo e(date('d/m/Y', strtotime($user['created_at']))); ?></p>
                <a class="link-btn" href="logout.php">تسجيل الخروج</a>
            </div>
            <div class="account-card">
                <h2>ملخّص</h2>
                <p class="big"><?php echo count($courses); ?> كورس</p>
                <p class="muted">مسجّلة فيهم</p>
                <p class="big" style="margin-top:14px;"><?php echo count($results); ?> تمرين</p>
                <p class="muted">آخر 10 نتايج</p>
                <?php if ($certs) { ?>
                    <p style="margin-top:14px;"><span class="badge badge--done"><?php echo count($certs); ?> شهادة</span></p>
                <?php } ?>
            </div>
        </div>

        <div class="panel" style="margin-top: 24px;">
            <div class="panel__head"><h2>كورساتي</h2><span class="muted"><?php echo count($courses); ?> كورس</span></div>
            <?php if (!$courses) { ?>
                <div style="padding: 24px 22px;"><p class="muted" style="margin:0;">لسه مسجلتيش في أي كورس. <a href="courses.php">شوفي الكورسات المتاحة</a>.</p></div>
            <?php } else { ?>
                <table class="table">
                    <thead><tr><th>الكورس</th><th class="table__hide-sm">المستوى</th><th>التقدّم</th><th>الحالة</th></tr></thead>
                    <tbody>
                        <?php foreach ($courses as $course) { $p = course_progress($user['id'], $course['id']); $cert = get_certificate($user['id'], $course['id']); ?>
                            <tr>
                                <td class="table__title"><a href="course.php?id=<?php echo (int) $course['id']; ?>"><?php echo e($course['name']); ?></a></td>
                                <td class="table__hide-sm"><?php echo e(level_label($course['level'])); ?></td>
                                <td><?php echo (int) $p['done']; ?>/<?php echo (int) $p['total']; ?> (<?php echo (int) $p['percent']; ?>%)</td>
                                <td>
                                    <?php if ($cert) { ?>
                                        <a class="status-pill status-pill--on" href="certificate.php?code=<?php echo e($cert['code']); ?>">شهادة</a>
                                    <?php } else { ?>
                                        <span class="status-pill status-pill--off">جاري</span>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            <?php } ?>
        </div>

        <div class="panel">
            <div class="panel__head"><h2>نتائج التمارين</h2><span class="muted">آخر 10</span></div>
            <?php if (!$results) { ?>
                <div style="padding: 24px 22px;"><p class="muted" style="margin:0;">لسه ماحلّيتيش أي تمرين.</p></div>
            <?php } else { ?>
                <table class="table">
                    <thead><tr><th>الدرس</th><th class="table__hide-sm">الكورس</th><th>الدرجة</th><th class="table__hide-sm">التاريخ</th></tr></thead>
                    <tbody>
                        <?php foreach ($results as $row) { $pc = $row['total'] ? round(($row['score'] / $row['total']) * 100) : 0; ?>
                            <tr>
                                <td class="table__title"><a href="lesson.php?id=<?php echo (int) $row['lesson_id']; ?>"><?php echo e($row['title']); ?></a></td>
                                <td class="table__hide-sm"><?php echo e($row['course_name']); ?></td>
                                <td><?php echo (int) $row['score']; ?>/<?php echo (int) $row['total']; ?> (<?php echo (int) $pc; ?>%)</td>
                                <td class="table__hide-sm"><?php echo e(date('d/m/Y', strtotime($row['taken_at']))); ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            <?php } ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
