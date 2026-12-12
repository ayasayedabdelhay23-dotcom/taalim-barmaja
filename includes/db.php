<?php
/**
 * اتصال قاعدة البيانات (PDO)
 * بنستخدم PDO + Prepared Statements عشان نحمي الموقع من SQL Injection.
 */

function db()
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        $options = array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        );

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // رسالة واضحة بدل صفحة خطأ فاضية
            die('مش قادر أتصل بقاعدة البيانات. راجعي بيانات config.php، وتأكدي إنك عملتي قاعدة بيانات اسمها taalim_barmaja.');
        }
    }

    return $pdo;
}
