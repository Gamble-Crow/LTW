<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$me_id    = (int)$_SESSION['user_id'];
$is_admin = isAdmin();



$total_customers = (int)$pdo->query(
    'SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL'
)->fetchColumn();

if ($is_admin) {
    $my_customers = $total_customers;
} else {
    $s = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL AND assigned_user_id = :me');
    $s->execute([':me' => $me_id]);
    $my_customers = (int)$s->fetchColumn();
}


if ($is_admin) {
    $interactions_month = (int)$pdo->query(
        "SELECT COUNT(*) FROM interactions WHERE interaction_time >= DATE_FORMAT(NOW(),'%Y-%m-01')"
    )->fetchColumn();
} else {
    $s = $pdo->prepare(
        "SELECT COUNT(*) FROM interactions i
         JOIN customers c ON c.customer_id = i.customer_id
         WHERE i.interaction_time >= DATE_FORMAT(NOW(),'%Y-%m-01')
           AND c.assigned_user_id = :me AND c.deleted_at IS NULL"
    );
    $s->execute([':me' => $me_id]);
    $interactions_month = (int)$s->fetchColumn();
}


if ($is_admin) {
    $done_tasks = (int)$pdo->query(
        "SELECT COUNT(*) FROM follow_up_tasks ft
         JOIN customers c ON c.customer_id = ft.customer_id
         WHERE ft.task_status = 'done' AND c.deleted_at IS NULL"
    )->fetchColumn();
} else {
    $s = $pdo->prepare(
        "SELECT COUNT(*) FROM follow_up_tasks ft
         JOIN customers c ON c.customer_id = ft.customer_id
         WHERE ft.task_status = 'done'
           AND (ft.user_id = :me OR c.assigned_user_id = :me2)
           AND c.deleted_at IS NULL"
    );
    $s->execute([':me' => $me_id, ':me2' => $me_id]);
    $done_tasks = (int)$s->fetchColumn();
}


if ($is_admin) {
    $overdue_count = (int)$pdo->query(
        "SELECT COUNT(*) FROM follow_up_tasks ft
         JOIN customers c ON c.customer_id = ft.customer_id
         WHERE ft.task_status = 'pending' AND ft.due_date < NOW() AND c.deleted_at IS NULL"
    )->fetchColumn();
} else {
    $s = $pdo->prepare(
        "SELECT COUNT(*) FROM follow_up_tasks ft
         JOIN customers c ON c.customer_id = ft.customer_id
         WHERE ft.task_status = 'pending' AND ft.due_date < NOW()
           AND (ft.user_id = :me OR c.assigned_user_id = :me2)
           AND c.deleted_at IS NULL"
    );
    $s->execute([':me' => $me_id, ':me2' => $me_id]);
    $overdue_count = (int)$s->fetchColumn();
}


$where_up = "ft.task_status = 'pending' AND ft.due_date >= NOW() AND c.deleted_at IS NULL";
$params_up = [];
if (!$is_admin) {
    $where_up .= " AND (ft.user_id = :me OR c.assigned_user_id = :me2)";
    $params_up = [':me' => $me_id, ':me2' => $me_id];
}
$s = $pdo->prepare(
    "SELECT ft.task_id, ft.task_title, ft.due_date,
            c.customer_id, c.full_name AS customer_name,
            u.full_name AS user_name
     FROM follow_up_tasks ft
     JOIN customers c ON c.customer_id = ft.customer_id
     LEFT JOIN users u ON u.user_id = ft.user_id
     WHERE $where_up
     ORDER BY ft.due_date ASC LIMIT 5"
);
$s->execute($params_up);
$upcoming_tasks = $s->fetchAll();


$where_od = "ft.task_status = 'pending' AND ft.due_date < NOW() AND c.deleted_at IS NULL";
$params_od = [];
if (!$is_admin) {
    $where_od .= " AND (ft.user_id = :me OR c.assigned_user_id = :me2)";
    $params_od = [':me' => $me_id, ':me2' => $me_id];
}
$s = $pdo->prepare(
    "SELECT ft.task_id, ft.task_title, ft.due_date,
            c.customer_id, c.full_name AS customer_name,
            u.full_name AS user_name
     FROM follow_up_tasks ft
     JOIN customers c ON c.customer_id = ft.customer_id
     LEFT JOIN users u ON u.user_id = ft.user_id
     WHERE $where_od
     ORDER BY ft.due_date ASC LIMIT 5"
);
$s->execute($params_od);
$overdue_detail = $s->fetchAll();


