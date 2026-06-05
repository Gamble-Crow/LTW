<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();


if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'toggle_status'
) {
    $target_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

    if (!$target_id) {
        setFlash('danger', 'ID người dùng không hợp lệ.');
        header('Location: index.php');
        exit;
    }

    if ($target_id === (int)$_SESSION['user_id']) {
        setFlash('warning', 'Không thể khóa/mở khóa tài khoản đang đăng nhập.');
        header('Location: index.php');
        exit;
    }

    $stmt = $pdo->prepare(
        "UPDATE users
         SET status = IF(status = 'active', 'inactive', 'active')
         WHERE user_id = :id"
    );
    $stmt->execute([':id' => $target_id]);

    if ($stmt->rowCount() === 0) {
        setFlash('danger', 'Không tìm thấy người dùng.');
    } else {
        setFlash('success', 'Cập nhật trạng thái thành công.');
    }
    header('Location: index.php');
    exit;
}


$users = $pdo->query(
    'SELECT user_id, username, full_name, email, role, status, created_at
     FROM users
     ORDER BY user_id ASC'
)->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0 fw-bold">Quản lý tài khoản</h1>
    <a href="create.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Thêm tài khoản
    </a>
</div>

<div class="card shadow-sm">
    <div class="card-header py-2 px-3 fw-bold text-white"
         style="background:#1a2035;border-bottom:none;font-size:.92rem;">
        Danh sách tài khoản
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 60px;">STT</th>
                    <th>Họ tên</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Vai trò</th>
                    <th>Trạng thái</th>
                    <th>Ngày tạo</th>
                    <th style="width: 200px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Chưa có tài khoản nào.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $i => $u):
                        $role_badge   = $u['role']   === 'admin'  ? 'danger'    : 'primary';
                        $role_label   = $u['role']   === 'admin'  ? 'Admin'     : 'Staff';
                        $status_badge = $u['status'] === 'active' ? 'success'   : 'secondary';
                        $status_label = $u['status'] === 'active' ? 'Hoạt động' : 'Đã khóa';
                        $is_me        = (int)$u['user_id'] === (int)$_SESSION['user_id'];
                    ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <?= htmlspecialchars($u['full_name']) ?>
                                <?php if ($is_me): ?>
                                    <span class="badge bg-info text-dark ms-1">Bạn</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($u['username']) ?></td>
                            <td><?= htmlspecialchars($u['email'] ?? '') ?></td>
                            <td><span class="badge bg-<?= $role_badge ?>"><?= $role_label ?></span></td>
                            <td><span class="badge bg-<?= $status_badge ?>"><?= $status_label ?></span></td>
                            <td><?= htmlspecialchars($u['created_at'] ?? '') ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="edit.php?id=<?= (int)$u['user_id'] ?>"
                                       class="btn btn-sm btn-outline-secondary">Sửa</a>

                                    <?php if (!$is_me): ?>
                                        <form method="POST" action="index.php" class="d-inline m-0">
                                            <input type="hidden" name="action"  value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-<?= $u['status'] === 'active' ? 'warning' : 'success' ?>">
                                                <?= $u['status'] === 'active' ? 'Khóa' : 'Mở khóa' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
