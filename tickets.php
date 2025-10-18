<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/templates.php';

require_login();

$stmt = $pdo->prepare("SELECT * FROM tickets WHERE user_id = ? ORDER BY updated_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$tickets = $stmt->fetchAll();

get_header('我的工单', true);

function get_status_badge($status) {
    switch ($status) {
        case 'open': return '<span class="badge status-badge status-open">等待处理</span>';
        case 'answered': return '<span class="badge status-badge status-answered">已回复</span>';
        case 'closed': return '<span class="badge status-badge status-closed">已关闭</span>';
        default: return '';
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>我的工单</h1>
    <a href="/create_ticket.php" class="btn btn-primary"><i class="bi bi-plus-circle me-2"></i>创建新工单</a>
</div>
<hr>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>主题</th>
                        <th>状态</th>
                        <th>最后更新</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tickets)): ?>
                    <tr><td colspan="4" class="text-center text-muted">您还没有创建任何工单。</td></tr>
                    <?php else: ?>
                    <?php foreach ($tickets as $ticket): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ticket['subject']); ?></td>
                        <td><?php echo get_status_badge($ticket['status']); ?></td>
                        <td><?php echo $ticket['updated_at']; ?></td>
                        <td>
                            <a href="/view_ticket.php?id=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-outline-primary">查看</a>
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