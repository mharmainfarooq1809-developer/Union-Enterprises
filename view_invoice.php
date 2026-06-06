<?php
// view_invoice.php - Unified order/invoice view (shows order + invoices)
require_once 'includes/auth_check.php';
require_once 'includes/header.php';
require_once 'includes/db.php';

$conn = new mysqli('localhost', 'root', '', 'ue');
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$export_id = isset($_GET['export_id']) ? (int)$_GET['export_id'] : 0;
$type = isset($_GET['type']) ? $_GET['type'] : 'logistics';

$order = null;
$logistics_invoice = null;
$export_invoice = null;
$items = null;
$is_export = false;

// Fetch order (if order_id provided)
if ($order_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM client_orders WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$order) {
        die("<div class='text-center py-12'><div class='text-5xl mb-3'>❌</div><p>Order not found or access denied.</p></div>");
    }
    
    // Fetch logistics invoice for this order
    $logistics_invoice = $conn->query("SELECT * FROM order_invoices WHERE order_id = $order_id")->fetch_assoc();
    if ($logistics_invoice) {
        $items = $conn->query("SELECT * FROM invoice_items WHERE invoice_id = {$logistics_invoice['id']}");
    }
    
    // Fetch FOB export invoice linked to this order
    $user_name = $conn->query("SELECT name FROM users WHERE id = $user_id")->fetch_assoc()['name'] ?? '';
    $stmt = $conn->prepare("SELECT * FROM export_invoices WHERE order_reference = ? OR (user_id = ?) OR (order_reference IS NULL AND LOWER(client_name) = LOWER(?)) ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("sis", $order['order_id'], $user_id, $user_name);
    $stmt->execute();
    $export_invoice = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
// Direct export invoice view (by export_id)
elseif ($type === 'export' && $export_id > 0) {
    $is_export = true;
    $stmt = $conn->prepare("SELECT * FROM export_invoices WHERE id = ? AND (user_id = ? OR client_name = (SELECT name FROM users WHERE id = ?))");
    $stmt->bind_param("iii", $export_id, $user_id, $user_id);
    $stmt->execute();
    $export_invoice = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$export_invoice) {
        die("<div class='text-center py-12'><div class='text-5xl mb-3'>❌</div><p>Export invoice not found or access denied.</p></div>");
    }
    // Try to find linked order
    if (!empty($export_invoice['order_reference'])) {
        $order = $conn->query("SELECT * FROM client_orders WHERE order_id = '{$export_invoice['order_reference']}' AND user_id = $user_id")->fetch_assoc();
    }
}
else {
    die("<div class='text-center py-12'><div class='text-5xl mb-3'>⚠️</div><p>Invalid request.</p></div>");
}

