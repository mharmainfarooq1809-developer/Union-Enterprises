<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$conn = new mysqli('localhost', 'root', '', 'ue');

// Shipments per day (last 7 days)
$daily = $conn->query("SELECT DATE(created_at) as date, COUNT(*) as count FROM shipments WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY DATE(created_at)");
// Agent performance
$agent_perf = $conn->query("SELECT u.name, COUNT(s.id) as completed FROM users u LEFT JOIN shipments s ON u.id = s.assigned_agent_id AND s.status = 'Delivered' WHERE u.role = 'agent' GROUP BY u.id");
// Most active clients
$active_clients = $conn->query("SELECT u.name, COUNT(s.id) as total FROM users u LEFT JOIN shipments s ON u.id = s.user_id WHERE u.role = 'client' GROUP BY u.id ORDER BY total DESC LIMIT 5");
?>

<div class="mb-6"><h1 class="text-3xl font-bold">📈 Analytics & Reports</h1><p class="text-gray-400">Business intelligence dashboard</p></div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">📊 Shipments per Day (Last 7 days)</h2>
        <?php while($row = $daily->fetch_assoc()): ?>
        <div class="flex justify-between py-2 border-b border-white/10">
            <span><?php echo $row['date']; ?></span>
            <span class="font-bold text-union-gold"><?php echo $row['count']; ?></span>
        </div>
        <?php endwhile; ?>
    </div>

    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">🏆 Agent Performance (Completed Deliveries)</h2>
        <?php while($agent = $agent_perf->fetch_assoc()): ?>
        <div class="flex justify-between py-2 border-b border-white/10">
            <span><?php echo htmlspecialchars($agent['name']); ?></span>
            <span><?php echo $agent['completed']; ?> shipments</span>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<div class="glass-card">
    <h2 class="text-xl font-semibold mb-4">⭐ Most Active Clients</h2>
    <table class="data-table">
        <thead><tr><th>Client Name</th><th>Total Shipments</th></tr></thead>
        <tbody>
            <?php while($c = $active_clients->fetch_assoc()): ?>
            <tr><td><?php echo htmlspecialchars($c['name']); ?></td><td><?php echo $c['total']; ?></td></tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>