<?php
session_start();
require 'db.php';

if (!isset($_SESSION['customer_id'])) {
    header("Location: customer_login.php");
    exit;
}

$customer_id = $_SESSION['customer_id'];

// Get customer details
$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

$renew_link = "renew.php?token=" . urlencode($customer['renew_token']);

// Get customer's services
$services_stmt = $conn->prepare("SELECT services, purchase_date, expiry_date, price FROM customers WHERE id = ?");
$services_stmt->bind_param("i", $customer_id);
$services_stmt->execute();
$services = $services_stmt->get_result()->fetch_assoc();

// Get invoices
$invoices = [];
$invoice_stmt = $conn->prepare("SELECT id, amount, invoice_date, status FROM invoices WHERE customer_id = ? ORDER BY invoice_date DESC");
$invoice_stmt->bind_param("i", $customer_id);
$invoice_stmt->execute();
$invoices = $invoice_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>

<head>
    <title>Customer Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    <style>
        .badge-expired {
            background-color: #dc3545;
        }

        .badge-active {
            background-color: #28a745;
        }

        .service-status {
            width: 80px;
        }

        .invoice-modal-btn {
            cursor: pointer;
        }

        .invoice-container {
            padding: 20px;
        }

        .invoice-header {
            border-bottom: 1px solid #eee;
            margin-bottom: 20px;
            padding-bottom: 20px;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">design clube</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="profileDropdown" role="button"
                            data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> My Profile
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <h6 class="dropdown-header">Customer Information</h6>
                            </li>
                            <li>
                                <div class="dropdown-item"><strong>Name:</strong>
                                    <?= htmlspecialchars($customer['customer_name']) ?></div>
                            </li>
                            <li>
                                <div class="dropdown-item"><strong>Email:</strong>
                                    <?= htmlspecialchars($customer['customer_email']) ?></div>
                            </li>
                            <li>
                                <div class="dropdown-item"><strong>Phone:</strong>
                                    <?= htmlspecialchars($customer['customer_number']) ?></div>
                            </li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li>
                                <h6 class="dropdown-header">Company Information</h6>
                            </li>
                            <li>
                                <div class="dropdown-item"><strong>Company:</strong>
                                    <?= htmlspecialchars($customer['company_name']) ?></div>
                            </li>
                            <li>
                                <div class="dropdown-item"><strong>GST:</strong>
                                    <?= htmlspecialchars($customer['gst_number']) ?></div>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a href="logout.php" class="nav-link">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Services Section -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">My Services</h5>
                <a href="<?= $renew_link ?>" class="btn btn-light">Renew / Extend Plan</a>
            </div>
            <div class="card-body">
                <table id="servicesTable" class="table table-striped" style="width:100%">
                    <thead>
                        <tr>
                            <th>Service</th>
                            <th>Purchase Date</th>
                            <th>Expiry Date</th>
                            <th>Price</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?= htmlspecialchars($services['services']) ?></td>
                            <td><?= date('d M Y', strtotime($services['purchase_date'])) ?></td>
                            <td
                                class="<?= (strtotime($services['expiry_date']) < time()) ? 'text-danger' : 'text-success' ?>">
                                <?= date('d M Y', strtotime($services['expiry_date'])) ?>
                            </td>
                            <td>₹<?= number_format($services['price'], 2) ?></td>
                            <td class="service-status">
                                <span
                                    class="badge rounded-pill <?= (strtotime($services['expiry_date']) >= time()) ? 'bg-success' : 'bg-danger' ?>">
                                    <?= (strtotime($services['expiry_date']) >= time() ? 'Active' : 'Expired') ?>
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Invoices Section -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Invoice History</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($invoices)): ?>
                    <table id="invoicesTable" class="table table-striped" style="width:100%">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($invoices as $invoice): ?>
                                <tr>
                                    <td>INV-<?= str_pad($invoice['id'], 5, '0', STR_PAD_LEFT) ?></td>
                                    <td><?= date('d M Y', strtotime($invoice['invoice_date'])) ?></td>
                                    <td>₹<?= number_format($invoice['amount'], 2) ?></td>
                                    <td>
                                        <span
                                            class="badge rounded-pill <?= $invoice['status'] === 'paid' ? 'bg-success' : 'bg-warning' ?>">
                                            <?= ucfirst($invoice['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="get_invoice.php?id=<?= $invoice['id'] ?>" class="btn btn-sm btn-primary"
                                            target="_blank">
                                            View Invoice
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="alert alert-info">No invoices found</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function () {
            // Initialize DataTables
            $('#servicesTable, #invoicesTable').DataTable({
                responsive: true,
                pageLength: 10
            });
        });
    </script>

    <style media="print">
        @media print {
            body {
                background-color: white;
                margin: 0;
                padding: 0;
            }

            .navbar,
            .container>.card,
            .modal-header,
            .modal-footer {
                display: none !important;
            }

            .modal-dialog {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
            }

            .modal-content {
                box-shadow: none !important;
                border: none !important;
                background: white !important;
            }

            .modal-body {
                padding: 0 !important;
            }

            #invoiceDetails {
                display: block !important;
                width: 100% !important;
            }
        }
    </style>
</body>

</html>