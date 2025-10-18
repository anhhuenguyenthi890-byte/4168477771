<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!is_admin()) {
    json_response('error', '权限不足。');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response('error', '无效的请求方法。');
}

$action = $_POST['action'] ?? '';

try {
    switch($action) {
        case 'toggle_status':
            $user_id = (int)($_POST['user_id'] ?? 0);
            if (!$user_id) throw new Exception("无效的用户ID。");

            $stmt = $pdo->prepare("SELECT status FROM users WHERE id = ? AND is_admin = 0");
            $stmt->execute([$user_id]);
            $current_status = $stmt->fetchColumn();

            if ($current_status === false) throw new Exception("用户不存在或无法操作管理员。");

            $new_status = $current_status == 1 ? 0 : 1;
            $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $user_id]);

            $stmt = $pdo->prepare("SELECT id, status FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user_data = $stmt->fetch();

            json_response('success', '用户状态更新成功。', ['user' => $user_data]);
            break;

        case 'update_domain_comment':
            $domain_id = (int)($_POST['domain_id'] ?? 0);
            $comment = trim($_POST['comment'] ?? '');
            if (!$domain_id) throw new Exception("无效的域名ID。");

            $stmt = $pdo->prepare("UPDATE domains SET comment = ? WHERE id = ?");
            $stmt->execute([$comment, $domain_id]);

            json_response('success', '域名注释更新成功。', ['domain_id' => $domain_id, 'comment' => $comment]);
            break;

        default:
            json_response('error', '无效的操作。');
            break;
    }
} catch (Exception $e) {
    json_response('error', $e->getMessage());
}
