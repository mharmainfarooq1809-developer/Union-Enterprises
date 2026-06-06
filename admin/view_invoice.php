<?php
// Robust admin auth check (supports both old and new structures)
if (file_exists(__DIR__ . '/admin_auth_check.php')) {
    require_once __DIR__ . '/admin_auth_check.php';
} elseif (file_exists(__DIR__ . '/../includes/admin_auth_check.php')) {
    require_once __DIR__ . '/../includes/admin_auth_check.php';
} else {
    die('Missing admin_auth_check.php – please create it in admin/ or includes/');
}

$conn = new mysqli('localhost', 'root', '', 'ue');
$invoice_id = (int)$_GET['id'];

// -----------------------------------------------------------------
// 1. Fetch invoice and related data (same as in order_details.php)
// -----------------------------------------------------------------
$inv = $conn->query("
    SELECT i.*, 
           co.order_id as co_order_id,
           co.origin_country, co.destination_country,
           co.cargo_type, co.container_type, co.weight, co.shipping_method,
           u.name as client_name, u.email as client_email, u.company
    FROM invoices i
    JOIN client_orders co ON i.order_id = co.id
    JOIN users u ON i.client_id = u.id
    WHERE i.id = $invoice_id
")->fetch_assoc();

if (!$inv) die("Invoice not found. Please generate invoice first.");

$items = $conn->query("SELECT * FROM invoice_items WHERE invoice_id = $invoice_id");

// -----------------------------------------------------------------
// 2. Helper function to format money
// -----------------------------------------------------------------
function formatMoney($amount) {
    return '$' . number_format($amount, 2);
}

// -----------------------------------------------------------------
// 3. HTML generator (copied & improved from order_details.php)
// -----------------------------------------------------------------
function generateInvoiceHTML($invoice_id, $conn) {
    // Fetch fresh data inside the function (safe)
    $inv = $conn->query("
        SELECT i.*, 
               co.order_id as co_order_id,
               co.origin_country, co.destination_country,
               co.cargo_type, co.container_type, co.weight, co.shipping_method,
               u.name as client_name, u.email as client_email, u.company
        FROM invoices i
        JOIN client_orders co ON i.order_id = co.id
        JOIN users u ON i.client_id = u.id
        WHERE i.id = $invoice_id
    ")->fetch_assoc();
    
    if (!$inv) return "<p>Invoice data not found.</p>";
    
    $items = $conn->query("SELECT * FROM invoice_items WHERE invoice_id = $invoice_id");
    
    ob_start();
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Invoice <?php echo $inv['invoice_number']; ?></title>
        <style>
            body { font-family: Helvetica, Arial, sans-serif; margin: 20px; background: #fff; color: #000; }
            .invoice-box { max-width: 800px; margin: auto; border: 1px solid #ddd; padding: 20px; }
            .header { display: flex; justify-content: space-between; border-bottom: 2px solid #d4af37; margin-bottom: 20px; padding-bottom: 10px; }
            .company { font-size: 24px; font-weight: bold; }
            .invoice-title { font-size: 28px; color: #d4af37; text-align: right; }
            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background: #f5f5f5; font-weight: bold; }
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
        <?php if ($items && $items->num_rows > 0): ?>
        <table>
            <thead><tr><th>Service</th><th>Qty</th><th>Unit Price</th><th>Total</th></tr></thead>
            <tbody><?php while($item = $items->fetch_assoc()): ?>
                <tr><td><?php echo htmlspecialchars($item['service_name']); ?></td><td><?php echo $item['quantity']; ?></td><td><?php echo formatMoney($item['unit_price']); ?></td><td><?php echo formatMoney($item['total']); ?></td></tr>
            <?php endwhile; ?></tbody>
        </table>
        <?php else: ?>
            <p style="color: #999; text-align:center;">No service charges found for this invoice.</p>
        <?php endif; ?>
        <div class="totals">
            Subtotal: <?php echo formatMoney($inv['subtotal']); ?><br>
            Tax: <?php echo formatMoney($inv['tax']); ?><br>
            <strong>Total: <?php echo formatMoney($inv['total_amount']); ?></strong>
        </div>
        <div class="footer">
            Bank Transfer: Union Enterprises – Account: 9876543210 – IBAN: PK1234567890<br>
            System generated invoice – valid without signature.
        </div>
    </div>
    </body>
    </html>
    <?php
    return ob_get_clean();
}

// -----------------------------------------------------------------
// 4. Generate HTML and PDF
// -----------------------------------------------------------------
$html = generateInvoiceHTML($invoice_id, $conn);
if (empty(trim($html))) {
    die("Error: Could not generate invoice HTML.");
}

require_once '../vendor/autoload.php';
$options = new Dompdf\Options();
$options->set('defaultFont', 'Helvetica');
$options->set('isHtml5ParserEnabled', true);
$dompdf = new Dompdf\Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("Invoice_{$inv['invoice_number']}.pdf", array("Attachment" => true));
exit;
?>