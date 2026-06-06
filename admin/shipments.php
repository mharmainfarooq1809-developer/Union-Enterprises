<?php
// admin/shipments.php
require_once __DIR__ . '/admin_auth_check.php';
require_once __DIR__ . '/../includes/db.php'; // assuming this creates $conn

// Optional: allow admin to manually create an order (for testing)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['manual_order'])) {
    $tracking = 'TRK-' . time();
    $origin = $_POST['origin'];
    $destination = $_POST['destination'];
    $cargo = $_POST['cargo_type'];
    $container = $_POST['container_type'];
    $weight = $_POST['weight'];
    $qty = $_POST['quantity'];
    $method = $_POST['shipping_method'];
    $user_id = $_POST['client_id'];
    
    $order_id = 'ORD-' . date('Y') . '-' . rand(100,999);
    $stmt = $conn->prepare("INSERT INTO client_orders (order_id, user_id, origin_country, destination_country, cargo_type, container_type, weight, quantity, shipping_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending Review')");
    $stmt->bind_param("sissssdiis", $order_id, $user_id, $origin, $destination, $cargo, $container, $weight, $qty, $method);
    $stmt->execute();
    $new_id = $conn->insert_id;
    // Add timeline entry
    $conn->query("INSERT INTO order_timeline (order_id, status, description) VALUES ($new_id, 'Pending Review', 'Order created manually by admin')");
    header("Location: shipments.php?created=1");
    exit;
}

// Fetch all client orders with client name
$orders = $conn->query("
    SELECT co.*, u.name as client_name, u.company 
    FROM client_orders co
    JOIN users u ON co.user_id = u.id
    ORDER BY co.created_at DESC
");

// For manual order dropdown
$clients = $conn->query("SELECT id, name FROM users WHERE role = 'client'");
?>

<?php require_once 'includes/header.php'; ?>

<div class="page-title">
    <h1>📦 Shipment Orders</h1>
    <p>Manage and invoice client orders</p>
</div>

<?php if (isset($_GET['created'])): ?>
    <div class="alert-success">✅ Order created successfully. Now you can generate an invoice.</div>
<?php endif; ?>

<!-- Orders Table -->
<div class="glass-card">
    <h2><i class="fas fa-list"></i> All Client Orders</h2>
    <div class="overflow-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Client</th>
                    <th>Route</th>
                    <th>Cargo</th>
                    <th>Weight</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($order = $orders->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($order['order_id']); ?></td>
                    <td><?php echo htmlspecialchars($order['company'] ?: $order['client_name']); ?></td>
                    <td><?php echo $order['origin_country']; ?> → <?php echo $order['destination_country']; ?></td>
                    <td><?php echo $order['cargo_type']; ?></td>
                    <td><?php echo $order['weight']; ?> kg</td>
                    <td>
                        <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $order['status'])); ?>">
                            <?php echo $order['status']; ?>
                        </span>
                    </td>
                    <td><?php echo date('Y-m-d', strtotime($order['created_at'])); ?></td>
                    <td>
                        <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn-primary" style="padding: 6px 14px; font-size: 0.8rem;">
                            <i class="fas fa-eye"></i> View & Invoice
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($orders->num_rows === 0): ?>
                <tr><td colspan="8" class="text-center" style="padding: 40px;">No orders yet. Clients can place orders from the portal.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Optional: Manual order creation for admin (useful for testing / offline orders) -->
<div class="glass-card gold-border" style="margin-top: 20px;">
    <h2><i class="fas fa-plus-circle"></i> Manual Order (Admin Only)</h2>
    <form method="POST" class="two-columns" style="margin-top: 20px;">
        <div>
            <label>Origin Country</label>
            <input type="text" name="origin" required placeholder="e.g., China">
        </div>
        <div>
            <label>Destination Country</label>
            <input type="text" name="destination" required placeholder="e.g., Pakistan">
        </div>
        <div>
            <label>Cargo Type</label>
            <select name="cargo_type" required>
                <option>General Cargo</option>
                <option>Dangerous Goods</option>
                <option>Perishable</option>
            </select>
        </div>
        <div>
            <label>Container Type</label>
            <input type="text" name="container_type" placeholder="20ft / 40ft / etc.">
        </div>
        <div>
            <label>Weight (kg)</label>
            <input type="number" step="0.01" name="weight" required>
        </div>
        <div>
            <label>Quantity</label>
            <input type="number" name="quantity" value="1">
        </div>
        <div>
            <label>Shipping Method</label>
            <select name="shipping_method">
                <option>Sea Freight (FCL)</option>
                <option>Sea Freight (LCL)</option>
                <option>Air Freight</option>
            </select>
        </div>
        <div>
            <label>Select Client</label>
            <select name="client_id" required>
                <option value="">-- Choose --</option>
                <?php while($c = $clients->fetch_assoc()): ?>
                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="flex" style="align-items: flex-end;">
            <button type="submit" name="manual_order" class="btn-primary">📝 Create Order</button>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>