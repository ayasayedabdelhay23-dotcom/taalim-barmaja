<?php
/**
 * إضافة المجالات الجديدة وهياكل كورساتها (من غير دروس)
 * الدروس بتيجي بعد كده من ملفات JSON عبر install/import-course.php
 *
 * التشغيل: php install/seed-more-fields.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/../includes/bootstrap.php';

$now = date('Y-m-d H:i:s');

$fields = array(
    array(
        'slug' => 'data-entry', 'name' => 'إدخال البيانات', 'icon' => 'ENTRY', 'position' => 15,
        'tagline' => 'مهارة مطلوبة في كل شركة، وبتتبني بالتدريب',
        'description' => 'سرعة ودقة الكتابة، الإدخال في الجداول والنماذج وقواعد البيانات، والتحقق من البيانات وتنظيفها، والتجهيز لوظايف إدخال البيانات.',
        'courses' => array(
            array('name' => 'إدخال البيانات بسرعة ودقة', 'level' => 'beginner',
                  'description' => 'من الكتابة على الكيبورد من غير نظر، لإدخال بيانات منظمة في الجداول والنماذج، مع التحقق والتنظيف.'),
            array('name' => 'التحقق من البيانات وتنظيفها', 'level' => 'intermediate',
                  'description' => 'قوايم التحقق، منع التكرار، وتوحيد الصيغ، ومراجعة الصفوف الشاذة قبل التسليم.'),
        ),
    ),
    array(
        'slug' => 'microsoft-office', 'name' => 'كورسات مايكروسوفت', 'icon' => 'MS', 'position' => 16,
        'tagline' => 'مهارات المكتب اللي مطلوبة في أي وظيفة',
        'description' => 'Excel و Word و PowerPoint و Access و Outlook و Power BI: من الأساسيات لبناء تقرير أو قاعدة بيانات مكتبية.',
        'courses' => array(
            array('name' => 'Excel من الصفر', 'level' => 'beginner',
                  'description' => 'الخلايا والصيغ الأساسية، والترتيب والتصفية، والجداول المحورية، وبناء تقرير جاهز.'),
            array('name' => 'Word للمستندات الاحترافية', 'level' => 'beginner',
                  'description' => 'التنسيق بالأنماط، والفهرس التلقائي، وتعديلات المراجعة، وتجهيز المستند للتسليم.'),
            array('name' => 'PowerPoint للعروض', 'level' => 'beginner',
                  'description' => 'بناء عرض واضح، شريحة لكل فكرة، وتصميم وحركات وتصدير جاهز للتقديم.'),
            array('name' => 'Access قواعد البيانات المكتبية', 'level' => 'intermediate',
                  'description' => 'الجداول والعلاقات، والاستعلامات، والنماذج للإدخال، والتقارير للطباعة.'),
            array('name' => 'Outlook لإدارة البريد', 'level' => 'beginner',
                  'description' => 'ترتيب البريد بالقواعد والمجلدات، وإدارة المواعيد والمهام، والتعامل مع الفريق.'),
            array('name' => 'Power BI للتقارير', 'level' => 'intermediate',
                  'description' => 'الاتصال بالبيانات وتنظيفها، وبناء لوحة معلومات تفاعلية بتتحدّث لوحدها.'),
        ),
    ),
    array(
        'slug' => 'networking', 'name' => 'الشبكات', 'icon' => 'NET', 'position' => 17,
        'tagline' => 'إزاي البيانات بتوصل من جهاز لجهاز',
        'description' => 'أساسيات الشبكات، ونموذج TCP/IP، وإعداد الراوتر والسويتش، ومدخل إلى منهج CCNA.',
        'courses' => array(
            array('name' => 'أساسيات الشبكات', 'level' => 'beginner',
                  'description' => 'أنواع الشبكات، والكابلات والواي فاي، والـ IP، وأول اختبار اتصال بين جهازين.'),
            array('name' => 'TCP/IP عمليًا', 'level' => 'beginner',
                  'description' => 'العناوين والمنافذ والبروتوكولات، وقراءة إعدادات الشبكة، وتشخيص مشاكل الاتصال.'),
            array('name' => 'إعداد الراوتر والسويتش', 'level' => 'intermediate',
                  'description' => 'إعداد شبكة محلية، وتقسيم VLANs، وتوجيه بين شبكتين، وتأمين الوصول للإدارة.'),
            array('name' => 'مدخل إلى CCNA', 'level' => 'intermediate',
                  'description' => 'خريطة المنهج، والمواضيع الأساسية، وخطة تحضير للامتحان بترتيب واقعي.'),
        ),
    ),
    array(
        'slug' => 'it', 'name' => 'تقنية المعلومات', 'icon' => 'IT', 'position' => 18,
        'tagline' => 'الدعم الفني والصيانة وأساسيات السيرفرات',
        'description' => 'صيانة الكمبيوتر، وأنظمة التشغيل، والدعم الفني للمستخدمين، وأساسيات إدارة السيرفرات.',
        'courses' => array(
            array('name' => 'صيانة الكمبيوتر', 'level' => 'beginner',
                  'description' => 'مكونات الجهاز، وتشخيص الأعطال الشائعة، والترقية الآمنة، والوقاية من المشاكل.'),
            array('name' => 'أنظمة التشغيل', 'level' => 'beginner',
                  'description' => 'ويندوز ولينكس: التثبيت، وإدارة المستخدمين والصلاحيات، والنسخ الاحتياطي.'),
            array('name' => 'الدعم الفني للمستخدمين', 'level' => 'beginner',
                  'description' => 'استقبال المشكلة وتصنيفها، وأدوات الدعم عن بعد، وتوثيق الحلول، والتعامل مع المستخدم.'),
            array('name' => 'أساسيات السيرفرات', 'level' => 'intermediate',
                  'description' => 'أدوار السيرفر، والصلاحيات والمشاركة، والنسخ الاحتياطي، والمراقبة الأساسية.'),
        ),
    ),
    array(
        'slug' => 'microsoft-technical', 'name' => 'كورسات مايكروسوفت التقنية', 'icon' => 'MS-T', 'position' => 19,
        'tagline' => 'Windows Server و Azure و Microsoft 365',
        'description' => 'المسار التقني لمايكروسوفت: إدارة سيرفرات ويندوز، والحوسبة السحابية على Azure، وإدارة Microsoft 365.',
        'courses' => array(
            array('name' => 'Windows Server', 'level' => 'intermediate',
                  'description' => 'تثبيت وإدارة Windows Server، وActive Directory، والصلاحيات، والمشاركة والنسخ الاحتياطي.'),
            array('name' => 'Azure أساسيات', 'level' => 'beginner',
                  'description' => 'الاشتراك والموارد، والأجهزة الافتراضية، والتخزين، والتكلفة، وأساسيات الأمان السحابي.'),
            array('name' => 'Microsoft 365 للإدارة', 'level' => 'intermediate',
                  'description' => 'إدارة المستخدمين والتراخيص، وTeams وSharePoint، وسياسات الأمان والاحتفاظ.'),
        ),
    ),
);

$fieldStmt  = db()->prepare('INSERT INTO fields (name, slug, tagline, description, icon, position, is_published, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, ?)');
$courseStmt = db()->prepare('INSERT INTO courses (field_id, name, description, level, is_published, created_at) VALUES (?, ?, ?, ?, 1, ?)');

$addedFields = 0;
$addedCourses = 0;

foreach ($fields as $field) {
    $check = db()->prepare('SELECT id FROM fields WHERE slug = ?');
    $check->execute(array($field['slug']));
    $existing = $check->fetch();

    if ($existing) {
        $fieldId = (int) $existing['id'];
        fwrite(STDOUT, "المجال موجود: {$field['name']}\n");
    } else {
        $fieldStmt->execute(array($field['name'], $field['slug'], $field['tagline'], $field['description'], $field['icon'], (int) $field['position'], $now));
        $fieldId = (int) db()->lastInsertId();
        $addedFields++;
    }

    foreach ($field['courses'] as $course) {
        $checkCourse = db()->prepare('SELECT id FROM courses WHERE name = ? LIMIT 1');
        $checkCourse->execute(array($course['name']));
        if ($checkCourse->fetch()) {
            continue;
        }
        $courseStmt->execute(array($fieldId, $course['name'], $course['description'], $course['level'], $now));
        $addedCourses++;
    }
}

fwrite(STDOUT, "تم: {$addedFields} مجال جديد، و{$addedCourses} كورس. الدروس بتتضاف من JSON عبر install/import-course.php.\n");
