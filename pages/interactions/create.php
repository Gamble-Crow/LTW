<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();


if (isAdmin()) {
    $cust_list = $pdo->query(
        "SELECT customer_id, full_name, phone, assigned_user_id
         FROM customers WHERE deleted_at IS NULL ORDER BY full_name ASC"
    )->fetchAll();
} else {
    $s = $pdo->prepare(
        "SELECT customer_id, full_name, phone, assigned_user_id
         FROM customers
         WHERE deleted_at IS NULL AND assigned_user_id = :me ORDER BY full_name ASC"
    );
    $s->execute([':me' => (int)$_SESSION['user_id']]);
    $cust_list = $s->fetchAll();
}


$pre_customer_id = filter_input(INPUT_GET, 'customer_id', FILTER_VALIDATE_INT) ?: 0;


$saved_flag           = filter_input(INPUT_GET, 'saved',          FILTER_VALIDATE_INT);
$saved_interaction_id = filter_input(INPUT_GET, 'interaction_id', FILTER_VALIDATE_INT);
$saved_customer_id    = filter_input(INPUT_GET, 'saved_cid',      FILTER_VALIDATE_INT) ?: 0;
$is_saved_view        = ($saved_flag === 1 && $saved_interaction_id && $saved_customer_id);

$errors = [];
$form = [
    'customer_id'        => $pre_customer_id ?: '',
    'interaction_type'   => 'call',
    'interaction_time'   => date('Y-m-d\TH:i'),
    'content'            => '',
    'result'             => '',
    'next_followup_date' => '',
];

if (!$is_saved_view && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_cid = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT) ?: 0;
    $form['customer_id']        = $post_cid;
    $form['interaction_type']   = (string)filter_input(INPUT_POST, 'interaction_type');
    $form['interaction_time']   = trim((string)filter_input(INPUT_POST, 'interaction_time'));
    $form['content']            = trim((string)filter_input(INPUT_POST, 'content'));
    $form['result']             = trim((string)filter_input(INPUT_POST, 'result'));
    $form['next_followup_date'] = trim((string)filter_input(INPUT_POST, 'next_followup_date'));

    
    if (!$post_cid) {
        $errors[] = 'Vui lòng chọn khách hàng.';
    } else {
        $chk = $pdo->prepare(
            'SELECT customer_id, full_name, assigned_user_id
             FROM customers WHERE customer_id = :id AND deleted_at IS NULL LIMIT 1'
        );
        $chk->execute([':id' => $post_cid]);
        $customer = $chk->fetch();

        if (!$customer) {
            $errors[] = 'Khách hàng không tồn tại.';
        } elseif (!isAdmin() && (int)$customer['assigned_user_id'] !== (int)$_SESSION['user_id']) {
            $errors[] = 'Bạn không có quyền thêm tương tác cho khách hàng này.';
        }
    }

    $valid_types = ['call', 'email', 'meeting', 'chat', 'other', 'transaction'];
    if (!in_array($form['interaction_type'], $valid_types, true)) {
        $errors[] = 'Loại tương tác không hợp lệ.';
    }
    if ($form['interaction_time'] === '') {
        $errors[] = 'Thời gian tương tác không được để trống.';
    }
    if ($form['content'] === '') {
        $errors[] = 'Nội dung không được để trống.';
    }

    $to_mysql_dt = function (string $v): string {
        if ($v === '') return '';
        $v = str_replace('T', ' ', $v);
        if (strlen($v) === 16) $v .= ':00';
        return $v;
    };

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO interactions
                (customer_id, user_id, interaction_type, interaction_time,
                 content, result, next_followup_date)
             VALUES
                (:customer_id, :user_id, :type, :time,
                 :content, :result, :followup)'
        );
        $followup_db = $to_mysql_dt($form['next_followup_date']);
        $stmt->execute([
            ':customer_id' => (int)$post_cid,
            ':user_id'     => (int)$_SESSION['user_id'],
            ':type'        => $form['interaction_type'],
            ':time'        => $to_mysql_dt($form['interaction_time']),
            ':content'     => $form['content'],
            ':result'      => $form['result']   === '' ? null : $form['result'],
            ':followup'    => $followup_db      === '' ? null : $followup_db,
        ]);
        $new_id = (int)$pdo->lastInsertId();

        header('Location: create.php?saved=1'
            . '&interaction_id=' . $new_id
            . '&saved_cid='      . (int)$post_cid
            . ($pre_customer_id  ? '&customer_id=' . (int)$pre_customer_id : ''));
        exit;
    }
}

