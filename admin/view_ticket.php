<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/templates.php';

require_admin();

$ticket_id = (int)($_GET['id'] ?? 0);
if (!$ticket_id) {
    header('Location: /admin/tickets.php');
    exit();
}

$stmt = $pdo->prepare("SELECT t.*, u.username FROM tickets t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    header('Location: /admin/tickets.php');
    exit();
}

$stmt = $pdo->prepare("
    SELECT tr.*, u.username, u.is_admin
    FROM ticket_replies tr
    JOIN users u ON tr.user_id = u.id
    WHERE tr.ticket_id = ?
    ORDER BY tr.created_at ASC
");
$stmt->execute([$ticket_id]);
$replies = $stmt->fetchAll();

get_header('查看工单', true);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1>工单: <?php echo htmlspecialchars($ticket['subject']); ?></h1>
        <p class="text-muted mb-0">来自用户: <?php echo htmlspecialchars($ticket['username']); ?></p>
    </div>
    <a href="/admin/tickets.php" class="btn btn-secondary"><i class="bi bi-arrow-left me-2"></i>返回列表</a>
</div>
<hr>

<div id="ticket-replies">
<?php foreach ($replies as $reply): ?>
<div class="card card-reply <?php echo $reply['is_admin'] ? 'is-admin' : 'is-user'; ?>">
    <div class="card-header d-flex justify-content-between">
        <strong><?php echo htmlspecialchars($reply['username']); ?><?php echo $reply['is_admin'] ? ' (管理员)' : ''; ?></strong>
        <small class="text-muted"><?php echo $reply['created_at']; ?></small>
    </div>
    <div class="card-body">
        <?php echo nl2br(htmlspecialchars($reply['message'])); ?>
    </div>
</div>
<?php endforeach; ?>
</div>

<hr>

<?php if ($ticket['status'] !== 'closed'): ?>
<div class="card shadow-sm" id="reply-card">
    <div class="card-header"><h5>回复工单</h5></div>
    <div class="card-body">
        <div id="form-feedback"></div>
        <form id="reply-form">
            <input type="hidden" name="action" value="reply">
            <input type="hidden" name="ticket_id" value="<?php echo $ticket_id; ?>">
            <div class="mb-3">
                <textarea class="form-control" name="message" rows="5" required></textarea>
            </div>
            <button type="submit" id="submit-btn" class="btn btn-primary">提交回复</button>
            <button type="button" id="close-btn" class="btn btn-outline-danger float-end">关闭工单</button>
        </form>
    </div>
</div>
<?php else: ?>
<div class="alert alert-secondary">此工单已关闭。</div>
<?php endif; ?>

<script>
$(document).ready(function() {
    $('#reply-form').submit(function(e) {
        e.preventDefault();
        const btn = $('#submit-btn');
        btn.prop('disabled', true).text('提交中...');

        $.ajax({
            type: 'POST',
            url: '/api/ticket.php',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) { location.reload(); },
            error: function() {
                $('#form-feedback').html('<div class="alert alert-danger">请求失败</div>');
                btn.prop('disabled', false).text('提交回复');
            }
        });
    });

    $('#close-btn').click(function() {
        if (!confirm('确定要关闭此工单吗？')) return;
        $.ajax({
            type: 'POST',
            url: '/api/ticket.php',
            data: { action: 'close_ticket', ticket_id: <?php echo $ticket_id; ?> },
            dataType: 'json',
            success: function(response) { location.reload(); },
            error: function() { alert('请求失败'); }
        });
    });
});
</script>

<?php get_footer(true); ?>