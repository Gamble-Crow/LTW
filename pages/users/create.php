<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$errors = [];
$form = [
    'full_name' => '',
    'username'  => '',
    'email'     => '',
    'role'      => 'staff',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['full_name'] = trim((string)filter_input(INPUT_POST, 'full_name'));
    $form['username']  = trim((string)filter_input(INPUT_POST, 'username'));
    $form['email']     = trim((string)filter_input(INPUT_POST, 'email'));
    $form['role']      = (string)filter_input(INPUT_POST, 'role');
    $password          = (string)($_POST['password']  ?? '');
    $password2         = (string)($_POST['password2'] ?? '');

    if ($form['full_name'] === '') $errors[] = 'Họ tên không được để trống.';
    if ($form['username']  === '') $errors[] = 'Username không được để trống.';
    if (!in_array($form['role'], ['admin', 'staff'], true)) {
        $errors[] = 'Vai trò không hợp lệ.';
    }

    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không đúng định dạng.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Mật khẩu phải có tối thiểu 8 ký tự.';
    }
    if ($password !== $password2) {
        $errors[] = 'Mật khẩu xác nhận không khớp.';
    }

    if ($form['username'] !== '') {
        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE username = :u LIMIT 1');
        $stmt->execute([':u' => $form['username']]);
        if ($stmt->fetchColumn()) {
            $errors[] = 'Username đã tồn tại.';
        }
    }
    if ($form['email'] !== '') {
        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = :e LIMIT 1');
        $stmt->execute([':e' => $form['email']]);
        if ($stmt->fetchColumn()) {
            $errors[] = 'Email đã tồn tại.';
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "INSERT INTO users (username, password_hash, full_name, email, role, status)
             VALUES (:username, :pwd, :full_name, :email, :role, 'active')"
        );
        $stmt->execute([
            ':username'  => $form['username'],
            ':pwd'       => password_hash($password, PASSWORD_DEFAULT),
            ':full_name' => $form['full_name'],
            ':email'     => $form['email'] === '' ? null : $form['email'],
            ':role'      => $form['role'],
        ]);

        setFlash('success', 'Tạo tài khoản thành công.');
        header('Location: index.php');
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Thêm tài khoản</h1>
    <a href="index.php" class="btn btn-outline-secondary">&larr; Quay lại</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" action="create.php" autocomplete="off" novalidate>
            <div class="mb-3">
                <label class="form-label">Họ tên <span class="text-danger">*</span></label>
                <input type="text" name="full_name" class="form-control" required
                       value="<?= htmlspecialchars($form['full_name']) ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Username <span class="text-danger">*</span></label>
                <input type="text" name="username" class="form-control" required
                       value="<?= htmlspecialchars($form['username']) ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control"
                       value="<?= htmlspecialchars($form['email']) ?>">
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Mật khẩu <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control" required minlength="8">
                    <div class="form-text">Tối thiểu 8 ký tự.</div>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Xác nhận mật khẩu <span class="text-danger">*</span></label>
                    <input type="password" name="password2" class="form-control" required minlength="8">
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">Vai trò <span class="text-danger">*</span></label>
                <select name="role" class="form-select" required>
                    <option value="staff" <?= $form['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                    <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Tạo tài khoản</button>
            <a href="index.php" class="btn btn-link">Hủy</a>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
