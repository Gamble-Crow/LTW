<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$me = (int)$_SESSION['user_id'];


$f_status   = (string)filter_input(INPUT_GET, 'status');
$f_overdue  = filter_input(INPUT_GET, 'overdue', FILTER_VALIDATE_BOOLEAN) ?: false;
$f_q        = trim((string)filter_input(INPUT_GET, 'q'));

$valid_statuses = ['pending', 'done', 'cancelled'];
if (!in_array($f_status, $valid_statuses, true)) $f_status = '';

$where  = ['c.deleted_at IS NULL'];
$params = [];


if (!isAdmin()) {
    $where[] = '(ft.user_id = :me OR c.assigned_user_id = :me2)';
    $params[':me']  = $me;
    $params[':me2'] = $me;
}

if ($f_status !== '') {
    $where[] = 'ft.task_status = :status';
    $params[':status'] = $f_status;
}

if ($f_overdue) {
    $where[] = "ft.task_status = 'pending' AND ft.due_date < NOW()";
}

if ($f_q !== '') {
    $where[] = '(c.full_name LIKE :q OR ft.task_title LIKE :q2)';
    $params[':q']  = $f_q . '%';
    $params[':q2'] = $f_q . '%';
}

$sql = 'SELECT ft.task_id, ft.task_title, ft.task_description,
               ft.due_date, ft.task_status, ft.created_at,
               c.customer_id, c.full_name AS customer_name, c.phone,
               u.full_name AS user_name
        FROM follow_up_tasks ft
        JOIN customers c ON c.customer_id = ft.customer_id
        LEFT JOIN users u ON u.user_id = ft.user_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY
            CASE ft.task_status WHEN \'pending\' THEN 0 ELSE 1 END ASC,
            ft.due_date ASC,
            ft.task_id DESC
        LIMIT 200';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();


$stat_where  = 'c.deleted_at IS NULL';
$stat_params = [];
if (!isAdmin()) {
    $stat_where .= ' AND (ft.user_id = :sme OR c.assigned_user_id = :sme2)';
    $stat_params = [':sme' => $me, ':sme2' => $me];
}


$stmt_counts = $pdo->prepare(
    "SELECT ft.task_status, COUNT(*) AS cnt
     FROM follow_up_tasks ft
     JOIN customers c ON c.customer_id = ft.customer_id
     WHERE $stat_where
     GROUP BY ft.task_status"
);
$stmt_counts->execute($stat_params);
$counts_raw = $stmt_counts->fetchAll();
$counts = ['pending' => 0, 'done' => 0, 'cancelled' => 0];
foreach ($counts_raw as $cr) $counts[$cr['task_status']] = (int)$cr['cnt'];

$stmt_overdue = $pdo->prepare(
    "SELECT COUNT(*) FROM follow_up_tasks ft
     JOIN customers c ON c.customer_id = ft.customer_id
     WHERE $stat_where
       AND ft.task_status = 'pending'
       AND ft.due_date < NOW()"
);
$stmt_overdue->execute($stat_params);
$overdue_count = (int)$stmt_overdue->fetchColumn();

$status_labels = ['pending' => 'Đang chờ', 'done' => 'Hoàn tất', 'cancelled' => 'Đã hủy'];
$status_badges = ['pending' => 'warning',  'done' => 'success',  'cancelled' => 'secondary'];


ob_start();
if (empty($tasks)): ?>
    <tr>
        <td colspan="<?= isAdmin() ? 7 : 6 ?>" class="text-center text-muted py-5">
            <i class="bi bi-check2-square fs-2 d-block mb-2 opacity-25"></i>Không có công việc nào.
        </td>
    </tr>