$type_labels = [
    'call'        => 'Cuộc gọi',
    'email'       => 'Email',
    'meeting'     => 'Gặp mặt',
    'chat'        => 'Chat / Tin nhắn',
    'transaction' => 'Giao dịch',
    'other'       => 'Khác',
];

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0 fw-bold">Thêm tương tác</h1>
    <a href="<?= $pre_customer_id
        ? '../customers/detail.php?id=' . (int)$pre_customer_id
        : 'index.php' ?>"
       class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Quay lại
    </a>
</div>

<?php if ($is_saved_view): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <span class="badge bg-success fs-6 px-3 py-2 mb-3 d-inline-block">Đã lưu</span>
            <h5 class="mb-2">Tương tác đã được ghi lại.</h5>
            <p class="text-muted mb-4">Bạn có muốn tạo công việc theo dõi không?</p>
            <div class="d-flex justify-content-center gap-2">
                <a href="../tasks/create.php?customer_id=<?= (int)$saved_customer_id ?>&interaction_id=<?= (int)$saved_interaction_id ?>"
                   class="btn btn-primary">Có, tạo công việc</a>
                <a href="../customers/detail.php?id=<?= (int)$saved_customer_id ?>"
                   class="btn btn-outline-secondary">Về chi tiết khách hàng</a>
                <a href="index.php" class="btn btn-link text-secondary">Về danh sách</a>
            </div>
        </div>
    </div>
<?php else: ?>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger rounded-3">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card" style="max-width:700px;">
        <div class="card-body p-4">
            <form method="POST" action="create.php<?= $pre_customer_id ? '?customer_id='.(int)$pre_customer_id : '' ?>"
                  autocomplete="off" novalidate>

                
                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Khách hàng <span class="text-danger">*</span>
                    </label>
                    <?php if ($pre_customer_id): ?>
                        <?php
                        $sel = null;
                        foreach ($cust_list as $cl) {
                            if ((int)$cl['customer_id'] === $pre_customer_id) { $sel = $cl; break; }
                        }
                        ?>
                        <input type="text" class="form-control"
                               value="<?= htmlspecialchars($sel['full_name'] ?? '') ?> (<?= htmlspecialchars($sel['phone'] ?? '') ?>)"
                               disabled>
                        <input type="hidden" name="customer_id" value="<?= (int)$pre_customer_id ?>">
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

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Loại tương tác <span class="text-danger">*</span>
                        </label>
                        <select name="interaction_type" class="form-select" required>
                            <?php foreach ($type_labels as $val => $label): ?>
                                <option value="<?= $val ?>" <?= $form['interaction_type'] === $val ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Thời gian <span class="text-danger">*</span>
                        </label>
                        <input type="datetime-local" name="interaction_time" class="form-control" required
                               value="<?= htmlspecialchars($form['interaction_time']) ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Nội dung <span class="text-danger">*</span>
                    </label>
                    <textarea name="content" class="form-control" rows="4" required><?= htmlspecialchars($form['content']) ?></textarea>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Kết quả</label>
                        <input type="text" name="result" class="form-control" maxlength="255"
                               value="<?= htmlspecialchars($form['result']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Ngày hẹn chăm sóc tiếp</label>
                        <input type="datetime-local" name="next_followup_date" class="form-control"
                               value="<?= htmlspecialchars($form['next_followup_date']) ?>">
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check-circle me-1"></i>Lưu tương tác
                    </button>
                    <a href="<?= $pre_customer_id
                        ? '../customers/detail.php?id='.(int)$pre_customer_id
                        : 'index.php' ?>"
                       class="btn btn-link text-secondary">Hủy</a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
