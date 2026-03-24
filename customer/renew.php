<?php
session_start();
require 'razorpay_config.php';
require 'db.php'; // your database connection

// Get renew_token from URL
if (!isset($_GET['token'])) {
    die("Invalid request");
}

$token = $_GET['token'];

// Get customer info by token
$stmt = $conn->prepare("SELECT * FROM customers WHERE renew_token = ?");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Invalid token");
}

$customer = $result->fetch_assoc();

// Initialize variables
$base_price = $customer['price']; // This should be the price WITHOUT GST from your database
$out_of_state = isset($customer['out_of_state']) ? $customer['out_of_state'] : 0;

// Calculate GST based on customer location
if ($out_of_state) {
    // Out of state - IGST 18%
    $igst = $base_price * 0.18; // ₹18
    $cgst = 0;
    $sgst = 0;
} else {
    // In state - CGST 9% + SGST 9%
    $igst = 0;
    $cgst = $base_price * 0.09; // ₹9
    $sgst = $base_price * 0.09; // ₹9
}

$total_amount = $base_price + $igst + $cgst + $sgst; // ₹118
?>

<!DOCTYPE html>
<html>
<head>
    <title>Renew Plan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
<div class="container">
            <a class="navbar-brand" href="#">our company</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown" style="color:white">
                            <i class="bi bi-person-circle"></i> My Profile
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><h6 class="dropdown-header">Customer Information</h6></li>
                            <li><div class="dropdown-item"><strong>Name:</strong> <?= htmlspecialchars($customer['customer_name']) ?></div></li>
                            <li><div class="dropdown-item"><strong>Email:</strong> <?= htmlspecialchars($customer['customer_email']) ?></div></li>
                            <li><div class="dropdown-item"><strong>Phone:</strong> <?= htmlspecialchars($customer['customer_number']) ?></div></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><h6 class="dropdown-header">Company Information</h6></li>
                            <li><div class="dropdown-item"><strong>Company:</strong> <?= htmlspecialchars($customer['company_name']) ?></div></li>
                            <li><div class="dropdown-item"><strong>GST:</strong> <?= htmlspecialchars($customer['gst_number']) ?></div></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a href="logout.php" class="nav-link" style="color:white">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
</nav>

<h2>Renew Your Plan</h2>
<table class="table table-bordered">
    <tr>
        <td>Service Amount</td>
        <td class="text-end">₹<?= number_format($base_price, 2) ?></td>
    </tr>
    
    <?php if ($out_of_state): ?>
    <tr>
        <td>IGST (18%)</td>
        <td class="text-end">₹<?= number_format($igst, 2) ?></td>
    </tr>
    <?php else: ?>
    <tr>
        <td>CGST (9%)</td>
        <td class="text-end">₹<?= number_format($cgst, 2) ?></td>
    </tr>
    <tr>
        <td>SGST (9%)</td>
        <td class="text-end">₹<?= number_format($sgst, 2) ?></td>
    </tr>
    <?php endif; ?>
    
    <tr class="fw-bold">
        <td>Total Amount</td>
        <td class="text-end">₹<?= number_format($total_amount, 2) ?></td>
    </tr>
</table>

<button id="pay-btn" class="btn btn-primary">Pay Now</button>
<button class="btn btn-primary"><a href="customer_dashboard.php" style="text-decoration: none; color:aliceblue;">back</a></button>
<script>
    document.getElementById('pay-btn').onclick = function(e) {
        var options = {
            "key": "<?= $keyId ?>",
            "amount": <?= $total_amount * 100 ?>,
            "currency": "INR",
            "name": "Your Company",
            "description": "Renewal for <?= htmlspecialchars($customer['services']) ?>",
            "handler": function (response){
                window.location.href = "payment_success.php?token=<?= $token ?>&payment_id=" + response.razorpay_payment_id;
            },
            "prefill": {
                "name": "<?= htmlspecialchars($customer['customer_name']) ?>",
                "email": "<?= htmlspecialchars($customer['customer_email']) ?>"
            },
            "theme": {
                "color": "#0f69c9"
            }
        };
        var rzp = new Razorpay(options);
        rzp.open();
        e.preventDefault();
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>