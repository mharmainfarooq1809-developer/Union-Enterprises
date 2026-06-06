<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Union Enterprises | Admin Control Tower</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
       * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    background: #0b0b0b;
    color: #ededed;
    line-height: 1.5;
}

/* ---------- SIDEBAR (fixed) ---------- */
.sidebar {
    width: 280px;
    position: fixed;
    left: 0;
    top: 0;
    bottom: 0;
    background: #0a0a0a;
    border-right: 1px solid rgba(255,255,255,0.06);
    z-index: 100;
    display: flex;
    flex-direction: column;
    transition: transform 0.2s ease;
}

.sidebar-header {
    padding: 28px 24px;
    border-bottom: 1px solid rgba(255,255,255,0.06);
}

.logo {
    font-size: 1.6rem;
    font-weight: 700;
    background: linear-gradient(135deg, #ffffff 0%, #d4af37 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    letter-spacing: -0.5px;
}

.logo-sub {
    font-size: 0.7rem;
    color: #888;
    margin-top: 6px;
    letter-spacing: 0.3px;
}

.sidebar-nav {
    flex: 1;
    padding: 20px 16px;
}

.nav-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 12px 16px;
    margin: 4px 0;
    border-radius: 12px;
    transition: all 0.2s;
    color: #aaa;
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 500;
}

.nav-item i {
    width: 24px;
    font-size: 1.1rem;
}

.nav-item:hover {
    background: rgba(255, 255, 255, 0.05);
    color: #fff;
}

.nav-item.active {
    background: rgba(212, 175, 55, 0.12);
    color: #d4af37;
    border-left: 3px solid #d4af37;
}

/* ---------- MAIN CONTENT ---------- */
.main-content {
    margin-left: 280px;
    min-height: 100vh;
    padding: 32px 40px;
    background: #0b0b0b;
}

/* ---------- TYPOGRAPHY & SPACING ---------- */
h1 {
    font-size: 1.9rem;
    font-weight: 600;
    letter-spacing: -0.3px;
    margin-bottom: 0.25rem;
}

h2 {
    font-size: 1.4rem;
    font-weight: 500;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 10px;
    border-left: 3px solid #d4af37;
    padding-left: 14px;
}

.page-title {
    margin-bottom: 28px;
}

.page-title p {
    color: #9ca3af;
    font-size: 0.9rem;
    margin-top: 6px;
}

/* ---------- CARDS (glassmorphism) ---------- */
.glass-card {
    background: rgba(20, 20, 20, 0.75);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.07);
    border-radius: 24px;
    padding: 24px;
    transition: all 0.25s ease;
    margin-bottom: 28px;
}

.glass-card:hover {
    background: rgba(25, 25, 25, 0.85);
    border-color: rgba(212, 175, 55, 0.3);
    transform: translateY(-2px);
}

.gold-border {
    border-top: 2px solid #d4af37;
}

/* ---------- GRID & LAYOUT ---------- */
.two-columns {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 28px;
}

@media (max-width: 900px) {
    .two-columns {
        grid-template-columns: 1fr;
    }
    .main-content {
        margin-left: 0;
        padding: 20px;
    }
}

/* ---------- INFO GRID (shipment details) ---------- */
.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 14px 24px;
    margin-top: 12px;
}

.info-grid div {
    font-size: 0.9rem;
    border-bottom: 1px dashed rgba(255,255,255,0.1);
    padding-bottom: 8px;
}

.label {
    color: #9ca3af;
    display: inline-block;
    width: 130px;
    font-weight: 450;
}

