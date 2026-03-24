<?php
require_once '../../db.php';

if (!function_exists('calculateGST')) {
  function calculateGST($subtotal, $gstType = 'in', $gstRate = 18)
  {
    $subtotal = (float) $subtotal;
    $cgst = ($gstType === 'in') ? ($subtotal * ($gstRate / 2)) / 100 : 0;
    $sgst = ($gstType === 'in') ? ($subtotal * ($gstRate / 2)) / 100 : 0;
    $igst = ($gstType === 'out') ? ($subtotal * $gstRate) / 100 : 0;
    return [
      'subtotal' => round($subtotal, 2),
      'cgst' => round($cgst, 2),
      'sgst' => round($sgst, 2),
      'igst' => round($igst, 2),
      'total' => round($subtotal + $cgst + $sgst + $igst, 2),
    ];
  }
}

$customer_id = $_POST['customer_id'] ?? null;
$invoice_date = $_POST['invoice_date'] ?? date('Y-m-d');
$description = $_POST['description'] ?? '';
$hsn_code = $_POST['hsn_code'] ?? '998314';
$subtotal = (float) filter_var($_POST['subtotal'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
$gst_type = $_POST['gst_type'] ?? 'in';
$status = $_POST['status'] ?? 'unpaid';

if (empty($customer_id))
  die("<div class='alert alert-danger'>Customer ID is required</div>");
if ($subtotal <= 0)
  die("<div class='alert alert-danger'>Subtotal must be greater than 0</div>");

$is_external = strpos($customer_id, 'ext_') === 0;
$db_customer_id = $is_external ? -1 * (int) substr($customer_id, 4) : (int) $customer_id;

$gst = calculateGST($subtotal, $gst_type);
$stmt = $conn->prepare("INSERT INTO invoices
    (customer_id, amount, invoice_date, status, cgst_amount, sgst_amount, subtotal, igst_amount, description, hsn_code)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param(
  "idsssdddds",
  $db_customer_id,
  $gst['total'],
  $invoice_date,
  $status,
  $gst['cgst'],
  $gst['sgst'],
  $gst['subtotal'],
  $gst['igst'],
  $description,
  $hsn_code
);

echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">
    <title>Invoice Saved</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    </head><body><div class="container"><div style="max-width:600px;margin:2rem auto;padding:2rem;border-radius:8px;box-shadow:0 0 15px rgba(0,0,0,0.1);" class="text-center">';

if ($stmt->execute()) {
  $invoice_id = $stmt->insert_id;
  echo '<div class="alert alert-success mb-4">
            <h4><i class="bi bi-check-circle-fill"></i> Invoice Saved!</h4>
            <p class="mb-0">Invoice #DC-' . str_pad($invoice_id, 4, '0', STR_PAD_LEFT) . '</p>
          </div>
          <div class="d-grid gap-3">
            <a href="generate_invoice_pdf.php?id=' . $invoice_id . '" class="btn btn-primary" target="_blank">
              <i class="bi bi-download"></i> Download Invoice PDF
            </a>
            <a href="' . ($is_external ? 'CreateExternalInvoice.php' : 'CreateInvoice.php') . '" class="btn btn-outline-secondary">
              <i class="bi bi-plus-circle"></i> Create Another Invoice
            </a>
            <a href="../ViewCustomer.php" class="btn btn-outline-secondary">
              Back to Customers
            </a>
          </div>';
} else {
  echo '<div class="alert alert-danger"><h4>Error Saving Invoice</h4><p>' . $stmt->error . '</p>
          <a href="javascript:history.back()" class="btn btn-warning">Go Back</a></div>';
}

echo '</div></div></body></html>';
$stmt->close();
$conn->close();
?>