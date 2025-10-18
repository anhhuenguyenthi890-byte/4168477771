<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/templates.php';

require_login();

$ticket_id = (int)($_GET['id'] ?? 0);
if (!$ticket_id) {
    header('Location: /tickets.php');
    exit();
}

// Get ticket info and verify ownership
$stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = ? AND user_id = ?");
$stmt->execute([$ticket_id, $_SESSION['user_id']]);
$ticket = $stmt->fetch();

if (!$ticket) {
    header('Location: /tickets.php');
    exit();
}

// Get replies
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
    <h1>工单: <?php echo htmlspecialchars($ticket['subject']); ?></h1>
    <a href="/tickets.php" class="btn btn-secondary"><i class="bi bi-arrow-left me-2"></i>返回列表</a>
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
    <div class="card-header">
        <h5>回复工单</h5>
    </div>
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
<div class="alert alert-secondary">此工单已关闭，无法回复。</div>
<?php endif; ?>

<script>
$(document).ready(function() {
    $('#reply-form').submit(function(e) {
        e.preventDefault();
        const btn = $('#submit-btn');
        const originalBtnText = btn.text();
        btn.prop('disabled', true).text('提交中...');

        $.ajax({
            type: 'POST',
            url: '/api/ticket.php',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    location.reload();
                } else {
                    $('#form-feedback').html(`<div class="alert alert-danger">${response.data.message}</div>`);
                    btn.prop('disabled', false).text(originalBtnText);
                }
            },
            error: function() {
                $('#form-feedback').html('<div class="alert alert-danger">请求失败，请稍后重试。</div>');
                btn.prop('disabled', false).text(originalBtnText);
            }
        });
    });

    $('#close-btn').click(function() {
        if (!confirm('确定要关闭此工单吗？')) return;
        const btn = $(this);
        btn.prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: '/api/ticket.php',
            data: { action: 'close_ticket', ticket_id: <?php echo $ticket_id; ?> },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    location.reload();
                } else {
                    alert('操作失败: ' + response.data.message);
                    btn.prop('disabled', false);
                }
            },
            error: function() {
                alert('请求失败');
                btn.prop('disabled', false);
            }
        });
    });
});
</script>

<?php get_footer(true); ?>