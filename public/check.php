<?php
/*
 * صفحة فحص للتشغيل المحلي فقط: http://localhost/wisam-center/public/check.php
 * لا تعتمد على Laravel، فتعمل حتى لو كان النظام متوقفاً. ولا تعمل إلا من الجهاز نفسه ومع APP_ENV=local.
 */
$root = dirname(__DIR__);
$env = array();
if (is_file($root.'/.env')) {
    foreach (file($root.'/.env', FILE_IGNORE_NEW_LINES) as $line) {
        if (preg_match('/^\s*([A-Z_]+)\s*=\s*(.*?)\s*$/', $line, $m)) {
            $env[$m[1]] = trim($m[2], "\"'");
        }
    }
}
ob_start();
$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
if (! in_array($ip, array('127.0.0.1', '::1'), true) || ($env && (! isset($env['APP_ENV']) || $env['APP_ENV'] !== 'local'))) {
    http_response_code(404);
    exit;
}
$get = function ($key, $default = '') use ($env) {
    return isset($env[$key]) ? $env[$key] : $default;
};
$rows = array();
$add = function ($ok, $title, $fix = '', $code = '') use (&$rows) {
    $rows[] = array($ok, $title, $fix, $code);
};

$add(PHP_VERSION_ID >= 80200, 'إصدار PHP هو '.PHP_VERSION, 'النظام يحتاج إلى PHP 8.2 أو أحدث. نزّل أحدث إصدار من XAMPP.');
$need = array_values(array_filter(array('pdo_mysql', 'mbstring', 'openssl', 'curl', 'fileinfo', 'dom', 'tokenizer', 'zip'), function ($e) {
    return ! extension_loaded($e);
}));
$add(! $need, 'إضافات PHP المطلوبة', 'افتح ملف php.ini من لوحة XAMPP (زر Config بجانب Apache)، واحذف الفاصلة المنقوطة ; من بداية هذه الأسطر، ثم أعد تشغيل Apache:', implode("\n", array_map(function ($e) {
    return 'extension='.$e;
}, $need)));
$vendor = is_file($root.'/vendor/autoload.php');
$add($vendor, 'حزم Laravel (مجلد vendor)', 'لم تُثبَّت الحزم. ثبّت Composer من getcomposer.org، ثم نفّذ داخل مجلد المشروع:', 'composer install');
$add((bool) $env, 'ملف الإعدادات .env', 'انسخ الملف .env.xampp وسمِّ النسخة .env:', 'copy .env.xampp .env');
$add(strpos($get('APP_KEY'), 'base64:') === 0, 'مفتاح التشفير APP_KEY', 'المفتاح غير موجود. نفّذ:', 'php artisan key:generate');
$old = array_map('basename', array_merge((array) glob($root.'/bootstrap/cache/config.php'), (array) glob($root.'/bootstrap/cache/routes*.php')));
$add(! $old, 'لا توجد إعدادات أو روابط قديمة مخزّنة', 'توجد نسخة قديمة مخزّنة، فلا يُقرأ ملف .env أو الروابط الجديدة. احذف هذه الملفات من المجلد bootstrap/cache:', implode("\n", $old));
$routes = (string) @file_get_contents($root.'/routes/web.php');
$add(strpos($routes, 'DashboardController') !== false && is_file($root.'/config/center.php'), 'ملفات المشروع كاملة', 'هذا المجلد يحتوي مشروع Laravel آخر أو نسخة ناقصة. فك ضغط wisam-center-xampp.zip في مجلد جديد. المجلد الحالي:', $root);
$add($get('APP_DEBUG') === 'true', 'عرض تفاصيل الأخطاء APP_DEBUG', 'اجعل هذا السطر في ملف .env لتظهر تفاصيل الأخطاء محلياً:', 'APP_DEBUG=true');
$locked = array_values(array_filter(array('storage/logs', 'storage/framework/views', 'storage/framework/sessions', 'storage/framework/cache/data', 'bootstrap/cache'), function ($d) use ($root) {
    return ! is_dir($root.'/'.$d) || ! is_writable($root.'/'.$d);
}));
$add(! $locked, 'مجلدات الحفظ قابلة للكتابة', 'هذه المجلدات ناقصة أو مقفلة. أنشئها أو انسخها من ملف المشروع:', implode("\n", $locked));
if (function_exists('apache_get_modules')) {
    $add(in_array('mod_rewrite', apache_get_modules(), true), 'وحدة mod_rewrite في Apache', 'افتح httpd.conf من زر Config، واحذف # من بداية هذا السطر، ثم أعد تشغيل Apache:', 'LoadModule rewrite_module modules/mod_rewrite.so');
}
$add($get('DB_CONNECTION') === 'mysql', 'نوع قاعدة البيانات MySQL', 'اجعل هذا السطر في ملف .env:', 'DB_CONNECTION=mysql');

