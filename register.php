<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/templates.php';

if (is_logged_in()) {
    header('Location: /dashboard.php');
    exit();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    $captcha_input = strtolower(trim($_POST['captcha']));

    if (empty($captcha_input) || !isset($_SESSION['captcha']) || $captcha_input !== $_SESSION['captcha']) {
        $errors[] = '验证码不正确。';
    }
    // 验证后立即销毁，防止重复使用
    unset($_SESSION['captcha']);


    if (empty($username) || empty($password)) {
        $errors[] = '用户名和密码不能为空。';
    } elseif (strlen($username) < 4) {
        $errors[] = '用户名长度不能少于4位。';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = '用户名只能包含字母、数字和下划线。';
    }

    if ($password !== $password_confirm) {
        $errors[] = '两次输入的密码不一致。';
    } elseif (strlen($password) < 8) {
        $errors[] = '密码长度不能少于8位。';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $errors[] = '该用户名已被注册。';
        }
    }

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, created_at) VALUES (?, ?, NOW())");
        if ($stmt->execute([$username, $hashed_password])) {
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['username'] = $username;
            $_SESSION['is_admin'] = false;
            header('Location: /dashboard.php');
            exit();
        } else {
            $errors[] = '注册失败，请稍后重试。';
        }
    }
}

get_header('用户注册');
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h2 class="text-center mb-4">创建您的账户</h2>
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <?php foreach ($errors as $error): ?><p class="mb-0"><?php echo htmlspecialchars($error); ?></p><?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label for="username" class="form-label">用户名</label>
                            <input type="text" class="form-control" id="username" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">密码</label>
                            <input type="password" class="form-control" id="password" name="password" required minlength="8">
                        </div>
                        <div class="mb-3">
                            <label for="password_confirm" class="form-label">确认密码</label>
                            <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
                        </div>

                        <div class="mb-3">
                            <label for="captcha" class="form-label">验证码</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="captcha" name="captcha" required autocomplete="off">
                                <img src="/captcha.php" alt="验证码" onclick="this.src='/captcha.php?'+Math.random();" style="cursor: pointer;" title="点击刷新">
                            </div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">注册</button>
                        </div>
                    </form>
                    <div class="text-center mt-3">
                        <p>已有账户？ <a href="/login.php">立即登录</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
get_footer();
?>
