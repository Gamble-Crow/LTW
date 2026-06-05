<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlash('danger', 'Yêu cầu không hợp lệ.');
    header('Location: ../customers/index.php');
    exit;
}

$interaction_id = filter_input(INPUT_POST, 'interaction_id', FILTER_VALIDATE_INT);
$redirect_to    = trim((string)filter_input(INPUT_POST, 'redirect_to'));

if (!$interaction_id) {
    setFlash('danger', 'Tham số không hợp lệ.');
    header('Location: ../customers/index.php');
    exit;
}

$stmt = $pdo->prepare('DELETE FROM interactions WHERE interaction_id = :id');
$stmt->execute([':id' => $interaction_id]);

if ($stmt->rowCount() === 0) {
    setFlash('danger', 'Không tìm thấy tương tác.');
} else {
    setFlash('success', 'Đã xoá tương tác.');
}


$safe = '../customers/index.php';
if ($redirect_to !== '' && preg_match('/^[a-zA-Z0-9_\/\-\.?=&]+$/', $redirect_to)) {
    $safe = '/crm/pages/' . ltrim($redirect_to, '/');
}

header('Location: ' . $safe);
exit;
