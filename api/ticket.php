<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    json_response('error', '未登录，禁止操作。');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response('error', '无效的请求方法。');
}

$action = $_POST['action'] ?? '';
$user_id = $_SESSION['user_id'];
$is_admin = is_admin();

switch($action) {
    case 'create':
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (empty($subject) || empty($message)) json_response('error', '主题和内容不能为空。');

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO tickets (user_id, subject, status, created_at, updated_at) VALUES (?, ?, 'open', NOW(), NOW())");
            $stmt->execute([$user_id, $subject]);
            $ticket_id = $pdo->lastInsertId();
            $stmt = $pdo->prepare("INSERT INTO ticket_replies (ticket_id, user_id, message, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$ticket_id, $user_id, $message]);
            $pdo->commit();
            json_response('success', '工单创建成功！', ['ticket_id' => $ticket_id]);
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Ticket creation failed: ' . $e->getMessage());
            json_response('error', '数据库操作失败，请联系管理员。');
        }
        break;

    case 'reply':
        $ticket_id = (int)($_POST['ticket_id'] ?? 0);
        $message = trim($_POST['message'] ?? '');

        if (empty($message)) json_response('error', '回复内容不能为空。');

        $stmt = $pdo->prepare("SELECT user_id FROM tickets WHERE id = ?");
        $stmt->execute([$ticket_id]);
        $ticket_owner_id = $stmt->fetchColumn();
        if (!$ticket_owner_id || (!$is_admin && $ticket_owner_id != $user_id)) json_response('error', '工单不存在或您无权操作。');

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO ticket_replies (ticket_id, user_id, message) VALUES (?, ?, ?)");
            $stmt->execute([$ticket_id, $user_id, $message]);
            $new_status = $is_admin ? 'answered' : 'open';
            $stmt = $pdo->prepare("UPDATE tickets SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$new_status, $ticket_id]);
            $pdo->commit();
            json_response('success', '回复成功！');
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Ticket reply failed: ' . $e->getMessage());
            json_response('error', '数据库操作失败，请联系管理员。');
        }
        break;

    case 'close_ticket':
        $ticket_id = (int)($_POST['ticket_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT user_id FROM tickets WHERE id = ?");
        $stmt->execute([$ticket_id]);
        $ticket_owner_id = $stmt->fetchColumn();
        if (!$ticket_owner_id || (!$is_admin && $ticket_owner_id != $user_id)) json_response('error', '工单不存在或您无权操作。');

        $stmt = $pdo->prepare("UPDATE tickets SET status = 'closed' WHERE id = ?");
        if ($stmt->execute([$ticket_id])) {
            json_response('success', '工单已关闭。');
        } else { json_response('error', '操作失败。'); }
        break;

    default:
        json_response('error', '无效的操作。');
        break;
}