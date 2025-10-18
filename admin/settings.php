<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/templates.php';

require_admin();

$success_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    update_setting($pdo, 'subdomain_blacklist', trim($_POST['subdomain_blacklist']));
    $success_msg = '设置已成功保存！';
}

$subdomain_blacklist = get_setting($pdo, 'subdomain_blacklist');

get_header('系统设置', true);
?>

<h1>系统设置</h1>
<hr>
<?php if(!empty($success_msg)): ?>
<div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div>
<?php endif; ?>
<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST">
            <div class="mb-3">
                <label for="subdomain_blacklist" class="form-label">二级域名前缀黑名单</label>
                <textarea class="form-control" id="subdomain_blacklist" name="subdomain_blacklist" rows="5"><?php echo htmlspecialchars($subdomain_blacklist); ?></textarea>
                <div class="form-text">每行一个或用英文逗号分隔，这些前缀将禁止用户认领。</div>
            </div>
            <button type="submit" class="btn btn-primary">保存设置</button>
        </form>
    </div>
</div>

<?php get_footer(true); ?>
