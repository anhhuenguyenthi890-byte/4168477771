<?php
function get_header($title, $is_dashboard = false) {
    $user_logged_in = is_logged_in();
    $username = $user_logged_in ? htmlspecialchars($_SESSION['username']) : '';
    $is_admin = is_admin();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?> - 域名分发</title>
    <link href="https://cdn.jsdelivr.net.u-f.top/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net.u-f.top/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/style.css">
    <script src="/assets/js/jquery.min.js"></script>
    <script>
    // Failsafe to check if jQuery loaded
    if (typeof window.jQuery === 'undefined') {
      document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('jquery-error-banner').style.display = 'block';
      });
    }
    </script>
</head>
<body>
<div id="jquery-error-banner" style="display: none; background-color: #dc3545; color: white; padding: 15px; text-align: center; font-size: 1.2rem; font-weight: bold; position: fixed; top: 0; left: 0; width: 100%; z-index: 9999;">
    致命错误: 核心脚本 (jQuery) 加载失败！页面功能将无法使用。
</div>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="/"><i class="bi bi-bounding-box-circles"></i> 域名分发</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <?php if ($user_logged_in): ?>
                    <li class="nav-item"><a class="nav-link" href="/dashboard.php">控制台</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle"></i> <?php echo $username; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                            <?php if ($is_admin): ?>
                            <li><a class="dropdown-item" href="/admin/">后台管理</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="/logout.php">退出登录</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="/login.php">登录</a></li>
                    <li class="nav-item"><a class="nav-link btn btn-primary text-white btn-sm" href="/register.php">免费注册</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<?php if ($is_dashboard): ?>
<div class="main-container">
    <div class="sidebar p-3">
        <h5 class="mb-3"><?php echo $is_admin ? '管理员菜单' : '用户菜单'; ?></h5>
        <ul class="nav flex-column nav-pills">
            <?php 
            $current_page = basename($_SERVER['SCRIPT_NAME']);
            if ($is_admin): 
                $in_admin_tickets = in_array($current_page, ['tickets.php', 'view_ticket.php']);
            ?>
                <li class="nav-item mb-1"><a href="/admin/index.php" class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>"><i class="bi bi-speedometer2 me-2"></i> 仪表盘</a></li>
                <li class="nav-item mb-1"><a href="/admin/domains.php" class="nav-link <?php echo $current_page == 'domains.php' ? 'active' : ''; ?>"><i class="bi bi-globe me-2"></i> 主域管理</a></li>
                <li class="nav-item mb-1"><a href="/admin/users.php" class="nav-link <?php echo $current_page == 'users.php' ? 'active' : ''; ?>"><i class="bi bi-people me-2"></i> 用户管理</a></li>
                <li class="nav-item mb-1"><a href="/admin/tickets.php" class="nav-link <?php echo $in_admin_tickets ? 'active' : ''; ?>"><i class="bi bi-ticket-detailed me-2"></i> 工单管理</a></li>
                <li class="nav-item mb-1"><a href="/admin/settings.php" class="nav-link <?php echo $current_page == 'settings.php' ? 'active' : ''; ?>"><i class="bi bi-gear me-2"></i> 系统设置</a></li>
            <?php else: 
                 $in_user_dns = in_array($current_page, ['manage.php', 'claim.php', 'dashboard.php']);
                 $in_user_tickets = in_array($current_page, ['tickets.php', 'view_ticket.php', 'create_ticket.php']);
            ?>
                <li class="nav-item mb-1"><a href="/dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>"><i class="bi bi-house-door me-2"></i> 概览与域名</a></li>
                <li class="nav-item mb-1"><a href="/tickets.php" class="nav-link <?php echo $in_user_tickets ? 'active' : ''; ?>"><i class="bi bi-ticket me-2"></i> 我的工单</a></li>
            <?php endif; ?>
        </ul>
    </div>
    <main class="content">
<?php else: ?>
<main class="flex-shrink-0">
<?php endif;
}

function get_footer($is_dashboard = false) {
?>
    </main>
    <?php if ($is_dashboard): ?>
</div> <!-- .main-container -->
    <?php endif; ?>

<footer class="bg-dark text-white text-center mt-auto">
    <div class="container p-3">
        &copy; <?php echo date('Y'); ?> 二级域名分发系统 | Powered by Gcmod
    </div>
</footer>

<script src="https://cdn.jsdelivr.net.u-f.top/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
}
?>
