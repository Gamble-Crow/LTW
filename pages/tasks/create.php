<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();


$pre_customer_id    = filter_input(INPUT_GET, 'customer_id',    FILTER_VALIDATE_INT) ?: 0;
$pre_interaction_id = filter_input(INPUT_GET, 'interaction_id', FILTER_VALIDATE_INT) ?: 0;


if (isAdmin()) {
    $cust_list = $pdo->query(
        "SELECT customer_id, full_name, phone
         FROM customers WHERE deleted_at IS NULL ORDER BY full_name ASC"
    )->fetchAll();
} else {
    $s = $pdo->prepare(
        "SELECT customer_id, full_name, phone
         FROM customers
         WHERE deleted_at IS NULL AND assigned_user_id = :me ORDER BY full_name ASC"
    );
    $s->execute([':me' => (int)$_SESSION['user_id']]);
    $cust_list = $s->fetchAll();
}


$staff_list = [];
if (isAdmin()) {
    $staff_list = $pdo->query(
        "SELECT user_id, full_name, role FROM users
         WHERE status = 'active' ORDER BY full_name ASC"
    )->fetchAll();
}

$errors = [];
$form = [
    'customer_id'      => $pre_customer_id ?: '',
    'interaction_id'   => $pre_interaction_id ?: '',
    'task_title'       => '',
    'task_description' => '',
    'due_date'         => '',
    'user_id'          => isAdmin() ? '' : (string)$_SESSION['user_id'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['customer_id']      = filter_input(INPUT_POST, 'customer_id',      FILTER_VALIDATE_INT) ?: 0;
    $form['interaction_id']   = filter_input(INPUT_POST, 'interaction_id',   FILTER_VALIDATE_INT) ?: 0;
    $form['task_title']       = trim((string)filter_input(INPUT_POST, 'task_title'));
    $form['task_description'] = trim((string)filter_input(INPUT_POST, 'task_description'));
    $form['due_date']         = trim((string)filter_input(INPUT_POST, 'due_date'));

    if (isAdmin()) {
        $form['user_id'] = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT) ?: 0;
    } else {
        $form['user_id'] = (int)$_SESSION['user_id'];
    }

    
    if (!$form['customer_id']) {
        $errors[] = 'Vui lòng chọn khách hàng.';
    } else {
        
        if (!isAdmin()) {
            $chk = $pdo->prepare(
                'SELECT 1 FROM customers
                 WHERE customer_id = :cid AND assigned_user_id = :me AND deleted_at IS NULL'
            );
            $chk->execute([':cid' => (int)$form['customer_id'], ':me' => (int)$_SESSION['user_id']]);
            if (!$chk->fetchColumn()) {
                $errors[] = 'Bạn không có quyền tạo công việc cho khách hàng này.';
            }
        }
    }

    if ($form['task_title'] === '') {
        $errors[] = 'Tiêu đề công việc không được để trống.';
    }

    if ($form['due_date'] === '') {
        $errors[] = 'Hạn hoàn thành không được để trống.';
    }

    if (!isAdmin() && !$form['user_id']) {
        $errors[] = 'Không xác định được nhân viên phụ trách.';
    }
    if (isAdmin() && !$form['user_id']) {
        $errors[] = 'Vui lòng chọn nhân viên phụ trách.';
    }

    if (empty($errors)) {
        $due_mysql = str_replace('T', ' ', $form['due_date']);
        if (strlen($due_mysql) === 16) $due_mysql .= ':00';

        $stmt = $pdo->prepare(
            'INSERT INTO follow_up_tasks
                (customer_id, user_id, interaction_id, task_title, task_description, due_date)
             VALUES
                (:cid, :uid, :iid, :title, :desc, :due)'
        );
        $stmt->execute([
            ':cid'   => (int)$form['customer_id'],
            ':uid'   => (int)$form['user_id'],
            ':iid'   => $form['interaction_id'] ? (int)$form['interaction_id'] : null,
            ':title' => $form['task_title'],
            ':desc'  => $form['task_description'] === '' ? null : $form['task_description'],
            ':due'   => $due_mysql,
        ]);

        setFlash('success', 'Đã tạo công việc thành công.');
        header('Location: ../customers/detail.php?id=' . (int)$form['customer_id'] . '#tab-tasks');
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0 fw-bold">
        Tạo công việc chăm sóc
    </h1>
    <a href="index.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Quay lại
    </a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger rounded-3">
    <ul class="mb-0 ps-3">
        <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="card" style="max-width: 680px;">
    <div class="card-body p-4">
        <form method="POST"
              action="create.php<?= $pre_customer_id ? '?customer_id='.(int)$pre_customer_id : '' ?><?= $pre_interaction_id ? '&interaction_id='.(int)$pre_interaction_id : '' ?>"
              autocomplete="off" novalidate>

            
            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Khách hàng <span class="text-danger">*</span>
                </label>
                <?php if (!isAdmin() || count($cust_list) <= 1): ?>
                    <?php
                    
                    $sel_c = null;
                    foreach ($cust_list as $cl) {
                        if ((int)$cl['customer_id'] === (int)$form['customer_id']) { $sel_c = $cl; break; }
                    }
                    if (!$sel_c && !empty($cust_list)) $sel_c = $cust_list[0];
                    ?>
                    <select name="customer_id" class="form-select" required>
                        <option value="">-- Chọn khách hàng --</option>
                        <?php foreach ($cust_list as $cl): ?>
                            <option value="<?= (int)$cl['customer_id'] ?>"
                                <?= (int)$form['customer_id'] === (int)$cl['customer_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cl['full_name']) ?>
                                (<?= htmlspecialchars($cl['phone']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <select name="customer_id" class="form-select" required>
                        <option value="">-- Chọn khách hàng --</option>
                        <?php foreach ($cust_list as $cl): ?>
                            <option value="<?= (int)$cl['customer_id'] ?>"
                                <?= (int)$form['customer_id'] === (int)$cl['customer_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cl['full_name']) ?>
                                (<?= htmlspecialchars($cl['phone']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>

            
            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Tiêu đề công việc <span class="text-danger">*</span>
                </label>
                <input type="text" name="task_title" class="form-control" maxlength="150" required
                       value="<?= htmlspecialchars($form['task_title']) ?>"
                       placeholder="VD: Gọi lại xác nhận báo giá">
            </div>

            
            <div class="mb-3">
                <label class="form-label fw-semibold">Mô tả thêm</label>
                <textarea name="task_description" class="form-control" rows="3"
                          placeholder="Chi tiết nội dung cần thực hiện..."><?= htmlspecialchars($form['task_description']) ?></textarea>
            </div>

            <div class="row g-3 mb-3">
                
                <div class="col-md-6">
                    <label class="form-label fw-semibold">
                        Hạn hoàn thành <span class="text-danger">*</span>
                    </label>
                    <input type="datetime-local" name="due_date" class="form-control" required
                           value="<?= htmlspecialchars($form['due_date']) ?>">
                </div>

                
                <div class="col-md-6">
                    <label class="form-label fw-semibold">
                        Nhân viên phụ trách <span class="text-danger">*</span>
                    </label>
                    <?php if (isAdmin()): ?>
                        <select name="user_id" class="form-select" required>
                            <option value="">-- Chọn nhân viên --</option>
                            <?php foreach ($staff_list as $su): ?>
                                <option value="<?= (int)$su['user_id'] ?>"
                                    <?= (int)$form['user_id'] === (int)$su['user_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($su['full_name']) ?>
                                    (<?= htmlspecialchars($su['role']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="text" class="form-control"
                               value="<?= htmlspecialchars($_SESSION['full_name'] ?? '') ?>" disabled>
                        <input type="hidden" name="user_id" value="<?= (int)$_SESSION['user_id'] ?>">
                    <?php endif; ?>
                </div>
            </div>

            
            <?php if ($form['interaction_id']): ?>
                <input type="hidden" name="interaction_id" value="<?= (int)$form['interaction_id'] ?>">
            <?php endif; ?>

            <div class="d-flex gap-2 pt-2">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check-circle me-1"></i>Lưu công việc
                </button>
                <a href="<?= $pre_customer_id
                    ? '../customers/detail.php?id='.(int)$pre_customer_id
                    : 'index.php' ?>"
                   class="btn btn-link text-secondary">Hủy</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
