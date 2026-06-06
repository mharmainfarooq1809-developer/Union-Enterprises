<?php
// place_order.php - FOB Karachi Export Invoice Generator (Enterprise Black/White Theme)
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/header.php';

$conn = new mysqli('localhost', 'root', '', 'ue');
$message = '';
$error = '';
$pdf_link = '';

// Create/alter export table to include all required columns
$conn->query("CREATE TABLE IF NOT EXISTS export_invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(50) UNIQUE NOT NULL,
    client_name VARCHAR(255) NOT NULL,
    container_no VARCHAR(100) DEFAULT 'N/A',
    origin_country VARCHAR(100) DEFAULT NULL,
    destination_country VARCHAR(100) DEFAULT NULL,
    shipping_method VARCHAR(100) DEFAULT NULL,
    hs_code VARCHAR(50) DEFAULT 'N/A',
    cartons INT DEFAULT 0,
    pieces INT DEFAULT 0,
    sets INT DEFAULT 0,
    pairs INT DEFAULT 0,
    quantity DECIMAL(12,2) DEFAULT 0,
    item_detail TEXT,
    packages VARCHAR(100) DEFAULT 'N/A',
    gross_weight DECIMAL(10,2) DEFAULT 0,
    net_weight DECIMAL(10,2) DEFAULT 0,
    total_value DECIMAL(12,2) NOT NULL,
    discount DECIMAL(12,2) DEFAULT 0,
    fob_amount DECIMAL(12,2) NOT NULL,
    pdf_path VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Add missing columns if table existed before
$conn->query("ALTER TABLE export_invoices ADD COLUMN IF NOT EXISTS container_no VARCHAR(100) DEFAULT 'N/A' AFTER client_name");
$conn->query("ALTER TABLE export_invoices ADD COLUMN IF NOT EXISTS origin_country VARCHAR(100) DEFAULT NULL AFTER container_no");
$conn->query("ALTER TABLE export_invoices ADD COLUMN IF NOT EXISTS destination_country VARCHAR(100) DEFAULT NULL AFTER origin_country");
$conn->query("ALTER TABLE export_invoices ADD COLUMN IF NOT EXISTS shipping_method VARCHAR(100) DEFAULT NULL AFTER destination_country");
$conn->query("ALTER TABLE export_invoices ADD COLUMN IF NOT EXISTS pdf_path VARCHAR(255) DEFAULT NULL AFTER fob_amount");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inv_num = trim($_POST['invoice_number']);
    $client = trim($_POST['client_name']);
    $container_no = trim($_POST['container_no']) ?: 'N/A';
    $origin = !empty($_POST['origin_country']) ? trim($_POST['origin_country']) : null;
    $destination = !empty($_POST['destination_country']) ? trim($_POST['destination_country']) : null;
    $shipping = !empty($_POST['shipping_method']) ? trim($_POST['shipping_method']) : null;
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
        $check = $conn->prepare("SELECT id FROM export_invoices WHERE invoice_number = ?");
        $check->bind_param("s", $inv_num);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $error = "Invoice number already exists.";
        } else {
            $stmt = $conn->prepare("INSERT INTO export_invoices 
                (invoice_number, client_name, container_no, origin_country, destination_country, shipping_method,
                hs_code, cartons, pieces, sets, pairs, quantity, item_detail, packages, 
                gross_weight, net_weight, total_value, discount, fob_amount) 
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("sssssssiiiidssddddd", 
                $inv_num, $client, $container_no, $origin, $destination, $shipping,
                $hs, $cartons, $pieces, $sets, $pairs, $qty,
                $item_desc, $packages, $gross, $net, $total, $discount, $fob);
            if ($stmt->execute()) {
                $export_id = $conn->insert_id;
                // Generate PDF
                if (file_exists(__DIR__ . '/vendor/autoload.php')) {
                    require_once __DIR__ . '/vendor/autoload.php';
                    $pdf_html = generateExportPDF($export_id, $conn);
                    $options = new Dompdf\Options();
                    $options->set('defaultFont', 'Helvetica');
                    $dompdf = new Dompdf\Dompdf($options);
                    $dompdf->loadHtml($pdf_html);
                    $dompdf->setPaper('A4', 'portrait');
                    $dompdf->render();
                    $pdf_dir = __DIR__ . '/exports/export_invoices/';
                    if (!is_dir($pdf_dir)) mkdir($pdf_dir, 0777, true);
                    $pdf_file = $pdf_dir . $inv_num . '.pdf';
                    file_put_contents($pdf_file, $dompdf->output());
                    $pdf_link = "exports/export_invoices/$inv_num.pdf";
                    // Store PDF path in DB
                    $update = $conn->prepare("UPDATE export_invoices SET pdf_path = ? WHERE id = ?");
                    $update->bind_param("si", $pdf_link, $export_id);
                    $update->execute();
                    $update->close();
                    $message = "✅ Invoice created! <a href='$pdf_link' target='_blank' class='btn-white'>Download PDF</a>";
                } else {
                    $message = "✅ Invoice saved, but Dompdf not installed. Run: composer require dompdf/dompdf";
                }
            } else {
                $error = "Database error: " . $stmt->error;
            }
            $stmt->close();
        }
        $check->close();
    }
}