$where_top = "c.deleted_at IS NULL";
$params_top = [];
if (!$is_admin) {
    $where_top .= " AND c.assigned_user_id = :me";
    $params_top = [':me' => $me_id];
}
$s = $pdo->prepare(
    "SELECT c.customer_id, c.full_name, c.status, c.email, c.phone,
            ct.type_name,
            u.full_name AS assigned_name,
            COUNT(CASE WHEN i.interaction_type = 'transaction' THEN 1 END) AS interaction_count,
            (SELECT MIN(ft2.due_date)
             FROM follow_up_tasks ft2
             WHERE ft2.customer_id = c.customer_id
               AND ft2.task_status = 'pending'
               AND ft2.due_date >= NOW()) AS next_task_due
     FROM customers c
     LEFT JOIN customer_types ct ON ct.type_id = c.type_id
     LEFT JOIN users u           ON u.user_id  = c.assigned_user_id
     LEFT JOIN interactions i    ON i.customer_id = c.customer_id
     WHERE $where_top
     GROUP BY c.customer_id, c.full_name, c.status, c.email, c.phone, ct.type_name, u.full_name
     ORDER BY interaction_count DESC, c.customer_id ASC
     LIMIT 5"
);
$s->execute($params_top);
$top5_customers = $s->fetchAll();


$where_act = "c.deleted_at IS NULL";
$params_act = [];
if (!$is_admin) {
    $where_act .= " AND c.assigned_user_id = :me";
    $params_act = [':me' => $me_id];
}
$s = $pdo->prepare(
    "SELECT i.interaction_type, i.interaction_time, i.content,
            c.customer_id, c.full_name AS customer_name,
            u.full_name AS user_name
     FROM interactions i
     JOIN customers c ON c.customer_id = i.customer_id
     LEFT JOIN users u ON u.user_id = i.user_id
     WHERE $where_act
     ORDER BY i.interaction_time DESC LIMIT 5"
);
$s->execute($params_act);
$recent_activity = $s->fetchAll();


$customers_by_type = [];
$interactions_30d  = [];
if ($is_admin) {
    $customers_by_type = $pdo->query(
        "SELECT ct.type_name, COUNT(c.customer_id) AS cnt
         FROM customer_types ct
         LEFT JOIN customers c ON c.type_id = ct.type_id AND c.deleted_at IS NULL
         GROUP BY ct.type_id, ct.type_name ORDER BY cnt DESC, ct.type_name ASC"
    )->fetchAll();

    $interactions_30d = $pdo->query(
        "SELECT u.full_name, u.role, COUNT(i.interaction_id) AS cnt
         FROM interactions i
         JOIN users u ON u.user_id = i.user_id
         WHERE i.interaction_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
           AND u.role != 'admin'
         GROUP BY u.user_id, u.full_name, u.role ORDER BY u.full_name ASC"
    )->fetchAll();
}


$type_icons = [
    'call'        => 'bi-telephone-fill',
    'email'       => 'bi-envelope-fill',
    'meeting'     => 'bi-people-fill',
    'chat'        => 'bi-chat-dots-fill',
    'transaction' => 'bi-cash-coin',
    'other'       => 'bi-three-dots',
];
$type_labels = [
    'call' => 'Gọi điện', 'email' => 'Email',
    'meeting' => 'Gặp mặt', 'chat' => 'Chat',
    'transaction' => 'Giao dịch', 'other' => 'Khác',
];

$overdueBadge = function(string $due): array {
    $days = (int)floor((time() - strtotime($due)) / 86400);
    if ($days >= 3) return ['danger',  $days];
    if ($days >= 1) return ['warning', $days];
    return                 ['warning', 0];
};
$accent_colors = ['#6366f1', '#0ea5e9', '#10b981', '#f59e0b', '#ec4899'];
$accent_light  = ['#eef2ff', '#e0f2fe', '#dcfce7', '#fef9c3', '#fce7f3'];

include __DIR__ . '/../includes/header.php';
?>


