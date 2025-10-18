<?php
session_start();

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

function require_login() {
    global $pdo; // 需要访问全局$pdo变量
    if (!is_logged_in()) {
        header('Location: /login.php');
        exit();
    }

    // 每次需要登录的页面都检查用户状态
    try {
        $stmt = $pdo->prepare("SELECT status FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $status = $stmt->fetchColumn();

        if ($status == 0) { // 如果用户被封禁
            session_destroy(); // 销毁会话
            header('Location: /login.php?banned=1'); // 重定向到登录页并带上参数
            exit();
        }
    } catch (PDOException $e) {
        // 如果数据库查询失败，也阻止继续操作
        die("无法验证用户状态，请联系管理员。");
    }
}


function require_admin() {
    if (!is_admin()) {
        header('Location: /dashboard.php');
        exit();
    }
}

function json_response($status, $message, $extra_data = []) {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => $status,
        'data' => array_merge(['message' => $message], $extra_data)
    ]);
    exit();
}

function get_setting($pdo, $key) {
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetchColumn();
    return $result ?: '';
}

function update_setting($pdo, $key, $value) {
    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    return $stmt->execute([$key, $value, $value]);
}

function sanitize_subdomain($subdomain) {
    $subdomain = strtolower($subdomain);
    $subdomain = preg_replace('/[^a-z0-9-]/', '', $subdomain);
    $subdomain = trim($subdomain, '-');
    return $subdomain;
}

function validate_record_content($type, $content) {
    switch (strtoupper($type)) {
        case 'A':
            return filter_var($content, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
        case 'AAAA':
            return filter_var($content, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
        case 'CNAME':
            // 允许根域名
            if ($content === '@') return true;
            return filter_var($content, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
        default:
            return false;
    }
}
