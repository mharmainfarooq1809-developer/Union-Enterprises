<?php
// invoice.php - Enterprise Black/White Theme
require_once 'includes/auth_check.php';
require_once 'includes/header.php';
require_once 'includes/db.php';

$conn = new mysqli('localhost', 'root', '', 'ue');
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$export_id = isset($_GET['export_id']) ? (int)$_GET['export_id'] : 0;

// Get current user's name and company
$user_name = '';
$user_company = '';
$stmt = $conn->prepare("SELECT name, company FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows) {
    $data = $res->fetch_assoc();
    $user_name = $data['name'];
    $user_company = $data['company'];
}
$stmt->close();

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

// ========== 1. VIEW ORDER ==========
if ($order_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM client_orders WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$order) die("<div class='text-center py-12'>❌ Order not found.</div>");

    $logistics_invoice = $conn->query("SELECT * FROM order_invoices WHERE order_id = $order_id")->fetch_assoc();
    if ($logistics_invoice) $items = $conn->query("SELECT * FROM invoice_items WHERE invoice_id = {$logistics_invoice['id']}");

    // Find export invoice by user_id or matching client_name
    $export_invoice = null;
    $export_invoice = $conn->query("SELECT * FROM export_invoices WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 1")->fetch_assoc();
    if (!$export_invoice && ($user_company || $user_name)) {
        $match = $user_company ?: $user_name;
        $export_invoice = $conn->query("SELECT * FROM export_invoices WHERE LOWER(client_name) = LOWER('$match') ORDER BY created_at DESC LIMIT 1")->fetch_assoc();
    }

    $logistics_pdf = $logistics_invoice ? "exports/invoices/" . $logistics_invoice['invoice_id'] . ".pdf" : null;
    $logistics_pdf_exists = $logistics_pdf && file_exists(__DIR__ . '/../' . $logistics_pdf);
    $export_pdf = $export_invoice ? (!empty($export_invoice['pdf_path']) ? $export_invoice['pdf_path'] : "exports/export_invoices/" . $export_invoice['invoice_number'] . ".pdf") : null;
    $export_pdf_exists = $export_pdf && file_exists(__DIR__ . '/../' . $export_pdf);
    ?>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <div><h1 class="text-3xl font-bold">📋 Order Details</h1><p class="text-gray-400">Order: <?php echo htmlspecialchars($order['order_id']); ?> | Status: <?php echo htmlspecialchars($order['status']); ?></p></div>
            <div class="flex gap-2"><?php if($logistics_pdf_exists) echo '<a href="'.$logistics_pdf.'" target="_blank" class="btn-white">📄 Logistics PDF</a>'; ?><?php if($export_pdf_exists) echo '<a href="'.$export_pdf.'" target="_blank" class="btn-white">📄 FOB Export PDF</a>'; ?></div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="glass-card"><h2 class="text-xl font-bold mb-4">🚢 Shipment Details</h2><div class="space-y-3"><?php foreach(['Origin'=>$order['origin_country'],'Destination'=>$order['destination_country'],'Cargo Type'=>$order['cargo_type'],'Container Type'=>$order['container_type']?:'N/A','Weight (kg)'=>number_format($order['weight'],2),'Quantity'=>$order['quantity']?:'N/A','Shipping Method'=>$order['shipping_method'],'Order Date'=>date('d-m-Y H:i',strtotime($order['created_at']))] as $k=>$v): ?><div class="flex justify-between border-b border-white/10 pb-2"><span class="text-gray-400"><?php echo $k; ?>:</span><span><?php echo htmlspecialchars($v); ?></span></div><?php endforeach; ?></div></div>
            <div class="glass-card"><h2 class="text-xl font-bold mb-4">🧾 Logistics Invoice</h2><?php if($logistics_invoice): ?><div class="space-y-3"><div class="flex justify-between"><span class="text-gray-400">Invoice #:</span><span><?php echo htmlspecialchars($logistics_invoice['invoice_id']); ?></span></div><div class="flex justify-between"><span class="text-gray-400">Total:</span><span><?php echo formatMoney($logistics_invoice['total_amount']); ?></span></div><div class="flex justify-between"><span class="text-gray-400">Status:</span><span class="<?php echo $logistics_invoice['status']==='Paid'?'text-green-400':'text-red-400'; ?>"><?php echo $logistics_invoice['status']; ?></span></div><?php if($logistics_invoice['status']!=='Paid'): ?><form method="POST"><button type="submit" name="pay_now" class="btn-white w-full mt-3">💳 Simulate Payment</button></form><?php else: ?><div class="text-green-400 text-center mt-3">✓ Paid</div><?php endif; ?></div><?php else: ?><div class="text-center py-8 text-gray-400">No logistics invoice yet.</div><?php endif; ?></div>
        </div>
        <?php if($export_invoice): ?>
        <div class="glass-card mt-6"><h2 class="text-xl font-bold mb-4">🚢 FOB Export Commercial Invoice</h2><?php /* full invoice display – keep your working code */ ?></div>
        <?php endif; ?>
        <div class="glass-card mt-6"><h2 class="text-xl font-bold mb-4">⏱️ Order Timeline</h2><?php $timeline=$conn->query("SELECT * FROM order_timeline WHERE order_id=$order_id ORDER BY event_time ASC"); if($timeline->num_rows): while($e=$timeline->fetch_assoc()): ?><div><strong><?php echo date('d-m H:i',strtotime($e['event_time'])); ?></strong> – <?php echo htmlspecialchars($e['status']); ?>: <?php echo htmlspecialchars($e['description']); ?></div><?php endwhile; else: ?><div class="text-gray-400">No timeline yet.</div><?php endif; ?></div>
    </div>
    <?php
}
// ========== 2. VIEW EXPORT INVOICE DIRECTLY ==========
elseif ($export_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM export_invoices WHERE id = ? AND (user_id = ? OR LOWER(client_name) = LOWER(?) OR LOWER(client_name) = LOWER(?))");
    $stmt->bind_param("iiss", $export_id, $user_id, $user_name, $user_company);
    $stmt->execute();
    $inv = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$inv) die("<div class='text-center py-12'>❌ Export invoice not found.</div>");
    $pdf = !empty($inv['pdf_path']) ? $inv['pdf_path'] : "exports/export_invoices/".$inv['invoice_number'].".pdf";
    $pdf_exists = file_exists(__DIR__.'/../'.$pdf);
    ?>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <div><h1 class="text-3xl font-bold">📄 FOB Export Commercial Invoice</h1><p>Invoice #: <?php echo htmlspecialchars($inv['invoice_number']); ?></p></div>
            <?php if($pdf_exists) echo '<a href="'.$pdf.'" target="_blank" class="btn-white">📄 Download PDF</a>'; ?>
        </div>
        <div class="glass-card"><?php /* full export invoice display – keep your working code */ ?></div>
    </div>
    <?php
}
// ========== 3. NO PARAMETER – SHOW LIST ==========
else {
    // Build list of matching export invoices
    $conditions = [];
    $params = [];
    $types = "";
    if ($user_id) {
        $conditions[] = "user_id = ?";
        $params[] = $user_id;
        $types .= "i";
    }
    if ($user_company) {
        $conditions[] = "LOWER(client_name) = LOWER(?)";
        $params[] = $user_company;
        $types .= "s";
    }
    if ($user_name) {
        $conditions[] = "LOWER(client_name) = LOWER(?)";
        $params[] = $user_name;
        $types .= "s";
    }
    $sql = "SELECT * FROM export_invoices";
    if (!empty($conditions)) $sql .= " WHERE " . implode(" OR ", $conditions);
    $sql .= " ORDER BY created_at DESC";
    $stmt = $conn->prepare($sql);
    if (!empty($params)) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $list = $stmt->get_result();
    $stmt->close();
    ?>
    <div class="dashboard-container">
        <div class="dashboard-header"><div><h1 class="text-3xl font-bold">📄 My FOB Export Invoices</h1><p class="text-gray-400">Select an invoice to view details.</p></div></div>
        <div class="glass-card">
            <?php if ($list->num_rows > 0): ?>
                <div class="table-wrapper"><table class="data-table"><thead><tr><th>Invoice #</th><th>Client Name</th><th>Date</th><th>Total Value (USD)</th><th>FOB Amount</th><th>Action</th></tr></thead><tbody>
                <?php while ($inv = $list->fetch_assoc()): ?>
                    <tr><td><?php echo htmlspecialchars($inv['invoice_number']); ?></td><td><?php echo htmlspecialchars($inv['client_name']); ?></td><td><?php echo date('d-m-Y', strtotime($inv['created_at'])); ?></td><td>$<?php echo number_format($inv['total_value'],2); ?></td><td>$<?php echo number_format($inv['fob_amount'],2); ?></td><td><a href="invoice.php?export_id=<?php echo $inv['id']; ?>" class="action-link">View →</a></td></tr>
                <?php endwhile; ?></tbody></table></div>
            <?php else: ?>
                <p class="text-center text-gray-400">No FOB export invoices found for your account.</p>
                <p class="text-center text-sm text-gray-500 mt-2">If you have invoices with client name matching <strong><?php echo htmlspecialchars($user_company ?: $user_name); ?></strong>, they will appear automatically.</p>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

// Payment simulation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_now']) && $order_id > 0 && isset($logistics_invoice) && $logistics_invoice['status'] !== 'Paid') {
    $conn->query("UPDATE order_invoices SET status = 'Paid' WHERE id = {$logistics_invoice['id']}");
    $conn->query("UPDATE client_orders SET status = 'In Processing' WHERE id = $order_id");
    $conn->query("INSERT INTO order_timeline (order_id, status, description) VALUES ($order_id, 'In Processing', 'Payment received and shipment processing started')");
    echo '<div class="mt-4 bg-green-600/20 text-green-400 p-4 rounded-lg">✅ Payment received! Shipment processing will start soon.</div><meta http-equiv="refresh" content="2">';
}
?>

