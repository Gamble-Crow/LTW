<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$task_id     = filter_input(INPUT_POST, 'task_id',     FILTER_VALIDATE_INT);
$new_status  = (string)filter_input(INPUT_POST, 'task_status');
$redirect_to = trim((string)filter_input(INPUT_POST, 'redirect_to'));

$valid_statuses = ['pending', 'done', 'cancelled'];
if (!$task_id || !in_array($new_status, $valid_statuses, true)) {
    setFlash('danger', 'Tham số không hợp lệ.');
    header('Location: index.php');
    exit;
}


$stmt = $pdo->prepare(
    'SELECT ft.task_id, ft.user_id, c.assigned_user_id
     FROM follow_up_tasks ft
     JOIN customers c ON c.customer_id = ft.customer_id
     WHERE ft.task_id = :id AND c.deleted_at IS NULL
     LIMIT 1'
);
$stmt->execute([':id' => $task_id]);
$task = $stmt->fetch();

if (!$task) {
    setFlash('danger', 'Không tìm thấy công việc.');
    header('Location: index.php');
    exit;
}


if (!isAdmin()) {
    $me = (int)$_SESSION['user_id'];
    if ((int)$task['user_id'] !== $me && (int)$task['assigned_user_id'] !== $me) {
        setFlash('danger', 'Bạn không có quyền cập nhật công việc này.');
        header('Location: index.php');
        exit;
    }
}

$upd = $pdo->prepare(
    'UPDATE follow_up_tasks SET task_status = :status WHERE task_id = :id'
);
$upd->execute([':status' => $new_status, ':id' => $task_id]);

setFlash('success', 'Đã cập nhật trạng thái công việc.');


$safe_redirect = 'index.php';
if ($redirect_to !== '' && preg_match('/^[a-zA-Z0-9_\/\-\.?=&]+$/', $redirect_to)) {
    $safe_redirect = '/crm/pages/' . ltrim($redirect_to, '/');
}

header('Location: ' . $safe_redirect);
exit;
