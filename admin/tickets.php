<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/templates.php';

require_admin();

$stmt = $pdo->query("
    SELECT t.*, u.username 
    FROM tickets t
    JOIN users u ON t.user_id = u.id
    ORDER BY t.updated_at DESC
");
$tickets = $stmt->fetchAll();

function get_status_badge($status) {
    switch ($status) {
        case 'open': return '<span class="badge status-badge status-open">等待处理</span>';
        case 'answered': return '<span class="badge status-badge status-answered">已回复</span>';
        case 'closed': return '<span class="badge status-badge status-closed">已关闭</span>';
        default: return '';
    }
}

get_header('工单管理', true);
?>

<h1>工单管理</h1>
<hr>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>主题</th>
                        <th>用户</th>
                        <th>状态</th>
                        <th>最后更新</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tickets)): ?>
                    <tr><td colspan="5" class="text-center text-muted">暂无工单。</td></tr>
                    <?php else: ?>
                    <?php foreach ($tickets as $ticket): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ticket['subject']); ?></td>
                        <td><?php echo htmlspecialchars($ticket['username']); ?></td>
                        <td><?php echo get_status_badge($ticket['status']); ?></td>
                        <td><?php echo $ticket['updated_at']; ?></td>
                        <td>
                            <a href="/admin/view_ticket.php?id=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-outline-primary">查看/回复</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php get_footer(true); ?>