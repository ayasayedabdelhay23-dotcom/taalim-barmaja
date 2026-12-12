<?php
/** مرجع لغات البرمجة */
require_once __DIR__ . '/includes/bootstrap.php';
$languages = get_languages();
$base = ''; $active = 'fields'; $page_title = 'مرجع اللغات';
require __DIR__ . '/includes/header.php';
?>
<section class="section section--tight">
    <div class="container">
        <div class="section__head">
            <div>
                <h2>مرجع لغات البرمجة</h2>
                <p><?php echo count($languages); ?> لغة، كل واحدة بمجال استخدامها ومستوى صعوبتها.</p>
            </div>
        </div>
        <div class="toolbar">
            <form class="search-form" method="get" action="search.php">
                <input type="search" name="q" placeholder="دوّر على لغة" aria-label="بحث عن لغة برمجة">
                <button class="btn btn--primary btn--sm" type="submit">بحث</button>
            </form>
        </div>
        <div class="lang-grid">
            <?php foreach ($languages as $language) { ?>
                <div class="lang-card">
                    <div class="lang-card__top">
                        <strong dir="ltr"><?php echo e($language['name']); ?></strong>
                        <span class="badge<?php echo $language['difficulty'] === 'متوسط' ? ' badge--mid' : ($language['difficulty'] === 'صعب' ? ' badge--adv' : ''); ?>"><?php echo e($language['difficulty']); ?></span>
                    </div>
                    <p><?php echo e($language['description']); ?></p>
                    <span class="lang-card__use"><?php echo e($language['use_case']); ?></span>
                </div>
            <?php } ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
