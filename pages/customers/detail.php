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
    'SELECT c.*, ct.type_name, u.full_name AS assigned_name
     FROM customers c
     LEFT JOIN customer_types ct ON ct.type_id = c.type_id
     LEFT JOIN users u           ON u.user_id  = c.assigned_user_id
     WHERE c.customer_id = :id AND c.deleted_at IS NULL
     LIMIT 1'
);
$stmt->execute([':id' => $id]);
$c = $stmt->fetch();

if (!$c) {
    setFlash('danger', 'Không tìm thấy khách hàng.');
    header('Location: index.php');
    exit;
}

$gender_label = [
    'male'   => 'Nam',
    'female' => 'Nữ',
    'other'  => 'Khác',
];

$status_badge = $c['status'] === 'active' ? 'success'   : 'secondary';
$status_label = $c['status'] === 'active' ? 'Hoạt động' : 'Ngừng';


$stmt_itx = $pdo->prepare(
    'SELECT i.interaction_id, i.interaction_type, i.interaction_time,
            i.content, i.result, i.next_followup_date,
            u.full_name AS user_name
     FROM interactions i
     LEFT JOIN users u ON u.user_id = i.user_id
     WHERE i.customer_id = :cid
     ORDER BY i.interaction_time DESC'
);
$stmt_itx->execute([':cid' => $id]);
$interactions = $stmt_itx->fetchAll();

$itx_type_labels = [
    'call'        => 'Cuộc gọi',
    'email'       => 'Email',
    'meeting'     => 'Gặp mặt',
    'chat'        => 'Chat / Tin nhắn',
    'transaction' => 'Giao dịch',
    'other'       => 'Khác',
];


$stmt_task = $pdo->prepare(
    'SELECT ft.task_id, ft.task_title, ft.task_description, ft.due_date,
            ft.task_status, ft.interaction_id,
            u.full_name AS user_name
     FROM follow_up_tasks ft
     LEFT JOIN users u ON u.user_id = ft.user_id
     WHERE ft.customer_id = :cid
     ORDER BY ft.due_date ASC'
);
$stmt_task->execute([':cid' => $id]);
$tasks = $stmt_task->fetchAll();

$task_status_labels = [
    'pending'   => 'Đang chờ',
    'done'      => 'Hoàn tất',
    'cancelled' => 'Đã hủy',
];
$task_status_badges = [
    'pending'   => 'warning',
    'done'      => 'success',
    'cancelled' => 'secondary',
];

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">
            <?= htmlspecialchars($c['full_name']) ?>
            <span class="badge bg-<?= $status_badge ?> align-middle"><?= $status_label ?></span>
        </h1>
        <div class="text-muted small">
            Loại: <?= htmlspecialchars($c['type_name'] ?? '-') ?>
            &middot; NV phụ trách: <?= htmlspecialchars($c['assigned_name'] ?? '-') ?>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="index.php" class="btn btn-outline-secondary">&larr; Quay lại</a>
        <a href="edit.php?id=<?= (int)$id ?>" class="btn btn-primary">Sửa</a>
    </div>
</div>

<ul class="nav nav-tabs" id="customerTab" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="info-tab" data-bs-toggle="tab"
                data-bs-target="#tab-info" type="button" role="tab"
                aria-controls="tab-info" aria-selected="true">
            Thông tin
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="interactions-tab" data-bs-toggle="tab"
                data-bs-target="#tab-interactions" type="button" role="tab"
                aria-controls="tab-interactions" aria-selected="false">
            Lịch sử tương tác
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="tasks-tab" data-bs-toggle="tab"
                data-bs-target="#tab-tasks" type="button" role="tab"
                aria-controls="tab-tasks" aria-selected="false">
            Công việc chăm sóc
        </button>
    </li>
</ul>

