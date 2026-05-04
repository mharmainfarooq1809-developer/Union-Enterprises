<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Union Enterprises | Client Portal</title>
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

        /* ----- SIDEBAR (BLACK STRUCTURE) ----- */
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
            display: block;
            background: linear-gradient(135deg, #ffffff, #d4af37);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .logo-sub {
            font-size: 0.7rem;
            opacity: 0.5;
            margin-top: 4px;
        }
        .sidebar-nav {
            flex: 1;
            padding: 20px 12px;
        }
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

        /* ----- MAIN CONTENT (WHITE/CARDS) ----- */
        .main-content {
            margin-left: 280px;
            min-height: 100vh;
            padding: 24px 32px;
        }

        /* ----- GLASS CARD (UPGRADED) ----- */
        .glass-card {
            background: rgba(255, 255, 255, 0.04);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 20px;
            transition: all 0.3s ease;
        }
        .glass-card:hover {
            background: rgba(255, 255, 255, 0.06);
            transform: translateY(-2px);
        }

        /* ----- DATA TABLE (INDUSTRY STYLE) ----- */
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

        /* ----- STATUS BADGES (ENTERPRISE PALETTE) ----- */
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 500;
            text-transform: capitalize;
        }
        .status-badge.created { background: rgba(59,130,246,0.15); color: #60a5fa; }
        .status-badge.processing { background: rgba(245,158,11,0.15); color: #fbbf24; }
        .status-badge.in-weboc { background: rgba(139,92,246,0.15); color: #a78bfa; }
        .status-badge.cleared { background: rgba(16,185,129,0.15); color: #34d399; }
        .status-badge.delivered { background: rgba(107,114,128,0.15); color: #9ca3af; }
        .status-badge.pending { background: rgba(239,68,68,0.15); color: #f87171; }
        .status-badge.paid { background: rgba(16,185,129,0.15); color: #34d399; }
        .status-badge.generated { background: rgba(59,130,246,0.15); color: #60a5fa; }

        /* ----- QUICK STATS CARDS ----- */
        .stat-card {
            text-align: center;
            padding: 20px;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #d4af37;
            margin: 8px 0;
        }
        .stat-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #a1a1a1;
        }

        /* ----- BUTTONS ----- */
        .btn-primary {
            background: #d4af37;
            color: #0b0b0b;
            padding: 8px 20px;
            border-radius: 40px;
            font-weight: 600;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-primary:hover {
            background: #f3e5ab;
            transform: scale(1.02);
        }

        /* ----- EMPTY STATE ----- */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #a1a1a1;
        }
        .empty-state i { font-size: 2.5rem; margin-bottom: 12px; opacity: 0.5; }

        /* ----- LOADING SKELETON ----- */
        .skeleton {
            background: linear-gradient(90deg, rgba(255,255,255,0.03) 25%, rgba(255,255,255,0.08) 50%, rgba(255,255,255,0.03) 75%);
            background-size: 200% 100%;
            animation: shimmer 1.2s infinite;
            border-radius: 8px;
        }
        @keyframes shimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); transition: transform 0.3s; }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <span class="logo">Union Enterprises</span>
            <div class="logo-sub">Client Portal</div>
        </div>
        <nav class="sidebar-nav">
            <a href="user_dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'user_dashboard.php' ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="tracking.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'tracking.php' ? 'active' : ''; ?>"><i class="fas fa-map-marker-alt"></i> Track Shipment</a>
            <a href="invoices.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'invoices.php' ? 'active' : ''; ?>"><i class="fas fa-file-invoice"></i> Invoices</a>
            <a href="request_shipment.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'request_shipment.php' ? 'active' : ''; ?>"><i class="fas fa-plus-circle"></i> Request Shipment</a>
            <a href="notifications.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'notifications.php' ? 'active' : ''; ?>"><i class="fas fa-bell"></i> Notifications</a>
            <a href="profile.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>"><i class="fas fa-user"></i> Profile</a>
            <a href="history.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'history.php' ? 'active' : ''; ?>"><i class="fas fa-history"></i> Activity History</a>
            <a href="logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </nav>
    </div>
    <div class="main-content">