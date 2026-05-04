<?php require_once 'includes/auth_check.php'; ?>
<?php require_once 'includes/header.php'; ?>

<?php
$conn = new mysqli('localhost', 'root', '', 'ue');

// Create invoice
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_invoice'])) {
    $user_id = $_POST['user_id'];
    $shipment_id = $_POST['shipment_id'];
    $amount = $_POST['amount'];
    $invoice_number = 'INV-' . date('Ymd') . '-' . rand(100,999);
    $stmt = $conn->prepare("INSERT INTO invoices (user_id, shipment_id, invoice_number, amount, status) VALUES (?, ?, ?, ?, 'Pending')");
    $stmt->bind_param("iisd", $user_id, $shipment_id, $invoice_number, $amount);
    $stmt->execute();
    header("Location: invoices.php");
    exit;
}

// Update status
if (isset($_GET['update_status'])) {
    $id = $_GET['id'];
    $status = $_GET['status'];
    $conn->prepare("UPDATE invoices SET status = ? WHERE id = ?")->bind_param("si", $status, $id)->execute();
    header("Location: invoices.php");
    exit;
}

$invoices = $conn->query("SELECT i.*, u.name as client_name FROM invoices i LEFT JOIN users u ON i.user_id = u.id ORDER BY i.id DESC");
$users = $conn->query("SELECT id, name FROM users WHERE role = 'client'");
$shipments = $conn->query("SELECT id, tracking_id FROM shipments");
?>

<div class="mb-6"><h1 class="text-3xl font-bold">🧾 Invoice Management</h1><p class="text-gray-400">Create and manage invoices</p></div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">➕ Create New Invoice</h2>
        <form method="POST" class="space-y-4">
            <select name="user_id" required class="w-full bg-white/10 border border-white/20 rounded-lg p-3">
                <option value="">Select Client</option>
                <?php while($u = $users->fetch_assoc()): ?>
                <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['name']); ?></option>
                <?php endwhile; ?>
            </select>
            <select name="shipment_id" required class="w-full bg-white/10 border border-white/20 rounded-lg p-3">
                <option value="">Select Shipment</option>
                <?php while($s = $shipments->fetch_assoc()): ?>
                <option value="<?php echo $s['id']; ?>"><?php echo $s['tracking_id']; ?></option>
                <?php endwhile; ?>
            </select>
            <input type="number" step="0.01" name="amount" placeholder="Amount (USD)" class="w-full bg-white/10 border border-white/20 rounded-lg p-3" required>
            <button type="submit" name="create_invoice" class="btn-primary w-full">Generate Invoice</button>
        </form>
    </div>

    <div class="glass-card">
        <h2 class="text-xl font-semibold mb-4">📋 Existing Invoices</h2>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>#</th><th>Client</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php while($inv = $invoices->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $inv['invoice_number']; ?></td>
                        <td><?php echo htmlspecialchars($inv['client_name']); ?></td>
                        <td>$<?php echo number_format($inv['amount'],2); ?></td>
                        <td><span class="status-badge <?php echo strtolower($inv['status']); ?>"><?php echo $inv['status']; ?></span></td>
                        <td>
                            <a href="?update_status=1&id=<?php echo $inv['id']; ?>&status=Paid" class="btn-primary text-sm px-3 py-1">Mark Paid</a>
                            <a href="#" onclick="alert('Download PDF (simulated)')" class="btn-primary text-sm px-3 py-1 bg-white/10 hover:bg-white/20">PDF</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>