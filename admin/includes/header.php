<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Union Enterprises | Admin Control Tower</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #0b0b0b;
            color: #ffffff;
        }
        .sidebar {
            width: 280px;
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            background: #0a0a0a;
            border-right: 1px solid rgba(255,255,255,0.08);
            z-index: 100;
            display: flex;
            flex-direction: column;
        }
        .sidebar-header {
            padding: 24px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #ffffff, #d4af37);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .logo-sub { font-size: 0.7rem; opacity: 0.5; margin-top: 4px; }
        .sidebar-nav { flex: 1; padding: 20px 12px; }
        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            margin: 4px 0;
            border-radius: 12px;
            transition: all 0.2s;
            color: #a1a1a1;
            text-decoration: none;
            font-size: 0.9rem;
        }
        .nav-item i { width: 24px; }
        .nav-item:hover, .nav-item.active {
            background: rgba(255,255,255,0.05);
            color: white;
        }
        .nav-item.active { border-left: 3px solid #d4af37; }
        .main-content {
            margin-left: 280px;
            min-height: 100vh;
            padding: 24px 32px;
        }
        .glass-card {
            background: rgba(255,255,255,0.04);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 20px;
            padding: 20px;
            transition: all 0.3s ease;
        }
        .glass-card:hover {
            background: rgba(255,255,255,0.06);
            transform: translateY(-2px);
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th {
            text-align: left;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #a1a1a1;
            padding: 12px 8px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .data-table td {
            padding: 14px 8px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            font-size: 0.85rem;
        }
        .data-table tr:hover td {
            background: rgba(255,255,255,0.02);
        }
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 500;
        }
        .status-badge.active { background: rgba(16,185,129,0.15); color: #34d399; }
        .status-badge.blocked { background: rgba(239,68,68,0.15); color: #f87171; }
        .status-badge.pending { background: rgba(245,158,11,0.15); color: #fbbf24; }
        .status-badge.approved { background: rgba(16,185,129,0.15); color: #34d399; }
        .btn-primary {
            background: #d4af37;
            color: #0b0b0b;
            padding: 8px 16px;
            border-radius: 40px;
            font-weight: 500;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-primary:hover { background: #f3e5ab; transform: scale(1.02); }
        .btn-danger { background: #ef4444; color: white; }
        .btn-danger:hover { background: #dc2626; }
        .btn-warning { background: #f59e0b; color: black; }
        .empty-state { text-align: center; padding: 40px 20px; color: #a1a1a1; }
        .stat-card { text-align: center; }
        .stat-number { font-size: 2rem; font-weight: 700; color: #d4af37; }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); transition: transform 0.3s; }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-header">
        <div class="logo">Union Enterprises</div>
        <div class="logo-sub">Admin Control Tower</div>
    </div>
    <nav class="sidebar-nav">
        <a href="index.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="users.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>"><i class="fas fa-users"></i> User Management</a>
        <a href="agents.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'agents.php' ? 'active' : ''; ?>"><i class="fas fa-user-tie"></i> Agent Management</a>
        <a href="shipments.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'shipments.php' ? 'active' : ''; ?>"><i class="fas fa-ship"></i> Shipment Management</a>
        <a href="gd_management.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'gd_management.php' ? 'active' : ''; ?>"><i class="fas fa-file-alt"></i> GD Management</a>
        <a href="invoices.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'invoices.php' ? 'active' : ''; ?>"><i class="fas fa-file-invoice"></i> Invoice Management</a>
        <a href="notifications.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'notifications.php' ? 'active' : ''; ?>"><i class="fas fa-bell"></i> Notifications</a>
        <a href="reports.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>"><i class="fas fa-chart-line"></i> Analytics & Reports</a>
        <a href="settings.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>"><i class="fas fa-cog"></i> System Settings</a>
        <a href="logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</div>
<div class="main-content">