<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/templates.php';

require_login();
get_header('创建新工单', true);
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>创建新工单</h1>
    <a href="/tickets.php" class="btn btn-secondary"><i class="bi bi-arrow-left me-2"></i>返回列表</a>
</div>
<hr>

<div class="card shadow-sm">
    <div class="card-body">
        <div id="form-feedback"></div>
        <form id="create-ticket-form">
            <input type="hidden" name="action" value="create">
            <div class="mb-3">
                <label for="subject" class="form-label">主题</label>
                <input type="text" class="form-control" id="subject" name="subject" required>
            </div>
            <div class="mb-3">
                <label for="message" class="form-label">内容</label>
                <textarea class="form-control" id="message" name="message" rows="8" required></textarea>
            </div>
            <button type="submit" id="submit-btn" class="btn btn-primary">提交工单</button>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#create-ticket-form').submit(function(e) {
        e.preventDefault();
        const btn = $('#submit-btn');
        const originalBtnText = btn.text();
        btn.prop('disabled', true).text('提交中...');

        $('#form-feedback').html('');

        $.ajax({
            type: 'POST',
            url: '/api/ticket.php',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    $('#form-feedback').html('<div class="alert alert-success">创建成功！正在跳转...</div>');
                    setTimeout(function() {
                        window.location.href = '/view_ticket.php?id=' + response.data.ticket_id;
                    }, 1500);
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
});
</script>

<?php get_footer(true); ?>