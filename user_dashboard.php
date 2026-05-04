<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'ue';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// ---------- 1. Active shipments (prepared + only needed columns) ----------
$stmt = $conn->prepare("SELECT tracking_id, origin, destination, status, created_at 
                        FROM user_shipments 
                        WHERE user_id = ? AND status NOT IN ('Delivered') 
                        ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$active_shipments = $stmt->get_result();

// ---------- 2. Recent invoices ----------
$stmt = $conn->prepare("SELECT id, invoice_number, amount, status, created_at 
                        FROM user_invoices 
                        WHERE user_id = ? 
                        ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_invoices = $stmt->get_result();

// ---------- 3. Unread notifications count ----------
$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM user_notifications WHERE user_id = ? AND is_read = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notif_count = $stmt->get_result()->fetch_assoc()['cnt'];

// ---------- 4. Shipment status summary ----------
$stmt = $conn->prepare("SELECT status, COUNT(*) as cnt FROM user_shipments WHERE user_id = ? GROUP BY status");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$summary = $stmt->get_result();

$status_counts = [];
while ($row = $summary->fetch_assoc()) {
    $status_counts[$row['status']] = $row['cnt'];
}
$total_shipments = array_sum($status_counts);

// ---------- 5. Trend indicators (mock for demo – you can replace with real weekly diff) ----------
$shipment_trend = '+12%';   // would come from DB comparison
$notif_trend = '+3 new';
$invoice_trend = '↓ 2 this month';
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold">Welcome back, <?php echo htmlspecialchars($user_name); ?> 👋</h1>
    <p class="text-gray-400">Here's what's happening with your shipments today.</p>
</div>

<!-- Quick Stats with trend indicators (enterprise feel) -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
    <div class="glass-card stat-card">
        <div class="stat-number"><?php echo $total_shipments; ?></div>
        <div class="stat-label">Total Shipments</div>
        <div class="text-xs text-green-400 mt-1">↑ <?php echo $shipment_trend; ?></div>
    </div>
    <div class="glass-card stat-card">
        <div class="stat-number"><?php echo $notif_count; ?></div>
        <div class="stat-label">Unread Notifications</div>
        <div class="text-xs text-yellow-400 mt-1"><?php echo $notif_trend; ?></div>
    </div>
    <div class="glass-card stat-card">
        <div class="stat-number"><?php echo $recent_invoices->num_rows; ?></div>
        <div class="stat-label">Recent Invoices</div>
        <div class="text-xs text-red-400 mt-1"><?php echo $invoice_trend; ?></div>
    </div>
    <div class="glass-card stat-card">
        <div class="stat-number"><?php echo $active_shipments->num_rows; ?></div>
        <div class="stat-label">Active Shipments</div>
        <div class="text-xs text-blue-400 mt-1">In transit / processing</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Active Shipments Table -->
    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">📦 Active Shipments</h2>
        <?php if ($active_shipments->num_rows > 0): ?>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr><th>Tracking ID</th><th>Route</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php while ($ship = $active_shipments->fetch_assoc()): 
                        $status_class = strtolower(str_replace(' ', '-', $ship['status']));
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ship['tracking_id']); ?></td>
                        <td><?php echo htmlspecialchars($ship['origin']) . ' → ' . htmlspecialchars($ship['destination']); ?></td>
                        <td><span class="status-badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($ship['status']); ?></span></td>
                        <td><a href="tracking.php?tracking_id=<?php echo urlencode($ship['tracking_id']); ?>" class="text-union-gold text-sm hover:underline">Track →</a></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-box-open"></i>
            <p>No active shipments</p>
            <a href="request_shipment.php" class="btn-primary inline-block mt-3 text-sm">Request a Shipment</a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Recent Invoices Table -->
    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">🧾 Recent Invoices</h2>
        <?php if ($recent_invoices->num_rows > 0): ?>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr><th>Invoice #</th><th>Amount</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php while ($inv = $recent_invoices->fetch_assoc()): 
                        $status_class = strtolower($inv['status']);
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($inv['invoice_number']); ?></td>
                        <td>$<?php echo number_format($inv['amount'], 2); ?></td>
                        <td><span class="status-badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($inv['status']); ?></span></td>
                        <td><a href="invoices.php?id=<?php echo $inv['id']; ?>" class="text-union-gold text-sm hover:underline">View →</a></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-receipt"></i>
            <p>No invoices yet</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quick Action Buttons -->
<div class="mt-8 grid grid-cols-1 sm:grid-cols-2 gap-4 max-w-md">
    <a href="tracking.php" class="glass-card text-center p-4 hover:bg-white/10 transition flex items-center justify-center gap-2">
        <i class="fas fa-search"></i> Track Shipment
    </a>
    <a href="request_shipment.php" class="glass-card text-center p-4 hover:bg-white/10 transition flex items-center justify-center gap-2">
        <i class="fas fa-plus-circle"></i> Request New Shipment
    </a>
</div>

<!-- Loading skeleton simulation (shown first time, then removed by small JS) -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Optional: remove loading state if you add a skeleton loader.
    // Currently we show data directly because all queries are fast.
    // For slower queries, you would add a skeleton before fetch.
    console.log('Dashboard ready');
});
</script>

<?php require_once 'includes/footer.php'; ?>