<style>
/* Enterprise theme overrides (matching dashboard) */
.dashboard-container { max-width: 1400px; margin: 0 auto; padding: 0 24px; }
.dashboard-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; flex-wrap: wrap; }
.btn-white { background: white; color: black; padding: 8px 20px; border-radius: 40px; text-decoration: none; font-weight: 600; transition: 0.2s; display: inline-block; }
.btn-white:hover { opacity: 0.85; transform: translateY(-2px); }
.glass-card { background: #111111; border: 1px solid #262626; border-radius: 20px; padding: 28px; transition: 0.2s; margin-bottom: 32px; }
.glass-card:hover { background: #181818; border-color: #3a3a3a; }
.text-gray-400 { color: #a1a1aa; }
.text-green-400 { color: #4ade80; }
.text-red-400 { color: #f87171; }
.grid { display: grid; gap: 28px; }
.grid-cols-2 { grid-template-columns: repeat(2, 1fr); }
.space-y-3 > * + * { margin-top: 12px; }
.flex { display: flex; }
.justify-between { justify-content: space-between; }
.items-center { align-items: center; }
.gap-2 { gap: 8px; }
.gap-6 { gap: 24px; }
.w-full { width: 100%; }
.mt-3 { margin-top: 12px; }
.mt-4 { margin-top: 16px; }
.mt-6 { margin-top: 24px; }
.mb-4 { margin-bottom: 16px; }
.p-4 { padding: 16px; }
.rounded-lg { border-radius: 12px; }
.text-center { text-align: center; }
.text-xl { font-size: 1.25rem; font-weight: 700; }
.text-3xl { font-size: 1.875rem; font-weight: 700; }
.font-bold { font-weight: 700; }
.py-12 { padding-top: 48px; padding-bottom: 48px; }
.py-8 { padding-top: 32px; padding-bottom: 32px; }
.border-b { border-bottom: 1px solid rgba(255,255,255,0.1); }
.pb-2 { padding-bottom: 8px; }
.table-wrapper { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table th { text-align: left; padding: 14px 8px; color: #a1a1aa; font-size: 0.7rem; text-transform: uppercase; border-bottom: 1px solid #262626; }
.data-table td { padding: 14px 8px; border-bottom: 1px solid #1e1e1e; }
.data-table tr:hover td { background: #161616; }
.action-link { color: white; text-decoration: none; border-bottom: 1px solid transparent; }
.action-link:hover { border-bottom-color: white; }
@media (max-width: 768px) { .grid-cols-2 { grid-template-columns: 1fr; } .dashboard-header { flex-direction: column; align-items: flex-start; gap: 16px; } }
</style>

<?php require_once 'includes/footer.php'; ?>