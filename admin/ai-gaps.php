<?php
/** أسئلة المساعد الذكي اللي المحتوى مش مغطيها */
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin('../login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_reviewed'])) {
    csrf_check();
    $id = (int) $_POST['toggle_reviewed'];
    $stmt = db()->prepare('UPDATE ai_messages SET reviewed = 1 - reviewed WHERE id = ?');
    $stmt->execute(array($id));
    set_flash('success', 'اتحدّثت حالة السؤال.');
    redirect('ai-gaps.php');
}

$statusLabels = array(
    'unanswered'  => 'موضوع من الموقع بس المحتوى مش بيغطيه',
    'off_topic'   => 'سؤال برة موضوع الموقع',
    'no_match'    => 'مفيش دروس ليها علاقة',
    'error'       => 'خطأ في النداء',
    'missing_key' => 'المفتاح مش متظبط',
    'rate_limited' => 'تعدّى حد الأسئلة',
    'ok'          => 'اتجاوب',
    'retrieval'   => 'إجابة من المحتوى',
    'ai'          => 'إجابة بالموديل',
    'cached_retrieval' => 'من الكاش (محتوى)',
    'cached_ai'   => 'من الكاش (موديل)',
);

$filter = isset($_GET['status']) ? (string) $_GET['status'] : 'gaps';
$where  = $filter === 'all' ? '1 = 1' : "status NOT IN ('ok', 'retrieval', 'ai', 'cached_retrieval', 'cached_ai')";

$rows = db()->query("SELECT * FROM ai_messages WHERE {$where} ORDER BY created_at DESC LIMIT 100")->fetchAll();

$counts = array();
foreach (db()->query('SELECT status, COUNT(*) AS c FROM ai_messages GROUP BY status')->fetchAll() as $row) {
    $counts[$row['status']] = (int) $row['c'];
}
$total = array_sum($counts);

$base = '../'; $active = 'admin'; $page_title = 'أسئلة المساعد الذكي';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="page-head">
        <div>
            <h1>أسئلة المساعد الذكي</h1>
            <p class="muted">الأسئلة اللي المحتوى مش مغطيها بتظهر هنا، عشان تتعرف الثغرات في الكورسات.</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a class="btn btn--ghost btn--sm" href="ai-gaps.php?status=gaps">اللي محتاج مراجعة</a>
            <a class="btn btn--ghost btn--sm" href="ai-gaps.php?status=all">كل الأسئلة</a>
        </div>
    </div>

    <div class="stats-row" style="margin-bottom: 18px;">
        <div class="stat"><span class="stat__num"><?php echo (int) $total; ?></span><span class="stat__label">إجمالي الأسئلة</span></div>
        <div class="stat"><span class="stat__num"><?php echo (int) (isset($counts['retrieval']) ? $counts['retrieval'] : 0); ?></span><span class="stat__label">اتجاوب من المحتوى</span></div>
        <div class="stat"><span class="stat__num"><?php echo (int) (isset($counts['ai']) ? $counts['ai'] : 0); ?></span><span class="stat__label">اتجاوب بالموديل</span></div>
        <?php foreach ($counts as $status => $count) { ?>
            <div class="stat">
                <span class="stat__num"><?php echo (int) $count; ?></span>
                <span class="stat__label"><?php echo e(isset($statusLabels[$status]) ? $statusLabels[$status] : $status); ?></span>
            </div>
        <?php } ?>
    </div>

    <?php if (!$rows) { ?>
        <div class="empty"><h3>مفيش أسئلة محتاجة مراجعة</h3><p>كل الأسئلة اللي اتسألت المساعد كان عندها إجابة من المحتوى.</p></div>
    <?php } else { ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>السؤال</th>
                        <th>الحالة</th>
                        <th>الدروس المستخدمة</th>
                        <th>التاريخ</th>
                        <th>مراجعة</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row) { ?>
                        <?php
                        $sources = $row['sources'] ? json_decode($row['sources'], true) : array();
                        $titles  = array();
                        if (is_array($sources)) {
                            foreach ($sources as $source) {
                                if (!empty($source['title'])) { $titles[] = $source['title']; }
                            }
                        }
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo e($row['question']); ?></strong>
                                <?php if (!empty($row['answer'])) { ?>
                                    <div class="muted" style="margin-top:6px; font-size:14px;"><?php echo e(substr($row['answer'], 0, 180)); ?></div>
                                <?php } ?>
                            </td>
                            <td><span class="badge<?php echo $row['status'] === 'ok' ? ' badge--done' : ' badge--off'; ?>"><?php echo e(isset($statusLabels[$row['status']]) ? $statusLabels[$row['status']] : $row['status']); ?></span></td>
                            <td class="muted" style="font-size:14px;"><?php echo $titles ? e(implode(' · ', array_slice($titles, 0, 3))) : '—'; ?></td>
                            <td class="muted" style="font-size:14px;"><?php echo e($row['created_at']); ?></td>
                            <td>
                                <form method="post" action="ai-gaps.php">
                                    <?php echo csrf_field(); ?>
                                    <button class="btn btn--ghost btn--sm" type="submit" name="toggle_reviewed" value="<?php echo (int) $row['id']; ?>">
                                        <?php echo $row['reviewed'] ? 'مراجَع ✓' : 'علّمي كمراجَع'; ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
