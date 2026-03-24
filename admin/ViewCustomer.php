<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
require_once '../db.php';

// Handle toggle status (inline POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {
    $id = intval($_POST['toggle_id']);
    $stmt = $conn->prepare("SELECT status, expiry_date FROM customers WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $newStatus = ($result['status'] === 'active') ? 'inactive' : 'active';
    $newExpiry = $result['expiry_date'];
    if ($newStatus === 'active') {
        $newExpiry = date('Y-m-d', strtotime($newExpiry . ' +1 year'));
    }
    $update = $conn->prepare("UPDATE customers SET status = ?, expiry_date = ? WHERE id = ?");
    $update->bind_param("ssi", $newStatus, $newExpiry, $id);
    $update->execute();
    header("Location: ViewCustomer.php");
    exit;
}

$filter = $_GET['filter'] ?? 'all';
$month_filter = $_GET['month'] ?? '';
$today = date('Y-m-d');

$where = [];
$params = [];
$types = '';

if ($filter === 'expired') {
    $where[] = "expiry_date < ?";
    $params[] = $today;
    $types .= 's';
} elseif ($filter === 'active') {
    $where[] = "expiry_date >= ?";
    $params[] = $today;
    $types .= 's';
}

if (!empty($month_filter) && $month_filter !== 'all') {
    $where[] = "MONTH(expiry_date) = ?";
    $params[] = $month_filter;
    $types .= 'i';
}

$sql = "SELECT * FROM customers WHERE status = 'active'";
if (!empty($where)) {
    $sql .= " AND " . implode(" AND ", $where);
}

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html>

<head>
    <title>View Customers</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .expired td {
            background-color: rgba(243, 125, 110, 0.81) !important;
        }
    </style>
</head>

<body>
    <?php include 'navbar.php'; ?>
    <div class="container mt-4">
        <form method="GET" class="form-inline mb-3">
            <div class="row">
                <div class="col-md-4">
                    <label class="mr-2">Status Filter:</label>
                    <select name="filter" class="form-control mr-2" onchange="this.form.submit()">
                        <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All</option>
                        <option value="expired" <?= $filter === 'expired' ? 'selected' : '' ?>>Expired</option>
                        <option value="active" <?= $filter === 'active' ? 'selected' : '' ?>>Active</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="mr-2">Month Filter:</label>
                    <select name="month" class="form-control" onchange="this.form.submit()">
                        <option value="all" <?= $month_filter === 'all' ? 'selected' : '' ?>>All Months</option>
                        <?php for ($i = 1; $i <= 12; $i++): ?>
                            <option value="<?= $i ?>" <?= $month_filter == $i ? 'selected' : '' ?>>
                                <?= date('F', mktime(0, 0, 0, $i, 1)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
        </form>

        <table id="customerTable" class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer Details</th>
                    <th>Company Details</th>
                    <th>Service</th>
                    <th>Price</th>
                    <th>Purchase Date</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()):
                    $isExpired = ($row['status'] === 'active' && $row['expiry_date'] < $today);
                    ?>
                    <tr class="<?= $isExpired ? 'expired' : '' ?>">
                        <td>
                            <?= $row['id'] ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['customer_name']) ?><br>
                            <?= htmlspecialchars($row['customer_number']) ?><br>
                            <?= htmlspecialchars($row['customer_email']) ?><br>
                            <small class="text-muted">User:
                                <?= htmlspecialchars($row['username']) ?> /
                                <?= htmlentities($row['password']) ?>
                            </small>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['company_name']) ?><br>
                            <?= htmlspecialchars($row['company_email']) ?><br>
                            <?= htmlspecialchars($row['company_address']) ?><br>
                            GST:
                            <?= htmlspecialchars($row['gst_number']) ?>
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
                            <a href="toggle_status.php?id=<?= $row['id'] ?>"
                                class="btn btn-sm <?= $row['status'] == 'active' ? 'btn-success' : 'btn-secondary' ?>">
                                <?= $row['status'] == 'active' ? 'Active' : 'Inactive' ?>
                            </a>
                        </td>
                        <td>
                            <a href="renew_customer.php?id=<?= $row['id'] ?>" class="btn btn-success btn-sm" title="Renew (Add 1 Year)">
                                <i class="bi bi-arrow-clockwise"></i>
                            </a>
                            <a href="edit_customer.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm" title="Edit">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                            <a href="send_email.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-info" title="Send Email">
                                <i class="bi bi-envelope"></i>
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function () {
            $('#customerTable').DataTable();
            $('[title]').tooltip();
        });
    </script>
</body>

</html>