<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h1 class="h4 mb-1 fw-bold">Dashboard</h1>
        <div class="text-muted small">
            Xin chào <strong><?= htmlspecialchars($_SESSION['full_name'] ?? '') ?></strong>
            &middot; <?= date('d/m/Y') ?>
        </div>
    </div>
    <div class="text-end d-none d-md-block">
        <div class="text-muted small">Phạm vi</div>
        <div class="fw-semibold small"><?= $is_admin ? 'Toàn bộ hệ thống' : 'Dữ liệu của bạn' ?></div>
        <div class="text-muted small"><?= date('d/m/Y') ?></div>
    </div>
</div>


<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card h-100" style="cursor:pointer;">
            <div class="card-body">
                <div class="text-muted small mb-1"><?= $is_admin ? 'Khách hàng' : 'KH của tôi' ?></div>
                <div class="display-6 fw-bold mb-1"><?= $my_customers ?></div>
                <div class="text-muted small"><?= $is_admin ? 'Đang quản lý trong hệ thống' : 'Được phân công cho bạn' ?></div>
            </div>
            <a href="customers/index.php" class="stretched-link"></a>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card h-100" style="cursor:pointer;">
            <div class="card-body">
                <div class="text-muted small mb-1">Tương tác tháng này</div>
                <div class="display-6 fw-bold mb-1"><?= $interactions_month ?></div>
                <div class="text-muted small">Gọi điện, email, gặp mặt</div>
            </div>
            <a href="interactions/index.php" class="stretched-link"></a>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card h-100" style="cursor:pointer;">
            <div class="card-body">
                <div class="text-muted small mb-1">Việc hoàn thành</div>
                <div class="display-6 fw-bold mb-1 text-success"><?= $done_tasks ?></div>
                <div class="text-muted small">Tổng công việc đã xong</div>
            </div>
            <a href="tasks/index.php?status=done" class="stretched-link"></a>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card h-100 <?= $overdue_count > 0 ? 'border-danger' : '' ?>"
             style="<?= $overdue_count > 0 ? 'border-width:2px!important;' : '' ?>cursor:pointer;">
            <div class="card-body">
                <div class="text-muted small mb-1">Việc quá hạn</div>
                <div class="display-6 fw-bold mb-1 <?= $overdue_count > 0 ? 'text-danger' : '' ?>"><?= $overdue_count ?></div>
                <div class="text-muted small">Cần ưu tiên xử lý ngay</div>
            </div>
            <a href="tasks/index.php?overdue=1" class="stretched-link"></a>
        </div>
    </div>
</div>


