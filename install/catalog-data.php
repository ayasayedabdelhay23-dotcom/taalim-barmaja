<?php
/**
 * بيانات كتالوج المجالات (مجالات البرمجة + اللغات + المسارات الوظيفية)
 * بيستخدمها install/catalog-seed.php
 */

return array(

    /* ================= المجالات ================= */
    'fields' => array(

        array(
            'slug' => 'fundamentals', 'name' => 'أساسيات البرمجة', 'icon' => '{ }', 'position' => 1,
            'tagline' => 'نقطة البداية لأي حد لسه بيبدأ',
            'description' => 'المتغيرات والشروط والحلقات والدوال: الحاجات اللي بتتكرر في كل لغة برمجة، مهما كان مجالك بعد كده.',
            'courses' => array(),
        ),

        array(
            'slug' => 'frontend', 'name' => 'تطوير الويب: الواجهة الأمامية', 'icon' => '</>', 'position' => 2,
            'tagline' => 'الصفحة اللي المستخدم بيشوفها ويلمسها',
            'description' => 'HTML و CSS و JavaScript: بناء صفحات الويب، تنسيقها، وتخليها تتفاعل مع المستخدم.',
            'courses' => array(
                array('name' => 'HTML و CSS و JavaScript من الصفر', 'level' => 'beginner',
                      'description' => 'من أول وسم HTML لتنسيق كامل بـ CSS، وبعدها أول تفاعل بـ JavaScript.',
                      'lessons' => array(
                          array('title' => 'أول صفحة HTML: الهيكل والعناصر', 'summary' => 'إيه هو الـ HTML، وإزاي تكتب أول صفحة بعنوان وفقرات وقايمة.', 'duration' => 10,
                                'body' => '<p>الـ HTML هي لغة توصيف، مش لغة برمجة: بتقول للمتصفح إيه العناصر اللي في الصفحة وترتيبها.</p><h2>الهيكل الأساسي</h2><pre><code>&lt;!DOCTYPE html&gt;
&lt;html lang="ar" dir="rtl"&gt;
  &lt;head&gt;
    &lt;title&gt;أول صفحة&lt;/title&gt;
  &lt;/head&gt;
  &lt;body&gt;
    &lt;h1&gt;أهلاً بيك&lt;/h1&gt;
    &lt;p&gt;ده أول سطر في صفحتي.&lt;/p&gt;
    &lt;ul&gt;
      &lt;li&gt;HTML&lt;/li&gt;
      &lt;li&gt;CSS&lt;/li&gt;
    &lt;/ul&gt;
  &lt;/body&gt;
&lt;/html&gt;</code></pre><ul><li><code>head</code> فيه بيانات الصفحة اللي مش بتظهر.</li><li><code>body</code> هو المحتوى اللي المستخدم بيشوفه.</li><li>الوسوم بتتقفل بالترتيب: آخر واحد اتفتح أول واحد يتقفل.</li></ul><blockquote>افتحي الصفحة في المتصفح بعد كل تعديل. أحسن طريقة تتعلمي بيها هي إنك تشوفي النتيجة فورًا.</blockquote><h2>تمرين الدرس</h2><p>اعملي صفحة تعريف بنفسك: عنوان، فقرة، وقايمة بثلاث مهارات بتتعلميها.</p>'),
                          array('title' => 'تنسيق الصفحة بـ CSS', 'summary' => 'المحددات (selectors) وصندوق العنصر (box model) والخطوط والألوان.', 'duration' => 12,
                                'body' => '<p>الـ CSS هي اللي بتحوّل صفحة HTML عادية لتصميم. بتختاري عنصر وتقوليله شكله.</p><h2>أول قاعدة CSS</h2><pre><code>body {
  font-family: Cairo, sans-serif;
  background: #fbf7f1;
  color: #0e2136;
}

.card {
  padding: 24px;
  border: 1px solid #e9e2d6;
  border-radius: 16px;
}</code></pre><ul><li>المحدد <code>body</code> بيأثر على كل الصفحة، و<code>.card</code> على أي عنصر فيه <code>class="card"</code>.</li><li>كل عنصر صندوق: محتوى + حشو داخلي <code>padding</code> + إطار <code>border</code> + مسافة خارجية <code>margin</code>.</li><li>استخدمي ملف CSS خارجي واحد بدل ما تحطي التنسيق جوه كل صفحة.</li></ul><h2>تمرين الدرس</h2><p>خدي صفحة الدرس الأول، وحطي لكل فقرة حشو داخلي وإطار، وغيّري لون الخلفية.</p>'),
                          array('title' => 'أول تفاعل بـ JavaScript', 'summary' => 'المتغيرات، والأحداث، وإزاي تغيّري الصفحة بعد ما المستخدم يدوس.', 'duration' => 12,
                                'body' => '<p>الـ JavaScript هي اللي بتخلي الصفحة تتفاعل: تسمع لدوسة المستخدم وتغيّر المحتوى من غير ما الصفحة تعمل تحديث.</p><pre><code>&lt;button id="btn"&gt;اضغط&lt;/button&gt;
&lt;p id="out"&gt;&lt;/p&gt;

&lt;script&gt;
  const btn = document.getElementById("btn");
  const out = document.getElementById("out");
  let count = 0;

  btn.addEventListener("click", () =&gt; {
    count = count + 1;
    out.textContent = "دوست " + count + " مرة";
  });
&lt;/script&gt;</code></pre><ul><li><code>const</code> لقيمة مش هتتغير، و<code>let</code> لقيمة هتتغير.</li><li><code>addEventListener</code> بيسمع للحدث، والدالة اللي جواه بتتنفذ لما الحدث يحصل.</li><li><code>textContent</code> بتغيّر النص الظاهر في العنصر.</li></ul><h2>تمرين الدرس</h2><p>اعملي زرار تاني بيلوّن الخلفية كل مرة تدوسي عليه.</p>'),
                      )),
            ),
        ),

        array(
            'slug' => 'backend', 'name' => 'تطوير الويب: الواجهة الخلفية', 'icon' => 'PHP', 'position' => 3,
            'tagline' => 'السيرفر وقاعدة البيانات والمنطق اللي المستخدم مش بيشوفه',
            'description' => 'استقبال الطلبات، التحقق من البيانات، والتعامل مع قاعدة البيانات بأمان.',
            'courses' => array(
                array('name' => 'بناء سيرفر بـ PHP', 'level' => 'beginner',
                      'description' => 'إزاي الصفحة بتوصل للسيرفر، وإزاي تستقبل بيانات وتخزنها في MySQL.',
                      'lessons' => array(
                          array('title' => 'إزاي الطلب بيوصل للسيرفر', 'summary' => 'دورة الطلب والرد: المتصفح، السيرفر، والـ PHP.', 'duration' => 10,
                                'body' => '<p>لما بتفتحي صفحة، المتصفح بيبعت طلب HTTP للسيرفر، والسيرفر بينفّذ كود PHP ويرجّع HTML.</p><h2>أنواع الطلبات</h2><ul><li><code>GET</code> لطلب بيانات: فتح صفحة أو بحث.</li><li><code>POST</code> لإرسال بيانات: تسجيل، إضافة درس، حل تمرين.</li><li>الرد بيبقى 200 لو تمام، 302 لو تحويل، 404 لو مش موجود، 500 لو فيه خطأ في السيرفر.</li></ul><pre><code>&lt;?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    if ($name === "") {
        $error = "الاسم مطلوب";
    }
}
?&gt;</code></pre><blockquote>أي بيانات جاية من المستخدم مش موثوقة: تحقق منها قبل ما تخزّنها.</blockquote><h2>تمرين الدرس</h2><p>اكتبي صفحة PHP بتستقبل اسم من فورم وتطبع «أهلاً + الاسم»، وبتظهر رسالة خطأ لو الاسم فاضي.</p>'),
                          array('title' => 'استقبال بيانات وتخزينها في MySQL', 'summary' => 'الاتصال بـ PDO والاستعلامات المُحضّرة (Prepared Statements).', 'duration' => 12,
                                'body' => '<p>التخزين في قاعدة البيانات لازم يكون آمن: مفيش دمج للنصوص في استعلام SQL مباشرة.</p><pre><code>&lt;?php
$pdo = new PDO("mysql:host=127.0.0.1;dbname=taalim_barmaja;charset=utf8mb4",
               "root", "", [PDO::ATTR_ERRMODE =&gt; PDO::ERRMODE_EXCEPTION]);

$stmt = $pdo-&gt;prepare("INSERT INTO users (name, email) VALUES (?, ?)");
$stmt-&gt;execute([$name, $email]);
?&gt;</code></pre><ul><li>علامة <code>?</code> دي مكان القيمة، وPDO بيحطها بأمان.</li><li><code>prepare</code> + <code>execute</code> بيمنعوا SQL Injection.</li><li>كلمة السر تتخزن بـ <code>password_hash</code> مش كنص صريح.</li></ul><h2>تمرين الدرس</h2><p>اعملي جدول <code>notes</code> فيه عنوان ونص وتاريخ، وأضيفي سطر من فورم.</p>'),
                      )),
            ),
        ),

        array(
            'slug' => 'fullstack', 'name' => 'فول ستاك', 'icon' => 'FS', 'position' => 4,
            'tagline' => 'الواجهة والباك إند مع بعض في مشروع واحد',
            'description' => 'ربط الفورم بالسيرفر بقاعدة البيانات، وبناء تطبيق كامل من أول شاشة لآخر سطر في قاعدة البيانات.',
            'courses' => array(
                array('name' => 'من الفورم لقاعدة البيانات', 'level' => 'intermediate',
                      'description' => 'مسار كامل: المستخدم يكتب، السيرفر يتحقق، قاعدة البيانات تحفظ، والصفحة تعرض.',
                      'lessons' => array(
                          array('title' => 'إزاي تربطي الواجهة بالباك إند', 'summary' => 'الفورم، الـ API، والرد اللي بيرجع للصفحة.', 'duration' => 12,
                                'body' => '<p>الفول ستاك هو إنك تفهمي الطرفين: الصفحة اللي بتجمع البيانات، والسيرفر اللي بيتحقق منها ويحفظها.</p><h2>المسار الكامل</h2><ol><li>المستخدم يكتب في فورم ويضغط إرسال.</li><li>المتصفح يبعت <code>POST</code> للسيرفر.</li><li>السيرفر يتحقق من البيانات ويحفظها في MySQL.</li><li>السيرفر يرجّع المستخدم لصفحة تانية برسالة نجاح.</li></ol><pre><code>&lt;form method="post" action="add-note.php"&gt;
  &lt;input name="title" required&gt;
  &lt;textarea name="body"&gt;&lt;/textarea&gt;
  &lt;button type="submit"&gt;حفظ&lt;/button&gt;
&lt;/form&gt;</code></pre><h2>تمرين الدرس</h2><p>ارسمي المسار ده على ورقة بأسهم، وحددي في كل خطوة إيه اللي ممكن يغلط.</p>'),
                          array('title' => 'مشروع صغير: قائمة مهام كاملة', 'summary' => 'إضافة، عرض، وإنهاء مهمة: أول تطبيق فول ستاك كامل.', 'duration' => 15,
                                'body' => '<p>هنبني تطبيق مهام بسيط: فورم إضافة، قايمة من قاعدة البيانات، وزرار «تم» لكل مهمة.</p><h2>الجداول</h2><pre><code>CREATE TABLE tasks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  is_done TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL
);</code></pre><h2>خطوات التنفيذ</h2><ul><li>صفحة تعرض المهام بـ <code>SELECT</code> وترتيب بالأحدث.</li><li>فورم بيضيف مهمة بـ <code>INSERT</code>.</li><li>زرار «تم» بيعمل <code>UPDATE tasks SET is_done = 1</code>.</li><li>حماية الفورم بـ CSRF token والتحقق من النص.</li></ul><blockquote>المشروع الصغير الكامل أحسن من عشر كورسات ناقصة.</blockquote><h2>تمرين الدرس</h2><p>ضيفي حذف المهمة، وخلي العداد فوق يعرض عدد المهام المتبقية.</p>'),
                      )),
            ),
        ),

        array(
            'slug' => 'mobile', 'name' => 'تطبيقات الموبايل', 'icon' => 'MOB', 'position' => 5,
            'tagline' => 'تطبيقات أندرويد و iOS',
            'description' => 'الفرق بين التطبيق الأصلي والمتعدد المنصات، وأول شاشة بإطار عمل حديث.',
            'courses' => array(
                array('name' => 'أول تطبيق موبايل', 'level' => 'beginner',
                      'description' => 'من اختيار طريقة البناء لأول شاشة شغالة على الموبايل.',
                      'lessons' => array(
                          array('title' => 'إزاي بيتعمل تطبيق موبايل؟', 'summary' => 'أصلي ولا متعدد المنصات، وإيه الفرق في التكلفة والجودة.', 'duration' => 10,
                                'body' => '<p>قبل أي كود، اختاري طريقة البناء: تطبيق أصلي لكل منصة، ولا إطار واحد بيطلع الاتنين.</p><ul><li><strong>أصلي:</strong> Kotlin لأندرويد و Swift لـ iOS — أفضل أداء، وشغل مضاعف.</li><li><strong>متعدد المنصات:</strong> Flutter أو React Native — كود واحد، وأداء قريب جدًا من الأصلي.</li><li><strong>ويب داخل تطبيق:</strong> أسرع وأرخص، بس تجربة أقل سلاسة.</li></ul><h2>إيه اللي بيميز تطبيق الموبايل</h2><ul><li>شاشات صغيرة ولمس مش ماوس.</li><li>الشبكة بتقطع، فلازم تتعاملي مع التخزين المحلي.</li><li>الإشعارات والصلاحيات جزء من التصميم مش إضافة.</li></ul><h2>تمرين الدرس</h2><p>اختاري فكرة تطبيق بسيطة، واكتبي في 5 سطور شاشاته الأساسية.</p>'),
                          array('title' => 'شاشة أولى بـ Flutter', 'summary' => 'الودجات، والحالة، وأول شاشة فيها زرار بيغيّر النص.', 'duration' => 12,
                                'body' => '<p>في Flutter كل حاجة ودجت: النص، الزرار، وحتى الترتيب نفسه.</p><pre><code>import "package:flutter/material.dart";

void main() =&gt; runApp(const MyApp());

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      home: Scaffold(
        appBar: AppBar(title: const Text("أول تطبيق")),
        body: const Center(child: Text("أهلاً")),
      ),
    );
  }
}</code></pre><ul><li><code>Scaffold</code> هو الهيكل: شريط علوي + محتوى.</li><li>الحالة اللي بتتغير بتتحط في <code>StatefulWidget</code>.</li><li>التجربة على الموبايل ببرنامج Flutter نفسه، مش لازم محاكي.</li></ul><h2>تمرين الدرس</h2><p>غيّري الشاشة لـ StatefulWidget، وضيفي زرار كل دوسة بيزوّد رقم على الشاشة.</p>'),
                      )),
            ),
        ),

        array(
            'slug' => 'data-science', 'name' => 'علم البيانات', 'icon' => 'DATA', 'position' => 6,
            'tagline' => 'من الأرقام لقرار',
            'description' => 'جمع البيانات وتنضيفها وتحليلها، واستخراج نتيجة تفهم منها حاجة.',
            'courses' => array(
                array('name' => 'تحليل بيانات بـ Python', 'level' => 'intermediate',
                      'description' => 'دورة حياة تحليل البيانات، وبعدها تنضيف وتحليل جدول حقيقي بـ pandas.',
                      'lessons' => array(
                          array('title' => 'دورة تحليل البيانات', 'summary' => 'السؤال، الجمع، التنضيف، التحليل، النتيجة.', 'duration' => 10,
                                'body' => '<p>علم البيانات مش مكتبات وبس: هو مسار من سؤال لنتيجة.</p><ol><li>حددي السؤال: «مبيعات أي شهر أعلى؟»</li><li>اجمعي البيانات من مصدر موثوق.</li><li>نضّفي: قيم فاضية، تكرار، تواريخ غلط.</li><li>حلّلي: متوسطات، مقارنات، رسوم.</li><li>اوصلي لنتيجة تقدر تتخذ عليها قرار.</li></ol><blockquote>٨٠٪ من شغل المحلل تنضيف بيانات. الأداة أسهل من الحكم على البيانات.</blockquote><h2>تمرين الدرس</h2><p>اختاري سؤال بسيط من حياتك اليومية، واكتبي إيه البيانات اللي هتحتاجيها وإزاي هتجمعيها.</p>'),
                          array('title' => 'تنضيف وتحليل جدول بـ pandas', 'summary' => 'قراءة CSV، حذف القيم الفاضية، وحساب متوسط.', 'duration' => 12,
                                'body' => '<p>pandas هي أداة التعامل مع الجداول في بايثون.</p><pre><code>import pandas as pd

df = pd.read_csv("sales.csv")
print(df.head())
print(df.isna().sum())

df = df.dropna()
df["total"] = df["price"] * df["qty"]

print(df.groupby("month")["total"].sum())</code></pre><ul><li><code>head()</code> بتوريك أول صفوف، و<code>isna().sum()</code> عدد القيم الفاضية في كل عمود.</li><li><code>groupby</code> بتجمّع بالشهر وتحسب الإجمالي.</li><li>أي عمود محسوب، اعمليه في الكود مش بإيدك في الإكسل.</li></ul><h2>تمرين الدرس</h2><p>نزّلي أي ملف CSV صغير، واطبعي عدد الصفوف ومتوسط عمود رقمي فيه.</p>'),
                      )),
            ),
        ),

        array(
            'slug' => 'ai', 'name' => 'الذكاء الاصطناعي وتعلّم الآلة', 'icon' => 'AI', 'position' => 7,
            'tagline' => 'من البيانات لموديل بيتنبأ',
            'description' => 'الفرق بين الذكاء الاصطناعي وتعلّم الآلة، وأول موديل تصنيف بيشتغل فعلاً.',
            'courses' => array(
                array('name' => 'أول موديل تعلّم آلة', 'level' => 'intermediate',
                      'description' => 'المفاهيم الأساسية، وبعدها موديل تصنيف بسيط بـ scikit-learn.',
                      'lessons' => array(
                          array('title' => 'إيه الفرق بين AI و ML؟', 'summary' => 'المصطلحات، وأنواع التعلّم الثلاثة.', 'duration' => 10,
                                'body' => '<p>الذكاء الاصطناعي هو المجال الكبير، وتعلّم الآلة طريقة جواه: بدل ما تكتبي القواعد، بتدي الجهاز أمثلة وهو يستخرج القاعدة.</p><ul><li><strong>تعلّم مُوجّه:</strong> بيانات فيها الإجابة الصح (تصنيف إيميل سبام).</li><li><strong>تعلّم غير موجّه:</strong> بيانات من غير إجابات (تجميع عملاء متشابهين).</li><li><strong>تعلّم معزّز:</strong> تجربة ومكافأة (لعبة أو روبوت).</li></ul><blockquote>الموديل مش بيفهم المعنى، هو بيلاقي نمط في الأرقام. جودة البيانات هي سقف جودة النتيجة.</blockquote><h2>تمرين الدرس</h2><p>فكري في مشكلة تعرفيها، وحددي: هي تعلّم مُوجّه ولا غير موجّه؟ وإيه المدخلات والمخرجات؟</p>'),
                          array('title' => 'أول موديل تصنيف بـ scikit-learn', 'summary' => 'تقسيم البيانات، تدريب، وقياس الدقة.', 'duration' => 14,
                                'body' => '<p>هنبني موديل بيتوقع هل الطالب هينجح حسب عدد ساعات المذاكرة والحضور.</p><pre><code>from sklearn.model_selection import train_test_split
from sklearn.tree import DecisionTreeClassifier
from sklearn.metrics import accuracy_score

X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, random_state=42)

model = DecisionTreeClassifier()
model.fit(X_train, y_train)

predictions = model.predict(X_test)
print(accuracy_score(y_test, predictions))</code></pre><ul><li>التقسيم ضروري: تدرّبي على جزء وتختَبري على جزء الموديل ما شافهوش.</li><li><code>accuracy</code> لوحدها مش كفاية لو الفئات غير متوازنة.</li><li>الموديل بيتحسّن ببيانات أكتر وتنضيف أحسن، مش بتعقيد الكود.</li></ul><h2>تمرين الدرس</h2><p>جرّبي تشيلي عمود من المدخلات وشوفي الدقة اتغيرت إزاي، واكتبي السبب المتوقع.</p>'),
                      )),
            ),
        ),

        array(
            'slug' => 'security', 'name' => 'الأمن السيبراني', 'icon' => 'SEC', 'position' => 8,
            'tagline' => 'حماية الأنظمة والبيانات',
            'description' => 'مبادئ الأمان، وأشهر هجمات الويب، وإزاي تكتبي كود مقاوم للثغرات.',
            'courses' => array(
                array('name' => 'أساسيات الأمن السيبراني', 'level' => 'beginner',
                      'description' => 'مثلث الأمان، وأشهر الثغرات اللي بتظهر في المواقع، وإزاي تتجنبيها في كودك.',
                      'lessons' => array(
                          array('title' => 'مثلث الأمان: سرية، سلامة، توفر', 'summary' => 'المبادئ الثلاثة اللي أي نظام آمن بيحققها.', 'duration' => 10,
                                'body' => '<p>أي قرار أمني بيتقاس بثلاث حاجات:</p><ul><li><strong>السرية:</strong> مفيش حد يشوف بيانات مش من حقه.</li><li><strong>السلامة:</strong> البيانات مش بتتغير من غير إذن.</li><li><strong>التوفر:</strong> النظام شغال لما محتاجينه.</li></ul><p>ولازم كمان تعرفي <strong>التحقق</strong> (إن اللي بيدخل هو فعلًا صاحب الحساب) و<strong>التصريح</strong> (إنه مسموح له يعمل إيه).</p><blockquote>معظم الاختراقات مش عبقرية: كلمة سر ضعيفة، صلاحية زيادة، أو تحديث أمني متأخر.</blockquote><h2>تمرين الدرس</h2><p>خدي تطبيق بتستخدميه، واكتبي مثال لكل مبدأ من الثلاثة، ومثال لانتهاكه.</p>'),
                          array('title' => 'أشهر هجمات الويب وإزاي تتجنبيها', 'summary' => 'SQL Injection و XSS و CSRF مع الحل في الكود.', 'duration' => 12,
                                'body' => '<p>ثلاث ثغرات بتظهر في أغلب المشاريع الصغيرة، وحلولها بسيطة لو عرفتيها من الأول.</p><h2>SQL Injection</h2><p>لو دمجتي مدخل المستخدم في الاستعلام، حد يقدر يكتب SQL بنفسه. الحل: استعلامات مُحضّرة.</p><h2>XSS</h2><p>نص من المستخدم بيتنفّذ كـ HTML/JavaScript في متصفح حد تاني. الحل: <code>htmlspecialchars</code> قبل الطباعة.</p><h2>CSRF</h2><p>موقع تاني يخلي متصفح المستخدم يبعت طلب بالفورم بتاعك. الحل: token في كل فورم يتحقق منه السيرفر.</p><pre><code>// صح
$stmt = $pdo-&gt;prepare("SELECT * FROM users WHERE email = ?");
$stmt-&gt;execute([$email]);

// غلط
$pdo-&gt;query("SELECT * FROM users WHERE email = \'$email\'");</code></pre><h2>تمرين الدرس</h2><p>راجعي أي فورم كتبتيه قبل كده، وتأكدي إن فيه تحقق من المدخلات و CSRF token.</p>'),
                      )),
            ),
        ),

        array(
            'slug' => 'games', 'name' => 'تطوير الألعاب', 'icon' => 'GAME', 'position' => 9,
            'tagline' => 'من فكرة لشاشة بتتلعب',
            'description' => 'حلقة اللعبة، والرسم على الشاشة، وأول لعبة بسيطة تشتغل بالكيبورد.',
            'courses' => array(
                array('name' => 'أول لعبة بـ Python', 'level' => 'intermediate',
                      'description' => 'المفاهيم اللي بتقوم عليها كل لعبة، وبعدها أول لعبة بـ Pygame.',
                      'lessons' => array(
                          array('title' => 'حلقة اللعبة Game Loop', 'summary' => 'القراءة من المستخدم، التحديث، والرسم.', 'duration' => 10,
                                'body' => '<p>كل لعبة من أول بسيطة لأكبر لعبة بتشتغل بنفس الدورة، وبتتكرر ٦٠ مرة في الثانية:</p><ol><li><strong>اقرأ:</strong> إيه اللي المستخدم داس عليه؟</li><li><strong>حدّث:</strong> حرّك العناصر واحسب التصادم.</li><li><strong>ارسم:</strong> اعرض الشكل الجديد على الشاشة.</li></ol><pre><code>while running:
    for event in pygame.event.get():
        if event.type == pygame.QUIT:
            running = False

    player.x += speed
    screen.fill((13, 27, 42))
    pygame.draw.rect(screen, (232, 148, 47), player)
    pygame.display.flip()</code></pre><blockquote>لو اللعبة بطيئة، المشكلة غالبًا في الرسم أو الحسابات جوه الحلقة، مش في اللغة.</blockquote><h2>تمرين الدرس</h2><p>اكتبي بالكلمات حلقة لعبة بسيطة: إيه اللي بيتقرأ، بيتحدّث، وبيترسم في كل دورة؟</p>'),
                          array('title' => 'أول لعبة: مربع بيتحرك', 'summary' => 'التحكم بالكيبورد، والحدود، والتصادم.', 'duration' => 14,
                                'body' => '<p>هنعمل مربع بيتحرك بالأسهم، وبيتوقف عند حدود الشاشة.</p><pre><code>import pygame

pygame.init()
screen = pygame.display.set_mode((640, 480))
clock = pygame.time.Clock()

x, y = 300, 220
running = True

while running:
    for event in pygame.event.get():
        if event.type == pygame.QUIT:
            running = False

    keys = pygame.key.get_pressed()
    if keys[pygame.K_LEFT]:
        x -= 4
    if keys[pygame.K_RIGHT]:
        x += 4

    x = max(0, min(640 - 40, x))

    screen.fill((13, 27, 42))
    pygame.draw.rect(screen, (232, 148, 47), (x, y, 40, 40))
    pygame.display.flip()
    clock.tick(60)</code></pre><ul><li><code>clock.tick(60)</code> بتثبّت السرعة على كل الأجهزة.</li><li><code>max/min</code> بيمنعوا المربع يخرج من الشاشة.</li><li>كل الأرقام (السرعة، الحجم) خليها متغيرات عشان تعدّليها بسهولة.</li></ul><h2>تمرين الدرس</h2><p>ضيفي حركة لأعلى وأسفل، وزوّدي السرعة لما تدوسي Shift.</p>'),
                      )),
            ),
        ),

        array(
            'slug' => 'embedded', 'name' => 'الأنظمة المدمجة وإنترنت الأشياء', 'icon' => 'IOT', 'position' => 10,
            'tagline' => 'كود بيحرّك حاجة حقيقية',
            'description' => 'الميكروكنترولر، والحساسات، وأول برنامج بيشغّل لمبة أو يقرا حرارة.',
            'courses' => array(
                array('name' => 'من الكود للجهاز', 'level' => 'beginner',
                      'description' => 'إيه اللي بيفرق بين برنامج على الكمبيوتر وبرنامج على جهاز صغير.',
                      'lessons' => array(
                          array('title' => 'إيه هو الميكروكنترولر؟', 'summary' => 'كمبيوتر صغير جدًا بمنافذ بيدخل ويخرج منها كهربا.', 'duration' => 10,
                                'body' => '<p>الميكروكنترولر شريحة فيها معالج وذاكرة ومنافذ (pins) بتوصلها حساسات ومحركات. برنامجك بيشتغل لوحده من غير نظام تشغيل.</p><ul><li><strong>Arduino:</strong> أسهل بداية للمبتدئين.</li><li><strong>ESP32:</strong> فيه واي فاي وبلوتوث — أساس مشاريع IoT.</li><li><strong>Raspberry Pi:</strong> كمبيوتر كامل بنظام لينكس، لما تحتاجي شغل أثقل.</li></ul><blockquote>في الأنظمة المدمجة الذاكرة محدودة جدًا. كل متغير بياخد مكان، فالكود لازم يكون اقتصادي.</blockquote><h2>تمرين الدرس</h2><p>فكري في 3 حاجات في بيتك ممكن تتحوّل لمشروع IoT، واكتبي الحساس المطلوب لكل واحدة.</p>'),
                          array('title' => 'أول برنامج Arduino: لمبة بتنوّر', 'summary' => 'setup و loop، والمخارج الرقمية، والتوصيل الصح.', 'duration' => 12,
                                'body' => '<p>كل برنامج Arduino فيه دالتين: <code>setup</code> بتشتغل مرة، و<code>loop</code> بتتكرر للأبد.</p><pre><code>const int LED = 13;

void setup() {
  pinMode(LED, OUTPUT);
}

void loop() {
  digitalWrite(LED, HIGH);
  delay(500);
  digitalWrite(LED, LOW);
  delay(500);
}</code></pre><ul><li><code>pinMode</code> بتحدد المنفذ دخل ولا خرج.</li><li><code>digitalWrite</code> بتطلع 5 فولت أو صفر.</li><li><code>delay</code> بتوقف البرنامج — في مشاريع أكبر بنستبدلها بمؤقت.</li></ul><h2>تمرين الدرس</h2><p>خلّي اللمبة تنوّر بسرعة مختلفة في كل مرة، وبعدها اربطيها بزر بدل التأخير.</p>'),
                      )),
            ),
        ),

        array(
            'slug' => 'databases', 'name' => 'قواعد البيانات', 'icon' => 'DB', 'position' => 11,
            'tagline' => 'تخزين البيانات صح من أول يوم',
            'description' => 'تصميم الجداول والعلاقات، والاستعلامات اللي بتجيب البيانات اللي محتاجها.',
            'courses' => array(
                array('name' => 'تصميم قاعدة بيانات', 'level' => 'beginner',
                      'description' => 'الجداول والمفاتيح والعلاقات، وبعدها أول استعلامات SQL.',
                      'lessons' => array(
                          array('title' => 'الجدول والمفتاح الأساسي والعلاقات', 'summary' => 'إزاي تقسّمي البيانات من غير تكرار.', 'duration' => 10,
                                'body' => '<p>قاعدة البيانات العلائقية بتنظّم البيانات في جداول، وكل جدول له مفتاح أساسي بيميز كل صف.</p><h2>مثال</h2><ul><li><code>students</code>: id, name, email</li><li><code>courses</code>: id, name</li><li><code>enrollments</code>: student_id, course_id — ده الجدول اللي بيربط الاتنين.</li></ul><p>علاقة متعدد لمتعدد مبتتحلش بتكرار البيانات، بتتحل بجدول ربط زي <code>enrollments</code>.</p><blockquote>لو لقيتي نفس المعلومة متكررة في أكتر من صف، يبقى محتاجة جدول تاني.</blockquote><h2>تمرين الدرس</h2><p>صمّمي 3 جداول لمكتبة كتب: الكتب، الأعضاء، والاستعارات. حددي المفاتيح والعلاقات.</p>'),
                          array('title' => 'أول استعلام SQL: SELECT و JOIN', 'summary' => 'اختيار أعمدة، تصفية، وربط جدولين.', 'duration' => 14,
                                'body' => '<p>الاستعلام هو سؤالك للبيانات، و SQL هي اللغة اللي بتسأل بيها.</p><pre><code>SELECT name, email
FROM students
WHERE created_at &gt;= "2026-01-01"
ORDER BY name ASC
LIMIT 20;</code></pre><h2>ربط جدولين</h2><pre><code>SELECT s.name, c.name AS course
FROM enrollments e
JOIN students s ON s.id = e.student_id
JOIN courses c  ON c.id = e.course_id;</code></pre><ul><li><code>WHERE</code> بتفلتر قبل الترتيب، و<code>ORDER BY</code> بترتب، و<code>LIMIT</code> بتحدد عدد النتائج.</li><li><code>JOIN</code> بيربط الجداول على عمود مشترك.</li><li>الفهارس (indexes) بتسرّع الأعمدة اللي بتفلتري بيها كتير.</li></ul><h2>تمرين الدرس</h2><p>اكتبي استعلام بيجيب أسماء الطلاب اللي مسجلين في كورس معيّن.</p>'),
                      )),
            ),
        ),

        array(
            'slug' => 'algorithms', 'name' => 'الخوارزميات وهياكل البيانات', 'icon' => 'ALG', 'position' => 12,
            'tagline' => 'تفكير برمجي بيحل مشاكل أكبر',
            'description' => 'قياس كفاءة الحل، وأشهر هياكل البيانات، ومتى تستخدمي كل واحد.',
            'courses' => array(
                array('name' => 'التفكير الخوارزمي', 'level' => 'intermediate',
                      'description' => 'تعقيد الخوارزمية، والبحث الثنائي، وهياكل البيانات الأساسية.',
                      'lessons' => array(
                          array('title' => 'إيه الخوارزمية وتعقيدها Big O', 'summary' => 'الخطوات المحددة، وقياس الوقت مع حجم البيانات.', 'duration' => 12,
                                'body' => '<p>الخوارزمية خطوات محددة بتنتهي، وبتدي نفس النتيجة لنفس المدخلات.</p><h2>Big O</h2><ul><li><code>O(1)</code> ثابت: الوصول لعنصر بفهرسه.</li><li><code>O(n)</code> خطي: المرور على كل عنصر مرة.</li><li><code>O(n²)</code> تربيعي: حلقتين متداخلتين — بيبقى بطيء بسرعة مع البيانات الكبيرة.</li><li><code>O(log n)</code> لوغاريتمي: البحث الثنائي في قايمة مرتبة.</li></ul><pre><code># O(n)
def find_max(numbers):
    biggest = numbers[0]
    for n in numbers:
        if n &gt; biggest:
            biggest = n
    return biggest</code></pre><blockquote>قبل ما تحسّني الكود، اعرفي هو بيتكرر كام مرة مع حجم البيانات.</blockquote><h2>تمرين الدرس</h2><p>حددي تعقيد دالة بتدوّر على عنصر في قايمة غير مرتبة، وأخرى في قايمة مرتبة بالبحث الثنائي.</p>'),
                          array('title' => 'البحث الثنائي وهياكل البيانات', 'summary' => 'البحث في نصف المجال، ومتى تستخدمي قاموس بدل قايمة.', 'duration' => 14,
                                'body' => '<p>البحث الثنائي بيشتغل بس على بيانات مرتبة، وبيقلل المجال للنص في كل خطوة.</p><pre><code>def binary_search(items, target):
    low, high = 0, len(items) - 1
    while low &lt;= high:
        mid = (low + high) // 2
        if items[mid] == target:
            return mid
        if items[mid] &lt; target:
            low = mid + 1
        else:
            high = mid - 1
    return -1</code></pre><h2>هياكل البيانات</h2><ul><li><strong>قايمة:</strong> ترتيب مهم، والبحث خطي.</li><li><strong>قاموس:</strong> بحث فوري بالمفتاح <code>O(1)</code>.</li><li><strong>مجموعة Set:</strong> منع التكرار وفحص سريع للوجود.</li><li><strong>Stack / Queue:</strong> ترتيب تنفيذ العمليات.</li></ul><h2>تمرين الدرس</h2><p>خدي برنامج قديم كتبتيه وحوّلي البحث في قايمة لقاموس، وقيسي الفرق على 10 آلاف عنصر.</p>'),
                      )),
            ),
        ),

        array(
            'slug' => 'devops', 'name' => 'DevOps والحوسبة السحابية', 'icon' => 'OPS', 'position' => 13,
            'tagline' => 'من الكود اللي على جهازك للسيرفر اللي بيشتغل 24 ساعة',
            'description' => 'النشر والأتمتة والمراقبة، وأول خط نشر تلقائي لمشروعك.',
            'courses' => array(
                array('name' => 'من الكود للسيرفر', 'level' => 'intermediate',
                      'description' => 'إيه DevOps، وإزاي تنشر مشروع بـ Docker و GitHub Actions.',
                      'lessons' => array(
                          array('title' => 'إيه DevOps؟', 'summary' => 'دمج التطوير والتشغيل بالأتمتة والمراقبة.', 'duration' => 10,
                                'body' => '<p>DevOps هي طريقة شغل بتخلّي النشر حاجة عادية مش حدث مخيف.</p><ul><li><strong>أتمتة:</strong> الاختبارات والنشر بيحصلوا بأمر واحد.</li><li><strong>بيئات متطابقة:</strong> نفس الإعدادات على جهازك وعلى السيرفر.</li><li><strong>مراقبة:</strong> تعرفي إن الموقع وقع قبل ما المستخدمين يقولوا.</li><li><strong>رجوع سريع:</strong> لو النسخة الجديدة فيها مشكلة، ترجعي للأولى في دقايق.</li></ul><blockquote>لو النشر بيعتمد على خطوات في دماغ شخص واحد، فهو مش جاهز للإنتاج.</blockquote><h2>تمرين الدرس</h2><p>اكتبي كل خطوة بتعمليها عشان ترفعي تعديل على موقعك، وحددي أي واحدة تتأتمت.</p>'),
                          array('title' => 'أول نشر: Docker و GitHub Actions', 'summary' => 'صندوق واحد للتطبيق، وخط أتمتة بيعمل الاختبار والنشر.', 'duration' => 14,
                                'body' => '<p>Docker بيحط تطبيقك في صندوق (image) فيه كل اللي محتاجه، فيشتغل بنفس الشكل في أي مكان.</p><pre><code>FROM php:8.2-apache
COPY . /var/www/html/
RUN docker-php-ext-install pdo pdo_mysql
EXPOSE 80</code></pre><h2>خط نشر تلقائي</h2><pre><code>name: deploy
on:
  push:
    branches: [main]
jobs:
  build:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - run: php -l index.php
      - run: echo "نشر تلقائي بعد نجاح الاختبار"</code></pre><ul><li>الملف <code>Dockerfile</code> بيوصف الصندوق خطوة خطوة.</li><li>GitHub Actions بيشغّل الخطوات مع كل push.</li><li>ابدأي بخطوة فحص بس، وبعدها زوّدي النشر.</li></ul><h2>تمرين الدرس</h2><p>اعملي <code>Dockerfile</code> لمشروع PHP بتاعك، وشغّليه محليًا على منفذ مختلف.</p>'),
                      )),
            ),
        ),

        array(
            'slug' => 'desktop', 'name' => 'برمجة سطح المكتب', 'icon' => 'APP', 'position' => 14,
            'tagline' => 'تطبيقات ويندوز وماك ولينكس',
            'description' => 'خيارات بناء برامج بتشتغل على الجهاز نفسه، وأول نافذة فيها أزرار وحقول.',
            'courses' => array(
                array('name' => 'أول تطبيق سطح مكتب', 'level' => 'beginner',
                      'description' => 'اختيار الأداة، وبعدها أول نافذة بـ Python و Tkinter.',
                      'lessons' => array(
                          array('title' => 'خيارات برمجة سطح المكتب', 'summary' => 'Tkinter و Qt و Electron: مين يناسب إيه.', 'duration' => 10,
                                'body' => '<p>تطبيق سطح المكتب بيشتغل على الجهاز مباشرة: وصول للملفات، سرعة، وشغل من غير إنترنت.</p><ul><li><strong>Tkinter (Python):</strong> موجود مع بايثون، بسيط، مناسب للأدوات الداخلية.</li><li><strong>Qt (C++ / Python):</strong> واجهات احترافية وأداء عالي.</li><li><strong>Electron (JavaScript):</strong> واجهة ويب في تطبيق مكتبي، بس بيستهلك ذاكرة أكتر.</li><li><strong>C# / .NET:</strong> الخيار الطبيعي لتطبيقات ويندوز.</li></ul><h2>تمرين الدرس</h2><p>اختاري أداة لأداة صغيرة بتحوّل ملفات، واكتبي سبب اختيارك في سطرين.</p>'),
                          array('title' => 'أول نافذة بـ Tkinter', 'summary' => 'النافذة، الحقول، والزرار اللي بينفّذ دالة.', 'duration' => 12,
                                'body' => '<p>هنعمل نافذة بتحسب مجموع رقمين.</p><pre><code>import tkinter as tk

def calculate():
    try:
        result = float(entry_a.get()) + float(entry_b.get())
        label.config(text="الناتج: " + str(result))
    except ValueError:
        label.config(text="اكتب أرقام بس")

window = tk.Tk()
window.title("حاسبة بسيطة")

entry_a = tk.Entry(window)
entry_b = tk.Entry(window)
button  = tk.Button(window, text="اجمع", command=calculate)
label   = tk.Label(window, text="الناتج: ")

entry_a.pack(); entry_b.pack(); button.pack(); label.pack()
window.mainloop()</code></pre><ul><li><code>mainloop</code> بتخلي النافذة تستقبل أحداث.</li><li><code>command</code> بيربط الزرار بدالة.</li><li>أي إدخال من المستخدم محتاج <code>try/except</code>.</li></ul><h2>تمرين الدرس</h2><p>ضيفي زرار للطرح، وتحقق من القسمة على صفر.</p>'),
                      )),
            ),
        ),
    ),

    /* ================= اللغات ================= */
    'languages' => array(
        array('name' => 'Python', 'slug' => 'python', 'difficulty' => 'سهل', 'use_case' => 'بيانات، ذكاء اصطناعي، سكربتات، باك إند',
              'description' => 'أفضل لغة بداية: كود قريب من اللغة الطبيعية، ومكتبات ضخمة لعلم البيانات والذكاء الاصطناعي.'),
        array('name' => 'JavaScript', 'slug' => 'javascript', 'difficulty' => 'سهل', 'use_case' => 'واجهات الويب، Node.js، تطبيقات موبايل',
              'description' => 'اللغة الوحيدة اللي بتشتغل في المتصفح أصلًا، وبنفسها بتبني باك إند بـ Node.js.'),
        array('name' => 'HTML و CSS', 'slug' => 'html-css', 'difficulty' => 'سهل', 'use_case' => 'بناء وتنسيق صفحات الويب',
              'description' => 'مش لغات برمجة بالمعنى الحرفي، بس مستحيل تبني موقع من غيرهم. أول خطوة في الويب.'),
        array('name' => 'PHP', 'slug' => 'php', 'difficulty' => 'سهل', 'use_case' => 'باك إند للمواقع، ووردبريس',
              'description' => 'بتشغّل أغلب مواقع الويب، وسهلة الاستضافة والبداية، ومناسبة للمشاريع الجامعية.'),
        array('name' => 'Java', 'slug' => 'java', 'difficulty' => 'متوسط', 'use_case' => 'أنظمة مؤسسات، أندرويد',
              'description' => 'لغة قوية ومنظمة، مطلوبة في الأنظمة الكبيرة والبنوك وأنظمة أندرويد.'),
        array('name' => 'C', 'slug' => 'c', 'difficulty' => 'متوسط', 'use_case' => 'أنظمة تشغيل، مدمجة',
              'description' => 'أم اللغات: بتفهمي بيها الذاكرة والمعالج. صعبة في البداية بس بتعلّمك أساس حقيقي.'),
        array('name' => 'C++', 'slug' => 'cpp', 'difficulty' => 'صعب', 'use_case' => 'ألعاب، أنظمة، برامج سريعة',
              'description' => 'سرعة C مع كائنات. مستخدمة في محركات الألعاب والبرامج اللي بتحتاج أداء عالي.'),
        array('name' => 'C#', 'slug' => 'csharp', 'difficulty' => 'متوسط', 'use_case' => 'ألعاب Unity، تطبيقات ويندوز',
              'description' => 'لغة مايكروسوفت الحديثة، والخيار الأول لألعاب Unity وتطبيقات سطح المكتب على ويندوز.'),
        array('name' => 'Kotlin', 'slug' => 'kotlin', 'difficulty' => 'متوسط', 'use_case' => 'تطبيقات أندرويد',
              'description' => 'اللغة الرسمية الموصى بها لأندرويد، وأقل تعقيدًا من Java وأكثر أمانًا.'),
        array('name' => 'Swift', 'slug' => 'swift', 'difficulty' => 'متوسط', 'use_case' => 'تطبيقات iOS و macOS',
              'description' => 'لغة آبل لتطبيقات آيفون والماك. محتاجة جهاز ماك للتطوير الكامل.'),
        array('name' => 'Go', 'slug' => 'go', 'difficulty' => 'متوسط', 'use_case' => 'سيرفرات، خدمات سحابية',
              'description' => 'بسيطة وسريعة، اخترعتها جوجل للسيرفرات والخدمات اللي بتشتغل على نطاق كبير.'),
        array('name' => 'Rust', 'slug' => 'rust', 'difficulty' => 'صعب', 'use_case' => 'أنظمة آمنة، أداء عالي',
              'description' => 'أمان الذاكرة من غير جامع قمامة. منحنى تعلّم حاد، بس الطلب عليها بيزيد.'),
        array('name' => 'SQL', 'slug' => 'sql', 'difficulty' => 'سهل', 'use_case' => 'قواعد البيانات',
              'description' => 'مش لغة برمجة عامة، لكنها لغة الاستعلام اللي أي مطوّر محتاجها مهما كان مجاله.'),
        array('name' => 'TypeScript', 'slug' => 'typescript', 'difficulty' => 'متوسط', 'use_case' => 'مشاريع ويب كبيرة',
              'description' => 'JavaScript بأنواع، بتمنع أخطاء كتير في المشاريع الكبيرة.'),
        array('name' => 'Dart', 'slug' => 'dart', 'difficulty' => 'سهل', 'use_case' => 'تطبيقات Flutter',
              'description' => 'اللغة اللي بيستخدمها Flutter لبناء تطبيقات موبايل وويب من كود واحد.'),
    ),

    /* ================= المسارات الوظيفية ================= */
    'careers' => array(
        array('title' => 'مطوّر واجهات أمامية', 'slug' => 'frontend-developer',
              'description' => 'يبني اللي المستخدم بيشوفه: صفحات، تفاعل، وتوافق مع الموبايل.',
              'steps' => 'HTML و CSS، بعدها JavaScript، بعدها إطار عمل زي React أو Vue، ومعاهم Git وتجربة مستخدم أساسية.'),
        array('title' => 'مطوّر باك إند', 'slug' => 'backend-developer',
              'description' => 'يبني السيرفر وقواعد البيانات وواجهات البرمجة اللي الواجهة بتتكلم معاها.',
              'steps' => 'لغة سيرفر (PHP أو Node أو Python)، بعدها قواعد بيانات و SQL، بعدها أمان وواجهات REST.'),
        array('title' => 'مطوّر فول ستاك', 'slug' => 'fullstack-developer',
              'description' => 'يقدر ياخد فكرة من أول شاشة لآخر جدول في قاعدة البيانات.',
              'steps' => 'مسار الواجهة + مسار الباك إند، ومشروع كامل واحد على الأقل بينشر على الإنترنت.'),
        array('title' => 'محلل بيانات', 'slug' => 'data-analyst',
              'description' => 'يحوّل بيانات فوضوية لنتائج وتقارير بتساعد في القرار.',
              'steps' => 'Python أو Excel متقدم، بعدها pandas و SQL، وبعدها تصوير البيانات وإعداد التقارير.'),
        array('title' => 'مهندس ذكاء اصطناعي', 'slug' => 'ml-engineer',
              'description' => 'يبني ويدرّب موديلات تعلّم آلة ويوصلها لأنظمة حقيقية.',
              'steps' => 'Python ورياضيات أساسية، بعدها scikit-learn و PyTorch، وبعدها نشر الموديل ومراقبته.'),
        array('title' => 'أخصائي أمن سيبراني', 'slug' => 'security-specialist',
              'description' => 'يحمي الأنظمة والبيانات ويكتشف الثغرات قبل غيرك.',
              'steps' => 'أساسيات شبكات ونظم تشغيل، بعدها OWASP وأدوات الفحص، وبعدها اختبار اختراق أخلاقي.'),
    ),
);
