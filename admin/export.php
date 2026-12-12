<?php
/**
 * تصدير تقارير الاستخدام
 *   ?format=xls   ملف Excel (SpreadsheetML 2003، بيفتح في Excel و LibreOffice)
 *   ?format=print صفحة تقرير جاهزة للطباعة أو الحفظ PDF من المتصفح
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin('../login.php');

$format = isset($_GET['format']) ? $_GET['format'] : 'print';
if (!in_array($format, array('xls', 'print'), true)) {
    $format = 'print';
}

/* ================= جمع البيانات ================= */

$courses = db()->query('SELECT c.id, c.name, c.level, f.name AS field_name,
                          (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lessons_count,
                          (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS enrollments,
                          (SELECT COUNT(*) FROM certificates ce WHERE ce.course_id = c.id) AS certificates
                        FROM courses c LEFT JOIN fields f ON f.id = c.field_id
                        ORDER BY c.id')->fetchAll();

$students = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$quizzes  = (int) db()->query('SELECT COUNT(*) FROM exercise_results')->fetchColumn();
$codeRuns = (int) db()->query('SELECT COUNT(*) FROM code_submissions')->fetchColumn();
$codePass = (int) db()->query('SELECT COUNT(*) FROM code_submissions WHERE passed = 1')->fetchColumn();
$messages = (int) db()->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();
$certs    = (int) db()->query('SELECT COUNT(*) FROM certificates')->fetchColumn();
$fields   = (int) db()->query('SELECT COUNT(*) FROM fields')->fetchColumn();

$topLessons = db()->query('SELECT l.title, c.name AS course_name, COUNT(r.id) AS attempts,
                                  MAX(r.score) AS best_score, MAX(r.total) AS total
                           FROM exercise_results r
                           JOIN lessons l ON l.id = r.lesson_id
                           JOIN courses c ON c.id = l.course_id
                           GROUP BY l.id ORDER BY attempts DESC LIMIT 10')->fetchAll();

$rows = array();
foreach ($courses as $course) {
    $rows[] = array(
        'field'       => $course['field_name'] ? $course['field_name'] : '-',
        'course'      => $course['name'],
        'level'       => level_label($course['level']),
        'lessons'     => (int) $course['lessons_count'],
        'enrollments' => (int) $course['enrollments'],
        'certificates'=> (int) $course['certificates'],
    );
}

$summary = array(
    'تاريخ التقرير'    => date('d/m/Y H:i'),
    'المجالات'          => $fields,
    'الكورسات'          => count($courses),
    'الطلاب المسجّلين'  => $students,
    'تمارين الاختيار'   => $quizzes,
    'محاولات كود'       => $codeRuns,
    'محاولات كود ناجحة' => $codePass,
    'الشهادات الصادرة'  => $certs,
    'رسايل الموقع'      => $messages,
);

/* ================= تصدير Excel ================= */

if ($format === 'xls') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="taalim-report-' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');

    echo "\xEF\xBB\xBF";
    echo '<html dir="rtl"><head><meta charset="utf-8"></head><body>';
    echo '<h2>تقرير استخدام موقع تعليم برمجة</h2>';
    echo '<table border="1"><tr><th>البند</th><th>القيمة</th></tr>';
    foreach ($summary as $label => $value) {
        echo '<tr><td>' . e($label) . '</td><td>' . e($value) . '</td></tr>';
    }
    echo '</table><br>';

    echo '<table border="1"><tr><th>المجال</th><th>الكورس</th><th>المستوى</th><th>الدروس</th><th>الملتحقين</th><th>الشهادات</th></tr>';
    foreach ($rows as $row) {
        echo '<tr><td>' . e($row['field']) . '</td><td>' . e($row['course']) . '</td><td>' . e($row['level'])
           . '</td><td>' . $row['lessons'] . '</td><td>' . $row['enrollments'] . '</td><td>' . $row['certificates'] . '</td></tr>';
    }
    echo '</table><br>';

    echo '<table border="1"><tr><th>الدرس</th><th>الكورس</th><th>عدد المحاولات</th><th>أفضل نتيجة</th></tr>';
    foreach ($topLessons as $lesson) {
        echo '<tr><td>' . e($lesson['title']) . '</td><td>' . e($lesson['course_name']) . '</td><td>'
           . (int) $lesson['attempts'] . '</td><td>' . (int) $lesson['best_score'] . '/' . (int) $lesson['total'] . '</td></tr>';
    }
    echo '</table></body></html>';
    exit;
}

/* ================= نسخة الطباعة / PDF ================= */

$base = '../'; $active = 'admin'; $page_title = 'تقرير الاستخدام';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="admin-head">
        <div>
            <h1>تقرير الاستخدام</h1>
            <p>جاهز للطباعة أو الحفظ PDF من المتصفح (Ctrl+P ← حفظ كـ PDF).</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a class="btn btn--ghost btn--sm" href="export.php?format=xls">تنزيل Excel</a>
            <button class="btn btn--primary btn--sm" type="button" onclick="window.print()">طباعة / PDF</button>
            <a class="btn btn--ghost btn--sm" href="index.php">رجوع</a>
        </div>
    </div>

    <div class="panel">
        <div class="panel__head"><h2>ملخّص</h2></div>
        <table class="table">
            <tbody>
            <?php foreach ($summary as $label => $value) { ?>
                <tr><td class="table__title"><?php echo e($label); ?></td><td><?php echo e($value); ?></td></tr>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <div class="panel">
        <div class="panel__head"><h2>حسب الكورس</h2></div>
        <table class="table">
            <thead><tr><th>المجال</th><th>الكورس</th><th>المستوى</th><th>الدروس</th><th>الملتحقين</th><th>الشهادات</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row) { ?>
                <tr>
                    <td><?php echo e($row['field']); ?></td>
                    <td class="table__title"><?php echo e($row['course']); ?></td>
                    <td><?php echo e($row['level']); ?></td>
                    <td><?php echo (int) $row['lessons']; ?></td>
                    <td><?php echo (int) $row['enrollments']; ?></td>
                    <td><?php echo (int) $row['certificates']; ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <div class="panel">
        <div class="panel__head"><h2>أكتر الدروس حلًا</h2></div>
        <table class="table">
            <thead><tr><th>الدرس</th><th class="table__hide-sm">الكورس</th><th>المحاولات</th><th>أفضل نتيجة</th></tr></thead>
            <tbody>
            <?php foreach ($topLessons as $lesson) { ?>
                <tr>
                    <td class="table__title"><?php echo e($lesson['title']); ?></td>
                    <td class="table__hide-sm"><?php echo e($lesson['course_name']); ?></td>
                    <td><?php echo (int) $lesson['attempts']; ?></td>
                    <td><?php echo (int) $lesson['best_score']; ?>/<?php echo (int) $lesson['total']; ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
