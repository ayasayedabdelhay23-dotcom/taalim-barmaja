<?php
/** صفحة مجال: الكورسات والدروس اللي جواه */
require_once __DIR__ . '/includes/bootstrap.php';

$user  = current_user();
$slug  = isset($_GET['slug']) ? trim($_GET['slug']) : '';
$field = $slug !== '' ? get_field_by_slug($slug) : null;

if (!$field) {
    http_response_code(404);
    $base = ''; $active = 'fields'; $page_title = 'المجال مش موجود';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container"><div class="empty"><h3>المجال ده مش موجود</h3><p>شوفي كل المجالات من صفحة المجالات.</p><a class="btn btn--primary btn--sm" href="fields.php">كل المجالات</a></div></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$courses  = get_field_courses($field['id']);
$lessons  = get_field_lessons($field['id']);
$done_ids = completed_lesson_ids($user ? $user['id'] : null);
$total    = count($lessons);
$done     = 0;
foreach ($lessons as $lesson) {
    if (in_array((int) $lesson['id'], $done_ids, true)) { $done++; }
}

$base = ''; $active = 'fields'; $page_title = $field['name'];
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <div class="lesson-hero">
        <div class="breadcrumb"><a href="index.php">الرئيسية</a> / <a href="fields.php">المجالات</a> / <?php echo e($field['name']); ?></div>
        <h1><?php echo e($field['name']); ?></h1>
        <div class="lesson-meta">
            <span class="badge"><?php echo e($field['icon']); ?></span>
            <span><?php echo count($courses); ?> كورس</span>
            <span><?php echo $total; ?> درس</span>
            <?php if ($user && $done) { ?><span class="badge badge--done">خلّصتي <?php echo $done; ?> من <?php echo $total; ?></span><?php } ?>
        </div>
        <p class="hero__lead" style="margin-top: 14px;"><?php echo e($field['description']); ?></p>
    </div>

    <div class="lesson-layout">
        <div>
            <h2 style="font-size: 22px; margin-bottom: 16px;">دروس المجال</h2>
            <?php if (!$lessons) { ?>
                <div class="empty"><h3>لسه مفيش دروس في المجال ده</h3><p>مسؤول الموقع بيضيف الدروس أول ما تبقى جاهزة.</p></div>
            <?php } else { ?>
                <div class="lesson-list">
                    <?php $currentCourse = 0; foreach ($lessons as $lesson) { ?>
                        <?php if ((int) $lesson['course_id'] !== $currentCourse) { $currentCourse = (int) $lesson['course_id']; ?>
                            <div class="lesson-list__course">
                                <strong><?php echo e($lesson['course_name']); ?></strong>
                                <span class="badge<?php echo $lesson['course_level'] === 'intermediate' ? ' badge--mid' : ($lesson['course_level'] === 'advanced' ? ' badge--adv' : ''); ?>"><?php echo e(level_label($lesson['course_level'])); ?></span>
                            </div>
                        <?php } ?>
                        <div class="lesson-row">
                            <span class="lesson-row__num"><?php echo (int) $lesson['position']; ?></span>
                            <div class="lesson-row__main">
                                <a href="lesson.php?id=<?php echo (int) $lesson['id']; ?>"><strong><?php echo e($lesson['title']); ?></strong></a>
                                <span class="muted"><?php echo e($lesson['summary']); ?></span>
                            </div>
                            <div class="lesson-row__side">
                                <span class="muted"><?php echo (int) $lesson['duration_minutes']; ?> د</span>
                                <?php if (in_array((int) $lesson['id'], $done_ids, true)) { ?><span class="badge badge--done">تم ✓</span><?php } ?>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>

        <aside class="lesson-aside">
            <div class="aside-card">
                <h3>كورسات المجال</h3>
                <ul class="aside-list">
                    <?php foreach ($courses as $course) { ?>
                        <li>
                            <a href="course.php?id=<?php echo (int) $course['id']; ?>">
                                <span><?php echo e($course['name']); ?></span>
                                <span class="idx"><?php echo (int) $course['lessons_count']; ?> دروس</span>
                            </a>
                        </li>
                    <?php } ?>
                </ul>
                <div class="aside-progress">
                    <a href="fields.php">← كل المجالات</a>
                </div>
            </div>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
