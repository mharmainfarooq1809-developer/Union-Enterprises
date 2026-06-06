<?php 
// dashboard.php - Enterprise Dashboard (logo now in sidebar)
require_once 'includes/auth_check.php';
require_once 'includes/header.php';

$conn = new mysqli('localhost', 'root', '', 'ue');
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// ---------- STATS (same as before) ----------
$total_shipments = $conn->query("SELECT COUNT(*) as cnt FROM client_orders WHERE user_id = $user_id")->fetch_assoc()['cnt'];
$active_orders = $conn->query("SELECT COUNT(*) as cnt FROM client_orders WHERE user_id = $user_id AND status NOT IN ('Delivered', 'Cancelled')")->fetch_assoc()['cnt'];
$logistics_invoices = $conn->query("SELECT COUNT(*) as cnt FROM order_invoices oi JOIN client_orders co ON oi.order_id = co.id WHERE co.user_id = $user_id")->fetch_assoc()['cnt'];
$export_invoices = $conn->query("SELECT COUNT(*) as cnt FROM export_invoices WHERE user_id = $user_id")->fetch_assoc()['cnt'];

// Status counts
$status_counts = [];
$status_res = $conn->query("SELECT status, COUNT(*) as cnt FROM client_orders WHERE user_id = $user_id GROUP BY status");
while ($row = $status_res->fetch_assoc()) $status_counts[$row['status']] = $row['cnt'];