function generateExportPDF($id, $conn) {
    // ... (same as before, unchanged)
    $inv = $conn->query("SELECT * FROM export_invoices WHERE id = $id")->fetch_assoc();
    if (!$inv) return "<p>Invoice data not found.</p>";
    $fob = $inv['total_value'] - $inv['discount'];
    $words = numberToWordsSimple($fob);
    $date = date('F d, Y');
    $client_name = htmlspecialchars($inv['client_name']);
    $container_no = htmlspecialchars($inv['container_no'] ?: 'N/A');
    $origin = htmlspecialchars($inv['origin_country'] ?? 'N/A');
    $destination = htmlspecialchars($inv['destination_country'] ?? 'N/A');
    $shipping = htmlspecialchars($inv['shipping_method'] ?? 'N/A');
    $hs_code = htmlspecialchars($inv['hs_code'] ?: 'N/A');
    $item_detail = nl2br(htmlspecialchars($inv['item_detail']));
    $packages = htmlspecialchars($inv['packages'] ?: 'N/A');
    $html = '<!DOCTYPE html>...'; // keep your existing PDF HTML
    return $html;
}

function numberToWordsSimple($num) {
    // ... (same as before)
}

?>

<!-- Enterprise Black/White Theme (no inline styles – rely on header.php and minimal local overrides) -->
<style>
/* Ensure form elements match the dark theme */
input, textarea, select {
    background: #1f1f1f !important;
    border: 1px solid #333 !important;
    color: white !important;
}
input:focus, textarea:focus, select:focus {
    border-color: #555 !important;
    box-shadow: 0 0 0 2px rgba(255,255,255,0.1) !important;
}
label {
    color: #a1a1aa !important;
}
.btn-white {
    background: white !important;
    color: black !important;
    padding: 10px 20px !important;
    border-radius: 40px !important;
    text-decoration: none !important;
    font-weight: 600 !important;
    display: inline-block !important;
}
.btn-white:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}
.alert-success, .alert-error {
    border-radius: 12px;
    padding: 14px 18px;
    margin-bottom: 20px;
}
.alert-success {
    background: #0f2d1f;
    border-left: 4px solid #4ade80;
    color: #bbf7d0;
}
.alert-error {
    background: #2d1f1f;
    border-left: 4px solid #f87171;
    color: #fecaca;
}
.alert-success a {
    color: white;
}
</style>