<div class="row g-3">

    
    <div class="col-lg-3">
        <div class="card" style="min-height:300px;">
            <div class="card-header d-flex justify-content-between align-items-center py-2 px-3"
                 style="background:#1a2035;border-bottom:none;">
                <span class="fw-bold text-white" style="font-size:.92rem;">Việc sắp tới</span>
                <a href="tasks/index.php" style="font-size:.82rem;color:rgba(255,255,255,.8);text-decoration:none;">Xem tất cả</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($upcoming_tasks)): ?>
                <div class="text-center text-muted py-5 px-3">
                    <i class="bi bi-check2-circle fs-2 d-block mb-2 opacity-25"></i>
                    <span class="small">Không có việc sắp tới.</span>
                </div>
                <?php else: ?>
                <?php foreach ($upcoming_tasks as $t): ?>
                <div class="px-3 py-2 border-bottom">
                    <div class="d-flex align-items-start">
                        <a href="customers/detail.php?id=<?= (int)$t['customer_id'] ?>#tab-tasks"
                           class="fw-semibold text-dark text-decoration-none flex-grow-1"
                           style="font-size:.85rem;line-height:1.35;">
                            <?= htmlspecialchars($t['task_title']) ?>
                        </a>
                    </div>
                    <div class="mt-1" style="font-size:.78rem;color:#888;">
                        <a href="customers/detail.php?id=<?= (int)$t['customer_id'] ?>"
                           class="text-decoration-none" style="color:#888;">
                            <?= htmlspecialchars($t['customer_name']) ?>
                        </a>
                        <?php if ($is_admin && !empty($t['user_name'])): ?>
                        &middot; <?= htmlspecialchars($t['user_name']) ?>
                        <?php endif; ?>
                    </div>
                    <div style="font-size:.74rem;color:#aaa;">
                        <?= date('d/m/Y H:i', strtotime($t['due_date'])) ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center py-2 px-3"
                 style="background:#1a2035;border-bottom:none;">
                <span class="fw-bold text-white" style="font-size:.92rem;">Top 5 khách hàng nổi bật</span>
                <span style="font-size:.82rem;color:rgba(255,255,255,.75);">(theo giao dịch)</span>
            </div>
            <div class="card-body p-0" style="overflow:hidden;height:510px;flex:0 0 510px;">
                <?php if (empty($top5_customers)): ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-people fs-2 d-block mb-2 opacity-25"></i>
                    <span class="small">Chưa có dữ liệu.</span>
                </div>
                <?php else: ?>
                <div id="top5Track">
                    <?php foreach ($top5_customers as $ri => $kh):
                        $ci = $ri % 5; ?>
                    <div style="height:170px;padding:14px 16px;border-bottom:1px solid #e8edf5;
                                background:#fff;box-sizing:border-box;overflow:hidden;">
                        
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:7px;">
                            <span style="font-size:.8rem;font-weight:700;color:#94a3b8;">#<?= $ri + 1 ?></span>
                            <span style="font-size:.72rem;font-weight:600;padding:2px 10px;border-radius:20px;
                                         background:<?= $accent_colors[$ci] ?>1a;color:<?= $accent_colors[$ci] ?>;">
                                ● <?= htmlspecialchars($kh['type_name'] ?? '—') ?>
                            </span>
                        </div>
                        
                        <div style="font-size:1rem;font-weight:700;color:#1e293b;line-height:1.25;margin-bottom:2px;
                                    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            <a href="customers/detail.php?id=<?= (int)$kh['customer_id'] ?>"
                               style="color:#1e293b;text-decoration:none;">
                                <?= htmlspecialchars($kh['full_name']) ?>
                            </a>
                        </div>
                        
                        <div style="font-size:.75rem;color:#94a3b8;margin-bottom:8px;
                                    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            <?= htmlspecialchars(!empty($kh['email']) ? $kh['email'] : ($kh['phone'] ?? '—')) ?>
                        </div>
                        
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:3px 8px;">
                            <div>
                                <div style="font-size:.62rem;color:#bbb;text-transform:uppercase;letter-spacing:.03em;">Phụ trách</div>
                                <div style="font-size:.78rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    <?= htmlspecialchars($kh['assigned_name'] ?? '—') ?>
                                </div>
                            </div>
                            <div>
                                <div style="font-size:.62rem;color:#bbb;text-transform:uppercase;letter-spacing:.03em;">Giao dịch</div>
                                <div style="font-size:.78rem;font-weight:600;"><?= (int)$kh['interaction_count'] ?> lần</div>
                            </div>
                            <div>
                                <div style="font-size:.62rem;color:#bbb;text-transform:uppercase;letter-spacing:.03em;">Trạng thái</div>
                                <span class="badge bg-<?= $kh['status'] === 'active' ? 'success' : 'secondary' ?>"
                                      style="font-size:.62rem;">
                                    <?= $kh['status'] === 'active' ? 'Đang chăm sóc' : 'Ngừng' ?>
                                </span>
                            </div>
                            <div>
                                <div style="font-size:.62rem;color:#bbb;text-transform:uppercase;letter-spacing:.03em;">Lịch tới</div>
                                <div style="font-size:.78rem;font-weight:600;">
                                    <?= !empty($kh['next_task_due']) ? date('d/m/Y H:i', strtotime($kh['next_task_due'])) : '—' ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php foreach ($top5_customers as $ri => $kh):
                        $ci = $ri % 5; ?>
                    <div style="height:170px;padding:14px 16px;border-bottom:1px solid #e8edf5;
                                background:#fff;box-sizing:border-box;overflow:hidden;">
                        
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:7px;">
                            <span style="font-size:.8rem;font-weight:700;color:#94a3b8;">#<?= $ri + 1 ?></span>
                            <span style="font-size:.72rem;font-weight:600;padding:2px 10px;border-radius:20px;
                                         background:<?= $accent_colors[$ci] ?>1a;color:<?= $accent_colors[$ci] ?>;">
                                ● <?= htmlspecialchars($kh['type_name'] ?? '—') ?>
                            </span>
                        </div>
                        
                        <div style="font-size:1rem;font-weight:700;color:#1e293b;line-height:1.25;margin-bottom:2px;
                                    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            <a href="customers/detail.php?id=<?= (int)$kh['customer_id'] ?>"
                               style="color:#1e293b;text-decoration:none;">
                                <?= htmlspecialchars($kh['full_name']) ?>
                            </a>
                        </div>
                        
                        <div style="font-size:.75rem;color:#94a3b8;margin-bottom:8px;
                                    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            <?= htmlspecialchars(!empty($kh['email']) ? $kh['email'] : ($kh['phone'] ?? '—')) ?>
                        </div>
                        
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:3px 8px;">
                            <div>
                                <div style="font-size:.62rem;color:#bbb;text-transform:uppercase;letter-spacing:.03em;">Phụ trách</div>
                                <div style="font-size:.78rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    <?= htmlspecialchars($kh['assigned_name'] ?? '—') ?>
                                </div>
                            </div>
                            <div>
                                <div style="font-size:.62rem;color:#bbb;text-transform:uppercase;letter-spacing:.03em;">Giao dịch</div>
                                <div style="font-size:.78rem;font-weight:600;"><?= (int)$kh['interaction_count'] ?> lần</div>
                            </div>
                            <div>
                                <div style="font-size:.62rem;color:#bbb;text-transform:uppercase;letter-spacing:.03em;">Trạng thái</div>
                                <span class="badge bg-<?= $kh['status'] === 'active' ? 'success' : 'secondary' ?>"
                                      style="font-size:.62rem;">
                                    <?= $kh['status'] === 'active' ? 'Đang chăm sóc' : 'Ngừng' ?>
                                </span>
                            </div>
                            <div>
                                <div style="font-size:.62rem;color:#bbb;text-transform:uppercase;letter-spacing:.03em;">Lịch tới</div>
                                <div style="font-size:.78rem;font-weight:600;">
                                    <?= !empty($kh['next_task_due']) ? date('d/m/Y H:i', strtotime($kh['next_task_due'])) : '—' ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    var SLOT = 170; 
                    var ORIG = 5;   
                    var pos  = 0;
                    var track = document.getElementById('top5Track');
                    if (!track) return;
                    function advance() {
                        pos++;
                        track.style.transition = 'transform .55s cubic-bezier(.4,0,.2,1)';
                        track.style.transform  = 'translateY(-' + (pos * SLOT) + 'px)';
                        if (pos >= ORIG) {
                            setTimeout(function() {
                                track.style.transition = 'none';
                                pos = 0;
                                track.style.transform  = 'translateY(0)';
                                requestAnimationFrame(function() {
                                    requestAnimationFrame(function() {
                                        track.style.transition = 'transform .55s cubic-bezier(.4,0,.2,1)';
                                    });
                                });
                            }, 600);
                        }
                    }
                    setInterval(advance, 3000);
                });
                </script>
                <?php endif; ?>
            </div>
        </div>
    </div>

    
    <div class="col-lg-4 d-flex flex-column gap-3">

        
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-2 px-3"
                 style="background:#1a2035;border-bottom:none;">
                <span class="fw-bold text-white" style="font-size:.92rem;">
                    Việc quá hạn
                    <?php if ($overdue_count > 0): ?>
                    <span class="badge bg-danger ms-1"><?= $overdue_count ?></span>
                    <?php endif; ?>
                </span>
                <?php if ($overdue_count > 0): ?>
                <a href="tasks/index.php?overdue=1"
                   style="font-size:.82rem;color:rgba(255,255,255,.9);text-decoration:none;font-weight:600;">Xử lý &rarr;</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <?php if (empty($overdue_detail)): ?>
                <div class="text-center text-muted py-4">
                    <i class="bi bi-check2-circle fs-2 d-block mb-1 opacity-25"></i>
                    <span class="small">Không có việc quá hạn.</span>
                </div>
                <?php else: ?>
                <?php foreach ($overdue_detail as $t):
                    [$od_cls, $od_days] = $overdueBadge($t['due_date']);
                ?>
                <div class="px-3 py-2 border-bottom">
                    <div class="d-flex align-items-start">
                        <a href="customers/detail.php?id=<?= (int)$t['customer_id'] ?>#tab-tasks"
                           class="fw-semibold text-dark text-decoration-none flex-grow-1"
                           style="font-size:.85rem;line-height:1.35;">
                            <?= htmlspecialchars($t['task_title']) ?>
                        </a>
                    </div>
                    <div class="mt-1" style="font-size:.78rem;color:#888;">
                        <a href="customers/detail.php?id=<?= (int)$t['customer_id'] ?>"
                           class="text-decoration-none" style="color:#888;">
                            <?= htmlspecialchars($t['customer_name']) ?>
                        </a>
                        <?php if ($is_admin && !empty($t['user_name'])): ?>
                        &middot; <?= htmlspecialchars($t['user_name']) ?>
                        <?php endif; ?>
                    </div>
                    <div class="text-danger" style="font-size:.74rem;">
                        <?= date('d/m/Y H:i', strtotime($t['due_date'])) ?>
                        <?= $od_days > 0 ? "(+{$od_days} ngày)" : '' ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        
        <div class="card flex-grow-1">
            <div class="card-header d-flex justify-content-between align-items-center py-2 px-3"
                 style="background:#1a2035;border-bottom:none;">
                <span class="fw-bold text-white" style="font-size:.92rem;">Hoạt động gần đây</span>
                <a href="interactions/index.php" style="font-size:.82rem;color:rgba(255,255,255,.8);text-decoration:none;">Chi tiết &rarr;</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recent_activity)): ?>
                <div class="text-center text-muted py-4">
                    <i class="bi bi-chat-dots fs-2 d-block mb-1 opacity-25"></i>
                    <span class="small">Chưa có hoạt động.</span>
                </div>
                <?php else: ?>
                <?php foreach ($recent_activity as $act):
                    $icon = $type_icons[$act['interaction_type']] ?? 'bi-three-dots';
                    $lbl  = $type_labels[$act['interaction_type']] ?? 'Khác';
                    $preview = mb_substr($act['content'], 0, 48, 'UTF-8')
                             . (mb_strlen($act['content'], 'UTF-8') > 48 ? '…' : '');
                ?>
                <div class="d-flex gap-3 px-3 py-2 border-bottom align-items-start">
                    <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center
                                justify-content-center flex-shrink-0"
                         style="width:32px;height:32px;margin-top:2px;">
                        <i class="bi <?= $icon ?> text-primary" style="font-size:.78rem;"></i>
                    </div>
                    <div style="min-width:0;flex:1;">
                        <div class="fw-semibold text-truncate" style="font-size:.83rem;">
                            <?= htmlspecialchars($lbl) ?> với
                            <a href="customers/detail.php?id=<?= (int)$act['customer_id'] ?>"
                               class="text-dark text-decoration-none">
                                <?= htmlspecialchars($act['customer_name']) ?>
                            </a>
                        </div>
                        <div class="text-muted text-truncate" style="font-size:.76rem;">
                            <?= htmlspecialchars($preview) ?>
                        </div>
                        <div style="font-size:.72rem;color:#bbb;">
                            <?= date('d/m/Y H:i', strtotime($act['interaction_time'])) ?>
                            <?php if ($is_admin && !empty($act['user_name'])): ?>
                            &middot; <?= htmlspecialchars($act['user_name']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>

<?php if ($is_admin): ?>

<div class="row g-3 mt-1">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header py-2 px-3 fw-bold text-white"
                 style="background:#1a2035;border-bottom:none;font-size:.92rem;">
                Khách hàng theo từng loại
            </div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle" style="font-size:.85rem;">
                    <thead class="table-light">
                        <tr>
                            <th>Loại</th>
                            <th class="text-end" style="width:90px;">Số KH</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($customers_by_type)): ?>
                            <tr><td colspan="2" class="text-center text-muted py-3">Chưa có loại nào.</td></tr>
                        <?php else: ?>
                            <?php foreach ($customers_by_type as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['type_name']) ?></td>
                                <td class="text-end fw-semibold"><?= (int)$row['cnt'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header py-2 px-3 fw-bold text-white"
                 style="background:#1a2035;border-bottom:none;font-size:.92rem;">
                Danh sách nhân viên
            </div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle" style="font-size:.85rem;">
                    <thead class="table-light">
                        <tr>
                            <th>Nhân viên</th>
                            <th class="text-end" style="width:120px;">Số tương tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($interactions_30d)): ?>
                            <tr><td colspan="2" class="text-center text-muted py-3">Chưa có dữ liệu.</td></tr>
                        <?php else: ?>
                            <?php foreach ($interactions_30d as $row): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($row['full_name']) ?>
                                </td>
                                <td class="text-end fw-semibold"><?= (int)$row['cnt'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
