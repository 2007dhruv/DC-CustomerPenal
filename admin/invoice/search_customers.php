<?php
header('Content-Type: application/json');
require_once '../../db.php';

$search_term = $_GET['search_term'] ?? '';
if (empty($search_term)) {
    echo json_encode([]);
    exit;
}

$search_term = '%' . $conn->real_escape_string($search_term) . '%';
$stmt = $conn->prepare("SELECT id, customer_name, customer_email, gst_number, out_of_state FROM customers WHERE customer_name LIKE ?");
$stmt->bind_param("s", $search_term);
$stmt->execute();
$result = $stmt->get_result();
$customers = [];
while ($row = $result->fetch_assoc()) {
    $customers[] = $row;
}
echo json_encode($customers);
?>