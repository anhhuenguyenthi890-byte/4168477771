<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/templates.php';

require_login();

// 获取用户的所有子域名
$stmt = $pdo->prepare("SELECT id, full_domain FROM subdomains WHERE user_id = ? ORDER BY full_domain ASC");
$stmt->execute([$_SESSION['user_id']]);
$subdomains = $stmt->fetchAll();
$subdomain_count = count($subdomains);

get_header('控制台', true);
?>

<h1>欢迎, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
<p class="text-muted">这里是您的用户中心，您可以在此管理您的域名和支持工单。</p>
<hr>

<?php
// 显示从其他页面传来的提示信息
if (isset($_SESSION['flash_message'])) {
    $flash = $_SESSION['flash_message'];
    echo '<div class="alert alert-' . htmlspecialchars($flash['type']) . ' alert-dismissible fade show" role="alert">' . htmlspecialchars($flash['text']) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    unset($_SESSION['flash_message']);
}
?>


<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">我的域名 (<?php echo $subdomain_count; ?>/5)</h5>
        <?php if ($subdomain_count < 5): ?>
            <a href="/claim.php" class="btn btn-sm btn-success">
                <i class="bi bi-plus-circle me-1"></i> 认领新域名
            </a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if ($subdomain_count > 0): ?>
            <ul class="list-group">
                <?php foreach ($subdomains as $subdomain): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-primary"><?php echo htmlspecialchars($subdomain['full_domain']); ?></span>
                        <a href="/manage.php?id=<?php echo $subdomain['id']; ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-hdd-stack me-1"></i> 管理DNS
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="alert alert-info mb-0">
                <p class="mb-0">您还没有认领任何域名。您最多可以认领 5 个域名。</p>
            </div>
        <?php endif; ?>
    </div>
</div>


<?php
get_footer(true);
?>
