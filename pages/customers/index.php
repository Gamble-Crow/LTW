<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();


$f_type   = filter_input(INPUT_GET, 'type_id', FILTER_VALIDATE_INT) ?: 0;
$f_status = (string)filter_input(INPUT_GET, 'status');
$f_q      = trim((string)filter_input(INPUT_GET, 'q'));

if (!in_array($f_status, ['active', 'inactive'], true)) {
    $f_status = '';
}

$where  = ['c.deleted_at IS NULL'];
$params = [];

if (!isAdmin()) {
    $where[] = 'c.assigned_user_id = :me';
    $params[':me'] = (int)$_SESSION['user_id'];
}

if ($f_type > 0) {
    $where[] = 'c.type_id = :type_id';
    $params[':type_id'] = $f_type;
}

if ($f_status !== '') {
    $where[] = 'c.status = :status';
    $params[':status'] = $f_status;
}

if ($f_q !== '') {
    $where[] = '(c.full_name LIKE :q1 OR c.phone LIKE :q2)';
    $params[':q1'] = $f_q . '%';
    $params[':q2'] = $f_q . '%';
}

$sql = 'SELECT c.customer_id, c.full_name, c.phone, c.email,
               c.status, c.created_at, c.type_id, c.assigned_user_id,
               ct.type_name,
               u.full_name AS assigned_name
        FROM customers c
        LEFT JOIN customer_types ct ON ct.type_id = c.type_id
        LEFT JOIN users u           ON u.user_id  = c.assigned_user_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY c.created_at DESC, c.customer_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$types = $pdo->query(
    'SELECT type_id, type_name FROM customer_types ORDER BY type_name ASC'
)->fetchAll();


ob_start();
if (empty($customers)): ?>
    <tr><td colspan="<?= isAdmin() ? 9 : 8 ?>" class="text-center text-muted py-4">Không có khách hàng nào.</td></tr>
<?php else:
    foreach ($customers as $i => $c):
        $st_badge = $c['status'] === 'active' ? 'success' : 'secondary';
        $st_label = $c['status'] === 'active' ? 'Hoạt động' : 'Ngừng'; ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= htmlspecialchars($c['full_name']) ?></td>
            <td><?= htmlspecialchars($c['phone']) ?></td>
            <td><?= htmlspecialchars($c['email'] ?? '') ?></td>
            <td><?= htmlspecialchars($c['type_name'] ?? '-') ?></td>
            <?php if (isAdmin()): ?><td><?= htmlspecialchars($c['assigned_name'] ?? '-') ?></td><?php endif; ?>
            <td><span class="badge bg-<?= $st_badge ?>"><?= $st_label ?></span></td>
            <td><?= htmlspecialchars($c['created_at'] ?? '') ?></td>
            <td>
                <div class="d-flex gap-1">
                    <a href="edit.php?id=<?= (int)$c['customer_id'] ?>" class="btn btn-sm btn-outline-secondary">Sửa</a>

                    <?php if (isAdmin()): ?>
                        <form method="POST" action="delete.php" class="d-inline m-0"
                              onsubmit="return confirm('Xoá khách hàng này?');">
                            <input type="hidden" name="customer_id" value="<?= (int)$c['customer_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Xoá</button>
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
    <h1 class="h4 mb-0 fw-bold">Khách hàng</h1>
    <a href="create.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Thêm khách hàng
    </a>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form id="filterForm" method="GET" action="index.php" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small text-muted">Tìm theo tên / SĐT</label>
                <input type="text" name="q" class="form-control"
                       value="<?= htmlspecialchars($f_q) ?>" placeholder="Nhập tên hoặc số điện thoại...">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Loại KH</label>
                <select name="type_id" class="form-select">
                    <option value="0">-- Tất cả --</option>
                    <?php foreach ($types as $t): ?>
                        <option value="<?= (int)$t['type_id'] ?>" <?= $f_type === (int)$t['type_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($t['type_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Trạng thái</label>
                <select name="status" class="form-select">
                    <option value="">-- Tất cả --</option>
                    <option value="active"   <?= $f_status === 'active'   ? 'selected' : '' ?>>Hoạt động</option>
                    <option value="inactive" <?= $f_status === 'inactive' ? 'selected' : '' ?>>Ngừng</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary flex-grow-1">Lọc</button>
                <a href="index.php" id="clearFilter" class="btn btn-outline-secondary">Xoá</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header py-2 px-3 fw-bold text-white"
         style="background:#1a2035;border-bottom:none;font-size:.92rem;">
        Danh sách khách hàng
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 60px;">STT</th>
                    <th>Họ tên</th>
                    <th>SĐT</th>
                    <th>Email</th>
                    <th>Loại KH</th>
                    <?php if (isAdmin()): ?><th>NV phụ trách</th><?php endif; ?>
                    <th>Trạng thái</th>
                    <th>Ngày tạo</th>
                    <th style="width: 160px;">Thao tác</th>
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

    const COLS = <?= isAdmin() ? 9 : 8 ?>;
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
        history.pushState(null, '', '?' + qs.toString()); // giữ URL có thể bookmark/share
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
            timer = setTimeout(triggerSearch, 350); // debounce — tránh gửi request mỗi lần gõ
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
