<?php
/**
 * الهيدر المشترك لكل صفحات الموقع
 * كل صفحة بتحدد قبل include:
 *   $base       = '' للصفحات الرئيسية أو '../' لصفحات الأدمن
 *   $page_title = عنوان الصفحة
 *   $active     = اسم الصفحة النشطة (home / lessons / account)
 */
$base       = isset($base) ? $base : '';
$page_title = isset($page_title) ? $page_title : SITE_TAGLINE;
$active     = isset($active) ? $active : '';
$user       = current_user();
$flash      = take_flash();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($page_title); ?> | <?php echo e(SITE_NAME); ?></title>
    <meta name="description" content="<?php echo e(SITE_TAGLINE); ?>">
    <link rel="icon" href="<?php echo $base; ?>assets/img/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?php echo $base; ?>assets/css/style.css">
</head>
<body>
<a class="skip-link" href="#main">تخطّي إلى المحتوى</a>

<header class="site-header">
    <div class="container site-header__inner">
        <a class="brand" href="<?php echo $base; ?>index.php">
            <span class="brand__mark" aria-hidden="true">
                <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12.5 9 6 16l6.5 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M19.5 9 26 16l-6.5 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M17.5 7.5 14.5 24.5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                </svg>
            </span>
            <span class="brand__text">
                <strong>تعليم برمجة</strong>
                <small>من الصفر خطوة بخطوة</small>
            </span>
        </a>

        <nav class="nav" aria-label="القائمة الرئيسية">
            <a class="<?php echo $active === 'home' ? 'is-active' : ''; ?>" href="<?php echo $base; ?>index.php">الرئيسية</a>
            <a class="<?php echo $active === 'fields' ? 'is-active' : ''; ?>" href="<?php echo $base; ?>fields.php">المجالات</a>
            <a class="<?php echo $active === 'courses' ? 'is-active' : ''; ?>" href="<?php echo $base; ?>courses.php">الكورسات</a>
            <a class="<?php echo $active === 'refs' ? 'is-active' : ''; ?>" href="<?php echo $base; ?>languages.php">اللغات</a>
            <a class="<?php echo $active === 'about' ? 'is-active' : ''; ?>" href="<?php echo $base; ?>about.php">عن الموقع</a>
            <a class="<?php echo $active === 'contact' ? 'is-active' : ''; ?>" href="<?php echo $base; ?>contact.php">اتصل بنا</a>
            <?php if ($user) { ?>
                <a class="<?php echo $active === 'account' ? 'is-active' : ''; ?>" href="<?php echo $base; ?>account.php">حسابي</a>
                <?php if ($user['role'] === 'admin') { ?>
                    <a class="<?php echo $active === 'admin' ? 'is-active' : ''; ?>" href="<?php echo $base; ?>admin/index.php">لوحة الإدارة</a>
                <?php } ?>
            <?php } ?>
        </nav>

        <div class="header-actions">
            <?php if ($user) { ?>
                <span class="user-chip" title="تسجيل الدخول نشط">
                    <span class="user-chip__dot" aria-hidden="true"></span>
                    <?php echo e($user['name']); ?>
                </span>
                <a class="btn btn--ghost btn--sm" href="<?php echo $base; ?>logout.php">خروج</a>
            <?php } else { ?>
                <a class="btn btn--ghost btn--sm" href="<?php echo $base; ?>login.php">دخول</a>
                <a class="btn btn--primary btn--sm" href="<?php echo $base; ?>signup.php">حساب جديد</a>
            <?php } ?>
        </div>
    </div>
</header>

<?php if ($flash) { ?>
    <div class="container">
        <div class="flash flash--<?php echo e($flash['type']); ?>" role="status">
            <?php echo e($flash['text']); ?>
        </div>
    </div>
<?php } ?>

<main id="main">
