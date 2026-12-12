<?php
/** فهرس مجالات البرمجة */
require_once __DIR__ . '/includes/bootstrap.php';

$user   = current_user();
$fields = get_fields();
$q      = isset($_GET['q']) ? trim($_GET['q']) : '';

if ($q !== '') {
    redirect('search.php?q=' . urlencode($q));
}

$base = ''; $active = 'fields'; $page_title = 'مجالات البرمجة';
require __DIR__ . '/includes/header.php';
?>
<section class="section section--tight">
    <div class="container">
        <div class="section__head">
            <div>
                <h2>مجالات البرمجة</h2>
                <p><?php echo count($fields); ?> مجال في الكتالوج. اختار المجال اللي يشدك وشوف الكورسات المتاحة.</p>
            </div>
        </div>
        <div class="toolbar">
            <form class="search-form" method="get" action="search.php">
                <input type="search" name="q" placeholder="دوّر على مجال أو درس" aria-label="بحث في المجالات والدروس">
                <button class="btn btn--primary btn--sm" type="submit">بحث</button>
            </form>
        </div>

        <div class="fields-grid">
            <?php foreach ($fields as $field) { ?>
                <a class="field-card" href="field.php?slug=<?php echo e($field['slug']); ?>">
                    <span class="field-card__icon" aria-hidden="true"><?php echo e($field['icon']); ?></span>
                    <h3><?php echo e($field['name']); ?></h3>
                    <p><?php echo e($field['tagline']); ?></p>
                    <div class="field-card__meta">
                        <span><?php echo (int) $field['courses_count']; ?> كورس</span>
                        <span><?php echo (int) $field['lessons_count']; ?> درس</span>
                    </div>
                </a>
            <?php } ?>
        </div>

        <div class="cta" style="margin-top: 40px;">
            <div>
                <h2>مش لاقي مجالك؟</h2>
                <p>جرّب البحث، أو شوف مرجع اللغات والمسارات الوظيفية.</p>
            </div>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a class="btn btn--accent" href="languages.php">مرجع اللغات</a>
                <a class="btn btn--ghost" href="careers.php">المسارات الوظيفية</a>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
