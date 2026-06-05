<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    setFlash('danger', 'ID người dùng không hợp lệ.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT user_id, username, full_name, email, role, status
     FROM users
     WHERE user_id = :id
     LIMIT 1'
);
$stmt->execute([':id' => $id]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('danger', 'Không tìm thấy người dùng.');
    header('Location: index.php');
    exit;
}

$is_self = (int)$user['user_id'] === (int)$_SESSION['user_id'];
$errors  = [];

$form = [
    'full_name' => $user['full_name'],
    'username'  => $user['username'],
    'email'     => $user['email'] ?? '',
    'role'      => $user['role'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['full_name'] = trim((string)filter_input(INPUT_POST, 'full_name'));
    $form['username']  = trim((string)filter_input(INPUT_POST, 'username'));
    $form['email']     = trim((string)filter_input(INPUT_POST, 'email'));
    $posted_role       = (string)filter_input(INPUT_POST, 'role');
    $password          = (string)($_POST['password']  ?? '');
    $password2         = (string)($_POST['password2'] ?? '');

    
    if ($is_self) {
        $form['role'] = $user['role'];
    } else {
        if (!in_array($posted_role, ['admin', 'staff'], true)) {
            $errors[] = 'Vai trò không hợp lệ.';
        } else {
            $form['role'] = $posted_role;
        }
    }

    if ($form['full_name'] === '') $errors[] = 'Họ tên không được để trống.';
    if ($form['username']  === '') $errors[] = 'Username không được để trống.';

    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không đúng định dạng.';
    }

    
    $changing_pwd = ($password !== '' || $password2 !== '');
    if ($changing_pwd) {
        if (strlen($password) < 8) {
            $errors[] = 'Mật khẩu phải có tối thiểu 8 ký tự.';
        }
        if ($password !== $password2) {
            $errors[] = 'Mật khẩu xác nhận không khớp.';
        }
    }

    if ($form['username'] !== '') {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM users WHERE username = :u AND user_id <> :id LIMIT 1'
        );
        $stmt->execute([':u' => $form['username'], ':id' => $id]);
        if ($stmt->fetchColumn()) {
            $errors[] = 'Username đã tồn tại.';
        }
    }
    if ($form['email'] !== '') {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM users WHERE email = :e AND user_id <> :id LIMIT 1'
        );
        $stmt->execute([':e' => $form['email'], ':id' => $id]);
        if ($stmt->fetchColumn()) {
            $errors[] = 'Email đã tồn tại.';
        }
    }

    if (empty($errors)) {
        if ($changing_pwd) {
            $stmt = $pdo->prepare(
                'UPDATE users
                 SET username = :u, password_hash = :pwd, full_name = :fn,
                     email = :em, role = :r
                 WHERE user_id = :id'
            );
            $stmt->execute([
                ':u'   => $form['username'],
                ':pwd' => password_hash($password, PASSWORD_DEFAULT),
                ':fn'  => $form['full_name'],
                ':em'  => $form['email'] === '' ? null : $form['email'],
                ':r'   => $form['role'],
                ':id'  => $id,
            ]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE users
                 SET username = :u, full_name = :fn, email = :em, role = :r
                 WHERE user_id = :id'
            );
            $stmt->execute([
                ':u'  => $form['username'],
                ':fn' => $form['full_name'],
                ':em' => $form['email'] === '' ? null : $form['email'],
                ':r'  => $form['role'],
                ':id' => $id,
            ]);
        }

        
        if ($is_self) {
            $_SESSION['username']  = $form['username'];
            $_SESSION['full_name'] = $form['full_name'];
        }

        setFlash('success', 'Cập nhật tài khoản thành công.');
        header('Location: index.php');
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">
        Sửa tài khoản: <span class="text-muted"><?= htmlspecialchars($user['username']) ?></span>
        <?php if ($is_self): ?>
            <span class="badge bg-info text-dark ms-1">Chính bạn</span>
        <?php endif; ?>
    </h1>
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
        <form method="POST" action="edit.php?id=<?= (int)$id ?>" autocomplete="off" novalidate>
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
                    <label class="form-label">Mật khẩu mới</label>
                    <input type="password" name="password" class="form-control" minlength="8"
                           placeholder="Để trống nếu không đổi">
                    <div class="form-text">Tối thiểu 8 ký tự. Để trống để giữ mật khẩu cũ.</div>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Xác nhận mật khẩu mới</label>
                    <input type="password" name="password2" class="form-control" minlength="8">
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">Vai trò <span class="text-danger">*</span></label>
                <?php if ($is_self): ?>
                    <input type="text" class="form-control"
                           value="<?= htmlspecialchars($user['role']) ?>" disabled>
                    <div class="form-text text-warning">
                        Không thể đổi vai trò của chính mình.
                    </div>
                <?php else: ?>
                    <select name="role" class="form-select" required>
                        <option value="staff" <?= $form['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                        <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
            <a href="index.php" class="btn btn-link">Hủy</a>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
