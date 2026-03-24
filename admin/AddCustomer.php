<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
require_once '../db.php';

$success = false;
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $customer_name = $_POST['customer_name'];
    $customer_number = $_POST['customer_number'];
    $customer_email = $_POST['customer_email'];
    $company_name = $_POST['company_name'];
    $company_email = $_POST['company_email'];
    $company_address = $_POST['company_address'];
    $gst_number = $_POST['gst_number'];
    $services = $_POST['services'];
    $purchase_date = $_POST['purchase_date'];
    $expiry_date = $_POST['expiry_date'];
    $price = $_POST['price'];
    $out_of_state = isset($_POST['out_of_state']) ? 1 : 0;

    // Auto-generate username and password
    $username = strtolower(preg_replace('/\s+/', '', $customer_name)) . rand(100, 999);
    $raw_password = bin2hex(random_bytes(4)); // 8-char password
    $payment_status = 'unpaid';
    $renew_token = bin2hex(random_bytes(16));

    $stmt = $conn->prepare("INSERT INTO customers (
        customer_name, customer_number, customer_email,
        company_name, company_email, company_address,
        gst_number, services, purchase_date, expiry_date,
        price, username, password, payment_status, renew_token, out_of_state
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param(
        "ssssssssssdssssi",
        $customer_name,
        $customer_number,
        $customer_email,
        $company_name,
        $company_email,
        $company_address,
        $gst_number,
        $services,
        $purchase_date,
        $expiry_date,
        $price,
        $username,
        $raw_password,
        $payment_status,
        $renew_token,
        $out_of_state
    );

    if ($stmt->execute()) {
        $new_customer_id = $stmt->insert_id;
        $stmt->close();

        // --- Auto-generate initial invoice (same logic as renewal) ---
        $gst_type = $out_of_state ? 'out' : 'in';
        $subtotal = (float) $price;
        $gst_rate = 18;
        $cgst = ($gst_type === 'in') ? round($subtotal * ($gst_rate / 2) / 100, 2) : 0;
        $sgst = ($gst_type === 'in') ? round($subtotal * ($gst_rate / 2) / 100, 2) : 0;
        $igst = ($gst_type === 'out') ? round($subtotal * $gst_rate / 100, 2) : 0;
        $total = round($subtotal + $cgst + $sgst + $igst, 2);
        $description = "Initial subscription — " . $services;

        $inv = $conn->prepare("INSERT INTO invoices
            (customer_id, amount, invoice_date, status, cgst_amount, sgst_amount, subtotal, igst_amount, description, hsn_code)
            VALUES (?, ?, ?, 'paid', ?, ?, ?, ?, ?, '998314')");
        $inv->bind_param(
            "idsdddds",
            $new_customer_id,
            $total,
            $purchase_date,
            $cgst,
            $sgst,
            $subtotal,
            $igst,
            $description
        );
        $inv->execute();
        $invoice_id = $inv->insert_id;
        $inv->close();

        // Redirect to ViewCustomer in current tab, and open PDF in new tab
        echo "<script>
            window.open('invoice/generate_invoice_pdf.php?id=$invoice_id', '_blank');
            window.location.href = 'ViewCustomer.php';
        </script>";
        exit();
    } else {
        $error = "Execution failed: " . $stmt->error;
    }

    $stmt->close();
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Add Customer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <?php include 'navbar.php'; ?>
    <div class="container mt-5">
        <h2>Add New Customer</h2>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <?= $error ?>
            </div>
        <?php endif; ?>
        <form method="POST" action="AddCustomer.php">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label>Customer Name</label>
                    <input type="text" name="customer_name" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Customer Number</label>
                    <input type="text" name="customer_number" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Customer Email</label>
                    <input type="email" name="customer_email" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Company Name</label>
                    <input type="text" name="company_name" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Company Email</label>
                    <input type="email" name="company_email" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Company Address</label>
                    <input type="text" name="company_address" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>GST Number</label>
                    <input type="text" name="gst_number" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Services</label>
                    <input type="text" name="services" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Purchase Date</label>
                    <input type="date" name="purchase_date" id="purchase_date" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Expiry Date <small class="text-muted">(auto: +1 year)</small></label>
                    <input type="date" name="expiry_date" id="expiry_date" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Price</label>
                    <input type="number" name="price" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>
                        <input type="checkbox" name="out_of_state" value="1"> Customer is from another state
                    </label>
                </div>
            </div>
            <button type="submit" class="btn btn-success">Save Customer</button>
        </form>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('purchase_date').addEventListener('change', function () {
            const purchase = new Date(this.value);
            if (!isNaN(purchase)) {
                purchase.setFullYear(purchase.getFullYear() + 1);
                // Format as YYYY-MM-DD for the date input
                const yyyy = purchase.getFullYear();
                const mm = String(purchase.getMonth() + 1).padStart(2, '0');
                const dd = String(purchase.getDate()).padStart(2, '0');
                document.getElementById('expiry_date').value = `${yyyy}-${mm}-${dd}`;
            }
        });
    </script>
</body>

</html>