<div class="dashboard-container" style="max-width: 1100px; margin: 0 auto; padding: 0 24px;">
    <div class="dashboard-header" style="margin-bottom: 32px;">
        <div>
            <h1 class="page-title" style="font-size: 1.8rem; font-weight: 700;">📄 FOB Karachi Export Invoice</h1>
            <p class="text-gray-400" style="color: #a1a1aa;">Generate a professional commercial invoice for export shipments (FOB Karachi basis).</p>
        </div>
    </div>

    <div class="glass-card" style="background: #111111; border: 1px solid #262626; border-radius: 20px; padding: 28px;">
        <?php if ($message): ?>
            <div class="alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-grid" style="display: flex; flex-direction: column; gap: 1.8rem;">
                <div class="row-2cols" style="display: flex; flex-wrap: wrap; gap: 1.5rem;">
                    <div style="flex: 1;"><label>Invoice Number *</label><input type="text" name="invoice_number" required placeholder="e.g., EXP-2026-001"></div>
                    <div style="flex: 1;"><label>Client / Buyer Name *</label><input type="text" name="client_name" required placeholder="For Account and Risk of Messrs"></div>
                </div>
                
                <div class="row-2cols" style="display: flex; flex-wrap: wrap; gap: 1.5rem;">
                    <div style="flex: 1;">
                        <label>Origin Country *</label>
                        <input type="text" name="origin_country" list="country-list" placeholder="e.g., United Arab Emirates" required>
                    </div>
                    <div style="flex: 1;">
                        <label>Destination Country *</label>
                        <input type="text" name="destination_country" list="country-list" placeholder="e.g., Pakistan" required>
                    </div>
                </div>
                <datalist id="country-list">
                    <option>United Arab Emirates</option><option>Saudi Arabia</option><option>China</option>
                    <option>India</option><option>USA</option><option>United Kingdom</option>
                    <option>Germany</option><option>Turkey</option><option>Vietnam</option>
                    <option>Bangladesh</option><option>Pakistan</option>
                </datalist>
                <div class="row-2cols" style="display: flex; flex-wrap: wrap; gap: 1.5rem;">
                    <div style="flex: 1;">
                        <label>Shipping Method *</label>
                        <select name="shipping_method" required>
                            <option value="">-- Select Shipping Method --</option>
                            <option>Sea Freight FCL</option>
                            <option>Sea Freight LCL</option>
                            <option>Air Freight</option>
                            <option>Road Transport</option>
                            <option>Rail Freight</option>
                            <option>Courier / Express</option>
                        </select>
                    </div>
                    <div style="flex: 1;"><label>Container No</label><input type="text" name="container_no" placeholder="e.g., MSCU1234567"></div>
                </div>
                
                <div>
                    <h3 style="color: white; margin-bottom: 16px;">Cargo Details</h3>
                    <div style="display: flex; flex-wrap: wrap; gap: 1rem;">
                        <div style="flex: 1 1 140px;"><label>HS Code</label><input type="text" name="hs_code" placeholder="63026010"></div>
                        <div style="flex: 1 1 100px;"><label>Cartons</label><input type="number" name="cartons" value="0"></div>
                        <div style="flex: 1 1 100px;"><label>Pieces</label><input type="number" name="pieces" value="0"></div>
                        <div style="flex: 1 1 100px;"><label>Sets</label><input type="number" name="sets" value="0"></div>
                        <div style="flex: 1 1 100px;"><label>Pairs</label><input type="number" name="pairs" value="0"></div>
                        <div style="flex: 1 1 120px;"><label>Quantity</label><input type="number" step="0.01" name="quantity" value="0"></div>
                    </div>
                </div>
                
                <div>
                    <h3 style="color: white; margin-bottom: 16px;">Item Description & Weight</h3>
                    <textarea name="item_detail" rows="3" placeholder="Item-wise description (e.g., 100% COTTON TERRY TOWELS)" style="width:100%; background:#1f1f1f; border:1px solid #333; border-radius:12px; padding:12px; color:white;"></textarea>
                    <div style="display: flex; flex-wrap: wrap; gap: 1rem; margin-top: 12px;">
                        <div style="flex:1;"><label>Packages</label><input type="text" name="packages" placeholder="e.g., 100 CTNS"></div>
                        <div style="flex:1;"><label>Gross Weight (KG)</label><input type="number" step="0.01" name="gross_weight" placeholder="0.00"></div>
                        <div style="flex:1;"><label>Net Weight (KG)</label><input type="number" step="0.01" name="net_weight" placeholder="0.00"></div>
                    </div>
                </div>
                
                <div>
                    <h3 style="color: white; margin-bottom: 16px;">Financial Details (USD)</h3>
                    <div class="row-2cols" style="display: flex; flex-wrap: wrap; gap: 1.5rem;">
                        <div style="flex:1;"><label>Total Value *</label><input type="number" step="0.01" name="total_value" required placeholder="0.00"></div>
                        <div style="flex:1;"><label>Discount</label><input type="number" step="0.01" name="discount" placeholder="0.00" value="0"></div>
                    </div>
                </div>
                
                <button type="submit" class="btn-white" style="background:white; color:black; border:none; padding: 14px 24px; border-radius: 40px; font-weight: 600; cursor:pointer;">🚢 Generate FOB Export Invoice & PDF</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>