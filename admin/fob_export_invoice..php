<?php
// admin/fob_export_invoice.php - Standalone FOB Karachi Export Invoice Generator

require_once __DIR__ . '/admin_auth_check.php';
require_once __DIR__ . '/../includes/header.php';

$conn = new mysqli('localhost', 'root', '', 'ue');
$message = '';
$error = '';
$pdf_link = '';

// Create the export table if not exists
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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate'])) {
    $inv_num = trim($_POST['invoice_number']);
    $client = trim($_POST['client_name']);
    $order_ref = trim($_POST['order_reference']);
    $hs = trim($_POST['hs_code']) ?: 'N/A';
    $cartons = (int)$_POST['cartons'];
    $pieces = (int)$_POST['pieces'];
    $sets = (int)$_POST['sets'];
    $pairs = (int)$_POST['pairs'];
    $qty = (float)$_POST['quantity'];
    $item_desc = trim($_POST['item_detail']) ?: 'N/A';
    $packages = trim($_POST['packages']) ?: 'N/A';
    $gross = (float)$_POST['gross_weight'];
    $net = (float)$_POST['net_weight'];
    $total = (float)$_POST['total_value'];
    $discount = (float)$_POST['discount'];
    $fob = $total - $discount;
    
    if (empty($inv_num) || empty($client) || $total <= 0) {
        $error = "Invoice Number, Client Name, and Total Value are required.";
    } else {
        // Check duplicate
        $check = $conn->prepare("SELECT id FROM export_invoices WHERE invoice_number = ?");
        $check->bind_param("s", $inv_num);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $error = "Invoice number already exists.";
        } else {
            $stmt = $conn->prepare("INSERT INTO export_invoices 
                (invoice_number, client_name, order_reference, hs_code, cartons, pieces, sets, pairs, quantity, 
                item_detail, packages, gross_weight, net_weight, total_value, discount, fob_amount) 
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("ssssiiiddssdddd", 
                $inv_num, $client, $order_ref, $hs, $cartons, $pieces, $sets, $pairs, $qty,
                $item_desc, $packages, $gross, $net, $total, $discount, $fob);
            if ($stmt->execute()) {
                $export_id = $conn->insert_id;
                // Generate PDF
                if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
                    require_once __DIR__ . '/../vendor/autoload.php';
                    $pdf_content = generateExportPDF($export_id, $conn);
                    $options = new Dompdf\Options();
                    $options->set('defaultFont', 'Helvetica');
                    $dompdf = new Dompdf\Dompdf($options);
                    $dompdf->loadHtml($pdf_content);
                    $dompdf->setPaper('A4', 'portrait');
                    $dompdf->render();
                    $pdf_dir = __DIR__ . '/../exports/export_invoices/';
                    if (!is_dir($pdf_dir)) mkdir($pdf_dir, 0777, true);
                    $pdf_file = $pdf_dir . $inv_num . '.pdf';
                    file_put_contents($pdf_file, $dompdf->output());
                    $pdf_link = "../exports/export_invoices/$inv_num.pdf";
                    $message = "✅ Invoice created successfully! <a href='$pdf_link' target='_blank' class='btn-primary'>Download PDF</a>";
                } else {
                    $message = "✅ Invoice saved, but Dompdf not installed. Install with: composer require dompdf/dompdf";
                }
            } else {
                $error = "Database error: " . $stmt->error;
            }
            $stmt->close();
        }
        $check->close();
    }
}

