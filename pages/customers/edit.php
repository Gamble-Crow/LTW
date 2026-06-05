<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    setFlash('danger', 'ID khách hàng không hợp lệ.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT * FROM customers WHERE customer_id = :id AND deleted_at IS NULL LIMIT 1'
);
$stmt->execute([':id' => $id]);
$customer = $stmt->fetch();

if (!$customer) {
    setFlash('danger', 'Không tìm thấy khách hàng.');
    header('Location: index.php');
    exit;
}

$is_owner = (int)$customer['assigned_user_id'] === (int)$_SESSION['user_id'];
if (!isAdmin() && !$is_owner) {
    setFlash('danger', 'Bạn không có quyền sửa khách hàng này.');
    header('Location: index.php');
    exit;
}

$errors = [];

$form = [
    'full_name'        => $customer['full_name'],
    'phone'            => $customer['phone'],
    'email'            => $customer['email']         ?? '',
    'gender'           => $customer['gender']        ?? '',
    'date_of_birth'    => $customer['date_of_birth'] ?? '',
    'address'          => $customer['address']       ?? '',
    'type_id'          => (string)$customer['type_id'],
    'assigned_user_id' => (string)$customer['assigned_user_id'],
    'note'             => $customer['note']          ?? '',
];

$types = $pdo->query(
    'SELECT type_id, type_name FROM customer_types ORDER BY type_name ASC'
)->fetchAll();

