<?php
require_once '../../db.php';
$id = intval($_GET['id'] ?? 0);
$result = $conn->query("SELECT out_of_state FROM customers WHERE id = $id");
$row = $result->fetch_assoc();
echo json_encode(['out_of_state' => $row['out_of_state'] ?? 0]);
?>