<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$conn = new mysqli('localhost', 'root', '', 'ue');

// Counts
$total_users = $conn->query("SELECT COUNT(*) as cnt FROM users")->fetch_assoc()['cnt'];
$total_agents = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'agent'")->fetch_assoc()['cnt'];
$total_shipments = $conn->query("SELECT COUNT(*) as cnt FROM shipments")->fetch_assoc()['cnt'];
$total_invoices = $conn->query("SELECT COUNT(*) as cnt FROM invoices")->fetch_assoc()['cnt'];

// Live shipments status
$status_counts = [];
$res = $conn->query("SELECT status, COUNT(*) as cnt FROM shipments GROUP BY status");
while($row = $res->fetch_assoc()) $status_counts[$row['status']] = $row['cnt'];

// Recent activity logs (mock)
$activities = [
    ['time' => date('Y-m-d H:i:s'), 'action' => 'Admin logged in'],
    ['time' => date('Y-m-d H:i:s', strtotime('-1 hour')), 'action' => 'Shipment SH-1002 status updated'],
    ['time' => date('Y-m-d H:i:s', strtotime('-3 hours')), 'action' => 'New user registered'],
];
?>

<div class="mb-6">
    <h1 class="text-3xl font-bold">Admin Dashboard</h1>
    <p class="text-gray-400">System overview & control tower</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
    <div class="glass-card stat-card"><div class="stat-number"><?php echo $total_users; ?></div><div class="text-sm">Total Users</div></div>
    <div class="glass-card stat-card"><div class="stat-number"><?php echo $total_agents; ?></div><div class="text-sm">Active Agents</div></div>
    <div class="glass-card stat-card"><div class="stat-number"><?php echo $total_shipments; ?></div><div class="text-sm">Total Shipments</div></div>
    <div class="glass-card stat-card"><div class="stat-number"><?php echo $total_invoices; ?></div><div class="text-sm">Invoices Generated</div></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">🚚 Live Shipment Status</h2>
        <?php foreach($status_counts as $status => $count): ?>
        <div class="flex justify-between py-2 border-b border-white/10">
            <span><?php echo $status; ?></span>
            <span class="font-semibold"><?php echo $count; ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">🔥 System Activity Logs</h2>
        <?php foreach($activities as $act): ?>
        <div class="flex justify-between py-2 border-b border-white/10 text-sm">
            <span><?php echo $act['action']; ?></span>
            <span class="text-gray-400"><?php echo $act['time']; ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>