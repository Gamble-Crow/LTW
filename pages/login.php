<?php
require_once __DIR__ . '/../includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)filter_input(INPUT_POST, 'username'));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        setFlash('danger', 'Thông tin đăng nhập không đúng.');
        header('Location: login.php');
        exit;
    }

    $stmt = $pdo->prepare(
        'SELECT user_id, username, password_hash, full_name, role, status
         FROM users
         WHERE username = :username
         LIMIT 1'
    );
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        setFlash('danger', 'Thông tin đăng nhập không đúng.');
        header('Location: login.php');
        exit;
    }

    if ($user['status'] === 'inactive') {
        setFlash('danger', 'Tài khoản đã bị khóa.');
        header('Location: login.php');
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['user_id']   = (int)$user['user_id'];
    $_SESSION['username']  = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['_ip']       = $_SERVER['REMOTE_ADDR'];
    $_SESSION['_ua']       = $_SERVER['HTTP_USER_AGENT'] ?? '';

    header('Location: dashboard.php');
    exit;
}

$flash = null;
if (!empty($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - CRM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f0f4ff; font-family: 'Segoe UI', system-ui, sans-serif; }
        .login-card { border: none; border-radius: 16px; box-shadow: 0 4px 24px rgba(67,97,238,0.10); }
        .logo-icon { width: 48px; height: 48px; background: #4361ee; border-radius: 12px;
                     display: flex; align-items: center; justify-content: center; margin: 0 auto 8px; }
        .form-control:focus { border-color: #4361ee; box-shadow: 0 0 0 0.2rem rgba(67,97,238,0.18); }
        .btn-primary { background: #4361ee; border-color: #4361ee; }
        .btn-primary:hover { background: #3451d1; border-color: #3451d1; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh;">

<div style="width: 100%; max-width: 420px; padding: 1rem;">
    <div class="card login-card">
        <div class="card-body p-4 p-sm-5">
            <div class="text-center mb-4">
                <div class="logo-icon">
                    <i class="bi bi-diagram-3-fill text-white fs-4"></i>
                </div>
                <h5 class="fw-bold mb-0">Quản Lý <span style="color:#4361ee;">Khách Hàng</span></h5>
                <p class="text-muted small mt-1">Đăng nhập vào hệ thống</p>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>" role="alert">
                    <?= htmlspecialchars($flash['msg']) ?>
                </div>
            <?php endif; ?>

            <form method="post" action="login.php" autocomplete="off" novalidate>
                <div class="mb-3">
                    <label for="username" class="form-label">Tên đăng nhập</label>
                    <input type="text" class="form-control" id="username" name="username" required autofocus>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Mật khẩu</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="password" name="password" required>
                        <button type="button" class="btn btn-outline-secondary" id="togglePwd" tabindex="-1" aria-label="Hiện/Ẩn mật khẩu">Hiện</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Đăng nhập
                </button>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var btn = document.getElementById('togglePwd');
    var pwd = document.getElementById('password');
    if (!btn || !pwd) return;
    btn.addEventListener('click', function () {
        if (pwd.type === 'password') {
            pwd.type = 'text';
            btn.textContent = 'Ẩn';
        } else {
            pwd.type = 'password';
            btn.textContent = 'Hiện';
        }
    });
})();
</script>
</body>
</html>
