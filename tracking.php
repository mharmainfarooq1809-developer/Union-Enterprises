<?php
// tracking.php - Track orders using order_id
require_once 'includes/auth_check.php';
require_once 'includes/header.php';

$conn = new mysqli('localhost', 'root', '', 'ue');
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$tracking_id = isset($_GET['tracking_id']) ? trim($_GET['tracking_id']) : '';
$order = null;
$timeline = [];

if ($tracking_id) {
    // Find order by order_id (e.g., ORD-2026-001)
    $stmt = $conn->prepare("SELECT * FROM client_orders WHERE order_id = ? AND user_id = ?");
    $stmt->bind_param("si", $tracking_id, $user_id);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($order) {
        // Fetch timeline events
        $timeline_res = $conn->query("SELECT * FROM order_timeline WHERE order_id = {$order['id']} ORDER BY event_time ASC");
        while ($row = $timeline_res->fetch_assoc()) {
            $timeline[] = $row;
        }
    }
}
?>

<div class="dashboard-container">
    <!-- Header with back link -->
    <div class="dashboard-header">
        <div>
            <h1>Track Shipment</h1>
            <p>Enter your Order ID to see real‑time progress.</p>
        </div>
    </div>

    <!-- Search Form -->
    <div class="glass-card" style="margin-bottom: 32px;">
        <form method="GET" class="track-form">
            <input type="text" name="tracking_id" value="<?php echo htmlspecialchars($tracking_id); ?>" 
                   placeholder="e.g., ORD-2026-001" class="track-input">
            <button type="submit" class="track-btn">Track</button>
        </form>
    </div>

    <?php if ($order): ?>
        <!-- Shipment Details -->
        <div class="glass-card" style="margin-bottom: 32px;">
            <h2 class="section-title">Shipment Details</h2>
            <div class="shipment-grid">
                <div><span class="label">Order ID</span><span class="value"><?php echo htmlspecialchars($order['order_id']); ?></span></div>
                <div><span class="label">Origin</span><span class="value"><?php echo htmlspecialchars($order['origin_country']); ?></span></div>
                <div><span class="label">Destination</span><span class="value"><?php echo htmlspecialchars($order['destination_country']); ?></span></div>
                <div><span class="label">Cargo Type</span><span class="value"><?php echo htmlspecialchars($order['cargo_type']); ?></span></div>
                <div><span class="label">Weight (kg)</span><span class="value"><?php echo number_format($order['weight'], 2); ?></span></div>
                <div><span class="label">Shipping Method</span><span class="value"><?php echo htmlspecialchars($order['shipping_method']); ?></span></div>
                <div><span class="label">Current Status</span><span class="status-badge <?php echo strtolower(str_replace(' ', '-', $order['status'])); ?>"><?php echo htmlspecialchars($order['status']); ?></span></div>
                <div><span class="label">Order Date</span><span class="value"><?php echo date('d-m-Y H:i', strtotime($order['created_at'])); ?></span></div>
            </div>
        </div>

        <!-- Timeline -->
        <div class="glass-card">
            <h2 class="section-title">Shipment Timeline</h2>
            <?php if (count($timeline) > 0): ?>
                <div class="timeline">
                    <?php foreach ($timeline as $event): ?>
                        <div class="timeline-item">
                            <div class="timeline-date"><?php echo date('d-m-Y H:i', strtotime($event['event_time'])); ?></div>
                            <div class="timeline-status"><?php echo htmlspecialchars($event['status']); ?></div>
                            <div class="timeline-desc"><?php echo htmlspecialchars($event['description']); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">No timeline events yet.</div>
            <?php endif; ?>
        </div>
    <?php elseif ($tracking_id): ?>
        <div class="glass-card">
            <div class="empty-state">❌ No order found with ID: <?php echo htmlspecialchars($tracking_id); ?></div>
        </div>
    <?php endif; ?>
</div>

<style>
/* Black & white theme (matching dashboard) */
.dashboard-container {
    max-width: 1400px;
    margin: 0 auto;
}
.dashboard-header {
    margin-bottom: 32px;
}
.dashboard-header h1 {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 0.25rem;
}
.dashboard-header p {
    color: var(--muted);
}
.glass-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 24px;
    padding: 28px;
    transition: 0.2s;
}
.glass-card:hover {
    background: var(--card-hover);
    border-color: #3a3a3a;
}
.section-title {
    font-size: 1.3rem;
    font-weight: 600;
    margin-bottom: 20px;
}
.track-form {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
}
.track-input {
    flex: 1;
    padding: 14px 20px;
    background: #1a1a1a;
    border: 1px solid var(--border);
    border-radius: 40px;
    color: white;
    font-size: 0.9rem;
}
.track-input:focus {
    outline: none;
    border-color: white;
}
.track-btn {
    background: white;
    color: black;
    padding: 14px 28px;
    border-radius: 40px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    transition: 0.2s;
}
.track-btn:hover {
    opacity: 0.85;
    transform: translateY(-2px);
}
.shipment-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
}
.shipment-grid > div {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid var(--border);
}
.label {
    color: var(--muted);
    font-weight: 500;
}
.value {
    font-weight: 500;
}
.status-badge {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 40px;
    font-size: 0.75rem;
    font-weight: 600;
    background: #1f1f1f;
    color: #ddd;
}
.status-badge.delivered { background: #1a2a1a; color: #aaa; }
.status-badge.in-transit { background: #1a1a2a; color: #aaa; }
.status-badge.approved, .status-badge.processing { background: #2a2a1a; color: #ddd; }
.status-badge.pending-review { background: #222; color: #999; }
.timeline {
    display: flex;
    flex-direction: column;
    gap: 20px;
}
.timeline-item {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    padding: 16px;
    background: #1a1a1a;
    border-radius: 16px;
    border-left: 3px solid white;
}
.timeline-date {
    min-width: 160px;
    font-weight: 500;
    color: var(--muted);
}
.timeline-status {
    min-width: 140px;
    font-weight: 600;
}
.timeline-desc {
    flex: 1;
}
.empty-state {
    text-align: center;
    padding: 40px;
    color: var(--muted);
}
</style>

<?php require_once 'includes/footer.php'; ?>