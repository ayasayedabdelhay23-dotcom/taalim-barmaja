<?php
/**
 * الصفحة الرئيسية
 */
require_once __DIR__ . '/includes/bootstrap.php';

$courses    = get_courses();
$total      = count($courses);
$all_lessons = get_lessons();
$lessons_total = count($all_lessons);
$first      = $lessons_total ? $all_lessons[0] : null;
$featured   = array_slice($courses, 0, 2);
$user       = current_user();
$done_ids   = completed_lesson_ids($user ? $user['id'] : null);

$base       = '';
$active     = 'home';
$page_title = 'تعلّم البرمجة من الصفر بالعربي';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero__grid">
        <div class="hero__content">
            <span class="hero__badge"><span class="dot"></span> كورس بايثون كامل · مجاناً 100%</span>
            <h1 class="hero__title">اتعلّم البرمجة من الصفر، <em>سطر بسطر</em></h1>
            <p class="hero__lead">
                دروس بايثون بالعربي، بأسلوب بسيط ومن غير تعقيد. من أول ما تعرف إيه هي البرمجة،
                لحد ما تبني أول مشروع كامل بإيدك.
            </p>
            <div class="hero__actions">
                <?php if ($first) { ?>
                    <a class="btn btn--accent" href="lesson.php?id=<?php echo (int) $first['id']; ?>">ابدأ من الدرس الأول</a>
                <?php } ?>
                <a class="btn btn--ghost" href="courses.php">شوف الكورسات</a>
            </div>
            <div class="hero__stats">
                <div class="stat">
                    <span class="stat__num"><?php echo (int) $total; ?></span>
                    <span class="stat__label">كورس متاح</span>
                </div>
                <div class="stat">
                    <span class="stat__num">من الصفر</span>
                    <span class="stat__label">مش محتاج خبرة</span>
                </div>
                <div class="stat">
                    <span class="stat__num">بايثون</span>
                    <span class="stat__label">لغة الكورس</span>
                </div>
                <div class="stat">
                    <span class="stat__num">مجاناً</span>
                    <span class="stat__label">التكلفة</span>
                </div>
            </div>
        </div>

        <div class="hero__visual" aria-hidden="true">
            <div class="code-card">
                <div class="code-card__bar">
                    <span class="dot"></span><span class="dot"></span><span class="dot"></span>
                    <span class="code-card__file">first_program.py</span>
                </div>
<pre><span class="tok-cm"># أول برنامج بايثون</span>
name = <span class="tok-str">"Coder"</span>
age = <span class="tok-num">18</span>

<span class="tok-fn">print</span>(<span class="tok-str">"Hello"</span>, name)

