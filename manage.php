<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/templates.php';

require_login();

// 从GET参数获取要管理的子域名ID
$subdomain_id_to_manage = (int)($_GET['id'] ?? 0);

if (!$subdomain_id_to_manage) {
    header('Location: /dashboard.php');
    exit();
}

// 查询域名信息，并验证该域名是否属于当前登录用户
$stmt = $pdo->prepare("
    SELECT s.id, s.full_domain, s.domain_id, d.domain_name, d.cf_zone_id, d.cf_api_token
    FROM subdomains s
    JOIN domains d ON s.domain_id = d.id
    WHERE s.user_id = ? AND s.id = ?
");
$stmt->execute([$_SESSION['user_id'], $subdomain_id_to_manage]);
$subdomain = $stmt->fetch();

if (!$subdomain) {
    // 如果域名不存在或不属于该用户，重定向回控制台
    header('Location: /dashboard.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM dns_records WHERE subdomain_id = ? ORDER BY type, content");
$stmt->execute([$subdomain['id']]);
$records = $stmt->fetchAll();

get_header('DNS 管理', true);
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>DNS 管理: <span class="text-primary"><?php echo htmlspecialchars($subdomain['full_domain']); ?></span></h1>
    <a href="/dashboard.php" class="btn btn-secondary"><i class="bi bi-arrow-left me-2"></i>返回控制台</a>
</div>
<p class="text-muted">您可以在此添加、修改和删除 A, AAAA, CNAME 类型的解析记录。</p>
<hr>

<?php
if (isset($_SESSION['flash_message'])) {
    $flash = $_SESSION['flash_message'];
    echo '<div class="alert alert-' . htmlspecialchars($flash['type']) . ' alert-dismissible fade show" role="alert">' . htmlspecialchars($flash['text']) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    unset($_SESSION['flash_message']);
}
?>

<div class="card shadow-sm mb-4">
    <div class="card-header"><h5 class="mb-0">添加/编辑解析记录</h5></div>
    <div class="card-body">
        <form id="dns-form">
            <input type="hidden" name="action" id="form-action" value="add">
            <input type="hidden" name="record_id" id="form-record-id" value="">
            <input type="hidden" name="subdomain_id" id="form-subdomain-id" value="<?php echo $subdomain['id']; ?>">
            <div id="form-feedback"></div>
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label for="record-type" class="form-label">类型</label>
                    <select class="form-select" id="record-type" name="type" required>
                        <option value="A">A (IPv4)</option>
                        <option value="AAAA">AAAA (IPv6)</option>
                        <option value="CNAME">CNAME (别名)</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="record-content" class="form-label">内容</label>
                    <input type="text" class="form-control" id="record-content" name="content" required placeholder="例如: 1.2.3.4 或 example.com">
                </div>
                <div class="col-md-3 mb-3 d-flex align-items-end">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="record-proxied" name="proxied" value="1" checked>
                        <label class="form-check-label" for="record-proxied">开启代理 (CDN)</label>
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-end">
                <button type="button" class="btn btn-secondary me-2 d-none" id="cancel-edit-btn">取消编辑</button>
                <button type="submit" class="btn btn-primary" id="submit-btn">添加记录</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header"><h5 class="mb-0">当前解析记录</h5></div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr><th>类型</th><th>名称</th><th>内容</th><th>代理状态</th><th>操作</th></tr>
                </thead>
                <tbody id="records-table-body">
                    <?php if (empty($records)): ?>
                    <tr id="no-records-row"><td colspan="5" class="text-center text-muted">暂无解析记录</td></tr>
                    <?php else: ?>
                    <?php foreach ($records as $record): ?>
                    <tr id="row-<?php echo $record['id']; ?>">
                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($record['type']); ?></span></td>
                        <td><?php echo htmlspecialchars($subdomain['full_domain']); ?></td>
                        <td><?php echo htmlspecialchars($record['content']); ?></td>
                        <td><?php echo $record['proxied'] ? '<span class="badge bg-success">已开启</span>' : '<span class="badge bg-secondary">已关闭</span>'; ?></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary edit-btn" data-id="<?php echo $record['id']; ?>" data-type="<?php echo $record['type']; ?>" data-content="<?php echo htmlspecialchars($record['content']); ?>" data-proxied="<?php echo $record['proxied']; ?>"><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-outline-danger delete-btn" data-id="<?php echo $record['id']; ?>"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    const fullDomain = "<?php echo htmlspecialchars($subdomain['full_domain']); ?>";

    function showFeedback(message, type = 'danger') {
        const safeMessage = $('<div/>').text(message).html();
        $('#form-feedback').html(`<div class="alert alert-${type} alert-dismissible fade show" role="alert">${safeMessage}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>`);
    }

    function resetForm() {
        $('#dns-form')[0].reset();
        $('#form-action').val('add');
        $('#form-record-id').val('');
        $('#form-subdomain-id').val('<?php echo $subdomain['id']; ?>');
        $('#submit-btn').text('添加记录').removeClass('btn-warning').addClass('btn-primary');
        $('#cancel-edit-btn').addClass('d-none');
        $('#form-feedback').html('');
    }

    function renderRow(record) {
        const proxiedBadge = record.proxied == 1 ? '<span class="badge bg-success">已开启</span>' : '<span class="badge bg-secondary">已关闭</span>';
        return `
            <tr id="row-${record.id}">
                <td><span class="badge bg-secondary">${$('<div/>').text(record.type).html()}</span></td>
                <td>${fullDomain}</td>
                <td>${$('<div/>').text(record.content).html()}</td>
                <td>${proxiedBadge}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary edit-btn" data-id="${record.id}" data-type="${$('<div/>').text(record.type).html()}" data-content="${$('<div/>').text(record.content).html()}" data-proxied="${record.proxied}"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-danger delete-btn" data-id="${record.id}"><i class="bi bi-trash"></i></button>
                </td>
            </tr>`;
    }

    function callApi(action, data, successCallback) {
        data.action = action;
        const button = (action === 'delete') ? $(`.delete-btn[data-id=${data.record_id}]`) : $('#submit-btn');
        const originalButtonText = button.html();
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.ajax({
            type: 'POST',
            url: '/api/dns.php',
            data: data,
            dataType: 'json',
            success: function(response) {
                if (response && response.status === 'success') {
                    if (successCallback) successCallback(response.data);
                } else {
                    const msg = (response && response.data) ? response.data.message : '发生未知错误。';
                    showFeedback(msg, 'danger');
                }
            },
            error: function(jqXHR) {
                let serverMessage = '请求失败，服务器未正确响应。';
                try {
                    const errorResponse = JSON.parse(jqXHR.responseText);
                    if (errorResponse && errorResponse.data && errorResponse.data.message) {
                        serverMessage = errorResponse.data.message;
                    }
                } catch(e) { /* ignore */ }
                showFeedback(serverMessage, 'danger');
            },
            complete: function() {
                button.prop('disabled', false).html(originalButtonText);
            }
        });
    }

    $('#dns-form').submit(function(e) {
        e.preventDefault();
        const action = $('#form-action').val();
        const data = $(this).serializeObject();
        callApi(action, data, (responseData) => {
            showFeedback(responseData.message, 'success');
            const newRowHtml = renderRow(responseData.record);
            if (action === 'add') {
                $('#no-records-row').remove();
                $('#records-table-body').append(newRowHtml);
            } else {
                $('#row-' + responseData.record.id).replaceWith(newRowHtml);
            }
            resetForm();
        });
    });

    $(document).on('click', '.edit-btn', function() { /* ... edit logic ... */ });
    $('#cancel-edit-btn').click(resetForm);
    $(document).on('click', '.delete-btn', function() { /* ... delete logic ... */ });

    $.fn.serializeObject = function() {
        var o = {};
        var a = this.serializeArray();
        $.each(a, function() {
            if (o[this.name]) {
                if (!o[this.name].push) { o[this.name] = [o[this.name]]; }
                o[this.name].push(this.value || '');
            } else { o[this.name] = this.value || ''; }
        });
        if (!o.hasOwnProperty('proxied')) { o['proxied'] = '0'; }
        return o;
    };
});
</script>

<?php get_footer(true); ?>
