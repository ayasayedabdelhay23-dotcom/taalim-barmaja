<?php
/** أسئلة الموقع الشائعة اللي المساعد بيجاوب منها + إعادة بناء الفهرس */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/ai.php';
require_once __DIR__ . '/../includes/ai-index.php';
require_admin('../login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (isset($_POST['rebuild_index'])) {
        $counts = ai_index_rebuild();
        if ($counts) {
            set_flash('success', 'تم إعادة بناء فهرس المساعد: ' . array_sum($counts) . ' مستند.');
        } else {
            set_flash('error', 'فشلت إعادة بناء الفهرس. راجعي لوج السيرفر.');
        }
        redirect('faq.php');
    }

    if (isset($_POST['save_faq'])) {
        $id       = (int) $_POST['faq_id'];
        $question = trim((string) $_POST['question']);
        $answer   = trim((string) $_POST['answer']);
        $position = (int) $_POST['position'];
        $published = isset($_POST['is_published']) ? 1 : 0;

        if ($question === '' || $answer === '') {
            set_flash('error', 'السؤال والإجابة مطلوبين.');
        } elseif ($id > 0) {
            db()->prepare('UPDATE site_faq SET question = ?, answer = ?, position = ?, is_published = ?, updated_at = ? WHERE id = ?')
                ->execute(array($question, $answer, $position, $published, date('Y-m-d H:i:s'), $id));
            ai_index_rebuild();
            set_flash('success', 'تم تحديث السؤال، والفهرس اتحدّث.');
        } else {
            db()->prepare('INSERT INTO site_faq (question, answer, position, is_published, updated_at) VALUES (?, ?, ?, ?, ?)')
                ->execute(array($question, $answer, $position, $published, date('Y-m-d H:i:s')));
            ai_index_rebuild();
            set_flash('success', 'تم إضافة السؤال، والفهرس اتحدّث.');
        }
        redirect('faq.php');
    }

    if (isset($_POST['delete_faq'])) {
        db()->prepare('DELETE FROM site_faq WHERE id = ?')->execute(array((int) $_POST['delete_faq']));
        ai_index_rebuild();
        set_flash('success', 'تم حذف السؤال.');
        redirect('faq.php');
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM site_faq WHERE id = ?');
    $stmt->execute(array((int) $_GET['edit']));
    $edit = $stmt->fetch();
}

$faqs  = db()->query('SELECT * FROM site_faq ORDER BY position ASC, id ASC')->fetchAll();
$docs  = db()->query("SELECT kind, COUNT(*) AS c FROM ai_documents GROUP BY kind ORDER BY c DESC")->fetchAll();

$base = '../'; $active = 'admin'; $page_title = 'أسئلة الموقع والفهرس';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="page-head">
        <div>
            <h1>أسئلة الموقع والفهرس</h1>
            <p class="muted">الأسئلة دي المساعد الذكي بيجاوب منها عن الموقع نفسه (التسجيل، التقدم، الامتحان، الشهادة...).</p>
        </div>
        <form method="post" action="faq.php">
            <?php echo csrf_field(); ?>
            <button class="btn btn--ghost btn--sm" type="submit" name="rebuild_index" value="1">إعادة بناء فهرس المساعد</button>
        </form>
    </div>

    <div class="stats-row" style="margin-bottom: 18px;">
        <?php foreach ($docs as $row) { ?>
            <div class="stat"><span class="stat__num"><?php echo (int) $row['c']; ?></span><span class="stat__label"><?php echo e($row['kind']); ?></span></div>
        <?php } ?>
    </div>

    <div class="account-card" style="margin-bottom: 22px;">
        <h2><?php echo $edit ? 'تعديل سؤال' : 'إضافة سؤال'; ?></h2>
        <form method="post" action="faq.php">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="faq_id" value="<?php echo $edit ? (int) $edit['id'] : 0; ?>">
            <div class="field">
                <label for="question">السؤال</label>
                <input type="text" id="question" name="question" required value="<?php echo $edit ? e($edit['question']) : ''; ?>">
            </div>
            <div class="field">
                <label for="answer">الإجابة</label>
                <textarea id="answer" name="answer" rows="4" required><?php echo $edit ? e($edit['answer']) : ''; ?></textarea>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="position">الترتيب</label>
                    <input type="number" id="position" name="position" min="1" value="<?php echo $edit ? (int) $edit['position'] : count($faqs) + 1; ?>">
                </div>
                <div class="field">
                    <label style="display:flex; gap:8px; align-items:center;">
                        <input type="checkbox" name="is_published" value="1" style="width:auto;" <?php echo (!$edit || $edit['is_published']) ? 'checked' : ''; ?>>
                        منشور للمساعد
                    </label>
                </div>
            </div>
            <button class="btn btn--primary" type="submit" name="save_faq" value="1"><?php echo $edit ? 'حفظ' : 'إضافة'; ?></button>
            <?php if ($edit) { ?><a class="btn btn--ghost" href="faq.php">إلغاء</a><?php } ?>
        </form>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>#</th><th>السؤال</th><th>الإجابة</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($faqs as $faq) { ?>
                <tr>
                    <td><?php echo (int) $faq['position']; ?></td>
                    <td><strong><?php echo e($faq['question']); ?></strong></td>
                    <td class="muted" style="font-size:14px;"><?php echo e(substr($faq['answer'], 0, 120)); ?>…</td>
                    <td><span class="badge<?php echo $faq['is_published'] ? ' badge--done' : ' badge--off'; ?>"><?php echo $faq['is_published'] ? 'منشور' : 'مخفي'; ?></span></td>
                    <td style="white-space:nowrap;">
                        <a class="btn btn--ghost btn--sm" href="faq.php?edit=<?php echo (int) $faq['id']; ?>">تعديل</a>
                        <form method="post" action="faq.php" style="display:inline;">
                            <?php echo csrf_field(); ?>
                            <button class="btn btn--ghost btn--sm" type="submit" name="delete_faq" value="<?php echo (int) $faq['id']; ?>">حذف</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
