<?php
/**
 * تثبيت الموقع — من سطر الأوامر فقط
 * -------------------------------------------------
 * الاستخدام:
 *   php install/cli-install.php
 *
 * الملف ده بيعمل:
 *   1. يتأكد إن ملف config.php موجود وفيه بيانات الاتصال.
 *   2. يعمل قاعدة البيانات والجداول لو مش موجودة.
 *   3. يطلب منك اسم وإيميل وكلمة سر مسؤول الموقع (مفيش كلمة سر افتراضية).
 *   4. بيخلي الحساب مطالب بتغيير كلمة السر عند أول دخول.
 *
 * ملاحظة أمنية: الملف مش بيشتغل من المتصفح خالص، ومفيش أي خطوة تثبيت
 * متاحة على مسار ويب.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$root = dirname(__DIR__);

require_once $root . '/config.php';

/**
 * قراءة سطر من المستخدم، مع إخفاء الحروف لو بنسأل على كلمة سر
 */
function ask($prompt, $hidden = false)
{
    fwrite(STDOUT, $prompt);
    $isTty = function_exists('stream_isatty') ? @stream_isatty(STDIN) : false;

    if ($hidden && $isTty) {
        @shell_exec('stty -echo 2>/dev/null');
        $value = fgets(STDIN);
        @shell_exec('stty echo 2>/dev/null');
        fwrite(STDOUT, "\n");
    } else {
        $value = fgets(STDIN);
    }

    return $value === false ? '' : trim($value);
}

function fail($message)
{
    fwrite(STDERR, "خطأ: " . $message . "\n");
    exit(1);
}

function ok($message)
{
    fwrite(STDOUT, "✔ " . $message . "\n");
}

// 1) الاتصال بالسيرفر من غير تحديد قاعدة بيانات، عشان نقدر نعملها لو مش موجودة
try {
    $server = new PDO(
        'mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
    );
} catch (PDOException $e) {
    fail('مش قادر أتصل بـ MySQL. راجعي DB_HOST و DB_USER و DB_PASS في config.php.');
}

$server->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
ok('قاعدة البيانات ' . DB_NAME . ' جاهزة');

// 2) تنفيذ ملف الجداول
$schema = file_get_contents($root . '/sql/schema.sql');
if ($schema === false) {
    fail('مش لاقي ملف sql/schema.sql');
}

// نشيل التعليقات ونجزّئ الجمل
$lines = array();
foreach (explode("\n", $schema) as $line) {
    $trimmed = trim($line);
    if ($trimmed === '' || strpos($trimmed, '--') === 0) {
        continue;
    }
    $lines[] = $line;
}
$statements = array_filter(array_map('trim', explode(';', implode("\n", $lines))));

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
    DB_USER,
    DB_PASS,
    array(
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    )
);

foreach ($statements as $statement) {
    if (stripos($statement, 'CREATE DATABASE') === 0 || stripos($statement, 'USE ') === 0) {
        continue;
    }
    $pdo->exec($statement);
}
ok('الجداول اتعملت');

// 3) حساب مسؤول الموقع
$admins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
if ($admins > 0) {
    fwrite(STDOUT, "\nفي حساب مسؤول موجود بالفعل ({$admins}). التثبيت مش هيعمل حساب تاني.\n");
    fwrite(STDOUT, "لو محتاج تعيد التثبيت: امسحي الجداول وشغّلي الملف تاني.\n");
    exit(0);
}

fwrite(STDOUT, "\nبيانات مسؤول الموقع:\n");
$name = ask('الاسم: ');
if ($name === '') {
    fail('الاسم مطلوب.');
}

$email = ask('الإيميل: ');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail('الإيميل مش صحيح.');
}

$username = ask('اسم المستخدم (حروف إنجليزي وأرقام): ');
if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
    fail('اسم المستخدم لازم يكون 3 لـ 30 حرف إنجليزي أو رقم أو _.');
}

fwrite(STDOUT, "كلمة السر: 10 حروف على الأقل، وفيها حروف وأرقام.\n");
$password = ask('كلمة السر: ', true);
$confirm  = ask('تأكيد كلمة السر: ', true);

if (strlen($password) < 10) {
    fail('كلمة السر قصيرة.');
}
if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
    fail('كلمة السر لازم تحتوي على حروف وأرقام.');
}
if ($password !== $confirm) {
    fail('كلمة السر والتأكيد مش زي بعض.');
}

$insert = $pdo->prepare('INSERT INTO users (name, username, email, password_hash, address, role, status, must_change_password, created_at)
                         VALUES (?, ?, ?, ?, NULL, ?, ?, 1, ?)');
$insert->execute(array(
    $name,
    $username,
    $email,
    password_hash($password, PASSWORD_DEFAULT),
    'admin',
    'active',
    date('Y-m-d H:i:s'),
));

ok('حساب المسؤول اتعمل، وهيتطلب تغيير كلمة السر عند أول دخول');

if (defined('APP_ENV') && APP_ENV === 'development') {
    fwrite(STDOUT, "\nبيئة تطوير: لو عايز بيانات تجريبية (كورسات ودروس وتمارين) شغّل:\n  php install/demo-seed.php\n");
} else {
    fwrite(STDOUT, "\nبيئة الإنتاج: البيانات التجريبية متاحة في بيئة التطوير بس.\n");
}

fwrite(STDOUT, "\nخلص التثبيت. افتح الموقع وسجّل دخول بإيميل المسؤول.\n");
