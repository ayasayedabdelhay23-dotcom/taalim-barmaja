<?php
/**
 * تعبئة بيانات تجريبية (كورسات ودروس وتمارين) - للتطوير بس
 * -------------------------------------------------
 * من سطر الأوامر فقط:
 *   php install/demo-seed.php
 * مش بيشتغل من المتصفح، ومش بيشتغل لو APP_ENV مش development.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/../includes/bootstrap.php';

if (!defined('APP_ENV') || APP_ENV !== 'development') {
    fwrite(STDERR, "التعبئة التجريبية متاحة في بيئة التطوير بس (APP_ENV = development).\n");
    exit(1);
}

$existing = (int) db()->query('SELECT COUNT(*) FROM lessons')->fetchColumn();
if ($existing > 0) {
    fwrite(STDOUT, "الدروس موجودة بالفعل ({$existing} درس). مش محتاج تشغّل الملف تاني.\n");
    exit;
}

$courses = array(
    1 => array(
        'name'        => 'تعلم البرمجة من الصفر: بايثون',
        'description' => 'كورس البداية: من إيه هي البرمجة، لتثبيت بايثون، للمتغيرات والشروط والحلقات. مناسب للي ماعندهاش أي خبرة.',
        'level'       => 'beginner',
    ),
    2 => array(
        'name'        => 'بايثون للمستوى المتوسط: الدوال والقوائم',
        'description' => 'المرحلة اللي بعد الأساسيات: الدوال والقوائم، وبعدها مشروع صغير كامل بحاسبة درجات.',
        'level'       => 'intermediate',
    ),
);

$lessons = array();

// ------------------------------------------------------------------
$lessons[] = array(
    'title'    => 'إيه هي البرمجة وليه بايثون؟',
    'summary'  => 'أول خطوة: نفهم البرمجة يعني إيه، وإزاي الكمبيوتر بينفّذ الكلام اللي بنكتبه، وليه اخترنا بايثون.',
    'level'    => 'beginner',
    'duration' => 7,
    'course'   => 1,
    'position' => 1,
    'body'     => <<<'HTML'
<p>قبل ما نكتب أي كود، محتاجين نفهم إيه اللي بيحصل جوّه الكمبيوتر. الكمبيوتر آلة سريعة جدًا، بس مش «ذكي» بالمعنى اللي إحنا متخيلينه: هو بينفّذ الأوامر اللي بنقولها له بالترتيب، ومش بيصحّح لنا غلطتنا.</p>

<h2>البرمجة يعني إيه؟</h2>
<p>البرمجة هي إنك تكتب خطوات واضحة ومحدّدة للكمبيوتر عشان ينفّذها. كل خطوة اسمها <strong>أمر</strong>، ومجموعة الأوامر المرتّبة اسمها <strong>برنامج</strong>.</p>
<ul>
    <li>البرنامج بيشتغل من فوق لتحت، سطر بعد سطر.</li>
    <li>لو كتبت أمر غلط، النتيجة هتطلع غلط. الكمبيوتر بيعمل اللي كتبتيه بالحرف.</li>
    <li>اللغة اللي بنكتب بيها هي الوسيط: بنكتب بلغة قريبة من الإنجليزي، وفي برنامج تاني بيترجمها للكمبيوتر.</li>
</ul>

<h2>ليه بايثون؟</h2>
<p>بايثون من أسهل اللغات للبداية، لأن الكود بتاعها بيقرأ زي الجُمل العادية:</p>

<pre><code>print("أهلاً بالعالم")</code></pre>

<p>سطر واحد، ومفهوم. وكمان:</p>
<ul>
    <li>بتشتغل على ويندوز وماك ولينكس من غير تغيير.</li>
    <li>مستخدمة في مجالات كتير: مواقع، تحليل بيانات، ذكاء اصطناعي، أتمتة مهام.</li>
    <li>مجتمع كبير، فأي مشكلة تقابلك هتلاقي ليها حل مكتوب.</li>
</ul>

<blockquote>قاعدة مهمة من أول يوم: الكود بيتكتب مرة، وبيتقرأ عشر مرات. اكتبي كود واضح مش كود «شاطر».</blockquote>

<h2>تمرين الدرس</h2>
<ol>
    <li>اكتبي في ورقة 5 خطوات بسيطة لعمل كوباية شاي، كأنك بتشرحيها لطفل.</li>
    <li>لاحظي إن أي خطوة ناقصة بتخلي النتيجة غلط. ده بالظبط اللي بيحصل في البرمجة.</li>
</ol>
HTML
);

// ------------------------------------------------------------------
$lessons[] = array(
    'title'    => 'تثبيت بايثون وأول برنامج ليك',
    'summary'  => 'تنزيل بايثون على جهازك، التأكد إنه شغّال، وكتابة وتشغيل أول برنامج بنفسك.',
    'level'    => 'beginner',
    'duration' => 8,
    'course'   => 1,
    'position' => 2,
    'body'     => <<<'HTML'
<p>في الدرس ده هنركّب بايثون على الجهاز، ونكتب أول برنامج ونشغّله بإيدينا.</p>

<h2>1. التنزيل</h2>
<ol>
    <li>افتحي الموقع الرسمي <strong>python.org</strong> وروحي لصفحة Downloads.</li>
    <li>نزّلي آخر نسخة مناسبة لنظامك (ويندوز أو ماك).</li>
    <li>في ويندوز، مهم جدًا تعلّمي على <strong>Add Python to PATH</strong> قبل ما تدوسي Install. لو نسيتيها، الأوامر مش هتشتغل من الـ Terminal.</li>
</ol>

<h2>2. التأكد إن التثبيت تمام</h2>
<p>افتحي الـ Terminal (في ويندوز: Command Prompt أو PowerShell) واكتبي:</p>

<pre><code>python --version</code></pre>

<p>لو ظهر رقم زي <code>Python 3.12.1</code> يبقى تمام. لو ظهرت رسالة خطأ، غالبًا PATH محتاج تعديل.</p>

<h2>3. أول برنامج</h2>
<p>افتحي أي محرّر نصوص (VS Code أفضل اختيار)، واعملي ملف اسمه <code>first.py</code>، واكتبي فيه:</p>

<pre><code>print("أهلاً بيكي في بايثون")
print("ده أول برنامج ليّا")</code></pre>

<p>احفظي الملف، وبعدين من الـ Terminal في نفس الفولدر:</p>

<pre><code>python first.py</code></pre>

<p>هتلاقي السطرين طلعوا على الشاشة. مبروك، إنتي كتبتي وشغّلتي برنامج.</p>

<h2>أخطاء شائعة</h2>
<ul>
    <li><code>python: command not found</code>، بايثون مش في الـ PATH، أو الاسم عندك <code>python3</code>.</li>
    <li>نسيتي الأقواس أو علامات التنصيص، بايثون هيرفض يشغّل الملف ويقول لك رقم السطر.</li>
    <li>الملف متحفظش بامتداد <code>.py</code>.</li>
</ul>

<h2>تمرين الدرس</h2>
<p>اكتبي برنامج فيه 3 أسطر <code>print</code>: اسمك، سنتك، والهدف اللي عايزة توصلي له من تعلم البرمجة.</p>
HTML
);

// ------------------------------------------------------------------
$lessons[] = array(
    'title'    => 'المتغيرات وأنواع البيانات والتعليقات',
    'summary'  => 'إزاي نخزّن البيانات في متغيرات، وأنواع البيانات الأساسية في بايثون، وإزاي نكتب تعليقات تفهّم الكود.',
    'level'    => 'beginner',
    'duration' => 10,
    'course'   => 1,
    'position' => 3,
    'body'     => <<<'HTML'
<p>المتغيّر هو «صندوق» بنحط فيه قيمة ونسميه باسم، وبعد كده نستخدم الاسم بدل القيمة.</p>

<pre><code>name = "Yoka"
age = 23
height = 1.65
is_student = True

print(name, age)</code></pre>

<h2>أنواع البيانات الأساسية</h2>
<ul>
    <li><strong>نص (str)</strong>: محتوى بين علامات تنصيص، زي <code>"مرحبا"</code>.</li>
    <li><strong>عدد صحيح (int)</strong>: زي <code>23</code>.</li>
    <li><strong>عدد عشري (float)</strong>: زي <code>1.65</code>.</li>
    <li><strong>صح/غلط (bool)</strong>: <code>True</code> أو <code>False</code>، بحرف كبير في الأول.</li>
</ul>

<p>لمعرفة نوع أي قيمة:</p>

<pre><code>print(type(age))      # &lt;class 'int'&gt;
print(type(name))     # &lt;class 'str'&gt;</code></pre>

<h2>قواعد تسمية المتغيرات</h2>
<ul>
    <li>الاسم يبدأ بحرف أو <code>_</code>، مش برقم.</li>
    <li>مفيش مسافات: استخدمي <code>_</code> زي <code>student_name</code>.</li>
    <li>حروف كبيرة وصغيرة مختلفين: <code>Age</code> مش نفس <code>age</code>.</li>
    <li>اختاري اسم بيوصف المحتوى: <code>price</code> أحسن من <code>x</code>.</li>
</ul>

<h2>التعليقات</h2>
<p>التعليق سطر بيشرح الكود ومش بيتنفّذ:</p>

<pre><code># ده تعليق، بايثون بيتجاهله
price = 100  # سعر المنتج بالجنيه</code></pre>

<blockquote>تعليق واحد كويس بيوفّر عليكي ربع ساعة بعد شهر لما ترجعي للكود.</blockquote>

<h2>تمرين الدرس</h2>
<p>اعملي 4 متغيرات: اسمك، سنتك، مدينتك، وهل بتدرسي برمجة ولا لأ. واطبعي جملة واحدة تجمعهم كلهم.</p>
HTML
);

// ------------------------------------------------------------------
$lessons[] = array(
    'title'    => 'الشروط: if و else',
    'summary'  => 'إزاي نخلي البرنامج ياخد قرار بنفسه حسب الشرط، مع elif والمسافات البادئة اللي لازم تفهميها صح.',
    'level'    => 'beginner',
    'duration' => 9,
    'course'   => 1,
    'position' => 4,
    'body'     => <<<'HTML'
<p>الشروط هي اللي بتخلي البرنامج «يفكر»: لو كذا حصل، اعمل كذا، غير كده اعمل حاجة تانية.</p>

<pre><code>age = 20

if age &gt;= 18:
    print("تقدر تسجّل")
else:
    print("لسه صغير")</code></pre>

<h2>المقارنات</h2>
<ul>
    <li><code>==</code> يساوي (مش <code>=</code> اللي بتخزّن قيمة).</li>
    <li><code>!=</code> مش يساوي.</li>
    <li><code>&gt;</code> أكبر، <code>&lt;</code> أصغر، <code>&gt;=</code> أكبر أو يساوي، <code>&lt;=</code> أصغر أو يساوي.</li>
</ul>

<h2>أكتر من احتمال: elif</h2>

<pre><code>score = 75

if score &gt;= 90:
    print("امتياز")
elif score &gt;= 75:
    print("جيد جدًا")
elif score &gt;= 50:
    print("ناجح")
else:
    print("راسب")</code></pre>

<p>بايثون بيقرأ الشروط بالترتيب، وأول شرط يتحقق بينفّذه ويطنّش الباقي.</p>

<h2>المسافات البادئة (Indentation)</h2>
<p>في بايثون المسافة مش تنظيم شكل بس، دي جزء من اللغة. السطر اللي جوه الشرط لازم يكون مزحوز 4 مسافات. لو نسيتي، هيطلع خطأ <code>IndentationError</code>.</p>

<h2>أخطاء شائعة</h2>
<ul>
    <li>استخدام <code>=</code> بدل <code>==</code> في المقارنة.</li>
    <li>نسيان النقطتين <code>:</code> بعد الشرط.</li>
    <li>خلط المسافات والتاب في نفس الملف.</li>
</ul>

<h2>تمرين الدرس</h2>
<p>برنامج بياخد رقم من المستخدم ويقول له: موجب ولا سالب ولا صفر. (هنتعلم الإدخال في الدرس الجاي، فاستخدمي قيمة ثابتة دلوقتي).</p>
HTML
);

// ------------------------------------------------------------------
$lessons[] = array(
    'title'    => 'الحلقات: for و while',
    'summary'  => 'تكرار الكود من غير ما نكتبه عشر مرات، والفرق بين for و while، ومتى نستخدم break و continue.',
    'level'    => 'beginner',
    'duration' => 11,
    'course'   => 1,
    'position' => 5,
    'body'     => <<<'HTML'
<p>الحلقة بتخلّي الكود يتكرر. بدل ما تكتبي <code>print</code> خمس مرات، تكتبيه مرة واحدة والحلقة تكرره.</p>

<h2>for مع range</h2>

<pre><code>for i in range(5):
    print("الدرس رقم", i)</code></pre>

<p>ده هيطبع 0 1 2 3 4. لاحظي إن <code>range(5)</code> بيبدأ من صفر وبيقف قبل 5.</p>

<pre><code>for i in range(1, 6):
    print(i)          # من 1 لـ 5

for i in range(0, 10, 2):
    print(i)          # 0 2 4 6 8</code></pre>

<h2>while</h2>
<p>الحلقة دي بتفضل شغالة طول ما الشرط صح:</p>

<pre><code>counter = 1

while counter &lt;= 3:
    print("المحاولة", counter)
    counter = counter + 1</code></pre>

<blockquote>لو نسيتي تحديث <code>counter</code> جوه الحلقة، هتلفّ للأبد. ده أشهر خطأ في while.</blockquote>

<h2>break و continue</h2>

<pre><code>for number in range(1, 11):
    if number == 5:
        break        # اخرج من الحلقة خالص
    print(number)

for number in range(1, 11):
    if number % 2 == 0:
        continue     # تخطّي الباقي وروح للدورة اللي بعدها
    print(number)    # الأرقام الفردية بس</code></pre>

<h2>تمرين الدرس</h2>
<p>اكتبي برنامج بيطبع جدول ضرب الرقم 7 من 1 لـ 10 باستخدام <code>for</code>، وبعدين نفس الجدول بـ <code>while</code>.</p>
HTML
);

// ------------------------------------------------------------------
$lessons[] = array(
    'title'    => 'الدوال (Functions)',
    'summary'  => 'إزاي تحوّلي الكود المتكرر لدالة واحدة قابلة لإعادة الاستخدام، مع المعاملات وقيمة الإرجاع.',
    'level'    => 'intermediate',
    'duration' => 10,
    'course'   => 2,
    'position' => 1,
    'body'     => <<<'HTML'
<p>الدالة هي كتلة كود ليها اسم، بتنفّذ مهمة واحدة، وتقدر تستخدميها كذا مرة من غير ما تكرري الكود.</p>

<pre><code>def greet(name):
    print("أهلاً", name)

greet("Yoka")
greet("Ali")</code></pre>

<h2>المعاملات وقيمة الإرجاع</h2>

<pre><code>def add(a, b):
    return a + b

result = add(3, 5)
print(result)      # 8</code></pre>

<ul>
    <li><code>def</code> بتعرّف الدالة.</li>
    <li>اللي جوه الأقواس اسمهم <strong>معاملات</strong> (parameters).</li>
    <li><code>return</code> بترجّع النتيجة للمكان اللي ناديت منه الدالة.</li>
    <li>لو مفيش <code>return</code>، الدالة بترجّع <code>None</code>.</li>
</ul>

<h2>قيم افتراضية</h2>

<pre><code>def power(number, exponent=2):
    return number ** exponent

print(power(5))       # 25
print(power(2, 3))    # 8</code></pre>

<h2>ليه الدوال مهمة؟</h2>
<ul>
    <li>الكود بيتكتب مرة وبيتستخدم كتير.</li>
    <li>لو فيه غلط، بتصلحيه في مكان واحد.</li>
    <li>الكود بيبقى أسهل في القراءة: <code>calculate_total()</code> أوضح من 15 سطر متلخبطين.</li>
</ul>

<h2>تمرين الدرس</h2>
<p>اكتبي دالة اسمها <code>average</code> بتاخد 3 أرقام وبترجّع المتوسط، واستخدميها مع 3 مجموعات مختلفة من الأرقام.</p>
HTML
);

// ------------------------------------------------------------------
$lessons[] = array(
    'title'    => 'القوائم (Lists)',
    'summary'  => 'تخزين مجموعة قيم في متغير واحد، والوصول ليها وتعديلها واللف عليها بحلقة.',
    'level'    => 'intermediate',
    'duration' => 9,
    'course'   => 2,
    'position' => 2,
    'body'     => <<<'HTML'
<p>القائمة بتخزّن أكتر من قيمة في متغير واحد، بترتيب.</p>

<pre><code>languages = ["Python", "PHP", "JavaScript"]

print(languages[0])    # Python
print(languages[-1])   # JavaScript (آخر عنصر)
print(len(languages))  # 3</code></pre>

<h2>تعديل القائمة</h2>

<pre><code>languages.append("SQL")      # إضافة في الآخر
languages[1] = "PHP 8"        # تعديل عنصر
languages.remove("SQL")       # حذف بالقيمة
last = languages.pop()        # حذف آخر عنصر وترجيعه</code></pre>

<h2>اللف على القائمة</h2>

<pre><code>for language in languages:
    print("أتعلم", language)</code></pre>

<h2>ترتيب وقطعة من القائمة</h2>

<pre><code>numbers = [5, 2, 9, 1]
numbers.sort()            # [1, 2, 5, 9]
print(numbers[0:2])       # [1, 2]
print(sum(numbers))       # 17</code></pre>

<blockquote>فهرسة القائمة بتبدأ من صفر. ده سبب معظم الأخطاء في البداية، خصوصًا مع <code>IndexError</code>.</blockquote>

<h2>تمرين الدرس</h2>
<p>اعملي قائمة بأسماء 5 دروس من الكورس، اطبعي أول وأخر درس، وبعدين اطبعتيهم كلهم مرقّمين باستخدام <code>for</code> و<code>enumerate</code>.</p>
HTML
);

// ------------------------------------------------------------------
$lessons[] = array(
    'title'    => 'مشروع صغير: حاسبة الدرجات',
    'summary'  => 'نجمّع كل اللي اتعلمناه في برنامج واحد: بياخد درجات الطالب، بيحسب المتوسط، وبيطلع التقدير.',
    'level'    => 'intermediate',
    'duration' => 14,
    'course'   => 2,
    'position' => 3,
    'body'     => <<<'HTML'
<p>ده أول مشروع كامل. هنستخدم المتغيرات، الشروط، الحلقات، الدوال، والقوائم في برنامج واحد مفيد.</p>

<h2>المطلوب</h2>
<ul>
    <li>البرنامج ياخد درجات 5 مواد من المستخدم.</li>
    <li>يحسب المتوسط.</li>
    <li>يطبع التقدير: امتياز / جيد جدًا / جيد / ناجح / راسب.</li>
    <li>يطبع أعلى درجة وأقل درجة.</li>
</ul>

<h2>الكود</h2>

<pre><code>def calculate_average(scores):
    return sum(scores) / len(scores)


def grade_label(average):
    if average &gt;= 90:
        return "امتياز"
    elif average &gt;= 75:
        return "جيد جدًا"
    elif average &gt;= 65:
        return "جيد"
    elif average &gt;= 50:
        return "ناجح"
    else:
        return "راسب"


scores = []

for i in range(1, 6):
    value = float(input("اكتب درجة المادة " + str(i) + ": "))
    scores.append(value)

average = calculate_average(scores)

print("المتوسط:", average)
print("التقدير:", grade_label(average))
print("أعلى درجة:", max(scores))
print("أقل درجة:", min(scores))</code></pre>

<h2>إزاي تختبرين البرنامج</h2>
<ol>
    <li>جرّبيه بدرجات عالية (95، 90، 88…) وشوفي التقدير.</li>
    <li>جرّبيه بدرجة صفر وشوفي هل النتيجة منطقية.</li>
    <li>جرّبي تدخّلي حروف بدل أرقام، وشوفي الخطأ اللي هيظهر، ده أول تعرّف على معالجة الأخطاء.</li>
</ol>

<h2>توسيع المشروع (اختياري)</h2>
<ul>
    <li>خزّني أسماء المواد جنب الدرجات في قاموس.</li>
    <li>اطبعي تقرير مرتّب من الأعلى للأقل.</li>
    <li>اسألي المستخدم لو عايز يحسب طالب تاني، وكرري بحلقة <code>while</code>.</li>
</ul>

<blockquote>لو المشروع ده اشتغل معاك من غير مساعدة، يبقى عدّيتي مرحلة «مبتدئ» بجد.</blockquote>
HTML
);

$now = date('Y-m-d H:i:s');

// إدخال الكورسات
$courseStmt = db()->prepare('INSERT INTO courses (name, description, level, is_published, created_at) VALUES (?, ?, ?, 1, ?)');
$courseIds  = array();
foreach ($courses as $key => $course) {
    $courseStmt->execute(array($course['name'], $course['description'], $course['level'], $now));
    $courseIds[$key] = (int) db()->lastInsertId();
}

// إدخال الدروس
$lessonStmt = db()->prepare(
    'INSERT INTO lessons (course_id, title, summary, video_url, body, duration_minutes, position, is_published, created_at, updated_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)'
);

$lessonIds = array();
foreach ($lessons as $lesson) {
    $lessonStmt->execute(array(
        $courseIds[$lesson['course']],
        $lesson['title'],
        $lesson['summary'],
        null,
        $lesson['body'],
        $lesson['duration'],
        $lesson['position'],
        $now,
        $now,
    ));
    $lessonIds[$lesson['course'] . '-' . $lesson['position']] = (int) db()->lastInsertId();
}

// تمارين (اختبارات قصيرة) لكل درس: سؤالين لكل درس
$exercises = array(
    array('position' => 1, 'correct' => 2, 'question' => 'إيه اللي بيعمله الكمبيوتر لما بنشغّل برنامج؟',
          'options' => array('بيصحّح الأخطاء لوحده', 'بينفّذ الأوامر بالترتيب اللي مكتوب بيه', 'بيسأل المستخدم رأيه', 'بيختار لغة عشوائية')),
    array('position' => 1, 'correct' => 3, 'question' => 'ليه بنتعلم بايثون في الكورس ده؟',
          'options' => array('لأنها اللغة الوحيدة الموجودة', 'لأنها أسرع لغة في العالم', 'لأن كودها قريب من اللغة الطبيعية وسهل للمبتدئين', 'لأنها مش محتاجة تثبيت')),
    array('position' => 2, 'correct' => 1, 'question' => 'إزاي نتأكد إن بايثون اتثبت صح على الجهاز؟',
          'options' => array('نكتب في الـ Terminal: python --version', 'نفتح الموقع الرسمي', 'نعمل restart للجهاز', 'نكتب print في ملف نصي')),
    array('position' => 2, 'correct' => 4, 'question' => 'امتداد ملف بايثون إيه؟',
          'options' => array('.php', '.html', '.txt', '.py')),
    array('position' => 3, 'correct' => 1, 'question' => 'نوع القيمة 1.65 في بايثون إيه؟',
          'options' => array('float', 'int', 'str', 'bool')),
    array('position' => 3, 'correct' => 2, 'question' => 'إزاي بنكتب تعليق في بايثون؟',
          'options' => array('بـ // قبل السطر', 'بـ # قبل السطر', 'بـ <!-- -->', 'بـ /* */')),
    array('position' => 4, 'correct' => 3, 'question' => 'لو شرط if مش متحقق وفيه else، إيه اللي بيحصل؟',
          'options' => array('بيطلع خطأ في الكود', 'بيتجاهل السطر', 'بينفّذ الكود اللي جوه else', 'بيعيد الشرط تاني')),
    array('position' => 4, 'correct' => 2, 'question' => 'المسافات البادئة (Indentation) في بايثون إيه دورها؟',
          'options' => array('للشكل بس ومش مهمة', 'جزء من اللغة، والسطر جوه الشرط لازم يكون مزحوز', 'اختيارية', 'بتتحوّل لتعليق')),
    array('position' => 5, 'correct' => 1, 'question' => 'range(5) بيطبع كام رقم؟',
          'options' => array('5 أرقام من 0 لـ 4', '4 أرقام', '6 أرقام', 'مش بيطبع حاجة')),
    array('position' => 5, 'correct' => 4, 'question' => 'أمر break بيعمل إيه؟',
          'options' => array('بيوقف البرنامج كله', 'بيتخطى الدورة الحالية بس', 'بيطبع الأرقام', 'بيخرج من الحلقة خالص')),
    array('position' => 6, 'correct' => 2, 'question' => 'لو الدالة مفيش فيها return، بترجّع إيه؟',
          'options' => array('صفر', 'None', 'خطأ', 'آخر قيمة جواها')),
    array('position' => 6, 'correct' => 1, 'question' => 'كلمة def بتعمل إيه؟',
          'options' => array('بتعرّف دالة جديدة', 'بتحذف دالة', 'بتستدعي دالة', 'بتطبع قيمة')),
    array('position' => 7, 'correct' => 3, 'question' => 'فهرسة القائمة في بايثون بتبدأ من رقم كام؟',
          'options' => array('واحد', 'آخر عنصر', 'صفر', 'عشوائي')),
    array('position' => 7, 'correct' => 1, 'question' => 'إزاي تضيفي عنصر في آخر القائمة؟',
          'options' => array('languages.append("SQL")', 'languages.remove("SQL")', 'languages.sort()', 'languages.pop()')),
    array('position' => 8, 'correct' => 4, 'question' => 'حاسبة الدرجات محتاجة إيه عشان تشتغل صح؟',
          'options' => array('سطر print بس', 'قاعدة بيانات', 'مكتبة خارجية', 'دالة لحساب المتوسط وشروط للتقدير')),
    array('position' => 8, 'correct' => 2, 'question' => 'إزاي نجمع درجات الطالب في المشروع؟',
          'options' => array('بمتغير واحد لكل مادة', 'بقائمة بنضيف فيها الدرجات', 'بملف نصي', 'مش محتاجين نجمعها')),
);

$exerciseStmt = db()->prepare(
    'INSERT INTO exercises (lesson_id, question, option_1, option_2, option_3, option_4, correct_option)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);

foreach ($exercises as $exercise) {
    $options = $exercise['options'];
    // رقم الدرس جوه كورسه: أول 5 دروس في كورس المبتدئين، والباقي في كورس المتوسط
    $ex_course = $exercise['position'] <= 5 ? 1 : 2;
    $ex_pos    = $exercise['position'] <= 5 ? $exercise['position'] : $exercise['position'] - 5;
    $exerciseStmt->execute(array(
        $lessonIds[$ex_course . '-' . $ex_pos],
        $exercise['question'],
        $options[0],
        $options[1],
        $options[2],
        $options[3],
        $exercise['correct'],
    ));
}

fwrite(STDOUT, "تم: اتضاف " . count($courses) . " كورسات، و" . count($lessons) . " دروس، و" . count($exercises) . " تمرين.\n");
