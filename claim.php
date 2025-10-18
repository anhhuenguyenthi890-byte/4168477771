<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/templates.php';
require_once __DIR__ . '/includes/cf_api.php';

require_login();

// 检查用户是否已达到5个子域名的上限
$stmt = $pdo->prepare("SELECT COUNT(*) FROM subdomains WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$subdomain_count = $stmt->fetchColumn();

if ($subdomain_count >= 5) {
    $_SESSION['flash_message'] = [
        'type' => 'warning',
        'text' => '您已达到 5 个域名的认领上限。'
    ];
    header('Location: /dashboard.php');
    exit();
}

// 获取可用的主域名
$domains_stmt = $pdo->query("SELECT id, domain_name FROM domains WHERE is_active = 1");
$available_domains = $domains_stmt->fetchAll();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subdomain_prefix = sanitize_subdomain($_POST['subdomain_prefix']);
    $domain_id = (int)$_POST['domain_id'];

    if (empty($subdomain_prefix) || empty($domain_id)) {
        $errors[] = "前缀和主域名都不能为空。";
    }

    $stmt = $pdo->prepare("SELECT domain_name, cf_zone_id, cf_api_token FROM domains WHERE id = ? AND is_active = 1");
    $stmt->execute([$domain_id]);
    $domain = $stmt->fetch();
    if (!$domain) {
        $errors[] = "所选的主域名无效。";
    }

    $blacklist_str = get_setting($pdo, 'subdomain_blacklist');
    $blacklist = array_map('trim', preg_split('/[\\s,]+/', $blacklist_str));
    if (in_array($subdomain_prefix, $blacklist)) {
        $errors[] = "此前缀为保留字，不可使用。";
    }

    if (empty($errors)) {
        $full_domain = $subdomain_prefix . '.' . $domain['domain_name'];

        $stmt = $pdo->prepare("SELECT id FROM subdomains WHERE full_domain = ?");
        $stmt->execute([$full_domain]);
        if ($stmt->fetch()) {
            $errors[] = "域名 '{$full_domain}' 已被占用。";
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO subdomains (user_id, domain_id, subdomain, full_domain, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$_SESSION['user_id'], $domain_id, $subdomain_prefix, $full_domain]);
            $subdomain_id = $pdo->lastInsertId();

            // --- 自动添加默认A记录 (代理关闭) ---
            $cf_api = new CloudflareAPI($domain['cf_api_token']);
            $default_ip = '1.0.0.1';
            $response = $cf_api->createDnsRecord($domain['cf_zone_id'], 'A', $full_domain, $default_ip, false); // Proxied false
            $cf_record_id = $response['result']['id'];

            $stmt = $pdo->prepare("INSERT INTO dns_records (subdomain_id, cf_record_id, type, content, proxied) VALUES (?, ?, 'A', ?, 0)"); // Proxied 0
            $stmt->execute([$subdomain_id, $cf_record_id, $default_ip]);

            $pdo->commit();

            $_SESSION['flash_message'] = [
                'type' => 'success',
                'text' => "域名 '{$full_domain}' 认领成功！已为您添加一条默认A记录（代理已关闭），请尽快修改为您服务器的IP并手动开启代理。"
            ];
            header('Location: /manage.php?id=' . $subdomain_id); // 跳转到新域名的管理页面
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Claim domain failed for user {$_SESSION['user_id']}: " . $e->getMessage());

            $errorMessage = $e->getMessage();
            if (strpos($errorMessage, 'Authentication error') !== false) {
                $errors[] = "认领失败：Cloudflare API 认证失败。请联系管理员，检查后台 “主域管理” 中的 API Token 是否正确并拥有 'Zone:DNS:Edit' 权限。";
            } elseif (strpos($errorMessage, 'is not allowed for a proxied record') !== false) {
                $errors[] = "认领失败：Cloudflare 规则不允许为该默认IP开启代理。";
            } else {
                $errors[] = "认领失败，发生内部错误：" . $errorMessage;
            }
        }
    }
}

get_header('认领域名', true);
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>认领您的二级域名</h1>
    <a href="/dashboard.php" class="btn btn-secondary"><i class="bi bi-arrow-left me-2"></i>返回控制台</a>
</div>
<p class="text-muted">每个用户最多可以认领 5 个二级域名，请谨慎选择。</p>
<hr>


<?php if (empty($available_domains)): ?>
<div class="alert alert-warning">当前没有可供认领的主域名，请联系管理员。</div>
<?php else: ?>
<div class="card shadow-sm">
    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <p class="mb-0"><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <input type="text" class="form-control" id="subdomain_prefix" name="subdomain_prefix" placeholder="例如: mysite" required pattern="[a-z0-9-]+" title="只能包含小写字母、数字和连字符">
                <select class="form-select" id="domain_id" name="domain_id" required style="max-width: 250px;">
                    <?php foreach ($available_domains as $d): ?>
                    <option value="<?php echo $d['id']; ?>">.<?php echo htmlspecialchars($d['domain_name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">确认认领</button>
            </div>
            <div class="form-text">请输入您想要的域名前缀，只能包含小写字母、数字和连字符。</div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php
get_footer(true);
?>