<span class="tok-kw">if</span> age &gt;= <span class="tok-num">18</span>:
    <span class="tok-fn">print</span>(<span class="tok-str">"Let's learn Python!"</span>)</pre>
                <div class="code-card__out"><b>›</b> Hello Coder<br><b>›</b> Let's learn Python!</div>
            </div>
        </div>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <div class="features">
            <article class="feature">
                <div class="feature__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5V5.5z"/>
                        <path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H20v3H6.5"/>
                        <path d="M9 8h7"/>
                    </svg>
                </div>
                <h3>بالعربي وبساطة</h3>
                <p>شرح من غير مصطلحات معقدة. كل مفهوم بمثال بسيط تقدر تجربه بنفسك في نفس اللحظة.</p>
            </article>
            <article class="feature">
                <div class="feature__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 7 4 12l5 5"/>
                        <path d="M15 7l5 5-5 5"/>
                    </svg>
                </div>
                <h3>تطبيق عملي</h3>
                <p>كل درس فيه كود جاهز تجربه، وتمارين صغيرة في الآخر تثبّت اللي اتعلمته.</p>
            </article>
            <article class="feature">
                <div class="feature__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 20h4v-4h4v-4h4V8h4"/>
                        <path d="M4 20V20"/>
                    </svg>
                </div>
                <h3>من الصفر خالص</h3>
                <p>مش محتاج أي خبرة سابقة. أول درس بيبدأ من تعريف البرمجة نفسها، وإيه اللي بيحصل جوه الكمبيوتر.</p>
            </article>
        </div>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <div class="section__head">
            <div>
                <h2>مجالات البرمجة</h2>
                <p>من أساسيات البرمجة لحد الأمن السيبراني والذكاء الاصطناعي. اختاري مجالك وابدأي.</p>
            </div>
            <a class="section__link" href="fields.php">كل المجالات ←</a>
        </div>
        <div class="fields-grid">
            <?php foreach (array_slice(get_fields(), 0, 8) as $field) { ?>
                <a class="field-card" href="field.php?slug=<?php echo e($field['slug']); ?>">
                    <span class="field-card__icon"><?php echo e($field['icon']); ?></span>
                    <h3><?php echo e($field['name']); ?></h3>
                    <p><?php echo e($field['tagline']); ?></p>
                    <div class="field-card__meta">
                        <span><?php echo (int) $field['courses_count']; ?> كورس</span>
                        <span><?php echo (int) $field['lessons_count']; ?> درس</span>
                    </div>
                </a>
            <?php } ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section__head">
            <div>
                <h2>مسار التعلّم</h2>
                <p>خمس مراحل مرتبة، كل مرحلة بتبني على اللي قبلها.</p>
            </div>
            <a class="section__link" href="courses.php">كل الكورسات ←</a>
        </div>
        <div class="path">
            <div class="path__step"><h4>الأساسيات</h4><span>إيه هي البرمجة، وتثبيت بايثون</span></div>
            <div class="path__step"><h4>المتغيرات</h4><span>تخزين البيانات وأنواعها</span></div>
            <div class="path__step"><h4>الشروط</h4><span>if و else وقرارات الكود</span></div>
            <div class="path__step"><h4>الحلقات</h4><span>for و while والتكرار</span></div>
            <div class="path__step"><h4>الدوال والقوائم</h4><span>تنظيم الكود وأول مشروع</span></div>
        </div>
    </div>
</section>

<?php if ($featured) { ?>
<section class="section section--tight">
    <div class="container">
        <div class="section__head">
            <div>
                <h2>الكورسات</h2>
                <p>كورس للمبتدئين من الصفر، وكورس تاني للمستوى المتوسط.</p>
            </div>
            <a class="section__link" href="courses.php">كل الكورسات ←</a>
        </div>
        <div class="courses-grid">
            <?php foreach ($featured as $course) { ?>
                <article class="course-card">
                    <div class="course-card__top">
                        <span class="badge<?php echo $course['level'] === 'intermediate' ? ' badge--mid' : ''; ?>"><?php echo e(level_label($course['level'])); ?></span>
                        <span class="course-card__count"><?php echo (int) $course['lessons_count']; ?> درس</span>
                    </div>
                    <h3><?php echo e($course['name']); ?></h3>
                    <p><?php echo e($course['description']); ?></p>
                    <div class="course-card__meta">
                        <span>مجاناً</span>
                        <a class="lesson-card__go" href="course.php?id=<?php echo (int) $course['id']; ?>">تفاصيل الكورس</a>
                    </div>
                </article>
            <?php } ?>
        </div>
    </div>
</section>
<?php } ?>

<section class="section">
    <div class="container">
        <div class="cta">
            <div>
                <h2>جاهز تبدأ؟</h2>
                <p>اعمل حسابك مجاناً، وتقدّمك في الدروس هيفضل محفوظ معاك في أي وقت ترجع.</p>
            </div>
            <?php if ($user) { ?>
                <a class="btn btn--accent" href="account.php">روح لحسابي</a>
            <?php } else { ?>
                <a class="btn btn--accent" href="signup.php">اعمل حساب جديد</a>
            <?php } ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