$db = $get('DB_DATABASE', 'wisam_db');
$pdo = null;
if (extension_loaded('pdo_mysql')) {
    try {
        $pdo = new PDO('mysql:host='.$get('DB_HOST', '127.0.0.1').';port='.$get('DB_PORT', '3306').';charset=utf8mb4', $get('DB_USERNAME', 'root'), $get('DB_PASSWORD'), array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 4));
        $add(true, 'الاتصال بـ MySQL');
    } catch (Exception $e) {
        $denied = strpos($e->getMessage(), '1045') !== false;
        $add(false, 'الاتصال بـ MySQL', $denied ? 'اسم المستخدم أو كلمة المرور غير صحيحة. راجع DB_USERNAME وDB_PASSWORD في .env. في XAMPP يكون المستخدم root بلا كلمة مرور عادةً.' : 'اضغط Start بجانب MySQL في لوحة XAMPP، وتأكد أن DB_PORT في .env يطابق المنفذ الظاهر هناك.');
    }
}
if ($pdo) {
    $q = $pdo->prepare('SELECT table_name AS t FROM information_schema.tables WHERE table_schema = ?');
    $q->execute(array($db));
    $have = $q->fetchAll(PDO::FETCH_COLUMN);
    $want = array('settings', 'rooms', 'teachers', 'users', 'courses', 'students', 'enrollments', 'class_sessions', 'attendances', 'payments', 'payouts', 'expenses', 'sync_operations', 'list_items', 'sessions', 'cache');
    $miss = array_values(array_diff($want, $have));
    $add(! $miss, 'جداول قاعدة البيانات «'.htmlspecialchars($db).'»', $have ? 'بعض الجداول ناقصة. نفّذ:' : 'القاعدة غير موجودة أو فارغة. من phpMyAdmin اختر Import ثم الملف database/wisam_db.sql، وتأكد من هذا السطر في .env:', $have ? 'php artisan migrate' : 'DB_DATABASE=wisam_db');
    if (! $miss) {
        $q = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = ? AND table_name = 'users' AND column_name IN ('is_admin', 'active', 'permissions', 'teacher_id')");
        $q->execute(array($db));
        $full = (int) $q->fetchColumn() === 4;
        $add($full, 'أعمدة الصلاحيات في جدول المستخدمين', 'استخدم قاعدة جديدة: استورد database/wisam_db.sql، واجعل في .env:', 'DB_DATABASE=wisam_db');
        if ($full) {
            $name = str_replace('`', '', $db);
            $admins = (int) $pdo->query("SELECT COUNT(*) FROM `$name`.users WHERE is_admin = 1 AND active = 1")->fetchColumn();
            $add($admins > 0, 'حساب المدير', 'لا يوجد مدير. نفّذ:', 'php artisan center:admin admin@wisam.local');
        }
    }
}

