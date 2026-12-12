<?php
/**
 * تشغيل كود الطالب على السيرفر
 * -------------------------------------------------
 * الحدود بصراحة: ده مش sandbox كامل. اللي بيعمله:
 *   - مقفول افتراضيًا: EXEC_ENABLED لازم تكون true في config.php.
 *   - لغتين بس: python3 و php (نفس نسخة PHP اللي شغالة).
 *   - أمر بمصفوفة (من غير shell) عشان مفيش حقن أوامر.
 *   - مهلة زمنية (EXEC_TIMEOUT) وسقف لحجم المخرجات.
 *   - الملف بيتكتب في مجلد مؤقت خاص بيتشال بعد التشغيل، والبيئة محدودة.
 * اللي مش بيعمله: مش بيمنع الكود من قراءة ملفات السيرفر أو فتح شبكة لو
 * الاستضافة سامحة. على استضافة مشتركة شغّليه بس لو المستخدمين موثوقين،
 * أو استخدمي خدمة تشغيل معزولة (Docker / خدمة خارجية) في الإنتاج.
 */

function run_code($language, $code)
{
    $result = array('ok' => false, 'output' => '', 'error' => '', 'seconds' => 0.0);

    if (!defined('EXEC_ENABLED') || !EXEC_ENABLED) {
        $result['error'] = 'تشغيل الكود متوقف على السيرفر ده (EXEC_ENABLED = false في config.php).';
        return $result;
    }
    if (!function_exists('proc_open')) {
        $result['error'] = 'الدالة proc_open متقفلة على الاستضافة، فمش ممكن تشغيل الكود هنا.';
        return $result;
    }
    if (strlen($code) > 20000) {
        $result['error'] = 'الكود طويل جدًا (الحد 20 ألف حرف).';
        return $result;
    }

    $interpreters = array(
        'python' => 'python3',
        'php'    => defined('PHP_BINARY') ? PHP_BINARY : 'php',
    );
    if (!isset($interpreters[$language])) {
        $result['error'] = 'اللغة غير مدعومة.';
        return $result;
    }

    $binary = $interpreters[$language];
    $tmpDir = sys_get_temp_dir() . '/run-' . bin2hex(random_bytes(6));
    if (!@mkdir($tmpDir, 0700, true)) {
        $result['error'] = 'مش قادر أعمل مجلد مؤقت.';
        return $result;
    }

    $file = $tmpDir . ($language === 'php' ? '/main.php' : '/main.py');
    file_put_contents($file, $code);

    if ($language === 'php') {
        $command = array($binary,
            '-d', 'disable_functions=exec,shell_exec,system,passthru,popen,proc_open,curl_exec,curl_multi_exec,fsockopen',
            '-d', 'open_basedir=' . $tmpDir,
            '-f', $file);
    } else {
        $command = array($binary, '-I', '-B', $file);
    }

    $descriptors = array(
        0 => array('pipe', 'r'),
        1 => array('pipe', 'w'),
        2 => array('pipe', 'w'),
    );
    $env = array(
        'PATH'   => '/usr/local/bin:/usr/bin:/bin',
        'LANG'   => 'C.UTF-8',
        'HOME'   => $tmpDir,
        'TMPDIR' => $tmpDir,
        'PYTHONIOENCODING' => 'utf-8',
    );

    $started = microtime(true);
    $proc = @proc_open($command, $descriptors, $pipes, $tmpDir, $env);
    if (!is_resource($proc)) {
        $result['error'] = 'مش قادر أبدأ عملية التشغيل.';
        cleanup_dir($tmpDir);
        return $result;
    }

    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);

    $output = '';
    $errors = '';
    $killed = false;

    while (true) {
        $status = proc_get_status($proc);
        $output .= (string) stream_get_contents($pipes[1]);
        $errors .= (string) stream_get_contents($pipes[2]);

        if (strlen($output) > 8000 || strlen($errors) > 8000) {
            proc_terminate($proc, 9);
            $killed = 'output';
            break;
        }
        if (!$status['running']) {
            break;
        }
        if ((microtime(true) - $started) > (defined('EXEC_TIMEOUT') ? EXEC_TIMEOUT : 5)) {
            proc_terminate($proc, 9);
            $killed = 'timeout';
            break;
        }
        usleep(20000);
    }

    $output .= (string) stream_get_contents($pipes[1]);
    $errors .= (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);

    cleanup_dir($tmpDir);

    $result['seconds'] = round(microtime(true) - $started, 2);
    $result['output']  = trim(str_replace($tmpDir, '', $output));
    $result['error']   = trim(str_replace($tmpDir, '', $errors));

    if ($killed === 'timeout') {
        $result['error'] = trim($result['error'] . "\nتوقف التنفيذ بعد " . (defined('EXEC_TIMEOUT') ? EXEC_TIMEOUT : 5) . " ثانية.");
    } elseif ($killed === 'output') {
        $result['error'] = trim($result['error'] . "\nتوقف التنفيذ: المخرجات أكبر من الحد المسموح.");
    }

    $result['ok'] = true;
    return $result;
}

function cleanup_dir($dir)
{
    foreach ((array) glob($dir . '/*') as $file) {
        @unlink($file);
    }
    @rmdir($dir);
}

// مقارنة المخرجات (بنتجاهل المسافات الزايدة في آخر السطور)
function output_matches($output, $expected)
{
    $normalize = function ($text) {
        $lines = preg_split('/\r\n|\r|\n/', trim($text));
        return implode("\n", array_map('rtrim', $lines));
    };
    return $normalize($output) === $normalize($expected);
}