// Active shipments
$active_shipments = $conn->query("SELECT id, order_id, origin_country, destination_country, status 
                                  FROM client_orders 
                                  WHERE user_id = $user_id AND status NOT IN ('Delivered', 'Cancelled')
                                  ORDER BY created_at DESC LIMIT 5");

// Combined recent invoices
$recent_invoices = [];
$log_inv = $conn->query("SELECT oi.invoice_id as number, oi.total_amount as amount, oi.status, oi.created_at, 'logistics' as type
                         FROM order_invoices oi JOIN client_orders co ON oi.order_id = co.id
                         WHERE co.user_id = $user_id ORDER BY oi.created_at DESC LIMIT 5");
while ($inv = $log_inv->fetch_assoc()) $recent_invoices[] = $inv;
$exp_inv = $conn->query("SELECT invoice_number as number, total_value as amount, 'Paid' as status, created_at, 'export' as type
                         FROM export_invoices WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5");
while ($inv = $exp_inv->fetch_assoc()) $recent_invoices[] = $inv;
usort($recent_invoices, function($a,$b){return strtotime($b['created_at'])-strtotime($a['created_at']);});
$recent_invoices = array_slice($recent_invoices,0,5);
?>

<div class="dashboard-container">
    <!-- Simple header (no logo) -->
    <div class="dashboard-header">
        <div>
            <h1>Welcome back, <?php echo htmlspecialchars($user_name); ?></h1>
            <p>Monitor your shipments, invoices and logistics operations.</p>
        </div>
        <a href="place_order.php" class="btn-new-order">+ New Order</a>
    </div>

    <!-- Stats cards (same as before) -->
    <div class="stats-grid">
        <div class="stat-card"><div><p class="stat-label">TOTAL SHIPMENTS</p><h2 class="stat-number"><?php echo $total_shipments; ?></h2></div><div class="stat-icon"><i class="fas fa-ship"></i></div></div>
        <div class="stat-card"><div><p class="stat-label">ACTIVE ORDERS</p><h2 class="stat-number"><?php echo $active_orders; ?></h2></div><div class="stat-icon"><i class="fas fa-truck"></i></div></div>
        <div class="stat-card"><div><p class="stat-label">LOGISTICS INVOICES</p><h2 class="stat-number"><?php echo $logistics_invoices; ?></h2></div><div class="stat-icon"><i class="fas fa-file-invoice"></i></div></div>
        <div class="stat-card"><div><p class="stat-label">FOB EXPORT INVOICES</p><h2 class="stat-number"><?php echo $export_invoices; ?></h2></div><div class="stat-icon"><i class="fas fa-file-export"></i></div></div>
    </div>

    <!-- Shipment Performance -->
    <div class="glass-card">
        <h2 class="section-title">📊 SHIPMENT PERFORMANCE</h2>
        <div class="status-grid">
            <div><span class="status-label">Pending Review</span><span class="status-value"><?php echo $status_counts['Pending Review'] ?? 0; ?></span></div>
            <div><span class="status-label">Approved</span><span class="status-value"><?php echo $status_counts['Approved'] ?? 0; ?></span></div>
            <div><span class="status-label">In Transit</span><span class="status-value"><?php echo $status_counts['In Transit'] ?? 0; ?></span></div>
            <div><span class="status-label">Delivered</span><span class="status-value"><?php echo $status_counts['Delivered'] ?? 0; ?></span></div>
        </div>
    </div>

    <!-- Two columns: Active Shipments + Recent Invoices -->
    <div class="two-columns">
        <div class="glass-card">
            <h2 class="section-title">📦 ACTIVE SHIPMENTS</h2>
            <?php if ($active_shipments->num_rows > 0): ?>
                <div class="table-wrapper">
                    <table class="data-table">
                        <thead><tr><th>Order ID</th><th>Route</th><th>Status</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php while($row = $active_shipments->fetch_assoc()): 
                                $status_class = strtolower(str_replace(' ', '-', $row['status'])); ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['order_id']); ?></td>
                                    <td><?php echo htmlspecialchars($row['origin_country']); ?> → <?php echo htmlspecialchars($row['destination_country']); ?></td>
                                    <td><span class="status-badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                                    <td><a href="view_invoice.php?order_id=<?php echo $row['id']; ?>" class="action-link">View →</a></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">No active shipments. <a href="place_order.php">Place your first order</a></div>
            <?php endif; ?>
        </div>

        <div class="glass-card">
            <h2 class="section-title">🧾 RECENT INVOICES</h2>
            <?php if (count($recent_invoices) > 0): ?>
                <div class="table-wrapper">
                    <table class="data-table">
                        <thead><tr><th>Invoice #</th><th>Amount</th><th>Type</th><th>Status</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php foreach($recent_invoices as $inv): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($inv['number']); ?></td>
                                    <td>$<?php echo number_format($inv['amount'],2); ?></td>
                                    <td><?php echo $inv['type'] == 'logistics' ? 'Logistics' : 'FOB Export'; ?></td>
                                    <td><span class="status-badge <?php echo strtolower($inv['status']); ?>"><?php echo htmlspecialchars($inv['status']); ?></span></td>
                                    <td><a href="invoice.php?<?php echo $inv['type']=='logistics'?'order_id':'export_id'; ?>=<?php echo urlencode($inv['number']); ?>" class="action-link">View →</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">No invoices yet.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick actions -->
    <div class="quick-actions">
        <a href="tracking.php" class="action-card"><i class="fas fa-search"></i> Track Shipment</a>
        <a href="place_order.php" class="action-card"><i class="fas fa-plus-circle"></i> Place New Order</a>
        <a href="fob_export.php" class="action-card"><i class="fas fa-file-invoice-dollar"></i> Generate FOB Invoice</a>
    </div>
</div>

<style>
/* Black & white theme – same as before but without the logo styles inside main header */
:root { --bg: #0a0a0a; --card: #111111; --card-hover: #181818; --border: #262626; --muted: #a1a1aa; }
.dashboard-container { max-width: 1400px; margin: 0 auto; padding: 0 24px; }
.dashboard-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; flex-wrap: wrap; }
.dashboard-header h1 { font-size: 2rem; font-weight: 700; margin-bottom: 0.25rem; }
.dashboard-header p { color: var(--muted); }
.btn-new-order { background: white; color: black; padding: 10px 22px; border-radius: 40px; font-weight: 600; text-decoration: none; transition: 0.2s; }
.btn-new-order:hover { opacity: 0.85; transform: translateY(-2px); }
.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 24px; margin-bottom: 40px; }
.stat-card { background: var(--card); border: 1px solid var(--border); border-radius: 20px; padding: 24px; display: flex; justify-content: space-between; align-items: center; transition: 0.2s; }
.stat-card:hover { background: var(--card-hover); transform: translateY(-3px); border-color: #3a3a3a; }
.stat-label { color: var(--muted); font-size: 0.7rem; letter-spacing: 1px; margin-bottom: 8px; }
.stat-number { font-size: 2.2rem; font-weight: 700; }
.stat-icon { width: 52px; height: 52px; background: white; color: black; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; }
.glass-card { background: var(--card); border: 1px solid var(--border); border-radius: 24px; padding: 28px; transition: 0.2s; margin-bottom: 32px; }
.glass-card:hover { background: var(--card-hover); border-color: #3a3a3a; }
.section-title { font-size: 1.3rem; font-weight: 600; margin-bottom: 20px; }
.status-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; text-align: center; }
.status-label { color: var(--muted); font-size: 0.85rem; }
.status-value { font-size: 1.8rem; font-weight: 700; display: block; margin-top: 6px; }
.table-wrapper { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table th { text-align: left; padding: 14px 8px; color: var(--muted); font-size: 0.7rem; text-transform: uppercase; border-bottom: 1px solid var(--border); }
.data-table td { padding: 14px 8px; border-bottom: 1px solid #1e1e1e; }
.data-table tr:hover td { background: #161616; }
.status-badge { display: inline-block; padding: 5px 12px; border-radius: 40px; font-size: 0.7rem; font-weight: 600; background: #1f1f1f; color: #ddd; }
.status-badge.delivered { background: #1a2a1a; color: #aaa; }
.status-badge.in-transit { background: #1a1a2a; color: #aaa; }
.status-badge.approved, .status-badge.processing { background: #2a2a1a; color: #ddd; }
.status-badge.pending-review { background: #222; color: #999; }
.status-badge.paid { background: #1a2a1a; color: #aaa; }
.status-badge.pending { background: #2a2a1a; color: #ddd; }
.action-link { color: white; text-decoration: none; font-size: 0.8rem; border-bottom: 1px solid transparent; }
.action-link:hover { border-bottom-color: white; }
.empty-state { text-align: center; padding: 40px; color: var(--muted); }
.empty-state a { color: white; }
.quick-actions { display: flex; flex-wrap: wrap; gap: 16px; margin-top: 16px; margin-bottom: 40px; }
.action-card { background: var(--card); border: 1px solid var(--border); border-radius: 40px; padding: 12px 24px; text-decoration: none; color: white; display: inline-flex; align-items: center; gap: 10px; transition: 0.2s; }
.action-card:hover { background: var(--card-hover); border-color: #3a3a3a; transform: translateY(-2px); }
.two-columns { display: grid; grid-template-columns: repeat(2, 1fr); gap: 28px; }
@media (max-width: 768px) { .stats-grid { gap: 16px; } .two-columns { grid-template-columns: 1fr; } .status-grid { grid-template-columns: repeat(2, 1fr); } .dashboard-header { flex-direction: column; align-items: flex-start; gap: 16px; } }
</style>

<?php require_once 'includes/footer.php'; ?>