$staff_users = [];
if (isAdmin()) {
    $staff_users = $pdo->query(
        "SELECT user_id, full_name, role FROM users WHERE status = 'active' ORDER BY full_name ASC"
    )->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['full_name']     = trim((string)filter_input(INPUT_POST, 'full_name'));
    $form['phone']         = trim((string)filter_input(INPUT_POST, 'phone'));
    $form['email']         = trim((string)filter_input(INPUT_POST, 'email'));
    $form['gender']        = (string)filter_input(INPUT_POST, 'gender');
    $form['date_of_birth'] = trim((string)filter_input(INPUT_POST, 'date_of_birth'));
    $form['address']       = trim((string)filter_input(INPUT_POST, 'address'));
    $form['type_id']       = (string)filter_input(INPUT_POST, 'type_id');
    $form['note']          = trim((string)filter_input(INPUT_POST, 'note'));

    if (isAdmin()) {
        $form['assigned_user_id'] = (string)filter_input(INPUT_POST, 'assigned_user_id');
    } else {
        
        $form['assigned_user_id'] = (string)$customer['assigned_user_id'];
    }

    if ($form['full_name'] === '') $errors[] = 'Họ tên không được để trống.';
    if ($form['phone']     === '') $errors[] = 'Số điện thoại không được để trống.';

    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không đúng định dạng.';
    }

    
    if ($form['gender'] !== '' && !in_array($form['gender'], ['male','female','other'], true)) {
        $errors[] = 'Giới tính không hợp lệ.';
    }

    $type_id_int = (int)$form['type_id'];
    if ($type_id_int <= 0) {
        $errors[] = 'Vui lòng chọn loại khách hàng.';
    } else {
        $chk = $pdo->prepare('SELECT 1 FROM customer_types WHERE type_id = :id LIMIT 1');
        $chk->execute([':id' => $type_id_int]);
        if (!$chk->fetchColumn()) $errors[] = 'Loại khách hàng không tồn tại.';
    }

    $assigned_int = (int)$form['assigned_user_id'];
    if ($assigned_int <= 0) {
        $errors[] = 'Vui lòng chọn nhân viên phụ trách.';
    } else {
        $chk = $pdo->prepare('SELECT 1 FROM users WHERE user_id = :id LIMIT 1');
        $chk->execute([':id' => $assigned_int]);
        if (!$chk->fetchColumn()) $errors[] = 'Nhân viên phụ trách không tồn tại.';
    }

    
    if ($form['phone'] !== '') {
        $chk = $pdo->prepare(
            'SELECT 1 FROM customers WHERE phone = :p AND customer_id <> :id LIMIT 1'
        );
        $chk->execute([':p' => $form['phone'], ':id' => $id]);
        if ($chk->fetchColumn()) $errors[] = 'Số điện thoại đã tồn tại.';
    }
    if ($form['email'] !== '') {
        $chk = $pdo->prepare(
            'SELECT 1 FROM customers WHERE email = :e AND customer_id <> :id LIMIT 1'
        );
        $chk->execute([':e' => $form['email'], ':id' => $id]);
        if ($chk->fetchColumn()) $errors[] = 'Email đã tồn tại.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'UPDATE customers
             SET full_name        = :full_name,
                 phone            = :phone,
                 email            = :email,
                 gender           = :gender,
                 date_of_birth    = :dob,
                 address          = :address,
                 type_id          = :type_id,
                 assigned_user_id = :user_id,
                 note             = :note
             WHERE customer_id = :id'
        );
        $stmt->execute([
            ':full_name' => $form['full_name'],
            ':phone'     => $form['phone'],
            ':email'     => $form['email']         === '' ? null : $form['email'],
            ':gender'    => $form['gender']        === '' ? null : $form['gender'],
            ':dob'       => $form['date_of_birth'] === '' ? null : $form['date_of_birth'],
            ':address'   => $form['address']       === '' ? null : $form['address'],
            ':type_id'   => $type_id_int,
            ':user_id'   => $assigned_int,
            ':note'      => $form['note']          === '' ? null : $form['note'],
            ':id'        => $id,
        ]);

        setFlash('success', 'Cập nhật khách hàng thành công.');
        header('Location: detail.php?id=' . (int)$id);
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">
        Sửa khách hàng:
        <span class="text-muted"><?= htmlspecialchars($customer['full_name']) ?></span>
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

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Họ tên <span class="text-danger">*</span></label>
                    <input type="text" name="full_name" class="form-control" required maxlength="100"
                           value="<?= htmlspecialchars($form['full_name']) ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">SĐT <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control" required maxlength="20"
                           value="<?= htmlspecialchars($form['phone']) ?>">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" maxlength="100"
                           value="<?= htmlspecialchars($form['email']) ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Giới tính</label>
                    <select name="gender" class="form-select">
                        <option value="">-- Chọn --</option>
                        <option value="male"   <?= $form['gender'] === 'male'   ? 'selected' : '' ?>>Nam</option>
                        <option value="female" <?= $form['gender'] === 'female' ? 'selected' : '' ?>>Nữ</option>
                        <option value="other"  <?= $form['gender'] === 'other'  ? 'selected' : '' ?>>Khác</option>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Ngày sinh</label>
                    <input type="date" name="date_of_birth" class="form-control"
                           value="<?= htmlspecialchars($form['date_of_birth']) ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Địa chỉ</label>
                <input type="text" name="address" class="form-control" maxlength="255"
                       value="<?= htmlspecialchars($form['address']) ?>">
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Loại khách hàng <span class="text-danger">*</span></label>
                    <select name="type_id" class="form-select" required>
                        <option value="">-- Chọn loại --</option>
                        <?php foreach ($types as $t): ?>
                            <option value="<?= (int)$t['type_id'] ?>" <?= (string)$t['type_id'] === $form['type_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t['type_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Nhân viên phụ trách <span class="text-danger">*</span></label>
                    <?php if (isAdmin()): ?>
                        <select name="assigned_user_id" class="form-select" required>
                            <option value="">-- Chọn nhân viên --</option>
                            <?php foreach ($staff_users as $u): ?>
                                <option value="<?= (int)$u['user_id'] ?>" <?= (string)$u['user_id'] === $form['assigned_user_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($u['full_name']) ?>
                                    (<?= htmlspecialchars($u['role']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        
                        <input type="text" class="form-control"
                               value="<?= htmlspecialchars($_SESSION['full_name'] ?? '') ?>" disabled>
                        <div class="form-text">Bạn không được phép đổi người phụ trách.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">Ghi chú</label>
                <textarea name="note" class="form-control" rows="3"><?= htmlspecialchars($form['note']) ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
            <a href="index.php" class="btn btn-link">Hủy</a>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
