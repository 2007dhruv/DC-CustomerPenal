<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
require_once '../db.php';

// Fetch all inactive customers
$query = "SELECT * FROM customers WHERE status = 'inactive'";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html>

<head>
    <title>Inactive Customers</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        table.dataTable td {
            white-space: nowrap;
        }
    </style>
</head>

<body>
    <?php include 'navbar.php'; ?>
    <div class="container mt-4">
        <h2>Inactive / Expired Customers</h2>
        <table id="inactiveTable" class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Company</th>
                    <th>Service</th>
                    <th>Price</th>
                    <th>Purchase</th>
                    <th>Expiry</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?= $row['id'] ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['customer_name']) ?><br>
                            <?= htmlspecialchars($row['customer_email']) ?><br>
                            <?= htmlspecialchars($row['customer_number']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['company_name']) ?><br>
                            <?= htmlspecialchars($row['company_email']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['services']) ?>
                        </td>
                        <td>
                            ₹<?= number_format($row['price'], 2) ?>
                        </td>
                        <td>
                            <?= date('d-m-Y', strtotime($row['purchase_date'])) ?>
                        </td>
                        <td>
                            <?= date('d-m-Y', strtotime($row['expiry_date'])) ?>
                        </td>
                        <td>
                            <a href="toggle_status.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-secondary">Reactivate</a>
                            <a href="renew_customer.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-success" title="Renew (Add 1 Year)">
                                <i class="bi bi-arrow-clockwise"></i>
                            </a>
                            <a href="delete.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm"
                                onclick="return confirm('Are you sure you want to permanently delete this customer?')"
                                title="Delete">
                                Delete
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function () { $('#inactiveTable').DataTable(); });
    </script>
</body>

</html>