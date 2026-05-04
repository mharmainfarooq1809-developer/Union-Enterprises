<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$conn = new mysqli('localhost', 'root', '', 'ue');
$completed_shipments = $conn->query("SELECT * FROM user_shipments WHERE user_id = $user_id AND status = 'Delivered' ORDER BY updated_at DESC");
$old_invoices = $conn->query("SELECT * FROM user_invoices WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 20");
$past_requests = $conn->query("SELECT * FROM shipment_requests WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 10");
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold">📜 Activity History</h1>
    <p class="text-gray-400">Completed shipments, past invoices, and requests.</p>
</div>

<div class="space-y-8">
    <!-- Completed Shipments -->
    <div class="glass-card p-6">
        <h2 class="text-xl font-semibold mb-4">✅ Completed Shipments</h2>
        <table class="data-table">
            <thead><tr><th>Tracking ID</th><th>Route</th><th>Delivered On</th></tr></thead>
            <tbody>
                <?php while($s = $completed_shipments->fetch_assoc()): ?>
                <tr><td><?php echo $s['tracking_id']; ?></td><td><?php echo $s['origin'] . ' → ' . $s['destination']; ?></td><td><?php echo $s['updated_at']; ?></td></tr>
                <?php endwhile; ?>
                <?php if($completed_shipments->num_rows == 0): ?><tr><td colspan="3" class="text-center">No completed shipments.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Old Invoices -->
    <div class="glass-card p-6">
        <h2 class="text-xl font-semibold mb-4">🧾 Past Invoices</h2>
        <table class="data-table">
            <thead><tr><th>Invoice #</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
                <?php while($inv = $old_invoices->fetch_assoc()): ?>
                <tr><td><?php echo $inv['invoice_number']; ?></td><td>$<?php echo number_format($inv['amount'], 2); ?></td><td><?php echo $inv['status']; ?></td><td><?php echo $inv['created_at']; ?></td></tr>
                <?php endwhile; ?>
                <?php if($old_invoices->num_rows == 0): ?><tr><td colspan="4" class="text-center">No invoices found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Past Shipment Requests -->
    <div class="glass-card p-6">
        <h2 class="text-xl font-semibold mb-4">📦 Past Shipment Requests</h2>
        <table class="data-table">
            <thead><tr><th>Goods</th><th>Destination</th><th>Quantity</th><th>Status</th><th>Submitted</th></tr></thead>
            <tbody>
                <?php while($r = $past_requests->fetch_assoc()): ?>
                <tr><td><?php echo htmlspecialchars($r['goods_description']); ?></td><td><?php echo $r['destination_city'] . ', ' . $r['destination_country']; ?></td><td><?php echo $r['quantity']; ?></td><td><span class="status-badge <?php echo $r['status']; ?>"><?php echo $r['status']; ?></span></td><td><?php echo $r['created_at']; ?></td></tr>
                <?php endwhile; ?>
                <?php if($past_requests->num_rows == 0): ?><tr><td colspan="5" class="text-center">No requests yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>