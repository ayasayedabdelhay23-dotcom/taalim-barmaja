<?php
/** فحص فيديوهات الدروس: هل لسه موجودة ومتاحة للتضمين؟ */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/video-check.php';
require_admin('../login.php');

$batchSize = 20;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (isset($_POST['check_batch'])) {
        $done = video_check_batch($batchSize);
        set_flash('success', 'اتفحص ' . (int) $done . ' فيديو. اضغطي تاني لو فيه المزيد.');
        redirect('videos.php');
    }

    if (isset($_POST['check_one'])) {
        $lessonId = (int) $_POST['check_one'];
        $stmt = db()->prepare('SELECT youtube_id FROM lessons WHERE id = ?');
        $stmt->execute(array($lessonId));
        $vid = video_check_id((string) $stmt->fetchColumn());
        video_checks_table();
        $now = date('Y-m-d H:i:s');
        $result = $vid ? video_check_one($vid) : array('status' => 'bad_id', 'http' => 0);
        db()->prepare('INSERT INTO video_checks (lesson_id, youtube_id, status, http_code, checked_at)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE status = VALUES(status), http_code = VALUES(http_code), checked_at = VALUES(checked_at)')
            ->execute(array($lessonId, (string) $vid, $result['status'], $result['http'], $now));
        set_flash('success', 'اتفحص الفيديو: ' . $result['status']);
        redirect('videos.php');
    }
}

$summary  = video_check_summary();
$problems = video_check_problems();

$labels = array(
    'missing'  => 'الفيديو مش موجود (اتحذف أو اتحول لخاص)',
    'no_embed' => 'صاحب الفيديو قافل التضمين',
    'bad_id'   => 'معرّف الفيديو مش صحيح',
    'error'    => 'معرفناش نتحقق (مشكلة اتصال)',
);

$base = '../'; $active = 'admin'; $page_title = 'فحص فيديوهات الدروس';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="page-head">
        <div>
            <h1>فحص فيديوهات الدروس</h1>
            <p class="muted">
                الفحص بيستخدم oEmbed من يوتيوب: بيكشف الفيديو اللي اتحذف أو اتحوّل لخاص أو صاحبه قافل التضمين،
                عشان ما يبقاش فيه مشغّل فاضي على الصفحة. الفحص بيتم على دفعات <?php echo (int) $batchSize; ?> فيديو كل مرة.
            </p>
        </div>
        <form method="post" action="videos.php">
            <?php echo csrf_field(); ?>
            <button class="btn btn--primary btn--sm" type="submit" name="check_batch" value="1">افحص دفعة</button>
        </form>
    </div>

    <div class="stats-row" style="margin-bottom: 18px;">
        <div class="stat"><span class="stat__num"><?php echo (int) $summary['total']; ?></span><span class="stat__label">فيديو في الدروس</span></div>
        <div class="stat"><span class="stat__num"><?php echo (int) $summary['ok']; ?></span><span class="stat__label">سليم</span></div>
        <div class="stat"><span class="stat__num"><?php echo (int) $summary['broken']; ?></span><span class="stat__label">مشكلة</span></div>
        <div class="stat"><span class="stat__num"><?php echo (int) $summary['unchecked']; ?></span><span class="stat__label">لسه ما اتفحصش</span></div>
    </div>

    <?php if ($problems) { ?>
        <div class="table-wrap" style="margin-bottom: 22px;">
            <table class="table">
                <thead><tr><th>الكورس</th><th>الدرس</th><th>الفيديو</th><th>المشكلة</th><th>آخر فحص</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($problems as $p) { ?>
                    <tr>
                        <td><?php echo e($p['course_name']); ?></td>
                        <td><a href="../lesson.php?id=<?php echo (int) $p['lesson_id']; ?>" target="_blank"><?php echo e($p['lesson_title']); ?></a></td>
                        <td><code><?php echo e($p['youtube_id']); ?></code></td>
                        <td>
                            <?php echo e(isset($labels[$p['status']]) ? $labels[$p['status']] : $p['status']); ?>
                            <?php if ((int) $p['http_code']) { ?><span class="muted">(HTTP <?php echo (int) $p['http_code']; ?>)</span><?php } ?>
                        </td>
                        <td class="muted"><?php echo e($p['checked_at']); ?></td>
                        <td>
                            <form method="post" action="videos.php" style="margin:0;">
                                <?php echo csrf_field(); ?>
                                <button class="btn btn--ghost btn--sm" type="submit" name="check_one" value="<?php echo (int) $p['lesson_id']; ?>">أعيدي الفحص</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } else { ?>
        <div class="account-card" style="margin-bottom: 22px;">
            <p style="margin:0;">
                <?php if ($summary['unchecked'] > 0) { ?>
                    مفيش مشاكل لحد الآن، بس لسه فيه <?php echo (int) $summary['unchecked']; ?> فيديو ما اتفحصش. اضغطي «افحص دفعة» لحد ما يخلصوا.
                <?php } else { ?>
                    كل الفيديوهات اتفحصت ومفيش فيها مشكلة.
                <?php } ?>
            </p>
        </div>
    <?php } ?>

    <p class="muted" style="font-size: 0.9rem;">
        ملحوظة: الفحص بيتأكد إن الفيديو موجود ومتاح للتضمين. إنه يشتغل جوّه مصر تحديدًا (حجب إقليمي) مش حاجة الفحص ده يقدر يثبتها؛
        لو المشغّل ظهر فيه خطأ قدام الطلبة، اضغطي «أعيدي الفحص» على الدرس ده وابعتيه لنا.
    </p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