/* ---------- STATUS BADGES ---------- */
.status-badge {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 40px;
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

.status-pending-review, .status-documents-required {
    background: rgba(245, 158, 11, 0.15);
    color: #fbbf24;
    border: 1px solid rgba(245,158,11,0.3);
}

.status-approved, .status-in-processing, .status-shipment-booked {
    background: rgba(16, 185, 129, 0.15);
    color: #34d399;
    border: 1px solid rgba(16,185,129,0.3);
}

.status-in-transit {
    background: rgba(59, 130, 246, 0.15);
    color: #60a5fa;
}

.status-delivered {
    background: rgba(16, 185, 129, 0.25);
    color: #6ee7b7;
}

.status-cancelled {
    background: rgba(239, 68, 68, 0.15);
    color: #f87171;
}

/* ---------- BUTTONS ---------- */
.btn-primary {
    background: #d4af37;
    color: #0a0a0a;
    border: none;
    padding: 10px 24px;
    border-radius: 40px;
    font-weight: 600;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-primary:hover {
    background: #e6c65c;
    transform: scale(1.02);
    box-shadow: 0 4px 12px rgba(212,175,55,0.2);
}

.btn-secondary {
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.15);
    color: #ddd;
    padding: 8px 20px;
    border-radius: 40px;
    cursor: pointer;
    transition: 0.2s;
}

.btn-secondary:hover {
    background: rgba(255,255,255,0.15);
}

.btn-block {
    width: 100%;
    justify-content: center;
}

/* ---------- ALERTS & MESSAGES ---------- */
.alert-success {
    background: rgba(16, 185, 129, 0.12);
    border-left: 4px solid #10b981;
    padding: 14px 20px;
    border-radius: 12px;
    margin-bottom: 24px;
    font-size: 0.9rem;
    backdrop-filter: blur(4px);
}

.alert-warning {
    background: rgba(245, 158, 11, 0.12);
    border-left: 4px solid #f59e0b;
    padding: 14px 20px;
    border-radius: 12px;
    margin-bottom: 24px;
}

/* ---------- TIMELINE ---------- */
.timeline {
    margin-top: 16px;
}

.timeline-item {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    padding: 12px 0;
    border-bottom: 1px solid rgba(255,255,255,0.06);
    align-items: baseline;
}

.timeline-date {
    width: 100px;
    color: #9ca3af;
    font-size: 0.8rem;
}

.timeline-status {
    width: 150px;
    font-weight: 600;
    color: #d4af37;
}

.timeline-desc {
    flex: 1;
    color: #ccc;
    font-size: 0.85rem;
}

/* ---------- FORMS (for future use) ---------- */
input, select, textarea {
    background: #1a1a1a;
    border: 1px solid #2c2c2c;
    border-radius: 12px;
    padding: 10px 14px;
    color: white;
    font-family: inherit;
    transition: 0.2s;
}

input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: #d4af37;
    box-shadow: 0 0 0 2px rgba(212,175,55,0.2);
}

/* ---------- TABLES (invoices, users etc) ---------- */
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

/* ---------- UTILITIES ---------- */
.text-center { text-align: center; }
.mt-4 { margin-top: 1rem; }
.mb-4 { margin-bottom: 1rem; }
.flex { display: flex; gap: 12px; align-items: center; }

    </style>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-header">
        <div class="logo">Union Enterprises</div>
        <div class="logo-sub">Admin Control Tower</div>
    </div>
    <nav class="sidebar-nav">
        <a href="/ue/admin/index.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="/ue/admin/users.php" class="nav-item"><i class="fas fa-users"></i> User Management</a>
        <a href="/ue/admin/agents.php" class="nav-item"><i class="fas fa-user-tie"></i> Agent Management</a>
        <a href="/ue/admin/shipments.php" class="nav-item"><i class="fas fa-ship"></i> Shipment Management</a>
        <a href="/ue/admin/gd_management.php" class="nav-item"><i class="fas fa-file-alt"></i> GD Management</a>
        <a href="/ue/admin/invoices.php" class="nav-item"><i class="fas fa-file-invoice"></i> Invoice Management</a>
        <a href="/ue/admin/notifications.php" class="nav-item"><i class="fas fa-bell"></i> Notifications</a>
        <a href="/ue/admin/reports.php" class="nav-item"><i class="fas fa-chart-line"></i> Analytics</a>
        <a href="/ue/admin/settings.php" class="nav-item"><i class="fas fa-cog"></i> Settings</a>
        <a href="/ue/admin/logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</div>
<div class="main-content">