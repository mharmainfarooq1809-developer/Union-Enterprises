<?php
// my_orders.php - Client order listing (enterprise black/white theme)
require_once 'includes/auth_check.php';
require_once 'includes/header.php';
require_once 'includes/db.php';

$conn = new mysqli('localhost', 'root', '', 'ue');
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Fetch all orders for logged-in user
$stmt = $conn->prepare("SELECT co.*, oi.invoice_id as logistics_invoice, oi.status as logistics_status
                         FROM client_orders co
                         LEFT JOIN order_invoices oi ON co.id = oi.order_id
                         WHERE co.user_id = ?
                         ORDER BY co.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders = $stmt->get_result();
$stmt->close();

// Helper: Get FOB export invoice for an order (by order_reference or client_name)
function get_fob_invoice($conn, $order_id, $client_name, $user_id) {
    // Try by order_reference first
    $stmt = $conn->prepare("SELECT invoice_number, pdf_path FROM export_invoices WHERE order_reference = ? LIMIT 1");
    $stmt->bind_param("s", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $stmt->close();
        return $row;
    }
    $stmt->close();
    
    // Then by user_id
    $stmt = $conn->prepare("SELECT invoice_number, pdf_path FROM export_invoices WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $stmt->close();
        return $row;
    }
    $stmt->close();
    
    // Finally by matching client_name (case-insensitive)
    $stmt = $conn->prepare("SELECT invoice_number, pdf_path FROM export_invoices WHERE LOWER(client_name) = LOWER(?) ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("s", $client_name);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row;
}

// Helper: status badge class (grayscale)
function get_status_class($status) {
    switch ($status) {
        case 'Pending Review': return 'status-pending';
        case 'Approved': return 'status-approved';
        case 'In Processing': return 'status-processing';
        case 'In Transit': return 'status-transit';
        case 'Delivered': return 'status-delivered';
        case 'Cancelled': return 'status-cancelled';
        default: return 'status-default';
    }
}
?>

<div class="dashboard-container">
    <div class="dashboard-header">
        <div>
            <h1 class="text-3xl font-bold">📦 My Orders</h1>
            <p class="text-gray-400">Track and manage all your shipments.</p>
        </div>
        <a href="place_order.php" class="btn-white">+ New Order</a>
    </div>

    <div class="glass-card">
        <?php if ($orders->num_rows > 0): ?>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Origin → Destination</th>
                            <th>Cargo Type</th>
                            <th>Status</th>
                            <th>Logistics Invoice</th>
                            <th>FOB Export Invoice</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $orders->fetch_assoc()): 
                            $fob = get_fob_invoice($conn, $row['order_id'], $row['client_name'] ?? '', $user_id);
                            $logistics_exists = !empty($row['logistics_invoice']);
                            $logistics_pdf = $logistics_exists ? "exports/invoices/" . $row['logistics_invoice'] . ".pdf" : null;
                            $logistics_pdf_exists = $logistics_pdf && file_exists(__DIR__ . '/../' . $logistics_pdf);
                            $export_pdf = $fob ? (!empty($fob['pdf_path']) ? $fob['pdf_path'] : "exports/export_invoices/" . $fob['invoice_number'] . ".pdf") : null;
                            $export_exists = $export_pdf && file_exists(__DIR__ . '/../' . $export_pdf);
                        ?>
                        <tr>
                            <td class="order-id"><?php echo htmlspecialchars($row['order_id']); ?></td>
                            <td><?php echo htmlspecialchars($row['origin_country']); ?> → <?php echo htmlspecialchars($row['destination_country']); ?></td>
                            <td><?php echo htmlspecialchars($row['cargo_type']); ?></td>
                            <td><span class="status-badge <?php echo get_status_class($row['status']); ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                            <td>
                                <?php if ($logistics_exists && $logistics_pdf_exists): ?>
                                    <a href="<?php echo $logistics_pdf; ?>" target="_blank" class="action-link">📄 Invoice</a>
                                <?php elseif ($logistics_exists): ?>
                                    <span class="text-gray-500">PDF missing</span>
                                <?php else: ?>
                                    <span class="text-gray-500">Not issued</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($fob && $export_exists): ?>
                                    <a href="<?php echo $export_pdf; ?>" target="_blank" class="action-link">📄 FOB Invoice</a>
                                <?php elseif ($fob): ?>
                                    <span class="text-gray-500">PDF missing</span>
                                <?php else: ?>
                                    <span class="text-gray-500">Not generated</span>
                                <?php endif; ?>
                            </td>
                            <td><a href="invoice.php?order_id=<?php echo $row['id']; ?>" class="action-link">View Order →</a></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No orders found.</p>
                <a href="place_order.php" class="btn-white mt-3">Place your first order</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
/* Enterprise theme overrides (matching dashboard) */
.dashboard-container { max-width: 1400px; margin: 0 auto; padding: 0 24px; }
.dashboard-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; flex-wrap: wrap; }
.btn-white { background: white; color: black; padding: 8px 20px; border-radius: 40px; text-decoration: none; font-weight: 600; transition: 0.2s; display: inline-block; }
.btn-white:hover { opacity: 0.85; transform: translateY(-2px); }
.glass-card { background: #111111; border: 1px solid #262626; border-radius: 20px; padding: 28px; transition: 0.2s; margin-bottom: 32px; }
.glass-card:hover { background: #181818; border-color: #3a3a3a; }
.text-gray-400 { color: #a1a1aa; }
.text-gray-500 { color: #71717a; }
.text-3xl { font-size: 1.875rem; font-weight: 700; }
.font-bold { font-weight: 700; }
.table-wrapper { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table th { text-align: left; padding: 14px 12px; color: #a1a1aa; font-size: 0.7rem; text-transform: uppercase; border-bottom: 1px solid #262626; }
.data-table td { padding: 14px 12px; border-bottom: 1px solid #1e1e1e; vertical-align: middle; }
.data-table tr:hover td { background: #161616; }
.order-id { font-family: monospace; font-weight: 500; }
.status-badge { display: inline-block; padding: 4px 12px; border-radius: 40px; font-size: 0.7rem; font-weight: 600; background: #1f1f1f; color: #ddd; }
.status-pending { background: #2a2a1a; color: #fbbf24; }
.status-approved { background: #1a2a2a; color: #60a5fa; }
.status-processing { background: #2a1a2a; color: #c084fc; }
.status-transit { background: #1a2a3a; color: #38bdf8; }
.status-delivered { background: #1a2a1a; color: #4ade80; }
.status-cancelled { background: #2a1a1a; color: #f87171; }
.status-default { background: #1f1f1f; color: #a1a1aa; }
.action-link { color: white; text-decoration: none; border-bottom: 1px solid transparent; font-size: 0.85rem; }
.action-link:hover { border-bottom-color: white; }
.empty-state { text-align: center; padding: 40px; color: #a1a1aa; }
.mt-3 { margin-top: 12px; }
@media (max-width: 768px) { .dashboard-header { flex-direction: column; align-items: flex-start; gap: 16px; } .data-table th, .data-table td { padding: 10px 8px; } }
</style>

<?php require_once 'includes/footer.php'; ?>