<div class="tab-content border border-top-0 rounded-bottom bg-white p-4" id="customerTabContent">

    
    <div class="tab-pane fade show active" id="tab-info" role="tabpanel" aria-labelledby="info-tab">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="text-muted small">Họ tên</div>
                <div class="fw-semibold"><?= htmlspecialchars($c['full_name']) ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Số điện thoại</div>
                <div class="fw-semibold"><?= htmlspecialchars($c['phone']) ?></div>
            </div>

            <div class="col-md-6">
                <div class="text-muted small">Email</div>
                <div><?= htmlspecialchars($c['email'] ?? '') ?: '<span class="text-muted">-</span>' ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Giới tính</div>
                <div><?= htmlspecialchars($gender_label[$c['gender']] ?? '-') ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Ngày sinh</div>
                <div><?= htmlspecialchars($c['date_of_birth'] ?? '') ?: '<span class="text-muted">-</span>' ?></div>
            </div>

            <div class="col-12">
                <div class="text-muted small">Địa chỉ</div>
                <div><?= htmlspecialchars($c['address'] ?? '') ?: '<span class="text-muted">-</span>' ?></div>
            </div>

            <div class="col-md-6">
                <div class="text-muted small">Loại khách hàng</div>
                <div><?= htmlspecialchars($c['type_name'] ?? '-') ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Nhân viên phụ trách</div>
                <div><?= htmlspecialchars($c['assigned_name'] ?? '-') ?></div>
            </div>

            <div class="col-md-6">
                <div class="text-muted small">Trạng thái</div>
                <div><span class="badge bg-<?= $status_badge ?>"><?= $status_label ?></span></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Ngày tạo</div>
                <div><?= htmlspecialchars($c['created_at'] ?? '') ?></div>
            </div>

            <div class="col-12">
                <div class="text-muted small">Ghi chú</div>
                <div class="border rounded p-2 bg-light" style="white-space: pre-wrap; min-height: 60px;">
                    <?= htmlspecialchars($c['note'] ?? '') ?: '<span class="text-muted">Không có ghi chú.</span>' ?>
                </div>
            </div>
        </div>
    </div>

    
    <div class="tab-pane fade" id="tab-interactions" role="tabpanel" aria-labelledby="interactions-tab">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Lịch sử tương tác</h5>
            <a href="../interactions/create.php?customer_id=<?= (int)$id ?>"
               class="btn btn-sm btn-primary">+ Thêm tương tác</a>
        </div>

        <?php if (empty($interactions)): ?>
            <p class="text-muted mb-0">Chưa có dữ liệu.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 130px;">Loại</th>
                            <th style="width: 160px;">Thời gian</th>
                            <th>Nội dung</th>
                            <th style="width: 200px;">Kết quả</th>
                            <th style="width: 120px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($interactions as $itx): ?>
                            <tr>
                                <td>
                                    <span class="badge bg-info text-dark">
                                        <?= htmlspecialchars($itx_type_labels[$itx['interaction_type']] ?? $itx['interaction_type']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= htmlspecialchars($itx['interaction_time']) ?>
                                    <?php if (!empty($itx['user_name'])): ?>
                                        <div class="small text-muted">bởi <?= htmlspecialchars($itx['user_name']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="white-space: pre-wrap;"><?= htmlspecialchars($itx['content']) ?></td>
                                <td>
                                    <?= htmlspecialchars($itx['result'] ?? '') ?: '<span class="text-muted">-</span>' ?>
                                    <?php if (!empty($itx['next_followup_date'])): ?>
                                        <div class="small text-muted mt-1">
                                            Hẹn lại: <?= htmlspecialchars($itx['next_followup_date']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="../interactions/edit.php?id=<?= (int)$itx['interaction_id'] ?>&from=detail"
                                           class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php if (isAdmin()): ?>
                                        <form method="POST" action="../interactions/delete.php" class="m-0"
                                              onsubmit="return confirm('Xoá tương tác này?');">
                                            <input type="hidden" name="interaction_id" value="<?= (int)$itx['interaction_id'] ?>">
                                            <input type="hidden" name="redirect_to"    value="customers/detail.php?id=<?= (int)$id ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    
    <div class="tab-pane fade" id="tab-tasks" role="tabpanel" aria-labelledby="tasks-tab">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Công việc chăm sóc</h5>
            <a href="../tasks/create.php?customer_id=<?= (int)$id ?>"
               class="btn btn-sm btn-primary">+ Thêm công việc</a>
        </div>

        <?php if (empty($tasks)): ?>
            <p class="text-muted mb-0">Chưa có dữ liệu.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Công việc</th>
                            <th style="width: 160px;">Hạn</th>
                            <th style="width: 140px;">NV phụ trách</th>
                            <th style="width: 120px;">Trạng thái</th>
                            <th style="width: 230px;">Cập nhật</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tasks as $t):
                            $is_overdue = $t['task_status'] === 'pending'
                                       && strtotime($t['due_date']) < time();
                            $row_cls    = $is_overdue ? 'table-danger' : '';
                            $st_badge   = $task_status_badges[$t['task_status']] ?? 'secondary';
                            $st_label   = $task_status_labels[$t['task_status']] ?? $t['task_status'];
                        ?>
                            <tr class="<?= $row_cls ?>">
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($t['task_title']) ?></div>
                                    <?php if (!empty($t['task_description'])): ?>
                                        <div class="small text-muted" style="white-space: pre-wrap;">
                                            <?= htmlspecialchars($t['task_description']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($t['due_date']) ?>
                                    <?php if ($is_overdue): ?>
                                        <div class="small text-danger fw-semibold">Quá hạn</div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($t['user_name'] ?? '-') ?></td>
                                <td><span class="badge bg-<?= $st_badge ?>"><?= $st_label ?></span></td>
                                <td>
                                    <form method="POST" action="../tasks/update_status.php"
                                          class="d-flex gap-1 m-0">
                                        <input type="hidden" name="task_id"     value="<?= (int)$t['task_id'] ?>">
                                        <input type="hidden" name="redirect_to" value="customers/detail.php?id=<?= (int)$id ?>">
                                        <select name="task_status" class="form-select form-select-sm">
                                            <?php foreach ($task_status_labels as $val => $label): ?>
                                                <option value="<?= $val ?>" <?= $t['task_status'] === $val ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($label) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Cập nhật</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
