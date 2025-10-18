<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/cf_api.php';
require_once __DIR__ . '/../includes/templates.php';

require_admin();

$errors = [];
$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_domain'])) {
        $domain_name = trim($_POST['domain_name']);
        $zone_id = trim($_POST['cf_zone_id']);
        $api_token = trim($_POST['cf_api_token']);
        $comment = trim($_POST['comment']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if (empty($domain_name) || empty($zone_id) || empty($api_token)) {
            $errors[] = "域名、Zone ID 和 API Token 均为必填项。";
        } else {
            try {
                $cf_api = new CloudflareAPI($api_token);
                $cf_api->verifyToken($zone_id);

                $stmt = $pdo->prepare("INSERT INTO domains (domain_name, cf_zone_id, cf_api_token, is_active, comment) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$domain_name, $zone_id, $api_token, $is_active, $comment]);
                $success_msg = "主域名 '{$domain_name}' 添加成功！";
            } catch (Exception $e) {
                $errors[] = "添加失败：" . $e->getMessage();
            }
        }
    }

    if(isset($_POST['delete_domain'])) {
        $domain_id = (int)$_POST['domain_id'];
        $stmt = $pdo->prepare("DELETE FROM domains WHERE id = ?");
        $stmt->execute([$domain_id]);
        $success_msg = "主域名已删除。";
    }
}

$domains = $pdo->query("SELECT * FROM domains ORDER BY domain_name")->fetchAll();

get_header('主域管理', true);
?>

<h1>主域管理</h1>
<p class="text-muted">在此添加、管理托管在 Cloudflare 上的主域名，并可为域名添加注释。</p>
<hr>

<?php if(!empty($errors)): ?>
<div class="alert alert-danger">
    <?php foreach($errors as $error) echo "<p class='mb-0'>" . htmlspecialchars($error) . "</p>"; ?>
</div>
<?php endif; ?>
<?php if(!empty($success_msg)): ?>
<div class="alert alert-success"><?php echo htmlspecialchars($success_msg); ?></div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-header"><h5 class="mb-0">添加新主域</h5></div>
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-3 mb-3"><label class="form-label">域名</label><input type="text" name="domain_name" class="form-control" placeholder="example.com" required></div>
                <div class="col-md-3 mb-3"><label class="form-label">Cloudflare Zone ID</label><input type="text" name="cf_zone_id" class="form-control" required></div>
                <div class="col-md-3 mb-3"><label class="form-label">Cloudflare API Token</label><input type="password" name="cf_api_token" class="form-control" required></div>
                <div class="col-md-3 mb-3"><label class="form-label">注释 (可选)</label><input type="text" name="comment" class="form-control" placeholder="例如：仅限VIP用户"></div>
            </div>
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" name="is_active" id="isActive" value="1" checked>
                <label class="form-check-label" for="isActive">立即激活</label>
            </div>
            <button type="submit" name="add_domain" class="btn btn-primary">添加</button>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header"><h5 class="mb-0">已添加的主域</h5></div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>域名</th><th>注释</th><th>状态</th><th>操作</th></tr></thead>
                <tbody>
                <?php foreach($domains as $domain): ?>
                <tr>
                    <td><?php echo htmlspecialchars($domain['domain_name']); ?></td>
                    <td class="text-muted" id="comment-text-<?php echo $domain['id']; ?>"><?php echo htmlspecialchars($domain['comment'] ?: '-'); ?></td>
                    <td><?php echo $domain['is_active'] ? '<span class="badge bg-success">已激活</span>' : '<span class="badge bg-secondary">未激活</span>'; ?></td>
                    <td>
                        <button class="btn btn-sm btn-outline-info diagnose-btn" data-id="<?php echo $domain['id']; ?>"><i class="bi bi-activity"></i> 诊断</button>
                        <button class="btn btn-sm btn-outline-secondary edit-comment-btn" data-id="<?php echo $domain['id']; ?>" data-comment="<?php echo htmlspecialchars($domain['comment']); ?>"><i class="bi bi-pencil"></i> 编辑注释</button>
                        <form method="POST" onsubmit="return confirm('确定删除此主域名吗？');" style="display:inline-block;" class="ms-1">
                           <input type="hidden" name="domain_id" value="<?php echo $domain['id']; ?>">
                           <button type="submit" name="delete_domain" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Diagnostics Modal -->
<div class="modal fade" id="diagnosticModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<div class="modal-header"><h5 class="modal-title">API 连接诊断</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body" id="diagnosticResult"></div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">关闭</button></div>
</div></div></div>

<!-- Edit Comment Modal -->
<div class="modal fade" id="editCommentModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<div class="modal-header"><h5 class="modal-title">编辑域名注释</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <form id="edit-comment-form">
        <input type="hidden" id="comment-domain-id" name="domain_id">
        <div class="mb-3"><label for="domain-comment" class="form-label">注释内容</label><input type="text" class="form-control" id="domain-comment" name="comment" maxlength="255"></div>
        <div id="modal-feedback"></div>
    </form>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">关闭</button><button type="button" class="btn btn-primary" id="save-comment-btn">保存</button></div>
</div></div></div>

<script>
$(document).ready(function() {
    const diagnosticModal = new bootstrap.Modal('#diagnosticModal');
    const editCommentModal = new bootstrap.Modal('#editCommentModal');
    let currentDomainId = null;

    $('.diagnose-btn').on('click', function() { /* ... diagnostics logic ... */ });

    $('.edit-comment-btn').on('click', function() {
        currentDomainId = $(this).data('id');
        $('#comment-domain-id').val(currentDomainId);
        $('#domain-comment').val($(this).data('comment'));
        $('#modal-feedback').html('');
        editCommentModal.show();
    });

    $('#save-comment-btn').on('click', function() {
        const btn = $(this);
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.ajax({
            url: '/api/admin.php',
            type: 'POST',
            data: $('#edit-comment-form').serialize() + '&action=update_domain_comment',
            dataType: 'json',
            success: function(response) {
                if(response.status === 'success') {
                    $('#comment-text-' + currentDomainId).text(response.data.comment || '-');
                    $('.edit-comment-btn[data-id="' + currentDomainId + '"]').data('comment', response.data.comment);
                    editCommentModal.hide();
                } else {
                    $('#modal-feedback').html('<div class="alert alert-danger">' + response.data.message + '</div>');
                }
            },
            error: function() { $('#modal-feedback').html('<div class="alert alert-danger">请求失败。</div>'); },
            complete: function() { btn.prop('disabled', false).html('保存'); }
        });
    });
});
</script>

<?php get_footer(true); ?>