function formatMoney($amount) { return '$' . number_format($amount, 2); }
function numberToWordsSimple($num) {
    $num = floor($num);
    if ($num == 0) return 'Zero Dollars Only';
    $units = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine'];
    $teens = ['Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    $tens = ['', 'Ten', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    $words = '';
    if ($num >= 1000) { $words .= $units[floor($num/1000)] . ' Thousand '; $num %= 1000; }
    if ($num >= 100) { $words .= $units[floor($num/100)] . ' Hundred '; $num %= 100; }
    if ($num > 0) {
        if ($num < 10) $words .= $units[$num];
        elseif ($num < 20) $words .= $teens[$num-11];
        else { $words .= $tens[floor($num/10)]; if ($num%10) $words .= '-' . $units[$num%10]; }
    }
    return trim($words) . ' Dollars Only';
}

$logistics_pdf = null;
$logistics_pdf_exists = false;
$export_pdf = null;
$export_pdf_exists = false;

if ($logistics_invoice) {
    $logistics_pdf = "exports/invoices/" . $logistics_invoice['invoice_id'] . ".pdf";
    $logistics_pdf_exists = file_exists(__DIR__ . '/../' . $logistics_pdf);
}
if ($export_invoice) {
    $export_pdf = !empty($export_invoice['pdf_path']) ? $export_invoice['pdf_path'] : "exports/export_invoices/" . $export_invoice['invoice_number'] . ".pdf";
    $export_pdf_exists = file_exists(__DIR__ . '/../' . $export_pdf);
}
?>

<div class="mb-6 flex justify-between items-center">
    <div>
        <h1 class="text-3xl font-bold">📋 Order & Invoice Details</h1>
        <?php if ($order): ?>
            <p class="text-gray-400">Order ID: <?php echo htmlspecialchars($order['order_id']); ?> | Status: <span class="<?php echo $order['status'] === 'Delivered' ? 'text-green-400' : 'text-yellow-400'; ?>"><?php echo htmlspecialchars($order['status']); ?></span></p>
        <?php endif; ?>
    </div>
    <div class="flex gap-2">
        <?php if ($logistics_pdf_exists): ?>
            <a href="<?php echo htmlspecialchars($logistics_pdf); ?>" target="_blank" class="btn-primary" style="background:#d4af37; color:#1a2c3e;">📄 Logistics PDF</a>
        <?php endif; ?>
        <?php if ($export_pdf_exists): ?>
            <a href="<?php echo htmlspecialchars($export_pdf); ?>" target="_blank" class="btn-primary" style="background:#d4af37; color:#1a2c3e;">📄 FOB Export PDF</a>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Left Column: Order Information -->
    <div class="glass-card p-6">
        <h2 class="text-xl font-bold mb-4">🚢 Shipment Details</h2>
        <div class="space-y-3">
            <div class="flex justify-between border-b border-white/10 pb-2">
                <span class="text-gray-400">Origin:</span>
                <span class="font-medium"><?php echo htmlspecialchars($order['origin_country'] ?? 'N/A'); ?></span>
            </div>
            <div class="flex justify-between border-b border-white/10 pb-2">
                <span class="text-gray-400">Destination:</span>
                <span class="font-medium"><?php echo htmlspecialchars($order['destination_country'] ?? 'N/A'); ?></span>
            </div>
            <div class="flex justify-between border-b border-white/10 pb-2">
                <span class="text-gray-400">Cargo Type:</span>
                <span class="font-medium"><?php echo htmlspecialchars($order['cargo_type'] ?? 'N/A'); ?></span>
            </div>
            <div class="flex justify-between border-b border-white/10 pb-2">
                <span class="text-gray-400">Container Type:</span>
                <span class="font-medium"><?php echo htmlspecialchars($order['container_type'] ?? 'N/A'); ?></span>
            </div>
            <div class="flex justify-between border-b border-white/10 pb-2">
                <span class="text-gray-400">Weight (kg):</span>
                <span class="font-medium"><?php echo number_format($order['weight'] ?? 0, 2); ?></span>
            </div>
            <div class="flex justify-between border-b border-white/10 pb-2">
                <span class="text-gray-400">Quantity:</span>
                <span class="font-medium"><?php echo $order['quantity'] ?? 0; ?></span>
            </div>
            <div class="flex justify-between border-b border-white/10 pb-2">
                <span class="text-gray-400">Shipping Method:</span>
                <span class="font-medium"><?php echo htmlspecialchars($order['shipping_method'] ?? 'N/A'); ?></span>
            </div>
            <div class="flex justify-between pt-2">
                <span class="text-gray-400">Order Date:</span>
                <span class="font-medium"><?php echo date('d-m-Y H:i', strtotime($order['created_at'])); ?></span>
            </div>
        </div>
    </div>

    <!-- Right Column: Logistics Invoice (if exists) -->
    <div class="glass-card p-6">
        <h2 class="text-xl font-bold mb-4">🧾 Logistics Invoice</h2>
        <?php if ($logistics_invoice): ?>
            <div class="space-y-3">
                <div class="flex justify-between border-b border-white/10 pb-2">
                    <span class="text-gray-400">Invoice #:</span>
                    <span class="font-medium"><?php echo htmlspecialchars($logistics_invoice['invoice_id']); ?></span>
                </div>
                <div class="flex justify-between border-b border-white/10 pb-2">
                    <span class="text-gray-400">Total Amount:</span>
                    <span class="font-medium"><?php echo formatMoney($logistics_invoice['total_amount']); ?></span>
                </div>
                <div class="flex justify-between border-b border-white/10 pb-2">
                    <span class="text-gray-400">Status:</span>
                    <span class="font-medium <?php echo $logistics_invoice['status'] === 'Paid' ? 'text-green-400' : 'text-red-400'; ?>"><?php echo htmlspecialchars($logistics_invoice['status']); ?></span>
                </div>
                <div class="flex justify-between border-b border-white/10 pb-2">
                    <span class="text-gray-400">Date:</span>
                    <span class="font-medium"><?php echo date('d-m-Y', strtotime($logistics_invoice['created_at'])); ?></span>
                </div>
                <?php if ($logistics_invoice['status'] !== 'Paid'): ?>
                    <form method="POST" class="mt-4">
                        <button type="submit" name="pay_now" class="btn-primary w-full">💳 Pay Now (Simulate)</button>
                    </form>
                <?php else: ?>
                    <div class="mt-4 text-green-400 text-center">✓ Invoice paid</div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-8 text-gray-400">
                <div class="text-4xl mb-2">📄</div>
                <p>No logistics invoice generated yet.</p>
                <p class="text-sm mt-2">Invoice will appear once clearing agent processes the order.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- FOB Export Invoice Section (if exists) -->
<?php if ($export_invoice): ?>
<div class="glass-card p-6 mt-6">
    <h2 class="text-xl font-bold mb-4">🚢 FOB Export Commercial Invoice</h2>
    <div class="invoice-box" style="font-family: Arial, sans-serif; color: #000;">
        <!-- Header -->
        <div style="display: flex; justify-content: space-between; border-bottom: 2px solid #000; padding-bottom: 15px; margin-bottom: 20px;">
            <div>
                <h2 style="margin:0">UNION ENTERPRISES</h2>
                <p style="margin:2px 0; font-size:12px;">Global Trade & Logistics</p>
                <p style="margin:2px 0; font-size:11px;">Karachi, Pakistan</p>
            </div>
            <div style="text-align:right">
                <h1 style="margin:0; font-size:24px;">COMMERCIAL INVOICE</h1>
                <p style="margin:2px 0;"><strong>Invoice #:</strong> <?php echo htmlspecialchars($export_invoice['invoice_number']); ?></p>
                <p style="margin:2px 0;"><strong>Date:</strong> <?php echo date('F d, Y', strtotime($export_invoice['created_at'])); ?></p>
            </div>
        </div>
        <div style="background:#f9f9f9; padding:12px; margin-bottom:15px; border-left:4px solid #000;">
            <strong>For Account and Risk of Messrs:</strong> <?php echo htmlspecialchars($export_invoice['client_name']); ?>
        </div>
        <div style="background:#f9f9f9; padding:8px 12px; margin-bottom:15px; border-left:3px solid #000; display:flex; gap:20px; flex-wrap:wrap; font-size:12px;">
            <div><strong>Origin:</strong> <?php echo htmlspecialchars($export_invoice['origin_country'] ?? 'N/A'); ?></div>
            <div><strong>Destination:</strong> <?php echo htmlspecialchars($export_invoice['destination_country'] ?? 'N/A'); ?></div>
            <div><strong>Shipping Method:</strong> <?php echo htmlspecialchars($export_invoice['shipping_method'] ?? 'N/A'); ?></div>
            <div><strong>Container No:</strong> <?php echo htmlspecialchars($export_invoice['container_no'] ?? 'N/A'); ?></div>
        </div>
        <table style="width:100%; border-collapse:collapse; margin:15px 0; border:1px solid #000;">
            <thead><tr style="background:#f2f2f2;"><th style="border:1px solid #000; padding:8px;">HS Code</th><th style="border:1px solid #000; padding:8px;">Cartons</th><th style="border:1px solid #000; padding:8px;">Pieces</th><th style="border:1px solid #000; padding:8px;">Sets</th><th style="border:1px solid #000; padding:8px;">Pairs</th><th style="border:1px solid #000; padding:8px;">Quantity</th></tr></thead>
            <tbody><tr><td style="border:1px solid #000; padding:8px;"><?php echo htmlspecialchars($export_invoice['hs_code'] ?: 'N/A'); ?></td>
            <td style="border:1px solid #000; padding:8px; text-align:center;"><?php echo $export_invoice['cartons']; ?></td>
            <td style="border:1px solid #000; padding:8px; text-align:center;"><?php echo $export_invoice['pieces']; ?></td>
            <td style="border:1px solid #000; padding:8px; text-align:center;"><?php echo $export_invoice['sets']; ?></td>
            <td style="border:1px solid #000; padding:8px; text-align:center;"><?php echo $export_invoice['pairs']; ?></td>
            <td style="border:1px solid #000; padding:8px; text-align:center;"><?php echo number_format($export_invoice['quantity'],2); ?></td></tr></tbody>
        </table>
        <table style="width:100%; border-collapse:collapse; margin:15px 0; border:1px solid #000;">
            <thead><tr style="background:#f2f2f2;"><th style="border:1px solid #000; padding:8px;">Item-wise Description</th><th style="border:1px solid #000; padding:8px;">Packages</th><th style="border:1px solid #000; padding:8px;">Gross Weight (KG)</th><th style="border:1px solid #000; padding:8px;">Net Weight (KG)</th></tr></thead>
            <tbody><tr><td style="border:1px solid #000; padding:8px;"><?php echo nl2br(htmlspecialchars($export_invoice['item_detail'])); ?></td>
            <td style="border:1px solid #000; padding:8px;"><?php echo htmlspecialchars($export_invoice['packages'] ?: 'N/A'); ?></td>
            <td style="border:1px solid #000; padding:8px; text-align:center;"><?php echo number_format($export_invoice['gross_weight'],2); ?></td>
            <td style="border:1px solid #000; padding:8px; text-align:center;"><?php echo number_format($export_invoice['net_weight'],2); ?></td></tr></tbody>
        </table>
        <div style="margin-top:20px; text-align:right;">
            <table style="width:320px; margin-left:auto;">
                <tr><td style="border:none; padding:5px 0;"><strong>Total Value (USD):</strong></td><td style="text-align:right;">$ <?php echo number_format($export_invoice['total_value'],2); ?></td></tr>
                <tr><td style="border:none; padding:5px 0;"><strong>Discount (USD):</strong></td><td style="text-align:right;">$ <?php echo number_format($export_invoice['discount'],2); ?></td></tr>
                <tr style="border-top:1px solid #000;"><td style="border:none; padding:5px 0;"><strong>FOB Karachi Pakistan:</strong></td><td style="text-align:right;"><strong>$ <?php echo number_format($export_invoice['fob_amount'],2); ?></strong></td></tr>
            </table>
        </div>
        <div style="background:#f9f9f9; padding:12px; margin:20px 0; border:1px solid #ddd;">
            <strong>Amount in Words:</strong> <?php echo numberToWordsSimple($export_invoice['fob_amount']); ?>
        </div>
        <div style="margin-top:30px; text-align:center; font-size:10px; border-top:1px solid #ddd; padding-top:15px;">
            <p>This invoice is issued for export purposes only</p>
            <p>Goods shipped on FOB Karachi Pakistan basis</p>
            <p>E&OE | Payment Terms: 100% before shipment</p>
        </div>
        <div style="margin-top:40px; display:flex; justify-content:space-between; padding:0 20px;">
            <div style="width:240px; border-top:1px solid #000; text-align:center; padding-top:8px;">Authorized Signatory</div>
            <div style="width:240px; border-top:1px solid #000; text-align:center; padding-top:8px;">For Union Enterprises</div>
        </div>
        <div style="margin-top:30px; padding:15px; background:#e6f7ec; border-left:4px solid #2b7e3a; color:#1a5a2a; text-align:center; border-radius:8px;">
            ✅ <strong>Commercial Invoice Generated Successfully.</strong> Awaiting Shipment Processing.
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Timeline -->
<div class="glass-card p-6 mt-6">
    <h2 class="text-xl font-bold mb-4">⏱️ Order Timeline</h2>
    <div class="space-y-3">
        <?php
        $timeline = $conn->query("SELECT * FROM order_timeline WHERE order_id = $order_id ORDER BY event_time ASC");
        if ($timeline && $timeline->num_rows > 0):
            while ($event = $timeline->fetch_assoc()):
        ?>
        <div class="flex items-start gap-3 pb-3 border-b border-white/10">
            <div class="w-24 text-sm text-gray-400"><?php echo date('d-m H:i', strtotime($event['event_time'])); ?></div>
            <div class="flex-1">
                <span class="font-medium"><?php echo htmlspecialchars($event['status']); ?></span>
                <p class="text-sm text-gray-400"><?php echo htmlspecialchars($event['description']); ?></p>
            </div>
        </div>
        <?php endwhile; else: ?>
        <div class="text-center text-gray-400">No timeline events yet.</div>
        <?php endif; ?>
    </div>
</div>

<?php
// Handle payment simulation (only for logistics invoice)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_now']) && $logistics_invoice && $logistics_invoice['status'] !== 'Paid') {
    $conn->query("UPDATE order_invoices SET status = 'Paid' WHERE id = {$logistics_invoice['id']}");
    $conn->query("UPDATE client_orders SET status = 'In Processing' WHERE id = $order_id");
    $conn->query("INSERT INTO order_timeline (order_id, status, description) VALUES ($order_id, 'In Processing', 'Payment received and shipment processing started')");
    echo '<div class="mt-4 bg-green-600/20 text-green-400 p-4 rounded-lg">✅ Payment received! Shipment processing will start soon.</div>';
    // Refresh page to avoid resubmission
    echo '<meta http-equiv="refresh" content="2">';
}
?>

<style>
.glass-card {
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 20px;
}
.btn-primary {
    display: inline-block;
    padding: 10px 20px;
    background: #d4af37;
    color: #1a2c3e;
    border-radius: 40px;
    text-decoration: none;
    font-weight: bold;
    transition: 0.2s;
}
.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 0 15px rgba(212,175,55,0.4);
}
</style>

<?php require_once 'includes/footer.php'; ?>