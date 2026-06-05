<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlash('danger', 'Yêu cầu không hợp lệ.');
    header('Location: index.php');
    exit;
}

$cid = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT);

if (!$cid) {
    setFlash('danger', 'ID khách hàng không hợp lệ.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'UPDATE customers
     SET deleted_at = NOW()
     WHERE customer_id = :id AND deleted_at IS NULL'
);
$stmt->execute([':id' => $cid]);

if ($stmt->rowCount() === 0) {
    setFlash('danger', 'Không tìm thấy khách hàng.');
} else {
    setFlash('success', 'Đã xoá khách hàng.');
}

header('Location: index.php');
exit;