<?php else:
    foreach ($tasks as $i => $t):
        $is_overdue = $t['task_status'] === 'pending' && strtotime($t['due_date']) < time();
        $row_cls    = $is_overdue ? 'table-danger' : '';
        $st_badge   = $status_badges[$t['task_status']] ?? 'secondary';
        $st_label   = $status_labels[$t['task_status']] ?? $t['task_status']; ?>
    <tr class="<?= $row_cls ?>">
        <td class="text-muted"><?= $i + 1 ?></td>
        <td style="max-width:240px;">
            <div class="fw-semibold"><?= htmlspecialchars($t['task_title']) ?></div>
            <?php if (!empty($t['task_description'])): ?>
                <div class="small text-muted text-truncate" style="max-width:220px;"><?= htmlspecialchars($t['task_description']) ?></div>
            <?php endif; ?>
        </td>
        <td>
            <a href="../customers/detail.php?id=<?= (int)$t['customer_id'] ?>" class="fw-semibold text-decoration-none">
                <?= htmlspecialchars($t['customer_name']) ?>
            </a>
            <div class="small text-muted"><?= htmlspecialchars($t['phone']) ?></div>
        </td>
        <?php if (isAdmin()): ?><td class="small text-muted"><?= htmlspecialchars($t['user_name'] ?? '—') ?></td><?php endif; ?>
        <td class="small">
            <?= htmlspecialchars($t['due_date']) ?>
            <?php if ($is_overdue): ?><div class="text-danger fw-semibold"><i class="bi bi-exclamation-circle me-1"></i>Quá hạn</div><?php endif; ?>
        </td>
        <td><span class="badge bg-<?= $st_badge ?>"><?= htmlspecialchars($st_label) ?></span></td>
        <td>
            <form method="POST" action="update_status.php" class="d-flex gap-1 m-0">
                <input type="hidden" name="task_id"     value="<?= (int)$t['task_id'] ?>">
                <input type="hidden" name="redirect_to" value="tasks/index.php">
                <select name="task_status" class="form-select form-select-sm" style="width:auto;">
                    <?php foreach ($status_labels as $val => $lbl): ?>
                        <option value="<?= $val ?>" <?= $t['task_status'] === $val ? 'selected' : '' ?>><?= htmlspecialchars($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-check2"></i></button>
            </form>
        </td>
    </tr>
<?php endforeach; endif;
$tbody_html = ob_get_clean();

if (isset($_GET['ajax'])) {
    header('Content-Type: text/html; charset=utf-8');
    echo $tbody_html;
    exit;
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0 fw-bold">Công việc chăm sóc</h1>
    <a href="create.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Tạo công việc
    </a>
</div>


<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <a href="index.php?status=pending" class="text-decoration-none">
            <div class="card text-center py-3 <?= $f_status === 'pending' && !$f_overdue ? 'border-warning border-2' : '' ?>">
                <div class="display-6 fw-bold text-warning"><?= $counts['pending'] ?></div>
                <div class="small text-muted">Đang chờ</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="index.php?overdue=1" class="text-decoration-none">
            <div class="card text-center py-3 <?= $f_overdue ? 'border-danger border-2' : '' ?>">
                <div class="display-6 fw-bold text-danger"><?= $overdue_count ?></div>
                <div class="small text-muted">Quá hạn</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="index.php?status=done" class="text-decoration-none">
            <div class="card text-center py-3 <?= $f_status === 'done' ? 'border-success border-2' : '' ?>">
                <div class="display-6 fw-bold text-success"><?= $counts['done'] ?></div>
                <div class="small text-muted">Hoàn tất</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="index.php?status=cancelled" class="text-decoration-none">
            <div class="card text-center py-3 <?= $f_status === 'cancelled' ? 'border-secondary border-2' : '' ?>">
                <div class="display-6 fw-bold text-secondary"><?= $counts['cancelled'] ?></div>
                <div class="small text-muted">Đã hủy</div>
            </div>
        </a>
    </div>
</div>


<div class="card mb-3">
    <div class="card-body py-3">
        <form id="filterForm" method="GET" action="index.php" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small text-muted mb-1">Tìm theo KH / tiêu đề</label>
                <input type="text" name="q" class="form-control form-control-sm"
                       value="<?= htmlspecialchars($f_q) ?>" placeholder="Tên khách hàng hoặc tiêu đề...">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Trạng thái</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">-- Tất cả --</option>
                    <?php foreach ($status_labels as $val => $lbl): ?>
                        <option value="<?= $val ?>" <?= $f_status === $val ? 'selected' : '' ?>>
                            <?= htmlspecialchars($lbl) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="bi bi-search me-1"></i>Lọc
                </button>
                <a href="index.php" id="clearFilter" class="btn btn-outline-secondary btn-sm">Xoá lọc</a>
            </div>
        </form>
    </div>
</div>


<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center py-2 px-3"
         style="background:#1a2035;border-bottom:none;">
        <span class="fw-bold text-white" style="font-size:.92rem;">
            Kết quả
            <span class="badge bg-secondary ms-1"><?= count($tasks) ?></span>
        </span>
        <?php if ($f_overdue): ?>
            <span class="badge bg-danger">Đang hiển thị: quá hạn</span>
        <?php elseif ($f_status !== ''): ?>
            <span class="badge bg-<?= $status_badges[$f_status] ?>">
                Đang hiển thị: <?= $status_labels[$f_status] ?>
            </span>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.85rem;">
            <thead class="table-light">
                <tr>
                    <th style="width:50px;">STT</th>
                    <th>Tiêu đề / Mô tả</th>
                    <th>Khách hàng</th>
                    <?php if (isAdmin()): ?><th style="width:130px;">Nhân viên</th><?php endif; ?>
                    <th style="width:155px;">Hạn hoàn thành</th>
                    <th style="width:110px;">Trạng thái</th>
                    <th style="width:240px;">Cập nhật</th>
                </tr>
            </thead>
            <tbody id="resultsBody">
                <?= $tbody_html ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const form  = document.getElementById('filterForm');
    const tbody = document.getElementById('resultsBody');
    const clear = document.getElementById('clearFilter');
    if (!form || !tbody) return;
    const COLS = <?= isAdmin() ? 7 : 6 ?>;
    let timer;

    function doSearch(qs) {
        qs.set('ajax', '1');
        tbody.style.transition = 'opacity 0.15s ease';
        tbody.style.opacity = '0.4';

        fetch('index.php?' + qs.toString())
            .then(r => r.text())
            .then(html => {
                tbody.innerHTML = html;
                tbody.style.opacity = '1';
            });
    }

    function triggerSearch() {
        const qs = new URLSearchParams(new FormData(form));
        history.pushState(null, '', '?' + qs.toString());
        doSearch(qs);
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        clearTimeout(timer);
        triggerSearch();
    });

    const qInput = form.querySelector('input[name="q"]');
    if (qInput) {
        qInput.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(triggerSearch, 350);
        });
    }

    form.querySelectorAll('select').forEach(function (sel) {
        sel.addEventListener('change', function () {
            clearTimeout(timer);
            triggerSearch();
        });
    });

    if (clear) {
        clear.addEventListener('click', function (e) {
            e.preventDefault();
            clearTimeout(timer);
            form.reset();
            history.pushState(null, '', 'index.php');
            doSearch(new URLSearchParams());
        });
    }
})();
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
