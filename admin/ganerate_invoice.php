<?php
require_once 'config/database.php';
require_once 'includes/number_to_words.php';
require_once 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$invoice_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$invoice_id) die("Invalid invoice ID.");

// Fetch from the new export_invoices table (single table, no joins)
$stmt = $conn->prepare("SELECT * FROM export_invoices WHERE id = ?");
$stmt->bind_param("i", $invoice_id);
$stmt->execute();
$invoice = $stmt->get_result()->fetch_assoc();
if (!$invoice) die("Invoice not found.");

$fob_amount = $invoice['total_value'] - $invoice['discount'];
$amount_words = convertAmountToWords($fob_amount);
$current_date = date('F d, Y');

function na($value) {
    return (empty($value) && $value !== 0 && $value !== '0') ? 'N/A' : htmlspecialchars($value);
}

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Commercial Invoice - ' . $invoice['invoice_number'] . '</title>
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
            <p>Invoice #: ' . $invoice['invoice_number'] . '</p>
            <p>Date: ' . $current_date . '</p>
        </div>
    </div>

    <div class="client-details">
        <strong>For Account and Risk of Messrs:</strong> ' . na($invoice['client_name']) . '
    </div>

    <!-- Cargo Details Table -->
    <table>
        <thead><tr><th>HS Code</th><th>Number of Cartons</th><th>Pieces</th><th>Sets</th><th>Pairs</th><th>Quantity</th></tr></thead>
        <tbody><tr>
            <td>' . na($invoice['hs_code']) . '</td>
            <td class="text-center">' . na($invoice['cartons']) . '</td>
            <td class="text-center">' . na($invoice['pieces']) . '</td>
            <td class="text-center">' . na($invoice['sets']) . '</td>
            <td class="text-center">' . na($invoice['pairs']) . '</td>
            <td class="text-center">' . na($invoice['quantity']) . '</td>
        </tr></tbody>
    </table>

    <!-- Item Description & Weight Table -->
    <table>
        <thead><tr><th>Item-wise Description</th><th>Packages</th><th>Gross Weight (KG)</th><th>Net Weight (KG)</th></tr></thead>
        <tbody><tr>
            <td>' . nl2br(na($invoice['item_detail'])) . '</td>
            <td>' . na($invoice['packages']) . '</td>
            <td class="text-center">' . number_format($invoice['gross_weight'], 2) . '</td>
            <td class="text-center">' . number_format($invoice['net_weight'], 2) . '</td>
        </tr></tbody>
    </table>

    <!-- Financial Section -->
    <div class="financial-section">
        <table class="financial-table">
            <tr><td><strong>Total Value (USD):</strong></td><td class="text-right">$ ' . number_format($invoice['total_value'], 2) . '</td></tr>
            <tr><td><strong>Discount (USD):</strong></td><td class="text-right">$ ' . number_format($invoice['discount'], 2) . '</td></tr>
            <tr style="border-top:1px solid #000;"><td><strong>FOB Karachi Pakistan:</strong></td><td class="text-right"><strong>$ ' . number_format($fob_amount, 2) . '</strong></td></tr>
        </table>
    </div>

    <div class="amount-words">
        <strong>Amount in Words:</strong> ' . $amount_words . '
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
';

// Generate PDF
$options = new Options();
$options->set('defaultFont', 'Helvetica');
$options->set('isHtml5ParserEnabled', true);
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("Invoice_{$invoice['invoice_number']}.pdf", array("Attachment" => true));
exit;
?>