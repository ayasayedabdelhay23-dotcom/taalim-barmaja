<?php
/** بحث شامل في المجالات والكورسات والدروس واللغات */
require_once __DIR__ . '/includes/bootstrap.php';

$q       = isset($_GET['q']) ? trim($_GET['q']) : '';
$results = array('fields' => array(), 'courses' => array(), 'lessons' => array(), 'languages' => array());
$total   = 0;

if ($q !== '') {
    $results = search_catalog($q);
    $total   = count($results['fields']) + count($results['courses']) + count($results['lessons']) + count($results['languages']);
}

$base = ''; $active = 'fields'; $page_title = $q !== '' ? 'بحث: ' . $q : 'بحث';
require __DIR__ . '/includes/header.php';
?>
<section class="section section--tight">
    <div class="container">
        <div class="section__head">
            <div>
                <h2><?php echo $q !== '' ? 'نتايج البحث' : 'ابحثي في الكتالوج'; ?></h2>
                <p><?php echo $q !== '' ? 'عن «' . e($q) . '»: ' . $total . ' نتيجة.' : 'اكتبي مجال، لغة، أو اسم درس.'; ?></p>
            </div>
        </div>

        <form class="search-form" method="get" action="search.php" style="margin-bottom: 28px;">
            <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="مثلًا: بايثون، أمن، قواعد بيانات" aria-label="بحث">
            <button class="btn btn--primary" type="submit">بحث</button>
        </form>

        <?php if ($q !== '' && !$total) { ?>
            <div class="empty"><h3>مفيش نتايج</h3><p>جرّبي كلمة أقصر أو مختلفة.</p><a class="btn btn--ghost btn--sm" href="fields.php">كل المجالات</a></div>
        <?php } ?>

        <?php if ($results['fields']) { ?>
            <h3 class="search-group">المجالات</h3>
            <div class="fields-grid">
                <?php foreach ($results['fields'] as $field) { ?>
                    <a class="field-card" href="field.php?slug=<?php echo e($field['slug']); ?>">
                        <span class="field-card__icon"><?php echo e($field['icon']); ?></span>
                        <h3><?php echo e($field['name']); ?></h3>
                        <p><?php echo e($field['tagline']); ?></p>
                    </a>
                <?php } ?>
            </div>
        <?php } ?>

        <?php if ($results['courses']) { ?>
            <h3 class="search-group">الكورسات</h3>
            <div class="courses-grid">
                <?php foreach ($results['courses'] as $course) { ?>
                    <article class="course-card">
                        <div class="course-card__top">
                            <span class="badge"><?php echo e(level_label($course['level'])); ?></span>
                            <span class="course-card__count"><?php echo e($course['field_name']); ?></span>
                        </div>
                        <h3><a href="course.php?id=<?php echo (int) $course['id']; ?>"><?php echo e($course['name']); ?></a></h3>
                        <p><?php echo e($course['description']); ?></p>
                    </article>
                <?php } ?>
            </div>
        <?php } ?>

        <?php if ($results['lessons']) { ?>
            <h3 class="search-group">الدروس</h3>
            <div class="lesson-list">
                <?php foreach ($results['lessons'] as $lesson) { ?>
                    <div class="lesson-row">
                        <span class="lesson-row__num"><?php echo (int) $lesson['position']; ?></span>
                        <div class="lesson-row__main">
                            <a href="lesson.php?id=<?php echo (int) $lesson['id']; ?>"><strong><?php echo e($lesson['title']); ?></strong></a>
                            <span class="muted"><?php echo e($lesson['course_name']); ?><?php echo $lesson['field_name'] ? ' · ' . e($lesson['field_name']) : ''; ?></span>
                        </div>
                        <div class="lesson-row__side"><span class="muted"><?php echo (int) $lesson['duration_minutes']; ?> د</span></div>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>

        <?php if ($results['languages']) { ?>
            <h3 class="search-group">اللغات</h3>
            <div class="lang-grid">
                <?php foreach ($results['languages'] as $language) { ?>
                    <div class="lang-card">
                        <strong><?php echo e($language['name']); ?></strong>
                        <span class="muted"><?php echo e($language['use_case']); ?></span>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
