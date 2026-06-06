<?php
// includes/header.php - Sidebar with Logo Image (larger) + "Client Portal" slogan
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Union Enterprises – Client Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: #0a0a0a;
            color: #ffffff;
        }
        /* SIDEBAR */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 280px;
            height: 100vh;
            background: #111111;
            border-right: 1px solid #262626;
            padding: 24px 20px;
            overflow-y: auto;
            z-index: 100;
        }
        .sidebar-logo {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid #262626;
        }
        .logo-image {
            width: 200px;
            height: 200px;
            object-fit: contain;
            margin-bottom: 5px;
        }
        .brand-slogan {
            font-size: 0.75rem;
            color: #a1a1aa;
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }
        .sidebar-nav {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 12px;
            color: #d4d4d8;
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.9rem;
        }
        .sidebar-nav a i {
            width: 24px;
            font-size: 1.1rem;
        }
        .sidebar-nav a:hover {
            background: #1f1f1f;
            color: white;
        }
        .sidebar-nav a.active {
            background: #1f1f1f;
            color: white;
            font-weight: 500;
        }
        /* MAIN CONTENT */
        .main-content {
            margin-left: 280px;
            padding: 24px 32px;
            min-height: 100vh;
        }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); transition: 0.3s; }
            .sidebar.mobile-open { transform: translateX(0); }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-logo">
            <img src="union enterprises.png" alt="Union Enterprises" class="logo-image">
            <div class="brand-slogan">Client Portal</div>
        </div>
        <div class="sidebar-nav">
            <a href="user_dashboard.php" <?php echo basename($_SERVER['PHP_SELF']) == 'user_dashboard.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="my_orders.php" <?php echo basename($_SERVER['PHP_SELF']) == 'my_orders.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-box"></i> My Orders
            </a>
            <a href="invoices.php" <?php echo basename($_SERVER['PHP_SELF']) == 'invoices.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-file-invoice"></i> Invoices
            </a>
            <a href="place_order.php" <?php echo basename($_SERVER['PHP_SELF']) == 'place_order.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-plus-circle"></i> New Order
            </a>
            <a href="tracking.php" <?php echo basename($_SERVER['PHP_SELF']) == 'tracking.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-map-marker-alt"></i> Tracking
            </a>
            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
    <div class="main-content">