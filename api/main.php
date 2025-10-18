<?php
// For general purpose API calls, like diagnostics
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/cf_api.php';

header('Content-Type: application/json');

if (!is_admin()) {
    json_response('error', '权限不足。');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response('error', '无效的请求方法。');
}

$action = $_POST['action'] ?? '';

switch($action) {
    case 'diagnose_domain':
        $domain_id = (int)($_POST['domain_id'] ?? 0);
        if (!$domain_id) {
            json_response('error', '无效的域名ID。');
        }

        $stmt = $pdo->prepare("SELECT cf_zone_id, cf_api_token FROM domains WHERE id = ?");
        $stmt->execute([$domain_id]);
        $domain = $stmt->fetch();

        if (!$domain) {
            json_response('error', '未找到指定的域名。');
        }

        try {
            $cf_api = new CloudflareAPI($domain['cf_api_token']);
            $cf_api->verifyToken($domain['cf_zone_id']);
            json_response('success', 'API连接成功！Zone ID 和 API Token 均有效。');
        } catch (Exception $e) {
            json_response('error', 'API连接失败: ' . $e->getMessage());
        }
        break;

    default:
        json_response('error', '无效的操作。');
        break;
}