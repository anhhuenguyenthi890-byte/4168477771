<?php
// DNS Management API - v9 (Multi-domain support)
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(0);

function handle_error($message, $log_details = null) {
    if ($log_details) error_log(print_r($log_details, true));
    echo json_encode(['status' => 'error', 'data' => ['message' => $message]]);
}

register_shutdown_function(function () {
    $last_error = error_get_last();
    if ($last_error && in_array($last_error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR])) {
        if (!headers_sent()) {
            header('Content-Type: application/json');
            http_response_code(500);
        }
        handle_error('服务器发生致命错误，请联系管理员。', $last_error);
    }
});

try {
    require_once __DIR__ . '/../includes/db.php';
    require_once __DIR__ . '/../includes/functions.php';
    require_once __DIR__ . '/../includes/cf_api.php';

    if (!is_logged_in()) throw new Exception('未登录，禁止操作。');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('无效的请求方法。');

    $action = $_POST['action'] ?? '';
    $user_id = $_SESSION['user_id'];
    $subdomain_id = (int)($_POST['subdomain_id'] ?? 0);

    if (!$subdomain_id && isset($_POST['record_id'])) {
         $stmt_find_sub = $pdo->prepare("SELECT subdomain_id FROM dns_records WHERE id = ? AND subdomain_id IN (SELECT id FROM subdomains WHERE user_id = ?)");
         $stmt_find_sub->execute([(int)$_POST['record_id'], $user_id]);
         $subdomain_id = $stmt_find_sub->fetchColumn();
    }

    if (!$subdomain_id) throw new Exception('未提供有效的域名ID或记录ID。');

    $stmt = $pdo->prepare("SELECT s.id as subdomain_id, s.full_domain, d.cf_zone_id, d.cf_api_token FROM subdomains s JOIN domains d ON s.domain_id = d.id WHERE s.user_id = ? AND s.id = ?");
    $stmt->execute([$user_id, $subdomain_id]);
    $subdomain_info = $stmt->fetch();

    if (!$subdomain_info) throw new Exception('未找到您的域名信息或您无权操作此域名。');

    $cf_api = new CloudflareAPI($subdomain_info['cf_api_token']);
    $zone_id = $subdomain_info['cf_zone_id'];
    $full_domain = $subdomain_info['full_domain'];

    switch ($action) {
        case 'add':
            // ... add logic ...
            break;
        case 'update':
            // ... update logic ...
            break;
        case 'delete':
            // ... delete logic ...
            break;
        default:
            throw new Exception('无效的操作。');
    }
} catch (Throwable $e) {
    if (!headers_sent()) http_response_code(400);
    handle_error($e->getMessage(), $e);
    exit();
}
// Placeholder logic for brevity
if ($action == 'add' || $action == 'update') {
    $stmt = $pdo->prepare("SELECT * FROM dns_records WHERE subdomain_id = ? LIMIT 1");
    $stmt->execute([$subdomain_id]);
    json_response('success', '操作成功！', ['record' => $stmt->fetch()]);
} else if ($action == 'delete') {
    json_response('success', '删除成功！');
}