// تشغيل Laravel نفسه وطلب صفحتين منه
if ($vendor && PHP_VERSION_ID >= 80200) {
    try {
        require $root.'/vendor/autoload.php';
        $app = require $root.'/bootstrap/app.php';
        $kernel = $app->make('Illuminate\\Contracts\\Http\\Kernel');
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        foreach (array('/' => 'الصفحة الرئيسية', '/login' => 'صفحة الدخول') as $path => $label) {
            $request = \Illuminate\Http\Request::create('http://'.$_SERVER['HTTP_HOST'].$base.$path, 'GET', array(), array(), array(), array(
                'SCRIPT_NAME' => $base.'/index.php', 'PHP_SELF' => $base.'/index.php', 'SCRIPT_FILENAME' => __DIR__.'/index.php',
            ));
            $response = $kernel->handle($request);
            $status = $response->getStatusCode();
            $detail = 'GET '.$base.$path.' -> '.$status;
            if (! empty($response->exception)) {
                for ($x = $response->exception; $x; $x = $x->getPrevious()) {
                    $detail .= "\n".get_class($x).': '.$x->getMessage()."\n".str_replace($root, '', $x->getFile()).':'.$x->getLine();
                }
            }
            $add($status < 400, 'تشغيل '.$label.' ('.$status.')', 'انسخ هذا النص وأرسله إن لم تجد السبب في البنود الأخرى:', $detail);
        }
    } catch (Throwable $x) {
        $add(false, 'تشغيل Laravel', 'انسخ هذا النص وأرسله إن لم تجد السبب في البنود الأخرى:', get_class($x).': '.$x->getMessage()."\n".str_replace($root, '', $x->getFile()).':'.$x->getLine());
    }
}

// آخر خطأ سجّله Laravel
$error = '';
$when = 0;
foreach ((array) glob($root.'/storage/logs/*.log') as $file) {
    if (filemtime($file) < $when) {
        continue;
    }
    $when = filemtime($file);
    $h = fopen($file, 'rb');
    fseek($h, max(0, filesize($file) - 300000));
    $text = stream_get_contents($h);
    fclose($h);
    if (preg_match_all('/^\[[^\]]+\] \w+\.(?:ERROR|CRITICAL|EMERGENCY):.*$/m', $text, $m)) {
        $error = substr(end($m[0]), 0, 1500);
    }
}
$bad = count(array_filter($rows, function ($r) {
    return ! $r[0];
}));
while (ob_get_level()) {
    ob_end_clean();
}
http_response_code(200);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>فحص النظام</title><link rel="stylesheet" href="app.css?v=7">
<style>main{max-width:820px}li{padding:12px 0;border-bottom:1px solid var(--line)}ol{list-style:none;padding:0}pre{direction:ltr;text-align:left;background:var(--soft);padding:12px;border-radius:8px;white-space:pre-wrap;overflow-wrap:anywhere;margin:8px 0 0}</style></head><body><main>
<h1><?php echo $bad ? 'يوجد '.$bad.' أمر يحتاج إلى إصلاح' : 'كل شيء جاهز'; ?></h1>
<p><?php echo $bad ? 'أصلحها بالترتيب من الأعلى، ثم حدّث الصفحة.' : 'يمكنك فتح النظام الآن.'; ?></p>
<ol><?php foreach ($rows as $r) { ?><li><b class="<?php echo $r[0] ? 'good' : 'bad'; ?>"><?php echo $r[0] ? 'سليم' : 'يحتاج إصلاحاً'; ?></b> – <?php echo $r[1]; ?><?php if (! $r[0]) { ?><p><?php echo $r[2]; ?></p><?php if ($r[3] !== '') { ?><pre><?php echo htmlspecialchars($r[3]); ?></pre><?php } } ?></li><?php } ?></ol>
<p><a class="btn main" href="./">فتح النظام</a> <a class="btn" href="check.php">إعادة الفحص</a></p>
<?php if ($error !== '') { ?><h2>آخر خطأ سجّله النظام</h2><p class="mut">قد يكون قديماً. الوقت مكتوب في أوله. إذا استمرت المشكلة، فانسخ هذا النص وأرسله.</p><pre><?php echo htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></pre><?php } ?>
</main></body></html>