function generateExportPDF($export_id, $conn) {
    $inv = $conn->query("SELECT * FROM export_invoices WHERE id = $export_id")->fetch_assoc();
    $fob = $inv['total_value'] - $inv['discount'];
    $words = numberToWordsSimple($fob);
    $date = date('F d, Y');
    
    $html = '<!DOCTYPE html>
    <html>
    <head><meta charset="UTF-8"><title>Commercial Invoice '.$inv['invoice_number'].'</title>
    <style>
        body { font-family: Helvetica, Arial, sans-serif; margin: 0; padding: 20px; font-size: 12px; }
        .invoice-wrapper { max-width: 100%; border: 1px solid #ddd; padding: 20px; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #000; margin-bottom: 20px; }
        .company-section h2 { margin: 0; font-size: 22px; }
        .invoice-title h1 { margin: 0; font-size: 26px; text-align: right; }
        .client-details { margin: 15px 0; padding: 10px; background: #f9f9f9; border-left: 3px solid #000; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { border: 1px solid #000; padding: 8px; text-align: left; }
        th { background: #f2f2f2; text-align: center; }
        .financial-table { width: 300px; margin-left: auto; }
        .financial-table td { border: none; padding: 5px 0; }
        .amount-words { margin: 20px 0; padding: 10px; background: #f9f9f9; }
        .footer { margin-top: 30px; text-align: center; font-size: 10px; border-top: 1px solid #ddd; padding-top: 15px; }
        .signature { margin-top: 30px; display: flex; justify-content: space-between; }
        .signature-line { width: 250px; border-top: 1px solid #000; margin-top: 30px; text-align: center; }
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
                <p>Karachi, Pakistan</p>
            </div>
            <div class="invoice-title">
                <h1>COMMERCIAL INVOICE</h1>
                <p>Invoice #: '.$inv['invoice_number'].'</p>
                <p>Date: '.$date.'</p>
            </div>
        </div>
        <div class="client-details">
            <strong>For Account and Risk of Messrs:</strong> '.htmlspecialchars($inv['client_name']).'
            '.($inv['order_reference'] ? '<br><strong>Order Ref:</strong> '.htmlspecialchars($inv['order_reference']) : '').'
        </div>
        <!-- Cargo Table -->
        <table>
            <thead><tr><th>HS Code</th><th>Cartons</th><th>Pieces</th><th>Sets</th><th>Pairs</th><th>Quantity</th></tr></thead>
            <tbody><tr>
                <td>'.($inv['hs_code'] ?: 'N/A').'</td>
                <td class="text-center">'.$inv['cartons'].'</td>
                <td class="text-center">'.$inv['pieces'].'</td>
                <td class="text-center">'.$inv['sets'].'</td>
                <td class="text-center">'.$inv['pairs'].'</td>
                <td class="text-center">'.$inv['quantity'].'</td>
            </tr></tbody>
        </table>
        <!-- Item & Weight Table -->
        <table>
            <thead><tr><th>Item-wise Description</th><th>Packages</th><th>Gross Weight (KG)</th><th>Net Weight (KG)</th></tr></thead>
            <tbody><tr>
                <td>'.nl2br(htmlspecialchars($inv['item_detail'])).'</td>
                <td>'.($inv['packages'] ?: 'N/A').'</td>
                <td class="text-center">'.number_format($inv['gross_weight'],2).'</td>
                <td class="text-center">'.number_format($inv['net_weight'],2).'</td>
            </tr></tbody>
        </table>
        <!-- Financial -->
        <div class="financial-section">
            <table class="financial-table">
                <tr><td><strong>Total Value (USD):</strong></td><td class="text-right">$ '.number_format($inv['total_value'],2).'</td></tr>
                <tr><td><strong>Discount (USD):</strong></td><td class="text-right">$ '.number_format($inv['discount'],2).'</td></tr>
                <tr style="border-top:1px solid #000;"><td><strong>FOB Karachi Pakistan:</strong></td><td class="text-right"><strong>$ '.number_format($fob,2).'</strong></td></tr>
            </table>
        </div>
        <div class="amount-words"><strong>Amount in Words:</strong> '.$words.'</div>
        <div class="footer">
            <p>This invoice is issued for export purposes only</p>
            <p>Goods shipped on FOB Karachi Pakistan basis</p>
        </div>
        <div class="signature">
            <div class="signature-line">Authorized Signatory</div>
            <div class="signature-line">For Union Enterprises</div>
        </div>
    </div>
    </body>
    </html>';
    return $html;
}

function numberToWordsSimple($num) {
    $num = floor($num);
    if ($num == 0) return 'Zero Dollars Only';
    $words = '';
    $units = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine'];
    $teens = ['Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    $tens = ['', 'Ten', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    if ($num >= 1000) {
        $words .= $units[floor($num/1000)] . ' Thousand ';
        $num %= 1000;
    }
    if ($num >= 100) {
        $words .= $units[floor($num/100)] . ' Hundred ';
        $num %= 100;
    }
    if ($num > 0) {
        if ($num < 10) $words .= $units[$num];
        elseif ($num < 20) $words .= $teens[$num-11];
        else {
            $words .= $tens[floor($num/10)];
            if ($num%10) $words .= '-' . $units[$num%10];
        }
    }
    return trim($words) . ' Dollars Only';
}
?>

<div class="page-title">
    <h1>📄 FOB Karachi Export Invoice Generator</h1>
    <p>Create a professional commercial invoice for export shipments</p>
</div>

<div class="glass-card">
    <?php if ($message): ?>
        <div class="alert-success" style="background:#d4edda; padding:15px; border-radius:8px; margin-bottom:20px;">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert-error" style="background:#f8d7da; padding:15px; border-radius:8px; margin-bottom:20px;">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" style="display: grid; gap: 15px;">
        <div style="display: flex; gap: 15px; flex-wrap: wrap;">
            <div style="flex:1"><label>Invoice Number *</label><input type="text" name="invoice_number" required placeholder="EXP-2026-001"></div>
            <div style="flex:1"><label>Client Name *</label><input type="text" name="client_name" required placeholder="For Account and Risk of Messrs"></div>
            <div style="flex:1"><label>Order Reference</label><input type="text" name="order_reference" placeholder="ORD-xxx"></div>
        </div>
        
        <h3>Cargo Details</h3>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <input type="text" name="hs_code" placeholder="HS Code" style="flex:1">
            <input type="number" name="cartons" placeholder="Cartons" value="0" style="flex:1">
            <input type="number" name="pieces" placeholder="Pieces" value="0" style="flex:1">
            <input type="number" name="sets" placeholder="Sets" value="0" style="flex:1">
            <input type="number" name="pairs" placeholder="Pairs" value="0" style="flex:1">
            <input type="number" step="0.01" name="quantity" placeholder="Quantity" value="0" style="flex:1">
        </div>
        
        <h3>Item & Weight</h3>
        <textarea name="item_detail" rows="2" placeholder="Item-wise description..."></textarea>
        <div style="display: flex; gap: 10px;">
            <input type="text" name="packages" placeholder="Packages (e.g., 100 CTNS)" style="flex:1">
            <input type="number" step="0.01" name="gross_weight" placeholder="Gross Weight KG" style="flex:1">
            <input type="number" step="0.01" name="net_weight" placeholder="Net Weight KG" style="flex:1">
        </div>
        
        <h3>Financial (USD)</h3>
        <div style="display: flex; gap: 10px;">
            <input type="number" step="0.01" name="total_value" placeholder="Total Value *" required style="flex:1">
            <input type="number" step="0.01" name="discount" placeholder="Discount" value="0" style="flex:1">
        </div>
        
        <button type="submit" name="generate" class="btn-primary" style="background: #d4af37; color:#1a2a3a; padding:12px; font-size:16px;">
            🚢 Generate FOB Export Invoice & PDF
        </button>
    </form>
</div>

<style>
    .glass-card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-top: 20px; }
    input, textarea { padding: 8px; border: 1px solid #ccc; border-radius: 6px; width: 100%; }
    label { font-weight: bold; display: block; margin-bottom: 5px; }
    h3 { margin: 15px 0 5px 0; color: #1a3a5f; }
    .btn-primary { border: none; border-radius: 6px; cursor: pointer; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>