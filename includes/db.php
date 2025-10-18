<?php
$config_file = __DIR__ . '/../config.php';
if (!file_exists($config_file)) {
    if (strpos($_SERVER['REQUEST_URI'], '/install/') === false) {
        header('Location: /install/index.php');
        exit();
    }
    return;
}

$config = require_once $config_file;

// --- 定义 BASE_URL ---
if (isset($config['BASE_URL']) && !empty($config['BASE_URL'])) {
    define('BASE_URL', rtrim($config['BASE_URL'], '/'));
} else {
    // 如果未设置，尝试自动猜测，但这并不可靠
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'];
    // 尝试移除脚本名后的路径
    $path = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
    define('BASE_URL', $protocol . $host . $path);
}


try {
    $dsn = "mysql:host={$config['DB_HOST']};dbname={$config['DB_NAME']};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, $config['DB_USER'], $config['DB_PASS'], $options);
} catch (PDOException $e) {
    die("数据库连接失败，请检查 `config.php` 文件或数据库服务是否正常。");
}