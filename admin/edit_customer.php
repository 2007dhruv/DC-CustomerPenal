<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
require_once '../db.php';

if (!isset($_GET['id'])) {
    die("Customer ID is required.");
}

$id = intval($_GET['id']);

// Update logic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['customer_name'];
    $number = $_POST['customer_number'];
    $email = $_POST['customer_email'];
    $company_name = $_POST['company_name'];
    $company_email = $_POST['company_email'];
    $company_address = $_POST['company_address'];
    $gst = $_POST['gst_number'];
    $services = $_POST['services'];
    $purchase = $_POST['purchase_date'];
    $expiry = $_POST['expiry_date'];
    $price = $_POST['price'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE customers SET customer_name=?, customer_number=?, customer_email=?,
        company_name=?, company_email=?, company_address=?,
        gst_number=?, services=?, purchase_date=?, expiry_date=?, price=?, status=?
        WHERE id=?");
    $stmt->bind_param(
        "ssssssssssdsi",
        $name,
        $number,
        $email,
        $company_name,
        $company_email,
        $company_address,
        $gst,
        $services,
        $purchase,
        $expiry,
        $price,
        $status,
        $id
    );
    $stmt->execute();
    header("Location: ViewCustomer.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html>

<head>
    <title>Edit Customer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <?php include 'navbar.php'; ?>
    <div class="container mt-5">
        <h2>Edit Customer</h2>
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-4"><input name="customer_name"
                        value="<?= htmlspecialchars($customer['customer_name']) ?>" class="form-control"
                        placeholder="Customer Name" required></div>
                <div class="col-md-4"><input name="customer_number"
                        value="<?= htmlspecialchars($customer['customer_number']) ?>" class="form-control"
                        placeholder="Customer Number"></div>
                <div class="col-md-4"><input name="customer_email" type="email"
                        value="<?= htmlspecialchars($customer['customer_email']) ?>" class="form-control"
                        placeholder="Customer Email"></div>
                <div class="col-md-4"><input name="company_name"
                        value="<?= htmlspecialchars($customer['company_name']) ?>" class="form-control"
                        placeholder="Company Name"></div>
                <div class="col-md-4"><input name="company_email" type="email"
                        value="<?= htmlspecialchars($customer['company_email']) ?>" class="form-control"
                        placeholder="Company Email"></div>
                <div class="col-md-4"><input name="company_address"
                        value="<?= htmlspecialchars($customer['company_address']) ?>" class="form-control"
                        placeholder="Company Address"></div>
                <div class="col-md-4"><input name="gst_number"
                        value="<?= htmlspecialchars($customer['gst_number']) ?>" class="form-control"
                        placeholder="GST Number"></div>
                <div class="col-md-4"><input name="services"
                        value="<?= htmlspecialchars($customer['services']) ?>" class="form-control"
                        placeholder="Services"></div>
                <div class="col-md-4"><input name="purchase_date" type="date" value="<?= $customer['purchase_date'] ?>"
                        class="form-control"></div>
                <div class="col-md-4"><input name="expiry_date" type="date" value="<?= $customer['expiry_date'] ?>"
                        class="form-control"></div>
                <div class="col-md-4"><input name="price" type="number" step="0.01" value="<?= $customer['price'] ?>"
                        class="form-control" placeholder="Price"></div>
                <div class="col-md-4">
                    <select name="status" class="form-control">
                        <option value="active" <?= $customer['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $customer['status'] === 'inactive' ? 'selected' : '' ?>>Inactive
                        </option>
                    </select>
                </div>
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Update</button>
                <a href="ViewCustomer.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>