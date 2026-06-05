<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();


$f_q    = trim((string)filter_input(INPUT_GET, 'q'));
$f_type = (string)filter_input(INPUT_GET, 'itype');
$f_cid  = filter_input(INPUT_GET, 'customer_id', FILTER_VALIDATE_INT) ?: 0;

$valid_types = ['call', 'email', 'meeting', 'chat', 'other', 'transaction'];
if (!in_array($f_type, $valid_types, true)) $f_type = '';

$where  = ['c.deleted_at IS NULL'];
$params = [];


if (!isAdmin()) {
    $where[] = 'c.assigned_user_id = :me';
    $params[':me'] = (int)$_SESSION['user_id'];
}

if ($f_cid > 0) {
    $where[] = 'i.customer_id = :cid';
    $params[':cid'] = $f_cid;
}

if ($f_type !== '') {
    $where[] = 'i.interaction_type = :itype';
    $params[':itype'] = $f_type;
}

if ($f_q !== '') {
    $where[] = '(c.full_name LIKE :q1 OR c.phone LIKE :q2)';
    $params[':q1'] = $f_q . '%';
    $params[':q2'] = $f_q . '%';
}

$sql = 'SELECT i.interaction_id, i.interaction_type, i.interaction_time,
               i.content, i.result, i.next_followup_date, i.created_at,
               c.customer_id, c.full_name AS customer_name, c.phone,
               u.full_name AS user_name
        FROM interactions i
        JOIN customers c ON c.customer_id = i.customer_id
        LEFT JOIN users u ON u.user_id = i.user_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY i.interaction_time DESC, i.interaction_id DESC
        LIMIT 200';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();


if (isAdmin()) {
    $cust_opts = $pdo->query(
        "SELECT customer_id, full_name FROM customers
         WHERE deleted_at IS NULL ORDER BY full_name ASC"
    )->fetchAll();
} else {
    $s = $pdo->prepare(
        "SELECT customer_id, full_name FROM customers
         WHERE deleted_at IS NULL AND assigned_user_id = :me ORDER BY full_name ASC"
    );
    $s->execute([':me' => (int)$_SESSION['user_id']]);
    $cust_opts = $s->fetchAll();
}

$type_labels = [
    'call'        => 'Cuộc gọi',
    'email'       => 'Email',
    'meeting'     => 'Gặp mặt',
    'chat'        => 'Chat / Tin nhắn',
    'transaction' => 'Giao dịch',
    'other'       => 'Khác',
];
$type_badges = [
    'call'        => 'primary',
    'email'       => 'info',
    'meeting'     => 'success',
    'chat'        => 'warning',
    'transaction' => 'dark',
    'other'       => 'secondary',
];


ob_start();
if (empty($rows)): ?>
    <tr>
        <td colspan="<?= isAdmin() ? 8 : 7 ?>" class="text-center text-muted py-5">
            <i class="bi bi-chat-dots fs-2 d-block mb-2 opacity-25"></i>Không có tương tác nào.
        </td>
    </tr>
<?php else:
    foreach ($rows as $i => $r):
        $badge = $type_badges[$r['interaction_type']] ?? 'secondary';
        $label = $type_labels[$r['interaction_type']] ?? $r['interaction_type']; ?>
    <tr>
        <td class="text-muted"><?= $i + 1 ?></td>
        <td><span class="badge bg-<?= $badge ?> bg-opacity-75"><?= htmlspecialchars($label) ?></span></td>
        <td>
            <a href="../customers/detail.php?id=<?= (int)$r['customer_id'] ?>" class="fw-semibold text-decoration-none">
                <?= htmlspecialchars($r['customer_name']) ?>
            </a>
            <div class="small text-muted"><?= htmlspecialchars($r['phone']) ?></div>
        </td>
        <td class="text-muted small"><?= htmlspecialchars($r['interaction_time']) ?></td>
        <td style="white-space:pre-wrap;max-width:260px;"><?= htmlspecialchars($r['content']) ?></td>
        <td class="small">
            <?php if (!empty($r['result'])): ?><div><?= htmlspecialchars($r['result']) ?></div><?php endif; ?>
            <?php if (!empty($r['next_followup_date'])): ?>
                <div class="text-muted mt-1"><i class="bi bi-calendar2-check me-1"></i><?= htmlspecialchars($r['next_followup_date']) ?></div>
            <?php endif; ?>
            <?php if (empty($r['result']) && empty($r['next_followup_date'])): ?><span class="text-muted">—</span><?php endif; ?>
        </td>
        <?php if (isAdmin()): ?><td class="small text-muted"><?= htmlspecialchars($r['user_name'] ?? '—') ?></td><?php endif; ?>
        <td>
            <div class="d-flex gap-1">
                <a href="edit.php?id=<?= (int)$r['interaction_id'] ?>&from=list" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                <?php if (isAdmin()): ?>
                <form method="POST" action="delete.php" class="m-0" onsubmit="return confirm('Xoá tương tác này?');">
                    <input type="hidden" name="interaction_id" value="<?= (int)$r['interaction_id'] ?>">
                    <input type="hidden" name="redirect_to"    value="interactions/index.php">
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
                <?php endif; ?>
            </div>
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
    <h1 class="h4 mb-0 fw-bold">Lịch sử tương tác</h1>
    <a href="create.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Thêm tương tác
    </a>
</div>


<div class="card mb-3">
    <div class="card-body py-3">
        <form id="filterForm" method="GET" action="index.php" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small text-muted mb-1">Tìm theo tên / SĐT khách hàng</label>
                <input type="text" name="q" class="form-control form-control-sm"
                       value="<?= htmlspecialchars($f_q) ?>" placeholder="Nhập tên hoặc số điện thoại...">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Khách hàng</label>
                <select name="customer_id" class="form-select form-select-sm">
                    <option value="0">-- Tất cả --</option>
                    <?php foreach ($cust_opts as $co): ?>
                        <option value="<?= (int)$co['customer_id'] ?>"
                            <?= $f_cid === (int)$co['customer_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($co['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">Loại tương tác</label>
                <select name="itype" class="form-select form-select-sm">
                    <option value="">-- Tất cả --</option>
                    <?php foreach ($type_labels as $val => $lbl): ?>
                        <option value="<?= $val ?>" <?= $f_type === $val ? 'selected' : '' ?>>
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
            <span class="badge bg-secondary ms-1"><?= count($rows) ?></span>
        </span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.85rem;">
            <thead class="table-light">
                <tr>
                    <th style="width:50px;">STT</th>
                    <th style="width:130px;">Loại</th>
                    <th>Khách hàng</th>
                    <th style="width:155px;">Thời gian</th>
                    <th>Nội dung</th>
                    <th style="width:180px;">Kết quả / Hẹn lại</th>
                    <?php if (isAdmin()): ?><th style="width:130px;">Nhân viên</th><?php endif; ?>
                    <th style="width:120px;">Thao tác</th>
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
    const COLS = <?= isAdmin() ? 8 : 7 ?>;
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
