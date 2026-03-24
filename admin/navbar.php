<?php
// navbar.php — Admin panel shared navigation
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="ViewCustomer.php">Design Club Admin</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
            aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="customerDropdown" role="button"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        Customer
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="customerDropdown">
                        <li><a class="dropdown-item" href="ViewCustomer.php">View Customers</a></li>
                        <li><a class="dropdown-item" href="AddCustomer.php">Add Customer</a></li>
                        <li><a class="dropdown-item" href="InactiveCustomers.php">Expired Customers</a></li>
                    </ul>
                </li>
            </ul>
            <div class="navbar-brand">
                <a href="invoice/CreateInvoice.php" class="btn btn-sm btn-warning">➕ Manual Invoice</a>
            </div>
            <span class="navbar-text text-white me-3">
                <?= isset($_SESSION['admin_email']) ? htmlspecialchars($_SESSION['admin_email']) : 'Guest' ?>
            </span>
            <?php if (isset($_SESSION['admin_logged_in'])): ?>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            <?php endif; ?>
        </div>
    </div>
</nav>