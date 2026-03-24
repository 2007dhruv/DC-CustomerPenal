<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}
require_once '../../db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $stmt = $conn->prepare("INSERT INTO external_customers
        (customer_name, customer_email, company_name, company_address, gst_number, out_of_state)
        VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param(
        "sssssi",
        $_POST['customer_name'],
        $_POST['customer_email'],
        $_POST['company_name'],
        $_POST['company_address'],
        $_POST['gst_number'],
        $_POST['out_of_state']
    );
    if ($stmt->execute()) {
        $external_customer_id = $stmt->insert_id;
        $_POST['customer_id'] = 'ext_' . $external_customer_id;
        $_POST['gst_type'] = $_POST['out_of_state'] ? 'out' : 'in';
        include 'SaveInvoice.php';
        exit;
    }
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Create Invoice for External Customer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }

        .invoice-container {
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            margin-top: 30px;
            margin-bottom: 30px;
        }

        h2 {
            color: #4e73df;
            font-weight: 600;
        }
    </style>
</head>

<body>
    <?php include '../navbar.php'; ?>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="invoice-container">
                    <h2 class="text-center">Create Invoice — External Customer</h2>
                    <form method="POST" action="CreateExternalInvoice.php">
                        <input type="hidden" name="customer_id" value="ext_">
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Customer Name*:</label>
                                <input type="text" name="customer_name" class="form-control mb-3" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email:</label>
                                <input type="email" name="customer_email" class="form-control mb-3">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Company Name:</label>
                                <input type="text" name="company_name" class="form-control mb-3">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">GST Number:</label>
                                <input type="text" name="gst_number" class="form-control mb-3">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Company Address:</label>
                            <textarea name="company_address" class="form-control"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Customer Location:</label>
                            <select name="out_of_state" class="form-select" required>
                                <option value="0">Within State (CGST + SGST)</option>
                                <option value="1">Out of State (IGST)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description*:</label>
                            <textarea name="description" class="form-control" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">HSN/SAC Code:</label>
                                <input type="text" name="hsn_code" class="form-control mb-3" value="998314" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Subtotal (₹)*:</label>
                                <input type="number" step="0.01" name="subtotal" class="form-control mb-3" required>
                            </div>
                        </div>
                        <div class="row" style="display:none;">
                            <div class="col-md-6">
                                <label class="form-label">Invoice Date:</label>
                                <input type="date" name="invoice_date" class="form-control" id="invoice_date">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Status:</label>
                                <select name="status" class="form-select mb-3">
                                    <option value="unpaid">Unpaid</option>
                                    <option value="paid">Paid</option>
                                </select>
                            </div>
                        </div>
                        <div class="text-center mt-4">
                            <input type="submit" class="btn btn-primary" value="Create Invoice">
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const el = document.getElementById('invoice_date');
            if (el) el.value = new Date().toISOString().split('T')[0];
        });
    </script>
</body>

</html>