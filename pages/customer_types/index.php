<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();




if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    
    if ($action === 'create') {
        $type_name   = trim((string)filter_input(INPUT_POST, 'type_name'));
        $description = trim((string)filter_input(INPUT_POST, 'description'));

        if ($type_name === '') {
            setFlash('danger', 'Tên loại không được để trống.');
            header('Location: index.php');
            exit;
        }

        $stmt = $pdo->prepare('SELECT 1 FROM customer_types WHERE type_name = :n LIMIT 1');
        $stmt->execute([':n' => $type_name]);
        if ($stmt->fetchColumn()) {
            setFlash('danger', 'Tên loại đã tồn tại.');
            header('Location: index.php');
            exit;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO customer_types (type_name, description) VALUES (:n, :d)'
        );
        $stmt->execute([
            ':n' => $type_name,
            ':d' => $description === '' ? null : $description,
        ]);

        setFlash('success', 'Thêm loại khách hàng thành công.');
        header('Location: index.php');
        exit;
    }

    
    if ($action === 'edit') {
        $type_id     = filter_input(INPUT_POST, 'type_id', FILTER_VALIDATE_INT);
        $type_name   = trim((string)filter_input(INPUT_POST, 'type_name'));
        $description = trim((string)filter_input(INPUT_POST, 'description'));

        if (!$type_id) {
            setFlash('danger', 'ID loại không hợp lệ.');
            header('Location: index.php');
            exit;
        }
        if ($type_name === '') {
            setFlash('danger', 'Tên loại không được để trống.');
            header('Location: index.php');
            exit;
        }

        $stmt = $pdo->prepare(
            'SELECT 1 FROM customer_types
             WHERE type_name = :n AND type_id <> :id
             LIMIT 1'
        );
        $stmt->execute([':n' => $type_name, ':id' => $type_id]);
        if ($stmt->fetchColumn()) {
            setFlash('danger', 'Tên loại đã tồn tại.');
            header('Location: index.php');
            exit;
        }

        $stmt = $pdo->prepare(
            'UPDATE customer_types
             SET type_name = :n, description = :d
             WHERE type_id = :id'
        );
        $stmt->execute([
            ':n'  => $type_name,
            ':d'  => $description === '' ? null : $description,
            ':id' => $type_id,
        ]);

        setFlash('success', 'Cập nhật loại khách hàng thành công.');
        header('Location: index.php');
        exit;
    }

    
    if ($action === 'delete') {
        $type_id = filter_input(INPUT_POST, 'type_id', FILTER_VALIDATE_INT);
        if (!$type_id) {
            setFlash('danger', 'ID loại không hợp lệ.');
            header('Location: index.php');
            exit;
        }

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM customers
             WHERE type_id = :id AND deleted_at IS NULL'
        );
        $stmt->execute([':id' => $type_id]);
        $count = (int)$stmt->fetchColumn();

        if ($count > 0) {
            setFlash('warning', 'Không thể xóa vì đang có khách hàng thuộc loại này.');
            header('Location: index.php');
            exit;
        }

        $stmt = $pdo->prepare('DELETE FROM customer_types WHERE type_id = :id');
        $stmt->execute([':id' => $type_id]);

        setFlash('success', 'Xóa loại khách hàng thành công.');
        header('Location: index.php');
        exit;
    }
}




$types = $pdo->query(
    'SELECT ct.type_id, ct.type_name, ct.description,
            COUNT(c.customer_id) AS customer_count
     FROM customer_types ct
     LEFT JOIN customers c
            ON c.type_id    = ct.type_id
           AND c.deleted_at IS NULL
     GROUP BY ct.type_id, ct.type_name, ct.description
     ORDER BY ct.type_id ASC'
)->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<h1 class="h4 mb-4 fw-bold">Loại khách hàng</h1>

<div class="row g-4">
    
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header py-2 px-3 fw-bold text-white"
             style="background:#1a2035;border-bottom:none;font-size:.92rem;">Thêm loại khách hàng</div>
            <div class="card-body">
                <form method="POST" action="index.php">
                    <input type="hidden" name="action" value="create">
                    <div class="mb-3">
                        <label class="form-label">Tên loại <span class="text-danger">*</span></label>
                        <input type="text" name="type_name" class="form-control" required maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mô tả</label>
                        <textarea name="description" class="form-control" rows="3" maxlength="255"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Thêm</button>
                </form>
            </div>
        </div>
    </div>

    
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header py-2 px-3 fw-bold text-white"
             style="background:#1a2035;border-bottom:none;font-size:.92rem;">Danh sách loại</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">STT</th>
                            <th>Tên loại</th>
                            <th>Mô tả</th>
                            <th style="width: 100px;">Số KH</th>
                            <th style="width: 160px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($types)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Chưa có loại nào.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($types as $i => $t):
                                $count = (int)$t['customer_count'];
                            ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= htmlspecialchars($t['type_name']) ?></td>
                                    <td class="text-muted">
                                        <?= htmlspecialchars($t['description'] ?? '') ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $count > 0 ? 'info' : 'secondary' ?>">
                                            <?= $count ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-secondary"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editModal-<?= (int)$t['type_id'] ?>">
                                                Sửa
                                            </button>
                                            <form method="POST" action="index.php" class="d-inline m-0">
                                                <input type="hidden" name="action"  value="delete">
                                                <input type="hidden" name="type_id" value="<?= (int)$t['type_id'] ?>">
                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-danger"
                                                        <?= $count > 0 ? 'disabled title="Còn khách hàng - không thể xóa"' : '' ?>>
                                                    Xóa
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>


<?php foreach ($types as $t): ?>
<div class="modal fade" id="editModal-<?= (int)$t['type_id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="index.php">
                <input type="hidden" name="action"  value="edit">
                <input type="hidden" name="type_id" value="<?= (int)$t['type_id'] ?>">

                <div class="modal-header">
                    <h5 class="modal-title">Sửa loại khách hàng</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Tên loại <span class="text-danger">*</span></label>
                        <input type="text" name="type_name" class="form-control" required maxlength="100"
                               value="<?= htmlspecialchars($t['type_name']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mô tả</label>
                        <textarea name="description" class="form-control" rows="3" maxlength="255"><?= htmlspecialchars($t['description'] ?? '') ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">Lưu</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
