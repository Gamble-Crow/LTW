<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$id   = filter_input(INPUT_GET, 'id',   FILTER_VALIDATE_INT);
$from = filter_input(INPUT_GET, 'from') === 'detail' ? 'detail' : 'list';

if (!$id) {
    setFlash('danger', 'ID không hợp lệ.');
    header('Location: index.php');
    exit;
}


$stmt = $pdo->prepare(
    'SELECT i.*, c.full_name AS customer_name, c.customer_id AS cid, c.assigned_user_id
     FROM interactions i
     JOIN customers c ON c.customer_id = i.customer_id
     WHERE i.interaction_id = :id AND c.deleted_at IS NULL
     LIMIT 1'
);
$stmt->execute([':id' => $id]);
$itx = $stmt->fetch();

if (!$itx) {
    setFlash('danger', 'Không tìm thấy tương tác.');
    header('Location: index.php');
    exit;
}


$is_owner = (int)$itx['assigned_user_id'] === (int)$_SESSION['user_id'];
if (!isAdmin() && !$is_owner) {
    setFlash('danger', 'Bạn không có quyền chỉnh sửa tương tác này.');
    header('Location: index.php');
    exit;
}

$to_mysql_dt = function (string $v): string {
    if ($v === '') return '';
    $v = str_replace('T', ' ', $v);
    if (strlen($v) === 16) $v .= ':00';
    return $v;
};

$errors = [];
$form = [
    'interaction_type'   => $itx['interaction_type'],
    'interaction_time'   => substr(str_replace(' ', 'T', $itx['interaction_time']), 0, 16),
    'content'            => $itx['content'],
    'result'             => $itx['result'] ?? '',
    'next_followup_date' => $itx['next_followup_date']
        ? substr(str_replace(' ', 'T', $itx['next_followup_date']), 0, 16)
        : '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['interaction_type']   = (string)filter_input(INPUT_POST, 'interaction_type');
    $form['interaction_time']   = trim((string)filter_input(INPUT_POST, 'interaction_time'));
    $form['content']            = trim((string)filter_input(INPUT_POST, 'content'));
    $form['result']             = trim((string)filter_input(INPUT_POST, 'result'));
    $form['next_followup_date'] = trim((string)filter_input(INPUT_POST, 'next_followup_date'));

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

    if (empty($errors)) {
        $followup_db = $to_mysql_dt($form['next_followup_date']);
        $pdo->prepare(
            'UPDATE interactions SET
                interaction_type   = :type,
                interaction_time   = :time,
                content            = :content,
                result             = :result,
                next_followup_date = :followup
             WHERE interaction_id  = :id'
        )->execute([
            ':type'    => $form['interaction_type'],
            ':time'    => $to_mysql_dt($form['interaction_time']),
            ':content' => $form['content'],
            ':result'  => $form['result']  === '' ? null : $form['result'],
            ':followup'=> $followup_db     === '' ? null : $followup_db,
            ':id'      => $id,
        ]);

        setFlash('success', 'Đã cập nhật tương tác.');

        if ($from === 'detail') {
            header('Location: ../customers/detail.php?id=' . (int)$itx['cid']);
        } else {
            header('Location: index.php');
        }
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
    <h1 class="h4 mb-0 fw-bold">
        Chỉnh sửa tương tác
        <small class="text-muted fw-normal fs-6 ms-1">/ <?= htmlspecialchars($itx['customer_name']) ?></small>
    </h1>
    <a href="<?= $from === 'detail'
        ? '../customers/detail.php?id=' . (int)$itx['cid']
        : 'index.php' ?>"
       class="btn btn-outline-secondary btn-sm">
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

<div class="card" style="max-width:700px;">
    <div class="card-body p-4">
        <form method="POST" action="edit.php?id=<?= (int)$id ?>&from=<?= htmlspecialchars($from) ?>"
              autocomplete="off" novalidate>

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
                <textarea name="content" class="form-control" rows="5" required><?= htmlspecialchars($form['content']) ?></textarea>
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
                    <i class="bi bi-check-circle me-1"></i>Lưu thay đổi
                </button>
                <a href="<?= $from === 'detail'
                    ? '../customers/detail.php?id=' . (int)$itx['cid']
                    : 'index.php' ?>"
                   class="btn btn-link text-secondary">Hủy</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
