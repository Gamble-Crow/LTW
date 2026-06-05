<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_logged_in = !empty($_SESSION['user_id']);

$flash = null;
if (!empty($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRM - Quản lý khách hàng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --sidebar-w: 245px;
            --sidebar-bg: #1a2035;
            --sidebar-hover: rgba(255,255,255,0.07);
            --sidebar-active: #4361ee;
            --topbar-h: 62px;
            --content-bg: #f0f4ff;
            --accent: #4361ee;
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            margin: 0;
            background: var(--content-bg);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            font-size: 0.875rem;
            color: #333;
        }

        
        #sidebar {
            position: fixed;
            top: 0; left: 0;
            width: 64px;                    
            height: 100vh;
            background: var(--sidebar-bg);
            display: flex;
            flex-direction: column;
            z-index: 1040;
            overflow: hidden;
            scrollbar-width: none;
            transition: width 0.22s ease;
        }
        #sidebar::-webkit-scrollbar { display: none; }

        
        body.sb-open #sidebar { width: var(--sidebar-w); }

        
        .sb-logo-text,
        .sb-nav li a .nav-label {
            max-width: 0;
            overflow: hidden;
            opacity: 0;
            pointer-events: none;
            white-space: nowrap;
            transition: max-width 0.22s ease, opacity 0.15s ease;
        }
        body.sb-open .sb-logo-text,
        body.sb-open .sb-nav li a .nav-label {
            max-width: 180px;
            opacity: 1;
            pointer-events: auto;
        }

        
        .sb-label {
            max-height: 0;
            overflow: hidden;
            opacity: 0;
            padding-top: 0;
            padding-bottom: 0;
            transition: max-height 0.22s ease, opacity 0.15s ease, padding 0.22s ease;
        }
        body.sb-open .sb-label {
            max-height: 40px;
            opacity: 1;
            padding-top: 18px;
            padding-bottom: 5px;
        }

        
        .sb-logo { justify-content: center; padding: 18px 0; gap: 0; }
        body.sb-open .sb-logo { justify-content: flex-start; padding: 18px 18px 16px; gap: 10px; }

        .sb-nav li a { justify-content: center; padding: 10px; gap: 0; }
        body.sb-open .sb-nav li a { justify-content: flex-start; padding: 9px 12px; gap: 10px; }

        
        @media (max-width: 900px) {
            body.sb-open::before {
                content: '';
                position: fixed; inset: 0;
                background: rgba(0,0,0,0.35);
                z-index: 1039;
            }
        }

        
        .sb-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 18px 18px 16px;
            color: #fff;
            text-decoration: none;
            font-size: 1.05rem;
            font-weight: 700;
            border-bottom: 1px solid rgba(255,255,255,0.07);
            flex-shrink: 0;
        }
        .sb-logo-icon {
            width: 36px; height: 36px;
            background: var(--accent);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .sb-logo-text em { color: #7b9eff; font-style: normal; }

        
        .sb-label {
            padding: 18px 18px 5px;
            font-size: 0.62rem;
            font-weight: 700;
            letter-spacing: 0.09em;
            color: rgba(255,255,255,0.3);
            text-transform: uppercase;
            white-space: nowrap;
            overflow: hidden;
        }

        
        .sb-nav { list-style: none; padding: 0 10px; margin: 0 0 4px; }
        .sb-nav li a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            border-radius: 8px;
            color: rgba(255,255,255,0.6);
            text-decoration: none;
            font-size: 0.84rem;
            font-weight: 500;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            transition: background 0.15s, color 0.15s;
        }
        .sb-nav li a:hover { background: var(--sidebar-hover); color: #fff; }
        .sb-nav li a.active { background: var(--sidebar-active); color: #fff; }
        .sb-nav li a i { font-size: 1rem; width: 18px; text-align: center; flex-shrink: 0; }
        .sb-nav li a .nav-label { overflow: hidden; }

        
        #main-wrapper {
            margin-left: 64px;              
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.22s ease;
        }
        body.sb-open #main-wrapper { margin-left: var(--sidebar-w); }

        
        @media (max-width: 900px) {
            body.sb-open #main-wrapper { margin-left: 64px; }
        }

        
        #topbar {
            height: var(--topbar-h);
            background: #fff;
            box-shadow: 0 1px 6px rgba(0,0,0,0.06);
            display: flex;
            align-items: center;
            padding: 0 1.5rem;
            gap: 0.75rem;
            position: sticky;
            top: 0;
            z-index: 1030;
            flex-shrink: 0;
        }
        .topbar-toggle {
            border: none;
            background: none;
            width: 36px; height: 36px;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem;
            color: #666;
            cursor: pointer;
            transition: background 0.15s;
        }
        .topbar-toggle:hover { background: #f0f4ff; color: var(--accent); }

        .topbar-right {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .topbar-icon-btn {
            border: none; background: none;
            width: 38px; height: 38px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.05rem;
            color: #666;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s, color 0.15s;
            position: relative;
        }
        .topbar-icon-btn:hover { background: #f0f4ff; color: var(--accent); }
        .topbar-icon-btn .dot {
            position: absolute;
            top: 7px; right: 7px;
            width: 7px; height: 7px;
            background: #e74c3c;
            border-radius: 50%;
            border: 1.5px solid #fff;
        }
        .divider-v { width: 1px; height: 24px; background: #e8e8e8; margin: 0 6px; }

        .user-chip {
            display: flex; align-items: center; gap: 8px;
            padding: 4px 12px 4px 4px;
            border-radius: 30px;
            border: 1px solid #e8e8e8;
            cursor: pointer;
            text-decoration: none;
            color: #333;
            transition: background 0.15s, border-color 0.15s;
            max-width: 180px;
        }
        .user-chip:hover { background: #f5f7ff; border-color: #c5d0f5; }
        .user-avatar {
            width: 30px; height: 30px;
            border-radius: 50%;
            background: var(--accent);
            color: #fff;
            font-weight: 700;
            font-size: 0.78rem;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .user-chip .uname {
            font-size: 0.82rem;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .user-chip .chevron { font-size: 0.65rem; color: #aaa; flex-shrink: 0; }

        
        #page-content { flex: 1; padding: 1.75rem 1.5rem; }


        
        .card { border: none; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,0.06); overflow: hidden; }
        .card-header { border-radius: 12px 12px 0 0 !important; border-bottom: 1px solid #f0f0f0; }
    </style>
</head>
<body>

<?php if ($is_logged_in):
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $active = function(string $seg) use ($uri): string {
        return str_contains($uri, $seg) ? 'active' : '';
    };
    $is_admin_user = ($_SESSION['role'] ?? '') === 'admin';
    $initial = mb_strtoupper(mb_substr($_SESSION['full_name'] ?? 'U', 0, 1, 'UTF-8'), 'UTF-8');
?>


<nav id="sidebar">
    <a href="/crm/pages/dashboard.php" class="sb-logo">
        <div class="sb-logo-icon"><i class="bi bi-diagram-3-fill text-white"></i></div>
        <div class="sb-logo-text">Quản Lý <em>Khách Hàng</em></div>
    </a>

    <div class="sb-label">Menu</div>
    <ul class="sb-nav">
        <li>
            <a href="/crm/pages/dashboard.php" class="<?= str_contains($uri, 'dashboard') ? 'active' : '' ?>">
                <i class="bi bi-house-door-fill"></i>
                <span class="nav-label">Dashboard</span>
            </a>
        </li>
    </ul>

    <div class="sb-label">Quản lý</div>
    <ul class="sb-nav">
        <li>
            <a href="/crm/pages/customers/index.php" class="<?= str_contains($uri, '/customers/') ? 'active' : '' ?>">
                <i class="bi bi-people-fill"></i>
                <span class="nav-label">Khách hàng</span>
            </a>
        </li>
        <?php if ($is_admin_user): ?>
        <li>
            <a href="/crm/pages/customer_types/index.php" class="<?= str_contains($uri, 'customer_types') ? 'active' : '' ?>">
                <i class="bi bi-tags-fill"></i>
                <span class="nav-label">Loại khách hàng</span>
            </a>
        </li>
        <?php endif; ?>
        <li>
            <a href="/crm/pages/interactions/index.php" class="<?= str_contains($uri, 'interactions') ? 'active' : '' ?>">
                <i class="bi bi-chat-dots-fill"></i>
                <span class="nav-label">Tương tác</span>
            </a>
        </li>
        <li>
            <a href="/crm/pages/tasks/index.php" class="<?= str_contains($uri, '/tasks/') ? 'active' : '' ?>">
                <i class="bi bi-check2-square"></i>
                <span class="nav-label">Công việc</span>
            </a>
        </li>
        <?php if ($is_admin_user): ?>
        <li>
            <a href="/crm/pages/users/index.php" class="<?= str_contains($uri, 'users') ? 'active' : '' ?>">
                <i class="bi bi-person-badge-fill"></i>
                <span class="nav-label">Người dùng</span>
            </a>
        </li>
        <?php endif; ?>
    </ul>
</nav>


<div id="main-wrapper">

    
    <header id="topbar">
        <button class="topbar-toggle" id="sidebarToggle">
            <i class="bi bi-list"></i>
        </button>

        <div class="topbar-right">
            <button class="topbar-icon-btn" title="Thông báo">
                <i class="bi bi-bell-fill"></i>
                <span class="dot"></span>
            </button>
            <button class="topbar-icon-btn" title="Cài đặt">
                <i class="bi bi-gear-fill"></i>
            </button>
            <div class="divider-v"></div>
            <div class="dropdown">
                <button class="user-chip" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="user-avatar"><?= $initial ?></div>
                    <i class="bi bi-chevron-down chevron"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm mt-1">
                    <li class="px-3 py-2" style="font-size:.9rem;font-weight:700;color:#222">
                        <?= htmlspecialchars($_SESSION['full_name'] ?? 'User') ?>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <a class="dropdown-item text-danger" href="/crm/pages/logout.php"
                           style="font-size:.9rem;font-weight:700">
                            <i class="bi bi-box-arrow-right me-2"></i>Đăng xuất
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    
    <main id="page-content">

<?php endif; ?>

<?php if ($flash):
    $flash_type = htmlspecialchars($flash['type'] ?? 'info');
    $flash_msg  = htmlspecialchars($flash['msg']  ?? '');
?>
<div class="mb-3">
    <div id="flash-alert" class="alert alert-<?= $flash_type ?> alert-dismissible fade show shadow-sm rounded-3" role="alert">
        <?= $flash_msg ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
</div>
<script>
    setTimeout(function () {
        var el = document.getElementById('flash-alert');
        if (!el) return;
        el.classList.remove('show');
        setTimeout(function () { if (el && el.parentNode) el.parentNode.removeChild(el); }, 300);
    }, 4000);
</script>
<?php endif; ?>
