<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}
require_once '../../db.php';

$customer_id = $_GET['customer_id'] ?? '';
$customer = null;

if ($customer_id) {
    $stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows) {
        $customer = $result->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Create Invoice</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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

        #searchResults {
            position: absolute;
            z-index: 1000;
            width: 100%;
            max-height: 200px;
            overflow-y: auto;
            background: white;
            border: 1px solid #ddd;
            border-radius: 0 0 5px 5px;
            display: none;
        }

        .search-result-item {
            padding: 10px;
            cursor: pointer;
            border-bottom: 1px solid #eee;
        }

        .search-result-item:hover {
            background-color: #f5f5f5;
        }

        h2 {
            color: #4e73df;
            margin-bottom: 20px;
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
                    <h2 class="text-center">Create Invoice</h2>
                    <div style="position:relative; margin-bottom:20px;">
                        <label class="form-label">Search Customer:</label>
                        <input type="text" id="customerSearch" class="form-control" placeholder="Type customer name..."
                            value="<?= $customer['customer_name'] ?? '' ?>">
                        <div id="searchResults"></div>
                        <input type="hidden" id="selectedCustomerId" value="<?= $customer['id'] ?? '' ?>">
                    </div>
                    <form method="POST" action="SaveInvoice.php" id="invoiceForm">
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Customer Name:</label>
                                <input type="text" name="customer_name" id="customerName" class="form-control"
                                    value="<?= $customer['customer_name'] ?? '' ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email:</label>
                                <input type="email" name="customer_email" id="customerEmail" class="form-control"
                                    value="<?= $customer['customer_email'] ?? '' ?>">
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-6">
                                <label class="form-label">GST Number:</label>
                                <input type="text" name="gst_number" id="gstNumber" class="form-control"
                                    value="<?= $customer['gst_number'] ?? '' ?>">
                            </div>
                        </div>
                        <div class="mb-3 mt-2">
                            <label class="form-label">Description:</label>
                            <textarea name="description" class="form-control" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">HSN/SAC Code:</label>
                                <input type="text" name="hsn_code" class="form-control" value="998314" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Subtotal (₹):</label>
                                <input type="number" step="0.01" name="subtotal" class="form-control" required>
                            </div>
                        </div>
                        <input type="hidden" name="gst_type" id="gstTypeField" value="in">
                        <div class="row mt-2">
                            <div class="col-md-6">
                                <label class="form-label">Status:</label>
                                <select name="status" class="form-select">
                                    <option value="unpaid">Unpaid</option>
                                    <option value="paid">Paid</option>
                                </select>
                            </div>
                        </div>
                        <input type="hidden" name="customer_id" id="formCustomerId"
                            value="<?= $customer['id'] ?? '' ?>">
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
        $(document).ready(function () {
            $('#customerSearch').on('input', function () {
                const searchTerm = $(this).val().trim();
                if (searchTerm.length < 2) { $('#searchResults').hide().empty(); return; }
                $.ajax({
                    url: 'search_customers.php', method: 'GET',
                    data: { search_term: searchTerm }, dataType: 'json',
                    success: function (data) {
                        const results = $('#searchResults');
                        results.empty();
                        if (data.length > 0) {
                            data.forEach(function (c) {
                                results.append(`<div class="search-result-item"
                            data-id="${c.id}" data-name="${c.customer_name}"
                            data-email="${c.customer_email}" data-gst="${c.gst_number}"
                            data-state="${c.out_of_state}">
                            <strong>${c.customer_name}</strong><br>
                            <small>${c.customer_email} | ${c.gst_number}</small>
                        </div>`);
                            });
                            results.show();
                        } else { results.hide(); }
                    }
                });
            });

            $(document).on('click', '.search-result-item', function () {
                $('#customerSearch').val($(this).data('name'));
                $('#customerName').val($(this).data('name'));
                $('#customerEmail').val($(this).data('email'));
                $('#gstNumber').val($(this).data('gst'));
                $('#formCustomerId').val($(this).data('id'));
                $('#selectedCustomerId').val($(this).data('id'));
                $('#gstTypeField').val($(this).data('state') == 1 ? 'out' : 'in');
                $('#searchResults').hide();
            });

            $(document).on('click', function (e) {
                if (!$(e.target).closest('#customerSearch, #searchResults').length) {
                    $('#searchResults').hide();
                }
            });

            document.getElementById('invoice_date') && (document.getElementById('invoice_date').value = new Date().toISOString().split('T')[0]);
        });
    </script>
</body>

</html>