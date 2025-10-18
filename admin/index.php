<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/templates.php';

require_admin();

$user_count = $pdo->query("SELECT count(*) FROM users")->fetchColumn();
$domain_count = $pdo->query("SELECT count(*) FROM domains")->fetchColumn();
$subdomain_count = $pdo->query("SELECT count(*) FROM subdomains")->fetchColumn();
$open_tickets = $pdo->query("SELECT count(*) FROM tickets WHERE status = 'open' OR status = 'answered'")->fetchColumn();


get_header('管理仪表盘', true);
?>

<h1>管理仪表盘</h1>
<hr>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-primary h-100">
            <div class="card-body">
                <h5 class="card-title">用户总数</h5>
                <p class="card-text fs-1 fw-bold"><?php echo $user_count; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-info h-100">
            <div class="card-body">
                <h5 class="card-title">主域名数</h5>
                <p class="card-text fs-1 fw-bold"><?php echo $domain_count; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-success h-100">
            <div class="card-body">
                <h5 class="card-title">已分发域名</h5>
                <p class="card-text fs-1 fw-bold"><?php echo $subdomain_count; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-warning h-100">
            <div class="card-body">
                <h5 class="card-title">待处理工单</h5>
                <p class="card-text fs-1 fw-bold"><?php echo $open_tickets; ?></p>
            </div>
             <a href="tickets.php" class="card-footer text-white">查看详情 <i class="bi bi-arrow-right-circle"></i></a>
        </div>
    </div>
</div>


<?php
get_footer(true);
?>