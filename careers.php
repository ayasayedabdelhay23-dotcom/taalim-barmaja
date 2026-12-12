<?php
/** المسارات الوظيفية */
require_once __DIR__ . '/includes/bootstrap.php';
$careers = get_careers();
$base = ''; $active = 'fields'; $page_title = 'المسارات الوظيفية';
require __DIR__ . '/includes/header.php';
?>
<section class="section section--tight">
    <div class="container">
        <div class="section__head">
            <div>
                <h2>المسارات الوظيفية</h2>
                <p>كل مسار: إيه شغله، وإيه الخطوات اللي توصلك له بالترتيب.</p>
            </div>
        </div>
        <div class="career-grid">
            <?php foreach ($careers as $career) { ?>
                <article class="career-card">
                    <h3><?php echo e($career['title']); ?></h3>
                    <p><?php echo e($career['description']); ?></p>
                    <p class="career-card__steps"><strong>الخطوات:</strong> <?php echo e($career['steps']); ?></p>
                </article>
            <?php } ?>
        </div>
        <div class="cta" style="margin-top: 36px;">
            <div><h2>ابدأي من مجال</h2><p>كل مسار مبني على مجالات موجودة في الكتالوج.</p></div>
            <a class="btn btn--accent" href="fields.php">كل المجالات</a>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
