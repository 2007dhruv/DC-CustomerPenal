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
$stmt = $conn->prepare("DELETE FROM customers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

header("Location: ViewCustomer.php");
exit();
?>