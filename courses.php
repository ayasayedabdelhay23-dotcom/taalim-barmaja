<?php
/** قائمة الكورسات (العملية 0.3) */
require_once __DIR__ . '/includes/bootstrap.php';

$user   = current_user();
$level  = isset($_GET['level']) ? trim($_GET['level']) : '';
$levels = array('beginner', 'intermediate', 'advanced');
if (!in_array($level, $levels, true)) { $level = ''; }
$q = isset($_GET['q']) ? trim($_GET['q']) : '';

$courses = get_courses(true, $level);
if ($q !== '') {
    $filtered = array();
    foreach ($courses as $course) {
        if (stripos($course['name'] . ' ' . $course['description'], $q) !== false) { $filtered[] = $course; }
    }
    $courses = $filtered;
}

$base = ''; $active = 'courses'; $page_title = 'الكورسات';
require __DIR__ . '/includes/header.php';
?>
<section class="section section--tight">
    <div class="container">
        <div class="section__head">
            <div>
                <h2>الكورسات المتاحة</h2>
                <p>اختاري الكورس اللي يناسب مستواك، والتحقي بيه وابدأي من أول درس.</p>
            </div>
        </div>
        <div class="toolbar">
            <form class="search-form" method="get" action="courses.php">
                <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="دوّري على كورس… مثلًا: بايثون" aria-label="بحث في الكورسات">
                <button class="btn btn--primary btn--sm" type="submit">بحث</button>
            </form>
            <div class="chips">
                <a class="chip<?php echo $level === '' ? ' is-active' : ''; ?>" href="courses.php">الكل</a>
                <?php foreach ($levels as $lv) { ?>
                    <a class="chip<?php echo $level === $lv ? ' is-active' : ''; ?>" href="courses.php?level=<?php echo e($lv); ?>"><?php echo e(level_label($lv)); ?></a>
                <?php } ?>
            </div>
        </div>
        <?php if (!$courses) { ?>
            <div class="empty"><h3>مفيش كورسات بالوصف ده</h3><p>جرّبي كلمة تانية أو شوفي كل الكورسات.</p><a class="btn btn--ghost btn--sm" href="courses.php">عرض كل الكورسات</a></div>
        <?php } else { ?>
            <div class="courses-grid">
                <?php foreach ($courses as $course) { ?>
                    <?php $progress = course_progress($user ? $user['id'] : null, $course['id']); ?>
                    <article class="course-card">
                        <div class="course-card__top">
                            <span class="badge<?php echo $course['level'] === 'intermediate' ? ' badge--mid' : ($course['level'] === 'advanced' ? ' badge--adv' : ''); ?>"><?php echo e(level_label($course['level'])); ?></span>
                            <span class="course-card__count"><?php echo (int) $course['lessons_count']; ?> درس</span>
                        </div>
                        <h3><?php echo e($course['name']); ?></h3>
                        <p><?php echo e($course['description']); ?></p>
                        <?php if ($user && is_enrolled($user['id'], $course['id'])) { ?>
                            <div class="progress-bar"><span style="width: <?php echo (int) $progress['percent']; ?>%"></span></div>
                            <div class="course-card__meta">
                                <span><?php echo (int) $progress['done']; ?> من <?php echo (int) $progress['total']; ?> درس</span>
                                <a class="lesson-card__go" href="course.php?id=<?php echo (int) $course['id']; ?>">كمّلي</a>
                            </div>
                        <?php } else { ?>
                            <div class="course-card__meta">
                                <span>مجاناً</span>
                                <a class="lesson-card__go" href="course.php?id=<?php echo (int) $course['id']; ?>">تفاصيل الكورس</a>
                            </div>
                        <?php } ?>
                    </article>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
