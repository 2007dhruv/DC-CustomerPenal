<?php
ob_start();
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

require_once '../../vendor/autoload.php';
require_once '../../db.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$invoice_id = intval($_GET['id'] ?? 0);

$result = $conn->query("SELECT i.*, c.customer_name, c.gst_number, c.customer_email, c.company_address 
    FROM invoices i 
    LEFT JOIN customers c ON i.customer_id = c.id 
    WHERE i.id = '$invoice_id'");

if (!$result || $result->num_rows == 0) {
    die("Invoice not found.");
}

$row = $result->fetch_assoc();

// External customer fallback
$customer_name = 'Manual Customer';
$gst_number = '';
$customer_email = '';
$company_address = '';

if ($row['customer_id'] < 0) {
    $external_id = abs($row['customer_id']);
    $ext_result = $conn->query("SELECT * FROM external_customers WHERE id = '$external_id'");
    if ($ext_result && $ext_result->num_rows > 0) {
        $ext_row = $ext_result->fetch_assoc();
        $customer_name = htmlspecialchars($ext_row['customer_name']);
        $gst_number = htmlspecialchars($ext_row['gst_number'] ?? '');
        $customer_email = htmlspecialchars($ext_row['customer_email'] ?? '');
        $company_address = htmlspecialchars($ext_row['company_address'] ?? '');
    }
} else {
    $customer_name = htmlspecialchars($row['customer_name'] ?? '');
    $gst_number = htmlspecialchars($row['gst_number'] ?? '');
    $customer_email = htmlspecialchars($row['customer_email'] ?? '');
    $company_address = htmlspecialchars($row['company_address'] ?? '');
}

$invoice_number = 'DC-' . str_pad($row['id'], 4, '0', STR_PAD_LEFT);
$invoice_date = date('d M Y', strtotime($row['invoice_date']));
$status = ucfirst($row['status']);

// Get image and convert to base64 for dompdf
$logo_path = '../../image/Dc-logo.png';
$logo_data = base64_encode(file_get_contents($logo_path));
$logo_src = 'data:image/png;base64,' . $logo_data;

$sig_path = '../../image/sig.png';
$sig_data = base64_encode(file_get_contents($sig_path));
$sig_src = 'data:image/png;base64,' . $sig_data;

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Invoice ' . $invoice_number . '</title>
    <style>
        body { font-family: "Helvetica", "Arial", sans-serif; font-size: 14px; color: #333; line-height: 1.5; }
        .container { padding: 20px; }
        .header { width: 100%; margin-bottom: 20px; border-bottom: 2px solid #0056b3; padding-bottom: 10px; }
        .header table { width: 100%; }
        .logo { width: 180px; }
        .company-info { text-align: right; font-size: 12px; color: #555; }
        .company-info h2 { color: #0056b3; margin: 0 0 5px 0; font-size: 20px; }
        .invoice-title-box { background: #f4f4f4; padding: 15px; margin-bottom: 20px; text-align: center; border: 1px solid #ddd; }
        .invoice-title-box h1 { margin: 0; color: #0056b3; font-size: 24px; letter-spacing: 2px;}
        .billing-flex { width: 100%; margin-bottom: 20px; }
        .bill-to { width: 50%; float: left; }
        .invoice-meta { width: 50%; float: right; text-align: right; }
        .clear { clear: both; }
        .section-title { color: #0056b3; font-size: 16px; margin-bottom: 8px; border-bottom: 1px solid #ddd; padding-bottom: 3px; font-weight: bold; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.items th { background: #0056b3; color: white; padding: 10px; text-align: left; }
        table.items td { padding: 10px; border-bottom: 1px solid #eee; }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .totals { width: 50%; float: right; margin-bottom: 30px; }
        .totals table { width: 100%; border-collapse: collapse; }
        .totals td { padding: 8px; border-bottom: 1px solid #eee; }
        .totals .final-total { font-size: 18px; font-weight: bold; color: #0056b3; }
        .bank-details { width: 50%; float: left; font-size: 13px; color: #555; background: #f9f9f9; padding: 15px; border-radius: 5px; border-left: 4px solid #0056b3;}
        .signature { text-align: right; margin-top: 50px; }
        .signature img { width: 120px; }
        .footer { text-align: center; margin-top: 30px; font-size: 11px; color: #888; border-top: 1px solid #eee; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="container">
        
        <div class="header">
            <table>
                <tr>
                    <td style="width: 50%;"><img src="' . $logo_src . '" class="logo" alt="Design Club Logo"></td>
                    <td class="company-info" style="width: 50%;">
                        <h2>Design Club</h2>
                        <strong>GSTIN:</strong> 24AATFM4788N129<br>
                        301-Sambhaav Complex, Above SBI Bank<br>
                        Nana Mava Main Rd, Rajkot, Gujarat 360005<br>
                        Email: payment@designclub.in
                    </td>
                </tr>
            </table>
        </div>

        <div class="invoice-title-box">
            <h1>TAX INVOICE</h1>
        </div>

        <div class="billing-flex">
            <div class="bill-to">
                <div class="section-title">Bill To:</div>
                <strong>' . $customer_name . '</strong><br>';

if ($company_address)
    $html .= nl2br($company_address) . '<br>';
if ($customer_email)
    $html .= $customer_email . '<br>';
if ($gst_number)
    $html .= '<strong>GSTIN:</strong> ' . $gst_number;

$html .= '  </div>
            <div class="invoice-meta">
                <strong>Invoice No:</strong> ' . $invoice_number . '<br>
                <strong>Date:</strong> ' . $invoice_date . '<br>
                <strong>Status:</strong> <span style="color:' . ($status == 'Paid' ? 'green' : 'red') . ';">' . $status . '</span>
            </div>
            <div class="clear"></div>
        </div>

        <table class="items">
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="text-center">HSN/SAC</th>
                    <th class="text-center">Qty</th>
                    <th class="text-right">Unit Price</th>
                    <th class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>' . htmlspecialchars($row['description']) . '</td>
                    <td class="text-center">' . htmlspecialchars($row['hsn_code'] ?? '998314') . '</td>
                    <td class="text-center">1</td>
                    <td class="text-right">₹' . number_format($row['subtotal'], 2) . '</td>
                    <td class="text-right">₹' . number_format($row['subtotal'], 2) . '</td>
                </tr>
            </tbody>
        </table>

        <div class="billing-flex">
            <div class="bank-details">
                <div class="section-title" style="border:none; margin-bottom:5px;">Bank Details</div>
                <strong>Account Name:</strong> DESIGNCLUB<br>
                <strong>Account Number:</strong> 0119102000027478<br>
                <strong>Bank Name:</strong> IDBI Bank<br>
                <strong>IFSC Code:</strong> IBK10000119<br>
                <small>Branch: SHIV DARSHAN, JAGNATH PLOT CORNER, RAJKOT - 360001</small>
            </div>

            <div class="totals">
                <table>
                    <tr>
                        <td class="text-right">Subtotal:</td>
                        <td class="text-right">₹' . number_format($row['subtotal'], 2) . '</td>
                    </tr>';

if ($row['igst_amount'] > 0) {
    $html .= '
                    <tr>
                        <td class="text-right">IGST (18%):</td>
                        <td class="text-right">₹' . number_format($row['igst_amount'], 2) . '</td>
                    </tr>';
} else {
    $html .= '
                    <tr>
                        <td class="text-right">CGST (9%):</td>
                        <td class="text-right">₹' . number_format($row['cgst_amount'], 2) . '</td>
                    </tr>
                    <tr>
                        <td class="text-right">SGST (9%):</td>
                        <td class="text-right">₹' . number_format($row['sgst_amount'], 2) . '</td>
                    </tr>';
}

$html .= '          <tr>
                        <td class="text-right final-total">Total:</td>
                        <td class="text-right final-total">₹' . number_format($row['amount'], 2) . '</td>
                    </tr>
                </table>
            </div>
            <div class="clear"></div>
        </div>

        <div class="signature">
            <img src="' . $sig_src . '" alt="Signature"><br>
            <strong>Authorized Signatory</strong><br>
            <small>(for Design Club)</small>
        </div>

        <div class="footer">
            This is a computer generated invoice and does not require a physical signature.
        </div>
    </div>
</body>
</html>';

ob_end_clean();

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$dompdf->stream("Invoice_{$invoice_number}.pdf", array("Attachment" => false)); // Use false to open in browser (inline), true to force download
?>