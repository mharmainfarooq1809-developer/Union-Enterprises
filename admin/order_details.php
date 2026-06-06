<?php
// admin/order_details.php - UPDATED with FOB Karachi Export Invoice Generator
require_once __DIR__ . '/admin_auth_check.php';

$conn = new mysqli('localhost', 'root', '', 'ue');
$order_id = (int)$_GET['id'];

// Fetch order + client data
$order = $conn->query("
    SELECT co.*, u.name as client_name, u.email as client_email, u.company
    FROM client_orders co
    JOIN users u ON co.user_id = u.id
    WHERE co.id = $order_id
")->fetch_assoc();

if (!$order) {
    die("<div class='alert alert-error'>Order not found.</div>");
}

// Check if regular invoice already exists for this order
$existing_invoice = $conn->query("SELECT * FROM invoices WHERE order_id = $order_id")->fetch_assoc();

// Handle Auto Approve & Generate Regular Invoice (unchanged logic)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['auto_approve_invoice']) && !$existing_invoice) {
    // Pricing logic (unchanged)
    $cargo = $conn->real_escape_string($order['cargo_type']);
    $origin = $conn->real_escape_string($order['origin_country']);
    $dest = $conn->real_escape_string($order['destination_country']);
    $method = $conn->real_escape_string($order['shipping_method']);
    $weight = (float)$order['weight'];
    
    $rule = $conn->query("
        SELECT * FROM pricing_rules 
        WHERE (cargo_type IS NULL OR cargo_type = '$cargo')
          AND (origin_country IS NULL OR origin_country = '$origin')
          AND (destination_country IS NULL OR destination_country = '$dest')
          AND (shipping_method IS NULL OR shipping_method = '$method')
          AND (weight_min IS NULL OR $weight >= weight_min)
          AND (weight_max IS NULL OR $weight <= weight_max)
        ORDER BY priority DESC, id ASC
        LIMIT 1
    ")->fetch_assoc();
    
    if (!$rule) {
        $shipping_charge = $weight * 5;
        $customs_charge = 150;
        $doc_charge = 50;
        $transport_fee = 100;
        $additional = 0;
        $tax_rate = 10;
    } else {
        $shipping_charge = $weight * $rule['shipping_rate_per_kg'];
        $customs_charge = $rule['customs_fee'];
        $doc_charge = $rule['doc_fee'];
        $transport_fee = $rule['transport_fee'];
        $additional = ($shipping_charge + $customs_charge + $doc_charge + $transport_fee) * ($rule['additional_percent'] / 100);
        $tax_rate = $rule['tax_rate'];
    }
    
    $subtotal = $shipping_charge + $customs_charge + $doc_charge + $transport_fee + $additional;
    $tax = $subtotal * ($tax_rate / 100);
    $total = $subtotal + $tax;
    
    // Generate invoice number
    $year = date('Y');
    $last = $conn->query("SELECT invoice_number FROM invoices ORDER BY id DESC LIMIT 1")->fetch_assoc();
    $next = $last ? (int)substr($last['invoice_number'], -3) + 1 : 1;
    $invoice_number = "INV-{$year}-" . str_pad($next, 3, '0', STR_PAD_LEFT);
    
    // Insert invoice
    $due_date = date('Y-m-d', strtotime('+7 days'));
    $stmt = $conn->prepare("
        INSERT INTO invoices 
        (invoice_number, order_id, client_id, subtotal, tax, discount, total_amount, paid_amount, remaining_amount, status, due_date)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $discount = 0;
    $paid_amount = 0;
    $remaining = $total;
    $status = 'Pending';
    $stmt->bind_param("siiiddddsss", $invoice_number, $order_id, $order['user_id'], $subtotal, $tax, $discount, $total, $paid_amount, $remaining, $status, $due_date);
    $stmt->execute();
    $invoice_id = $conn->insert_id;
    
    // Insert invoice items
    $items = [
        ['Customs Clearance', 1, $customs_charge],
        ['Documentation Fee', 1, $doc_charge],
        ['Shipping Charges', 1, $shipping_charge],
        ['Transport Fee', 1, $transport_fee],
        ['Additional Services', 1, $additional]
    ];
    $itemStmt = $conn->prepare("INSERT INTO invoice_items (invoice_id, service_name, quantity, unit_price, total) VALUES (?, ?, ?, ?, ?)");
    foreach ($items as $item) {
        if ($item[2] > 0) {
            $itemStmt->bind_param("isidd", $invoice_id, $item[0], $item[1], $item[2], $item[2]);
            $itemStmt->execute();
        }
    }
    $itemStmt->close();
    
    // Update order status & timeline
    $conn->query("UPDATE client_orders SET status = 'Approved' WHERE id = $order_id");
    $conn->query("INSERT INTO order_timeline (order_id, status, description) VALUES ($order_id, 'Approved', 'Invoice generated: $invoice_number')");
    
    // Notify client
    $msg = "Your invoice $invoice_number for order {$order['order_id']} is ready. Total: $" . number_format($total, 2);
    $conn->query("INSERT INTO notifications (user_id, title, message, read_status) VALUES ({$order['user_id']}, 'Invoice Generated', '$msg', 0)");
    
    // Generate PDF (if dompdf available)
    if (file_exists('../vendor/autoload.php')) {
        require_once '../vendor/autoload.php';
        try {
            $pdf_html = generateInvoiceHTML($invoice_id, $conn);
            $options = new Dompdf\Options();
            $options->set('defaultFont', 'Helvetica');
            $dompdf = new Dompdf\Dompdf($options);
            $dompdf->loadHtml($pdf_html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $pdf_dir = __DIR__ . '/../exports/invoices/';
            if (!is_dir($pdf_dir)) mkdir($pdf_dir, 0777, true);
            $pdf_path = $pdf_dir . $invoice_number . '.pdf';
            file_put_contents($pdf_path, $dompdf->output());
            $conn->query("UPDATE invoices SET pdf_path = 'exports/invoices/$invoice_number.pdf' WHERE id = $invoice_id");
        } catch (Exception $e) { /* log error if needed */ }
    }
    
    header("Location: order_details.php?id=$order_id");
    exit;
}

// ------------------- NEW: Handle FOB Export Invoice Generation -------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_fob_export'])) {
    // Ensure export_invoices table exists
    $conn->query("CREATE TABLE IF NOT EXISTS export_invoices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        invoice_number VARCHAR(50) UNIQUE NOT NULL,
        client_name VARCHAR(255) NOT NULL,
        order_reference VARCHAR(100),
        hs_code VARCHAR(50) DEFAULT 'N/A',
        cartons INT DEFAULT 0,
        pieces INT DEFAULT 0,
        sets INT DEFAULT 0,
        pairs INT DEFAULT 0,
        quantity DECIMAL(12,2) DEFAULT 0.00,
        item_detail TEXT,
        packages VARCHAR(100) DEFAULT 'N/A',
        gross_weight DECIMAL(10,2) DEFAULT 0.00,
        net_weight DECIMAL(10,2) DEFAULT 0.00,
        total_value DECIMAL(12,2) NOT NULL,
        discount DECIMAL(12,2) DEFAULT 0.00,
        fob_amount DECIMAL(12,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    $export_inv_num = trim($_POST['export_invoice_number']);
    $client_name = trim($_POST['export_client_name']);
    $order_ref = trim($_POST['order_reference']);
    $hs_code = trim($_POST['hs_code']) ?: 'N/A';
    $cartons = (int)$_POST['cartons'];
    $pieces = (int)$_POST['pieces'];
    $sets = (int)$_POST['sets'];
    $pairs = (int)$_POST['pairs'];
    $quantity = (float)$_POST['quantity'];
    $item_detail = trim($_POST['item_detail']) ?: 'N/A';
    $packages = trim($_POST['packages']) ?: 'N/A';
    $gross_weight = (float)$_POST['gross_weight'];
    $net_weight = (float)$_POST['net_weight'];
    $total_value = (float)$_POST['total_value'];
    $discount = (float)$_POST['discount'];
    $fob_amount = $total_value - $discount;
    
    // Validate
    if (empty($export_inv_num) || empty($client_name) || $total_value < 0) {
        $fob_error = "Invoice Number, Client Name, and Total Value are required.";
    } else {
        // Check duplicate invoice number
        $check = $conn->prepare("SELECT id FROM export_invoices WHERE invoice_number = ?");
        $check->bind_param("s", $export_inv_num);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $fob_error = "Export invoice number already exists.";
        } else {
            $stmt = $conn->prepare("INSERT INTO export_invoices 
                (invoice_number, client_name, order_reference, hs_code, cartons, pieces, sets, pairs, quantity, 
                item_detail, packages, gross_weight, net_weight, total_value, discount, fob_amount) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssiiiddssdddd", 
                $export_inv_num, $client_name, $order_ref, $hs_code, $cartons, $pieces, $sets, $pairs, $quantity,
                $item_detail, $packages, $gross_weight, $net_weight, $total_value, $discount, $fob_amount);
            if ($stmt->execute()) {
                $new_export_id = $conn->insert_id;
                // Generate PDF using the export invoice function
                if (file_exists('../vendor/autoload.php')) {
                    require_once '../vendor/autoload.php';
                    require_once __DIR__ . '/../includes/number_to_words.php'; // we'll create this
                    $pdf_html = generateExportInvoiceHTML($new_export_id, $conn);
                    $options = new Dompdf\Options();
                    $options->set('defaultFont', 'Helvetica');
                    $dompdf = new Dompdf\Dompdf($options);
                    $dompdf->loadHtml($pdf_html);
                    $dompdf->setPaper('A4', 'portrait');
                    $dompdf->render();
                    $pdf_dir = __DIR__ . '/../exports/export_invoices/';
                    if (!is_dir($pdf_dir)) mkdir($pdf_dir, 0777, true);
                    $pdf_path = $pdf_dir . $export_inv_num . '.pdf';
                    file_put_contents($pdf_path, $dompdf->output());
                    $fob_success = "Export invoice created! <a href='../$pdf_path' target='_blank'>Download PDF</a>";
                } else {
                    $fob_success = "Export invoice saved. Install Dompdf to generate PDF.";
                }
            } else {
                $fob_error = "Database error: " . $stmt->error;
            }
            $stmt->close();
        }
        $check->close();
    }
}

// ------------------- PDF HTML generator for regular invoice -------------------
function generateInvoiceHTML($invoice_id, $conn) {
    $inv = $conn->query("
        SELECT i.*, co.order_id as co_order_id, co.origin_country, co.destination_country,
               co.cargo_type, co.container_type, co.weight, co.shipping_method,
               u.name as client_name, u.company, u.email as client_email
        FROM invoices i
        JOIN client_orders co ON i.order_id = co.id
        JOIN users u ON i.client_id = u.id
        WHERE i.id = $invoice_id
    ")->fetch_assoc();
    $items = $conn->query("SELECT * FROM invoice_items WHERE invoice_id = $invoice_id");
    ob_start();
    ?>
    <!DOCTYPE html>
    <html>
    <head><meta charset="UTF-8"><title>Invoice <?php echo $inv['invoice_number']; ?></title>
    <style>
        body { font-family: 'Inter', Helvetica, sans-serif; margin: 0; padding: 20px; background: #fff; color: #111; }
        .invoice-box { max-width: 800px; margin: auto; border: 1px solid #ddd; padding: 30px; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #d4af37; margin-bottom: 20px; padding-bottom: 10px; }
        .company { font-size: 24px; font-weight: bold; }
        .invoice-title { font-size: 28px; color: #d4af37; text-align: right; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #f5f5f5; font-weight: 600; }
        .totals { text-align: right; margin-top: 20px; border-top: 1px solid #ddd; padding-top: 10px; }
        .footer { margin-top: 30px; font-size: 12px; text-align: center; color: #666; border-top: 1px solid #eee; padding-top: 15px; }
    </style>
    </head>
    <body>
    <div class="invoice-box">
        <div class="header">
            <div class="company">Union Enterprises<br><span style="font-size:12px;">Global Logistics & Trade</span></div>
            <div class="invoice-title">INVOICE<br>#<?php echo $inv['invoice_number']; ?></div>
        </div>
        <div><strong>Client:</strong> <?php echo htmlspecialchars($inv['company'] ?: $inv['client_name']); ?><br>Email: <?php echo $inv['client_email']; ?></div>
        <div style="margin: 15px 0;"><strong>Order ID:</strong> <?php echo $inv['co_order_id']; ?><br><strong>Route:</strong> <?php echo $inv['origin_country']; ?> → <?php echo $inv['destination_country']; ?></div>
        <table>
            <thead><tr><th>Service</th><th>Qty</th><th>Unit Price</th><th>Total</th></tr></thead>
            <tbody><?php while($item = $items->fetch_assoc()): ?>
                <tr><td><?php echo htmlspecialchars($item['service_name']); ?></td><td><?php echo $item['quantity']; ?></td><td>$<?php echo number_format($item['unit_price'],2); ?></td><td>$<?php echo number_format($item['total'],2); ?></td></tr>
            <?php endwhile; ?></tbody>
        </table>
        <div class="totals">
            Subtotal: $<?php echo number_format($inv['subtotal'],2); ?><br>
            Tax: $<?php echo number_format($inv['tax'],2); ?><br>
            <strong>Total Due: $<?php echo number_format($inv['total_amount'],2); ?></strong>
        </div>
        <div class="footer">Bank Transfer: Union Enterprises – Account: 9876543210 – IBAN: PK1234567890<br>System generated invoice – valid without signature.</div>
    </div>
    </body>
    </html>
    <?php
    return ob_get_clean();
}

// ------------------- NEW: PDF HTML generator for FOB Export Invoice -------------------
function generateExportInvoiceHTML($export_id, $conn) {
    $inv = $conn->query("SELECT * FROM export_invoices WHERE id = $export_id")->fetch_assoc();
    if (!$inv) return "<p>Export invoice not found.</p>";
    
    $fob_amount = $inv['total_value'] - $inv['discount'];
    $amount_words = convertAmountToWords($fob_amount);
    $current_date = date('F d, Y');
    
    function na($val) { return (empty($val) && $val !== 0 && $val !== '0') ? 'N/A' : htmlspecialchars($val); }
    
    ob_start();
    ?>
    <!DOCTYPE html>
    <html>
    <head><meta charset="UTF-8"><title>Commercial Invoice - <?php echo $inv['invoice_number']; ?></title>
    <style>
        body { font-family: Helvetica, Arial, sans-serif; margin: 0; padding: 20px; background: white; color: #000; font-size: 12px; }
        .invoice-wrapper { max-width: 100%; margin: 0 auto; border: 1px solid #ddd; padding: 20px; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #000; margin-bottom: 20px; padding-bottom: 10px; }
        .company-section h2 { margin: 0; font-size: 22px; }
        .company-section p { margin: 5px 0 0; font-size: 11px; color: #333; }
        .invoice-title { text-align: right; }
        .invoice-title h1 { margin: 0; font-size: 26px; }
        .client-details { margin: 15px 0; padding: 10px; background: #f9f9f9; border-left: 3px solid #000; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #000; padding: 8px; text-align: left; vertical-align: top; }
        th { background: #f2f2f2; text-align: center; }
        .financial-table { width: 300px; margin-left: auto; }
        .financial-table td { border: none; padding: 5px 0; }
        .amount-words { margin: 20px 0; padding: 10px; background: #f9f9f9; border: 1px solid #ddd; font-style: italic; }
        .footer { margin-top: 30px; text-align: center; font-size: 10px; border-top: 1px solid #ddd; padding-top: 15px; }
        .signature { margin-top: 30px; display: flex; justify-content: space-between; }
        .signature-line { width: 250px; border-top: 1px solid #000; margin-top: 30px; text-align: center; font-size: 10px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
    </style>
    </head>
    <body>
    <div class="invoice-wrapper">
        <div class="header">
            <div class="company-section">
                <h2>UNION ENTERPRISES</h2>
                <p>Global Trade & Logistics</p>
                <p>Suite 101, Business Arcade, Karachi, Pakistan</p>
                <p>Tel: +92-21-1234567 | Email: exports@unionenterprises.com</p>
            </div>
            <div class="invoice-title">
                <h1>COMMERCIAL INVOICE</h1>
                <p>Invoice #: <?php echo $inv['invoice_number']; ?></p>
                <p>Date: <?php echo $current_date; ?></p>
            </div>
        </div>
        <div class="client-details">
            <strong>For Account and Risk of Messrs:</strong> <?php echo na($inv['client_name']); ?>
            <?php if (!empty($inv['order_reference'])): ?><br><strong>Order Ref:</strong> <?php echo na($inv['order_reference']); ?><?php endif; ?>
        </div>
        
        <!-- Cargo Details Table -->
        <table>
            <thead><tr><th>HS Code</th><th>Cartons</th><th>Pieces</th><th>Sets</th><th>Pairs</th><th>Quantity</th></tr></thead>
            <tbody><tr>
                <td><?php echo na($inv['hs_code']); ?></td>
                <td class="text-center"><?php echo na($inv['cartons']); ?></td>
                <td class="text-center"><?php echo na($inv['pieces']); ?></td>
                <td class="text-center"><?php echo na($inv['sets']); ?></td>
                <td class="text-center"><?php echo na($inv['pairs']); ?></td>
                <td class="text-center"><?php echo na($inv['quantity']); ?></td>
            </tr></tbody>
        </table>
        
        <!-- Item Description & Weight Table -->
        <table>
            <thead><tr><th>Item-wise Description</th><th>Packages</th><th>Gross Weight (KG)</th><th>Net Weight (KG)</th></tr></thead>
            <tbody><tr>
                <td><?php echo nl2br(na($inv['item_detail'])); ?></td>
                <td><?php echo na($inv['packages']); ?></td>
                <td class="text-center"><?php echo number_format($inv['gross_weight'], 2); ?></td>
                <td class="text-center"><?php echo number_format($inv['net_weight'], 2); ?></td>
            </tr></tbody>
        </table>
        
        <!-- Financial Section -->
        <div class="financial-section">
            <table class="financial-table">
                <tr><td><strong>Total Value (USD):</strong></td><td class="text-right">$ <?php echo number_format($inv['total_value'], 2); ?></td></tr>
                <tr><td><strong>Discount (USD):</strong></td><td class="text-right">$ <?php echo number_format($inv['discount'], 2); ?></td></tr>
                <tr style="border-top:1px solid #000;"><td><strong>FOB Karachi Pakistan:</strong></td><td class="text-right"><strong>$ <?php echo number_format($fob_amount, 2); ?></strong></td></tr>
            </table>
        </div>
        
        <div class="amount-words">
            <strong>Amount in Words:</strong> <?php echo $amount_words; ?>
        </div>
        
        <div class="footer">
            <p>This invoice is issued for export purposes only</p>
            <p>Goods shipped on FOB Karachi Pakistan basis</p>
            <p>E&OE | Payment Terms: 100% before shipment</p>
        </div>
        
        <div class="signature">
            <div class="signature-line">Authorized Signatory</div>
            <div class="signature-line">For Union Enterprises</div>
        </div>
    </div>
    </body>
    </html>
    <?php
    return ob_get_clean();
}

// Helper for amount in words (create this file if missing)
if (!function_exists('convertAmountToWords')) {
    function convertAmountToWords($amount) {
        // Simple implementation – you can include external file for better conversion
        return number_format($amount, 2) . " USD (in words)";
    }
}
// Try to include the proper number_to_words if exists
if (file_exists(__DIR__ . '/../includes/number_to_words.php')) {
    require_once __DIR__ . '/../includes/number_to_words.php';
}

// Include header AFTER all logic
require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .btn-gold { background: #d4af37; color: #1a2a3a; border: none; }
    .btn-gold:hover { background: #c5a526; }
    .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background: rgba(0,0,0,0.5); }
    .modal-content { background: #fff; margin: 5% auto; padding: 25px; border-radius: 12px; width: 80%; max-width: 900px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
    .close-modal { float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
    .form-row { display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 15px; }
    .form-group { flex: 1; min-width: 150px; }
    .form-group label { display: block; font-weight: 600; margin-bottom: 5px; }
    .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 6px; }
    .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
    .status-Pending-Review { background: #fef3c7; color: #d97706; }
    .status-Approved { background: #d1fae5; color: #065f46; }
    .info-note { display: block; margin-top: 8px; font-size: 12px; color: #6c757d; }
</style>

<div class="page-title">
    <h1>🔍 Order Details</h1>
    <p>Order ID: <strong><?php echo htmlspecialchars($order['order_id']); ?></strong> | Client: <?php echo htmlspecialchars($order['client_name']); ?> (<?php echo htmlspecialchars($order['company']); ?>)</p>
</div>

<div class="two-columns">
    <!-- LEFT CARD: Shipment Information -->
    <div class="glass-card">
        <h2><i class="fas fa-ship"></i> Shipment Information</h2>
        <div class="info-grid">
            <div><span class="label">Origin</span> <?php echo $order['origin_country']; ?></div>
            <div><span class="label">Destination</span> <?php echo $order['destination_country']; ?></div>
            <div><span class="label">Cargo Type</span> <?php echo $order['cargo_type']; ?></div>
            <div><span class="label">Container</span> <?php echo $order['container_type'] ?: 'N/A'; ?></div>
            <div><span class="label">Weight</span> <?php echo $order['weight']; ?> kg</div>
            <div><span class="label">Quantity</span> <?php echo $order['quantity'] ?: 'N/A'; ?></div>
            <div><span class="label">Shipping Method</span> <?php echo $order['shipping_method']; ?></div>
            <div><span class="label">Status</span> 
                <span class="status-badge status-<?php echo str_replace(' ', '-', $order['status']); ?>">
                    <?php echo $order['status']; ?>
                </span>
            </div>
        </div>
        <?php if ($order['documents_path']): ?>
            <div style="margin-top: 20px;">
                <a href="../<?php echo $order['documents_path']; ?>" target="_blank" class="btn-secondary">
                    <i class="fas fa-file-pdf"></i> View Documents
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- RIGHT CARD: Regular Invoice Section (existing) -->
    <div class="glass-card gold-border">
        <?php if ($existing_invoice): ?>
            <h2><i class="fas fa-file-invoice"></i> Standard Invoice</h2>
            <div class="invoice-details" style="margin: 15px 0; padding: 15px; background: rgba(255,255,255,0.05); border-radius: 12px;">
                <div><strong>Invoice #:</strong> <?php echo $existing_invoice['invoice_number']; ?></div>
                <div><strong>Total Amount:</strong> $<?php echo number_format($existing_invoice['total_amount'], 2); ?></div>
                <div><strong>Status:</strong> 
                    <span class="status-badge" style="background: <?php echo $existing_invoice['status'] == 'Paid' ? 'rgba(16,185,129,0.2)' : 'rgba(245,158,11,0.2)'; ?>;">
                        <?php echo $existing_invoice['status']; ?>
                    </span>
                </div>
                <div><strong>Generated:</strong> <?php echo date('M d, Y', strtotime($existing_invoice['created_at'])); ?></div>
            </div>
            <div class="action-buttons" style="display: flex; gap: 12px; flex-wrap: wrap;">
                <a href="view_invoice.php?id=<?php echo $existing_invoice['id']; ?>" class="btn-primary">
                    <i class="fas fa-eye"></i> View Invoice
                </a>
                <?php if ($existing_invoice['pdf_path'] && file_exists(__DIR__ . '/../' . $existing_invoice['pdf_path'])): ?>
                <a href="../<?php echo $existing_invoice['pdf_path']; ?>" target="_blank" class="btn-secondary">
                    <i class="fas fa-download"></i> Download PDF
                </a>
                <?php endif; ?>
                <button onclick="window.print()" class="btn-secondary">
                    <i class="fas fa-print"></i> Print
                </button>
            </div>
        <?php else: ?>
            <h2><i class="fas fa-bolt" style="color: #d4af37;"></i> Auto Invoice Generator</h2>
            <p>The system will automatically calculate charges, create an invoice, generate a PDF, and notify the client. <strong>This action can only be performed once.</strong></p>
            <?php if (in_array($order['status'], ['Pending Review', 'Documents Required'])): ?>
                <form method="POST">
                    <button type="submit" name="auto_approve_invoice" class="btn-primary btn-block">
                        <i class="fas fa-check-circle"></i> Approve & Generate Invoice
                    </button>
                </form>
                <small class="info-note">⚠️ This cannot be undone. Only one invoice will be created per order.</small>
            <?php else: ?>
                <div class="alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> Order status must be "Pending Review" or "Documents Required" to generate a standard invoice.
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- NEW SECTION: FOB Karachi Export Invoice -->
<div class="glass-card" style="margin-top: 25px;">
    <h2><i class="fas fa-file-export"></i> FOB Karachi Export Invoice (Commercial Invoice)</h2>
    <p>Generate a professional export-style commercial invoice with HS Code, cartons, weight, and FOB value. This is separate from the standard logistics invoice.</p>
    <button id="openExportModalBtn" class="btn-gold" style="padding: 12px 24px; border-radius: 8px; cursor: pointer;">
        <i class="fas fa-plus-circle"></i> Create FOB Export Invoice
    </button>
    
    <?php if (isset($fob_success) && $fob_success): ?>
        <div class="alert-success" style="margin-top: 15px; background: #d4edda; padding: 12px; border-radius: 6px;"><?php echo $fob_success; ?></div>
    <?php endif; ?>
    <?php if (isset($fob_error) && $fob_error): ?>
        <div class="alert-error" style="margin-top: 15px; background: #f8d7da; padding: 12px; border-radius: 6px;"><?php echo $fob_error; ?></div>
    <?php endif; ?>
</div>

<!-- Modal for FOB Export Invoice Form -->
<div id="exportModal" class="modal">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h3 style="margin-top: 0;">Generate FOB Karachi Commercial Invoice</h3>
        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group"><label>Invoice Number *</label><input type="text" name="export_invoice_number" required placeholder="e.g., EXP-2025-001"></div>
                <div class="form-group"><label>Client/Buyer Name *</label><input type="text" name="export_client_name" required value="<?php echo htmlspecialchars($order['company'] ?: $order['client_name']); ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Order Reference (Optional)</label><input type="text" name="order_reference" value="<?php echo htmlspecialchars($order['order_id']); ?>"></div>
            </div>
            <h4>Cargo Details</h4>
            <div class="form-row">
                <div class="form-group"><label>HS Code</label><input type="text" name="hs_code" placeholder="e.g., 63026010"></div>
                <div class="form-group"><label>Cartons</label><input type="number" name="cartons" value="0"></div>
                <div class="form-group"><label>Pieces</label><input type="number" name="pieces" value="0"></div>
                <div class="form-group"><label>Sets</label><input type="number" name="sets" value="0"></div>
                <div class="form-group"><label>Pairs</label><input type="number" name="pairs" value="0"></div>
                <div class="form-group"><label>Quantity</label><input type="number" step="0.01" name="quantity" value="0"></div>
            </div>
            <h4>Item Description & Weight</h4>
            <div class="form-row">
                <div class="form-group"><label>Item-wise Description</label><textarea name="item_detail" rows="2"></textarea></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Packages</label><input type="text" name="packages" placeholder="e.g., 100 CTNS"></div>
                <div class="form-group"><label>Gross Weight (KG)</label><input type="number" step="0.01" name="gross_weight" value="0"></div>
                <div class="form-group"><label>Net Weight (KG)</label><input type="number" step="0.01" name="net_weight" value="0"></div>
            </div>
            <h4>Financial (USD)</h4>
            <div class="form-row">
                <div class="form-group"><label>Total Value (USD) *</label><input type="number" step="0.01" name="total_value" required></div>
                <div class="form-group"><label>Discount (USD)</label><input type="number" step="0.01" name="discount" value="0"></div>
            </div>
            <div class="form-row">
                <button type="submit" name="generate_fob_export" class="btn-primary" style="background: #d4af37; color:#1a2a3a;">Generate Export Invoice & PDF</button>
                <button type="button" class="close-modal-btn" style="background: #6c757d; color:white; border:none; padding:8px 16px; border-radius:6px;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Timeline Card -->
<div class="glass-card">
    <h2><i class="fas fa-history"></i> Order Timeline</h2>
    <div class="timeline">
        <?php
        $timeline = $conn->query("SELECT * FROM order_timeline WHERE order_id = $order_id ORDER BY event_time ASC");
        if ($timeline->num_rows > 0):
            while($event = $timeline->fetch_assoc()):
        ?>
        <div class="timeline-item">
            <div class="timeline-date"><?php echo date('M d, H:i', strtotime($event['event_time'])); ?></div>
            <div class="timeline-status"><?php echo $event['status']; ?></div>
            <div class="timeline-desc"><?php echo htmlspecialchars($event['description']); ?></div>
        </div>
        <?php endwhile; else: ?>
            <div class="empty-state">No timeline entries yet.</div>
        <?php endif; ?>
    </div>
</div>

<script>
    // Modal handling
    const modal = document.getElementById('exportModal');
    const openBtn = document.getElementById('openExportModalBtn');
    const closeSpan = document.querySelector('.close-modal');
    const cancelBtn = document.querySelector('.close-modal-btn');
    
    openBtn.onclick = function() { modal.style.display = 'block'; }
    closeSpan.onclick = function() { modal.style.display = 'none'; }
    if(cancelBtn) cancelBtn.onclick = function() { modal.style.display = 'none'; }
    window.onclick = function(event) { if (event.target == modal) modal.style.display = 'none'; }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>