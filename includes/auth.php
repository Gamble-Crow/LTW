<?php
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function setFlash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function requireLogin(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: /crm/pages/login.php');
        exit;
    }
    if (
        ($_SESSION['_ip'] ?? '') !== $_SERVER['REMOTE_ADDR'] ||
        ($_SESSION['_ua'] ?? '') !== ($_SERVER['HTTP_USER_AGENT'] ?? '')
    ) {
        session_destroy();
        header('Location: /crm/pages/login.php');
        exit;
    }
}

function requireAdmin(): void
{
    requireLogin();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        setFlash('danger', 'Bạn không có quyền truy cập.');
        header('Location: /crm/pages/dashboard.php');
        exit;
    }
}

function isAdmin(): bool
{
    return ($_SESSION['role'] ?? '') === 'admin';
}

function currentUser(): array
{
    return [
        'user_id'   => $_SESSION['user_id']   ?? null,
        'username'  => $_SESSION['username']  ?? null,
        'full_name' => $_SESSION['full_name'] ?? null,
        'role'      => $_SESSION['role']      ?? null,
    ];
}
