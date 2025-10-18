<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/templates.php';

// 获取统计数据
$user_count = $pdo->query("SELECT count(*) FROM users WHERE is_admin = 0")->fetchColumn();
$subdomain_count = $pdo->query("SELECT count(*) FROM subdomains")->fetchColumn();
$domain_count = $pdo->query("SELECT count(*) FROM domains WHERE is_active = 1")->fetchColumn();

get_header('免费二级域名分发');
?>

<div class="hero-section">
    <div class="container">
        <h1 class="display-4 fw-bold">稳定、快速、免费的二级域名</h1>
        <p class="lead col-lg-8 mx-auto">只需简单几步，即可拥有属于自己的个性化二级域名，由 Cloudflare 提供强大、安全的 DNS 解析服务。</p>
        <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
            <a href="/register.php" class="btn btn-lg btn-light text-primary fw-bold px-4 gap-3">立即免费注册</a>
            <a href="/login.php" class="btn btn-lg btn-outline-light px-4">登录控制台</a>
        </div>
    </div>
</div>

<div class="container px-4 py-5">
    <h2 class="pb-2 border-bottom text-center">平台优势</h2>
    <div class="row g-4 py-5 row-cols-1 row-cols-lg-3">
        <div class="col d-flex align-items-start">
            <div class="feature-icon bg-light rounded-3 d-inline-flex align-items-center justify-content-center me-3">
                <i class="bi bi-cloud-haze2 text-primary"></i>
            </div>
            <div>
                <h4>Cloudflare 驱动</h4>
                <p>享受世界级 DNS 服务带来的极速与安全，所有域名均可免费开启 CDN 代理。</p>
            </div>
        </div>
        <div class="col d-flex align-items-start">
            <div class="feature-icon bg-light rounded-3 d-inline-flex align-items-center justify-content-center me-3">
                <i class="bi bi-ui-checks text-primary"></i>
            </div>
            <div>
                <h4>简单易用</h4>
                <p>我们提供了现代化的管理面板，让添加、修改 DNS 解析记录变得前所未有的简单。</p>
            </div>
        </div>
        <div class="col d-flex align-items-start">
            <div class="feature-icon bg-light rounded-3 d-inline-flex align-items-center justify-content-center me-3">
                <i class="bi bi-shield-check text-primary"></i>
            </div>
            <div>
                <h4>安全可靠</h4>
                <p>我们致力于提供一个稳定可靠的免费服务，杜绝滥用，保障所有用户的权益。</p>
            </div>
        </div>
    </div>
    <div class="row text-center bg-light p-4 rounded-3 align-items-center">
        <div class="col-md-4 mb-3 mb-md-0">
            <h3 class="fw-bold display-5"><?php echo $user_count; ?>+</h3>
            <p class="text-muted mb-0">注册用户</p>
        </div>
        <div class="col-md-4 mb-3 mb-md-0">
            <h3 class="fw-bold display-5"><?php echo $subdomain_count; ?>+</h3>
            <p class="text-muted mb-0">已分发域名</p>
        </div>
        <div class="col-md-4">
            <h3 class="fw-bold display-5"><?php echo $domain_count; ?></h3>
            <p class="text-muted mb-0">可用主域名</p>
        </div>
    </div>
</div>

<?php
get_footer();
?>
