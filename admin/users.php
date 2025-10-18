<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/templates.php';

require_admin();

$users_stmt = $pdo->query("
    SELECT u.id, u.username, u.created_at, u.status, COUNT(s.id) as subdomain_count
    FROM users u 
    LEFT JOIN subdomains s ON u.id = s.user_id
    WHERE u.is_admin = 0
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$users = $users_stmt->fetchAll();

get_header('用户管理', true);
?>

<h1>用户管理</h1>
<hr>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>用户名</th>
                        <th>已认领域名数</th>
                        <th>注册时间</th>
                        <th>状态</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($users as $user): ?>
                <tr id="user-row-<?php echo $user['id']; ?>">
                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                    <td><?php echo $user['subdomain_count']; ?></td>
                    <td><?php echo $user['created_at']; ?></td>
                    <td class="status-cell">
                        <?php if ($user['status'] == 1): ?>
                            <span class="badge bg-success">正常</span>
                        <?php else: ?>
                            <span class="badge bg-danger">已封禁</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="btn-group">
                            <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                操作
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item user-action-btn" href="#" data-user-id="<?php echo $user['id']; ?>" data-action="toggle_status">
                                    <?php echo $user['status'] == 1 ? '封禁账户' : '解封账户'; ?>
                                </a></li>
                            </ul>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div id="action-feedback" class="position-fixed bottom-0 end-0 p-3" style="z-index: 11"></div>


<script>
$(document).ready(function(){
    $('.user-action-btn').on('click', function(e){
        e.preventDefault();
        const userId = $(this).data('userId');
        const action = $(this).data('action');
        const actionText = $(this).text().trim();

        if (!confirm('您确定要对用户 #' + userId + ' 执行 "' + actionText + '" 操作吗？')) {
            return;
        }

        $.ajax({
            url: '/api/admin.php',
            type: 'POST',
            data: {
                user_id: userId,
                action: action
            },
            dataType: 'json',
            success: function(response) {
                let alertType = response.status === 'success' ? 'success' : 'danger';
                let message = response.data.message;

                const toastHTML = `
                <div class="toast align-items-center text-white bg-${alertType} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                  <div class="d-flex">
                    <div class="toast-body">${message}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                  </div>
                </div>`;

                $('#action-feedback').append(toastHTML);
                const toastEl = $('#action-feedback .toast').last();
                const toast = new bootstrap.Toast(toastEl);
                toast.show();

                if(response.status === 'success' && response.data.user) {
                    const user = response.data.user;
                    const statusCell = $('#user-row-' + user.id + ' .status-cell');
                    const actionBtn = $('#user-row-' + user.id + ' .user-action-btn');
                    if (user.status == 1) {
                        statusCell.html('<span class="badge bg-success">正常</span>');
                        actionBtn.text('封禁账户');
                    } else {
                        statusCell.html('<span class="badge bg-danger">已封禁</span>');
                        actionBtn.text('解封账户');
                    }
                }
            },
            error: function(){
                // Similar toast for error
            }
        });
    });
});
</script>

<?php
get_footer(true);
?>
