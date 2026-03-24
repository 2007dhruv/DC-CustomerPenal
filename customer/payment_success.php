<?php
session_start();
require 'db.php';

// Manual FPDF installation
require 'fpdf/fpdf.php'; // Make sure you have FPDF library in an 'fpdf' directory

// Manual PHPMailer installation
// Manual PHPMailer installation
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

if (!isset($_GET['token'])) {
    die("Invalid request");
}

$token = $_GET['token'];

// Get customer from token
$stmt = $conn->prepare("SELECT * FROM customers WHERE renew_token = ?");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Invalid or expired token.");
}

$customer = $result->fetch_assoc();
$customer_id = $customer['id'];
$base_price = $customer['price']; // Price without GST
$amount = $base_price; // This is now the price without GST

if ($customer['out_of_state']) {
    // Out of state - IGST 18%
    $igst = $base_price * 0.18;
    $cgst = 0;
    $sgst = 0;
} else {
    // In state - CGST 9% + SGST 9%
    $igst = 0;
    $cgst = $base_price * 0.09;
    $sgst = $base_price * 0.09;
}

$total_amount = $base_price + $igst + $cgst + $sgst;
$subtotal = $base_price; // This is the amount before GST

// Then update your invoice insertion:
$invoice_stmt = $conn->prepare("
    INSERT INTO invoices 
    (customer_id, amount, subtotal, igst_amount, cgst_amount, sgst_amount, invoice_date, status) 
    VALUES (?, ?, ?, ?, ?, ?, NOW(), 'Paid')
");
$invoice_stmt->bind_param("iddddd", $customer_id, $total_amount, $subtotal, $igst, $cgst, $sgst);

$invoice_stmt->execute();
$invoice_id = $conn->insert_id;

// Generate PDF invoice
$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial','B',16);
$pdf->Cell(0,10,'Invoice #INV-'.str_pad($invoice_id, 5, '0', STR_PAD_LEFT),0,1,'C');

// Add company info
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,10,'DesignClub',0,1);
$pdf->Cell(0,10,'GSTIN: 24AATFM4788N129',0,1);
$pdf->Cell(0,10,'301-Sambhaav Complex, Above SBI Bank',0,1);
$pdf->Cell(0,10,'Nana Mava Main Rd, Rajkot, Gujarat 360005',0,1);
$pdf->Ln(10);

// Customer info
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,10,'Invoice To:',0,1);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,10,$customer['customer_name'],0,1);
$pdf->Cell(0,10,$customer['company_name'],0,1);
if (!empty($customer['gst_number'])) {
    $pdf->Cell(0,10,'GSTIN: '.$customer['gst_number'],0,1);
}
$pdf->Ln(10);

// Invoice items
$pdf->SetFont('Arial','B',12);
$pdf->Cell(80,10,'Description',1,0);
$pdf->Cell(30,10,'HSN Code',1,0);
$pdf->Cell(30,10,'Qty',1,0);
$pdf->Cell(30,10,'Price',1,0);
$pdf->Cell(30,10,'Amount',1,1);

$pdf->SetFont('Arial','',12);
$pdf->Cell(80,10,$customer['services'],1,0);
$pdf->Cell(30,10,'998314',1,0);
$pdf->Cell(30,10,'1',1,0);
$pdf->Cell(30,10,'INR'.number_format($subtotal,2),1,0);
$pdf->Cell(30,10,'INR'.number_format($subtotal,2),1,1);

// GST breakdown
$pdf->Cell(170,10,'Subtotal:',1,0,'R');
$pdf->Cell(30,10,'INR'.number_format($subtotal,2),1,1);

$pdf->Cell(170,10,'CGST (9%):',1,0,'R');
$pdf->Cell(30,10,'INR'.number_format($cgst,2),1,1);

$pdf->Cell(170,10,'SGST (9%):',1,0,'R');
$pdf->Cell(30,10,'INR'.number_format($sgst,2),1,1);
$pdf->Cell(170,10,'IGST (18%):',1,0,'R');
$pdf->Cell(30,10,'INR'.number_format($igst,2),1,1);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(170,10,'Total:',1,0,'R');
$pdf->Cell(30,10,'INR'.number_format($total_amount,2),1,1);

// Bank details
$pdf->Ln(10);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,10,'Bank Account Details:',0,1);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,10,'Account Name: DESIGNCLUB',0,1);
$pdf->Cell(0,10,'Account Number: 0119102000027478',0,1);
$pdf->Cell(0,10,'Bank Name: IDBI Bank',0,1);
$pdf->Cell(0,10,'IFSC: IBK10000119',0,1);

// Ensure invoices directory exists
if (!file_exists('invoices')) {
    mkdir('invoices', 0755, true);
}

$invoice_filename = "invoice_$invoice_id.pdf";
$pdf->Output('F', 'invoices/'.$invoice_filename);

// Send email
$mail = new PHPMailer(true); // Enable exceptions

try {
    // Server settings
    $mail->isSMTP();
    $mail->Host = getenv('SMTP_HOST');
    $mail->SMTPAuth = true;
    $mail->Username = getenv('SMTP_USER');
    $mail->Password = getenv('SMTP_PASS');
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = getenv('SMTP_PORT');
    $mail->Timeout   = 30;
    // Recipients
    $mail->setFrom(getenv('SMTP_FROM_EMAIL'), getenv('SMTP_FROM_NAME'));
    $mail->addAddress($customer['customer_email']);
    $mail->addReplyTo('support@designclub.in', 'DesignClub Support');

    // Content
    $mail->isHTML(true);
    $mail->Subject = 'Payment Receipt for Invoice #INV-'.str_pad($invoice_id, 5, '0', STR_PAD_LEFT);
    $mail->Body = "
        <h2>Thank you for your payment!</h2>
        <p>Dear ".htmlspecialchars($customer['customer_name']).",</p>
        <p>We have received your payment of ₹".number_format($total_amount, 2)." for ".htmlspecialchars($customer['services']).".</p>
        <p><strong>Invoice Number:</strong> INV-".str_pad($invoice_id, 5, '0', STR_PAD_LEFT)."</p>
        <p><strong>Payment Date:</strong> ".date('d M Y')."</p>
        <p>Please find your invoice attached.</p>
        <p>If you have any questions, please contact our support team.</p>
        <p>Best regards,<br>DesignClub Team</p>
    ";

       // Attach invoice if exists
   if (file_exists('invoices/'.$invoice_filename)) {
        $mail->addAttachment('invoices/'.$invoice_filename);
    } else {
        error_log("Invoice file not found: invoices/$invoice_filename");
    }
    $mail->send();
    $_SESSION['email_sent'] = true;
} catch (Exception $e) {
    // Log error but don't stop execution
    error_log("Email sending failed: ".$mail->ErrorInfo);
    $_SESSION['email_error'] = "Email could not be sent. Error: ".$mail->ErrorInfo;
}

// Clear the renew token and redirect
$_SESSION['customer_id'] = $customer_id;
header("Location: customer_dashboard.php");
exit;
?>