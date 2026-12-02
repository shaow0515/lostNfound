<?php
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
try {
    if (version_compare(PHP_VERSION, '8.3.0', '<')) { throw new RuntimeException('PHP 8.3 or newer is required.'); }
    foreach (['pdo_mysql', 'fileinfo', 'mbstring', 'curl'] as $extension) {
        if (!extension_loaded($extension)) { throw new RuntimeException('Enable PHP extension: ' . $extension . ' in Laragon > PHP > Extensions.'); }
    }
    if (!is_file($root . '/config/local.php')) {
        $settings = require $root . '/config/example.php';
        $settings['services']['lost_api_key'] = bin2hex(random_bytes(32));
        file_put_contents($root . '/config/local.php', "<?php\n// Local settings. Do not commit or share this file.\nreturn " . var_export($settings, true) . ";\n");
        echo "Created config/local.php.\n";
    }
    $settings = require $root . '/config/example.php';
    $settings = array_replace_recursive($settings, require $root . '/config/local.php');
    if (empty($settings['services']['lost_api_key'])) {
        $settings['services']['lost_api_key'] = bin2hex(random_bytes(32));
        file_put_contents($root . '/config/local.php', "<?php\n// Local settings. Do not commit or share this file.\nreturn " . var_export($settings, true) . ";\n");
    }
    $db = $settings['database'];
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', $db['database'])) { throw new RuntimeException('Database name must contain only letters, digits and underscores.'); }
    $dsn = "mysql:host={$db['host']};port={$db['port']};charset=utf8mb4";
    $pdo = new PDO($dsn, $db['username'], $db['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $db['database'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . $db['database'] . '`');
    $pdo->exec(file_get_contents($root . '/database/schema.sql'));
    echo "Database and module tables are ready.\n";
    $existing = (int) $pdo->query('SELECT COUNT(*) FROM lost_reporters')->fetchColumn();
    $reports = (int) $pdo->query('SELECT COUNT(*) FROM lost_reports')->fetchColumn();
    if ($settings['app']['demo_mode'] && $existing === 0 && $reports === 0) {
        $pdo->beginTransaction();
        $pdo->exec(file_get_contents($root . '/database/seed.sql'));
        $pdo->commit();
        echo "Added six clearly labelled demo reports.\n";
    } else { echo "Existing records were retained; sample data was not inserted.\n"; }
    foreach (['photos', 'logs'] as $directory) {
        $path = $root . '/storage/' . $directory;
        if (!is_dir($path)) { mkdir($path, 0775, true); }
        if (!is_writable($path)) { throw new RuntimeException('Make this folder writable: ' . $path); }
    }
    echo "Setup complete. Run START.bat, then open http://127.0.0.1:8000\n";
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    fwrite(STDERR, "Setup could not finish: " . $error->getMessage() . "\n");
    fwrite(STDERR, "Start MySQL in Laragon. Check database host, port, username and password in config/local.php, then run SETUP.bat again.\n");
    exit(1);
}
